<?php
require_once __DIR__ . '/../config/website-theme.php';
$aaNavName = websiteName();
$aaNavHome = websiteHome();
$aaNavLogo = customerLogo();
$aaHeaderPages = websitePages('header');
$aaHasMenu = !empty($aaHeaderPages);
websiteThemeStyles();
?>

<style>
    /* =====================================
       COMMON NAVBAR
    ===================================== */

    header.top.aa-nav {
        position: sticky;
        top: 0;
        z-index: 100;
        display: block;
        padding: 0;
        background: linear-gradient(115deg,
                #2d0b13,
                #50151f,
                #350d18);
        border-bottom: 1px solid #c69a48;
        box-shadow: 0 5px 24px #2d0b1325;
        color: #f2d99d;
        transition: opacity .65s ease;
        letter-spacing: 0;
    }

    .aa-nav *,
    .aa-dialog * {
        box-sizing: border-box;
    }

    .aa-nav-inner {
        width: 100%;
        max-width: 1440px;
        margin: auto;
        padding: 10px 5%;
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr);
        align-items: center;
        gap: 12px;
        min-height: 62px;
    }

    .aa-nav-inner.aa-no-menu {
        grid-template-columns: minmax(0, 1fr) auto;
    }

    .aa-nav-left {
        display: flex;
        align-items: center;
        justify-content: flex-start;
    }

    .aa-nav-right {
        display: flex;
        align-items: center;
        justify-content: flex-end;
    }

    /* =====================================
       DATABASE LOGO
    ===================================== */

    .aa-nav .brand {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        min-width: 0;
        text-decoration: none;
        color: #f2d99d;
        font: 700 17px/1.2 system-ui, sans-serif;
        letter-spacing: .8px;
    }

    .aa-no-menu .brand {
        justify-content: flex-start;
    }

    .aa-nav .brand span {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .aa-nav .brand-logo {
        display: block;
        width: 40px;
        height: 40px;
        flex-shrink: 0;
        object-fit: contain;
        border-radius: 50%;
        filter: drop-shadow(0 3px 5px #0003);
    }

    /* =====================================
       COMPACT 3D REPORT BUTTON
    ===================================== */

    .aa-nav .aa-report {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        flex-shrink: 0;
        white-space: nowrap;
        text-decoration: none;
        color: #351018;
        background: linear-gradient(145deg,
                #fff0c9,
                #e4bf75 55%,
                #c69a48);
        border: 1px solid #f2d99d;
        border-radius: 7px;
        padding: 7px 11px;
        min-height: 34px;
        font: 700 11px/1.2 system-ui, sans-serif;
        box-shadow:
            0 3px 0 #92642d,
            0 6px 14px #0003,
            inset 0 1px 1px #ffffff80;
        transition:
            transform .25s ease,
            box-shadow .25s ease;
    }

    .aa-report svg {
        width: 13px;
        height: 13px;
        flex-shrink: 0;
    }

    .aa-nav .aa-report:active {
        transform: translateY(3px);
        box-shadow: 0 0 0 #92642d;
    }

    /* =====================================
       LEFT HAMBURGER BUTTON
    ===================================== */

    .aa-nav .aa-menu {
        display: grid;
        place-items: center;
        width: 38px;
        height: 38px;
        padding: 0;
        background: linear-gradient(145deg,
                #ffffff12,
                #ffffff04);
        border: 1px solid #c69a4860;
        border-radius: 9px;
        color: #f2d99d;
        cursor: pointer;
        box-shadow: 0 3px 0 #21070e;
        transition: transform .25s ease;
    }

    .aa-menu svg {
        width: 20px;
        height: 20px;
    }

    .aa-menu:active {
        transform: translateY(2px);
    }

    /* =====================================
       ASTROLOGY 3D POPUP
    ===================================== */

    .aa-dialog {
        position: fixed;
        inset: 0;
        margin: auto;
        width: min(390px, calc(100% - 28px));
        max-width: calc(100% - 28px);
        max-height: 85vh;
        max-height: 85dvh;
        overflow: auto;
        overscroll-behavior: contain;
        padding: 0;
        border: 1px solid #c69a48;
        border-radius: 22px;
        background: linear-gradient(145deg,
                #fffdf8,
                #f6ecd8);
        color: #50151f;
        box-shadow:
            0 7px 0 #956523,
            0 28px 90px #0006;
        font: 14px/1.5 system-ui, sans-serif;
    }

    .aa-dialog[open] {
        animation: aaAstroEnter .45s cubic-bezier(.2, .8, .2, 1) both;
    }

    .aa-dialog::backdrop {
        background: #200810b8;
        backdrop-filter: blur(7px);
        -webkit-backdrop-filter: blur(7px);
    }

    html.aa-menu-active {
        overflow: hidden;
    }

    /* =====================================
       ASTRO POPUP TOP SECTION
    ===================================== */

    .aa-dialog-hero {
        position: relative;
        min-height: 150px;
        padding: 20px 18px 16px;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        background: radial-gradient(ellipse at center,
                #692733,
                #350d18 65%,
                #240910);
        border-bottom: 1px solid #c69a48;
        perspective: 800px;
    }

    .aa-dialog-close {
        position: absolute;
        top: 12px;
        right: 12px;
        z-index: 5;
        display: grid;
        place-items: center;
        width: 34px;
        height: 34px;
        padding: 0;
        border: 1px solid #c69a4866;
        border-radius: 9px;
        background: #ffffff0c;
        color: #f2d99d;
        cursor: pointer;
    }

    .aa-dialog-close svg {
        width: 17px;
        height: 17px;
    }

    /* =====================================
       PLANETARY ORBIT ANIMATION
    ===================================== */

    .aa-astro-scene {
        position: relative;
        width: 100px;
        height: 90px;
        display: grid;
        place-items: center;
        perspective: 600px;
    }

    .aa-astro-core {
        position: relative;
        z-index: 2;
        width: 62px;
        height: 62px;
        padding: 4px;
        border-radius: 50%;
        border: 1px solid #f2d99d;
        background: #350d18;
        box-shadow:
            0 0 25px #c69a4840,
            0 9px 18px #0005;
        animation: aaAstroFloat 5s ease-in-out infinite;
    }

    .aa-astro-core img {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: contain;
        border-radius: 50%;
    }

    .aa-astro-orbit {
        position: absolute;
        top: 50%;
        left: 50%;
        width: 105px;
        height: 105px;
        margin: -52.5px 0 0 -52.5px;
        border: 1px solid #c69a4870;
        border-radius: 50%;
        transform: rotateX(60deg) rotateZ(-25deg);
        pointer-events: none;
    }

    .aa-astro-orbit.aa-orbit-two {
        width: 125px;
        height: 125px;
        margin: -62.5px 0 0 -62.5px;
        transform: rotateX(65deg) rotateZ(35deg);
        border-color: #c69a4835;
    }

    .aa-orbit-track {
        position: absolute;
        inset: 0;
        border-radius: 50%;
        animation: aaOrbitSpin 12s linear infinite;
    }

    .aa-orbit-two .aa-orbit-track {
        animation-duration: 19s;
        animation-direction: reverse;
    }

    .aa-orbit-planet {
        position: absolute;
        top: 50%;
        right: -4px;
        width: 9px;
        height: 9px;
        border-radius: 50%;
        background: radial-gradient(circle at 30% 25%,
                #fff5d0,
                #c69a48 55%,
                #8b5424);
        box-shadow: 0 0 12px #e7c57880;
    }

    .aa-orbit-two .aa-orbit-planet {
        width: 6px;
        height: 6px;
    }

    .aa-astro-stars {
        position: absolute;
        inset: 0;
        pointer-events: none;
        background-image:
            radial-gradient(circle, #f2d99d80 1px, transparent 1.5px),
            radial-gradient(circle, #c69a4850 1px, transparent 1.5px);
        background-size: 53px 47px, 81px 63px;
        background-position: 12px 8px, 25px 20px;
        opacity: .6;
        animation: aaStarGlow 6s ease-in-out infinite;
    }

    .aa-dialog-brand {
        position: relative;
        z-index: 2;
        margin: 7px 0 0;
        color: #f2d99d;
        font: 700 16px/1.3 system-ui, sans-serif;
        letter-spacing: 1.5px;
        text-align: center;
        overflow-wrap: anywhere;
    }

    /* =====================================
       POPUP PAGE LINKS
    ===================================== */

    .aa-dialog-links {
        display: grid;
        gap: 9px;
        padding: 18px;
    }

    .aa-dialog-links a {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 11px 13px;
        min-height: 46px;
        border: 1px solid #dfcba6;
        border-radius: 10px;
        background: linear-gradient(145deg,
                #fffefa,
                #faf3e6);
        color: #50151f;
        text-decoration: none;
        font-size: 13px;
        font-weight: 600;
        box-shadow:
            0 3px 0 #e1d0af,
            0 5px 10px #79501f08;
        transition:
            transform .25s ease,
            box-shadow .25s ease,
            border-color .25s ease;
    }

    .aa-link-label {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
        overflow-wrap: anywhere;
    }

    .aa-link-label svg {
        width: 17px;
        height: 17px;
        flex-shrink: 0;
        color: #a47735;
    }

    .aa-link-arrow {
        width: 15px;
        height: 15px;
        flex-shrink: 0;
        color: #a47735;
    }

    .aa-dialog-links a.aa-primary-link {
        background: linear-gradient(135deg,
                #78313c,
                #50151f);
        border-color: #96504f;
        color: #fff0c9;
        box-shadow: 0 3px 0 #2d0b13;
    }

    .aa-primary-link svg {
        color: #f2d99d;
    }

    .aa-dialog-links a:active {
        transform: translateY(3px);
        box-shadow: none;
    }

    .aa-dialog-links a[aria-current="page"] {
        border-color: #b98b40;
        background: #f1e2c2;
        color: #50151f;
    }

    /* =====================================
       HOVER EFFECTS
    ===================================== */

    @media (hover: hover) and (prefers-reduced-motion: no-preference) {

        .aa-nav .aa-report:hover {
            transform: perspective(500px) translateY(-2px) rotateX(8deg);
            box-shadow:
                0 5px 0 #92642d,
                0 10px 18px #0004;
        }

        .aa-nav .aa-menu:hover {
            transform: translateY(-2px);
        }

        .aa-dialog-links a:hover {
            transform: perspective(600px) translateY(-2px) rotateX(3deg);
            border-color: #c69a48;
        }
    }

    .aa-nav a:focus-visible,
    .aa-nav button:focus-visible,
    .aa-dialog a:focus-visible,
    .aa-dialog button:focus-visible {
        outline: 2px solid #d5a94f;
        outline-offset: 4px;
    }

    #services {
        scroll-margin-top: 80px;
    }

    /* =====================================
       KEYFRAMES
    ===================================== */

    @keyframes aaAstroEnter {
        from {
            opacity: 0;
            transform: perspective(900px) rotateX(-14deg) translateY(22px) scale(.94);
        }

        to {
            opacity: 1;
            transform: none;
        }
    }

    @keyframes aaAstroFloat {

        0%,
        100% {
            transform: translateY(0);
        }

        50% {
            transform: translateY(-5px);
        }
    }

    @keyframes aaOrbitSpin {
        to {
            transform: rotate(360deg);
        }
    }

    @keyframes aaStarGlow {

        0%,
        100% {
            opacity: .3;
        }

        50% {
            opacity: .7;
        }
    }

    /* =====================================
       TABLET AND MOBILE
    ===================================== */

    @media (max-width: 760px) {

        .aa-nav-inner {
            padding: 8px 14px;
            gap: 7px;
            min-height: 54px;
            grid-template-columns:
                minmax(0, 1fr) auto minmax(0, 1fr);
        }

        .aa-nav-inner.aa-no-menu {
            grid-template-columns:
                minmax(0, 1fr) auto;
        }

        .aa-nav .brand {
            font-size: 13px;
            gap: 6px;
            letter-spacing: .4px;
        }

        .aa-nav .brand-logo {
            width: 33px;
            height: 33px;
        }

        .aa-nav .aa-report {
            min-height: 34px;
            padding: 6px 8px;
            font-size: 10px;
            gap: 3px;
        }

        .aa-nav .aa-menu {
            width: 36px;
            height: 36px;
        }

        #services {
            scroll-margin-top: 70px;
        }
    }

    @media (max-width: 480px) {

        .aa-nav-inner {
            grid-template-columns:
                34px minmax(0, 1fr) auto;
            padding: 7px 10px;
            gap: 6px;
        }

        .aa-nav .brand {
            font-size: clamp(10px, 2.9vw, 13px);
            letter-spacing: 0;
            gap: 5px;
        }

        .aa-nav .brand-logo {
            width: 28px;
            height: 28px;
        }

        .aa-nav .aa-report {
            font-size: 9px;
            padding: 6px 7px;
            border-radius: 6px;
        }

        .aa-report svg {
            width: 11px;
            height: 11px;
        }

        .aa-nav .aa-menu {
            width: 34px;
            height: 36px;
        }

        .aa-menu svg {
            width: 18px;
            height: 18px;
        }

        .aa-dialog {
            border-radius: 18px;
        }

        .aa-dialog-hero {
            min-height: 135px;
            padding: 14px;
        }

        .aa-dialog-links {
            padding: 14px;
            gap: 8px;
        }
    }

    @media (max-width: 340px) {

        .aa-nav-inner {
            padding-inline: 7px;
            gap: 5px;
        }

        .aa-nav .brand-logo {
            width: 24px;
            height: 24px;
        }

        .aa-nav .brand {
            font-size: 10px;
        }

        .aa-report svg {
            display: none;
        }
    }

    @media (prefers-reduced-motion: reduce) {

        .aa-nav *,
        .aa-dialog,
        .aa-dialog * {
            animation: none !important;
            transition: none !important;
        }
    }

    header.top.aa-nav {
        background: var(--aa-nav-bg);
        color: var(--aa-nav-text);
        border-color: var(--aa-nav-border)
    }

    .aa-nav .brand {
        color: var(--aa-nav-text);
        font-family: var(--aa-nav-font);
        font-weight: var(--aa-nav-weight)
    }

    .aa-nav .aa-report {
        background: var(--aa-nav-button-bg);
        color: var(--aa-nav-button-text);
        border-color: var(--aa-nav-button-border);
        font-family: var(--aa-button-font);
        font-weight: var(--aa-button-weight);
        box-shadow: 0 3px 0 var(--aa-nav-button-shadow), 0 6px 14px #0003
    }

    .aa-nav .aa-report:hover {
        box-shadow: 0 5px 0 var(--aa-nav-button-shadow), 0 10px 18px #0004
    }

    .aa-nav .aa-report:active {
        box-shadow: none
    }

    .aa-nav .aa-menu {
        color: var(--aa-nav-text);
        border-color: var(--aa-nav-border);
        box-shadow: 0 3px 0 var(--aa-nav-menu-shadow)
    }

    .aa-dialog {
        background: var(--aa-popup-bg);
        color: var(--aa-popup-text);
        border-color: var(--aa-popup-orbit);
        font-family: var(--aa-nav-font);
        box-shadow: 0 7px 0 var(--aa-popup-shadow), 0 28px 90px #0006
    }

    .aa-dialog-hero {
        background: radial-gradient(ellipse at center, var(--aa-popup-hero-start), var(--aa-popup-hero-middle) 65%, var(--aa-popup-hero-end));
        border-color: var(--aa-popup-orbit)
    }

    .aa-dialog-close,
    .aa-astro-core {
        border-color: var(--aa-popup-orbit);
        color: var(--aa-popup-brand)
    }

    .aa-astro-core {
        background: var(--aa-popup-hero-middle)
    }

    .aa-astro-orbit,
    .aa-astro-orbit.aa-orbit-two {
        border-color: var(--aa-popup-orbit)
    }

    .aa-orbit-planet {
        background: radial-gradient(circle at 30% 25%, var(--aa-popup-brand), var(--aa-popup-orbit) 55%, var(--aa-popup-shadow));
        box-shadow: 0 0 12px var(--aa-popup-orbit)
    }

    .aa-astro-stars {
        background-image: radial-gradient(circle, var(--aa-popup-brand) 1px, transparent 1.5px), radial-gradient(circle, var(--aa-popup-orbit) 1px, transparent 1.5px)
    }

    .aa-dialog-brand {
        color: var(--aa-popup-brand);
        font-family: var(--aa-nav-font);
        font-weight: var(--aa-nav-weight)
    }

    .aa-dialog-links a {
        background: linear-gradient(145deg, var(--aa-popup-link-start), var(--aa-popup-link-end));
        color: var(--aa-popup-text);
        border-color: var(--aa-popup-link-border);
        box-shadow: 0 3px 0 var(--aa-popup-link-shadow)
    }

    .aa-link-label svg,
    .aa-link-arrow {
        color: var(--aa-popup-icon)
    }

    .aa-dialog-links a.aa-primary-link {
        background: var(--aa-button-bg);
        color: var(--aa-button-text);
        border-color: var(--aa-button-border);
        font-family: var(--aa-button-font);
        font-weight: var(--aa-button-weight);
        box-shadow: 0 3px 0 var(--aa-button-shadow)
    }

    .aa-primary-link svg {
        color: var(--aa-button-text)
    }

    .aa-dialog-links a[aria-current="page"] {
        background: var(--aa-popup-active);
        color: var(--aa-popup-text);
        border-color: var(--aa-popup-orbit)
    }

    .aa-dialog-links a:active {
        box-shadow: none
    }
</style>

<header class="top aa-nav">

    <div class="aa-nav-inner <?= !$aaHasMenu ? 'aa-no-menu' : '' ?>">

        <?php if ($aaHasMenu): ?>

            <!-- LEFT HAMBURGER -->

            <div class="aa-nav-left">

                <button
                    type="button"
                    class="aa-menu"
                    id="aaMenuOpen"
                    aria-label="Open menu"
                    aria-haspopup="dialog"
                    aria-controls="aaMenuDialog"
                    aria-expanded="false">

                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        aria-hidden="true">

                        <path d="M4 6h16M4 12h12M4 18h16" />

                    </svg>

                </button>

            </div>

        <?php endif; ?>

        <!-- DATABASE BRAND -->

        <a
            class="brand"
            href="<?= h($aaNavHome) ?>">

            <img
                id="aaNavbarLogo"
                class="brand-logo"
                src="<?= h($aaNavLogo) ?>"
                alt="">

            <span><?= h($aaNavName) ?></span>

        </a>

        <!-- RIGHT REPORT BUTTON -->

        <div class="aa-nav-right">

            <a
                class="aa-report"
                href="<?= h($aaNavHome . '#services') ?>">

                Get My Report

                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    aria-hidden="true">

                    <path d="M5 12h14M13 6l6 6-6 6" />

                </svg>

            </a>

        </div>

    </div>

</header>

<?php if ($aaHasMenu): ?>

    <!-- ASTROLOGY POPUP -->

    <dialog
        class="aa-dialog"
        id="aaMenuDialog"
        aria-labelledby="aaMenuTitle">

        <div class="aa-dialog-hero">

            <div
                class="aa-astro-stars"
                aria-hidden="true">
            </div>

            <button
                type="button"
                class="aa-dialog-close"
                id="aaMenuClose"
                aria-label="Close menu"
                autofocus>

                <svg
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    stroke-linecap="round"
                    aria-hidden="true">

                    <path d="M6 6l12 12M18 6L6 18" />

                </svg>

            </button>

            <!-- ANIMATED ASTRO LOGO -->

            <div class="aa-astro-scene" aria-hidden="true">

                <div class="aa-astro-orbit">

                    <div class="aa-orbit-track">
                        <div class="aa-orbit-planet"></div>
                    </div>

                </div>

                <div class="aa-astro-orbit aa-orbit-two">

                    <div class="aa-orbit-track">
                        <div class="aa-orbit-planet"></div>
                    </div>

                </div>

                <div class="aa-astro-core">

                    <img
                        src="<?= h($aaNavLogo) ?>"
                        alt="">

                </div>

            </div>

            <h2
                class="aa-dialog-brand"
                id="aaMenuTitle">

                <?= h($aaNavName) ?>

            </h2>

        </div>

        <!-- PAGE LINKS -->

        <nav
            class="aa-dialog-links"
            aria-label="Website pages">

            <a href="<?= h($aaNavHome) ?>">

                <span class="aa-link-label">

                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.7"
                        stroke-linejoin="round"
                        aria-hidden="true">

                        <path d="M3 10l9-7 9 7v10H3z" />
                        <path d="M9 20v-7h6v7" />

                    </svg>

                    Home

                </span>

                <svg
                    class="aa-link-arrow"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    aria-hidden="true">

                    <path d="M5 12h14m-6-6 6 6-6 6" />

                </svg>

            </a>

            <a
                class="aa-primary-link"
                href="<?= h($aaNavHome . '#services') ?>">

                <span class="aa-link-label">

                    <svg
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.5"
                        aria-hidden="true">

                        <circle cx="12" cy="12" r="9" />
                        <circle cx="12" cy="12" r="4" />
                        <path d="M12 3v5M12 16v5M3 12h5M16 12h5" />

                    </svg>

                    Get My Report

                </span>

                <svg
                    class="aa-link-arrow"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8"
                    aria-hidden="true">

                    <path d="M5 12h14m-6-6 6 6-6 6" />

                </svg>

            </a>

            <!-- DYNAMIC DATABASE PAGES -->

            <?php foreach ($aaHeaderPages as $aaPage): ?>

                <?php

                $aaPageSlug = (string) $aaPage['slug'];

                $aaPageUrl = $aaNavHome
                    . 'page/'
                    . rawurlencode($aaPageSlug);

                $aaRequestPath = rtrim(
                    (string) parse_url(
                        $_SERVER['REQUEST_URI'] ?? '',
                        PHP_URL_PATH
                    ),
                    '/'
                );

                $aaLinkPath = rtrim(
                    (string) parse_url(
                        $aaPageUrl,
                        PHP_URL_PATH
                    ),
                    '/'
                );

                $aaPageActive = $aaRequestPath === $aaLinkPath;

                ?>

                <a
                    href="<?= h($aaPageUrl) ?>"
                    <?= $aaPageActive ? 'aria-current="page"' : '' ?>>

                    <span class="aa-link-label">

                        <svg
                            viewBox="0 0 24 24"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="1.6"
                            stroke-linejoin="round"
                            aria-hidden="true">

                            <path d="M6 3h9l4 4v14H6z" />
                            <path d="M14 3v5h5M9 12h7M9 16h7" />

                        </svg>

                        <?= h((string) $aaPage['title']) ?>

                    </span>

                    <svg
                        class="aa-link-arrow"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        aria-hidden="true">

                        <path d="M5 12h14m-6-6 6 6-6 6" />

                    </svg>

                </a>

                <?php if (!empty($customer)): ?>

    <a href="<?= h(rtrim(SITE_URL, '/') . '/account') ?>">

        <span class="aa-link-label">

            <svg viewBox="0 0 24 24"
                 fill="none"
                 stroke="currentColor"
                 stroke-width="1.7"
                 stroke-linecap="round">

                <circle cx="12" cy="8" r="4"/>

                <path d="M4 21v-2a8 8 0 0 1 16 0v2"/>

            </svg>

            My Account

        </span>

        <svg class="aa-link-arrow"
             viewBox="0 0 24 24"
             fill="none"
             stroke="currentColor"
             stroke-width="1.7">

            <path d="m9 18 6-6-6-6"/>

        </svg>

    </a>

<?php endif; ?>

            <?php endforeach; ?>

        </nav>

    </dialog>

    <script>
        (() => {

            'use strict';

            const openButton = document.getElementById(
                'aaMenuOpen'
            );

            const closeButton = document.getElementById(
                'aaMenuClose'
            );

            const dialog = document.getElementById(
                'aaMenuDialog'
            );

            if (!openButton || !closeButton || !dialog) {
                return;
            }

            const root = document.documentElement;

            function openMenu() {

                if (dialog.open) return;

                dialog.showModal();

                root.classList.add('aa-menu-active');

                openButton.setAttribute(
                    'aria-expanded',
                    'true'
                );

            }

            function closeMenu() {

                if (dialog.open) {
                    dialog.close();
                }

            }

            openButton.addEventListener(
                'click',
                openMenu
            );

            closeButton.addEventListener(
                'click',
                closeMenu
            );

            dialog.addEventListener('close', () => {

                root.classList.remove('aa-menu-active');

                openButton.setAttribute(
                    'aria-expanded',
                    'false'
                );

                openButton.focus({
                    preventScroll: true
                });

            });

            dialog.addEventListener('click', event => {

                if (event.target !== dialog) return;

                const rect = dialog.getBoundingClientRect();

                const outside =
                    event.clientX < rect.left ||
                    event.clientX > rect.right ||
                    event.clientY < rect.top ||
                    event.clientY > rect.bottom;

                if (outside) {
                    closeMenu();
                }

            });

            dialog.querySelectorAll('nav a').forEach(link => {

                link.addEventListener(
                    'click',
                    closeMenu
                );

            });

        })();
    </script>

<?php endif; ?>

<script>
    (() => {

        const header = document.querySelector(
            'header.top.aa-nav'
        );

        if (!header) return;

        header.querySelectorAll('.aa-report').forEach(link => {

            link.addEventListener('click', event => {

                const target = document.getElementById(
                    'services'
                );

                if (!target) return;

                const url = new URL(
                    link.href,
                    window.location.href
                );

                if (
                    url.origin !== window.location.origin ||
                    url.pathname.replace(/\/$/, '') !==
                    window.location.pathname.replace(/\/$/, '')
                ) {
                    return;
                }

                event.preventDefault();

                const reducedMotion = window.matchMedia(
                    '(prefers-reduced-motion: reduce)'
                ).matches;

                target.scrollIntoView({
                    behavior: reducedMotion ? 'auto' : 'smooth',
                    block: 'start'
                });

            });

        });

    })();
</script>