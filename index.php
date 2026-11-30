<?php


date_default_timezone_set('Asia/Kolkata');

/*
|--------------------------------------------------------------------------
| ARADHANAI - SINGLE PAGE RASI & NAKSHATRA PREDICTOR
|--------------------------------------------------------------------------
| Pure PHP. No API, database, Python or external dependencies.
| Approximate geocentric lunar longitude + Lahiri ayanamsa.
| Birth time is interpreted as Indian Standard Time (IST).
*/

$rasis = [
    ['en' => 'Aries', 'ta' => 'மேஷம்', 'lord' => 'Mars', 'element' => 'Fire', 'color' => 'Red'],
    ['en' => 'Taurus', 'ta' => 'ரிஷபம்', 'lord' => 'Venus', 'element' => 'Earth', 'color' => 'White'],
    ['en' => 'Gemini', 'ta' => 'மிதுனம்', 'lord' => 'Mercury', 'element' => 'Air', 'color' => 'Green'],
    ['en' => 'Cancer', 'ta' => 'கடகம்', 'lord' => 'Moon', 'element' => 'Water', 'color' => 'White'],
    ['en' => 'Leo', 'ta' => 'சிம்மம்', 'lord' => 'Sun', 'element' => 'Fire', 'color' => 'Orange'],
    ['en' => 'Virgo', 'ta' => 'கன்னி', 'lord' => 'Mercury', 'element' => 'Earth', 'color' => 'Green'],
    ['en' => 'Libra', 'ta' => 'துலாம்', 'lord' => 'Venus', 'element' => 'Air', 'color' => 'Pink'],
    ['en' => 'Scorpio', 'ta' => 'விருச்சிகம்', 'lord' => 'Mars', 'element' => 'Water', 'color' => 'Maroon'],
    ['en' => 'Sagittarius', 'ta' => 'தனுசு', 'lord' => 'Jupiter', 'element' => 'Fire', 'color' => 'Yellow'],
    ['en' => 'Capricorn', 'ta' => 'மகரம்', 'lord' => 'Saturn', 'element' => 'Earth', 'color' => 'Blue'],
    ['en' => 'Aquarius', 'ta' => 'கும்பம்', 'lord' => 'Saturn', 'element' => 'Air', 'color' => 'Blue'],
    ['en' => 'Pisces', 'ta' => 'மீனம்', 'lord' => 'Jupiter', 'element' => 'Water', 'color' => 'Yellow']
];

