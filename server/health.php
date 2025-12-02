<?php
// Lightweight health-check to verify PHP is executed and returning JSON

// Ensure errors are not printed to the output
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
http_response_code(200);
echo json_encode(['ok' => true, 'time' => date('c')], JSON_UNESCAPED_UNICODE);
