<?php
require_once __DIR__ . '/config/autoload.php';
require_once __DIR__ . '/config/website-theme.php';
$slug = is_string($_GET['slug'] ?? null) ? trim($_GET['slug']) : '';
$page = null;
if (preg_match('/^[a-z0-9][a-z0-9-]{0,199}$/D', $slug)) {
    $stmt = $db->prepare("SELECT title,content_html,meta_title,meta_description FROM site_pages WHERE slug=? AND status='published' LIMIT 1");
    $stmt->execute([$slug]);
    $page = $stmt->fetch(PDO::FETCH_ASSOC);
}
if (!$page) http_response_code(404);
$title = $page ? ($page['meta_title'] ?: $page['title']) : 'Page not found';
// Render stored content as safe text, preserving paragraph breaks.
$content = $page ? html_entity_decode(strip_tags(preg_replace('~</(?:p|div|li|h[1-6])\s*>|<br\s*/?>~i', "\n\n", $page['content_html'])), ENT_QUOTES | ENT_HTML5, 'UTF-8') : 'This page is unavailable.';
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= h($title) ?> | <?= h((string)getSiteSetting('site_name', 'AARADHANAI')) ?></title>
    <meta name="description" content="<?= h((string)($page['meta_description'] ?? '')) ?>">
    <link rel="icon" href="<?= h(customerFavicon()) ?>">
    <link rel="stylesheet" href="<?= h(SITE_URL) ?>/assets/css/style.css">
    <style>
        body {
            margin: 0;
            background: #f5eee4;
            font-family: system-ui;
            color: #302322
        }

        .aa-page {
            width: min(860px, 92%);
            margin: 32px auto 60px;
            min-height: 50vh;
            box-sizing: border-box;
            padding: clamp(18px, 4vw, 42px);
            background: #fffdf8;
            border: 1px solid #eadfce;
            border-radius: 16px;
            box-shadow: 0 12px 30px #50151f0d
        }

        .aa-page h1 {
            color: #50151f;
            font-size: clamp(24px, 4vw, 36px);
            margin: 0 0 20px
        }

        .aa-page-content {
            white-space: pre-wrap;
            overflow-wrap: anywhere;
            line-height: 1.8
        }
    </style><?php websiteThemeStyles(); ?>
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

        .aa-page {
            background: var(--aa-surface);
            border-color: var(--aa-border);
            box-shadow: 0 12px 30px color-mix(in srgb, var(--aa-primary) 8%, transparent)
        }

        .aa-page h1 {
            color: var(--aa-heading);
            font-family: var(--aa-heading-font);
            font-weight: var(--aa-heading-weight)
        }

        .aa-page-content {
            color: var(--aa-paragraph);
            font-family: var(--aa-paragraph-font);
            font-weight: var(--aa-paragraph-weight)
        }
    </style>
</head>

<body>
    <?php require __DIR__ . '/includes/nav-bar.php'; ?>
    <main class="aa-page">
        <h1><?= h($page ? $page['title'] : 'Page not found') ?></h1>
        <div class="aa-page-content"><?= h(trim($content)) ?></div>
    </main>
    <?php require __DIR__ . '/includes/footer.php'; ?>
</body>

</html>