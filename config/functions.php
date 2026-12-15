<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/website-builder-core.php';

/**
 * Loads and caches all active sections, CSS, and live DB data once per request.
 */
function wb_storefront_data(): array
{
    static $cache = null;

    if ($cache !== null) {
        return $cache;
    }

    global $db;

    $base = rtrim(ADMIN_SITE_URL, '/');
    $siteBase = rtrim(SITE_URL, '/');
    $live = wbFetchLiveData($db);

    $stmt = $db->query("
        SELECT s.*, a.file_name AS asset_path
        FROM website_sections s
        LEFT JOIN website_assets a ON a.id = s.asset_id
        WHERE s.status = 1
        ORDER BY s.sort_order ASC, s.created_at ASC, s.id ASC
    ");

    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

    $byType = [];
    $allHtml = [];
    $allCss = [];

    foreach ($rows as $row) {
        $sec = wbRowToSection($row);
        $c = $sec['content'];
        $d = $sec['design'];
        $r = $sec['responsive'];

        $bg = wbColor($d['background'] ?? '', '#ffffff');
        $fg = wbColor($d['textColor'] ?? '', '#292524');
        $accent = wbColor($d['accentColor'] ?? '', '#c69a48');
        $font = ($sec['type'] === 'custom' && str_contains((string) ($sec['custom']['html'] ?? ''), 'class="acu-hero"')) ? 'inherit' : wbChoice($d['fontFamily'] ?? '', ['Arial', 'Georgia', 'Verdana', 'system-ui'], 'Arial');
        if ($sec['type'] === 'custom') {
            $font = 'var(--aa-paragraph-font, system-ui)';
        }
        $align = wbChoice($d['align'] ?? '', ['left', 'center', 'right'], 'left');
        $anim = wbChoice($d['animation'] ?? '', ['none', 'fade', 'rise'], 'none');
        $size = wbNumber($d['fontSize'] ?? null, 12, 72, 24);
        $pad = wbNumber($d['padding'] ?? null, 0, 120, 20);
        $radius = wbNumber($d['radius'] ?? null, 0, 50, 0);
        $logo = wbNumber($d['logoSize'] ?? null, 20, 150, 44);
        $mSize = wbNumber($r['mobileFontSize'] ?? null, 12, 48, 18);
        $mPad = wbNumber($r['mobilePadding'] ?? null, 0, 60, 12);

        $imgSrc = !empty($row['asset_path'])
            ? $base . '/' . ltrim((string) $row['asset_path'], '/')
            : '';

        if ($imgSrc === '' && $sec['type'] === 'header' && !empty($live['admin_settings']['logo_image'])) {
            $imgSrc = $base . '/' . ltrim((string) $live['admin_settings']['logo_image'], '/');
        }

        $imageHtml = $imgSrc !== ''
            ? '<img class="section-image" src="' . wbEsc($imgSrc) . '" alt="' . wbEsc($sec['title']) . '" loading="lazy">'
            : '';

        $rawBtnUrl = wbUrl($c['buttonUrl'] ?? '');
        $btnHref = $rawBtnUrl !== '' ? $siteBase . $rawBtnUrl : '#';
        $btnText = (string) ($c['buttonText'] ?? '');
        $actionHtml = $btnText !== ''
            ? '<a href="' . wbEsc($btnHref) . '" class="action' . (!empty($r['hideMobileButton']) ? ' hide-mobile' : '') . '">' . wbEsc($btnText) . '</a>'
            : '';

        $dataSource = wbChoice($c['dataSource'] ?? '', wbDataSources(), 'none');
        $itemLimit = wbNumber($c['itemLimit'] ?? null, 1, 24, 6);

        $bodyHtml = '';
        if ($dataSource === 'astro_domains') {
            $items = array_slice($live['astro_domains'], 0, $itemLimit);
            $cards = [];
            $curr = wbEsc($live['admin_settings']['currency'] ?? '₹');

            foreach ($items as $dom) {
                $domImg = !empty($dom['main_image'])
                    ? $base . '/' . ltrim((string) $dom['main_image'], '/')
                    : '';
                $priceLabel = !empty($dom['is_free'])
                    ? 'Free'
                    : $curr . number_format((float) ($dom['actual_price'] ?? 0), 0);
                $planUrl = $siteBase . '/plan/' . rawurlencode((string) $dom['slug']);

                $cards[] = '<a class="wb-db-card" href="' . wbEsc($planUrl) . '">'
                    . ($domImg !== '' ? '<img src="' . wbEsc($domImg) . '" alt="' . wbEsc($dom['name']) . '" loading="lazy">' : '')
                    . '<h3>' . wbEsc($dom['name']) . '</h3>'
                    . (!empty($dom['short_description']) ? '<p>' . wbEsc($dom['short_description']) . '</p>' : '')
                    . '<div class="wb-db-meta"><span>' . $priceLabel . '</span><span>Explore &rarr;</span></div>'
                    . '</a>';
            }
            $bodyHtml = '<div class="card-grid wb-db-grid">' . implode('', $cards) . '</div>';
        } elseif ($dataSource === 'admin_settings' && !empty($live['admin_settings'])) {
            $st = $live['admin_settings'];
            $lines = array_filter([
                !empty($st['header_top_content']) ? '<p>' . wbEsc($st['header_top_content']) . '</p>' : '',
                !empty($st['mobile_number']) ? '<p><strong>Phone:</strong> ' . wbEsc($st['mobile_number']) . '</p>' : '',
                !empty($st['email_address']) ? '<p><strong>Email:</strong> ' . wbEsc($st['email_address']) . '</p>' : '',
                !empty($st['address']) ? '<p><strong>Address:</strong> ' . wbEsc($st['address']) . '</p>' : '',
            ]);
            $bodyHtml = '<div class="' . ($sec['layout'] === 'cards' ? 'card-grid' : '') . '">' . implode('', $lines) . '</div>';
        } else {
            $lines = array_filter(explode("\n", (string) ($c['body'] ?? '')), static fn(string $v): bool => trim($v) !== '');
            $paras = array_map(static fn(string $v): string => '<p>' . wbEsc($v) . '</p>', $lines);
            $bodyHtml = '<div class="' . ($sec['layout'] === 'cards' ? 'card-grid' : '') . '">' . implode('', $paras) . '</div>';
        }

        $headingVal = (string) ($c['heading'] ?? '');
        if ($headingVal === '' && $dataSource === 'admin_settings' && !empty($live['admin_settings']['site_name'])) {
            $headingVal = (string) $live['admin_settings']['site_name'];
        }

        $customSafe = wbResolvePublicTokens(
            wbSanitizeHtml((string) ($sec['custom']['html'] ?? '')),
            $live['admin_settings'],
            $base
        );

        if ($sec['type'] === 'header') {
            $inner = '<div class="site-header"><a class="brand" href="' . wbEsc($siteBase . '/') . '">' . $imageHtml
                . '<div><div class="heading">' . wbEsc($headingVal) . '</div><small>' . wbEsc($c['subtitle'] ?? '') . '</small></div></a>'
                . '<div class="header-actions">' . $actionHtml
                . (!empty($c['menu']) ? '<details><summary aria-label="Open menu">&#9776;</summary><div class="menu-content">' . $customSafe . '</div></details>' : '')
                . '</div></div>';
        } elseif ($sec['type'] === 'custom') {
            $inner = $imageHtml . $customSafe . $bodyHtml;
        } else {
            $copy = '<div class="section-copy">'
                . (!empty($c['subtitle']) ? '<small>' . wbEsc($c['subtitle']) . '</small>' : '')
                . ($headingVal !== '' ? '<h2 class="heading">' . wbEsc($headingVal) . '</h2>' : '')
                . $bodyHtml
                . $customSafe
                . $actionHtml
                . '</div>';

            $split = $sec['layout'] === 'split';
            $imageFirst = !$split || ($c['imageSide'] ?? 'right') === 'left';
            $inner = '<div class="section-layout ' . wbEsc($sec['layout']) . '">'
                . ($imageFirst ? $imageHtml . $copy : $copy . $imageHtml)
                . '</div>';
        }

        $sectionHtml = '<section id="section-' . wbEsc($sec['id']) . '" data-type="' . wbEsc($sec['type']) . '" class="wb-sec ' . wbEsc($anim) . '" '
            . 'style="--bg:' . $bg . ';--fg:' . $fg . ';--accent:' . $accent . ';--size:' . $size . 'px;--mobile-size:' . $mSize . 'px;--pad:' . $pad . 'px;--mobile-pad:' . $mPad . 'px;--logo-size:' . $logo . 'px;--radius:' . $radius . 'px;font-family:' . $font . ';text-align:' . $align . ';">'
            . $inner
            . '</section>';

        $byType[$sec['type']][] = $sectionHtml;
        $allHtml[] = $sectionHtml;

        $cssSafe = wbPublicSectionCss($sec);
        if ($cssSafe !== '') {
            $allCss[] = $cssSafe;
        }
    }

    $cache = [
        'byType'   => $byType,
        'allHtml'  => implode("\n", $allHtml),
        'css'      => implode("\n", $allCss),
        'settings' => $live['admin_settings']
    ];

    return $cache;
}

/**
 * Outputs base + custom scoped CSS for the website builder sections.
 */
function wb_styles(): void
{
    $data = wb_storefront_data();
?>
    <style>
        *,
        *::before,
        *::after {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f5eee4;
            color: #2d161b;
            font-family: Georgia, "Noto Serif Tamil", serif;
            line-height: 1.6;
            perspective: 1200px;
        }

        .wb-wrap {
            width: min(1180px, 94%);
            margin: 18px auto 48px;
            display: flex;
            flex-direction: column;
            gap: 22px;
        }

        .wb-sec {
            background: var(--bg);
            color: var(--fg);
            padding: var(--pad);
            border-radius: var(--radius);
            overflow-wrap: anywhere;
        }

        .wb-sec .heading {
            font-size: var(--size);
            font-weight: 700;
            margin: 0 0 10px;
            line-height: 1.2;
        }

        .wb-sec p {
            line-height: 1.7;
            margin: 0 0 10px;
        }

        .wb-sec small {
            display: block;
            margin-bottom: 8px;
            font-size: 11px;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            opacity: .85;
        }

        .wb-sec .section-image {
            display: block;
            max-width: 100%;
            max-height: 400px;
            object-fit: contain;
            border-radius: 14px;
        }

        .wb-sec .site-header,
        .wb-sec .brand,
        .wb-sec .header-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .wb-sec .site-header {
            justify-content: space-between;
            flex-wrap: wrap;
        }

        .wb-sec .brand {
            text-decoration: none;
            color: inherit;
        }

        .wb-sec .brand .heading {
            margin: 0;
            font-size: 20px;
        }

        .wb-sec .brand small {
            margin: 0;
        }

        .wb-sec .brand .section-image {
            width: var(--logo-size);
            height: var(--logo-size);
            border-radius: 50%;
            object-fit: cover;
        }

        .wb-sec .action {
            display: inline-block;
            margin-top: 12px;
            padding: 11px 22px;
            border: 1px solid var(--accent);
            border-radius: 30px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            color: inherit;
            transition: transform .35s, box-shadow .35s;
        }

        .wb-sec .action:hover {
            transform: translateY(-4px) rotateX(8deg) scale(1.03);
        }

        .wb-sec details {
            position: relative;
        }

        .wb-sec summary {
            list-style: none;
            cursor: pointer;
            padding: 8px 12px;
            border: 1px solid var(--accent);
            border-radius: 8px;
        }

        .wb-sec .menu-content {
            position: absolute;
            right: 0;
            top: 115%;
            background: var(--bg);
            border: 1px solid var(--accent);
            border-radius: 12px;
            min-width: 180px;
            padding: 14px;
            z-index: 20;
        }

        .wb-sec .section-layout.split {
            display: grid;
            grid-template-columns: 1fr 1fr;
            align-items: center;
            gap: 28px;
        }

        .wb-sec .card-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 18px;
            margin-top: 16px;
            text-align: left;
        }

        .wb-sec .wb-db-card {
            text-decoration: none;
            color: inherit;
            display: flex;
            flex-direction: column;
            gap: 10px;
            padding: 18px;
            border: 1px solid var(--accent);
            border-radius: 16px;
            background: #ffffff14;
        }

        .wb-sec .wb-db-card img {
            width: 100%;
            height: 170px;
            object-fit: cover;
            border-radius: 10px;
        }

        .wb-sec .wb-db-card h3 {
            margin: 0;
            font-size: 18px;
        }

        .wb-sec .wb-db-card p {
            margin: 0;
            font-size: 14px;
            opacity: .88;
        }

        .wb-sec .wb-db-meta {
            margin-top: auto;
            padding-top: 10px;
            border-top: 1px solid #00000018;
            display: flex;
            justify-content: space-between;
            font-size: 13px;
            font-weight: 700;
        }

        .fade {
            animation: wbFade .6s ease both;
        }

        .rise {
            animation: wbRise .6s ease both;
        }

        @keyframes wbFade {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        @keyframes wbRise {
            from {
                opacity: 0;
                transform: translateY(18px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 768px) {
            .wb-sec {
                padding: var(--mobile-pad);
            }

            .wb-sec .heading {
                font-size: var(--mobile-size);
            }

            .wb-sec .section-layout.split {
                grid-template-columns: 1fr;
            }

            .wb-sec .hide-mobile {
                display: none;
            }
        }

        <?= $data['css'] ?>
    </style>
<?php
}

/**
 * Call any specific section type anywhere in your pages:
 * Example: wb_section('header'); wb_section('hero'); wb_section('services'); wb_section('contact');
 */
function wb_section(string $type, ?int $index = null): void
{
    $data = wb_storefront_data();
    $list = $data['byType'][$type] ?? [];

    if ($index !== null) {
        echo $list[$index] ?? '';
        return;
    }

    echo implode("\n", $list);
}

/**
 * Renders every active section in the exact sort order configured in the Website Builder.
 */
function wb_render_all(): void
{
    $data = wb_storefront_data();
    echo $data['allHtml'];
}
