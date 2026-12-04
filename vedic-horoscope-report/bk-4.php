<!-- all ai system givena all like for this page like out put but no api what ai shown in front give that in baceknd topic all come like this only for that ok  -->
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
            --line: #eadfce
        }

        * {
            box-sizing: border-box
        }

        body {
            margin: 0;
            background: #f5eee4;
            color: var(--ink);
            font-family: Georgia, "Noto Serif Tamil", "Noto Serif", serif
        }

        button,
        input,
        select {
            font: inherit
        }

        button {
            cursor: pointer
        }

        .top {
            background: var(--dk);
            color: var(--gl);
            padding: 14px 5%;
            border-bottom: 2px solid var(--gold);
            letter-spacing: 2px;
            display: flex;
            justify-content: space-between;
            align-items: center
        }

        .top small {
            font: 10px Arial;
            color: #e7d6bd;
            display: block;
            letter-spacing: 2px
        }

        .wrap {
            width: min(1100px, 94%);
            margin: 28px auto 60px
        }

        .panel {
            background: var(--paper);
            border: 1px solid var(--line);
            border-radius: 9px;
            padding: 24px;
            margin-bottom: 22px
        }

        h2 {
            font-weight: normal;
            color: var(--wine);
            font-size: 21px;
            margin: 0 0 16px
        }

        .grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 14px
        }

        .g3 {
            grid-template-columns: repeat(3, 1fr)
        }

        label {
            display: block;
            font: bold 12px Arial;
            color: #6e4b3e;
            margin-bottom: 6px
        }

        input,
        select {
            width: 100%;
            padding: 11px;
            border: 1px solid #e5d7c5;
            border-radius: 5px;
            background: #fff
        }

        .time-row {
            display: flex;
            gap: 8px;
            align-items: center
        }

        .time-row input {
            width: 70px;
            text-align: center
        }

        .time-row select {
            width: 90px
        }

        .row {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 18px;
            align-items: center
        }

        .btn {
            border: 0;
            border-radius: 5px;
            background: var(--wine);
            color: var(--gl);
            padding: 13px 22px;
            font: bold 13px Arial
        }

        .btn.s {
            background: #fffaf0;
            color: var(--wine);
            border: 1px solid var(--gold)
        }

        .note {
            font: 12px/1.6 Arial;
            color: var(--mut)
        }

        .err {
            color: #a02020;
            font: 13px/1.5 Arial;
            margin-top: 10px;
            white-space: pre-wrap
        }

        #report {
            display: none
        }

        .cover {
            background: linear-gradient(140deg, #2d0b13, #641e2b);
            color: #fff;
            text-align: center;
            padding: 30px;
            border: 5px double var(--gold);
            margin-bottom: 20px
        }

        .cover h1 {
            font-weight: normal;
            color: var(--gl);
            margin: 6px 0;
            letter-spacing: 2px
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font: 13px Arial
        }

        th,
        td {
            border: 1px solid var(--line);
            padding: 7px 9px;
            text-align: left
        }

        th {
            background: #f8efdf;
            color: var(--wine)
        }

        tr:nth-child(even) td {
            background: #fffaf2
        }

        .charts {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px
        }

        .chart {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            grid-template-rows: repeat(4, 1fr);
            aspect-ratio: 1;
            border: 1px solid var(--gold);
            background: #fffaf0
        }

        .c {
            border: 1px solid #d8c29d;
            padding: 4px;
            font: 12px/1.35 Arial;
            color: #704a35;
            position: relative;
            min-width: 0
        }

        .c i {
            position: absolute;
            right: 3px;
            bottom: 1px;
            font-size: 9px;
            color: #b09a78
        }

        .c b {
            color: var(--wine)
        }

        .c.lg {
            background: #f4e8d3
        }

        .mid {
            grid-column: 2/4;
            grid-row: 2/4;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            color: var(--wine);
            background: #f4e8d3
        }

        h3 {
            font-weight: normal;
            color: var(--wine);
            text-align: center;
            margin: 0 0 10px
        }

        .hl td {
            background: #f6ead4 !important;
            font-weight: bold
        }

        .bg {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px
        }

        .bg>div {
            break-inside: avoid
        }

        .bg table {
            font-size: 11px
        }

        .bg b {
            color: var(--wine);
            font: bold 13px Arial
        }

        .pt {
            white-space: pre-wrap;
            line-height: 1.95;
            font-size: 15px;
            text-align: justify;
            min-height: 24px
        }

        .pred h2 {
            border-bottom: 1px solid var(--gold);
            padding-bottom: 6px
        }

        .sp {
            width: 42px;
            height: 42px;
            border: 4px solid #eadfce;
            border-top-color: var(--wine);
            border-radius: 50%;
            animation: sp .8s linear infinite;
            margin: 0 auto 12px
        }

        @keyframes sp {
            to {
                transform: rotate(360deg)
            }
        }

        .pb {
            height: 8px;
            background: #eadfce;
            margin: 14px 0 6px;
            overflow: hidden;
            border-radius: 4px
        }

        #lb {
            height: 100%;
            width: 0;
            background: var(--wine);
            transition: width .3s
        }

        .pt p {
            margin: 0 0 14px
        }

        @media(max-width:700px) {

            .grid,
            .charts,
            .g3,
            .bg {
                grid-template-columns: 1fr
            }
        }

        @media print {
            @page {
                size: A4;
                margin: 14mm
            }

            body {
                background: #fff
            }

            .top,
            .form,
            .noprint {
                display: none !important
            }

            .panel {
                break-inside: avoid-page;
                border: 0;
                padding: 8px 0
            }

            .pred {
                break-inside: auto
            }

            .cover {
                break-after: page
            }

            h2 {
                break-after: avoid
            }
        }
    </style>
</head>

