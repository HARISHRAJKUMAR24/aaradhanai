<?php

/* ==========================================
   AARADHANAI - CINEMATIC SPACE PRELOADER
========================================== */

// Reuse the existing cached database settings and logo helper.
$aaName = trim((string) getSiteSetting('site_name', '')) ?: 'Astrology';
$aaLogo = customerLogo();

$aaEscape = static fn($value) => htmlspecialchars(
    (string) $value,
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);

?>

<style>
    /* ==========================================
       FULLSCREEN RESPONSIVE LOADER
    ========================================== */

    html.aa-cosmic-loading,
    html.aa-cosmic-loading body {
        overflow: hidden !important;
    }

    html.aa-cosmic-loading body {
        perspective: none !important;
        transform: none !important;
        filter: none !important;
    }

    #aaCosmicLoader,
    #aaCosmicLoader * {
        box-sizing: border-box;
    }

    #aaCosmicLoader {
        position: fixed !important;
        inset: 0 !important;

        width: 100% !important;
        height: 100vh;
        height: 100dvh;

        margin: 0 !important;
        padding: 0 !important;

        z-index: 2147483647 !important;

        background: #020205;
        color: #fff;

        display: grid;
        place-items: center;

        overflow: hidden;
        isolation: isolate;

        font-family: Arial, sans-serif;

        opacity: 1;
        visibility: visible;

        transition:
            opacity .65s ease,
            visibility .65s ease;
    }

    #aaCosmicLoader[hidden] {
        display: none !important;
    }

    #aaCosmicLoader.aa-finished {
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
    }

    /* ==========================================
       DEEP SPACE CANVAS
    ========================================== */

    #aaCosmicCanvas {
        position: absolute;
        inset: 0;

        width: 100%;
        height: 100%;

        z-index: 2;
        pointer-events: none;
    }

    /* ==========================================
       GALAXY NEBULA
    ========================================== */

    #aaCosmicLoader .aa-nebula {
        position: absolute;
        inset: -60%;

        z-index: 1;

        background:
            radial-gradient(ellipse at 32% 38%,
                rgba(87, 58, 131, .28),
                transparent 27%),
            radial-gradient(ellipse at 68% 55%,
                rgba(162, 91, 35, .23),
                transparent 30%),
            radial-gradient(ellipse at 45% 65%,
                rgba(32, 72, 135, .23),
                transparent 30%),
            radial-gradient(ellipse at center,
                rgba(214, 171, 98, .12),
                transparent 35%);

        filter: blur(35px);

        animation: aaNebulaFlight 5s linear infinite;

        pointer-events: none;
    }

    @keyframes aaNebulaFlight {
        0% {
            transform: scale(.65) rotate(-12deg);
            opacity: .5;
        }

        60% {
            opacity: .9;
        }

        100% {
            transform: scale(2.4) rotate(15deg);
            opacity: .15;
        }
    }

    /* ==========================================
       CINEMATIC VIGNETTE
    ========================================== */

    #aaCosmicLoader .aa-vignette {
        position: absolute;
        inset: 0;

        background: radial-gradient(ellipse at center,
                transparent 25%,
                rgba(0, 0, 0, .18) 65%,
                rgba(0, 0, 0, .65) 100%);

        pointer-events: none;
        z-index: 3;
    }

    /* ==========================================
       PERFECT CENTER BRAND
    ========================================== */

    #aaCosmicLoader .aa-brand {
        position: absolute;

        top: 50%;
        left: 50%;

        width: min(90%, 650px);

        transform: translate(-50%, -50%);

        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;

        text-align: center;

        z-index: 10;

        opacity: 0;

        pointer-events: none;
    }

    #aaCosmicLoader.aa-reveal .aa-brand {
        animation: aaBrandArrival 1.05s linear forwards;
    }

    @keyframes aaBrandArrival {
        0% {
            opacity: 0;
            transform: translate(-50%, -50%) scale(.10);
            filter: blur(9px);
        }

        35% {
            opacity: .65;
            transform: translate(-50%, -50%) scale(.22);
            filter: blur(3px);
        }

        75% {
            opacity: 1;
            transform: translate(-50%, -50%) scale(.72);
            filter: blur(0);
        }

        100% {
            opacity: 1;
            transform: translate(-50%, -50%) scale(1);
            filter: blur(0);
        }
    }

    #aaCosmicLoader.aa-reveal .aa-name {
        animation: aaNameDrift .5s ease-out .45s both;
    }

    @keyframes aaNameDrift {
        from {
            opacity: 0;
            transform: translateY(12px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* ==========================================
       SOLAR ECLIPSE LOGO
    ========================================== */

    #aaCosmicLoader .aa-logo-shell {
        position: relative;

        width: clamp(85px, 19vmin, 150px);
        aspect-ratio: 1;

        display: grid;
        place-items: center;

        margin-bottom: clamp(18px, 4vmin, 32px);

        isolation: isolate;
    }

    #aaCosmicLoader .aa-solar-corona {
        position: absolute;
        inset: -45%;

        border-radius: 50%;

        background: radial-gradient(circle,
                transparent 28%,
                rgba(255, 174, 54, .15) 36%,
                rgba(255, 200, 112, .25) 39%,
                rgba(255, 158, 43, .08) 48%,
                transparent 69%);

        animation: aaCoronaPulse 2.5s ease-in-out infinite;

        z-index: -1;
    }

    #aaCosmicLoader .aa-solar-ring {
        position: absolute;
        inset: -4px;

        border-radius: 50%;

        background: conic-gradient(from 30deg,
                #6d340c,
                #e5a84e,
                #fff1cc,
                #c17b2d,
                #492006,
                #f8cb7b,
                #6d340c);

        box-shadow:
            0 0 15px #e7b25970,
            0 0 45px #e7a63b40,
            0 0 80px #e7a63b20;

        animation: aaSolarRotate 5s linear infinite;

        z-index: -1;
    }

    @keyframes aaSolarRotate {
        to {
            transform: rotate(360deg);
        }
    }

    @keyframes aaCoronaPulse {

        0%,
        100% {
            transform: scale(.95);
            opacity: .65;
        }

        50% {
            transform: scale(1.12);
            opacity: 1;
        }
    }

    #aaCosmicLoader .aa-logo-inner {
        position: relative;

        width: 100%;
        height: 100%;

        border-radius: 50%;

        background: #080605;

        overflow: hidden;

        display: grid;
        place-items: center;
    }

    #aaCosmicLoader .aa-logo-inner img {
        position: absolute !important;
        inset: 0 !important;

        display: block !important;

        width: 100% !important;
        height: 100% !important;
        max-width: none !important;

        object-fit: contain !important;
        object-position: center !important;

        border-radius: 50%;

        margin: 0 !important;
        padding: 0 !important;

        transform: none !important;
    }

    #aaCosmicLoader img[hidden],
    #aaCosmicLoader .aa-logo-fallback[hidden] {
        display: none !important;
    }

    #aaCosmicLoader .aa-logo-fallback {
        color: #f6d48d;

        font-family: Georgia, serif;
        font-size: clamp(35px, 8vmin, 65px);
    }

    /* ==========================================
       PREMIUM BRAND TYPOGRAPHY
    ========================================== */

    #aaCosmicLoader .aa-name {
        margin: 0;
        padding: 0;

        font-family: Georgia, serif;

        font-size: clamp(22px, 5vw, 44px);
        font-weight: 400;

        line-height: 1.25;

        letter-spacing: clamp(3px, 1vw, 10px);

        color: #f7dfad;

        overflow-wrap: anywhere;

        text-shadow:
            0 0 25px #000,
            0 0 35px #e7b25930;
    }

    #aaCosmicLoader .aa-tamil {
        margin-top: 10px;

        font-family: "Noto Sans Tamil", Arial, sans-serif;

        font-size: clamp(14px, 2.5vmin, 19px);

        color: #d9ba84;
    }

    #aaCosmicLoader .aa-subtitle {
        margin-top: 12px;

        font-size: 9px;

        letter-spacing: 4px;

        color: #b6a58c;

        text-transform: uppercase;
    }

    /* ==========================================
       FINAL HYPERSPACE LANDING
    ========================================== */

    #aaCosmicLoader.aa-warp .aa-brand {
        animation: aaBrandDeparture .65s cubic-bezier(.55, .05, .8, .4) forwards;
    }

    @keyframes aaBrandDeparture {

        0% {
            opacity: 1;

            transform:
                translate(-50%, -50%) scale(1);
        }

        100% {
            opacity: 0;

            transform:
                translate(-50%, -50%) scale(3.5);

            filter: blur(15px);
        }
    }

    #aaCosmicLoader .aa-landing-light {
        position: absolute;
        inset: 0;

        background: radial-gradient(ellipse at center,
                rgba(255, 232, 185, .65),
                rgba(223, 171, 89, .13) 30%,
                transparent 70%);

        opacity: 0;
        pointer-events: none;

        z-index: 12;
    }

    #aaCosmicLoader.aa-warp .aa-landing-light {
        animation: aaLandingLight .65s ease-out forwards;
    }

    @keyframes aaLandingLight {
        0% {
            opacity: 0;
            transform: scale(.3);
        }

        70% {
            opacity: .65;
        }

        100% {
            opacity: 0;
            transform: scale(2.8);
        }
    }

    /* ==========================================
       MINIMAL LOADING PROGRESS
    ========================================== */

    #aaCosmicLoader .aa-bottom {
        position: absolute;

        bottom: max(24px,
                6%,
                env(safe-area-inset-bottom));

        left: 50%;

        transform: translateX(-50%);

        width: min(220px, 65%);

        z-index: 15;

        text-align: center;
    }

    #aaCosmicLoader .aa-track {
        width: 100%;
        height: 2px;

        background: rgba(255, 255, 255, .12);

        border-radius: 10px;

        overflow: hidden;
    }

    #aaCosmicProgress {
        width: 0%;
        height: 100%;

        border-radius: 10px;

        background: linear-gradient(90deg,
                #855323,
                #e5b971,
                #fff1d0);
    }

    #aaCosmicStatus {
        margin-top: 13px;

        color: #b8a78c;

        font-size: 9px;
        letter-spacing: 2px;
        line-height: 1.5;
    }

    #aaCosmicPercent {
        margin-top: 8px;

        font-size: 11px;
        letter-spacing: 2px;

        color: #e4c38c;

        font-variant-numeric: tabular-nums;
    }

    /* ==========================================
       MOBILE RESPONSIVE
    ========================================== */

    @media (max-width: 600px) {

        #aaCosmicLoader .aa-name {
            font-size: clamp(20px, 6vw, 30px);
            letter-spacing: 4px;
        }

        #aaCosmicLoader .aa-logo-shell {
            width: clamp(80px, 24vw, 115px);
        }

        #aaCosmicLoader .aa-subtitle {
            font-size: 8px;
            letter-spacing: 2px;
        }

        #aaCosmicLoader .aa-bottom {
            bottom: max(25px,
                    5%,
                    env(safe-area-inset-bottom));
        }
    }

    @media (max-height: 450px) {

        #aaCosmicLoader .aa-logo-shell {
            width: min(22dvh, 90px);
            margin-bottom: 12px;
        }

        #aaCosmicLoader .aa-name {
            font-size: 20px;
            letter-spacing: 3px;
        }

        #aaCosmicLoader .aa-tamil {
            font-size: 12px;
            margin-top: 5px;
        }

        #aaCosmicLoader .aa-subtitle {
            display: none;
        }

        #aaCosmicLoader .aa-bottom {
            bottom: 10px;
        }

        #aaCosmicStatus {
            margin-top: 6px;
        }

        #aaCosmicPercent {
            display: none;
        }
    }

    @media (prefers-reduced-motion: reduce) {

        #aaCosmicLoader {
            display: none !important;
        }
    }

    #aaRasiScene {
        position: absolute;
        inset: 0;
        perspective: 850px;
        overflow: hidden;
        z-index: 5;
        pointer-events: none
    }

    #aaRasiScene img {
        position: absolute;
        top: 50%;
        left: 50%;
        width: clamp(95px, 22vmin, 210px);
        aspect-ratio: 1;
        object-fit: contain;
        border-radius: 50%;
        border: 2px solid #eac479;
        box-shadow: 0 0 25px #c78aef77;
        opacity: 0;
        will-change: transform, opacity
    }

    html.aa-cosmic-loading .top {
        animation: none !important;
        transform: none !important;
        opacity: 0
    }

    html.aa-cosmic-loading.aa-nav-reveal .top {
        opacity: 1;
        transition: opacity .65s ease
    }

    #aaCosmicLoader.aa-landing .aa-logo-shell {
        visibility: hidden
    }

    #aaCosmicLoader.aa-landing .aa-brand {
        animation: none !important;
        opacity: 1;
        transform: translate(-50%, -50%)
    }

    .aa-flight-logo {
        position: fixed !important;
        z-index: 2147483647 !important;
        max-width: none !important;
        margin: 0 !important;
        padding: 0 !important;
        object-fit: contain;
        border-radius: 50%;
        pointer-events: none;
        transform-origin: top left
    }

    html.aa-logo-in-flight #aaNavbarLogo {
        opacity: 0 !important
    }

    #aaCosmicLoader.aa-landing .aa-name,
    #aaCosmicLoader.aa-landing .aa-tamil,
    #aaCosmicLoader.aa-landing .aa-subtitle {
        opacity: 0;
        transition: opacity .3s ease
    }
