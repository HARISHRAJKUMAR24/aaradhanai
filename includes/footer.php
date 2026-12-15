<?php

require_once __DIR__ . '/../config/website-theme.php';

websiteThemeStyles();

// ==========================================
// WEBSITE SETTINGS
// ==========================================

$aaFooterName = websiteName();
$aaFooterHome = websiteHome();
$aaFooterPages = websitePages('footer');

$aaFooterEmail = trim((string)getSiteSetting('email_address', ''));
$aaFooterMobile = trim((string)getSiteSetting('mobile_number', ''));
$aaFooterWhatsapp = trim((string)getSiteSetting('whatsapp_number', ''));

// ==========================================
// MOBILE & WHATSAPP
// ==========================================

$aaFooterPhone = preg_replace(
    '/[^0-9+]/',
    '',
    $aaFooterMobile
);

$aaFooterWhatsappNumber = preg_replace(
    '/[^0-9]/',
    '',
    $aaFooterWhatsapp
);

$aaFooterWhatsappUrl = '';

if (
    preg_match(
        '/^[1-9][0-9]{7,14}$/D',
        $aaFooterWhatsappNumber
    )
) {
    $aaFooterWhatsappUrl =
        'https://wa.me/' . $aaFooterWhatsappNumber;
}

// ==========================================
// SOCIAL MEDIA SETTINGS
// ==========================================

$aaFooterSocialConfig = [

    'instagram_url' => [
        'name' => 'Instagram',
        'icon' => 'bi-instagram',
        'class' => 'instagram',
        'hosts' => ['instagram.com']
    ],

    'facebook_url' => [
        'name' => 'Facebook',
        'icon' => 'bi-facebook',
        'class' => 'facebook',
        'hosts' => ['facebook.com', 'fb.com']
    ],

    'youtube_url' => [
        'name' => 'YouTube',
        'icon' => 'bi-youtube',
        'class' => 'youtube',
        'hosts' => ['youtube.com', 'youtu.be']
    ],

    'twitter_url' => [
        'name' => 'X (Twitter)',
        'icon' => 'bi-twitter-x',
        'class' => 'twitter',
        'hosts' => ['x.com', 'twitter.com']
    ]

];

$aaFooterSocialLinks = [];

// ==========================================
// VALIDATE SOCIAL MEDIA URLS
// ==========================================

foreach ($aaFooterSocialConfig as $aaKey => $aaSocial) {

    $aaUrl = trim(
        (string)getSiteSetting($aaKey, '')
    );

    if (
        $aaUrl === '' ||
        !filter_var($aaUrl, FILTER_VALIDATE_URL)
    ) {
        continue;
    }

    $aaParts = parse_url($aaUrl);

    if (
        !$aaParts ||
        strtolower($aaParts['scheme'] ?? '') !== 'https' ||
        empty($aaParts['host']) ||
        isset($aaParts['user']) ||
        isset($aaParts['pass']) ||
        isset($aaParts['port'])
    ) {
        continue;
    }

    $aaHost = strtolower($aaParts['host']);

    $aaAllowed = false;

    foreach ($aaSocial['hosts'] as $aaDomain) {

        if (
            $aaHost === $aaDomain ||
            str_ends_with($aaHost, '.' . $aaDomain)
        ) {
            $aaAllowed = true;
            break;
        }
    }

    if (!$aaAllowed) {
        continue;
    }

    $aaSocial['url'] = $aaUrl;

    $aaFooterSocialLinks[] = $aaSocial;
}

// ==========================================
// ADD WHATSAPP SOCIAL ICON
// ==========================================

if ($aaFooterWhatsappUrl !== '') {

    $aaFooterSocialLinks[] = [
        'name' => 'WhatsApp',
        'icon' => 'bi-whatsapp',
        'class' => 'whatsapp',
        'url' => $aaFooterWhatsappUrl
    ];
}

?>

