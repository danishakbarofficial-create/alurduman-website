/* ==========================================================================
   Al Urduman — Clean Bilingual Config & Interactive Logic
   ========================================================================== */

/**
 * CONTACT_CONFIG:
 * Add your KSA phone / WhatsApp number here anytime (e.g., '+966 5X XXX XXXX'
 * and '9665XXXXXXXX'). When empty, only email & quote form are displayed.
 */
const CONTACT_CONFIG = {
  email: 'info@alurduman.com',
  phone: '+966 50 268 4940',
  whatsapp: '966502684940'
};

const TRANSLATIONS = {
  en: {
    pageTitle: 'Al Urduman | IT Networking, Cabling, CCTV & Maintenance in Saudi Arabia',
    'brand.name': 'Al Urduman',
    'brand.tag': 'IT & Security Services • KSA',
    'nav.services': 'Services',
    'nav.brands': 'Brands',
    'nav.who': 'Who We Help',
    'nav.contact': 'Contact',
    'nav.cta': 'Request a Quote',
    'hero.eyebrow': 'Saudi Arabia • Onsite & Remote IT Support',
    'hero.title': 'IT Networking, Cabling, CCTV & Maintenance Across Saudi Arabia',
    'hero.subtitle': 'We install, configure, fix, and maintain your business IT & security systems—so your team stays online without downtime.',
    'hero.ctaPrimary': 'Request a Quote',
    'hero.ctaSecondary': 'View Services',
    'hero.glassTitle': 'CORE CAPABILITIES',
    'hero.glassPill': 'KSA • ONSITE & AMC',
    'hero.glassFooter': 'Riyadh • Jeddah • Dammam • Nationwide KSA',
    'hero.scroll': 'SCROLL',
    'trust.t1Label': 'Coverage',
    'trust.t1Val': 'Nationwide KSA',
    'trust.t2Label': 'Operations',
    'trust.t2Val': 'Sat – Thu | 9 AM – 6 PM',
    'trust.t3Label': 'Delivery',
    'trust.t3Val': 'Onsite & Remote',
    'trust.t4Label': 'Platforms',
    'trust.t4Val': 'Multi-Vendor Support',
    'services.eyebrow': 'What We Do',
    'services.title': 'Four Core IT & Security Services',
    'services.subtitle': 'Clear, hands-on engineering for offices, warehouses, retail, and contractors across KSA.',
    's1.title': 'Structured Cabling & Fiber',
    's1.desc': 'Cat6A & fiber installation, splicing, patch-panel cleanup, and Fluke/OTDR certification for offices and warehouses.',
    's2.title': 'Networking, Wi-Fi & Firewalls',
    's2.desc': 'Enterprise switches, fast office Wi-Fi, and secure firewall setup, troubleshooting, and security audits.',
    's3.title': 'CCTV & Access Control',
    's3.desc': 'MOI-compliant cameras, VMS recording, biometric door access systems, and ongoing camera maintenance.',
    's4.title': 'Servers, Backup & IT AMC',
    's4.desc': 'Server setup, VMware/Proxmox virtualization, Veeam backups, and Annual Maintenance Contracts (AMC).',
    'brands.eyebrow': 'Brands We Work With',
    'brands.title': 'Global Brands & Solutions',
    'brands.subtitle': 'We supply, install, configure, troubleshoot, and maintain genuine multi-brand hardware and software across KSA.',
    'brands.colCat': 'Category',
    'brands.colBrands': 'Brands & Solutions',
    'brands.tabAll': 'All Brands',
    'brands.cat1': 'Networking & Wi-Fi',
    'brands.cat2': 'Telephony & AV',
    'brands.cat3': 'Cabling & Fiber',
    'brands.cat4': 'Passive Items',
    'brands.cat5': 'Batteries & UPS',
    'brands.cat6': 'CCTV & Access Control',
    'brands.cat6Short': 'CCTV & Access',
    'brands.cat7': 'Firewalls & Servers',
    'brands.cat8': 'Software & Licensing',
    'brands.tagNetSrv': 'Networking & Servers',
    'brands.passiveList': 'Copper Patch Panels · Fiber Patch Panels · Closures · Faceplates · Modules',
    'brands.softwareList': 'Microsoft Licenses · ERP · CRM · Antivirus · Customized Software',
    'brands.p1': 'Copper Patch Panels',
    'brands.p2': 'Fiber Patch Panels',
    'brands.p3': 'Closures',
    'brands.p4': 'Faceplates',
    'brands.p5': 'Modules',
    'brands.sw1': 'Licenses',
    'brands.sw2': 'ERP',
    'brands.sw3': 'CRM',
    'brands.sw4': 'Antivirus',
    'brands.sw5': 'Customized Software',
    'brands.note': 'We supply genuine equipment and software licenses with official warranty, and also maintain existing multi-brand systems under AMC.',
    'who.eyebrow': 'Who We Help',
    'who.title': 'Built for Companies, Contractors & IT Resellers',
    'who.w1Title': 'Offices & Companies',
    'who.w1Desc': 'New office IT setup, network/CCTV issue fixing, and SLA-backed Annual Maintenance Contracts (AMC).',
    'who.w2Title': 'MEP & Fit-Out Contractors',
    'who.w2Desc': 'Structured cabling, Fluke/OTDR testing, and CCTV/Access Control subcontracting ready for consultant handover.',
    'who.w3Title': 'IT Resellers',
    'who.w3Desc': 'White-label onsite installation, device configuration, and technical support under your brand.',
    'contact.eyebrow': 'Contact Us',
    'contact.title': 'Need IT Installation, Fixes or AMC in KSA?',
    'contact.subtitle': 'Tell us what you need or email us directly—our engineers will respond promptly.',
    'contact.coverageLabel': 'Riyadh Office',
    'contact.coverageValue': 'Prince Abdulmohsin Bin Abdulaziz St., Al Malaz, Riyadh',
    'contact.coverageDesc': 'Serving Riyadh, Jeddah, Dammam & Nationwide KSA (Onsite & Remote)',
    'contact.emailLabel': 'Email',
    'contact.sendEmail': 'Send Email',
    'contact.copyEmail': 'Copy Email',
    'contact.hours': 'Sat – Thu | 9:00 AM – 6:00 PM AST',
    'contact.phoneLabel': 'Direct Phone / WhatsApp',
    'contact.callNow': 'Call',
    'contact.waButton': 'WhatsApp',
    'form.cardTitle': 'Request a Quote',
    'form.cardSub': 'Direct to our KSA engineering desk',
    'form.cardTag': 'SAT – THU',
    'form.nameLabel': 'Your Name',
    'form.namePlaceholder': 'e.g., Eng. Ahmed Al-Harbi',
    'form.companyLabel': 'Company',
    'form.companyPlaceholder': 'Company name',
    'form.emailLabel': 'Work Email',
    'form.emailPlaceholder': 'name@company.com',
    'form.cityLabel': 'KSA City',
    'form.cityRiyadh': 'Riyadh',
    'form.cityJeddah': 'Jeddah',
    'form.cityEastern': 'Dammam / Khobar',
    'form.cityWest': 'Makkah / Madinah',
    'form.cityOther': 'Other KSA',
    'form.servicesLabel': 'Services Needed (Optional)',
    'form.chip1': 'Cabling & Fiber',
    'form.chip2': 'Networking & Wi-Fi',
    'form.chip3': 'CCTV & Access',
    'form.chip4': 'Servers & AMC',
    'form.chip5': 'Subcontracting',
    'form.detailsLabel': 'How Can We Help?',
    'form.detailsPlaceholder': 'Share your project scope, approximate points/devices, or existing brands (Cisco, Fortinet, CommScope, Axis, Veeam)...',
    'form.hint': 'Sent directly to info@alurduman.com',
    'form.submit': 'Send Request',
    'form.sending': 'Sending...',
    'footer.desc': 'IT networking, structured cabling, fiber optics, CCTV, access control, and annual maintenance contracts (AMC) across Saudi Arabia.',
    'footer.linkedin': 'Follow on LinkedIn',
    'footer.servicesTitle': 'Services',
    'footer.navTitle': 'Company',
    'footer.contactTitle': 'Contact',
    'footer.cities': 'Prince Abdulmohsin Bin Abdulaziz St., Al Malaz, Riyadh, KSA',
    'footer.backTop': 'Back to top ↑',
    'footer.copy': '© 2026 Al Urduman. All rights reserved.',
    toastCopiedEmail: 'Email copied: info@alurduman.com',
    toastCopiedSummary: 'Request summary copied to clipboard.',
    formErrorRequired: 'Please complete all required fields with a valid email address.',
    formSuccessMsg: 'Thank you! Your request has been sent directly to info@alurduman.com. Our team will respond shortly.',
    formFallbackMsg: 'Direct delivery could not be completed right now. Please open your email app or copy the summary below and send it to info@alurduman.com.',
    openEmailBtn: 'Open Email App',
    copySummaryBtn: 'Copy Request Summary'
  },
  ar: {
    pageTitle: 'الأردمان | تمديد الشبكات، الواي فاي، كاميرات المراقبة وعقود الصيانة في السعودية',
    'brand.name': 'الأردمان',
    'brand.tag': 'خدمات الشبكات والأنظمة الأمنية • السعودية',
    'nav.services': 'الخدمات',
    'nav.brands': 'العلامات التجارية',
    'nav.who': 'لمن نقدم خدماتنا',
    'nav.contact': 'تواصل معنا',
    'nav.cta': 'اطلب عرض سعر',
    'hero.eyebrow': 'المملكة العربية السعودية • دعم فني ميداني وعن بُعد',
    'hero.title': 'تمديد الشبكات، الواي فاي، كاميرات المراقبة وعقود الصيانة في السعودية',
    'hero.subtitle': 'نقوم بتركيب وبرمجة وإصلاح وصيانة أنظمة تقنية المعلومات والأمن لمنشأتكم — لتبقى أعمالكم متصلة دون انقطاع.',
    'hero.ctaPrimary': 'اطلب عرض سعر',
    'hero.ctaSecondary': 'استعرض الخدمات',
    'hero.glassTitle': 'الخدمات الأساسية',
    'hero.glassPill': 'ميداني وعقود AMC',
    'hero.glassFooter': 'الرياض • جدة • الدمام • جميع مناطق المملكة',
    'hero.scroll': 'تصفح',
    'trust.t1Label': 'التغطية',
    'trust.t1Val': 'جميع مناطق المملكة',
    'trust.t2Label': 'أوقات العمل',
    'trust.t2Val': 'السبت – الخميس | 9 ص – 6 م',
    'trust.t3Label': 'التنفيذ',
    'trust.t3Val': 'ميداني وعن بُعد',
    'trust.t4Label': 'الأنظمة',
    'trust.t4Val': 'دعم متعدد العلامات',
    'services.eyebrow': 'ماذا نقدم',
    'services.title': 'أربع خدمات أساسية في الشبكات والأمن',
    'services.subtitle': 'تنفيذ عملي وواضح للشركات والمستودعات والمتاجر والمقاولين في جميع أنحاء المملكة.',
    's1.title': 'تمديد الشبكات والألياف البصرية',
    's1.desc': 'تمديد كابلات Cat6A والألياف البصرية، اللحام، تنظيم الباتش بانل، وفحص الاعتماد عبر Fluke و OTDR.',
    's2.title': 'الشبكات والواي فاي وجدران الحماية',
    's2.desc': 'برمجة السويتشات، توفير تغطية واي فاي سريعة، وتجهيز وإصلاح جدران الحماية والتدقيق الأمني.',
    's3.title': 'كاميرات المراقبة والتحكم بالدخول',
    's3.desc': 'تركيب كاميرات متوافقة مع MOI، أنظمة التسجيل VMS، أجهزة البصمة، وعقود صيانة الكاميرات.',
    's4.title': 'الخوادم والنسخ الاحتياطي وعقود AMC',
    's4.desc': 'تجهيز الخوادم، أنظمة VMware/Proxmox، النسخ الاحتياطي Veeam، وعقود الصيانة السنوية (AMC).',
    'brands.eyebrow': 'العلامات التجارية والأنظمة',
    'brands.title': 'العلامات التجارية والحلول التي ندعمها',
    'brands.subtitle': 'نقوم بتوريد وتركيب وبرمجة وصيانة الأجهزة الأصلية والبرمجيات متعددة العلامات في جميع أنحاء المملكة.',
    'brands.colCat': 'الفئة',
    'brands.colBrands': 'العلامات التجارية والحلول',
    'brands.tabAll': 'جميع العلامات',
    'brands.cat1': 'الشبكات والواي فاي',
    'brands.cat2': 'الهواتف الشبكية والاجتماعات',
    'brands.cat3': 'الكابلات والألياف البصرية',
    'brands.cat4': 'مستلزمات الكابلات والربط',
    'brands.cat5': 'البطاريات وأنظمة الطاقة UPS',
    'brands.cat6': 'كاميرات المراقبة والتحكم بالدخول',
    'brands.cat6Short': 'الكاميرات والدخول',
    'brands.cat7': 'جدران الحماية والخوادم',
    'brands.cat8': 'البرمجيات والتراخيص',
    'brands.tagNetSrv': 'الشبكات والخوادم',
    'brands.passiveList': 'باتش بانل نحاسي · باتش بانل فايبر · صناديق لحام الألياف · مخارج الشبكة (Faceplates) · وحدات الربط (Modules)',
    'brands.softwareList': 'تراخيص مايكروسوفت · أنظمة ERP · أنظمة CRM · مكافحة الفيروسات · برمجيات مخصصة',
    'brands.p1': 'باتش بانل نحاسي',
    'brands.p2': 'باتش بانل فايبر',
    'brands.p3': 'صناديق لحام الألياف',
    'brands.p4': 'مخارج الشبكة (Faceplates)',
    'brands.p5': 'وحدات الربط (Modules)',
    'brands.sw1': 'تراخيص مايكروسوفت',
    'brands.sw2': 'أنظمة ERP',
    'brands.sw3': 'أنظمة CRM',
    'brands.sw4': 'مكافحة الفيروسات',
    'brands.sw5': 'برمجيات مخصصة',
    'brands.note': 'نوفر الأجهزة الأصلية وتراخيص البرمجيات بضمان رسمي، كما نقدم عقود صيانة سنوية (AMC) للأنظمة القائمة.',
    'who.eyebrow': 'لمن نقدم خدماتنا',
    'who.title': 'خدمات مصممة للشركات والمقاولين وموردي الأجهزة',
    'who.w1Title': 'المكاتب والشركات',
    'who.w1Desc': 'تجهيز تقنية المعلومات للمكاتب الجديدة، إصلاح أعطال الشبكة والكاميرات، وعقود الصيانة السنوية (AMC).',
    'who.w2Title': 'مقاولو الـ MEP والتجهيز الداخلي',
    'who.w2Desc': 'تنفيذ الكابلات، فحص Fluke و OTDR، وتركيب الكاميرات والتحكم بالدخول بشكل جاهز لتسليم الاستشاري.',
    'who.w3Title': 'موردو تقنية المعلومات',
    'who.w3Desc': 'خدمات تركيب وبرمجة ميدانية ودعم فني باسمكم التجاري (White-Label).',
    'contact.eyebrow': 'تواصل معنا',
    'contact.title': 'هل تحتاجون تركيب شبكات أو إصلاحات أو عقد صيانة في السعودية؟',
    'contact.subtitle': 'أخبرونا بما تحتاجونه أو راسلونا مباشرة — سيتواصل معكم مهندسونا فوراً.',
    'contact.coverageLabel': 'مكتب الرياض',
    'contact.coverageValue': 'شارع الأمير عبدالمحسن بن عبدالعزيز، حي الملز، الرياض',
    'contact.coverageDesc': 'نخدم الرياض وجدة والدمام وكافة مناطق المملكة (ميدانياً وعن بُعد)',
    'contact.emailLabel': 'البريد الإلكتروني',
    'contact.sendEmail': 'إرسال بريد إلكتروني',
    'contact.copyEmail': 'نسخ البريد',
    'contact.hours': 'السبت – الخميس | 9:00 صباحاً – 6:00 مساءً',
    'contact.phoneLabel': 'الهاتف / الواتساب المباشر',
    'contact.callNow': 'اتصال',
    'contact.waButton': 'واتساب',
    'form.cardTitle': 'اطلب عرض سعر',
    'form.cardSub': 'مباشرةً إلى الفريق الهندسي في المملكة',
    'form.cardTag': 'السبت – الخميس',
    'form.nameLabel': 'الاسم الكامل',
    'form.namePlaceholder': 'مثال: م. أحمد الحربي',
    'form.companyLabel': 'الشركة',
    'form.companyPlaceholder': 'اسم المنشأة',
    'form.emailLabel': 'البريد الإلكتروني للعمل',
    'form.emailPlaceholder': 'name@company.com',
    'form.cityLabel': 'المدينة في السعودية',
    'form.cityRiyadh': 'الرياض',
    'form.cityJeddah': 'جدة',
    'form.cityEastern': 'الدمام / الخبر',
    'form.cityWest': 'مكة / المدينة',
    'form.cityOther': 'مدينة أخرى',
    'form.servicesLabel': 'الخدمات المطلوبة (اختياري)',
    'form.chip1': 'الكابلات والألياف',
    'form.chip2': 'الشبكات والواي فاي',
    'form.chip3': 'الكاميرات والدخول',
    'form.chip4': 'الخوادم و AMC',
    'form.chip5': 'تنفيذ بالباطن',
    'form.detailsLabel': 'كيف يمكننا مساعدتكم؟',
    'form.detailsPlaceholder': 'اذكر تفاصيل المشروع أو عدد النقاط التقريبي أو الأنظمة الحالية (Cisco، Fortinet، CommScope، Axis، Veeam)...',
    'form.hint': 'يُرسل مباشرةً إلى info@alurduman.com',
    'form.submit': 'إرسال الطلب',
    'form.sending': 'جاري الإرسال...',
    'footer.desc': 'خدمات الشبكات، تمديد الكابلات والألياف البصرية، كاميرات المراقبة، التحكم بالدخول، وعقود الصيانة السنوية (AMC) في المملكة العربية السعودية.',
    'footer.linkedin': 'تابعنا على LinkedIn',
    'footer.servicesTitle': 'الخدمات',
    'footer.navTitle': 'الشركة',
    'footer.contactTitle': 'التواصل',
    'footer.cities': 'شارع الأمير عبدالمحسن بن عبدالعزيز، حي الملز، الرياض',
    'footer.backTop': 'العودة للأعلى ↑',
    'footer.copy': '© 2026 الأردمان (Al Urduman). جميع الحقوق محفوظة.',
    toastCopiedEmail: 'تم نسخ البريد: info@alurduman.com',
    toastCopiedSummary: 'تم نسخ ملخص الطلب بنجاح.',
    formErrorRequired: 'يرجى تعبئة جميع الحقول المطلوبة وإدخال بريد إلكتروني صحيح.',
    formSuccessMsg: 'شكراً لتواصلكم! تم إرسال طلبكم بنجاح مباشرةً إلى info@alurduman.com وسيتواصل معكم فريقنا قريباً.',
    formFallbackMsg: 'تعذر الإرسال المباشر حالياً. يمكنك فتح تطبيق البريد أو نسخ الملخص أدناه وإرساله إلى info@alurduman.com.',
    openEmailBtn: 'فتح تطبيق البريد',
    copySummaryBtn: 'نسخ ملخص الطلب'
  }
};

