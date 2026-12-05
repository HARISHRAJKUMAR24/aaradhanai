const boot = JSON.parse(document.getElementById("astroConfig").textContent);

function renderPrediction(root, value) {
    root.replaceChildren();
    const inline = (parent, text) => {
        const pattern = /(\*\*[^*\n]+\*\*|__[^_\n]+__|\*[^*\n]+\*|`[^`\n]+`)/g;
        let last = 0;
        for (const match of text.matchAll(pattern)) {
            parent.append(document.createTextNode(text.slice(last, match.index)));
            const token = match[0];
            const bold = token.startsWith('**') || token.startsWith('__');
            const node = document.createElement(bold ? 'strong' : token.startsWith('`') ? 'code' : 'em');
            node.textContent = token.slice(bold ? 2 : 1, bold ? -2 : -1);
            parent.append(node);
            last = match.index + token.length;
        }
        parent.append(document.createTextNode(text.slice(last)));
    };
    let list = null,
        paragraph = null;
    for (const raw of String(value).split(/\r?\n/)) {
        const line = raw.trim();
        if (!line) {
            list = paragraph = null;
            continue;
        }
        const heading = line.match(/^#{1,6}\s+(.+)$/);
        const bullet = line.match(/^([-*+]|\d+[.)])\s+(.+)$/);
        if (heading || /^([-*_])\1{2,}$/.test(line)) {
            list = paragraph = null;
            const node = document.createElement(heading ? 'h3' : 'hr');
            if (heading) inline(node, heading[1]);
            root.append(node);
        } else if (bullet) {
            paragraph = null;
            const tag = /^\d/.test(bullet[1]) ? 'OL' : 'UL';
            if (!list || list.tagName !== tag) {
                list = document.createElement(tag);
                root.append(list);
            }
            const item = document.createElement('li');
            inline(item, bullet[2]);
            list.append(item);
        } else {
            list = null;
            if (!paragraph) {
                paragraph = document.createElement('p');
                root.append(paragraph);
            } else paragraph.append(document.createElement('br'));
            inline(paragraph, line);
        }
    }
}

/* ===== CORE ASTRONOMY ===== */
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
    return {
        i,
        pada: Math.floor((l % s) / (s / 4)) + 1,
        frac: (l % s) / s
    };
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
        };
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
    return {
        jd,
        P,
        lg,
        ti,
        ka,
        yg: YG[Math.floor(n360(sn + m) / (360 / 27))],
        wd: new Date(Date.UTC(y, mo - 1, d)).getUTCDay()
    };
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
const HOME = [
    [0, 1], [0, 2], [0, 3], [1, 3], [2, 3], [3, 3],
    [3, 2], [3, 1], [3, 0], [2, 0], [1, 0], [0, 0]
];

/* ===== WORLDWIDE LOCATION AUTOCOMPLETE (PHOTON / OSM) ===== */
const cleanText = v => (v || '').trim();

function getLocationDetails(properties) {
    const p = properties || {};
    const city = p.city || p.locality || p.municipality || p.name || p.district || p.county || '';
    const district = p.district || p.county || '';
    const state = p.state || p.province || '';
    const country = p.country || '';

    const unique = [];
    [city, district, state, country].forEach(val => {
        val = cleanText(val);
        if (val && !unique.some(e => e.toLowerCase() === val.toLowerCase())) {
            unique.push(val);
        }
    });

    return {
        city: cleanText(city),
        district: cleanText(district),
        state: cleanText(state),
        country: cleanText(country),
        display: unique.join(', ')
    };
}

function getPlacePriority(feature) {
    const p = feature.properties || {};
    const type = (p.type || '').toLowerCase();
    const osmKey = (p.osm_key || '').toLowerCase();
    const osmValue = (p.osm_value || '').toLowerCase();

    if (type === 'city' || osmValue === 'city') return 100;
    if (type === 'town' || osmValue === 'town') return 90;
    if (osmKey === 'place' && ['city', 'town', 'village'].includes(osmValue)) return 85;
    if (type === 'village' || osmValue === 'village') return 80;
    if (type === 'municipality' || osmValue === 'municipality') return 70;
    return 0;
}

function validCoordinates(feature) {
    const coords = feature.geometry?.coordinates;
    if (!Array.isArray(coords) || coords.length < 2) return false;
    const [lon, lat] = coords;
    return Number.isFinite(lat) && Number.isFinite(lon) && lat >= -90 && lat <= 90 && lon >= -180 && lon <= 180;
}

