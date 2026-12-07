<?php
require_once __DIR__ . '/customer-auth.php';
function rpOwner(array $c): string
{
    // Unverified mobile profiles must never share report access across browsers.
    return hash('sha256', $c['auth_level'] === 'google' ? 'google:' . $c['id'] : 'guest:' . ($_COOKIE['aa_customer_login'] ?? ''));
}
function rpFind(PDO $db, array $c, int $id, int $domain): array
{
    $s = $db->prepare('SELECT * FROM customer_astro_reports WHERE id=? AND customer_id=? AND astro_domain_id=? AND owner_hash=?');
    $s->execute([$id, $c['id'], $domain, rpOwner($c)]);
    $r = $s->fetch(PDO::FETCH_ASSOC);
    if (!$r) throw new RuntimeException('Report unavailable');
    return $r;
}
function rpKeys(): array
{
    $id = (string)getSiteSetting('razorpay_key_id', '');
    $secret = (string)getSiteSetting('razorpay_key_secret', '');
    if (!str_starts_with($id, 'rzp_test_') || !$secret) throw new RuntimeException('Configure Razorpay test keys');
    return [$id, $secret];
}
function rpApi(string $path, ?array $data = null): array
{
    [$id, $secret] = rpKeys();
    $ch = curl_init('https://api.razorpay.com/v1/' . $path);
    curl_setopt_array($ch, [CURLOPT_USERPWD => $id . ':' . $secret, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_FOLLOWLOCATION => false, CURLOPT_HTTPHEADER => ['Content-Type: application/json']]);
    if ($data !== null) curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($data, JSON_THROW_ON_ERROR)]);
    $raw = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $v = json_decode((string)$raw, true);
    if ($code < 200 || $code >= 300 || !is_array($v)) throw new RuntimeException('Payment service unavailable');
    return $v;
}
function rpInput(array $d, $input, $lang): string
{
    if (!is_array($input) || !is_string($lang) || !in_array($lang, json_decode($d['languages'], true) ?? [], true)) throw new RuntimeException('Invalid report details');
    $allowed = ['birth_coordinates', 'birth_time_mode'];
    foreach (json_decode($d['form_config'], true) ?? [] as $f) {
        if (!is_array($f) || !is_string($f['key'] ?? null)) continue;
        $k = $f['key'];
        $allowed[] = $k;
        if (!empty($f['disabled']) || in_array($f['type'] ?? '', ['password', 'file', 'image', 'heading', 'description', 'divider', 'button'], true)) {
            array_pop($allowed);
            continue;
        }
        if (!empty($f['required']) && empty($f['disabled']) && (!isset($input[$k]) || $input[$k] === '' || $input[$k] === [])) throw new RuntimeException('Required field missing');
    }
    $input = array_intersect_key($input, array_flip($allowed));
    $json = json_encode($input, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    if (strlen($json) > 24000) throw new RuntimeException('Details too large');
    return $json;
}