let currentLang = 'en';
let lastInquirySummary = '';

function t(key) {
  return (TRANSLATIONS[currentLang] && TRANSLATIONS[currentLang][key]) || TRANSLATIONS.en[key] || key;
}

function showToast(message) {
  const toastEl = document.getElementById('toast');
  if (!toastEl) return;
  toastEl.textContent = message;
  toastEl.classList.add('show');
  window.clearTimeout(showToast._timer);
  showToast._timer = window.setTimeout(() => {
    toastEl.classList.remove('show');
  }, 3000);
}

function applyLanguage(lang) {
  currentLang = lang === 'ar' ? 'ar' : 'en';
  document.documentElement.lang = currentLang;
  document.documentElement.dir = currentLang === 'ar' ? 'rtl' : 'ltr';
  document.title = t('pageTitle');

  const toggleLabel = document.getElementById('langToggleLabel');
  if (toggleLabel) {
    toggleLabel.textContent = currentLang === 'ar' ? 'English' : 'العربية';
  }

  document.querySelectorAll('[data-i18n]').forEach((el) => {
    const key = el.getAttribute('data-i18n');
    const val = t(key);
    if (val) {
      el.textContent = val;
    }
  });

  document.querySelectorAll('[data-i18n-placeholder]').forEach((el) => {
    const key = el.getAttribute('data-i18n-placeholder');
    const val = t(key);
    if (val) {
      el.setAttribute('placeholder', val);
    }
  });

  try {
    localStorage.setItem('alurduman_lang', currentLang);
  } catch (e) {
    // Ignore restricted storage contexts
  }
}

