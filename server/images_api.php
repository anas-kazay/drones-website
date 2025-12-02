<?php
// images_api.php
// Lists image files under data/images/<path> and returns JSON array of { file, url }
// Usage: /server/images_api.php?path=Accueil/Gallery

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$requested = isset($_GET['path']) ? $_GET['path'] : '';
if ($requested === '') {
    echo json_encode(['error' => 'missing path param']);
    exit;
}

// sanitize path: allow letters, numbers, dashes, underscores, dots (for filenames) and slashes
// e.g. 'Accueil/ifrikiaMission.png' is allowed
if (!preg_match('/^[A-Za-z0-9_.\/\-]+$/', $requested)) {
    http_response_code(400);
    echo json_encode(['error' => 'invalid path']);
    exit;
}

$base = realpath(__DIR__ . '/../data/images');
if ($base === false) $base = __DIR__ . '/../data/images';

$target = realpath($base . DIRECTORY_SEPARATOR . $requested);
if ($target === false || strpos($target, $base) !== 0) {
    http_response_code(404);
    echo json_encode(['error' => 'not found']);
    exit;
}

// helper to append filemtime as a cache-busting query param
function url_with_version($urlPath, $filesystemPath) {
    if (file_exists($filesystemPath)) {
        $v = filemtime($filesystemPath);
        return $urlPath . '?v=' . $v;
    }
    return $urlPath;
}

// If target is a file, return single-file array
if (is_file($target)) {
    $name = basename($target);
    $url = '/data/images/' . trim($requested, '/');
    $url = url_with_version($url, $target);
    echo json_encode([['file' => $name, 'url' => $url]], JSON_UNESCAPED_UNICODE);
    exit;
}

$files = glob($target . DIRECTORY_SEPARATOR . '*.{png,jpg,jpeg,webp,svg,gif}', GLOB_BRACE) ?: [];
sort($files);
$out = [];
foreach ($files as $f) {
    $name = basename($f);
    // URL path relative to document root
    $url = '/data/images/' . trim($requested, '/') . '/' . $name;
    $url = url_with_version($url, $f);
    $out[] = ['file' => $name, 'url' => $url];
}

echo json_encode($out, JSON_UNESCAPED_UNICODE);
exit;

?>
