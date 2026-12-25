<?php
/**
 * Al Urduman — Private Mobile Outreach Hub (1-Tap WhatsApp + Email Queue Monitor)
 *
 * Zero secrets and zero lead data live here. Reads strictly from `../outreach/`
 * outside the public web root (or ALURDUMAN_OUTREACH_DIR for local testing).
 */

declare(strict_types=1);

header('X-Robots-Tag: noindex, nofollow, noarchive');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Content-Type: text/html; charset=UTF-8');

$outreachDir = getenv('ALURDUMAN_OUTREACH_DIR');
if ($outreachDir === false || trim($outreachDir) === '') {
    $outreachDir = dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR . 'outreach';
}
$outreachDir = rtrim($outreachDir, "/\\");

$configPath = $outreachDir . DIRECTORY_SEPARATOR . 'config.php';
$leadsPath = $outreachDir . DIRECTORY_SEPARATOR . 'leads.json';
$lockPath = $outreachDir . DIRECTORY_SEPARATOR . 'leads.json.lock';
$logPath = $outreachDir . DIRECTORY_SEPARATOR . 'outreach.log';
$pausePath = $outreachDir . DIRECTORY_SEPARATOR . 'pause.flag';
$ratePath = $outreachDir . DIRECTORY_SEPARATOR . 'login-attempts.json';
$imapReaderPath = $outreachDir . DIRECTORY_SEPARATOR . 'imap-replies.php';
$repliesCachePath = $outreachDir . DIRECTORY_SEPARATOR . 'replies-cache.json';

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function renderSetupRequired(string $reason): void
{
    http_response_code(503);
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<meta name="robots" content="noindex,nofollow"><title>Setup Required</title>'
        . '<style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#07111F;color:#E2E8F0;font-family:system-ui,-apple-system,sans-serif;padding:24px}'
        . '.box{max-width:460px;background:#0B1A2E;border:1px solid #1E3A5F;border-radius:16px;padding:28px;text-align:center}'
        . 'h1{margin:0 0 10px;font-size:1.3rem;color:#fff}p{margin:0;color:#94A3B8;line-height:1.6;font-size:.95rem}</style></head>'
        . '<body><div class="box"><h1>Hub Setup Required</h1><p>' . h($reason) . '</p></div></body></html>';
    exit;
}

if (!is_file($configPath)) {
    renderSetupRequired('Private configuration file was not found outside the web root. Please complete Step 2 of Setup Guide.md.');
}

