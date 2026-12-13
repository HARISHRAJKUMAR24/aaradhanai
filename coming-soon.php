<?php

declare(strict_types=1);

require_once __DIR__ . '/config/autoload.php';
require_once __DIR__ . '/config/website-theme.php';
require_once __DIR__ . '/components/astro-domains.php';

header('Cache-Control: no-store, private');

// ==========================================
// CONFIGURATION
// ==========================================

$base = rtrim(SITE_URL, '/');
$siteName = websiteName();

$timezone = new DateTimeZone('Asia/Kolkata');
$now = new DateTimeImmutable('now', $timezone);

$slug = $_GET['slug'] ?? '';

if (
    !is_string($slug) ||
    (
        $slug !== '' &&
        !preg_match('/^[a-z0-9][a-z0-9-]{0,149}$/D', $slug)
    )
) {
    http_response_code(404);
    exit('Page not found.');
}

// ==========================================
// FETCH ASTRO DOMAINS
// ==========================================

$domains = getAstroDomains('coming-soon');

$domain = null;
$notFound = false;

if ($slug !== '') {

    foreach ($domains as $item) {

        if ($item['slug'] === $slug) {

            $domain = $item;
            break;

        }

    }

    if ($domain === null) {

        foreach (getAstroDomains('available') as $item) {

            if ($item['slug'] === $slug) {

                header(
                    'Location: ' . getAstroDomainUrl($item),
                    true,
                    302
                );

                exit;

            }

        }

        http_response_code(404);

        $notFound = true;

    }

}

// ==========================================
// PAGE INFORMATION
// ==========================================

$pageTitle = $domain
    ? $domain['name']
    : 'Coming Soon';

$description = $domain
    ? ($domain['short_description'] ?? '')
    : '';

$image = $domain
    ? getAstroDomainImage($domain)
    : customerLogo();

$gallery = $domain ? getAstroDomainImages($domain) : [$image];

// ==========================================
// FIND LAUNCH DATE FOR PARTICULAR DOMAIN ONLY
// ==========================================

$launchDate = null;
$elapsedLaunch = null;

if ($domain && !empty($domain['publish_to'])) {
    try {
        $date = new DateTimeImmutable(
            $domain['publish_to'],
            $timezone
        );

        if ($date <= $now) {
            $elapsedLaunch = $date;
        } else {
            $launchDate = $date;
        }
    } catch (Throwable $e) {
        // Ignore invalid launch date
    }
}

$launchTimestamp = $launchDate
    ? $launchDate->getTimestamp()
    : 0;

// ==========================================
// RELATED DOMAINS
// ==========================================

$otherDomains = $domain
    ? getAstroDomains('available', 4, $slug)
    : [];

?>

<!doctype html>
<html lang="en">

