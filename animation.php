
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>AARADHANAI | Cosmic Journey</title>

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    background: #050507;
    color: #fff;
    font-family: Arial, sans-serif;
}

body.loading {
    overflow: hidden;
}

/* =========================
   GALAXY PRELOADER
========================= */

#astroPreloader {
    position: fixed;
    inset: 0;
    z-index: 999999;
    background: #020203;
    overflow: hidden;
    display: grid;
    place-items: center;
    isolation: isolate;
    transition:
        opacity 0.9s ease,
        visibility 0.9s ease;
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
}

/* Galaxy dust */

.galaxy-dust {
    position: absolute;
    inset: -50%;
    pointer-events: none;
    background:
        radial-gradient(
            ellipse at 35% 40%,
            rgba(190, 168, 133, 0.16),
            transparent 25%
        ),
        radial-gradient(
            ellipse at 65% 60%,
            rgba(145, 125, 110, 0.14),
            transparent 25%
        ),
        radial-gradient(
            ellipse at 50% 50%,
            rgba(230, 215, 190, 0.10),
            transparent 35%
        );
    filter: blur(35px);
    animation: galaxyDust 4s linear infinite;
}

@keyframes galaxyDust {
    0% {
        transform: scale(0.5) rotate(0deg);
        opacity: 0.4;
    }

    100% {
        transform: scale(2.5) rotate(15deg);
        opacity: 0;
    }
}

/* Cinematic dark edges */

.galaxy-vignette {
    position: absolute;
    inset: 0;
    pointer-events: none;
    background: radial-gradient(
        ellipse at center,
        transparent 30%,
        rgba(0, 0, 0, 0.35) 100%
    );
}

/* =========================
   BRAND REVEAL
========================= */

.loader-brand {
    position: relative;
    z-index: 5;
    text-align: center;
    padding: 25px;
    animation: brandReveal 2.5s ease both;
}

.loader-symbol {
    font-size: clamp(45px, 8vw, 75px);
    color: #e8c78c;
    text-shadow: 0 0 30px #d6ad6660;
    margin-bottom: 15px;
}

.loader-title {
    font-family: Georgia, serif;
    font-size: clamp(24px, 5vw, 48px);
    font-weight: 400;
    letter-spacing: clamp(4px, 1.2vw, 12px);
    color: #f6dfb5;
    text-shadow:
        0 0 20px #000,
        0 0 40px #c69d5540;
}

.loader-subtitle {
    margin-top: 13px;
    font-size: 10px;
    letter-spacing: 5px;
    color: #c5b7a2;
    text-transform: uppercase;
}

@keyframes brandReveal {
    0%, 30% {
        opacity: 0;
        transform: scale(0.8);
        filter: blur(12px);
    }

    100% {
        opacity: 1;
        transform: scale(1);
        filter: blur(0);
    }
}

/* =========================
   LOADING PROGRESS
========================= */

.loader-bottom {
    position: absolute;
    bottom: 8%;
    left: 50%;
    transform: translateX(-50%);
    width: min(220px, 65%);
    text-align: center;
    z-index: 10;
}

.progress-track {
    width: 100%;
    height: 2px;
    background: rgba(255, 255, 255, 0.15);
    overflow: hidden;
    border-radius: 10px;
}

.progress-fill {
    width: 0%;
    height: 100%;
    background: linear-gradient(
        90deg,
        #7c6037,
        #f9e3b9,
        #ffffff
    );
    box-shadow: 0 0 15px #e8c78c;
}

.loader-status {
    margin-top: 15px;
    font-size: 9px;
    color: #c6bba9;
    letter-spacing: 3px;
}

.loader-percent {
    margin-top: 10px;
    color: #e8c78c;
    font-size: 12px;
    letter-spacing: 2px;
    font-variant-numeric: tabular-nums;
}

/* =========================
   EXIT TRANSITION
========================= */

#astroPreloader.warp-exit .loader-brand {
    animation: brandExit 0.8s ease forwards;
}

@keyframes brandExit {
    to {
        opacity: 0;
        transform: scale(1.6);
        filter: blur(12px);
    }
}

/* =========================
   SAMPLE LANDING PAGE
   Replace with your page
========================= */

#website {
    min-height: 100vh;
    display: grid;
    place-items: center;
    text-align: center;
    padding: 30px;
    background: radial-gradient(
        ellipse at top,
        #261b30,
        #08070d 65%
    );
}

