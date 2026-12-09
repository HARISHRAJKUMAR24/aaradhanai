<?php
// Called only after existing authentication, CSRF and domain checks.
function coOffers(PDO $db, array $r): array
{
    $q = $db->prepare("SELECT astro_domain_id FROM customer_astro_reports WHERE customer_id=? AND payment_status='paid' AND subscription_status=1");
    $q->execute([$r['customer_id']]);
    $history = $q->fetchAll(PDO::FETCH_COLUMN);
    $history = array_map('intval', $history);
    $base = (int)($r['base_amount_paise'] ?? $r['amount_paise']);
    $out = [];
    $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata'));
    $q = $db->prepare("SELECT * FROM discounts WHERE status=1 AND valid_from<=? AND valid_to>=? ORDER BY id");
    $q->execute([$now->format('Y-m-d H:i:s'), $now->format('Y-m-d H:i:s')]);
    foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $v) {
        if ($v['scope_type'] === 'domain' && (int)$v['astro_domain_id'] !== (int)$r['astro_domain_id']) continue;
        if ($base < round((float)$v['min_order_amount'] * 100)) continue;
        if ($v['customer_type'] === 'loyalty' && (count($history) < (int)$v['loyalty_min_orders'] || ($v['loyalty_max_orders'] !== null && count($history) > (int)$v['loyalty_max_orders']))) continue;
        if ($v['customer_type'] === 'domain_bundle') {
            $b = json_decode($v['domain_offers_json'] ?? '', true) ?: [];
            if (!in_array((int)$r['astro_domain_id'], array_map('intval', $b['to_domain_ids'] ?? []), true) || !array_intersect($history, array_map('intval', $b['from_domain_ids'] ?? []))) continue;
        }
        $s = $db->prepare("SELECT COUNT(*) FROM customer_astro_reports WHERE coupon_id=? AND payment_status='pending'");
        $s->execute([$v['id']]);
        if ((int)$v['usage_limit'] > 0 && (int)$v['used_count'] + (int)$s->fetchColumn() >= (int)$v['usage_limit']) continue;
        $discount = (int)round($v['discount_type'] === 'percentage' ? $base * (float)$v['discount_value'] / 100 : (float)$v['discount_value'] * 100);
        $discount = max(0, min($base - 100, $discount));
        if (!$discount) continue;
        $out[] = ['id' => (int)$v['id'], 'code' => $v['coupon_code'], 'name' => $v['coupon_name'], 'discount' => $discount, 'auto' => $v['customer_type'] === 'loyalty'];
    }
    return $out;
}
function coSummary(array $r, ?array $offer = null): array
{
    if (!empty($r['razorpay_order_id'])) return ['base' => (int)($r['base_amount_paise'] ?? $r['amount_paise']), 'discount' => (int)$r['discount_amount_paise'], 'tax' => (int)$r['tax_amount_paise'], 'rate' => (float)$r['tax_rate'], 'type' => $r['tax_type'], 'total' => (int)$r['amount_paise'], 'code' => $r['coupon_code']];
    $base = (int)($r['base_amount_paise'] ?? $r['amount_paise']);
    $discount = $offer['discount'] ?? 0;
    $net = $base - $discount;
    $taxOn = (int)getSiteSetting('tax_status', 0) === 1;
    $rate = $taxOn ? (float)getSiteSetting('tax_rate', 0) : 0;
    if ($rate < 0 || $rate > 100) throw new RuntimeException('Invalid tax rate');
    // Tax type is meaningful only when tax is enabled. When disabled it is NULL (not "exclusive").
    $type = $taxOn ? (getSiteSetting('tax_type', 'exclusive') === 'inclusive' ? 'inclusive' : 'exclusive') : null;
    $tax = $taxOn ? (int)round($type === 'inclusive' ? $net * $rate / (100 + $rate) : $net * $rate / 100) : 0;
    return ['base' => $base, 'discount' => $discount, 'tax' => $tax, 'rate' => $rate, 'type' => $type, 'total' => $net + ($type === 'exclusive' ? $tax : 0), 'code' => $offer['code'] ?? null];
}
// Current Indian time in MySQL DATETIME format (independent of the MySQL server timezone).
function coNowIst(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d H:i:s');
}
function coAction(PDO $db, array $c, array $d, array $x, string $action): array
{
    $id = (int)($x['id'] ?? 0);
    $r = rpFind($db, $c, $id, (int)$d['id']);
    if ($action === 'quote') {
        $offers = empty($r['razorpay_order_id']) && !rpUnlocked($r) ? coOffers($db, $r) : [];
        foreach ($offers as &$o) $o['summary'] = coSummary($r, $o);
        unset($o);
        return ['offers' => $offers, 'summary' => coSummary($r), 'locked' => !empty($r['razorpay_order_id']), 'unlocked' => rpUnlocked($r)];
    }
    // Serialize checkout reservations and successful redemptions across customers.
    if ((int)$db->query("SELECT GET_LOCK('aa_checkout_v1',10)")->fetchColumn() !== 1) throw new RuntimeException('Checkout busy');
    try {
        $r = rpFind($db, $c, $id, (int)$d['id']);
        if ($action === 'order') {
            if (rpUnlocked($r)) return ['id' => $id, 'unlocked' => true];
            if (empty($r['razorpay_order_id'])) {
                $offer = null;
                $selected = (int)($x['coupon_id'] ?? 0);
                foreach (coOffers($db, $r) as $o) if ($o['id'] === $selected) $offer = $o;
                if ($selected && !$offer) throw new InvalidArgumentException('Offer no longer available. Please reopen checkout.');
                $s = coSummary($r, $offer);
                if ((int)($x['expected_total'] ?? -1) !== $s['total']) throw new InvalidArgumentException('Price changed. Please reopen checkout.');
                if ($s['total'] < 100 || $s['total'] > 4294967295) throw new InvalidArgumentException('Invalid payment amount.');
                $v = rpApi('orders', ['amount' => $s['total'], 'currency' => 'INR', 'receipt' => 'AA-' . $id]);
                $order = $v['id'] ?? '';
                if (!preg_match('/^order_[A-Za-z0-9]+$/D', $order)) throw new RuntimeException('Invalid order');
                $db->prepare('UPDATE customer_astro_reports SET razorpay_order_id=?,base_amount_paise=?,discount_amount_paise=?,tax_amount_paise=?,tax_rate=?,tax_type=?,coupon_id=?,coupon_code=?,amount_paise=? WHERE id=?')->execute([$order, $s['base'], $s['discount'], $s['tax'], $s['rate'], $s['type'], $offer['id'] ?? null, $s['code'], $s['total'], $id]);
                $r = rpFind($db, $c, $id, (int)$d['id']);
            }
            return ['id' => $id, 'order' => $r['razorpay_order_id'], 'amount' => (int)$r['amount_paise'], 'amount_paise' => (int)$r['amount_paise'], 'key' => rpKeys()[0]];
        }
        $p = $x['razorpay_payment_id'] ?? '';
        $sig = $x['razorpay_signature'] ?? '';
        $o = $r['razorpay_order_id'];
        if (!$o || !is_string($p) || !preg_match('/^pay_[A-Za-z0-9]+$/D', $p) || !is_string($sig) || ($x['razorpay_order_id'] ?? '') !== $o || !hash_equals(hash_hmac('sha256', $o . '|' . $p, rpKeys()[1]), $sig)) throw new RuntimeException('Invalid payment signature');
        $v = rpApi('payments/' . $p);
        if (($v['id'] ?? '') !== $p || ($v['order_id'] ?? '') !== $o || ($v['status'] ?? '') !== 'captured' || (int)($v['amount'] ?? 0) !== (int)$r['amount_paise'] || ($v['currency'] ?? '') !== 'INR' || (int)($v['amount_refunded'] ?? 0) !== 0) throw new RuntimeException('Payment not captured');
        $db->beginTransaction();
        try {
            if ($r['payment_status'] === 'paid' && $r['razorpay_payment_id'] !== $p) throw new RuntimeException('Payment mismatch');
            if ($r['payment_status'] === 'pending') {
                if ($r['coupon_id'] && !$r['coupon_used']) {
                    $q = $db->prepare('UPDATE discounts SET used_count=used_count+1 WHERE id=?');
                    $q->execute([$r['coupon_id']]);
                }
                $nowIst = coNowIst();
                $db->prepare("UPDATE customer_astro_reports SET subscription_status=1,payment_status='paid',razorpay_payment_id=?,paid_at=COALESCE(paid_at,?),coupon_used=IF(coupon_id IS NULL,0,1),coupon_used_at=IF(coupon_id IS NULL,NULL,?) WHERE id=?")->execute([$p, $nowIst, $nowIst, $id]);
            }
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
        rpRemember($d, $id);
        return ['id' => $id, 'unlocked' => true];
    } finally {
        $db->query("SELECT RELEASE_LOCK('aa_checkout_v1')");
    }
}
