<?php
// Simple API to expose blog JSON files at runtime.
// Usage:
//  - GET /server/blogs_api.php            -> returns JSON array of all posts
//  - GET /server/blogs_api.php?slug=blog123 -> returns single post JSON or 404

// Production-sane defaults: do not print PHP warnings/notices to output (they would break JSON parsing)
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

// Allow cross-origin requests in case the frontend is served from a different host during testing.
// Remove or restrict this in production if you need stricter security.
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=utf-8');

$baseDir = realpath(__DIR__ . '/../data/blogs');
if ($baseDir === false) {
    $baseDir = __DIR__ . '/../data/blogs';
}

// helper: image files live under data/images; use to append a version query param
$imagesBase = realpath(__DIR__ . '/../data/images');
if ($imagesBase === false) {
    $imagesBase = __DIR__ . '/../data/images';
}

function url_with_version_if_local($imgUrl, $imagesBase) {
    if (!is_string($imgUrl) || $imgUrl === '') return $imgUrl;
    // Only handle local site images served under /data/images
    $prefix = '/data/images/';
    if (strpos($imgUrl, $prefix) !== 0) return $imgUrl;

    // Build filesystem path corresponding to the URL
    $rel = substr($imgUrl, strlen($prefix));
    // Remove any query string from url part when mapping to filesystem
    $relClean = explode('?', $rel, 2)[0];
    $fsPath = rtrim($imagesBase, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relClean);
    if (!file_exists($fsPath)) return $imgUrl;
    $v = filemtime($fsPath);
    if ($v === false) return $imgUrl;

    // Append or merge query param
    if (strpos($imgUrl, '?') === false) return $imgUrl . '?v=' . $v;
    return $imgUrl . '&v=' . $v;
}

// helper to read a json file and return associative array or null
function read_blog_json($path, $debug = false) {
    $txt = @file_get_contents($path);
    if ($txt === false) return null;
    // Strip UTF-8 BOM if present which can break json_decode
    $txt = preg_replace('/^\xEF\xBB\xBF/', '', $txt);
    $data = json_decode($txt, true);
    if (is_array($data)) return $data;
    if ($debug) {
        return [
            '__invalid_json' => true,
            'file' => $path,
            'json_error' => json_last_error_msg(),
            'preview' => substr($txt, 0, 2000),
        ];
    }
    return null;
}

// Debug endpoint: append ?debug=1 to get diagnostics (only use for troubleshooting)
$DEBUG = (isset($_GET['debug']) && $_GET['debug'] === '1');
if ($DEBUG) {
    // Collect diagnostics useful for deployment debugging
    $files = glob($baseDir . DIRECTORY_SEPARATOR . '*.json') ?: [];
    $fileList = array_map('basename', $files);
    $sample = null;
    if (!empty($files)) {
        $sample = @file_get_contents($files[0]);
        if ($sample !== false && strlen($sample) > 1000) $sample = substr($sample, 0, 1000) . '...';
    }
    echo json_encode([
        'ok' => true,
        'php_sapi' => php_sapi_name(),
        'php_version' => phpversion(),
        'script_dir' => __DIR__,
        'baseDir_raw' => __DIR__ . '/../data/blogs',
        'baseDir_realpath' => realpath(__DIR__ . '/../data/blogs'),
        'baseDir_is_dir' => is_dir($baseDir),
        'files_found' => $fileList,
        'sample_preview' => $sample,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!is_dir($baseDir)) {
    echo json_encode([]);
    exit;
}

if (isset($_GET['slug']) && is_string($_GET['slug']) && preg_match('/^[A-Za-z0-9_\-]+$/', $_GET['slug'])) {
    $slug = basename($_GET['slug']);
    $file = $baseDir . DIRECTORY_SEPARATOR . $slug . '.json';
    if (file_exists($file) && is_file($file)) {
        $data = read_blog_json($file);
        if ($data === null) {
            http_response_code(500);
            echo json_encode(['error' => 'Invalid JSON']);
            exit;
        }
        // If post references a local image, append cache-busting version by file mtime
        if (isset($data['image']) && is_string($data['image'])) {
            $data['image'] = url_with_version_if_local($data['image'], $imagesBase);
        }
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Not found']);
        exit;
    }
}

// list all posts
$files = glob($baseDir . DIRECTORY_SEPARATOR . '*.json') ?: [];
sort($files);
$out = [];
foreach ($files as $f) {
    $data = read_blog_json($f);
    if ($data === null) continue;
    // append cache buster to local image URLs
    if (isset($data['image']) && is_string($data['image'])) {
        $data['image'] = url_with_version_if_local($data['image'], $imagesBase);
    }
    $out[] = array_merge(['file' => basename($f)], $data);
}

echo json_encode($out, JSON_UNESCAPED_UNICODE);
exit;

?>
