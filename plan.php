<?php

require_once __DIR__ . '/config/autoload.php';
require_once __DIR__ . '/config/website-theme.php';
require_once __DIR__ . '/config/customer-auth.php';

header('Cache-Control: no-store, private');

$slug = is_string($_GET['slug'] ?? null)
    ? trim($_GET['slug'])
    : '';

$d = customerFindAstroDomain($db, $slug);

// Only active and published services are allowed.
if (
    !$d ||
    (int) ($d['status'] ?? 0) !== 1 ||
    ($d['publish_status'] ?? '') !== 'published'
) {
    header(
        'Location: ' . rtrim(SITE_URL, '/') . '/',
        true,
        302
    );

    exit;
}

// Require a valid remembered customer profile before rendering the form.
$customer = caUser($db);
if (!$customer) {
    header('Location: ' . rtrim(SITE_URL, '/') . '/start/' . rawurlencode($d['slug']), true, 302);
    exit;
}

$config = [

    'general' => [

        'name' => $d['name'],

        'short_description' =>
        $d['short_description'] ?? '',

        'languages' => json_decode(
            $d['languages'] ?? '[]',
            true
        ) ?? []

    ],

    'form_config' => json_decode(
        $d['form_config'] ?? '[]',
        true
    ) ?? [],

    'design_config' => json_decode(
        $d['design_config'] ?? '{}',
        true
    ) ?? [],

    'topics_config' => json_decode(
        $d['topics_config'] ?? '[]',
        true
    ) ?? [],

    'ai_config' => [
        'configured' => true
    ],

    'system_prompt' => 'Server-side'

];

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
        content="width=device-width, initial-scale=1">

    <title><?= h($d['name']) ?> | AARADHANAI</title>

    <link rel="icon"
        href="<?= h(customerFavicon()) ?>">

    <link rel="stylesheet"
        href="<?= h(SITE_URL) ?>/assets/css/style.css">

    <link rel="stylesheet"
        href="<?= h(SITE_URL) ?>/assets/css/report.css">

    <!-- Form Builder Design -->
    <link rel="stylesheet"
        href="<?= h(SITE_URL) ?>/assets/css/horoscope-wizard.css?v=3">

    <script src="https://cdn.jsdelivr.net/npm/astronomy-engine@2.1.19/astronomy.browser.min.js"></script>
    <?php websiteThemeStyles(); ?>
    <script src="https://checkout.razorpay.com/v1/checkout.js" defer></script>
    <style>
        :root {
            --wine: var(--aa-primary);
            --dk: var(--aa-nav-start);
            --gold: var(--aa-secondary);
            --gl: var(--aa-nav-text);
            --paper: var(--aa-surface);
            --ink: var(--aa-paragraph);
            --muted: var(--aa-paragraph);
            --mut: var(--aa-paragraph);
            --line: var(--aa-border)
        }

        body {
            margin: 0;
            background: var(--aa-background);
            color: var(--aa-paragraph);
            font-family: var(--aa-paragraph-font);
            font-weight: var(--aa-paragraph-weight)
        }

        .aa-plan .intro h1,
        .aa-plan .report-section-title {
            color: var(--aa-heading);
            font-family: var(--aa-heading-font);
            font-weight: var(--aa-heading-weight)
        }

        .aa-plan h2,
        .aa-plan h3,
        .aa-plan .eyebrow,
        .aa-plan .step strong {
            color: var(--aa-subheading);
            font-family: var(--aa-subheading-font);
            font-weight: var(--aa-subheading-weight)
        }

        .aa-plan p,
        .aa-plan .note,
        .aa-plan label,
        .aa-plan table,
        .aa-plan input,
        .aa-plan select,
        .aa-plan textarea {
            font-family: var(--aa-paragraph-font);
            font-weight: var(--aa-paragraph-weight);
            color: var(--aa-paragraph)
        }

        .aa-plan .panel,
        .aa-plan .guide {
            background-color: var(--aa-surface);
            border-color: var(--aa-border)
        }

        .aa-plan input,
        .aa-plan select,
        .aa-plan textarea {
            border-color: var(--aa-border)
        }

        .aa-plan .breadcrumb a,
        .aa-plan .report-toolbar a {
            color: var(--aa-primary)
        }

        .aa-plan .btn {
            background: var(--aa-button-bg);
            color: var(--aa-button-text);
            border-color: var(--aa-button-border);
            font-family: var(--aa-button-font);
            font-weight: var(--aa-button-weight)
        }

        .aa-plan .cover {
            background: var(--aa-nav-bg);
            color: var(--aa-nav-text)
        }

        .aa-plan .cover h1 {
            color: var(--aa-nav-text);
            font-family: var(--aa-heading-font);
            font-weight: var(--aa-heading-weight)
        }

        .aa-plan .cover .note,
        .aa-plan .cover .report-kicker {
            color: var(--aa-nav-text) !important
        }

        .aa-plan .pb #lb {
            background: var(--aa-secondary)
        }

        .aa-print-actions {
            position: sticky;
            top: 76px;
            z-index: 10;
            text-align: right
        }

        .aa-print-actions button[hidden] {
            display: none !important
        }

        @media print {

            header.aa-nav,
            footer.aa-footer,
            .aa-dialog,
            .aa-print-actions {
                display: none !important
            }
        }


        .aa-pay-dock {
            position: fixed;
            bottom: max(16px, env(safe-area-inset-bottom));
            left: 50%;
            transform: translateX(-50%);
            width: min(92vw, 480px);
            z-index: 20;
            padding: 14px;
            background: var(--aa-surface);
            border: 1px solid var(--aa-border);
            border-radius: 18px;
            box-shadow: 0 18px 45px #21070e38
        }

        .aa-pay-dock .btn {
            width: 100%;
            min-height: 52px;
            border-radius: 12px;
            box-shadow: 0 5px 0 var(--aa-button-shadow), 0 10px 20px #21070e25;
            transition: transform .18s, box-shadow .18s
        }

        .aa-pay-dock .btn:active {
            transform: translateY(3px);
            box-shadow: 0 2px 0 var(--aa-button-shadow)
        }

        .aa-pay-dock p {
            margin: 12px 0 0;
            text-align: center;
            font-size: 13px;
            overflow-wrap: anywhere
        }

        #resumeReport[hidden],
        #payPreview[hidden] {
            display: none !important
        }

        @media(max-width:480px) {
            .aa-pay-dock {
                padding: 10px;
                width: calc(100% - 24px)
            }
        }

        @media(prefers-reduced-motion:reduce) {
            .aa-pay-dock .btn {
                transition: none
            }
        }
    </style>