function setupContactConfig() {
  const emailDisplay = document.getElementById('emailDisplay');
  if (emailDisplay && CONTACT_CONFIG.email) {
    emailDisplay.textContent = CONTACT_CONFIG.email;
  }

  const phoneCard = document.getElementById('phoneContactCard');
  const phoneDisplay = document.getElementById('phoneDisplay');
  const phoneActions = document.getElementById('phoneActions');
  const floatingWa = document.getElementById('floatingWa');

  const hasPhone = Boolean(CONTACT_CONFIG.phone && CONTACT_CONFIG.phone.trim());
  const hasWa = Boolean(CONTACT_CONFIG.whatsapp && CONTACT_CONFIG.whatsapp.trim());

  if ((hasPhone || hasWa) && phoneCard && phoneDisplay && phoneActions) {
    phoneCard.style.display = 'block';
    phoneDisplay.textContent = hasPhone ? CONTACT_CONFIG.phone.trim() : '+' + CONTACT_CONFIG.whatsapp.replace(/\D/g, '');
    phoneActions.innerHTML = '';

    if (hasPhone) {
      const callLink = document.createElement('a');
      callLink.className = 'btn btn-outline btn-sm';
      callLink.href = 'tel:' + CONTACT_CONFIG.phone.replace(/\s+/g, '');
      callLink.setAttribute('data-i18n', 'contact.callNow');
      callLink.textContent = t('contact.callNow');
      phoneActions.appendChild(callLink);

      const footerPhone = document.getElementById('footerPhoneItem');
      if (footerPhone) {
        footerPhone.style.display = 'block';
        footerPhone.innerHTML = '';
        const fpLink = document.createElement('a');
        fpLink.href = 'tel:' + CONTACT_CONFIG.phone.replace(/\s+/g, '');
        fpLink.textContent = CONTACT_CONFIG.phone.trim();
        footerPhone.appendChild(fpLink);
      }
    }

    if (hasWa) {
      const cleanWa = CONTACT_CONFIG.whatsapp.replace(/\D/g, '');
      const waText = encodeURIComponent('Assalamu Alaikum Al Urduman team, I would like to inquire about your IT and security services in KSA.');
      const waHref = 'https://wa.me/' + cleanWa + '?text=' + waText;
      const waLink = document.createElement('a');
      waLink.className = 'btn btn-wa btn-sm';
      waLink.href = waHref;
      waLink.target = '_blank';
      waLink.rel = 'noopener noreferrer';
      waLink.innerHTML = '<svg width="15" height="15" viewBox="0 0 32 32" fill="currentColor" aria-hidden="true"><path d="M16.01 3.2c-7.07 0-12.8 5.73-12.8 12.8 0 2.26.59 4.46 1.71 6.4L3.2 28.8l6.58-1.72a12.76 12.76 0 0 0 6.23 1.62h.01c7.06 0 12.79-5.73 12.79-12.8 0-3.42-1.33-6.64-3.75-9.05A12.72 12.72 0 0 0 16.01 3.2zm0 23.34h-.01a10.6 10.6 0 0 1-5.41-1.48l-.39-.23-3.9 1.02 1.04-3.8-.25-.4a10.59 10.59 0 0 1-1.63-5.65c0-5.86 4.77-10.63 10.64-10.63 2.84 0 5.51 1.11 7.52 3.12a10.56 10.56 0 0 1 3.11 7.52c0 5.87-4.77 10.63-10.62 10.63zm5.83-7.96c-.32-.16-1.89-.93-2.18-1.04-.29-.11-.51-.16-.72.16-.21.32-.83 1.04-1.01 1.25-.19.21-.37.24-.69.08-.32-.16-1.35-.5-2.57-1.59-.95-.85-1.59-1.9-1.78-2.22-.19-.32-.02-.49.14-.65.14-.14.32-.37.48-.56.16-.19.21-.32.32-.53.11-.21.05-.4-.03-.56-.08-.16-.72-1.73-.99-2.37-.26-.62-.52-.54-.72-.55h-.61c-.21 0-.56.08-.85.4-.29.32-1.12 1.09-1.12 2.66 0 1.57 1.15 3.09 1.31 3.31.16.21 2.26 3.45 5.47 4.83.76.33 1.36.53 1.82.68.77.24 1.47.21 2.02.13.62-.09 1.89-.77 2.16-1.52.27-.75.27-1.39.19-1.52-.08-.13-.29-.21-.61-.37z"/></svg>';
      const waSpan = document.createElement('span');
      waSpan.setAttribute('data-i18n', 'contact.waButton');
      waSpan.textContent = t('contact.waButton');
      waLink.appendChild(waSpan);
      phoneActions.appendChild(waLink);

      if (floatingWa) {
        floatingWa.href = waHref;
        floatingWa.classList.add('active');
      }
    }
  }
}

