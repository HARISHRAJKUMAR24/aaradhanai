<?php
require_once __DIR__ . '/config/autoload.php';
require_once __DIR__ . '/config/website-theme.php';
require_once __DIR__ . '/config/customer-auth.php';
require_once __DIR__ . '/config/google-phone.php';
require_once __DIR__ . '/components/astro-domains.php';
$slug = is_string($_GET['slug'] ?? null) ? $_GET['slug'] : '';
$d = customerFindAstroDomain($db, $slug);
if (!$d) {
    http_response_code(404);
    exit('Service not found.');
}
$plan = rtrim(SITE_URL, '/') . '/plan/' . rawurlencode($d['slug']);
// Returning customers skip the entry page entirely.
if (caUser($db)) {
    header('Location: ' . $plan, true, 303);
    exit;
}
$_SESSION['ca_nonce'] ??= bin2hex(random_bytes(32));
$error = '';
$mobileError = '';
$oldMobile = '';
$oldCode = '91';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['astro_customer_csrf'], $_POST['csrf'])) throw new RuntimeException('Invalid request');
        if (($_POST['action'] ?? '') === 'logout') {
            $token = $_COOKIE['aa_customer_login'] ?? '';
            if (is_string($token)) {
                $s = $db->prepare('DELETE FROM customer_login_tokens WHERE token_hash=?');
                $s->execute([hash('sha256', $token)]);
            }
            caCookie('', time() - 3600);
            session_regenerate_id(true);
            header('Location: ' . SITE_URL . '/start/' . rawurlencode($slug));
            exit;
        }
        if (($_POST['action'] ?? '') === 'mobile') {
            if (caUser($db)) {
                header('Location: ' . $plan, true, 303);
                exit;
            }
            $mobile = $_POST['mobile'] ?? '';
            $code = $_POST['country_code'] ?? '';
            $oldMobile = is_string($mobile) ? substr(trim($mobile), 0, 30) : '';
            $oldCode = is_string($code) ? substr($code, 0, 3) : '91';
            if (!is_string($code) || !preg_match('/^[1-9][0-9]{0,2}$/D', $code)) {
                $mobileError = 'Please select a valid country code.';
                throw new RuntimeException('Invalid country code');
            }
            if (!is_string($mobile) || !preg_match('/^[0-9]{4,14}$/D', trim($mobile)) || strlen($code . trim($mobile)) > 15 || ($code === '91' && !preg_match('/^[6-9][0-9]{9}$/D', trim($mobile)))) {
                $mobileError = $code === '91'
                    ? 'Please enter a valid 10-digit mobile number starting with 6, 7, 8 or 9.'
                    : 'Please enter a valid mobile number for the selected country.';
                throw new RuntimeException('Invalid mobile');
            }
            $hits = array_filter($_SESSION['ca_mobile_hits'] ?? [], static fn($t) => is_int($t) && $t > time() - 3600);
            if (count($hits) >= 5) {
                $mobileError = 'Too many attempts. Please try again later.';
                throw new RuntimeException('Registration limit');
            }
            $hits[] = time();
            $_SESSION['ca_mobile_hits'] = $hits;
            $db->beginTransaction();
            try {
                $s = $db->prepare('INSERT INTO customers(mobile) VALUES(?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)');
                $s->execute(['+' . $code . trim($mobile)]);
                $id = (int)$db->lastInsertId();
                $check = $db->prepare('SELECT status, google_sub FROM customers WHERE id=? FOR UPDATE');
                $check->execute([$id]);
                $profile = $check->fetch(PDO::FETCH_ASSOC);
                if (!$profile || (int)$profile['status'] !== 1 || $profile['google_sub'] !== null) {
                    throw new RuntimeException('Account unavailable');
                }
                caLogin($db, $id, false);
                $db->commit();
            } catch (Throwable $e) {
                if ($db->inTransaction()) $db->rollBack();
                throw $e;
            }
            header('Location: ' . $plan, true, 303);
            exit;
        }
        if (($_POST['action'] ?? '') !== 'google') throw new RuntimeException('Unsupported action');
        if (!is_string($_POST['credential'] ?? null)) throw new RuntimeException('Invalid code');
        $v = caGoogleCode($_POST['credential']);
        $id = caGoogleSave($db, $v);
        caLogin($db, $id, true);
        header('Location: ' . $plan, true, 303);
        exit;
    } catch (Throwable $e) {
        error_log('Customer entry failed: ' . get_class($e));
        if ($mobileError === '') {
            $error = 'Unable to sign in. Please try again.';
        }
    }
}
$_SESSION['ca_nonce'] ??= bin2hex(random_bytes(32));
$site = (string)getSiteSetting('site_name', 'AARADHANAI');
// Random suggestions: exclude the selected service.
$suggestions = getAstroDomains('available', 4, $d['slug'], true);

