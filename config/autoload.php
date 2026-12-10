<?php

require_once __DIR__ . '/report-time.php';
// Local test only. Do not remove this guard for public deployment.
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(403);
    exit('Local testing only.');
}
require_once __DIR__ . '/config.php';
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    session_name(SESSION_NAME);
    $cookiePath = rtrim(parse_url(SITE_URL, PHP_URL_PATH) ?: '/', '/') . '/';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $cookiePath,
        'httponly' => true,
        'samesite' => 'Strict',
        'secure' => parse_url(SITE_URL, PHP_URL_SCHEME) === 'https'
    ]);
    session_start();
}
$now = time();
if (!isset($_SESSION['astro_created']) || $now - ($_SESSION['astro_last'] ?? 0) > 1800 || $now - $_SESSION['astro_created'] > 7200) {
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['astro_created'] = $now;
    $_SESSION['astro_customer_csrf'] = bin2hex(random_bytes(32));
}
$_SESSION['astro_last'] = $now;
$_SESSION['astro_customer_csrf'] ??= bin2hex(random_bytes(32));
function customerFindAstroDomain(PDO $db, string $slug): ?array
{
    $slug = trim($slug);

    if (!preg_match('/^[a-z0-9][a-z0-9-]{0,149}$/D', $slug)) {
        return null;
    }

    $stmt = $db->prepare("
        SELECT *
        FROM astro_domains
        WHERE slug = :slug
          AND status = 1
          AND publish_status = 'published'
        LIMIT 1
    ");

    $stmt->execute([
        'slug' => $slug
    ]);

    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}
function getAstroEncryptionKey(): string
{
    $key = base64_decode(ASTRO_ENCRYPTION_KEY, true);
    if ($key === false || strlen($key) !== 32) throw new RuntimeException('Configure a valid ASTRO_ENCRYPTION_KEY.');
    if (!function_exists('sodium_crypto_secretbox_open')) throw new RuntimeException('PHP Sodium extension is required.');
    return $key;
}
function decryptAstroApiKey(string $encrypted): string
{
    $key = getAstroEncryptionKey();
    $raw = base64_decode($encrypted, true);
    if ($raw === false || strlen($raw) < 40) throw new RuntimeException('Invalid or missing encrypted API key.');
    $n = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
    $plain = sodium_crypto_secretbox_open(substr($raw, $n), substr($raw, 0, $n), $key);
    if ($plain === false || trim($plain) === '') throw new RuntimeException('Cannot decrypt API key. Save your API key again.');
    return $plain;
}
function h(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}
function getSiteSetting(string $key, $default = '')
{
    global $db;
    static $settings = null;
    if ($settings === null) {
        try {
            $settings = $db->query('SELECT * FROM admin_settings WHERE id = 1 LIMIT 1')->fetch(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {
            error_log('Site settings unavailable');
            $settings = [];
        }
    }
    return ($settings[$key] ?? '') !== '' ? ($settings[$key] ?? $default) : $default;
}
function getSiteImageUrl(string $column, string $fallback = ''): string
{
    $path = trim((string)getSiteSetting($column, ''));
    if ($path === '') return $fallback;
    if (preg_match('~^https?://~i', $path)) return $path;
    return rtrim(ADMIN_URL, '/') . '/' . ltrim($path, '/');
}
function customerLogo(): string
{
    foreach (['site_logo', 'logo', 'logo_image', 'website_logo'] as $key) {
        if ($url = getSiteImageUrl($key)) return $url;
    }
    return SITE_URL . '/assets/images/logo.webp';
}
function customerFavicon(): string
{
    foreach (['site_favicon', 'favicon', 'favicon_image', 'site_icon'] as $key) {
        if ($url = getSiteImageUrl($key)) return $url;
    }
    return customerLogo();
}


