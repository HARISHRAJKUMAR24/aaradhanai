<?php
// Add your public OAuth client ID here.
const CUSTOMER_GOOGLE_CLIENT_ID = '977608684824-tt3cndg902o6t67b4iqppo287cei6qom.apps.googleusercontent.com';
function caCookie(string $value, int $expiry): void
{
    setcookie('aa_customer_login', $value, ['expires' => $expiry, 'path' => rtrim(parse_url(SITE_URL, PHP_URL_PATH) ?: '/', '/') . '/', 'secure' => parse_url(SITE_URL, PHP_URL_SCHEME) === 'https', 'httponly' => true, 'samesite' => 'Lax']);
}
function caUser(PDO $db): ?array
{
    $token = $_COOKIE['aa_customer_login'] ?? '';
    if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/D', $token)) return null;
    $s = $db->prepare('SELECT c.id,c.name, CASE WHEN c.google_sub IS NULL THEN \'guest\' ELSE \'google\' END AS auth_level FROM customers c JOIN customer_login_tokens t ON t.customer_id=c.id WHERE t.token_hash=? AND t.expires_at>UTC_TIMESTAMP() AND c.status=1');
    $s->execute([hash('sha256', $token)]);
    return $s->fetch(PDO::FETCH_ASSOC) ?: null;
}
function caLogin(
    PDO $db,
    int $id,
    bool $googleVerified = false
): void {
    $check = $db->prepare(
        'SELECT status, google_sub
         FROM customers
         WHERE id = ?'
    );

    $check->execute([$id]);
    $profile = $check->fetch(PDO::FETCH_ASSOC);

    if (
        !$profile ||
        (int)$profile['status'] !== 1 ||
        (($profile['google_sub'] !== null) !== $googleVerified)
    ) {
        throw new RuntimeException('Account unavailable');
    }

    // Preserve existing authorized report access
    // before replacing the old login token.
    $previousCustomer = caUser($db);

    if (
        $previousCustomer &&
        $previousCustomer['auth_level'] === 'guest'
    ) {
        require_once __DIR__ . '/report-payment.php';

        rpPrepareOwner($db, $previousCustomer);
    }

    $update = $db->prepare(
        'UPDATE customers
         SET last_login = CURRENT_TIMESTAMP
         WHERE id = ?'
    );

    $update->execute([$id]);

    $oldToken = $_COOKIE['aa_customer_login'] ?? '';

    if (
        is_string($oldToken) &&
        preg_match('/^[a-f0-9]{64}$/D', $oldToken)
    ) {
        $old = $db->prepare(
            'DELETE FROM customer_login_tokens
             WHERE token_hash = ?'
        );

        $old->execute([
            hash('sha256', $oldToken)
        ]);
    }

    // Create new customer login token.
    $token = bin2hex(random_bytes(32));

    $s = $db->prepare(
        'INSERT INTO customer_login_tokens
         (token_hash, customer_id, expires_at)
         VALUES (
             ?,
             ?,
             DATE_ADD(
                 UTC_TIMESTAMP(),
                 INTERVAL 30 DAY
             )
         )'
    );

    $s->execute([
        hash('sha256', $token),
        $id
    ]);

    session_regenerate_id(true);

    // One-shot flag: the next plan page asks for the date of birth
    // in a popup (the saved DOB, if any, is pre-filled). It is consumed
    // by plan.php so a page refresh never reopens the popup.
    $_SESSION['aa_login_dob_prompt'] = 1;

    caCookie($token, time() + 2592000);

    $_COOKIE['aa_customer_login'] = $token;

    // Initialize or reuse the trusted report device.
    if (!$googleVerified) {
        require_once __DIR__ . '/report-payment.php';

        rpPrepareOwner($db, [
            'id' => $id,
            'auth_level' => 'guest'
        ]);
    }
}
function caGoogle(string $jwt): array
{
    // Google's tokeninfo endpoint is suitable for local development; use Google's PHP client library in production.
    if (empty($_SESSION['ca_nonce']) || $jwt === '' || strlen($jwt) > 12000) throw new RuntimeException('Invalid credential');
    $ch = curl_init('https://oauth2.googleapis.com/tokeninfo?id_token=' . rawurlencode($jwt));
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_FOLLOWLOCATION => false]);
    $raw = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $v = json_decode((string)$raw, true);
    if ($code !== 200 || !is_array($v) || ($v['aud'] ?? '') !== CUSTOMER_GOOGLE_CLIENT_ID || !in_array($v['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true) || (int)($v['exp'] ?? 0) <= time() || !in_array($v['email_verified'] ?? false, [true, 'true'], true) || empty($v['sub']) || !hash_equals($_SESSION['ca_nonce'] ?? '', (string)($v['nonce'] ?? ''))) throw new RuntimeException('Invalid Google credential');
    return $v;
}