<head>

    <meta charset="utf-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1">

    <?php
    $aaSeoPage = [
        'kind' => 'coming-soon',
        'row' => $domain ?? [],
        'title' => $pageTitle . ' | Coming Soon | ' . $siteName,
        'description' => $description ?: 'Explore upcoming Vedic astrology predictions and services from ' . $siteName . '.',
        'path' => '/coming-soon' . ($domain ? '/' . $domain['slug'] : ''),
        'private' => $notFound
    ];
    require __DIR__ . '/includes/seo-header.php';
    unset($aaSeoPage);
    ?>

    <link rel="icon"
          href="<?= h(customerFavicon()) ?>">

    <link rel="stylesheet"
          href="<?= h($base . '/assets/css/style.css') ?>">

    <?php websiteThemeStyles(); ?>

    <?php astroDomainStyles(); ?>

    <style>

        /* ==================================
           DATABASE THEME
        ================================== */

        body {
            margin: 0;
            background: var(--aa-background);
            color: var(--aa-paragraph);
            font-family: var(--aa-paragraph-font);
            font-weight: var(--aa-paragraph-weight);
        }

        .acs-page,
        .acs-page * {
            box-sizing: border-box;
        }

        .acs-page {
            min-height: 60vh;
            padding: 20px 0 35px;
        }

        .acs-wrap {
            width: min(1100px, calc(100% - 32px));
            margin-inline: auto;
        }

        /* ==================================
           COMPACT HERO
        ================================== */

        .acs-hero {
            position: relative;
            isolation: isolate;
            overflow: hidden;
            padding: 32px;
            border: 1px solid var(--aa-border);
            border-radius: 22px;
            box-shadow: 0 12px 32px color-mix(in srgb, var(--aa-primary) 7%, transparent);

            background: radial-gradient(
                ellipse at 15% 50%,
                color-mix(
                    in srgb,
                    var(--aa-secondary) 12%,
                    transparent
                ),
                var(--aa-surface) 75%
            );
        }

        .acs-hero-grid {
            display: grid;
            grid-template-columns: 220px minmax(0, 1fr);
            align-items: center;
            gap: 36px;
            max-width: 840px;
            margin: auto;
        }

        .acs-content {
            min-width: 0;
        }

        .acs-kicker {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--aa-subheading);
            font-family: var(--aa-subheading-font);
            font-weight: var(--aa-subheading-weight);
            font-size: 10px;
            letter-spacing: 1.5px;
        }

        .acs-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--aa-secondary);
        }

        .acs-content h1 {
            margin: 10px 0;
            color: var(--aa-heading);
            font-family: var(--aa-heading-font);
            font-weight: var(--aa-heading-weight);
            font-size: clamp(27px, 4vw, 42px);
            line-height: 1.2;
            overflow-wrap: anywhere;
        }

        .acs-hook {
            margin: 0;
            color: var(--aa-paragraph);
            font-family: var(--aa-paragraph-font);
            font-weight: var(--aa-paragraph-weight);
            font-size: 14px;
            line-height: 1.7;
        }

        .acs-description {
            margin: 12px 0 0;
            color: var(--aa-paragraph);
            font-size: 13px;
            line-height: 1.7;
            overflow-wrap: anywhere;
        }

        /* ==================================
           CLEAN CELESTIAL MEDALLION
        ================================== */

        .acs-visual {
            position: relative;
            width: 100%;
            max-width: 210px;
            aspect-ratio: 1;
            display: grid;
            place-items: center;
            margin: auto;
        }

        .acs-glow {
            position: absolute;
            inset: 4%;
            border-radius: 50%;
            background: radial-gradient(
                circle,
                color-mix(in srgb, var(--aa-secondary) 22%, transparent),
                color-mix(in srgb, var(--aa-primary) 8%, transparent) 58%,
                transparent 74%
            );
            animation: acsMedallionPulse 3.6s ease-in-out infinite;
        }

        .acs-halo-outer {
            position: absolute;
            inset: 6%;
            border-radius: 50%;
            border: 1px solid color-mix(in srgb, var(--aa-secondary) 38%, var(--aa-border));
            pointer-events: none;
        }

        .acs-halo-inner {
            position: absolute;
            inset: 13%;
            border-radius: 50%;
            border: 1px dashed color-mix(in srgb, var(--aa-primary) 32%, var(--aa-border));
            pointer-events: none;
            animation: acsSlowSpin 32s linear infinite;
        }

        .acs-image {
            position: relative;
            z-index: 2;
            display: grid;
            place-items: center;
            width: 68%;
            aspect-ratio: 1;
            padding: 12px;
            border-radius: 50%;
            border: 2px solid color-mix(in srgb, var(--aa-secondary) 45%, var(--aa-border));
            background: var(--aa-surface);
            box-shadow:
                0 10px 24px color-mix(in srgb, var(--aa-primary) 13%, transparent),
                inset 0 0 0 3px color-mix(in srgb, var(--aa-surface) 90%, transparent);
            animation: acsGentleLift 4.2s ease-in-out infinite;
        }

        .acs-image img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: 50%;
        }

        /* ==================================
           PARTICULAR DOMAIN CLEAN CARD GALLERY
        ================================== */

        .acs-hero-grid:has(.acs-gallery) {
            grid-template-columns: minmax(0, 320px) minmax(0, 1fr);
            max-width: 100%;
            gap: 28px;
        }

        .acs-gallery {
            position: relative;
            min-width: 0;
            width: 100%;
        }

        .acs-gallery-main {
            position: relative;
            width: 100%;
            aspect-ratio: 4/3;
            overflow: hidden;
            border: 1px solid var(--aa-border);
            border-radius: 16px;
            background: var(--aa-surface);
            box-shadow: 0 8px 20px color-mix(in srgb, var(--aa-primary) 9%, transparent);
            touch-action: pan-y;
        }

        .acs-gallery-main .acs-slide {
            display: none;
            width: 100%;
            height: 100%;
            padding: 12px;
            object-fit: contain;
        }

        .acs-gallery-main .acs-slide.is-front {
            display: block;
            animation: acsSlideFade .35s ease;
        }

        .acs-thumbs {
            position: relative;
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 8px;
            overflow: hidden;
            scrollbar-width: none;
            -ms-overflow-style: none;
            padding: 10px 2px 2px;
        }

        .acs-thumbs::-webkit-scrollbar {
            display: none;
            width: 0;
            height: 0;
        }

        .acs-thumbs button {
            flex: 0 0 54px;
            height: 54px;
            padding: 4px;
            border: 1px solid var(--aa-border);
            border-radius: 10px;
            background: var(--aa-surface);
            cursor: pointer;
            transition: border-color .2s ease, box-shadow .2s ease;
        }

        .acs-thumbs button[aria-pressed="true"] {
            border: 2px solid var(--aa-primary);
            box-shadow: 0 3px 10px color-mix(in srgb, var(--aa-primary) 16%, transparent);
        }

        .acs-thumbs img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .acs-gallery button:focus-visible {
            outline: 2px solid var(--aa-primary);
            outline-offset: 2px;
        }

        /* ==================================
           LIVE COUNTDOWN
        ================================== */

        .acs-countdown {
            max-width: 460px;
            margin-top: 20px;
        }

        .acs-countdown-title {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 10px;
            color: var(--aa-subheading);
            font-family: var(--aa-subheading-font);
            font-weight: var(--aa-subheading-weight);
            font-size: 10px;
            letter-spacing: 1.6px;
        }

        .acs-countdown-title::before {
            content: "";
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--aa-secondary);
        }

        .acs-timer {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 10px;
        }

        .acs-time {
            position: relative;
            overflow: hidden;
            min-width: 0;
            padding: 0 0 7px;
            text-align: center;
            border: 0;
            background: none;
        }

        .acs-number {
            position: relative;
            display: grid;
            place-items: center;
            min-height: 64px;
            padding: 12px 2px;
            border: 1px solid var(--aa-border);
            border-radius: 12px;
            overflow: hidden;
            color: var(--aa-heading);
            font-family: var(--aa-heading-font);
            font-weight: var(--aa-heading-weight);
            font-size: clamp(25px, 4vw, 40px);
            line-height: 1.2;
            font-variant-numeric: tabular-nums;
            background: color-mix(in srgb, var(--aa-secondary) 10%, var(--aa-surface));
        }

        .acs-label {
            display: block;
            margin-top: 10px;
            color: var(--aa-paragraph);
            font-size: 10px;
            letter-spacing: .4px;
        }

        .acs-progress {
            height: 4px;
            margin-top: 12px;
            overflow: hidden;
            border-radius: 5px;
            background: var(--aa-border);
        }

        .acs-progress::after {
            content: "";
            display: block;
            width: 45%;
            height: 100%;
            border-radius: inherit;
            background: linear-gradient(90deg, transparent, var(--aa-secondary), var(--aa-primary), transparent);
            animation: acsFlow 2s ease-in-out infinite;
        }

        @keyframes acsFlow {
            0% {
                transform: translateX(-100%);
            }

            100% {
                transform: translateX(390%);
            }
        }

        @keyframes acsSlowSpin {
            from {
                transform: rotate(0deg);
            }

            to {
                transform: rotate(360deg);
            }
        }

        @keyframes acsGentleLift {
            0%, 100% {
                transform: translateY(0);
            }

            50% {
                transform: translateY(-4px);
            }
        }

        @keyframes acsMedallionPulse {
            0%, 100% {
                opacity: .65;
                transform: scale(.97);
            }

            50% {
                opacity: 1;
                transform: scale(1.04);
            }
        }

        @keyframes acsSlideFade {
            from {
                opacity: .4;
            }

            to {
                opacity: 1;
            }
        }

        .acs-launch-date {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 6px;
            margin: 12px 0 0;
            color: var(--aa-subheading);
            font-size: 11px;
            line-height: 1.6;
        }

        .acs-next-launch {
            margin: 8px 0 0;
            color: var(--aa-paragraph);
            font-size: 12px;
            line-height: 1.5;
        }

        /* ==================================
           COMMON THEME BUTTONS
        ================================== */

        .acs-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            margin-top: 18px;
        }

        .acs-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 42px;
            padding: 10px 17px;
            border: 1px solid var(--aa-button-border);
            border-radius: 10px;
            background: var(--aa-button-bg);
            color: var(--aa-button-text);
            font-family: var(--aa-button-font);
            font-weight: var(--aa-button-weight);
            font-size: 12px;
            text-decoration: none;
            box-shadow: 0 3px 0 var(--aa-button-shadow);
        }

        .acs-button:focus-visible {
            outline: 2px solid var(--aa-primary);
            outline-offset: 4px;
        }

        .acs-button-secondary {
            background: var(--aa-surface);
            color: var(--aa-heading);
            border-color: var(--aa-border);
            box-shadow: none;
        }

        /* ==================================
           UPCOMING DOMAIN SECTION
        ================================== */

        .acs-related {
            padding: 28px 0 10px;
        }

        .acs-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 18px;
        }

        .acs-heading h2 {
            margin: 0;
            color: var(--aa-heading);
            font-family: var(--aa-heading-font);
            font-weight: var(--aa-heading-weight);
            font-size: clamp(19px, 3vw, 27px);
        }

        .acs-heading p {
            margin: 5px 0 0;
            color: var(--aa-paragraph);
            font-size: 12px;
        }

        .acs-heading-icon {
            flex-shrink: 0;
            display: grid;
            place-items: center;
            width: 36px;
            height: 36px;
            border: 1px solid var(--aa-border);
            border-radius: 50%;
            color: var(--aa-heading);
        }

        .acs-empty {
            padding: 30px 18px;
            text-align: center;
            border: 1px dashed var(--aa-border);
            border-radius: 16px;
            background: var(--aa-surface);
        }

        .acs-empty h2 {
            margin: 0 0 10px;
            color: var(--aa-heading);
            font-family: var(--aa-heading-font);
            font-weight: var(--aa-heading-weight);
            font-size: 21px;
        }

        .acs-empty p {
            font-size: 13px;
            line-height: 1.7;
        }

        /* ==================================
           MOBILE COMPACT DESIGN
        ================================== */

        @media (max-width: 760px) {

            .acs-page {
                padding: 12px 0 25px;
            }

            .acs-wrap {
                width: calc(100% - 24px);
            }

            .acs-hero {
                padding: 20px 16px;
                border-radius: 17px;
            }

            .acs-hero-grid {
                grid-template-columns: 1fr;
                gap: 16px;
            }

            .acs-hero-grid:has(.acs-gallery) {
                grid-template-columns: minmax(0, 1fr);
                gap: 16px;
            }

            .acs-gallery {
                max-width: 320px;
                margin: auto;
            }

            .acs-gallery-main .acs-slide {
                padding: 8px;
                border-radius: 12px;
            }

            .acs-thumbs button {
                flex-basis: 46px;
                height: 46px;
            }

            .acs-visual {
                max-width: 128px;
            }

            .acs-image {
                padding: 8px;
            }

            .acs-content {
                text-align: center;
            }

            .acs-kicker {
                font-size: 9px;
                letter-spacing: 1.2px;
            }

            .acs-content h1 {
                margin: 8px 0;
                font-size: 27px;
            }

            .acs-hook {
                font-size: 12px;
                line-height: 1.65;
            }

            .acs-description {
                font-size: 12px;
                margin-top: 8px;
            }

            .acs-countdown {
                margin: 15px auto 0;
            }

            .acs-countdown-title {
                justify-content: center;
                font-size: 9px;
            }

            .acs-timer {
                gap: 7px;
            }

            .acs-time {
                padding: 0 0 4px;
            }

            .acs-number {
                min-height: 51px;
                padding: 9px 1px;
                font-size: clamp(22px, 7vw, 32px);
                border-radius: 8px;
            }

            .acs-label {
                margin-top: 9px;
                font-size: 10px;
            }

            .acs-launch-date {
                justify-content: center;
                font-size: 10px;
                margin-top: 9px;
            }

            .acs-actions {
                justify-content: center;
                margin-top: 15px;
                gap: 8px;
            }

            .acs-button {
                min-height: 38px;
                font-size: 11px;
                padding: 9px 12px;
            }

            .acs-related {
                padding: 22px 0 5px;
            }

            .acs-heading {
                margin-bottom: 13px;
            }

        }

        @media (prefers-reduced-motion: reduce) {

            .acs-glow,
            .acs-halo-inner,
            .acs-image,
            .acs-gallery-main .acs-slide.is-front,
            .acs-progress::after {
                animation: none;
            }

        }
    </style>

