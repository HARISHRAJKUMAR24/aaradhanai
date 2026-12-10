<?php
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
function termsReply(int $status, array $data): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
try {
    require_once __DIR__ . '/../config/autoload.php';
    require_once __DIR__ . '/../config/ai.php';
    require_once __DIR__ . '/../config/customer-duration.php';
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') termsReply(405, ['success' => false]);
    $expected = parse_url(SITE_URL, PHP_URL_SCHEME) . '://' . parse_url(SITE_URL, PHP_URL_HOST);
    if ($port = parse_url(SITE_URL, PHP_URL_PORT)) $expected .= ':' . $port;
    if (isset($_SERVER['HTTP_ORIGIN']) && $_SERVER['HTTP_ORIGIN'] !== $expected) termsReply(403, ['success' => false]);
    $raw = file_get_contents('php://input', false, null, 0, 4097);
    if (!$raw || strlen($raw) > 4096) termsReply(400, ['success' => false]);
    $x = json_decode($raw, true);
    if (!is_string($x['csrf'] ?? null) || !is_string($_SESSION['astro_customer_csrf'] ?? null) || !hash_equals($_SESSION['astro_customer_csrf'], $x['csrf'])) termsReply(403, ['success' => false]);
    $slug = $_GET['slug'] ?? '';
    $language = $x['language'] ?? '';
    if (!is_string($slug) || !is_string($language) || !preg_match('/^[a-z]{2,8}(?:-[a-zA-Z0-9]{2,8})*$/D', $language) || strlen($language) > 35) termsReply(422, ['success' => false]);
    $d = customerFindAstroDomain($db, $slug);
    if (!$d || !empty($d['trash_status'])) termsReply(404, ['success' => false]);
    $langs = json_decode($d['languages'], true, 32, JSON_THROW_ON_ERROR);
    if (!is_array($langs) || !in_array($language, $langs, true)) termsReply(422, ['success' => false]);
    $source = customerTermsSource();
    if ($language === 'en') termsReply(200, ['success' => true, 'terms' => $source]);
    $hits = array_values(array_filter($_SESSION['aa_terms_hits'] ?? [], static fn($t) => is_int($t) && $t > time() - 600));
    if (count($hits) >= 30) termsReply(429, ['success' => false]);
    $hits[] = time();
    $_SESSION['aa_terms_hits'] = $hits;
    session_write_close();
    // Private cache outside the public website. Only fixed terms, never customer data.
    $dir = sys_get_temp_dir() . '/aa-terms-' . hash('sha256', __DIR__);
    if (!is_dir($dir) && !@mkdir($dir, 0700) && !is_dir($dir)) throw new RuntimeException('Cache unavailable');
    if (is_link($dir) || !is_dir($dir)) throw new RuntimeException('Invalid cache');
    $key = hash('sha256', json_encode(['v1', $language, $source], JSON_THROW_ON_ERROR));
    $path = $dir . '/' . $key . '.json';
    $lock = fopen($dir . '/' . $key . '.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) termsReply(503, ['success' => false]);
    $validate = static function ($data) use ($source): bool {
        if (!is_array($data) || count($data) !== count($source)) return false;
        foreach ($source as $k => $v) if (!is_string($data[$k] ?? null) || trim($data[$k]) === '' || strlen($data[$k]) > 3000) return false;
        return true;
    };
    if (is_file($path)) {
        $cached = json_decode(file_get_contents($path), true);
        if ($validate($cached)) termsReply(200, ['success' => true, 'terms' => $cached]);
    }
    $cooldown = $dir . '/' . $key . '.retry';
    if (is_file($cooldown) && filemtime($cooldown) > time() - 60) termsReply(503, ['success' => false]);
    touch($cooldown);
    $ai = json_decode($d['ai_config'], true, 32, JSON_THROW_ON_ERROR);
    foreach (['provider', 'base_url', 'model'] as $k) if (!is_string($ai[$k] ?? null) || trim($ai[$k]) === '') throw new RuntimeException('AI configuration missing');
    $apiKey = decryptAstroApiKey((string)($d['ai_api_key_encrypted'] ?? ''));
    $text = generateAstroPrediction(
        $ai['provider'],
        $ai['base_url'],
        $ai['model'],
        $apiKey,
        'Translate fixed website terms faithfully into the requested language identified by its language code. Return only a JSON object with exactly the original keys and translated string values. No markdown, commentary, added terms or changed meaning. Use the natural script of the target language.',
        json_encode(['language_code' => $language, 'terms' => $source], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
    );
    $text = trim($text);
    $text = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $text);
    $translated = json_decode($text, true, 32, JSON_THROW_ON_ERROR);
    if (!$validate($translated) || $translated['title'] === $source['title']) throw new RuntimeException('Invalid translation');
    if (file_put_contents($path, json_encode($translated, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), LOCK_EX) === false) throw new RuntimeException('Cache write failed');
    @chmod($path, 0600);
    @unlink($cooldown);
    termsReply(200, ['success' => true, 'terms' => $translated]);
} catch (Throwable $e) {
    error_log('Customer terms failed: ' . get_class($e));
    termsReply(503, ['success' => false]);
}
