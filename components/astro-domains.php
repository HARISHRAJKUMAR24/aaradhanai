<?php

declare(strict_types=1);

// ==========================================
// ASTRO DOMAIN STATUS
// ==========================================

function getAstroDomainStatus(array $domain): string
{
    if (
        (int)($domain['status'] ?? 0) !== 1 ||
        (int)($domain['trash_status'] ?? 0) !== 0
    ) {
        return 'hidden';
    }

    $status = $domain['publish_status'] ?? 'draft';

    if (!in_array($status, ['published', 'scheduled'], true)) {
        return 'hidden';
    }

    $timezone = new DateTimeZone('Asia/Kolkata');
    $now = new DateTimeImmutable('now', $timezone);

    try {

        $from = !empty($domain['publish_from'])
            ? new DateTimeImmutable($domain['publish_from'], $timezone)
            : null;

        $to = !empty($domain['publish_to'])
            ? new DateTimeImmutable($domain['publish_to'], $timezone)
            : null;

        if ($status === 'scheduled') {
            if (!$from || !$to || $to <= $from || $now < $from) {
                return 'hidden';
            }
            return $now < $to ? 'coming-soon' : 'available';
        }

        return 'available';
    } catch (Throwable $e) {

        return 'hidden';
    }
}


// ==========================================
// GET ASTRO DOMAINS
// ==========================================

