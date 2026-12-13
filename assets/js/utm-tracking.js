
(function () {

    'use strict';

    // Prevent duplicate script initialization.
    if (window.AA_UTM_INITIALIZED) return;

    

    const script = document.currentScript;

    if (!script || !script.src) return;

    const SITE_URL = new URL('../../', script.src)
        .href.replace(/\/+$/, '');

    const endpoint = SITE_URL + '/ajax/utm-tracking.php';

    const DEBUG = sessionStorageSafeDebug();

    function sessionStorageSafeDebug() {
        try { return sessionStorage.getItem('aa_utm_debug') === 'yes'; }
        catch (e) { return false; }
    }

    const VISITOR_KEY = 'aa_utm_visitor';
    const CAMPAIGN_KEY = 'aa_utm_campaign';
    const CONSENT_KEY = 'aa_utm_consent';

    const UTM_KEYS = [
        'utm_source',
        'utm_medium',
        'utm_campaign',
        'utm_term',
        'utm_content'
    ];

    const handledClicks = new WeakSet();

    let visitorId = '';

    // ======================================
    // DEBUG
    // ======================================

    function log(...args) { if (DEBUG) console.log("[AA UTM]", ...args); }

    function error(...args) { if (DEBUG) console.error("[AA UTM]", ...args); }

    // ======================================
    // STORAGE
    // ======================================

    function storageGet(key) {

        try {
            return localStorage.getItem(key);
        } catch (e) {
            return null;
        }
    }

    function storageSet(key, value) {

        try {
            localStorage.setItem(key, value);
        } catch (e) { }
    }

    function storageRemove(key) {

        try {
            localStorage.removeItem(key);
        } catch (e) { }
    }

    // ======================================
    // CONSENT
    // ======================================

    if (typeof window.AA_TRACKING_CONSENT !== 'boolean') {

        window.AA_TRACKING_CONSENT =
            storageGet(CONSENT_KEY) === 'yes';
    }

    function allowed() {

        return window.AA_TRACKING_CONSENT === true;
    }

    // Enable tracking only.
    // No automatic page-view request.

    window.aaEnableTracking = function () {

        window.AA_TRACKING_CONSENT = true;

        storageSet(CONSENT_KEY, 'yes');

        getCampaign();

        log('Tracking enabled');

        return true;
    };

    window.aaDisableTracking = function () {

        window.AA_TRACKING_CONSENT = false;

        storageSet(CONSENT_KEY, 'no');

        storageRemove(VISITOR_KEY);
        storageRemove(CAMPAIGN_KEY);

        visitorId = '';

        log('Tracking disabled');
    };

    // ======================================
    // CLEAN TEXT
    // ======================================

    function clean(value, max = 190) {

        return String(value ?? '')
            .replace(/\s+/g, ' ')
            .trim()
            .slice(0, max);
    }

    // ======================================
    // SAFE URL
    // ======================================

    function getUrl(value) {

        if (!value) return null;

        try {

            const url = new URL(value, location.href);

            if (url.origin !== location.origin) {
                return null;
            }

            return url;

        } catch (e) {

            return null;
        }
    }

    function safeUrl(value) {

        const url = getUrl(value);

        return url
            ? clean(url.pathname, 500)
            : '';
    }

    if (!getUrl(endpoint)) return;
    window.AA_UTM_INITIALIZED = true;

    // ======================================
    // VISITOR ID
    // ======================================

    function getVisitor() {

        if (visitorId) return visitorId;

        visitorId = storageGet(VISITOR_KEY) || '';

        if (!/^[a-f0-9]{32}$/.test(visitorId)) {

            const bytes = new Uint8Array(16);

            crypto.getRandomValues(bytes);

            visitorId = Array.from(bytes)
                .map(v => v.toString(16).padStart(2, '0'))
                .join('');

            storageSet(VISITOR_KEY, visitorId);
        }

        return visitorId;
    }

    // ======================================
    // UTM CAMPAIGN
    // ======================================

    function getCampaign() {

        if (!allowed()) return {};

        let saved = {};

        try {

            saved = JSON.parse(
                storageGet(CAMPAIGN_KEY) || '{}'
            ) || {};

        } catch (e) { }

        const params = new URLSearchParams(location.search);

        const incoming = {};

        UTM_KEYS.forEach(key => {

            if (params.has(key)) {

                incoming[key] = clean(
                    params.get(key)
                );
            }
        });

        if (Object.keys(incoming).length) {

            saved = {
                values: incoming,
                expires: Date.now() + 30 * 86400000
            };

            storageSet(
                CAMPAIGN_KEY,
                JSON.stringify(saved)
            );
        }

        return saved.expires > Date.now()
            ? saved.values || {}
            : {};
    }

    // ======================================
    // GET WEBSITE RELATIVE PATH
    // ======================================

    function relativePath(value) {

        const url = getUrl(value);

        if (!url) return '';

        const base = new URL(SITE_URL + '/').pathname;

        return url.pathname.startsWith(base)

            ? url.pathname.slice(base.length)

            : url.pathname.replace(/^\/+/, '');
    }

    // ======================================
    // AUTO DETECT ASTRO DOMAIN
    // ======================================

    function getDomain(value) {

        const url = getUrl(value);

        if (!url) return '';

        const querySlug = url.searchParams.get('slug');

        if (
            querySlug &&
            /^[a-z0-9_-]{1,190}$/i.test(querySlug)
        ) {

            return querySlug.toLowerCase();
        }

        const parts = relativePath(value)
            .split('/')
            .filter(Boolean);

        const routes = [
            'start',
            'plan',
            'report',
            'prediction',
            'coming-soon',
            'coming_soon',
            'upcoming',
            'astro-domain', 'adds-on'
        ];

        for (let i = 0; i < parts.length - 1; i++) {

            if (
                routes.includes(
                    parts[i].toLowerCase()
                )
            ) {

                const slug = parts[i + 1];

                if (/^[a-z0-9_-]{1,190}$/i.test(slug)) {

                    return slug.toLowerCase();
                }
            }
        }

        return '';
    }

    // ======================================
    // ENGLISH TITLE
    // ======================================

    function englishTitle(value) {

        return clean(value)
            .replace(/[-_]+/g, ' ')
            .replace(
                /\b[a-z]/g,
                char => char.toUpperCase()
            );
    }

    // ======================================
    // PAGE NAME
    // ======================================

    function getPageName() {

        const path = relativePath(location.href);

        const route = path
            .split('/')[0]
            .replace(/\.php$/i, '')
            .toLowerCase();

        const pages = {

            '': 'Home Page',

            'index': 'Home Page',

            'start': 'Astrology Service Page',

            'plan': 'Prediction Plan Page',

            'prediction': 'Prediction Page',

            'report': 'Astrology Report Page',

            'coming-soon': 'Coming Soon Page',

            'coming_soon': 'Coming Soon Page',

            'upcoming': 'Coming Soon Page',

            'login': 'Customer Login Page',

            'payment': 'Payment Page',

            'checkout': 'Checkout Page',

            'profile': 'Customer Profile Page',

            'account': 'Customer Account Page',

            'contact': 'Contact Page',

            'about': 'About Page', 'adds-on': 'Add-on Tool Page'
        };

        return pages[route] ||
            englishTitle(route) + ' Page';
    }

    // ======================================
    // BUTTON TEXT
    // ======================================

    function getButtonText(element) {

        return clean(

            element.getAttribute('aria-label') ||

            element.innerText ||

            element.value ||

            element.getAttribute('title') ||

            element.textContent ||

            'Button Click'
        );
    }

    // ======================================
    // AUTOMATIC EVENT DETECTION
    // ======================================

    function detectEvent(element, text, target) {

        const button = text.toLowerCase();

        const classes = String(
            element.getAttribute('class') || ''
        ).toLowerCase();

        const identity = [

            button,

            classes,

            element.id || ''

        ].join(' ').toLowerCase();

        const path = relativePath(target).toLowerCase();
        const explicit = element.getAttribute('data-utm-action') || '';
        if (/^[a-z0-9_]{1,80}$/.test(explicit)) return explicit;
        if (element.closest('#aaLanguageDialog')) return element.type === 'submit' ? 'language_continue_click' : 'language_option_click';
        if (element.closest('#aaDeliveryDialog')) return element.type === 'submit' ? 'delivery_continue_click' : element.classList.contains('aa-delivery-cancel') ? 'delivery_cancel_click' : 'delivery_option_click';
        if (element.closest('#aaDobDialog')) return 'dob_continue_click';
        if (element.closest('#aaErrorDialog')) return 'error_close_click';
        if (element.id === 'aaChangeLanguage') return 'language_change_click';
        if (element.id === 'aaChangeDob') return 'dob_change_click';
        if (/^(payUnlock|payNow|checkout)$/i.test(element.id)) return 'payment_click';
        if (/^(generate|generateAI|generatePrediction)$/i.test(element.id)) return 'generate_prediction_click';

        if (

            element.classList.contains('is-upcoming') ||

            /coming[-_ ]?soon|upcoming|விரைவில்|ഉടൻ/.test(identity) ||

            /^(coming[-_]soon|upcoming)(\/|\.php|$)/.test(path)

        ) {

            return 'upcoming_click';
        }

        if (

            /\bpay\b|payment|checkout|unlock|razorpay|செலுத்த|പണമടയ്ക്ക/.test(identity) ||

            /^(payment|checkout)(\/|\.php|$)/.test(path)

        ) {

            return 'payment_click';
        }

        if (

            /generate|predict now|கணிக்க|கணிப்பு உருவாக்க|പ്രവചനം സൃഷ്ടിക്കുക/.test(button) ||

            /generate|predict-btn/.test(classes + ' ' + element.id)

        ) {

            return 'generate_prediction_click';
        }

        if (

            element.classList.contains('aa-astro-button') ||

            /^(start|plan|prediction)(\/|\.php|$)/.test(path)

        ) {

            return 'service_click';
        }

        if (/login|sign in|signin/.test(identity)) {

            return 'login_click';
        }

        if (/register|sign up/.test(identity)) {

            return 'register_click';
        }

        if (/download/.test(identity)) {

            return 'download_click';
        }

        if (/submit/.test(identity)) {

            return 'submit_click';
        }

        return element.tagName === 'A'

            ? 'link_click'

            : 'button_click';
    }

    // ======================================
    // ENGLISH BUTTON NAME
    // ======================================

    function englishButton(event, original) {

        const labels = {

            upcoming_click: 'Coming Soon',

            service_click: 'Explore Prediction',

            generate_prediction_click: 'Generate Prediction',

            payment_click: 'Pay Now',

            login_click: 'Customer Login',

            register_click: 'Customer Registration',

            download_click: 'Download',

            submit_click: 'Submit'
        };

        return labels[event] ||
            original ||
            'Button Click';
    }

    // ======================================
    // EVENT STATUS
    // ======================================

    function getStatus(event) {

        const statuses = {

            upcoming_click: 'upcoming',

            service_click: 'available',

            payment_click: 'payment_clicked',

            generate_prediction_click: 'generation_clicked'
        };

        return statuses[event] || 'clicked';
    }

    // ======================================
    // ALLOWED JSON DATA
    // ======================================

    function safeData(data) {

        const result = {};

        const keys = [

            'domain',
            'domain_name',
            'page_name',
            'button_text',
            'element_id',
            'element_type',
            'report_id',
            'delivery_time',
            'language',
            'status',
            'section',
            'amount',
            'submitted_mobile'
        ];

        keys.forEach(key => {

            const value = data[key];

            if (

                typeof value === 'string' ||

                typeof value === 'number' ||

                typeof value === 'boolean'

            ) {

                const cleaned = clean(value);

                if (cleaned !== '') {

                    result[key] = cleaned;
                }
            }
        });

        return result;
    }

    // ======================================
    // SINGLE AJAX REQUEST
    // ======================================

    async function sendTracking(payload) {

        const body = JSON.stringify(payload);

        log('Sending tracking request:', payload.event_name);

        try {

            const response = await fetch(endpoint, {

                method: 'POST',

                credentials: 'same-origin',

                keepalive: true,

                cache: 'no-store',

                headers: {

                    'Content-Type': 'application/json',

                    'Accept': 'application/json'
                },

                body: body
            });

            const raw = await response.text();

            let result;

            try {

                result = JSON.parse(raw);

            } catch (e) {

                error('Invalid PHP JSON response');

                return {
                    success: false,
                    status: response.status,
                     message: 'Invalid JSON response'
                };
            }

            log('HTTP Status:', response.status);

            if (response.ok && result.success === true) {

                log('DATABASE SAVED SUCCESSFULLY');

                return result;
            }

            error('DATABASE SAVE FAILED', response.status);

            return {

                success: false,

                status: response.status,

                message: result.message || 'Tracking failed'
            };

        } catch (e) {

            error('AJAX failed:', e.message);

            return {

                success: false,

                message: 'AJAX request failed'
            };
        }
    }

    // ======================================
    // COMMON TRACKING FUNCTION
    // ======================================

    window.utm_tracking = async function (

        eventName,

        buttonName = '',

        data = {}

    ) {

        if (!allowed()) {

            return {

                success: false,

                message: 'Tracking consent required'
            };
        }

        try {

            if (

                !data ||

                typeof data !== 'object' ||

                Array.isArray(data)

            ) {

                data = {};
            }

            const event = clean(eventName, 80);

            if (!/^[a-z0-9_]{1,80}$/.test(event)) {

                return {

                    success: false,

                    message: 'Invalid event name'
                };
            }

            const domain =

                data.domain ||

                getDomain(data.target_url) ||

                getDomain(location.href);

            const payload = {

                visitor_id: getVisitor(),

                event_name: event,

                page_url: safeUrl(location.href),

                button_name: clean(buttonName),

                target_url: safeUrl(data.target_url),

                utm: getCampaign(),

                event_data: safeData({

                    ...data,

                    page_name: getPageName(),

                    domain: domain,

                    domain_name: englishTitle(domain),

                    status: data.status || getStatus(event)
                })
            };

            return await sendTracking(payload);

        } catch (e) {

            error('Tracking failed:', e.message);

            return {
                success: false,
                message: 'Tracking failed'
            };
        }
    };

    // ======================================
    // ONE CLICK = ONE TRACKING REQUEST
    // ======================================

    document.addEventListener('click', function (e) {

        if (!allowed()) return;

        if (handledClicks.has(e)) return;

        const element = e.target instanceof Element

            ? e.target.closest('.utm_tracking, #aaLanguageDialog button, #aaDeliveryDialog button, #aaDobDialog button, #aaErrorDialog button, .aa-checkout-dialog button, #aaChangeLanguage, #aaChangeDob, #printReport, #aaLeaveReport, #resumeReport')

            : null;

        if (!element) return;
        if (!e.isTrusted) return;
        if (element.closest('form.utm_mobile_tracking') && element.type === 'submit') return;

        if (

            element.disabled ||

            element.getAttribute('aria-disabled') === 'true'

        ) {

            return;
        }

        // Mark this click as handled.
        handledClicks.add(e);

        const text = getButtonText(element);

        const target = element.getAttribute('href') || '';

        const event = detectEvent(

            element,

            text,

            target
        );

        const domain =

            getDomain(target) ||

            getDomain(location.href);

        window.utm_tracking(

            event,

            text,

            {

                target_url: target,

                domain: domain,

                button_text: text,

                element_id: element.id || '',

                element_type: element.tagName.toLowerCase(),

                status: getStatus(event),

                section: event.startsWith('addon_') ? 'addon_tools' : element.classList.contains('aa-astro-button')

                    ? 'astro_services'

                    : 'customer_website'
            }
        );

        // No preventDefault.
        // No navigation delay.
        // No automatic page-view tracking.
        // No duplicate AJAX request.

    }, true);

    // ======================================
    // MANUAL TEST
    // ======================================

    window.aaUtmStatus = function () {
        return {
            initialized: window.AA_UTM_INITIALIZED === true,
            consent: allowed(),
            endpoint: endpoint,
            trackingButtons: document.querySelectorAll('.utm_tracking').length,
            debug: DEBUG
        };
    };

    window.utm_tracking_test = function () {

        

        return window.utm_tracking(

            'test_click',

            'AJAX Connection Test',

            {
                section: 'testing',
                status: 'test'
            }
        );
    };
    // ======================================
    // COMMON MOBILE FORM TRACKING
    // ======================================

    const submittingForms = new WeakSet();
    const LOGIN_PENDING = 'aa_utm_login_pending';
    window.aaUtmLoginPending = function () {
        if (!allowed()) return;
        try { sessionStorage.setItem(LOGIN_PENDING, 'yes'); } catch (e) {}
    };
    async function syncLoginIdentity() {
        if (!allowed() || !/^plan(?:\/|\.php|$)/i.test(relativePath(location.href))) return;
        try {
            if (sessionStorage.getItem(LOGIN_PENDING) !== 'yes') return;
            const result = await window.utm_tracking('login_identity_sync', 'Customer Login', {
                section: 'customer_login', status: 'authenticated'
            });
            if (result && result.success === true) sessionStorage.removeItem(LOGIN_PENDING);
        } catch (e) {}
    }


    document.addEventListener('submit', async function (e) {

        const form = e.target;

        if (!(form instanceof HTMLFormElement)) return;

        if (!form.classList.contains('utm_mobile_tracking')) return;

        if (!allowed()) return;

        e.preventDefault();

        if (submittingForms.has(form)) return;

        submittingForms.add(form);

        const mobile = form.querySelector('[name="mobile"]')
            ?.value.trim() || '';

        const code = form.querySelector('[name="country_code"]')
            ?.value.trim() || '91';

        const button = e.submitter ||
            form.querySelector('button[type="submit"]');

        if (button) button.disabled = true;

        try {

            if (
                /^[1-9][0-9]{0,2}$/.test(code) &&
                /^[0-9]{4,11}$/.test(mobile) &&
                (code + mobile).length <= 15 &&
                (code !== '91' || /^[6-9][0-9]{9}$/.test(mobile))
            ) {

                await Promise.race([
                    window.utm_tracking(
                        'mobile_login_click',
                        button
                            ? getButtonText(button)
                            : 'Continue to prediction',
                        {
                            submitted_mobile: '+' + code + mobile,
                            section: 'customer_login',
                            status: 'mobile_submitted'
                        }
                    ),
                    new Promise(resolve => setTimeout(resolve, 3000))
                ]);

            }

        } finally {

            window.aaUtmLoginPending();
            HTMLFormElement.prototype.submit.call(form);

        }

    }, true);
    // ======================================
    // INITIALIZATION
    // ======================================

    // Remember incoming UTM campaign without
    // sending a page-view request.

    if (allowed()) {

        getCampaign();
    }

    syncLoginIdentity();

    log('UTM Tracking initialized');

    log('Tracking Class: .utm_tracking');

    log('Automatic Page View: Disabled');

    log('Consent Enabled:', allowed());

    log('AJAX Endpoint:', endpoint);

})();
