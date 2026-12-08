<?php
// Remembers the customer's DOB + report language (per customer, domain and trusted browser)
// and tells the page whether an authorized report already exists for that DOB.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
$stage = 'bootstrap';
$action = '';
try {
    require_once __DIR__ . '/../config/autoload.php';
    require_once __DIR__ . '/../config/report-payment.php';
    $stage = 'request';
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        throw new RuntimeException('POST required');
    }
    $x = json_decode(file_get_contents('php://input', false, null, 0, 8193), true, 16, JSON_THROW_ON_ERROR);
    if (!is_array($x)) throw new InvalidArgumentException('Invalid request body.');
    $action = is_string($x['action'] ?? null) ? $x['action'] : '';
    $stage = 'csrf';
    if (!is_string($x['csrf'] ?? null) || !is_string($_SESSION['astro_customer_csrf'] ?? null) || !hash_equals($_SESSION['astro_customer_csrf'], $x['csrf'])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Security token expired. Reload the page and try again.']);
        exit;
    }
    $stage = 'customer';
    $c = caUser($db);
    if (!$c) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Please log in again.']);
        exit;
    }
    $stage = 'domain';
    $d = customerFindAstroDomain($db, is_string($x['slug'] ?? null) ? $x['slug'] : '');
    if (!$d || (int)($d['status'] ?? 0) !== 1 || ($d['publish_status'] ?? '') !== 'published' || !empty($d['trash_status'])) throw new InvalidArgumentException('Service unavailable.');
    $stage = 'owner';
    rpPrepareOwner($db, $c);
    $languages = json_decode($d['languages'] ?? '[]', true) ?: [];

    // Existing report summary for a DOB (null when none). Errors propagate; they are never "no report".
    $reportFor = static function (string $dob) use ($db, $c, $d): ?array {
        $r = rpByDob($db, $c, $d, $dob);
        if ($r) rpRemember($d, (int)$r['id']);
        return $r ? ['id' => (int)$r['id'], 'language' => (string)$r['language_code'], 'unlocked' => rpUnlocked($r)] : null;
    };

    $stage = 'action';
    if ($action === 'load') {
        $p = rpPrefLoad($db, $c, $d);
        $rep = $p['dob'] ? $reportFor($p['dob']) : null;
        echo json_encode(['success' => true, 'dob' => $p['dob'], 'language' => $rep ? $rep['language'] : $p['language'], 'report_id' => $rep['id'] ?? null, 'unlocked' => $rep['unlocked'] ?? false]);
        exit;
    }
    if ($action === 'dob') {
        $dob = $x['dob'] ?? '';
        if (!rpValidDob($dob)) throw new InvalidArgumentException('Enter a valid date of birth.');
        $rep = $reportFor($dob);
        rpPrefSave($db, $c, $d, $dob, $rep ? $rep['language'] : null);
        $p = rpPrefLoad($db, $c, $d);
        echo json_encode(['success' => true, 'dob' => $dob, 'language' => $rep ? $rep['language'] : $p['language'], 'report_id' => $rep['id'] ?? null, 'unlocked' => $rep['unlocked'] ?? false]);
        exit;
    }
    if ($action === 'save') {
        $dob = $x['dob'] ?? '';
        $lang = $x['language'] ?? '';
        if (!rpValidDob($dob)) throw new InvalidArgumentException('Enter a valid date of birth.');
        if (!is_string($lang) || ($lang !== '' && !in_array($lang, $languages, true))) throw new InvalidArgumentException('Invalid language.');
        $rep = $reportFor($dob);
        rpPrefSave($db, $c, $d, $dob, $rep ? $rep['language'] : $lang);
        echo json_encode(['success' => true, 'dob' => $dob, 'language' => $rep ? $rep['language'] : ($lang ?: null), 'report_id' => $rep['id'] ?? null, 'unlocked' => $rep['unlocked'] ?? false]);
        exit;
    }
    throw new InvalidArgumentException('Invalid action.');
} catch (Throwable $e) {
    $safeAction = in_array($action, ['load', 'dob', 'save'], true) ? $action : 'unknown';
    // Full detail goes to the PHP error log (Apache error.log in XAMPP).
    error_log('Report preferences stage=' . $stage . ' action=' . $safeAction . ' ' . get_class($e) . ': ' . $e->getMessage() . ' @' . basename($e->getFile()) . ':' . $e->getLine());
    $validation = $e instanceof InvalidArgumentException || $e instanceof JsonException;
    if (http_response_code() < 400 || http_response_code() === 500) http_response_code($validation ? ($e instanceof JsonException ? 400 : 422) : 500);
    $message = $e instanceof InvalidArgumentException ? $e->getMessage() : ($e instanceof JsonException ? 'Invalid request.' : 'Preferences unavailable. Please try again.');
    $local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true) && in_array(parse_url(defined('SITE_URL') ? SITE_URL : '', PHP_URL_HOST), ['localhost', '127.0.0.1', '::1'], true);
    if ($local && !$validation) $message .= ' [stage: ' . $stage . '; action: ' . $safeAction . '; ' . get_class($e) . ': ' . $e->getMessage() . ']';
    echo json_encode(['success' => false, 'message' => $message], JSON_INVALID_UTF8_SUBSTITUTE);
}
