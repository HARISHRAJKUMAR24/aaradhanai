<?php
require_once __DIR__ . '/config/autoload.php';
require_once __DIR__ . '/config/website-theme.php';
require_once __DIR__ . '/config/customer-auth.php';
require_once __DIR__ . '/config/tool-security.php';
require_once __DIR__ . '/config/tool-ai.php';
require_once __DIR__ . '/components/interconnect.php';
if (session_status() !== PHP_SESSION_ACTIVE) session_start();
header('Cache-Control: no-store');
$_SESSION['addon_csrf'] ??= bin2hex(random_bytes(32));
$slug = $_GET['slug'] ?? '';
if (!is_string($slug) || !preg_match('/^[a-z0-9-]{1,150}$/D', $slug)) {
    http_response_code(404);
    exit('Tool not found');
}
$q = $db->prepare("SELECT * FROM addon_tools WHERE slug=? AND status=1 AND (publish_status='published' OR (publish_status='scheduled' AND publish_from<=NOW() AND publish_to>NOW()))");
$q->execute([$slug]);
$tool = $q->fetch(PDO::FETCH_ASSOC);
if (!$tool) {
    http_response_code(404);
    exit('Tool not found');
}
if (!(int)$tool['is_free']) {
    http_response_code(403);
    exit('Paid tool checkout is not configured');
}
$c = tbValidateConfig(json_decode($tool['config_json'], true, 32, JSON_THROW_ON_ERROR));
$id = (int)$tool['id'];
$customer = caUser($db);
$owner = $customer ? (string)$customer['id'] : 'guest';
$pref = null;
$today = new DateTimeImmutable('today', new DateTimeZone('Asia/Kolkata'));
$hasMobile = is_array($customer) || !empty($_SESSION['addon_contact'][$owner]);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $errorCode = 'temporary';
    try {
        $errorCode = 'session';
        if (!is_string($_POST['csrf'] ?? null) || !hash_equals($_SESSION['addon_csrf'], $_POST['csrf'])) throw new RuntimeException('Invalid request');
        $action = $_POST['action'] ?? '';
        $saved = $_SESSION['addon_results'][$id] ?? null;
        if ($saved && $saved['owner'] !== $owner) $saved = null;
        // One preview per tool until contact is captured; clear cannot bypass it.
        $contactRequired = (int)$tool['ask_mobile'] && !$hasMobile && $saved && !$saved['unlocked'];
        if ($contactRequired && in_array($action, ['generate', 'clear'], true)) {
            $errorCode = 'contact_required';
            throw new RuntimeException('Unlock the existing result first');
        }
        if ($action === 'generate') {
            $errorCode = 'limit';
            $hits = array_filter($_SESSION['addon_hits'] ?? [], fn($t) => $t > time() - 3600);
            if (count($hits) >= 10) throw new RuntimeException('Please try again later');
            $hits[] = time();
            $_SESSION['addon_hits'] = $hits;
            $errorCode = 'details';
            $lang = $_POST['language'] ?? '';
            if (!in_array($lang, $c['languages'], true)) throw new RuntimeException('Invalid language');
            $input = [];
            foreach ($c['form_config'] as $f) {
                $v = $_POST['field'][$f['key']] ?? '';
                if (!is_string($v) || strlen($v) > 4000 || (!empty($f['required']) && trim($v) === '')) throw new RuntimeException('Invalid or missing input: ' . $f['key']);
                if ($f['type'] === 'date' && $v !== '') {
                    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $v);
                    if (!$d || $d->format('Y-m-d') !== $v || $v > $today->format('Y-m-d') || $v < '1900-01-01') throw new RuntimeException('Invalid date.');
                }
                $input[$f['key']] = $v;
            }
            $errorCode = 'temporary';
            $e = $c['engine'];
            if (empty($tool['api_key_encrypted'])) throw new RuntimeException('Save an API key in the tool AI Configuration first.');
            $key = decryptAstroApiKey($tool['api_key_encrypted']);
            $schema = $c['output_schema'];
            $out = tbAiRequest($e, $key, $lang, $input, $schema, $_POST['astro_facts'] ?? null);
            $clean = [];
            foreach ($schema as $k => $type) {
                if (!array_key_exists($k, $out)) throw new RuntimeException('Missing result: ' . $k);
                $v = $out[$k];
                $ok = match ($type) {
                    'string' => is_string($v),
                    'number' => is_int($v) || is_float($v),
                    'array', 'object' => is_array($v),
                    'boolean' => is_bool($v),
                    'string|null' => is_string($v) || $v === null,
                    default => false
                };
                if (!$ok) throw new RuntimeException('Invalid result type: ' . $k);
                tbSafeTree($v);
                $clean[$k] = $v;
            }
            $saved = ['owner' => $owner, 'language' => $lang, 'result' => $clean, 'input' => $input, 'until' => time() + (int)$tool['mobile_preview_seconds'], 'unlocked' => !(int)$tool['ask_mobile'] || $hasMobile];
            // No DOB, name or generated result is written to the database.
            $_SESSION['addon_results'][$id] = $saved;
        } elseif ($action === 'unlock') {
            $errorCode = 'missing';
            if (!$saved) throw new RuntimeException('Generate a result first');
            $errorCode = 'mobile';
            $mobile = $_POST['mobile'] ?? '';
            if (!is_string($mobile) || !preg_match('/^[6-9][0-9]{9}$/D', $mobile)) throw new RuntimeException('Enter a valid mobile number');
            // Contact capture only: never authenticate an existing account using an unverified number.
            $errorCode = 'temporary';
            $number = '+91' . $mobile;
            $q = $db->prepare('INSERT INTO addon_tool_contacts (mobile,first_tool_id,last_tool_id) VALUES (?,?,?) ON DUPLICATE KEY UPDATE last_tool_id=VALUES(last_tool_id),last_seen_at=CURRENT_TIMESTAMP');
            $q->execute([$number, $id, $id]);
            $_SESSION['addon_contact'][$owner] = true;
            $saved['unlocked'] = true;
            $_SESSION['addon_results'][$id] = $saved;
        } elseif ($action === 'clear') {
            unset($_SESSION['addon_results'][$id]);
            $saved = null;
        } elseif ($action !== 'restore') throw new RuntimeException('Invalid action');
        if (!$saved) {
            echo json_encode(['success' => true, 'preference' => $pref]);
            exit;
        }
        if ($hasMobile) {
            $saved['unlocked'] = true;
            $_SESSION['addon_results'][$id] = $saved;
        }
        $remaining = $saved['unlocked'] ? null : max(0, $saved['until'] - time());
        $locked = $remaining === 0;
        echo json_encode(['success' => true, 'language' => $saved['language'], 'input' => $saved['input'], 'locked' => $locked, 'remaining' => $remaining, 'result' => $locked ? null : $saved['result']], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    } catch (Throwable $e) {
        $reference = bin2hex(random_bytes(6));
        // Do not log API keys, customer inputs or raw provider responses.
        error_log('Addon tool failure ref=' . $reference . ' tool=' . $id . ' category=' . $errorCode . ' type=' . get_class($e));
        http_response_code(match ($errorCode) {
            'temporary' => 503,
            'limit' => 429,
            'session' => 403,
            default => 400
        });
        echo json_encode(['success' => false, 'code' => $errorCode, 'reference' => $reference]);
    }
    exit;
}
function th($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <link rel="icon" href="<?= th(customerFavicon()) ?>">
    <?php $aaSeoPage = ['kind' => 'tool', 'row' => $tool];
    require __DIR__ . '/includes/seo-header.php';
    unset($aaSeoPage); ?>
    <style>
        * {
            box-sizing: border-box
        }

        body {
            margin: 0;
            background: #fff8eb;
            color: #42230f;
            font: 15px/1.6 system-ui
        }

        main {
            max-width: 900px;
            margin: 28px auto;
            background: white;
            border: 1px solid #e8d8bb;
            border-radius: 20px;
            padding: clamp(16px, 4vw, 36px)
        }

        h1 {
            line-height: 1.2
        }

        label {
            display: block;
            font-weight: 650;
            margin: 12px 0
        }

        input,
        select,
        textarea {
            display: block;
            width: 100%;
            padding: 12px;
            border: 1px solid #cda65f;
            border-radius: 8px;
            background: white;
            font: inherit
        }

        button {
            background: linear-gradient(110deg, #ffbd48, #e99a0b);
            border: 0;
            border-radius: 9px;
            padding: 14px 24px;
            font-weight: 750;
            color: #43230b;
            cursor: pointer;
            width: 100%;
            margin-top: 12px
        }

        button:disabled {
            opacity: .6
        }

        form {
            max-width: 520px
        }

        #result {
            margin-top: 24px;
            display: grid;
            gap: 12px
        }

        .block {
            border: 1px solid #e6d4b5;
            border-radius: 12px;
            padding: 16px;
            min-width: 0;
            overflow-wrap: anywhere
        }

        .block strong {
            display: block;
            font-size: 12px;
            letter-spacing: .04em
        }

        .block pre {
            white-space: pre-wrap;
            font: inherit;
            margin: 4px 0
        }

        small {
            color: #79654f
        }

        table {
            width: 100%;
            border-collapse: collapse
        }

        td {
            padding: 6px;
            border-bottom: 1px solid #e6d4b5
        }

        @media(max-width:600px) {
            main {
                margin: 8px
            }

            #result {
                grid-template-columns: 1fr !important
            }
        }

        .result-number {
            font-size: clamp(38px, 7vw, 64px);
            font-weight: 800;
            line-height: 1.15
        }

        #result[data-animation=slide] .block {
            animation: slide .55s both
        }

        #result[data-animation=fade] .block {
            animation: fade .55s both
        }

        #result[data-animation=scale] .block {
            animation: scale .55s both
        }

        @keyframes slide {
            from {
                opacity: 0;
                transform: translateY(16px)
            }

            to {
                opacity: 1;
                transform: none
            }
        }

        @keyframes fade {
            from {
                opacity: 0
            }

            to {
                opacity: 1
            }
        }

        @keyframes scale {
            from {
                opacity: 0;
                transform: scale(.96)
            }

            to {
                opacity: 1;
                transform: none
            }
        }

        @media(prefers-reduced-motion:reduce) {
            #result .block {
                animation: none !important
            }
        }

        .tb-motion-part {
            transform-box: fill-box;
            transform-origin: center;
            animation-duration: var(--tb-motion-duration, 3500ms);
            animation-iteration-count: var(--tb-motion-loop, infinite);
            animation-timing-function: ease-in-out;
            animation-fill-mode: both
        }

        .tb-motion-float {
            animation-name: tbMotionFloat
        }

        .tb-motion-rotate {
            animation-name: tbMotionRotate
        }

        .tb-motion-orbit {
            animation-name: tbMotionOrbit;
            animation-timing-function: linear
        }

        .tb-motion-shadow {
            animation-name: tbMotionShadow
        }

        .tb-motion-sparkle {
            animation-name: tbMotionSparkle
        }

        @keyframes tbMotionFloat {

            0%,
            100% {
                transform: translateY(0)
            }

            50% {
                transform: translateY(-12px)
            }
        }

        @keyframes tbMotionRotate {

            0%,
            100% {
                transform: perspective(400px) rotateY(-18deg)
            }

            50% {
                transform: perspective(400px) rotateY(18deg)
            }
        }

        @keyframes tbMotionOrbit {
            to {
                transform: rotate(360deg)
            }
        }

        @keyframes tbMotionShadow {

            0%,
            100% {
                transform: scaleX(1);
                opacity: .85
            }

            50% {
                transform: scaleX(.72);
                opacity: .4
            }
        }

        @keyframes tbMotionSparkle {

            0%,
            100% {
                opacity: 1
            }

            50% {
                opacity: .2
            }
        }

        @media(prefers-reduced-motion:reduce) {
            .tb-motion-part {
                animation: none !important
            }
        }

        [hidden] {
            display: none !important
        }

        #gate {
            position: relative;
            min-height: 360px;
            display: grid;
            place-items: center;
            overflow: hidden;
            border-radius: 20px;
            background: #351808
        }

        .veil {
            position: absolute;
            inset: 0;
            background: repeating-linear-gradient(0deg, #a57b46 0 12px, #351808 12px 38px);
            filter: blur(18px);
            opacity: .45
        }

        .unlock {
            position: relative;
            background: #fff8eb;
            padding: 24px;
            border-radius: 18px;
            width: min(90%, 400px)
        }

        #timer {
            margin: 24px 0 12px;
            padding: 16px 18px;
            border: 1px solid #e8c88c;
            border-radius: 16px;
            background: #fff8e9;
            color: #69421e
        }

        .at-time-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px
        }

        .at-time-row strong {
            font-size: 14px
        }

        .at-time-count {
            font-size: 23px;
            font-weight: 750;
            font-variant-numeric: tabular-nums
        }

        .at-time-note {
            font-size: 13px;
            margin: 4px 0 10px
        }

        .at-time-track {
            height: 5px;
            background: #eadbc2;
            border-radius: 10px;
            overflow: hidden
        }

        .at-time-track span {
            display: block;
            height: 100%;
            background: #b47a25;
            transition: width .25s linear
        }

        #timer.urgent {
            background: #fff0e7;
            border-color: #e4a47b;
            color: #9b391e
        }

        #timer.urgent .at-time-track span {
            background: #b84d2b
        }

        #result:empty,
        #message:empty,
        #gateMessage:empty {
            display: none !important
        }

        #result {
            margin-top: 16px
        }

        #test {
            max-width: none
        }

        #test .at-actions {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-top: 20px
        }

        #test .at-actions button {
            margin: 0;
            min-height: 52px
        }

        .clear-tool {
            background: #fff;
            border: 1px solid #cda65f
        }

        #addonLoader {
            margin: 24px 0;
            min-height: 300px;
            display: grid;
            place-items: center;
            overflow: hidden;
            border-radius: 22px;
            background: radial-gradient(ellipse at center, #79491f, #351808 72%);
            perspective: 800px
        }

        .at-loader-art {
            width: 210px;
            height: 210px;
            position: relative;
            display: grid;
            place-items: center;
            isolation: isolate
        }

        .at-loader-ring {
            position: absolute;
            inset: 5px;
            border: 1px solid #e9c17b;
            border-radius: 50%;
            transform: rotateX(55deg);
            animation: atOrbit 5s linear infinite
        }

        .at-loader-ring:nth-child(2) {
            inset: 18px;
            border-style: dashed;
            animation: atOrbit2 7s linear infinite
        }

        .at-loader-ring:nth-child(3) {
            inset: 30px;
            border: 2px solid #cba05c;
            border-top-color: #fff0b6;
            animation: atSpin 3s linear infinite
        }

        .at-loader-logo {
            width: 108px;
            height: 108px;
            object-fit: contain;
            z-index: 2;
            filter: drop-shadow(0 10px 12px #17090088);
            animation: atLogo 3s ease-in-out infinite
        }

        .at-loader-shadow {
            position: absolute;
            bottom: 12px;
            width: 85px;
            height: 12px;
            border-radius: 50%;
            background: #180900;
            filter: blur(5px);
            animation: atShadow 3s ease-in-out infinite
        }

        @keyframes atOrbit {
            to {
                transform: rotateZ(360deg) rotateX(55deg)
            }
        }

        @keyframes atOrbit2 {
            from {
                transform: rotateZ(90deg) rotateY(55deg)
            }

            to {
                transform: rotateZ(450deg) rotateY(55deg)
            }
        }

        @keyframes atSpin {
            to {
                transform: rotate(360deg)
            }
        }

        @keyframes atLogo {

            0%,
            100% {
                transform: translateY(0) rotateY(-12deg)
            }

            50% {
                transform: translateY(-12px) rotateY(12deg)
            }
        }

        @keyframes atShadow {
            50% {
                transform: scaleX(.65);
                opacity: .5
            }
        }

        @media(prefers-reduced-motion:reduce) {
            #addonLoader * {
                animation: none !important
            }

            .at-time-track span {
                transition: none
            }
        }

        @media(max-width:480px) {
            #test .at-actions {
                gap: 8px
            }

            #test .at-actions button {
                padding: 12px 8px;
                font-size: 13px
            }

            #addonLoader {
                min-height: 250px
            }

            .at-time-row {
                gap: 6px
            }

            .at-time-count {
                font-size: 20px
            }
        }

        .at-recovery {
            margin: 20px 0;
            padding: 24px;
            border: 1px solid #dfc89d;
            border-radius: 18px;
            background: linear-gradient(145deg, #fffdf7, #fff4de);
            color: #54290f;
            text-align: center
        }

        .at-recovery-mark {
            display: grid;
            place-items: center;
            width: 48px;
            height: 48px;
            margin: 0 auto 12px;
            border: 1px solid #d8b77a;
            border-radius: 50%;
            background: #fff9ed;
            font-size: 25px
        }

        .at-recovery h3 {
            margin: 0 0 8px;
            font-size: 19px
        }

        .at-recovery p {
            margin: 0;
            font-size: 14px
        }

        .at-recovery button {
            width: auto;
            min-width: 150px
        }

        .at-recovery small {
            display: block;
            margin-top: 12px;
            font-size: 11px
        }

        .at-date-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
            margin-top: 6px;
        }

        .at-date-grid select {
            min-width: 0;
            min-height: 48px;
            padding: 8px 5px;
            font-family: system-ui, sans-serif;
            font-size: 16px;
        }

        .at-date-grid select:focus-visible {
            outline: 2px solid #b98e49;
            outline-offset: 2px;
        }

        /* Compact responsive result unlock */
        #gate {
            min-height: 0;
            margin: 18px 0;
            padding: clamp(12px, 3vw, 24px);
            border-radius: 16px;
            background: radial-gradient(ellipse at top, #79491f, #351808);
        }

        #gate .unlock {
            width: 100%;
            max-width: 420px;
            min-width: 0;
            padding: clamp(12px, 3vw, 20px);
            border-radius: 12px;
            overflow-wrap: anywhere;
        }

        #gate button {
            margin: 0;
            min-height: 46px;
            padding: 12px;
            white-space: normal;
            font-size: 14px;
        }

        #gate #mobileForm {
            width: 100%;
            max-width: none;
        }

        #gate #mobileForm label {
            margin: 0 0 8px;
            font-size: 14px;
        }

        #gate #mobileForm input {
            min-width: 0;
            font-size: 16px;
            margin-bottom: 12px;
        }

        #gate .at-recovery {
            padding: 12px;
            margin: 12px 0 0;
        }

        #gate .at-recovery button {
            min-width: 0;
            max-width: 100%;
        }

        #gateMessage {
            margin: 10px 0 0;
        }

        @media (max-width: 480px) {
            #gate {
                margin: 14px 0;
                padding: 10px;
            }

            #gate .unlock {
                padding: 12px;
            }

            #test .at-actions {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            #test .at-actions button {
                min-width: 0;
                white-space: normal;
            }
        }

        @media (max-width: 320px) {
            #test .at-actions {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/astronomy-engine@2.1.19/astronomy.browser.min.js"></script>
    <script src="<?= SITE_URL ?>/assets/js/tool-astronomy.js"></script>
    <script src="<?= SITE_URL ?>/assets/js/tool-form-renderer.js"></script>
    <?php websiteThemeStyles();
    addonToolStyles();
    aaCompactInterconnectStyles(); ?>
</head>

<body><?php require __DIR__ . '/includes/nav-bar.php'; ?><main><small>AARADHANAI · ASTRO TOOLS</small>
        <h1><?= th($tool['name']) ?></h1>
        <form id="test"><input type="hidden" name="csrf" value="<?= th($_SESSION['addon_csrf']) ?>"><label>Language<select name="language"><?php foreach ($c['languages'] as $l): ?><option value="<?= th($l) ?>"><?= th(['ta' => 'தமிழ்', 'en' => 'English', 'hi' => 'हिन्दी', 'ml' => 'മലയാളം'][$l] ?? $l) ?></option><?php endforeach; ?></select></label>
            <div id="fields"></div>
            <div class="at-actions"><button id="go">Generate result</button><button type="button" id="clearTool" class="clear-tool">Clear details</button></div>
        </form>
        <div id="addonLoader" hidden role="status" aria-label="Loading">
            <div class="at-loader-art" aria-hidden="true">
                <div class="at-loader-ring"></div>
                <div class="at-loader-ring"></div>
                <div class="at-loader-ring"></div>
                <div class="at-loader-shadow"></div><img class="at-loader-logo" src="<?= th(customerLogo()) ?>" alt="">
            </div>
        </div>
        <div id="message" role="status" aria-live="polite"></div>
        <div id="timer" hidden></div>
        <div id="result" hidden></div>
        <div id="gate" hidden>
            <div class="veil"></div>
            <div class="unlock"><button id="openGate" type="button">Unlock result</button>
                <form id="mobileForm" hidden><label id="mobileLabel">Mobile number</label><input name="mobile" type="tel" required pattern="[6-9][0-9]{9}" inputmode="numeric" autocomplete="tel-national" maxlength="10" placeholder="10-digit mobile number"><button id="unlockButton">Unlock result</button></form>
                <p id="gateMessage" role="status" aria-live="polite"></p>
            </div>
        </div><small>Traditional interpretation, not a scientific prediction.</small>
    </main><?php aaCompactInterconnect($c['interconnect'] ?? [], 0, (int)$tool['id']); ?><?php require __DIR__ . '/includes/footer.php'; ?><script type="application/json" id="cfg">
        <?= json_encode(array_intersect_key($c, array_flip(['form_config', 'form_design', 'output_design'])), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR) ?>
    </script>
    <script>
        const c = JSON.parse(document.getElementById('cfg').textContent),
            f = document.getElementById('test'),
            root = document.getElementById('fields'),
            r = document.getElementById('result'),
            go = document.getElementById('go'),
            msg = document.getElementById('message');

        function el(t, v, p) {
            const n = document.createElement(t);
            if (v != null) n.textContent = v;
            p.append(n);
            return n
        }

        function dateDropdown(n, label) {
            const required = n.required;
            n.required = false;
            const grid = el('span', null, label);
            grid.className = 'at-date-grid';
            const parts = ['Day', 'Month', 'Year'].map(title => {
                const select = el('select', null, grid);
                select.setAttribute('aria-label', title);
                select.required = required;
                return select;
            });
            const [day, month, year] = parts;
            const pad = v => String(v).padStart(2, '0');
            const fill = (select, title, values, selected) => {
                select.replaceChildren(new Option(title, ''));
                values.forEach(v => select.add(new Option(v[1], v[0])));
                select.value = selected || '';
                if (select.selectedIndex < 0) select.selectedIndex = 0;
            };
            const today = <?= json_encode($today->format('Y-m-d')) ?>;
            const [maxYear, maxMonth, maxDay] = today.split('-').map(Number);
            fill(year, 'Year', Array.from({
                length: maxYear - 1899
            }, (_, i) => [String(maxYear - i), String(maxYear - i)]));
            const months = selected => fill(month, 'Month', Array.from({
                length: Number(year.value) === maxYear ? maxMonth : 12
            }, (_, i) => [pad(i + 1), new Date(2000, i, 1).toLocaleString('en', {
                month: 'short'
            })]), selected);
            months('');
            const days = selected => fill(day, 'Day', Array.from({
                length: Number(year.value) === maxYear && Number(month.value) === maxMonth ? maxDay : month.value ? new Date(Number(year.value || 2000), Number(month.value), 0).getDate() : 31
            }, (_, i) => [pad(i + 1), pad(i + 1)]), selected);
            const sync = () => {
                const complete = parts.every(p => p.value);
                const partial = parts.some(p => p.value);
                n.value = complete ? `${year.value}-${month.value}-${day.value}` : '';
                parts.forEach(p => p.required = required || partial);
            };
            year.onchange = () => {
                months(month.value);
                days(day.value);
                sync();
            };
            month.onchange = () => {
                days(day.value);
                sync();
            };
            day.onchange = sync;
            n.atSyncDate = () => {
                const [y, m, d] = n.value.split('-');
                year.value = y || '';
                months(m);
                days(d);
                sync();
            };
            n.hidden = true;
            n.atSyncDate();
        }

        function fields() {
            ToolForm.render(root, c, {
                form: f,
                button: go,
                language: f.language.value
            });
        }
        f.language.onchange = () => {
            if (contactPending) return;
            msg.replaceChildren();
            document.getElementById('gateMessage').replaceChildren();
            fields();
            clearInterval(tick);
            r.replaceChildren();
            r.hidden = true;
            gate.hidden = true;
            timer.hidden = true;
            timer.replaceChildren();
            trackAddon('addon_language_change', 'Change language', 'changed');
        };
        fields();

        function style(n, d) {
            for (const k of ['background', 'color', 'borderColor'])
                if (/^#[a-f0-9]{6}$/i.test(d[k] || '')) n.style[k] = d[k];
            for (const [k, p, max] of [
                    ['radius', 'borderRadius', 40],
                    ['padding', 'padding', 64],
                    ['fontSize', 'fontSize', 64],
                    ['gap', 'gap', 40]
                ])
                if (d[k] != null && Number.isFinite(+d[k])) n.style[p] = Math.max(0, Math.min(max, +d[k])) + 'px';
            if (['left', 'center', 'right'].includes(d.textAlign)) n.style.textAlign = d.textAlign;
            if ([400, 500, 600, 700, 800].includes(+d.fontWeight)) n.style.fontWeight = d.fontWeight
        }

        function premium(n, d) {
            const hex = v => /^#[0-9a-f]{6}$/i.test(v || '');
            const size = (v, f) => Math.max(10, Math.min(96, Number(v) || f)) + 'px';
            const l = n.querySelector('strong');
            if (l) {
                l.style.fontSize = size(d.labelSize, 13);
                l.style.fontWeight = '600';
            }
            for (const v of n.children) {
                if (v === l) continue;
                v.style.fontSize = size(d.valueSize ?? d.fontSize, v.classList.contains('tb-number') || v.classList.contains('result-number') ? 40 : 15);
                v.style.lineHeight = '1.25';
                v.style.margin = '6px 0';
            }
            if (hex(d.background) && hex(d.gradientTo)) n.style.background = 'linear-gradient(145deg,' + d.background + ',' + d.gradientTo + ')';
            if (d.depth === true || d.depth === 'true') n.style.boxShadow = '0 7px 0 #00000020, 0 12px 24px #00000018, inset 0 1px 0 #ffffff30';
            if (d.effect === 'coin') {
                const v = n.querySelector('.tb-number,.result-number');
                if (v) {
                    const value = v.textContent;
                    const uid = 'orbit-' + (++premium.coinId);
                    const svg = "<svg viewBox=\"0 0 340 210\" width=\"100%\" xmlns=\"http://www.w3.org/2000/svg\" aria-hidden=\"true\"><defs><radialGradient id=\"coin\" cx=\"30%\" cy=\"20%\" r=\"85%\"><stop offset=\"0%\" stop-color=\"#FFF8D6\"/><stop offset=\"40%\" stop-color=\"#E9BF70\"/><stop offset=\"100%\" stop-color=\"#9C6020\"/></radialGradient><radialGradient id=\"glow\"><stop offset=\"0%\" stop-color=\"#E9BF70\" stop-opacity=\".35\"/><stop offset=\"100%\" stop-color=\"#E9BF70\" stop-opacity=\"0\"/></radialGradient></defs><circle cx=\"170\" cy=\"96\" r=\"104\" fill=\"url(#glow)\"/><ellipse cx=\"170\" cy=\"190\" rx=\"65\" ry=\"10\" fill=\"#170B04\"/><circle cx=\"170\" cy=\"98\" r=\"94\" fill=\"none\" stroke=\"#A77B42\" stroke-dasharray=\"2 8\"/><circle cx=\"170\" cy=\"98\" r=\"81\" fill=\"none\" stroke=\"#8D6333\"/><circle cx=\"170\" cy=\"105\" r=\"66\" fill=\"#83501C\"/><circle cx=\"170\" cy=\"95\" r=\"66\" fill=\"url(#coin)\" stroke=\"#FFE6A5\" stroke-width=\"2\"/><circle cx=\"170\" cy=\"95\" r=\"57\" fill=\"none\" stroke=\"#A67631\" stroke-width=\"2\"/><circle cx=\"170\" cy=\"95\" r=\"52\" fill=\"none\" stroke=\"#FFE9B1\"/><text x=\"172\" y=\"130\" text-anchor=\"middle\" font-size=\"98\" font-weight=\"bold\" fill=\"#87521B\"></text><text x=\"168\" y=\"125\" text-anchor=\"middle\" font-size=\"98\" font-weight=\"bold\" fill=\"#FFF4CD\"></text><path d=\"M 43 45 h 10 M 48 40 v 10\" stroke=\"#F2D49A\" stroke-width=\"1.4\"/><path d=\"M 287 45 h 10 M 292 40 v 10\" stroke=\"#F2D49A\" stroke-width=\"1.4\"/><path d=\"M 45 150 h 10 M 50 145 v 10\" stroke=\"#F2D49A\" stroke-width=\"1.4\"/><path d=\"M 285 150 h 10 M 290 145 v 10\" stroke=\"#F2D49A\" stroke-width=\"1.4\"/><path d=\"M 165 5 h 10 M 170 0 v 10\" stroke=\"#F2D49A\" stroke-width=\"1.4\"/></svg>";
                    v.innerHTML = svg.replace(/\bcoin\b/g, uid + '-coin').replace(/\bglow\b/g, uid + '-glow');
                    v.querySelectorAll('text').forEach(t => {
                        t.textContent = value;
                    });
                    const motionSvg = v.querySelector('svg');
                    const duration = Number.isInteger(d.animationDuration) && d.animationDuration >= 1000 && d.animationDuration <= 12000 ? d.animationDuration : 3500;
                    motionSvg.style.setProperty('--tb-motion-duration', duration + 'ms');
                    motionSvg.style.setProperty('--tb-motion-loop', d.animationLoop === false ? '1' : 'infinite');
                    const group = (nodes, cls, parent = motionSvg) => {
                        const g = document.createElementNS('http://www.w3.org/2000/svg', 'g');
                        g.setAttribute('class', 'tb-motion-part ' + cls);
                        parent.insertBefore(g, nodes[0]);
                        nodes.forEach(x => g.appendChild(x));
                        return g;
                    };
                    const circles = [...motionSvg.children].filter(x => x.localName === 'circle');
                    const texts = [...motionSvg.children].filter(x => x.localName === 'text');
                    if (d.animation === 'float' || d.rotate3D === true) {
                        const g = group([...circles.slice(3), ...texts], d.animation === 'float' ? 'tb-motion-float' : 'tb-motion-rotate');
                        if (d.animation === 'float' && d.rotate3D === true) group([...g.children], 'tb-motion-rotate', g);
                    }
                    if (d.orbit === true) group(circles.slice(1, 3), 'tb-motion-orbit');
                    if (d.animatedShadow === true) motionSvg.querySelector('ellipse').classList.add('tb-motion-part', 'tb-motion-shadow');
                    if (d.sparkle === true) motionSvg.querySelectorAll('path').forEach(x => x.classList.add('tb-motion-part', 'tb-motion-sparkle'));
                    v.setAttribute('aria-label', value);
                    v.setAttribute('role', 'img');
                    v.style.cssText += ';display:block;width:100%;max-width:340px;margin:8px auto;';
                }
            }
        }
        premium.coinId = 0;

        function render(data) {
            r.replaceChildren();
            const d = c.output_design;
            style(r, d);
            r.dataset.animation = ['fade', 'slide', 'scale', 'none'].includes(d.animation) ? d.animation : 'slide';
            el('h2', d.title || 'Your result', r).style.gridColumn = '1/-1';
            r.style.gridTemplateColumns = `repeat(${Math.max(1,Math.min(4,+d.columns||1))},minmax(0,1fr))`;
            for (const b of d.blocks || []) {
                const n = el('section', null, r);
                n.className = 'block';
                if (b.fullWidth) n.style.gridColumn = '1/-1';
                style(n, b.style || {});
                el('strong', b.label || '', n);
                const v = data[b.key];
                if (b.type === 'number') {
                    const h = el('div', String(v ?? '—'), n);
                    h.className = 'result-number';
                } else if (b.type === 'heading') {
                    n.replaceChildren();
                    el('h2', b.label || b.text || '', n);
                } else if (b.type === 'table' && Array.isArray(v)) {
                    const t = el('table', null, n);
                    for (const row of v) {
                        const tr = el('tr', null, t);
                        for (const cell of Array.isArray(row) ? row : Object.values(row)) el('td', String(cell), tr)
                    }
                } else if (b.type === 'list' && Array.isArray(v)) {
                    const ul = el('ul', null, n);
                    for (const item of v) el('li', String(item), ul)
                } else el('pre', v == null ? (b.text || '') : typeof v === 'object' ? JSON.stringify(v, null, 2) : String(v), n);
                premium(n, b.style || {});
            }
        }

        function trackAddon(event, label, status) {
            if (typeof window.utm_tracking === 'function') void window.utm_tracking(event, label, {
                domain: <?= json_encode($slug, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
                section: 'addon_tools',
                language: f.language.value,
                status: status
            });
        }
        const gate = document.getElementById('gate'),
            mf = document.getElementById('mobileForm'),
            timer = document.getElementById('timer');
        let tick, contactPending = false;
        const clearButton = document.getElementById('clearTool');

        function setContactPending(value) {
            contactPending = value;
            go.disabled = value;
            clearButton.disabled = value;
            f.language.disabled = value;
        }
        const translations = {
            en: ['Unlock result', 'Enter your mobile number to view the complete result'],
            ta: ['முழு முடிவைக் காண', 'முழுமையான முடிவைக் காண மொபைல் எண்ணை உள்ளிடவும்'],
            hi: ['पूरा परिणाम देखें', 'पूरा परिणाम देखने के लिए मोबाइल नंबर दर्ज करें'],
            ml: ['ഫലം കാണുക', 'പൂർണ്ണ ഫലം കാണാൻ മൊബൈൽ നമ്പർ നൽകുക']
        };

        function lock() {
            setContactPending(true);
            if (gate.hidden) trackAddon('addon_result_locked', 'Result locked', 'locked');
            clearInterval(tick);
            r.replaceChildren();
            r.hidden = true;
            timer.hidden = true;
            timer.replaceChildren();
            gate.hidden = false;
            const t = translations[f.language.value] || translations.en;
            document.getElementById('openGate').textContent = t[0];
            document.getElementById('mobileLabel').textContent = t[1];
            document.getElementById('unlockButton').textContent = t[0];
        }
        document.getElementById('openGate').onclick = () => {
            trackAddon('addon_unlock_click', 'Unlock result', 'clicked');
            mf.hidden = false;
            document.getElementById('openGate').hidden = true;
            mf.mobile.focus()
        };
        const recoveryCopy = {
            en: {
                temporary: ['A little more time', 'Our astrology service is temporarily busy or unavailable. Your details are still here. Please try again shortly.', 'Try again'],
                details: ['Check your details', 'Please review the required details and try again.'],
                mobile: ['Check your mobile number', 'Please enter a valid 10-digit Indian mobile number.'],
                limit: ['Please try again later', 'You have reached the current request limit. Please return in a little while.'],
                session: ['Refresh to continue', 'Your session needs to be refreshed.', 'Refresh page'],
                missing: ['Generate your result', 'Please generate your result before unlocking it.']
            },
            ta: {
                temporary: ['சிறிது நேரம் காத்திருக்கவும்', 'ஜோதிட சேவை தற்காலிகமாகக் கிடைக்கவில்லை. உங்கள் விவரங்கள் மாறாமல் உள்ளன. சிறிது நேரம் கழித்து மீண்டும் முயற்சிக்கவும்.', 'மீண்டும் முயற்சிக்கவும்'],
                details: ['விவரங்களைச் சரிபார்க்கவும்', 'தேவையான விவரங்களைச் சரியாக உள்ளிட்டு மீண்டும் முயற்சிக்கவும்.'],
                mobile: ['மொபைல் எண்ணைச் சரிபார்க்கவும்', 'சரியான 10 இலக்க இந்திய மொபைல் எண்ணை உள்ளிடவும்.'],
                limit: ['பின்னர் முயற்சிக்கவும்', 'தற்போதைய பயன்பாட்டு வரம்பை அடைந்துவிட்டீர்கள். சிறிது நேரம் கழித்து முயற்சிக்கவும்.'],
                session: ['பக்கத்தைப் புதுப்பிக்கவும்', 'தொடர பக்கத்தைப் புதுப்பிக்கவும்.', 'புதுப்பிக்கவும்'],
                missing: ['முடிவை உருவாக்கவும்', 'முதலில் உங்கள் முடிவை உருவாக்கவும்.']
            },
            hi: {
                temporary: ['थोड़ा समय दें', 'ज्योतिष सेवा अभी अस्थायी रूप से उपलब्ध नहीं है। आपकी जानकारी सुरक्षित रूप से इसी फ़ॉर्म में है। कुछ देर बाद प्रयास करें।', 'फिर प्रयास करें'],
                details: ['जानकारी जाँचें', 'आवश्यक जानकारी जाँचकर फिर प्रयास करें।'],
                mobile: ['मोबाइल नंबर जाँचें', 'सही 10 अंकों का भारतीय मोबाइल नंबर दर्ज करें।'],
                limit: ['बाद में प्रयास करें', 'अनुरोध सीमा पूरी हो गई है। कुछ देर बाद प्रयास करें।'],
                session: ['पेज रीफ़्रेश करें', 'जारी रखने के लिए पेज रीफ़्रेश करें।', 'रीफ़्रेश करें'],
                missing: ['परिणाम बनाएँ', 'पहले अपना परिणाम बनाएँ।']
            },
            ml: {
                temporary: ['അൽപ്പം സമയം നൽകൂ', 'ജ്യോതിഷ സേവനം താൽക്കാലികമായി ലഭ്യമല്ല. നിങ്ങളുടെ വിവരങ്ങൾ ഫോമിൽ തന്നെയുണ്ട്. കുറച്ച് കഴിഞ്ഞ് വീണ്ടും ശ്രമിക്കുക.', 'വീണ്ടും ശ്രമിക്കുക'],
                details: ['വിവരങ്ങൾ പരിശോധിക്കുക', 'ആവശ്യമായ വിവരങ്ങൾ പരിശോധിച്ച് വീണ്ടും ശ്രമിക്കുക.'],
                mobile: ['മൊബൈൽ നമ്പർ പരിശോധിക്കുക', 'ശരിയായ 10 അക്ക ഇന്ത്യൻ മൊബൈൽ നമ്പർ നൽകുക.'],
                limit: ['പിന്നീട് ശ്രമിക്കുക', 'നിലവിലെ അഭ്യർത്ഥന പരിധി കഴിഞ്ഞു. കുറച്ച് കഴിഞ്ഞ് ശ്രമിക്കുക.'],
                session: ['പേജ് പുതുക്കുക', 'തുടരാൻ പേജ് പുതുക്കുക.', 'പുതുക്കുക'],
                missing: ['ഫലം തയ്യാറാക്കുക', 'ആദ്യം നിങ്ങളുടെ ഫലം തയ്യാറാക്കുക.']
            }
        };

        function recovery(error, target = msg, retry = null) {
            const code = error.code || 'temporary',
                copy = recoveryCopy[f.language.value] || recoveryCopy.en,
                t = copy[code] || copy.temporary;
            target.replaceChildren();
            const card = el('div', null, target);
            card.className = 'at-recovery';
            const mark = el('span', '✧', card);
            mark.className = 'at-recovery-mark';
            mark.setAttribute('aria-hidden', 'true');
            el('h3', t[0], card);
            el('p', t[1], card);
            if (code === 'session' || (code === 'temporary' && retry)) {
                const button = el('button', t[2], card);
                button.type = 'button';
                button.onclick = () => code === 'session' ? location.reload() : retry();
            }
        }
        async function request(body) {
            let j;
            try {
                const res = await fetch(location.href, {
                    method: 'POST',
                    body,
                    cache: 'no-store'
                });
                j = await res.json();
            } catch {
                throw Object.assign(new Error('temporary'), {
                    code: 'temporary'
                });
            }
            if (!j.success) throw Object.assign(new Error('request'), {
                code: j.code || 'temporary'
            });
            return j
        }

        function show(j) {
            clearInterval(tick);
            if (j.locked) {
                lock();
                return
            }
            setContactPending(j.remaining !== null);
            gate.hidden = true;
            r.hidden = false;
            render(j.result);
            if (j.remaining !== null) {
                const end = Date.now() + j.remaining * 1000;
                timer.hidden = false;
                timer.replaceChildren();
                const copy = {
                    en: ['Preview access', 'Enter your mobile number after the preview ends to unlock the result.'],
                    ta: ['முன்னோட்ட நேரம்', 'முன்னோட்டம் முடிந்ததும் மொபைல் எண்ணை உள்ளிட்டு முடிவைக் காணலாம்.'],
                    hi: ['पूर्वावलोकन समय', 'समय समाप्त होने पर मोबाइल नंबर से परिणाम खोलें।'],
                    ml: ['പ്രിവ്യൂ സമയം', 'സമയം കഴിഞ്ഞാൽ മൊബൈൽ നമ്പർ നൽകി ഫലം തുറക്കുക.']
                } [f.language.value] || ['Preview access', 'Enter your mobile number to unlock the result.'];
                const row = el('div', null, timer);
                row.className = 'at-time-row';
                el('strong', copy[0], row);
                const count = el('span', '', row);
                count.className = 'at-time-count';
                const note = el('div', copy[1], timer);
                note.className = 'at-time-note';
                const bar = el('div', null, timer);
                bar.className = 'at-time-track';
                const fill = el('span', null, bar);
                const total = Math.max(1, Number(j.remaining));
                const update = () => {
                    const n = Math.max(0, Math.ceil((end - Date.now()) / 1000));
                    count.textContent = String(Math.floor(n / 60)).padStart(2, '0') + ':' + String(n % 60).padStart(2, '0');
                    fill.style.width = (100 * n / total) + '%';
                    timer.classList.toggle('urgent', n <= 10);
                    if (!n) lock()
                };
                tick = setInterval(update, 250);
                update()
            } else {
                timer.hidden = true;
                timer.replaceChildren()
            }
        }
        f.onsubmit = async e => {
            e.preventDefault();
            if (go.disabled) return;
            go.disabled = true;
            f.language.disabled = true;
            clearInterval(tick);
            r.replaceChildren();
            r.hidden = true;
            gate.hidden = true;
            timer.hidden = true;
            timer.replaceChildren();
            trackAddon('addon_generate_click', 'Generate result', 'clicked');
            msg.textContent = '';
            document.getElementById('addonLoader').hidden = false;
            go.setAttribute('aria-busy', 'true');
            try {
                const b = new FormData(f);
                b.set('language', f.language.value);
                b.set('action', 'generate');
                tbAttachAstronomy(b);
                const j = await request(b);
                trackAddon('addon_generate_success', 'Result generated', 'success');
                show(j);
                msg.textContent = ''
            } catch (e) {
                trackAddon('addon_generate_error', 'Generation failed', 'failed');
                if (e.code === 'contact_required') {
                    await restoreResult();
                } else recovery(e, msg, () => f.requestSubmit())
            } finally {
                setContactPending(contactPending);
                go.removeAttribute('aria-busy');
                document.getElementById('addonLoader').hidden = true;
            }
        };
        mf.onsubmit = async e => {
            e.preventDefault();
            document.getElementById('gateMessage').replaceChildren();
            const b = new FormData(mf);
            b.set('action', 'unlock');
            b.set('csrf', f.csrf.value);
            try {
                trackAddon('addon_mobile_submit', 'Submit mobile', 'clicked');
                const j = await request(b);
                show(j);
                trackAddon('addon_unlock_success', 'Result unlocked', 'success');
                mf.reset()
            } catch (e) {
                recovery(e, document.getElementById('gateMessage'), () => mf.requestSubmit())
            }
        };
        document.getElementById('clearTool').onclick = async () => {
            if (go.disabled) return;
            const b = new FormData();
            b.set('action', 'clear');
            b.set('csrf', f.csrf.value);
            try {
                await request(b);
                clearInterval(tick);
                f.reset();
                root.replaceChildren();
                fields();
                r.replaceChildren();
                r.hidden = true;
                gate.hidden = true;
                timer.hidden = true;
                timer.replaceChildren();
                msg.textContent = '';
                trackAddon('addon_clear_click', 'Clear details', 'cleared')
            } catch (e) {
                if (e.code === 'contact_required') {
                    await restoreResult();
                } else recovery(e, msg, () => document.getElementById('clearTool').click())
            }
        };

        function restoreResult() {
            const b = new FormData();
            b.set('action', 'restore');
            b.set('csrf', f.csrf.value);
            return request(b).then(j => {
                if (j.language || j.preference?.language_code) {
                    const lang = j.language || j.preference.language_code;
                    if ([...f.language.options].some(o => o.value === lang)) f.language.value = lang;
                    fields()
                }
                for (const [k, v] of Object.entries(j.input || {
                        dob: j.preference?.dob || ''
                    })) {
                    const n = f.elements.namedItem('field[' + k + ']');
                    if (n) {
                        n.value = v;
                        n.atSyncDate?.();
                    }
                }
                if (j.result || j.locked) show(j);
                else setContactPending(false);
            }).catch(e => {
                setContactPending(true);
                recovery(e, msg, restoreResult);
            });
        }
        setContactPending(true);
        restoreResult();
    </script>
    <script src="<?= th(rtrim(SITE_URL, '/')) ?>/assets/js/utm-tracking.js"></script>
</body>

</html>