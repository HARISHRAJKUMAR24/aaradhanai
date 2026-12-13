<?php

declare(strict_types=1);

ini_set('display_errors', '0');
ini_set('log_errors', '1');

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');

// ==========================================
// TEMPORARY ACCESS - NO LOGIN POPUP
// ==========================================

$access = $_GET['access'] ?? '';

if (
    !is_string($access) ||
    !hash_equals(
        'aa-test-8f42c91d76b3e50a',
        $access
    )
) {
    http_response_code(404);
    exit('Not Found');
}

// ==========================================
// START DIAGNOSTIC
// ==========================================

$stage = 'Configuration';

try {

    require_once __DIR__ . '/../config/autoload.php';
    require_once __DIR__ . '/../config/ai.php';

    header('Content-Type: text/plain; charset=utf-8');

    echo "AARADHANAI AI CONNECTION TEST\n";
    echo "================================\n\n";

    echo "PHP Version: " . PHP_VERSION . "\n";
    echo "Configuration: OK\n";
    echo "Database: OK\n\n";

    // ======================================
    // CHECK PHP EXTENSIONS
    // ======================================

    foreach (
        ['curl', 'sodium', 'openssl', 'pdo_mysql', 'mbstring']
        as $ext
    ) {

        echo $ext . ': '
            . (extension_loaded($ext) ? 'OK' : 'MISSING')
            . "\n";
    }

    // ======================================
    // CHECK ASTRO DOMAIN
    // ======================================

    $stage = 'Domain lookup';

    $domain = customerFindAstroDomain(
        $db,
        'elarai-sani-prediction'
    );

    if (!$domain) {
        throw new RuntimeException(
            'Domain not found.'
        );
    }

    echo "\nAstro Domain: OK\n";

    // ======================================
    // CHECK ENCRYPTION CONFIGURATION
    // ======================================

    $stage = 'Encryption configuration';

    $encryptionKey = getAstroEncryptionKey();

    echo "Encryption Configuration: OK\n";

    echo "Encryption Key Length: "
        . strlen($encryptionKey)
        . " bytes\n";

    // ======================================
    // CHECK SAVED API KEY
    // ======================================

    $stage = 'API key decryption';

    $encrypted = (string)(
        $domain['ai_api_key_encrypted'] ?? ''
    );

    if (trim($encrypted) === '') {

        throw new RuntimeException(
            'No API key saved in database.'
        );
    }

    echo "Saved API Key: FOUND\n";

    $apiKey = decryptAstroApiKey($encrypted);

    echo "API Key Decryption: OK\n";

    // ======================================
    // CHECK AI CONFIGURATION
    // ======================================

    $stage = 'AI configuration';

    $ai = json_decode(
        $domain['ai_config'],
        true,
        32,
        JSON_THROW_ON_ERROR
    );

    $provider = trim(
        (string)($ai['provider'] ?? '')
    );

    $baseUrl = trim(
        (string)($ai['base_url'] ?? '')
    );

    $model = trim(
        (string)($ai['model'] ?? '')
    );

    if (!$provider || !$baseUrl || !$model) {

        throw new RuntimeException(
            'Incomplete AI configuration.'
        );
    }

    echo "AI Configuration: OK\n";
    echo "Provider: " . $provider . "\n";
    echo "Model: " . $model . "\n";

    // ======================================
    // CHECK TEMP DIRECTORY
    // ======================================

    echo "Temporary Directory: "
        . (
            is_writable(sys_get_temp_dir())
            ? 'WRITABLE'
            : 'NOT WRITABLE'
        )
        . "\n";

    // ======================================
    // RELEASE CUSTOMER SESSION
    // ======================================

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }

    // ======================================
    // TEST REAL AI CONNECTION
    // ======================================

    $stage = 'AI provider connection';

    echo "\nTesting AI provider...\n";

    $result = generateAstroPrediction(
        $provider,
        $baseUrl,
        $model,
        $apiKey,
        'Reply briefly in English.',
        'Reply with OK.'
    );

    if (
        !is_string($result) ||
        trim($result) === ''
    ) {

        throw new RuntimeException(
            'Empty AI response.'
        );
    }

    echo "AI Provider Connection: OK\n";

    echo "\n================================\n";
    echo "ALL TESTS PASSED SUCCESSFULLY\n";
    echo "================================\n";

} catch (Throwable $e) {

    echo "\n================================\n";
    echo "TEST FAILED\n";
    echo "================================\n\n";

    echo "Failed Stage: " . $stage . "\n";
    echo "Error Type: " . get_class($e) . "\n";
    echo "Error Code: " . $e->getCode() . "\n";
    echo "File: " . basename($e->getFile()) . "\n";
    echo "Line: " . $e->getLine() . "\n";

    if ($stage === 'API key decryption') {

        echo "\nREASON:\n";

        echo "Saved API key is missing or cannot be decrypted.\n";

        echo "Check admin and customer encryption keys.\n";

        echo "Re-save the Gemini API key in admin.\n";
    }

    if ($stage === 'AI provider connection') {

        if (
            preg_match(
                '/ HTTP (\d{3}):/',
                $e->getMessage(),
                $m
            )
        ) {

            echo "Provider HTTP Status: "
                . $m[1]
                . "\n";
        }
    }
}