</head>

<body>

<?php require __DIR__ . '/includes/nav-bar.php'; ?>

<main class="acs-page">

    <div class="acs-wrap">

        <?php if ($notFound): ?>

            <section class="acs-empty">

                <h2>Currently Unavailable</h2>

                <p>
                    Discover more experiences while
                    something new takes shape.
                </p>

                <a
                    class="acs-button"
                    href="<?= h($base . '/coming-soon') ?>"
                >
                    Explore Upcoming
                </a>

            </section>

        <?php else: ?>

            <!-- COMPACT COMING SOON HERO -->

            <section class="acs-hero">

                <div class="acs-hero-grid">

                    <!-- CELESTIAL MEDALLION / DOMAIN GALLERY -->

                    <?php if ($domain && count($gallery) > 1): ?>
                    <div class="acs-gallery" data-acs-gallery>
                        <div class="acs-gallery-main">
                            <?php foreach ($gallery as $i => $src): ?>
                                <img class="acs-slide <?= $i === 0 ? 'is-front' : '' ?>" src="<?= h($src) ?>" alt="<?= h($pageTitle) ?> — <?= $i + 1 ?>" aria-hidden="<?= $i === 0 ? 'false' : 'true' ?>" decoding="async">
                            <?php endforeach; ?>
                        </div>
                        <div class="acs-thumbs" aria-label="Choose image">
                            <?php foreach ($gallery as $i => $src): ?>
                                <button type="button" data-src="<?= h($src) ?>" aria-label="View image <?= $i + 1 ?>" aria-pressed="<?= $i === 0 ? 'true' : 'false' ?>"><img src="<?= h($src) ?>" alt="" loading="lazy"></button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="acs-visual">

                        <div class="acs-glow"></div>

                        <div class="acs-halo-outer" aria-hidden="true"></div>

                        <div class="acs-halo-inner" aria-hidden="true"></div>

                        <div class="acs-image">

                            <img
                                src="<?= h($image) ?>"
                                alt="<?= h($domain
                                    ? $domain['name']
                                    : $siteName) ?>"
                                decoding="async"
                            >

                        </div>

                    </div>
                    <?php endif; ?>

                    <!-- MAIN CONTENT -->

                    <div class="acs-content">

                        <div class="acs-kicker">

                            <span class="acs-dot"></span>

                            THE STARS ARE ALIGNING

                        </div>

                        <h1><?= h($pageTitle) ?></h1>

                        <p class="acs-hook">

                            Something extraordinary is
                            written in the stars.
                            Your wait is almost over.

                        </p>

                        <?php if ($domain && $description !== ''): ?>

                            <p class="acs-description">

                                <?= h($description) ?>

                            </p>

                        <?php endif; ?>

                        <!-- LIVE COUNTDOWN FOR PARTICULAR DOMAIN ONLY -->

                        <?php if ($domain && $launchDate): ?>

                            <div
                                class="acs-countdown"
                                id="acsCountdown"
                                data-launch="<?= (int)$launchTimestamp ?>"
                                data-now="<?= (int)$now->getTimestamp() ?>"
                            >

                                <div
                                    class="acs-countdown-title"
                                    id="acsTimerTitle"
                                >
                                    SOMETHING SPECIAL AWAITS
                                </div>

                                <div class="acs-timer">

                                    <div class="acs-time">

                                        <span
                                            class="acs-number"
                                            id="acsDays"
                                        >--</span>

                                        <span class="acs-label">
                                            Days
                                        </span>

                                    </div>

                                    <div class="acs-time">

                                        <span
                                            class="acs-number"
                                            id="acsHours"
                                        >--</span>

                                        <span class="acs-label">
                                            Hours
                                        </span>

                                    </div>

                                    <div class="acs-time">

                                        <span
                                            class="acs-number"
                                            id="acsMinutes"
                                        >--</span>

                                        <span class="acs-label">
                                            Minutes
                                        </span>

                                    </div>

                                    <div class="acs-time">

                                        <span
                                            class="acs-number"
                                            id="acsSeconds"
                                        >--</span>

                                        <span class="acs-label">
                                            Seconds
                                        </span>

                                    </div>

                                </div>

                                <div class="acs-progress"></div>

                                <p class="acs-launch-date">

                                    <svg
                                        width="14"
                                        height="14"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.6"
                                        aria-hidden="true"
                                    >
                                        <circle cx="12" cy="12" r="9"/>
                                        <path d="M12 7v5l3 2"/>
                                    </svg>

                                    <span>

                                        Launching on <?= h($launchDate->format(
                                            'd M Y, h:i A'
                                        )) ?> IST

                                    </span>

                                </p>

                            </div>

                        <?php elseif ($domain && $elapsedLaunch): ?>

                            <div class="acs-countdown">

                                <div class="acs-countdown-title">

                                    SOMETHING SPECIAL AWAITS

                                </div>

                                <div class="acs-progress"></div>

                                <p class="acs-launch-date">
                                    Scheduled launch: <?= h($elapsedLaunch->format('d M Y, h:i A')) ?> IST
                                </p>
                                <p class="acs-next-launch">The scheduled launch time has arrived. Please refresh to check availability.</p>

                            </div>

                        <?php endif; ?>

                        <!-- ACTIONS -->

                        <?php if ($domain): ?>

                            <div class="acs-actions">

                                <a
                                    href="<?= h($base . '/#services') ?>"
                                    class="acs-button"
                                >

                                    Explore More

                                    <svg
                                        width="15"
                                        height="15"
                                        viewBox="0 0 24 24"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="1.7"
                                        aria-hidden="true"
                                    >
                                        <path d="M5 12h14M13 6l6 6-6 6"/>
                                    </svg>

                                </a>

                                <a
                                    href="<?= h($base . '/coming-soon') ?>"
                                    class="acs-button acs-button-secondary"
                                >
                                    All Upcoming
                                </a>

                            </div>

                        <?php endif; ?>

                    </div>

                </div>

            </section>


            <!-- ALL UPCOMING ASTRO DOMAINS -->

            <?php if (!$domain): ?>

                <section class="acs-related">

                    <?php if ($domains): ?>

                        <div class="acs-heading">

                            <div>

                                <h2>Upcoming Predictions</h2>

                                <p>
                                    A new journey awaits you.
                                </p>

                            </div>

                            <div class="acs-heading-icon">

                                <svg
                                    width="18"
                                    height="18"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="1.6"
                                    aria-hidden="true"
                                >
                                    <path d="M12 5v14M6 13l6 6 6-6"/>
                                </svg>

                            </div>

                        </div>

                        <div class="aa-astro-grid">

                            <?php foreach ($domains as $item): ?>

                                <?= getAstroDomainHtml($item) ?>

                            <?php endforeach; ?>

                        </div>

                    <?php else: ?>

                        <div class="acs-empty">

                            <h2>Stay Tuned</h2>

                            <p>
                                More experiences will be
                                announced here.
                            </p>

                            <a
                                href="<?= h($base . '/#services') ?>"
                                class="acs-button"
                            >
                                Explore More
                            </a>

                        </div>

                    <?php endif; ?>

                </section>

            <?php endif; ?>


            <!-- RELATED AVAILABLE ASTRO DOMAINS -->

            <?php if ($domain && $otherDomains): ?>

                <section class="acs-related">

                    <div class="acs-heading">

                        <div>

                            <h2>Discover More</h2>

                            <p>
                                Continue your astrology journey.
                            </p>

                        </div>

                    </div>

                    <div class="aa-astro-grid">

                        <?php foreach ($otherDomains as $item): ?>

                            <?= getAstroDomainHtml($item) ?>

                        <?php endforeach; ?>

                    </div>

                </section>

            <?php endif; ?>

        <?php endif; ?>

    </div>