$config = require $configPath;
$passwordHash = is_array($config) ? trim((string) ($config['hub_password_hash'] ?? '')) : '';
if ($passwordHash === '' || !str_starts_with($passwordHash, '$2')) {
    renderSetupRequired('Hub password hash is not configured yet. Generate one with set-password.php and paste it into config.php.');
}

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443)
    || (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');

session_name('alurdumanhub');
session_set_cookie_params([
    'lifetime' => 60 * 60 * 24 * 7,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(24));
}
$csrfToken = (string) $_SESSION['csrf'];

// Simple per-IP login rate limiting (10 attempts per 15 minutes)
$clientIp = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
$ipKey = hash('sha256', $clientIp);

function checkRateLimit(string $ratePath, string $ipKey): bool
{
    if (!is_file($ratePath)) {
        return true;
    }
    $data = json_decode((string) @file_get_contents($ratePath), true);
    if (!is_array($data)) {
        return true;
    }
    $cutoff = time() - 900;
    $attempts = array_filter($data[$ipKey] ?? [], static fn($ts) => (int) $ts >= $cutoff);
    return count($attempts) < 10;
}

function recordFailedLogin(string $ratePath, string $ipKey): void
{
    $data = is_file($ratePath) ? json_decode((string) @file_get_contents($ratePath), true) : [];
    if (!is_array($data)) {
        $data = [];
    }
    $cutoff = time() - 900;
    $attempts = array_values(array_filter($data[$ipKey] ?? [], static fn($ts) => (int) $ts >= $cutoff));
    $attempts[] = time();
    $data[$ipKey] = $attempts;
    @file_put_contents($ratePath, json_encode($data), LOCK_EX);
}

function clearFailedLogin(string $ratePath, string $ipKey): void
{
    if (!is_file($ratePath)) {
        return;
    }
    $data = json_decode((string) @file_get_contents($ratePath), true);
    if (is_array($data) && isset($data[$ipKey])) {
        unset($data[$ipKey]);
        @file_put_contents($ratePath, json_encode($data), LOCK_EX);
    }
}

$tz = new DateTimeZone((string) ($config['timezone'] ?? 'Asia/Riyadh'));
$now = new DateTimeImmutable('now', $tz);
$todayStr = $now->format('Y-m-d');
$waDailyTarget = max(1, (int) ($config['wa_daily_target'] ?? 6));
$windowStart = (string) ($config['window_start'] ?? '09:30');
$windowEnd = (string) ($config['window_end'] ?? '13:30');
$maxAttempts = max(1, (int) ($config['max_email_attempts'] ?? 3));

// Resolve configured active senders (multi-sender rotation or legacy single sender)
$activeSenders = [];
if (!empty($config['senders']) && is_array($config['senders'])) {
    foreach ($config['senders'] as $s) {
        if (!is_array($s)) {
            continue;
        }
        $em = strtolower(trim((string) ($s['from_email'] ?? $s['smtp_user'] ?? '')));
        $pw = (string) ($s['smtp_pass'] ?? '');
        if ($em !== '' && $pw !== '' && !str_starts_with($pw, 'PASTE_')) {
            $activeSenders[] = [
                'email' => $em,
                'limit' => max(1, (int) ($s['daily_limit'] ?? 5)),
            ];
        }
    }
}
if (empty($activeSenders)) {
    $legacyEmail = strtolower(trim((string) ($config['from_email'] ?? $config['smtp_user'] ?? '')));
    $activeSenders[] = [
        'email' => $legacyEmail !== '' ? $legacyEmail : 'default',
        'limit' => max(1, (int) ($config['email_daily_limit'] ?? 5)),
    ];
}
$emailDailyLimit = 0;
foreach ($activeSenders as $s) {
    $emailDailyLimit += (int) $s['limit'];
}
$defaultSenderEmail = $activeSenders[0]['email'];

$loginError = '';
$flashMsg = '';

// Handle Logout
if (isset($_POST['action']) && $_POST['action'] === 'logout') {
    if (hash_equals($csrfToken, (string) ($_POST['csrf'] ?? ''))) {
        $_SESSION = [];
        session_destroy();
    }
    header('Location: ./');
    exit;
}

// Handle Login
if (isset($_POST['action']) && $_POST['action'] === 'login') {
    if (!hash_equals($csrfToken, (string) ($_POST['csrf'] ?? ''))) {
        $loginError = 'Session expired. Please try again.';
    } elseif (!checkRateLimit($ratePath, $ipKey)) {
        $loginError = 'Too many failed attempts. Please wait 15 minutes.';
    } else {
        $inputPass = (string) ($_POST['password'] ?? '');
        if (password_verify($inputPass, $passwordHash)) {
            session_regenerate_id(true);
            $_SESSION['auth'] = true;
            $_SESSION['csrf'] = bin2hex(random_bytes(24));
            clearFailedLogin($ratePath, $ipKey);
            header('Location: ./');
            exit;
        }
        recordFailedLogin($ratePath, $ipKey);
        $loginError = 'Incorrect password.';
    }
}

$isAuthed = !empty($_SESSION['auth']);

if (!$isAuthed) {
    ?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="robots" content="noindex,nofollow,noarchive">
  <link rel="icon" type="image/png" href="../favicon.png">
  <title>Al Urduman — Outreach Hub</title>
  <style>
    :root { --bg:#07111F; --card:#0B1A2E; --border:#1E3A5F; --teal:#0EA5A0; --teal-h:#0D8C88; --text:#F8FAFC; --muted:#94A3B8; }
    * { box-sizing:border-box; }
    body { margin:0; min-height:100svh; display:grid; place-items:center; background:radial-gradient(circle at 20% 20%, rgba(14,165,160,.18), transparent 45%), var(--bg); color:var(--text); font-family:system-ui,-apple-system,"Segoe UI",sans-serif; padding:20px; }
    .card { width:100%; max-width:390px; background:var(--card); border:1px solid var(--border); border-radius:18px; padding:28px; box-shadow:0 24px 60px rgba(0,0,0,.5); }
    .brand { display:flex; align-items:center; gap:10px; margin-bottom:18px; }
    .dot { width:10px; height:10px; border-radius:50%; background:var(--teal); box-shadow:0 0 12px rgba(14,165,160,.8); }
    h1 { margin:0 0 6px; font-size:1.25rem; }
    p { margin:0 0 20px; color:var(--muted); font-size:.9rem; }
    label { display:block; font-size:.82rem; font-weight:600; color:#CBD5E1; margin-bottom:6px; }
    input[type=password] { width:100%; padding:12px 14px; border-radius:10px; border:1px solid var(--border); background:#060D1A; color:#fff; font-size:1rem; margin-bottom:14px; }
    input[type=password]:focus { outline:2px solid var(--teal); border-color:var(--teal); }
    button { width:100%; padding:12px; border:0; border-radius:10px; background:var(--teal); color:#fff; font-weight:700; font-size:.98rem; cursor:pointer; }
    button:hover { background:var(--teal-h); }
    .err { margin-bottom:14px; padding:10px 12px; border-radius:8px; background:rgba(220,38,38,.16); border:1px solid rgba(248,113,113,.35); color:#FCA5A5; font-size:.88rem; }
  </style>
</head>
<body>
  <form class="card" method="post" action="./" autocomplete="off">
    <div class="brand"><span class="dot"></span><strong>AL URDUMAN</strong></div>
    <h1>Outreach Hub</h1>
    <p>Private KSA WhatsApp 1-Tap &amp; Email Queue</p>
    <?php if ($loginError !== ''): ?>
      <div class="err"><?= h($loginError) ?></div>
    <?php endif; ?>
    <input type="hidden" name="action" value="login">
    <input type="hidden" name="csrf" value="<?= h($csrfToken) ?>">
    <label for="password">Hub Password</label>
    <input id="password" name="password" type="password" autocomplete="current-password" required autofocus placeholder="Enter password">
    <button type="submit">Sign In</button>
  </form>
</body>
</html>
    <?php
    exit;
}

// Helper for locked read/modify/write on leads.json
function withLeads(string $leadsPath, string $lockPath, callable $callback)
{
    $fp = fopen($lockPath, 'c+');
    if (!$fp || !flock($fp, LOCK_EX)) {
        throw new RuntimeException('Could not lock leads file.');
    }
    try {
        $raw = is_file($leadsPath) ? (string) file_get_contents($leadsPath) : '';
        $data = json_decode($raw, true);
        if (!is_array($data) || !isset($data['leads']) || !is_array($data['leads'])) {
            $data = ['updated_at' => '', 'leads' => []];
        }
        $result = $callback($data);
        if ($result === true) {
            $tmp = $leadsPath . '.tmp';
            $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($json !== false && file_put_contents($tmp, $json . "\n") !== false) {
                @rename($tmp, $leadsPath);
            }
        }
        return $data;
    } finally {
        flock($fp, LOCK_UN);
        fclose($fp);
    }
}

function appendLog(string $logPath, DateTimeImmutable $now, string $msg): void
{
    @file_put_contents($logPath, '[' . $now->format('Y-m-d H:i:s') . " AST] {$msg}\n", FILE_APPEND | LOCK_EX);
}

// Handle authenticated POST actions
$tab = (string) ($_GET['tab'] ?? 'wa');
if (!in_array($tab, ['wa', 'email', 'replies'], true)) {
    $tab = 'wa';
}
$filter = (string) ($_GET['filter'] ?? 'today');
if (!in_array($filter, ['today', 'pending', 'sent', 'skipped'], true)) {
    $filter = 'today';
}
$replyFilter = (string) ($_GET['rfilter'] ?? 'all');
if (!in_array($replyFilter, ['all', 'leads', 'unread', 'bounces'], true)) {
    $replyFilter = 'all';
}

function getConfiguredReplyInboxes(array $config): array
{
    $inboxes = [];
    $seen = [];
    if (!empty($config['reply_inboxes']) && is_array($config['reply_inboxes'])) {
        foreach ($config['reply_inboxes'] as $box) {
            if (!is_array($box)) {
                continue;
            }
            $u = trim((string) ($box['user'] ?? ''));
            $p = (string) ($box['pass'] ?? '');
            $lbl = trim((string) ($box['label'] ?? $u));
            if ($u !== '' && $p !== '' && !str_starts_with($p, 'PASTE_') && !isset($seen[strtolower($u)])) {
                $seen[strtolower($u)] = true;
                $inboxes[] = ['label' => $lbl, 'user' => $u, 'pass' => $p];
            }
        }
    }
    if (empty($inboxes) && !empty($config['senders']) && is_array($config['senders'])) {
        foreach ($config['senders'] as $s) {
            if (!is_array($s)) {
                continue;
            }
            $u = trim((string) ($s['smtp_user'] ?? $s['from_email'] ?? ''));
            $p = (string) ($s['smtp_pass'] ?? '');
            if ($u !== '' && $p !== '' && !str_starts_with($p, 'PASTE_') && !isset($seen[strtolower($u)])) {
                $seen[strtolower($u)] = true;
                $short = explode('@', $u)[0] . '@';
                $inboxes[] = ['label' => $short, 'user' => $u, 'pass' => $p];
            }
        }
    }
    if (empty($inboxes)) {
        $u = trim((string) ($config['smtp_user'] ?? ''));
        $p = (string) ($config['smtp_pass'] ?? '');
        if ($u !== '' && $p !== '' && !str_starts_with($p, 'PASTE_')) {
            $short = explode('@', $u)[0] . '@';
            $inboxes[] = ['label' => $short, 'user' => $u, 'pass' => $p];
        }
    }
    return $inboxes;
}

function loadRepliesData(array $config, string $imapReaderPath, string $cachePath, DateTimeImmutable $now, bool $forceRefresh = false): array
{
    $ttl = 300; // 5 minutes cache
    if (!$forceRefresh && is_file($cachePath)) {
        $cached = json_decode((string) @file_get_contents($cachePath), true);
        if (is_array($cached) && isset($cached['fetched_ts']) && (time() - (int) $cached['fetched_ts']) < $ttl) {
            return $cached;
        }
    }
    if (!is_file($imapReaderPath)) {
        return ['missing_reader' => true, 'fetched_at' => '', 'fetched_ts' => 0, 'messages' => [], 'errors' => [], 'inboxes' => []];
    }

    require_once $imapReaderPath;
    $inboxes = getConfiguredReplyInboxes($config);
    $host = (string) ($config['imap_host'] ?? $config['smtp_host'] ?? '');
    $port = (int) ($config['imap_port'] ?? 993);
    $reader = new SimpleImapReader($host, $port);

    $allMessages = [];
    $errors = [];
    $boxLabels = [];
    foreach ($inboxes as $box) {
        $boxLabels[] = $box['user'];
        try {
            $msgs = $reader->fetchInbox($box['user'], $box['pass'], $box['label'], 20);
            foreach ($msgs as $m) {
                $allMessages[] = $m;
            }
        } catch (Throwable $e) {
            $errors[] = $box['user'] . ': ' . $e->getMessage();
        }
    }

    usort($allMessages, static fn(array $a, array $b): int => ($b['timestamp'] ?? 0) <=> ($a['timestamp'] ?? 0));
    $payload = [
        'missing_reader' => false,
        'fetched_at' => $now->format('D, d M Y • H:i') . ' AST',
        'fetched_ts' => time(),
        'inboxes' => $boxLabels,
        'messages' => array_slice($allMessages, 0, 50),
        'errors' => $errors,
    ];
    @file_put_contents($cachePath, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    return $payload;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = (string) $_POST['action'];
    if (hash_equals($csrfToken, (string) ($_POST['csrf'] ?? ''))) {
        $leadId = (string) ($_POST['lead_id'] ?? '');
        if ($action === 'toggle_pause') {
            if (is_file($pausePath)) {
                @unlink($pausePath);
                appendLog($logPath, $now, 'AUTO-EMAIL RESUMED via Hub');
                $_SESSION['flash'] = 'Auto-email scheduler resumed.';
            } else {
                @file_put_contents($pausePath, $now->format(DATE_ATOM), LOCK_EX);
                appendLog($logPath, $now, 'AUTO-EMAIL PAUSED via Hub');
                $_SESSION['flash'] = 'Auto-email scheduler paused.';
            }
        } elseif ($action === 'refresh_replies') {
            $res = loadRepliesData($config, $imapReaderPath, $repliesCachePath, $now, true);
            if (!empty($res['missing_reader'])) {
                $_SESSION['flash'] = 'Upload imap-replies.php to your private outreach/ folder first.';
            } elseif (!empty($res['errors'])) {
                $_SESSION['flash'] = 'Synced with warnings (' . count($res['messages']) . ' emails loaded).';
            } else {
                $_SESSION['flash'] = 'Inboxes refreshed (' . count($res['messages']) . ' recent emails).';
            }
        } elseif ($action === 'import_leads') {
            $file = $_FILES['leads_file'] ?? null;
            if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                $_SESSION['flash'] = 'Upload failed: please select a valid leads.json file.';
            } elseif ((int) ($file['size'] ?? 0) > 2 * 1024 * 1024) {
                $_SESSION['flash'] = 'Upload failed: file exceeds 2 MB limit.';
            } else {
                $rawUpload = (string) @file_get_contents((string) $file['tmp_name']);
                $parsed = json_decode($rawUpload, true);
                if (!is_array($parsed) || !isset($parsed['leads']) || !is_array($parsed['leads'])) {
                    $_SESSION['flash'] = 'Upload failed: JSON must contain a valid "leads" array.';
                } else {
                    $validLeads = [];
                    foreach ($parsed['leads'] as $item) {
                        if (is_array($item) && !empty($item['id']) && !empty($item['company'])) {
                            $validLeads[] = $item;
                        }
                    }
                    if (empty($validLeads)) {
                        $_SESSION['flash'] = 'Upload failed: no valid leads found in file.';
                    } else {
                        $preservedSent = 0;
                        withLeads($leadsPath, $lockPath, static function (array &$data) use ($validLeads, $parsed, $now, $logPath, &$preservedSent): bool {
                            $prevById = [];
                            $prevByEmail = [];
                            $prevByWa = [];
                            foreach (($data['leads'] ?? []) as $old) {
                                if (!is_array($old)) {
                                    continue;
                                }
                                $oid = (string) ($old['id'] ?? '');
                                $oem = strtolower(trim((string) ($old['email'] ?? '')));
                                $owa = trim((string) ($old['whatsapp_digits'] ?? ''));
                                if ($oid !== '') {
                                    $prevById[$oid] = $old;
                                }
                                if ($oem !== '') {
                                    $prevByEmail[$oem] = $old;
                                }
                                if ($owa !== '') {
                                    $prevByWa[$owa] = $old;
                                }
                            }

                            $merged = [];
                            foreach ($validLeads as $item) {
                                $nid = (string) ($item['id'] ?? '');
                                $nem = strtolower(trim((string) ($item['email'] ?? '')));
                                $nwa = trim((string) ($item['whatsapp_digits'] ?? ''));
                                $prev = ($nid !== '' && isset($prevById[$nid])) ? $prevById[$nid]
                                    : (($nem !== '' && isset($prevByEmail[$nem])) ? $prevByEmail[$nem]
                                    : (($nwa !== '' && isset($prevByWa[$nwa])) ? $prevByWa[$nwa] : null));

                                if (is_array($prev)) {
                                    if (!empty($prev['email_sent'])) {
                                        $item['email_sent'] = true;
                                        $item['email_sent_at'] = (string) ($prev['email_sent_at'] ?? '');
                                        if (!empty($prev['email_sent_by'])) {
                                            $item['email_sent_by'] = (string) $prev['email_sent_by'];
                                        }
                                        $preservedSent++;
                                    }
                                    if (!empty($prev['wa_sent'])) {
                                        $item['wa_sent'] = true;
                                        $item['wa_sent_at'] = (string) ($prev['wa_sent_at'] ?? '');
                                    }
                                    if (!empty($prev['skipped'])) {
                                        $item['skipped'] = true;
                                    }
                                    if (!empty($item['skipped'])) {
                                        $item['status'] = 'Skipped';
                                    } elseif (!empty($item['wa_sent']) && !empty($item['email_sent'])) {
                                        $item['status'] = 'WA + Email Sent';
                                    } elseif (!empty($item['wa_sent'])) {
                                        $item['status'] = 'WA Sent';
                                    } elseif (!empty($item['email_sent'])) {
                                        $item['status'] = 'Email Sent';
                                    }
                                }
                                $merged[] = $item;
                            }

                            $data['updated_at'] = $now->format('Y-m-d\TH:i:sP');
                            if (!empty($parsed['source']) && is_string($parsed['source'])) {
                                $data['source'] = $parsed['source'];
                            }
                            $data['leads'] = $merged;
                            appendLog($logPath, $now, 'LEADS IMPORTED via Hub (' . count($merged) . ' leads, preserved ' . $preservedSent . ' sent)');
                            return true;
                        });
                        $_SESSION['flash'] = 'Queue updated (' . count($validLeads) . ' leads loaded, ' . $preservedSent . ' already-sent statuses preserved).';
                    }
                }
            }
        } elseif (in_array($action, ['mark_wa_sent', 'undo_wa_sent', 'skip_lead', 'unskip_lead'], true) && $leadId !== '') {
            withLeads($leadsPath, $lockPath, static function (array &$data) use ($action, $leadId, $now, $logPath): bool {
                foreach ($data['leads'] as &$lead) {
                    if (($lead['id'] ?? '') !== $leadId) {
                        continue;
                    }
                    $company = (string) ($lead['company'] ?? $leadId);
                    if ($action === 'mark_wa_sent') {
                        $lead['wa_sent'] = true;
                        $lead['wa_sent_at'] = $now->format('Y-m-d\TH:i:sP');
                        $lead['skipped'] = false;
                        appendLog($logPath, $now, "WA MARKED SENT -> {$company}");
                        $_SESSION['flash'] = "Marked WhatsApp sent: {$company}";
                    } elseif ($action === 'undo_wa_sent') {
                        $lead['wa_sent'] = false;
                        $lead['wa_sent_at'] = '';
                        $_SESSION['flash'] = "Moved back to pending: {$company}";
                    } elseif ($action === 'skip_lead') {
                        $lead['skipped'] = true;
                        appendLog($logPath, $now, "SKIPPED -> {$company}");
                        $_SESSION['flash'] = "Skipped: {$company}";
                    } elseif ($action === 'unskip_lead') {
                        $lead['skipped'] = false;
                        $_SESSION['flash'] = "Restored: {$company}";
                    }
                    if (!empty($lead['skipped'])) {
                        $lead['status'] = 'Skipped';
                    } elseif (!empty($lead['wa_sent']) && !empty($lead['email_sent'])) {
                        $lead['status'] = 'WA + Email Sent';
                    } elseif (!empty($lead['wa_sent'])) {
                        $lead['status'] = 'WA Sent';
                    } elseif (!empty($lead['email_sent'])) {
                        $lead['status'] = 'Email Sent';
                    } else {
                        $lead['status'] = 'Not Sent';
                    }
                    $data['updated_at'] = $now->format('Y-m-d\TH:i:sP');
                    return true;
                }
                return false;
            });
        }
    }
    $redirectTab = in_array((string) ($_POST['tab'] ?? 'wa'), ['wa', 'email', 'replies'], true) ? (string) $_POST['tab'] : 'wa';
    $redirectFilter = in_array((string) ($_POST['filter'] ?? 'today'), ['today', 'pending', 'sent', 'skipped'], true) ? (string) $_POST['filter'] : 'today';
    $redirectRfilter = in_array((string) ($_POST['rfilter'] ?? 'all'), ['all', 'leads', 'unread', 'bounces'], true) ? (string) $_POST['rfilter'] : 'all';
    $loc = './?tab=' . rawurlencode($redirectTab);
    if ($redirectTab === 'wa') {
        $loc .= '&filter=' . rawurlencode($redirectFilter);
    } elseif ($redirectTab === 'replies') {
        $loc .= '&rfilter=' . rawurlencode($redirectRfilter);
    }
    header('Location: ' . $loc);
    exit;
}

if (!empty($_SESSION['flash'])) {
    $flashMsg = (string) $_SESSION['flash'];
    unset($_SESSION['flash']);
}

$data = withLeads($leadsPath, $lockPath, static fn(array &$d) => false);
$leads = $data['leads'];
$isPaused = is_file($pausePath);

$waSentToday = 0;
$emailSentToday = 0;
$sentTodayBySender = [];
foreach ($activeSenders as $s) {
    $sentTodayBySender[$s['email']] = 0;
}
$waPendingList = [];
$waSentList = [];
$skippedList = [];
$emailQueueList = [];
$emailSentList = [];
$leadByEmail = [];
$leadByDomain = [];
$freeDomains = ['gmail.com', 'yahoo.com', 'hotmail.com', 'outlook.com', 'live.com', 'icloud.com', 'aol.com'];

foreach ($leads as $lead) {
    $skipped = !empty($lead['skipped']);
    $waSent = !empty($lead['wa_sent']);
    $emailSent = !empty($lead['email_sent']);
    $waDigits = trim((string) ($lead['whatsapp_digits'] ?? ''));
    $email = strtolower(trim((string) ($lead['email'] ?? '')));
    $attempts = (int) ($lead['email_attempts'] ?? 0);

    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $leadByEmail[$email] = $lead;
        $dom = substr(strrchr($email, '@') ?: '', 1);
        if ($dom !== '' && !in_array($dom, $freeDomains, true)) {
            $leadByDomain[$dom] = $lead;
        }
    }

    if ($skipped) {
        $skippedList[] = $lead;
        continue;
    }

    if ($waSent) {
        $waSentList[] = $lead;
        if (str_starts_with((string) ($lead['wa_sent_at'] ?? ''), $todayStr)) {
            $waSentToday++;
        }
    } elseif ($waDigits !== '') {
        $waPendingList[] = $lead;
    }

    if ($emailSent) {
        $emailSentList[] = $lead;
        if (str_starts_with((string) ($lead['email_sent_at'] ?? ''), $todayStr)) {
            $emailSentToday++;
            $sentBy = strtolower(trim((string) ($lead['email_sent_by'] ?? $defaultSenderEmail)));
            if (array_key_exists($sentBy, $sentTodayBySender)) {
                $sentTodayBySender[$sentBy]++;
            } else {
                $sentTodayBySender[$defaultSenderEmail]++;
            }
        }
    } elseif ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && $attempts < $maxAttempts) {
        $emailQueueList[] = $lead;
    }
}

// Load replies data: live/cached when on Replies tab, or cache-only count on other tabs (keeps WA/Email tabs instant!)
$repliesData = ['missing_reader' => !is_file($imapReaderPath), 'fetched_at' => '', 'messages' => [], 'errors' => [], 'inboxes' => []];
if ($tab === 'replies') {
    $repliesData = loadRepliesData($config, $imapReaderPath, $repliesCachePath, $now, false);
} elseif (is_file($repliesCachePath)) {
    $cached = json_decode((string) @file_get_contents($repliesCachePath), true);
    if (is_array($cached)) {
        $repliesData = $cached;
    }
}

$replyMessages = [];
$leadReplyCount = 0;
$unreadReplyCount = 0;
$bounceReplyCount = 0;
foreach (($repliesData['messages'] ?? []) as $msg) {
    $fromEm = strtolower(trim((string) ($msg['from_email'] ?? '')));
    $fromDom = $fromEm !== '' ? substr(strrchr($fromEm, '@') ?: '', 1) : '';
    $matchedLead = null;
    if (empty($msg['is_bounce'])) {
        if ($fromEm !== '' && isset($leadByEmail[$fromEm])) {
            $matchedLead = $leadByEmail[$fromEm];
        } elseif ($fromDom !== '' && isset($leadByDomain[$fromDom])) {
            $matchedLead = $leadByDomain[$fromDom];
        }
    }
    $msg['matched_lead'] = $matchedLead;
    if ($matchedLead !== null) {
        $leadReplyCount++;
    }
    if (empty($msg['seen']) && empty($msg['is_bounce'])) {
        $unreadReplyCount++;
    }
    if (!empty($msg['is_bounce'])) {
        $bounceReplyCount++;
    }
    $replyMessages[] = $msg;
}

$replyDisplayList = array_values(array_filter($replyMessages, static function (array $m) use ($replyFilter): bool {
    return match ($replyFilter) {
        'leads' => $m['matched_lead'] !== null,
        'unread' => empty($m['seen']) && empty($m['is_bounce']),
        'bounces' => !empty($m['is_bounce']),
        default => true,
    };
}));

$remainingWaToday = max(0, $waDailyTarget - $waSentToday);
$waDisplayList = match ($filter) {
    'today' => array_slice($waPendingList, 0, max($remainingWaToday, 0)),
    'pending' => $waPendingList,
    'sent' => array_reverse($waSentList),
    'skipped' => $skippedList,
    default => $waPendingList,
};

$logLines = [];
if (is_file($logPath)) {
    $allLines = file($logPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    $logLines = array_reverse(array_slice($allLines, -30));
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="robots" content="noindex,nofollow,noarchive">
  <link rel="icon" type="image/png" href="../favicon.png">
  <title>Al Urduman — Outreach Hub</title>
  <style>
    :root {
      --bg:#060D1A; --surface:#0B1A2E; --surface-2:#10233E; --border:#1E3A5F;
      --teal:#0EA5A0; --teal-h:#0D8C88; --teal-soft:rgba(14,165,160,.15);
      --green:#16A34A; --green-h:#15803D; --amber:#F59E0B; --red:#EF4444;
      --text:#F8FAFC; --muted:#94A3B8; --soft:#CBD5E1;
    }
    * { box-sizing:border-box; }
    body { margin:0; background:var(--bg); color:var(--text); font-family:system-ui,-apple-system,"Segoe UI",sans-serif; line-height:1.5; padding-bottom:48px; }
    .wrap { max-width:860px; margin:0 auto; padding:16px; }
    .topbar { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:10px 0 16px; border-bottom:1px solid var(--border); flex-wrap:wrap; }
    .brand { display:flex; align-items:center; gap:10px; }
    .dot { width:10px; height:10px; border-radius:50%; background:var(--teal); box-shadow:0 0 10px rgba(14,165,160,.8); }
    .brand strong { font-size:1.05rem; letter-spacing:.02em; }
    .brand small { display:block; color:var(--muted); font-size:.76rem; }
    .top-actions { display:flex; align-items:center; gap:8px; }
    .pill { display:inline-flex; align-items:center; gap:6px; padding:5px 11px; border-radius:999px; font-size:.76rem; font-weight:700; }
    .pill-ok { background:rgba(22,163,74,.18); color:#86EFAC; border:1px solid rgba(134,239,172,.3); }
    .pill-warn { background:rgba(245,158,11,.18); color:#FCD34D; border:1px solid rgba(252,211,77,.3); }
    .stats { display:grid; grid-template-columns:repeat(4,1fr); gap:10px; margin:16px 0; }
    .stat { background:var(--surface); border:1px solid var(--border); border-radius:12px; padding:12px; text-align:center; }
    .stat b { display:block; font-size:1.25rem; color:#5EEAD4; }
    .stat span { font-size:.75rem; color:var(--muted); }
    .tabs { display:grid; grid-template-columns:repeat(3,1fr); gap:8px; margin-bottom:14px; }
    .tab { text-align:center; padding:11px 8px; border-radius:10px; background:var(--surface); border:1px solid var(--border); color:var(--soft); text-decoration:none; font-weight:700; font-size:.9rem; }
    .tab.active { background:var(--teal); border-color:var(--teal); color:#fff; }
    .badge-lead { background:rgba(14,165,160,.2); color:#5EEAD4; border-color:rgba(94,234,212,.4); }
    .badge-warn { background:rgba(245,158,11,.18); color:#FCD34D; border-color:rgba(252,211,77,.35); }
    .badge-unread { background:rgba(59,130,246,.2); color:#93C5FD; border-color:rgba(147,197,253,.35); }
    .card.reply-lead { border-color:rgba(14,165,160,.6); }
    .card.reply-unread { box-shadow:inset 3px 0 0 var(--teal); }
    .filters { display:flex; gap:8px; flex-wrap:wrap; margin-bottom:14px; }
    .fbtn { padding:7px 13px; border-radius:999px; background:var(--surface); border:1px solid var(--border); color:var(--soft); text-decoration:none; font-size:.82rem; font-weight:600; }
    .fbtn.active { background:#E2E8F0; color:#060D1A; border-color:#E2E8F0; }
    .flash { margin:12px 0; padding:10px 14px; border-radius:10px; background:rgba(14,165,160,.16); border:1px solid rgba(94,234,212,.35); color:#CCFBF1; font-size:.88rem; }
    .card { background:var(--surface); border:1px solid var(--border); border-radius:14px; padding:16px; margin-bottom:12px; }
    .card-head { display:flex; align-items:flex-start; justify-content:space-between; gap:10px; margin-bottom:8px; flex-wrap:wrap; }
    .company { margin:0; font-size:1.06rem; font-weight:800; color:#fff; }
    .meta { font-size:.82rem; color:var(--muted); margin-top:2px; }
    .badges { display:flex; gap:6px; flex-wrap:wrap; }
    .badge { padding:3px 9px; border-radius:6px; background:var(--surface-2); border:1px solid var(--border); font-size:.73rem; font-weight:700; color:#CBD5E1; }
    .badge-sent { background:rgba(22,163,74,.16); color:#86EFAC; border-color:rgba(134,239,172,.3); }
    .msg-box { margin:10px 0 12px; padding:11px 12px; border-radius:10px; background:#060D1A; border:1px solid #162B47; font-size:.84rem; color:#CBD5E1; white-space:pre-line; }
    .msg-box.ar { direction:rtl; text-align:right; font-family:Tahoma,"Segoe UI",sans-serif; }
    .lang-row { display:flex; align-items:center; justify-content:space-between; gap:8px; margin-top:8px; }
    .lang-tabs { display:inline-flex; gap:6px; }
    .mini { padding:4px 10px; border-radius:6px; border:1px solid var(--border); background:var(--surface-2); color:#CBD5E1; font-size:.76rem; font-weight:700; cursor:pointer; }
    .mini.active { background:var(--teal); border-color:var(--teal); color:#fff; }
    .actions { display:flex; gap:8px; flex-wrap:wrap; align-items:stretch; margin-top:10px; }
    .btn { display:inline-flex; align-items:center; justify-content:center; gap:6px; padding:10px 14px; border-radius:10px; border:1px solid transparent; font-size:.88rem; font-weight:700; text-decoration:none; cursor:pointer; }
    .btn-wa { background:var(--green); color:#fff; flex:1 1 150px; }
    .btn-wa:hover { background:var(--green-h); }
    .btn-teal { background:var(--teal); color:#fff; flex:1 1 130px; }
    .btn-teal:hover { background:var(--teal-h); }
    .btn-ghost { background:var(--surface-2); color:#CBD5E1; border-color:var(--border); }
    .btn-ghost:hover { border-color:var(--teal); color:#fff; }
    .btn-sm { padding:7px 11px; font-size:.8rem; }
    .empty { text-align:center; padding:34px 18px; background:var(--surface); border:1px dashed var(--border); border-radius:14px; color:var(--muted); }
    .q-row { padding:11px 0; border-bottom:1px solid #162B47; display:flex; justify-content:space-between; gap:10px; flex-wrap:wrap; font-size:.88rem; }
    .q-row:last-child { border-bottom:0; }
    .log { background:#050A14; border:1px solid #162B47; border-radius:10px; padding:12px; font-family:ui-monospace,Consolas,monospace; font-size:.76rem; color:#94A3B8; overflow-x:auto; max-height:280px; overflow-y:auto; }
    .log div { padding:2px 0; border-bottom:1px solid rgba(255,255,255,.03); }
    .toast { position:fixed; bottom:20px; left:50%; transform:translateX(-50%); background:#0B1A2E; border:1px solid var(--teal); color:#fff; padding:10px 16px; border-radius:999px; font-size:.84rem; font-weight:700; opacity:0; pointer-events:none; transition:opacity .2s; z-index:99; }
    .toast.show { opacity:1; }
    @media (max-width:600px) { .stats { grid-template-columns:repeat(2,1fr); } }
  </style>
</head>
<body>
  <div class="wrap">
    <header class="topbar">
      <div class="brand">
        <span class="dot"></span>
        <div>
          <strong>AL URDUMAN HUB</strong>
          <small><?= h($now->format('D, d M Y • H:i')) ?> AST</small>
        </div>
      </div>
      <div class="top-actions">
        <span class="pill <?= $isPaused ? 'pill-warn' : 'pill-ok' ?>">
          Email Auto: <?= $isPaused ? 'PAUSED' : 'ACTIVE' ?>
        </span>
        <form method="post" action="./" style="margin:0">
          <input type="hidden" name="csrf" value="<?= h($csrfToken) ?>">
          <input type="hidden" name="action" value="toggle_pause">
          <input type="hidden" name="tab" value="<?= h($tab) ?>">
          <input type="hidden" name="filter" value="<?= h($filter) ?>">
          <button type="submit" class="btn btn-ghost btn-sm"><?= $isPaused ? 'Resume' : 'Pause' ?></button>
        </form>
        <form method="post" action="./" style="margin:0">
          <input type="hidden" name="csrf" value="<?= h($csrfToken) ?>">
          <input type="hidden" name="action" value="logout">
          <button type="submit" class="btn btn-ghost btn-sm">Logout</button>
        </form>
      </div>
    </header>

    <div class="stats">
      <div class="stat"><b><?= $waSentToday ?> / <?= $waDailyTarget ?></b><span>WA Today</span></div>
      <div class="stat"><b><?= $emailSentToday ?> / <?= $emailDailyLimit ?></b><span>Email Today</span></div>
      <div class="stat"><b><?= count($waPendingList) ?></b><span>WA Pending</span></div>
      <div class="stat"><b><?= count($emailQueueList) ?></b><span>Email Pending</span></div>
    </div>

    <?php if ($flashMsg !== ''): ?>
      <div class="flash"><?= h($flashMsg) ?></div>
    <?php endif; ?>

    <nav class="tabs">
      <a class="tab <?= $tab === 'wa' ? 'active' : '' ?>" href="./?tab=wa&amp;filter=<?= h($filter) ?>">WhatsApp 1-Tap</a>
      <a class="tab <?= $tab === 'email' ? 'active' : '' ?>" href="./?tab=email">Email Auto-Queue</a>
      <a class="tab <?= $tab === 'replies' ? 'active' : '' ?>" href="./?tab=replies">Replies<?= $leadReplyCount > 0 ? ' (' . $leadReplyCount . ')' : ($unreadReplyCount > 0 ? ' (' . $unreadReplyCount . ')' : '') ?></a>
    </nav>

    <?php if ($tab === 'wa'): ?>
      <div class="filters">
        <a class="fbtn <?= $filter === 'today' ? 'active' : '' ?>" href="./?tab=wa&amp;filter=today">Today's Batch (<?= min(count($waPendingList), $remainingWaToday) ?>)</a>
        <a class="fbtn <?= $filter === 'pending' ? 'active' : '' ?>" href="./?tab=wa&amp;filter=pending">All Pending (<?= count($waPendingList) ?>)</a>
        <a class="fbtn <?= $filter === 'sent' ? 'active' : '' ?>" href="./?tab=wa&amp;filter=sent">Sent (<?= count($waSentList) ?>)</a>
        <a class="fbtn <?= $filter === 'skipped' ? 'active' : '' ?>" href="./?tab=wa&amp;filter=skipped">Skipped (<?= count($skippedList) ?>)</a>
      </div>

      <?php if (empty($waDisplayList)): ?>
        <div class="empty">
          <?php if ($filter === 'today' && $remainingWaToday === 0): ?>
            <strong>Today's WhatsApp target reached (<?= $waSentToday ?>/<?= $waDailyTarget ?>).</strong><br>
            Great job! Keep your number safe and resume tomorrow morning (9:30–11:30 AM AST).
          <?php else: ?>
            No leads in this view.
          <?php endif; ?>
        </div>
      <?php else: ?>
        <?php foreach ($waDisplayList as $lead):
          $id = (string) ($lead['id'] ?? '');
          $company = (string) ($lead['company'] ?? '');
          $category = (string) ($lead['category'] ?? '');
          $city = (string) ($lead['city'] ?? '');
          $wa = (string) ($lead['whatsapp'] ?? '');
          $digits = (string) ($lead['whatsapp_digits'] ?? '');
          $dm = (string) ($lead['decision_maker'] ?? '');
          $enMsg = (string) ($lead['wa_en'] ?? '');
          $arMsg = (string) ($lead['wa_ar'] ?? '');
          $waEnUrl = 'https://api.whatsapp.com/send?phone=' . rawurlencode($digits) . '&text=' . str_replace('%3F', '?', rawurlencode($enMsg));
          $waArUrl = 'https://api.whatsapp.com/send?phone=' . rawurlencode($digits) . '&text=' . str_replace('%3F', '?', rawurlencode($arMsg));
          $isWaSent = !empty($lead['wa_sent']);
          $isEmSent = !empty($lead['email_sent']);
          $isSkipped = !empty($lead['skipped']);
        ?>
        <article class="card" data-lead="<?= h($id) ?>">
          <div class="card-head">
            <div>
              <h2 class="company"><?= h($company) ?></h2>
              <div class="meta"><?= h($wa) ?> • <?= h($city) ?><?= $dm !== '' ? ' • ' . h($dm) : '' ?></div>
            </div>
            <div class="badges">
              <span class="badge"><?= h($category) ?></span>
              <?php if ($isEmSent): ?><span class="badge badge-sent">Email Sent</span><?php endif; ?>
              <?php if ($isWaSent): ?><span class="badge badge-sent">WA Sent</span><?php endif; ?>
            </div>
          </div>

          <div class="lang-row">
            <div class="lang-tabs">
              <button type="button" class="mini active" data-switch="en">EN</button>
              <button type="button" class="mini" data-switch="ar">AR</button>
            </div>
            <button type="button" class="mini" data-copy-msg>Copy Text</button>
          </div>
          <div class="msg-box" data-box="en"><?= h($enMsg) ?></div>
          <div class="msg-box ar" data-box="ar" style="display:none"><?= h($arMsg) ?></div>

          <div class="actions">
            <?php if (!$isWaSent && !$isSkipped): ?>
              <a class="btn btn-wa" href="<?= h($waEnUrl) ?>" target="_blank" rel="noopener noreferrer">Open WhatsApp (EN)</a>
              <a class="btn btn-ghost" href="<?= h($waArUrl) ?>" target="_blank" rel="noopener noreferrer">Open (AR)</a>
              <form method="post" action="./" style="margin:0; display:flex; flex:1 1 120px;">
                <input type="hidden" name="csrf" value="<?= h($csrfToken) ?>">
                <input type="hidden" name="action" value="mark_wa_sent">
                <input type="hidden" name="lead_id" value="<?= h($id) ?>">
                <input type="hidden" name="tab" value="wa">
                <input type="hidden" name="filter" value="<?= h($filter) ?>">
                <button type="submit" class="btn btn-teal" style="width:100%">Mark Sent ✓</button>
              </form>
              <form method="post" action="./" style="margin:0; display:flex;">
                <input type="hidden" name="csrf" value="<?= h($csrfToken) ?>">
                <input type="hidden" name="action" value="skip_lead">
                <input type="hidden" name="lead_id" value="<?= h($id) ?>">
                <input type="hidden" name="tab" value="wa">
                <input type="hidden" name="filter" value="<?= h($filter) ?>">
                <button type="submit" class="btn btn-ghost">Skip</button>
              </form>
            <?php elseif ($isWaSent): ?>
              <a class="btn btn-ghost btn-sm" href="<?= h($waEnUrl) ?>" target="_blank" rel="noopener noreferrer">Open Chat</a>
              <form method="post" action="./" style="margin:0">
                <input type="hidden" name="csrf" value="<?= h($csrfToken) ?>">
                <input type="hidden" name="action" value="undo_wa_sent">
                <input type="hidden" name="lead_id" value="<?= h($id) ?>">
                <input type="hidden" name="tab" value="wa">
                <input type="hidden" name="filter" value="<?= h($filter) ?>">
                <button type="submit" class="btn btn-ghost btn-sm">Undo Sent</button>
              </form>
            <?php elseif ($isSkipped): ?>
              <form method="post" action="./" style="margin:0">
                <input type="hidden" name="csrf" value="<?= h($csrfToken) ?>">
                <input type="hidden" name="action" value="unskip_lead">
                <input type="hidden" name="lead_id" value="<?= h($id) ?>">
                <input type="hidden" name="tab" value="wa">
                <input type="hidden" name="filter" value="<?= h($filter) ?>">
                <button type="submit" class="btn btn-ghost btn-sm">Restore</button>
              </form>
            <?php endif; ?>
          </div>
        </article>
        <?php endforeach; ?>
      <?php endif; ?>
    <?php elseif ($tab === 'email'): ?>
      <div class="card">
        <div class="card-head">
          <div>
            <h2 class="company">Schedule: Sun – Thu, <?= h($windowStart) ?> – <?= h($windowEnd) ?> AST</h2>
            <div class="meta">Sends 1 personalized email every ~20 min • Max <?= $emailDailyLimit ?>/day (<?= count($activeSenders) ?> sender<?= count($activeSenders) > 1 ? 's' : '' ?> rotating)</div>
            <div class="meta" style="margin-top:6px">
              <?php foreach ($activeSenders as $sIdx => $s): ?>
                <?= $sIdx > 0 ? ' &nbsp;•&nbsp; ' : '' ?><strong><?= h($s['email']) ?>:</strong> <?= (int) ($sentTodayBySender[$s['email']] ?? 0) ?>/<?= (int) $s['limit'] ?> today
              <?php endforeach; ?>
            </div>
          </div>
          <span class="pill <?= $isPaused ? 'pill-warn' : 'pill-ok' ?>"><?= $isPaused ? 'PAUSED' : 'RUNNING' ?></span>
        </div>
      </div>

      <div class="card">
        <h2 class="company" style="margin-bottom:6px">Update Queue (Upload leads.json)</h2>
        <div class="meta" style="margin-bottom:10px">Upload a new <code>leads.json</code> file to replace the outreach queue safely without opening cPanel.</div>
        <form method="post" action="./" enctype="multipart/form-data" style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:0">
          <input type="hidden" name="csrf" value="<?= h($csrfToken) ?>">
          <input type="hidden" name="action" value="import_leads">
          <input type="hidden" name="tab" value="email">
          <input type="file" name="leads_file" accept=".json,application/json" required style="flex:1 1 220px;color:#CBD5E1;font-size:.84rem;background:#060D1A;border:1px solid var(--border);border-radius:8px;padding:7px">
          <button type="submit" class="btn btn-teal btn-sm" style="flex:0 0 auto">Upload &amp; Load Queue</button>
        </form>
      </div>

      <div class="card">
        <h2 class="company" style="margin-bottom:8px">Upcoming Email Queue (<?= count($emailQueueList) ?>)</h2>
        <?php if (empty($emailQueueList)): ?>
          <p class="meta">All leads with valid email addresses have been sent.</p>
        <?php else: ?>
          <?php foreach ($emailQueueList as $idx => $lead): ?>
            <div class="q-row">
              <div>
                <strong><?= $idx + 1 ?>. <?= h((string) $lead['company']) ?></strong>
                <div class="meta"><?= h((string) $lead['email']) ?> • <?= h((string) $lead['city']) ?> • <?= h((string) $lead['category']) ?></div>
                <?php if (!empty($lead['email_error'])): ?>
                  <div class="meta" style="color:#FCA5A5">Last error (<?= (int) ($lead['email_attempts'] ?? 0) ?>/<?= $maxAttempts ?>): <?= h((string) $lead['email_error']) ?></div>
                <?php endif; ?>
              </div>
              <form method="post" action="./" style="margin:0">
                <input type="hidden" name="csrf" value="<?= h($csrfToken) ?>">
                <input type="hidden" name="action" value="skip_lead">
                <input type="hidden" name="lead_id" value="<?= h((string) $lead['id']) ?>">
                <input type="hidden" name="tab" value="email">
                <button type="submit" class="btn btn-ghost btn-sm">Skip</button>
              </form>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <div class="card">
        <h2 class="company" style="margin-bottom:8px">Sent Emails (<?= count($emailSentList) ?>)</h2>
        <?php if (empty($emailSentList)): ?>
          <p class="meta">No emails sent yet.</p>
        <?php else: ?>
          <?php foreach (array_reverse($emailSentList) as $lead): ?>
            <div class="q-row">
              <div>
                <strong><?= h((string) $lead['company']) ?></strong>
                <span class="meta"> — <?= h((string) $lead['email']) ?></span>
                <?php if (!empty($lead['email_sent_by'])): ?>
                  <span class="meta"> • via <?= h((string) $lead['email_sent_by']) ?></span>
                <?php endif; ?>
              </div>
              <span class="meta"><?= h(substr((string) ($lead['email_sent_at'] ?? ''), 0, 16)) ?></span>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <div class="card">
        <h2 class="company" style="margin-bottom:8px">Recent Activity Log</h2>
        <div class="log">
          <?php if (empty($logLines)): ?>
            <div>No log entries yet.</div>
          <?php else: ?>
            <?php foreach ($logLines as $line): ?>
              <div><?= h($line) ?></div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>
      </div>
    <?php elseif ($tab === 'replies'): ?>
      <div class="card">
        <div class="card-head">
          <div>
            <h2 class="company">Incoming Replies &amp; Inbox Monitor</h2>
            <div class="meta">
              <?php if (!empty($repliesData['inboxes'])): ?>
                Monitoring: <?= h(implode(' • ', $repliesData['inboxes'])) ?>
              <?php else: ?>
                Configure <code>reply_inboxes</code> in <code>config.php</code> to monitor your mailboxes.
              <?php endif; ?>
              <?php if (!empty($repliesData['fetched_at'])): ?>
                <br>Last synced: <?= h((string) $repliesData['fetched_at']) ?> (auto-refreshes every 5 min)
              <?php endif; ?>
            </div>
          </div>
          <form method="post" action="./" style="margin:0">
            <input type="hidden" name="csrf" value="<?= h($csrfToken) ?>">
            <input type="hidden" name="action" value="refresh_replies">
            <input type="hidden" name="tab" value="replies">
            <input type="hidden" name="rfilter" value="<?= h($replyFilter) ?>">
            <button type="submit" class="btn btn-teal btn-sm">Refresh Inbox Now</button>
          </form>
        </div>
        <?php if (!empty($repliesData['errors'])): ?>
          <div class="meta" style="color:#FCA5A5;margin-top:8px">
            <?php foreach ($repliesData['errors'] as $err): ?>
              <div>Warning: <?= h((string) $err) ?></div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <?php if (!empty($repliesData['missing_reader'])): ?>
        <div class="empty">
          <strong>One-time file upload needed:</strong><br>
          Upload <code>imap-replies.php</code> into your private <code>outreach/</code> folder on cPanel to view client replies right here.
        </div>
      <?php else: ?>
        <div class="filters">
          <a class="fbtn <?= $replyFilter === 'all' ? 'active' : '' ?>" href="./?tab=replies&amp;rfilter=all">All (<?= count($replyMessages) ?>)</a>
          <a class="fbtn <?= $replyFilter === 'leads' ? 'active' : '' ?>" href="./?tab=replies&amp;rfilter=leads">Lead Replies (<?= $leadReplyCount ?>)</a>
          <a class="fbtn <?= $replyFilter === 'unread' ? 'active' : '' ?>" href="./?tab=replies&amp;rfilter=unread">Unread (<?= $unreadReplyCount ?>)</a>
          <a class="fbtn <?= $replyFilter === 'bounces' ? 'active' : '' ?>" href="./?tab=replies&amp;rfilter=bounces">Bounces (<?= $bounceReplyCount ?>)</a>
        </div>

        <?php if (empty($replyDisplayList)): ?>
          <div class="empty">
            No messages in this view yet. Click <strong>Refresh Inbox Now</strong> to check for new replies.
          </div>
        <?php else: ?>
          <?php foreach ($replyDisplayList as $msg):
            $mLead = $msg['matched_lead'];
            $isBounce = !empty($msg['is_bounce']);
            $isUnread = empty($msg['seen']) && !$isBounce;
            $fromName = (string) ($msg['from_name'] ?? 'Unknown');
            $fromEmail = (string) ($msg['from_email'] ?? '');
            $subj = (string) ($msg['subject'] ?? '(No subject)');
            $boxLbl = (string) ($msg['mailbox_label'] ?? '');
            $ts = (int) ($msg['timestamp'] ?? 0);
            $dateStr = $ts > 0 ? (new DateTimeImmutable('@' . $ts))->setTimezone($tz)->format('D, d M • H:i') . ' AST' : (string) ($msg['date_raw'] ?? '');
            $snippet = (string) ($msg['snippet'] ?? '');
            $replyMailto = $fromEmail !== '' ? 'mailto:' . rawurlencode($fromEmail) . '?subject=' . rawurlencode((stripos($subj, 're:') === 0 ? $subj : 'Re: ' . $subj)) : '';
            $waDigits = is_array($mLead) ? trim((string) ($mLead['whatsapp_digits'] ?? '')) : '';
          ?>
          <article class="card <?= $mLead !== null ? 'reply-lead' : '' ?> <?= $isUnread ? 'reply-unread' : '' ?>">
            <div class="card-head">
              <div>
                <h2 class="company"><?= h($subj) ?></h2>
                <div class="meta">
                  <strong><?= h($fromName) ?></strong><?= $fromEmail !== '' && $fromEmail !== $fromName ? ' &lt;' . h($fromEmail) . '&gt;' : '' ?>
                  • <?= h($dateStr) ?>
                </div>
                <?php if (is_array($mLead)): ?>
                  <div class="meta" style="color:#5EEAD4;margin-top:3px">
                    Matched Lead: <strong><?= h((string) $mLead['company']) ?></strong> (<?= h((string) $mLead['category']) ?> • <?= h((string) $mLead['city']) ?>)
                  </div>
                <?php endif; ?>
              </div>
              <div class="badges">
                <?php if ($boxLbl !== ''): ?><span class="badge"><?= h($boxLbl) ?></span><?php endif; ?>
                <?php if ($mLead !== null): ?><span class="badge badge-lead">LEAD REPLY</span><?php endif; ?>
                <?php if ($isUnread): ?><span class="badge badge-unread">UNREAD</span><?php endif; ?>
                <?php if ($isBounce): ?><span class="badge badge-warn">BOUNCE</span><?php endif; ?>
              </div>
            </div>

            <?php if ($snippet !== ''): ?>
              <div class="msg-box"><?= h($snippet) ?></div>
            <?php endif; ?>

            <div class="actions">
              <?php if ($replyMailto !== '' && !$isBounce): ?>
                <a class="btn btn-teal btn-sm" href="<?= h($replyMailto) ?>">Reply via Email</a>
              <?php endif; ?>
              <?php if ($waDigits !== ''): ?>
                <a class="btn btn-wa btn-sm" href="https://api.whatsapp.com/send?phone=<?= h(rawurlencode($waDigits)) ?>" target="_blank" rel="noopener noreferrer">Open WhatsApp</a>
              <?php endif; ?>
            </div>
          </article>
          <?php endforeach; ?>
        <?php endif; ?>
      <?php endif; ?>
    <?php endif; ?>
  </div>

  <div id="toast" class="toast" role="status" aria-live="polite"></div>

  <script>
    const toast = document.getElementById('toast');
    function showToast(msg) {
      toast.textContent = msg;
      toast.classList.add('show');
      clearTimeout(showToast._t);
      showToast._t = setTimeout(() => toast.classList.remove('show'), 2200);
    }

    document.querySelectorAll('article.card[data-lead]').forEach((card) => {
      const enBtn = card.querySelector('[data-switch="en"]');
      const arBtn = card.querySelector('[data-switch="ar"]');
      const enBox = card.querySelector('[data-box="en"]');
      const arBox = card.querySelector('[data-box="ar"]');
      const copyBtn = card.querySelector('[data-copy-msg]');
      let active = 'en';

      if (enBtn && arBtn && enBox && arBox) {
        enBtn.addEventListener('click', () => {
          active = 'en';
          enBtn.classList.add('active'); arBtn.classList.remove('active');
          enBox.style.display = 'block'; arBox.style.display = 'none';
        });
        arBtn.addEventListener('click', () => {
          active = 'ar';
          arBtn.classList.add('active'); enBtn.classList.remove('active');
          arBox.style.display = 'block'; enBox.style.display = 'none';
        });
      }
      if (copyBtn) {
        copyBtn.addEventListener('click', async () => {
          const text = (active === 'ar' ? arBox : enBox).textContent;
          try {
            await navigator.clipboard.writeText(text);
            showToast('Message copied');
          } catch (e) {
            showToast('Copy failed - please select text');
          }
        });
      }
    });
  </script>
</body>
</html>
