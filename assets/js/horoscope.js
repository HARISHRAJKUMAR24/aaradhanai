function aaChoiceSvg(value) {
    const ns = 'http://www.w3.org/2000/svg', svg = document.createElementNS(ns, 'svg');
    svg.setAttribute('viewBox', '0 0 40 40'); svg.setAttribute('aria-hidden', 'true'); svg.setAttribute('width', '100%'); svg.setAttribute('height', '100%');
    const path = document.createElementNS(ns, 'path'); const key = String(value).toLowerCase();
    path.setAttribute('d', key === 'male' ? 'M24 16a10 10 0 1 0 0 14a10 10 0 0 0 0-14 M24 16L35 5 M25 5H35V15' : key === 'female' ? 'M20 4a10 10 0 1 0 0 20a10 10 0 0 0 0-20 M20 24V37 M13 31H27' : 'M20 4L24 15L36 20L24 25L20 36L16 25L4 20L16 15Z');
    path.setAttribute('fill', 'none'); path.setAttribute('stroke', 'currentColor'); path.setAttribute('stroke-width', '1.8'); path.setAttribute('stroke-linecap', 'round'); path.setAttribute('stroke-linejoin', 'round'); svg.append(path); return svg;
}
const boot = JSON.parse(document.getElementById("astroConfig").textContent);
if (boot.reportMode && boot.expiryTimestamp) {
    const checkExpiry = () => { if (Date.now() >= Number(boot.expiryTimestamp) * 1000) { document.querySelector('main')?.replaceChildren(); location.reload(); } };
    setInterval(checkExpiry, 1000); document.addEventListener('visibilitychange', checkExpiry);
}

function renderPrediction(root, value) {
    root.replaceChildren();
    const appendMasked = (parent, text) => {
        const parts = text.split('⟦LOCKED⟧');
        parts.forEach((part, i) => {
            if (i) { const mask = document.createElement('span'); mask.className = 'aa-mask'; mask.setAttribute('aria-label', 'Locked text'); mask.textContent = '••••••••••••'; parent.append(mask); }
            parent.append(document.createTextNode(part));
        });
    };
    const inline = (parent, text) => {
        if (text.includes('⟦LOCKED⟧')) { appendMasked(parent, text); return; }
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
const cleanText = v => String(v ?? '').trim();

function getLocationDetails(properties) {
    const p = properties || {};
    const city = p.name || p.city || p.locality || p.municipality || p.district || p.county || '';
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
    const ranks = { city: 100, town: 95, village: 90, municipality: 85, hamlet: 80, locality: 75, suburb: 70, district: 65, county: 60, neighbourhood: 55, isolated_dwelling: 50 };
    return Math.max(ranks[p.type] || 0, ranks[p.osm_value] || 0, ranks[p.layer] || 0);
}
function validCoordinates(feature) {
    const c = feature.geometry?.coordinates;
    return Array.isArray(c) && Number.isFinite(c[0]) && Number.isFinite(c[1]) && Math.abs(c[0]) <= 180 && Math.abs(c[1]) <= 90;
}
const locationCache = new Map();
function locationLanguage() {
    const lang = String($('lang')?.value || 'en').toLowerCase().split(/[-_]/)[0];
    return /^[a-z]{2,3}$/.test(lang) ? lang : 'en';
}
function locationMessage(key) {
    const messages = {
        en: { search: 'Searching locations…', empty: 'No matching location. Try another spelling or add the state.', error: 'Location search unavailable. Try again.', select: 'Select your birthplace from the suggestions.' },
        ta: { search: 'இடம் தேடப்படுகிறது…', empty: 'இடம் கிடைக்கவில்லை. வேறு எழுத்து முறை அல்லது மாநிலத்தின் பெயரை முயற்சிக்கவும்.', error: 'இடம் தேடும் சேவை தற்போது கிடைக்கவில்லை.', select: 'பட்டியலில் இருந்து பிறந்த இடத்தை தேர்வு செய்யவும்.' },
        ml: { search: 'സ്ഥലം തിരയുന്നു…', empty: 'സ്ഥലം കണ്ടെത്തിയില്ല. മറ്റൊരു സ്പെല്ലിംഗ് അല്ലെങ്കിൽ സംസ്ഥാനത്തിന്റെ പേര് ശ്രമിക്കുക.', error: 'സ്ഥല തിരയൽ സേവനം ലഭ്യമല്ല.', select: 'പട്ടികയിൽ നിന്ന് ജനനസ്ഥലം തിരഞ്ഞെടുക്കുക.' }
    };
    return (messages[locationLanguage()] || messages.en)[key];
}
async function fetchLocations(query, signal) {
    query = aaLocationKey(query);
    if ([...query].length < 2) return [];
    const lang = locationLanguage(), key = lang + ':' + query.toLocaleLowerCase();
    const cached = locationCache.get(key);
    if (cached && Date.now() - cached.time < 3600000) return cached.results;
    const deadline = Date.now() + 6500;
    async function request(base, params) {
        if (signal.aborted) throw new DOMException('Cancelled', 'AbortError');
        const remaining = deadline - Date.now();
        if (remaining <= 0) throw Error('Location search timed out');
        const controller = new AbortController();
        const cancel = () => controller.abort();
        signal.addEventListener('abort', cancel, { once: true });
        const timeout = setTimeout(cancel, Math.min(remaining, base.includes('photon.komoot.io') ? 1800 : 2200));
        try {
            const r = await fetch(base + '?' + new URLSearchParams(params), { signal: controller.signal, credentials: 'omit', referrerPolicy: 'no-referrer' });
            if (!r.ok) throw Error('Location service unavailable');
            const data = await r.json();
            if (data.error) throw Error('Location service unavailable');
            return data;
        } catch (e) {
            if (signal.aborted) throw new DOMException('Cancelled', 'AbortError');
            if (controller.signal.aborted) throw Error('Location search timed out');
            throw e;
        } finally {
            clearTimeout(timeout);
            signal.removeEventListener('abort', cancel);
        }
    }
    let results = [], succeeded = false;
    try {
        const data = await request('https://photon.komoot.io/api/', { q: query, limit: '15' });
        succeeded = true;
        results = (data.features || []).filter(f => validCoordinates(f) && getPlacePriority(f) > 0);
    } catch (e) { if (e.name === 'AbortError') throw e; }
    // Dynamic multilingual fallback using Wikidata labels and coordinates (CC0).
    if (!results.length) {
        try {
            const base = 'https://www.wikidata.org/w/api.php';
            const common = { format: 'json', origin: '*' };
            const scriptLang = /[\u0B80-\u0BFF]/u.test(query) ? 'ta' : /[\u0D00-\u0D7F]/u.test(query) ? 'ml' : /[\u0A80-\u0AFF]/u.test(query) ? 'gu' : lang;
            const data = await request(base, { ...common, action: 'wbsearchentities', search: query, language: scriptLang, uselang: lang, limit: '10', type: 'item' });
            const hits = (data.search || []).filter(x => /^Q[0-9]+$/.test(x.id));
            if (hits.length) {
                const entities = await request(base, { ...common, action: 'wbgetentities', ids: hits.map(x => x.id).join('|'), props: 'claims|labels|descriptions', languages: [lang, scriptLang, 'en'].filter((x, i, a) => a.indexOf(x) === i).join('|'), languagefallback: '1' });
                results = hits.flatMap(hit => {
                    const e = entities.entities?.[hit.id];
                    const claims = e?.claims || {};
                    // Require a country and administrative parent; exclude obvious non-place entities.
                    if (!claims.P17?.length || !claims.P131?.length || claims.P625?.length !== 1) return [];
                    const c = claims.P625[0]?.mainsnak?.datavalue?.value;
                    if (!c || c.globe !== 'http://www.wikidata.org/entity/Q2') return [];
                    const description = e.descriptions?.[lang]?.value || e.descriptions?.en?.value || hit.description || '';
                    // Conservative settlement filter; do not offer buildings or landmarks.
                    const english = e.descriptions?.en?.value || '';
                    if (!/\b(city|town|village|municipality|hamlet|suburb|settlement|locality|district)\b/i.test(english)) return [];
                    return [{ geometry: { coordinates: [c.longitude, c.latitude] }, properties: { name: e.labels?.[lang]?.value || e.labels?.[scriptLang]?.value || hit.label, state: description, type: 'locality', country_code: claims.P17[0]?.mainsnak?.datavalue?.value?.id==='Q668'?'IN':'', source: 'wikidata' } }];
                }).filter(validCoordinates);
            }
            succeeded = true;
        } catch (e) { if (e.name === 'AbortError') throw e; }
    }
    if (!succeeded) throw Error(locationMessage('error'));
    const seen = new Set();
    results = results.filter(f => { const k = f.geometry.coordinates.map(n => n.toFixed(4)).join(','); if (seen.has(k)) return false; seen.add(k); return true; }).slice(0, 12);
    if (results.length) { if (locationCache.size >= 200) locationCache.delete(locationCache.keys().next().value); locationCache.set(key, { time: Date.now(), results }); }
    return results;
}

const aaLocationResolvers = new WeakMap();
const aaLocationKey = value => String(value ?? '').normalize('NFC').toLowerCase().trim().replace(/\s*,\s*/g, ', ').replace(/\s+/g, ' ');
// Merge only nearby records with the same complete administrative label.
function aaDeduplicateLocations(results) {
    const sorted = results.filter(validCoordinates).slice().sort((a, b) => getPlacePriority(b) - getPlacePriority(a));
    const unique = [];
    for (const feature of sorted) {
        const d = getLocationDetails(feature.properties);
        const key = aaLocationKey(d.city);
        const [lon, lat] = feature.geometry.coordinates;
        const duplicate = d.city && d.state && d.country && unique.some(other => {
            const o = getLocationDetails(other.properties);
            if (aaLocationKey(o.city) !== key || aaLocationKey(o.state) !== aaLocationKey(d.state) || aaLocationKey(o.country) !== aaLocationKey(d.country)) return false;
            if (o.district && d.district && aaLocationKey(o.district) !== aaLocationKey(d.district) && aaLocationKey(o.district) !== key && aaLocationKey(d.district) !== key) return false;
            const [x, y] = other.geometry.coordinates;
            const rad = Math.PI / 180;
            const h = Math.sin((lat - y) * rad / 2) ** 2 + Math.cos(lat * rad) * Math.cos(y * rad) * Math.sin((lon - x) * rad / 2) ** 2;
            return 6371 * 2 * Math.asin(Math.sqrt(Math.min(1, h))) <= 5;
        });
        if (!duplicate) unique.push(feature);
    }
    return unique;
}
function aaExactLocationMatches(query, results) {
    const key = aaLocationKey(query);
    const matches = aaDeduplicateLocations(results).filter(feature => {
        const p = feature.properties || {}, d = getLocationDetails(p);
        return [d.city, d.display, p.name, p.city, p.locality, p.municipality,
        [d.city, d.district].filter(Boolean).join(', '), [d.city, d.state].filter(Boolean).join(', '),
        [d.city, d.state, d.country].filter(Boolean).join(', ')]
            .some(value => value && aaLocationKey(value) === key);
    });
    // Prefer a named settlement over its enclosing administrative district.
    const settlements = matches.filter(f => getPlacePriority(f) >= 70 && aaLocationKey(getLocationDetails(f.properties).city) === key);
    if (settlements.length === 1 && matches.every(f => {
        if (f === settlements[0]) return true;
        const a = getLocationDetails(f.properties), b = getLocationDetails(settlements[0].properties);
        return getPlacePriority(f) <= 65 && a.state && a.country && aaLocationKey(a.state) === aaLocationKey(b.state) && aaLocationKey(a.country) === aaLocationKey(b.country) && aaLocationKey(a.city) === key;
    })) return settlements;
    return matches;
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
    let version = 0;
    let composing = false;
    let resolving = false;
    let lastResults = [];
    let lastQuery = "";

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
        version++; clearTimeout(timer); reqController?.abort();
        const [lon, lat] = feature.geometry.coordinates;
        const details = getLocationDetails(feature.properties);
        const label = details.city || inputEl.value.trim();
        const coords = {
            name: label,
            city: details.city,
            state: details.state,
            country: details.country,
            countryCode: String(feature.properties?.countrycode || feature.properties?.country_code || (details.country==='India'?'IN':'')).toUpperCase(),
            lat: Number(lat.toFixed(6)),
            lon: Number(lon.toFixed(6))
        };

        inputEl.value = label;
        statusBadge.hidden = false;
        statusBadge.className = 'loc-meta confirmed';
        statusBadge.textContent = '✓ ' + label;
        closeDropdown();
        onSelect(coords);
    };

    const handleInput = () => {
        const currentVersion = ++version;
        onSelect(null);
        clearTimeout(timer);
        reqController?.abort();
        closeDropdown();
        const q = inputEl.value.trim();

        if (composing || [...q].length < 2) {
            statusBadge.hidden = true;
            closeDropdown();
            return;
        }

        statusBadge.hidden = false;
        statusBadge.className = 'loc-meta searching';
        statusBadge.textContent = locationMessage('search');

        timer = setTimeout(async () => {
            if (reqController) reqController.abort();
            reqController = new AbortController();
            try {
                const results = aaDeduplicateLocations(await fetchLocations(q, reqController.signal));
                if (currentVersion !== version || inputEl.value.trim() !== q) return;

                listBox.replaceChildren();
                currentItems = results;
                lastResults = results; lastQuery = aaLocationKey(q);
                const exact = aaExactLocationMatches(q, results);
                if (exact.length === 1) { chooseFeature(exact[0]); return; }
                activeIndex = -1;

                if (!results.length) {
                    statusBadge.className = 'loc-meta warn';
                    statusBadge.textContent = locationMessage('empty');
                    const empty = document.createElement('div');
                    empty.className = 'loc-empty';
                    empty.textContent = locationMessage('empty');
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
                    const subtitle = document.createElement('small');
                    subtitle.textContent = details.display;
                    subtitle.style.display = 'block';

                    info.append(title, subtitle);

                    const icon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                    icon.setAttribute('viewBox', '0 0 24 24'); icon.setAttribute('class', 'loc-pin'); icon.setAttribute('aria-hidden', 'true');
                    const path = document.createElementNS(icon.namespaceURI, 'path'); path.setAttribute('d', 'M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z M12 7a3 3 0 1 0 0 6 3 3 0 0 0 0-6'); icon.append(path);
                    row.append(icon, info);
                    row.addEventListener('mousedown', e => {
                        e.preventDefault();
                    });
                    row.addEventListener('click', () => chooseFeature(feature));
                    row.addEventListener('mouseenter', () => {
                        activeIndex = idx;
                        setHighlight(idx);
                    });
                    listBox.appendChild(row);
                });

                if (!document.getElementById('astro-location-credit')) {
                    const credit = document.createElement('div');
                    credit.id = 'astro-location-credit';
                    credit.className = 'location-credit';
                    credit.append(document.createTextNode('Location data: '));
                    for (const [url, label] of [['https://www.openstreetmap.org/copyright', '© OpenStreetMap contributors'], ['https://www.wikidata.org/', 'Wikidata']]) {
                        const a = document.createElement('a');
                        a.href = url; a.textContent = label; a.target = '_blank'; a.rel = 'noopener noreferrer';
                        if (credit.querySelector('a')) credit.append(document.createTextNode(' · '));
                        credit.append(a);
                    }
                    const footer = document.querySelector('.site-footer') || document.querySelector('footer');
                    (footer || document.body).append(credit);
                }
                listBox.hidden = false;
            } catch (err) {
                if (currentVersion === version && err.name !== 'AbortError') {
                    statusBadge.className = 'loc-meta warn';
                    statusBadge.textContent = locationMessage('error');
                    closeDropdown();
                }
            }
        }, locationCache.has(locationLanguage() + ':' + q.normalize('NFC').toLocaleLowerCase()) ? 0 : 80);
    };
    aaLocationResolvers.set(inputEl, async () => {
        const q = inputEl.value.trim();
        if (!q || composing) throw Error(locationMessage('select'));
        const currentVersion = ++version;
        clearTimeout(timer); reqController?.abort();
        const controller = new AbortController(); reqController = controller; resolving = true;
        statusBadge.hidden = false; statusBadge.className = 'loc-meta searching';
        statusBadge.textContent = locationMessage('search');
        try {
            const results = lastQuery === aaLocationKey(q) && lastResults.length ? lastResults : await fetchLocations(q, controller.signal);
            if (currentVersion !== version || inputEl.value.trim() !== q || !inputEl.isConnected) throw Error(locationMessage('select'));
            const matches = aaExactLocationMatches(q, results);
            if (matches.length === 1) { chooseFeature(matches[0]); return; }
            statusBadge.className = 'loc-meta warn';
            statusBadge.textContent = locationMessage(results.length ? 'select' : 'empty');
            inputEl.focus(); handleInput();
            throw Error(locationMessage(results.length ? 'select' : 'empty'));
        } catch (err) {
            if (currentVersion === version) { statusBadge.className = 'loc-meta warn'; statusBadge.textContent = err.name === 'AbortError' ? locationMessage('select') : err.message; }
            throw Error(err.name === 'AbortError' ? locationMessage('select') : err.message);
        } finally { resolving = false; }
    });

    inputEl.addEventListener('compositionstart', () => { composing = true; version++; clearTimeout(timer); reqController?.abort(); onSelect(null); closeDropdown(); });
    inputEl.addEventListener('compositionend', () => { composing = false; handleInput(); });
    inputEl.addEventListener('input', e => { if (!e.isComposing) handleInput(); });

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
        if (!wrap.contains(e.target) && !resolving) { listBox.hidden = true; }
    });
}


