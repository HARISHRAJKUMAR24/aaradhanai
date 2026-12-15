<?php

declare(strict_types=1);

// ==========================================
// CUSTOMER CONFIGURATION
// ==========================================

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/report-time.php';

// ==========================================
// SECURITY HEADERS
// ==========================================

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

// ==========================================
// SECURE CUSTOMER SESSION
// ==========================================

if (session_status() !== PHP_SESSION_ACTIVE) {

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');

    session_name(SESSION_NAME);

    $cookiePath = rtrim(
        parse_url(SITE_URL, PHP_URL_PATH) ?: '/',
        '/'
    ) . '/';

    session_set_cookie_params([

        'lifetime' => 0,

        'path' => $cookiePath,

        // Host-only cookie.
        // Do not share with admin subdomain.

        'domain' => '',

        'httponly' => true,

        'samesite' => 'Strict',

        'secure' => parse_url(
            SITE_URL,
            PHP_URL_SCHEME
        ) === 'https'

    ]);

    if (!session_start()) {

        error_log('Customer session start failed.');

        http_response_code(500);

        exit('Session unavailable.');
    }
}

// ==========================================
// VERIFY CUSTOMER SESSION
// ==========================================

if (session_name() !== SESSION_NAME) {

    error_log('Invalid customer session configuration.');

    http_response_code(500);

    exit('Session configuration unavailable.');
}

// ==========================================
// CUSTOMER SESSION EXPIRATION
// ==========================================

$now = time();

// Idle timeout: 8 hours.
// Absolute timeout: 24 hours.

$idleTimeout = 28800;
$absoluteTimeout = 86400;

if (
    !isset($_SESSION['astro_created']) ||
    $now - ($_SESSION['astro_last'] ?? 0) > $idleTimeout ||
    $now - $_SESSION['astro_created'] > $absoluteTimeout
) {

    $_SESSION = [];

    if (!session_regenerate_id(true)) {

        error_log('Customer session regeneration failed.');

        http_response_code(500);

        exit('Session unavailable.');
    }

    $_SESSION['astro_created'] = $now;

    $_SESSION['astro_customer_csrf'] =
        bin2hex(random_bytes(32));
}

$_SESSION['astro_last'] = $now;

$_SESSION['astro_customer_csrf'] ??=
    bin2hex(random_bytes(32));

// ==========================================
// FIND PUBLISHED ASTRO DOMAIN
// ==========================================

function customerFindAstroDomain(
    PDO $db,
    string $slug
): ?array {
    $slug = trim($slug);

    if (!preg_match(
        '/^[a-z0-9][a-z0-9-]{0,149}$/D',
        $slug
    )) {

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

// ==========================================
// ASTRO API ENCRYPTION KEY
// ==========================================

function getAstroEncryptionKey(): string
{
    if (!defined('ASTRO_ENCRYPTION_KEY')) {

        throw new RuntimeException(
            'ASTRO_ENCRYPTION_KEY is not configured.'
        );
    }

    if (!function_exists(
        'sodium_crypto_secretbox_open'
    )) {

        throw new RuntimeException(
            'PHP Sodium extension is required.'
        );
    }

    $key = base64_decode(
        ASTRO_ENCRYPTION_KEY,
        true
    );

    if (
        $key === false ||
        strlen($key) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES
    ) {

        throw new RuntimeException(
            'Configure a valid ASTRO_ENCRYPTION_KEY.'
        );
    }

    return $key;
}

// ==========================================
// DECRYPT ASTRO API KEY
// ==========================================

function decryptAstroApiKey(
    string $encrypted
): string {
    $key = getAstroEncryptionKey();

    $raw = base64_decode(
        $encrypted,
        true
    );

    $nonceLength =
        SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;

    $minimumLength =
        $nonceLength +
        SODIUM_CRYPTO_SECRETBOX_MACBYTES;

    if (
        $raw === false ||
        strlen($raw) < $minimumLength
    ) {

        throw new RuntimeException(
            'Invalid or missing encrypted API key.'
        );
    }

    $nonce = substr(
        $raw,
        0,
        $nonceLength
    );

    $ciphertext = substr(
        $raw,
        $nonceLength
    );

    $plain = sodium_crypto_secretbox_open(
        $ciphertext,
        $nonce,
        $key
    );

    if (
        $plain === false ||
        trim($plain) === ''
    ) {

        throw new RuntimeException(
            'Cannot decrypt API key. Save your API key again.'
        );
    }

    return $plain;
}

// ==========================================
// HTML OUTPUT PROTECTION
// ==========================================

function h(string $s): string
{
    return htmlspecialchars(
        $s,
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

// ==========================================
// GET WEBSITE SETTINGS
// ==========================================

function getSiteSetting(
    string $key,
    $default = ''
) {
    global $db;

    static $settings = null;

    if ($settings === null) {

        try {

            $settings = $db->query("
                SELECT *
                FROM admin_settings
                WHERE id = 1
                LIMIT 1
            ")->fetch(PDO::FETCH_ASSOC) ?: [];
        } catch (PDOException $e) {

            error_log(
                'Customer site settings unavailable.'
            );

            $settings = [];
        }
    }

    return ($settings[$key] ?? '') !== ''
        ? ($settings[$key] ?? $default)
        : $default;
}

// ==========================================
// GET WEBSITE IMAGE URL
// ==========================================

function getSiteImageUrl(
    string $column,
    string $fallback = ''
): string {
    $path = trim(
        (string) getSiteSetting($column, '')
    );

    if ($path === '') {

        return $fallback;
    }

    // Already stored as an absolute image URL.

    if (preg_match('~^https?://~i', $path)) {

        return $path;
    }

    // Reject unsupported URL schemes.

    if (
        preg_match(
            '~^[a-z][a-z0-9+.-]*:~i',
            $path
        ) ||
        strpos($path, '//') === 0
    ) {

        return $fallback;
    }

    // Images uploaded through the admin panel.
    // https://admin.aaradhanai.in/uploads/...

    return rtrim(ADMIN_SITE_URL, '/')
        . '/'
        . ltrim($path, '/');
}

// ==========================================
// CUSTOMER WEBSITE LOGO
// ==========================================

function customerLogo(): string
{
    $columns = [

        'site_logo',
        'logo',
        'logo_image',
        'website_logo'

    ];

    foreach ($columns as $key) {

        $url = getSiteImageUrl($key);

        if ($url !== '') {

            return $url;
        }
    }

    // Customer website fallback logo.

    return rtrim(SITE_URL, '/')
        . '/assets/images/logo.webp';
}

// ==========================================
// CUSTOMER WEBSITE FAVICON
// ==========================================

function customerFavicon(): string
{
    $columns = [

        'site_favicon',
        'favicon',
        'favicon_image',
        'site_icon'

    ];

    foreach ($columns as $key) {

        $url = getSiteImageUrl($key);

        if ($url !== '') {

            return $url;
        }
    }

    return customerLogo();
}
