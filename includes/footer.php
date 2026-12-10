<?php
require_once __DIR__ . '/../config/website-theme.php';
websiteThemeStyles();
$aaFooterName = websiteName();
$aaFooterHome = websiteHome();
$aaFooterPages = websitePages('footer');
$aaFooterEmail = trim((string)getSiteSetting('email_address', ''));
$aaFooterMobile = trim((string)getSiteSetting('mobile_number', ''));
?>
<style>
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
        letter-spacing: 0
    }

    .aa-footer * {
        box-sizing: border-box
    }

    .aa-footer .aa-foot-grid {
        max-width: 1160px;
        margin: auto;
        display: grid;
        grid-template-columns: minmax(0, 2fr) minmax(0, 1fr) minmax(0, 1fr);
        gap: 28px
    }

    .aa-footer .aa-foot-brand {
        display: flex;
        align-items: center;
        gap: 10px;
        color: var(--aa-footer-heading);
        font-weight: 750;
        text-decoration: none;
        letter-spacing: 1px;
        overflow-wrap: anywhere
    }

    .aa-footer img {
        width: 42px;
        height: 42px;
        flex-shrink: 0;
        object-fit: contain;
        border-radius: 50%
    }

    .aa-footer h3 {
        font-family: inherit;
        font-size: 14px;
        color: var(--aa-footer-heading);
        margin: 0 0 10px
    }

    .aa-footer p {
        margin: 10px 0;
        color: var(--aa-footer-text);
        font-size: 13px;
        overflow-wrap: anywhere
    }

    .aa-footer .aa-foot-links a {
        display: block;
        width: fit-content;
        max-width: 100%;
        color: var(--aa-footer-link);
        text-decoration: none;
        margin: 6px 0;
        overflow-wrap: anywhere
    }

    .aa-footer a:hover {
        text-decoration: underline;
        color: var(--aa-footer-hover)
    }

    .aa-footer .aa-foot-bottom {
        max-width: 1160px;
        margin: 24px auto 0;
        padding-top: 14px;
        border-top: 1px solid var(--aa-footer-border);
        display: flex;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        font-size: 12px
    }

    @media(max-width:600px) {
        footer.aa-footer {
            padding: 22px 16px 14px
        }

        .aa-footer .aa-foot-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px
        }

        .aa-footer .aa-foot-about {
            grid-column: 1/-1
        }

        .aa-footer .aa-foot-bottom {
            margin-top: 16px;
            flex-direction: column;
            gap: 4px
        }
    }
</style>
<footer class="aa-footer">
    <div class="aa-foot-grid">
        <div class="aa-foot-about"><a class="aa-foot-brand" href="<?= h($aaFooterHome) ?>"><img src="<?= h(customerLogo()) ?>" alt="" loading="lazy"><?= h($aaFooterName) ?></a>
            <p>Explore your birth chart and traditional Vedic astrology interpretations.</p>
        </div>
        <div class="aa-foot-links">
            <h3>Quick links</h3><a href="<?= h($aaFooterHome) ?>">Home</a><a href="<?= h(websiteReportUrl()) ?>">Get My Report →</a><?php foreach ($aaFooterPages as $aaPage): ?><a href="<?= h(websitePageUrl((string)$aaPage['slug'])) ?>"><?= h((string)$aaPage['title']) ?></a><?php endforeach; ?>
        </div>
        <div class="aa-foot-links">
            <h3>Information</h3>
            <?php if (filter_var($aaFooterEmail, FILTER_VALIDATE_EMAIL)): ?><a href="<?= h('mailto:' . $aaFooterEmail) ?>"><?= h($aaFooterEmail) ?></a><?php endif; ?><?php if ($aaFooterMobile !== ''): ?><p><?= h($aaFooterMobile) ?></p><?php endif; ?>
        </div>
    </div>
    <div class="aa-foot-bottom"><span>© <?= date('Y') ?> <?= h($aaFooterName) ?>. All rights reserved.</span><span>Traditional interpretations, not a guarantee of future events.</span></div>
</footer>

<script src="<?= SITE_URL ?>/assets/js/utm-tracking.js?v=<?= filemtime($_SERVER['DOCUMENT_ROOT'] . parse_url(SITE_URL, PHP_URL_PATH) . '/assets/js/utm-tracking.js') ?>" defer></script>