function getAstroDomains(
    string $type = 'all',
    int $limit = 0,
    string $excludeSlug = '',
    bool $random = false
): array {

    global $db;

    if (!in_array($type, ['all', 'available', 'coming-soon'], true)) {
        return [];
    }

    $limit = max(0, $limit);

    try {

        $order = $random ? 'RAND()' : '(sort_order = 0) ASC, sort_order ASC, id DESC';

        $stmt = $db->prepare("
            SELECT
                id,
                name,
                slug,
                short_description,
                actual_price,
                is_free,
                main_image,
                additional_images,
                status,
                trash_status,
                publish_status,
                publish_from,
                publish_to
            FROM astro_domains
            WHERE status = 1
              AND trash_status = 0
              AND publish_status IN ('published', 'scheduled')
              AND slug <> :exclude
            ORDER BY {$order}
        ");

        $stmt->execute([
            'exclude' => $excludeSlug
        ]);

        $domains = [];

        while ($domain = $stmt->fetch(PDO::FETCH_ASSOC)) {

            $state = getAstroDomainStatus($domain);

            if ($state === 'hidden') {
                continue;
            }

            if ($type !== 'all' && $state !== $type) {
                continue;
            }

            $domain['display_status'] = $state;

            $domains[] = $domain;

            if ($limit > 0 && count($domains) >= $limit) {
                break;
            }
        }

        return $domains;
    } catch (PDOException $e) {

        error_log('Astro domain listing unavailable.');

        return [];
    }
}


// ==========================================
// ASTRO DOMAIN IMAGE
// ==========================================

function getAstroDomainImage(array $domain): string
{
    if (!empty($domain['main_image'])) {

        return rtrim(ADMIN_URL, '/')
            . '/'
            . ltrim($domain['main_image'], '/');
    }

    return customerLogo();
}


function getAstroDomainImages(array $domain): array
{
    $paths = $domain['additional_images'] ?? [];
    if (is_string($paths)) $paths = json_decode($paths, true);
    $images = [];
    foreach (array_merge([$domain['main_image'] ?? null], is_array($paths) ? array_values($paths) : []) as $path) {
        if (!is_string($path) || !preg_match('~^[a-zA-Z0-9_./-]+$~D', $path) || str_contains($path, '..')) continue;
        $images[] = rtrim(ADMIN_URL, '/') . '/' . ltrim($path, '/');
    }
    return $images ? array_values(array_unique($images)) : [customerLogo()];
}

// ==========================================
// ASTRO DOMAIN URL
// ==========================================

function getAstroDomainUrl(array $domain): string
{
    $base = rtrim(SITE_URL, '/');

    $state = getAstroDomainStatus($domain);

    if ($state === 'hidden') {
        return $base . '/';
    }

    $slug = rawurlencode($domain['slug']);

    return $base
        . ($state === 'coming-soon'
            ? '/coming-soon/'
            : '/start/')
        . $slug;
}


// ==========================================
// COMMON ASTRO BUTTON
// ==========================================

function getAstroDomainButton(array $domain): string
{
    $state = getAstroDomainStatus($domain);

    if ($state === 'hidden') {
        return '';
    }

    $upcoming = $state === 'coming-soon';

    $url = getAstroDomainUrl($domain);

    $label = $upcoming
        ? 'Coming Soon'
        : 'Explore Prediction';

    ob_start();

?>


    <a
        href="<?= h($url) ?>"
        class="aa-astro-button utm_tracking <?= $upcoming ? 'is-upcoming' : '' ?>">

        <?php if ($upcoming): ?>

            <svg
                width="17"
                height="17"
                viewBox="0 0 24 24"
                fill="none"
                stroke="currentColor"
                stroke-width="1.6"
                aria-hidden="true">

                <circle cx="12" cy="12" r="9" />
                <path d="M12 7v5l3 2" />

            </svg>

        <?php endif; ?>

        <span><?= h($label) ?></span>

        <svg
            class="aa-astro-arrow"
            width="17"
            height="17"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.6"
            aria-hidden="true">

            <path d="M5 12h14M13 6l6 6-6 6" />

        </svg>

    </a>


<?php

    return ob_get_clean();
}


// ==========================================
// COMMON ASTRO CARD
// ==========================================

function getAstroDomainHtml(array $domain): string
{
    $state = getAstroDomainStatus($domain);

    if ($state === 'hidden') {
        return '';
    }

    $upcoming = $state === 'coming-soon';

    $images = getAstroDomainImages($domain);
    $image = $images[0];

    $url = getAstroDomainUrl($domain);

    $launch = '';
    $launchTimestamp = 0;

    if ($upcoming && !empty($domain['publish_to'])) {

        try {

            $date = new DateTimeImmutable(
                $domain['publish_to'],
                new DateTimeZone('Asia/Kolkata')
            );

            if ($date > new DateTimeImmutable(
                'now',
                new DateTimeZone('Asia/Kolkata')
            )) {
                $launch = $date->format('d M Y, h:i A') . ' IST';
                $launchTimestamp = $date->getTimestamp();
            }
        } catch (Throwable $e) {
            $launch = '';
        }
    }

    ob_start();

?>

    <article class="aa-astro-card <?= $upcoming ? 'is-upcoming' : '' ?>">

        <div class="aa-astro-art">

            <a
                href="<?= h($url) ?>"
                class="aa-astro-image-link"
                data-aa-gallery="<?= h(json_encode($images, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)) ?>"
                aria-label="<?= h($domain['name']) ?>">

                <img
                    src="<?= h($image) ?>"
                    alt="<?= h($domain['name']) ?>"
                    loading="lazy"
                    decoding="async">

            </a>

            <?php if ($upcoming): ?>

                <div class="aa-astro-badge">

                    <span class="aa-astro-dot"></span>

                    COMING SOON

                </div>

            <?php endif; ?>

            <?php if ($launch !== ''): ?>
                <div class="aa-astro-glass">

                    <div class="aa-card-clock" data-launch="<?= (int)$launchTimestamp ?>" data-now="<?= time() ?>" aria-label="Time until launch">
                        <?php foreach (['Days', 'Hours', 'Minutes', 'Seconds'] as $unit): ?>
                            <div><strong>--</strong><small><?= h($unit) ?></small></div>
                        <?php endforeach; ?>
                    </div>


                </div>
            <?php endif; ?>

        </div>

        <div class="aa-astro-content">

            <div class="aa-price-row">
                <h3 class="aa-astro-title">

                    <a href="<?= h($url) ?>">
                        <?= h($domain['name']) ?>
                    </a>

                </h3><?php if (!$upcoming && isset($domain['actual_price'])): ?><span class="aa-card-price"><?= h((int)($domain['is_free'] ?? 0) === 1 ? 'Free' : '₹' . rtrim(rtrim(number_format((float)$domain['actual_price'], 2, '.', ','), '0'), '.')) ?></span><?php endif; ?>
            </div>

            <p class="aa-astro-description">

                <?= h($domain['short_description'] ?? '') ?>

            </p>

            <div class="aa-astro-action">

                <?= getAstroDomainButton($domain) ?>

            </div>

        </div>

    </article>

<?php

    return ob_get_clean();
}


// ==========================================
// COMMON ASTRO DOMAIN STYLES
// ==========================================

function astroDomainStyles(): void
{
    static $loaded = false;

    if ($loaded) {
        return;
    }

    $loaded = true;

?>

    <style>
        .aa-astro-section {
            padding: clamp(35px, 6vw, 80px) 0;
            background: var(--aa-background);
            color: var(--aa-paragraph);
            font-family: var(--aa-paragraph-font);
            font-weight: var(--aa-paragraph-weight);
        }

        .aa-astro-section-heading {
            text-align: center;
            margin-bottom: 35px;
        }

        .aa-astro-section-heading h2 {
            margin: 0 0 12px;
            color: var(--aa-heading);
            font-family: var(--aa-heading-font);
            font-weight: var(--aa-heading-weight);
            font-size: clamp(26px, 4vw, 42px);
            line-height: 1.2;
        }

        .aa-astro-section-heading p {
            max-width: 600px;
            margin: auto;
            color: var(--aa-paragraph);
            font-size: 15px;
            line-height: 1.7;
        }

        .aa-astro-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 22px;
            align-items: stretch;
        }

        .aa-astro-card {
            display: flex;
            flex-direction: column;
            position: relative;
            min-width: 0;
            height: 100%;
            align-self: stretch;
            box-sizing: border-box;
            overflow: hidden;
            border-radius: 20px;
            border: 1px solid var(--aa-border);
            background: var(--aa-surface);
            box-shadow: 0 8px 25px color-mix(in srgb, var(--aa-primary) 5%, transparent);
            transition:
                transform .3s ease,
                box-shadow .3s ease;
        }

        .aa-astro-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 16px 35px color-mix(in srgb, var(--aa-primary) 12%, transparent);
        }

        .aa-astro-art {
            flex-shrink: 0;
            position: relative;
            overflow: hidden;
            aspect-ratio: 3 / 2;
            background: radial-gradient(ellipse at center,
                    color-mix(in srgb, var(--aa-secondary) 15%, transparent),
                    var(--aa-background));
        }

        .aa-astro-image-link {
            display: block;
            width: 100%;
            height: 100%;
        }

        .aa-astro-art img {
            display: block;
            width: 100%;
            height: 100%;
            padding: 0;
            object-fit: cover;
            transition: transform .5s ease;
        }

        .aa-astro-card:hover .aa-astro-art img {
            transform: scale(1.06);
        }

        .aa-astro-content {
            display: flex;
            flex-direction: column;
            flex: 1 1 auto;
            gap: 10px;
            padding: 16px;
        }

        .aa-astro-title {
            margin: 0;
            color: var(--aa-heading);
            font-family: var(--aa-heading-font);
            font-weight: var(--aa-heading-weight);
            font-size: clamp(17px, 2vw, 22px);
            line-height: 1.4;
            overflow-wrap: anywhere;
        }

        .aa-astro-title a {
            color: inherit;
            text-decoration: none;
        }

        .aa-astro-description {
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
            margin: 0;
            color: var(--aa-paragraph);
            font-family: var(--aa-paragraph-font);
            font-weight: var(--aa-paragraph-weight);
            font-size: 13px;
            line-height: 1.75;
        }

        .aa-astro-action {
            margin-top: auto;
            padding-top: 8px;
        }

        /* Common DB theme button */

        .aa-astro-button {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 52px;
            gap: 9px;
            width: 100%;
            min-height: 46px;
            box-sizing: border-box;
            padding: 12px 14px;
            border: 1px solid var(--aa-button-border);
            border-radius: 11px;
            background: var(--aa-button-bg);
            color: var(--aa-button-text);
            font-family: var(--aa-button-font);
            font-weight: var(--aa-button-weight);
            font-size: 13px;
            text-decoration: none;
            text-align: center;
            box-shadow: 0 3px 0 var(--aa-button-shadow);
            transition: transform .25s ease;
        }

        .aa-astro-button:hover {
            transform: translateY(-2px);
        }

        .aa-astro-button:focus-visible {
            outline: 2px solid var(--aa-primary);
            outline-offset: 4px;
        }

        .aa-astro-button svg {
            flex-shrink: 0;
        }

        .aa-astro-arrow {
            margin-left: auto;
            transition: transform .25s ease;
        }

        .aa-astro-button:hover .aa-astro-arrow {
            transform: translateX(3px);
        }

        /* Coming soon badge */

        .aa-astro-badge {
            position: absolute;
            top: 12px;
            left: 12px;
            z-index: 2;
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 8px 11px;
            border-radius: 30px;
            background: var(--aa-surface);
            border: 1px solid var(--aa-border);
            color: var(--aa-subheading);
            font-size: 9px;
            font-weight: 650;
            letter-spacing: 1px;
            pointer-events: none;
        }

        .aa-astro-dot {
            width: 7px;
            height: 7px;
            flex-shrink: 0;
            border-radius: 50%;
            background: var(--aa-secondary);
            animation: aaAstroPulse 2.5s ease-in-out infinite;
        }

        .aa-astro-launch {
            display: flex;
            align-items: center;
            gap: 7px;
            color: var(--aa-subheading);
            font-size: 12px;
        }

        /* Subtle upcoming animation */

        .aa-astro-card.is-upcoming .aa-astro-art::after {
            content: "";
            position: absolute;
            inset: 0;
            pointer-events: none;
            background: linear-gradient(110deg,
                    transparent 30%,
                    color-mix(in srgb, var(--aa-secondary) 12%, transparent) 50%,
                    transparent 70%);
            transform: translateX(-110%);
            animation: aaAstroShimmer 6s ease-in-out infinite;
        }

        .aa-astro-button.is-upcoming {
            background: var(--aa-background);
            color: var(--aa-heading);
            border-color: var(--aa-border);
            box-shadow: 0 3px 0 var(--aa-border);
        }

        .aa-astro-empty {
            padding: 50px 20px;
            text-align: center;
            border: 1px dashed var(--aa-border);
            border-radius: 20px;
            color: var(--aa-paragraph);
        }

        @keyframes aaAstroPulse {

            0%,
            100% {
                opacity: 1;
                transform: scale(1);
            }

            50% {
                opacity: .4;
                transform: scale(.8);
            }
        }

        @keyframes aaAstroShimmer {

            0%,
            65% {
                transform: translateX(-110%);
            }

            100% {
                transform: translateX(110%);
            }
        }

        @media (max-width: 1024px) {

            .aa-astro-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 16px;
            }

        }

        @media (max-width: 760px) {

            .aa-astro-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 12px;
            }

            .aa-astro-card {
                border-radius: 14px;
            }

            .aa-astro-content {
                padding: 13px;
                gap: 9px;
            }

            .aa-astro-art img {
                padding: 0;
            }

            .aa-astro-description {
                font-size: 12px;
            }

            .aa-astro-button {
                min-height: 42px;
                height: 44px;
                font-size: 11px;
                padding: 10px 8px;
                gap: 5px;
            }

            .aa-astro-badge {
                font-size: 8px;
                padding: 6px 8px;
                top: 8px;
                left: 8px;
            }

        }

        @media (max-width: 340px) {

            .aa-astro-grid {
                grid-template-columns: 1fr;
            }

        }

        @media (prefers-reduced-motion: reduce) {

            .aa-astro-card,
            .aa-astro-card *,
            .aa-astro-card *::after {
                animation: none !important;
                transition: none !important;
            }

        }

        .aa-card-clock {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 4px;
            max-width: 220px;
            width: 100%;
            perspective: 500px;
        }

        .aa-card-clock>div {
            min-width: 0;
            text-align: center;
        }

        .aa-card-clock strong {
            display: grid;
            place-items: center;
            min-height: 27px;
            padding: 3px 0;
            border: 1px solid var(--aa-border);
            border-radius: 6px;
            color: var(--aa-heading);
            font-family: var(--aa-heading-font);
            font-variant-numeric: tabular-nums;
            font-size: clamp(12px, 1.5vw, 16px);
            background: linear-gradient(145deg, var(--aa-surface), color-mix(in srgb, var(--aa-secondary) 14%, var(--aa-surface)));
            box-shadow: 0 2px 0 var(--aa-border), 0 3px 5px color-mix(in srgb, var(--aa-primary) 12%, transparent);
        }

        .aa-card-clock small {
            display: block;
            margin-top: 4px;
            font-size: 9px;
            color: var(--aa-paragraph);
        }

        .aa-card-clock strong.tick {
            animation: aaCardTick .35s ease-out;
        }

        @keyframes aaCardTick {
            from {
                transform: rotateX(-28deg) translateY(3px);
                opacity: .75;
            }

            to {
                transform: none;
                opacity: 1;
            }
        }

        @media(prefers-reduced-motion:reduce) {
            .aa-card-clock strong.tick {
                animation: none;
            }
        }

        /* Floating countdown: only the glass panel is blurred. */
        .aa-astro-glass {
            position: absolute;
            z-index: 3;
            bottom: 6px;
            left: 50%;
            transform: translateX(-50%);
            width: min(220px, calc(100% - 12px));
            padding: 5px;
            box-sizing: border-box;
            border: 1px solid var(--aa-border);
            border-radius: 10px;
            background: color-mix(in srgb, var(--aa-surface) 82%, transparent);
            backdrop-filter: blur(7px);
            -webkit-backdrop-filter: blur(7px);
            box-shadow: 0 4px 14px color-mix(in srgb, var(--aa-primary) 15%, transparent);
            pointer-events: none;
        }

        .aa-astro-glass .aa-card-clock {
            max-width: none;
            gap: 3px;
        }

        .aa-astro-glass .aa-card-clock strong {
            min-height: 22px;
            padding: 1px 0;
            font-size: clamp(11px, 1.5vw, 15px);
        }

        .aa-astro-glass .aa-card-clock small {
            font-size: 8px;
            margin-top: 3px;
        }

        .aa-astro-card.is-upcoming .aa-astro-art img {
            padding: 0;
            box-sizing: border-box;
        }

        @media(max-width:760px) {
            .aa-astro-glass {
                bottom: 4px;
                padding: 3px;
                width: calc(100% - 8px);
            }

            .aa-astro-glass .aa-card-clock strong {
                min-height: 19px;
                font-size: 11px;
            }

            .aa-astro-glass .aa-card-clock small {
                font-size: 7px;
            }

            .aa-astro-card.is-upcoming .aa-astro-art img {
                padding: 0;
            }
        }

        .aa-astro-image-link img {
            transition: opacity .35s ease, transform .5s ease;
        }

        .aa-astro-image-link img.aa-changing {
            opacity: .35;
        }

        /* Compact cards on larger screens; mobile remains unchanged. */
        @media (min-width: 1024px) {
            .aa-astro-card {
                width: 100%;
                max-width: 480px !important;
                margin-inline: auto;
                justify-self: center;
            }
        }

        @media (min-width: 761px) and (max-width: 1023px) {
            .aa-astro-card {
                width: 100%;
                max-width: 440px !important;
                margin-inline: auto;
                justify-self: center;
            }
        }

        .aa-price-row {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            justify-content: space-between
        }

        .aa-price-row .aa-astro-title {
            min-width: 0;
            flex: 1
        }

        .aa-card-price {
            flex: none;
            border-radius: 999px;
            padding: 6px 12px;
            background: var(--aa-secondary);
            color: var(--aa-heading);
            font-weight: 700;
            font-size: 14px
        }

        .aa-astro-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 24px
        }

        .aa-astro-grid .aa-astro-card {
            max-width: none !important;
            width: 100%
        }

        .aa-astro-art {
            aspect-ratio: 3/2;
            margin: 12px 12px 0;
            border-radius: 12px
        }

        .aa-astro-art img {
            padding: 0;
            object-fit: cover
        }

        .aa-astro-content {
            flex: 1
        }

        .aa-astro-action .aa-astro-button {
            width: 100%;
            justify-content: center
        }

        .aa-astro-image-link {
            position: relative
        }

        .aa-astro-image-link .aa-gallery-next {
            position: absolute;
            inset: 0;
            opacity: 0;
            pointer-events: none;
            transition: opacity .55s ease
        }

        .aa-astro-image-link .aa-gallery-next.is-visible {
            opacity: 1
        }

        .aa-astro-description {
            display: block;
            -webkit-line-clamp: unset;
            overflow: visible
        }

        .aa-astro-card {
            transition: transform .35s ease, box-shadow .35s ease
        }

        .aa-astro-card:hover {
            transform: none
        }

        @media(hover:hover) and (prefers-reduced-motion:no-preference) {
            .aa-astro-card:hover {
                transform: perspective(1000px) translateY(-4px) rotateX(1deg)
            }
        }

        @media(max-width:760px) {
            .aa-astro-grid {
                grid-template-columns: minmax(0, 1fr);
                gap: 16px
            }

            .aa-astro-grid .aa-astro-card {
                max-width: none !important
            }

            .aa-astro-art img {
                padding: 0
            }

            .aa-astro-title {
                font-size: 19px
            }

            .aa-astro-description {
                font-size: 14px
            }

            .aa-astro-content {
                padding: 16px
            }

            .aa-astro-art {
                margin: 10px 10px 0
            }
        }

        @media(prefers-reduced-motion:reduce) {

            .aa-astro-card,
            .aa-astro-art img {
                transition: none !important;
                transform: none !important
            }
        }

        /* Full-width artwork, including slideshow overlays. */
        .aa-astro-art {
            aspect-ratio: 3 / 2;
            overflow: hidden;
        }

        .aa-astro-image-link {
            position: relative;
            overflow: hidden;
        }

        .aa-astro-art img,
        .aa-astro-card.is-upcoming .aa-astro-art img {
            display: block;
            width: 100%;
            height: 100%;
            padding: 0;
            margin: 0;
            box-sizing: border-box;
            object-fit: cover;
            object-position: center;
        }
    </style>
    <script>
        (() => {
            const clocks = new WeakMap();
            let refreshing = false;

            function update() {
                document.querySelectorAll('.aa-card-clock').forEach(clock => {
                    if (!clocks.has(clock)) clocks.set(clock, performance.now());
                    const left = Math.max(0, Math.ceil(Number(clock.dataset.launch) - Number(clock.dataset.now) - (performance.now() - clocks.get(clock)) / 1000));
                    if (!Number.isFinite(left)) return;
                    const values = [Math.floor(left / 86400), Math.floor(left % 86400 / 3600), Math.floor(left % 3600 / 60), left % 60];
                    clock.querySelectorAll('strong').forEach((el, i) => {
                        const value = String(values[i]).padStart(2, '0');
                        if (el.textContent !== value) {
                            el.textContent = value;
                            el.classList.remove('tick');
                            void el.offsetWidth;
                            el.classList.add('tick');
                        }
                    });
                    if (left === 0 && !refreshing) {
                        refreshing = true;
                        setTimeout(() => location.reload(), 1500);
                    }
                });
            }

            function start() {
                update();
                setInterval(update, 1000);
                if (matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                document.querySelectorAll('[data-aa-gallery]').forEach(link => {
                    const images = JSON.parse(link.dataset.aaGallery);
                    const img = link.querySelector('img');
                    if (!img || images.length < 2) return;
                    let index = 0,
                        busy = false;
                    setInterval(() => {
                        if (document.hidden || busy || link.matches(':hover,:focus-within')) return;
                        busy = true;
                        const next = (index + 1) % images.length;
                        const preload = new Image();
                        preload.onload = () => {
                            const overlay = preload;
                            overlay.className = 'aa-gallery-next';
                            overlay.alt = '';
                            overlay.setAttribute('aria-hidden', 'true');
                            link.appendChild(overlay);
                            requestAnimationFrame(() => requestAnimationFrame(() => overlay.classList.add('is-visible')));
                            setTimeout(() => {
                                img.src = images[next];
                                const finish = () => {
                                    overlay.remove();
                                    index = next;
                                    busy = false;
                                };
                                if (img.decode) img.decode().then(finish, finish);
                                else finish();
                            }, 600);
                        };
                        preload.onerror = () => {
                            index = next;
                            busy = false;
                        };
                        preload.src = images[next];
                    }, 4000);
                });
            }
            if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, {
                once: true
            });
            else start();
        })();
    </script>

    <?php
}