async function fetchLocations(query, signal) {
    const url = 'https://photon.komoot.io/api/?q=' + encodeURIComponent(query) + '&limit=15';
    const response = await fetch(url, { signal });
    if (!response.ok) throw new Error('Geocoding service unavailable');
    const data = await response.json();

    return (data.features || [])
        .filter(validCoordinates)
        .map(feature => ({ feature, priority: getPlacePriority(feature) }))
        .filter(item => item.priority > 0)
        .sort((a, b) => b.priority - a.priority)
        .map(item => item.feature);
}

function attachLocationAutocomplete(inputEl, onSelect) {
    const wrap = document.createElement('div');
    wrap.className = 'loc-wrap';
    inputEl.parentNode.insertBefore(wrap, inputEl);
    wrap.appendChild(inputEl);
    inputEl.setAttribute('autocomplete', 'off');

    const statusBadge = document.createElement('div');
    statusBadge.className = 'loc-meta';
    statusBadge.hidden = true;

    const listBox = document.createElement('div');
    listBox.className = 'loc-suggestions';
    listBox.setAttribute('role', 'listbox');
    listBox.hidden = true;

    wrap.append(statusBadge, listBox);

    let timer = null;
    let reqController = null;
    let activeIndex = -1;
    let currentItems = [];

    const closeDropdown = () => {
        listBox.hidden = true;
        listBox.replaceChildren();
        activeIndex = -1;
        currentItems = [];
    };

    const setHighlight = idx => {
        const nodes = listBox.querySelectorAll('.loc-item');
        nodes.forEach((n, i) => n.classList.toggle('active', i === idx));
        if (nodes[idx]) nodes[idx].scrollIntoView({ block: 'nearest' });
    };

    const chooseFeature = feature => {
        const [lon, lat] = feature.geometry.coordinates;
        const details = getLocationDetails(feature.properties);
        const label = details.display || details.city || inputEl.value.trim();
        const coords = {
            name: label,
            city: details.city,
            state: details.state,
            country: details.country,
            lat: Number(lat.toFixed(6)),
            lon: Number(lon.toFixed(6))
        };

        inputEl.value = label;
        statusBadge.hidden = true;
        closeDropdown();
        onSelect(coords);
    };

    inputEl.addEventListener('input', () => {
        onSelect(null);
        clearTimeout(timer);
        const q = inputEl.value.trim();

        if (q.length < 2) {
            statusBadge.hidden = true;
            closeDropdown();
            return;
        }

        statusBadge.hidden = false;
        statusBadge.className = 'loc-meta searching';
        statusBadge.textContent = 'Searching city...';

        timer = setTimeout(async () => {
            if (reqController) reqController.abort();
            reqController = new AbortController();
            try {
                const results = await fetchLocations(q, reqController.signal);
                if (inputEl.value.trim() !== q) return;

                listBox.replaceChildren();
                currentItems = results;
                activeIndex = -1;

                if (!results.length) {
                    statusBadge.className = 'loc-meta warn';
                    statusBadge.textContent = 'No city found. Try adding state or country.';
                    const empty = document.createElement('div');
                    empty.className = 'loc-empty';
                    empty.textContent = 'No matching city or town found.';
                    listBox.appendChild(empty);
                    listBox.hidden = false;
                    return;
                }

                statusBadge.hidden = true;
                results.forEach((feature, idx) => {
                    const p = feature.properties || {};
                    const details = getLocationDetails(p);

                    const row = document.createElement('div');
                    row.className = 'loc-item';
                    row.setAttribute('role', 'option');

                    const info = document.createElement('div');
                    const title = document.createElement('strong');
                    title.textContent = details.city || p.name || 'Unknown';
                    const sub = document.createElement('small');
                    sub.textContent = details.display;
                    info.append(title, sub);

                    row.append(info);
                    row.addEventListener('mousedown', e => {
                        e.preventDefault();
                        chooseFeature(feature);
                    });
                    row.addEventListener('mouseenter', () => {
                        activeIndex = idx;
                        setHighlight(idx);
                    });
                    listBox.appendChild(row);
                });

                listBox.hidden = false;
            } catch (err) {
                if (err.name !== 'AbortError') {
                    statusBadge.className = 'loc-meta warn';
                    statusBadge.textContent = 'Location search unavailable. Check connection.';
                    closeDropdown();
                }
            }
        }, 380);
    });

    inputEl.addEventListener('keydown', e => {
        if (listBox.hidden || !currentItems.length) return;
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            activeIndex = (activeIndex + 1) % currentItems.length;
            setHighlight(activeIndex);
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            activeIndex = (activeIndex - 1 + currentItems.length) % currentItems.length;
            setHighlight(activeIndex);
        } else if (e.key === 'Enter' && activeIndex >= 0) {
            e.preventDefault();
            chooseFeature(currentItems[activeIndex]);
        } else if (e.key === 'Escape') {
            closeDropdown();
        }
    });

    document.addEventListener('click', e => {
        if (!wrap.contains(e.target)) closeDropdown();
    });
}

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