</head>

<body>
    <?php require __DIR__ . '/includes/nav-bar.php'; ?>
    <main class="wrap aa-plan">
        <div class="aa-print-actions noprint"><button class="btn s" onclick="print()" id="printReport" hidden>Print / Save PDF</button></div>
        <nav class="breadcrumb"><a href="<?= h(SITE_URL) ?>/">All services</a> <span> / </span> <?= h($d['name']) ?></nav>
        <section class="intro"><span class="eyebrow">PERSONAL ASTROLOGY REPORT</span>
            <h1><?= h($d['name']) ?></h1>
            <p><?= h($d['short_description'] ?? '') ?></p>
        </section>
        <div class="birth-layout">
            <aside class="guide"><span class="eyebrow">HOW IT WORKS</span>
                <h2>Your birth chart, explained.</h2>
                <div class="step"><b>01</b>
                    <div><strong>Birth details</strong>
                        <p>Enter your date, time and city of birth.</p>
                    </div>
                </div>
                <div class="step"><b>02</b>
                    <div><strong>Chart calculation</strong>
                        <p>Review your traditional horoscope facts.</p>
                    </div>
                </div>
                <div class="step"><b>03</b>
                    <div><strong>Personal report</strong>
                        <p>Read your selected prediction topics below.</p>
                    </div>
                </div>
                <p class="note">No password or OTP required. Astrology is a traditional interpretation, not a guarantee.</p>
            </aside>
            <section class="panel form">
                <div class="eyebrow">PERSONAL HOROSCOPE</div>
                <form id="f">

                    <p id="configStatus" hidden></p>
                    <h2 id="domainTitle" hidden></h2>
                    <h2>Enter your birth details</h2>
                    <p id="domainDesc" hidden></p>
                    <div class="grid" id="dynamicFields"></div><datalist id="cl"></datalist><label>Report language<select id="lang"></select></label>
                    <div class="row"><button class="btn" id="generate" type="submit">Generate Prediction</button></div>
                    <div class="err" id="err" role="alert"></div>
                </form>
            </section>
        </div>

        <section id="payPreview" hidden style="position:relative;padding:24px;border:1px solid var(--aa-border);border-radius:20px;margin:24px 0;background:var(--aa-surface)">
            <h2>Unlock your personal report</h2>
            <div aria-hidden="true" style="filter:blur(4px);opacity:.55">
                <p style="height:12px;background:var(--aa-border);border-radius:8px;width:95%"></p>
                <p style="height:12px;background:var(--aa-border);border-radius:8px;width:75%"></p>
                <p style="height:12px;background:var(--aa-border);border-radius:8px;width:88%"></p>
                <p style="height:12px;background:var(--aa-border);border-radius:8px;width:65%"></p>
                <p style="height:12px;background:var(--aa-border);border-radius:8px;width:90%"></p>
            </div>
            <p>Complete secure payment to generate your prediction.</p>
            <div class="aa-pay-dock"><button type="button" class="btn" id="payUnlock">Pay &amp; Unlock</button>
                <p id="payStatus" role="status"></p>
            </div>
        </section>
        <section id="report" aria-label="Personal horoscope report">
            <div class="report-toolbar noprint"><span>PERSONAL HOROSCOPE REPORT</span><a href="#f">Edit birth details</a></div>
            <div class="cover">
                <div class="report-kicker">TRADITIONAL VEDIC ASTROLOGY</div>
                <img class="report-logo" src="<?= h(customerLogo()) ?>" alt="AARADHANAI logo">
                <h1>AARADHANAI</h1>
                <div class="note" style="color:#ead9c7"><span id="reportDomain"></span></div>
                <div id="cvn" style="font-size:22px;color:var(--gl);margin-top:12px"></div>
            </div>
            <div class="technical">
                <h2 class="report-section-title">Birth chart &amp; calculation details</h2>
                <section class="panel chart-detail">
                    <h2>Birth Profile & Panchanga / பஞ்சாங்கம்</h2>
                    <table id="prof"></table>
                </section>
                <section class="panel chart-detail">
                    <h2>Rasi & Navamsa / ராசி & நவாம்சம்</h2>
                    <div class="charts">
                        <div>
                            <h3>Rasi — D1</h3>
                            <div class="chart" id="d1"></div>
                        </div>
                        <div>
                            <h3>Navamsa — D9</h3>
                            <div class="chart" id="d9"></div>
                        </div>
                    </div>
                </section>
                <section class="panel chart-detail">
                    <h2>Planetary Positions / கிரக நிலைகள்</h2>
                    <div style="overflow-x:auto">
                        <table id="pl_t"></table>
                    </div>
                    <p class="note" id="refnote"></p>
                </section>
                <section class="panel chart-detail">
                    <h2>Yogas & Doshas / யோகங்கள் & தோஷங்கள்</h2>
                    <div style="overflow-x:auto">
                        <table id="yg"></table>
                    </div>
                </section>
                <section class="panel chart-detail">
                    <h2>Vimshottari Dasha / விம்சோத்தரி தசை</h2>
                    <div style="overflow-x:auto">
                        <table id="ds"></table>
                    </div>
                    <h3 style="margin-top:18px">Bhukti / புக்தி (all dashas)</h3>
                    <div class="bg" id="bh"></div>
                </section>
            </div>
            <div class="noprint panel" id="ld" style="display:none;text-align:center">
                <div class="sp"></div>
                <h2 id="lt" style="margin-bottom:6px">உங்கள் ஜாதக பலன்கள் தயாராகின்றன…</h2>
                <div class="note" id="lc">தயவுசெய்து பக்கத்தை மூட வேண்டாம்.</div>
                <div class="pb">
                    <div id="lb"></div>
                </div>
                <div class="note" style="display:flex;justify-content:space-between"><span id="ln">0 / 0</span><span id="le"></span><span id="lp">0%</span></div>
                <div class="row" style="justify-content:center"><button class="btn s" type="button" id="stop">நிறுத்து / Stop</button></div>
            </div>
            <button type="button" class="btn noprint" id="resumeReport" hidden>Resume Prediction / தொடரவும்</button>
            <div id="preds" style="display:none"></div>
            <p class="report-disclaimer">Traditional astrological interpretation · Approximate calculations · Not a guarantee of future events.</p>
        </section>
    </main>
    <?php require __DIR__ . '/includes/footer.php'; ?>

    <script id="astroConfig" type="application/json">
        <?= json_encode(['config' => $config, 'paymentEndpoint' => SITE_URL . '/ajax/report-payment.php', 'slug' => $d['slug'], 'free' => (int)$d['is_free'] === 1, 'csrf' => $_SESSION['astro_customer_csrf'], 'endpoint' => SITE_URL . '/ajax/prediction.php?slug=' . rawurlencode($d['slug'])], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?>
    </script>
    <script src="<?= h(SITE_URL) ?>/assets/js/horoscope.js?v=retry2" defer></script>
</body>

</html>