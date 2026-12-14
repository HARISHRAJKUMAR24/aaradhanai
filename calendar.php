<?php

declare(strict_types=1);

require_once __DIR__ . '/config/autoload.php';
require_once __DIR__ . '/config/functions.php';
require_once __DIR__ . '/config/customer-auth.php';
require_once __DIR__ . '/config/website-theme.php';
require_once __DIR__ . '/components/daily-calendar.php';

header('Cache-Control: no-store, private');

$base = rtrim(SITE_URL, '/');

$calendarUrl = $base . '/calendar';

$customer = caUser($db);

$siteName = websiteName();

?>

<!doctype html>
<html lang="ta">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
        content="width=device-width, initial-scale=1">

    <title>
        Daily Calendar | <?= h($siteName) ?>
    </title>

    <link rel="canonical"
        href="<?= h($calendarUrl) ?>">

    <link rel="icon"
        href="<?= h(customerFavicon()) ?>">

    <link rel="stylesheet"
        href="<?= h($base) ?>/assets/css/style.css">

    <?php websiteThemeStyles(); ?>

    <style>
        body {
            margin: 0;
            min-height: 100vh;
            background: var(--aa-background);
            color: var(--aa-paragraph);
            font-family: var(--aa-paragraph-font);
            font-weight: var(--aa-paragraph-weight);
        }

        .aa-calendar-page {
            width: 100%;
            min-height: 65vh;
            max-width: 760px;
            margin: 0 auto;
            padding: clamp(8px, 3vw, 28px);
            box-sizing: border-box;
        }
    </style>

</head>

<body>

    <?php require __DIR__ . '/includes/nav-bar.php'; ?>

    <main class="aa-calendar-page">

        <?php renderDailyCalendar(); ?>

    </main>

    <?php require __DIR__ . '/includes/footer.php'; ?>

    <script
        src="<?= h($base) ?>/assets/js/utm-tracking.js"
        data-site-url="<?= h($base) ?>"
        defer>
    </script>

</body>

</html>