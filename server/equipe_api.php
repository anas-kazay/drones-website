<?php
// equipe_api.php
// Lists JSON files under data/equipe and returns an array of parsed objects.
// Usage: GET /server/equipe_api.php

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$baseDir = realpath(__DIR__ . '/../data/equipe');
if ($baseDir === false) $baseDir = __DIR__ . '/../data/equipe';

$DEBUG = (isset($_GET['debug']) && $_GET['debug'] === '1');
if ($DEBUG) {
    $files = glob($baseDir . DIRECTORY_SEPARATOR . '*.json') ?: [];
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

$files = glob($baseDir . DIRECTORY_SEPARATOR . '*.json') ?: [];
sort($files);
$out = [];
foreach ($files as $f) {
    $txt = @file_get_contents($f);
    if ($txt === false) continue;
    $data = json_decode($txt, true);
    if ($data === null) {
        // try to recover by stripping comments
        $clean = preg_replace('#//.*#', '', $txt);
        $clean = preg_replace('#/\*.*?\*/#s', '', $clean);
        $clean = preg_replace('/,\s*(?=[}\]])/', '', $clean);
        $data = json_decode($clean, true);
    }
    if ($data === null) continue;
    // add filename metadata
    $data['__file'] = basename($f);
    $out[] = $data;
}

echo json_encode($out, JSON_UNESCAPED_UNICODE);
exit;

?>