function initInteractions() {
  const header = document.querySelector('.site-header');
  if (header) {
    const syncHeader = () => {
      header.classList.toggle('scrolled', window.scrollY > 10);
    };
    syncHeader();
    window.addEventListener('scroll', syncHeader, { passive: true });
  }

  const langToggle = document.getElementById('langToggle');
  if (langToggle) {
    langToggle.addEventListener('click', () => {
      applyLanguage(currentLang === 'en' ? 'ar' : 'en');
    });
  }

  const menuToggle = document.getElementById('menuToggle');
  const mobileDrawer = document.getElementById('mobileDrawer');
  if (menuToggle && mobileDrawer) {
    const closeDrawer = () => {
      mobileDrawer.classList.remove('open');
      mobileDrawer.setAttribute('aria-hidden', 'true');
      menuToggle.setAttribute('aria-expanded', 'false');
    };

    menuToggle.addEventListener('click', () => {
      const isOpen = mobileDrawer.classList.toggle('open');
      mobileDrawer.setAttribute('aria-hidden', String(!isOpen));
      menuToggle.setAttribute('aria-expanded', String(isOpen));
    });

    mobileDrawer.querySelectorAll('a').forEach((link) => {
      link.addEventListener('click', closeDrawer);
    });
  }

  // Option 2 interactive brand category tabs
  const opt2 = document.getElementById('brandsOpt2');
  if (opt2) {
    const tabs = opt2.querySelectorAll('.b2-tab');
    const tiles = opt2.querySelectorAll('.b2-tile');
    const grid = document.getElementById('b2Grid');
    const extras = document.getElementById('b2Extras');
    const extraBoxes = opt2.querySelectorAll('.b2-extra-box');

    tabs.forEach((btn) => {
      btn.addEventListener('click', () => {
        const cat = btn.getAttribute('data-cat');
        tabs.forEach((b) => b.classList.toggle('active', b === btn));

        let visibleTiles = 0;
        tiles.forEach((tile) => {
          const cats = (tile.getAttribute('data-cats') || '').split(' ');
          const show = cat === 'all' || cats.includes(cat);
          tile.classList.toggle('hidden', !show);
          if (show) visibleTiles++;
        });
        if (grid) grid.classList.toggle('hidden', visibleTiles === 0);

        let visibleExtras = 0;
        extraBoxes.forEach((box) => {
          const key = box.getAttribute('data-extra');
          const show = cat === 'all' || cat === key;
          box.classList.toggle('hidden', !show);
          if (show) visibleExtras++;
        });
        if (extras) {
          extras.classList.toggle('hidden', visibleExtras === 0);
          extras.classList.toggle('single', visibleExtras === 1);
        }
      });
    });
  }

  const copyEmailBtn = document.getElementById('copyEmailBtn');
  if (copyEmailBtn) {
    copyEmailBtn.addEventListener('click', async () => {
      try {
        await navigator.clipboard.writeText(CONTACT_CONFIG.email);
        showToast(t('toastCopiedEmail'));
      } catch (e) {
        showToast(CONTACT_CONFIG.email);
      }
    });
  }

  const form = document.getElementById('inquiryForm');
  const feedback = document.getElementById('formFeedback');
  const submitBtn = document.getElementById('submitBtn');
  if (form && feedback) {
    form.addEventListener('submit', async (e) => {
      e.preventDefault();

      const fullName = form.fullName.value.trim();
      const companyName = form.companyName.value.trim();
      const workEmail = form.workEmail.value.trim();
      const ksaCity = form.ksaCity ? form.ksaCity.value : 'Riyadh';
      const projectDetails = form.projectDetails.value.trim();
      const companyWebsite = form.companyWebsite ? form.companyWebsite.value.trim() : '';
      const services = Array.from(form.querySelectorAll('input[name="services"]:checked')).map((el) => el.value);

      const emailValid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(workEmail);
      if (!fullName || !companyName || !emailValid || projectDetails.length < 3) {
        feedback.className = 'form-feedback visible error';
        feedback.innerHTML = '';
        const errEl = document.createElement('div');
        errEl.setAttribute('data-i18n', 'formErrorRequired');
        errEl.textContent = t('formErrorRequired');
        feedback.appendChild(errEl);
        return;
      }

      lastInquirySummary = [
        'Al Urduman - Quote Request (alurduman.com)',
        '------------------------------------------',
        `Name:     ${fullName}`,
        `Company:  ${companyName}`,
        `Email:    ${workEmail}`,
        `City:     ${ksaCity}`,
        `Services: ${services.length ? services.join(', ') : 'Not specified'}`,
        '',
        'Requirement:',
        projectDetails
      ].join('\n');

      const btnLabel = submitBtn ? submitBtn.querySelector('[data-i18n]') : null;
      if (submitBtn) {
        submitBtn.disabled = true;
      }
      if (btnLabel) {
        btnLabel.textContent = t('form.sending');
      }

      let delivered = false;
      try {
        const res = await fetch('contact.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
          body: JSON.stringify({
            fullName,
            companyName,
            workEmail,
            ksaCity,
            services,
            projectDetails,
            companyWebsite
          })
        });
        const data = await res.json().catch(() => ({}));
        if (res.ok && data && data.ok === true) {
          delivered = true;
        }
      } catch (err) {
        delivered = false;
      } finally {
        if (submitBtn) {
          submitBtn.disabled = false;
        }
        if (btnLabel) {
          btnLabel.textContent = t('form.submit');
        }
      }

      if (delivered) {
        form.reset();
        feedback.className = 'form-feedback visible success';
        feedback.innerHTML = '';
        const msgEl = document.createElement('div');
        msgEl.setAttribute('data-i18n', 'formSuccessMsg');
        msgEl.textContent = t('formSuccessMsg');
        feedback.appendChild(msgEl);
        return;
      }

      // Graceful fallback if direct SMTP endpoint is unavailable
      const subject = encodeURIComponent(`[KSA Request] ${companyName} - ${fullName} (${ksaCity})`);
      const body = encodeURIComponent(lastInquirySummary);
      feedback.className = 'form-feedback visible error';
      feedback.innerHTML = '';

      const msgEl = document.createElement('div');
      msgEl.setAttribute('data-i18n', 'formFallbackMsg');
      msgEl.textContent = t('formFallbackMsg');
      feedback.appendChild(msgEl);

      const copyWrap = document.createElement('div');
      copyWrap.className = 'inquiry-copy-wrap';

      const mailLink = document.createElement('a');
      mailLink.className = 'btn btn-primary btn-sm';
      mailLink.href = `mailto:${CONTACT_CONFIG.email}?subject=${subject}&body=${body}`;
      mailLink.setAttribute('data-i18n', 'openEmailBtn');
      mailLink.textContent = t('openEmailBtn');
      copyWrap.appendChild(mailLink);

      const copyBtn = document.createElement('button');
      copyBtn.type = 'button';
      copyBtn.className = 'btn btn-outline btn-sm';
      copyBtn.setAttribute('data-i18n', 'copySummaryBtn');
      copyBtn.textContent = t('copySummaryBtn');
      copyBtn.addEventListener('click', async () => {
        try {
          await navigator.clipboard.writeText(lastInquirySummary);
          showToast(t('toastCopiedSummary'));
        } catch (err) {
          showToast(t('toastCopiedSummary'));
        }
      });
      copyWrap.appendChild(copyBtn);
      feedback.appendChild(copyWrap);
    });
  }
}

document.addEventListener('DOMContentLoaded', () => {
  setupContactConfig();
  initInteractions();

  let savedLang = 'en';
  try {
    const stored = localStorage.getItem('alurduman_lang');
    if (stored === 'ar' || stored === 'en') {
      savedLang = stored;
    }
  } catch (e) {
    // Ignore restricted storage contexts
  }

  applyLanguage(savedLang);
});
