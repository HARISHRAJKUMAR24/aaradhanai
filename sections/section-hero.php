<?php
// Direct customer homepage hero. No website builder JSON required.
$aaHeroLogo = '';
$aaHeroAdmin = defined('ADMIN_SITE_URL') ? ADMIN_SITE_URL : (defined('ADMIN_URL') ? ADMIN_URL : SITE_URL);
$aaHeroCandidates = [];
if (function_exists('customerLogo')) {
    $aaHeroCandidates[] = (string) customerLogo();
}
foreach (['logo_image', 'site_logo', 'logo', 'website_logo'] as $aaHeroKey) {
    $aaHeroCandidates[] = (string) getSiteSetting($aaHeroKey, '');
}
foreach ($aaHeroCandidates as $aaHeroCandidate) {
    $aaHeroCandidate = trim($aaHeroCandidate);
    if ($aaHeroCandidate === '') continue;
    if (preg_match('~^https?://~i', $aaHeroCandidate) && filter_var($aaHeroCandidate, FILTER_VALIDATE_URL)) {
        // Avoid mixed content on an HTTPS customer website.
        if (parse_url(SITE_URL, PHP_URL_SCHEME) === 'https' && parse_url($aaHeroCandidate, PHP_URL_SCHEME) !== 'https') continue;
        $aaHeroLogo = $aaHeroCandidate;
    } elseif (preg_match('~^[a-zA-Z0-9_./-]+$~D', $aaHeroCandidate)
        && !str_contains($aaHeroCandidate, '..') && !str_starts_with($aaHeroCandidate, '//')) {
        $aaHeroLogo = rtrim($aaHeroAdmin, '/') . '/' . ltrim($aaHeroCandidate, '/');
    }
    if ($aaHeroLogo !== '') break;
}
?>
<section id="section-hero" class="aa-cel-wrapper" lang="ta" aria-labelledby="aa-hero-title">
    <div class="aa-cel-hero">
        <div class="aa-cel-content">
            <div class="aa-cel-content-inner">
                <div class="aa-cel-brand">ஆராதனை</div>
                <div class="aa-cel-eyebrow">
                    <span class="aa-cel-line" aria-hidden="true"></span>
                    <span>வேத ஜோதிடத்தின் தொன்மையான ஞானம்</span>
                </div>
                <h1 class="aa-cel-heading" id="aa-hero-title">
                    <span class="aa-cel-white">உங்கள் ஜாதகம்.</span>
                    <span>உங்கள் வாழ்க்கைப் பயணம்.</span>
                    <span class="aa-cel-italic">உங்கள் எதிர்காலம்.</span>
                </h1>
                <p class="aa-cel-description">உங்கள் பிறப்பு விவரங்களின் அடிப்படையில், வாழ்க்கையின் முக்கியமான தருணங்கள், புதிய வாய்ப்புகள் மற்றும் எதிர்காலப் பாதை குறித்த பாரம்பரிய ஜோதிடப் பலன்களை உங்கள் விருப்ப மொழியில் அறிந்துகொள்ளுங்கள்.</p>
                <div class="aa-cel-action">
                    <a href="#services" class="aa-cel-explore" data-utm-track="hero_explore">
                        ஜோதிடப் பலன்களை அறிய <span aria-hidden="true">→</span>
                    </a>
                </div>
            </div>
        </div>
        <div class="aa-cel-scene" aria-hidden="true">
            <div class="aa-cel-space">
                <?php for ($i = 0; $i < 72; $i++): ?>
                    <span class="aa-cel-star" style="--x:<?= (13 + $i * 37) % 99 ?>%;--y:<?= (7 + $i * 53 + intdiv($i, 7) * 13) % 99 ?>%;--size:<?= $i % 7 === 0 ? 3 : ($i % 3 === 0 ? 2 : 1) ?>px;--delay:-<?= $i % 7 ?>s;--duration:<?= 3 + $i % 5 ?>s"></span>
                <?php endfor; ?>
                <?php for ($i = 0; $i < 12; $i++): ?>
                    <span class="aa-cel-shoot" style="--x:<?= ($i * 29 + 4) % 82 ?>%;--y:<?= ($i * 17 + 3) % 75 ?>%;--length:<?= 75 + ($i % 5) * 13 ?>px;--delay:-<?= $i ?>s;--duration:<?= 7 + $i % 4 ?>s"></span>
                <?php endfor; ?>
            </div>
            <div class="aa-cel-universe">
                <div class="aa-cel-nebula"></div>
                <div class="aa-cel-halo"></div>
                <div class="aa-cel-saturn"><div class="aa-cel-saturn-body"></div><div class="aa-cel-saturn-ring"></div></div>
                <div class="aa-cel-jupiter"></div>
                <div class="aa-cel-moon"></div>
                <div class="aa-cel-small-planet"></div>
                <div class="aa-cel-logo-float">
                    <div class="aa-cel-logo-frame"><div class="aa-cel-logo-inner"><div class="aa-cel-logo">
                        <?php if ($aaHeroLogo !== ''): ?>
                            <img class="aa-cel-logo-image" src="<?= h($aaHeroLogo) ?>" alt="" decoding="async" fetchpriority="high">
                        <?php endif; ?>
                        <span class="aa-cel-logo-fallback"<?= $aaHeroLogo !== '' ? ' hidden' : '' ?>>ஆராதனை</span>
                    </div></div></div>
                </div>
                <div class="aa-cel-light aa-cel-light-one"></div>
                <div class="aa-cel-light aa-cel-light-two"></div>
                <div class="aa-cel-light aa-cel-light-three"></div>
                <div class="aa-cel-shadow"></div>
            </div>
        </div>
    </div>
</section>
