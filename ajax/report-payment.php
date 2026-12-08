<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
$stage = 'bootstrap';
$action = '';
try {
    require_once __DIR__ . '/../config/autoload.php';
    require_once __DIR__ . '/../config/report-payment.php';
    require_once __DIR__ . '/../config/checkout-offers.php';
    $stage = 'request';
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        throw new InvalidArgumentException('POST required');
    }
    $raw = file_get_contents('php://input', false, null, 0, 65537);
    if (strlen($raw) > 65536) throw new InvalidArgumentException('Request too large');
    $x = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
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
    $stage = 'action';
    $summary = static function (array $r): array {
        return ['id' => (int)$r['id'], 'language' => $r['language_code'], 'amount' => (int)$r['amount_paise'], 'amount_paise' => (int)$r['amount_paise'], 'amount_rupees' => number_format((int)$r['amount_paise'] / 100, 2, '.', ''), 'unlocked' => rpUnlocked($r)];
    };
    if ($action === 'lookup') {
        $dob = $x['dob'] ?? '';
        $r = rpValidDob($dob) ? rpByDob($db, $c, $d, $dob) : null;
        if ($r) rpRemember($d, (int)$r['id']);
        echo json_encode(['success' => true, 'id' => $r ? (int)$r['id'] : null, 'language' => $r ? $r['language_code'] : null]);
        exit;
    }
    if ($action === 'restore') {
        $q = $db->prepare('SELECT * FROM customer_astro_reports WHERE id=? AND customer_id=? AND astro_domain_id=? AND owner_hash=?');
        $q->execute([(int)($x['id'] ?? 0), $c['id'], $d['id'], rpOwner($c)]);
        $r = $q->fetch(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'report' => $r ? $summary($r) + ['input' => json_decode($r['input_json'], true, 32, JSON_THROW_ON_ERROR), 'ai_error_status' => (int)($r['ai_error_status'] ?? 0), 'retry_after' => max(0, (int)(!empty($r['ai_retry_after']) ? strtotime($r['ai_retry_after'] . ' UTC') - time() : 0))] : null]);
        exit;
    }
    if ($action === 'create') {
        $json = rpInput($d, $x['input'] ?? null, $x['language'] ?? null);
        $free = (int)$d['is_free'] === 1;
        $amount = $free ? 0 : (int)round((float)$d['actual_price'] * 100);
        if (!$free && $amount < 100) throw new RuntimeException('Invalid configured price');
        $owner = rpOwner($c);
        $lock = hash('sha256', 'report:' . $c['id'] . ':' . $d['id']);
        $l = $db->prepare('SELECT GET_LOCK(?,10)');
        $l->execute([$lock]);
        if ((int)$l->fetchColumn() !== 1) throw new RuntimeException('Report busy');
        try {
            $dob = rpDob($d, json_decode($json, true, 32, JSON_THROW_ON_ERROR));
            $old = rpByDob($db, $c, $d, $dob);
            if ($old) {
                $id = (int)$old['id'];
                $prefLang = $old['language_code'];
                $out = $summary($old) + ['existing' => true];
            } else {
                $prefLang = $x['language'];
                $s = $db->prepare('INSERT INTO customer_astro_reports(customer_id,astro_domain_id,owner_hash,input_json,language_code,amount_paise,subscription_status,payment_status) VALUES(?,?,?,?,?,?,?,?)');
                $s->execute([$c['id'], $d['id'], $owner, $json, $prefLang, $amount, (int)$free, $free ? 'free' : 'pending']);
                $id = (int)$db->lastInsertId();
                $out = ['id' => $id, 'unlocked' => $free, 'amount' => $amount, 'amount_paise' => $amount, 'amount_rupees' => number_format($amount / 100, 2, '.', '')];
            }
            rpRemember($d, $id);
            try {
                rpPrefSave($db, $c, $d, $dob, $prefLang);
            } catch (Throwable $e) {
                error_log('Report preference save failed: ' . get_class($e));
            }
        } finally {
            $l = $db->prepare('SELECT RELEASE_LOCK(?)');
            $l->execute([$lock]);
        }
        echo json_encode(['success' => true] + $out);
        exit;
    }
    if (in_array($action, ['quote', 'order', 'verify'], true)) {
        echo json_encode(['success' => true] + coAction($db, $c, $d, $x, $action), JSON_THROW_ON_ERROR);
        exit;
    }
    throw new InvalidArgumentException('Unsupported payment action. Reload the page.');
} catch (Throwable $e) {
    $safeAction = in_array($action, ['lookup', 'restore', 'create', 'quote', 'order', 'verify'], true) ? $action : 'unknown';
    error_log('Report payment stage=' . $stage . ' action=' . $safeAction . ' exception=' . get_class($e) . ' code=' . $e->getCode() . ' line=' . $e->getLine());
    $validation = $e instanceof InvalidArgumentException || $e instanceof JsonException;
    if (http_response_code() < 400) http_response_code($validation ? 400 : 500);
    $message = $e instanceof InvalidArgumentException ? $e->getMessage() : ($e instanceof JsonException ? 'Invalid JSON request or saved data.' : 'Report service unavailable. Please try again.');
    $local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true) && in_array(parse_url(defined('SITE_URL') ? SITE_URL : '', PHP_URL_HOST), ['localhost', '127.0.0.1', '::1'], true);
    if ($local && !$validation) $message .= ' [Stage: ' . $stage . '; action: ' . $safeAction . '; ' . get_class($e) . '; line: ' . $e->getLine() . ']';
    echo json_encode(['success' => false, 'message' => $message], JSON_INVALID_UTF8_SUBSTITUTE);
}