#website h1 {
    font-family: Georgia, serif;
    font-weight: 400;
    font-size: clamp(36px, 7vw, 85px);
    color: #edc47c;
}

#website p {
    margin-top: 20px;
    color: #aaa;
    line-height: 1.8;
}

@media (prefers-reduced-motion: reduce) {
    .galaxy-dust {
        animation: none;
    }

    .loader-brand {
        animation: none;
    }

    #astroPreloader {
        transition: none;
    }
}
</style>
</head>

<body class="loading">

<!-- GALAXY PRELOADER -->

<div id="astroPreloader"
     role="status"
     aria-label="Loading website">

    <div class="galaxy-dust"></div>

    <canvas id="galaxyCanvas"
            aria-hidden="true"></canvas>

    <div class="galaxy-vignette"></div>

    <div class="loader-brand">

        <div class="loader-symbol">☉</div>

        <div class="loader-title">
            AARADHANAI
        </div>

        <div class="loader-subtitle">
            Vedic Astrology
        </div>

    </div>

    <div class="loader-bottom">

        <div class="progress-track">
            <div class="progress-fill"
                 id="progressFill"></div>
        </div>

        <div class="loader-status">
            ENTERING THE COSMOS
        </div>

        <div class="loader-percent"
             id="loaderPercent"
             aria-hidden="true">
            0%
        </div>

    </div>

</div>

<!-- YOUR WEBSITE CONTENT -->

<main id="website">

    <div>
        <h1>Discover Your Universe</h1>

        <p>
            Ancient Wisdom. Modern Astrology.
            <br>
            Welcome to AARADHANAI.
        </p>
    </div>

</main>

