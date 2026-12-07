<?php
require_once __DIR__ . '/config/autoload.php';
require_once __DIR__ . '/config/website-theme.php';
$id = $_GET['id'] ?? '';
if (!is_string($id) || !preg_match('/^[1-9][0-9]{0,17}$/D', $id)) {
    http_response_code(404);
    exit;
}
$allowed = false;
foreach (['heading', 'subheading', 'paragraph', 'button', 'nav', 'footer'] as $g) {
    if (getThemeSetting($g . '_font') === 'font_' . $id) $allowed = true;
}
if (!$allowed) {
    http_response_code(404);
    exit;
}
if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
try {
    $s = $db->prepare('SELECT format,font_data FROM website_theme_fonts WHERE id=?');
    $s->execute([$id]);
    $f = $s->fetch(PDO::FETCH_ASSOC);
    $types = ['woff' => 'font/woff', 'woff2' => 'font/woff2', 'ttf' => 'font/ttf'];
    $sig = ['woff' => 'wOFF', 'woff2' => 'wOF2', 'ttf' => "\x00\x01\x00\x00"];
    if (!$f || !isset($types[$f['format']]) || !is_string($f['font_data']) || substr($f['font_data'], 0, 4) !== $sig[$f['format']]) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: ' . $types[$f['format']]);
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . strlen($f['font_data']));
    echo $f['font_data'];
} catch (Throwable $e) {
    error_log('Website font unavailable');
    http_response_code(404);
}