?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <?php $aaSeoPage = ['kind'=>'domain','row'=>$d,'title'=>$d['name'] . ' | ' . $site]; require __DIR__ . '/includes/seo-header.php'; unset($aaSeoPage); ?>
    <link rel="icon" href="<?= h(customerFavicon()) ?>">
    <style>
        * {
            box-sizing: border-box
        }

        body {
            margin: 0;
            background: #faf6ed;
            color: #30191d;
            font: 16px/1.6 system-ui, sans-serif
        }

        a {
            color: inherit
        }






        main {
            max-width: 1250px;
            margin: auto;
            padding: clamp(30px, 6vw, 85px) 24px;
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
            gap: clamp(28px, 5vw, 76px);
            align-items: center
        }

        .stage {
            position: relative;
            isolation: isolate;
            display: grid;
            place-items: center;
            min-height: 490px;
            perspective: 1000px;
            background: radial-gradient(ellipse, #ead3a570, transparent 70%)
        }

        .orbit {
            position: absolute;
            width: 82%;
            aspect-ratio: 1;
            border: 1px solid #b88a4a55;
            border-radius: 50%;
            z-index: -1;
            animation: spin 28s linear infinite
        }

        .orbit:after {
            content: '';
            position: absolute;
            top: 12%;
            left: 12%;
            width: 13px;
            height: 13px;
            border-radius: 50%;
            background: radial-gradient(circle at 30% 30%, #fff4cb, #ad7631);
            box-shadow: 0 0 20px #d6a34b
        }

        .orbit.two {
            width: 68%;
            border-style: dashed;
            animation-direction: reverse;
            animation-duration: 42s
        }

        .stage img {
            width: 88%;
            max-height: 440px;
            object-fit: contain;
            filter: drop-shadow(0 28px 18px #38200f40);
            animation: float 6s ease-in-out infinite
        }

        .shadow {
            position: absolute;
            bottom: 7%;
            width: 58%;
            height: 25px;
            background: #3d1b1930;
            filter: blur(15px);
            border-radius: 50%;
            z-index: -1
        }

        .eyebrow {
            font-size: 11px;
            letter-spacing: 2.5px;
            font-weight: 750;
            color: #92642d
        }

        h1 {
            font-family: Georgia, serif;
            font-weight: 500;
            font-size: clamp(34px, 4vw, 57px);
            line-height: 1.12;
            margin: 14px 0;
            color: #50151f;
            overflow-wrap: anywhere
        }

        p {
            color: #71635b;
            overflow-wrap: anywhere
        }

        .description {
            white-space: pre-line
        }

        .price {
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 28px;
            font-weight: 750;
            color: #8c5a20;
            margin: 20px 0
        }

        .price del {
            font-size: 16px;
            color: #8a8078;
            font-weight: 400
        }

        .card {
            background: #fffdf9;
            border: 1px solid #e3d1b1;
            border-radius: 22px;
            padding: clamp(18px, 3vw, 30px);
            box-shadow: 0 20px 55px #50151f12
        }

        .card h2 {
            font-size: 22px;
            margin: 0 0 8px
        }

        .card label {
            font-size: 13px;
            font-weight: 650;
            display: block;
            margin: 16px 0 7px
        }

        .phone {
            display: flex;
            border: 1px solid #d9c7ab;
            border-radius: 12px;
            overflow: hidden;
            background: white
        }

        .phone:focus-within {
            outline: 2px solid #ad823e
        }

        .phone span {
            padding: 14px;
            background: #f6ebd8;
            border-right: 1px solid #d9c7ab;
            font-weight: 650
        }

        .phone input {
            min-width: 0;
            width: 100%;
            border: 0;
            padding: 14px;
            font: inherit;
            outline: none
        }

        .cta {
            display: block;
            width: 100%;
            margin-top: 12px;
            padding: 14px 18px;
            text-align: center;
            border: 1px solid #a77a3d;
            border-radius: 12px;
            background: linear-gradient(135deg, #651f2c, #351018);
            color: #f8e6bc;
            font: 650 15px system-ui;
            text-decoration: none;
            cursor: pointer;
            box-shadow: 0 5px 0 #240b11;
            transition: transform .2s, box-shadow .2s
        }

        .cta:hover {
            transform: translateY(-2px);
            box-shadow: 0 7px 0 #240b11
        }

        .cta:active {
            transform: translateY(3px);
            box-shadow: 0 2px 0 #240b11
        }

        .divider {
            display: flex;
            align-items: center;
            gap: 12px;
            color: #8a8078;
            font-size: 12px;
            margin: 22px 0 16px
        }

        .divider:before,
        .divider:after {
            content: '';
            height: 1px;
            background: #e5d9c8;
            flex: 1
        }

        #googleButton {
            display: flex;
            justify-content: center;
            min-height: 44px
        }

        .muted {
            font-size: 12px;
            line-height: 1.6;
            margin: 14px 0 0
        }

        .error {
            background: #fff0ed;
            color: #a12626;
            padding: 10px;
            border-radius: 8px
        }

        .signout {
            background: none;
            border: 0;
            text-decoration: underline;
            color: #795b42;
            cursor: pointer;
            padding: 14px 0;
            font: inherit
        }

        .features {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 24px
        }

        .features span {
            font-size: 12px;
            border: 1px solid #e3d1b1;
            padding: 6px 12px;
            border-radius: 30px;
            color: #795b42
        }


        @keyframes spin {
            to {
                transform: rotate(360deg)
            }
        }

        @keyframes float {

            0%,
            100% {
                transform: translateY(0) rotateY(-5deg)
            }

            50% {
                transform: translateY(-17px) rotateY(5deg)
            }
        }

        @media(max-width:760px) {
            main {
                grid-template-columns: 1fr;
                gap: 20px;
                padding: 25px 18px 40px
            }

            .stage {
                min-height: 260px
            }

            .stage img {
                max-height: 280px;
                width: 78%
            }

            .orbit {
                width: min(75%, 300px)
            }

            .orbit.two {
                width: min(62%, 250px)
            }



        }

        @media(prefers-reduced-motion:reduce) {

            *,
            *:before,
            *:after {
                animation: none !important;
                transition: none !important
            }
        }

        body {
            background: radial-gradient(ellipse at 10% 20%, #f0e0c2 0, transparent 48%), #faf7f0
        }

        .stage {
            min-height: 520px;
            border-radius: 36px;
            background: radial-gradient(ellipse, #e8c98755, transparent 68%);
            overflow: hidden
        }

        .stage img {
            width: 76%;
            max-height: 460px;
            position: relative;
            z-index: 2
        }

        .orbit.three {
            width: 92%;
            border: 1px solid #b88a4a30;
            animation: tiltOrbit 24s linear infinite
        }

        .planet {
            position: absolute;
            right: 13%;
            top: 17%;
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: radial-gradient(circle at 30% 25%, #fff3cf, #b77d39 55%, #633820);
            box-shadow: 0 12px 24px #98642d35;
            animation: float 7s ease-in-out infinite
        }

        .card {
            margin-top: 24px;
            border-radius: 24px;
            padding: 28px;
            box-shadow: 0 20px 60px #50151f12
        }

        .phone select {
            width: 115px;
            max-width: 40%;
            border: 0;
            border-right: 1px solid #d9c7ab;
            background: #f6ebd8;
            color: #50151f;
            font: 600 13px system-ui;
            padding: 12px 6px
        }

        .phone input {
            min-height: 54px
        }

        .cta {
            min-height: 54px;
            background: linear-gradient(135deg, #722a35, #42121c)
        }

        .description {
            line-height: 1.85
        }

        .eyebrow {
            display: inline-block;
            border-bottom: 1px solid #c69a48;
            padding-bottom: 8px
        }

        @keyframes tiltOrbit {
            from {
                transform: rotateX(58deg) rotateZ(0)
            }

            to {
                transform: rotateX(58deg) rotateZ(360deg)
            }
        }

        @media(max-width:760px) {
            .stage {
                min-height: 280px
            }

            .stage img {
                max-height: 280px
            }

            .card {
                padding: 20px
            }

            .planet {
                width: 25px;
                height: 25px
            }
        }

        @media(prefers-reduced-motion:reduce) {
            .stage * {
                animation: none !important
            }
        }

        .suggestions {
            max-width: 1250px;
            margin: 0 auto 60px;
            padding: 0 24px;
        }

        .suggest-head {
            display: flex;
            align-items: end;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 24px;
            border-top: 1px solid #e3d1b1;
            padding-top: 30px;
        }

        .suggest-head h2 {
            font: 500 clamp(26px, 3vw, 38px)/1.2 Georgia, serif;
            color: #50151f;
            margin: 10px 0 6px;
        }

        .suggest-head p {
            margin: 0;
            font-size: 14px;
        }

        .suggest-all {
            color: #795b42;
            font-size: 13px;
            white-space: nowrap;
        }

        .suggest-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 18px;
            perspective: 1200px;
        }

        .suggest-card {
            display: flex;
            flex-direction: column;
            min-width: 0;
            text-decoration: none;
            background: #fffdf9;
            border: 1px solid #e3d1b1;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 8px 25px #50151f0c;
            transition: transform .35s, box-shadow .35s;
        }

        .suggest-art {
            aspect-ratio: 4/3;
            display: grid;
            place-items: center;
            position: relative;
            isolation: isolate;
            overflow: hidden;
            background: radial-gradient(ellipse, #e9d3a6, #faf5eb 72%);
        }

        .suggest-art:before {
            content: '';
            position: absolute;
            width: 65%;
            aspect-ratio: 1;
            border: 1px solid #b88a4a66;
            border-radius: 50%;
            z-index: -1;
        }

        .suggest-art img {
            width: 85%;
            height: 85%;
            position: absolute;
            object-fit: contain;
            filter: drop-shadow(0 12px 10px #38200f35);
            transition: transform .45s;
        }

        .suggest-copy {
            padding: 18px;
            display: flex;
            flex-direction: column;
            flex: 1;
            gap: 9px;
        }

        .suggest-copy h3 {
            font-size: 17px;
            line-height: 1.4;
            color: #50151f;
            margin: 0;
            overflow-wrap: anywhere;
        }

        .suggest-copy p {
            font-size: 13px;
            margin: 0;
            display: -webkit-box;
            -webkit-line-clamp: 3;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .suggest-link {
            margin-top: auto;
            padding-top: 10px;
            font-size: 13px;
            font-weight: 700;
            color: #8c5a20;
        }

        .suggest-card:focus-visible {
            outline: 3px solid #ad823e;
            outline-offset: 3px;
        }

        @media(hover:hover) and (prefers-reduced-motion:no-preference) {
            .suggest-card:hover {
                transform: translateY(-7px) rotateX(3deg);
                box-shadow: 0 20px 35px #50151f20;
            }

            .suggest-card:hover img {
                transform: translateY(-5px) scale(1.06);
            }
        }

        @media(max-width:1000px) {
            .suggest-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media(max-width:480px) {
            .suggestions {
                padding: 0 18px;
                margin-bottom: 35px;
            }

            .suggest-grid {
                grid-template-columns: 1fr;
            }

            .suggest-head {
                align-items: start;
                flex-direction: column;
            }

            .suggest-art {
                aspect-ratio: 16/9;
            }
        }

        /* Compact mobile entry: keep registration above the fold where possible. */
        @media (max-width:760px) {


            main {
                padding: 10px 16px 24px;
                gap: 8px;
                align-items: start;
            }

            .stage {
                min-height: 0;
                height: clamp(112px, 20svh, 170px);
                border-radius: 18px;
            }

            .stage img {
                width: 76%;
                height: 82%;
                max-height: 140px;
                object-fit: contain;
            }

            .orbit {
                width: 140px;
            }

            .orbit.two {
                width: 110px;
            }

            .orbit.three {
                width: 165px;
            }

            .planet {
                width: 17px;
                height: 17px;
            }

            .shadow {
                bottom: 8%;
                height: 12px;
            }

            .eyebrow {
                font-size: 9px;
                letter-spacing: 1.4px;
                padding-bottom: 3px;
            }

            h1 {
                font-size: clamp(22px, 6vw, 30px);
                line-height: 1.15;
                margin: 7px 0;
            }

            .description {
                font-size: 13px;
                line-height: 1.5;
                margin: 6px 0 10px;
            }

            .card {
                margin-top: 10px;
                padding: 14px;
                border-radius: 16px;
            }

            .card h2 {
                font-size: 18px;
                line-height: 1.25;
                margin: 0 0 8px;
            }

            .card label {
                margin: 8px 0 5px;
                font-size: 12px;
            }

            .phone select {
                width: 100px;
                padding: 8px 4px;
                font-size: 12px;
            }

            .phone input {
                min-height: 44px;
                padding: 10px;
                font-size: 16px;
            }

            .cta {
                min-height: 44px;
                margin-top: 9px;
                padding: 10px;
                font-size: 14px;
            }

            .divider {
                margin: 15px 0 10px;
                font-size: 10px;
            }

            #googleButton {
                min-height: 40px;
                max-width: 100%;
            }

            .suggest-head {
                padding-top: 20px;
                margin-bottom: 14px;
            }
        }
    </style>
    <?php websiteThemeStyles(); ?>
    <?php astroDomainStyles(); ?>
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

        .aa-entry h1,
        .suggest-head h2 {
            color: var(--aa-heading);
            font-family: var(--aa-heading-font);
            font-weight: var(--aa-heading-weight)
        }

        .aa-entry .eyebrow,
        .aa-entry .card h2,
        .suggestions .eyebrow,
        .suggest-copy h3 {
            color: var(--aa-subheading);
            font-family: var(--aa-subheading-font);
            font-weight: var(--aa-subheading-weight);
            border-color: var(--aa-secondary)
        }

        .aa-entry p:not(.error),
        .suggestions p,
        .aa-entry label,
        .aa-entry .divider {
            color: var(--aa-paragraph);
            font-family: var(--aa-paragraph-font);
            font-weight: var(--aa-paragraph-weight)
        }

        .aa-entry .card,
        .suggest-card {
            background: var(--aa-surface);
            border-color: var(--aa-border);
            box-shadow: 0 12px 30px color-mix(in srgb, var(--aa-primary) 12%, transparent)
        }

        .aa-entry .phone,
        .aa-entry .phone select {
            background: var(--aa-surface);
            border-color: var(--aa-border);
            color: var(--aa-paragraph);
            font-family: var(--aa-paragraph-font);
            font-weight: var(--aa-paragraph-weight)
        }

        .aa-entry .phone input {
            background: var(--aa-surface);
            color: var(--aa-paragraph)
        }

        .aa-entry .phone:focus-within,
        .suggest-card:focus-visible {
            outline-color: var(--aa-secondary)
        }

        .aa-entry .cta {
            background: var(--aa-button-bg);
            color: var(--aa-button-text);
            border-color: var(--aa-button-border);
            font-family: var(--aa-button-font);
            font-weight: var(--aa-button-weight);
            box-shadow: 0 5px 0 var(--aa-button-shadow)
        }

        .aa-entry .cta:hover {
            box-shadow: 0 7px 0 var(--aa-button-shadow)
        }

        .aa-entry .cta:active {
            box-shadow: 0 2px 0 var(--aa-button-shadow)
        }

        .aa-entry .divider:before,
        .aa-entry .divider:after {
            background: var(--aa-border)
        }

        .aa-entry .stage,
        .suggest-art {
            background: radial-gradient(ellipse, color-mix(in srgb, var(--aa-secondary) 25%, transparent), var(--aa-background) 72%)
        }

        .aa-entry .orbit,
        .aa-entry .orbit.three,
        .suggest-art:before {
            border-color: color-mix(in srgb, var(--aa-secondary) 55%, transparent)
        }

        .aa-entry .planet,
        .aa-entry .orbit:after {
            background: radial-gradient(circle at 30% 25%, var(--aa-surface), var(--aa-secondary) 55%, var(--aa-primary));
            box-shadow: 0 0 20px var(--aa-secondary)
        }

        .aa-entry .shadow {
            background: color-mix(in srgb, var(--aa-primary) 20%, transparent)
        }

        .suggest-head {
            border-color: var(--aa-border)
        }

        .suggest-all,
        .suggest-link {
            color: var(--aa-primary);
            font-family: var(--aa-button-font);
            font-weight: var(--aa-button-weight)
        }

        .suggest-card:hover {
            box-shadow: 0 20px 35px color-mix(in srgb, var(--aa-primary) 15%, transparent)
        }
        .aa-entry .mobile-error { color: #b42318 !important; font-size: 12px; margin: 7px 0 0; line-height: 1.5; }
        .aa-entry .phone:has(input[aria-invalid="true"]) { border-color: #dc2626; }
    </style>
</head>

<body>
    <?php require __DIR__ . '/includes/nav-bar.php'; ?>
    <main class="aa-entry">
        <div class="stage">
            <div class="orbit"></div>
            <div class="orbit two"></div>
            <div class="orbit three"></div>
            <div class="planet"></div>
            <div class="shadow"></div><img src="<?= h(!empty($d['main_image']) ? rtrim(ADMIN_URL, '/') . '/' . ltrim($d['main_image'], '/') : customerLogo()) ?>" alt="<?= h($d['name']) ?>">
        </div>
        <div>
            <div class="eyebrow">TRADITIONAL VEDIC ASTROLOGY</div>
            <h1><?= h($d['name']) ?></h1>
            <p class="description"><?= h(($d['description'] ?? '') ?: ($d['short_description'] ?? '')) ?></p>
            <div class="card"><?php if ($error): ?><p class="error" role="alert"><?= h($error) ?></p><?php endif; ?><h2>Begin your personal report</h2>
                <form method="post" id="mobileLoginForm" class="utm_mobile_tracking"><input type="hidden" name="csrf" value="<?= h($_SESSION['astro_customer_csrf']) ?>"><input type="hidden" name="action" value="mobile"><label for="mobile">Enter your mobile number</label>
                    <div class="phone"><select id="country" aria-label="Country calling code">
                            <option value="91">India +91</option>
                        </select><input id="code" name="country_code" type="hidden" value="91"><input id="mobile" name="mobile" type="tel" inputmode="numeric" autocomplete="tel-national" maxlength="14" placeholder="Mobile number" value="<?= h($oldMobile) ?>" aria-describedby="mobileError" aria-invalid="<?= $mobileError !== '' ? 'true' : 'false' ?>"></div>
                    <p id="mobileError" class="mobile-error" role="alert" <?= $mobileError === '' ? 'hidden' : '' ?>><?= h($mobileError) ?></p>
                    <button class="cta" type="submit">Continue to prediction &rarr;</button>
                </form>
                <!-- <div class="divider">OR CONTINUE WITH</div>
                <div id="googleButton"><button type="button" id="googleCodeButton" disabled style="background:#fff;color:#202124;border:1px solid #dadce0;border-radius:5px;padding:12px 24px;font:600 14px system-ui;cursor:pointer">Continue with Google</button></div><p class="muted">Google sign-in requests your name, email and available phone number for your account. Phone access is optional.</p>
                <form id="googleForm" method="post"><input type="hidden" name="action" value="google"><input type="hidden" name="csrf" value="<?= h($_SESSION['astro_customer_csrf']) ?>"><input type="hidden" name="credential" id="credential"></form> -->

            </div>

        </div>
    </main>
    <?php if ($suggestions): ?>
        <section class="suggestions" aria-labelledby="suggest-title">
            <div class="suggest-head">
                <div><span class="eyebrow">CONTINUE YOUR ASTROLOGY JOURNEY</span>
                    <h2 id="suggest-title">Explore more predictions</h2>
                    <p>Discover other traditional astrology reports.</p>
                </div>
                <a class="suggest-all" href="<?= h(rtrim(SITE_URL, '/') . '/#services') ?>">View all services &rarr;</a>
            </div>
            <div class="aa-astro-grid">
                <?php foreach ($suggestions as $item): ?>
                    <?= getAstroDomainHtml($item) ?>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php require __DIR__ . '/includes/footer.php'; ?>
    <script>
        function initGoogle() {
            const button = document.getElementById('googleCodeButton');
            const client = google.accounts.oauth2.initCodeClient({
                client_id: <?= json_encode(CUSTOMER_GOOGLE_CLIENT_ID) ?>,
                scope: 'openid email profile https://www.googleapis.com/auth/user.phonenumbers.read',
                ux_mode: 'popup',
                callback: async r => {
                    if (!r.code || r.error) { button.disabled = false; return; }
                    if (typeof window.utm_tracking === 'function') {
                        try { await Promise.race([window.utm_tracking('google_login_click','Continue with Google',{section:'customer_login',status:'credential_received'}),new Promise(resolve=>setTimeout(resolve,3000))]); } catch (_) {}
                    }
                    if (typeof window.aaUtmLoginPending === 'function') window.aaUtmLoginPending();
                    document.getElementById('credential').value = r.code;
                    document.getElementById('googleForm').submit();
                },
                error_callback: () => { button.disabled = false; }
            });
            button.disabled = false;
            button.addEventListener('click', () => { button.disabled = true; client.requestCode(); });
        }
    </script>
    <script src="https://accounts.google.com/gsi/client" async defer onload="initGoogle()"></script>
    <script>
        (() => {
            const sel = document.getElementById('country'),
                code = document.getElementById('code');
            if (!sel) return;
            const data = [
                ["Afghanistan", "93"],
                ["Albania", "355"],
                ["Algeria", "213"],
                ["American Samoa", "1"],
                ["Andorra", "376"],
                ["Angola", "244"],
                ["Anguilla", "1"],
                ["Antigua & Barbuda", "1"],
                ["Argentina", "54"],
                ["Armenia", "374"],
                ["Aruba", "297"],
                ["Ascension Island", "247"],
                ["Australia", "61"],
                ["Austria", "43"],
                ["Azerbaijan", "994"],
                ["Bahamas", "1"],
                ["Bahrain", "973"],
                ["Bangladesh", "880"],
                ["Barbados", "1"],
                ["Belarus", "375"],
                ["Belgium", "32"],
                ["Belize", "501"],
                ["Benin", "229"],
                ["Bermuda", "1"],
                ["Bhutan", "975"],
                ["Bolivia", "591"],
                ["Bosnia & Herzegovina", "387"],
                ["Botswana", "267"],
                ["Brazil", "55"],
                ["British Indian Ocean Territory", "246"],
                ["British Virgin Islands", "1"],
                ["Brunei", "673"],
                ["Bulgaria", "359"],
                ["Burkina Faso", "226"],
                ["Burundi", "257"],
                ["Cambodia", "855"],
                ["Cameroon", "237"],
                ["Canada", "1"],
                ["Cape Verde", "238"],
                ["Caribbean Netherlands", "599"],
                ["Cayman Islands", "1"],
                ["Central African Republic", "236"],
                ["Chad", "235"],
                ["Chile", "56"],
                ["China", "86"],
                ["Christmas Island", "61"],
                ["Cocos (Keeling) Islands", "61"],
                ["Colombia", "57"],
                ["Comoros", "269"],
                ["Congo - Brazzaville", "242"],
                ["Congo - Kinshasa", "243"],
                ["Cook Islands", "682"],
                ["Costa Rica", "506"],
                ["Croatia", "385"],
                ["Cuba", "53"],
                ["Cura\u00e7ao", "599"],
                ["Cyprus", "357"],
                ["Czechia", "420"],
                ["C\u00f4te d\u2019Ivoire", "225"],
                ["Denmark", "45"],
                ["Djibouti", "253"],
                ["Dominica", "1"],
                ["Dominican Republic", "1"],
                ["Ecuador", "593"],
                ["Egypt", "20"],
                ["El Salvador", "503"],
                ["Equatorial Guinea", "240"],
                ["Eritrea", "291"],
                ["Estonia", "372"],
                ["Eswatini", "268"],
                ["Ethiopia", "251"],
                ["Falkland Islands", "500"],
                ["Faroe Islands", "298"],
                ["Fiji", "679"],
                ["Finland", "358"],
                ["France", "33"],
                ["French Guiana", "594"],
                ["French Polynesia", "689"],
                ["Gabon", "241"],
                ["Gambia", "220"],
                ["Georgia", "995"],
                ["Germany", "49"],
                ["Ghana", "233"],
                ["Gibraltar", "350"],
                ["Greece", "30"],
                ["Greenland", "299"],
                ["Grenada", "1"],
                ["Guadeloupe", "590"],
                ["Guam", "1"],
                ["Guatemala", "502"],
                ["Guernsey", "44"],
                ["Guinea", "224"],
                ["Guinea-Bissau", "245"],
                ["Guyana", "592"],
                ["Haiti", "509"],
                ["Honduras", "504"],
                ["Hong Kong SAR China", "852"],
                ["Hungary", "36"],
                ["Iceland", "354"],
                ["India", "91"],
                ["Indonesia", "62"],
                ["Iran", "98"],
                ["Iraq", "964"],
                ["Ireland", "353"],
                ["Isle of Man", "44"],
                ["Israel", "972"],
                ["Italy", "39"],
                ["Jamaica", "1"],
                ["Japan", "81"],
                ["Jersey", "44"],
                ["Jordan", "962"],
                ["Kazakhstan", "7"],
                ["Kenya", "254"],
                ["Kiribati", "686"],
                ["Kosovo", "383"],
                ["Kuwait", "965"],
                ["Kyrgyzstan", "996"],
                ["Laos", "856"],
                ["Latvia", "371"],
                ["Lebanon", "961"],
                ["Lesotho", "266"],
                ["Liberia", "231"],
                ["Libya", "218"],
                ["Liechtenstein", "423"],
                ["Lithuania", "370"],
                ["Luxembourg", "352"],
                ["Macao SAR China", "853"],
                ["Madagascar", "261"],
                ["Malawi", "265"],
                ["Malaysia", "60"],
                ["Maldives", "960"],
                ["Mali", "223"],
                ["Malta", "356"],
                ["Marshall Islands", "692"],
                ["Martinique", "596"],
                ["Mauritania", "222"],
                ["Mauritius", "230"],
                ["Mayotte", "262"],
                ["Mexico", "52"],
                ["Micronesia", "691"],
                ["Moldova", "373"],
                ["Monaco", "377"],
                ["Mongolia", "976"],
                ["Montenegro", "382"],
                ["Montserrat", "1"],
                ["Morocco", "212"],
                ["Mozambique", "258"],
                ["Myanmar (Burma)", "95"],
                ["Namibia", "264"],
                ["Nauru", "674"],
                ["Nepal", "977"],
                ["Netherlands", "31"],
                ["New Caledonia", "687"],
                ["New Zealand", "64"],
                ["Nicaragua", "505"],
                ["Niger", "227"],
                ["Nigeria", "234"],
                ["Niue", "683"],
                ["Norfolk Island", "672"],
                ["North Korea", "850"],
                ["North Macedonia", "389"],
                ["Northern Mariana Islands", "1"],
                ["Norway", "47"],
                ["Oman", "968"],
                ["Pakistan", "92"],
                ["Palau", "680"],
                ["Palestinian Territories", "970"],
                ["Panama", "507"],
                ["Papua New Guinea", "675"],
                ["Paraguay", "595"],
                ["Peru", "51"],
                ["Philippines", "63"],
                ["Poland", "48"],
                ["Portugal", "351"],
                ["Puerto Rico", "1"],
                ["Qatar", "974"],
                ["Romania", "40"],
                ["Russia", "7"],
                ["Rwanda", "250"],
                ["R\u00e9union", "262"],
                ["Samoa", "685"],
                ["San Marino", "378"],
                ["Saudi Arabia", "966"],
                ["Senegal", "221"],
                ["Serbia", "381"],
                ["Seychelles", "248"],
                ["Sierra Leone", "232"],
                ["Singapore", "65"],
                ["Sint Maarten", "1"],
                ["Slovakia", "421"],
                ["Slovenia", "386"],
                ["Solomon Islands", "677"],
                ["Somalia", "252"],
                ["South Africa", "27"],
                ["South Korea", "82"],
                ["South Sudan", "211"],
                ["Spain", "34"],
                ["Sri Lanka", "94"],
                ["St. Barth\u00e9lemy", "590"],
                ["St. Helena", "290"],
                ["St. Kitts & Nevis", "1"],
                ["St. Lucia", "1"],
                ["St. Martin", "590"],
                ["St. Pierre & Miquelon", "508"],
                ["St. Vincent & Grenadines", "1"],
                ["Sudan", "249"],
                ["Suriname", "597"],
                ["Svalbard & Jan Mayen", "47"],
                ["Sweden", "46"],
                ["Switzerland", "41"],
                ["Syria", "963"],
                ["S\u00e3o Tom\u00e9 & Pr\u00edncipe", "239"],
                ["Taiwan", "886"],
                ["Tajikistan", "992"],
                ["Tanzania", "255"],
                ["Thailand", "66"],
                ["Timor-Leste", "670"],
                ["Togo", "228"],
                ["Tokelau", "690"],
                ["Tonga", "676"],
                ["Trinidad & Tobago", "1"],
                ["Tristan da Cunha", "290"],
                ["Tunisia", "216"],
                ["Turkmenistan", "993"],
                ["Turks & Caicos Islands", "1"],
                ["Tuvalu", "688"],
                ["T\u00fcrkiye", "90"],
                ["U.S. Virgin Islands", "1"],
                ["Uganda", "256"],
                ["Ukraine", "380"],
                ["United Arab Emirates", "971"],
                ["United Kingdom", "44"],
                ["United States", "1"],
                ["Uruguay", "598"],
                ["Uzbekistan", "998"],
                ["Vanuatu", "678"],
                ["Vatican City", "39"],
                ["Venezuela", "58"],
                ["Vietnam", "84"],
                ["Wallis & Futuna", "681"],
                ["Western Sahara", "212"],
                ["Yemen", "967"],
                ["Zambia", "260"],
                ["Zimbabwe", "263"],
                ["\u00c5land Islands", "358"]
            ];
            sel.replaceChildren();
            for (const [name, dial] of data) {
                const o = document.createElement('option');
                o.value = dial;
                o.textContent = name + ' +' + dial;
                if (dial === <?= json_encode($oldCode, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?> && (name === 'India' || dial !== '91')) o.selected = true;
                sel.append(o)
            }
            sel.addEventListener('change', () => {
                code.value = sel.value
            });
            code.value = sel.value;
            const mobile = document.getElementById('mobile');
            const error = document.getElementById('mobileError');
            const form = document.getElementById('mobileLoginForm');
            function validate() {
                const value = mobile.value.trim();
                const india = sel.value === '91';
                const valid = india ? /^[6-9][0-9]{9}$/.test(value) : /^[0-9]{4,14}$/.test(value) && (sel.value.length + value.length <= 15);
                error.textContent = valid ? '' : !value ? 'Please enter your mobile number.' : india ? 'Please enter a valid 10-digit mobile number.' : 'Please enter a valid mobile number for the selected country.';
                error.hidden = valid;
                mobile.setAttribute('aria-invalid', String(!valid));
                return valid;
            }
            form.addEventListener('submit', event => {
                if (!validate()) { event.preventDefault(); event.stopImmediatePropagation(); mobile.focus(); }
            }, true);
            mobile.addEventListener('input', () => { if (!error.hidden) validate(); });
            sel.addEventListener('change', () => { if (mobile.value || !error.hidden) validate(); });
        })();
    </script>
</body>

</html>