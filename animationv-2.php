
<style>
    /* AARADHANAI – PREMIUM GALAXY LOADER */

    #astroPreloader {
        --loader-dark: #260d03;
        --loader-brown: #481b05;
        --loader-gold: #ffc52c;
        --loader-light: #ffe8a3;

        position: fixed;
        inset: 0;
        z-index: 999999;
        display: grid;
        place-items: center;
        overflow: hidden;
        isolation: isolate;
        background: radial-gradient(
            ellipse at center,
            #481b05 0%,
            #260d03 45%,
            #120500 100%
        );
        transition: opacity .8s ease,
                    visibility .8s ease;
    }

    body.astro-loading {
        overflow: hidden;
    }

    #astroPreloader.finished {
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
    }

    #galaxyCanvas {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        pointer-events: none;
    }

    /* GOLDEN GALAXY GLOW */

    .astro-loader-glow {
        position: absolute;
        width: min(650px, 100vw);
        aspect-ratio: 1;
        border-radius: 50%;
        background: radial-gradient(
            circle,
            rgba(255, 174, 25, .12),
            transparent 65%
        );
        animation: astroGlow 4s ease-in-out infinite;
        pointer-events: none;
    }

    /* BRAND */

    .astro-loader-brand {
        position: relative;
        z-index: 5;
        text-align: center;
        padding: 24px;
        animation: astroBrandReveal 1.3s ease both;
    }

    .astro-logo-stage {
        position: relative;
        width: clamp(150px, 25vw, 220px);
        aspect-ratio: 1;
        margin: 0 auto 38px;
        display: grid;
        place-items: center;
        perspective: 900px;
    }

    /* DATABASE LOGO */

    .astro-loader-logo {
        position: relative;
        z-index: 3;
        display: block;
        width: 82%;
        aspect-ratio: 1;
        object-fit: contain;
        border-radius: 50%;
        filter: drop-shadow(
            0 0 18px rgba(255, 184, 30, .28)
        );
        animation: astroLogoFloat 4s ease-in-out infinite;
    }

    /* ROTATING GOLD RINGS */

    .astro-ring {
        position: absolute;
        inset: 0;
        border-radius: 50%;
        pointer-events: none;
    }

    .astro-ring-one {
        border: 1px solid rgba(255, 197, 44, .25);
        border-top: 2px solid #ffe8a3;
        border-bottom: 2px solid #d99a16;
        animation: astroRotate 7s linear infinite;
    }

    .astro-ring-two {
        inset: -12px;
        border: 1px dashed rgba(255, 197, 44, .35);
        animation: astroRotate 22s linear infinite reverse;
    }

    .astro-ring-three {
        inset: -25px;
        border: 1px solid rgba(255, 197, 44, .12);
        animation: astroOrbit 8s linear infinite;
    }

    .astro-ring-three::before,
    .astro-ring-three::after {
        content: "";
        position: absolute;
        width: 6px;
        height: 6px;
        background: #ffc52c;
        border-radius: 50%;
        box-shadow: 0 0 12px #ffc52c;
    }

    .astro-ring-three::before {
        top: 14%;
        left: 14%;
    }

    .astro-ring-three::after {
        bottom: 14%;
        right: 14%;
    }

    /* BRAND TEXT */

    .astro-loader-title {
        font-family: Georgia, serif;
        font-size: clamp(24px, 5vw, 42px);
        font-weight: 500;
        letter-spacing: clamp(3px, .9vw, 8px);
        line-height: 1.4;
        color: #ffe8a3;
        background: linear-gradient(
            180deg,
            #fff4c5,
            #ffc52c 50%,
            #d99a16
        );
        -webkit-background-clip: text;
        background-clip: text;
        -webkit-text-fill-color: transparent;
    }

    .astro-loader-tamil {
        margin-top: 5px;
        color: #e8b951;
        font-size: 18px;
        font-family: "Noto Sans Tamil", sans-serif;
    }

    .astro-loader-subtitle {
        margin-top: 14px;
        font-family: Arial, sans-serif;
        font-size: 10px;
        letter-spacing: 4px;
        color: #caa56a;
        text-transform: uppercase;
    }

    /* LOADING PROGRESS */

    .astro-loader-bottom {
        position: absolute;
        bottom: 8%;
        bottom: max(8%, env(safe-area-inset-bottom));
        left: 50%;
        transform: translateX(-50%);
        width: min(240px, 65%);
        text-align: center;
        z-index: 10;
    }

    .astro-progress-track {
        width: 100%;
        height: 3px;
        background: rgba(255, 197, 44, .12);
        border-radius: 20px;
        overflow: hidden;
    }

    #astroProgressFill {
        width: 0%;
        height: 100%;
        border-radius: 20px;
        background: linear-gradient(
            90deg,
            #9c5909,
            #d99a16,
            #ffc52c,
            #fff0b3
        );
        box-shadow: 0 0 12px rgba(255, 197, 44, .5);
    }

    .astro-loader-status {
        margin-top: 16px;
        font-family: Arial, sans-serif;
        font-size: 9px;
        letter-spacing: 3px;
        color: #caa56a;
    }

    #astroLoaderPercent {
        margin-top: 9px;
        font-family: Arial, sans-serif;
        font-size: 12px;
        letter-spacing: 2px;
        color: #ffe8a3;
        font-variant-numeric: tabular-nums;
    }

    /* ANIMATIONS */

    @keyframes astroRotate {
        to {
            transform: rotate(360deg);
        }
    }

    @keyframes astroOrbit {
        from {
            transform: rotateX(35deg) rotate(0deg);
        }

        to {
            transform: rotateX(35deg) rotate(360deg);
        }
    }

    @keyframes astroLogoFloat {
        0%, 100% {
            transform: translateY(0) scale(1);
        }

        50% {
            transform: translateY(-7px) scale(1.025);
        }
    }

    @keyframes astroGlow {
        0%, 100% {
            opacity: .5;
            transform: scale(.9);
        }

        50% {
            opacity: 1;
            transform: scale(1.15);
        }
    }

    @keyframes astroBrandReveal {
        from {
            opacity: 0;
            transform: scale(.85);
            filter: blur(8px);
        }

        to {
            opacity: 1;
            transform: scale(1);
            filter: blur(0);
        }
    }

    #astroPreloader.warp-exit .astro-loader-brand {
        animation: astroBrandExit .75s ease forwards;
    }

    @keyframes astroBrandExit {
        to {
            opacity: 0;
            transform: scale(1.35);
            filter: blur(8px);
        }
    }

    @media (max-width: 600px) {
        .astro-logo-stage {
            width: 150px;
            margin-bottom: 30px;
        }

        .astro-loader-subtitle {
            font-size: 9px;
            letter-spacing: 3px;
        }

        .astro-ring-three {
            inset: -20px;
        }
    }

    @media (max-height: 500px) {
        .astro-logo-stage {
            width: 90px;
            margin-bottom: 15px;
        }

        .astro-loader-bottom {
            bottom: 3%;
        }

        .astro-loader-tamil,
        .astro-loader-subtitle {
            display: none;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        #astroPreloader {
            display: none !important;
        }
    }