function getAstroInterconnectHtml(int $domainId): string
{
    global $db;
    try {
        $stmt = $db->prepare('SELECT config_json FROM astro_domain_interconnect WHERE domain_id = ?');
        $stmt->execute([$domainId]);
        $config = json_decode((string)$stmt->fetchColumn(), true);
        if (!is_array($config) || !is_array($config['domain_ids'] ?? null)) return '';
        $ids = array_map(static fn($id) => is_string($id) && ctype_digit($id) ? (int)$id : $id, $config['domain_ids']);
        $ids = array_values(array_unique(array_filter($ids, static fn($id) => is_int($id) && $id > 0 && $id !== $domainId)));
        $ids = array_slice($ids, 0, 200);
        if (!$ids) return '';
        $available = [];
        foreach (getAstroDomains() as $domain) $available[(int)$domain['id']] = $domain;
        $cards = '';
        foreach ($ids as $id) if (isset($available[$id])) $cards .= getAstroDomainHtml($available[$id]);
        if ($cards === '') return '';
        $heading = is_string($config['heading'] ?? null) ? $config['heading'] : '';
        $subheading = is_string($config['subheading'] ?? null) ? $config['subheading'] : '';
        ob_start(); ?>
        <section class="aa-astro-section aa-interconnect noprint" id="related-predictions" aria-label="Related predictions">
            <div class="aa-interconnect-inner">
                <div class="aa-astro-section-heading">
                    <?php if ($heading !== ''): ?><h2><?= h($heading) ?></h2><?php endif; ?>
                    <?php if ($subheading !== ''): ?><p><?= h($subheading) ?></p><?php endif; ?>
                </div>
                <div class="aa-astro-grid"><?= $cards ?></div>
            </div>
        </section>
<?php return ob_get_clean();
    } catch (Throwable $e) {
        error_log('Related Astro Domains unavailable: ' . get_class($e));
        return '';
    }
}