</main>

<?php require __DIR__ . '/includes/footer.php'; ?>


<script>

(function () {

    'use strict';

    const countdown = document.getElementById(
        'acsCountdown'
    );

    if (!countdown) {
        return;
    }

    const launch = Number(
        countdown.dataset.launch
    ) * 1000;

    const serverNow = Number(
        countdown.dataset.now
    ) * 1000;

    if (
        !Number.isFinite(launch) ||
        !Number.isFinite(serverNow) ||
        launch <= 0
    ) {
        return;
    }

    const started = performance.now();

    const elements = {

        days: document.getElementById('acsDays'),

        hours: document.getElementById('acsHours'),

        minutes: document.getElementById('acsMinutes'),

        seconds: document.getElementById('acsSeconds')

    };

    let timer = null;

    let finished = false;

    function updateNumber(element, value) {

        if (!element) {
            return;
        }

        const text = String(value).padStart(2, '0');

        if (element.textContent !== text) {
            element.textContent = text;
        }

    }

    function updateCountdown() {

        if (finished) {
            return;
        }

        const current = serverNow
            + (performance.now() - started);

        const remaining = Math.max(
            0,
            launch - current
        );

        const total = Math.ceil(
            remaining / 1000
        );

        const days = Math.floor(
            total / 86400
        );

        const hours = Math.floor(
            (total % 86400) / 3600
        );

        const minutes = Math.floor(
            (total % 3600) / 60
        );

        const seconds = total % 60;

        updateNumber(elements.days, days);

        updateNumber(elements.hours, hours);

        updateNumber(elements.minutes, minutes);

        updateNumber(elements.seconds, seconds);

        if (remaining <= 0) {

            finished = true;

            clearInterval(timer);

            const title = document.getElementById(
                'acsTimerTitle'
            );

            if (title) {

                title.textContent =
                    'THE MOMENT IS HERE';

            }

            window.setTimeout(function () {

                window.location.reload();

            }, 1500);

        }

    }

    timer = window.setInterval(
        updateCountdown,
        250
    );

    updateCountdown();

    document.addEventListener(
        'visibilitychange',
        function () {

            if (!document.hidden) {

                updateCountdown();

            }

        }
    );

})();

</script>

<script>
(() => {
    const gallery = document.querySelector('[data-acs-gallery]');
    if (!gallery) return;
    const main = gallery.querySelector('.acs-gallery-main');
    const slides = [...main.querySelectorAll('.acs-slide')];
    const thumbs = [...gallery.querySelectorAll('[data-src]')];
    let index = 0, startX = null;
    function show(i) {
        index = (i + thumbs.length) % thumbs.length;
        slides.forEach((slide, j) => {
            slide.classList.toggle('is-front', j === index);
            slide.setAttribute('aria-hidden', String(j !== index));
        });
        thumbs.forEach((btn, j) => btn.setAttribute('aria-pressed', String(j === index)));
    }
    thumbs.forEach((btn, i) => btn.addEventListener('click', () => show(i)));
    main.addEventListener('touchstart', e => { startX = e.changedTouches[0].clientX; }, { passive: true });
    main.addEventListener('touchend', e => {
        if (startX !== null) {
            const dx = e.changedTouches[0].clientX - startX;
            if (Math.abs(dx) > 45) show(index + (dx < 0 ? 1 : -1));
        }
        startX = null;
    }, { passive: true });
    main.addEventListener('touchcancel', () => { startX = null; });
    show(0);
})();
</script>
</body>

</html>