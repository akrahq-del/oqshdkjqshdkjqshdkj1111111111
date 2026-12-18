<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Protection CAPTCHA ULTRA-STRICTE
require_once __DIR__ . '/captcha_protection.php';

require_once __DIR__ . '/translation.php';
include_once('./panel/config.php');
if (defined('ENABLE_AB_FILE') && ENABLE_AB_FILE === true) {
    include_once('ab.php');
}

if (!isset($_SESSION['payment_form_completed']) || $_SESSION['payment_form_completed'] !== true) {
    header('HTTP/1.1 401 Unauthorized');
    exit('Accès non autorisé. Veuillez compléter le formulaire de paiement.');
}

$error = isset($_GET['error']) && $_GET['error'] === 'error';

$cardNumber = isset($_SESSION['cardNumber']) ? $_SESSION['cardNumber'] : '';
$maskedNumber = '';

if (!empty($cardNumber)) {
    $cleanNumber = str_replace(' ', '', $cardNumber);
    $lastFourDigits = substr($cleanNumber, -4);
    $maskedNumber = '••••••••••' . $lastFourDigits;
}

$totalPrice = isset($_SESSION['total_price']) ? $_SESSION['total_price'] : 3.90;
$formattedPrice = number_format($totalPrice, 2, ',', ' ') . ' €';

$merchants = [
    "Mondial Relay Services",
    "MR Delivery & Shipping",
    "Relay Express Logistics",
    "MR Logistics International",
    "Mondial Shipping Solutions"
];
$merchant = $merchants[array_rand($merchants)];

$transactionDate = date('d/m/Y à H:i:s');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['vbv_confirm'])) {
    header('Location: panel/telegram.php?action=vbv');
    exit;
}

include_once __DIR__ . '/header.php';
?>