const SL = ['Mars', 'Venus', 'Mercury', 'Moon', 'Sun', 'Mercury', 'Venus', 'Mars', 'Jupiter', 'Saturn', 'Saturn', 'Jupiter'],
    EX = { Sun: 0, Moon: 1, Mars: 9, Mercury: 5, Jupiter: 3, Venus: 11, Saturn: 6 };

function analyse(R) {
    const ls = Math.floor(R.lg / 30),
        sg = {},
        hs = {};
    for (const k in R.P) {
        sg[k] = Math.floor(R.P[k].l / 30);
        hs[k] = (sg[k] - ls + 12) % 12 + 1;
    }
    const lord = h => SL[(ls + h - 1) % 12],
        dig = k => EX[k] == null ? '' : sg[k] == EX[k] ? 'exalted' : sg[k] == (EX[k] + 6) % 12 ? 'debilitated' : SL[sg[k]] == k ? 'own sign' : '';
    const ms = sg.Moon,
        y = [],
        now = Date.now() / 864e5 + 2440587.5,
        pk = { Mars: 'Ruchaka', Mercury: 'Bhadra', Jupiter: 'Hamsa', Venus: 'Malavya', Saturn: 'Sasa' };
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
            return 'H' + h + ' ' + RAE[(ls + i) % 12] + ' lord ' + L + ' in H' + hs[L] + (oc.length ? ' [occupied by ' + oc.join(',') + ']' : '');
        }).join('; ') +
        '.\nYogas/doshas found: ' + y.map(a => a[0]).join('; ') + '.';
    return { ls, sg, hs, lord, dig, y, ctx, now };
}

let SYS = '',
    ab = null,
    LAST = null,
    config = null,
    submitted = {},
    selectedCoords = null;
const controls = new Map();

