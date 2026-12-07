<?php
require_once __DIR__ . '/config/autoload.php';
require_once __DIR__ . '/config/functions.php';
$siteName = trim((string) getSiteSetting('site_name', '')) ?: 'Astrology';
$rows = $db->query("SELECT name,slug,short_description,main_image FROM astro_domains WHERE status=1 AND publish_status='published' ORDER BY id DESC")->fetchAll();

?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= h($siteName) ?> | Astrology services</title>
    <link rel="icon" href="<?= h(customerFavicon()) ?>">
    <link rel="stylesheet" href="<?= h(SITE_URL) ?>/assets/css/style.css">
    <style>
        /* ===== PREMIUM 3D UI/UX – AARADHANAI ===== */
        /* Vedic Astrology · Attractive animations & depth */

        :root {
            --wine: #50151f;
            --dk: #2d0b13;
            --gold: #c69a48;
            --gl: #f2d99d;
            --paper: #fffdf8;
            --ink: #302322;
            --mut: #887b70;
            --line: #eadfce;
            --wine-light: #8a3a3a;
            --gold-light: #e6d2a8;
            --shadow-sm: 0 4px 12px rgba(45, 11, 19, 0.06);
            --shadow-md: 0 12px 32px rgba(45, 11, 19, 0.10);
            --shadow-lg: 0 24px 60px rgba(45, 11, 19, 0.18);
            --shadow-3d: 0 20px 40px -10px rgba(80, 21, 31, 0.35);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            margin: 0;
            background: #f5eee4;
            color: var(--ink);
            font-family: system-ui, "Noto Serif Tamil", "Noto Serif", Georgia, serif;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;

        }

        img {
            max-width: 100%;
            display: block;
        }

        /* ===== 3D KEYFRAMES ===== */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(50px) rotateX(-10deg);
            }

            to {
                opacity: 1;
                transform: translateY(0) rotateX(0);
            }
        }

        @keyframes fadeInScale {
            from {
                opacity: 0;
                transform: scale(0.9) rotateX(8deg);
            }

            to {
                opacity: 1;
                transform: scale(1) rotateX(0);
            }
        }

        @keyframes float3D {

            0%,
            100% {
                transform: translateY(0) rotateX(0) rotateY(0);
            }

            33% {
                transform: translateY(-14px) rotateX(6deg) rotateY(-6deg);
            }

            66% {
                transform: translateY(-6px) rotateX(-4deg) rotateY(4deg);
            }
        }

        @keyframes spinSlow {
            from {
                transform: rotate(0deg);
            }

            to {
                transform: rotate(360deg);
            }
        }

        @keyframes pulseGlow {

            0%,
            100% {
                box-shadow: 0 0 0 0 rgba(198, 154, 72, 0.35), 0 0 60px rgba(198, 154, 72, 0.15);
            }

            50% {
                box-shadow: 0 0 0 20px rgba(198, 154, 72, 0), 0 0 90px rgba(198, 154, 72, 0.25);
            }
        }

        @keyframes shimmer {
            0% {
                background-position: -200% 0;
            }

            100% {
                background-position: 200% 0;
            }
        }

        @keyframes twinkle3D {

            0%,
            100% {
                opacity: 0.4;
                transform: scale(1) rotateY(0);
            }

            50% {
                opacity: 1;
                transform: scale(1.3) rotateY(180deg);
            }
        }

        @keyframes orbitRotate {
            from {
                transform: rotate(0deg) rotateX(65deg);
            }

            to {
                transform: rotate(360deg) rotateX(65deg);
            }
        }

        @keyframes cardTilt {

            0%,
            100% {
                transform: translateY(0) rotateX(0) rotateY(0);
            }

            50% {
                transform: translateY(-10px) rotateX(4deg) rotateY(-2deg);
            }
        }

        @keyframes badgePop {

            0%,
            100% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.08);
            }
        }

        @keyframes aaNavFade {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        /* ===== TOP BAR ===== */
        .top {
            background: var(--dk);
            color: var(--gl);
            padding: 14px 5%;
            border-bottom: 2px solid var(--gold);
            letter-spacing: 2px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 12px;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: 0 4px 30px rgba(0, 0, 0, 0.25);
            transition: opacity .65s ease;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: var(--gl);
            font-weight: 800;
            letter-spacing: 2px;
            font-size: 1.2rem;
            transition: transform 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
            transform-style: preserve-3d;
        }

        .brand:hover {
            transform: none;
        }

        .brand-logo {
            width: 44px;
            height: 44px;
            object-fit: contain;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.08);
            padding: 4px;
            transition: transform 0.6s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        .brand:hover .brand-logo {
            transform: none;
        }

        .brand small {
            display: block;
            font: 10px Arial, sans-serif;
            color: #e7d6bd;
            letter-spacing: 2px;
            margin-top: 2px;
            font-weight: 400;
        }

        .navlink {
            color: var(--gl);
            text-decoration: none;
            font-size: 14px;
            padding: 8px 20px;
            border: 1px solid var(--gold);
            border-radius: 30px;
            transition: background 0.35s, color 0.35s, transform 0.35s, box-shadow 0.35s;
            letter-spacing: 0.5px;
            position: relative;
            overflow: hidden;
            transform-style: preserve-3d;
        }

        .navlink::before {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(120deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transform: translateX(-100%);
            transition: transform 0.6s ease;
        }

        .navlink:hover::before {
            transform: translateX(100%);
        }

        .navlink:hover {
            background: var(--gold);
            color: var(--dk);
            transform: translateY(-3px) rotateX(8deg);
            box-shadow: 0 10px 25px rgba(198, 154, 72, 0.45);
        }

        /* ===== LAYOUT ===== */
        .wrap {
            width: min(1160px, 94%);
            margin: 28px auto 60px;
        }

        .eyebrow {
            font-size: 11px;
            letter-spacing: 2px;
            font-weight: 750;
            color: #8a612e;
            text-transform: uppercase;
        }

        /* ===== SECTION HEADING ===== */
        .section-heading {
            margin-bottom: 26px;
            animation: fadeInUp 0.9s ease both;
            animation-delay: 0.2s;
        }

        .section-heading h2 {
            font-family: Georgia, "Noto Serif Tamil", serif;
            font-weight: 400;
            font-size: clamp(24px, 3.5vw, 32px);
            margin: 8px 0;
            color: var(--wine);
            position: relative;
            display: inline-block;
            text-shadow: 0 1px 0 rgba(255, 255, 255, 0.8);
        }

        .section-heading h2::after {
            content: "";
            position: absolute;
            left: 0;
            bottom: -6px;
            width: 60px;
            height: 2px;
            background: linear-gradient(90deg, var(--gold), transparent);
            animation: shimmer 3s ease-in-out infinite;
            background-size: 200% 100%;
            border-radius: 2px;
        }

        .section-heading p {
            color: var(--mut);
            font-size: 15px;
            margin: 0;
        }

        /* ===== SERVICE GRID ===== */
        .service-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 260px), 1fr));
            gap: 22px;
            align-items: stretch;
            perspective: 1400px;
        }

        /* ===== SERVICE CARD – 3D TILT ===== */
        .service-grid .service {
            display: flex;
            flex-direction: column;
            min-width: 0;
            padding: 0;
            overflow: hidden;
            background: var(--paper);
            border: 1px solid var(--line);
            border-radius: 18px;
            text-decoration: none;
            color: inherit;
            transition: transform 0.45s cubic-bezier(0.34, 1.56, 0.64, 1),
                box-shadow 0.45s ease,
                border-color 0.45s ease;
            box-shadow: var(--shadow-sm);
            position: relative;
            animation: fadeInUp 0.8s ease both;
            transform-style: preserve-3d;
            will-change: transform;
        }

        .service-grid .service:nth-child(1) {
            animation-delay: 0.1s;
        }

        .service-grid .service:nth-child(2) {
            animation-delay: 0.2s;
        }

        .service-grid .service:nth-child(3) {
            animation-delay: 0.3s;
        }

        .service-grid .service:nth-child(4) {
            animation-delay: 0.4s;
        }

        .service-grid .service:nth-child(5) {
            animation-delay: 0.5s;
        }

        .service-grid .service:nth-child(6) {
            animation-delay: 0.6s;
        }

        .service-grid .service:nth-child(7) {
            animation-delay: 0.7s;
        }

        .service-grid .service:nth-child(8) {
            animation-delay: 0.8s;
        }

        .service-grid .service::after {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: 18px;
            border: 2px solid transparent;
            transition: border-color 0.45s ease;
            pointer-events: none;
        }

        .service-grid .service:hover::after {
            border-color: var(--gold);
        }

        .service-grid .service:hover {
            transform: translateY(-12px) rotateX(6deg) rotateY(-4deg) scale(1.02);
            border-color: var(--gold);
            box-shadow: var(--shadow-lg), 0 0 0 1px rgba(198, 154, 72, 0.3);
        }

        /* ===== SERVICE IMAGE ===== */
        .service-image {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            aspect-ratio: 4 / 3;
            padding: 14px;
            background: linear-gradient(145deg, #faf7f1, #f3ede3);
            overflow: hidden;
            box-sizing: border-box;
            border-bottom: 1px solid #eee7dc;
            position: relative;
            transform: translateZ(20px);
        }

        .service-image::after {
            content: "";
            position: absolute;
            inset: 0;
            background: radial-gradient(circle at 30% 30%, rgba(198, 154, 72, 0.08), transparent 60%);
            pointer-events: none;
        }

        .service-image img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: contain;
            object-position: center;
            border-radius: 10px;
            transition: transform 0.6s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        .service-grid .service:hover .service-image img {
            transform: scale(1.1) rotate(2deg) translateZ(10px);
        }

        /* ===== IMAGE FALLBACK ===== */
        .service-image .service-icon {
            font-size: 48px;
            color: #b45309;
            line-height: 1;
            transition: transform 0.5s cubic-bezier(0.34, 1.56, 0.64, 1);
            text-shadow: 0 4px 10px rgba(180, 83, 9, 0.3);
        }

        .service-grid .service:hover .service-icon {
            transform: scale(1.3) rotate(15deg) translateZ(15px);
        }

        /* ===== SERVICE CONTENT ===== */
        .service-content {
            display: flex;
            flex-direction: column;
            flex: 1;
            gap: 10px;
            padding: 20px 20px 22px;
            transform: translateZ(10px);
        }

        .service-content h2 {
            margin: 0;
            font-size: 18px;
            font-weight: 700;
            line-height: 1.45;
            color: #39271d;
            overflow-wrap: anywhere;
            letter-spacing: 0.2px;
            transition: color 0.35s ease, transform 0.35s ease;
        }

        .service-grid .service:hover .service-content h2 {
            color: var(--wine);
            transform: translateX(4px);
        }

        .service-content p {
            margin: 0;
            font-size: 14px;
            line-height: 1.7;
            color: #78716c;
            overflow-wrap: anywhere;
            flex: 1;
        }

        .service-content .service-link {
            display: inline-block;
            margin-top: auto;
            padding-top: 14px;
            font-size: 13px;
            font-weight: 700;
            color: #b45309;
            letter-spacing: 0.3px;
            transition: color 0.35s, transform 0.35s;
            position: relative;
        }

        .service-content .service-link::after {
            content: "";
            position: absolute;
            bottom: 0;
            left: 0;
            width: 0;
            height: 2px;
            background: var(--gold);
            transition: width 0.4s ease;
            border-radius: 2px;
        }

        .service-grid .service:hover .service-link {
            color: var(--wine);
            transform: translateX(8px);
        }

        .service-grid .service:hover .service-link::after {
            width: 100%;
        }

        /* ===== EMPTY STATE ===== */
        .service-empty {
            grid-column: 1 / -1;
            text-align: center;
            padding: 60px 20px;
            color: var(--mut);
            background: var(--paper);
            border: 1px dashed var(--line);
            border-radius: 18px;
            font-size: 15px;
            animation: fadeInUp 0.8s ease both;
        }

        /* ===== FOOTER ===== */
        .site-footer {
            text-align: center;
            color: var(--mut);
            padding: 32px 20px;
            border-top: 1px solid var(--line);
            font-size: 13px;
            letter-spacing: 0.5px;
            background: var(--paper);
            animation: fadeInUp 0.9s ease both;
            animation-delay: 0.3s;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 1100px) {
            .service-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 20px;
            }
        }


        @media (max-width: 800px) {
            .service-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 16px;
            }

            /* Reduce 3D tilt on touch devices */
            .service-grid .service:hover {
                transform: translateY(-8px) scale(1.01);
            }
        }

        @media (max-width: 560px) {
            .top {
                padding: 12px 4%;
                justify-content: flex-start;
                text-align: left;
            }

            .brand {
                font-size: 1rem;
            }

            .brand-logo {
                width: 36px;
                height: 36px;
            }

            .navlink {
                display: none;
            }




            .service-grid {
                grid-template-columns: minmax(0, 1fr);
                gap: 16px;
            }

            .service-image {
                aspect-ratio: 16 / 10;
            }

            .service-content {
                padding: 16px;
            }

            .wrap {
                margin-top: 18px;
            }

            /* Disable heavy 3D on small screens for perf */
            .service-grid .service {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
            }

            .service-grid .service:hover {
                transform: translateY(-6px);
            }
        }

        @media (prefers-reduced-motion: reduce) {

            *,
            *::before,
            *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
                scroll-behavior: auto !important;
            }
        }
    </style>
    <?php wb_styles(); ?>