function aaReportLanguage() { return document.getElementById('lang')?.value || 'en'; }
let aaReportDictionary;
function aaReportWords() {
    if (aaReportDictionary) return aaReportDictionary;
    const gu = { "Birth chart & calculation details": "જન્મકુંડળી અને ગણતરીની વિગતો", "Birth Profile & Panchanga / பஞ்சாங்கம்": "જન્મ વિગતો અને પંચાંગ", "Rasi & Navamsa / ராசி & நவாம்சம்": "રાશિ અને નવાંશ", "Rasi — D1": "રાશિ — D1", "Navamsa — D9": "નવાંશ — D9", "Planetary Positions / கிரக நிலைகள்": "ગ્રહોની સ્થિતિ", "Yogas & Doshas / யோகங்கள் & தோஷங்கள்": "યોગ અને દોષ", "Vimshottari Dasha / விம்சோத்தரி தசை": "વિંશોત્તરી દશા", "Bhukti / புக்தி (all dashas)": "અંતર્દશા (બધી દશાઓ)", "Name / பெயர்": "નામ", "Date / Time": "જન્મ તારીખ / સમય", "Place / இடம்": "જન્મ સ્થળ", "Ayanamsa / அயனாம்சம்": "અયનાંશ", "Lagna / லக்கினம்": "લગ્ન", "Lagna lord / அதிபதி": "લગ્ન સ્વામી", "Rasi / ராசி": "રાશિ", "Nakshatra / நட்சத்திரம்": "નક્ષત્ર", "Tithi / திதி": "તિથિ", "Karana / கரணம்": "કરણ", "Nithya Yoga / யோகம்": "નિત્ય યોગ", "Vara / கிழமை": "વાર", "Sun / சூரியன்": "સૂર્ય", "Planet / கிரகம்": "ગ્રહ", "Longitude": "રેખાંશ", "Rasi": "રાશિ", "House": "ભાવ", "In sign": "રાશિમાં અંશ", "Nakshatra": "નક્ષત્ર", "Pada": "ચરણ", "Navamsa": "નવાંશ", "Yoga / Dosha": "યોગ / દોષ", "Reason": "કારણ", "Type": "પ્રકાર", "Mahadasha / தசை": "મહાદશા", "Start": "શરૂઆત", "End": "અંત", "Years": "વર્ષ", "Yes": "હા", "Dosha": "દોષ", "TRADITIONAL VEDIC ASTROLOGY": "પરંપરાગત વૈદિક જ્યોતિષ", "PERSONAL HOROSCOPE REPORT": "વ્યક્તિગત જન્મકુંડળી", "Edit birth details": "જન્મ વિગતો સુધારો", "Traditional astrological interpretation · Approximate calculations · Not a guarantee of future events.": "પરંપરાગત જ્યોતિષીય અર્થઘટન · અંદાજિત ગણતરી · ભવિષ્યની ખાતરી નથી.", "Current Elarai Sani Status": "વર્તમાન સાડા સાતીની સ્થિતિ", "Elarai Sani Parigaram": "સાડા સાતીના પરંપરાગત ઉપાય", "Elarai Sani Prediction": "સાડા સાતીનું ફળકથન", "(வ) = வக்ரம் / retrograde. Rahu = mean node. Houses are whole-sign from Lagna.": "(વ) = વક્રી. રાહુ મધ્યમ પાત છે. ભાવ લગ્નથી પૂર્ણ રાશિ પ્રમાણે છે.", "சுக்ல பக்ஷம்": "શુક્લ પક્ષ", "கிருஷ்ண பக்ஷம்": "કૃષ્ણ પક્ષ", "பௌர்ணமி": "પૂર્ણિમા", "அமாவாசை": "અમાવસ્યા", "லக்கினம்": "લગ્ન", " (வ)": " (વ)", "ராசி": "રાશિ", "நவாம்சம்": "નવાંશ", "ல": "લ", "Lahiri": "લાહિરી" };
    const en = {}; const ta = {};
    for (const k of Object.keys(gu)) { if (k.includes(' / ')) { const a = k.split(' / '); en[k] = a[0]; ta[k] = a[1]; } }
    const gp = { "Sun": "સૂર્ય", "Moon": "ચંદ્ર", "Mars": "મંગળ", "Mercury": "બુધ", "Jupiter": "ગુરુ", "Venus": "શુક્ર", "Saturn": "શનિ", "Rahu": "રાહુ", "Ketu": "કેતુ" };
    const ga = { "RA": ["મેષ", "વૃષભ", "મિથુન", "કર્ક", "સિંહ", "કન્યા", "તુલા", "વૃશ્ચિક", "ધનુ", "મકર", "કુંભ", "મીન"], "NK": ["અશ્વિની", "ભરણી", "કૃત્તિકા", "રોહિણી", "મૃગશીર્ષ", "આર્દ્રા", "પુનર્વસુ", "પુષ્ય", "આશ્લેષા", "મઘા", "પૂર્વાફાલ્ગુની", "ઉત્તરાફાલ્ગુની", "હસ્ત", "ચિત્રા", "સ્વાતિ", "વિશાખા", "અનુરાધા", "જ્યેષ્ઠા", "મૂળ", "પૂર્વાષાઢા", "ઉત્તરાષાઢા", "શ્રવણ", "ધનિષ્ઠા", "શતભિષા", "પૂર્વાભાદ્રપદ", "ઉત્તરાભાદ્રપદ", "રેવતી"], "VA": ["રવિવાર", "સોમવાર", "મંગળવાર", "બુધવાર", "ગુરુવાર", "શુક્રવાર", "શનિવાર"], "TI": ["પ્રતિપદા", "દ્વિતીયા", "તૃતીયા", "ચતુર્થી", "પંચમી", "ષષ્ઠી", "સપ્તમી", "અષ્ટમી", "નવમી", "દશમી", "એકાદશી", "દ્વાદશી", "ત્રયોદશી", "ચતુર્દશી"], "KA": ["બવ", "બાલવ", "કૌલવ", "તૈતિલ", "ગર", "વણિજ", "વિષ્ટિ"], "YG": ["વિષ્કંભ", "પ્રીતિ", "આયુષ્માન", "સૌભાગ્ય", "શોભન", "અતિગંડ", "સુકર્મા", "ધૃતિ", "શૂલ", "ગંડ", "વૃદ્ધિ", "ધ્રુવ", "વ્યાઘાત", "હર્ષણ", "વજ્ર", "સિદ્ધિ", "વ્યતિપાત", "વરીયાન", "પરિઘ", "શિવ", "સિદ્ધ", "સાધ્ય", "શુભ", "શુક્લ", "બ્રહ્મ", "ઇન્દ્ર", "વૈધૃતિ"] };
    const ea = { RA: RAE, NK: NKE, VA: ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'], TI: ['Pratipada', 'Dvitiya', 'Tritiya', 'Chaturthi', 'Panchami', 'Shashthi', 'Saptami', 'Ashtami', 'Navami', 'Dashami', 'Ekadashi', 'Dvadashi', 'Trayodashi', 'Chaturdashi'], KA: ['Bava', 'Balava', 'Kaulava', 'Taitila', 'Gara', 'Vanija', 'Vishti'], YG: YG };
    const originals = { RA, NK, VA, TI, KA, YG };
    for (const k of Object.keys(originals)) originals[k].forEach((v, i) => { gu[v] = ga[k][i]; en[v] = ea[k][i]; });
    for (const k of Object.keys(PT)) { gu[PT[k]] = gp[k]; gu[k] = gp[k]; en[PT[k]] = k; ta[k] = PT[k]; }
    Object.assign(gu, { 'கிம்ஸ்துக்னம்': 'કિંસ્તુઘ્ન', 'சகுனி': 'શકુનિ', 'சதுஷ்பாதம்': 'ચતુષ્પદ', 'நாகவம்': 'નાગ', 'புத ஆதித்ய யோகம் / Budhaditya': 'બુધાદિત્ય યોગ', 'ராஜ யோகம் / Raja yoga': 'રાજયોગ', 'கஜகேசரி யோகம் / Gajakesari': 'ગજકેસરી યોગ', 'சந்திர மங்கள யோகம் / Chandra-Mangala': 'ચંદ્ર મંગળ યોગ', 'கேமத்துரும தோஷம் / Kemadruma': 'કેમદ્રુમ દોષ', 'காலசர்ப்ப தோஷம் / Kala Sarpa': 'કાલસર્પ દોષ', 'செவ்வாய் தோஷம் / Mars (Kuja) dosha': 'મંગળ દોષ', 'ஏழரைச் சனி / Sade Sati (running now)': 'વર્તમાન સાડા સાતી', 'Sun+Mercury together: intelligence, skill': 'સૂર્ય અને બુધ સાથે: બુદ્ધિ અને કુશળતા', 'Moon+Mars together: earning ability, boldness': 'ચંદ્ર અને મંગળ સાથે: કમાણીની ક્ષમતા અને સાહસ', 'Jupiter in a kendra from Moon: fame, wisdom, respect': 'ચંદ્રથી કેન્દ્રમાં ગુરુ: પ્રતિષ્ઠા અને જ્ઞાન', 'No planet beside the Moon: mental restlessness, ups and downs in support': 'ચંદ્રની બાજુમાં ગ્રહ નથી', 'All planets hemmed between Rahu and Ketu': 'બધા ગ્રહો રાહુ અને કેતુ વચ્ચે', 'No major classical yoga/dosha detected by the rules coded here': 'આ નિયમો મુજબ મુખ્ય યોગ કે દોષ મળ્યો નથી' });
    Object.assign(gu, { 'Ruchaka (Pancha Mahapurusha)': 'રુચક મહાપુરુષ યોગ', 'Bhadra (Pancha Mahapurusha)': 'ભદ્ર મહાપુરુષ યોગ', 'Hamsa (Pancha Mahapurusha)': 'હંસ મહાપુરુષ યોગ', 'Malavya (Pancha Mahapurusha)': 'માલવ્ય મહાપુરુષ યોગ', 'Sasa (Pancha Mahapurusha)': 'શશ મહાપુરુષ યોગ', 'Current Elarai Sani Status and Period': 'વર્તમાન સાડા સાતીની સ્થિતિ અને સમયગાળો' });
    Object.assign(en, { 'ல': 'Asc', 'லக்கினம்': 'Ascendant', 'ராசி': 'Rasi', 'நவாம்சம்': 'Navamsa', 'சுக்ல பக்ஷம்': 'Shukla Paksha', 'கிருஷ்ண பக்ஷம்': 'Krishna Paksha', 'பௌர்ணமி': 'Full moon', 'அமாவாசை': 'New moon', ' (வ)': ' (R)' });
    return aaReportDictionary = { gu, en, ta };
}
function aaReportText(v) { const lang = aaReportLanguage(); const dict = aaReportWords()[lang] || {}; return dict[v] ?? v; }
function aaReportReason(v) { if (aaReportLanguage() !== 'gu') return v; let m; if (m = v.match(/^Kendra lord (\w+) with trikona lord (\w+)$/)) return 'કેન્દ્ર સ્વામી ' + aaReportText(m[1]) + ' સાથે ત્રિકોણ સ્વામી ' + aaReportText(m[2]); if (m = v.match(/^(\w+) strong in a kendra$/)) return aaReportText(m[1]) + ' કેન્દ્રમાં બળવાન'; if (m = v.match(/^Mars in house (\d+) from Lagna$/)) return 'લગ્નથી ' + m[1] + 'મા ભાવમાં મંગળ'; if (m = v.match(/^Transit Saturn in (\w+) near natal Moon$/)) return 'જન્મ ચંદ્ર નજીક ' + aaReportText(RA[RAE.indexOf(m[1])]) + ' રાશિમાં શનિનું ગોચર'; return aaReportText(v); }
function aaReportStatic() { document.querySelectorAll('#report .report-kicker,#report .report-toolbar span,#report .report-toolbar a,#report .technical h2,#report .technical h3,#report .report-disclaimer,#reportDomain').forEach(el => { if (!el.dataset.originalText) el.dataset.originalText = el.textContent.trim(); el.textContent = aaReportText(el.dataset.originalText); }); document.getElementById('report').lang = aaReportLanguage(); }

function chart(el, sign, lgSign, title) {
    el.innerHTML = '';
    HOME.forEach((p, i) => {
        const c = document.createElement('div');
        c.className = 'c' + (i === lgSign ? ' lg' : '');
        c.style.gridRow = p[0] + 1;
        c.style.gridColumn = p[1] + 1;
        const pl = Object.keys(sign).filter(k => sign[k] === i).map(k => aaReportLanguage() === 'gu' ? ({ Sun: 'સૂ', Moon: 'ચં', Mars: 'મં', Mercury: 'બુ', Jupiter: 'ગુ', Venus: 'શુ', Saturn: 'શ', Rahu: 'રા', Ketu: 'કે' })[k] : aaReportLanguage() === 'en' ? k : PA[k]);
        if (i === lgSign) pl.unshift(aaReportText('ல'));
        c.innerHTML = '<b>' + pl.join(' ') + '</b><i>' + aaReportText(RA[i]) + '</i>';
        el.appendChild(c);
    });
    const m = document.createElement('div');
    m.className = 'c mid';
    m.innerHTML = aaReportText(title.split('<br>')[0]) + '<br>' + title.split('<br>')[1];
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
const aaCoordsByField = new Map();
let aaMultiFacts = null;
// Prefix-based profile convention: bride_dob, groom_dob, person2_dob etc.
function aaProfiles() {
    const groups = new Map();
    for (const f of config?.form_config || []) {
        if (f.disabled) continue;
        const m = /^([a-z][a-z0-9_]*)_(dob|birth_date|birth_time|birth_place|name)$/i.exec(f.key);
        if (!m) continue;
        const id = m[1], role = ({dob:'date',birth_date:'date',birth_time:'time',birth_place:'place',name:'name'})[m[2]];
        const g = groups.get(id) || {id};
        if (g[role] && g[role] !== f.key) throw Error('Ambiguous profile fields: '+id);
        g[role] = f.key; groups.set(id,g);
    }
    return [...groups.values()].filter(g=>g.date);
}
function aaIsMulti() { return aaProfiles().length > 1; }
function aaValidCoord(c) { return !!c && Number.isFinite(c.lat) && Number.isFinite(c.lon) && Math.abs(c.lat)<=90 && Math.abs(c.lon)<=180; }
function aaSaveCoordinates(input) {
    const map = {};
    for (const {f} of fields) if (f.type==='location' && input[f.key] && aaValidCoord(aaCoordsByField.get(f.key))) {
        const c=aaCoordsByField.get(f.key); map[f.key]={latitude:c.lat,longitude:c.lon,country_code:c.countryCode||''};
    }
    if (aaIsMulti()) input.birth_coordinates_by_field=map;
    else if (selectedCoords) input.birth_coordinates={latitude:selectedCoords.lat,longitude:selectedCoords.lon};
}
function aaSetLocation(f,c) {
    if (aaValidCoord(c)) aaCoordsByField.set(f.key,c); else aaCoordsByField.delete(f.key);
    selectedCoords = aaCoordsByField.values().next().value || null;
}
function aaBuildProfiles(input) {
    const profiles = {};
    for (const g of aaProfiles()) {
        const date=input[g.date], time=input[g.time], coord=aaCoordsByField.get(g.place);
        const p={status:'unavailable',date_field:g.date,time_field:g.time||null,place_field:g.place||null};
        profiles[g.id]=p;
        if (!/^\d{4}-\d{2}-\d{2}$/.test(date||'') || date>new Date().toISOString().slice(0,10) || !/^(?:[01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/.test(time||'') || !aaValidCoord(coord)) continue;
        // Existing astronomy engine assumes Indian standard time. Do not guess foreign timezones.
        if (coord.countryCode!=='IN' || coord.lat<6 || coord.lat>38 || coord.lon<68 || coord.lon>98) {p.reason='Unsupported birth timezone';continue;}
        const [y,m,d]=date.split('-').map(Number),[h,mi,s=0]=time.split(':').map(Number);
        const check=new Date(Date.UTC(y,m-1,d)); if(check.getUTCFullYear()!==y||check.getUTCMonth()!==m-1||check.getUTCDate()!==d) continue;
        const R=compute(y,m,d,h,mi,s,5.5,coord.lat,coord.lon), A=analyse(R), ds=dashas(R.P.Moon.l,R.jd);
        if (!Number.isFinite(R.P.Moon.l)||!Number.isFinite(R.lg)) continue;
        const active=ds.find(x=>A.now>=x.st&&A.now<x.en), bh=active&&bhuktis(active).find(x=>A.now>=x.st&&A.now<x.en);
        Object.assign(p,{status:'approximate_browser',birth_date:date,birth_time:time,coordinates:{latitude:coord.lat,longitude:coord.lon,country_code:coord.countryCode||''},moon_longitude:R.P.Moon.l,lagna_longitude:R.lg,planets:Object.fromEntries(Object.entries(R.P).map(([k,v])=>[k,{longitude:v.l,house:A.hs[k],retrograde:v.r}])),current_dasha:active?{lord:active.L,start:fd(active.st),end:fd(active.en)}:null,current_bhukti:bh?{lord:bh.L,start:fd(bh.st),end:fd(bh.en)}:null});
    }
    return JSON.stringify({version:'aa-multi-v1',source:'Approximate browser astronomy, unverified',profiles});
}


function aaShowComparisonReport(input, rawFacts) {
    const root=$('aaComparisonProfiles');
    if (!root) throw Error('Comparison report layout is unavailable.');
    let facts={}; try { facts=JSON.parse(rawFacts||'{}'); } catch (_) {}
    const lang=String(aaReportLanguage()).toLowerCase().split(/[-_]/)[0];
    const copy=({
        ta:{title:'பிறப்பு விவரங்கள்',bride:'மணமகள்',groom:'மணமகன்',person:'நபர்',date:'பிறந்த தேதி',time:'பிறந்த நேரம்',place:'பிறந்த ஊர்',rasi:'ராசி',star:'நட்சத்திரம்',lagna:'லக்னம்',pada:'பாதம்',d1:'ராசி கட்டம்',d9:'நவாம்சம்',asc:'ல',unknown:'கிடைக்கவில்லை',approx:'தோராயமான நேரம்',note:'நீங்கள் வழங்கிய பிறப்பு விவரங்களின் அடிப்படையில் உருவாக்கப்பட்ட ஜாதகக் கட்டங்கள்.',missing:'இந்த நபரின் தனிப்பட்ட ஜாதகக் கணக்கீடு கிடைக்கவில்லை.'},
        ml:{title:'ജനന വിവരങ്ങൾ',bride:'വധു',groom:'വരൻ',person:'വ്യക്തി',date:'ജനന തീയതി',time:'ജനന സമയം',place:'ജനന സ്ഥലം',rasi:'രാശി',star:'നക്ഷത്രം',lagna:'ലഗ്നം',pada:'പാദം',d1:'രാശി ചക്രം',d9:'നവാംശം',asc:'ല',unknown:'ലഭ്യമല്ല',approx:'ഏകദേശ സമയം',note:'നിങ്ങൾ നൽകിയ ജനന വിവരങ്ങളുടെ അടിസ്ഥാനത്തിൽ തയ്യാറാക്കിയ ജാതക ചക്രങ്ങൾ.',missing:'ഈ വ്യക്തിയുടെ പ്രത്യേക ജാതക കണക്കുകൂട്ടൽ ലഭ്യമല്ല.'},
        en:{title:'Birth details',bride:'Bride',groom:'Groom',person:'Person',date:'Birth date',time:'Birth time',place:'Birthplace',rasi:'Rasi',star:'Nakshatra',lagna:'Lagna',pada:'Pada',d1:'Rasi chart',d9:'Navamsa',asc:'Asc',unknown:'Unavailable',approx:'Approximate time',note:'Birth charts prepared using the birth details you provided.',missing:'Independent chart calculation is unavailable for this person.'}
    })[lang]||{title:'Birth details',bride:'Bride',groom:'Groom',person:'Person',date:'Birth date',time:'Birth time',place:'Birthplace',rasi:'Rasi',star:'Nakshatra',lagna:'Lagna',pada:'Pada',d1:'Rasi chart',d9:'Navamsa',asc:'Asc',unknown:'Unavailable',approx:'Approximate time',note:'Birth charts prepared using the birth details you provided.',missing:'Independent chart calculation is unavailable for this person.'};
    const mlRasi=['മേടം','ഇടവം','മിഥുനം','കർക്കടകം','ചിങ്ങം','കന്നി','തുലാം','വൃശ്ചികം','ധനു','മകരം','കുംഭം','മീനം'];
    const mlStar=['അശ്വതി','ഭരണി','കാർത്തിക','രോഹിണി','മകയിരം','തിരുവാതിര','പുണർതം','പൂയം','ആയില്യം','മകം','പൂരം','ഉത്രം','അത്തം','ചിത്തിര','ചോതി','വിശാഖം','അനിഴം','തൃക്കേട്ട','മൂലം','പൂരാടം','ഉത്രാടം','തിരുവോണം','അവിട്ടം','ചതയം','പൂരുരുട്ടാതി','ഉത്രട്ടാതി','രേവതി'];
    const mlPlanet={Sun:'സൂ',Moon:'ച',Mars:'ചൊ',Mercury:'ബു',Jupiter:'ഗു',Venus:'ശു',Saturn:'ശ',Rahu:'രാ',Ketu:'കേ'};
    const enPlanet={Sun:'Su',Moon:'Mo',Mars:'Ma',Mercury:'Me',Jupiter:'Ju',Venus:'Ve',Saturn:'Sa',Rahu:'Ra',Ketu:'Ke'};
    const signNames=lang==='ta'?RA:lang==='ml'?mlRasi:RAE;
    const starNames=lang==='ta'?NK:lang==='ml'?mlStar:NKE;
    const symbols=lang==='ta'?PA:lang==='ml'?mlPlanet:enPlanet;
    const make=(tag,cls,txt)=>{const n=document.createElement(tag); if(cls)n.className=cls;if(txt!==undefined)n.textContent=String(txt);return n;};
    const validLon=v=>typeof v==='number'&&Number.isFinite(v)&&v>=0&&v<360;
    function makeChart(p,divisional) {
        const title=divisional===9?copy.d9:copy.d1;
        const box=make('div');box.append(make('h3','',title+' — D'+divisional));
        const el=make('div','chart');el.setAttribute('aria-label',title);
        const sg={}, asc=Math.floor(p.lagna_longitude*divisional/30)%12;
        Object.entries(p.planets).forEach(([k,v])=>{if(symbols[k]&&validLon(v.longitude))sg[k]=Math.floor(v.longitude*divisional/30)%12;});
        HOME.forEach((pos,i)=>{
            const c=make('div','c'+(i===asc?' lg':''));
            c.style.gridRow=String(pos[0]+1);c.style.gridColumn=String(pos[1]+1);
            const planets=Object.keys(sg).filter(k=>sg[k]===i).map(k=>symbols[k]);
            if(i===asc)planets.unshift(copy.asc);
            c.append(make('b','',planets.join(' ')),make('i','',signNames[i]));
            el.append(c);
        });
        const mid=make('div','c mid');mid.append(document.createTextNode(title),make('br'),document.createTextNode('D'+divisional));el.append(mid);box.append(el);
        return box;
    }
    root.replaceChildren();
    const profiles=aaProfiles();
    profiles.forEach((g,index)=>{
        const p=facts.profiles?.[g.id]||{};
        const role=g.id==='bride'?copy.bride:g.id==='groom'?copy.groom:copy.person+' '+(index+1);
        const card=make('section','panel chart-detail aa-compare-person');
        card.append(make('h2','',role+(input[g.name]?' — '+String(input[g.name]):'')+' / '+copy.title));
        const grid=make('div','aa-compare-fields');
        const field=(label,value)=>{const f=make('div','aa-compare-field');f.append(make('small','',label),make('strong','',value||copy.unknown));grid.append(f);};
        const date=String(input[g.date]||''); const time=String(input[g.time]||'');
        field(copy.date,/^\d{4}-\d{2}-\d{2}$/.test(date)?date.split('-').reverse().join('/'):date);
        field(copy.time,time.startsWith('approximate:')?copy.approx:time);
        field(copy.place,input[g.place]);
        const ready=p.status==='approximate_browser'&&validLon(p.moon_longitude)&&validLon(p.lagna_longitude)&&p.planets&&['Sun','Moon','Mars','Mercury','Jupiter','Venus','Saturn','Rahu','Ketu'].every(k=>validLon(p.planets[k]?.longitude));
        const mn=ready?nak(p.moon_longitude):null;
        field(copy.rasi,ready?signNames[Math.floor(p.moon_longitude/30)]:copy.unknown);
        field(copy.star,mn?starNames[mn.i]+' · '+copy.pada+' '+mn.pada:copy.unknown);
        field(copy.lagna,ready?signNames[Math.floor(p.lagna_longitude/30)]:copy.unknown);
        card.append(grid);
        if (ready){const charts=make('div','charts');charts.append(makeChart(p,1),makeChart(p,9));card.append(charts,make('p','aa-compare-note',copy.note));}
        else card.append(make('p','aa-compare-note',copy.missing));
        root.append(card);
    });
    document.querySelector('.technical').hidden=true;
    root.hidden=false;
    aaReportStatic();
    $('cvn').textContent=profiles.map((g,i)=>input[g.name]|| (g.id==='bride'?copy.bride:g.id==='groom'?copy.groom:copy.person+' '+(i+1))).join(' & ');
    $('report').style.display='block';$('printReport').hidden=true;
    approximateRun=true; // legacy single chart variable only; each comparison profile has its own status.
    LAST={R:null,A:{now:Date.now()/864e5+2440587.5},name:'',gender:'',ds:[]};
    $('err').textContent='';$('generate').disabled=true;
}


const form = $('f'); form.noValidate = true;
form.classList.add('astro-db-form');
const panel = form.closest('.panel');
panel?.classList.add('astro-db-panel');
function aaAdvancedDesign(root, d) {
    if (!root) return;
    root.classList.add('aa-design-scope');
    const colors = ["inputBackground", "inputTextColor", "labelColor", "buttonBackground", "buttonTextColor", "focusColor", "headingColor", "placeholderColor"], limits = { "inputPadding": [0, 30], "labelSize": [10, 30], "labelWeight": [100, 900], "buttonRadius": [0, 50], "buttonHeight": [32, 100], "buttonFontSize": [10, 30], "headingSize": [14, 48], "borderWidth": [0, 4], "textareaHeight": [40, 300], "focusWidth": [0, 6], "controlSize": [12, 32] };
    for (const k of [...colors, ...Object.keys(limits)]) {
        const v = d[k], range = limits[k];
        const ok = range ? Number.isInteger(v) && v >= range[0] && v <= range[1] : typeof v === 'string' && /^#[0-9a-f]{6}$/i.test(v);
        if (ok) root.style.setProperty('--aad-' + k, String(v) + (range && k !== 'labelWeight' ? 'px' : '')); else root.style.removeProperty('--aad-' + k);
    }
    for (const [k, allowed] of Object.entries({ buttonAlign: ['left', 'center', 'right', 'stretch'], formShadow: ['none', 'soft', 'strong'], formAnimation: ['none', 'fade', 'rise'] })) {
        if (allowed.includes(d[k])) root.dataset[k] = d[k]; else delete root.dataset[k];
    }
}

function applySavedDesign(d) {
    aaAdvancedDesign(form, d);
    const color = (v, f) => /^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/i.test(String(v)) ? v : f;
    const num = (v, f, min, max) => v == null || v === '' || !Number.isFinite(Number(v)) ? f : Math.max(min, Math.min(max, Number(v)));
    const vars = { primary: color(d.color, '#b45309'), bg: color(d.background, '#ffffff'), text: color(d.textColor, '#292524'), border: color(d.borderColor, '#d6d3d1'), radius: num(d.radius, 10, 0, 40) + 'px', height: num(d.height, 44, 24, 100) + 'px', gap: num(d.gap, 16, 0, 50) + 'px', padding: num(d.padding, 20, 0, 50) + 'px', size: num(d.fontSize, 14, 10, 30) + 'px', font: ['Arial', 'Verdana', 'Georgia', 'Tahoma', 'Inter', 'Roboto', 'Noto Sans Tamil', 'Noto Sans Malayalam', 'sans-serif', 'system-ui'].includes(d.fontFamily) ? d.fontFamily : 'Arial', desktop: num(d.desktop, 2, 1, 4), tablet: num(d.tablet, 2, 1, 4), mobile: num(d.mobile, 1, 1, 2) };
    for (const [k, v] of Object.entries(vars)) panel?.style.setProperty('--astro-' + k, String(v));
    const choiceInt = (v, f, min, max) => Number.isInteger(v) && v >= min && v <= max ? v : f;
    const choiceVars = { desktop: choiceInt(d.choiceColumns, 2, 1, 6), tablet: choiceInt(d.choiceTabletColumns, 2, 1, 6), mobile: choiceInt(d.choiceMobileColumns, 1, 1, 4), gap: choiceInt(d.choiceGap, 8, 0, 30) + 'px', radius: choiceInt(d.choiceRadius, 10, 0, 40) + 'px', icon: choiceInt(d.choiceIconSize, 36, 20, 64) + 'px', height: choiceInt(d.choiceMinHeight, 85, 44, 160) + 'px' };
    for (const [k, v] of Object.entries(choiceVars)) form.style.setProperty('--aa-choice-' + k, String(v));
    panel?.classList.toggle('astro-wizard-panel', !!d.wizard);
    form.classList.toggle('astro-wizard', !!d.wizard);
    const heading = form.querySelector('h2:not([hidden])'); if (heading) heading.textContent = d.title || 'Enter your birth details';
}

const languageLabel = $('lang').closest('label');
$('dynamicFields').before(languageLabel);
const progress = document.createElement('div'); progress.id = 'wizardProgress'; progress.hidden = true;
const percentLabel = document.createElement('strong'); percentLabel.id = 'wizardPercent';
const track = document.createElement('div'); track.className = 'pb'; const bar = document.createElement('div'); bar.id = 'wizardBar'; track.append(bar); progress.append(percentLabel, track); $('dynamicFields').before(progress);
for (const [id, label] of [['wizardBack', 'Back'], ['wizardNext', 'Next']]) { const b = document.createElement('button'); b.type = 'button'; b.id = id; b.className = 'btn ' + (id === 'wizardBack' ? 's' : ''); b.textContent = label; b.hidden = true; $('generate').before(b); }
let step = 0, fields = [], wizard = false, approximateRun = false;
const words = { en: ['Back', 'Next', 'Generate Prediction', 'Completed', "I don’t know the exact time", 'Select approximate birth time', 'Early Morning', 'Morning', 'Noon', 'Evening', 'Night', 'Midnight', 'Please complete this field.'], ta: ['பின்', 'அடுத்து', 'பலன்களைப் பெறுங்கள்', 'நிறைவடைந்தது', 'சரியான நேரம் தெரியவில்லை', 'தோராயமான நேரத்தை தேர்வு செய்யவும்', 'அதிகாலை', 'காலை', 'நண்பகல்', 'மாலை', 'இரவு', 'நள்ளிரவு', 'இந்த விவரத்தை உள்ளிடவும்.'], ml: ['പിന്നോട്ട്', 'അടുത്തത്', 'ഫലം നേടുക', 'പൂർത്തിയായി', 'കൃത്യമായ സമയം അറിയില്ല', 'ഏകദേശ സമയം തിരഞ്ഞെടുക്കുക', 'പുലർച്ചെ', 'രാവിലെ', 'ഉച്ച', 'വൈകുന്നേരം', 'രാത്രി', 'അർദ്ധരാത്രി', 'ഈ വിവരം നൽകുക.'] };
const periods = ['00:00–05:59', '06:00–11:59', '12:00–13:59', '14:00–18:59', '19:00–23:59', 'Around 00:00'];
const tr = () => words[$('lang').value] || words.en;
function updateStep() {
    fields.forEach((f, i) => f.w.hidden = wizard && i !== step);
    $('wizardProgress').hidden = !wizard;
    const pct = step === 0 ? 0 : Number(fields[step - 1]?.f.progress ?? Math.round(step / Math.max(fields.length, 1) * 100));
    $('wizardPercent').textContent = Math.max(0, Math.min(100, pct)) + '% ' + tr()[3];
    $('wizardBar').style.width = Math.max(0, Math.min(100, pct)) + '%'; track.setAttribute('role', 'progressbar'); track.setAttribute('aria-label', tr()[3]); track.setAttribute('aria-valuenow', String(Math.max(0, Math.min(100, pct))));
    $('wizardBack').hidden = !wizard || step === 0; $('wizardNext').hidden = !wizard || step >= fields.length - 1;
    $('generate').hidden = wizard && step < fields.length - 1;
    $('wizardBack').textContent = tr()[0]; $('wizardNext').textContent = tr()[1]; $('generate').textContent = (typeof config.design_config?.buttonText === 'string' && config.design_config.buttonText.trim()) || (!boot.free && !paidReportId ? 'Generate Preview' : tr()[2]);
}
// Keep multilingual text; preserve punctuation needed by each field type.
function aaCleanFieldText(value, f) {
    const name = f.mapping === 'person.name' || ['name','full_name'].includes(f.key);
    const v = String(value ?? '').normalize('NFC');
    if (name) return v.replace(/[^\p{L}\p{M} .’'\-\u200c\u200d]/gu, '');
    if (f.type === 'location') return v.replace(/[^\p{L}\p{M}\p{N} ,.’'()\-\u200c\u200d]/gu, '');
    if (f.type === 'tel') return v.replace(/[^0-9+() \-]/g, '');
    if (f.type === 'email') return v; // Native email validation; @ is required.
    return v.replace(/[^\p{L}\p{M}\p{N} \t\n\r.,?!:;’'()\-\u200c\u200d]/gu, '');
}
function aaIsTextField(n) { return n.tagName === 'TEXTAREA' || ['text','search','tel','email'].includes(n.type); }
function aaCleanControl(n, f) {
    if (!aaIsTextField(n) || n.disabled || n.readOnly) return;
    const old = n.value, clean = aaCleanFieldText(old, f);
    if (old === clean) return;
    const pos = n.selectionStart;
    n.value = clean;
    if (pos !== null) { const next = aaCleanFieldText(old.slice(0,pos), f).length; try { n.setSelectionRange(next,next); } catch (_) {} }
}
function aaBindCleanControl(n, f) {
    if (!aaIsTextField(n)) return;
    aaCleanControl(n, f);
    n.addEventListener('input', e => { if (!e.isComposing) aaCleanControl(n,f); }, true);
    n.addEventListener('compositionend', () => { aaCleanControl(n,f); n.dispatchEvent(new Event('input', {bubbles:true})); });
}

function validField(item) { const { f, w } = item; if (f.disabled) return true; const v = controls.get(f.key)?.(); if (f.type === 'location' && v && !aaCoordsByField.has(f.key)) return false; if (f.required && (v == null || v === '' || v === false || (Array.isArray(v) && !v.length))) return false; return [...w.querySelectorAll('input:not([data-aa-time-part]),select:not([data-aa-time-part]),textarea')].every(n => n.disabled || n.checkValidity()); }
let aaLocationValidationBusy = false;
async function aaResolveFieldLocation(item) {
    if (!item || item.f.disabled || item.f.type !== 'location' || aaCoordsByField.has(item.f.key)) return;
    const input = item.w.querySelector('input');
    if (input?.value.trim()) { const resolve = aaLocationResolvers.get(input); if (!resolve) throw Error(locationMessage('select')); await resolve(); }
}
$('wizardNext').onclick = async () => {
    if (aaLocationValidationBusy) return;
    aaLocationValidationBusy = true;
    const button = $('wizardNext'); button.disabled = true;
    try { await aaResolveFieldLocation(fields[step]); if (!validField(fields[step])) { aaErrorPopup(tr()[12]); return; } $('err').textContent = ''; step++; updateStep(); aaSaveDraft(); }
    catch (e) { aaErrorPopup(e.message); }
    finally { aaLocationValidationBusy = false; button.disabled = false; }
};
$('wizardBack').onclick = () => { step = Math.max(0, step - 1); updateStep(); aaSaveDraft(); };
// Presentation adapter: the original time input remains the canonical value.
const aaTimeAdapters = new WeakMap();
function aaTimePicker(input, f) {
    if (f.timeStyle === 'native' || !['dropdown', 'split'].includes(f.timeStyle)) return;
    const is12 = String(f.format) === '12', seconds = f.seconds === true;
    const interval = [1, 5, 10, 15, 30].includes(Number(f.minuteStep)) ? Number(f.minuteStep) : 1;
    if (seconds) input.step = '1';
    const row = document.createElement('div');
    row.className = 'aa-time-parts';
    Object.assign(row.style, { display: 'flex', flexWrap: 'wrap', gap: '8px', alignItems: 'center', width: '100%' });
    input.after(row); input.style.display = 'none'; input.tabIndex = -1;
    const pad = v => String(v).padStart(2, '0');
    const parts = [];
    function part(label, min, max, step) {
        const n = document.createElement(f.timeStyle === 'split' ? 'input' : 'select');
        n.dataset.aaTimePart = '1'; n.setAttribute('aria-label', label);
        Object.assign(n.style, { flex: '1 1 60px', minWidth: '0', width: '0', boxSizing: 'border-box' });
        if (n.tagName === 'SELECT') {
            n.add(new Option(label, ''));
            for (let i = min; i <= max; i += step) n.add(new Option(pad(i), pad(i)));
        } else { n.type = 'number'; n.min = min; n.max = max; n.step = step; n.placeholder = label; }
        row.append(n); parts.push(n); n.addEventListener('input', commit); n.addEventListener('change', commit); return n;
    }
    const h = part('HH', is12 ? 1 : 0, is12 ? 12 : 23, 1), m = part('MM', 0, 59, interval), sec = seconds ? part('SS', 0, 59, 1) : null;
    let meridian = 'AM', ampm = null, buttons = [];
    if (is12) {
        if (f.ampmStyle === 'dropdown') {
            ampm = document.createElement('select'); ampm.dataset.aaTimePart = '1'; ampm.setAttribute('aria-label', 'AM / PM');
            ['AM', 'PM'].forEach(v => ampm.add(new Option(v, v))); ampm.style.flex = '0 1 80px'; ampm.style.minWidth = '0'; row.append(ampm);
            ampm.addEventListener('change', () => { meridian = ampm.value; commit(); });
        } else {
            const group = document.createElement('div'); group.setAttribute('role', 'group'); group.setAttribute('aria-label', 'AM / PM'); group.style.display = 'flex'; group.style.gap = '4px'; row.append(group);
            ['AM', 'PM'].forEach(v => { const b = document.createElement('button'); b.type = 'button'; b.textContent = v; Object.assign(b.style, { padding: '8px', border: '1px solid var(--astro-border)', borderRadius: 'var(--astro-radius)', cursor: 'pointer' }); b.onclick = () => { meridian = v; paint(); commit(); }; group.append(b); buttons.push(b); });
        }
    }
    function paint() { buttons.forEach(b => { const active = b.textContent === meridian; b.setAttribute('aria-pressed', String(active)); b.style.background = active ? 'var(--astro-primary)' : 'var(--astro-bg)'; b.style.color = active ? '#fff' : 'var(--astro-text)'; }); }
    function commit() {
        if (input.disabled || input.readOnly) return;
        const complete = parts.every(n => n.value !== '' && n.checkValidity());
        input.setCustomValidity(!complete && parts.some(n => n.value !== '') ? 'Complete birth time' : '');
        const hour = Number(h.value), minute = Number(m.value), second = sec ? Number(sec.value) : 0;
        input.value = complete ? pad(is12 ? (hour % 12) + (meridian === 'PM' ? 12 : 0) : hour) + ':' + pad(minute) + (seconds ? ':' + pad(second) : '') : '';
        input.dispatchEvent(new Event('change', { bubbles: true }));
    }
    function setPart(n, v) { if (n.tagName === 'SELECT' && v !== '' && ![...n.options].some(o => o.value === v)) n.add(new Option(v, v)); n.value = v; }
    function sync() {
        input.setCustomValidity('');
        const match = input.value.match(/^(\d{2}):(\d{2})(?::(\d{2}))?$/);
        const hour = match ? Number(match[1]) : 0;
        setPart(h, match ? pad(is12 ? (hour % 12 || 12) : hour) : ''); setPart(m, match ? match[2] : ''); if (sec) setPart(sec, match ? (match[3] || '00') : '');
        meridian = hour >= 12 ? 'PM' : 'AM'; if (ampm) ampm.value = meridian; paint();
        row.hidden = input.hidden; row.style.display = input.hidden ? 'none' : 'flex';
        [...parts, ...(ampm ? [ampm] : []), ...buttons].forEach(n => n.disabled = input.disabled || input.readOnly);
    }
    aaTimeAdapters.set(input, sync); sync();
}
function aaSyncTimePickers(w) { w.querySelectorAll('input[type=time]').forEach(n => aaTimeAdapters.get(n)?.()); w.querySelectorAll('input[type=date]').forEach(n => aaDateAdapters.get(n)?.()); }


const aaDateAdapters = new WeakMap();
function aaDatePicker(input, f, updates) {
    if (f.min) input.min = f.min;
    if (f.max) input.max = f.max;
    if (!['split','dropdown'].includes(f.dateStyle)) return;
    const row = document.createElement('div');
    row.className = 'aa-date-parts';
    Object.assign(row.style,{display:'grid',gridTemplateColumns:'repeat(3,minmax(0,1fr))',gap:'8px',width:'100%'});
    input.after(row); input.style.display='none'; input.tabIndex=-1;
    const parts = {}, pad = n => String(n).padStart(2,'0');
    const order = f.dateFormat === 'YYYY-MM-DD' ? ['year','month','day'] : f.dateFormat === 'MM/DD/YYYY' ? ['month','day','year'] : ['day','month','year'];
    const today = new Date();
    const min = Number(input.min.slice(0,4)) || 1900;
    const max = Number(input.max.slice(0,4)) || today.getFullYear();
    const labels = {en:{day:'Day',month:'Month',year:'Year'},ta:{day:'நாள்',month:'மாதம்',year:'ஆண்டு'},ml:{day:'ദിവസം',month:'മാസം',year:'വർഷം'}};
    for (const key of order) {
        const n = document.createElement(f.dateStyle === 'dropdown' ? 'select' : 'input');
        n.dataset.aaTimePart='1'; n.style.minWidth='0'; n.style.width='100%'; n.style.boxSizing='border-box';
        if(n.tagName==='SELECT') {
            n.add(new Option('',''));
            const lo=key==='year'?min:1, hi=key==='year'?max:key==='month'?12:31;
            for(let i=lo;i<=hi;i++){const v=key==='year'?String(i):pad(i);n.add(new Option(v,v));}
        } else {n.type='text';n.inputMode='numeric';n.maxLength=key==='year'?4:2;}
        n.disabled=input.disabled||input.readOnly;
        parts[key]=n;row.append(n);
        updates.push(()=>{const label=(labels[$('lang').value]||labels.en)[key];n.setAttribute('aria-label',label);if(n.tagName==='SELECT')n.options[0].textContent=label;else n.placeholder=label;});
        n.addEventListener('input',commit);n.addEventListener('change',commit);
    }
    function commit(){
        const y=parts.year.value,m=parts.month.value,d=parts.day.value;
        const candidate=/^\d{4}$/.test(y)&&/^\d{1,2}$/.test(m)&&/^\d{1,2}$/.test(d)?`${y}-${pad(m)}-${pad(d)}`:'';
        const previous=input.value;
        input.value=candidate;
        input.setCustomValidity(!input.value && (y||m||d)?'Enter a valid date':'');
        if(previous!==input.value)input.dispatchEvent(new Event('change',{bubbles:true}));
    }
    function sync(){
        input.setCustomValidity('');
        const [y='',m='',d='']=input.value.split('-');
        for(const [key,v] of Object.entries({year:y,month:m,day:d})){
            const n=parts[key];
            if(v&&n.tagName==='SELECT'&&![...n.options].some(o=>o.value===v))n.add(new Option(v,v));
            n.value=v;
        }
    }
    aaDateAdapters.set(input,sync);sync();
}

function loadConfig(x) {
    if (!Array.isArray(x.form_config) || !Array.isArray(x.topics_config)) throw Error('Invalid configuration');
    config = x; const d = x.design_config || {}; wizard = !!d.wizard; applySavedDesign(d); step = 0; controls.clear(); fields = []; selectedCoords = null; aaCoordsByField.clear(); aaMultiFacts=null;
    $('domainTitle').textContent = x.general?.name || 'Astro Domain'; $('reportDomain').textContent = $('domainTitle').textContent; $('domainDesc').textContent = x.general?.short_description || ''; $('configStatus').textContent = 'Configuration loaded';
    const root = $('dynamicFields'); root.replaceChildren(); root.classList.toggle('wizard', wizard); root.removeAttribute('style');
    $('lang').replaceChildren(); for (const code of x.general?.languages || ['en']) $('lang').add(new Option(aaLanguageName(code), code));
    $('lang').selectedIndex = -1; languageLabel.hidden = true; languageLabel.style.display = 'none';
    for (const f of x.form_config) {
        if (['heading', 'description', 'divider', 'button'].includes(f.type)) continue;
        if (f.type === 'password') continue;
        if (['file', 'image'].includes(f.type)) throw Error('File fields are not supported in this test.');
        const w = document.createElement('div'), l = document.createElement('label'); l.className = 'astro-question'; w.className = 'astro-field'; w.append(l); root.append(w); w.style.gridColumn = Number(f.width) > 1 ? '1 / -1' : '';
        const translations = () => f.translations?.[$('lang').value] || {}; const updates = []; let n;
        const opts = (f.options || []).map(o => typeof o === 'string' ? o : o.value);
        const optionLabel = (o, i) => translations().options?.[i] || o;
        if (f.type === 'time' && f.approximate) {
            const exact = document.createElement('input'); exact.type = 'time'; exact.required = !!f.required; exact.readOnly = !!f.readonly; exact.value = f.default || ''; w.append(exact); aaTimePicker(exact, f);
            const check = document.createElement('input'); check.type = 'checkbox'; const cl = document.createElement('label'), ct = document.createTextNode(''); cl.className = 'astro-unknown'; cl.append(check, ct); w.append(cl);
            const box = document.createElement('div'); box.className = 'approx-box'; box.hidden = true; const title = document.createElement('strong'); box.append(title); const row = document.createElement('div'); row.className = 'choice-grid'; box.append(row); w.append(box);
            periods.forEach((p, i) => { const lab = document.createElement('label'), r = document.createElement('input'), t = document.createElement('span'); lab.className = 'choice-card'; r.type = 'radio'; r.name = 'period_' + fields.length; r.value = p; r.disabled = true; lab.append(r, t); row.append(lab); updates.push(() => t.textContent = tr()[6 + i] + ' · ' + p); });
            check.onchange = () => { exact.hidden = check.checked; exact.disabled = check.checked || !!f.disabled; box.hidden = !check.checked; row.querySelectorAll('input').forEach(r => r.disabled = !check.checked || !!f.disabled); aaSyncTimePickers(w); };
            exact.disabled = check.disabled = !!f.disabled; aaSyncTimePickers(w); updates.push(() => { ct.textContent = ' ' + tr()[4]; title.textContent = tr()[5]; }); controls.set(f.key, () => check.checked ? (row.querySelector(':checked')?.value ? 'approximate: ' + row.querySelector(':checked').value : '') : exact.value);
        } else if (f.type === 'radio' && f.choiceStyle !== 'dropdown') {
            const row = document.createElement('div'); row.className = 'choice-grid' + (d.choiceStyle === 'card' ? ' aa-global-choice' : d.choiceStyle === 'radio' ? ' aa-global-choice aa-global-radio' : ''); w.append(row); opts.forEach((o, i) => { const lab = document.createElement('label'), r = document.createElement('input'), t = document.createElement('span'); lab.className = 'choice-card'; r.type = 'radio'; r.name = 'choice_' + fields.length; r.value = o; r.required = !!f.required; r.disabled = !!f.disabled; r.checked = o === f.default; lab.append(r); if ((typeof d.iconCards === 'boolean' ? d.iconCards : f.iconCards)) { const icon = document.createElement('span'); icon.className = 'choice-icon'; if (d.choiceStyle === 'radio') icon.append(aaChoiceSvg(o)); else icon.textContent = ({ male: '♂', female: '♀' })[String(o).toLowerCase()] || '✦'; lab.append(icon); } lab.append(t); row.append(lab); updates.push(() => t.textContent = optionLabel(o, i)); }); controls.set(f.key, () => row.querySelector(':checked')?.value || '');
        } else {
            if (['select', 'radio', 'multiselect'].includes(f.type)) { n = document.createElement('select'); n.multiple = f.type === 'multiselect'; if (!n.multiple) n.add(new Option('—', '')); opts.forEach((o, i) => { const op = new Option(o, o); n.add(op); updates.push(() => op.textContent = optionLabel(o, i)); }); } else if (f.type === 'textarea') n = document.createElement('textarea'); else { n = document.createElement('input'); n.type = ['date', 'time', 'number', 'email', 'tel', 'password', 'range', 'checkbox'].includes(f.type) ? f.type : 'text'; }
            n.required = !!f.required; n.disabled = !!f.disabled; n.readOnly = !!f.readonly; n.value = f.type === 'location' ? '' : (f.default || ''); w.append(n); aaBindCleanControl(n, f); if (f.type === 'time') aaTimePicker(n, f); if (f.type === 'date') aaDatePicker(n, f, updates); if (f.type === 'location') attachLocationAutocomplete(n, c => { aaSetLocation(f,c); aaSaveDraft(); }); updates.push(() => n.placeholder = translations().placeholder || f.placeholder || ''); controls.set(f.key, () => n.disabled ? undefined : n.multiple ? [...n.selectedOptions].map(o => o.value) : n.type === 'checkbox' ? n.checked : n.value);
        }
        const help = document.createElement('p'); help.className = 'note'; w.append(help); updates.push(() => { l.textContent = translations().label || f.label || f.key; help.textContent = translations().help || f.help || ''; }); fields.push({ f, w, updates });
    }
    $('lang').onchange = () => { document.documentElement.lang = $('lang').value; languageLabel.firstChild.textContent = ({ en: 'Report language', ta: 'அறிக்கை மொழி', ml: 'റിപ്പോർട്ട് ഭാഷ' })[$('lang').value] || 'Report language'; fields.forEach(i => i.updates.forEach(fn => fn())); updateStep(); aaSyncLanguageToolbar(); }; $('lang').onchange();
}
function sections() {
    return config.topics_config.filter(t => t.enabled !== false).map(t => {
        const title = typeof t === 'string' ? t : t.title;
        return [title, title];
    });
}

async function llmOnce(user, signal, languageCode = $('lang').value) {
    const context = JSON.parse(user);
    context.language_code = languageCode;
    const r = await fetch(boot.endpoint, {
        method: 'POST',
        credentials: 'same-origin',
        cache: 'no-store',
        signal,
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ csrf: boot.csrf, report_id: paidReportId || pendingOrder?.id, restore_only: restoringReport, context })
    });
    const raw = await r.text();
    let j;
    try { j = JSON.parse(raw); } catch { j = null; }
    if (r.ok && j?.success && j.pending === true) {
        const error = new Error('Prediction pending');
        error.pending = true;
        error.retryAfter = j.retry_after;
        throw error;
    }
    if (!r.ok || !j?.success) {
        const error = new Error('Service temporarily unavailable.');
        error.status = r.status;
        error.code = j?.code;
        error.retryAfter = j?.retry_after;
        throw error;
    }
    if (typeof j.text !== 'string' || !j.text.trim()) throw new Error('Empty prediction response.');
    return j.text;
}

async function llm(user, signal, languageCode) {
    const deadline = Date.now() + 180000;
    let failures = 0;
    for (; ;) {
        try { return await llmOnce(user, signal, languageCode); }
        catch (e) {
            if (signal.aborted) throw e;
            if (!e.pending && (failures++ >= 2 || ['PROVIDER_QUOTA', 'SESSION_RATE_LIMIT', 'PREDICTION_FAILED'].includes(e.code) || ![429, 502, 503, 504].includes(e.status))) throw e;
            const delay = Math.max(e.pending ? 5 : 2 ** failures, Number(e.retryAfter) || 0);
            if (Date.now() + delay * 1000 > deadline || delay > 30) throw e;
            $('lc').textContent = languageCode === 'ta' ? 'உங்கள் அறிக்கை தயாராகிறது… மீண்டும் இணைக்கிறோம்.' : 'Preparing your report… reconnecting automatically.';
            await new Promise((resolve, reject) => {
                const cancel = () => { clearTimeout(timer); reject(new DOMException('Aborted', 'AbortError')); };
                const timer = setTimeout(() => { signal.removeEventListener('abort', cancel); resolve(); }, delay * 1000 + Math.random() * 500);
                signal.addEventListener('abort', cancel, { once: true }); if (signal.aborted) cancel();
            });
        }
    }
}

let pendingTimer;
function showReportPending(code, seconds = 1800) {
    const messages = {
        en: ['Your report is being prepared', 'Please check again in 30 minutes.'],
        ta: ['உங்கள் அறிக்கை தயாராகிறது', '30 நிமிடங்களுக்குப் பிறகு மீண்டும் பார்க்கவும்.'],
        ml: ['നിങ്ങളുടെ റിപ്പോർട്ട് തയ്യാറാക്കുന്നു', 'ദയവായി 30 മിനിറ്റിന് ശേഷം വീണ്ടും പരിശോധിക്കുക.'],
        hi: ['आपकी रिपोर्ट तैयार हो रही है', 'कृपया 30 मिनट बाद फिर देखें।'],
        te: ['మీ నివేదిక సిద్ధమవుతోంది', 'దయచేసి 30 నిమిషాల తర్వాత మళ్లీ చూడండి.'],
        kn: ['ನಿಮ್ಮ ವರದಿ ಸಿದ್ಧವಾಗುತ್ತಿದೆ', 'ದಯವಿಟ್ಟು 30 ನಿಮಿಷಗಳ ನಂತರ ಮತ್ತೆ ನೋಡಿ.'],
        bn: ['আপনার প্রতিবেদন প্রস্তুত হচ্ছে', 'অনুগ্রহ করে ৩০ মিনিট পরে আবার দেখুন।'],
        mr: ['आपला अहवाल तयार होत आहे', 'कृपया ३० मिनिटांनंतर पुन्हा पहा.'],
        gu: ['તમારો અહેવાલ તૈયાર થઈ રહ્યો છે', 'કૃપા કરીને 30 મિનિટ પછી ફરી જુઓ.'],
        pa: ['ਤੁਹਾਡੀ ਰਿਪੋਰਟ ਤਿਆਰ ਹੋ ਰਹੀ ਹੈ', 'ਕਿਰਪਾ ਕਰਕੇ 30 ਮਿੰਟ ਬਾਅਦ ਮੁੜ ਵੇਖੋ।'],
        ur: ['آپ کی رپورٹ تیار ہو رہی ہے', 'براہ کرم 30 منٹ بعد دوبارہ دیکھیں۔']
    };
    const msg = messages[String(code).toLowerCase().split('-')[0]] || messages.en;
    const panel = document.createElement('section'); panel.className = 'aa-report-pending'; panel.setAttribute('role', 'status');
    const icon = document.createElement('div'); icon.className = 'aa-pending-icon'; icon.setAttribute('aria-hidden', 'true');
    const title = document.createElement('h2'); title.textContent = msg[0];
    const note = document.createElement('p'); note.textContent = msg[1];
    clearTimeout(pendingTimer); pendingTimer = setTimeout(() => location.reload(), Math.max(5, seconds) * 1000);
    panel.append(icon, title, note); $('preds').replaceChildren(panel); $('preds').style.display = 'block';
    $('report').style.display = 'block'; $('ld').style.display = 'none'; $('printReport').hidden = true; $('resumeReport').hidden = true; $('payPreview').hidden = true;
}
let aaVisualTimer;
function aaVisualProgress(base, ceiling) {
    clearInterval(aaVisualTimer); let visual = base;
    const paint = () => { $('lp').textContent = Math.floor(visual) + '%'; $('lb').style.width = visual + '%'; $('aaProgressRing').style.strokeDashoffset = String(100 - visual); };
    paint(); if (base >= 100) return;
    aaVisualTimer = setInterval(() => { if ($('ld').style.display === 'none') { clearInterval(aaVisualTimer); return; } visual = Math.min(ceiling, visual + Math.max(.12, (ceiling - visual) * .10)); paint(); }, 180);
}
function aaLoaderUpdate(topics, completed, active, language, saved = null) {
    const instantOption = (boot.deliveryOptions || []).find(o => o.id === 'instant') || (boot.deliveryOptions || []).find(o => Number(o.seconds) === 0);
    $('aaSelectedTimeNote').hidden = false;
    $('aaSelectedTimeNote').textContent = String(instantOption?.text || '').trim() || aaDeliveryText(language)[1];
    const labels = ({ ta: ['உங்கள் அறிக்கை தயாராகிறது', 'காத்திருக்கிறது', 'தயாராகிறது', 'முடிந்தது', 'பகுதிகள் முடிந்தன'], ml: ['നിങ്ങളുടെ റിപ്പോർട്ട് തയ്യാറാക്കുന്നു', 'കാത്തിരിക്കുന്നു', 'തയ്യാറാക്കുന്നു', 'പൂർത്തിയായി', 'ഭാഗങ്ങൾ പൂർത്തിയായി'] })[String(language).toLowerCase().split('-')[0]] || ['Preparing your report', 'Waiting', 'Processing', 'Completed', 'Topics completed'];
    const percent = topics.length ? Math.round(completed / topics.length * 100) : 0;
    $('lt').textContent = labels[0];
    $('aaWaitNote').textContent = ({ ta: 'சில நிமிடங்கள் ஆகலாம். பின்னர் மீண்டும் பார்க்கலாம். சதவீதம் தோராயமானது.', ml: 'കുറച്ച് മിനിറ്റ് എടുത്തേക്കാം. പിന്നീട് മടങ്ങിവരാം. ശതമാനം ഏകദേശമാണ്.' })[language] || 'This may take a few minutes. You may return later. Progress is estimated.';
    $('aaLeaveReport').textContent = ({ ta: 'பின்னர் பார்க்கவும்', ml: 'പിന്നീട് കാണുക' })[language] || 'Leave and return later';
    $('lc').textContent = topics[active]?.[0] || (completed === topics.length ? labels[3] : labels[2]);
    $('lp').textContent = percent + '%';
    $('lb').style.width = percent + '%';
    $('lb').parentElement.setAttribute('aria-valuenow', String(percent));
    $('ln').textContent = completed + ' / ' + topics.length;
    $('le').textContent = labels[4];
    $('aaProgressRing').style.strokeDashoffset = String(100 - percent);
    aaVisualProgress(percent, Math.min(99, percent + Math.max(0, 100 / Math.max(1, topics.length) - 2)));
    const list = $('aaLoadingTopics');
    list.replaceChildren();
    topics.forEach((topic, i) => {
        const row = document.createElement('div');
        const done = saved ? saved.includes(topic[0]) : i < completed; row.className = 'aa-topic-row ' + (done ? 'is-done' : i === active ? 'is-active' : '');
        const title = document.createElement('span'); title.textContent = String(i + 1).padStart(2, '0') + ' · ' + topic[0];
        const state = document.createElement('small'); state.textContent = labels[done ? 3 : i === active ? 2 : 1];
        row.append(title, state); list.append(row);
    });
}


// Delivery selection opens after valid Generate submission.
const aaDeliveryLabels = {
    en: ['Report delivery time', 'Instant Report', 'Preparing your report', 'Time remaining', 'Waiting for report completion', 'You may return later. Delivery progress is time-based.', 'Leave and return later'],
    ta: ['அறிக்கை பெறும் நேரம்', 'உடனடி அறிக்கை', 'உங்கள் அறிக்கை தயாராகிறது', 'மீதமுள்ள நேரம்', 'அறிக்கை முடிவடைய காத்திருக்கிறது', 'பின்னர் மீண்டும் பார்க்கலாம். இது நேர அடிப்படையிலான முன்னேற்றம்.', 'பின்னர் பார்க்கவும்'],
    ml: ['റിപ്പോർട്ട് ലഭിക്കുന്ന സമയം', 'തൽക്ഷണ റിപ്പോർട്ട്', 'നിങ്ങളുടെ റിപ്പോർട്ട് തയ്യാറാക്കുന്നു', 'ശേഷിക്കുന്ന സമയം', 'റിപ്പോർട്ട് പൂർത്തിയാകാൻ കാത്തിരിക്കുന്നു', 'പിന്നീട് മടങ്ങിവരാം.', 'പിന്നീട് കാണുക'],
    hi: ['रिपोर्ट प्राप्त करने का समय', 'तत्काल रिपोर्ट', 'आपकी रिपोर्ट तैयार हो रही है', 'शेष समय', 'रिपोर्ट पूरी होने की प्रतीक्षा', 'आप बाद में लौट सकते हैं।', 'बाद में लौटें'],
    te: ['నివేదిక అందే సమయం', 'తక్షణ నివేదిక', 'మీ నివేదిక సిద్ధమవుతోంది', 'మిగిలిన సమయం', 'నివేదిక పూర్తయ్యే వరకు వేచి ఉండండి', 'తర్వాత తిరిగి రావచ్చు.', 'తర్వాత తిరిగి రండి'],
    gu: ['રિપોર્ટ મળવાનો સમય', 'તાત્કાલિક રિપોર્ટ', 'તમારો રિપોર્ટ તૈયાર થઈ રહ્યો છે', 'બાકી સમય', 'રિપોર્ટ પૂર્ણ થવાની રાહ', 'તમે પછી પાછા આવી શકો છો.', 'પછી પાછા આવો'],
    ur: ['رپورٹ ملنے کا وقت', 'فوری رپورٹ', 'آپ کی رپورٹ تیار ہو رہی ہے', 'باقی وقت', 'رپورٹ مکمل ہونے کا انتظار', 'آپ بعد میں واپس آ سکتے ہیں۔', 'بعد میں واپس آئیں']
};
function aaDeliveryText(lang) { return aaDeliveryLabels[lang] || aaDeliveryLabels.en; }
function aaDeliveryDuration(seconds, lang) {
    const unit = seconds % 86400 === 0 ? 'day' : seconds % 3600 === 0 ? 'hour' : 'minute';
    const value = seconds / ({ day: 86400, hour: 3600, minute: 60 }[unit]);
    try { return new Intl.NumberFormat(lang, { style: 'unit', unit, unitDisplay: 'long' }).format(value); } catch (_) { return value + ' ' + unit; }
}
let aaSelectedDelivery = '';
let aaDeliveryDialogPending = false;
const aaDeliveryPopupLabels = {
    en: ['Choose your preferred delivery time.', 'Continue', 'Cancel', 'No delivery options are configured.'],
    ta: ['விருப்பமான அறிக்கை பெறும் நேரத்தைத் தேர்வு செய்யவும்.', 'தொடரவும்', 'ரத்து செய்', 'அறிக்கை பெறும் நேரம் அமைக்கப்படவில்லை.'],
    ml: ['നിങ്ങൾക്ക് അനുയോജ്യമായ സമയം തിരഞ്ഞെടുക്കുക.', 'തുടരുക', 'റദ്ദാക്കുക', 'സമയം ക്രമീകരിച്ചിട്ടില്ല.'],
    hi: ['अपना पसंदीदा समय चुनें।', 'जारी रखें', 'रद्द करें', 'समय विकल्प उपलब्ध नहीं हैं।'],
    te: ['మీకు కావలసిన సమయాన్ని ఎంచుకోండి.', 'కొనసాగించండి', 'రద్దు చేయండి', 'సమయ ఎంపికలు అందుబాటులో లేవు.'],
    gu: ['તમારો પસંદગીનો સમય પસંદ કરો.', 'ચાલુ રાખો', 'રદ કરો', 'સમય વિકલ્પો ઉપલબ્ધ નથી.'],
    ur: ['اپنا پسندیدہ وقت منتخب کریں۔', 'جاری رکھیں', 'منسوخ کریں', 'وقت کے اختیارات دستیاب نہیں ہیں۔']
};
function aaChooseDelivery() {
    const lang = $('lang').value || 'en', labels = aaDeliveryText(lang), copy = aaDeliveryPopupLabels[lang] || aaDeliveryPopupLabels.en;
    const options = boot.deliveryOptions || [];
    if (!options.length) throw Error(copy[3]);
    const dialog = document.createElement('dialog');
    dialog.id = 'aaDeliveryDialog'; dialog.className = 'aa-pref-dialog'; dialog.lang = lang; dialog.dir = lang === 'ur' ? 'rtl' : 'ltr';
    dialog.setAttribute('aria-labelledby', 'aaDeliveryHeading');
    dialog.innerHTML = '<form><h2 id="aaDeliveryHeading"></h2><p></p><div class="aa-language-options" role="group"></div><button class="aa-pref-submit" type="submit" disabled></button><button class="aa-delivery-cancel" type="button"></button></form>';
    dialog.querySelector('h2').textContent = labels[0]; dialog.querySelector('p').textContent = copy[0];
    const list = dialog.querySelector('.aa-language-options'), next = dialog.querySelector('[type=submit]'), cancel = dialog.querySelector('.aa-delivery-cancel');
    next.textContent = copy[1]; cancel.textContent = copy[2]; list.setAttribute('aria-label', labels[0]);
    let chosen = '';
    const defaultOption = options.find(o => o.is_default === true) || options.find(o => Number(o.seconds) === 0) || options[0];
    for (const option of options) {
        const button = document.createElement('button'); button.type = 'button'; const content = document.createElement('span'); content.className = 'aa-delivery-content'; const title = document.createElement('span'); title.className = 'aa-delivery-title'; title.textContent = option.seconds ? aaDeliveryDuration(option.seconds, lang) : labels[1]; content.append(title); button.append(content); button.setAttribute('aria-pressed', 'false');
        button.onclick = () => { chosen = option.id; next.disabled = false; for (const el of list.children) { el.classList.toggle('is-selected', el === button); el.setAttribute('aria-pressed', String(el === button)); } };
        if (option.is_default === true) { const tag = document.createElement('small'); tag.className = 'aa-delivery-description'; tag.textContent = ({ ta: 'இயல்புநிலை', ml: 'ഡിഫോൾട്ട്' })[lang] || 'Default'; tag.style.fontWeight = '700'; content.append(tag); }
        if (option.text) { const desc = document.createElement('small'); desc.className = 'aa-delivery-description'; desc.textContent = option.text; content.append(desc); }
        list.append(button);
        if (option === defaultOption) button.click();
    }
    return new Promise((resolve, reject) => {
        dialog.addEventListener('close', () => { const result = dialog.returnValue === 'confirm' ? chosen : ''; dialog.remove(); resolve(result); }, { once: true });
        dialog.querySelector('form').onsubmit = e => { e.preventDefault(); if (chosen) dialog.close('confirm'); };
        cancel.onclick = () => dialog.close('cancel');
        document.body.append(dialog); try { dialog.showModal(); } catch (err) { dialog.remove(); reject(err); }
    });
}
async function aaDeliveryWait(status, job, signal, lang) {
    const total = Number(status.delivery_seconds) || 0; if (!total) return status;
    const labels = aaDeliveryText(lang); clearInterval(aaVisualTimer);
    $('aaLoadingTopics').replaceChildren(); $('aaLeaveReport').hidden = false; $('aaLeaveReport').textContent = labels[6]; $('aaWaitNote').textContent = labels[5]; $('lt').textContent = labels[2]; $('le').textContent = labels[3];
    const selected = (boot.deliveryOptions || []).find(o => o.id === status.delivery_option) || (boot.deliveryOptions || []).find(o => Number(o.seconds) === total);
    const duration = aaDeliveryDuration(total, lang);
    const messages = { ta: `உங்கள் விருப்பப்படி, நீங்கள் தேர்வு செய்த ${duration} அறிக்கை தயாரிக்கப்பட்டு வருகிறது.`, ml: `നിങ്ങൾ തിരഞ്ഞെടുത്ത ${duration} സമയക്രമം അനുസരിച്ച് റിപ്പോർട്ട് തയ്യാറാക്കുന്നു.`, hi: `आपके चुने हुए ${duration} के अनुसार रिपोर्ट तैयार हो रही है।`, te: `మీరు ఎంచుకున్న ${duration} ప్రకారం నివేదిక సిద్ధమవుతోంది.`, gu: `તમે પસંદ કરેલા ${duration} મુજબ રિપોર્ટ તૈયાર થઈ રહ્યો છે.`, ur: `آپ کے منتخب کردہ ${duration} کے مطابق رپورٹ تیار ہو رہی ہے۔` };
    const note = $('aaSelectedTimeNote');
    note.textContent = (messages[lang] || `Your report is being prepared according to your selected delivery time: ${duration}.`) + (selected?.text ? '\n' + selected.text : '');
    note.hidden = false;
    let deadline = performance.now() + Number(status.delivery_remaining) * 1000;
    const paint = () => { const left = Math.max(0, Math.ceil((deadline - performance.now()) / 1000)); const percent = Math.min(status.done.length < status.total ? 99 : 100, Math.max(0, Math.floor((1 - left / total) * 100))); $('lc').textContent = left ? aaDeliveryDuration(total, lang) : labels[4]; const parts = [Math.floor(left / 60) % 60, left % 60]; if (left >= 3600) parts.unshift(Math.floor(left / 3600)); $('ln').textContent = parts.map(n => String(n).padStart(2, '0')).join(':'); $('lp').textContent = percent + '%'; $('lb').style.width = percent + '%'; $('lb').parentElement.setAttribute('aria-valuenow', String(percent)); $('aaProgressRing').style.strokeDashoffset = String(100 - percent); };
    paint(); const timer = setInterval(paint, 250);
    try { while (!signal.aborted && (status.delivery_remaining > 0 || status.done.length < status.total)) { await new Promise(r => setTimeout(r, status.delivery_remaining > 0 ? 1000 : 3000)); if (signal.aborted) throw new DOMException('Aborted', 'AbortError'); status = await job('status'); deadline = performance.now() + Number(status.delivery_remaining) * 1000; paint(); } return status; } finally { clearInterval(timer); }
}

function aaReadyNavigation() { try { return boot.reportMode && sessionStorage.getItem('aa-ready:' + boot.draftScope) === String(boot.reportId); } catch (_) { return false; } }
async function runAll() {
    const { R, A, name, gender, ds } = LAST;
    const S = sections();
    const dataSnapshot = structuredClone(submitted),
        languageCodeSnapshot = $('lang').value;
    const controller = new AbortController();
    ab = controller;
    const sig = controller.signal;
    $('preds').replaceChildren();
    $('resumeReport').hidden = true;
    let complete = false;
    $('preds').style.display = 'block';
    $('ld').style.display = aaReadyNavigation() ? 'none' : 'block';
    $('aaLeaveReport').hidden = true;
    aaLoaderUpdate(S, 0, 0, languageCodeSnapshot);
    const active = ds.find(d => A.now >= d.st && A.now < d.en);
    const bh = active && bhuktis(active).find(b => A.now >= b.st && A.now < b.en);
    const saturnHouse = approximateRun ? null : (Math.floor(sidLon('Saturn', A.now) / 30) - Math.floor(R.P.Moon.l / 30) + 12) % 12 + 1;
    const facts = aaMultiFacts !== null ? aaMultiFacts : approximateRun ? 'Exact birth chart unavailable. Do not infer chart positions.' : 'Saturn house from natal Moon: ' + saturnHouse + '; Sade Sati active: ' + [12, 1, 2].includes(saturnHouse) + '\n' + A.ctx + '\nDetected rules: ' + JSON.stringify(A.y) + '\nCurrent date (IST): ' + fd(A.now) + '\nCurrent Saturn sign: ' + RAE[Math.floor(sidLon('Saturn', A.now) / 30)] + '\nCurrent dasha: ' + (active ? PT[active.L] + ' ' + fd(active.st) + ' to ' + fd(active.en) : 'Unavailable') + '\nCurrent bhukti: ' + (bh ? PT[bh.L] + ' ' + fd(bh.st) + ' to ' + fd(bh.en) : 'Unavailable') + '\nOnly Saturn transit is calculated; other transit dates are unavailable.';
    try {
        const job = async action => {
            const r = await fetch(boot.endpoint, { method: 'POST', credentials: 'same-origin', cache: 'no-store', signal: sig, headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ action, csrf: boot.csrf, report_id: paidReportId || pendingOrder?.id, context: { calculated_data: facts }, ...(!boot.reportMode && action === "queue" && aaSelectedDelivery ? { delivery_option: aaSelectedDelivery } : {}) }) });
            const j = await r.json(); if (j.code === 'REPORT_EXPIRED') { location.reload(); throw Error('Report expired'); } if (!r.ok || !j.success) throw Error(j.code === 'REPORT_SCHEMA' ? 'Report setup incomplete. Contact support.' : 'Report service unavailable. Please try again.' + (j.error_id ? ' Reference: ' + j.error_id : '')); return j;
        };
        let status = await job('queue');
        if (status.delivery_remaining <= 0 && status.done.length === status.total) $('ld').style.display = 'none';
        if (aaReadyNavigation() && (status.delivery_remaining > 0 || status.done.length < status.total)) $('ld').style.display = 'block';
        if (status.delivery_seconds > 0 && (status.delivery_remaining > 0 || status.done.length < status.total)) {
            $('payPreview').hidden = true;
            // Generate immediately, sequentially, without receiving prediction text.
            const generate = async () => {
                for (const [title] of S) {
                    while (!sig.aborted) {
                        const current = await job('status');
                        if (current.done.includes(title)) break;
                        if (current.retry_after > 0) {
                            await new Promise(r => setTimeout(r, Math.min(15, current.retry_after) * 1000));
                            continue;
                        }
                        const response = await fetch(boot.endpoint, {
                            method: 'POST', credentials: 'same-origin', cache: 'no-store', signal: sig,
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ action: 'generate_only', csrf: boot.csrf, report_id: paidReportId || pendingOrder?.id, context: { selected_topic: title, calculated_data: facts } })
                        });
                        const result = await response.json();
                        if (response.ok && result.generated) break;
                        if ([401, 403, 422].includes(response.status)) throw Error('Report generation unavailable.');
                        await new Promise(r => setTimeout(r, Math.max(3, Math.min(30, Number(result.retry_after) || 5)) * 1000));
                    }
                }
            };
            // Cron remains the fallback if the browser closes or a request fails.
            generate().catch(e => { if (!sig.aborted) console.warn('Background report generation deferred.'); });
            status = await aaDeliveryWait(status, job, sig, languageCodeSnapshot);
        }
        if (!boot.reportMode) {
            if (status.delivery_seconds > 0 && status.done.length === status.total) {
                try { sessionStorage.setItem('aa-ready:' + boot.draftScope, String(paidReportId || pendingOrder?.id)); } catch (_) { }
            }
            aaClearDraft(); location.replace(aaReportUrl(paidReportId || pendingOrder?.id)); return;
        }
        $('payPreview').hidden = true;
        if (status.retry_after > 0) { showReportPending(languageCodeSnapshot, status.retry_after); return; }
        restoringReport = false;
        aaLoaderUpdate(S, status.done.length, S.findIndex(t => !status.done.includes(t[0])), languageCodeSnapshot, status.done);
        $('aaLeaveReport').hidden = false;
        for (let i = 0; i < S.length; i++) {
            if (sig.aborted) break;

            aaLoaderUpdate(S, status.done.length, i, languageCodeSnapshot, status.done);
            const panel = document.createElement('section');
            panel.className = 'panel pred';
            const h = document.createElement('h2');
            h.textContent = aaReportText(S[i][0]);
            const body = document.createElement('div');
            body.className = 'pt';
            panel.append(h, body);
            $('preds').append(panel);
            try {
                const vars = {
                    form_data: dataSnapshot,
                    calculated_data: facts,
                    selected_topic: S[i][0],
                    current_date: fd(A.now),
                    language: $('lang').selectedOptions[0]?.textContent || 'Tamil'
                };
                let t;
                try { t = await llm(JSON.stringify(vars), sig, languageCodeSnapshot); }
                catch (e) {
                    throw e;
                }
                if (!status.done.includes(S[i][0])) status.done.push(S[i][0]);
                aaLoaderUpdate(S, status.done.length, i + 1, languageCodeSnapshot, status.done);
                renderPrediction(body, t.trim() || 'No response received.');
                if (!paidReportId) { const lock = document.createElement('div'); lock.className = 'aa-locked-lines'; lock.textContent = 'Full interpretation locked'; body.append(lock); }
            } catch (e) {
                if (sig.aborted) break;
                showReportPending(languageCodeSnapshot, Number(e.retryAfter) || 1800);
                return;
            }
            if (sig.aborted) break;

        }
        complete = !sig.aborted;
        if (complete && !paidReportId) await unlockReport();
    } catch (e) { if (!sig.aborted) { $('payPreview').hidden = true; aaErrorPopup(e.message); } } finally {
        if (ab === controller) {
            clearInterval(aaVisualTimer);
            if (boot.reportMode) { try { sessionStorage.removeItem('aa-ready:' + boot.draftScope); } catch (_) { } }
            restoringReport = false;
            $('ld').style.display = 'none';
            $('printReport').hidden = !complete || !paidReportId;
            $('resumeReport').hidden = true;
            $('generate').disabled = false;
        }
    }
}
$('resumeReport').onclick = () => { restoringReport = false; $('f').requestSubmit(); };


function render(R, name, place, date, time, gender) {
    if ($('aaComparisonProfiles')) $('aaComparisonProfiles').hidden=true;
    aaReportStatic();
    const mo = R.P.Moon.l,
        mn = nak(mo),
        sn = nak(R.P.Sun.l),
        ls = Math.floor(R.lg / 30),
        ms = Math.floor(mo / 30),
        ln = nak(R.lg),
        A = analyse(R);
    const tn = R.ti <= 15 ? aaReportText('சுக்ல பக்ஷம்') + ' — ' + (R.ti == 15 ? aaReportText('பௌர்ணமி') : aaReportText(TI[R.ti - 1])) : aaReportText('கிருஷ்ண பக்ஷம்') + ' — ' + (R.ti == 30 ? aaReportText('அமாவாசை') : aaReportText(TI[R.ti - 16]));
    const rows = [
        ['Name / பெயர்', name],
        ['Date / Time', date + ' · ' + time],
        ['Place / இடம்', place],
        ['Ayanamsa / அயனாம்சம்', dms(ayan(R.jd)) + ' (' + aaReportText('Lahiri') + ')'],
        ['Lagna / லக்கினம்', aaReportText(RA[ls]) + ' · ' + dms(R.lg % 30) + ' · ' + aaReportText(NK[ln.i]) + ' ' + ln.pada],
        ['Lagna lord / அதிபதி', aaReportText(LORD[ls])],
        ['Rasi / ராசி', aaReportText(RA[ms]) + ' — ' + aaReportText(LORD[ms])],
        ['Nakshatra / நட்சத்திரம்', aaReportText(NK[mn.i]) + ' — ' + aaReportText('Pada') + ' ' + mn.pada],
        ['Tithi / திதி', tn],
        ['Karana / கரணம்', R.ka],
        ['Nithya Yoga / யோகம்', R.yg],
        ['Vara / கிழமை', aaReportText(VA[R.wd])],
        ['Sun / சூரியன்', aaReportText(RA[Math.floor(R.P.Sun.l / 30)]) + ' — ' + aaReportText(NK[sn.i])]
    ];
    $('prof').replaceChildren();
    rows.forEach(r => {
        const tr = $('prof').insertRow();
        const th = document.createElement('th');
        th.textContent = aaReportText(r[0]);
        tr.append(th);
        tr.insertCell().textContent = [name, place].includes(r[1]) ? r[1] : aaReportText(r[1]);
    });
    const nv = {};
    for (const k in R.P) nv[k] = Math.floor(R.P[k].l * 9 / 30) % 12;
    chart($('d1'), A.sg, ls, 'ராசி<br>D1');
    chart($('d9'), nv, Math.floor(R.lg * 9 / 30) % 12, 'நவாம்சம்<br>D9');
    $('pl_t').innerHTML = '<tr><th>' + aaReportText('Planet / கிரகம்') + '</th><th>' + aaReportText('Longitude') + '</th><th>' + aaReportText('Rasi') + '</th><th>' + aaReportText('House') + '</th><th>' + aaReportText('In sign') + '</th><th>' + aaReportText('Nakshatra') + '</th><th>' + aaReportText('Pada') + '</th><th>' + aaReportText('Navamsa') + '</th></tr>' + [
        ['Lagna', R.lg]
    ].concat(Object.keys(R.P).map(k => [k, R.P[k].l])).map(([k, l]) => {
        const n = nak(l);
        return '<tr><td>' + (k === 'Lagna' ? aaReportText('லக்கினம்') : aaReportText(PT[k])) + (R.P[k] && R.P[k].r && k !== 'Rahu' && k !== 'Ketu' ? aaReportText(' (வ)') : '') + '</td><td>' + dms(l) + '</td><td>' + aaReportText(RA[Math.floor(l / 30)]) + '</td><td>' + (k === 'Lagna' ? 1 : A.hs[k]) + '</td><td>' + dms(l % 30) + '</td><td>' + aaReportText(NK[n.i]) + '</td><td>' + n.pada + '</td><td>' + aaReportText(RA[Math.floor(l * 9 / 30) % 12]) + '</td></tr>';
    }).join('');
    $('refnote').textContent = aaReportText('(வ) = வக்ரம் / retrograde. Rahu = mean node. Houses are whole-sign from Lagna.');
    $('yg').innerHTML = '<tr><th>' + aaReportText('Yoga / Dosha') + '</th><th>' + aaReportText('Reason') + '</th><th>' + aaReportText('Type') + '</th></tr>' + A.y.map(a => '<tr><td>' + aaReportText(a[0]) + '</td><td>' + aaReportReason(a[1]) + '</td><td>' + aaReportText(a[2]) + '</td></tr>').join('');
    const ds = dashas(mo, R.jd);
    $('ds').innerHTML = '<tr><th>' + aaReportText('Mahadasha / தசை') + '</th><th>' + aaReportText('Start') + '</th><th>' + aaReportText('End') + '</th><th>' + aaReportText('Years') + '</th></tr>' + ds.map(d => '<tr' + (A.now >= d.st && A.now < d.en ? ' class="hl"' : '') + '><td>' + aaReportText(PT[d.L]) + '</td><td>' + fd(d.st) + '</td><td>' + fd(d.en) + '</td><td>' + d.y + '</td></tr>').join('');
    $('bh').innerHTML = ds.map(d => '<div><b>' + aaReportText(PT[d.L]) + '</b><table>' + bhuktis(d).map(b => '<tr' + (A.now >= b.st && A.now < b.en ? ' class="hl"' : '') + '><td>' + aaReportText(PT[b.L]) + '</td><td>' + fd(b.st) + '</td><td>' + fd(b.en) + '</td></tr>').join('') + '</table></div>').join('');
    $('cvn').textContent = name;
    $('report').style.display = 'block';
    $('printReport').hidden = true;
    $('report').scrollIntoView({ behavior: 'smooth' });
    LAST = { R, A, name, gender, ds };
    $('generate').disabled = true;
    runAll();
}

let restoringReport = false;
let paidReportId = null, paidSnapshot = null, pendingOrder = null, paymentBusy = false;
// Declared before the startup code below runs (avoids a temporal-dead-zone error).
let aaDraftCleared = false;
let aaDobSeq = 0;
async function paymentRequest(data) {
    const r = await fetch(boot.paymentEndpoint, { method: 'POST', credentials: 'same-origin', cache: 'no-store', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ csrf: boot.csrf, slug: boot.slug, ...data }) });
    const raw = await r.text(); let j; try { j = JSON.parse(raw); } catch (e) { throw Error('Report endpoint returned HTTP ' + r.status + ' without valid JSON. Check Apache PHP error log.'); } if (!r.ok || !j.success) throw Error(j.message || 'Payment unavailable'); return j;
}
async function unlockReport() {
    if (paymentBusy) return; paymentBusy = true; const btn = $('payUnlock'); btn.disabled = true;
    try {
        if (!pendingOrder) { pendingOrder = await paymentRequest({ action: 'create', input: submitted, language: $('lang').value }); }
        if (!boot.reportMode && pendingOrder.id && pendingOrder.existing) { location.replace(aaReportUrl(pendingOrder.id)); const redirect = Error('Opening saved report'); redirect.redirecting = true; throw redirect; }
        if (pendingOrder.unlocked) { paidReportId = pendingOrder.id; paidSnapshot = JSON.stringify([submitted, $('lang').value]); $('payPreview').hidden = true; return true; }
        $('payPreview').hidden = false;
        $('payUnlock').textContent = 'Pay ₹' + (pendingOrder.amount / 100).toFixed(2) + ' & Unlock';
        $('payStatus').textContent = 'Secure checkout';
        const quote = await paymentRequest({ action: 'quote', id: pendingOrder.id });
        $('payUnlock').textContent = 'Pay ₹' + (quote.summary.total / 100).toFixed(2) + ' & Unlock';

        return false;
    } finally { paymentBusy = false; btn.disabled = false; }
}
function aaCheckoutDialog(q, cancelOnly = false) {
    return new Promise(resolve => {
        const d = document.createElement('dialog'); d.className = 'aa-checkout-dialog'; d.setAttribute('aria-label', 'Payment options');
        const node = (tag, text, parent = d) => { const e = document.createElement(tag); e.textContent = text; parent.append(e); return e; };
        const button = (text, fn, parent = d) => { const e = node('button', text, parent); e.type = 'button'; e.className = 'utm_tracking'; e.dataset.utmAction = ({ 'Apply': 'coupon_apply_click', 'Remove': 'coupon_remove_click', 'Back': 'payment_back_click', 'Cancel payment': 'payment_cancel_click', 'Continue payment': 'payment_resume_click', 'Ignore coupon & continue': 'coupon_ignore_click' })[text] || 'payment_click'; e.onclick = fn; return e; };
        let selected = q?.offers?.filter(o => o.auto).sort((a, b) => b.discount - a.discount)[0] || null;
        const finish = v => { d.close(); d.remove(); resolve(v); };
        const confirmCancel = () => { d.replaceChildren(); node('h2', 'Cancel payment?'); node('p', 'Your report remains saved.'); button('Continue payment', () => cancelOnly ? finish(true) : draw()); button('Cancel payment', () => finish(null)); };
        const money = n => '₹' + (n / 100).toFixed(2);
        function draw() {
            d.replaceChildren(); node('h2', 'Available offers'); node('p', 'Choose an eligible coupon for this report.');
            for (const o of q.offers) { const row = node('section', ''); node('strong', o.code, row); node('p', o.name + ' · Save ' + money(o.discount) + (o.auto ? ' · Loyalty' : ''), row); button(selected?.id === o.id ? 'Remove' : 'Apply', () => { selected = selected?.id === o.id ? null : o; draw(); }, row); }
            const t = selected?.summary || q.summary; node('h3', 'Payment summary'); node('p', 'Report price: ' + money(t.base)); node('p', 'Discount: −' + money(t.discount)); if (t.type && Number(t.rate) > 0) node('p', 'GST (' + t.rate + '% ' + t.type + '): ' + money(t.tax)); if (t.discount > 0) { const savings = node('p', 'You save ' + money(t.discount)); savings.className = 'aa-checkout-savings'; } const total = node('h3', 'Total payable: ' + money(t.total)); total.className = 'aa-checkout-total'; button('Continue to Pay ' + money(t.total), () => finish({ coupon_id: selected?.id || 0, expected_total: t.total })); button('Ignore coupon & continue', () => finish({ coupon_id: 0, expected_total: q.summary.total })); button('Back', confirmCancel);
        }
        d.addEventListener('cancel', e => { e.preventDefault(); confirmCancel(); }); document.body.append(d); if (cancelOnly) confirmCancel(); else draw(); d.showModal();
    });
}
$('payUnlock').onclick = async () => {
    if (!pendingOrder || paymentBusy) return;
    if (typeof Razorpay !== 'function') { $('payStatus').textContent = 'Checkout unavailable. Reload and try again.'; return; }
    paymentBusy = true; $('payUnlock').disabled = true;
    const order = pendingOrder; const done = () => { paymentBusy = false; $('payUnlock').disabled = false; };
    try {
        const q = await paymentRequest({ action: 'quote', id: order.id });
        if (q.unlocked) { done(); location.replace(aaReportUrl(order.id)); return; }
        const choice = q.offers.length ? await aaCheckoutDialog(q) : { coupon_id: 0, expected_total: q.summary.total };
        if (!choice) { done(); return; }
        Object.assign(order, await paymentRequest({ action: 'order', id: order.id, ...choice }));
        if (order.unlocked) { done(); location.replace(aaReportUrl(order.id)); return; }
        $('payUnlock').textContent = 'Pay ₹' + (order.amount / 100).toFixed(2) + ' & Unlock';
        if (ab) ab.abort();
        new Razorpay({
            key: order.key, amount: order.amount, currency: 'INR', order_id: order.order, name: 'AARADHANAI', handler: async response => {
                try { const j = await paymentRequest({ action: 'verify', id: order.id, ...response }); paidReportId = j.id; paidSnapshot = order.snapshot; $('payPreview').hidden = true; done(); location.replace(aaReportUrl(j.id)); } catch (e) { $('payStatus').textContent = e.message; done(); }
            }, modal: { ondismiss: async () => { const retry = await aaCheckoutDialog(null, true); done(); if (retry) $('payUnlock').click(); } }
        }).open();
    } catch (e) { done(); $('payStatus').textContent = e.message; }
};
$('f').noValidate = true;
$('f').onsubmit = async e => {
    e.preventDefault();
    if (!e.restore) restoringReport = false;
    try {
        if (!config) throw Error('Select a saved domain first');
        if (!e.restore && aaDobInput()) { if (!aaDobInput().value || !aaDobInput().validity.valid) { aaDobPopup(); return; } if (!aaIsMulti() && await aaLookupDob(aaDobInput().value)) return; }
        if (!$('lang').value) { aaLanguagePopup(); return; }
        if (wizard && step < fields.length - 1) { $('wizardNext').click(); return; }
        if (aaLocationValidationBusy) return;
        if (!e.restore) for (const {f,w} of fields) w.querySelectorAll('input,textarea').forEach(n => aaCleanControl(n,f));
        if (!e.restore) {
            aaLocationValidationBusy = true;
            const button = $('generate'), wasDisabled = button.disabled;
            button.disabled = true;
            try { for (const item of fields) await aaResolveFieldLocation(item); }
            finally { aaLocationValidationBusy = false; button.disabled = wasDisabled; }
        }
        const invalid = fields.findIndex(i => !(e.restore && aaIsMulti() && i.f.type==='location' && !aaCoordsByField.has(i.f.key)) && !validField(i)); if (invalid >= 0) { step = invalid; updateStep(); throw Error((fields[invalid].f.label || fields[invalid].f.key) + ': ' + tr()[12]); }
        if (paymentBusy) return;
        if (ab) ab.abort();
        submitted = Object.fromEntries([...controls].map(([k, get]) => [k, get()]));
        const multi = aaIsMulti();
        aaMultiFacts=null;
        if (multi) {
            aaSaveCoordinates(submitted);
            aaMultiFacts=aaBuildProfiles(submitted);
            if (!e.restore && !boot.reportMode) {
                if (aaDeliveryDialogPending) return;
                aaDeliveryDialogPending=true;
                try { aaSelectedDelivery=await aaChooseDelivery(); } finally { aaDeliveryDialogPending=false; }
                if (!aaSelectedDelivery) return;
            }
            const snapshot=JSON.stringify([submitted,$('lang').value]);
            if (paidSnapshot!==snapshot) {
                if (paymentBusy) return;
                if (pendingOrder && pendingOrder.snapshot!==snapshot) pendingOrder=null;
                paidReportId=null;
                if (!await unlockReport()) { pendingOrder.snapshot=snapshot; }
            }
            aaShowComparisonReport(submitted,aaMultiFacts);
            runAll(); return;
        }
        const get = (mapping, keys, type) => {
            const f = config.form_config.find(f => f.mapping === mapping) || config.form_config.find(f => keys.includes(f.key)) || config.form_config.find(f => f.type === type);
            return f ? submitted[f.key] : '';
        };
        const name = get('person.name', ['name', 'full_name'], 'text') || 'Customer',
            date = get('birth.date', ['dob', 'birth_date'], 'date'),
            time = get('birth.time', ['birth_time', 'time'], 'time'),
            place = get('birth.place', ['birth_place', 'place'], 'location');
        if (date && new Date(date + 'T00:00:00') > new Date()) throw Error('Birth date cannot be in the future.');
        if (!date || !time || !place) throw Error('Birth date, time and place are required.');

        if (!selectedCoords) throw Error(locationMessage('select'));
        submitted.birth_coordinates = {
            latitude: selectedCoords.lat,
            longitude: selectedCoords.lon
        };
        if (!e.restore && !boot.reportMode) {
            if (aaDeliveryDialogPending) return;
            aaDeliveryDialogPending = true;
            try { aaSelectedDelivery = await aaChooseDelivery(); }
            finally { aaDeliveryDialogPending = false; }
            if (!aaSelectedDelivery) return;
        }
        approximateRun = String(time).startsWith('approximate:');
        submitted.birth_time_mode = approximateRun ? 'approximate' : 'exact';
        const snapshot = JSON.stringify([submitted, $('lang').value]);
        if (paidSnapshot !== snapshot) {
            if (paymentBusy) return;
            if (pendingOrder && pendingOrder.snapshot !== snapshot) pendingOrder = null;
            paidReportId = null;
            if (!await unlockReport()) { pendingOrder.snapshot = snapshot; }
        }
        document.querySelector('.technical').hidden = approximateRun;
        if (approximateRun) { aaReportStatic(); $('cvn').textContent = name; $('report').style.display = 'block'; $('printReport').hidden = true; LAST = { R: null, A: { now: Date.now() / 864e5 + 2440587.5 }, name, gender: submitted.gender || '', ds: [] }; $('err').textContent = ''; $('generate').disabled = true; $('report').scrollIntoView({ behavior: 'smooth' }); runAll(); return; }


        const [y, m, d] = date.split('-').map(Number),
            [hh, mm, ss = 0] = time.split(':').map(Number);
        $('err').textContent = '';
        render(compute(y, m, d, hh, mm, ss, 5.5, selectedCoords.lat, selectedCoords.lon), name, selectedCoords.name, date, time, submitted.gender || '');
    } catch (e) {
        if (e.redirecting) return; // navigating to the existing saved report; no error popup
        restoringReport = false;
        $('ld').style.display = 'none';
        aaErrorPopup(e.message);
    }
};

try {
    const saved = boot.config;
    if (saved) { loadConfig(saved); }
    else $('configStatus').textContent = 'No saved domain found.';
} catch (e) {
    aaErrorPopup(e.message);
}

async function restoreSavedReport() {
    if (!config) return;
    const button = $('generate');
    button.disabled = true;
    try {
        const response = await paymentRequest({ action: 'restore', id: boot.reportId });
        const r = response.report;
        if (!r || !r.input || ![...$('lang').options].some(o => o.value === r.language)) throw Error('Saved report configuration unavailable.');
        $('lang').value = r.language;
        $('lang').onchange();
        if (aaIsMulti()) {
            submitted=r.input;
            aaCoordsByField.clear(); selectedCoords=null;
            for (const {f} of fields) {
                if (f.type!=='location') continue;
                const c=submitted.birth_coordinates_by_field?.[f.key];
                if(c && Number.isFinite(Number(c.latitude)) && Number.isFinite(Number(c.longitude))) {
                    aaSetLocation(f,{lat:Number(c.latitude),lon:Number(c.longitude),name:String(submitted[f.key]||''),countryCode:String(c.country_code||'')});
                }
            }
            const snapshot=JSON.stringify([submitted,r.language]);
            pendingOrder={id:r.id,amount:r.amount,unlocked:r.unlocked,snapshot};
            paidReportId=r.unlocked?r.id:null; paidSnapshot=r.unlocked?snapshot:null;
            aaMultiFacts=aaBuildProfiles(submitted);
            aaShowComparisonReport(submitted,aaMultiFacts);
            restoringReport=true;
            runAll(); return;
        }
        for (const { f, w } of fields) {
            const v = r.input[f.key];
            if (v == null || f.disabled) continue;
            if (f.type === 'time' && f.approximate) {
                const check = w.querySelector('input[type=checkbox]');
                check.checked = String(v).startsWith('approximate:'); check.onchange();
                if (check.checked) w.querySelectorAll('input[type=radio]').forEach(n => n.checked = ('approximate: ' + n.value) === v);
                else w.querySelector('input[type=time]').value = v;
            } else for (const n of w.querySelectorAll('input:not([data-aa-time-part]),select:not([data-aa-time-part]),textarea')) {
                if (n.type === 'radio') n.checked = n.value === v;
                else if (n.type === 'checkbox') n.checked = !!v;
                else if (n.multiple) [...n.options].forEach(o => o.selected = Array.isArray(v) && v.includes(o.value));
                else n.value = v;
            }
            aaSyncTimePickers(w);
            if (f.type === 'location') {
                const c = aaIsMulti() ? r.input.birth_coordinates_by_field?.[f.key] : r.input.birth_coordinates;
                if (!c || !Number.isFinite(Number(c.latitude)) || !Number.isFinite(Number(c.longitude))) { if (v && !aaIsMulti()) throw Error('Saved birthplace coordinates missing.'); continue; }
                aaSetLocation(f,{ lat: Number(c.latitude), lon: Number(c.longitude), name: String(v), countryCode:String(c.country_code||'') });
                const badge = w.querySelector('.loc-meta'); if (badge) { badge.hidden = false; badge.className = 'loc-meta confirmed'; badge.textContent = '✓ ' + v; }
            }
        }
        if ((!aaIsMulti() && !selectedCoords) || fields.some(f => !(aaIsMulti() && f.f.type==='location' && !aaCoordsByField.has(f.f.key)) && !validField(f))) throw Error('Saved birth details are incomplete.');
        step = Math.max(0, fields.length - 1); updateStep();
        const input = Object.fromEntries([...controls].map(([k, get]) => [k, get()]));
        aaSaveCoordinates(input);
        if (!aaIsMulti()) input.birth_time_mode = r.input.birth_time_mode || 'exact';
        const snapshot = JSON.stringify([input, r.language]);
        pendingOrder = { id: r.id, amount: r.amount, unlocked: r.unlocked, snapshot };
        paidReportId = r.unlocked ? r.id : null; paidSnapshot = r.unlocked ? snapshot : null;
        restoringReport = true;
        // Queue/status handles cooldown and missing topics after restore.
        await $('f').onsubmit({ preventDefault() { }, restore: true });
    } catch (e) { restoringReport = false; $('ld').style.display = 'none'; aaErrorPopup(e.message || 'Saved report could not be restored. Please try again.'); }
    finally { if (!restoringReport) button.disabled = false; }
}
$('aaLeaveReport').onclick = () => { location.href = boot.homeUrl; };
if (boot.reportMode) { $('report').style.display = 'block'; $('ld').style.display = aaReadyNavigation() ? 'none' : 'block'; restoreSavedReport(); } else if (config) { aaInitPreferences(); }

/* ===== Remembered DOB + language (stored server-side per customer, domain and trusted browser) ===== */
async function aaPreference(data) {
    const r = await fetch(boot.preferenceEndpoint, { method: 'POST', credentials: 'same-origin', cache: 'no-store', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ csrf: boot.csrf, slug: boot.slug, ...data }) });
    const raw = await r.text(); let j = null; try { j = JSON.parse(raw); } catch (e) { }
    if (!j) throw Error('Preferences endpoint returned HTTP ' + r.status + ' without valid JSON. Check the Apache PHP error log.');
    if (!r.ok || !j.success) throw Error(j.message || 'Could not save preferences.');
    return j;
}
function aaGoToReport(id) { aaClearDraft(); location.replace(aaReportUrl(id)); }
async function aaInitPreferences() {
    $('generate').disabled = true;
    try {
        aaBindDob();
        const p = await aaPreference({ action: 'load' });
        // Saved DOB already has an authorized report (normally redirected by plan.php already).
        if (p.report_id && !boot.editMode) { aaGoToReport(p.report_id); return; }
        aaRestoreDraft();
        const input = aaDobInput();
        if (input && p.dob) { input.value = p.dob; aaDateAdapters.get(input)?.(); }
        $('lang').selectedIndex = -1;
        if (p.language && [...$('lang').options].some(o => o.value === p.language)) $('lang').value = p.language;
        $('lang').onchange();
        $('f').addEventListener('input', aaSaveDraft); $('f').addEventListener('change', aaSaveDraft); window.addEventListener('pagehide', aaSaveDraft);
        $('generate').disabled = false;
        // Ask only when no DOB is available.
        if (input && !input.value) aaDobPopup();
        else if (!$('lang').value) aaLanguagePopup();
    } catch (e) { aaErrorPopup(e.message); }
}