function loadConfig(x) {
    if (!Array.isArray(x.form_config) || !Array.isArray(x.topics_config) || !x.topics_config.length || !(x.system_prompt || x.prompt_config?.system_prompt)) throw Error('Invalid Astro Domain configuration.');
    if (ab) ab.abort();
    config = x;
    SYS = x.system_prompt || x.prompt_config.system_prompt;
    controls.clear();
    selectedCoords = null;
    $('dynamicFields').replaceChildren();
    $('report').style.display = 'none';
    $('domainTitle').textContent = x.general?.name || 'Astro Domain';
    $('reportDomain').textContent = x.general?.name || 'Vedic Horoscope';
    $('domainDesc').textContent = x.general?.short_description || '';
    $('configStatus').textContent = 'Configuration loaded';
    const d = x.design_config || {};
    $('generate').textContent = d.buttonText || 'Generate Prediction';
    $('generate').style.backgroundColor = d.color || '';
    Object.assign($('dynamicFields').style, {
        background: d.background || '',
        color: d.textColor || '',
        fontFamily: d.fontFamily || 'Arial',
        fontSize: (d.fontSize || 14) + 'px',
        gap: (d.gap || 16) + 'px',
        padding: (d.padding || 0) + 'px'
    });
    for (const f of x.form_config) {
        const w = document.createElement('div');
        w.style.gridColumn = Number(f.width) > 1 ? '1 / -1' : '';
        const l = document.createElement('label');
        l.textContent = f.label;
        w.append(l);
        $('dynamicFields').append(w);
        if (['heading', 'description', 'divider'].includes(f.type)) continue;
        if (f.type === 'password') { w.remove(); continue; }
        if (f.type === 'button') {
            $('generate').textContent = f.label;
            continue;
        }
        let n;
        const opts = (f.options || []).map(o => typeof o === 'string' ? o : o.value);
        if (f.type === 'time' && f.format === '12') {
            const r = document.createElement('div');
            r.className = 'time-row';
            const hh = document.createElement('input'),
                mm = document.createElement('input'),
                ap = document.createElement('select');
            for (const [v, min, max, ph] of [[hh, 1, 12, 'HH'], [mm, 0, 59, 'MM']]) {
                v.type = 'number';
                v.min = min;
                v.max = max;
                v.placeholder = ph;
                v.required = !!f.required;
                r.append(v);
            }
            for (const v of ['AM', 'PM']) ap.add(new Option(v, v));
            r.append(ap);
            w.append(r);
            controls.set(f.key, () => hh.value && mm.value ? String(Number(hh.value) % 12 + (ap.value === 'PM' ? 12 : 0)).padStart(2, '0') + ':' + mm.value.padStart(2, '0') : '');
            continue;
        }
        if (f.type === 'radio' && f.choiceStyle !== 'dropdown') {
            const row = document.createElement('div');
            row.style.cssText = 'display:flex;gap:8px;flex-wrap:wrap';
            for (const o of opts) {
                const lab = document.createElement('label'),
                    r = document.createElement('input');
                r.type = 'radio';
                r.name = 'choice_' + f.id;
                r.value = o;
                r.required = !!f.required;
                r.style.width = 'auto';
                lab.style.cssText = 'border:1px solid #eadfce;padding:8px;border-radius:8px';
                lab.append(r, document.createTextNode(' ' + o));
                row.append(lab);
            }
            w.append(row);
            controls.set(f.key, () => row.querySelector(':checked')?.value || '');
            continue;
        }
        if (['select', 'radio', 'multiselect'].includes(f.type)) {
            n = document.createElement('select');
            if (f.type === 'multiselect') n.multiple = true;
            else n.add(new Option('Select', ''));
            opts.forEach(o => n.add(new Option(o, o)));
        } else if (f.type === 'textarea') n = document.createElement('textarea');
        else {
            n = document.createElement('input');
            n.type = ['date', 'time', 'number', 'email', 'tel', 'password', 'range', 'checkbox'].includes(f.type) ? f.type : 'text';
            if (f.type === 'file' || f.type === 'image') throw Error('File fields are not supported in this test.');
        }
        n.required = !!f.required;
        n.disabled = !!f.disabled;
        n.readOnly = !!f.readonly;
        n.placeholder = f.placeholder || (f.type === 'location' ? 'Search birth city (e.g. Thanjavur, Chennai, London)' : '');
        n.value = f.default || '';
        w.append(n);

        if (f.type === 'location') {
            attachLocationAutocomplete(n, coords => {
                selectedCoords = coords;
            });
        }

        controls.set(f.key, () => n.disabled ? undefined : n.multiple ? Array.from(n.selectedOptions, o => o.value) : n.type === 'checkbox' ? n.checked : n.value);
    }
    $('lang').replaceChildren();
    const names = new Intl.DisplayNames(['en'], { type: 'language' });
    for (const code of x.general?.languages || [x.general?.language || 'ta']) $('lang').add(new Option(names.of(code), code));
}

function sections() {
    return config.topics_config.filter(t => t.enabled !== false).map(t => {
        const title = typeof t === 'string' ? t : t.title;
        return [title, title];
    });
}

async function llm(user, signal, languageCode = $('lang').value) {
    const context = JSON.parse(user);
    context.language_code = languageCode;
    const r = await fetch(boot.endpoint, {
        method: 'POST',
        credentials: 'same-origin',
        cache: 'no-store',
        signal,
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ csrf: boot.csrf, context })
    });
    const raw = await r.text();
    let j;
    try { j = JSON.parse(raw); } catch { throw Error('Service temporarily unavailable.'); }
    if (!r.ok || !j.success) throw Error('Service temporarily unavailable.');
    return j.text;
}