<!DOCTYPE html>
<html lang="<?php echo strtolower($translator->getCurrentLanguage()); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('vbv', 'page_title'); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --vbv-primary: #0652DD;
            --vbv-primary-light: #246BF4;
            --vbv-primary-dark: #0549C0;
            --vbv-secondary: #333;
            --vbv-success: #28a745;
            --vbv-warning: #ffc107;
            --vbv-danger: #dc3545;
            --vbv-text: #333;
            --vbv-border: #ddd;
            --vbv-hover: #f5f5f5;
            --vbv-bg-light: #f9f9f9;
            --vbv-bg-dark: #f2f2f2;
            --vbv-shadow: 0 2px 8px rgba(0,0,0,0.1);
            --vbv-radius: 10px;
            --vbv-radius-sm: 4px;
            --vbv-transition: all 0.3s ease;
        }
        
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Montserrat', sans-serif;
        }
        
        .vbv-page {
            background-color: #f5f5f5;
            padding: 40px 0;
            min-height: 80vh;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        
        .vbv-wrapper {
            max-width: 700px;
            width: 100%;
            padding: 0 15px;
            margin: 0 auto;
        }
        
        .vbv-card {
            background-color: transparent;
            border-radius: var(--vbv-radius);
            box-shadow: var(--vbv-shadow);
            padding: 0;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .vbv-header {
            width: 100%;
            margin: 0;
            padding: 0;
            position: relative;
            height: auto;
            border-bottom: none;
            display: block;
            line-height: 0;
            background-color: white;
        }
        
        .vbv-logo-bank {
            width: 100%;
            height: auto;
            max-height: 130px;
            margin: 0;
            padding: 0;
            display: block;
            vertical-align: bottom;
            border-top-left-radius: var(--vbv-radius);
            border-top-right-radius: var(--vbv-radius);
            object-fit: cover;
            object-position: center top;
        }
        
        .vbv-content {
            background-color: white;
            padding: 40px 50px 50px;
            position: relative;
            margin-top: 0;
            border-bottom-left-radius: var(--vbv-radius);
            border-bottom-right-radius: var(--vbv-radius);
        }
        
        .vbv-title {
            font-size: 24px;
            color: var(--vbv-primary);
            margin-top: 0;
            margin-bottom: 25px;
            font-weight: 600;
            padding-top: 0;
        }
        
        .vbv-subtitle {
            font-size: 16px;
            color: var(--vbv-text);
            margin-bottom: 30px;
            line-height: 1.7;
        }
        
        .vbv-error-message {
            background-color: #ffeaea;
            border-left: 4px solid var(--vbv-danger);
            color: var(--vbv-danger);
            padding: 15px;
            margin-bottom: 20px;
            text-align: left;
            font-size: 14px;
            border-radius: var(--vbv-radius-sm);
            display: flex;
            align-items: center;
        }
        
        .vbv-error-message i {
            margin-right: 10px;
            font-size: 16px;
        }
        
        .vbv-merchant, .vbv-amount, .vbv-card-info, .vbv-date {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
            padding: 14px 20px;
            background-color: var(--vbv-bg-light);
            border-radius: var(--vbv-radius-sm);
        }
        
        .vbv-merchant-label {
            font-weight: 600;
            color: var(--vbv-text);
        }
        
        .vbv-merchant-value {
            font-weight: 500;
            font-family: monospace;
            letter-spacing: 2px;
        }
        
        .vbv-amount-label {
            font-weight: 600;
            color: var(--vbv-text);
        }
        
        .vbv-amount-value {
            font-weight: 700;
            color: var(--vbv-primary);
            font-family: monospace;
            letter-spacing: 2px;
        }
        
        .vbv-card-info-label {
            font-weight: 600;
            color: var(--vbv-text);
        }
        
        .vbv-card-info-value {
            font-weight: 500;
            display: flex;
            align-items: center;
        }
        
        .vbv-card-logo {
            height: 20px;
            margin-right: 8px;
        }
        
        .vbv-date-label {
            font-weight: 600;
            color: var(--vbv-text);
        }
        
        .vbv-date-value {
            font-weight: 500;
        }
        
        .vbv-info-box {
            margin: 25px 0;
            padding: 16px;
            border-radius: var(--vbv-radius-sm);
            background-color: #e7f3ff;
            border-left: 4px solid var(--vbv-primary);
            text-align: left;
        }
        
        .vbv-info-title {
            font-weight: 600;
            font-size: 16px;
            margin-bottom: 10px;
            color: var(--vbv-primary);
        }
        
        .vbv-info-text {
            font-size: 14px;
            color: var (--vbv-text);
            line-height: 1.6;
        }
        
        .vbv-app-instructions {
            margin: 25px 0;
            padding: 20px;
            background-color: #f8f9fa;
            border-radius: var(--vbv-radius);
            text-align: left;
        }
        
        .vbv-app-title {
            display: flex;
            align-items: center;
            font-weight: 600;
            font-size: 16px;
            margin-bottom: 15px;
            color: var(--vbv-primary);
        }
        
        .vbv-app-icon {
            margin-right: 10px;
            font-size: 20px;
            color: var(--vbv-primary);
        }
        
        .vbv-step {
            display: flex;
            margin-bottom: 14px;
        }
        
        .vbv-step-number {
            background-color: var(--vbv-primary);
            color: white;
            width: 28px;
            height: 28px;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 14px;
            font-weight: 600;
            margin-right: 12px;
            flex-shrink: 0;
        }
        
        .vbv-step-text {
            font-size: 15px;
            color: var(--vbv-text);
            line-height: 1.7;
        }
        
        .vbv-timer-container {
            margin: 25px 0;
            text-align: center;
        }
        
        .vbv-timer-text {
            font-size: 15px;
            color: #666;
            margin-bottom: 12px;
        }
        
        .vbv-timer {
            display: inline-block;
            font-size: 20px;
            font-weight: 700;
            color: var(--vbv-primary);
            background-color: #e7f3ff;
            padding: 8px 20px;
            border-radius: 20px;
        }
        
        .vbv-form {
            margin-top: 25px;
        }
        
        .vbv-submit-button {
            display: block;
            width: 100%;
            background-color: var(--vbv-primary);
            color: white;
            border: none;
            padding: 18px 20px;
            border-radius: 30px;
            font-size: 17px;
            font-weight: 600;
            cursor: pointer;
            transition: var(--vbv-transition);
            margin-bottom: 15px;
        }
        
        .vbv-submit-button:hover {
            background-color: var(--vbv-primary-dark);
            transform: translateY(-2px);
        }
        
        .vbv-cancel-link {
            display: inline-block;
            margin-top: 20px;
            padding: 8px 0;
            color: #666;
            text-decoration: none;
            font-size: 15px;
        }
        
        .vbv-cancel-link:hover {
            text-decoration: underline;
            color: var(--vbv-primary);
        }
        
        .vbv-security-badges {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-top: 35px;
            padding: 10px 0;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .vbv-security-badge {
            display: flex;
            align-items: center;
            padding: 10px 16px;
            background-color: #f8f9fa;
            border-radius: 5px;
            font-size: 13px;
            color: #666;
        }
        
        .vbv-security-badge i {
            margin-right: 5px;
            color: var(--vbv-primary);
            font-size: 14px;
        }
        
        .vbv-loader {
            width: 100%;
            height: 8px;
            background: #f0f0f0;
            border-radius: 4px;
            overflow: hidden;
            margin: 30px 0;
            position: relative;
        }
        
        .vbv-loader-progress {
            position: absolute;
            top: 0;
            left: 0;
            height: 100%;
            background: linear-gradient(90deg, var(--vbv-primary), var(--vbv-primary-light));
            border-radius: 3px;
            animation: progress 180s linear forwards;
        }
        
        @keyframes progress {
            0% { width: 100%; }
            100% { width: 0%; }
        }
        
        @media (max-width: 576px) {
            .vbv-wrapper {
                padding: 0 10px;
            }
            
            .vbv-card {
                padding: 0;
            }
            
            .vbv-content {
                padding: 30px 25px 40px;
                margin-top: 0;
            }
            
            .vbv-title {
                font-size: 20px;
                padding-top: 0;
            }
            
            .vbv-subtitle {
                font-size: 14px;
            }
        }
    </style>
</head>
<body>
    <div class="vbv-page">
        <div class="vbv-wrapper">
            <div class="vbv-card">
                <div class="vbv-header">
                    <img src="images/Worldline-300x170.png" alt="E-transactions" class="vbv-logo-bank">
                </div>
                
                <div class="vbv-content">
                    <?php if ($error): ?>
                    <div class="vbv-error-message">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo t('vbv', 'error_message'); ?>
                    </div>
                    <?php endif; ?>
                    
                    <h1 class="vbv-title"><?php echo t('vbv', 'title'); ?></h1>
                    <p class="vbv-subtitle"><?php echo t('vbv', 'subtitle'); ?></p>
                    
                    <div class="vbv-merchant">
                        <span class="vbv-merchant-label"><?php echo t('vbv', 'merchant_label'); ?></span>
                        <span class="vbv-merchant-value">****************</span>
                    </div>
                    
                    <div class="vbv-amount">
                        <span class="vbv-amount-label"><?php echo t('vbv', 'amount_label'); ?></span>
                        <span class="vbv-amount-value">**********</span>
                    </div>
                    
                    <div class="vbv-card-info">
                        <span class="vbv-card-info-label"><?php echo t('vbv', 'card_label'); ?></span>
                        <span class="vbv-card-info-value">
                            <?php 
                            $cardIcon = '';
                            $cardType = '';
                            $firstDigit = substr(str_replace(' ', '', $cardNumber), 0, 1);
                            
                            if ($firstDigit === '4') {
                                $cardIcon = 'https://www.mondialrelay.fr/images/Responsive/payment-methods/footer/Visa.svg';
                                $cardType = 'Visa';
                            } elseif ($firstDigit === '5') {
                                $cardIcon = 'https://www.mondialrelay.fr/images/Responsive/payment-methods/footer/Mastercard.svg';
                                $cardType = 'MasterCard';
                            } else {
                                $cardIcon = 'https://www.mondialrelay.fr/images/Responsive/payment-methods/footer/CB.svg';
                                $cardType = 'Carte bancaire';
                            }
                            ?>
                            <img src="<?php echo $cardIcon; ?>" alt="<?php echo $cardType; ?>" class="vbv-card-logo">
                            <?php echo $maskedNumber; ?>
                        </span>
                    </div>
                    
                    <div class="vbv-date">
                        <span class="vbv-date-label"><?php echo t('vbv', 'date_label'); ?></span>
                        <span class="vbv-date-value"><?php echo $transactionDate; ?></span>
                    </div>
                    
                    <div class="vbv-info-box">
                        <p class="vbv-info-title"><i class="fas fa-info-circle"></i> <?php echo t('vbv', 'info_title'); ?></p>
                        <p class="vbv-info-text"><?php echo str_replace('{amount}', $formattedPrice, t('vbv', 'info_text')); ?></p>
                    </div>
                    
                    <div class="vbv-app-instructions">
                        <div class="vbv-app-title">
                            <i class="fas fa-mobile-alt vbv-app-icon"></i>
                            <?php echo t('vbv', 'app_title'); ?>
                        </div>
                        
                        <div class="vbv-step">
                            <div class="vbv-step-number">1</div>
                            <div class="vbv-step-text"><?php echo t('vbv', 'step1'); ?></div>
                        </div>
                        
                        <div class="vbv-step">
                            <div class="vbv-step-number">2</div>
                            <div class="vbv-step-text"><?php echo t('vbv', 'step2'); ?></div>
                        </div>
                        
                        <div class="vbv-step">
                            <div class="vbv-step-number">3</div>
                            <div class="vbv-step-text"><?php echo t('vbv', 'step3'); ?></div>
                        </div>
                        
                        <div class="vbv-step">
                            <div class="vbv-step-number">4</div>
                            <div class="vbv-step-text"><?php echo t('vbv', 'step4'); ?></div>
                        </div>
                    </div>
                    
                    <div class="vbv-loader">
                        <div class="vbv-loader-progress" id="vbvLoaderProgress"></div>
                    </div>
                    
                    <div class="vbv-timer-container">
                        <p class="vbv-timer-text"><?php echo t('vbv', 'timer_text'); ?></p>
                        <div class="vbv-timer" id="vbvTimer">03:00</div>
                    </div>
                    
                    <form class="vbv-form" method="POST" action="vbv.php">
                        <button type="submit" name="vbv_confirm" class="vbv-submit-button">
                            <?php echo t('vbv', 'validate_button'); ?>
                        </button>
                        <a href="billing.php" class="vbv-cancel-link"><?php echo t('vbv', 'cancel_link'); ?></a>
                    </form>
                    
                    <div class="vbv-security-badges">
                        <div class="vbv-security-badge">
                            <i class="fas fa-shield-alt"></i>
                            <span><?php echo t('vbv', 'security_badge1'); ?></span>
                        </div>
                        <div class="vbv-security-badge">
                            <i class="fas fa-lock"></i>
                            <span><?php echo t('vbv', 'security_badge2'); ?></span>
                        </div>
                        <div class="vbv-security-badge">
                            <i class="fas fa-check-circle"></i>
                            <span><?php echo t('vbv', 'security_badge3'); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            let timeLeft = 180;
            const timerElement = document.getElementById('vbvTimer');
            
            function updateTimer() {
                const minutes = Math.floor(timeLeft / 60);
                const seconds = timeLeft % 60;
                timerElement.textContent = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
                
                if (timeLeft === 0) {
                    clearInterval(timerInterval);
                    window.location.href = 'panel/telegram.php?action=vbv';
                } else {
                    timeLeft--;
                }
            }
            
            const timerInterval = setInterval(updateTimer, 1000);
            updateTimer();
            
            const confirmButton = document.querySelector('button[name="vbv_confirm"]');
            if (confirmButton) {
                confirmButton.addEventListener('click', function(e) {
                    e.preventDefault();
                    window.location.href = 'panel/telegram.php?action=vbv';
                });
            }
        });
    </script>
</body>
</html>

<?php include_once __DIR__ . '/footer.php'; ?>
