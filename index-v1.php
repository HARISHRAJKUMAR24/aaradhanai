<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>AARADHANAI | Discover Your Cosmic Journey</title>

    <meta name="theme-color" content="#210e19">

    <style>
        :root {
            --wine: #641d35;
            --wine-dark: #210e19;
            --gold: #c99b51;
            --gold-light: #f4dca5;
            --cream: #faf7f0;
            --white: #ffffff;
            --ink: #28232a;
            --muted: #746d72;
            --border: #eae1d6;
            --shadow: 0 16px 50px rgba(56, 24, 36, .08);
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html {
            scroll-behavior: smooth;
            scroll-padding-top: 100px;
        }

        body {
            background: var(--cream);
            color: var(--ink);
            font-family: Arial, Helvetica, sans-serif;
            line-height: 1.65;
            -webkit-font-smoothing: antialiased;
        }

        button,
        input,
        select {
            font: inherit;
        }

        button,
        a {
            -webkit-tap-highlight-color: transparent;
        }

        button {
            cursor: pointer;
        }

        a {
            color: inherit;
            text-decoration: none;
        }

        img {
            display: block;
            max-width: 100%;
        }

        button:focus-visible,
        a:focus-visible,
        input:focus-visible,
        select:focus-visible {
            outline: 3px solid var(--gold);
            outline-offset: 4px;
        }

        .container {
            width: min(1240px, 92%);
            margin-inline: auto;
        }

        .section {
            padding: 90px 0;
        }

        .eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            color: #986a2c;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        .eyebrow::before {
            content: "✦";
            font-size: 14px;
        }

        .section-heading {
            max-width: 720px;
            margin: 0 auto 40px;
            text-align: center;
        }

        .section-heading h2 {
            font-family: Georgia, serif;
            font-size: clamp(30px, 4vw, 46px);
            font-weight: 400;
            line-height: 1.2;
            margin: 12px 0 16px;
            color: var(--wine-dark);
        }

        .section-heading p {
            font-size: 15px;
            color: var(--muted);
        }

        /* ===================================
           ANNOUNCEMENT
        =================================== */

        .announcement {
            background: var(--wine-dark);
            color: var(--gold-light);
            text-align: center;
            padding: 9px 15px;
            font-size: 12px;
            letter-spacing: .6px;
        }

        /* ===================================
           PREMIUM HEADER
        =================================== */

        .header {
            position: sticky;
            top: 0;
            z-index: 100;
            background: rgba(255, 253, 249, .96);
            backdrop-filter: blur(18px);
            border-bottom: 1px solid var(--border);
        }

        .header-inner {
            min-height: 80px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 25px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }

        .brand-logo {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            border: 2px solid var(--gold);
            object-fit: cover;
            background: var(--wine-dark);
        }

        .brand-name {
            display: block;
            font-family: Georgia, serif;
            font-size: 21px;
            font-weight: 700;
            letter-spacing: 1px;
            color: var(--wine);
        }

        .brand-subtitle {
            display: block;
            font-size: 9px;
            font-weight: 600;
            letter-spacing: 1.6px;
            color: var(--muted);
        }

        .nav {
            display: flex;
            align-items: center;
            gap: 28px;
        }

        .nav a {
            font-size: 14px;
            font-weight: 600;
            color: #51464b;
            position: relative;
            padding: 12px 0;
            transition: color .25s;
        }

        .nav a::after {
            content: "";
            position: absolute;
            left: 0;
            bottom: 5px;
            height: 2px;
            width: 0;
            background: var(--gold);
            transition: width .3s;
        }

        .nav a:hover {
            color: var(--wine);
        }

        .nav a:hover::after {
            width: 100%;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .menu-toggle {
            display: none;
            border: 1px solid var(--border);
            background: white;
            width: 43px;
            height: 43px;
            border-radius: 10px;
            font-size: 23px;
            color: var(--wine);
        }

        /* ===================================
           BUTTONS
        =================================== */

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            min-height: 48px;
            padding: 13px 23px;
            border: 1px solid transparent;
            border-radius: 9px;
            font-size: 14px;
            font-weight: 700;
            transition: transform .3s,
                box-shadow .3s,
                background .3s;
        }

        .btn:hover {
            transform: translateY(-3px);
        }

        .btn-primary {
            background: var(--wine);
            color: white;
            box-shadow: 0 8px 20px rgba(100, 29, 53, .18);
        }

        .btn-gold {
            background: linear-gradient(115deg,
                    #f1d49a,
                    #c99b51);
            color: #2e1b15;
            box-shadow: 0 10px 35px rgba(201, 155, 81, .2);
            position: relative;
            overflow: hidden;
        }

        .btn-gold::after {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(110deg,
                    transparent,
                    rgba(255, 255, 255, .45),
                    transparent);
            transform: translateX(-120%);
            animation: buttonShine 5s infinite;
            pointer-events: none;
        }

        @keyframes buttonShine {

            0%,
            70% {
                transform: translateX(-120%);
            }

            100% {
                transform: translateX(120%);
            }
        }

        .btn-outline {
            color: var(--gold-light);
            border-color: rgba(244, 220, 165, .35);
            background: rgba(255, 255, 255, .04);
        }

        /* ===================================
           REAL 3D COSMIC HERO
        =================================== */

        .hero {
            position: relative;
            overflow: hidden;
            isolation: isolate;
            background:
                radial-gradient(ellipse at 78% 48%,
                    #342038 0%,
                    transparent 55%),
                linear-gradient(120deg,
                    #210e19,
                    #180f22 60%,
                    #0b1020);
            color: white;
        }

        .hero::before {
            content: "";
            position: absolute;
            inset: 0;
            opacity: .12;
            background-image: radial-gradient(#f4dca5 1px,
                    transparent 1px);
            background-size: 55px 55px;
            pointer-events: none;
        }

        .hero-inner {
            position: relative;
            display: grid;
            grid-template-columns: 1fr 1fr;
            align-items: center;
            min-height: 660px;
            gap: 20px;
            padding-block: 65px;
        }

        .hero-content {
            position: relative;
            z-index: 5;
        }

        .hero .eyebrow {
            color: var(--gold-light);
        }

        .hero h1 {
            font-family: Georgia, serif;
            font-size: clamp(42px, 5.2vw, 72px);
            line-height: 1.13;
            font-weight: 400;
            letter-spacing: -1.5px;
            margin: 22px 0;
        }

        .hero h1 span {
            color: var(--gold-light);
            background: linear-gradient(100deg,
                    #fff1c9,
                    #d5a253,
                    #f5dfb0);
            background-size: 200% auto;
            background-clip: text;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            animation: textShine 8s linear infinite;
        }

        @keyframes textShine {
            to {
                background-position: 200% center;
            }
        }

        .hero-description {
            max-width: 510px;
            font-size: 17px;
            line-height: 1.85;
            color: #d5c7d1;
            margin-bottom: 30px;
        }

        .hero-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 13px;
        }

        .hero-notes {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            margin-top: 32px;
            color: #cdbdc7;
            font-size: 12px;
        }

        .hero-notes span::before {
            content: "✓";
            color: var(--gold-light);
            margin-right: 7px;
        }

        .hero-art {
            position: relative;
            width: 100%;
            min-width: 0;
            aspect-ratio: 1;
        }

        #cosmicScene {
            position: absolute;
            inset: 0;
            z-index: 2;
            overflow: hidden;
        }

        #cosmicScene canvas {
            width: 100%;
            height: 100%;
            display: block;
        }

        .cosmic-glow {
            position: absolute;
            inset: 15%;
            border-radius: 50%;
            background: radial-gradient(circle,
                    rgba(197, 139, 66, .15),
                    rgba(96, 61, 135, .13) 45%,
                    transparent 72%);
            filter: blur(25px);
            animation: glowPulse 6s ease-in-out infinite;
        }

        @keyframes glowPulse {

            0%,
            100% {
                opacity: .6;
                transform: scale(.9);
            }

            50% {
                opacity: 1;
                transform: scale(1.12);
            }
        }

        .cosmic-caption {
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            z-index: 5;
            text-align: center;
            font-size: 10px;
            letter-spacing: 3px;
            color: #cdb58c;
        }

        /* ===================================
           CSS FALLBACK ZODIAC WHEEL
        =================================== */

        .fallback-wheel {
            position: absolute;
            width: 75%;
            aspect-ratio: 1;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            border: 1px solid rgba(224, 183, 106, .6);
            border-radius: 50%;
            display: grid;
            place-items: center;
        }

        .fallback-wheel::before {
            content: "";
            position: absolute;
            inset: 8%;
            border: 1px solid rgba(224, 183, 106, .5);
            border-radius: 50%;
        }

        .fallback-wheel::after {
            content: "";
            position: absolute;
            inset: 22%;
            border: 1px dashed rgba(224, 183, 106, .4);
            border-radius: 50%;
        }

        .fallback-symbols {
            position: absolute;
            inset: 0;
            animation: rotateWheel 65s linear infinite;
        }

        .fallback-symbols span {
            position: absolute;
            top: 50%;
            left: 50%;
            color: var(--gold-light);
            font-size: clamp(15px, 3vw, 25px);
            transform: translate(-50%, -50%);
        }

        .fallback-earth {
            width: 43%;
            aspect-ratio: 1;
            border-radius: 50%;
            background:
                radial-gradient(circle at 30% 30%,
                    #90b9b0,
                    #3e657f 30%,
                    #10253d 65%,
                    #050d1a 85%);
            box-shadow:
                inset -20px -15px 35px #050d1a,
                0 0 45px rgba(102, 165, 219, .3);
        }

        @keyframes rotateWheel {
            to {
                transform: rotate(360deg);
            }
        }

        /* ===================================
           SHOOTING STARS
        =================================== */

        .shooting-star {
            position: absolute;
            top: 10%;
            right: -100px;
            width: 130px;
            height: 1px;
            background: linear-gradient(90deg,
                    transparent,
                    #fff2ce);
            opacity: 0;
            transform: rotate(-35deg);
            animation: shooting 9s linear infinite;
            pointer-events: none;
        }

        .shooting-star:nth-child(2) {
            top: 28%;
            animation-delay: 3s;
        }

        .shooting-star:nth-child(3) {
            top: 5%;
            animation-delay: 6s;
        }

        @keyframes shooting {

            0%,
            65% {
                opacity: 0;
                transform: translate(0, 0) rotate(-35deg);
            }

            68% {
                opacity: .8;
            }

            85%,
            100% {
                opacity: 0;
                transform: translate(-1000px, 700px) rotate(-35deg);
            }
        }

        /* ===================================
           FEATURE STRIP
        =================================== */

        .feature-strip {
            background: #fffdf9;
            border-bottom: 1px solid var(--border);
        }

        .features {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
        }

        .feature {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 13px;
            padding: 25px 15px;
            border-right: 1px solid var(--border);
        }

        .feature:last-child {
            border: none;
        }

        .feature-icon {
            color: var(--wine);
            font-size: 27px;
        }

        .feature strong {
            display: block;
            font-size: 14px;
        }

        .feature small {
            display: block;
            color: var(--muted);
            font-size: 12px;
        }

        /* ===================================
           REPORT FILTERS
        =================================== */

        .filters {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 9px;
            margin-bottom: 34px;
        }

        .filter-btn {
            padding: 10px 20px;
            background: white;
            color: #635960;
            border: 1px solid var(--border);
            border-radius: 7px;
            font-size: 13px;
            font-weight: 600;
            transition: .25s;
        }

        .filter-btn:hover,
        .filter-btn.active {
            background: var(--wine);
            color: white;
            border-color: var(--wine);
        }

        /* ===================================
           PREMIUM REPORT CARDS
        =================================== */

        .report-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 24px;
        }

        .report-card {
            display: flex;
            flex-direction: column;
            min-width: 0;
            border: 1px solid var(--border);
            border-radius: 16px;
            background: white;
            box-shadow: var(--shadow);
            overflow: hidden;
            transform-style: preserve-3d;
            transition: transform .2s,
                box-shadow .3s,
                border-color .3s;
        }

        .report-card:hover {
            border-color: var(--gold);
            box-shadow: 0 25px 65px rgba(70, 25, 40, .15);
        }

        .report-card[hidden] {
            display: none !important;
        }

        .report-art {
            position: relative;
            display: grid;
            place-items: center;
            min-height: 205px;
            overflow: hidden;
            background:
                radial-gradient(circle at 50% 45%,
                    var(--art-glow, #6c3b46),
                    transparent 65%),
                var(--art-bg, #29131f);
        }

        .report-art::before {
            content: "";
            position: absolute;
            inset: 0;
            opacity: .4;
            background-image: radial-gradient(#f5dcac 1px,
                    transparent 1px);
            background-size: 36px 36px;
        }

        .art-ring {
            position: absolute;
            width: 155px;
            height: 155px;
            border: 1px solid rgba(244, 220, 165, .5);
            border-radius: 50%;
            animation: rotateWheel 30s linear infinite;
        }

        .art-ring::before {
            content: "";
            position: absolute;
            inset: 10px;
            border: 1px dashed rgba(244, 220, 165, .4);
            border-radius: 50%;
        }

        .art-ring::after {
            content: "✦";
            position: absolute;
            top: -13px;
            left: calc(50% - 10px);
            color: var(--gold-light);
        }

        .art-symbol {
            position: relative;
            z-index: 2;
            color: var(--gold-light);
            font-family: Georgia, serif;
            font-size: 72px;
            line-height: 1;
            text-shadow:
                0 3px 0 #94703e,
                0 8px 15px rgba(0, 0, 0, .4),
                0 0 35px rgba(244, 220, 165, .3);
            animation: floatSymbol 5s ease-in-out infinite;
        }

        @keyframes floatSymbol {

            0%,
            100% {
                transform: translateY(0) rotate(-4deg);
            }

            50% {
                transform: translateY(-9px) rotate(4deg);
            }
        }

        .report-tag {
            position: absolute;
            top: 15px;
            left: 15px;
            z-index: 3;
            background: rgba(255, 255, 255, .1);
            border: 1px solid rgba(255, 255, 255, .18);
            backdrop-filter: blur(10px);
            color: #f5e5c9;
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 10px;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .report-content {
            display: flex;
            flex-direction: column;
            flex: 1;
            padding: 25px;
        }

        .report-content h3 {
            font-family: Georgia, serif;
            font-size: 23px;
            font-weight: 500;
            line-height: 1.35;
            color: var(--wine-dark);
            margin-bottom: 12px;
        }

        .report-content p {
            color: var(--muted);
            font-size: 14px;
            line-height: 1.75;
            margin-bottom: 18px;
        }

        .report-details {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: auto;
            margin-bottom: 22px;
        }

        .report-details span {
            background: #f7f3ed;
            color: #786345;
            border-radius: 5px;
            padding: 5px 9px;
            font-size: 11px;
        }

        .report-bottom {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding-top: 18px;
            border-top: 1px solid var(--border);
        }

        .price-label {
            display: block;
            font-size: 10px;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .price {
            font-size: 26px;
            font-weight: 700;
            color: var(--wine);
        }

        .report-bottom .btn {
            min-height: 43px;
            padding: 10px 16px;
            font-size: 12px;
        }

        /* ===================================
           ZODIAC SECTION
        =================================== */

        .zodiac-section {
            position: relative;
            overflow: hidden;
            background: #fffdf9;
            border-block: 1px solid var(--border);
        }

        .zodiac-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 16px;
        }

        .zodiac-card {
            text-align: center;
            background: white;
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 24px 8px;
            transition: .3s;
        }

        .zodiac-card:hover {
            transform: translateY(-6px);
            border-color: var(--gold);
            box-shadow: var(--shadow);
        }

        .zodiac-icon {
            display: grid;
            place-items: center;
            width: 62px;
            height: 62px;
            margin: 0 auto 13px;
            border-radius: 50%;
            color: var(--wine);
            background: linear-gradient(145deg,
                    #fff9e9,
                    #eee0c8);
            border: 1px solid #e6d3b0;
            font-size: 32px;
        }

        .zodiac-card strong {
            display: block;
            font-size: 14px;
        }

        .zodiac-card small {
            display: block;
            font-size: 12px;
            color: var(--muted);
            margin-top: 3px;
        }

        /* ===================================
           HOW IT WORKS
        =================================== */

        .steps-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 22px;
        }

        .step-card {
            position: relative;
            padding: 28px 22px;
            border: 1px solid var(--border);
            border-radius: 14px;
            background: white;
        }

        .step-number {
            width: 45px;
            height: 45px;
            display: grid;
            place-items: center;
            border-radius: 50%;
            background: var(--wine);
            color: var(--gold-light);
            font-family: Georgia, serif;
            font-size: 20px;
            margin-bottom: 22px;
        }

        .step-card h3 {
            font-size: 17px;
            margin-bottom: 10px;
        }

        .step-card p {
            color: var(--muted);
            font-size: 14px;
        }

        /* ===================================
           COSMIC BANNER
        =================================== */

        .cosmic-banner {
            position: relative;
            overflow: hidden;
            background:
                radial-gradient(circle at 90% 50%,
                    #64324b,
                    transparent 45%),
                var(--wine-dark);
            border-radius: 22px;
            padding: 60px;
            color: white;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 30px;
        }

        .cosmic-banner h2 {
            font-family: Georgia, serif;
            font-size: clamp(28px, 4vw, 42px);
            font-weight: 400;
            max-width: 620px;
            line-height: 1.3;
            margin: 12px 0;
        }

        .cosmic-banner p {
            color: #d7c7d1;
            font-size: 15px;
        }

        .cosmic-banner .eyebrow {
            color: var(--gold-light);
        }

        .cosmic-banner .btn {
            flex-shrink: 0;
        }

        /* ===================================
           FAQ
        =================================== */

        .faq-list {
            max-width: 850px;
            margin: auto;
            display: grid;
            gap: 12px;
        }

        .faq-item {
            background: white;
            border: 1px solid var(--border);
            border-radius: 10px;
            overflow: hidden;
        }

        .faq-item summary {
            list-style: none;
            cursor: pointer;
            padding: 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            font-weight: 600;
            font-size: 15px;
        }

        .faq-item summary::-webkit-details-marker {
            display: none;
        }

        .faq-item summary::after {
            content: "+";
            color: var(--wine);
            font-size: 23px;
            font-weight: 400;
        }

        .faq-item[open] summary::after {
            content: "−";
        }

        .faq-item[open] summary {
            color: var(--wine);
        }

        .faq-item p {
            padding: 0 22px 22px;
            font-size: 14px;
            color: var(--muted);
        }

        /* ===================================
           FOOTER
        =================================== */

        .footer {
            background: #210e19;
            color: #d6c6ce;
            padding-top: 55px;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: 1.5fr 1fr 1fr;
            gap: 45px;
            padding-bottom: 40px;
        }

        .footer h3 {
            font-size: 15px;
            color: var(--gold-light);
            margin-bottom: 16px;
        }

        .footer .brand-name {
            color: var(--gold-light);
        }

        .footer p {
            font-size: 13px;
            max-width: 360px;
            line-height: 1.8;
            margin-top: 18px;
        }

        .footer-links {
            display: grid;
            gap: 11px;
            font-size: 13px;
        }

        .footer-links a:hover {
            color: var(--gold-light);
        }

        .footer-bottom {
            border-top: 1px solid rgba(255, 255, 255, .1);
            text-align: center;
            padding: 24px 0;
            font-size: 12px;
            color: #bba9b4;
        }

        /* ===================================
           REPORT DEMO MODAL
        =================================== */

        .report-modal {
            position: fixed;
            inset: 0;
            margin: auto;
            width: min(500px, 92%);
            max-height: 90dvh;
            overflow-y: auto;
            padding: 0;
            border: 1px solid var(--border);
            border-radius: 18px;
            background: white;
            color: var(--ink);
            box-shadow: 0 30px 100px rgba(0, 0, 0, .3);
        }

        .report-modal::backdrop {
            background: rgba(18, 10, 20, .7);
            backdrop-filter: blur(5px);
        }

        .modal-head {
            background: var(--wine-dark);
            color: white;
            padding: 24px;
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 15px;
        }

        .modal-head h3 {
            font-family: Georgia, serif;
            font-size: 24px;
            font-weight: 400;
        }

        .modal-head p {
            color: var(--gold-light);
            font-size: 13px;
            margin-top: 5px;
        }

        .modal-close {
            border: none;
            background: transparent;
            color: white;
            font-size: 27px;
            line-height: 1;
        }

        .modal-body {
            padding: 25px;
        }

        .form-field {
            display: grid;
            gap: 7px;
            margin-bottom: 17px;
        }

        .form-field label {
            font-size: 13px;
            font-weight: 600;
        }

        .form-field input,
        .form-field select {
            width: 100%;
            min-width: 0;
            height: 46px;
            border: 1px solid #ddd6d0;
            border-radius: 8px;
            background: #fffdfa;
            padding: 10px 12px;
            color: var(--ink);
            font-size: 14px;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 13px;
        }

        .demo-note {
            background: #faf4e7;
            color: #80653b;
            border: 1px solid #ebdcbf;
            border-radius: 8px;
            padding: 12px;
            font-size: 12px;
            margin-bottom: 18px;
        }

        .modal-body .btn {
            width: 100%;
        }

        #formMessage {
            margin-top: 15px;
            color: var(--wine);
            font-size: 13px;
        }

        /* ===================================
           SCROLL ANIMATION
        =================================== */

        .reveal {
            opacity: 1;
            transform: none;
        }

        .motion-ready .reveal {
            opacity: 0;
            transform: translateY(28px);
            transition: opacity .7s ease,
                transform .7s ease;
        }

        .motion-ready .reveal.visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* ===================================
           RESPONSIVE DESIGN
        =================================== */

        @media (max-width: 1050px) {
            .nav {
                gap: 17px;
            }

            .nav a {
                font-size: 13px;
            }

            .hero-inner {
                min-height: 560px;
            }

            .report-grid {
                gap: 17px;
            }

            .report-content {
                padding: 20px;
            }

            .report-bottom {
                flex-wrap: wrap;
            }

            .steps-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 850px) {
            .menu-toggle {
                display: grid;
                place-items: center;
            }

            .nav {
                display: none;
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                background: #fffdf9;
                border-bottom: 1px solid var(--border);
                padding: 20px 5%;
                box-shadow: var(--shadow);
            }

            .nav.open {
                display: flex;
                flex-direction: column;
                align-items: stretch;
                gap: 5px;
            }

            .hero-inner {
                grid-template-columns: 1fr;
                padding-block: 55px 20px;
                text-align: center;
                gap: 0;
            }

            .hero-description {
                margin-inline: auto;
            }

            .hero-buttons,
            .hero-notes {
                justify-content: center;
            }

            .hero-art {
                width: min(100%, 540px);
                margin: auto;
            }

            .features {
                grid-template-columns: repeat(2, 1fr);
            }

            .feature {
                justify-content: flex-start;
                border-bottom: 1px solid var(--border);
            }

            .feature:nth-child(2) {
                border-right: 0;
            }

            .report-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .zodiac-grid {
                grid-template-columns: repeat(4, 1fr);
            }

            .cosmic-banner {
                flex-direction: column;
                align-items: flex-start;
                padding: 40px;
            }

            .footer-grid {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 560px) {
            .section {
                padding: 55px 0;
            }

            .announcement {
                font-size: 10px;
            }

            .header-inner {
                min-height: 68px;
                gap: 8px;
            }

            .brand-logo {
                width: 40px;
                height: 40px;
            }

            .brand {
                gap: 8px;
            }

            .brand-name {
                font-size: 17px;
            }

            .brand-subtitle {
                font-size: 8px;
                letter-spacing: .7px;
            }

            .header-actions .btn {
                display: none;
            }

            .hero h1 {
                font-size: 42px;
            }

            .hero-description {
                font-size: 15px;
            }

            .hero-buttons .btn {
                width: 100%;
            }

            .hero-notes {
                gap: 10px;
                font-size: 11px;
            }

            .hero-art {
                margin-top: 10px;
            }

            .feature {
                padding: 18px 10px;
                gap: 9px;
            }

            .feature strong {
                font-size: 12px;
            }

            .feature small {
                font-size: 10px;
            }

            .feature-icon {
                font-size: 22px;
            }

            .report-grid {
                grid-template-columns: 1fr;
            }

            .report-art {
                min-height: 200px;
            }

            .report-bottom {
                flex-wrap: nowrap;
            }

            .filters {
                gap: 7px;
            }

            .filter-btn {
                padding: 8px 12px;
                font-size: 12px;
            }

            .zodiac-grid {
                grid-template-columns: repeat(3, 1fr);
                gap: 9px;
            }

            .zodiac-card {
                padding: 17px 5px;
            }

            .zodiac-icon {
                width: 48px;
                height: 48px;
                font-size: 25px;
            }

            .zodiac-card strong {
                font-size: 12px;
            }

            .zodiac-card small {
                font-size: 10px;
            }

            .steps-grid {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .cosmic-banner {
                padding: 28px;
            }

            .footer-grid {
                grid-template-columns: 1fr;
                gap: 25px;
            }

            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }
        }

        @media (prefers-reduced-motion: reduce) {

            *,
            *::before,
            *::after {
                animation: none !important;
                transition: none !important;
                scroll-behavior: auto !important;
            }

            .motion-ready .reveal {
                opacity: 1;
                transform: none;
            }
        }
    </style>
</head>

<body>

    <!-- ANNOUNCEMENT -->

    <div class="announcement">
        ✦ Traditional Vedic Astrology · Your Personal Cosmic Journey ✦
    </div>

    <!-- HEADER -->

    <header class="header">

        <div class="container header-inner">

            <a href="#" class="brand">

                <img
                    class="brand-logo"
                    src="https://yt3.googleusercontent.com/Xa0A-hbNcwuNrHHHI28WrLqCCtPn5FAYONpGBn0ABNa4OG83kW0Y7SiuWYgnAkx9-MMqI0gAVA=s160-c-k-c0x00ffffff-no-rj"
                    alt="AARADHANAI Logo">

                <div>
                    <span class="brand-name">AARADHANAI</span>
                    <span class="brand-subtitle">
                        VEDIC ASTROLOGY · ஆராதனை
                    </span>
                </div>

            </a>

            <nav class="nav" id="mainNav" aria-label="Main navigation">

                <a href="#">Home</a>
                <a href="#reports">Astrology Reports</a>
                <a href="#zodiac">Zodiac Signs</a>
                <a href="#how-it-works">How It Works</a>
                <a href="#faq">FAQ</a>

            </nav>

            <div class="header-actions">

                <a href="#reports" class="btn btn-primary">
                    Explore Reports →
                </a>

                <button
                    class="menu-toggle"
                    id="menuToggle"
                    type="button"
                    aria-label="Toggle navigation"
                    aria-controls="mainNav"
                    aria-expanded="false">
                    ☰
                </button>

            </div>

        </div>

    </header>

    <main>

        <!-- REALISTIC 3D HERO -->

        <section class="hero">

            <div class="shooting-star"></div>
            <div class="shooting-star"></div>
            <div class="shooting-star"></div>

            <div class="container hero-inner">

                <div class="hero-content">

                    <span class="eyebrow">
                        Ancient Wisdom · Modern Experience
                    </span>

                    <h1>
                        Discover the<br>
                        secrets of your<br>
                        <span>cosmic journey.</span>
                    </h1>

                    <p class="hero-description">
                        Explore traditional Vedic astrology,
                        understand your birth chart and discover
                        personal insights into relationships,
                        career and life's important moments.
                    </p>

                    <div class="hero-buttons">

                        <a href="#reports" class="btn btn-gold">
                            Explore My Horoscope →
                        </a>

                        <a href="#how-it-works" class="btn btn-outline">
                            How It Works
                        </a>

                    </div>

                    <div class="hero-notes">
                        <span>Personalised Reports</span>
                        <span>Multiple Language Options</span>
                        <span>Traditional Astrology</span>
                    </div>

                </div>

                <div class="hero-art" aria-hidden="true">

                    <div class="cosmic-glow"></div>

                    <div class="fallback-wheel" id="fallbackWheel">

                        <div class="fallback-symbols"
                            id="fallbackSymbols">
                        </div>

                        <div class="fallback-earth"></div>

                    </div>

                    <div id="cosmicScene"></div>

                    <div class="cosmic-caption">
                        THE CELESTIAL UNIVERSE
                    </div>

                </div>

            </div>

        </section>

        <!-- FEATURE STRIP -->

        <section class="feature-strip">

            <div class="container features">

                <div class="feature">
                    <span class="feature-icon">☉</span>
                    <div>
                        <strong>Birth Chart Based</strong>
                        <small>Personal astrology</small>
                    </div>
                </div>

                <div class="feature">
                    <span class="feature-icon">✧</span>
                    <div>
                        <strong>Vedic Wisdom</strong>
                        <small>Traditional interpretations</small>
                    </div>
                </div>

                <div class="feature">
                    <span class="feature-icon">◎</span>
                    <div>
                        <strong>Multiple Languages</strong>
                        <small>Choose your preference</small>
                    </div>
                </div>

                <div class="feature">
                    <span class="feature-icon">☽</span>
                    <div>
                        <strong>Life Insights</strong>
                        <small>Explore your horoscope</small>
                    </div>
                </div>

            </div>

        </section>

        <!-- ASTROLOGY REPORTS -->

        <section class="section" id="reports">

            <div class="container">

                <div class="section-heading reveal">

                    <span class="eyebrow">
                        Your Personal Astrology
                    </span>

                    <h2>Discover our astrology reports</h2>

                    <p>
                        Explore a collection of traditional astrology
                        reports designed around different areas of life.
                    </p>

                </div>

                <div class="filters">

                    <button type="button"
                        class="filter-btn active"
                        data-filter="all"
                        aria-pressed="true">
                        All Reports
                    </button>

                    <button type="button"
                        class="filter-btn"
                        data-filter="horoscope"
                        aria-pressed="false">
                        Horoscope
                    </button>

                    <button type="button"
                        class="filter-btn"
                        data-filter="marriage"
                        aria-pressed="false">
                        Marriage
                    </button>

                    <button type="button"
                        class="filter-btn"
                        data-filter="career"
                        aria-pressed="false">
                        Career
                    </button>

                    <button type="button"
                        class="filter-btn"
                        data-filter="dosha"
                        aria-pressed="false">
                        Doshas
                    </button>

                </div>

                <div class="report-grid" id="reportGrid"></div>

            </div>

        </section>

        <!-- 12 RASI -->

        <section class="section zodiac-section" id="zodiac">

            <div class="container">

                <div class="section-heading reveal">

                    <span class="eyebrow">
                        The Twelve Zodiac Signs
                    </span>

                    <h2>Explore the world of Rasi</h2>

                    <p>
                        The twelve zodiac signs in traditional astrology.
                    </p>

                </div>

                <div class="zodiac-grid" id="zodiacGrid"></div>

            </div>

        </section>

        <!-- HOW IT WORKS -->

        <section class="section" id="how-it-works">

            <div class="container">

                <div class="section-heading reveal">

                    <span class="eyebrow">
                        Simple & Convenient
                    </span>

                    <h2>Your astrology journey</h2>

                    <p>
                        A simple preview of the planned report process.
                    </p>

                </div>

                <div class="steps-grid">

                    <article class="step-card reveal">

                        <div class="step-number">01</div>

                        <h3>Choose a Report</h3>

                        <p>
                            Select the astrology topic that you
                            would like to explore.
                        </p>

                    </article>

                    <article class="step-card reveal">

                        <div class="step-number">02</div>

                        <h3>Enter Birth Details</h3>

                        <p>
                            Provide your name, date, time
                            and place of birth.
                        </p>

                    </article>

                    <article class="step-card reveal">

                        <div class="step-number">03</div>

                        <h3>Select Your Language</h3>

                        <p>
                            Choose the preferred language
                            for your personal report.
                        </p>

                    </article>

                    <article class="step-card reveal">

                        <div class="step-number">04</div>

                        <h3>Explore Your Report</h3>

                        <p>
                            Review your traditional astrological
                            interpretations once the service is connected.
                        </p>

                    </article>

                </div>

            </div>

        </section>

        <!-- CTA BANNER -->

        <section class="container">

            <div class="cosmic-banner reveal">

                <div>

                    <span class="eyebrow">
                        Begin Your Journey
                    </span>

                    <h2>
                        Every birth chart tells
                        a different story.
                    </h2>

                    <p>
                        Discover traditional insights
                        inspired by your birth details.
                    </p>

                </div>

                <a href="#reports" class="btn btn-gold">
                    Find My Report →
                </a>

            </div>

        </section>

        <!-- FAQ -->

        <section class="section" id="faq">

            <div class="container">

                <div class="section-heading reveal">

                    <span class="eyebrow">
                        Frequently Asked Questions
                    </span>

                    <h2>How can we help you?</h2>

                </div>

                <div class="faq-list">

                    <details class="faq-item">

                        <summary>
                            What details are required for a horoscope?
                        </summary>

                        <p>
                            Typically, your name, date of birth,
                            time of birth and place of birth are required.
                            Requirements vary depending on the report.
                        </p>

                    </details>

                    <details class="faq-item">

                        <summary>
                            Can I select Tamil or English?
                        </summary>

                        <p>
                            The demo form includes Tamil, English
                            and other language options. Actual report
                            generation requires backend integration.
                        </p>

                    </details>

                    <details class="faq-item">

                        <summary>
                            What if I do not know my exact birth time?
                        </summary>

                        <p>
                            Some traditional astrology interpretations
                            depend on an accurate birth time. Approximate
                            times may change those interpretations.
                        </p>

                    </details>

                    <details class="faq-item">

                        <summary>
                            Are these guaranteed predictions?
                        </summary>

                        <p>
                            Astrology is a traditional belief system.
                            Reports are intended for personal reflection
                            and general guidance, not guaranteed outcomes.
                        </p>

                    </details>

                    <details class="faq-item">

                        <summary>
                            Can I purchase a report from this demo?
                        </summary>

                        <p>
                            Not yet. This is a frontend design preview.
                            Payment and report generation services
                            will be connected separately.
                        </p>

                    </details>

                </div>

            </div>

        </section>

    </main>

    <!-- FOOTER -->

    <footer class="footer">

        <div class="container footer-grid">

            <div>

                <span class="brand-name">AARADHANAI</span>

                <p>
                    A modern experience inspired by traditional
                    Vedic astrology and spiritual wisdom.
                </p>

            </div>

            <div>

                <h3>Astrology Services</h3>

                <div class="footer-links">
                    <a href="#reports">Horoscope Reports</a>
                    <a href="#reports">Marriage Astrology</a>
                    <a href="#reports">Career Astrology</a>
                    <a href="#zodiac">Zodiac Signs</a>
                </div>

            </div>

            <div>

                <h3>Quick Links</h3>

                <div class="footer-links">
                    <a href="#">Home</a>
                    <a href="#how-it-works">How It Works</a>
                    <a href="#faq">Frequently Asked Questions</a>
                </div>

            </div>

        </div>

        <div class="footer-bottom">

            <div class="container">

                © <span id="year"></span> AARADHANAI.
                All rights reserved.

                <p style="max-width:none;margin:8px 0 0">
                    Astrology content is for general guidance
                    and personal reflection.
                </p>

            </div>

        </div>

    </footer>

    <!-- SAMPLE REPORT FORM -->

    <dialog class="report-modal" id="reportModal">

        <div class="modal-head">

            <div>

                <h3 id="selectedReport">Astrology Report</h3>

                <p id="selectedPrice"></p>

            </div>

            <button type="button"
                class="modal-close"
                id="closeModal"
                aria-label="Close report form">
                ×
            </button>

        </div>

        <form class="modal-body" id="reportForm">

            <div class="demo-note">
                Design preview only. Your information is not
                submitted or stored by this form.
            </div>

            <div class="form-field">

                <label for="customerName">Full Name</label>

                <input type="text"
                    id="customerName"
                    placeholder="Enter your name"
                    maxlength="120"
                    required>

            </div>

            <div class="form-row">

                <div class="form-field">

                    <label for="birthDate">Date of Birth</label>

                    <input type="date"
                        id="birthDate"
                        required>

                </div>

                <div class="form-field">

                    <label for="birthTime">Time of Birth</label>

                    <input type="time"
                        id="birthTime"
                        required>

                </div>

            </div>

            <div class="form-field">

                <label for="birthPlace">Place of Birth</label>

                <input type="text"
                    id="birthPlace"
                    placeholder="Enter city or town"
                    maxlength="150"
                    required>

            </div>

            <div class="form-field">

                <label for="language">Report Language</label>

                <select id="language" required>
                    <option value="ta">தமிழ் — Tamil</option>
                    <option value="en">English</option>
                    <option value="te">తెలుగు — Telugu</option>
                    <option value="ml">മലയാളം — Malayalam</option>
                    <option value="kn">ಕನ್ನಡ — Kannada</option>
                    <option value="hi">हिन्दी — Hindi</option>
                </select>

            </div>

            <button type="submit" class="btn btn-primary">
                Continue →
            </button>

            <p id="formMessage" role="status"></p>

        </form>

    </dialog>

    <!-- ===================================
         FRONTEND JAVASCRIPT
    =================================== -->

    <script>
        (() => {
            "use strict";

            const reports = [{
                    title: "Complete Life Horoscope",
                    category: "horoscope",
                    description: "Explore your birth chart, personality, life journey and traditional planetary interpretations.",
                    price: 199,
                    symbol: "☉",
                    tag: "Life Horoscope",
                    background: "#321525",
                    glow: "#815142"
                },
                {
                    title: "Marriage & Compatibility",
                    category: "marriage",
                    description: "Discover traditional horoscope matching, marriage compatibility and relationship interpretations.",
                    price: 149,
                    symbol: "♡",
                    tag: "Relationships",
                    background: "#3b162b",
                    glow: "#8d435e"
                },
                {
                    title: "Career & Education",
                    category: "career",
                    description: "Explore astrological perspectives on your professional journey, education and personal strengths.",
                    price: 149,
                    symbol: "✦",
                    tag: "Career",
                    background: "#122a2b",
                    glow: "#426b62"
                },
                {
                    title: "Next 10 Years Prediction",
                    category: "horoscope",
                    description: "Explore traditional yearly interpretations and important planetary periods in your life.",
                    price: 249,
                    symbol: "☽",
                    tag: "Future Insights",
                    background: "#151c3d",
                    glow: "#4b507d"
                },
                {
                    title: "Elarai Sani Prediction",
                    category: "dosha",
                    description: "Understand traditional Saturn transit interpretations and the concept of Sade Sati.",
                    price: 149,
                    symbol: "♄",
                    tag: "Saturn Transit",
                    background: "#20202e",
                    glow: "#6c604e"
                },
                {
                    title: "Yogas, Doshas & Remedies",
                    category: "dosha",
                    description: "Explore traditional planetary combinations, doshas and spiritual remedy interpretations.",
                    price: 199,
                    symbol: "ॐ",
                    tag: "Vedic Astrology",
                    background: "#362118",
                    glow: "#966237"
                }
            ];

            const zodiac = [
                ["♈", "Aries", "மேஷம்"],
                ["♉", "Taurus", "ரிஷபம்"],
                ["♊", "Gemini", "மிதுனம்"],
                ["♋", "Cancer", "கடகம்"],
                ["♌", "Leo", "சிம்மம்"],
                ["♍", "Virgo", "கன்னி"],
                ["♎", "Libra", "துலாம்"],
                ["♏", "Scorpio", "விருச்சிகம்"],
                ["♐", "Sagittarius", "தனுசு"],
                ["♑", "Capricorn", "மகரம்"],
                ["♒", "Aquarius", "கும்பம்"],
                ["♓", "Pisces", "மீனம்"]
            ];

            const grid = document.getElementById("reportGrid");

            // Static sample data only.

            reports.forEach((report, index) => {

                const card = document.createElement("article");

                card.className = "report-card reveal";

                card.dataset.category = report.category;

                card.style.setProperty(
                    "--art-bg",
                    report.background
                );

                card.style.setProperty(
                    "--art-glow",
                    report.glow
                );

                card.innerHTML = `
                    <div class="report-art">
                        <span class="report-tag">
                            ${report.tag}
                        </span>

                        <div class="art-ring"></div>

                        <span class="art-symbol"
                            aria-hidden="true">
                            ${report.symbol}
                        </span>
                    </div>

                    <div class="report-content">

                        <h3>${report.title}</h3>

                        <p>${report.description}</p>

                        <div class="report-details">
                            <span>Personal Report</span>
                            <span>Birth Chart Based</span>
                        </div>

                        <div class="report-bottom">

                            <div>
                                <span class="price-label">
                                    Sample price
                                </span>

                                <span class="price">
                                    ₹${report.price}
                                </span>
                            </div>

                            <button type="button"
                                class="btn btn-primary"
                                data-report="${index}">
                                View Report →
                            </button>

                        </div>

                    </div>
                `;

                grid.appendChild(card);

            });

            // Zodiac cards

            const zodiacGrid =
                document.getElementById("zodiacGrid");

            zodiac.forEach(([symbol, name, tamil]) => {

                const item = document.createElement("article");

                item.className = "zodiac-card reveal";

                item.innerHTML = `
                    <div class="zodiac-icon">${symbol}</div>
                    <strong>${name}</strong>
                    <small>${tamil}</small>
                `;

                zodiacGrid.appendChild(item);

            });

            // Fallback zodiac wheel

            const fallbackSymbols =
                document.getElementById("fallbackSymbols");

            zodiac.forEach(([symbol], index) => {

                const span = document.createElement("span");

                const angle = index * Math.PI / 6;

                span.textContent = symbol;

                span.style.left =
                    `${50 + Math.cos(angle) * 43}%`;

                span.style.top =
                    `${50 + Math.sin(angle) * 43}%`;

                fallbackSymbols.appendChild(span);

            });

            // Mobile navigation

            const menuToggle =
                document.getElementById("menuToggle");

            const nav = document.getElementById("mainNav");

            function closeMenu() {
                nav.classList.remove("open");
                menuToggle.setAttribute("aria-expanded", "false");
                menuToggle.textContent = "☰";
            }

            menuToggle.addEventListener("click", () => {

                const open = nav.classList.toggle("open");

                menuToggle.setAttribute(
                    "aria-expanded",
                    String(open)
                );

                menuToggle.textContent = open ? "×" : "☰";

            });

            nav.querySelectorAll("a").forEach(link => {
                link.addEventListener("click", closeMenu);
            });

            document.addEventListener("keydown", event => {
                if (event.key === "Escape") closeMenu();
            });

            // Report category filters

            const filterButtons =
                document.querySelectorAll(".filter-btn");

            filterButtons.forEach(button => {

                button.addEventListener("click", () => {

                    filterButtons.forEach(item => {
                        item.classList.remove("active");
                        item.setAttribute("aria-pressed", "false");
                    });

                    button.classList.add("active");

                    button.setAttribute("aria-pressed", "true");

                    const category = button.dataset.filter;

                    document.querySelectorAll(".report-card")
                        .forEach(card => {

                            card.hidden = !(
                                category === "all" ||
                                card.dataset.category === category
                            );

                        });

                });

            });

            // Report selection popup

            const modal =
                document.getElementById("reportModal");

            const form =
                document.getElementById("reportForm");

            const message =
                document.getElementById("formMessage");

            grid.addEventListener("click", event => {

                const button =
                    event.target.closest("[data-report]");

                if (!button) return;

                const report = reports[Number(button.dataset.report)];

                if (!report) return;

                form.reset();

                message.textContent = "";

                document.getElementById("selectedReport")
                    .textContent = report.title;

                document.getElementById("selectedPrice")
                    .textContent = `Sample price: ₹${report.price}`;

                modal.showModal();

            });

            document.getElementById("closeModal")
                .addEventListener("click", () => modal.close());

            modal.addEventListener("click", event => {

                if (event.target === modal) {

                    const rect = modal.getBoundingClientRect();

                    if (
                        event.clientX < rect.left ||
                        event.clientX > rect.right ||
                        event.clientY < rect.top ||
                        event.clientY > rect.bottom
                    ) {
                        modal.close();
                    }

                }

            });

            modal.addEventListener("close", () => {
                form.reset();
                message.textContent = "";
            });

            form.addEventListener("submit", event => {

                event.preventDefault();

                message.textContent =
                    "Demo completed. Backend report generation and payment will be connected later.";

            });

            const today = new Date();

            document.getElementById("birthDate").max =
                `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, "0")}-${String(today.getDate()).padStart(2, "0")}`;

            document.getElementById("year")
                .textContent = today.getFullYear();

            // Scroll reveal animation

            const reducedMotion = window.matchMedia(
                "(prefers-reduced-motion: reduce)"
            ).matches;

            if (!reducedMotion && "IntersectionObserver" in window) {

                document.body.classList.add("motion-ready");

                const observer = new IntersectionObserver(
                    entries => {

                        entries.forEach(entry => {

                            if (entry.isIntersecting) {

                                entry.target.classList.add("visible");

                                observer.unobserve(entry.target);

                            }

                        });

                    }, {
                        threshold: 0.08
                    }
                );

                document.querySelectorAll(".reveal")
                    .forEach(element => observer.observe(element));

            }

            // Interactive 3D card hover

            if (
                !reducedMotion &&
                window.matchMedia("(hover: hover) and (pointer: fine)").matches
            ) {

                document.querySelectorAll(".report-card")
                    .forEach(card => {

                        card.addEventListener("pointermove", event => {

                            const rect =
                                card.getBoundingClientRect();

                            const x =
                                (event.clientX - rect.left) / rect.width;

                            const y =
                                (event.clientY - rect.top) / rect.height;

                            const rx = (0.5 - y) * 9;

                            const ry = (x - 0.5) * 9;

                            card.style.transform =
                                `perspective(1000px) translateY(-5px) rotateX(${rx}deg) rotateY(${ry}deg)`;

                        });

                        card.addEventListener("pointerleave", () => {

                            card.style.transform = "";

                        });

                    });

            }

        })();
    </script>

    <!-- ===================================
         THREE.JS REAL 3D ASTROLOGY ENGINE
    =================================== -->

    <script type="module">
        async function initCosmicScene() {

            const host =
                document.getElementById("cosmicScene");

            const fallback =
                document.getElementById("fallbackWheel");

            const reducedMotion = window.matchMedia(
                "(prefers-reduced-motion: reduce)"
            ).matches;

            if (reducedMotion) return;

            let THREE;

            try {

                THREE = await import(
                    "https://cdn.jsdelivr.net/npm/three@0.160.0/build/three.module.js"
                );

            } catch (error) {

                console.warn("3D library unavailable.", error);

                return;

            }

            let renderer;

            try {

                renderer = new THREE.WebGLRenderer({
                    alpha: true,
                    antialias: true,
                    powerPreference: "low-power"
                });

            } catch (error) {

                console.warn("WebGL unavailable.", error);

                return;

            }

            const mobile = window.innerWidth < 768;

            renderer.setPixelRatio(
                Math.min(window.devicePixelRatio || 1, mobile ? 1.5 : 2)
            );

            renderer.setClearColor(0x000000, 0);

            renderer.outputColorSpace = THREE.SRGBColorSpace;

            renderer.toneMapping = THREE.ACESFilmicToneMapping;

            renderer.toneMappingExposure = 1.2;

            host.appendChild(renderer.domElement);

            const scene = new THREE.Scene();

            const camera = new THREE.PerspectiveCamera(
                42,
                1,
                0.1,
                100
            );

            camera.position.set(0, 0, 13.5);

            // LIGHTING

            const ambient = new THREE.AmbientLight(
                0x9aa8ce,
                0.85
            );

            scene.add(ambient);

            const sunLight = new THREE.DirectionalLight(
                0xffe1b1,
                3.2
            );

            sunLight.position.set(-5, 4, 6);

            scene.add(sunLight);

            const rimLight = new THREE.DirectionalLight(
                0x648eff,
                1.8
            );

            rimLight.position.set(4, -2, -4);

            scene.add(rimLight);

            const universe = new THREE.Group();

            scene.add(universe);

            // TEXTURES

            const textureLoader = new THREE.TextureLoader();

            textureLoader.setCrossOrigin("anonymous");

            const textureBase =
                "https://threejs.org/examples/textures/planets/";

            function loadTexture(file, material, property = "map") {

                textureLoader.load(

                    textureBase + file,

                    texture => {

                        if (property === "map") {
                            texture.colorSpace = THREE.SRGBColorSpace;
                        }

                        material[property] = texture;

                        material.needsUpdate = true;

                    },

                    undefined,

                    () => {
                        // Keep procedural fallback material.
                    }

                );

            }

            // PROCEDURAL PLANET TEXTURES
            // Used even if remote textures fail.

            function makePlanetTexture(type) {

                const canvas = document.createElement("canvas");

                canvas.width = 1024;
                canvas.height = 512;

                const ctx = canvas.getContext("2d");

                const width = canvas.width;
                const height = canvas.height;

                const palettes = {
                    earth: ["#143b69", "#397f9d", "#496b43"],
                    moon: ["#77777c", "#b4b0a7", "#55565c"],
                    jupiter: ["#a78363", "#e2c4a1", "#8c5d45"],
                    saturn: ["#b99d70", "#e6d0a0", "#8e7655"],
                    mars: ["#a95032", "#d88c58", "#663222"]
                };

                const palette = palettes[type] || palettes.moon;

                ctx.fillStyle = palette[0];

                ctx.fillRect(0, 0, width, height);

                if (type === "jupiter" || type === "saturn") {

                    for (let i = 0; i < 180; i++) {

                        ctx.globalAlpha = Math.random() * 0.45 + 0.1;

                        ctx.fillStyle =
                            palette[i % palette.length];

                        ctx.fillRect(
                            0,
                            Math.random() * height,
                            width,
                            Math.random() * 22 + 2
                        );

                    }

                } else {

                    for (let i = 0; i < 1500; i++) {

                        ctx.globalAlpha = Math.random() * 0.5;

                        ctx.fillStyle =
                            palette[i % palette.length];

                        ctx.beginPath();

                        ctx.ellipse(
                            Math.random() * width,
                            Math.random() * height,
                            Math.random() * 45 + 2,
                            Math.random() * 20 + 2,
                            Math.random() * Math.PI,
                            0,
                            Math.PI * 2
                        );

                        ctx.fill();

                    }

                }

                ctx.globalAlpha = 1;

                const texture = new THREE.CanvasTexture(canvas);

                texture.colorSpace = THREE.SRGBColorSpace;

                return texture;

            }

            // CENTRAL EARTH

            const earthMaterial =
                new THREE.MeshStandardMaterial({

                    map: makePlanetTexture("earth"),

                    roughness: 0.88,

                    metalness: 0.02

                });

            loadTexture(
                "earth_atmos_2048.jpg",
                earthMaterial
            );

            loadTexture(
                "earth_normal_2048.jpg",
                earthMaterial,
                "normalMap"
            );

            const earth = new THREE.Mesh(

                new THREE.SphereGeometry(
                    1.42,
                    mobile ? 48 : 64,
                    mobile ? 48 : 64
                ),

                earthMaterial

            );

            earth.rotation.z = 0.23;

            universe.add(earth);

            // EARTH ATMOSPHERE

            const atmosphere = new THREE.Mesh(

                new THREE.SphereGeometry(1.49, 48, 48),

                new THREE.ShaderMaterial({

                    uniforms: {
                        glowColor: {
                            value: new THREE.Color(0x76b8ff)
                        }
                    },

                    vertexShader: `
                        varying vec3 vNormal;
                        varying vec3 vView;

                        void main() {

                            vec4 mvPosition =
                                modelViewMatrix *
                                vec4(position, 1.0);

                            vNormal = normalize(
                                normalMatrix * normal
                            );

                            vView = normalize(-mvPosition.xyz);

                            gl_Position =
                                projectionMatrix * mvPosition;
                        }
                    `,

                    fragmentShader: `
                        uniform vec3 glowColor;

                        varying vec3 vNormal;
                        varying vec3 vView;

                        void main() {

                            float edge = pow(
                                1.0 - max(
                                    dot(
                                        normalize(vNormal),
                                        normalize(vView)
                                    ),
                                    0.0
                                ),
                                3.0
                            );

                            gl_FragColor = vec4(
                                glowColor,
                                edge * 0.65
                            );
                        }
                    `,

                    transparent: true,

                    blending: THREE.AdditiveBlending,

                    depthWrite: false

                })

            );

            universe.add(atmosphere);

            // GOLDEN ZODIAC WHEEL

            const zodiacWheel = new THREE.Group();

            zodiacWheel.position.z = -0.55;

            universe.add(zodiacWheel);

            const goldMaterial = new THREE.MeshStandardMaterial({

                color: 0xd6ad64,

                metalness: 0.65,

                roughness: 0.38,

                emissive: 0x5b3914,

                emissiveIntensity: 0.22

            });

            function createRing(radius, thickness) {

                return new THREE.Mesh(

                    new THREE.TorusGeometry(
                        radius,
                        thickness,
                        8,
                        180
                    ),

                    goldMaterial

                );

            }

            zodiacWheel.add(createRing(3.05, 0.022));

            zodiacWheel.add(createRing(2.91, 0.009));

            zodiacWheel.add(createRing(2.43, 0.016));

            zodiacWheel.add(createRing(2.29, 0.009));

            zodiacWheel.add(createRing(3.22, 0.006));

            // Zodiac wheel divisions

            const lineMaterial = new THREE.LineBasicMaterial({

                color: 0xd6ad64,

                transparent: true,

                opacity: 0.7

            });

            for (let i = 0; i < 12; i++) {

                const angle = i * Math.PI / 6;

                const points = [

                    new THREE.Vector3(
                        Math.cos(angle) * 2.43,
                        Math.sin(angle) * 2.43,
                        0
                    ),

                    new THREE.Vector3(
                        Math.cos(angle) * 3.05,
                        Math.sin(angle) * 3.05,
                        0
                    )

                ];

                zodiacWheel.add(

                    new THREE.Line(

                        new THREE.BufferGeometry()
                        .setFromPoints(points),

                        lineMaterial

                    )

                );

            }

            // Zodiac degree marks

            for (let i = 0; i < 120; i++) {

                const angle = i * Math.PI * 2 / 120;

                const inner = i % 10 === 0 ? 3.07 : 3.13;

                const points = [

                    new THREE.Vector3(
                        Math.cos(angle) * inner,
                        Math.sin(angle) * inner,
                        0
                    ),

                    new THREE.Vector3(
                        Math.cos(angle) * 3.2,
                        Math.sin(angle) * 3.2,
                        0
                    )

                ];

                zodiacWheel.add(

                    new THREE.Line(

                        new THREE.BufferGeometry()
                        .setFromPoints(points),

                        lineMaterial

                    )

                );

            }

            // 12 Zodiac symbol textures

            const zodiacSymbols = [
                "♈", "♉", "♊", "♋",
                "♌", "♍", "♎", "♏",
                "♐", "♑", "♒", "♓"
            ];

            const zodiacLabels = [
                "ARIES", "TAURUS", "GEMINI", "CANCER",
                "LEO", "VIRGO", "LIBRA", "SCORPIO",
                "SAGITTARIUS", "CAPRICORN",
                "AQUARIUS", "PISCES"
            ];

            function createSymbol(symbol, label) {

                const canvas = document.createElement("canvas");

                canvas.width = 256;

                canvas.height = 256;

                const ctx = canvas.getContext("2d");

                ctx.textAlign = "center";

                ctx.textBaseline = "middle";

                ctx.shadowColor = "#d5a354";

                ctx.shadowBlur = 12;

                ctx.fillStyle = "#f5dba0";

                ctx.font = "110px Georgia, serif";

                ctx.fillText(symbol, 128, 105);

                ctx.shadowBlur = 0;

                ctx.font = "bold 19px Arial";

                ctx.fillText(label, 128, 193);

                const texture = new THREE.CanvasTexture(canvas);

                texture.colorSpace = THREE.SRGBColorSpace;

                const material = new THREE.SpriteMaterial({

                    map: texture,

                    transparent: true,

                    depthWrite: false

                });

                const sprite = new THREE.Sprite(material);

                sprite.scale.set(0.64, 0.64, 1);

                return sprite;

            }

            zodiacSymbols.forEach((symbol, index) => {

                const angle =
                    index * Math.PI / 6 + Math.PI / 12;

                const sprite = createSymbol(
                    symbol,
                    zodiacLabels[index]
                );

                sprite.position.set(
                    Math.cos(angle) * 2.68,
                    Math.sin(angle) * 2.68,
                    0.03
                );

                zodiacWheel.add(sprite);

            });

            // PLANETARY ORBIT SYSTEM

            const orbitSystem = new THREE.Group();

            orbitSystem.rotation.x = 0.65;

            orbitSystem.rotation.y = -0.18;

            universe.add(orbitSystem);

            const orbitMaterial =
                new THREE.LineBasicMaterial({

                    color: 0xd6ad64,

                    transparent: true,

                    opacity: 0.23

                });

            function createOrbit(radius) {

                const points = [];

                for (let i = 0; i < 160; i++) {

                    const angle = i / 160 * Math.PI * 2;

                    points.push(

                        new THREE.Vector3(
                            Math.cos(angle) * radius,
                            Math.sin(angle) * radius,
                            0
                        )

                    );

                }

                const line = new THREE.LineLoop(

                    new THREE.BufferGeometry()
                    .setFromPoints(points),

                    orbitMaterial

                );

                orbitSystem.add(line);

            }

            createOrbit(1.94);

            createOrbit(3.47);

            createOrbit(3.83);

            const planets = [];

            function createPlanet(config) {

                const material =
                    new THREE.MeshStandardMaterial({

                        map: makePlanetTexture(config.type),

                        roughness: 0.9

                    });

                if (config.texture) {

                    loadTexture(config.texture, material);

                }

                const group = new THREE.Group();

                const sphere = new THREE.Mesh(

                    new THREE.SphereGeometry(
                        config.size,
                        40,
                        32
                    ),

                    material

                );

                group.add(sphere);

                if (config.rings) {

                    const ringGroup = new THREE.Group();

                    ringGroup.rotation.x = 0.85;

                    ringGroup.rotation.y = 0.25;

                    for (let i = 0; i < 18; i++) {

                        const inner =
                            config.size * 1.25 + i * 0.018;

                        const ring = new THREE.Mesh(

                            new THREE.RingGeometry(
                                inner,
                                inner + 0.012,
                                100
                            ),

                            new THREE.MeshBasicMaterial({

                                color: i % 3 === 0 ?
                                    0x9b815c :
                                    0xe4cfa2,

                                side: THREE.DoubleSide,

                                transparent: true,

                                opacity: 0.65

                            })

                        );

                        ringGroup.add(ring);

                    }

                    group.add(ringGroup);

                }

                orbitSystem.add(group);

                planets.push({

                    group,

                    sphere,

                    radius: config.orbit,

                    speed: config.speed,

                    phase: config.phase

                });

            }

            // Moon

            createPlanet({

                type: "moon",

                texture: "moon_1024.jpg",

                size: 0.25,

                orbit: 1.94,

                speed: 0.25,

                phase: 0.5

            });

            // Mars

            createPlanet({

                type: "mars",

                size: 0.24,

                orbit: 3.47,

                speed: 0.095,

                phase: 2.8

            });

            // Jupiter

            createPlanet({

                type: "jupiter",

                size: 0.45,

                orbit: 3.83,

                speed: 0.065,

                phase: 4.3

            });

            // Saturn with physical ring geometry

            createPlanet({

                type: "saturn",

                size: 0.39,

                orbit: 3.47,

                speed: 0.075,

                phase: 0.9,

                rings: true

            });

            // 3D STAR FIELD

            const starCount = mobile ? 650 : 1500;

            const starPositions =
                new Float32Array(starCount * 3);

            const starColors =
                new Float32Array(starCount * 3);

            for (let i = 0; i < starCount; i++) {

                starPositions[i * 3] =
                    (Math.random() - 0.5) * 20;

                starPositions[i * 3 + 1] =
                    (Math.random() - 0.5) * 20;

                starPositions[i * 3 + 2] = -Math.random() * 12 - 1;

                const color = new THREE.Color(

                    Math.random() > 0.6 ?
                    0xf5dca5 :
                    0xb7d3ff

                );

                starColors[i * 3] = color.r;

                starColors[i * 3 + 1] = color.g;

                starColors[i * 3 + 2] = color.b;

            }

            const starGeometry = new THREE.BufferGeometry();

            starGeometry.setAttribute(

                "position",

                new THREE.BufferAttribute(starPositions, 3)

            );

            starGeometry.setAttribute(

                "color",

                new THREE.BufferAttribute(starColors, 3)

            );

            const starMaterial = new THREE.PointsMaterial({

                size: 0.025,

                vertexColors: true,

                transparent: true,

                opacity: 0.75,

                depthWrite: false

            });

            const stars = new THREE.Points(
                starGeometry,
                starMaterial
            );

            scene.add(stars);

            // GLOWING COSMIC DUST

            const dustCount = mobile ? 100 : 250;

            const dustPositions =
                new Float32Array(dustCount * 3);

            for (let i = 0; i < dustCount; i++) {

                const angle = Math.random() * Math.PI * 2;

                const radius = 2 + Math.random() * 2.5;

                dustPositions[i * 3] =
                    Math.cos(angle) * radius;

                dustPositions[i * 3 + 1] =
                    Math.sin(angle) * radius;

                dustPositions[i * 3 + 2] =
                    (Math.random() - 0.5) * 2;

            }

            const dustGeometry = new THREE.BufferGeometry();

            dustGeometry.setAttribute(

                "position",

                new THREE.BufferAttribute(dustPositions, 3)

            );

            const dust = new THREE.Points(

                dustGeometry,

                new THREE.PointsMaterial({

                    color: 0xf1cc80,

                    size: 0.035,

                    transparent: true,

                    opacity: 0.55,

                    blending: THREE.AdditiveBlending,

                    depthWrite: false

                })

            );

            universe.add(dust);

            // RESPONSIVE WEBGL CANVAS

            function resizeScene() {

                const width = host.clientWidth;

                const height = host.clientHeight;

                if (!width || !height) return;

                renderer.setSize(width, height, false);

                camera.aspect = width / height;

                camera.updateProjectionMatrix();

            }

            resizeScene();

            if ("ResizeObserver" in window) {

                new ResizeObserver(resizeScene).observe(host);

            } else {

                window.addEventListener("resize", resizeScene);

            }

            // MOUSE PARALLAX

            let pointerX = 0;

            let pointerY = 0;

            host.addEventListener("pointermove", event => {

                if (event.pointerType === "touch") return;

                const rect = host.getBoundingClientRect();

                pointerX =
                    ((event.clientX - rect.left) / rect.width - 0.5) * 2;

                pointerY =
                    ((event.clientY - rect.top) / rect.height - 0.5) * 2;

            });

            host.addEventListener("pointerleave", () => {

                pointerX = 0;

                pointerY = 0;

            });

            // PAUSE WHEN HERO IS NOT VISIBLE

            let inView = true;

            let animationFrame = 0;

            let elapsed = 0;

            let previousTime = 0;

            function animate(now) {

                animationFrame = 0;

                if (!inView || document.hidden) {

                    previousTime = 0;

                    return;

                }

                const delta = previousTime

                    ?
                    Math.min((now - previousTime) / 1000, 0.05)

                    :
                    0;

                previousTime = now;

                elapsed += delta;

                // Earth rotation

                earth.rotation.y += delta * 0.14;

                // Slow zodiac wheel rotation

                zodiacWheel.rotation.z = -elapsed * 0.045;

                // Floating universe

                universe.position.y =
                    Math.sin(elapsed * 0.7) * 0.08;

                // Smooth mouse movement

                universe.rotation.y +=
                    (pointerX * 0.16 - universe.rotation.y) * 0.035;

                universe.rotation.x +=
                    (-pointerY * 0.12 - universe.rotation.x) * 0.035;

                // Orbiting planets

                planets.forEach(planet => {

                    const angle =
                        elapsed * planet.speed + planet.phase;

                    planet.group.position.set(

                        Math.cos(angle) * planet.radius,

                        Math.sin(angle) * planet.radius,

                        0

                    );

                    planet.sphere.rotation.y += delta * 0.3;

                });

                // Star and dust animations

                stars.rotation.z = elapsed * 0.006;

                starMaterial.opacity =
                    0.68 + Math.sin(elapsed * 1.2) * 0.12;

                dust.rotation.z = elapsed * 0.065;

                renderer.render(scene, camera);

                animationFrame =
                    requestAnimationFrame(animate);

            }

            function startAnimation() {

                if (!animationFrame && inView && !document.hidden) {

                    previousTime = 0;

                    animationFrame =
                        requestAnimationFrame(animate);

                }

            }

            function stopAnimation() {

                if (animationFrame) {

                    cancelAnimationFrame(animationFrame);

                    animationFrame = 0;

                }

                previousTime = 0;

            }

            if ("IntersectionObserver" in window) {

                const visibilityObserver =
                    new IntersectionObserver(entries => {

                        inView = entries[0].isIntersecting;

                        if (inView) {

                            startAnimation();

                        } else {

                            stopAnimation();

                        }

                    });

                visibilityObserver.observe(host);

            }

            document.addEventListener("visibilitychange", () => {

                if (document.hidden) {

                    stopAnimation();

                } else {

                    startAnimation();

                }

            });

            renderer.domElement.addEventListener(
                "webglcontextlost",
                event => {

                    event.preventDefault();

                    stopAnimation();

                    fallback.hidden = false;

                    host.style.visibility = "hidden";

                }
            );

            renderer.domElement.addEventListener(
                "webglcontextrestored",
                () => {

                    host.style.visibility = "visible";

                    fallback.hidden = true;

                    startAnimation();

                }
            );

            // Hide CSS fallback after successful WebGL setup.

            fallback.hidden = true;

            startAnimation();

        }

        initCosmicScene().catch(error => {

            console.warn("Cosmic animation unavailable.", error);

            document.getElementById("fallbackWheel").hidden = false;

            document.getElementById("cosmicScene").style.visibility =
                "hidden";

        });
    </script>

</body>

</html>