</style>

<!-- AARADHANAI GALAXY PRELOADER -->

<div id="astroPreloader"
     role="status"
     aria-label="Loading AARADHANAI"
     hidden
     style="display:none">

    <canvas id="galaxyCanvas"
            aria-hidden="true"></canvas>

    <div class="astro-loader-glow"></div>

    <div class="astro-loader-brand">

        <div class="astro-logo-stage">

            <div class="astro-ring astro-ring-one"></div>
            <div class="astro-ring astro-ring-two"></div>
            <div class="astro-ring astro-ring-three"></div>

            <!-- LOGO FROM DATABASE -->

            <img
                class="astro-loader-logo"
                src="<?= h(customerLogo()) ?>"
                alt="AARADHANAI"
                loading="eager"
                fetchpriority="high"
                width="220"
                height="220"
            >

        </div>

        <div class="astro-loader-title">
            AARADHANAI
        </div>

        <div class="astro-loader-tamil">
            ஆராதனை
        </div>

        <div class="astro-loader-subtitle">
            Vedic Astrology
        </div>

    </div>

    <div class="astro-loader-bottom">

        <div class="astro-progress-track">
            <div id="astroProgressFill"></div>
        </div>

        <div class="astro-loader-status">
            ENTERING THE COSMOS
        </div>

        <div id="astroLoaderPercent"
             aria-hidden="true">
            0%
        </div>

    </div>