</head>

<body>

    <?php require __DIR__ . '/includes/preloader.php'; ?>

    <!-- Your existing website content -->
    <header class="top">
        <a class="brand" href="<?= h(SITE_URL) ?>/">
            <img id="aaNavbarLogo" class="brand-logo" src="<?= h(customerLogo()) ?>" alt="">
            <span>
                <?= h($siteName) ?>

            </span>
        </a>
        <a class="navlink" href="#services">Explore services</a>
    </header>

    <?php wb_section('custom'); ?>

    <main class="wrap">

        <!-- SERVICES -->
        <section id="services">
            <div class="section-heading">
                <span class="eyebrow">YOUR ASTROLOGY JOURNEY</span>
                <h2>Choose a prediction</h2>
                <p>Choose a service and enter your birth details. No account needed.</p>
            </div>

            <div class="service-grid">
                <?php foreach ($rows as $row): ?>
                    <a class="panel service" href="<?= h(SITE_URL . '/plan/' . rawurlencode($row['slug'])) ?>">
                        <div class="service-image">
                            <?php if (!empty($row['main_image'])): ?>
                                <img
                                    src="<?= h(ADMIN_URL . '/' . ltrim($row['main_image'], '/')) ?>"
                                    alt="<?= h($row['name']) ?>"
                                    loading="lazy"
                                    decoding="async">
                            <?php else: ?>
                                <span class="service-icon" aria-hidden="true">✧</span>
                            <?php endif; ?>
                        </div>
                        <div class="service-content">
                            <h2><?= h($row['name']) ?></h2>
                            <p><?= h($row['short_description'] ?? '') ?></p>
                            <span class="service-link">Explore prediction →</span>
                        </div>
                    </a>
                <?php endforeach; ?>

                <?php if (!$rows): ?>
                    <p class="service-empty">No services available yet.</p>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        © <?= date('Y') ?> <?= h($siteName) ?> · Traditional astrology
    </footer>
    <script>
        (() => {
            function goToServices() {
                const target = document.getElementById('services');
                if (!target) return;
                const header = document.querySelector('.top');
                const offset = (header ? header.getBoundingClientRect().height : 0) + 16;
                const top = target.getBoundingClientRect().top + window.scrollY - offset;
                window.scrollTo({
                    top: Math.max(0, top),
                    behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth'
                });
            }
            document.querySelectorAll('.rv-hero .rv-button').forEach(button => {
                button.setAttribute('role', 'button');
                button.tabIndex = 0;
                button.style.cursor = 'pointer';
                button.addEventListener('click', goToServices);
                button.addEventListener('keydown', event => {
                    if (event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        goToServices();
                    }
                });
            });
        })();
    </script>

</body>

</html>