$stars = [
    ['en' => 'Ashwini', 'ta' => 'அசுவினி', 'lord' => 'Ketu', 'quality' => 'Energetic, independent and quick to take initiative.'],
    ['en' => 'Bharani', 'ta' => 'பரணி', 'lord' => 'Venus', 'quality' => 'Determined, responsible and emotionally strong.'],
    ['en' => 'Krittika', 'ta' => 'கார்த்திகை', 'lord' => 'Sun', 'quality' => 'Courageous, straightforward and focused.'],
    ['en' => 'Rohini', 'ta' => 'ரோகிணி', 'lord' => 'Moon', 'quality' => 'Creative, charming and attracted to comfort.'],
    ['en' => 'Mrigashira', 'ta' => 'மிருகசீரிடம்', 'lord' => 'Mars', 'quality' => 'Curious, thoughtful and interested in learning.'],
    ['en' => 'Ardra', 'ta' => 'திருவாதிரை', 'lord' => 'Rahu', 'quality' => 'Analytical, adaptable and determined.'],
    ['en' => 'Punarvasu', 'ta' => 'புனர்பூசம்', 'lord' => 'Jupiter', 'quality' => 'Optimistic, kind and hopeful.'],
    ['en' => 'Pushya', 'ta' => 'பூசம்', 'lord' => 'Saturn', 'quality' => 'Responsible, caring and disciplined.'],
    ['en' => 'Ashlesha', 'ta' => 'ஆயில்யம்', 'lord' => 'Mercury', 'quality' => 'Observant, intelligent and strategic.'],
    ['en' => 'Magha', 'ta' => 'மகம்', 'lord' => 'Ketu', 'quality' => 'Confident, traditional and leadership-oriented.'],
    ['en' => 'Purva Phalguni', 'ta' => 'பூரம்', 'lord' => 'Venus', 'quality' => 'Friendly, artistic and expressive.'],
    ['en' => 'Uttara Phalguni', 'ta' => 'உத்திரம்', 'lord' => 'Sun', 'quality' => 'Reliable, generous and committed.'],
    ['en' => 'Hasta', 'ta' => 'அஸ்தம்', 'lord' => 'Moon', 'quality' => 'Skillful, practical and creative.'],
    ['en' => 'Chitra', 'ta' => 'சித்திரை', 'lord' => 'Mars', 'quality' => 'Imaginative, ambitious and detail-oriented.'],
    ['en' => 'Swati', 'ta' => 'சுவாதி', 'lord' => 'Rahu', 'quality' => 'Independent, flexible and freedom-loving.'],
    ['en' => 'Vishakha', 'ta' => 'விசாகம்', 'lord' => 'Jupiter', 'quality' => 'Goal-oriented, persistent and ambitious.'],
    ['en' => 'Anuradha', 'ta' => 'அனுஷம்', 'lord' => 'Saturn', 'quality' => 'Loyal, cooperative and sincere.'],
    ['en' => 'Jyeshtha', 'ta' => 'கேட்டை', 'lord' => 'Mercury', 'quality' => 'Protective, responsible and resourceful.'],
    ['en' => 'Mula', 'ta' => 'மூலம்', 'lord' => 'Ketu', 'quality' => 'Research-minded, independent and curious.'],
    ['en' => 'Purva Ashadha', 'ta' => 'பூராடம்', 'lord' => 'Venus', 'quality' => 'Motivated, confident and expressive.'],
    ['en' => 'Uttara Ashadha', 'ta' => 'உத்திராடம்', 'lord' => 'Sun', 'quality' => 'Patient, determined and principled.'],
    ['en' => 'Shravana', 'ta' => 'திருவோணம்', 'lord' => 'Moon', 'quality' => 'A good listener, thoughtful and knowledgeable.'],
    ['en' => 'Dhanishta', 'ta' => 'அவிட்டம்', 'lord' => 'Mars', 'quality' => 'Energetic, social and achievement-focused.'],
    ['en' => 'Shatabhisha', 'ta' => 'சதயம்', 'lord' => 'Rahu', 'quality' => 'Independent, investigative and innovative.'],
    ['en' => 'Purva Bhadrapada', 'ta' => 'பூரட்டாதி', 'lord' => 'Jupiter', 'quality' => 'Intense, thoughtful and idealistic.'],
    ['en' => 'Uttara Bhadrapada', 'ta' => 'உத்திரட்டாதி', 'lord' => 'Saturn', 'quality' => 'Calm, patient and compassionate.'],
    ['en' => 'Revati', 'ta' => 'ரேவதி', 'lord' => 'Mercury', 'quality' => 'Gentle, creative and helpful.']
];

function normalizeAngle(float $angle): float
{
    return fmod(fmod($angle, 360.0) + 360.0, 360.0);
}

function julianDate(DateTimeImmutable $date): float
{
    $utc = $date->setTimezone(new DateTimeZone('UTC'));

    $timestamp = (float)$utc->format('U');
    return 2440587.5 + ($timestamp / 86400.0);
}

/*
 * Approximate geocentric apparent lunar ecliptic longitude.
 * Uses dominant periodic terms from the lunar theory.
 */
function calculateMoonLongitude(float $jd): float
{

    $d = $jd - 2451545.0;

    $L  = 218.3164477 + 13.17639648 * $d;
    $M  = 134.9633964 + 13.06499295 * $d;
    $D  = 297.8501921 + 12.19074912 * $d;
    $F  = 93.2720950  + 13.22935024 * $d;
    $Ms = 357.5291092 + 0.98560028 * $d;

    $M  = deg2rad(normalizeAngle($M));
    $D  = deg2rad(normalizeAngle($D));
    $F  = deg2rad(normalizeAngle($F));
    $Ms = deg2rad(normalizeAngle($Ms));

    $correction =
        6.289 * sin($M)
        + 1.274 * sin(2 * $D - $M)
        + 0.658 * sin(2 * $D)
        + 0.214 * sin(2 * $M)
        - 0.186 * sin($Ms)
        - 0.114 * sin(2 * $F)
        + 0.059 * sin(2 * $D - 2 * $M)
        + 0.057 * sin(2 * $D - $M - $Ms)
        + 0.053 * sin(2 * $D + $M)
        + 0.046 * sin(2 * $D - $Ms)
        + 0.041 * sin($M - $Ms)
        - 0.035 * sin($D)
        - 0.031 * sin($M + $Ms)
        - 0.015 * sin(2 * $F - 2 * $D)
        + 0.011 * sin(2 * $D - 4 * $M);

    return normalizeAngle($L + $correction);
}

