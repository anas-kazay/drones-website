<?php
// Serve translations by extracting object literals from JS translation files (fr.js, ar.js)
// Returns: { fr: {...}, ar: {...} } or single language with ?lang=fr

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$base = realpath(__DIR__ . '/../data/i18n');
if ($base === false) $base = __DIR__ . '/../data/i18n';

function extract_js_object($txt) {
    // Try to capture `const NAME = { ... };` style
    if (preg_match('/const\s+[A-Za-z0-9_]+\s*=\s*(\{[\s\S]*\})\s*;?/m', $txt, $m)) {
        $obj = $m[1];
    } else {
        // Fallback: find first { and last }
        $start = strpos($txt, '{');
        $end = strrpos($txt, '}');
        if ($start === false || $end === false || $end <= $start) return null;
        $obj = substr($txt, $start, $end - $start + 1);
    }

    // Remove single-line comments and block comments
    $obj = preg_replace('#//.*#', '', $obj);
    $obj = preg_replace('#/\*.*?\*/#s', '', $obj);

    // Remove trailing commas before } or ]
    $obj = preg_replace('/,\s*(?=[}\]])/', '', $obj);

    // Attempt to decode as JSON
    $data = json_decode($obj, true);
    if ($data !== null) return $data;

    // If decode failed, try to convert single-quoted strings to double quotes
    $try = preg_replace("/\'([^']*)\'/", '"$1"', $obj);
    $try = preg_replace('/,\s*(?=[}\]])/', '', $try);
    $data = json_decode($try, true);
    if ($data !== null) return $data;

    // Give up, return error info
    return ['__error' => json_last_error_msg(), '__preview' => substr($obj, 0, 2000)];
}

$lang = isset($_GET['lang']) ? $_GET['lang'] : null;
$allowed = ['fr', 'ar'];

$result = [];
if ($lang && in_array($lang, $allowed)) {
    $path = $base . DIRECTORY_SEPARATOR . $lang . '.js';
    if (is_readable($path)) {
        $txt = file_get_contents($path);
        $result[$lang] = extract_js_object($txt);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'Language file not found']);
        exit;
    }
} else {
    // return both if available
    foreach ($allowed as $l) {
        $path = $base . DIRECTORY_SEPARATOR . $l . '.js';
        if (is_readable($path)) {
            $txt = file_get_contents($path);
            $result[$l] = extract_js_object($txt);
        }
    }
}

echo json_encode($result, JSON_UNESCAPED_UNICODE);
exit;

?>
