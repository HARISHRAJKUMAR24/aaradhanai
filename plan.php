<?php

require_once __DIR__ . '/config/autoload.php';
require_once __DIR__ . '/config/website-theme.php';
require_once __DIR__ . '/config/report-payment.php';
require_once __DIR__ . '/components/astro-domains.php';
require_once __DIR__ . '/./config/customer-duration.php';

header('Cache-Control: no-store, private');

$slug = is_string($_GET['slug'] ?? null)
    ? trim($_GET['slug'])
    : '';

$d = customerFindAstroDomain($db, $slug);

// Only active and published services are allowed.
if (
    !$d ||
    (int) ($d['status'] ?? 0) !== 1 ||
    !empty($d['trash_status']) ||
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

if (session_status() !== PHP_SESSION_ACTIVE) {
    throw new RuntimeException('Customer session is not initialized by autoload.');
}
if (!is_string($_SESSION['astro_customer_csrf'] ?? null) || $_SESSION['astro_customer_csrf'] === '') {
    $_SESSION['astro_customer_csrf'] = bin2hex(random_bytes(32));
}
rpPrepareOwner($db, $customer);
$reportMode = defined('AA_REPORT_PAGE');
$base = rtrim(SITE_URL, '/');
$reportId = 0;
$cleanReportUrl = $base . '/report/' . rawurlencode($d['slug']);
if ($reportMode) {
    // The report id is never required in the URL. Order: (1) a legacy ?id= link, (2) the report
    // opened in this session, (3) the remembered date of birth (works from any browser).
    $currentReport = null;
    $legacyId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
    $candidate = $legacyId ?: rpRemembered($d);
    if ($candidate) {
        try {
            $currentReport = rpFind($db, $customer, $candidate, (int)$d['id']);
        } catch (Throwable $e) {
            $currentReport = null;
        }
    }
    if (!$currentReport) {
        try {
            $pref = rpPrefLoad($db, $customer, $d);
            if ($pref['dob']) $currentReport = rpByDob($db, $customer, $d, $pref['dob']);
        } catch (Throwable $e) {
            error_log('Report lookup failed: ' . get_class($e) . ' ' . $e->getMessage());
        }
    }
    if (!$currentReport) {
        header('Location: ' . $base . '/plan/' . rawurlencode($slug), true, 302);
        exit;
    }
    $reportId = (int)$currentReport['id'];
    rpRemember($d, $reportId);
    // Old links such as /report/slug?id=13 are cleaned: the address bar never shows the id.
    if (isset($_GET['id'])) {
        header('Location: ' . $cleanReportUrl, true, 302);
        exit;
    }
    // Remember this report's DOB + language so the plan page restores them (best effort).
    try {
        rpPrefSave(
            $db,
            $customer,
            $d,
            rpDob($d, json_decode($currentReport['input_json'], true, 32, JSON_THROW_ON_ERROR)),
            (string)$currentReport['language_code']
        );
    } catch (Throwable $e) {
        error_log('Plan preference sync failed: ' . get_class($e) . ' ' . $e->getMessage());
    }
}

// ?edit=1 is used by "Edit birth details" so the saved DOB does not bounce straight back to the report.
$editMode = !$reportMode && isset($_GET['edit']);
// A valid login does not require repeating a previously saved DOB.
$freshLogin = false;
if (!$reportMode) unset($_SESSION['aa_login_dob_prompt']);
if (!$reportMode && !$editMode) {
    try {
        // A selected multi-person report retains its existing authorized session route.
        if (aaGlobalMulti($d) && ($remembered=rpRemembered($d))) {
            try { $saved=rpFind($db,$customer,$remembered,(int)$d['id']); } catch(Throwable $e) { $saved=null; }
            if ($saved) { header('Location: '.$cleanReportUrl,true,302); exit; }
        }
        $savedPref = rpPrefLoad($db, $customer, $d);
        // Reuse an unambiguous preference from the same authenticated owner.
        if (empty($savedPref['dob'])) {
            $q = $db->prepare('SELECT dob, language_code FROM customer_report_preferences WHERE login_hash=? AND customer_id=? AND expires_at>UTC_TIMESTAMP() ORDER BY expires_at DESC');
            $q->execute([rpOwner($customer), $customer['id']]);
            $rows = $q->fetchAll(PDO::FETCH_ASSOC);
            $dates = array_values(array_unique(array_column($rows, 'dob')));
            if (count($dates) === 1 && rpValidDob($dates[0])) {
                $langs = json_decode($d['languages'], true) ?: [];
                $language = null;
                foreach ($rows as $row) {
                    if (in_array($row['language_code'], $langs, true)) {
                        $language = $row['language_code'];
                        break;
                    }
                }
                rpPrefSave($db, $customer, $d, $dates[0], $language);
                $savedPref = ['dob' => $dates[0], 'language' => $language];
            }
        }
        if (!empty($savedPref['dob']) && ($existingReport = rpByDob($db, $customer, $d, $savedPref['dob']))) {
            rpRemember($d, (int)$existingReport['id']);
            header('Location: ' . $cleanReportUrl, true, 302);
            exit;
        }
    } catch (Throwable $e) {
        error_log('Plan preference restore failed: ' . get_class($e));
    }
}

$customerDuration = customerPlanDuration(
    $d,
    $currentReport ?? null
);

// Expired reports never render the report markup or load horoscope.js.
if ($reportMode && !empty($customerDuration['expired'])) {
    $lang = $currentReport['language_code'] ?? 'en';
    $messages = ['ta' => ['அறிக்கை காலாவதியானது', 'உங்கள் அறிக்கையை பார்க்கும் காலம் முடிந்துவிட்டது.', 'சேவைகளுக்கு திரும்பவும்'], 'ml' => ['റിപ്പോർട്ട് കാലാവധി കഴിഞ്ഞു', 'റിപ്പോർട്ട് കാണാനുള്ള കാലാവധി അവസാനിച്ചു.', 'സേവനങ്ങളിലേക്ക് മടങ്ങുക']];
    $m = $messages[$lang] ?? ['Report access expired', 'Your report access period has expired.', 'Back to services'];
?>
    <!doctype html>
    <html lang="<?= h($lang) ?>">

    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width,initial-scale=1">
        <?php $aaSeoPage = ['private'=>true,'title'=>$m[0] . ' | AARADHANAI']; require __DIR__ . '/includes/seo-header.php'; unset($aaSeoPage); ?>
        <link rel="stylesheet" href="<?= h(SITE_URL) ?>/assets/css/style.css"><?php websiteThemeStyles(); ?><style>
            .aa-expired {
                max-width: 560px;
                margin: 64px auto;
                padding: 32px 24px;
                text-align: center;
                border: 1px solid var(--aa-border, #ddd);
                border-radius: 24px;
                background: var(--aa-surface, #fff);
                color: var(--aa-paragraph, #333)
            }

            .aa-expired img {
                width: 80px;
                height: 80px;
                object-fit: contain
            }

            .aa-expired a {
                display: inline-block;
                padding: 14px 24px;
                border-radius: 12px;
                background: var(--aa-button-bg, #50151f);
                color: var(--aa-button-text, #fff);
                text-decoration: none
            }

            .aa-expired h1 {
                color: var(--aa-heading, #50151f)
            }
        </style>
    </head>

    <body><?php require __DIR__ . '/includes/nav-bar.php'; ?><main class="aa-expired"><img src="<?= h(customerLogo()) ?>" alt="AARADHANAI">
            <h1><?= h($m[0]) ?></h1>
            <p><?= h($d['name']) ?></p>
            <p><?= h($m[1]) ?></p>
            <p><?= h($customerDuration['expiry_date']) ?> IST</p><a href="<?= h($base . '/') ?>"><?= h($m[2]) ?></a>
        </main><?php require __DIR__ . '/includes/footer.php'; ?></body>

    </html><?php
            exit;
        }
        $deliveryOptions = aaReportTimeOptions($d);
        $rawDelivery = json_decode($d['report_time_config'] ?? '[]', true);
        foreach ($deliveryOptions as &$option) {
            foreach (is_array($rawDelivery) ? $rawDelivery : [] as $raw) {
                if (!is_array($raw)) continue;
                $key = ($raw['type'] ?? '') === 'instant' ? 'instant' : 'delay_' . ($raw['value'] ?? '') . '_' . ($raw['unit'] ?? '');
                if (($option['id'] ?? '') !== $key) continue;
                $option['text'] = is_string($raw['text'] ?? null) ? $raw['text'] : '';
                $option['is_default'] = ($raw['is_default'] ?? false) === true;
                break;
            }
        }
        unset($option);
        $reportLanguage = $currentReport['language_code'] ?? 'en';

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

    <?php $aaSeoPage = ['kind'=>'domain','row'=>$d,'private'=>$reportMode,'title'=>$d['name'] . ' | AARADHANAI']; require __DIR__ . '/includes/seo-header.php'; unset($aaSeoPage); ?>

    <link rel="icon"
        href="<?= h(customerFavicon()) ?>">

    <link rel="stylesheet"
        href="<?= h(SITE_URL) ?>/assets/css/style.css">

    <link rel="stylesheet"
        href="<?= h(SITE_URL) ?>/assets/css/report.css">

    <!-- Form Builder Design -->
    <link rel="stylesheet"
        href="<?= h(SITE_URL) ?>/assets/css/horoscope-wizard.css?v=global-design-15">

    <script src="https://cdn.jsdelivr.net/npm/astronomy-engine@2.1.19/astronomy.browser.min.js"></script>
    <?php websiteThemeStyles();
    astroDomainStyles(); ?>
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


        .aa-locked-lines {
            margin: 18px 0;
            padding: 36px 12px 12px;
            text-align: center;
            color: var(--aa-primary);
            background: repeating-linear-gradient(to bottom, transparent 0 8px, var(--aa-border) 8px 14px, transparent 14px 22px);
            border-radius: 10px;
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
    <link rel="stylesheet" href="<?= h(SITE_URL) ?>/assets/css/prediction-refine.css?v=11">
    <style>
        .aa-plan .aa-language-toolbar {
            display: flex;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            width: min(100%, 960px);
            margin: 24px auto 20px;
        }

        .aa-plan .aa-language-change {
            max-width: 100%;
            min-width: 0;
            flex-wrap: wrap;
            justify-content: center;
        }

        .aa-plan .birth-layout {
            min-width: 0;
            max-width: 100%;
        }

        .aa-plan .birth-layout .panel {
            min-width: 0;
            box-sizing: border-box;
        }

        .aa-pref-dialog {
            box-sizing: border-box;
            width: min(460px, calc(100% - 32px));
            max-height: calc(100dvh - 32px);
            overflow: auto;
            border: 1px solid var(--aa-border, #d7c8a8);
            border-radius: 22px;
            padding: 24px;
            background: var(--aa-surface, #fffdf8);
            color: var(--aa-heading, #50151f);
            box-shadow: 0 24px 80px #21070e40;
        }

        .aa-pref-dialog::backdrop {
            background: #21070e88;
            backdrop-filter: blur(5px);
        }

        .aa-pref-dialog h2 {
            margin: 0 0 10px;
            font-size: 24px;
        }

        .aa-pref-dialog p {
            margin: 0 0 18px;
            line-height: 1.5;
        }

        .aa-pref-dialog label {
            display: block;
            margin-bottom: 8px;
        }

        .aa-pref-dialog input {
            box-sizing: border-box;
            width: 100%;
            min-height: 52px;
            padding: 12px;
            border: 1px solid var(--aa-border, #d7c8a8);
            border-radius: 12px;
            font: inherit;
        }

        .aa-pref-dialog .aa-language-options {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }

        .aa-pref-dialog .aa-language-options button {
            min-height: 54px;
            border: 1px solid var(--aa-border, #d7c8a8);
            border-radius: 12px;
            background: var(--aa-background, #faf4e8);
            color: inherit;
            font: inherit;
            overflow-wrap: anywhere;
        }

        .aa-pref-dialog .aa-language-options .is-selected {
            background: var(--aa-primary, #50151f);
            color: white;
        }

        .aa-pref-dialog .aa-pref-submit {
            width: 100%;
            min-height: 48px;
            border: 0;
            border-radius: 12px;
            background: var(--aa-primary, #50151f);
            color: white;
            font: inherit;
            cursor: pointer;
        }

        .aa-pref-dialog .aa-pref-error {
            color: #a32222;
            margin: 12px 0;
        }

        .aa-pref-dialog button:disabled {
            opacity: .6;
        }

        @media(max-width:600px) {
            .aa-plan .intro h1 {
                font-size: clamp(26px, 7vw, 38px);
                line-height: 1.18;
                overflow-wrap: anywhere;
            }

            .aa-plan .aa-language-toolbar {
                display: grid;
                grid-template-columns: minmax(0, 1fr);
            }

            .aa-plan .aa-language-change {
                width: 100%;
            }

            .aa-plan .birth-layout {
                grid-template-columns: minmax(0, 1fr);
            }

            .aa-pref-dialog {
                padding: 20px;
            }
        }
    </style>
    <link rel="stylesheet" href="<?= h(SITE_URL) ?>/assets/css/checkout-offers.css?v=delivery1">
    <style>
        .aa-pref-dialog,
        #aaDeliveryDialog {
            width: min(480px, calc(100% - 28px));
            padding: clamp(18px, 5vw, 30px);
            box-sizing: border-box;
            border: 1px solid var(--aa-border);
            border-radius: 24px;
            background: var(--aa-surface);
            color: var(--aa-paragraph);
            font-family: var(--aa-paragraph-font);
            box-shadow: 0 24px 80px #0004;
            max-height: 85dvh;
            overflow: auto;
        }

        .aa-pref-dialog h2 {
            color: var(--aa-heading);
            font-family: var(--aa-heading-font);
            font-size: clamp(21px, 5vw, 27px);
        }

        .aa-pref-dialog p {
            color: var(--aa-paragraph);
            font-size: 14px;
        }

        .aa-pref-dialog .aa-language-options {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            margin: 20px 0;
        }

        .aa-pref-dialog .aa-language-options button {
            min-height: 64px;
            padding: 12px;
            cursor: pointer;
            background: var(--aa-background);
            color: var(--aa-paragraph);
            border: 1px solid var(--aa-border);
        }

        .aa-pref-dialog .aa-language-options .is-selected {
            background: var(--aa-surface);
            color: var(--aa-primary);
            border: 2px solid var(--aa-primary);
            font-weight: 700;
        }

        .aa-pref-dialog .is-selected::after {
            content: ' ✓';
        }

        .aa-pref-dialog .aa-pref-submit {
            margin-top: 12px;
            min-height: 52px;
            background: var(--aa-button-bg);
            color: var(--aa-button-text);
            border: 1px solid var(--aa-button-border);
        }

        .aa-pref-dialog button:focus-visible {
            outline: 2px solid var(--aa-secondary);
            outline-offset: 3px;
        }

        #aaDeliveryDialog .aa-delivery-cancel {
            display: block;
            margin: 12px auto 0;
            background: none;
            border: 0;
            color: var(--aa-paragraph);
            font: inherit;
            cursor: pointer;
            min-height: 44px;
        }

        .aa-pref-dialog input {
            background: var(--aa-background);
            color: var(--aa-paragraph);
        }
    </style>
    <link rel="stylesheet" href="<?= h(SITE_URL) ?>/assets/css/prediction-popups.css?v=11">
    <style>
        #ld #aaWaitNote,
        #ld #aaSelectedTimeNote {
            color: #fff !important;
            opacity: 1;
            line-height: 1.75;
            overflow-wrap: anywhere;
        }

        #ld #aaSelectedTimeNote {
            margin: 12px auto;
            max-width: 550px;
            font-size: 15px;
            white-space: pre-line;
        }

        #aaDeliveryDialog .aa-delivery-description {
            display: block;
            font-size: 12px;
            line-height: 1.5;
            margin-top: 5px;
            white-space: pre-line;
        }
    
        /* Delivery cards: title and description stacked, radio stays separate. */
        #aaDeliveryDialog .aa-language-options { display:grid !important; grid-template-columns:minmax(0,1fr) !important; gap:12px; }
        #aaDeliveryDialog .aa-language-options button { display:grid !important; grid-template-columns:minmax(0,1fr) 20px; align-items:center; gap:12px; width:100%; min-width:0; box-sizing:border-box; padding:14px 16px; text-align:start; }
        #aaDeliveryDialog .aa-delivery-content { display:flex; flex-direction:column; align-items:flex-start; gap:5px; min-width:0; }
        #aaDeliveryDialog .aa-delivery-title { font-size:clamp(15px,4vw,18px); font-weight:700; line-height:1.55; word-break:normal; overflow-wrap:break-word; }
        #aaDeliveryDialog .aa-delivery-description { font-size:13px; line-height:1.65; margin:0; font-weight:400; word-break:normal; overflow-wrap:break-word; }
        #aaDeliveryDialog .aa-language-options button::after { grid-column:2; grid-row:1; margin:0; box-sizing:border-box; }
        @media(max-width:480px) { #aaDeliveryDialog .aa-language-options button { padding:12px; gap:10px; } }
    </style>
    <style>
        #aaDobDialog .aa-dob-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1.15fr) minmax(0, 1.15fr);
            gap: 8px;
            margin: 18px 0 8px;
        }

        #aaDobDialog .aa-dob-grid label {
            min-width: 0;
            margin: 0;
            font-size: 13px;
        }

        #aaDobDialog .aa-dob-grid select {
            display: block;
            box-sizing: border-box;
            width: 100%;
            min-width: 0;
            min-height: 52px;
            margin-top: 6px;
            padding: 8px 5px;
            border: 1px solid var(--aa-border, #d7c8a8);
            border-radius: 10px;
            background: var(--aa-background, #fff);
            color: var(--aa-paragraph, #333);
            font: inherit;
            font-size: 16px;
        }

        #aaDobDialog .aa-dob-grid select:focus-visible {
            outline: 2px solid var(--aa-secondary, #b98e49);
            outline-offset: 2px;
        }

        #aaDobDialog .aa-dob-grid select:disabled {
            opacity: .65;
        }

        #aaDobDialog .aa-pref-error:empty {
            display: none;
        }
    </style>

    <style>
        .aa-plan #aaLanguageToolbar {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
            width: min(100%, 960px);
            margin: 24px auto 30px
        }

        .aa-plan #aaLanguageToolbar .aa-pref-card {
            display: flex;
            align-items: center;
            justify-content: flex-start;
            flex-wrap: nowrap;
            text-align: start;
            gap: 14px;
            width: 100%;
            padding: 16px;
            border: 1px solid var(--aa-border);
            border-radius: 20px;
            background: linear-gradient(125deg, var(--aa-surface), var(--aa-background));
            color: var(--aa-heading);
            box-shadow: 0 8px 24px #21070e0b;
            min-height: 90px;
            transition: box-shadow .2s, border-color .2s
        }

        .aa-pref-card:hover {
            border-color: var(--aa-secondary) !important;
            box-shadow: 0 12px 28px #21070e15 !important
        }

        .aa-pref-card:focus-visible {
            outline: 2px solid var(--aa-secondary);
            outline-offset: 3px
        }

        .aa-pref-icon {
            display: grid;
            place-items: center;
            width: 48px;
            height: 48px;
            flex: 0 0 48px;
            border-radius: 15px;
            background: var(--aa-primary);
            color: var(--aa-nav-text)
        }

        .aa-pref-copy {
            display: flex;
            flex: 1;
            min-width: 0;
            flex-direction: column;
            gap: 3px;
            overflow-wrap: anywhere
        }

        .aa-pref-copy>span {
            font-size: 12px;
            color: var(--aa-paragraph)
        }

        .aa-pref-copy strong {
            font-size: 17px;
            line-height: 1.4
        }

        .aa-plan .aa-pref-card .aa-language-action {
            flex-shrink: 0;
            border: 1px solid var(--aa-border);
            border-radius: 10px;
            padding: 8px 12px;
            font-size: 12px;
            color: var(--aa-primary);
            background: var(--aa-surface)
        }

        .aa-interconnect {
            padding: 30px 0 100px
        }

        .aa-interconnect-inner {
            width: min(1180px, 92%);
            margin: auto;
            padding: clamp(18px, 4vw, 38px);
            border: 1px solid var(--aa-border);
            border-radius: 26px;
            background: var(--aa-surface);
            box-shadow: 0 12px 40px #21070e08
        }

        .aa-interconnect .aa-astro-grid {
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 230px), 1fr))
        }

        .aa-interconnect .aa-astro-card {
            max-width: 360px;
            width: 100%;
            justify-self: center
        }

        .aa-interconnect .aa-astro-section-heading {
            margin-bottom: 26px
        }

        .aa-interconnect .aa-astro-section-heading h2 {
            overflow-wrap: anywhere
        }

        @media(max-width:650px) {
            .aa-plan #aaLanguageToolbar {
                grid-template-columns: 1fr;
                gap: 10px
            }

            .aa-plan #aaLanguageToolbar .aa-pref-card {
                padding: 12px;
                min-height: 76px;
                gap: 10px
            }

            .aa-pref-icon {
                width: 40px;
                height: 40px;
                flex-basis: 40px
            }

            .aa-pref-copy strong {
                font-size: 15px
            }

            .aa-interconnect .aa-astro-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 10px
            }

            .aa-interconnect-inner {
                padding: 14px
            }

            .aa-interconnect .aa-astro-button {
                height: auto;
                min-height: 44px
            }
        }

        @media(max-width:390px) {
            .aa-interconnect .aa-astro-grid {
                grid-template-columns: 1fr
            }
        }

        .aa-interconnect {
            padding: 20px 0 48px
        }

        .aa-interconnect .aa-interconnect-inner {
            width: min(1180px, 92%);
            padding: 0;
            border: 0;
            background: transparent;
            box-shadow: none;
            border-radius: 0
        }

        .aa-interconnect .aa-astro-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 280px), 1fr));
            gap: 12px
        }

        .aa-interconnect .aa-astro-card {
            max-width: none;
            width: 100%;
            min-width: 0;
            justify-self: stretch
        }

        .aa-interconnect .aa-astro-section-heading {
            margin-bottom: 12px
        }

        .aa-interconnect .aa-astro-card img {
            max-width: 100%
        }

        @media(max-width:650px) {
            .aa-plan #aaLanguageToolbar {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 8px;
                margin: 14px auto
            }

            .aa-plan #aaLanguageToolbar .aa-pref-card {
                min-width: 0;
                display: grid;
                grid-template-columns: minmax(0, 1fr);
                gap: 4px;
                padding: 10px;
                border-radius: 10px;
                min-height: 72px;
                box-shadow: none
            }

            .aa-plan #aaLanguageToolbar .aa-pref-icon {
                display: none
            }

            .aa-plan #aaLanguageToolbar .aa-language-action {
                padding: 0;
                border: 0;
                background: transparent;
                font-size: 11px
            }

            .aa-plan #aaLanguageToolbar .aa-pref-copy strong {
                font-size: 13px
            }

            .aa-interconnect .aa-astro-grid {
                grid-template-columns: minmax(0, 1fr)
            }
        }

        @media print {

            .aa-interconnect,
            #aaLanguageToolbar {
                display: none !important
            }
        }

        /* Language and DOB — compact two-column cards */
        .aa-plan #aaLanguageToolbar {
            display: grid !important;
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            gap: 10px !important;
            width: 100% !important;
            max-width: 960px;
            margin: 16px auto;
            box-sizing: border-box;
        }
        .aa-plan #aaLanguageToolbar > .aa-pref-card {
            display: flex !important;
            flex-direction: column !important;
            align-items: flex-start !important;
            justify-content: center !important;
            grid-column: auto !important;
            width: 100% !important;
            min-width: 0 !important;
            max-width: 100% !important;
            min-height: 96px;
            padding: 12px !important;
            gap: 8px !important;
            border-radius: 10px !important;
            box-sizing: border-box;
            box-shadow: none !important;
            margin: 0 !important;
            cursor: pointer;
        }
        #aaLanguageToolbar .aa-pref-icon { display: none !important; }
        #aaLanguageToolbar .aa-pref-copy {
            display: flex !important;
            flex: 0 1 auto;
            flex-direction: column;
            gap: 4px;
            min-width: 0;
        }
        #aaLanguageToolbar .aa-pref-copy span { font-size: 12px !important; }
        #aaLanguageToolbar .aa-pref-copy strong { font-size: 14px !important; font-weight: 600; }
        .aa-plan #aaLanguageToolbar .aa-language-action {
            display: inline-flex !important;
            align-items: center;
            gap: 5px;
            padding: 5px 10px !important;
            border: 0 !important;
            border-radius: 6px;
            background: #f0e5da !important;
            color: #783e43 !important;
            font-size: 11px !important;
            font-weight: 600;
            line-height: 1.5;
            transition: background-color .2s ease;
        }
        #aaLanguageToolbar .aa-language-action::before {
            content: '';
            width: 10px;
            height: 3px;
            border: 1px solid currentColor;
            border-radius: 1px;
            transform: rotate(-45deg);
            box-sizing: border-box;
        }
        .aa-plan #aaLanguageToolbar .aa-pref-card:hover .aa-language-action,
        .aa-plan #aaLanguageToolbar .aa-pref-card:focus-visible .aa-language-action {
            background: #e5d4c7 !important;
        }
        @media (prefers-reduced-motion: reduce) {
            #aaLanguageToolbar .aa-language-action { transition: none; }
        }
        @media print {
            .aa-plan #aaLanguageToolbar { display: none !important; }
        }
    
    #aaComparisonProfiles[hidden] { display:none !important; }
    #aaComparisonProfiles { display:grid; gap:16px; margin:16px 0; min-width:0; }
    #aaComparisonProfiles .aa-compare-person { min-width:0; }
    #aaComparisonProfiles .aa-compare-fields { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:10px; margin:12px 0 18px; }
    #aaComparisonProfiles .aa-compare-field { border:1px solid var(--astro-border,#e5d6bd); border-radius:10px; padding:10px 12px; min-width:0; }
    #aaComparisonProfiles .aa-compare-field small { display:block; opacity:.8; font-size:12px; margin-bottom:4px; }
    #aaComparisonProfiles .aa-compare-field strong { display:block; overflow-wrap:anywhere; }
    #aaComparisonProfiles .aa-compare-note { margin:10px 0 0; font-size:12px; opacity:.8; }
    #aaComparisonProfiles .charts > div { min-width:0; }
    @media(max-width:700px) { #aaComparisonProfiles .aa-compare-fields {grid-template-columns:repeat(2,minmax(0,1fr));} }
    @media(max-width:360px) { #aaComparisonProfiles .aa-compare-fields {grid-template-columns:1fr;} }
</style>
    <link rel="stylesheet" href="<?= h(SITE_URL) ?>/assets/css/prediction-royal.css?v=cosmic-3">
</head>

<body>
    <?php require __DIR__ . '/includes/nav-bar.php'; ?>
    <main class="wrap aa-plan">
        <div class="aa-print-actions noprint"><button class="btn s" onclick="print()" id="printReport" hidden>Print / Save PDF</button></div>

        <section class="intro"><span class="eyebrow">PERSONAL ASTROLOGY REPORT</span>
            <h1><?= h($d['name']) ?></h1>
            <p><?= h($d['short_description'] ?? '') ?></p>
        </section>
        <?php if (!$reportMode): ?>
            <div class="aa-language-toolbar noprint" id="aaLanguageToolbar">
                <button type="button" id="aaChangeLanguage" class="aa-language-change aa-pref-card" aria-haspopup="dialog">
                    <span class="aa-pref-icon"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" />
                            <path d="M3 12h18M12 3c5 5 5 13 0 18M12 3c-5 5-5 13 0 18" />
                        </svg></span>
                    <span class="aa-pref-copy"><span id="aaChosenLanguageLabel">Report language</span><strong id="aaChosenLanguage">Choose language</strong></span>
                    <span class="aa-language-action" id="aaChangeLanguageLabel">Change</span>
                </button>
                <button type="button" id="aaChangeDob" class="aa-language-change aa-pref-card" aria-haspopup="dialog">
                    <span class="aa-pref-icon"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                            <rect x="3" y="5" width="18" height="16" rx="3" />
                            <path d="M7 3v4M17 3v4M3 10h18M8 15h2m4 0h2" />
                        </svg></span>
                    <span class="aa-pref-copy"><span id="aaChosenDobLabel">Date of birth</span><strong id="aaChosenDob">Choose DOB</strong></span><span class="aa-language-action" id="aaChangeDobLabel">Change</span>
                </button>
            </div>
        <?php endif; ?>
        <div class="birth-layout" <?= $reportMode ? ' hidden style="display:none"' : '' ?>>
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
                    <div class="row"><button class="btn utm_tracking" id="generate" type="submit">Generate Prediction</button></div>
                    <div class="err" id="err" role="alert"></div>
                </form>
            </section>
        </div>

        <section id="payPreview" hidden style="position:relative;padding:24px;border:1px solid var(--aa-border);border-radius:20px;margin:24px 0;background:var(--aa-surface)">
            <h2>Unlock your personal report</h2>
            <p>Your birth chart and limited interpretations are available below. Pay to read the complete report.</p>
            <div class="aa-pay-dock"><button type="button" class="btn utm_tracking" id="payUnlock">Pay &amp; Unlock</button>
                <p id="payStatus" role="status"></p>
            </div>
        </section>
        <section id="report" <?= $reportMode ? 'style="display:block"' : '' ?> aria-label="Personal horoscope report">
            <div class="report-toolbar noprint"><span>PERSONAL HOROSCOPE REPORT</span></div>
            <div class="cover">
                <div class="report-kicker">TRADITIONAL VEDIC ASTROLOGY</div>
                <img class="report-logo" src="<?= h(customerLogo()) ?>" alt="AARADHANAI logo">
                <h1>AARADHANAI</h1>
                <div class="note" style="color:#ead9c7"><span id="reportDomain"></span></div>
                <div id="cvn" style="font-size:22px;color:var(--gl);margin-top:12px"></div>
            </div>
            <div id="aaComparisonProfiles" hidden></div>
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
                <div class="aa-loader-brand"><?= h(getSiteSetting('site_name', 'AARADHANAI')) ?></div>
                <div class="aa-logo-progress"><svg viewBox="0 0 160 160" aria-hidden="true">
                        <circle cx="80" cy="80" r="74" class="aa-ring-track" />
                        <circle cx="80" cy="80" r="74" pathLength="100" id="aaProgressRing" class="aa-ring-progress" />
                    </svg><img src="<?= h(customerLogo()) ?>" alt="AARADHANAI" loading="eager"></div>
                <h2 id="lt" style="margin-bottom:6px">உங்கள் ஜாதக பலன்கள் தயாராகின்றன…</h2>
                <div class="note" id="lc">தயவுசெய்து பக்கத்தை மூட வேண்டாம்.</div>
                <div class="pb" role="progressbar" aria-label="Report progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                    <div id="lb"></div>
                </div>
                <div class="note" style="display:flex;justify-content:space-between"><span id="ln">0 / 0</span><span id="le"></span><span id="lp">0%</span></div>
                <div id="aaLoadingTopics" aria-live="polite"></div>
                <p id="aaSelectedTimeNote" hidden></p>
                <p class="aa-wait-note" id="aaWaitNote"></p>
                <button type="button" id="aaLeaveReport" hidden>Leave page / பின்னர் பார்க்கவும்</button>

            </div>
            <button type="button" class="btn noprint" id="resumeReport" hidden>Resume Prediction / தொடரவும்</button>
            <div id="preds" style="display:none"></div>
            <p class="report-disclaimer">Traditional astrological interpretation · Approximate calculations · Not a guarantee of future events.</p>
        </section>
    </main>
    <?php if ($reportMode && $reportId > 0): ?>
        <?= getAstroInterconnectHtml((int)$d['id']) ?>
    <?php endif; ?>
    <?php customerPlanTerms(
        $customerDuration,
        $reportLanguage
    ); ?>
    <?php require __DIR__ . '/includes/footer.php'; ?>

    <script id="astroConfig" type="application/json">
        <?= json_encode(['config' => $config, 'deliveryOptions' => $deliveryOptions, 'expiryTimestamp' => $customerDuration['expiry_timestamp'] ?? null, 'reportMode' => $reportMode, 'reportId' => $reportId, 'editMode' => $editMode, 'freshLogin' => $freshLogin, 'preferenceEndpoint' => $base . '/ajax/report-preferences.php', 'languageScope' => (string)$d['id'], 'draftScope' => hash('sha256', rpOwner($customer) . ':' . $d['id']), 'homeUrl' => $base . '/', 'reportUrl' => $base . '/report/' . rawurlencode($slug), 'paymentEndpoint' => SITE_URL . '/ajax/report-payment.php', 'slug' => $d['slug'], 'free' => (int)$d['is_free'] === 1, 'csrf' => $_SESSION['astro_customer_csrf'], 'endpoint' => SITE_URL . '/ajax/prediction.php?slug=' . rawurlencode($d['slug'])], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE) ?>
    </script>
    <script src="<?= h(SITE_URL) ?>/assets/js/horoscope.js?v=global-profiles-2" defer></script>
</body>

</html>