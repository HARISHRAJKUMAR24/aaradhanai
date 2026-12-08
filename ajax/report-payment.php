<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
$stage = 'bootstrap';
$action = '';
try {
    require_once __DIR__ . '/../config/autoload.php';
    require_once __DIR__ . '/../config/report-payment.php';
    $stage = 'request';
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new RuntimeException('POST required');
    $x = json_decode(file_get_contents('php://input', false, null, 0, 65537), true, 32, JSON_THROW_ON_ERROR);
    if (!is_array($x)) throw new InvalidArgumentException('Invalid request body.');
    $action = is_string($x['action'] ?? null) ? $x['action'] : '';
    $stage = 'csrf';
    if (session_status() !== PHP_SESSION_ACTIVE) throw new RuntimeException('Session unavailable');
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
    if ($action === 'lookup') {
        $dob = $x['dob'] ?? '';
        if (!is_string($dob) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $dob, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1]) || $dob > date('Y-m-d')) {
            echo json_encode(['success' => true, 'id' => null]);
            exit;
        }
        // A database error throws and becomes HTTP 500; it is never reported as "no report".
        $r = rpByDob($db, $c, $d, $dob);
        if ($r) rpRemember($d, (int)$r['id']);
        echo json_encode(['success' => true, 'id' => $r ? (int)$r['id'] : null, 'language' => $r ? $r['language_code'] : null]);
        exit;
    }
    if ($action === 'restore') {
        $q = $db->prepare('SELECT * FROM customer_astro_reports WHERE id=? AND customer_id=? AND astro_domain_id=? AND owner_hash=?');
        $q->execute([(int)($x['id'] ?? 0), $c['id'], $d['id'], rpOwner($c)]);
        $r = $q->fetch(PDO::FETCH_ASSOC);
        if (!$r) {
            echo json_encode(['success' => true, 'report' => null]);
            exit;
        }
        echo json_encode(['success' => true, 'report' => ['id' => (int)$r['id'], 'input' => json_decode($r['input_json'], true, 32, JSON_THROW_ON_ERROR), 'language' => $r['language_code'], 'ai_error_status' => (int)($r['ai_error_status'] ?? 0), 'retry_after' => max(0, (int)(!empty($r['ai_retry_after']) ? strtotime($r['ai_retry_after'] . ' UTC') - time() : 0)), 'amount' => (int)$r['amount_paise'], 'amount_paise' => (int)$r['amount_paise'], 'amount_rupees' => number_format((int)$r['amount_paise'] / 100, 2, '.', ''), 'unlocked' => (int)$r['subscription_status'] === 1 && in_array($r['payment_status'], ['paid', 'free'], true)]]);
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
            // The lookup and the INSERT both happen while holding the per-owner lock,
            // so two concurrent requests cannot create two reports for the same DOB.
            if ($old = rpByDob($db, $c, $d, $dob)) {
                rpRemember($d, (int)$old['id']);
                $prefLang = $old['language_code'];
                echo json_encode(['success' => true, 'existing' => true, 'id' => (int)$old['id'], 'language' => $old['language_code'], 'amount' => (int)$old['amount_paise'], 'amount_paise' => (int)$old['amount_paise'], 'amount_rupees' => number_format((int)$old['amount_paise'] / 100, 2, '.', ''), 'unlocked' => (int)$old['subscription_status'] === 1 && in_array($old['payment_status'], ['paid', 'free'], true)]);
            } else {
                $prefLang = $x['language'];
                $s = $db->prepare('INSERT INTO customer_astro_reports(customer_id,astro_domain_id,owner_hash,input_json,language_code,amount_paise,subscription_status,payment_status) VALUES(?,?,?,?,?,?,?,?)');
                $s->execute([$c['id'], $d['id'], $owner, $json, $x['language'], $amount, (int)$free, $free ? 'free' : 'pending']);
                $id = (int)$db->lastInsertId();
                rpRemember($d, $id);
                echo json_encode(['success' => true, 'id' => $id, 'unlocked' => $free, 'amount' => $amount, 'amount_paise' => $amount, 'amount_rupees' => number_format($amount / 100, 2, '.', '')]);
            }
            // Remember DOB + language for this browser (best effort; the report is already safe).
            try {
                rpPrefSave($db, $c, $d, $dob, $prefLang);
            } catch (Throwable $prefError) {
                error_log('Report preference save failed: ' . get_class($prefError) . ' ' . $prefError->getMessage());
            }
        } finally {
            $l = $db->prepare('SELECT RELEASE_LOCK(?)');
            $l->execute([$lock]);
        }
        exit;
    }
    if ($action === 'order') {
        $r = rpFind($db, $c, (int)($x['id'] ?? 0), (int)$d['id']);
        if ($r['payment_status'] !== 'pending') throw new RuntimeException('Already unlocked');
        $order = $r['razorpay_order_id'];
        if (!$order) {
            $v = rpApi('orders', ['amount' => (int)$r['amount_paise'], 'currency' => 'INR', 'receipt' => 'AA-' . $r['id']]);
            $order = $v['id'] ?? '';
            if (!preg_match('/^order_[A-Za-z0-9]+$/D', $order)) throw new RuntimeException('Invalid order');
            $db->prepare('UPDATE customer_astro_reports SET razorpay_order_id=? WHERE id=?')->execute([$order, $r['id']]);
        }
        echo json_encode(['success' => true, 'id' => $r['id'], 'order' => $order, 'amount' => (int)$r['amount_paise'], 'amount_paise' => (int)$r['amount_paise'], 'amount_rupees' => number_format((int)$r['amount_paise'] / 100, 2, '.', ''), 'key' => rpKeys()[0]]);
        exit;
    }
    if ($action === 'verify') {
        $r = rpFind($db, $c, (int)($x['id'] ?? 0), (int)$d['id']);
        $p = $x['razorpay_payment_id'] ?? '';
        $sig = $x['razorpay_signature'] ?? '';
        $o = $r['razorpay_order_id'];
        if (!$o || !is_string($p) || !preg_match('/^pay_[A-Za-z0-9]+$/D', $p) || !is_string($sig) || ($x['razorpay_order_id'] ?? '') !== $o || !hash_equals(hash_hmac('sha256', $o . '|' . $p, rpKeys()[1]), $sig)) throw new RuntimeException('Invalid payment signature');
        $v = rpApi('payments/' . $p);
        if (($v['id'] ?? '') !== $p || ($v['order_id'] ?? '') !== $o || ($v['status'] ?? '') !== 'captured' || (int)($v['amount'] ?? 0) !== (int)$r['amount_paise'] || ($v['currency'] ?? '') !== 'INR' || (int)($v['amount_refunded'] ?? 0) !== 0) throw new RuntimeException('Payment not captured');
        $s = $db->prepare("UPDATE customer_astro_reports SET subscription_status=1,payment_status='paid',razorpay_payment_id=?,paid_at=COALESCE(paid_at,UTC_TIMESTAMP()) WHERE id=? AND (razorpay_payment_id IS NULL OR razorpay_payment_id=?)");
        $s->execute([$p, $r['id'], $p]);
        $r = rpFind($db, $c, (int)$r['id'], (int)$d['id']);
        if ($r['razorpay_payment_id'] !== $p) throw new RuntimeException('Payment mismatch');
        rpRemember($d, (int)$r['id']);
        echo json_encode(['success' => true, 'id' => $r['id'], 'unlocked' => true]);
        exit;
    }
    throw new RuntimeException('Unknown action');
} catch (Throwable $e) {
    $safeAction = in_array($action, ['lookup', 'restore', 'create', 'order', 'verify'], true) ? $action : 'unknown';
    error_log('Report payment stage=' . $stage . ' action=' . $safeAction . ' exception=' . get_class($e) . ' code=' . $e->getCode() . ' line=' . $e->getLine());
    $validation = $e instanceof InvalidArgumentException || $e instanceof JsonException;
    http_response_code($validation ? 400 : 500);
    $message = $e instanceof InvalidArgumentException ? $e->getMessage() : ($e instanceof JsonException ? 'Invalid JSON request or saved data.' : 'Report service unavailable. Please try again.');
    $local = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true) && in_array(parse_url(defined('SITE_URL') ? SITE_URL : '', PHP_URL_HOST), ['localhost', '127.0.0.1', '::1'], true);
    if ($local && !$validation) $message .= ' [Stage: ' . $stage . '; action: ' . $safeAction . '; ' . get_class($e) . '; line: ' . $e->getLine() . ']';
    echo json_encode(['success' => false, 'message' => $message], JSON_INVALID_UTF8_SUBSTITUTE);
}
