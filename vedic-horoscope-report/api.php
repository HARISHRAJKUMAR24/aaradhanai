<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Aaradhanai | Vedic Horoscope</title>
    <script src="https://cdn.jsdelivr.net/npm/astronomy-engine@2.1.19/astronomy.browser.min.js"></script>
    <style>
        :root {
            --wine: #50151f;
            --dk: #2d0b13;
            --gold: #c69a48;
            --gl: #f2d99d;
            --paper: #fffdf8;
            --ink: #302322;
            --mut: #887b70;
            --line: #eadfce;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f5eee4;
            color: var(--ink);
            font-family: Georgia, "Noto Serif Tamil", "Noto Serif", serif;
        }

        button,
        input,
        select {
            font: inherit;
        }

        button {
            cursor: pointer;
        }

        .top {
            background: var(--dk);
            color: var(--gl);
            padding: 14px 5%;
            border-bottom: 2px solid var(--gold);
            letter-spacing: 2px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .top small {
            font: 10px Arial;
            color: #e7d6bd;
            display: block;
            letter-spacing: 2px;
        }

        .wrap {
            width: min(1100px, 94%);
            margin: 28px auto 60px;
        }

        .panel {
            background: var(--paper);
            border: 1px solid var(--line);
            border-radius: 9px;
            padding: 24px;
            margin-bottom: 22px;
        }

        h2 {
            font-weight: normal;
            color: var(--wine);
            font-size: 21px;
            margin: 0 0 16px;
            border-bottom: 1px solid var(--line);
            padding-bottom: 8px;
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 14px;
        }

        .time-row {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .time-row input[type="number"] {
            width: 70px;
            padding: 11px;
            border: 1px solid #e5d7c5;
            border-radius: 5px;
            background: #fff;
            text-align: center;
        }

        .time-row select {
            width: 90px;
            padding: 11px;
            border: 1px solid #e5d7c5;
            border-radius: 5px;
            background: #fff;
        }

        .time-row span {
            font: bold 14px Arial;
            color: #6e4b3e;
        }

        label {
            display: block;
            font: bold 12px Arial;
            color: #6e4b3e;
            margin-bottom: 6px;
        }

        input,
        select {
            width: 100%;
            padding: 11px;
            border: 1px solid #e5d7c5;
            border-radius: 5px;
            background: #fff;
        }

        .row {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 18px;
            align-items: center;
        }

        .btn {
            border: 0;
            border-radius: 5px;
            background: var(--wine);
            color: var(--gl);
            padding: 13px 22px;
            font: bold 13px Arial;
        }

        .btn:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        .btn.s {
            background: #fffaf0;
            color: var(--wine);
            border: 1px solid var(--gold);
        }

        .note {
            font: 12px/1.6 Arial;
            color: var(--mut);
        }

        .err {
            color: #a02020;
            font: 13px Arial;
            margin-top: 10px;
        }

        #report {
            display: none;
        }

        .cover {
            background: linear-gradient(140deg, #2d0b13, #641e2b);
            color: #fff;
            text-align: center;
            padding: 30px;
            border: 5px double var(--gold);
            margin-bottom: 20px;
        }

        .cover h1 {
            font-weight: normal;
            color: var(--gl);
            margin: 6px 0;
            letter-spacing: 2px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font: 13px Arial;
        }

        th,
        td {
            border: 1px solid var(--line);
            padding: 9px;
            text-align: left;
        }

        th {
            background: #f8efdf;
            color: var(--wine);
        }

        tr:nth-child(even) td {
            background: #fffaf2;
        }

        .charts {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }

        .chart {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            grid-template-rows: repeat(4, 1fr);
            aspect-ratio: 1;
            border: 1px solid var(--gold);
            background: #fffaf0;
        }

        .c {
            border: 1px solid #d8c29d;
            padding: 4px;
            font: 12px/1.35 Arial;
            color: #704a35;
            position: relative;
            min-width: 0;
        }

        .c i {
            position: absolute;
            right: 3px;
            bottom: 1px;
            font-size: 9px;
            color: #b09a78;
        }

        .c b {
            color: var(--wine);
        }

        .c.lg {
            background: #f4e8d3;
        }

        .mid {
            grid-column: 2/4;
            grid-row: 2/4;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: var(--wine);
            background: #f4e8d3;
        }

        h3 {
            font-weight: normal;
            color: var(--wine);
            text-align: center;
            margin: 0 0 10px;
        }

        .hl td {
            background: #f6ead4 !important;
            font-weight: bold;
        }

        /* Prediction Cards */
        .pred-controls {
            background: #fffaf0;
            border: 1px solid var(--gold);
            border-radius: 6px;
            padding: 14px;
            margin-bottom: 16px;
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            align-items: flex-end;
        }

        .pred-controls > div {
            flex: 1;
            min-width: 200px;
        }

        .pred-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 16px;
        }

        .pred-card {
            background: #fffaf2;
            border: 1px solid #e2cfa9;
            border-left: 4px solid var(--wine);
            border-radius: 6px;
            padding: 16px 18px;
        }

        .pred-card h4 {
            margin: 0 0 8px;
            color: var(--wine);
            font-size: 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .pred-badge {
            font: bold 11px Arial;
            background: #f4e8d3;
            color: var(--wine);
            padding: 3px 8px;
            border-radius: 4px;
            border: 1px solid var(--gold);
        }

        .pred-card p, .pred-card ul {
            margin: 6px 0 0;
            font-size: 14px;
            line-height: 1.75;
            color: var(--ink);
        }

        .pred-card ul {
            padding-left: 20px;
        }

        .loader {
            display: none;
            font: bold 13px Arial;
            color: var(--wine);
            padding: 12px;
            background: #f8efdf;
            border-radius: 5px;
            margin-top: 10px;
        }

        @media(max-width:700px) {
            .grid,
            .charts {
                grid-template-columns: 1fr;
            }
        }

        @media print {
            @page {
                size: A4;
                margin: 14mm;
            }

            body {
                background: #fff;
            }

            .top,
            .form,
            .noprint,
            .pred-controls {
                display: none !important;
            }

            .panel {
                break-inside: avoid;
            }
        }
    </style>
</head>

<body>
    <header class="top">
        <div>AARADHANAI<small>VEDIC ASTROLOGY · ஆராதனை</small></div>
        <button class="btn s" onclick="print()">Print / Save PDF</button>
    </header>
    <main class="wrap">
        <section class="panel form">
            <h2>Birth Details / பிறப்பு விவரம்</h2>
            <form id="f">
                <div class="grid">
                    <div><label>Name / பெயர்</label><input id="nm" required placeholder="e.g. Harish"></div>
                    <div>
                        <label>Gender / பாலினம்</label>
                        <select id="gn">
                            <option value="Male / ஆண்">Male / ஆண்</option>
                            <option value="Female / பெண்">Female / பெண்</option>
                        </select>
                    </div>
                    <div><label>Birth Place / இடம்</label><input id="pl" required placeholder="e.g. Thanjavur, Chennai"></div>
                    <div><label>Date of Birth / பிறந்த தேதி</label><input id="dt" type="date" required></div>
                    <div style="grid-column: 1 / -1;">
                        <label>Birth Time / பிறந்த நேரம்</label>
                        <div class="time-row">
                            <input id="th" type="number" min="1" max="12" placeholder="HH" required>
                            <span>:</span>
                            <input id="tmin" type="number" min="0" max="59" placeholder="MM" required>
                            <select id="ampm">
                                <option value="AM">AM</option>
                                <option value="PM">PM</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <button class="btn" type="submit">GENERATE HOROSCOPE →</button>
                    <span class="note">Sidereal · Lahiri (Chitra Paksha) ayanamsa · Vimshottari dasha · Mean node Rahu</span>
                </div>
                <div class="err" id="err"></div>
            </form>
        </section>

        <section id="report">
            <div class="cover">
                <div style="font-size:30px;color:var(--gl)">ॐ</div>
                <h1>AARADHANAI</h1>
                <div class="note" style="color:#ead9c7">VEDIC HOROSCOPE & PREDICTIONS · ஜாதக பலன்கள்</div>
                <div id="cvn" style="font-size:22px;color:var(--gl);margin-top:12px"></div>
            </div>

            <section class="panel">
                <h2>Birth Profile & Panchanga / பஞ்சாங்கம்</h2>
                <table id="prof"></table>
            </section>

            <section class="panel">
                <h2>Rasi & Navamsa / ராசி & நவாம்சம்</h2>
                <div class="charts">
                    <div>
                        <h3>Rasi — D1</h3>
                        <div class="chart" id="d1"></div>
                    </div>
                    <div>
                        <h3>Navamsa — D9</h3>
                        <div class="chart" id="d9"></div>
                    </div>
                </div>
            </section>

            <section class="panel">
                <h2>Planetary Positions / கிரக நிலைகள்</h2>
                <div style="overflow-x:auto">
                    <table id="pl_t"></table>
                </div>
                <p class="note" id="refnote"></p>
            </section>

            <section class="panel">
                <h2>Vimshottari Dasha / விம்சோத்தரி தசை</h2>
                <div style="overflow-x:auto">
                    <table id="ds"></table>
                </div>
                <h3 style="margin-top:18px" id="bh_h"></h3>
                <div style="overflow-x:auto">
                    <table id="bh"></table>
                </div>
            </section>

            <section class="panel">
                <h2>Detailed Predictions & Pariharangal / ஜாதக பலன்கள் & பரிகாரங்கள்</h2>
                
                <div class="pred-controls noprint">
                    <div>
                        <label>OpenAI API Key (Stored locally in browser session only)</label>
                        <input id="apikey" type="password" placeholder="sk-proj-...">
                    </div>
                    <div style="max-width: 210px;">
                        <label>Report Language / மொழி</label>
                        <select id="lang">
                            <option value="Tamil + English (Bilingual)">Tamil + English (தமிழ் & Eng)</option>
                            <option value="Tamil Only (தமிழ்)">Pure Tamil (தமிழ் மட்டும்)</option>
                            <option value="English Only">English Only</option>
                        </select>
                    </div>
                    <div style="flex: 0 0 auto;">
                        <button class="btn" id="genPredBtn" type="button" onclick="generatePredictions()">✨ GENERATE PREDICTIONS</button>
                    </div>
                </div>

                <div class="loader" id="predLoader">⏳ Analyzing planetary placements, Bhavas, Doshas, active Dasha-Bhukti & current Gochara transits...</div>
                <div class="err" id="predErr"></div>

                <div id="predOutput" class="pred-grid">
                    <div class="pred-card">
                        <h4>Ready for Horoscope Reading / ஜாதக பலன் கணிப்பு</h4>
                        <p>Enter your OpenAI API key above and click <strong>Generate Predictions</strong> to receive complete LifeSign-style Tamil & English predictions covering:</p>
                        <ul>
                            <li><strong>பஞ்சாங்க பலன்கள் (Panchanga):</strong> Birth star, Tithi, Vara, Karana & Yoga effects</li>
                            <li><strong>குணாதிசயம் & கல்வி (Character & Education):</strong> Lagna, 1st, 4th & 5th house analysis</li>
                            <li><strong>தொழில் & வருமானம் (Career, Job & Wealth):</strong> 2nd, 10th & 11th house placements</li>
                            <li><strong>திருமண வாழ்க்கை (Marriage Life & Timing):</strong> 7th house, Venus/Jupiter & Navamsa D9 check</li>
                            <li><strong>தற்போதைய தசாபுக்தி & கோசார பலன்கள் (Current Situation):</strong> Active Dasha/Bhukti + Today's transit impact</li>
                            <li><strong>கிரக தோஷங்கள் & பரிகாரங்கள் (Doshas & Pariharam):</strong> Chevvai (Mangal), Rahu-Ketu, Sarpa & specific remedies (Temple, Mantra, Fasting, Donation)</li>
                        </ul>
                    </div>
                </div>
            </section>
        </section>
    </main>

    <script>
        /* ===== CORE ASTRONOMY ENGINE ===== */
        const D = Math.PI / 180,
            n360 = x => ((x % 360) + 360) % 360,
            AYAN0 = 23.8520;

        const jdUT = (y, m, d, h) => {
            if (m <= 2) {
                y--;
                m += 12;
            }
            const A = Math.floor(y / 100),
                B = 2 - A + Math.floor(A / 4);
            return Math.floor(365.25 * (y + 4716)) + Math.floor(30.6001 * (m + 1)) + d + B - 1524.5 + h / 24;
        };

        const T = jd => (jd - 2451545) / 36525,
            ayan = jd => {
                const t = T(jd);
                return AYAN0 + (5028.796195 * t + 1.1054348 * t * t) / 3600;
            };

        const rahu = jd => n360(125.04452 - 1934.136261 * T(jd) - ayan(jd));

        function lagna(jd, lat, lon) {
            const t = T(jd),
                g = n360(280.46061837 + 360.98564736629 * (jd - 2451545) + 0.000387933 * t * t),
                r = n360(g + lon) * D,
                e = (23.4392911 - 0.0130042 * t) * D;
            return n360(Math.atan2(Math.cos(r), -(Math.sin(r) * Math.cos(e) + Math.tan(lat * D) * Math.sin(e))) / D - ayan(jd));
        }

        function sidLon(body, jd) {
            const dt = new Date((jd - 2440587.5) * 864e5),
                v = Astronomy.GeoVector(body, dt, true),
                e = 23.4392911 * D;
            return n360(Math.atan2(v.y * Math.cos(e) + v.z * Math.sin(e), v.x) / D - ayan(jd));
        }

        const NK = ['அசுவினி', 'பரணி', 'கார்த்திகை', 'ரோகிணி', 'மிருகசீரிஷம்', 'திருவாதிரை', 'புனர்பூசம்', 'பூசம்', 'ஆயில்யம்', 'மகம்', 'பூரம்', 'உத்திரம்', 'அஸ்தம்', 'சித்திரை', 'சுவாதி', 'விசாகம்', 'அனுஷம்', 'கேட்டை', 'மூலம்', 'பூராடம்', 'உத்திராடம்', 'திருவோணம்', 'அவிட்டம்', 'சதயம்', 'பூரட்டாதி', 'உத்திரட்டாதி', 'ரேவதி'];
        const NKE = ['Ashwini', 'Bharani', 'Krittika', 'Rohini', 'Mrigashira', 'Ardra', 'Punarvasu', 'Pushya', 'Ashlesha', 'Magha', 'P.Phalguni', 'U.Phalguni', 'Hasta', 'Chitra', 'Swati', 'Vishakha', 'Anuradha', 'Jyeshtha', 'Mula', 'P.Ashadha', 'U.Ashadha', 'Shravana', 'Dhanishta', 'Shatabhisha', 'P.Bhadrapada', 'U.Bhadrapada', 'Revati'];
        const RA = ['மேஷம்', 'ரிஷபம்', 'மிதுனம்', 'கடகம்', 'சிம்மம்', 'கன்னி', 'துலாம்', 'விருச்சிகம்', 'தனுசு', 'மகரம்', 'கும்பம்', 'மீனம்'],
            RAE = ['Aries', 'Taurus', 'Gemini', 'Cancer', 'Leo', 'Virgo', 'Libra', 'Scorpio', 'Sagittarius', 'Capricorn', 'Aquarius', 'Pisces'];
        const LORD = ['செவ்வாய்', 'சுக்கிரன்', 'புதன்', 'சந்திரன்', 'சூரியன்', 'புதன்', 'சுக்கிரன்', 'செவ்வாய்', 'குரு', 'சனி', 'சனி', 'குரு'];
        const LORDE = ['Mars', 'Venus', 'Mercury', 'Moon', 'Sun', 'Mercury', 'Venus', 'Mars', 'Jupiter', 'Saturn', 'Saturn', 'Jupiter'];
        const DL = ['Ketu', 'Venus', 'Sun', 'Moon', 'Mars', 'Rahu', 'Jupiter', 'Saturn', 'Mercury'],
            DY = { Ketu: 7, Venus: 20, Sun: 6, Moon: 10, Mars: 7, Rahu: 18, Jupiter: 16, Saturn: 19, Mercury: 17 };
        const PT = { Sun: 'சூரியன்', Moon: 'சந்திரன்', Mars: 'செவ்வாய்', Mercury: 'புதன்', Jupiter: 'குரு', Venus: 'சுக்கிரன்', Saturn: 'சனி', Rahu: 'ராகு', Ketu: 'கேது' };
        const PA = { Sun: 'சூ', Moon: 'சந்', Mars: 'செ', Mercury: 'பு', Jupiter: 'குரு', Venus: 'சுக்', Saturn: 'சனி', Rahu: 'ரா', Ketu: 'கே' };
        const TI = ['பிரதமை', 'துவிதியை', 'திருதியை', 'சதுர்த்தி', 'பஞ்சமி', 'சஷ்டி', 'சப்தமி', 'அஷ்டமி', 'நவமி', 'தசமி', 'ஏகாதசி', 'துவாதசி', 'திரயோதசி', 'சதுர்த்தசி'],
            KA = ['பவம்', 'பாலவம்', 'கௌலவம்', 'தைதுலம்', 'கரசை', 'வணிசை', 'பத்திரை'],
            YG = 'Vishkambha Priti Ayushman Saubhagya Shobhana Atiganda Sukarma Dhriti Shula Ganda Vriddhi Dhruva Vyaghata Harshana Vajra Siddhi Vyatipata Variyan Parigha Shiva Siddha Sadhya Shubha Shukla Brahma Indra Vaidhriti'.split(' '),
            VA = ['ஞாயிறு', 'திங்கள்', 'செவ்வாய்', 'புதன்', 'வியாழன்', 'வெள்ளி', 'சனி'];

        const nak = l => {
            const s = 360 / 27,
                i = Math.floor(l / s);
            return { i, pada: Math.floor((l % s) / (s / 4)) + 1, frac: (l % s) / s };
        };

        function compute(y, mo, d, h, mi, s, off, lat, lon) {
            const jd = jdUT(y, mo, d, h + mi / 60 + s / 3600 - off),
                P = {};
            for (const b of ['Sun', 'Moon', 'Mercury', 'Venus', 'Mars', 'Jupiter', 'Saturn']) {
                const l = sidLon(b, jd),
                    a = sidLon(b, jd - 0.5),
                    c = sidLon(b, jd + 0.5);
                P[b] = { l, r: b !== 'Sun' && b !== 'Moon' && n360(c - a + 180) - 180 < 0 };
            }
            P.Rahu = { l: rahu(jd), r: true };
            P.Ketu = { l: n360(P.Rahu.l + 180), r: true };
            const lg = lagna(jd, lat, lon),
                m = P.Moon.l,
                sn = P.Sun.l,
                df = n360(m - sn),
                ti = Math.floor(df / 12) + 1,
                ki = Math.floor(df / 6) + 1;
            const ka = ki == 1 ? 'கிம்ஸ்துக்னம்' : ki >= 58 ? ['சகுனி', 'சதுஷ்பாதம்', 'நாகவம்'][ki - 58] : KA[(ki - 2) % 7];
            return { jd, P, lg, ti, ka, yg: YG[Math.floor(n360(sn + m) / (360 / 27))], wd: new Date(Date.UTC(y, mo - 1, d)).getUTCDay() };
        }

        function dashas(moon, jd) {
            const n = nak(moon),
                i0 = n.i % 9,
                o = [];
            let st = jd - n.frac * DY[DL[i0]] * 365.25;
            for (let k = 0; k < 9; k++) {
                const L = DL[(i0 + k) % 9],
                    len = DY[L] * 365.25;
                o.push({ L, st, en: st + len, y: DY[L] });
                st += len;
            }
            return o;
        }

        function bhuktis(md) {
            const i0 = DL.indexOf(md.L),
                o = [];
            let st = md.st;
            for (let k = 0; k < 9; k++) {
                const L = DL[(i0 + k) % 9],
                    len = md.y * DY[L] / 120 * 365.25;
                o.push({ L, st, en: st + len });
                st += len;
            }
            return o;
        }

        const $ = id => document.getElementById(id),
            fd = jd => {
                const d = new Date((jd - 2440587.5) * 864e5 + 19800e3);
                return String(d.getUTCDate()).padStart(2, '0') + '-' + String(d.getUTCMonth() + 1).padStart(2, '0') + '-' + d.getUTCFullYear();
            };
        const dms = x => {
            x = Math.round(x * 3600);
            return Math.floor(x / 3600) + '°' + String(Math.floor(x % 3600 / 60)).padStart(2, '0') + "'" + String(x % 60).padStart(2, '0') + '"';
        };
        const HOME = [[0, 1], [0, 2], [0, 3], [1, 3], [2, 3], [3, 3], [3, 2], [3, 1], [3, 0], [2, 0], [1, 0], [0, 0]];

        // Store latest computed chart summary globally for AI Prediction generator
        let CURRENT_CHART_DATA = null;

        function chart(el, sign, lgSign, title) {
            el.innerHTML = '';
            HOME.forEach((p, i) => {
                const c = document.createElement('div');
                c.className = 'c' + (i === lgSign ? ' lg' : '');
                c.style.gridRow = p[0] + 1;
                c.style.gridColumn = p[1] + 1;
                const pl = Object.keys(sign).filter(k => sign[k] === i).map(k => PA[k]);
                if (i === lgSign) pl.unshift('ல');
                c.innerHTML = '<b>' + pl.join(' ') + '</b><i>' + RA[i] + '</i>';
                el.appendChild(c);
            });
            const m = document.createElement('div');
            m.className = 'c mid';
            m.innerHTML = title;
            el.appendChild(m);
        }

        function render(R, name, gender, place, date, time) {
            const mo = R.P.Moon.l,
                mn = nak(mo),
                sn = nak(R.P.Sun.l),
                ls = Math.floor(R.lg / 30),
                ms = Math.floor(mo / 30),
                ln = nak(R.lg);
            const tn = R.ti <= 15 ? 'சுக்ல பக்ஷம் — ' + (R.ti == 15 ? 'பௌர்ணமி' : TI[R.ti - 1]) : 'கிருஷ்ண பக்ஷம் — ' + (R.ti == 30 ? 'அமாவாசை' : TI[R.ti - 16]);

            const rows = [
                ['Name & Gender / பெயர்', `${name} (${gender})`],
                ['Date / Time', `${date} · ${time}`],
                ['Place / இடம்', place],
                ['Ayanamsa / அயனாம்சம்', dms(ayan(R.jd)) + ' (Lahiri)'],
                ['Lagna / லக்கினம்', `${RA[ls]} / ${RAE[ls]} · ${dms(R.lg % 30)} · ${NK[ln.i]} ${ln.pada}`],
                ['Lagna Lord / அதிபதி', `${LORD[ls]} (${LORDE[ls]})`],
                ['Rasi / ராசி', `${RA[ms]} / ${RAE[ms]} — ${LORD[ms]} (${LORDE[ms]})`],
                ['Nakshatra / நட்சத்திரம்', `${NK[mn.i]} (${NKE[mn.i]}) — Pada ${mn.pada}`],
                ['Tithi / திதி', tn],
                ['Karana / கரணம்', R.ka],
                ['Nithya Yoga / யோகம்', R.yg],
                ['Vara / கிழமை', VA[R.wd]],
                ['Sun / சூரியன்', `${RA[Math.floor(R.P.Sun.l / 30)]} — ${NK[sn.i]}`]
            ];
            $('prof').innerHTML = rows.map(r => `<tr><th style="width:34%">${r[0]}</th><td>${r[1]}</td></tr>`).join('');

            const sg = {}, nv = {};
            for (const k in R.P) {
                sg[k] = Math.floor(R.P[k].l / 30);
                nv[k] = Math.floor(R.P[k].l * 9 / 30) % 12;
            }
            const d9LagSign = Math.floor(R.lg * 9 / 30) % 12;

            chart($('d1'), sg, ls, 'ராசி<br>D1');
            chart($('d9'), nv, d9LagSign, 'நவாம்சம்<br>D9');

            $('pl_t').innerHTML = '<tr><th>Planet / கிரகம்</th><th>Longitude</th><th>Rasi</th><th>House (Bhava)</th><th>Nakshatra</th><th>Pada</th><th>Navamsa</th></tr>' +
                [['Lagna', R.lg]].concat(Object.keys(R.P).map(k => [k, R.P[k].l])).map(([k, l]) => {
                    const n = nak(l);
                    const signIdx = Math.floor(l / 30);
                    const houseNum = ((signIdx - ls + 12) % 12) + 1;
                    return `<tr>
                        <td>${k === 'Lagna' ? 'லக்கினம் (Lagna)' : PT[k] + ' (' + k + ')'}${R.P[k] && R.P[k].r && k !== 'Rahu' && k !== 'Ketu' ? ' (வ)' : ''}</td>
                        <td>${dms(l)}</td>
                        <td>${RA[signIdx]} (${RAE[signIdx]})</td>
                        <td>${houseNum}</td>
                        <td>${NK[n.i]}</td>
                        <td>${n.pada}</td>
                        <td>${RA[Math.floor(l * 9 / 30) % 12]}</td>
                    </tr>`;
                }).join('');

            $('refnote').textContent = '(வ) = வக்ரம் / retrograde. Rahu = mean node.';

            const now = Date.now() / 864e5 + 2440587.5,
                ds = dashas(mo, R.jd);

            $('ds').innerHTML = '<tr><th>Mahadasha / தசை</th><th>Start</th><th>End</th><th>Years</th></tr>' +
                ds.map(d => `<tr${now >= d.st && now < d.en ? ' class="hl"' : ''}><td>${PT[d.L]} / ${d.L}</td><td>${fd(d.st)}</td><td>${fd(d.en)}</td><td>${d.y}</td></tr>`).join('');

            const curMD = ds.find(d => now >= d.st && now < d.en) || ds[0];
            const bList = bhuktis(curMD);
            const curAD = bList.find(b => now >= b.st && now < b.en) || bList[0];

            $('bh_h').textContent = `Bhukti in ${PT[curMD.L]} (${curMD.L}) Dasha / புக்தி`;
            $('bh').innerHTML = '<tr><th>Bhukti</th><th>Start</th><th>End</th></tr>' +
                bList.map(b => `<tr${now >= b.st && now < b.en ? ' class="hl"' : ''}><td>${PT[b.L]} / ${b.L}</td><td>${fd(b.st)}</td><td>${fd(b.en)}</td></tr>`).join('');

            // Calculate Current Transits (Gochara) for Today
            const today = new Date();
            const todayJD = jdUT(today.getUTCFullYear(), today.getUTCMonth() + 1, today.getUTCDate(), today.getUTCHours());
            const transits = {};
            for (const b of ['Sun', 'Moon', 'Mars', 'Mercury', 'Jupiter', 'Venus', 'Saturn']) {
                const tl = sidLon(b, todayJD);
                const tSign = Math.floor(tl / 30);
                const fromMoon = ((tSign - ms + 12) % 12) + 1;
                transits[b] = `${RAE[tSign]} (${RA[tSign]}) - ${fromMoon}th from Janma Rasi`;
            }
            const tRahu = rahu(todayJD);
            const tRahuSign = Math.floor(tRahu / 30);
            const tKetuSign = (tRahuSign + 6) % 12;
            transits.Rahu = `${RAE[tRahuSign]} (${RA[tRahuSign]}) - ${((tRahuSign - ms + 12) % 12) + 1}th from Janma Rasi`;
            transits.Ketu = `${RAE[tKetuSign]} (${RA[tKetuSign]}) - ${((tKetuSign - ms + 12) % 12) + 1}th from Janma Rasi`;

            // Save structured astrological profile for OpenAI API
            const planetsDetailed = {};
            for (const k in R.P) {
                const sIdx = Math.floor(R.P[k].l / 30);
                const hNum = ((sIdx - ls + 12) % 12) + 1;
                const d9Idx = Math.floor(R.P[k].l * 9 / 30) % 12;
                const nkObj = nak(R.P[k].l);
                planetsDetailed[k] = {
                    rasi: `${RAE[sIdx]} (${RA[sIdx]})`,
                    houseFromLagna: hNum,
                    nakshatra: `${NKE[nkObj.i]} (${NK[nkObj.i]}) Pada ${nkObj.pada}`,
                    navamsa: `${RAE[d9Idx]} (${RA[d9Idx]})`,
                    retrograde: R.P[k].r
                };
            }

            CURRENT_CHART_DATA = {
                native: { name, gender, date, time, place },
                panchanga: {
                    vara: VA[R.wd],
                    tithi: tn,
                    nakshatra: `${NKE[mn.i]} (${NK[mn.i]}) Pada ${mn.pada}`,
                    yoga: R.yg,
                    karana: R.ka
                },
                lagna: {
                    sign: `${RAE[ls]} (${RA[ls]})`,
                    lord: `${LORDE[ls]} (${LORD[ls]})`,
                    navamsaLagna: `${RAE[d9LagSign]} (${RA[d9LagSign]})`
                },
                janmaRasi: {
                    sign: `${RAE[ms]} (${RA[ms]})`,
                    lord: `${LORDE[ms]} (${LORD[ms]})`
                },
                d1AndD9Placements: planetsDetailed,
                activeDasha: {
                    mahadasha: `${curMD.L} (${PT[curMD.L]}) from ${fd(curMD.st)} to ${fd(curMD.en)}`,
                    bhukti: `${curAD.L} (${PT[curAD.L]}) from ${fd(curAD.st)} to ${fd(curAD.en)}`
                },
                currentTransitsToday: {
                    asOfDate: today.toISOString().split('T')[0],
                    positionsFromJanmaRasi: transits
                }
            };

            $('cvn').textContent = name;
            $('report').style.display = 'block';
            $('report').scrollIntoView({ behavior: 'smooth' });
        }

        $('f').onsubmit = e => {
            e.preventDefault();
            $('err').textContent = '';
            try {
                if (typeof Astronomy === 'undefined') throw Error('astronomy-engine failed to load (check internet / CDN).');
                const name = $('nm').value.trim();
                const gender = $('gn').value;
                const place = $('pl').value.trim() || 'Thanjavur (default)';
                const [y, mo, d] = $('dt').value.split('-').map(Number);

                let hours = parseInt($('th').value, 10);
                const minutes = parseInt($('tmin').value, 10) || 0;
                const ampm = $('ampm').value;

                if (isNaN(hours) || hours < 1 || hours > 12) throw Error('Please enter a valid hour (1–12).');
                if (minutes < 0 || minutes > 59) throw Error('Please enter valid minutes (0–59).');

                if (ampm === 'AM' && hours === 12) hours = 0;
                else if (ampm === 'PM' && hours !== 12) hours += 12;

                // Default Tamil Nadu coordinates (Thanjavur / Chennai IST)
                const lat = 10.7870;
                const lon = 79.1378;
                const tzOffset = 5.5;

                const timeStr = String($('th').value).padStart(2, '0') + ':' + String(minutes).padStart(2, '0') + ' ' + ampm;
                const dateStr = $('dt').value;

                const R = compute(y, mo, d, hours, minutes, 0, tzOffset, lat, lon);
                render(R, name, gender, place, dateStr, timeStr);
            } catch (x) {
                $('err').textContent = x.message;
            }
        };

        /* ===== OPENAI API PREDICTION GENERATOR ===== */
        window.addEventListener('DOMContentLoaded', () => {
            const savedKey = sessionStorage.getItem('aaradhanai_oai_key');
            if (savedKey) $('apikey').value = savedKey;
        });

        async function generatePredictions() {
            const apiKey = $('apikey').value.trim();
            const lang = $('lang').value;
            const errEl = $('predErr');
            const loader = $('predLoader');
            const outEl = $('predOutput');
            const btn = $('genPredBtn');

            errEl.textContent = '';

            if (!CURRENT_CHART_DATA) {
                errEl.textContent = 'Please generate the horoscope chart first.';
                return;
            }
            if (!apiKey) {
                errEl.textContent = 'Please enter a valid OpenAI API Key.';
                return;
            }

            sessionStorage.setItem('aaradhanai_oai_key', apiKey);
            btn.disabled = true;
            loader.style.display = 'block';

            const systemPrompt = `You are a master South Indian Vedic Astrologer (பாரம்பரிய தமிழ் ஜோதிடர்) writing a comprehensive Lifetime Horoscope report modeled on classic Tamil astrological software (like LifeSign / Vakya & Thirukanitha Panchangam traditions).
Analyze the provided exact Sidereal D1 Rasi, D9 Navamsa, 12 Bhavas, Active Vimshottari Dasha/Bhukti, and Current Gochara (Transit) positions.

Return ONLY a valid JSON object (no markdown fences) with this exact structure:
{
  "sections": [
    {
      "title": "Section Title in Tamil & English",
      "badge": "Short astrological tag (e.g., 1st House / லக்கினம்)",
      "content": "Detailed, authentic, respectful astrological reading in ${lang}. Use clear paragraphs and bullet points (formatted as simple HTML <p> and <ul><li> tags)."
    }
  ]
}

Include these 7 thorough sections in order:
1. பஞ்சாங்க பலன்கள் (Panchanga Predictions: Vara, Nakshatra, Tithi, Karana, Yoga character & fortune)
2. தோற்றம், சுபாவம் & கல்வி (Character, Personality & Education — 1st, 4th, 5th houses)
3. தொழில், உத்தியோகம் & பொருளாதாரம் (Career, Job, Business & Wealth — 2nd, 10th, 11th houses & favorable job fields)
4. திருமண வாழ்க்கை & குடும்பம் (Marriage Life, Spouse Nature & Timing — 7th house, Venus, Jupiter, D9 Navamsa)
5. தற்போதைய தசா புக்தி & கோசார பலன்கள் (Current Situation: Active Mahadasha-Bhukti & Today's Gochara Transit effects on job, money, health, and family)
6. கிரக தோஷ ஆய்வு (Dosha Analysis: Check Chevvai/Mangal Dosha from Lagna/Moon/Venus including cancellations, Rahu-Ketu / Sarpa Dosha, Kalathra Dosha, Puthra Dosha, and Sade Sati / Ashtama Shani)
7. பரிகாரங்கள் & வழிபாடு (Specific Pariharangal & Remedies: Temple worship, Adhi Devatha, Fasting/Viratham days, Mantras/Slokas, Charity/Dhanam, and practical guidance based on the chart's weak or afflicted planets).`;

            try {
                const response = await fetch('https://api.openai.com/v1/chat/completions', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': `Bearer ${apiKey}`
                    },
                    body: JSON.stringify({
                        model: 'gpt-4o-mini',
                        temperature: 0.7,
                        response_format: { type: 'json_object' },
                        messages: [
                            { role: 'system', content: systemPrompt },
                            { role: 'user', content: `Generate the complete Vedic Horoscope predictions for this birth chart:\n${JSON.stringify(CURRENT_CHART_DATA, null, 2)}` }
                        ]
                    })
                });

                const data = await response.json();
                if (!response.ok) {
                    throw new Error(data.error?.message || `API Error: ${response.status}`);
                }

                const parsed = JSON.parse(data.choices[0].message.content);
                if (!parsed.sections || !Array.isArray(parsed.sections)) {
                    throw new Error('Unexpected response format from AI.');
                }

                outEl.innerHTML = parsed.sections.map(sec => `
                    <div class="pred-card">
                        <h4>
                            <span>${sec.title}</span>
                            ${sec.badge ? `<span class="pred-badge">${sec.badge}</span>` : ''}
                        </h4>
                        <div>${sec.content}</div>
                    </div>
                `).join('');

            } catch (e) {
                errEl.textContent = 'Prediction Error: ' + e.message;
            } finally {
                btn.disabled = false;
                loader.style.display = 'none';
            }
        }
    </script>
</body>

</html>