<body>
    <header class="top">
        <div>AARADHANAI<small>VEDIC ASTROLOGY · ஆராதனை</small></div><button class="btn s" onclick="print()">Print / Save PDF</button>
    </header>
    <main class="wrap">
        <section class="panel form">
            <h2>Birth Details / பிறப்பு விவரம்</h2>
            <form id="f">
                <div class="grid">
                    <div><label>Name / பெயர்</label><input id="nm" required></div>
                    <div><label>Gender / பாலினம்</label><select id="gn">
                            <option value="Male">Male / ஆண்</option>
                            <option value="Female">Female / பெண்</option>
                        </select></div>
                    <div><label>Birth Place / இடம்</label><input id="pl" list="cl" required placeholder="e.g. Thanjavur"><datalist id="cl"></datalist></div>
                    <div><label>Date of Birth / பிறந்த தேதி</label><input id="dt" type="date" required></div>
                    <div><label>Birth Time / பிறந்த நேரம்</label>
                        <div class="time-row"><input id="th" type="number" min="1" max="12" placeholder="HH" required><b>:</b><input id="tmin" type="number" min="0" max="59" placeholder="MM" required><select id="ampm">
                                <option>AM</option>
                                <option>PM</option>
                            </select></div>
                    </div>
                </div>
                <details class="noprint" style="margin-top:18px">
                    <summary class="note" style="cursor:pointer">⚙ Admin settings (API)</summary>
                    <div class="grid" style="margin-top:12px">
                        <div><label>Provider</label><select id="pv">
                                <option value="gemini">Google Gemini (free key · best Tamil)</option>
                                <option value="openai">OpenAI-compatible (Groq / OpenRouter / Ollama)</option>
                            </select></div>
                        <div><label>API key</label><input id="ak" type="password" autocomplete="off" placeholder="paste free key"></div>
                        <div><label>Model</label><input id="am" value="gemini-2.5-flash"></div>
                        <div><label>Base URL (OpenAI-compatible only)</label><input id="ub" value="https://api.groq.com/openai/v1"></div>
                    </div>
                </details>
                <div class="row"><button class="btn" type="submit">GENERATE HOROSCOPE →</button><span class="note">Sidereal · Lahiri · Vimshottari · IST</span></div>
                <div class="err" id="err"></div>
            </form>
        </section>

        <section id="report">
            <div class="cover">
                <div style="font-size:30px;color:var(--gl)">ॐ</div>
                <h1>AARADHANAI</h1>
                <div class="note" style="color:#ead9c7">VEDIC HOROSCOPE · ஜாதகம்</div>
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
                <h2>Yogas & Doshas / யோகங்கள் & தோஷங்கள்</h2>
                <table id="yg"></table>
            </section>
            <section class="panel">
                <h2>Vimshottari Dasha / விம்சோத்தரி தசை</h2>
                <div style="overflow-x:auto">
                    <table id="ds"></table>
                </div>
                <h3 style="margin-top:18px">Bhukti / புக்தி (all dashas)</h3>
                <div class="bg" id="bh"></div>
            </section>
            <div class="noprint panel" id="ld" style="display:none;text-align:center">
                <div class="sp"></div>
                <h2 id="lt" style="margin-bottom:6px">உங்கள் ஜாதக பலன்கள் தயாராகின்றன…</h2>
                <div class="note" id="lc">தயவுசெய்து பக்கத்தை மூட வேண்டாம்.</div>
                <div class="pb">
                    <div id="lb"></div>
                </div>
                <div class="note" style="display:flex;justify-content:space-between"><span id="ln">0 / 0</span><span id="le"></span><span id="lp">0%</span></div>
                <div class="row" style="justify-content:center"><button class="btn s" type="button" id="stop">நிறுத்து / Stop</button></div>
            </div>
            <div id="preds" style="display:none"></div>
        </section>
    </main>
    <script>
        /* ===== CORE (unchanged, verified vs LifeSign: ayanamsa, Lagna, Rahu match) ===== */
        const D = Math.PI / 180,
            n360 = x => ((x % 360) + 360) % 360,
            AYAN0 = 23.8520;
        const jdUT = (y, m, d, h) => {
            if (m <= 2) {
                y--;
                m += 12
            }
            const A = Math.floor(y / 100),
                B = 2 - A + Math.floor(A / 4);
            return Math.floor(365.25 * (y + 4716)) + Math.floor(30.6001 * (m + 1)) + d + B - 1524.5 + h / 24
        };
        const T = jd => (jd - 2451545) / 36525,
            ayan = jd => {
                const t = T(jd);
                return AYAN0 + (5028.796195 * t + 1.1054348 * t * t) / 3600
            };
        const rahu = jd => n360(125.04452 - 1934.136261 * T(jd) - ayan(jd));

        function lagna(jd, lat, lon) {
            const t = T(jd),
                g = n360(280.46061837 + 360.98564736629 * (jd - 2451545) + 0.000387933 * t * t),
                r = n360(g + lon) * D,
                e = (23.4392911 - 0.0130042 * t) * D;
            return n360(Math.atan2(Math.cos(r), -(Math.sin(r) * Math.cos(e) + Math.tan(lat * D) * Math.sin(e))) / D - ayan(jd))
        }

        function sidLon(body, jd) {
            const dt = new Date((jd - 2440587.5) * 864e5),
                v = Astronomy.GeoVector(body, dt, true),
                e = 23.4392911 * D;
            return n360(Math.atan2(v.y * Math.cos(e) + v.z * Math.sin(e), v.x) / D - AYAN0)
        }
        const NK = ['அசுவினி', 'பரணி', 'கார்த்திகை', 'ரோகிணி', 'மிருகசீரிஷம்', 'திருவாதிரை', 'புனர்பூசம்', 'பூசம்', 'ஆயில்யம்', 'மகம்', 'பூரம்', 'உத்திரம்', 'அஸ்தம்', 'சித்திரை', 'சுவாதி', 'விசாகம்', 'அனுஷம்', 'கேட்டை', 'மூலம்', 'பூராடம்', 'உத்திராடம்', 'திருவோணம்', 'அவிட்டம்', 'சதயம்', 'பூரட்டாதி', 'உத்திரட்டாதி', 'ரேவதி'];
        const NKE = ['Ashwini', 'Bharani', 'Krittika', 'Rohini', 'Mrigashira', 'Ardra', 'Punarvasu', 'Pushya', 'Ashlesha', 'Magha', 'P.Phalguni', 'U.Phalguni', 'Hasta', 'Chitra', 'Swati', 'Vishakha', 'Anuradha', 'Jyeshtha', 'Mula', 'P.Ashadha', 'U.Ashadha', 'Shravana', 'Dhanishta', 'Shatabhisha', 'P.Bhadrapada', 'U.Bhadrapada', 'Revati'];
        const RA = ['மேஷம்', 'ரிஷபம்', 'மிதுனம்', 'கடகம்', 'சிம்மம்', 'கன்னி', 'துலாம்', 'விருச்சிகம்', 'தனுசு', 'மகரம்', 'கும்பம்', 'மீனம்'],
            RAE = ['Aries', 'Taurus', 'Gemini', 'Cancer', 'Leo', 'Virgo', 'Libra', 'Scorpio', 'Sagittarius', 'Capricorn', 'Aquarius', 'Pisces'];
        const LORD = ['செவ்வாய்', 'சுக்கிரன்', 'புதன்', 'சந்திரன்', 'சூரியன்', 'புதன்', 'சுக்கிரன்', 'செவ்வாய்', 'குரு', 'சனி', 'சனி', 'குரு'];
        const DL = ['Ketu', 'Venus', 'Sun', 'Moon', 'Mars', 'Rahu', 'Jupiter', 'Saturn', 'Mercury'],
            DY = {
                Ketu: 7,
                Venus: 20,
                Sun: 6,
                Moon: 10,
                Mars: 7,
                Rahu: 18,
                Jupiter: 16,
                Saturn: 19,
                Mercury: 17
            };
        const PT = {
            Sun: 'சூரியன்',
            Moon: 'சந்திரன்',
            Mars: 'செவ்வாய்',
            Mercury: 'புதன்',
            Jupiter: 'குரு',
            Venus: 'சுக்கிரன்',
            Saturn: 'சனி',
            Rahu: 'ராகு',
            Ketu: 'கேது'
        };
        const PA = {
            Sun: 'சூ',
            Moon: 'சந்',
            Mars: 'செ',
            Mercury: 'பு',
            Jupiter: 'குரு',
            Venus: 'சுக்',
            Saturn: 'சனி',
            Rahu: 'ரா',
            Ketu: 'கே'
        };
        const TI = ['பிரதமை', 'துவிதியை', 'திருதியை', 'சதுர்த்தி', 'பஞ்சமி', 'சஷ்டி', 'சப்தமி', 'அஷ்டமி', 'நவமி', 'தசமி', 'ஏகாதசி', 'துவாதசி', 'திரயோதசி', 'சதுர்த்தசி'],
            KA = ['பவம்', 'பாலவம்', 'கௌலவம்', 'தைதுலம்', 'கரசை', 'வணிசை', 'பத்திரை'],
            YG = 'Vishkambha Priti Ayushman Saubhagya Shobhana Atiganda Sukarma Dhriti Shula Ganda Vriddhi Dhruva Vyaghata Harshana Vajra Siddhi Vyatipata Variyan Parigha Shiva Siddha Sadhya Shubha Shukla Brahma Indra Vaidhriti'.split(' '),
            VA = ['ஞாயிறு', 'திங்கள்', 'செவ்வாய்', 'புதன்', 'வியாழன்', 'வெள்ளி', 'சனி'];
        const nak = l => {
            const s = 360 / 27,
                i = Math.floor(l / s);
            return {
                i,
                pada: Math.floor((l % s) / (s / 4)) + 1,
                frac: (l % s) / s
            }
        };

        function compute(y, mo, d, h, mi, s, off, lat, lon) {
            const jd = jdUT(y, mo, d, h + mi / 60 + s / 3600 - off),
                P = {};
            for (const b of ['Sun', 'Moon', 'Mercury', 'Venus', 'Mars', 'Jupiter', 'Saturn']) {
                const l = sidLon(b, jd),
                    a = sidLon(b, jd - .5),
                    c = sidLon(b, jd + .5);
                P[b] = {
                    l,
                    r: b !== 'Sun' && b !== 'Moon' && n360(c - a + 180) - 180 < 0
                }
            }
            P.Rahu = {
                l: rahu(jd),
                r: true
            };
            P.Ketu = {
                l: n360(P.Rahu.l + 180),
                r: true
            };
            const lg = lagna(jd, lat, lon),
                m = P.Moon.l,
                sn = P.Sun.l,
                df = n360(m - sn),
                ti = Math.floor(df / 12) + 1,
                ki = Math.floor(df / 6) + 1;
            const ka = ki == 1 ? 'கிம்ஸ்துக்னம்' : ki >= 58 ? ['சகுனி', 'சதுஷ்பாதம்', 'நாகவம்'][ki - 58] : KA[(ki - 2) % 7];
            return {
                jd,
                P,
                lg,
                ti,
                ka,
                yg: YG[Math.floor(n360(sn + m) / (360 / 27))],
                wd: new Date(Date.UTC(y, mo - 1, d)).getUTCDay()
            }
        }

        function dashas(moon, jd) {
            const n = nak(moon),
                i0 = n.i % 9,
                o = [];
            let st = jd - n.frac * DY[DL[i0]] * 365.25;
            for (let k = 0; k < 9; k++) {
                const L = DL[(i0 + k) % 9],
                    len = DY[L] * 365.25;
                o.push({
                    L,
                    st,
                    en: st + len,
                    y: DY[L]
                });
                st += len
            }
            return o
        }

        function bhuktis(md) {
            const i0 = DL.indexOf(md.L),
                o = [];
            let st = md.st;
            for (let k = 0; k < 9; k++) {
                const L = DL[(i0 + k) % 9],
                    len = md.y * DY[L] / 120 * 365.25;
                o.push({
                    L,
                    st,
                    en: st + len
                });
                st += len
            }
            return o
        }
        /* ===== END CORE ===== */

        const $ = id => document.getElementById(id),
            fd = jd => {
                const d = new Date((jd - 2440587.5) * 864e5 + 19800e3);
                return String(d.getUTCDate()).padStart(2, '0') + '-' + String(d.getUTCMonth() + 1).padStart(2, '0') + '-' + d.getUTCFullYear()
            };
        const dms = x => {
            x = Math.round(x * 3600);
            return Math.floor(x / 3600) + '°' + String(Math.floor(x % 3600 / 60)).padStart(2, '0') + "'" + String(x % 60).padStart(2, '0') + '"'
        };
        const HOME = [
            [0, 1],
            [0, 2],
            [0, 3],
            [1, 3],
            [2, 3],
            [3, 3],
            [3, 2],
            [3, 1],
            [3, 0],
            [2, 0],
            [1, 0],
            [0, 0]
        ];
        /* Places: name,lat,lon */
        const CITY = {};
        'Chennai,13.08,80.27;Thanjavur,10.77,79.13;Coimbatore,11.02,76.96;Madurai,9.92,78.12;Trichy,10.80,78.69;Tiruchirappalli,10.80,78.69;Salem,11.66,78.15;Tirunelveli,8.73,77.70;Erode,11.34,77.73;Vellore,12.92,79.13;Tiruppur,11.11,77.34;Thoothukudi,8.76,78.13;Nagercoil,8.18,77.43;Kanyakumari,8.08,77.54;Dindigul,10.37,77.98;Karur,10.96,78.08;Namakkal,11.22,78.17;Kumbakonam,10.96,79.38;Cuddalore,11.75,79.77;Pudukkottai,10.38,78.82;Sivaganga,9.85,78.48;Ramanathapuram,9.37,78.83;Virudhunagar,9.59,77.96;Theni,10.01,77.48;Krishnagiri,12.52,78.21;Dharmapuri,12.13,78.16;Nagapattinam,10.77,79.84;Tiruvarur,10.77,79.64;Pollachi,10.66,77.01;Hosur,12.74,77.83;Pondicherry,11.93,79.83;Bengaluru,12.97,77.59;Hyderabad,17.39,78.49;Mumbai,19.08,72.88;Delhi,28.61,77.21;Kolkata,22.57,88.36;Kochi,9.93,76.27;Thiruvananthapuram,8.52,76.94;Colombo,6.93,79.85'.split(';').forEach(s => {
            const [a, b, c] = s.split(',');
            CITY[a.toLowerCase()] = [+b, +c];
            $('cl').innerHTML += '<option value="' + a + '">'
        });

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
                el.appendChild(c)
            });
            const m = document.createElement('div');
            m.className = 'c mid';
            m.innerHTML = title;
            el.appendChild(m)
        }

        /* ===== RULE-BASED FACTS (what the AI is allowed to use) ===== */
        const SL = ['Mars', 'Venus', 'Mercury', 'Moon', 'Sun', 'Mercury', 'Venus', 'Mars', 'Jupiter', 'Saturn', 'Saturn', 'Jupiter'],
            EX = {
                Sun: 0,
                Moon: 1,
                Mars: 9,
                Mercury: 5,
                Jupiter: 3,
                Venus: 11,
                Saturn: 6
            };

        function analyse(R) {
            const ls = Math.floor(R.lg / 30),
                sg = {},
                hs = {};
            for (const k in R.P) {
                sg[k] = Math.floor(R.P[k].l / 30);
                hs[k] = (sg[k] - ls + 12) % 12 + 1
            }
            const lord = h => SL[(ls + h - 1) % 12],
                dig = k => EX[k] == null ? '' : sg[k] == EX[k] ? 'exalted' : sg[k] == (EX[k] + 6) % 12 ? 'debilitated' : SL[sg[k]] == k ? 'own sign' : '';
            const ms = sg.Moon,
                y = [],
                now = Date.now() / 864e5 + 2440587.5,
                pk = {
                    Mars: 'Ruchaka',
                    Mercury: 'Bhadra',
                    Jupiter: 'Hamsa',
                    Venus: 'Malavya',
                    Saturn: 'Sasa'
                };
            if ((sg.Jupiter - ms + 12) % 12 % 3 == 0) y.push(['கஜகேசரி யோகம் / Gajakesari', 'Jupiter in a kendra from Moon: fame, wisdom, respect', 'Yes']);
            if (sg.Sun == sg.Mercury) y.push(['புத ஆதித்ய யோகம் / Budhaditya', 'Sun+Mercury together: intelligence, skill', 'Yes']);
            if (sg.Moon == sg.Mars) y.push(['சந்திர மங்கள யோகம் / Chandra-Mangala', 'Moon+Mars together: earning ability, boldness', 'Yes']);
            for (const k in pk)
                if ([1, 4, 7, 10].includes(hs[k]) && ['exalted', 'own sign'].includes(dig(k))) y.push([pk[k] + ' (Pancha Mahapurusha)', k + ' strong in a kendra', 'Yes']);
            for (const kh of [1, 4, 7, 10])
                for (const th of [5, 9])
                    if (sg[lord(kh)] == sg[lord(th)] && lord(kh) != lord(th)) y.push(['ராஜ யோகம் / Raja yoga', 'Kendra lord ' + lord(kh) + ' with trikona lord ' + lord(th), 'Yes']);
            if (['Mars', 'Mercury', 'Jupiter', 'Venus', 'Saturn'].every(k => ![ms, (ms + 1) % 12, (ms + 11) % 12].includes(sg[k]))) y.push(['கேமத்துரும தோஷம் / Kemadruma', 'No planet beside the Moon: mental restlessness, ups and downs in support', 'Dosha']);
            const ar = ['Sun', 'Moon', 'Mars', 'Mercury', 'Jupiter', 'Venus', 'Saturn'].map(k => n360(R.P[k].l - R.P.Rahu.l));
            if (ar.every(a => a < 180) || ar.every(a => a > 180)) y.push(['காலசர்ப்ப தோஷம் / Kala Sarpa', 'All planets hemmed between Rahu and Ketu', 'Dosha']);
            if ([1, 2, 4, 7, 8, 12].includes(hs.Mars)) y.push(['செவ்வாய் தோஷம் / Mars (Kuja) dosha', 'Mars in house ' + hs.Mars + ' from Lagna', 'Dosha']);
            const ts = Math.floor(sidLon('Saturn', now) / 30);
            if ([(ms + 11) % 12, ms, (ms + 1) % 12].includes(ts)) y.push(['ஏழரைச் சனி / Sade Sati (running now)', 'Transit Saturn in ' + RAE[ts] + ' near natal Moon', 'Dosha']);
            if (!y.length) y.push(['—', 'No major classical yoga/dosha detected by the rules coded here', '—']);
            const ctx = 'Lagna (ascendant): ' + RAE[ls] + ' ' + (R.lg % 30).toFixed(1) + '°. Moon rasi: ' + RAE[ms] + ', nakshatra ' + NKE[nak(R.P.Moon.l).i] + ' pada ' + nak(R.P.Moon.l).pada + '. Weekday: ' + VA[R.wd] + ', tithi no. ' + R.ti + '/30 (1-15 shukla, 16-30 krishna), karana ' + R.ka + ', nithya yoga ' + R.yg + '.\nPlanets: ' +
                Object.keys(R.P).map(k => PT[k] + '(' + k + '): ' + RAE[sg[k]] + ', house ' + hs[k] + ', ' + NKE[nak(R.P[k].l).i] + (dig(k) ? ', ' + dig(k) : '') + (R.P[k].r && k != 'Rahu' && k != 'Ketu' ? ', retrograde' : '')).join('; ') +
                '.\nHouses: ' + [...Array(12)].map((_, i) => {
                    const h = i + 1,
                        L = lord(h),
                        oc = Object.keys(R.P).filter(k => hs[k] == h);
                    return 'H' + h + ' ' + RAE[(ls + i) % 12] + ' lord ' + L + ' in H' + hs[L] + (oc.length ? ' [occupied by ' + oc.join(',') + ']' : '')
                }).join('; ') +
                '.\nYogas/doshas found: ' + y.map(a => a[0]).join('; ') + '.';
            return {
                ls,
                sg,
                hs,
                lord,
                dig,
                y,
                ctx,
                now
            }
        }

        /* ===== PREDICTION ENGINE (free API: Gemini / OpenAI-compatible) ===== */
        const SYS = `You are a senior Vedic (Jyotisha) astrologer from Tamil Nadu writing a personal horoscope book. RULES: 1) Write ONLY in correct, natural, literary-but-simple Tamil script, like a native Tamil astrologer. Use standard Tamil names: சூரியன், சந்திரன், செவ்வாய், புதன், குரு, சுக்கிரன், சனி, ராகு, கேது; மேஷம், ரிஷபம், மிதுனம், கடகம், சிம்மம், கன்னி, துலாம், விருச்சிகம், தனுசு, மகரம், கும்பம், மீனம்; use Tamil nakshatra names; houses as "1-ஆம் வீடு" or பாவம். 2) Use ONLY the chart facts supplied. Never invent, change or guess any placement, house, lord, yoga or date. 3) No markdown, no symbols, no bullets, no numbering, no headings, no English words. 4) Write 4 to 6 paragraphs separated by a blank line, 350 to 450 words. 5) Tone: warm, respectful, practical. Mention strengths first, then cautions with simple remedies. Never state death or serious illness as certain.`;
        let ab = null,
            LAST = null;
        const sleep = ms => new Promise(r => setTimeout(r, ms));
        const HT = {
            1: 'உடல்நலம், தோற்றம், ஆளுமை',
            2: 'குடும்பம், பேச்சு, சேமிப்பு',
            3: 'தைரியம், சகோதரர்கள், முயற்சி',
            4: 'தாய், வீடு, வாகனம், கல்வி',
            5: 'குழந்தைகள், அறிவு, பூர்வ புண்ணியம்',
            6: 'கடன், நோய், எதிரிகள்',
            7: 'திருமணம், வாழ்க்கைத் துணை, கூட்டாண்மை',
            8: 'ஆயுள், திடீர் மாற்றங்கள், மறைவான விஷயங்கள்',
            9: 'பாக்கியம், தந்தை, உயர்கல்வி',
            10: 'தொழில், கௌரவம், சமூக நிலை',
            11: 'வருமானம், லாபம், நண்பர்கள்',
            12: 'செலவு, வெளிநாடு, தூக்கம், ஆன்மிகம்'
        };
        const PN = {
            Sun: 'அதிகாரம், தன்னம்பிக்கை',
            Moon: 'மனம், உணர்வு',
            Mars: 'தைரியம், செயல்திறன்',
            Mercury: 'அறிவு, பேச்சுத்திறன், வணிகம்',
            Jupiter: 'ஞானம், அருள், நல்வாய்ப்பு',
            Venus: 'சுகம், கலை, அன்பு',
            Saturn: 'உழைப்பு, பொறுமை, தாமதம்',
            Rahu: 'திடீர் முன்னேற்றம், வெளிநாட்டுத் தொடர்பு',
            Ketu: 'ஆன்மிகம், பற்றின்மை'
        };
        const DG = {
            exalted: 'உச்சம் பெற்று மிகுந்த பலத்துடன்',
            debilitated: 'நீசம் பெற்று பலம் குறைந்து',
            'own sign': 'ஆட்சி பெற்று பலத்துடன்'
        };
        const Q = h => [1, 4, 5, 7, 9, 10, 11].includes(h) ? 2 : [2, 3].includes(h) ? 1 : 0;
        const QQ = (A, k) => Math.max(0, Math.min(2, Q(A.hs[k]) + (['exalted', 'own sign'].includes(A.dig(k)) ? 1 : A.dig(k) == 'debilitated' ? -1 : 0)));
        const NYG = 'விஷ்கம்பம்,பிரீதி,ஆயுஷ்மான்,சௌபாக்யம்,சோபனம்,அதிகண்டம்,சுகர்மம்,திருதி,சூலம்,கண்டம்,விருத்தி,துருவம்,வியாகாதம்,ஹர்ஷணம்,வஜ்ரம்,சித்தி,வியதீபாதம்,வரீயான்,பரிகம்,சிவம்,சித்தம்,சாத்தியம்,சுபம்,சுக்லம்,பிரம்மம்,ஐந்திரம்,வைத்ருதி'.split(',');
        const QP = ['சில தடைகளுக்குப் பின் முன்னேற்றம் தரும்; பொறுமையும் பரிகாரமும் உதவும்', 'மிதமான நற்பலன்களைத் தரும்', 'சிறப்பான நற்பலன்களைத் தரும்'];
        const QB = ['கவனமாகச் செயல்பட வேண்டிய காலம்', 'மிதமான பலன்கள் தரும் காலம்', 'நன்மைகள் மிகுந்த காலம்'];
        const YT = [
            ['கஜகேசரி', 'புகழ், அறிவு, சமூக மதிப்பு தரும் சிறந்த யோகம்.', ''],
            ['புத ஆதித்ய', 'கூர்மையான அறிவும் திறமையும் தரும்.', ''],
            ['சந்திர மங்கள', 'பொருளீட்டும் திறனையும் துணிவையும் தரும்.', ''],
            ['Pancha', 'தொழிலிலும் வாழ்விலும் உயர்வு தரும் மகாபுருஷ யோகம்.', ''],
            ['ராஜ யோகம்', 'அதிகாரம், பதவி, செல்வாக்கு தரும் யோகம்.', ''],
            ['கேமத்துரும', 'மன அமைதிக்கும் உறவுகளின் ஆதரவுக்கும் சில காலம் முயற்சி தேவைப்படும்.', 'திங்கள்கிழமை விரதம், பௌர்ணமி அம்மன் வழிபாடு, தியானம்.'],
            ['காலசர்ப்ப', 'வாழ்வில் ஏற்ற இறக்கங்களுக்குப் பின் உறுதியான முன்னேற்றம் ஏற்படும்.', 'ராகு-கேது பூஜை (காளஹஸ்தி/திருநாகேஸ்வரம்), செவ்வாய் ராகு காலத்தில் துர்க்கை தீபம், நாகர் வழிபாடு.'],
            ['செவ்வாய் தோஷம்', 'திருமணப் பொருத்தத்தில் செவ்வாய் நிலையைப் பார்த்து இணைப்பது நல்லது.', 'செவ்வாய்க்கிழமை முருகன் வழிபாடு, சிவப்பு பருப்பு தானம், தகுந்த ஜாதகப் பொருத்தம்.'],
            ['ஏழரைச்', 'பொறுப்புகளும் உழைப்பும் கூடும் காலம்; பொறுமையால் வெற்றி கிட்டும்.', 'சனிக்கிழமை எள் தீபம், சனீஸ்வரர்/அனுமன் வழிபாடு, முதியோருக்கு உதவி.']
        ];

        function houseText(A, R, h) {
            const L = A.lord(h),
                oc = Object.keys(R.P).filter(k => A.hs[k] == h);
            let t = h + 'ஆம் வீடு (' + RA[(A.ls + h - 1) % 12] + ') ' + HT[h] + ' ஆகியவற்றைக் குறிக்கிறது. இதன் அதிபதி ' + PT[L] + ' ' + A.hs[L] + 'ஆம் வீட்டில் ' + RA[A.sg[L]] + ' ராசியில் ' + (DG[A.dig(L)] || '') + ' அமைந்துள்ளதால் இத்துறை ' + QP[QQ(A, L)] + '.';
            if (oc.length) t += ' இவ்வீட்டில் ' + oc.map(k => PT[k]).join(', ') + ' இருப்பதால் ' + oc.map(k => PN[k]).join('; ') + ' தொடர்பான தாக்கமும் காணப்படும்.';
            return t
        }

        function karakaText(A, k, role) {
            return role + ' ' + PT[k] + ' ' + A.hs[k] + 'ஆம் வீட்டில் ' + RA[A.sg[k]] + ' ராசியில் ' + (DG[A.dig(k)] || '') + ' இருப்பதால் ' + PN[k] + ' தொடர்பான விஷயங்கள் ' + QP[QQ(A, k)] + '.'
        }

        function panchBase(R, A) {
            const mn = nak(R.P.Moon.l),
                ms = A.sg.Moon,
                tn = R.ti <= 15 ? 'சுக்ல பட்சம் ' + (R.ti == 15 ? 'பௌர்ணமி' : TI[R.ti - 1]) : 'கிருஷ்ண பட்சம் ' + (R.ti == 30 ? 'அமாவாசை' : TI[R.ti - 16]);
            return 'நீங்கள் ' + VA[R.wd] + 'க்கிழமை, ' + tn + ' திதியில், ' + R.ka + ' கரணத்தில், ' + (NYG[YG.indexOf(R.yg)] || R.yg) + ' நித்திய யோகத்தில் பிறந்தவர். உங்கள் ஜென்ம நட்சத்திரம் ' + NK[mn.i] + ' (' + mn.pada + 'ஆம் பாதம்); ராசி ' + RA[ms] + ', ராசி அதிபதி ' + LORD[ms] + '. லக்கினம் ' + RA[A.ls] + ', லக்கின அதிபதி ' + LORD[A.ls] + '. ' + PT.Moon + ' ' + A.hs.Moon + 'ஆம் வீட்டில் இருப்பதால் மனம், உணர்வு, தாய் தொடர்பான விஷயங்கள் ' + QP[QQ(A, 'Moon')] + '.'
        }

        function yogaBase(A) {
            return A.y.map(a => {
                const t = YT.find(x => a[0].includes(x[0]));
                return t ? '• ' + a[0] + ': ' + t[1] + (t[2] ? ' பரிகாரம்: ' + t[2] : '') : null
            }).filter(Boolean).join('\n') || 'முக்கிய தோஷங்கள் எதுவும் கண்டறியப்படவில்லை; ஜாதகம் பொதுவாக சீரான அமைப்புடையது.'
        }

        function dashaBase(A, d) {
            const L = d.L,
                own = [...Array(12)].map((_, i) => i + 1).filter(h => A.lord(h) == L);
            let t = PT[L] + ' தசை ' + fd(d.st) + ' முதல் ' + fd(d.en) + ' வரை (' + d.y + ' ஆண்டுகள்). ' + PT[L] + ' ' + A.hs[L] + 'ஆம் வீட்டில் ' + RA[A.sg[L]] + ' ராசியில் ' + (DG[A.dig(L)] || '') + ' அமைந்துள்ளதால் இந்த தசை ' + QP[QQ(A, L)] + '.';
            if (own.length) t += ' இவர் ' + own.join(', ') + 'ஆம் வீடுகளுக்கு அதிபதி என்பதால் ' + own.map(h => HT[h]).join('; ') + ' தொடர்பான பலன்கள் முன்னிலை பெறும்.';
            else t += ' நிழல் கிரகமாகையால் ' + PN[L] + ' தொடர்பான மாற்றங்கள் ஏற்படும்.';
            return t + '\n\nபுக்தி வாரியான பலன்:\n' + bhuktis(d).map(b => {
                const o = [...Array(12)].map((_, i) => i + 1).filter(h => A.lord(h) == b.L);
                return '• ' + fd(b.st) + ' – ' + fd(b.en) + ' ' + PT[b.L] + ' புக்தி: ' + QB[QQ(A, b.L)] + (o.length ? ' (' + HT[o[0]] + ' தொடர்பானவை)' : '') + '.'
            }).join('\n')
        }

        function favBase(A, ds) {
            const sets = {
                    'திருமணம்': [A.lord(7), 'Venus', 'Jupiter'],
                    'தொழில் முன்னேற்றம்': [A.lord(10), 'Sun'],
                    'வீடு, நிலம் வாங்குதல்': [A.lord(4), 'Mars']
                },
                all = [];
            ds.forEach(d => bhuktis(d).forEach(b => {
                if (b.en > A.now && b.st < A.now + 15 * 365.25) all.push({
                    ...b,
                    m: d.L
                })
            }));
            return Object.keys(sets).map(k => {
                const m = all.filter(b => (sets[k].includes(b.L) || sets[k].includes(b.m)) && QQ(A, b.L) > 0).slice(0, 5);
                return '• ' + k + ': ' + (m.length ? m.map(b => fd(b.st) + ' – ' + fd(b.en) + ' (' + PT[b.m] + '/' + PT[b.L] + ')').join('; ') : 'அடுத்த 15 ஆண்டுகளில் தெளிவான உகந்த காலம் இல்லை; முயற்சியுடன் திட்டமிடவும்')
            }).join('\n') + '\n\nகுறிப்பு: பலன்கள் தசா-புக்தி அடிப்படையிலானவை; முக்கிய முடிவுகளுக்கு கோசார நிலையையும் கவனிக்கவும்.'
        }

        function baseTexts(R, A, gender, ds) {
            const T = (hh, ks) => hh.map(h => houseText(A, R, h)).join('\n\n') + '\n\n' + ks.map(([k, r]) => karakaText(A, k, r)).join(' '),
                mn = nak(R.P.Moon.l);
            const B = [panchBase(R, A),
                'உங்கள் ஜென்ம நட்சத்திரம் ' + NK[mn.i] + ' (' + mn.pada + 'ஆம் பாதம்). இதன் அதிபதி ' + PT[DL[mn.i % 9]] + '; உங்கள் வாழ்க்கை இந்த கிரகத்தின் தசையுடன் தொடங்கியது. சந்திரன் ' + RA[A.sg.Moon] + ' ராசியில் இருப்பதால் ராசி அதிபதி ' + LORD[A.sg.Moon] + ' உங்கள் மன இயல்பில் முக்கிய பங்கு வகிக்கிறார்.',
                T([1], [
                    ['Moon', 'மனக்காரகன்']
                ]), T([2, 11, 12], [
                    ['Jupiter', 'தனகாரகன்']
                ]), T([4], [
                    ['Mars', 'பூமிகாரகன்'],
                    ['Moon', 'மாதுர்காரகன்']
                ]), T([4, 5, 3], [
                    ['Mercury', 'கல்விக்காரகன்']
                ]), T([10], [
                    ['Sun', 'தொழில்காரகன்'],
                    ['Saturn', 'கர்மகாரகன்']
                ]),
                T([7], [
                    [gender == 'Male' ? 'Venus' : 'Jupiter', 'களத்திரகாரகன்']
                ]), T([5], [
                    ['Jupiter', 'புத்திரகாரகன்'],
                    ['Mercury', 'புத்திகாரகன்']
                ]), T([1, 6, 8], [
                    ['Sun', 'ஆரோக்கியகாரகன்']
                ]), T([9], [
                    ['Jupiter', 'பாக்கியகாரகன்']
                ]), T([3, 9, 12], [
                    ['Rahu', 'வெளிநாட்டுக் காரகன்']
                ]), yogaBase(A)
            ];
            ds.forEach(d => B.push(dashaBase(A, d)));
            B.push(favBase(A, ds));
            return B.map(x => x.replace(/ {2,}/g, ' '))
        }

        function sections(R, A, name, gender, ds) {
            const rl = L => [...Array(12)].map((_, i) => i + 1).filter(h => A.lord(h) == L).join('/') || 'none';
            const S = [
                ['பஞ்சாங்க பலன்கள் / Panchanga Palan', 'Explain the effect of the birth weekday, tithi, karana, nithya yoga, Moon rasi and nakshatra on nature and life.'],
                ['ஜன்ம நட்சத்திர பலன் / Birth Star', 'Explain the birth nakshatra and pada: its ruling deity, nature, strengths, weaknesses, suitable names/likes, and the Moon sign lord.'],
                ['தோற்றம், சுபாவம் / Appearance & Character', 'Explain physical appearance, temperament, habits and personality from the Lagna, Lagna lord, its placement and the Moon.'],
                ['செல்வம், வருமானம், செலவுகள் / Wealth, Income & Expenses', 'Explain wealth, sources of income, savings and expenses using houses 2, 11, 12, their lords, Jupiter and Venus.'],
                ['சொத்து, வீடு, வாகனம், தாய் / Property, Home & Mother', 'Explain land, house, vehicles, comforts and mother using house 4, its lord, Moon, Mars and Venus.'],
                ['கல்வி, சகோதரர்கள் / Education & Siblings', 'Explain education and learning (houses 4, 5, Mercury, Jupiter) and siblings, courage and efforts (house 3, Mars).'],
                ['தொழில் / Career', 'Explain suitable career fields, growth, job vs business and status using house 10, its lord, Sun, Saturn and planets in the 10th.'],
                ['திருமண வாழ்க்கை / Marriage', 'The native is ' + gender + '. Explain marriage timing tendency, spouse nature and married life using house 7, its lord, Venus, Jupiter and Mars dosha if listed.'],
                ['சந்ததி, மனம் / Children & Mind', 'Explain children (house 5, Jupiter) and mental nature, intelligence and emotions (Moon, Mercury).'],
                ['உடல்நலம் / Health', 'Explain health tendencies from houses 1, 6, 8 and planets there. Keep it gentle and suggest lifestyle and food care.'],
                ['பாக்கியம், ஆன்மீகம் / Fortune & Spirituality', 'Explain fortune, luck, father, dharma, pilgrimage and spiritual progress using house 9, its lord and Jupiter.'],
                ['வெளிநாடு, பயணம் / Foreign & Travel', 'Explain travel, foreign settlement or work chances using houses 3, 9, 12, their lords and Rahu.']
            ];
            const hl = ['Sun', 'Moon', 'Mars', 'Mercury', 'Jupiter', 'Venus', 'Saturn'].filter(k => A.dig(k) == 'exalted' || A.dig(k) == 'own sign');
            S.push(['யோகங்கள், தோஷங்கள் & பரிகாரங்கள் / Yogas, Doshas & Remedies', 'Explain each yoga and dosha found (if none, say the chart is largely free of major doshas) and give specific pariharam: temple and deity, mantra, weekday fasting, charity. Strong planets: ' + (hl.join(', ') || 'none') + '.']);
            ds.forEach(d => {
                const L = d.L;
                S.push([PT[L] + ' தசா பலன்கள் (' + fd(d.st) + ' – ' + fd(d.en) + ')', 'Dasha of ' + L + ' (' + d.y + ' years). ' + L + ' rules houses [' + rl(L) + '], sits in house ' + A.hs[L] + ' ' + A.dig(L) + '. Bhuktis: ' + bhuktis(d).map(b => b.L + ' ' + fd(b.st) + ' to ' + fd(b.en) + ' (rules houses ' + rl(b.L) + ', sits in house ' + A.hs[b.L] + ')').join('; ') + '. First one paragraph on the overall dasha, then one short paragraph per bhukti in order with its dates: career, money, family, health, best and hardest phases.'])
            });
            const up = [];
            ds.forEach(d => bhuktis(d).forEach(b => {
                if (b.en > A.now && b.st < A.now + 15 * 365.25) up.push(b.L + ' ' + fd(b.st) + ' to ' + fd(b.en) + ' (sits in house ' + A.hs[b.L] + ', rules houses ' + rl(b.L) + ')')
            }));
            S.push(['உகந்த காலங்கள் / Favourable Periods', 'Using ONLY these upcoming dasha-bhukti periods: ' + up.join('; ') + '. Say which periods suit marriage, career change or promotion, buying land or building a house, and which need caution.']);
            return S
        }
        async function llm(user, signal) {
            const pv = $('pv').value,
                key = $('ak').value.trim(),
                model = $('am').value.trim();
            if (!key) throw Error('API key is empty (open Admin settings).');
            let url, opt, get;
            if (pv == 'gemini') {
                url = 'https://generativelanguage.googleapis.com/v1beta/models/' + model + ':generateContent?key=' + encodeURIComponent(key);
                opt = {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({
                        systemInstruction: {
                            parts: [{
                                text: SYS
                            }]
                        },
                        contents: [{
                            role: 'user',
                            parts: [{
                                text: user
                            }]
                        }],
                        generationConfig: {
                            temperature: .35,
                            maxOutputTokens: 6000
                        }
                    })
                };
                get = j => (j.candidates?.[0]?.content?.parts || []).map(p => p.text || '').join('')
            } else {
                url = $('ub').value.trim().replace(/\/+$/, '') + '/chat/completions';
                opt = {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        Authorization: 'Bearer ' + key
                    },
                    body: JSON.stringify({
                        model,
                        temperature: .35,
                        max_tokens: 4000,
                        messages: [{
                            role: 'system',
                            content: SYS
                        }, {
                            role: 'user',
                            content: user
                        }]
                    })
                };
                get = j => j.choices?.[0]?.message?.content || ''
            }
            const r = await fetch(url, {
                ...opt,
                signal
            });
            if (r.status == 429 || r.status >= 500) {
                const e = Error('HTTP ' + r.status);
                e.retry = 1;
                throw e
            }
            if (!r.ok) throw Error('HTTP ' + r.status + ': ' + (await r.text()).slice(0, 300));
            return get(await r.json())
        }
        const clean = t => t.replace(/[#*`_>~|]+/g, '').replace(/^\s*(?:[-•]|\d+[.)])\s+/gm, '').replace(/[ \t]+\n/g, '\n').replace(/\n{3,}/g, '\n\n').trim();
        const good = t => {
            const ta = (t.match(/[\u0B80-\u0BFF]/g) || []).length,
                lt = (t.match(/\p{L}/gu) || []).length;
            return ta >= 500 && ta / lt > .9
        };
        async function job(user, sig) {
            for (let a = 0; a < 3; a++) {
                try {
                    const t = clean(await llm(user, sig));
                    if (good(t)) return t
                } catch (e) {
                    if (e.name == 'AbortError' || !e.retry) throw e;
                    await sleep(4000 * (a + 1))
                }
                await sleep(800)
            }
            return null
        }

        function save() {
            try {
                localStorage.setItem('aar', JSON.stringify(['pv', 'ak', 'am', 'ub'].map(i => $(i).value)))
            } catch (e) {}
        }
        try {
            const c = JSON.parse(localStorage.getItem('aar'));
            ['pv', 'ak', 'am', 'ub'].forEach((i, k) => c && c[k] && ($(i).value = c[k]))
        } catch (e) {}
        ['pv', 'ak', 'am', 'ub'].forEach(i => $(i).onchange = $(i).oninput = save);
        $('pv').onchange = () => {
            $('am').value = $('pv').value == 'gemini' ? 'gemini-2.5-flash' : 'llama-3.3-70b-versatile';
            save()
        };
        async function runAll() {
            const {
                R,
                A,
                name,
                gender,
                ds
            } = LAST, S = sections(R, A, name, gender, ds), B = baseTexts(R, A, gender, ds), useAI = !!$('ak').value.trim(), n = S.length, res = [], t0 = Date.now();
            let done = 0,
                nxt = 0,
                fatal = null,
                fails = 0,
                lastErr = '';
            ab = new AbortController();
            const sig = ab.signal;
            $('err').textContent = '';
            $('preds').style.display = 'none';
            $('ld').style.display = 'block';
            const prog = cur => {
                const p = Math.round(done / n * 100),
                    el = (Date.now() - t0) / 1000,
                    eta = done ? Math.ceil(el / done * (n - done) / 60) : 0;
                $('lb').style.width = p + '%';
                $('ln').textContent = done + ' / ' + n + ' பகுதிகள்';
                $('lp').textContent = p + '%';
                $('le').textContent = done && done < n ? 'மீதம் ≈ ' + (eta < 1 ? '1 நிமிடத்திற்குள்' : eta + ' நிமிடம்') : '';
                if (cur) $('lc').textContent = 'தற்போது: ' + cur
            };
            prog(S[0][0]);
            const worker = async () => {
                while (nxt < n && !fatal) {
                    const i = nxt++;
                    let t = null;
                    if (useAI) {
                        try {
                            t = await job('Person: ' + name + ' (' + gender + ').\nCHART FACTS:\n' + A.ctx + '\n\nVERIFIED TAMIL BASE TEXT (keep every fact, house, planet and date exactly):\n' + B[i] + '\n\nTASK: ' + S[i][1] + '\nRewrite and expand the base text into fluent, formal Tamil of 300-450 words. Do not add or change any placement.', sig)
                        } catch (e) {
                            if (e.name == 'AbortError') {
                                if (!fatal) fatal = e;
                                return
                            }
                            lastErr = e.message
                        }
                    }
                    if (!t) {
                        t = B[i];
                        if (useAI) fails++
                    }
                    res[i] = t;
                    done++;
                    prog(S[Math.min(nxt, n - 1)][0])
                }
            };
            await Promise.all([worker(), worker(), worker()]);
            if (fatal) {
                $('ld').style.display = 'none';
                $('err').textContent = fatal.name == 'AbortError' ? 'நிறுத்தப்பட்டது.' : 'பலன்களை உருவாக்க இயலவில்லை: ' + fatal.message + '\n(Admin settings → API key / model சரிபார்க்கவும்)';
                return
            }
            $('preds').innerHTML = '<section class="panel"><h2>Predictions / பலன்கள்</h2></section>' + S.map((s, i) => res[i] ? '<section class="panel pred"><h2>' + s[0] + '</h2><div class="pt">' + res[i].split(/\n\n+/).map(p => '<p>' + p.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/\n/g, '<br>') + '</p>').join('') + '</div></section>' : '').join('');
            const miss = 0;
            $('ld').style.display = 'none';
            $('preds').style.display = 'block';
            $('err').textContent = fails ? 'Admin: ' + fails + ' section(s) used built-in text (API failed or output was not clean Tamil). ' + lastErr : '';
            $('preds').scrollIntoView({
                behavior: 'smooth'
            })
        }
        $('stop').onclick = () => ab && ab.abort();

        function render(R, name, place, date, time, gender) {
            const mo = R.P.Moon.l,
                mn = nak(mo),
                sn = nak(R.P.Sun.l),
                ls = Math.floor(R.lg / 30),
                ms = Math.floor(mo / 30),
                ln = nak(R.lg),
                A = analyse(R);
            const tn = R.ti <= 15 ? 'சுக்ல பக்ஷம் — ' + (R.ti == 15 ? 'பௌர்ணமி' : TI[R.ti - 1]) : 'கிருஷ்ண பக்ஷம் — ' + (R.ti == 30 ? 'அமாவாசை' : TI[R.ti - 16]);
            const rows = [
                ['Name / பெயர்', name],
                ['Date / Time', date + ' · ' + time],
                ['Place / இடம்', place],
                ['Ayanamsa / அயனாம்சம்', dms(ayan(R.jd)) + ' (Lahiri)'],
                ['Lagna / லக்கினம்', RA[ls] + ' / ' + RAE[ls] + ' · ' + dms(R.lg % 30) + ' · ' + NK[ln.i] + ' ' + ln.pada],
                ['Lagna lord / அதிபதி', LORD[ls]],
                ['Rasi / ராசி', RA[ms] + ' / ' + RAE[ms] + ' — ' + LORD[ms]],
                ['Nakshatra / நட்சத்திரம்', NK[mn.i] + ' (' + NKE[mn.i] + ') — Pada ' + mn.pada],
                ['Tithi / திதி', tn],
                ['Karana / கரணம்', R.ka],
                ['Nithya Yoga / யோகம்', R.yg],
                ['Vara / கிழமை', VA[R.wd]],
                ['Sun / சூரியன்', RA[Math.floor(R.P.Sun.l / 30)] + ' — ' + NK[sn.i]]
            ];
            $('prof').innerHTML = rows.map(r => '<tr><th style="width:34%">' + r[0] + '</th><td>' + r[1] + '</td></tr>').join('');
            const nv = {};
            for (const k in R.P) nv[k] = Math.floor(R.P[k].l * 9 / 30) % 12;
            chart($('d1'), A.sg, ls, 'ராசி<br>D1');
            chart($('d9'), nv, Math.floor(R.lg * 9 / 30) % 12, 'நவாம்சம்<br>D9');
            $('pl_t').innerHTML = '<tr><th>Planet / கிரகம்</th><th>Longitude</th><th>Rasi</th><th>House</th><th>In sign</th><th>Nakshatra</th><th>Pada</th><th>Navamsa</th></tr>' + [
                ['Lagna', R.lg]
            ].concat(Object.keys(R.P).map(k => [k, R.P[k].l])).map(([k, l]) => {
                const n = nak(l);
                return '<tr><td>' + (k === 'Lagna' ? 'லக்கினம்' : PT[k]) + (R.P[k] && R.P[k].r && k !== 'Rahu' && k !== 'Ketu' ? ' (வ)' : '') + '</td><td>' + dms(l) + '</td><td>' + RA[Math.floor(l / 30)] + '</td><td>' + (k === 'Lagna' ? 1 : A.hs[k]) + '</td><td>' + dms(l % 30) + '</td><td>' + NK[n.i] + '</td><td>' + n.pada + '</td><td>' + RA[Math.floor(l * 9 / 30) % 12] + '</td></tr>'
            }).join('');
            $('refnote').textContent = '(வ) = வக்ரம் / retrograde. Rahu = mean node. Houses are whole-sign from Lagna.';
            $('yg').innerHTML = '<tr><th>Yoga / Dosha</th><th>Reason</th><th>Type</th></tr>' + A.y.map(a => '<tr><td>' + a[0] + '</td><td>' + a[1] + '</td><td>' + a[2] + '</td></tr>').join('');
            const ds = dashas(mo, R.jd);
            $('ds').innerHTML = '<tr><th>Mahadasha / தசை</th><th>Start</th><th>End</th><th>Years</th></tr>' + ds.map(d => '<tr' + (A.now >= d.st && A.now < d.en ? ' class="hl"' : '') + '><td>' + PT[d.L] + ' / ' + d.L + '</td><td>' + fd(d.st) + '</td><td>' + fd(d.en) + '</td><td>' + d.y + '</td></tr>').join('');
            $('bh').innerHTML = ds.map(d => '<div><b>' + PT[d.L] + '</b><table>' + bhuktis(d).map(b => '<tr' + (A.now >= b.st && A.now < b.en ? ' class="hl"' : '') + '><td>' + PT[b.L] + '</td><td>' + fd(b.st) + '</td><td>' + fd(b.en) + '</td></tr>').join('') + '</table></div>').join('');
            $('cvn').textContent = name;
            $('report').style.display = 'block';
            $('report').scrollIntoView({
                behavior: 'smooth'
            });
            LAST = {
                R,
                A,
                name,
                gender,
                ds
            };
            runAll()
        }

        $('f').onsubmit = e => {
            e.preventDefault();
            $('err').textContent = '';
            if (ab) ab.abort();
            try {
                if (typeof Astronomy === 'undefined') throw Error('astronomy-engine failed to load (check internet / CDN).');
                const name = $('nm').value.trim(),
                    place = $('pl').value.trim(),
                    [y, mo, d] = $('dt').value.split('-').map(Number);
                let h = parseInt($('th').value, 10);
                const mi = parseInt($('tmin').value, 10) || 0,
                    ap = $('ampm').value;
                if (isNaN(h) || h < 1 || h > 12) throw Error('Please enter a valid hour (1–12).');
                if (mi < 0 || mi > 59) throw Error('Please enter valid minutes (0–59).');
                if (ap === 'AM' && h === 12) h = 0;
                else if (ap === 'PM' && h !== 12) h += 12;
                const ll = CITY[place.toLowerCase()];
                if (!ll) throw Error('"' + place + '" is not in the available city list. Please pick a nearby city from the suggestions.');
                const R = compute(y, mo, d, h, mi, 0, 5.5, ll[0], ll[1]);
                render(R, name, place, $('dt').value, String($('th').value).padStart(2, '0') + ':' + String(mi).padStart(2, '0') + ' ' + ap, $('gn').value)
            } catch (x) {
                $('err').textContent = x.message
            }
        };
    </script>
</body>

</html>