<?php
function websiteHome(): string
{
    return rtrim(SITE_URL, '/') . '/';
}
function websiteName(): string
{
    return trim((string)getSiteSetting('site_name', 'AARADHANAI')) ?: 'AARADHANAI';
}
function websitePageUrl(string $slug): string
{
    return websiteHome() . 'page/' . rawurlencode($slug);
}
function websiteReportUrl(): string
{
    return websiteHome() . '#services';
}
function websitePages(string $position): array
{
    global $db;
    static $pages = null;
    if ($pages === null) {
        try {
            $pages = $db->query("SELECT title,slug,show_in_header,show_in_footer FROM site_pages WHERE status='published' ORDER BY sort_order,id")->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            error_log('Website pages unavailable');
            $pages = [];
        }
    }
    if (!in_array($position, ['header', 'footer'], true)) return [];
    return array_values(array_filter($pages, static fn($p) => (int)$p['show_in_' . $position] === 1));
}
function websiteThemeDefaults(): array
{
    return json_decode(file_get_contents(__DIR__ . '/theme-defaults.json'), true, 32, JSON_THROW_ON_ERROR);
}
function getWebsiteTheme(): array
{
    global $db;
    static $theme = null;
    if ($theme !== null) return $theme;
    $theme = websiteThemeDefaults();
    try {
        $saved = json_decode((string)$db->query('SELECT theme_json FROM website_basic_settings WHERE id=1')->fetchColumn(), true, 32, JSON_THROW_ON_ERROR);
        if (!is_array($saved)) return $theme;
        foreach ($theme as $k => $d) {
            $v = $saved[$k] ?? null;
            if (is_string($d) && $d[0] === '#') {
                if (is_string($v) && preg_match('/^#[a-f0-9]{6}$/iD', $v)) $theme[$k] = $v;
            } elseif (substr($k, -5) === '_mode') {
                if (in_array($v, ['solid', 'gradient'], true)) $theme[$k] = $v;
            } elseif (substr($k, -6) === '_angle') {
                if ((is_int($v) || is_string($v)) && filter_var($v, FILTER_VALIDATE_INT) !== false) $theme[$k] = max(0, min(360, (int)$v));
            } elseif (substr($k, -7) === '_weight') {
                if ((is_int($v) || is_string($v)) && preg_match('/^[1-9]00$/D', (string)$v)) $theme[$k] = (int)$v;
            } elseif (substr($k, -5) === '_font') {
                if (is_string($v) && preg_match('/^(system|arial|georgia|verdana|times|font_[1-9][0-9]{0,17})$/D', $v)) $theme[$k] = $v;
            }
        }
    } catch (Throwable $e) {
        error_log('Website theme unavailable');
    }
    return $theme;
}
function getThemeSetting(string $key, $default = '')
{
    return getWebsiteTheme()[$key] ?? $default;
}
function themeColor(string $key, string $default = '#50151f'): string
{
    $v = getThemeSetting($key, $default);
    return is_string($v) && preg_match('/^#[a-f0-9]{6}$/iD', $v) ? $v : '#50151f';
}
function themeBackground(string $g): string
{
    if (!in_array($g, ['nav', 'nav_button', 'button', 'footer', 'popup'], true)) return themeColor('primary');
    $s = themeColor($g . '_start');
    if (getThemeSetting($g . '_mode') === 'solid') return $s;
    $m = in_array($g, ['nav', 'nav_button'], true) ? themeColor($g . '_middle') . ($g === 'nav_button' ? ' 55%' : '') . ',' : '';
    return 'linear-gradient(' . (int)getThemeSetting($g . '_angle', 135) . 'deg,' . $s . ',' . $m . themeColor($g . '_end') . ')';
}
function themeFont(string $g): string
{
    $v = getThemeSetting($g . '_font', 'system');
    $f = ['system' => 'system-ui, sans-serif', 'arial' => 'Arial, sans-serif', 'georgia' => 'Georgia, serif', 'verdana' => 'Verdana, sans-serif', 'times' => '"Times New Roman", serif'];
    return $f[$v] ?? ('"' . $v . '", system-ui, sans-serif');
}
function themeFontWeight(string $g): int
{
    return (int)getThemeSetting($g . '_weight', 400);
}
function websiteThemeStyles(): void
{
    static $done = false;
    if ($done) return;
    $done = true;
    $t = getWebsiteTheme();
    $groups = ['heading', 'subheading', 'paragraph', 'button', 'nav', 'footer'];
    echo '<style id="aa-global-theme">';
    $ids = [];
    foreach ($groups as $g) {
        if (preg_match('/^font_([1-9][0-9]{0,17})$/D', $t[$g . '_font'], $m)) $ids[] = $m[1];
    }
    foreach (array_unique($ids) as $id) {
        $url = str_replace(['"', "'", '<', '>', '\\', "\r", "\n"], ['%22', '%27', '%3C', '%3E', '%5C', '', ''], websiteHome() . 'theme-font.php?id=' . $id);
        echo '@font-face{font-family:font_' . $id . ';src:url("' . $url . '");font-display:swap;}';
    }
    echo ':root{';
    foreach ($t as $k => $v) {
        if (is_string($v) && preg_match('/^#[a-f0-9]{6}$/iD', $v)) echo '--aa-' . str_replace('_', '-', $k) . ':' . $v . ';';
    }
    foreach (['nav', 'nav_button', 'button', 'footer', 'popup'] as $g) echo '--aa-' . str_replace('_', '-', $g) . '-bg:' . themeBackground($g) . ';';
    foreach ($groups as $g) echo '--aa-' . $g . '-font:' . themeFont($g) . ';--aa-' . $g . '-weight:' . themeFontWeight($g) . ';';
    echo '}</style>';
}