</style>

<!-- ==========================================
     CINEMATIC SPACE LOADER
========================================== -->

<div
    id="aaCosmicLoader"
    role="status"
    aria-label="Loading website"
    hidden>

    <div class="aa-nebula" aria-hidden="true"></div>

    <canvas
        id="aaCosmicCanvas"
        aria-hidden="true"></canvas>

    <div id="aaRasiScene" aria-hidden="true">
        <img data-src="<?= $aaEscape(rtrim(SITE_URL, '/')) ?>/assets/images/rasi/mesham.webp" alt="" loading="eager">
        <img data-src="<?= $aaEscape(rtrim(SITE_URL, '/')) ?>/assets/images/rasi/rishabam.webp" alt="" loading="eager">
        <img data-src="<?= $aaEscape(rtrim(SITE_URL, '/')) ?>/assets/images/rasi/mithunam.webp" alt="" loading="eager">
        <img data-src="<?= $aaEscape(rtrim(SITE_URL, '/')) ?>/assets/images/rasi/kadagam.webp" alt="" loading="eager">
        <img data-src="<?= $aaEscape(rtrim(SITE_URL, '/')) ?>/assets/images/rasi/simmam.webp" alt="" loading="eager">
        <img data-src="<?= $aaEscape(rtrim(SITE_URL, '/')) ?>/assets/images/rasi/kanni.webp" alt="" loading="eager">
        <img data-src="<?= $aaEscape(rtrim(SITE_URL, '/')) ?>/assets/images/rasi/thulam.webp" alt="" loading="eager">
        <img data-src="<?= $aaEscape(rtrim(SITE_URL, '/')) ?>/assets/images/rasi/viruchigam.webp" alt="" loading="eager">
        <img data-src="<?= $aaEscape(rtrim(SITE_URL, '/')) ?>/assets/images/rasi/dhanusu.webp" alt="" loading="eager">
        <img data-src="<?= $aaEscape(rtrim(SITE_URL, '/')) ?>/assets/images/rasi/magaram.webp" alt="" loading="eager">
        <img data-src="<?= $aaEscape(rtrim(SITE_URL, '/')) ?>/assets/images/rasi/kumbam.webp" alt="" loading="eager">
        <img data-src="<?= $aaEscape(rtrim(SITE_URL, '/')) ?>/assets/images/rasi/meenam.webp" alt="" loading="eager">
    </div>
    <div class="aa-vignette" aria-hidden="true"></div>

    <!-- Original database logo -->

    <div class="aa-brand">

        <div class="aa-logo-shell">

            <div class="aa-solar-corona"></div>

            <div class="aa-solar-ring"></div>

            <div class="aa-logo-inner">

                <?php if ($aaLogo !== ''): ?>

                    <img
                        id="aaCosmicLogo"
                        src="<?= $aaEscape($aaLogo) ?>"
                        alt="<?= $aaEscape($aaName) ?>"
                        loading="eager"
                        fetchpriority="high">

                <?php endif; ?>

                <span
                    id="aaCosmicFallback"
                    class="aa-logo-fallback"
                    <?= $aaLogo !== '' ? 'hidden' : '' ?>>A</span>

            </div>

        </div>

        <div class="aa-name">
            <?= $aaEscape($aaName) ?>
        </div>

        <div class="aa-subtitle">
            Traditional Vedic Astrology
        </div>

    </div>

    <div class="aa-landing-light" aria-hidden="true"></div>

    <div class="aa-bottom" aria-hidden="true">

        <div class="aa-track">
            <div id="aaCosmicProgress"></div>
        </div>

        <div id="aaCosmicStatus">
            ENTERING THE UNIVERSE
        </div>

        <div id="aaCosmicPercent">
            0%
        </div>

    </div>

