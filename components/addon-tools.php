
<?php

// ==========================================
// HTML OUTPUT PROTECTION
// ==========================================

function atH($v): string
{
    return htmlspecialchars(
        (string) $v,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// ==========================================
// GET AVAILABLE FREE ADDON TOOLS
// ==========================================

function getAddonTools(): array
{
    global $db;

    static $rows = null;

    return $rows ??= $db->query("
        SELECT
            id,
            name,
            slug,
            short_description,
            main_image,
            icon_type,
            icon_value,
            is_free,
            actual_price
        FROM addon_tools
        WHERE status = 1
          AND is_free = 1
          AND (
              publish_status = 'published'
              OR (
                  publish_status = 'scheduled'
                  AND publish_from <= NOW()
                  AND publish_to > NOW()
              )
          )
        ORDER BY
            (sort_order = 0) ASC,
            sort_order ASC,
            id DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
}

// ==========================================
// ADDON TOOL ICON
// ==========================================

function atIcon(array $t): string
{
    $v = (string) ($t['icon_value'] ?? '');

    switch ($t['icon_type'] ?? 'none') {

        case 'bootstrap':

            if (preg_match('/^bi-[a-z0-9-]+$/D', $v)) {
                return '<i aria-hidden="true" class="bi '
                    . atH($v) . '"></i>';
            }

            break;

        case 'unicode':

            if (
                preg_match('/^[a-fA-F0-9]{4}$/D', $v)
                && hexdec($v) >= 0xe000
                && hexdec($v) <= 0xf8ff
            ) {
                return '<i class="bi" aria-hidden="true">&#x'
                    . $v . ';</i>';
            }

            break;

        case 'svg':

            if ($v !== '' && strlen($v) <= 65535) {

                return '<span class="at-icon at-icon-mask"
                    aria-hidden="true"
                    style="--at-icon-source:url(data:image/svg+xml;base64,'
                    . base64_encode($v)
                    . ')"></span>';
            }

            break;

        case 'url':

            if (
                filter_var($v, FILTER_VALIDATE_URL)
                && parse_url($v, PHP_URL_SCHEME) === 'https'
                && preg_match(
                    '/\.svg$/i',
                    parse_url($v, PHP_URL_PATH) ?? ''
                )
            ) {
                return '<img class="at-icon"
                    alt=""
                    loading="lazy"
                    decoding="async"
                    referrerpolicy="no-referrer"
                    src="' . atH($v) . '">';
            }

            break;
    }

    return '';
}

// ==========================================
// ADDON TOOL URL
// ==========================================

function atLink(array $t): string
{
    return rtrim(SITE_URL, '/')
        . '/adds-on/'
        . rawurlencode($t['slug']);
}

// ==========================================
// ADDON TOOL IMAGE
// ==========================================

function atImage(array $t): string
{
    $path = $t['main_image'] ?? '';

    if (
        !is_string($path)
        || !preg_match('~^[a-zA-Z0-9_./-]+$~D', $path)
        || str_contains($path, '..')
        || !preg_match(
            '~\.(?:png|jpe?g|webp|gif)$~iD',
            $path
        )
    ) {
        return '';
    }

    return '<img class="at-tool-image"
        loading="lazy"
        decoding="async"
        alt=""
        src="'
        . atH(
            rtrim(ADMIN_URL, '/')
                . '/'
                . ltrim($path, '/')
        )
        . '">';
}

// ==========================================
// ADDON TOOL CARD
// ==========================================

function getAddonToolHtml(array $t): string
{
    $image = atImage($t);
    $icon  = atIcon($t);
    $media = $image ?: $icon;

    $price = (int) ($t['is_free'] ?? 0) === 1
        ? 'Free'
        : '₹' . rtrim(
            rtrim(
                number_format(
                    (float) ($t['actual_price'] ?? 0),
                    2,
                    '.',
                    ','
                ),
                '0'
            ),
            '.'
        );

    return '<a class="at-card utm_tracking"
        data-utm-action="addon_card_click"
        href="' . atH(atLink($t)) . '">'

        . (
            $media
            ? '<div class="at-media'
            . ($image ? ' has-image' : '')
            . '">' . $media . '</div>'
            : ''
        )

        . '<div class="at-body">

            <div class="at-title-row">

                <strong>'
        . atH($t['name']) .
        '</strong>

                <small class="at-price">'
        . atH($price) .
        '</small>

            </div>

            <span>'
        . atH($t['short_description'] ?? '') .
        '</span>

            <div class="at-cta">

                <span>Explore Tool</span>

                <span aria-hidden="true">→</span>

            </div>

        </div>

    </a>';
}

// ==========================================
// SINGLE COMPACT TOOL LINK
// ==========================================

function atCompactToolLink(
    array $t,
    bool $showArrow = false
): string {

    $icon = atIcon($t);

    if ($icon === '') {
        $icon = '<span class="at-fallback"
            aria-hidden="true">✧</span>';
    }

    return '<a class="at-list-item utm_tracking"
        data-utm-action="addon_list_click"
        href="' . atH(atLink($t)) . '">'

        . $icon

        . '<span class="at-list-name">'
        . atH($t['name']) .
        '</span>'

        . (
            $showArrow
            ? '<span class="at-related-arrow"
                    aria-hidden="true">→</span>'
            : ''
        )

        . '</a>';
}

// ==========================================
// COMPACT ADDON TOOLS LIST
// ==========================================

function getAddonToolsList(array $tools): string
{
    if (!$tools) {
        return '';
    }

    $out = '<div class="at-list">';

    foreach ($tools as $t) {

        $out .= atCompactToolLink($t);
    }

    return $out . '</div>';
}

// ==========================================
// ADDON TOOL STYLES
// ==========================================

function addonToolStyles(): void
{
    static $done = false;

    if ($done) {
        return;
    }

    $done = true;

    echo <<<'CSS'
<style>

/* ==========================================
   SECTION
========================================== */

.at-directory-section {
    width: 100%;
    padding: 18px 0 8px;
    margin: 0;
    min-height: 0;
    height: auto;
    box-sizing: border-box;
}

.at-directory-section:last-child {
    padding-bottom: 0;
}

.at-directory-section h2 {
    margin: 0 0 14px;
    font-size: clamp(19px, 2.5vw, 26px);
    line-height: 1.35;
    color: var(--aa-heading, #351808);
    font-family: var(--aa-heading-font, inherit);
    font-weight: var(--aa-heading-weight, 700);
}

/* ==========================================
   FEATURED TOOL CARDS
========================================== */

.at-grid {
    display: grid;
    grid-template-columns:
        repeat(auto-fill, minmax(min(100%, 220px), 1fr));
    gap: 12px;
    align-items: stretch;
}

.at-card {
    display: flex;
    flex-direction: column;
    width: 100%;
    max-width: 300px;
    min-width: 0;
    box-sizing: border-box;
    overflow: hidden;
    overflow-wrap: anywhere;
    text-decoration: none;
    border: 1px solid var(--aa-border, #decba6);
    border-radius: 14px;
    background: var(--aa-surface, #fffdf8);
    color: var(--aa-paragraph, #54290f);
    transition:
        transform .25s ease,
        box-shadow .25s ease;
}

.at-media {
    display: grid;
    place-items: center;
    margin: 8px 8px 0;
    min-height: 48px;
    border-radius: 9px;
    overflow: hidden;
    font-size: 28px;
    background: var(--aa-background, #faf6ed);
    color: var(--aa-primary, #50151f);
}

.at-media.has-image {
    aspect-ratio: 16 / 9;
    max-height: 120px;
}

.at-media .at-tool-image {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: contain;
    transition: transform .35s ease;
}

.at-media .at-icon {
    width: 32px;
    height: 32px;
    object-fit: contain;
}

.at-body {
    display: flex;
    flex-direction: column;
    flex: 1;
    padding: 11px;
    gap: 8px;
    font-size: 13px;
    line-height: 1.5;
    font-family: var(--aa-paragraph-font, inherit);
}

.at-title-row {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 8px;
    color: var(--aa-heading, #351808);
}

.at-title-row strong {
    font-size: 14px;
    line-height: 1.4;
    font-family: var(--aa-subheading-font, inherit);
    font-weight: var(--aa-subheading-weight, 700);
}

.at-price {
    flex: none;
    padding: 3px 7px;
    font-size: 11px;
    font-weight: 700;
    border-radius: 999px;
    background: var(--aa-secondary, #e9b65c);
    color: var(--aa-heading, #351808);
}

.at-card .at-cta {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin-top: auto;
    min-height: 40px;
    padding: 8px 10px;
    border: 1px solid var(--aa-button-border, #651f2c);
    border-radius: 8px;
    background: var(
        --aa-button-bg,
        linear-gradient(135deg, #651f2c, #351018)
    );
    color: var(--aa-button-text, #f8e6bc);
    font-family: var(--aa-button-font, inherit);
    font-weight: var(--aa-button-weight, 700);
    font-size: 12px;
    box-shadow: 0 3px 0 var(--aa-button-shadow, #240b11);
}

/* ==========================================
   COMPACT TOOL LIST - AUTOMATIC WRAPPING

   No fixed columns.
   Width depends on the tool name.
   Same behavior on desktop and mobile.
========================================== */

.at-list,
.aa-related-compact .aa-related-links {
    display: flex;
    flex-direction: row;
    flex-wrap: wrap;
    align-items: center;
    justify-content: flex-start;
    align-content: flex-start;
    gap: 7px;
    width: 100%;
    min-width: 0;
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

.at-list a.at-list-item,
.aa-related-compact .aa-related-links a.at-list-item {
    display: inline-flex;
    flex: 0 0 auto;
    flex-direction: row;
    align-items: center;
    justify-content: flex-start;
    gap: 6px;

    width: auto;
    max-width: 100%;
    min-width: 0;

    min-height: 36px;
    height: auto;
    padding: 7px 10px;
    margin: 0;

    box-sizing: border-box;

    border: 1px solid var(--aa-border, #decba6);
    border-radius: 9px;

    background: var(--aa-surface, #fffdf8);
    color: var(--aa-paragraph, #54290f);

    font-family: var(--aa-paragraph-font, inherit);
    font-weight: var(--aa-paragraph-weight, 400);
    font-size: 12px;
    line-height: 1.4;

    text-align: left;
    text-decoration: none;
    white-space: normal;

    transition:
        background .2s ease,
        border-color .2s ease,
        transform .2s ease;
}

.at-list-item .at-list-name {
    display: block;
    flex: 0 1 auto;
    min-width: 0;
    max-width: 100%;
    white-space: normal;
    overflow-wrap: anywhere;
    word-break: normal;
}

/* ==========================================
   COMPACT TOOL ICONS
========================================== */

.at-list-item .at-icon,
.at-list-item .at-tool-image,
.at-list-item .at-fallback,
.at-list-item .bi {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 17px;
    height: 17px;
    flex: 0 0 17px;
    font-size: 16px;
    line-height: 1;
    object-fit: contain;
    color: var(--aa-primary, #50151f) !important;
}

.at-list-item .bi::before,
.at-media .bi::before {
    color: inherit !important;
}

.at-media .bi {
    color: var(--aa-primary, #50151f) !important;
}

.at-icon-mask {
    display: inline-block;
    flex: none;
    background-color: var(--aa-primary, #50151f);

    -webkit-mask:
        var(--at-icon-source) center / contain no-repeat;

    mask:
        var(--at-icon-source) center / contain no-repeat;
}

.at-list-item .at-related-arrow {
    flex: none;
    font-size: 12px;
    color: var(--aa-primary, #50151f);
}

/* ==========================================
   RELATED ADDON TOOLS
========================================== */

.at-related {
    width: min(900px, calc(100% - 32px));
    margin: 16px auto 20px;
    box-sizing: border-box;
}

.at-related h2 {
    font-size: clamp(18px, 2.4vw, 22px);
    margin: 0 0 12px;
    color: var(--aa-heading, #351808);
}

/* ==========================================
   HOVER AND ACCESSIBILITY
========================================== */

.at-list-item:focus-visible,
.at-card:focus-visible {
    outline: 2px solid var(--aa-primary, #50151f);
    outline-offset: 3px;
}

@media (hover: hover) {

    .at-list a.at-list-item:hover,
    .aa-related-compact .aa-related-links a.at-list-item:hover {
        border-color: var(--aa-primary, #50151f);
        background: var(--aa-background, #faf6ed);
        text-decoration: none;
        transform: translateY(-1px);
    }

}

@media (hover: hover) and (prefers-reduced-motion: no-preference) {

    .at-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 28px #0002;
    }

    .at-card:hover .at-tool-image {
        transform: scale(1.04);
    }

}

/* ==========================================
   RESPONSIVE FEATURED CARDS
========================================== */

@media (min-width: 1100px) {

    .at-grid {
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }

}

@media (min-width: 480px) and (max-width: 1099px) {

    .at-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

}

@media (max-width: 479px) {

    .at-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .at-card {
        max-width: none;
        min-width: 0;
        border-radius: 12px;
    }

    .at-media {
        margin: 6px 6px 0;
        border-radius: 8px;
    }

    .at-media.has-image {
        display: block;
        position: relative;
        aspect-ratio: 16 / 9;
        min-height: 0;
        max-height: none;
        padding: 0;
        overflow: hidden;
    }

    .at-media.has-image .at-tool-image {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: center;
        margin: 0;
        padding: 0;
    }

    .at-body {
        padding: 9px;
        gap: 7px;
        font-size: 11px;
    }

    .at-title-row {
        flex-direction: column;
        gap: 6px;
    }

    .at-title-row strong {
        font-size: 13px;
        overflow-wrap: anywhere;
    }

    .at-price {
        font-size: 10px;
    }

    .at-body > span {
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .at-card .at-cta {
        min-height: 36px;
        padding: 7px 8px;
        font-size: 11px;
        gap: 4px;
        box-sizing: border-box;
    }

    .at-cta span:last-child {
        flex-shrink: 0;
    }

    .at-list,
    .aa-related-compact .aa-related-links {
        gap: 5px;
    }

    .at-list a.at-list-item,
    .aa-related-compact .aa-related-links a.at-list-item {
        font-size: 11px;
        padding: 6px 8px;
        min-height: 36px;
        gap: 5px;
        border-radius: 8px;
    }

    .at-list-item .at-icon,
    .at-list-item .at-fallback,
    .at-list-item .bi {
        width: 15px;
        height: 15px;
        flex-basis: 15px;
        font-size: 14px;
    }

}

/* ==========================================
   REDUCED MOTION
========================================== */

@media (prefers-reduced-motion: reduce) {

    .at-card,
    .at-tool-image,
    .at-list-item {
        transition: none !important;
        transform: none !important;
    }

}

</style>
CSS;
}

// ==========================================
// RENDER RELATED ADDON TOOLS
// ==========================================

function renderRelatedAddonTools(
    string $exclude = ''
): void {

    $tools = array_values(
        array_filter(
            getAddonTools(),
            static fn(array $t): bool =>
            $t['slug'] !== $exclude
        )
    );

    if (!$tools) {
        return;
    }

    echo '<section class="at-related"
        aria-label="More astrology tools">

        <h2>Explore More Astrology Tools</h2>'

        . getAddonToolsList($tools)

        . '</section>';
}
