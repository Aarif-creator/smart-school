/**
 * Standalone Cloudflare Worker (NO GitHub, NO Wrangler, NO build needed).
 *
 * HOW TO DEPLOY:
 *   1. Copy this entire file.
 *   2. Cloudflare Dashboard -> Workers -> Edit code -> Paste -> Deploy.
 *
 * HOW TO ADD A CUSTOMER (Super Easy):
 *   Find the product section below (WaDesk, Smart School, or Addons).
 *   Copy the example line, remove the // at the start, and fill in:
 *     { name: 'Customer Name', domain: 'theirdomain.com', code: 'THEIR-PURCHASE-CODE' },
 *   - Use '*' as domain to allow any domain for that code.
 *   - Do NOT forget the single quotes ' ' and the comma , at the end!
 */

// ============================================================
// 1. WADESK LICENSES (Add WaDesk customers here)
// ============================================================
const WADESK_LICENSES = [
  { name: 'Local Testing', domain: '*', code: 'WADESK-LOCAL-TEST' },
  // { name: 'Customer Name', domain: 'example.com', code: 'WADESK-1111-2222' },
];

// ============================================================
// 2. SMART SCHOOL LICENSES (Add Smart School customers here)
// ============================================================
const SMART_SCHOOL_LICENSES = [
  { name: 'Local Testing', domain: '*', code: 'SMARTSCHOOL-LOCAL-TEST' },
  { name: 'Aarif Local Test', domain: '*', code: 'AARIFCODEMEONLINE' },
  // { name: 'Customer Name', domain: 'school.com', code: 'SMART-1111-2222' },
];

// ============================================================
// 3. ADDONS / OTHER LICENSES (Add Addon customers here)
// ============================================================
const ADDON_LICENSES = [
  // { name: 'Customer Name', domain: 'example.com', code: 'ADDON-1111-2222' },
];

// ============================================================
// 4. LICENSEBOX LICENSES (Add LicenseBox customers here)
// ============================================================
const LICENSEBOX_LICENSES = [
  { name: 'Local Testing', domain: '*', code: 'LICENSEBOX-LOCAL-TEST' },
  // { name: 'Customer Name', domain: 'license.example.com', code: 'LB-1111-2222' },
];

// ============================================================
// 5. SMART SCHOOL ADMIN & TEACHER APP LICENSES
// ============================================================
const SMART_SCHOOL_STAFF_LICENSES = [
  { name: 'Local Testing', domain: '*', code: 'SMARTSCHOOL-STAFF-LOCAL-TEST' },
  { name: 'Aarif Local Test', domain: '*', code: 'AARIFCODEMEONLINE' },
  // { name: 'Customer Name', domain: 'school.com', code: 'STAFF-1111-2222' },
];

const PRODUCT_LICENSES = {
  wadesk: WADESK_LICENSES,
  smart_school: SMART_SCHOOL_LICENSES,
  smartschool: SMART_SCHOOL_LICENSES,
  smart_school_staff: SMART_SCHOOL_STAFF_LICENSES,
  staff_app: SMART_SCHOOL_STAFF_LICENSES,
  addon: ADDON_LICENSES,
  addons: ADDON_LICENSES,
  licensebox: LICENSEBOX_LICENSES,
};

const LOCAL_HOSTS = new Set([
  'localhost',
  '127.0.0.1',
  '::1',
  '0.0.0.0',
  'host.docker.internal',
]);

