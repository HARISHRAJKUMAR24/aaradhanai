<?php
// Include inside <head>, after charset and viewport. No output from customer data.
(static function (array $page): void {
    $clean = static function ($value): string {
        if (!is_string($value)) return '';
        return trim(preg_replace('/\s+/u', ' ', strip_tags($value)) ?? '');
    };
    $escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $brand = $clean(getSiteSetting('site_name', 'AARADHANAI')) ?: 'AARADHANAI';
    $kind = $page['kind'] ?? 'page';
    $row = $page['row'] ?? [];
    $private = !empty($page['private']);
    $name = $clean($row['name'] ?? '');
    $title = $clean($page['title'] ?? '') ?: ($name ? $name . ' | ' . $brand : $brand . ' | Astrology services');
    $description = $clean($row['short_description'] ?? '') ?: $clean($page['description'] ?? '');
    $keywords = '';
    if (!$private) {
        if ($kind === 'site') {
            $title = $clean(getSiteSetting('meta_title', '')) ?: $title;
            $description = $clean(getSiteSetting('meta_description', '')) ?: $description;
            $keywords = $clean(getSiteSetting('meta_keywords', ''));
        } else {
            $title = $clean($row['meta_title'] ?? '') ?: $title;
            $description = $clean($row['meta_description'] ?? '') ?: $description;
            $keywords = $clean($row['meta_keywords'] ?? '');
        }
    }
    $base = rtrim(SITE_URL, '/');
    $slug = $row['slug'] ?? '';
    $canonical = '';
    if (!$private && is_string($slug) && preg_match('/^[a-z0-9-]{1,150}$/D', $slug)) {
        if ($kind === 'domain') $canonical = $base . '/start/' . rawurlencode($slug);
        if ($kind === 'tool') $canonical = $base . '/adds-on/' . rawurlencode($slug);
    }
    if (!$private && isset($page['path']) && is_string($page['path']) && preg_match('~^/[a-zA-Z0-9/_-]*$~D', $page['path'])) $canonical = $base . $page['path'];
    echo '<title>' . $escape($title) . "</title>\n";
    $meta = static function (string $attribute, string $key, string $value) use ($escape): void {
        if ($value !== '') echo '<meta ' . $attribute . '="' . $escape($key) . '" content="' . $escape($value) . "\">\n";
    };
    if ($private) { $meta('name', 'robots', 'noindex, nofollow'); return; }
    $meta('name', 'description', $description);
    $meta('name', 'keywords', $keywords);
    $meta('name', 'robots', 'index, follow, max-image-preview:large');
    if ($canonical !== '') echo '<link rel="canonical" href="' . $escape($canonical) . "\">\n";
    $meta('property', 'og:type', 'website');
    $meta('property', 'og:site_name', $brand);
    $meta('property', 'og:title', $title);
    $meta('property', 'og:description', $description);
    $meta('property', 'og:url', $canonical);
    $meta('name', 'twitter:card', 'summary');
    $meta('name', 'twitter:title', $title);
    $meta('name', 'twitter:description', $description);
})($aaSeoPage ?? []);