function aaDraftKey() { return 'aa-draft-v1:' + boot.draftScope; }
function aaSaveDraft() {
    if (boot.reportMode || !config || !$('lang').value || aaDraftCleared) return;
    try { const values = {}; for (const { f, w } of fields) { if (f.disabled) continue; values[f.key] = [...w.querySelectorAll('input:not([data-aa-time-part]),select:not([data-aa-time-part]),textarea')].map(n => ({ value: n.value, checked: n.checked, selected: n.multiple ? [...n.selectedOptions].map(o => o.value) : null })); } sessionStorage.setItem(aaDraftKey(), JSON.stringify({ values, language: $('lang').value, coords: selectedCoords, coordsByField: Object.fromEntries(aaCoordsByField), step, expires: Date.now() + 86400000 })); } catch (e) { }
}
function aaClearDraft() { aaDraftCleared = true; try { sessionStorage.removeItem(aaDraftKey()); } catch (e) { } }
function aaRestoreDraft() { try { const d = JSON.parse(sessionStorage.getItem(aaDraftKey()) || 'null'); if (!d) return; if (d.expires < Date.now()) { sessionStorage.removeItem(aaDraftKey()); return; } if ([...$('lang').options].some(o => o.value === d.language)) { $('lang').value = d.language; $('lang').onchange(); } for (const { f, w } of fields) { const saved = d.values?.[f.key]; if (!Array.isArray(saved) || f.disabled) continue;[...w.querySelectorAll('input:not([data-aa-time-part]),select:not([data-aa-time-part]),textarea')].forEach((n, i) => { const v = saved[i]; if (!v) return; if (n.type === 'radio' || n.type === 'checkbox') { n.checked = !!v.checked; if (n.type === 'checkbox' && f.type === 'time') n.onchange?.(); } else if (n.multiple) { [...n.options].forEach(o => o.selected = v.selected?.includes(o.value)); } else n.value = v.value; }); aaSyncTimePickers(w); } if (d.coordsByField && typeof d.coordsByField==='object') { for (const {f,w} of fields) { const c=d.coordsByField[f.key]; if(f.type==='location' && aaValidCoord(c) && controls.get(f.key)?.()===c.name) {aaSetLocation(f,c);const badge=w.querySelector('.loc-meta');if(badge){badge.hidden=false;badge.className='loc-meta confirmed';badge.textContent='✓ '+c.name;}} } } else if (!aaIsMulti() && aaValidCoord(d.coords)) { const item=fields.find(i=>i.f.type==='location'); if(item && controls.get(item.f.key)?.()===d.coords.name) aaSetLocation(item.f,d.coords); } step = Math.max(0, Math.min(Number(d.step) || 0, fields.length - 1)); updateStep(); } catch (e) { } }
function aaLanguageName(code) { try { return new Intl.DisplayNames([code], { type: 'language' }).of(code) || code; } catch (e) { return code; } }
function aaSyncLanguageToolbar() {
    const toolbar = $('aaLanguageToolbar'); if (!toolbar) return;
    const select = $('lang'), option = select.selectedOptions[0];
    toolbar.hidden = false;
    $('aaChangeLanguage').onclick = aaLanguagePopup; const dobButton = $('aaChangeDob'); if (dobButton) { dobButton.hidden=false; dobButton.onclick = aaDobPopup; const rawDob = aaDobInput()?.value || ''; const tamil = select.value === 'ta'; $('aaChosenDob').textContent = /^\d{4}-\d{2}-\d{2}$/.test(rawDob) ? rawDob.split('-').reverse().join('/') : (tamil ? 'தேதியை தேர்வு செய்யவும்' : 'Choose DOB'); if ($('aaChosenDobLabel')) $('aaChosenDobLabel').textContent = tamil ? 'பிறந்த தேதி' : 'Date of birth'; if ($('aaChangeDobLabel')) $('aaChangeDobLabel').textContent = tamil ? 'மாற்று' : 'Change'; }
    const labels = ({ ta: ['மொழி', 'மாற்று'], ml: ['റിപ്പോർട്ട് ഭാഷ', 'മാറ്റുക'], hi: ['रिपोर्ट की भाषा', 'बदलें'], te: ['నివేదిక భాష', 'మార్చండి'] })[select.value] || ['Report language', 'Change'];
    $('aaChosenLanguageLabel').textContent = labels[0];
    $('aaChosenLanguage').textContent = option?.textContent || 'Choose language';
    $('aaChangeLanguageLabel').textContent = labels[1];
    $('aaChangeLanguage').onclick = aaLanguagePopup;
}
function aaDobInput() {
    const item = fields.find(i => !i.f.disabled && i.f.mapping === 'birth.date') || fields.find(i => !i.f.disabled && ['dob', 'birth_date'].includes(i.f.key)) || fields.find(i => !i.f.disabled && i.f.type === 'date');
    return item?.w.querySelector('input[type=date]');
}
// DOB popup. Separate from the language popup. An existing authorized report for the DOB opens directly.
function aaDobPopup() {
    const input = aaDobInput(); if (!input) { aaLanguagePopup(); return; }
    let dialog = $('aaDobDialog');
    if (!dialog) {
        dialog = document.createElement('dialog');
        dialog.id = 'aaDobDialog'; dialog.className = 'aa-pref-dialog';
        dialog.setAttribute('aria-label', 'Date of birth');
        dialog.innerHTML = '<form><h2>Date of birth</h2><p>Enter your birth date to find your existing report.</p><div class="aa-dob-grid"><label>Day<select id="aaDobDay" required></select></label><label>Month<select id="aaDobMonth" required></select></label><label>Year<select id="aaDobYear" required></select></label></div><p role="alert" class="aa-pref-error"></p><button class="aa-pref-submit" type="submit">Continue</button></form>';
        document.body.append(dialog);
        dialog.addEventListener('cancel', e => e.preventDefault());
    }
    const f = dialog.querySelector('form'), error = dialog.querySelector('[role=alert]');
    const day = $('aaDobDay'), month = $('aaDobMonth'), year = $('aaDobYear');
    const today = new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
    const date = input.cloneNode(false); date.removeAttribute('id'); date.disabled = false; date.required = true;
    date.max = input.max && input.max < today ? input.max : today;
    const [savedY, savedM, savedD] = input.value.split('-');
    const maxYear = Number(date.max.slice(0, 4));
    const minYear = input.min ? Number(input.min.slice(0, 4)) : Math.min(1900, Number(savedY) || 1900);
    const pad = n => String(n).padStart(2, '0');
    const fill = (el, label, options, selected) => {
        el.replaceChildren(new Option(label, ''));
        for (const [value, text] of options) el.add(new Option(text, value));
        el.value = selected || ''; if (el.selectedIndex < 0) el.selectedIndex = 0;
    };
    fill(year, 'Year', Array.from({ length: Math.max(0, maxYear - minYear + 1) }, (_, i) => [String(maxYear - i), String(maxYear - i)]), savedY);
    fill(month, 'Month', ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'].map((m, i) => [pad(i + 1), m]), savedM);
    const updateDays = selected => {
        const count = month.value ? new Date(Number(year.value || 2000), Number(month.value), 0).getDate() : 31;
        fill(day, 'Day', Array.from({ length: count }, (_, i) => [pad(i + 1), pad(i + 1)]), selected);
    };
    updateDays(savedD);
    year.onchange = month.onchange = () => { updateDays(day.value); error.textContent = ''; };
    day.onchange = () => { error.textContent = ''; };
    error.textContent = '';
    f.onsubmit = async e => {
        e.preventDefault();
        const button = f.querySelector('button'), dob = `${year.value}-${month.value}-${day.value}`;
        date.value = dob;
        if (!date.value || !date.validity.valid) { error.textContent = 'Enter a valid date of birth.'; return; }
        button.disabled = true; day.disabled = month.disabled = year.disabled = true; error.textContent = '';
        const seq = ++aaDobSeq;
        try {
            const r = aaIsMulti() && boot.editMode ? {} : await aaPreference({ action: 'dob', dob });
            if (seq !== aaDobSeq) return;
            if (r.report_id) { aaGoToReport(r.report_id); return; }
            const language = $('lang').value;
            if (language) {
                const saved = aaIsMulti() && boot.editMode ? {} : await aaPreference({ action: 'save', dob, language });
                if (seq !== aaDobSeq) return;
                if (saved.report_id) { aaGoToReport(saved.report_id); return; }
            }
            input.value = dob; aaDateAdapters.get(input)?.(); aaSyncLanguageToolbar(); aaSaveDraft();
            dialog.close();
            if (!$('lang').value) aaLanguagePopup();
        } catch (err) { error.textContent = err.message; } finally { button.disabled = false; day.disabled = month.disabled = year.disabled = false; }
    };
    if (!dialog.open) dialog.showModal();
}
function aaLanguagePopup() {
    if (!aaDobInput()?.value && aaDobInput()) { aaDobPopup(); return; }
    let dialog = $('aaLanguageDialog'); if (!dialog) { dialog = document.createElement('dialog'); dialog.id = 'aaLanguageDialog'; dialog.className = 'aa-pref-dialog'; dialog.setAttribute('aria-label', 'Report language'); dialog.innerHTML = '<form><h2>Report language</h2><p>Choose your preferred language.</p><div class="aa-language-options"></div><p role="alert" class="aa-pref-error"></p><button class="aa-pref-submit" type="submit">Continue</button></form>'; document.body.append(dialog); dialog.addEventListener('cancel', e => { if (!$('lang').value) e.preventDefault(); }); }
    let chosen = $('lang').value || [...$('lang').options].find(o => o.value.toLowerCase() === 'ta')?.value || $('lang').options[0]?.value || ''; const list = dialog.querySelector('.aa-language-options'), error = dialog.querySelector('[role=alert]'); list.replaceChildren(); error.textContent = '';
    for (const option of $('lang').options) { const b = document.createElement('button'); b.type = 'button'; b.textContent = option.textContent; b.classList.toggle('is-selected', option.value === chosen); b.setAttribute('aria-pressed', String(option.value === chosen)); b.onclick = () => { chosen = option.value; for (const el of list.children) { el.classList.toggle('is-selected', el === b); el.setAttribute('aria-pressed', String(el === b)); } }; list.append(b); }
    dialog.querySelector('form').onsubmit = async e => {
        e.preventDefault(); if (!chosen) { error.textContent = 'Choose a report language.'; return; }
        const button = dialog.querySelector('.aa-pref-submit'); button.disabled = true;
        try {
            const r = aaIsMulti() && boot.editMode ? {} : await aaPreference({ action: 'save', dob: aaDobInput()?.value || '', language: chosen });
            if (r.report_id) { aaGoToReport(r.report_id); return; }
            $('lang').value = chosen; $('lang').onchange(); aaSaveDraft(); dialog.close();
        } catch (err) { error.textContent = err.message; } finally { button.disabled = false; }
    };
    if (!dialog.open) dialog.showModal();
}
function aaErrorPopup(message) {
    let dialog = document.getElementById('aaErrorDialog');
    if (!dialog) { dialog = document.createElement('dialog'); dialog.id = 'aaErrorDialog'; dialog.innerHTML = '<div class="aa-error-symbol" aria-hidden="true">!</div><h2></h2><p></p><button type="button"></button>'; document.body.append(dialog); dialog.querySelector('button').onclick = () => dialog.close(); dialog.setAttribute('aria-label', 'Input error'); }
    const lang = document.getElementById('lang')?.value;
    const labels = ({ ta: ['விவரங்களைச் சரிபார்க்கவும்', 'சரி'], ml: ['വിവരങ്ങൾ പരിശോധിക്കുക', 'ശരി'] })[lang] || ['Please check your details', 'OK'];
    dialog.querySelector('h2').textContent = labels[0]; dialog.querySelector('p').textContent = String(message); dialog.querySelector('button').textContent = labels[1]; if (!dialog.open) dialog.showModal();
}

// The report id lives in the server session, not in the address bar.
function aaReportUrl() { return new URL(boot.reportUrl, location.href).href; }
// Pure lookup used at submit time. Errors propagate; they are never treated as "no report".
async function aaLookupDob(dob) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(dob)) return false;
    const r = await paymentRequest({ action: 'lookup', dob });
    if (r.id && aaDobInput()?.value === dob) { aaGoToReport(r.id); return true; } return false;
}
// Changing the DOB field (or the toolbar DOB) checks the database immediately and saves the DOB.
function aaBindDob() {
    const input = aaDobInput(); if (!input) return;
    input.addEventListener('change', async () => {
        aaSyncLanguageToolbar(); aaSaveDraft();
        const dob = input.value; if (!dob || !input.validity.valid || (aaIsMulti() && boot.editMode)) return;
        const seq = ++aaDobSeq;
        try {
            const r = await aaPreference({ action: 'dob', dob });
            if (seq !== aaDobSeq || input.value !== dob) return; // a newer change superseded this one
            if (r.report_id) { aaGoToReport(r.report_id); return; }
            if ($('lang').value) {
                const saved = await aaPreference({ action: 'save', dob, language: $('lang').value });
                if (seq === aaDobSeq && input.value === dob && saved.report_id) aaGoToReport(saved.report_id);
            }
        } catch (e) { if (seq === aaDobSeq) aaErrorPopup(e.message); }
    });
}
