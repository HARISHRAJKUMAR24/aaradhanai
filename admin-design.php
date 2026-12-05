<?php

declare(strict_types=1);

require_once __DIR__ . '/config/functions.php';

$siteData = wb_storefront_data();
$siteName = $siteData['settings']['site_name'] ?? 'AARADHANAI';
$favicon  = !empty($siteData['settings']['favicon_image'])
    ? rtrim(ADMIN_SITE_URL, '/') . '/' . ltrim((string) $siteData['settings']['favicon_image'], '/')
    : '';
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= wbEsc($siteName) ?> | Vedic Astrology Services</title>
    <?php if ($favicon !== ''): ?>
        <link rel="icon" href="<?= wbEsc($favicon) ?>">
    <?php endif; ?>
    <?php wb_styles(); ?>
</head>

<body>
    <?php wb_section('announcement'); ?>

    <div class="wb-wrap">
        <?php wb_section('about'); ?>
        <?php wb_section('header'); ?>
        <?php wb_section('hero'); ?>
        <?php wb_section('services'); ?>
        <?php wb_section('steps'); ?>
        <?php wb_section('contact'); ?>
        <?php wb_section('footer'); ?>
        <?php wb_section('about'); ?>
    </div>
</body>

</html>