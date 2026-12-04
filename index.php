<?php
require_once __DIR__ . '/config/autoload.php';
$rows = $db->query('SELECT name,slug,short_description,main_image FROM astro_domains WHERE status=1 ORDER BY id DESC')->fetchAll();
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>AARADHANAI | Astrology services</title>
    <link rel="icon" href="<?= h(customerFavicon()) ?>">
    <link rel="stylesheet" href="<?= h(SITE_URL) ?>/assets/css/style.css">
    <style>
        /* Add any custom styles here */
        /* Responsive service grid */

.service-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 24px;
    align-items: stretch;
}

/* Service card */

.service-grid .service {
    display: flex;
    flex-direction: column;
    min-width: 0;
    padding: 0;
    overflow: hidden;
    background: #ffffff;
    border: 1px solid #e7e0d6;
    border-radius: 16px;
    text-decoration: none;
    color: inherit;
    transition: transform 0.25s ease,
                box-shadow 0.25s ease,
                border-color 0.25s ease;
}

.service-grid .service:hover {
    transform: translateY(-4px);
    border-color: #c49a60;
    box-shadow: 0 10px 30px rgba(91, 60, 25, 0.09);
}

/* Service image */

.service-image {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    aspect-ratio: 4 / 3;
    padding: 14px;
    background: #faf7f1;
    overflow: hidden;
    box-sizing: border-box;
    border-bottom: 1px solid #eee7dc;
}

.service-image img {
    display: block;
    width: 100%;
    height: 100%;
    object-fit: contain;
    object-position: center;
    border-radius: 8px;
}

/* Image fallback */

.service-image .service-icon {
    font-size: 48px;
    color: #b45309;
}

/* Service content */

.service-content {
    display: flex;
    flex-direction: column;
    flex: 1;
    gap: 10px;
    padding: 20px;
}

.service-content h2 {
    margin: 0;
    font-size: 18px;
    font-weight: 700;
    line-height: 1.5;
    color: #39271d;
    overflow-wrap: anywhere;
}

.service-content p {
    margin: 0;
    font-size: 14px;
    line-height: 1.7;
    color: #78716c;
    overflow-wrap: anywhere;
}

.service-content .service-link {
    display: block;
    margin-top: auto;
    padding-top: 14px;
    font-size: 13px;
    font-weight: 600;
    color: #b45309;
}

.service-empty {
    grid-column: 1 / -1;
    text-align: center;
    padding: 40px 20px;
    color: #78716c;
}

/* Tablet */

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
}

/* Mobile */

@media (max-width: 480px) {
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
}
    </style>
</head>

<body>
    <header class="top"><a class="brand" href="<?= h(SITE_URL) ?>/"><img class="brand-logo" src="<?= h(customerLogo()) ?>" alt="">AARADHANAI<small>VEDIC ASTROLOGY · ஆராதனை</small></a><a class="navlink" href="#services">Explore services</a></header>
    <main class="wrap">
        <section class="hero">
            <div><span class="eyebrow">TRADITIONAL VEDIC ASTROLOGY</span>
                <h1>Discover your<br>personal horoscope.</h1>
                <p>Explore your birth chart and traditional astrological interpretations, in your preferred language.</p><a class="btn" href="#services">Explore predictions →</a>
            </div>
            <div class="orbit-art" aria-hidden="true"><span>✧</span></div>
        </section>
        <section id="services">

            <div class="section-heading">
                <span class="eyebrow">YOUR ASTROLOGY JOURNEY</span>
                <h2>Choose a prediction</h2>
                <p>Choose a service and enter your birth details. No account needed.</p>
            </div>

            <div class="service-grid">

                <?php foreach ($rows as $row): ?>

                    <a class="panel service"
                        href="<?= h(SITE_URL . '/plan/' . rawurlencode($row['slug'])) ?>">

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

                            <span class="service-link">
                                Explore prediction →
                            </span>

                        </div>

                    </a>

                <?php endforeach; ?>

                <?php if (!$rows): ?>

                    <p class="service-empty">
                        No services available yet.
                    </p>

                <?php endif; ?>

            </div>

        </section>
    </main>
    <footer class="site-footer">© <?= date('Y') ?> AARADHANAI · Traditional astrology</footer>
</body>

</html>