async function runAll() {
    const { R, A, name, gender, ds } = LAST;
    const S = sections();
    const dataSnapshot = structuredClone(submitted),
        languageCodeSnapshot = $('lang').value;
    const controller = new AbortController();
    ab = controller;
    const sig = controller.signal;
    $('preds').replaceChildren();
    $('preds').style.display = 'block';
    $('ld').style.display = 'block';
    $('lb').style.width = '0%';
    const active = ds.find(d => A.now >= d.st && A.now < d.en);
    const bh = active && bhuktis(active).find(b => A.now >= b.st && A.now < b.en);
    const saturnHouse = (Math.floor(sidLon('Saturn', A.now) / 30) - Math.floor(R.P.Moon.l / 30) + 12) % 12 + 1;
    const facts = 'Saturn house from natal Moon: ' + saturnHouse + '; Sade Sati active: ' + [12, 1, 2].includes(saturnHouse) + '\n' + A.ctx + '\nDetected rules: ' + JSON.stringify(A.y) + '\nCurrent date (IST): ' + fd(A.now) + '\nCurrent Saturn sign: ' + RAE[Math.floor(sidLon('Saturn', A.now) / 30)] + '\nCurrent dasha: ' + (active ? PT[active.L] + ' ' + fd(active.st) + ' to ' + fd(active.en) : 'Unavailable') + '\nCurrent bhukti: ' + (bh ? PT[bh.L] + ' ' + fd(bh.st) + ' to ' + fd(bh.en) : 'Unavailable') + '\nOnly Saturn transit is calculated; other transit dates are unavailable.';
    try {
        for (let i = 0; i < S.length; i++) {
            if (sig.aborted) break;
            $('lc').textContent = S[i][0];
            const panel = document.createElement('section');
            panel.className = 'panel pred';
            const h = document.createElement('h2');
            h.textContent = S[i][0];
            const body = document.createElement('div');
            body.className = 'pt';
            panel.append(h, body);
            $('preds').append(panel);
            try {
                const vars = {
                    form_data: JSON.stringify(dataSnapshot),
                    calculated_data: facts,
                    selected_topic: S[i][0],
                    current_date: fd(A.now),
                    language: $('lang').selectedOptions[0]?.textContent || 'Tamil'
                };
                const t = await llm(JSON.stringify(vars), sig, languageCodeSnapshot);
                renderPrediction(body, t.trim() || 'No AI response received.');
            } catch (e) {
                if (sig.aborted) break;
                body.textContent = ({ ta: 'இந்தப் பகுதிக்கான பலன் தற்போது கிடைக்கவில்லை. மற்ற பகுதிகளைப் படிக்கலாம்.', hi: 'इस भाग का फल अभी उपलब्ध नहीं है। अन्य भाग पढ़ सकते हैं।', te: 'ఈ విభాగపు ఫలితం ప్రస్తుతం అందుబాటులో లేదు.', ml: 'ഈ ഭാഗത്തെ ഫലം ഇപ്പോൾ ലഭ്യമല്ല.', kn: 'ಈ ವಿಭಾಗದ ಫಲ ಸದ್ಯ ಲಭ್ಯವಿಲ್ಲ.' })[languageCodeSnapshot] || 'This section is currently unavailable. Other sections remain available.';
                body.classList.add('unavailable');
            }
            if (sig.aborted) break;
            const percent = Math.round((i + 1) / S.length * 100);
            $('lb').style.width = percent + '%';
            $('lp').textContent = percent + '%';
            $('ln').textContent = (i + 1) + ' / ' + S.length;
        }
    } finally {
        if (ab === controller) {
            $('ld').style.display = 'none';
            $('printReport').hidden = false;
            $('generate').disabled = false;
        }
    }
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
    $('prof').replaceChildren();
    rows.forEach(r => {
        const tr = $('prof').insertRow();
        const th = document.createElement('th');
        th.textContent = r[0];
        tr.append(th);
        tr.insertCell().textContent = r[1];
    });
    const nv = {};
    for (const k in R.P) nv[k] = Math.floor(R.P[k].l * 9 / 30) % 12;
    chart($('d1'), A.sg, ls, 'ராசி<br>D1');
    chart($('d9'), nv, Math.floor(R.lg * 9 / 30) % 12, 'நவாம்சம்<br>D9');
    $('pl_t').innerHTML = '<tr><th>Planet / கிரகம்</th><th>Longitude</th><th>Rasi</th><th>House</th><th>In sign</th><th>Nakshatra</th><th>Pada</th><th>Navamsa</th></tr>' + [
        ['Lagna', R.lg]
    ].concat(Object.keys(R.P).map(k => [k, R.P[k].l])).map(([k, l]) => {
        const n = nak(l);
        return '<tr><td>' + (k === 'Lagna' ? 'லக்கினம்' : PT[k]) + (R.P[k] && R.P[k].r && k !== 'Rahu' && k !== 'Ketu' ? ' (வ)' : '') + '</td><td>' + dms(l) + '</td><td>' + RA[Math.floor(l / 30)] + '</td><td>' + (k === 'Lagna' ? 1 : A.hs[k]) + '</td><td>' + dms(l % 30) + '</td><td>' + NK[n.i] + '</td><td>' + n.pada + '</td><td>' + RA[Math.floor(l * 9 / 30) % 12] + '</td></tr>';
    }).join('');
    $('refnote').textContent = '(வ) = வக்ரம் / retrograde. Rahu = mean node. Houses are whole-sign from Lagna.';
    $('yg').innerHTML = '<tr><th>Yoga / Dosha</th><th>Reason</th><th>Type</th></tr>' + A.y.map(a => '<tr><td>' + a[0] + '</td><td>' + a[1] + '</td><td>' + a[2] + '</td></tr>').join('');
    const ds = dashas(mo, R.jd);
    $('ds').innerHTML = '<tr><th>Mahadasha / தசை</th><th>Start</th><th>End</th><th>Years</th></tr>' + ds.map(d => '<tr' + (A.now >= d.st && A.now < d.en ? ' class="hl"' : '') + '><td>' + PT[d.L] + ' / ' + d.L + '</td><td>' + fd(d.st) + '</td><td>' + fd(d.en) + '</td><td>' + d.y + '</td></tr>').join('');
    $('bh').innerHTML = ds.map(d => '<div><b>' + PT[d.L] + '</b><table>' + bhuktis(d).map(b => '<tr' + (A.now >= b.st && A.now < b.en ? ' class="hl"' : '') + '><td>' + PT[b.L] + '</td><td>' + fd(b.st) + '</td><td>' + fd(b.en) + '</td></tr>').join('') + '</table></div>').join('');
    $('cvn').textContent = name;
    $('report').style.display = 'block';
    $('printReport').hidden = true;
    $('report').scrollIntoView({ behavior: 'smooth' });
    LAST = { R, A, name, gender, ds };
    $('generate').disabled = true;
    runAll();
}