</div>

<script>
    (() => {

        "use strict";

        /* ==========================================
           ANIMATION CONFIGURATION
        ========================================== */

        const CONFIG = {

            // Longer gap between repeat preloader plays (30 minutes)
            cooldownMs: 30 * 60 * 1000,

            // Quicker loading progress run
            duration: 2600,

            revealAt: .25,

            exitDuration: 750,

            maxWait: 6000,

            desktopStars: 1600,

            mobileStars: 650,

            depth: 1800,

            baseSpeed: 8,

            maxSpeed: 54,

            warpSpeed: 155,

            trailLength: 2.5,

            brightness: .85

        };

        const loader = document.getElementById(
            "aaCosmicLoader"
        );

        if (!loader) return;

        const canvas = document.getElementById(
            "aaCosmicCanvas"
        );

        const progressBar = document.getElementById(
            "aaCosmicProgress"
        );

        const percentText = document.getElementById(
            "aaCosmicPercent"
        );

        const statusText = document.getElementById(
            "aaCosmicStatus"
        );

        const logo = document.getElementById(
            "aaCosmicLogo"
        );

        const fallback = document.getElementById(
            "aaCosmicFallback"
        );

        /* ==========================================
           ACCESSIBILITY
        ========================================== */

        if (
            window.matchMedia(
                "(prefers-reduced-motion: reduce)"
            ).matches
        ) {
            loader.remove();
            return;
        }

        /* ==========================================
           LOGO FALLBACK
        ========================================== */

        function logoError() {

            if (logo) logo.hidden = true;

            if (fallback) fallback.hidden = false;
        }

        if (logo) {

            logo.addEventListener(
                "error",
                logoError, {
                    once: true
                }
            );

            if (logo.complete && !logo.naturalWidth) {
                logoError();
            }
        }

        let ctx;

        try {

            ctx = canvas.getContext("2d", {
                alpha: true
            });

        } catch (error) {

            loader.remove();
            return;
        }

        if (!ctx) {

            loader.remove();
            return;
        }

        /* Shared browser cooldown; independent of customer authentication. */
        const cooldownKey = "aa_cosmic_last_shown_v1:" + <?= json_encode(rtrim(SITE_URL, '/'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const now = Date.now();
        let storage = null;
        for (const type of ["localStorage", "sessionStorage"]) {
            try {
                const candidate = window[type];
                const last = Number(candidate.getItem(cooldownKey) || 0);
                if (last > 0 && now >= last && now - last < CONFIG.cooldownMs) {
                    loader.remove();
                    return;
                }
                candidate.setItem(cooldownKey, String(now));
                storage = candidate;
                break;
            } catch (_) {
                /* Storage may be blocked; try the next option. */ }
        }
        // If storage is unavailable, skip the decorative loader.
        if (!storage) {
            loader.remove();
            return;
        }

        let width = 0;
        let height = 0;

        let cx = 0;
        let cy = 0;

        let focal = 400;

        let stars = [];

        let frame = 0;

        let safetyTimer = 0;
        let exitTimer = 0;
        let fadeTimer = 0;

        let speed = CONFIG.baseSpeed;

        let ready = document.readyState === "complete";

        let revealed = false;
        let exiting = false;
        let finished = false;

        let exitStarted = 0;

        const started = performance.now();

        let lastTime = started;

        function random(min, max) {

            return min + Math.random() * (max - min);

        }

        function pageReady() {

            ready = true;

        }

        /* ==========================================
           REALISTIC PROCEDURAL PLANET TEXTURES
        ========================================== */

        function createPlanetTexture(type) {

            const texture = document.createElement("canvas");

            const size = 384;

            texture.width = size;
            texture.height = size;

            const g = texture.getContext("2d");

            const center = size / 2;
            const radius = size * .465;

            const palettes = {

                saturn: [
                    "#e6c38e",
                    "#b28b59",
                    "#f2d6a2",
                    "#8d6d4a",
                    "#c8a36c"
                ],

                jupiter: [
                    "#b88965",
                    "#e4c4a1",
                    "#805b4b",
                    "#d2a47d",
                    "#f0d4b2"
                ],

                blue: [
                    "#183452",
                    "#365f88",
                    "#719eb2",
                    "#193b65",
                    "#9cb7c5"
                ],

                moon: [
                    "#77736e",
                    "#aaa49b",
                    "#4c4b4a",
                    "#d0c7b7",
                    "#8d8780"
                ]

            };

            const colors = palettes[type] || palettes.saturn;

            g.save();

            g.beginPath();

            g.arc(
                center,
                center,
                radius,
                0,
                Math.PI * 2
            );

            g.clip();

            g.fillStyle = colors[0];

            g.fillRect(0, 0, size, size);

            /* Natural cloud bands */

            for (let i = 0; i < 130; i++) {

                const y = random(0, size);

                const thickness = random(1, 13);

                g.globalAlpha = random(.08, .5);

                g.fillStyle = colors[
                    Math.floor(Math.random() * colors.length)
                ];

                g.beginPath();

                g.moveTo(0, y);

                g.bezierCurveTo(
                    size * .3,
                    y + random(-15, 15),

                    size * .7,
                    y + random(-15, 15),

                    size,
                    y
                );

                g.lineTo(size, y + thickness);

                g.bezierCurveTo(
                    size * .7,
                    y + thickness + random(-10, 10),

                    size * .3,
                    y + thickness + random(-10, 10),

                    0,
                    y + thickness
                );

                g.closePath();

                g.fill();
            }

            /* Surface texture */

            for (let i = 0; i < 5500; i++) {

                g.globalAlpha = random(.015, .09);

                g.fillStyle = Math.random() > .5 ?
                    "#ffffff" :
                    "#000000";

                g.fillRect(
                    random(0, size),
                    random(0, size),
                    random(1, 5),
                    random(1, 3)
                );
            }

            /* Moon craters */

            if (type === "moon") {

                for (let i = 0; i < 40; i++) {

                    const x = random(20, size - 20);
                    const y = random(20, size - 20);
                    const r = random(3, 22);

                    const crater = g.createRadialGradient(
                        x - r * .2,
                        y - r * .2,
                        0,
                        x,
                        y,
                        r
                    );

                    crater.addColorStop(
                        0, "rgba(0,0,0,.35)"
                    );

                    crater.addColorStop(
                        .75, "rgba(0,0,0,.12)"
                    );

                    crater.addColorStop(
                        1, "rgba(255,255,255,.15)"
                    );

                    g.globalAlpha = 1;

                    g.fillStyle = crater;

                    g.beginPath();

                    g.arc(x, y, r, 0, Math.PI * 2);

                    g.fill();
                }
            }

            g.globalAlpha = 1;

            /* Spherical lighting */

            const lighting = g.createRadialGradient(
                size * .30,
                size * .23,
                radius * .05,

                center,
                center,
                radius
            );

            lighting.addColorStop(
                0,
                "rgba(255,240,215,.28)"
            );

            lighting.addColorStop(
                .45,
                "rgba(0,0,0,0)"
            );

            lighting.addColorStop(
                .75,
                "rgba(0,0,0,.25)"
            );

            lighting.addColorStop(
                1,
                "rgba(0,0,0,.92)"
            );

            g.fillStyle = lighting;

            g.fillRect(0, 0, size, size);

            /* Dark hemisphere */

            const shadow = g.createLinearGradient(
                size * .15,
                size * .15,
                size * .85,
                size * .85
            );

            shadow.addColorStop(
                0, "rgba(0,0,0,0)"
            );

            shadow.addColorStop(
                .45, "rgba(0,0,0,0)"
            );

            shadow.addColorStop(
                .78, "rgba(0,0,0,.65)"
            );

            shadow.addColorStop(
                1, "rgba(0,0,0,.98)"
            );

            g.fillStyle = shadow;

            g.fillRect(0, 0, size, size);

            g.restore();

            return texture;
        }

        /* ==========================================
           PLANET ASSETS
        ========================================== */

        let textures = {};

        const planets = [

            {
                type: "saturn",
                side: -1,
                vertical: -.18,
                start: 0,
                end: 1150,
                size: .12,
                rotation: -.38
            },

            {
                type: "blue",
                side: 1,
                vertical: .22,
                start: 180,
                end: 1380,
                size: .09,
                rotation: .25
            },

            {
                type: "jupiter",
                side: 1,
                vertical: -.26,
                start: 680,
                end: 1920,
                size: .15,
                rotation: -.2
            },

            {
                type: "moon",
                side: -1,
                vertical: .32,
                start: 920,
                end: 2050,
                size: .065,
                rotation: .3
            }

        ];

        /* ==========================================
           SATURN RING SYSTEM
        ========================================== */

        function drawSaturnRings(radius, front) {

            ctx.save();

            ctx.rotate(-.28);

            ctx.scale(1, .34);

            const rings = [

                [1.35, 1.43, "#a98b62", .35],

                [1.45, 1.68, "#e8c895", .65],

                [1.70, 1.85, "#b9a17e", .55],

                [1.89, 2.08, "#e5d1ab", .38],

                [2.10, 2.18, "#a18a6c", .22]

            ];

            for (const ring of rings) {

                const inner = radius * ring[0];

                const outer = radius * ring[1];

                ctx.beginPath();

                ctx.arc(
                    0,
                    0,
                    (inner + outer) / 2,

                    front ? 0 : Math.PI,

                    front ? Math.PI : Math.PI * 2
                );

                ctx.strokeStyle = ring[2];

                ctx.globalAlpha *= ring[3];

                ctx.lineWidth = outer - inner;

                ctx.stroke();

                ctx.globalAlpha /= ring[3];
            }

            ctx.restore();
        }

        /* ==========================================
           3D PLANET FLYBY
        ========================================== */

        function drawPlanets(elapsed) {

            const unit = Math.min(width, height);

            for (const planet of planets) {

                if (
                    elapsed < planet.start ||
                    elapsed > planet.end
                ) continue;

                const t = (
                    elapsed - planet.start
                ) / (
                    planet.end - planet.start
                );

                /*
- Perspective approach:
- distant planet becomes larger as
- the virtual camera flies past.
                 */

                const depth = 2.8 - t * 2.57;

                const zoom = 1 / depth;

                const radius =
                    unit * planet.size * zoom;

                const x = cx +
                    planet.side *
                    width *
                    (.32 + Math.pow(t, 1.8) * .65);

                const y = cy +
                    planet.vertical *
                    height * (1.1 + t * 1.8);

                const fadeIn = Math.min(1, t * 7);

                const fadeOut = Math.min(
                    1,
                    (1 - t) * 7
                );

                const alpha =
                    fadeIn * fadeOut * .9;

                if (
                    x + radius * 2.3 < 0 ||
                    x - radius * 2.3 > width ||
                    y + radius * 2.3 < 0 ||
                    y - radius * 2.3 > height
                ) continue;

                ctx.save();

                ctx.translate(x, y);

                ctx.rotate(
                    planet.rotation + t * .12
                );

                ctx.globalAlpha = alpha;

                /* Atmospheric glow */

                const atmosphere = ctx.createRadialGradient(
                    0,
                    0,
                    radius * .85,

                    0,
                    0,
                    radius * 1.15
                );

                atmosphere.addColorStop(
                    0, "rgba(0,0,0,0)"
                );

                atmosphere.addColorStop(
                    .65,

                    planet.type === "blue" ?
                    "rgba(92,159,220,.25)" :
                    "rgba(224,174,107,.18)"
                );

                atmosphere.addColorStop(
                    1, "rgba(0,0,0,0)"
                );

                ctx.fillStyle = atmosphere;

                ctx.beginPath();

                ctx.arc(
                    0, 0,
                    radius * 1.15,
                    0,
                    Math.PI * 2
                );

                ctx.fill();

                /* Back side of Saturn rings */

                if (planet.type === "saturn") {

                    drawSaturnRings(radius, false);
                }

                /* Cached spherical planet */

                const texture = textures[planet.type];

                if (texture) {

                    const diameter = radius * 2.15;

                    ctx.drawImage(
                        texture,

                        -diameter / 2,
                        -diameter / 2,

                        diameter,
                        diameter
                    );
                }

                /* Front side of Saturn rings */

                if (planet.type === "saturn") {

                    drawSaturnRings(radius, true);
                }

                ctx.restore();
            }
        }

        /* ==========================================
           3D STAR FIELD
        ========================================== */

        class Star {

            constructor() {

                this.reset(true);
            }

            reset(initial = false) {

                this.x = random(-width * 1.6, width * 1.6);

                this.y = random(-height * 1.6, height * 1.6);

                this.z = initial

                    ?
                    random(20, CONFIG.depth)

                    :
                    CONFIG.depth;

                this.size = random(.35, 2.1);

                this.opacity = random(.25, 1);

                this.phase = random(0, Math.PI * 2);

                const color = Math.random();

                this.color = color > .90

                    ?
                    "236,194,126"

                    :
                    color > .78

                    ?
                    "160,192,245"

                    :
                    "235,239,250";
            }

            update(delta) {

                this.z -= speed * delta;

                if (this.z < 12) {

                    this.reset();
                }
            }

            draw(now) {

                const scale = focal / this.z;

                const previousZ = Math.min(
                    CONFIG.depth,

                    this.z +
                    speed * CONFIG.trailLength
                );

                const oldScale = focal / previousZ;

                const x = cx + this.x * scale;

                const y = cy + this.y * scale;

                if (
                    x < -100 ||
                    x > width + 100 ||
                    y < -100 ||
                    y > height + 100
                ) {

                    this.reset();

                    return;
                }

                const depth =
                    1 - this.z / CONFIG.depth;

                const twinkle = .8 + Math.sin(
                    now * .002 + this.phase
                ) * .2;

                const alpha = Math.min(
                    1,

                    this.opacity *
                    depth *
                    twinkle *
                    CONFIG.brightness
                );

                const thickness = Math.max(
                    .3,

                    this.size * depth
                );

                ctx.beginPath();

                ctx.moveTo(
                    cx + this.x * oldScale,

                    cy + this.y * oldScale
                );

                ctx.lineTo(x, y);

                ctx.strokeStyle =
                    `rgba(${this.color},${alpha})`;

                ctx.lineWidth = thickness;

                ctx.stroke();

                /* Bright foreground star heads */

                if (depth > .7) {

                    ctx.beginPath();

                    ctx.arc(
                        x,
                        y,

                        thickness * .65,

                        0,
                        Math.PI * 2
                    );

                    ctx.fillStyle =
                        `rgba(${this.color},${alpha})`;

                    ctx.fill();
                }
            }
        }

        /* ==========================================
           RESPONSIVE CANVAS
        ========================================== */

        function resize() {

            if (finished) return;

            width = loader.clientWidth;

            height = loader.clientHeight;

            cx = width / 2;

            cy = height / 2;

            focal = Math.min(width, height) * .85;

            const mobile = width < 768;

            const dpr = Math.min(
                window.devicePixelRatio || 1,

                mobile ? 1.25 : 1.5
            );

            canvas.width = Math.round(width * dpr);

            canvas.height = Math.round(height * dpr);

            ctx.setTransform(
                dpr, 0, 0, dpr, 0, 0
            );

            const lowMemory =
                navigator.deviceMemory &&
                navigator.deviceMemory <= 4;

            const count = mobile || lowMemory

                ?
                CONFIG.mobileStars

                :
                CONFIG.desktopStars;

            stars = Array.from({
                    length: count
                },

                () => new Star()
            );
        }

        /* ==========================================
           CINEMATIC GALAXY GLOW
        ========================================== */

        function drawGalaxyGlow(progress) {

            const radius =
                Math.min(width, height) *
                (.35 + progress * .35);

            const glow = ctx.createRadialGradient(
                cx,
                cy,
                0,

                cx,
                cy,
                radius
            );

            glow.addColorStop(
                0,

                "rgba(215,177,117,.055)"
            );

            glow.addColorStop(
                .3,

                "rgba(108,83,152,.035)"
            );

            glow.addColorStop(
                1,

                "rgba(0,0,0,0)"
            );

            ctx.fillStyle = glow;

            ctx.fillRect(0, 0, width, height);
        }

        /* ==========================================
           COSMIC LENS FLARE
        ========================================== */

        function drawLensFlare(progress) {

            if (progress < .35) return;

            const intensity = Math.min(
                1,

                (progress - .35) * 2
            );

            const radius = Math.min(
                width,
                height
            ) * .24;

            ctx.save();

            ctx.globalCompositeOperation = "lighter";

            ctx.globalAlpha = intensity * .35;

            const flare = ctx.createRadialGradient(
                cx,
                cy,
                0,

                cx,
                cy,
                radius
            );

            flare.addColorStop(
                0, "rgba(255,221,158,.45)"
            );

            flare.addColorStop(
                .1, "rgba(231,177,90,.12)"
            );

            flare.addColorStop(
                1, "rgba(0,0,0,0)"
            );

            ctx.fillStyle = flare;

            ctx.fillRect(
                cx - radius,
                cy - radius,

                radius * 2,
                radius * 2
            );

            /* Subtle horizontal cinematic light */

            const beam = ctx.createLinearGradient(
                cx - radius * 2,
                cy,

                cx + radius * 2,
                cy
            );

            beam.addColorStop(0, "transparent");

            beam.addColorStop(
                .5, "rgba(255,215,151,.35)"
            );

            beam.addColorStop(1, "transparent");

            ctx.fillStyle = beam;

            ctx.fillRect(
                cx - radius * 2,

                cy - .5,

                radius * 4,

                1
            );

            ctx.restore();
        }

        /* ==========================================
           LOADING STATUS
        ========================================== */

        let lastStatus = "";

        function updateStatus(elapsed) {

            let status;

            if (exiting) {

                status = "WELCOME TO " +
                    <?= json_encode(
                        $aaName,
                        JSON_HEX_TAG |
                            JSON_HEX_AMP |
                            JSON_HEX_APOS |
                            JSON_HEX_QUOT |
                            JSON_INVALID_UTF8_SUBSTITUTE
                    ) ?>;

            } else if (elapsed < 600) {

                status = "ENTERING THE UNIVERSE";

            } else if (elapsed < 1250) {

                status = "EXPLORING THE COSMOS";

            } else {

                status = "ALIGNING THE STARS";
            }

            if (status !== lastStatus) {

                statusText.textContent = status;

                lastStatus = status;
            }
        }

        /* ==========================================
           MAIN CINEMATIC ANIMATION
        ========================================== */


        const rasi = [...loader.querySelectorAll('#aaRasiScene img')];
        // Randomized, separated peripheral lanes; never start at the logo.
        const lanes = Array.from({
            length: rasi.length
        }, (_, i) => i);
        for (let i = lanes.length - 1; i > 0; i--) {
            const j = Math.floor(Math.random() * (i + 1));
            [lanes[i], lanes[j]] = [lanes[j], lanes[i]];
        }
        const phase = Math.random() * Math.PI * 2;
        const flights = rasi.map((img, i) => ({
            angle: phase + (lanes[i] + random(-.12, .12)) * Math.PI * 2 / rasi.length,
            start: 50 + i * 155 + random(0, 45),
            duration: random(620, 780),
            offset: random(.03, .09),
            spin: random(-32, 32),
            tilt: random(-38, 38)
        }));

        function drawRasi(elapsed) {
            rasi.forEach((img, i) => {
                const f = flights[i];
                const t = (elapsed - f.start) / f.duration;
                if (exiting || t <= 0 || t >= 1 || !img.naturalWidth) {
                    img.style.opacity = '0';
                    return;
                }
                const dx = Math.cos(f.angle),
                    dy = Math.sin(f.angle);
                const edge = Math.min(width / (2 * Math.max(Math.abs(dx), .001)),
                    height / (2 * Math.max(Math.abs(dy), .001)));
                const p = .35 * t + .65 * t * t;
                const distance = edge * (.64 + f.offset + .78 * p);
                const x = dx * distance,
                    y = dy * distance;
                const scale = .24 + 1.55 * p;
                img.style.opacity = String(Math.min(1, t * 9, (1 - t) * 8));
                img.style.transform = `translate(-50%, -50%) translate3d(${x}px,${y}px,0) scale(${scale}) rotateY(${f.tilt*(1-t)}deg) rotateZ(${f.spin*t}deg)`;
            });
        }

        function animate(now) {

            if (finished) return;

            try {

                const elapsed = now - started;

                const delta = Math.min(
                    Math.max(
                        (now - lastTime) / 16.67,

                        0
                    ),

                    2
                );

                lastTime = now;

                const progress = Math.min(
                    elapsed / CONFIG.duration,

                    1
                );

                /* Smooth camera acceleration */

                speed =
                    CONFIG.baseSpeed +

                    Math.pow(progress, 2.2) *

                    (
                        CONFIG.maxSpeed -
                        CONFIG.baseSpeed
                    );

                /* Final fast hyperspace zoom */

                if (exiting) {

                    const exitProgress = Math.min(
                        (now - exitStarted) /
                        CONFIG.exitDuration,

                        1
                    );

                    speed =
                        CONFIG.maxSpeed +

                        Math.pow(exitProgress, 1.5) *

                        (
                            CONFIG.warpSpeed -
                            CONFIG.maxSpeed
                        );
                }

                /* Transparent motion blur */

                ctx.globalCompositeOperation =
                    "destination-out";

                ctx.fillStyle = "rgba(0,0,0,.55)";

                ctx.fillRect(0, 0, width, height);

                ctx.globalCompositeOperation =
                    "source-over";

                drawGalaxyGlow(progress);

                /* Background stars */

                ctx.globalCompositeOperation =
                    "lighter";

                ctx.lineCap = "round";

                for (const star of stars) {

                    star.update(delta);

                    star.draw(now);
                }

                ctx.globalCompositeOperation =
                    "source-over";

                /* Realistic planet flybys */

                if (!exiting) {

                    drawPlanets(elapsed);
                    drawRasi(elapsed);
                }

                if (exiting) drawRasi(elapsed);
                drawLensFlare(progress);

                /* Brand appears after entering space */

                if (
                    progress >= CONFIG.revealAt &&
                    !revealed
                ) {

                    revealed = true;

                    loader.classList.add("aa-reveal");
                }

                /* Loading progress */

                const displayProgress = ready

                    ?
                    progress * 100

                    :
                    Math.min(progress * 100, 96);

                if (!exiting) {

                    progressBar.style.width =
                        `${displayProgress}%`;

                    percentText.textContent =
                        `${Math.floor(displayProgress)}%`;
                }

                updateStatus(elapsed);

                /* Enter the website */

                if (
                    ready &&
                    progress >= 1 &&
                    !exiting
                ) {

                    exitLoader();
                }

                frame = requestAnimationFrame(animate);

            } catch (error) {

                finish();
            }
        }

        /* ==========================================
           FINAL LANDING TRANSITION
        ========================================== */

        function exitLoader() {
            if (exiting || finished) return;
            exiting = true;
            exitStarted = performance.now();
            progressBar.style.width = "100%";
            percentText.textContent = "100%";
            const target = document.getElementById('aaNavbarLogo');
            const source = document.getElementById('aaCosmicLogo');
            const root = document.documentElement;
            root.classList.add('aa-nav-reveal');
            if (!source || !target || !source.naturalWidth || !source.animate) {
                loader.classList.add('aa-finished');
                fadeTimer = setTimeout(finish, 450);
                return;
            }
            const a = source.getBoundingClientRect(),
                b = target.getBoundingClientRect();
            if (!a.width || !b.width || !a.height || !b.height) {
                finish();
                return;
            }
            const clone = source.cloneNode(true);
            clone.removeAttribute('id');
            clone.className = 'aa-flight-logo';
            clone.setAttribute('aria-hidden', 'true');
            Object.assign(clone.style, {
                left: a.left + 'px',
                top: a.top + 'px',
                width: a.width + 'px',
                height: a.height + 'px'
            });
            root.classList.add('aa-logo-in-flight');
            document.body.appendChild(clone);
            loader.classList.add('aa-landing');
            exitTimer = setTimeout(() => loader.classList.add('aa-finished'), 120);
            const flight = clone.animate([{
                    transform: 'translate3d(0,0,0) scale(1)'
                },
                {
                    transform: `translate3d(${b.left-a.left}px,${b.top-a.top}px,0) scale(${b.width/a.width},${b.height/a.height})`
                }
            ], {
                duration: CONFIG.exitDuration,
                easing: 'cubic-bezier(.45,0,.2,1)',
                fill: 'forwards'
            });
            flight.onfinish = finish;
            flight.oncancel = finish;
            fadeTimer = setTimeout(finish, CONFIG.exitDuration + 350);
        }

        /* ==========================================
           COMPLETE CLEANUP
        ========================================== */

        function finish() {

            if (finished) return;

            finished = true;

            cancelAnimationFrame(frame);

            clearTimeout(safetyTimer);

            clearTimeout(exitTimer);

            clearTimeout(fadeTimer);

            window.removeEventListener(
                "resize",
                resize
            );

            window.removeEventListener(
                "load",
                pageReady
            );

            window.removeEventListener(
                "pagehide",
                finish
            );

            document.documentElement.classList.remove(
                "aa-cosmic-loading", "aa-nav-reveal", "aa-logo-in-flight"
            );

            stars = [];

            textures = {};

            document.querySelectorAll(".aa-flight-logo").forEach(el => el.remove());
            loader.remove();
        }

        /* ==========================================
           INITIALIZE SPACE JOURNEY
        ========================================== */

        try {

            safetyTimer = setTimeout(
                finish,
                CONFIG.maxWait
            );

            document.documentElement.classList.add(
                "aa-cosmic-loading"
            );

            loader.hidden = false;
            loader.querySelectorAll('#aaRasiScene img[data-src]').forEach(img => {
                img.src = img.dataset.src;
            });

            /* Move directly inside body to avoid
               parent layout and positioning issues. */

            document.body.appendChild(loader);

            textures = {

                saturn: createPlanetTexture("saturn"),

                jupiter: createPlanetTexture("jupiter"),

                blue: createPlanetTexture("blue"),

                moon: createPlanetTexture("moon")

            };

            resize();

            window.addEventListener(
                "resize",

                resize,

                {
                    passive: true
                }
            );

            window.addEventListener(
                "load",

                pageReady,

                {
                    once: true
                }
            );

            window.addEventListener(
                "pagehide",

                finish,

                {
                    once: true
                }
            );

            frame = requestAnimationFrame(animate);

        } catch (error) {

            finish();
        }

    })();
</script>