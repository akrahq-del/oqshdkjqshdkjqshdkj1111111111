<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

// Protection 1 : Vérifier que c'est une requête AJAX
if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || $_SERVER['HTTP_X_REQUESTED_WITH'] !== 'XMLHttpRequest') {
    http_response_code(403);
    die(json_encode(['success' => false, 'error' => 'forbidden']));
}

// Protection 2 : Vérifier la méthode POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die(json_encode(['success' => false, 'error' => 'method_not_allowed']));
}

// Protection 3 : Vérifier le token CSRF
if (!isset($_POST['token']) || !isset($_SESSION['captcha_token']) || $_POST['token'] !== $_SESSION['captcha_token']) {
    http_response_code(403);
    die(json_encode(['success' => false, 'error' => 'invalid_token']));
}

// Protection 4 : Vérifier l'IP
if (!isset($_SESSION['captcha_ip']) || $_SESSION['captcha_ip'] !== $_SERVER['REMOTE_ADDR']) {
    http_response_code(403);
    die(json_encode(['success' => false, 'error' => 'ip_mismatch']));
}

// Protection 5 : Vérifier le User-Agent
$currentUserAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
if (!isset($_SESSION['captcha_user_agent']) || $_SESSION['captcha_user_agent'] !== $currentUserAgent) {
    http_response_code(403);
    die(json_encode(['success' => false, 'error' => 'user_agent_mismatch']));
}

// Protection 6 : Limite de tentatives
if (!isset($_SESSION['captcha_attempts'])) {
    $_SESSION['captcha_attempts'] = 0;
}

if ($_SESSION['captcha_attempts'] >= 5) {
    http_response_code(429);
    die(json_encode(['success' => false, 'error' => 'blocked']));
}

// Protection 7 : Vérifier le temps écoulé (minimum 2 secondes, maximum 5 minutes)
if (!isset($_SESSION['captcha_timestamp'])) {
    http_response_code(403);
    die(json_encode(['success' => false, 'error' => 'invalid_session']));
}

$timeElapsed = time() - $_SESSION['captcha_timestamp'];
$timeSpent = floatval($_POST['time_spent'] ?? 0);

if ($timeElapsed < 2 || $timeSpent < 2) {
    $_SESSION['captcha_attempts']++;
    http_response_code(403);
    die(json_encode(['success' => false, 'error' => 'too_fast']));
}

if ($timeElapsed > 300) { // 5 minutes
    http_response_code(403);
    die(json_encode(['success' => false, 'error' => 'expired']));
}

// Protection 8 : Vérifier que la réponse existe
if (!isset($_POST['answer']) || $_POST['answer'] === '') {
    $_SESSION['captcha_attempts']++;
    http_response_code(400);
    die(json_encode(['success' => false, 'error' => 'missing_answer']));
}

// Protection 9 : Validation de la réponse
$userAnswer = trim($_POST['answer']);

// Vérifier que c'est un nombre
if (!is_numeric($userAnswer)) {
    $_SESSION['captcha_attempts']++;
    http_response_code(400);
    die(json_encode(['success' => false, 'error' => 'invalid_answer']));
}

// Récupérer la réponse hashée
if (!isset($_SESSION['captcha_answer'])) {
    http_response_code(403);
    die(json_encode(['success' => false, 'error' => 'invalid_session']));
}

// Vérifier la réponse
$isCorrect = password_verify($userAnswer, $_SESSION['captcha_answer']);

if (!$isCorrect) {
    $_SESSION['captcha_attempts']++;
    
    // Log de la tentative échouée (optionnel)
    $logData = [
        'timestamp' => date('Y-m-d H:i:s'),
        'ip' => $_SERVER['REMOTE_ADDR'],
        'user_agent' => $currentUserAgent,
        'answer' => $userAnswer,
        'attempts' => $_SESSION['captcha_attempts']
    ];
    @file_put_contents(
        __DIR__ . '/logs/captcha_failed.log',
        json_encode($logData) . PHP_EOL,
        FILE_APPEND
    );
    
    http_response_code(400);
    die(json_encode([
        'success' => false,
        'error' => 'incorrect',
        'attempts' => $_SESSION['captcha_attempts']
    ]));
}

// SUCCESS - Marquer comme validé
$_SESSION['captcha_validated'] = true;
$_SESSION['captcha_validation_time'] = time();
$_SESSION['captcha_validation_ip'] = $_SERVER['REMOTE_ADDR'];
$_SESSION['captcha_validation_ua'] = $currentUserAgent;

// Nettoyer les variables temporaires
unset($_SESSION['captcha_answer']);
unset($_SESSION['captcha_question']);
unset($_SESSION['captcha_timestamp']);
unset($_SESSION['captcha_attempts']);

// Log de réussite (optionnel)
$logData = [
    'timestamp' => date('Y-m-d H:i:s'),
    'ip' => $_SERVER['REMOTE_ADDR'],
    'user_agent' => $currentUserAgent,
    'time_spent' => $timeSpent
];
@file_put_contents(
    __DIR__ . '/logs/captcha_success.log',
    json_encode($logData) . PHP_EOL,
    FILE_APPEND
);

echo json_encode([
    'success' => true,
    'message' => 'Captcha validé avec succès'
]);