/*
 * Approximate Lahiri ayanamsa.
 */
function calculateLahiriAyanamsa(float $jd): float
{

    $T = ($jd - 2451545.0) / 36525.0;

    return 23.853055
        + (1.3969713 * $T)
        + (0.0003086 * $T * $T);
}

function formatDegree(float $degree): string
{
    $degree = normalizeAngle($degree);

    $deg = (int)floor($degree);
    $minutesFloat = ($degree - $deg) * 60;

    $minutes = (int)floor($minutesFloat);
    $seconds = (int)round(($minutesFloat - $minutes) * 60);

    if ($seconds >= 60) {
        $seconds = 0;
        $minutes++;
    }

    if ($minutes >= 60) {
        $minutes = 0;
        $deg++;
    }

    return sprintf('%d° %02d′ %02d″', $deg, $minutes, $seconds);
}

$result = null;
$error = '';

$dob = $_POST['dob'] ?? '';
$birthHour = $_POST['birth_hour'] ?? '06';
$birthMinute = $_POST['birth_minute'] ?? '00';
$birthPeriod = $_POST['birth_period'] ?? 'AM';
$birthTime = '';
$birthPlace = trim($_POST['birth_place'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    try {

        if (!$dob || !$birthPlace || !$birthHour || $birthMinute === '' || !$birthPeriod) {
            throw new RuntimeException('Please enter all birth details.');
        }

        if (
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob) ||
            !preg_match('/^(?:[1-9]|1[0-2])$/', (string)$birthHour) ||
            !preg_match('/^(?:[0-5][0-9])$/', (string)$birthMinute) ||
            !in_array($birthPeriod, ['AM', 'PM'], true)
        ) {
            throw new RuntimeException('Please select a valid birth time.');
        }

        $hour24 = ((int)$birthHour % 12) + ($birthPeriod === 'PM' ? 12 : 0);
        $birthTime = sprintf('%02d:%02d', $hour24, (int)$birthMinute);

        $birthDate = DateTimeImmutable::createFromFormat(
            '!Y-m-d H:i',
            $dob . ' ' . $birthTime,
            new DateTimeZone('Asia/Kolkata')
        );

        $dateErrors = DateTimeImmutable::getLastErrors();

        if (
            !$birthDate ||
            ($dateErrors !== false &&
                ($dateErrors['warning_count'] || $dateErrors['error_count'])) ||
            $birthDate->format('Y-m-d H:i') !== $dob . ' ' . $birthTime
        ) {
            throw new RuntimeException('Please enter a valid birth date and time.');
        }

        if ($birthDate > new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata'))) {
            throw new RuntimeException('Birth date cannot be in the future.');
        }

        $jd = julianDate($birthDate);

        $tropicalMoon = calculateMoonLongitude($jd);
        $ayanamsa = calculateLahiriAyanamsa($jd);

        // Sidereal Moon longitude
        $siderealMoon = normalizeAngle(
            $tropicalMoon - $ayanamsa
        );

        // Rasi: 12 equal divisions
        $rasiIndex = (int)floor($siderealMoon / 30);

        // Nakshatra: 27 equal divisions
        $nakshatraSize = 360 / 27;

        $starIndex = (int)floor(
            $siderealMoon / $nakshatraSize
        );

        $starPosition = $siderealMoon -
            ($starIndex * $nakshatraSize);

        // Each Nakshatra contains four Padas
        $pada = (int)floor(
            $starPosition / ($nakshatraSize / 4)
        ) + 1;

        $rasiDegree = $siderealMoon - ($rasiIndex * 30);

        $star = $stars[$starIndex];
        $rasi = $rasis[$rasiIndex];

        $result = [
            'rasi' => $rasi,
            'star' => $star,
            'pada' => $pada,
            'degree' => formatDegree($rasiDegree),
            'moon' => formatDegree($siderealMoon),
            'ayanamsa' => formatDegree($ayanamsa),
            'jd' => number_format($jd, 5),
            'place' => $birthPlace,
            'date' => $birthDate->format('d M Y'),
            'time' => $birthDate->format('h:i A'),
            'quality' => $star['quality']
        ];
    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aradhanai | Rasi & Nakshatra</title>
    <style>
        :root {
            --maroon: #681d25;
            --maroon-dark: #3e1018;
            --saffron: #c77a2d;
            --gold: #e0bd75;
            --cream: #fff8e9;
            --paper: #fffdf7;
            --ink: #35231f;
            --muted: #88766a;
            --line: #ead9bd;
            --white: #fffdf8;
            --banner-image: url("https://yt3.googleusercontent.com/-a9HeYQUQ5jSZC3O_CIWvZWVrniaso0kn0FvU4UywDqD2zGRZ0VboHIeLBEh1hvLiHKibY9n=w1707-fcrop64=1,00005a57ffffa5a8-k-c0xffffffff-no-nd-rj");
            --channel-logo: url("https://yt3.googleusercontent.com/Xa0A-hbNcwuNrHHHI28WrLqCCtPn5FAYONpGBn0ABNa4OG83kW0Y7SiuWYgnAkx9-MMqI0gAVA=s160-c-k-c0x00ffffff-no-rj");
        }

        * {
            box-sizing: border-box
        }

        html {
            scroll-behavior: smooth
        }

        body {
            margin: 0;
            min-height: 100vh;
            color: var(--ink);
            font-family: Inter, "Noto Sans Tamil", Arial, sans-serif;
            background: radial-gradient(ellipse at 50% 0%, rgba(218, 177, 103, .18), transparent 42%), linear-gradient(135deg, #fbf3e3 0%, #f5ead5 48%, #fff9ef 100%)
        }

        button,
        input,
        select {
            font: inherit
        }

        .site-nav {
            position: sticky;
            top: 0;
            z-index: 50;
            background: rgba(62, 16, 24, .97);
            border-bottom: 1px solid rgba(224, 189, 117, .55);
            backdrop-filter: blur(12px)
        }

        .nav-inner {
            width: min(100% - 32px, 1180px);
            min-height: 76px;
            margin: auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 22px
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
            color: #fff6e4;
            text-decoration: none
        }

        .brand-logo {
            width: 48px;
            height: 48px;
            flex: 0 0 48px;
            object-fit: cover;
            border: 2px solid var(--gold);
            border-radius: 50%;
            background: #fff
        }

        .brand-name {
            font-family: Georgia, serif;
            font-size: 22px;
            font-weight: 700;
            letter-spacing: .5px;
            color: #f4d99e;
            white-space: nowrap
        }

        .brand-tag {
            display: block;
            margin-top: 3px;
            color: #e9d8bb;
            font-size: 10px;
            letter-spacing: 1.2px;
            text-transform: uppercase
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 8px
        }

        .nav-links a {
            padding: 11px 14px;
            color: #fff3dd;
            text-decoration: none;
            font-size: 13px;
            font-weight: 700;
            border: 1px solid transparent;
            transition: .2s
        }

        .nav-links a:hover {
            color: #f4d99e;
            border-color: rgba(224, 189, 117, .45);
            background: rgba(255, 255, 255, .06)
        }

        .nav-links .youtube-link {
            border: 1px solid var(--gold);
            color: #f4d99e
        }

        .page {
            width: min(100% - 30px, 1120px);
            margin: 24px auto 45px
        }

        .hero {
            position: relative;
            min-height: 230px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            margin-bottom: 26px;
            border: 1px solid rgba(194, 151, 77, .55);
            background: #4a171d var(--banner-image) center 47%/cover no-repeat
        }

        .hero:before {
            content: "";
            position: absolute;
            inset: 0;
            background: linear-gradient(90deg, rgba(48, 10, 17, .78), rgba(70, 16, 23, .48), rgba(48, 10, 17, .72))
        }

        .hero-content {
            position: relative;
            z-index: 1;
            text-align: center;
            padding: 34px 18px;
            color: #fff8e9
        }

        .hero-emblem {
            width: 66px;
            height: 66px;
            display: block;
            object-fit: contain;
            margin: 0 auto 11px;
            border: 2px solid var(--gold);
            border-radius: 50%;
            background: #fff;
            box-shadow: 0 0 0 5px rgba(224, 189, 117, .16)
        }

        .hero h1 {
            margin: 0;
            color: #f4d99e;
            font-family: Georgia, serif;
            font-size: clamp(31px, 5vw, 45px);
            letter-spacing: 1.2px;
            text-shadow: 0 2px 10px #2b0d10
        }

        .hero p {
            margin: 9px 0 0;
            color: #fff1d8;
            font-size: 14px;
            letter-spacing: .4px
        }

        .hero-ornament {
            margin-top: 12px;
            color: #f0ce8d;
            letter-spacing: 8px;
            font-size: 13px
        }

        .layout {
            display: grid;
            grid-template-columns: 370px minmax(0, 1fr);
            gap: 22px;
            align-items: start
        }

        .panel,
        .details,
        .data-card,
        .empty {
            background: rgba(255, 253, 247, .96);
            border: 1px solid var(--line);
            box-shadow: 0 8px 26px rgba(89, 54, 31, .055)
        }

        .panel {
            padding: 27px
        }

        .panel h2 {
            margin: 0 0 22px;
            color: var(--maroon);
            font-family: Georgia, serif;
            font-size: 22px
        }

        .panel h2:after {
            content: "";
            display: block;
            width: 48px;
            height: 2px;
            background: var(--gold);
            margin-top: 11px
        }

        .field {
            margin-bottom: 18px
        }

        label {
            display: block;
            margin-bottom: 8px;
            color: #63463a;
            font-size: 13px;
            font-weight: 700
        }

        input,
        select {
            width: 100%;
            min-width: 0;
            padding: 13px 12px;
            border: 1px solid #e4d4b9;
            border-radius: 2px;
            background: #fffefa;
            color: #3e2b25;
            outline: none;
            transition: border-color .2s, box-shadow .2s
        }

        input:focus,
        select:focus {
            border-color: var(--saffron);
            box-shadow: 0 0 0 3px rgba(196, 122, 44, .10)
        }

        select {
            appearance: none;
            -webkit-appearance: none;
            padding-right: 35px;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='14' height='14' viewBox='0 0 24 24' fill='none' stroke='%23681d25' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 12px center;
            cursor: pointer
        }

        .time-group {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 10px minmax(0, 1fr) minmax(0, 1.08fr);
            gap: 7px;
            align-items: center
        }

        .time-group select {
            text-align: center;
            padding: 13px 25px 13px 8px
        }

        .time-colon {
            font-weight: 800;
            color: var(--maroon);
            text-align: center
        }

        .field-hint {
            display: block;
            margin-top: 7px;
            color: #9a8878;
            font-size: 11px
        }

        .submit {
            width: 100%;
            padding: 15px 18px;
            border: 1px solid #b98b4b;
            border-radius: 2px;
            background: linear-gradient(110deg, #6a2026, #8c3430);
            color: #fff4dc;
            font-weight: 700;
            letter-spacing: .3px;
            cursor: pointer;
            transition: transform .2s, filter .2s
        }

        .submit:hover {
            filter: brightness(1.1);
            transform: translateY(-1px)
        }

        .error {
            padding: 13px;
            margin-bottom: 16px;
            border: 1px solid #e8b9ad;
            background: #fff0ec;
            color: #9b3027;
            font-size: 13px
        }

        .result {
            display: grid;
            gap: 15px
        }

        .result-top {
            position: relative;
            overflow: hidden;
            padding: 28px;
            border: 1px solid #bd9658;
            background: linear-gradient(125deg, #4b171d, #782b2c 65%, #512027);
            color: #fff7e9
        }

        .result-top:after {
            content: "ॐ";
            position: absolute;
            right: 22px;
            top: 5px;
            font-size: 90px;
            color: rgba(245, 219, 164, .10)
        }

        .result-top small {
            color: #e7c98e;
            letter-spacing: 1.7px;
            text-transform: uppercase;
            font-size: 10px
        }

        .result-top h2 {
            position: relative;
            z-index: 1;
            margin: 12px 0 5px;
            color: #f4d99e;
            font-family: Georgia, serif;
            font-size: 34px
        }

        .result-top p {
            position: relative;
            z-index: 1;
            margin: 0;
            color: #f8e9ce;
            font-size: 14px
        }

        .cards {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px
        }

        .data-card {
            padding: 20px;
            border-top: 2px solid var(--gold)
        }

        .data-card small {
            color: #987d5d;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .8px
        }

        .data-card h3 {
            margin: 10px 0 5px;
            color: var(--maroon);
            font-family: Georgia, serif;
            font-size: 23px
        }

        .data-card p {
            margin: 0;
            color: var(--muted);
            font-size: 13px
        }

        .details {
            padding: 22px 24px
        }

        .details h3 {
            margin: 0 0 15px;
            color: var(--maroon);
            font-family: Georgia, serif;
            font-size: 19px
        }

        .details h3:after {
            content: "";
            display: block;
            width: 35px;
            height: 2px;
            background: var(--gold);
            margin-top: 9px
        }

        .details p {
            color: #716157;
            font-size: 14px;
            line-height: 1.85
        }

        .row {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 11px 0;
            border-bottom: 1px solid #f0e7d8;
            font-size: 13px
        }

        .row:last-child {
            border: 0
        }

        .row span:first-child {
            color: #968272
        }

        .row strong {
            text-align: right;
            color: #49332b
        }

        .empty {
            min-height: 340px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px 25px;
            text-align: center;
            color: #968272;
            line-height: 1.8;
            background: radial-gradient(circle at center, rgba(232, 207, 157, .18), transparent 65%), var(--paper)
        }

        .empty-symbol {
            width: 76px;
            height: 76px;
            display: grid;
            place-items: center;
            margin-bottom: 16px;
            border: 1px solid #d9bd83;
            border-radius: 50%;
            color: #a47739;
            font-size: 37px
        }

        .footer {
            text-align: center;
            color: #9b8874;
            font-size: 11px;
            line-height: 1.8;
            margin: 25px 0
        }

        .footer a {
            color: var(--maroon);
            text-decoration: none;
            font-weight: 700
        }

        @media(max-width:780px) {
            .nav-inner {
                width: calc(100% - 22px);
                min-height: 68px;
                gap: 10px
            }

            .brand-logo {
                width: 42px;
                height: 42px;
                flex-basis: 42px
            }

            .brand-name {
                font-size: 19px
            }

            .nav-links {
                gap: 2px
            }

            .nav-links a {
                padding: 9px 10px;
                font-size: 12px
            }

            .page {
                width: min(100% - 22px, 600px);
                margin: 15px auto 30px
            }

            .layout {
                grid-template-columns: 1fr
            }

            .hero {
                min-height: 205px
            }

            .panel {
                padding: 22px
            }
        }

        @media(max-width:480px) {
            .nav-inner {
                min-height: 64px
            }

            .brand {
                gap: 8px
            }

            .brand-logo {
                width: 38px;
                height: 38px;
                flex-basis: 38px
            }

            .brand-name {
                font-size: 17px
            }

            .brand-tag {
                font-size: 8px;
                letter-spacing: .7px
            }

            .nav-links a {
                padding: 8px 7px;
                font-size: 11px
            }

            .nav-links a:first-child {
                display: none
            }

            .hero {
                min-height: 180px;
                background-position: center
            }

            .hero-content {
                padding: 25px 12px
            }

            .hero-emblem {
                width: 55px;
                height: 55px
            }

            .hero p {
                font-size: 12px
            }

            .cards {
                grid-template-columns: 1fr
            }

            .time-group {
                grid-template-columns: minmax(0, 1fr) 8px minmax(0, 1fr) minmax(0, 1.05fr);
                gap: 4px
            }

            .time-group select {
                padding: 12px 20px 12px 5px;
                font-size: 13px;
                background-position: right 6px center
            }

            .time-colon {
                font-size: 13px
            }

            .result-top {
                padding: 23px
            }

            .result-top h2 {
                font-size: 29px
            }

            .row {
                font-size: 12px
            }
        }

        @media print {
            body {
                background: #fff
            }

            .site-nav,
            .hero,
            .panel,
            .footer,
            .print-button {
                display: none !important
            }

            .page {
                width: 100%;
                margin: 0
            }

            .layout {
                display: block
            }

            .result {
                display: grid
            }

            .result-top,
            .data-card,
            .details {
                break-inside: avoid;
                box-shadow: none
            }
        }
    </style>
</head>

<body>

    <nav class="site-nav">
        <div class="nav-inner">
            <a class="brand" href="#home" aria-label="Aradhanai home">
                <img class="brand-logo" src="https://yt3.googleusercontent.com/Xa0A-hbNcwuNrHHHI28WrLqCCtPn5FAYONpGBn0ABNa4OG83kW0Y7SiuWYgnAkx9-MMqI0gAVA=s160-c-k-c0x00ffffff-no-rj" alt="Aradhanai channel logo">
                <span><span class="brand-name">Aradhanai</span><span class="brand-tag">Divine Astrology</span></span>
            </a>
            <div class="nav-links">
                <a href="#home">Home</a>
                <a href="#calculator">Rasi Calculator</a>
                <a class="youtube-link" href="https://www.youtube.com/@MuruganAaradhanai" target="_blank" rel="noopener">YouTube ↗</a>
            </div>
        </div>
    </nav>

    <div class="page" id="home">

        <header class="hero">
            <div class="hero-content">
                <img class="hero-emblem" src="https://yt3.googleusercontent.com/Xa0A-hbNcwuNrHHHI28WrLqCCtPn5FAYONpGBn0ABNa4OG83kW0Y7SiuWYgnAkx9-MMqI0gAVA=s160-c-k-c0x00ffffff-no-rj" alt="Aradhanai logo">
                <h1>Aradhanai</h1>
                <p>Discover your Rasi & Nakshatra with divine grace</p>
                <div class="hero-ornament">✦ ❖ ✦</div>
            </div>
        </header>

        <main class="layout" id="calculator">

            <section class="panel">
                <h2>Birth Details</h2>

                <?php if ($error): ?>
                    <div class="error">
                        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <form method="POST">

                    <div class="field">
                        <label>Date of Birth</label>
                        <input
                            type="date"
                            name="dob"
                            value="<?= htmlspecialchars($dob) ?>"
                            max="<?= date('Y-m-d') ?>"
                            required>
                    </div>

                    <div class="field">
                        <label>Time of Birth</label>
                        <div class="time-group">
                            <select name="birth_hour" aria-label="Birth hour" required>
                                <?php for ($h = 1; $h <= 12; $h++): ?>
                                    <option value="<?= $h ?>" <?= (string)$birthHour === (string)$h ? 'selected' : '' ?>><?= sprintf('%02d', $h) ?></option>
                                <?php endfor; ?>
                            </select>
                            <span class="time-colon">:</span>
                            <select name="birth_minute" aria-label="Birth minute" required>
                                <?php for ($m = 0; $m < 60; $m++): ?>
                                    <option value="<?= sprintf('%02d', $m) ?>" <?= (string)$birthMinute === sprintf('%02d', $m) ? 'selected' : '' ?>><?= sprintf('%02d', $m) ?></option>
                                <?php endfor; ?>
                            </select>
                            <select name="birth_period" aria-label="AM or PM" required>
                                <option value="AM" <?= $birthPeriod === 'AM' ? 'selected' : '' ?>>AM</option>
                                <option value="PM" <?= $birthPeriod === 'PM' ? 'selected' : '' ?>>PM</option>
                            </select>
                        </div>
                        <small class="field-hint">Choose the exact birth time and AM / PM.</small>
                    </div>

                    <div class="field">
                        <label>Birth Place</label>
                        <input
                            type="text"
                            name="birth_place"
                            placeholder="e.g. Thanjavur, Tamil Nadu"
                            value="<?= htmlspecialchars($birthPlace, ENT_QUOTES, 'UTF-8') ?>"
                            maxlength="120"
                            required>
                    </div>

                    <button type="submit" class="submit">
                        Calculate My Rasi →
                    </button>

                </form>

                <p style="font-size:12px;color:#998d80;line-height:1.7;margin-top:18px">
                    Time uses IST (UTC+5:30). Place is recorded; this Moon-only calculation does not require coordinates.
                </p>
            </section>

            <?php if ($result): ?>

                <section class="result">

                    <div class="result-top">
                        <small>Your Birth Astrology</small>
                        <h2>
                            <?= htmlspecialchars($result['rasi']['ta']) ?>
                        </h2>
                        <p>
                            <?= htmlspecialchars($result['rasi']['en']) ?> Rasi
                            · <?= htmlspecialchars($result['star']['en']) ?> Nakshatra
                        </p>
                    </div>

                    <div class="cards">

                        <div class="data-card">
                            <small>YOUR RASI / ராசி</small>
                            <h3><?= htmlspecialchars($result['rasi']['ta']) ?></h3>
                            <p><?= htmlspecialchars($result['rasi']['en']) ?></p>
                        </div>

                        <div class="data-card">
                            <small>YOUR NAKSHATRA / நட்சத்திரம்</small>
                            <h3><?= htmlspecialchars($result['star']['ta']) ?></h3>
                            <p><?= htmlspecialchars($result['star']['en']) ?></p>
                        </div>

                        <div class="data-card">
                            <small>NAKSHATRA PADA</small>
                            <h3><?= $result['pada'] ?> / 4</h3>
                            <p>Birth star quarter</p>
                        </div>

                        <div class="data-card">
                            <small>RASI LORD</small>
                            <h3><?= htmlspecialchars($result['rasi']['lord']) ?></h3>
                            <p>Planetary ruler</p>
                        </div>

                    </div>

                    <div class="details">
                        <h3>Personal Birth Details</h3>

                        <div class="row">
                            <span>Birth Date</span>
                            <strong><?= htmlspecialchars($result['date']) ?></strong>
                        </div>

                        <div class="row">
                            <span>Birth Time</span>
                            <strong><?= htmlspecialchars($result['time']) ?> IST</strong>
                        </div>

                        <div class="row">
                            <span>Birth Place</span>
                            <strong><?= htmlspecialchars($result['place']) ?></strong>
                        </div>

                        <div class="row">
                            <span>Moon Longitude</span>
                            <strong><?= htmlspecialchars($result['moon']) ?></strong>
                        </div>

                        <div class="row">
                            <span>Rasi Position</span>
                            <strong><?= htmlspecialchars($result['degree']) ?></strong>
                        </div>

                        <div class="row">
                            <span>Lahiri Ayanamsa (approx.)</span>
                            <strong><?= htmlspecialchars($result['ayanamsa']) ?></strong>
                        </div>
                    </div>

                    <div class="details">
                        <h3>Your Personality</h3>
                        <p>
                            According to traditional Nakshatra interpretations,
                            <?= htmlspecialchars($result['star']['en']) ?> is associated
                            with <?= htmlspecialchars($result['quality']) ?>
                        </p>
                        <div class="row">
                            <span>Nakshatra Lord</span>
                            <strong><?= htmlspecialchars($result['star']['lord']) ?></strong>
                        </div>
                        <div class="row">
                            <span>Rasi Element</span>
                            <strong><?= htmlspecialchars($result['rasi']['element']) ?></strong>
                        </div>
                        <div class="row">
                            <span>Traditional Lucky Colour</span>
                            <strong><?= htmlspecialchars($result['rasi']['color']) ?></strong>
                        </div>
                    </div>

                    <button class="submit print-button" type="button" onclick="window.print()">
                        Print Birth Report
                    </button>

                </section>

            <?php else: ?>

                <section class="empty">
                    <div class="empty-symbol">ॐ</div>
                    <strong style="color:#78412d">Your Astrology Report</strong>
                    <p>Enter your date, time and birthplace to discover your Rasi and Nakshatra.</p>
                </section>

            <?php endif; ?>

        </main>

        <footer class="footer">
            ARADHANAI · VEDIC ASTROLOGY
            <br>
            <a href="https://www.youtube.com/@MuruganAaradhanai" target="_blank" rel="noopener">Visit Murugan Aaradhanai on YouTube</a>
            <br><br>
            Traditional astrological interpretations are for informational purposes.
            Calculations are approximate and should be verified for boundary cases.
        </footer>

    </div>
</body>

</html>