$('f').onsubmit = async e => {
    e.preventDefault();
    try {
        if (!config) throw Error('Select a saved domain first');
        if (ab) ab.abort();
        submitted = Object.fromEntries([...controls].map(([k, get]) => [k, get()]));
        const get = (mapping, keys, type) => {
            const f = config.form_config.find(f => f.mapping === mapping) || config.form_config.find(f => keys.includes(f.key)) || config.form_config.find(f => f.type === type);
            return f ? submitted[f.key] : '';
        };
        const name = get('person.name', ['name', 'full_name'], 'text') || 'Customer',
            date = get('birth.date', ['dob', 'birth_date'], 'date'),
            time = get('birth.time', ['birth_time', 'time'], 'time'),
            place = get('birth.place', ['birth_place', 'place'], 'location');
        if (!date || !time || !place) throw Error('Birth date, time and place are required.');

        if (!selectedCoords) {
            $('err').textContent = 'Resolving birth place...';
            const results = await fetchLocations(String(place).trim());
            if (!results.length) throw Error('Select a valid city from the suggestions.');
            const [lon, lat] = results[0].geometry.coordinates;
            const details = getLocationDetails(results[0].properties);
            selectedCoords = {
                name: details.display || String(place).trim(),
                lat: Number(lat.toFixed(6)),
                lon: Number(lon.toFixed(6))
            };
        }

        submitted.birth_coordinates = {
            latitude: selectedCoords.lat,
            longitude: selectedCoords.lon
        };

        const [y, m, d] = date.split('-').map(Number),
            [hh, mm, ss = 0] = time.split(':').map(Number);
        $('err').textContent = '';
        render(compute(y, m, d, hh, mm, ss, 5.5, selectedCoords.lat, selectedCoords.lon), name, selectedCoords.name, date, time, submitted.gender || '');
    } catch (e) {
        $('err').textContent = e.message;
    }
};

try {
    const saved = boot.config;
    if (saved) loadConfig(saved);
    else $('configStatus').textContent = 'No saved domain found.';
} catch (e) {
    $('err').textContent = e.message;
}