</div>

<script>
(() => {

    "use strict";

    const loader = document.getElementById("astroPreloader");
    const canvas = document.getElementById("galaxyCanvas");
    const progressFill = document.getElementById("astroProgressFill");
    const percentText = document.getElementById("astroLoaderPercent");

    if (!loader || !canvas || !progressFill || !percentText) {
        return;
    }

    if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
        loader.remove();
        return;
    }

    const ctx = canvas.getContext("2d");

    if (!ctx) {
        loader.remove();
        return;
    }

    /* LOADER CONFIGURATION */

    const CONFIG = {
        duration: 2200,
        exitDuration: 750,
        maxWait: 7000,
        desktopStars: 950,
        mobileStars: 400,
        depth: 1400,
        baseSpeed: 4,
        maxSpeed: 24,
        brightness: 0.65,
        trailLength: 1.6
    };

    let width = 0;
    let height = 0;
    let centerX = 0;
    let centerY = 0;

    let stars = [];
    let speed = CONFIG.baseSpeed;
    let animationFrame = 0;
    let safetyTimer = 0;

    let finished = false;
    let exiting = false;
    let exitStart = 0;

    const startTime = performance.now();
    let previousTime = startTime;

    let pageReady = document.readyState === "complete";

    function markReady() {
        pageReady = true;
    }

    window.addEventListener("load", markReady, {
        once: true
    });

    /* RANDOM NUMBER */

    function random(min, max) {
        return Math.random() * (max - min) + min;
    }

    /* GOLDEN 3D STARS */

    class Star {

        constructor() {
            this.reset(true);
        }

        reset(initial = false) {

            this.x = random(-width, width);
            this.y = random(-height, height);

            this.z = initial
                ? random(10, CONFIG.depth)
                : CONFIG.depth;

            this.previousZ = this.z;
            this.size = random(.4, 1.8);
            this.opacity = random(.2, .9);

            const colors = [
                "255, 197, 44",
                "255, 232, 163",
                "217, 154, 22",
                "255, 174, 25",
                "255, 244, 205"
            ];

            this.color = colors[
                Math.floor(Math.random() * colors.length)
            ];
        }

        update(delta) {

            this.previousZ = this.z;
            this.z -= speed * delta;

            if (this.z < 10) {
                this.reset();
            }
        }

        draw() {

            const focalLength = 380;
            const perspective = focalLength / this.z;

            const previousDepth = Math.min(
                CONFIG.depth,
                this.previousZ + speed * CONFIG.trailLength
            );

            const previousPerspective =
                focalLength / previousDepth;

            const x = this.x * perspective + centerX;
            const y = this.y * perspective + centerY;

            const previousX =
                this.x * previousPerspective + centerX;

            const previousY =
                this.y * previousPerspective + centerY;

            if (
                x < -100 ||
                x > width + 100 ||
                y < -100 ||
                y > height + 100
            ) {
                this.reset();
                return;
            }

            const depthFactor = 1 - this.z / CONFIG.depth;

            const opacity = Math.min(
                1,
                this.opacity *
                depthFactor *
                CONFIG.brightness
            );

            const lineWidth = Math.max(
                .25,
                this.size * depthFactor
            );

            ctx.beginPath();
            ctx.moveTo(previousX, previousY);
            ctx.lineTo(x, y);

            ctx.strokeStyle =
                `rgba(${this.color}, ${opacity})`;

            ctx.lineWidth = lineWidth;
            ctx.stroke();

            if (depthFactor > .8) {

                ctx.beginPath();

                ctx.arc(
                    x,
                    y,
                    lineWidth * .7,
                    0,
                    Math.PI * 2
                );

                ctx.fillStyle =
                    `rgba(${this.color}, ${opacity})`;

                ctx.fill();
            }
        }
    }

    /* RESPONSIVE CANVAS */

    function resize() {

        if (finished) return;

        const dpr = Math.min(
            window.devicePixelRatio || 1,
            1.5
        );

        width = window.innerWidth;
        height = window.innerHeight;

        centerX = width / 2;
        centerY = height / 2;

        canvas.width = Math.round(width * dpr);
        canvas.height = Math.round(height * dpr);

        ctx.setTransform(dpr, 0, 0, dpr, 0, 0);

        ctx.clearRect(0, 0, width, height);

        const count = width < 768
            ? CONFIG.mobileStars
            : CONFIG.desktopStars;

        stars = Array.from(
            { length: count },
            () => new Star()
        );
    }

    /* GOLDEN COSMIC BACKGROUND */

    function drawGlow() {

        const radius = Math.min(width, height) * .6;

        const glow = ctx.createRadialGradient(
            centerX,
            centerY,
            0,
            centerX,
            centerY,
            radius
        );

        glow.addColorStop(0, "rgba(255, 174, 25, .045)");
        glow.addColorStop(.4, "rgba(217, 154, 22, .018)");
        glow.addColorStop(1, "rgba(0, 0, 0, 0)");

        ctx.fillStyle = glow;
        ctx.fillRect(0, 0, width, height);
    }

    /* ANIMATION LOOP */

    function animate(now) {

        if (finished) return;

        const elapsed = now - startTime;

        const delta = Math.min(
            (now - previousTime) / 16.67,
            2
        );

        previousTime = now;

        const progress = Math.min(
            elapsed / CONFIG.duration,
            1
        );

        const displayProgress = exiting
            ? 100
            : pageReady
                ? progress * 100
                : Math.min(progress * 100, 95);

        speed = CONFIG.baseSpeed +
            Math.pow(progress, 2.5) *
            (CONFIG.maxSpeed - CONFIG.baseSpeed);

        if (exiting) {

            const exitProgress = Math.min(
                (now - exitStart) / CONFIG.exitDuration,
                1
            );

            speed = CONFIG.maxSpeed + exitProgress * 50;
        }

        /* Soft motion trails */

        ctx.globalCompositeOperation = "destination-out";
        ctx.fillStyle = "rgba(0, 0, 0, .45)";
        ctx.fillRect(0, 0, width, height);

        ctx.globalCompositeOperation = "source-over";

        drawGlow();

        ctx.lineCap = "round";
        ctx.globalCompositeOperation = "lighter";

        for (const star of stars) {
            star.update(delta);
            star.draw();
        }

        ctx.globalCompositeOperation = "source-over";

        progressFill.style.width = `${displayProgress}%`;

        percentText.textContent =
            `${Math.floor(displayProgress)}%`;

        if (progress >= 1 && pageReady && !exiting) {
            exitPreloader();
        }

        animationFrame = requestAnimationFrame(animate);
    }

    /* REMOVE LOADER */

    function finish() {

        if (finished) return;

        finished = true;

        cancelAnimationFrame(animationFrame);
        clearTimeout(safetyTimer);

        window.removeEventListener("resize", resize);
        window.removeEventListener("load", markReady);

        loader.remove();

        document.body.classList.remove("astro-loading");
    }

    /* CINEMATIC EXIT */

    function exitPreloader() {

        if (exiting || finished) return;

        exiting = true;
        exitStart = performance.now();

        progressFill.style.width = "100%";
        percentText.textContent = "100%";

        loader.classList.add("warp-exit");

        setTimeout(() => {

            if (finished) return;

            loader.classList.add("finished");

            setTimeout(finish, 800);

        }, 350);
    }

    /* SAFETY TIMEOUT */

    safetyTimer = setTimeout(
        finish,
        CONFIG.maxWait
    );

    /* START LOADER */

    try {

        resize();

        loader.hidden = false;
        loader.style.display = "grid";

        document.body.classList.add("astro-loading");

        window.addEventListener("resize", resize, {
            passive: true
        });

        animationFrame = requestAnimationFrame(animate);

    } catch (error) {

        finish();

    }

})();
</script>
