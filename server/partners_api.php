<?php
// Simple API to list partner logos from data/images/Accueil/Logos
// Usage:
//  - GET /server/partners_api.php -> returns JSON array of { file, url, title }
//  - GET /server/partners_api.php?debug=1 -> returns diagnostics

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=utf-8');

$baseDir = realpath(__DIR__ . '/../data/images/Accueil/Logos');
if ($baseDir === false) {
    $baseDir = __DIR__ . '/../data/images/Accueil/Logos';
}

// Debug endpoint
$DEBUG = (isset($_GET['debug']) && $_GET['debug'] === '1');
if ($DEBUG) {
    $files = glob($baseDir . DIRECTORY_SEPARATOR . '*.{png,jpg,jpeg,svg}', GLOB_BRACE) ?: [];
    $fileList = array_map('basename', $files);
    echo json_encode([
        'ok' => true,
        'php_sapi' => php_sapi_name(),
        'php_version' => phpversion(),
        'baseDir_realpath' => realpath($baseDir),
        'baseDir_is_dir' => is_dir($baseDir),
        'files_found' => $fileList,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!is_dir($baseDir)) {
    echo json_encode([]);
    exit;
}

$files = glob($baseDir . DIRECTORY_SEPARATOR . '*.{png,jpg,jpeg,svg}', GLOB_BRACE) ?: [];
sort($files);
$out = [];
foreach ($files as $f) {
    $name = basename($f);
    // Public URL path relative to document root
    $url = '/data/images/Accueil/Logos/' . $name;
    $title = preg_replace('/\.[^.]+$/', '', $name);
    $title = str_replace(['-', '_'], ' ', $title);
    $out[] = [
        'file' => $name,
        'url' => $url,
        'title' => $title,
    ];
}

echo json_encode($out, JSON_UNESCAPED_UNICODE);
exit;

?>
