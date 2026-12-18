<?php
/**
 * Al Urduman — Direct Contact Form SMTP Handler
 *
 * Zero secrets live here. Reads private SMTP credentials and mailer.php from
 * `../outreach/` outside the public web root (or ALURDUMAN_OUTREACH_DIR for local tests).
 */

declare(strict_types=1);

header('Content-Type: application/json; charset=UTF-8');
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');

function respond(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    respond(405, ['ok' => false, 'error' => 'Method not allowed.']);
}

// Same-origin check when Origin header is sent by browsers
$origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
$host = (string) ($_SERVER['HTTP_HOST'] ?? '');
if ($origin !== '' && $host !== '') {
    $originHost = (string) parse_url($origin, PHP_URL_HOST);
    $serverHost = strtolower(explode(':', $host)[0]);
    if ($originHost !== '' && strtolower($originHost) !== $serverHost) {
        respond(403, ['ok' => false, 'error' => 'Forbidden origin.']);
    }
}

$outreachDir = getenv('ALURDUMAN_OUTREACH_DIR');
if ($outreachDir === false || trim($outreachDir) === '') {
    $outreachDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'outreach';
}
$outreachDir = rtrim($outreachDir, "/\\");

$configPath = $outreachDir . DIRECTORY_SEPARATOR . 'config.php';
$mailerPath = $outreachDir . DIRECTORY_SEPARATOR . 'mailer.php';
$ratePath = $outreachDir . DIRECTORY_SEPARATOR . 'contact-attempts.json';
$logPath = $outreachDir . DIRECTORY_SEPARATOR . 'inquiries.log';

if (!is_file($configPath) || !is_file($mailerPath)) {
    respond(503, ['ok' => false, 'error' => 'Mail service is not configured.']);
}

$rawBody = (string) file_get_contents('php://input');
$contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
if (str_contains($contentType, 'application/json')) {
    $input = json_decode($rawBody, true);
    if (!is_array($input)) {
        respond(400, ['ok' => false, 'error' => 'Invalid request payload.']);
    }
} else {
    $input = $_POST;
}

// Invisible honeypot — bots filling this get a silent success without sending email
if (trim((string) ($input['companyWebsite'] ?? '')) !== '') {
    respond(200, ['ok' => true]);
}

// Per-IP rate limit: max 5 submissions per 15 minutes
$ipHash = hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
$rateData = is_file($ratePath) ? json_decode((string) @file_get_contents($ratePath), true) : [];
if (!is_array($rateData)) {
    $rateData = [];
}
$cutoff = time() - 900;
$recent = array_values(array_filter($rateData[$ipHash] ?? [], static fn($ts) => (int) $ts >= $cutoff));
if (count($recent) >= 5) {
    respond(429, ['ok' => false, 'error' => 'Too many requests. Please try again in 15 minutes.']);
}

function cleanLine(string $val, int $maxLen): string
{
    $val = preg_replace('/[\r\n\t]+/', ' ', trim($val)) ?? '';
    return mb_substr($val, 0, $maxLen, 'UTF-8');
}

$fullName = cleanLine((string) ($input['fullName'] ?? ''), 120);
$companyName = cleanLine((string) ($input['companyName'] ?? ''), 140);
$workEmail = cleanLine((string) ($input['workEmail'] ?? ''), 160);
$ksaCity = cleanLine((string) ($input['ksaCity'] ?? 'Riyadh'), 80);
$projectDetails = mb_substr(trim((string) ($input['projectDetails'] ?? '')), 0, 4000, 'UTF-8');

$allowedServices = [
    'Cabling & Fiber',
    'Networking & Wi-Fi',
    'CCTV & Access',
    'Servers & AMC',
    'Subcontracting',
];
$rawServices = $input['services'] ?? [];
$services = [];
if (is_array($rawServices)) {
    foreach ($rawServices as $svc) {
        $s = trim((string) $svc);
        if (in_array($s, $allowedServices, true) && !in_array($s, $services, true)) {
            $services[] = $s;
        }
    }
}

if ($fullName === '' || $companyName === '' || !filter_var($workEmail, FILTER_VALIDATE_EMAIL) || mb_strlen($projectDetails, 'UTF-8') < 3) {
    respond(422, ['ok' => false, 'error' => 'Please complete all required fields with a valid email address.']);
}

$config = require $configPath;
require_once $mailerPath;

$tz = new DateTimeZone((string) ($config['timezone'] ?? 'Asia/Riyadh'));
$now = new DateTimeImmutable('now', $tz);
$recipientEmail = trim((string) ($config['reply_to'] ?? $config['from_email'] ?? ''));
if ($recipientEmail === '' || !filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
    respond(503, ['ok' => false, 'error' => 'Recipient address is not configured.']);
}

$servicesText = empty($services) ? 'Not specified' : implode(', ', $services);
$subject = "[Website Quote] {$companyName} - {$fullName} ({$ksaCity})";
$body = implode("\n", [
    'New Quote Request from alurduman.com',
    '====================================',
    "Date:      {$now->format('D, d M Y H:i:s')} AST",
    "Name:      {$fullName}",
    "Company:   {$companyName}",
    "Email:     {$workEmail}",
    "KSA City:  {$ksaCity}",
    "Services:  {$servicesText}",
    '',
    'Project Details / Requirement:',
    '------------------------------',
    $projectDetails,
    '',
    '--',
    'Reply directly to this email to respond to the client.',
]);

$logLine = sprintf(
    "[%s AST] %s | %s | %s | %s | %s\n",
    $now->format('Y-m-d H:i:s'),
    $fullName,
    $companyName,
    $workEmail,
    $ksaCity,
    $servicesText
);

try {
    $mailConfig = $config;
    // Set Reply-To to visitor so hitting Reply responds directly to the client
    $mailConfig['reply_to'] = $workEmail;

    $mailer = new SimpleSmtpMailer($mailConfig);
    $mailer->send($recipientEmail, 'Al Urduman Inquiries', $subject, $body);

    $recent[] = time();
    $rateData[$ipHash] = $recent;
    @file_put_contents($ratePath, json_encode($rateData), LOCK_EX);
    @file_put_contents($logPath, $logLine, FILE_APPEND | LOCK_EX);

    respond(200, ['ok' => true]);
} catch (Throwable $e) {
    @file_put_contents(
        $logPath,
        "[{$now->format('Y-m-d H:i:s')} AST] SMTP_FAIL | {$workEmail} | " . $e->getMessage() . "\n",
        FILE_APPEND | LOCK_EX
    );
    respond(502, ['ok' => false, 'error' => 'Could not deliver message right now. Please email us directly.']);
}
