<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config.php';
if (!function_exists('getUserIP')) {
    function getUserIP() {
        return $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
    }
}
$basePath = __DIR__ . '/';
function loadIPList($filename) {
    global $basePath;
    $filePath = $basePath . $filename;
    if (file_exists($filePath)) {
        return array_map('trim', file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));
    }
    return [];
}
$ipLists = [
    'otp'         => 'ip_otp.txt',
    'pin'         => 'ip_pin.txt',
    'vbv'         => 'ip_vbv.txt',
    'bad_pin'     => 'ip_bad_pin.txt',
    'bad_vbv'     => 'ip_bad_vbv.txt',
    'bad_otp'     => 'ip_bad_otp.txt',
    'false_card'  => 'ip_false_card.txt',
    'finish'      => 'ip_finish.txt'
];

$ipUser = getUserIP();
$ipData = [];

foreach ($ipLists as $key => $file) {
    $ipData[$key] = loadIPList($file);
}
if (!isset($site_url) || empty($site_url)) {
    echo json_encode(['status' => 'error', 'message' => 'Le site URL n\'est pas défini.']);
    exit();
}
$siteBasePath = "https://$site_url/";
$redirects = [
    'otp'         => 'otp.php',
    'pin'         => 'pin.php',
    'vbv'         => 'vbv.php',
    'bad_pin'     => 'pin.php?error=error',
    'bad_vbv'     => 'vbv.php?error=error',
    'bad_otp'     => 'otp.php?error=error',
    'false_card'  => 'payment.php',
    'finish'      => 'succes.php'
];
foreach ($redirects as $key => $url) {
    if (in_array($ipUser, $ipData[$key])) {
        echo json_encode(['status' => 'redirect', 'url' => $siteBasePath . $url]);
        exit();
    }
}
echo json_encode(['status' => 'waiting']);
exit();