function normalizeHost(raw) {
  if (!raw || typeof raw !== 'string') return '';
  let host = raw.trim().toLowerCase();
  host = host.replace(/^https?:\/\//, '');
  if (host === '::1' || host.startsWith('[::1]')) return '::1';
  host = host.split('/')[0].split(':')[0];
  return host.replace(/^www\./, '');
}

function isLocalHost(host) {
  if (!host) return false;
  if (LOCAL_HOSTS.has(host)) return true;
  return (
    host.endsWith('.local') ||
    host.endsWith('.localhost') ||
    host.endsWith('.test')
  );
}

function findLicense(code, product = '') {
  const target = code.trim().toLowerCase();
  const prodKey = product.trim().toLowerCase();

  const pools = prodKey && PRODUCT_LICENSES[prodKey]
    ? [PRODUCT_LICENSES[prodKey]]
    : [WADESK_LICENSES, SMART_SCHOOL_LICENSES, SMART_SCHOOL_STAFF_LICENSES, ADDON_LICENSES, LICENSEBOX_LICENSES];

  for (const pool of pools) {
    if (Array.isArray(pool)) {
      for (const item of pool) {
        if (item && String(item.code ?? '').trim().toLowerCase() === target) {
          return item.domain ?? '';
        }
      }
    } else {
      for (const [key, allowed] of Object.entries(pool)) {
        if (key.trim().toLowerCase() === target) {
          return allowed;
        }
      }
    }
  }
  return null;
}

const CORS_HEADERS = {
  'Access-Control-Allow-Origin': '*',
  'Access-Control-Allow-Methods': 'GET, POST, OPTIONS',
  'Access-Control-Allow-Headers': 'Content-Type, Authorization, X-Requested-With',
};

function jsonResponse(payload, status = 200) {
  return new Response(JSON.stringify(payload), {
    status,
    headers: {
      'Content-Type': 'application/json',
      'Cache-Control': 'no-store',
      ...CORS_HEADERS,
    },
  });
}

const INDEX_HTML = "\u003c!DOCTYPE html\u003e\n\u003chtml lang=\"en\"\u003e\n\u003chead\u003e\n    \u003cmeta charset=\"UTF-8\"\u003e\n    \u003cmeta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\"\u003e\n\n    \u003ctitle\u003eCODEMEONLINE | We Are Building Something Better\u003c/title\u003e\n\n    \u003cmeta name=\"description\" content=\"CODEMEONLINE is upgrading its software and digital services. Contact us for software development, AI solutions, websites and business inquiries.\"\u003e\n\n    \u003cmeta name=\"theme-color\" content=\"#ffffff\"\u003e\n    \u003cmeta name=\"robots\" content=\"noindex, follow\"\u003e\n\n    \u003cstyle\u003e\n        :root {\n            --black: #111111;\n            --white: #ffffff;\n            --gray: #666666;\n            --light-gray: #eeeeee;\n            --soft-gray: #f7f7f7;\n        }\n\n        * {\n            margin: 0;\n            padding: 0;\n            box-sizing: border-box;\n        }\n\n        html {\n            scroll-behavior: smooth;\n        }\n\n        body {\n            background: var(--white);\n            color: var(--black);\n            font-family: Arial, Helvetica, sans-serif;\n            -webkit-font-smoothing: antialiased;\n        }\n\n        a {\n            color: inherit;\n        }\n\n        .page {\n            width: 100%;\n            max-width: 1440px;\n            margin: auto;\n            padding: 0 7%;\n        }\n\n        /* HEADER */\n\n        header {\n            min-height: 100px;\n            display: flex;\n            align-items: center;\n            justify-content: space-between;\n            border-bottom: 1px solid var(--light-gray);\n            gap: 20px;\n        }\n\n        .logo {\n            text-decoration: none;\n            font-size: 23px;\n            font-weight: 900;\n            letter-spacing: -1.2px;\n            white-space: nowrap;\n        }\n\n        .logo span {\n            font-weight: 400;\n        }\n\n        .header-label {\n            font-size: 11px;\n            color: var(--gray);\n            letter-spacing: 2px;\n            text-transform: uppercase;\n        }\n\n        /* HERO */\n\n        .hero {\n            min-height: 650px;\n            display: flex;\n            flex-direction: column;\n            justify-content: center;\n            align-items: center;\n            text-align: center;\n            padding: 100px 0 110px;\n        }\n\n        .status {\n            display: inline-flex;\n            align-items: center;\n            gap: 10px;\n            border: 1px solid #dddddd;\n            border-radius: 50px;\n            padding: 11px 17px;\n            margin-bottom: 35px;\n            font-size: 11px;\n            font-weight: 700;\n            letter-spacing: 1.5px;\n            text-transform: uppercase;\n        }\n\n        .status-dot {\n            width: 7px;\n            height: 7px;\n            background: var(--black);\n            border-radius: 50%;\n            animation: pulse 1.8s infinite;\n        }\n\n        h1 {\n            font-size: clamp(42px, 7.2vw, 88px);\n            line-height: 1.02;\n            letter-spacing: -5px;\n            font-weight: 900;\n            margin-bottom: 30px;\n        }\n\n        h1 span {\n            color: #858585;\n        }\n\n        .hero-description {\n            max-width: 610px;\n            color: var(--gray);\n            font-size: 16px;\n            line-height: 1.9;\n            margin-bottom: 35px;\n        }\n\n        .buttons {\n            display: flex;\n            justify-content: center;\n            align-items: center;\n            flex-wrap: wrap;\n            gap: 12px;\n        }\n\n        .button {\n            display: inline-flex;\n            align-items: center;\n            justify-content: center;\n            gap: 10px;\n            min-height: 52px;\n            padding: 0 24px;\n            border: 1px solid var(--black);\n            border-radius: 4px;\n            background: var(--black);\n            color: var(--white);\n            text-decoration: none;\n            font-size: 13px;\n            font-weight: 700;\n            transition: background .2s, color .2s;\n        }\n\n        .button:hover {\n            background: var(--white);\n            color: var(--black);\n        }\n\n        .button-outline {\n            background: var(--white);\n            color: var(--black);\n        }\n\n        .button-outline:hover {\n            background: var(--soft-gray);\n        }\n\n        .hero-note {\n            color: #888888;\n            font-size: 12px;\n            margin-top: 25px;\n        }\n\n        /* SERVICES */\n\n        .services {\n            border-top: 1px solid var(--light-gray);\n            border-bottom: 1px solid var(--light-gray);\n            padding: 55px 0;\n        }\n\n        .section-label {\n            color: #777777;\n            font-size: 11px;\n            letter-spacing: 2px;\n            text-transform: uppercase;\n            margin-bottom: 26px;\n        }\n\n        .service-grid {\n            display: grid;\n            grid-template-columns: repeat(4, minmax(0, 1fr));\n            gap: 15px;\n        }\n\n        .service {\n            padding: 25px 18px;\n            border: 1px solid var(--light-gray);\n            background: var(--white);\n            transition: border-color .2s, transform .2s;\n        }\n\n        .service:hover {\n            border-color: var(--black);\n            transform: translateY(-3px);\n        }\n\n        .service-number {\n            color: #999999;\n            font-size: 11px;\n            margin-bottom: 22px;\n        }\n\n        .service h3 {\n            font-size: 15px;\n            margin-bottom: 10px;\n        }\n\n        .service p {\n            color: var(--gray);\n            font-size: 12px;\n            line-height: 1.8;\n        }\n\n        /* BUSINESS DETAILS */\n\n        .business {\n            padding: 75px 0;\n            display: grid;\n            grid-template-columns: 1fr 1fr;\n            gap: 60px;\n        }\n\n        .business h2 {\n            font-size: clamp(28px, 4vw, 42px);\n            letter-spacing: -1.5px;\n            line-height: 1.15;\n            margin-bottom: 20px;\n        }\n\n        .business-intro {\n            max-width: 430px;\n            color: var(--gray);\n            font-size: 14px;\n            line-height: 1.9;\n        }\n\n        .details {\n            border-top: 1px solid var(--light-gray);\n        }\n\n        .detail-row {\n            display: grid;\n            grid-template-columns: 125px 1fr;\n            gap: 15px;\n            padding: 17px 0;\n            border-bottom: 1px solid var(--light-gray);\n            font-size: 13px;\n            line-height: 1.7;\n            overflow-wrap: anywhere;\n        }\n\n        .detail-label {\n            color: #777777;\n        }\n\n        .detail-value {\n            font-weight: 600;\n        }\n\n        .detail-value a {\n            text-decoration: none;\n        }\n\n        .detail-value a:hover {\n            text-decoration: underline;\n        }\n\n        /* CONTACT */\n\n        .contact {\n            padding: 55px 35px;\n            background: var(--black);\n            color: var(--white);\n            text-align: center;\n        }\n\n        .contact h2 {\n            font-size: clamp(29px, 4vw, 44px);\n            letter-spacing: -1.5px;\n            margin-bottom: 15px;\n        }\n\n        .contact p {\n            color: #bbbbbb;\n            font-size: 14px;\n            line-height: 1.8;\n            margin-bottom: 25px;\n        }\n\n        .contact .button {\n            background: var(--white);\n            border-color: var(--white);\n            color: var(--black);\n        }\n\n        .contact .button:hover {\n            background: transparent;\n            color: var(--white);\n        }\n\n        /* FOOTER */\n\n        footer {\n            display: flex;\n            justify-content: space-between;\n            align-items: center;\n            gap: 20px;\n            padding: 30px 0;\n            color: #777777;\n            font-size: 11px;\n            line-height: 1.8;\n        }\n\n        .footer-links {\n            display: flex;\n            gap: 18px;\n            flex-wrap: wrap;\n        }\n\n        .footer-links a {\n            text-decoration: none;\n        }\n\n        .footer-links a:hover {\n            color: var(--black);\n        }\n\n        @keyframes pulse {\n            50% {\n                opacity: .3;\n            }\n        }\n\n        @media (max-width: 850px) {\n            .page {\n                padding: 0 5%;\n            }\n\n            .hero {\n                min-height: 550px;\n            }\n\n            h1 {\n                letter-spacing: -3px;\n            }\n\n            .service-grid {\n                grid-template-columns: repeat(2, minmax(0, 1fr));\n            }\n\n            .business {\n                grid-template-columns: 1fr;\n                gap: 35px;\n            }\n        }\n\n        @media (max-width: 480px) {\n            header {\n                min-height: 80px;\n            }\n\n            .logo {\n                font-size: 20px;\n            }\n\n            .header-label {\n                font-size: 9px;\n                letter-spacing: 1px;\n                text-align: right;\n            }\n\n            .hero {\n                padding: 85px 0;\n                min-height: auto;\n            }\n\n            h1 {\n                font-size: 43px;\n                letter-spacing: -2.5px;\n            }\n\n            .hero-description {\n                font-size: 14px;\n            }\n\n            .buttons {\n                width: 100%;\n                flex-direction: column;\n            }\n\n            .button {\n                width: 100%;\n                max-width: 320px;\n            }\n\n            .service-grid {\n                gap: 10px;\n            }\n\n            .service {\n                padding: 20px 14px;\n            }\n\n            .business {\n                padding: 55px 0;\n            }\n\n            .detail-row {\n                grid-template-columns: 100px 1fr;\n                gap: 10px;\n                font-size: 12px;\n            }\n\n            .contact {\n                padding: 45px 20px;\n            }\n\n            footer {\n                flex-direction: column;\n                align-items: flex-start;\n            }\n        }\n\n        @media (prefers-reduced-motion: reduce) {\n            *, *::before, *::after {\n                animation: none !important;\n                transition: none !important;\n                scroll-behavior: auto !important;\n            }\n        }\n    \u003c/style\u003e\n\u003c/head\u003e\n\n\u003cbody\u003e\n    \u003cdiv class=\"page\"\u003e\n\n        \u003cheader\u003e\n            \u003ca href=\"https://codemeonline.in/\"\n               class=\"logo\"\n               aria-label=\"CODEMEONLINE\"\u003e\n                CODEME\u003cspan\u003eONLINE\u003c/span\u003e\n            \u003c/a\u003e\n\n            \u003cdiv class=\"header-label\"\u003e\n                Software \u0026 Digital Solutions\n            \u003c/div\u003e\n        \u003c/header\u003e\n\n        \u003cmain\u003e\n            \u003csection class=\"hero\"\u003e\n\n                \u003cdiv class=\"status\"\u003e\n                    \u003cspan class=\"status-dot\"\u003e\u003c/span\u003e\n                    Website Under Maintenance\n                \u003c/div\u003e\n\n                \u003ch1\u003e\n                    We Are Building\u003cbr\u003e\n                    \u003cspan\u003eSomething Better.\u003c/span\u003e\n                \u003c/h1\u003e\n\n                \u003cp class=\"hero-description\"\u003e\n                    We\u0027re upgrading our software, refining our systems,\n                    and working on a better digital experience.\n                    We\u0027re temporarily offline while we make improvements.\n                    Thank you for your patience.\n                \u003c/p\u003e\n\n                \u003cdiv class=\"buttons\"\u003e\n                    \u003ca class=\"button\"\n                       href=\"https://wa.me/917814464642\"\n                       target=\"_blank\"\n                       rel=\"noopener noreferrer\"\u003e\n                        Contact Us on WhatsApp \u0026#8599;\n                    \u003c/a\u003e\n\n                    \u003ca class=\"button button-outline\"\n                       href=\"mailto:codemeonlinehub@gmail.com\"\u003e\n                        Email Our Team \u0026#8599;\n                    \u003c/a\u003e\n                \u003c/div\u003e\n\n                \u003cp class=\"hero-note\"\u003e\n                    Business inquiries are welcome during maintenance.\n                \u003c/p\u003e\n\n            \u003c/section\u003e\n\n            \u003csection class=\"services\"\u003e\n                \u003cdiv class=\"section-label\"\u003e\n                    What We Do\n                \u003c/div\u003e\n\n                \u003cdiv class=\"service-grid\"\u003e\n\n                    \u003carticle class=\"service\"\u003e\n                        \u003cdiv class=\"service-number\"\u003e01 / DEVELOPMENT\u003c/div\u003e\n                        \u003ch3\u003eSoftware \u0026 Web\u003c/h3\u003e\n                        \u003cp\u003eWebsites, applications, custom software and digital products.\u003c/p\u003e\n                    \u003c/article\u003e\n\n                    \u003carticle class=\"service\"\u003e\n                        \u003cdiv class=\"service-number\"\u003e02 / INTELLIGENCE\u003c/div\u003e\n                        \u003ch3\u003eAI \u0026 Automation\u003c/h3\u003e\n                        \u003cp\u003eAI solutions, business workflows and intelligent automation.\u003c/p\u003e\n                    \u003c/article\u003e\n\n                    \u003carticle class=\"service\"\u003e\n                        \u003cdiv class=\"service-number\"\u003e03 / GROWTH\u003c/div\u003e\n                        \u003ch3\u003eDigital Marketing\u003c/h3\u003e\n                        \u003cp\u003eDigital campaigns, search optimization and business growth.\u003c/p\u003e\n                    \u003c/article\u003e\n\n                    \u003carticle class=\"service\"\u003e\n                        \u003cdiv class=\"service-number\"\u003e04 / CREATIVE\u003c/div\u003e\n                        \u003ch3\u003eDesign \u0026 Media\u003c/h3\u003e\n                        \u003cp\u003eBranding, graphic design, video editing and digital experiences.\u003c/p\u003e\n                    \u003c/article\u003e\n\n                \u003c/div\u003e\n            \u003c/section\u003e\n\n            \u003csection class=\"business\"\u003e\n\n                \u003cdiv\u003e\n                    \u003cdiv class=\"section-label\"\u003e\n                        Business Information\n                    \u003c/div\u003e\n\n                    \u003ch2\u003eBuilt for businesses.\u003cbr\u003eDesigned for what\u0027s next.\u003c/h2\u003e\n\n                    \u003cp class=\"business-intro\"\u003e\n                        CODEMEONLINE provides software development,\n                        SaaS solutions, AI services and digital business\n                        solutions. Our team is working on improvements\n                        to serve our clients better.\n                    \u003c/p\u003e\n                \u003c/div\u003e\n\n                \u003cdiv class=\"details\"\u003e\n\n                    \u003cdiv class=\"detail-row\"\u003e\n                        \u003cdiv class=\"detail-label\"\u003eBusiness Name\u003c/div\u003e\n                        \u003cdiv class=\"detail-value\"\u003eCODEMEONLINE\u003c/div\u003e\n                    \u003c/div\u003e\n\n                    \u003cdiv class=\"detail-row\"\u003e\n                        \u003cdiv class=\"detail-label\"\u003eBusiness Type\u003c/div\u003e\n                        \u003cdiv class=\"detail-value\"\u003e\n                            Software Development \u0026 Digital Solutions\n                        \u003c/div\u003e\n                    \u003c/div\u003e\n\n                    \u003cdiv class=\"detail-row\"\u003e\n                        \u003cdiv class=\"detail-label\"\u003eGSTIN\u003c/div\u003e\n                        \u003cdiv class=\"detail-value\"\u003e\n                            03FKEPA4591P1ZW\n                        \u003c/div\u003e\n                    \u003c/div\u003e\n\n                    \u003cdiv class=\"detail-row\"\u003e\n                        \u003cdiv class=\"detail-label\"\u003eRegistered Address\u003c/div\u003e\n                        \u003cdiv class=\"detail-value\"\u003e\n                            Khewat No-127, Rurka Jafrabad Road, Jafrabad, Punjab - 148023\n                        \u003c/div\u003e\n                    \u003c/div\u003e\n\n                    \u003cdiv class=\"detail-row\"\u003e\n                        \u003cdiv class=\"detail-label\"\u003eEmail\u003c/div\u003e\n                        \u003cdiv class=\"detail-value\"\u003e\n                            \u003ca href=\"mailto:codemeonlinehub@gmail.com\"\u003e\n                                codemeonlinehub@gmail.com\n                            \u003c/a\u003e\n                        \u003c/div\u003e\n                    \u003c/div\u003e\n\n                    \u003cdiv class=\"detail-row\"\u003e\n                        \u003cdiv class=\"detail-label\"\u003eWhatsApp\u003c/div\u003e\n                        \u003cdiv class=\"detail-value\"\u003e\n                            \u003ca href=\"https://wa.me/917814464642\"\n                               target=\"_blank\"\n                               rel=\"noopener noreferrer\"\u003e\n                                +91 78144 64642\n                            \u003c/a\u003e\n                        \u003c/div\u003e\n                    \u003c/div\u003e\n\n                    \u003cdiv class=\"detail-row\"\u003e\n                        \u003cdiv class=\"detail-label\"\u003eWebsite\u003c/div\u003e\n                        \u003cdiv class=\"detail-value\"\u003e\n                            \u003ca href=\"https://codemeonline.in/\"\u003e\n                                codemeonline.in\n                            \u003c/a\u003e\n                        \u003c/div\u003e\n                    \u003c/div\u003e\n\n                \u003c/div\u003e\n            \u003c/section\u003e\n\n            \u003csection class=\"contact\"\u003e\n                \u003ch2\u003eNeed Something Built?\u003c/h2\u003e\n\n                \u003cp\u003e\n                    Have a project, business inquiry or support request?\n                    Get in touch with our team while we upgrade our platform.\n                \u003c/p\u003e\n\n                \u003ca class=\"button\"\n                   href=\"https://wa.me/917814464642\"\n                   target=\"_blank\"\n                   rel=\"noopener noreferrer\"\u003e\n                    Let\u0027s Talk on WhatsApp \u0026#8599;\n                \u003c/a\u003e\n            \u003c/section\u003e\n\n        \u003c/main\u003e\n\n        \u003cfooter\u003e\n            \u003cdiv\u003e\n                \u0026copy; \u003cspan id=\"year\"\u003e\u003c/span\u003e CODEMEONLINE.\n                All rights reserved.\n            \u003c/div\u003e\n\n            \u003cdiv class=\"footer-links\"\u003e\n                \u003ca href=\"mailto:codemeonlinehub@gmail.com\"\u003eEmail\u003c/a\u003e\n                \u003ca href=\"https://wa.me/917814464642\"\n                   target=\"_blank\"\n                   rel=\"noopener noreferrer\"\u003eWhatsApp\u003c/a\u003e\n                \u003ca href=\"https://codemeonline.in/\"\u003eWebsite\u003c/a\u003e\n            \u003c/div\u003e\n        \u003c/footer\u003e\n\n    \u003c/div\u003e\n\n    \u003cscript\u003e\n        document.getElementById(\"year\").textContent =\n            new Date().getFullYear();\n    \u003c/script\u003e\n\u003c/body\u003e\n\u003c/html\u003e\n";

export default {
  async fetch(request) {
    const url = new URL(request.url);
    if (url.pathname !== '/api/verify' && url.pathname !== '/api/verify/') {
      if (url.pathname.startsWith('/api/')) {
        return jsonResponse({ ok: false, message: 'API endpoint not found.' }, 404);
      }
      return new Response(INDEX_HTML, { status: 200, headers: { 'Content-Type': 'text/html; charset=UTF-8' } });
    }
    if (request.method === 'OPTIONS') {
      return new Response(null, { status: 204, headers: CORS_HEADERS });
    }

    let code = '';
    let domain = '';
    let product = '';

    if (request.method === 'POST') {
      const contentType = (request.headers.get('content-type') || '').toLowerCase();
      if (contentType.includes('application/x-www-form-urlencoded') || contentType.includes('multipart/form-data')) {
        try {
          const form = await request.formData();
          code = String(form.get('code') ?? url.searchParams.get('code') ?? '');
          domain = String(form.get('domain') ?? url.searchParams.get('domain') ?? '');
          product = String(form.get('product') ?? url.searchParams.get('product') ?? '');
        } catch {
          return jsonResponse({ ok: false, message: 'Invalid form request.' }, 400);
        }
      } else {
        try {
          const body = await request.json();
          code = String(body?.code ?? url.searchParams.get('code') ?? '');
          domain = String(body?.domain ?? url.searchParams.get('domain') ?? '');
          product = String(body?.product ?? url.searchParams.get('product') ?? '');
        } catch {
          return jsonResponse({ ok: false, message: 'Invalid JSON request.' }, 400);
        }
      }
    } else if (request.method === 'GET') {
      code = url.searchParams.get('code') ?? '';
      domain = url.searchParams.get('domain') ?? '';
      product = url.searchParams.get('product') ?? '';
    } else {
      return jsonResponse({ ok: false, message: 'Method not allowed.' }, 405);
    }

    code = code.trim();
    if (!code) {
      return jsonResponse({ ok: false, message: 'Please enter a purchase code.' }, 422);
    }

    const allowed = findLicense(code, product);
    if (allowed === null) {
      return jsonResponse({ ok: false, message: 'Invalid purchase code.' }, 422);
    }

    const host = normalizeHost(domain);

    // On localhost / Docker, any valid purchase code passes without domain lock.
    if (isLocalHost(host) || allowed === '*') {
      return jsonResponse({ ok: true, message: 'Purchase verified.' }, 200);
    }

    const allowedList = (Array.isArray(allowed) ? allowed : String(allowed).split(','))
      .map(normalizeHost)
      .filter(Boolean);

    if (!host || !allowedList.includes(host)) {
      return jsonResponse(
        { ok: false, message: 'This purchase code is not authorized for this domain.' },
        422
      );
    }

    return jsonResponse({ ok: true, message: 'Purchase verified.' }, 200);
  },
};