<script>
(() => {

    "use strict";

    /* =========================
       CONFIGURATION
    ========================= */

    const CONFIG = {

        duration: 3500,

        exitDuration: 850,

        desktopStars: 2400,

        mobileStars: 1100,

        baseSpeed: 5,

        maxSpeed: 35,

        depth: 1500,

        trailLength: 1.8,

        brightness: 0.85

    };

    const preloader =
        document.getElementById("astroPreloader");

    const canvas =
        document.getElementById("galaxyCanvas");

    const progressFill =
        document.getElementById("progressFill");

    const loaderPercent =
        document.getElementById("loaderPercent");

    const ctx = canvas.getContext("2d");

    const reducedMotion = window.matchMedia(
        "(prefers-reduced-motion: reduce)"
    ).matches;

    let width;
    let height;
    let centerX;
    let centerY;

    let stars = [];

    let speed = CONFIG.baseSpeed;

    let animationFrame;

    let startTime = performance.now();

    let previousTime = startTime;

    let exiting = false;

    let finished = false;

    let exitStart = 0;

    let pageReady =
        document.readyState === "complete";

    window.addEventListener("load", () => {
        pageReady = true;
    }, { once: true });

    /* =========================
       RANDOM GENERATOR
    ========================= */

    function random(min, max) {

        return Math.random() * (max - min) + min;

    }

    /* =========================
       3D STAR CLASS
    ========================= */

    class Star {

        constructor() {

            this.reset(true);

        }

        reset(initial = false) {

            this.x = random(-width, width);

            this.y = random(-height, height);

            this.z = initial
                ? random(1, CONFIG.depth)
                : CONFIG.depth;

            this.previousZ = this.z;

            this.size = random(0.3, 1.7);

            this.opacity = random(0.15, 1);

            this.color = Math.random() > 0.82
                ? "215, 191, 155"
                : "235, 235, 240";

        }

        update(delta) {

            this.previousZ = this.z;

            this.z -= speed * delta;

            if (this.z < 1) {

                this.reset();

            }

        }

        draw() {

            const focalLength = 380;

            const perspective =
                focalLength / this.z;

            const previousDepth = Math.min(
                CONFIG.depth,
                this.previousZ +
                speed * CONFIG.trailLength
            );

            const previousPerspective =
                focalLength / previousDepth;

            const x =
                this.x * perspective + centerX;

            const y =
                this.y * perspective + centerY;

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

            const depthFactor =
                1 - this.z / CONFIG.depth;

            const opacity = Math.min(
                1,
                this.opacity *
                depthFactor *
                CONFIG.brightness
            );

            const lineWidth = Math.max(
                0.25,
                this.size * depthFactor
            );

            /* Long realistic star trails */

            ctx.beginPath();

            ctx.moveTo(previousX, previousY);

            ctx.lineTo(x, y);

            ctx.strokeStyle =
                `rgba(${this.color}, ${opacity})`;

            ctx.lineWidth = lineWidth;

            ctx.stroke();

            /* Bright star heads */

            if (depthFactor > 0.75) {

                ctx.beginPath();

                ctx.arc(
                    x,
                    y,
                    lineWidth * 0.65,
                    0,
                    Math.PI * 2
                );

                ctx.fillStyle =
                    `rgba(${this.color}, ${opacity})`;

                ctx.fill();

            }

        }

    }

    /* =========================
       CANVAS RESIZE
    ========================= */

    function resize() {

        if (!ctx || finished) return;

        const dpr = Math.min(
            window.devicePixelRatio || 1,
            1.5
        );

        width = window.innerWidth;

        height = window.innerHeight;

        centerX = width / 2;

        centerY = height / 2;

        canvas.width = width * dpr;

        canvas.height = height * dpr;

        ctx.setTransform(
            dpr, 0, 0, dpr, 0, 0
        );

        ctx.fillStyle = "#020203";

        ctx.fillRect(0, 0, width, height);

        const count = width < 768
            ? CONFIG.mobileStars
            : CONFIG.desktopStars;

        stars = Array.from(
            { length: count },
            () => new Star()
        );

    }

    /* =========================
       GALAXY BACKGROUND
    ========================= */

    function drawGalaxyGlow() {

        const radius =
            Math.min(width, height) * 0.5;

        const glow = ctx.createRadialGradient(
            centerX,
            centerY,
            0,
            centerX,
            centerY,
            radius
        );

        glow.addColorStop(
            0,
            "rgba(160, 145, 125, 0.035)"
        );

        glow.addColorStop(
            0.3,
            "rgba(90, 75, 60, 0.018)"
        );

        glow.addColorStop(
            1,
            "rgba(0, 0, 0, 0)"
        );

        ctx.fillStyle = glow;

        ctx.fillRect(0, 0, width, height);

    }

    /* =========================
       ANIMATION LOOP
    ========================= */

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

        const displayProgress = pageReady
            ? progress * 100
            : Math.min(progress * 100, 95);

        /* Smooth acceleration */

        speed =
            CONFIG.baseSpeed +
            Math.pow(progress, 2.5) *
            (CONFIG.maxSpeed - CONFIG.baseSpeed);

        /* Final hyperspace jump */

        if (exiting) {

            const exitProgress = Math.min(
                (now - exitStart) /
                CONFIG.exitDuration,
                1
            );

            speed =
                CONFIG.maxSpeed +
                exitProgress * 65;

        }

        /* Motion blur */

        ctx.fillStyle = "rgba(2, 2, 3, 0.48)";

        ctx.fillRect(0, 0, width, height);

        drawGalaxyGlow();

        ctx.lineCap = "round";

        ctx.globalCompositeOperation = "lighter";

        for (const star of stars) {

            star.update(delta);

            star.draw();

        }

        ctx.globalCompositeOperation = "source-over";

        progressFill.style.width =
            `${displayProgress}%`;

        loaderPercent.textContent =
            `${Math.floor(displayProgress)}%`;

        if (
            progress >= 1 &&
            pageReady &&
            !exiting
        ) {

            exitPreloader();

        }

        animationFrame =
            requestAnimationFrame(animate);

    }

    /* =========================
       CLOSE PRELOADER
    ========================= */

    function finish() {

        if (finished) return;

        finished = true;

        cancelAnimationFrame(animationFrame);

        clearTimeout(safetyTimer);

        window.removeEventListener(
            "resize",
            resize
        );

        preloader.remove();

        document.body.classList.remove("loading");

    }

    function exitPreloader() {

        if (exiting || finished) return;

        exiting = true;

        exitStart = performance.now();

        progressFill.style.width = "100%";

        loaderPercent.textContent = "100%";

        preloader.classList.add("warp-exit");

        setTimeout(() => {

            preloader.classList.add("finished");

            setTimeout(finish, 900);

        }, CONFIG.exitDuration * 0.65);

    }

    /* Prevent endless loading */

    const safetyTimer = setTimeout(
        finish,
        10000
    );

    /* =========================
       INITIALIZE
    ========================= */

    if (!ctx || reducedMotion) {

        if (pageReady) {

            finish();

        } else {

            window.addEventListener(
                "load",
                finish,
                { once: true }
            );

        }

        return;

    }

    resize();

    window.addEventListener(
        "resize",
        resize,
        { passive: true }
    );

    animationFrame =
        requestAnimationFrame(animate);

})();
</script>

</body>
</html>
