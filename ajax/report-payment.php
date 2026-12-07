<?php
require_once __DIR__ . '/../config/autoload.php';
require_once __DIR__ . '/../config/report-payment.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new RuntimeException('POST required');
    $x = json_decode(file_get_contents('php://input', false, null, 0, 65537), true, 32, JSON_THROW_ON_ERROR);
    if (!is_array($x) || !is_string($x['csrf'] ?? null) || !hash_equals($_SESSION['astro_customer_csrf'], $x['csrf'])) throw new RuntimeException('Invalid request');
    $c = caUser($db);
    $d = customerFindAstroDomain($db, is_string($x['slug'] ?? null) ? $x['slug'] : '');
    if (!$c || !$d) throw new RuntimeException('Login required');
    $action = $x['action'] ?? '';
    if ($action === 'create') {
        $json = rpInput($d, $x['input'] ?? null, $x['language'] ?? null);
        $free = (int)$d['is_free'] === 1;
        $amount = $free ? 0 : (int)round((float)$d['actual_price'] * 100);
        if (!$free && $amount < 100) throw new RuntimeException('Invalid configured price');
        if (!$free) rpKeys();
        $s = $db->prepare('INSERT INTO customer_astro_reports(customer_id,astro_domain_id,owner_hash,input_json,language_code,amount_paise,subscription_status,payment_status) VALUES(?,?,?,?,?,?,?,?)');
        $s->execute([$c['id'], $d['id'], rpOwner($c), $json, $x['language'], $amount, (int)$free, $free ? 'free' : 'pending']);
        $id = (int)$db->lastInsertId();
        if ($free) {
            echo json_encode(['success' => true, 'id' => $id, 'unlocked' => true]);
            exit;
        }
        $order = rpApi('orders', ['amount' => $amount, 'currency' => 'INR', 'receipt' => 'AA-' . $id]);
        if (!preg_match('/^order_[A-Za-z0-9]+$/D', $order['id'] ?? '')) throw new RuntimeException('Invalid order');
        $db->prepare('UPDATE customer_astro_reports SET razorpay_order_id=? WHERE id=?')->execute([$order['id'], $id]);
        echo json_encode(['success' => true, 'id' => $id, 'order' => $order['id'], 'amount' => $amount, 'key' => rpKeys()[0]]);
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
        echo json_encode(['success' => true, 'id' => $r['id'], 'unlocked' => true]);
        exit;
    }
    throw new RuntimeException('Unknown action');
} catch (Throwable $e) {
    error_log('Report payment: ' . get_class($e));
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Unable to complete request. Check payment configuration or try again.']);
}
