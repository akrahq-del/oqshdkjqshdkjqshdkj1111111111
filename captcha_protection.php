<?php
/**
 * PROTECTION CAPTCHA ULTRA-STRICTE
 * 
 * Inclure ce fichier en haut de chaque page à protéger :
 * require_once __DIR__ . '/captcha_protection.php';
 * 
 * Ce fichier empêche TOUT accès sans validation du captcha
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Liste des pages exemptées (uniquement captcha.php et verify_captcha.php)
$exemptedFiles = ['captcha.php', 'verify_captcha.php'];
$currentFile = basename($_SERVER['PHP_SELF']);

// Si la page n'est pas exemptée, vérifier le captcha
if (!in_array($currentFile, $exemptedFiles)) {
    
    // Protection 1 : Vérifier que le captcha a été validé
    if (!isset($_SESSION['captcha_validated']) || $_SESSION['captcha_validated'] !== true) {
        // Log de tentative d'accès non autorisé
        $logData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'ip' => $_SERVER['REMOTE_ADDR'],
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
            'attempted_page' => $_SERVER['PHP_SELF'],
            'referer' => $_SERVER['HTTP_REFERER'] ?? 'Direct',
            'reason' => 'captcha_not_validated'
        ];
        @file_put_contents(
            __DIR__ . '/logs/unauthorized_access.log',
            json_encode($logData) . PHP_EOL,
            FILE_APPEND
        );
        
        header('HTTP/1.1 403 Forbidden');
        header('Location: captcha.php');
        exit('Accès refusé. Captcha non validé.');
    }
    
    // Protection 2 : Vérifier l'IP
    if (!isset($_SESSION['captcha_validation_ip']) || $_SESSION['captcha_validation_ip'] !== $_SERVER['REMOTE_ADDR']) {
        $logData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'ip' => $_SERVER['REMOTE_ADDR'],
            'validation_ip' => $_SESSION['captcha_validation_ip'] ?? 'None',
            'attempted_page' => $_SERVER['PHP_SELF'],
            'reason' => 'ip_mismatch'
        ];
        @file_put_contents(
            __DIR__ . '/logs/unauthorized_access.log',
            json_encode($logData) . PHP_EOL,
            FILE_APPEND
        );
        
        // Détruire la session et forcer une nouvelle validation
        session_destroy();
        header('HTTP/1.1 403 Forbidden');
        header('Location: captcha.php');
        exit('Accès refusé. IP invalide.');
    }
    
    // Protection 3 : Vérifier le User-Agent
    $currentUserAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    if (!isset($_SESSION['captcha_validation_ua']) || $_SESSION['captcha_validation_ua'] !== $currentUserAgent) {
        $logData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'ip' => $_SERVER['REMOTE_ADDR'],
            'user_agent' => $currentUserAgent,
            'validation_ua' => $_SESSION['captcha_validation_ua'] ?? 'None',
            'attempted_page' => $_SERVER['PHP_SELF'],
            'reason' => 'user_agent_mismatch'
        ];
        @file_put_contents(
            __DIR__ . '/logs/unauthorized_access.log',
            json_encode($logData) . PHP_EOL,
            FILE_APPEND
        );
        
        session_destroy();
        header('HTTP/1.1 403 Forbidden');
        header('Location: captcha.php');
        exit('Accès refusé. User-Agent invalide.');
    }
    
    // Protection 4 : Vérifier l'expiration (10 minutes max)
    if (!isset($_SESSION['captcha_validation_time']) || (time() - $_SESSION['captcha_validation_time']) > 600) {
        $logData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'ip' => $_SERVER['REMOTE_ADDR'],
            'attempted_page' => $_SERVER['PHP_SELF'],
            'reason' => 'validation_expired'
        ];
        @file_put_contents(
            __DIR__ . '/logs/unauthorized_access.log',
            json_encode($logData) . PHP_EOL,
            FILE_APPEND
        );
        
        unset($_SESSION['captcha_validated']);
        header('HTTP/1.1 403 Forbidden');
        header('Location: captcha.php');
        exit('Validation expirée.');
    }
    
    // Protection 5 : Vérifier l'intégrité de la session
    $requiredKeys = ['captcha_validated', 'captcha_validation_time', 'captcha_validation_ip', 'captcha_validation_ua'];
    foreach ($requiredKeys as $key) {
        if (!isset($_SESSION[$key])) {
            $logData = [
                'timestamp' => date('Y-m-d H:i:s'),
                'ip' => $_SERVER['REMOTE_ADDR'],
                'attempted_page' => $_SERVER['PHP_SELF'],
                'reason' => 'session_integrity_check_failed',
                'missing_key' => $key
            ];
            @file_put_contents(
                __DIR__ . '/logs/unauthorized_access.log',
                json_encode($logData) . PHP_EOL,
                FILE_APPEND
            );
            
            session_destroy();
            header('HTTP/1.1 403 Forbidden');
            header('Location: captcha.php');
            exit('Session invalide.');
        }
    }
    
    // Protection 6 : Détection de comportement suspect (trop de pages rapidement)
    if (!isset($_SESSION['page_views'])) {
        $_SESSION['page_views'] = [];
    }
    
    $_SESSION['page_views'][] = time();
    
    // Nettoyer les vues de plus de 30 secondes
    $_SESSION['page_views'] = array_filter($_SESSION['page_views'], function($timestamp) {
        return (time() - $timestamp) <= 30;
    });
    
    // Si plus de 20 pages en 30 secondes = bot
    if (count($_SESSION['page_views']) > 20) {
        $logData = [
            'timestamp' => date('Y-m-d H:i:s'),
            'ip' => $_SERVER['REMOTE_ADDR'],
            'user_agent' => $currentUserAgent,
            'attempted_page' => $_SERVER['PHP_SELF'],
            'reason' => 'suspicious_behavior_too_many_requests',
            'page_views_count' => count($_SESSION['page_views'])
        ];
        @file_put_contents(
            __DIR__ . '/logs/unauthorized_access.log',
            json_encode($logData) . PHP_EOL,
            FILE_APPEND
        );
        
        session_destroy();
        header('HTTP/1.1 429 Too Many Requests');
        header('Location: captcha.php');
        exit('Trop de requêtes. Accès bloqué.');
    }
    
    // Tout est OK - mettre à jour le timestamp d'activité
    $_SESSION['last_activity'] = time();
}
