<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isset($_POST['token']) && isset($_SESSION['captcha_token']) && $_POST['token'] === $_SESSION['captcha_token']) {
    $_SESSION['captcha_validated'] = true;
    $_SESSION['captcha_validation_time'] = time();
    $_SESSION['captcha_validation_ip'] = $_SERVER['REMOTE_ADDR'];
    $_SESSION['captcha_validation_ua'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Token invalide']);
}
