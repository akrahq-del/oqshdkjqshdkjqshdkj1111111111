<?php
ob_start();
include_once('./panel/config.php');
if (defined('ENABLE_AB_FILE') && ENABLE_AB_FILE === true) {
    include_once('ab.php');
}

function getClientIP() {
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
        return $_SERVER['HTTP_CF_CONNECTING_IP'];
    }
    elseif (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } 
    elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ipList = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($ipList[0]);
    } 
    else {
        return $_SERVER['REMOTE_ADDR'];
    }
}

function sendClickNotification() {
    global $telegram_token_info, $telegram_chatid_info;
    
    $ip = getClientIP();
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Inconnu';
    $date = date('Y-m-d H:i:s');
    $isCloudflare = !empty($_SERVER['HTTP_CF_CONNECTING_IP']) ? 'Oui' : 'Non';
    $message = "🔔 <b>Nouveau Click</b> 🔔\n\n";
    $message .= "🌐 <b>IP:</b> {$ip}\n";
    $message .= "⏰ <b>Date:</b> {$date}\n";
    $message .= "🖥 <b>User-Agent:</b> {$userAgent}\n";

    $url = "https://api.telegram.org/bot{$telegram_token_info}/sendMessage";
    $params = [
        'chat_id' => $telegram_chatid_info,
        'text' => $message,
        'parse_mode' => 'HTML'
    ];
    $options = [
        'http' => [
            'method' => 'POST',
            'header' => 'Content-Type: application/x-www-form-urlencoded',
            'content' => http_build_query($params)
        ]
    ];
    $context = stream_context_create($options);
    file_get_contents($url, false, $context);
}

sendClickNotification();
if (defined('ENABLE_CAPTCHA') && ENABLE_CAPTCHA === true) {
    header("Location: captcha.php");
    exit();
} else {
    header("Location: tracking.php");
    exit();
}
?>
