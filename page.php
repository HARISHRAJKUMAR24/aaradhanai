<?php
require_once __DIR__ . '/config/autoload.php';
require_once __DIR__ . '/config/website-theme.php';

// Rebuild only approved HTML elements and attributes. Never echo raw editor HTML.
function aaPageSafeHtml(string $html): string
{
    if (!class_exists('DOMDocument')) {
        return '<p>' . nl2br(h(strip_tags($html))) . '</p>';
    }
    $doc = new DOMDocument();
    $old = libxml_use_internal_errors(true);
    try {
        $ok = $doc->loadHTML('<!doctype html><html><head><meta charset="UTF-8"></head><body>' . $html . '</body></html>', LIBXML_NONET);
    } finally {
        libxml_clear_errors();
        libxml_use_internal_errors($old);
    }
    if (!$ok) return '';
    $allowed = explode(' ', 'h1 h2 h3 h4 h5 h6 p div span b strong i em u s strike del sub sup br hr ul ol li blockquote pre code a table thead tbody tfoot tr th td caption');
    $blocked = explode(' ', 'script style iframe object embed svg math form input button textarea select template noscript link meta base head');
    $walk = function ($node) use (&$walk, $allowed, $blocked): string {
        if ($node instanceof DOMText) return h($node->nodeValue);
        if (!($node instanceof DOMElement)) return '';
        $tag = strtolower($node->tagName);
        if (in_array($tag, $blocked, true)) return '';
        $inner = '';
        foreach ($node->childNodes as $child) $inner .= $walk($child);
        if (!in_array($tag, $allowed, true)) return $inner;
        $attrs = '';
        if ($tag === 'a') {
            $url = trim($node->getAttribute('href'));
            if (!preg_match('/[\x00-\x20\x7f\\\\]/', $url) && (preg_match('~^https?://~i', $url) && filter_var($url, FILTER_VALIDATE_URL) || preg_match('~^(?:mailto:[^<>]+|tel:\+?[0-9-]+|/(?!/)[^<>]*|#[a-zA-Z0-9_-]+)$~D', $url))) {
                $attrs .= ' href="' . h($url) . '" rel="noopener noreferrer"';
            }
        }
        $styles = [];
        foreach (explode(';', $node->getAttribute('style')) as $rule) {
            $pair = explode(':', $rule, 2);
            if (count($pair) !== 2) continue;
            [$k, $v] = array_map('trim', $pair);
            $k = strtolower($k);
            $v = strtolower($v);
            if (($k === 'text-align' && in_array($v, ['left', 'right', 'center', 'justify'], true)) || ($k === 'font-weight' && preg_match('/^(?:normal|bold|[1-9]00)$/D', $v)) || ($k === 'font-style' && in_array($v, ['normal', 'italic'], true)) || ($k === 'text-decoration' && in_array($v, ['none', 'underline', 'line-through'], true)) || (in_array($k, ['color', 'background-color'], true) && preg_match('/^#[0-9a-f]{3}(?:[0-9a-f]{3})?$/D', $v)) || ($k === 'font-size' && preg_match('/^(?:1[0-9]|[2-5][0-9]|60)px$/D', $v))) $styles[] = $k . ':' . $v;
        }
        if ($styles) $attrs .= ' style="' . h(implode(';', $styles)) . '"';
        foreach (['colspan', 'rowspan', 'start'] as $attr) {
            if ((in_array($tag, ['td', 'th'], true) && $attr !== 'start') || ($tag === 'ol' && $attr === 'start')) {
                $v = $node->getAttribute($attr);
                if (preg_match('/^[1-9][0-9]?$/D', $v)) $attrs .= ' ' . $attr . '="' . $v . '"';
            }
        }
        if (in_array($tag, ['br', 'hr'], true)) return '<' . $tag . $attrs . '>';
        return '<' . $tag . $attrs . '>' . $inner . '</' . $tag . '>';
    };
    $out = '';
    $body = $doc->getElementsByTagName('body')->item(0);
    if ($body) foreach ($body->childNodes as $child) $out .= $walk($child);
    return $out;
}
$slug = is_string($_GET['slug'] ?? null) ? trim($_GET['slug']) : '';
$page = null;
if (preg_match('/^[a-z0-9][a-z0-9-]{0,199}$/D', $slug)) {
    $stmt = $db->prepare("SELECT title,content_html,meta_title,meta_description FROM site_pages WHERE slug=? AND status='published' LIMIT 1");
    $stmt->execute([$slug]);
    $page = $stmt->fetch(PDO::FETCH_ASSOC);
}
if (!$page) http_response_code(404);
$title = $page ? (trim((string)$page['meta_title']) ?: $page['title']) : 'Page not found';
$content = $page ? aaPageSafeHtml((string)$page['content_html']) : '<p>This page is unavailable.</p>';
$hasHeading = (bool)preg_match('~<h1(?:\s|>)~i', $content);
$description = trim((string)($page['meta_description'] ?? ''));
if ($description === '' && $page) $description = mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags(str_replace(['</p>', '</h1>', '</h2>', '<br>'], ' ', $content)))), 0, 160, 'UTF-8');
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= h($title) ?> | <?= h((string)getSiteSetting('site_name', 'AARADHANAI')) ?></title>
    <meta name="description" content="<?= h($description) ?>">
    <?php if (!$page): ?>
        <meta name="robots" content="noindex,follow"><?php endif; ?>
    <link rel="icon" href="<?= h(customerFavicon()) ?>">
    <link rel="stylesheet" href="<?= h(SITE_URL) ?>/assets/css/style.css">
    <?php websiteThemeStyles(); ?>
    <style>
        :root {
            --wine: var(--aa-primary);
            --dk: var(--aa-nav-start);
            --gold: var(--aa-secondary);
            --gl: var(--aa-nav-text);
            --paper: var(--aa-surface);
            --ink: var(--aa-paragraph);
            --muted: var(--aa-paragraph);
            --line: var(--aa-border)
        }

        body {
            margin: 0;
            background: var(--aa-background);
            color: var(--aa-paragraph);
            font-family: var(--aa-paragraph-font);
            font-weight: var(--aa-paragraph-weight)
        }

        .aa-page {
            width: min(960px, 92%);
            margin: 28px auto 36px;
            box-sizing: border-box;
            padding: clamp(20px, 4vw, 44px);
            background: var(--aa-surface);
            border: 1px solid var(--aa-border);
            border-radius: 18px;
            box-shadow: 0 12px 30px #50151f0d;
            min-height: 50vh;
            overflow-wrap: anywhere
        }

        .aa-page-content {
            font-family: var(--aa-paragraph-font);
            font-weight: var(--aa-paragraph-weight);
            line-height: 1.8;
            font-size: 16px
        }

        .aa-page h1,
        .aa-page h2,
        .aa-page h3,
        .aa-page h4,
        .aa-page h5,
        .aa-page h6 {
            color: var(--aa-heading);
            font-family: var(--aa-heading-font);
            font-weight: var(--aa-heading-weight);
            line-height: 1.35
        }

        .aa-page h1 {
            font-size: clamp(25px, 4vw, 36px);
            margin: 0 0 22px
        }

        .aa-page h2 {
            font-size: clamp(20px, 2.6vw, 25px);
            margin: 30px 0 12px
        }

        .aa-page h3 {
            font-size: 19px;
            margin: 22px 0 10px
        }

        .aa-page p {
            margin: 0 0 14px
        }

        .aa-page ul,
        .aa-page ol {
            margin: 12px 0 18px;
            padding-inline-start: 26px
        }

        .aa-page ul {
            list-style: disc outside
        }

        .aa-page ol {
            list-style: decimal outside
        }

        .aa-page li {
            margin: 5px 0
        }

        .aa-page li>p {
            margin: 0 0 5px
        }

        .aa-page a {
            color: var(--aa-primary);
            text-decoration: underline;
            text-underline-offset: 3px
        }

        .aa-page strong,
        .aa-page b {
            font-weight: 700
        }

        .aa-page table {
            display: block;
            overflow-x: auto;
            border-collapse: collapse;
            max-width: 100%
        }

        .aa-page td,
        .aa-page th {
            border: 1px solid var(--aa-border);
            padding: 8px
        }

        .aa-page pre {
            white-space: pre-wrap
        }

        .aa-page blockquote {
            border-inline-start: 3px solid var(--aa-secondary);
            padding-inline-start: 16px;
            margin: 16px 0
        }

        .aa-page hr {
            border: 0;
            border-top: 1px solid var(--aa-border)
        }

        @media(max-width:600px) {
            .aa-page {
                width: 94%;
                margin: 16px auto 24px;
                padding: 18px
            }

            .aa-page-content {
                font-size: 15px
            }
        }
    </style>
</head>

<body>
    <?php require __DIR__ . '/includes/nav-bar.php'; ?>
    <main class="aa-page">
        <?php if (!$hasHeading): ?><h1><?= h($page ? $page['title'] : 'Page not found') ?></h1><?php endif; ?>
        <div class="aa-page-content"><?= $content ?></div>
    </main>
    <?php require __DIR__ . '/includes/footer.php'; ?>
</body>

</html>