<style>
    /* ======================================
       FOOTER BASE
    ====================================== */

    footer.aa-footer {
        background: var(--aa-footer-bg);
        color: var(--aa-footer-text);
        border-top: 1px solid var(--aa-footer-border);
        padding: 32px 5% 16px;
        font-family: var(--aa-footer-font);
        font-weight: var(--aa-footer-weight);
        font-size: 14px;
        line-height: 1.6;
        text-align: left;
        letter-spacing: 0;
    }

    .aa-footer * {
        box-sizing: border-box;
    }

    /* ======================================
       FOOTER GRID
    ====================================== */

    .aa-footer .aa-foot-grid {
        max-width: 1160px;
        margin: auto;
        display: grid;
        grid-template-columns:
            minmax(0, 1.6fr) minmax(0, 1fr) minmax(0, 1.3fr);
        gap: 32px;
        align-items: start;
    }

    /* ======================================
       BRAND
    ====================================== */

    .aa-footer .aa-foot-brand {
        display: flex;
        align-items: center;
        gap: 10px;
        color: var(--aa-footer-heading);
        font-weight: 750;
        text-decoration: none;
        letter-spacing: 1px;
        overflow-wrap: anywhere;
    }

    .aa-footer .aa-foot-brand img {
        width: 44px;
        height: 44px;
        flex-shrink: 0;
        object-fit: contain;
        border-radius: 50%;
    }

    .aa-footer h3 {
        font-family: inherit;
        font-size: 14px;
        font-weight: 700;
        color: var(--aa-footer-heading);
        margin: 0 0 14px;
    }

    .aa-footer p {
        margin: 10px 0;
        color: var(--aa-footer-text);
        font-size: 13px;
        overflow-wrap: anywhere;
    }

    /* ======================================
       QUICK LINKS
    ====================================== */

    .aa-footer .aa-foot-links a {
        display: block;
        width: fit-content;
        max-width: 100%;
        color: var(--aa-footer-link);
        text-decoration: none;
        margin: 8px 0;
        overflow-wrap: anywhere;
        font-size: 13px;
        transition: color .2s ease;
    }

    .aa-footer a:hover {
        color: var(--aa-footer-hover);
    }

    .aa-footer .aa-foot-links a:hover {
        text-decoration: underline;
    }

    /* ======================================
       CONTACT INFORMATION
    ====================================== */

    .aa-footer .aa-foot-contact {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .aa-footer .aa-foot-contact-item {
        display: flex;
        align-items: center;
        gap: 10px;
        color: var(--aa-footer-link);
        text-decoration: none;
        min-width: 0;
        font-size: 13px;
        line-height: 1.5;
    }

    .aa-footer .aa-foot-contact-item i {
        width: 18px;
        flex: 0 0 18px;
        font-size: 16px;
        text-align: center;
    }

    .aa-footer .aa-foot-contact-item span {
        min-width: 0;
        overflow-wrap: anywhere;
    }

    .aa-footer .aa-foot-contact-item small {
        display: block;
        color: var(--aa-footer-text);
        font-size: 11px;
        margin-bottom: 2px;
        opacity: .8;
    }

    .aa-footer .aa-foot-contact-item:hover {
        color: var(--aa-footer-hover);
    }

    /* ======================================
       SOCIAL MEDIA
    ====================================== */

    .aa-footer .aa-foot-social {
        margin-top: 20px;
    }

    .aa-footer .aa-foot-social-title {
        color: var(--aa-footer-heading);
        font-size: 12px;
        font-weight: 700;
        margin-bottom: 10px;
    }

    .aa-footer .aa-foot-social-list {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 9px;
    }

    .aa-footer .aa-foot-social-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 39px;
        height: 39px;
        flex: 0 0 39px;
        border: 1px solid var(--aa-footer-border);
        border-radius: 10px;
        background: transparent;
        color: var(--aa-footer-link);
        text-decoration: none !important;
        font-size: 17px;
        line-height: 1;
        transition:
            background .2s ease,
            color .2s ease,
            transform .2s ease,
            border-color .2s ease;
    }

    .aa-footer .aa-foot-social-link:hover {
        color: #fff;
        transform: translateY(-3px);
        border-color: transparent;
    }

    .aa-footer .aa-foot-social-link.instagram:hover {
        background: linear-gradient(135deg,
                #f9ce34,
                #ee2a7b,
                #6228d7);
    }

    .aa-footer .aa-foot-social-link.facebook:hover {
        background: #1877f2;
    }

    .aa-footer .aa-foot-social-link.youtube:hover {
        background: #ff0000;
    }

    .aa-footer .aa-foot-social-link.twitter:hover {
        background: #111111;
    }

    .aa-footer .aa-foot-social-link.whatsapp:hover {
        background: #128c4b;
    }

    .aa-footer a:focus-visible {
        outline: 2px solid var(--aa-footer-hover);
        outline-offset: 3px;
    }

    /* ======================================
       COPYRIGHT
    ====================================== */

    .aa-footer .aa-foot-bottom {
        max-width: 1160px;
        margin: 26px auto 0;
        padding-top: 14px;
        border-top: 1px solid var(--aa-footer-border);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        font-size: 12px;
    }
.aa-footer .aa-foot-social-link i {
    display: inline-block !important;
    font-family: "bootstrap-icons" !important;
    font-size: 20px !important;
    font-style: normal !important;
    font-weight: normal !important;
    line-height: 1 !important;
    color: inherit !important;
    opacity: 1 !important;
    visibility: visible !important;
}

.aa-footer .aa-foot-social-link i::before {
    display: inline-block !important;
    font-family: "bootstrap-icons" !important;
}
    /* ======================================
       TABLET
    ====================================== */

    @media (max-width: 900px) {

        .aa-footer .aa-foot-grid {
            gap: 22px;
        }

    }

    /* ======================================
       MOBILE
    ====================================== */

    @media (max-width: 600px) {

        footer.aa-footer {
            padding: 24px 16px 16px;
        }

        .aa-footer .aa-foot-grid {
            grid-template-columns:
                repeat(2, minmax(0, 1fr));
            gap: 24px 14px;
        }

        .aa-footer .aa-foot-about {
            grid-column: 1 / -1;
            padding-bottom: 18px;
            border-bottom:
                1px solid var(--aa-footer-border);
        }

        .aa-footer .aa-foot-brand img {
            width: 40px;
            height: 40px;
        }

        .aa-footer .aa-foot-social {
            margin-top: 15px;
        }

        .aa-footer .aa-foot-social-list {
            gap: 8px;
        }

        .aa-footer .aa-foot-social-link {
            width: 42px;
            height: 42px;
            flex-basis: 42px;
            font-size: 17px;
        }

        .aa-footer .aa-foot-contact {
            gap: 12px;
        }

        .aa-footer .aa-foot-contact-item {
            align-items: flex-start;
            gap: 7px;
            font-size: 12px;
        }

        .aa-footer .aa-foot-contact-item i {
            width: 15px;
            flex-basis: 15px;
            font-size: 14px;
        }

        .aa-footer .aa-foot-links a {
            font-size: 12px;
        }

        .aa-footer .aa-foot-bottom {
            margin-top: 20px;
            flex-direction: column;
            align-items: flex-start;
            gap: 6px;
            font-size: 11px;
        }

    }

    @media (prefers-reduced-motion: reduce) {

        .aa-footer a {
            transition: none !important;
        }

        .aa-footer .aa-foot-social-link:hover {
            transform: none;
        }

    }
</style>
<link rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.1/font/bootstrap-icons.min.css">

<footer class="aa-footer">

    <div class="aa-foot-grid">

        <!-- ==============================
             BRAND & SOCIAL MEDIA
        =============================== -->

        <div class="aa-foot-about">

            <a
                class="aa-foot-brand"
                href="<?= h($aaFooterHome) ?>">

                <img
                    src="<?= h(customerLogo()) ?>"
                    alt=""
                    loading="lazy">

                <?= h($aaFooterName) ?>

            </a>

            <p>
                Explore your birth chart and
                traditional Vedic astrology interpretations.
            </p>

            <?php if (!empty($aaFooterSocialLinks)): ?>

                <div class="aa-foot-social">

                    <div class="aa-foot-social-title">
                        Follow Us
                    </div>

                    <div class="aa-foot-social-list">

                        <?php foreach ($aaFooterSocialLinks as $aaSocial): ?>

                            <a
                                class="aa-foot-social-link <?= h($aaSocial['class']) ?> utm_tracking"
                                href="<?= h($aaSocial['url']) ?>"
                                target="_blank"
                                rel="noopener noreferrer"
                                aria-label="<?= h($aaSocial['name']) ?>"
                                title="<?= h($aaSocial['name']) ?>"
                                data-utm-track="footer_social_<?= h($aaSocial['class']) ?>"
                                data-utm-action="footer_social_click"
                                data-section="footer">

                                <i
                                    class="bi <?= h($aaSocial['icon']) ?>"
                                    aria-hidden="true"></i>

                            </a>

                        <?php endforeach; ?>

                    </div>

                </div>

            <?php endif; ?>

        </div>

        <!-- ==============================
             QUICK LINKS
        =============================== -->

        <div class="aa-foot-links">

            <h3>Quick links</h3>

            <a href="<?= h($aaFooterHome) ?>">
                Home
            </a>

            <a href="<?= h(websiteReportUrl()) ?>">
                Get My Report →
            </a>

            <?php foreach ($aaFooterPages as $aaPage): ?>

                <a href="<?= h(websitePageUrl((string)$aaPage['slug'])) ?>">

                    <?= h((string)$aaPage['title']) ?>

                </a>

            <?php endforeach; ?>

        </div>

        <!-- ==============================
             CONTACT INFORMATION
        =============================== -->

        <div>

            <h3>Information</h3>

            <div class="aa-foot-contact">

                <!-- EMAIL -->

                <?php if (filter_var($aaFooterEmail, FILTER_VALIDATE_EMAIL)): ?>

                    <a
                        class="aa-foot-contact-item utm_tracking"
                        href="<?= h('mailto:' . $aaFooterEmail) ?>"
                        data-utm-track="footer_email"
                        data-utm-action="footer_email_click">

                        <i class="bi bi-envelope" aria-hidden="true"></i>

                        <span>
                            <small>Email Address</small>
                            <?= h($aaFooterEmail) ?>
                        </span>

                    </a>

                <?php endif; ?>

                <!-- MOBILE -->

                <?php if (preg_match('/^\+?[0-9]{6,15}$/D', $aaFooterPhone)): ?>

                    <a
                        class="aa-foot-contact-item utm_tracking"
                        href="<?= h('tel:' . $aaFooterPhone) ?>"
                        data-utm-track="footer_mobile"
                        data-utm-action="footer_mobile_click">

                        <i class="bi bi-telephone" aria-hidden="true"></i>

                        <span>
                            <small>Mobile Number</small>
                            <?= h($aaFooterMobile) ?>
                        </span>

                    </a>

                <?php endif; ?>

                <!-- WHATSAPP -->

                <?php if ($aaFooterWhatsappUrl !== ''): ?>

                    <a
                        class="aa-foot-contact-item utm_tracking"
                        href="<?= h($aaFooterWhatsappUrl) ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                        data-utm-track="footer_whatsapp"
                        data-utm-action="footer_whatsapp_click">

                        <i class="bi bi-whatsapp" aria-hidden="true"></i>

                        <span>
                            <small>WhatsApp</small>
                            <?= h($aaFooterWhatsapp) ?>
                        </span>

                    </a>

                <?php endif; ?>

            </div>

        </div>

    </div>

    <!-- ==============================
         COPYRIGHT & DISCLAIMER
    =============================== -->

    <div class="aa-foot-bottom">

        <span>
            © <?= date('Y') ?>
            <?= h($aaFooterName) ?>.
            All rights reserved.
        </span>

        <span>
            Traditional interpretations,
            not a guarantee of future events.
        </span>

    </div>

</footer>

<script
    src="<?= h(rtrim(SITE_URL, '/')) ?>/assets/js/utm-tracking.js?v=<?= h((string)($utmVersion ?? '1')) ?>"
    defer></script>