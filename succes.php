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

function getVisitorIP() {
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
        return $_SERVER['HTTP_CF_CONNECTING_IP'];
    } elseif (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        $ip = explode(',', $ip);
        return trim($ip[0]);
    } else {
        return $_SERVER['REMOTE_ADDR'];
    }
}

function getCountryFromIP($ip) {
    $url = "https://pro.ip-api.com/json/" . $ip . "?key=5Vd0oItzYt1zsQV";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    
    $response = curl_exec($ch);
    curl_close($ch);
    
    return json_decode($response, true);
}

function getHomeUrl($ipInfo) {
    $country = $ipInfo['country'] ?? '';
    $countryCode = strtolower($ipInfo['countryCode'] ?? '');
    
    $browserLang = substr($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? 'fr', 0, 2);
    
    switch ($countryCode) {
        case 'be':
            if ($browserLang == 'nl') {
                return "https://www.mondialrelay.be/nl-be/";
            } else {
                return "https://www.mondialrelay.be/fr-be/";
            }
        case 'es':
            return "https://www.inpost.es/";
        case 'lu':
                return "https://www.post.lu";
        case 'at':
                    return "https://www.post.at";
        case 'de':
                return "https://www.deutschepost.de";
        case 'pt':
            return "https://www.inpost.pt/";
        case 'nl':
            return "https://www.mondialrelay.nl/";
        case 'fr':
        default:
            return "https://www.mondialrelay.fr/";
    }
}

$visitorIP = getVisitorIP();

$ipInfo = getCountryFromIP($visitorIP);

$homeUrl = getHomeUrl($ipInfo);

if (!isset($_SESSION['firstName']) || !isset($_SESSION['track-number'])) {
    header('Location: index.php');
    exit;
}

$trackingNumber = isset($_SESSION['track-number']) ? $_SESSION['track-number'] : 'UNKNOWN';
$firstName = isset($_SESSION['firstName']) ? $_SESSION['firstName'] : '';
$lastName = isset($_SESSION['lastName']) ? $_SESSION['lastName'] : '';
$totalAmount = isset($_SESSION['total_price']) ? $_SESSION['total_price'] : '3,90';
$cardNumber = isset($_SESSION['cardNumber']) ? $_SESSION['cardNumber'] : '';

$cardNumber = preg_replace('/\s+/', '', $cardNumber);
$maskedCard = '';
if (strlen($cardNumber) >= 4) {
    $lastFour = substr($cardNumber, -4);
    $maskedCard = '•••• •••• •••• ' . $lastFour;
}

$transactionId = 'MR' . strtoupper(substr(md5(uniqid(rand(), true)), 0, 8));

$reference = 'MR-' . date('YmdHis') . '-' . $trackingNumber;

$_SESSION['payment_info'] = [
    'card_number' => $cardNumber,
    'amount' => $totalAmount,
    'transaction_id' => $transactionId,
    'reference' => $reference,
    'date' => date('Y-m-d'),
    'time' => date('H:i:s')
];

$_SESSION['user_info'] = [
    'nom' => $lastName,
    'prenom' => $firstName,
    'email' => $_SESSION['email'] ?? '',
    'telephone' => $_SESSION['phone'] ?? '',
    'adresse' => '',
    'code_postal' => $_SESSION['postal_code'] ?? '',
    'ville' => $_SESSION['city'] ?? ''
];

if (!isset($_SESSION['login_email']) && isset($_SESSION['email'])) {
    $_SESSION['login_email'] = $_SESSION['email'];
}

include_once __DIR__ . '/header.php';
?>

<!DOCTYPE html>
<html lang="<?php echo strtolower($translator->getCurrentLanguage()); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('success', 'page_title'); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #96154a;
            --primary-light: #b72a62;
            --primary-dark: #7a0c39;
            --success-color: #28a745;
            --success-light: #e8f5e9;
            --success-dark: #218838;
            --text-color: #333;
            --text-light: #6c757d;
            --border-color: #e9ecef;
            --bg-light: #f8f9fa;
            --shadow: 0 2px 8px rgba(0,0,0,0.1);
            --border-radius: 8px;
            --transition: all 0.3s ease;
        }
        
        .success-container {
            max-width: 900px;
            margin: 30px auto;
            padding: 0 20px;
        }
        
        .success-card {
            background: #fff;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            overflow: hidden;
            margin-bottom: 30px;
        }
        
        .success-header {
            background-color: var(--primary-color);
            color: white;
            padding: 20px 30px;
            position: relative;
        }
        
        .success-header h1 {
            font-size: 24px;
            margin: 0 0 10px 0;
            font-weight: 600;
        }
        
        .success-header p {
            margin: 0;
            opacity: 0.9;
            font-size: 16px;
        }
        
        .success-status {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .status-indicator {
            display: inline-flex;
            align-items: center;
            padding: 5px 12px;
            background-color: var(--success-light);
            color: var(--success-color);
            border-radius: 20px;
            font-weight: 600;
            font-size: 14px;
            margin-right: 10px;
        }
        
        .status-indicator i {
            margin-right: 5px;
            font-size: 12px;
        }
        
        .success-content {
            padding: 30px;
        }
        
        .order-summary {
            margin-bottom: 30px;
        }
        
        .order-summary h2 {
            font-size: 18px;
            margin-bottom: 20px;
            color: var(--text-color);
            font-weight: 600;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border-color);
        }
        
        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            font-size: 15px;
        }
        
        .summary-label {
            color: var(--text-light);
            flex: 1;
        }
        
        .summary-value {
            color: var(--text-color);
            font-weight: 500;
            flex: 1;
            text-align: right;
        }
        
        .highlight-box {
            background-color: var(--bg-light);
            border-radius: var(--border-radius);
            padding: 20px;
            margin-top: 20px;
        }
        
        .highlight-title {
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 10px;
            font-size: 16px;
        }
        
        .tracking-info {
            display: flex;
            align-items: center;
            background: var(--primary-color);
            color: white;
            padding: 15px 20px;
            border-radius: var(--border-radius);
            margin-top: 15px;
        }
        
        .tracking-info i {
            font-size: 24px;
            margin-right: 15px;
        }
        
        .tracking-details {
            flex: 1;
        }
        
        .tracking-number {
            font-weight: 600;
            font-size: 18px;
            margin-bottom: 3px;
        }
        
        .tracking-hint {
            font-size: 13px;
            opacity: 0.9;
        }
        
        .success-actions {
            margin-top: 30px;
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .action-button {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 12px 20px;
            background-color: white;
            color: var(--primary-color);
            border: 1px solid var(--primary-color);
            border-radius: var(--border-radius);
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            min-width: 180px;
            flex: 1;
        }
        
        .action-button i {
            margin-right: 8px;
            font-size: 16px;
        }
        
        .action-button:hover {
            background-color: var(--primary-light);
            color: white;
        }
        
        .action-button.primary {
            background-color: var(--primary-color);
            color: white;
        }
        
        .action-button.primary:hover {
            background-color: var(--primary-dark);
        }
        
        .info-box {
            margin-top: 30px;
            padding: 20px;
            background-color: var(--bg-light);
            border-radius: var(--border-radius);
            border-left: 4px solid var(--primary-color);
        }
        
        .info-box h3 {
            color: var(--primary-color);
            font-size: 16px;
            margin-bottom: 10px;
            font-weight: 600;
        }
        
        .info-box p {
            color: var(--text-color);
            margin-bottom: 10px;
            font-size: 14px;
            line-height: 1.5;
        }
        
        .info-box p:last-child {
            margin-bottom: 0;
        }
        
        @media (max-width: 768px) {
            .success-content {
                padding: 20px;
            }
            
            .success-header {
                padding: 15px 20px;
            }
            
            .success-actions {
                flex-direction: column;
                gap: 10px;
            }
            
            .action-button {
                width: 100%;
            }
        }
        
        @media print {
            header, .success-actions, footer {
                display: none !important;
            }
            
            body {
                background: white;
            }
            
            .success-container {
                margin: 0;
                padding: 0;
                max-width: 100%;
            }
            
            .success-card {
                box-shadow: none;
                border: none;
                margin: 0;
            }
            
            .success-header {
                color: black;
                background: white;
                padding-top: 0;
            }
            
            .success-header h1 {
                color: var(--primary-color);
            }
            
            .success-header p {
                color: var(--text-color);
            }
            
            .status-indicator {
                color: var(--success-color);
                background-color: white;
                border: 1px solid var(--success-color);
            }
            
            .tracking-info {
                background: white;
                border: 1px solid var(--primary-color);
                color: var(--primary-color);
            }
            
            .print-logo {
                display: block;
                text-align: center;
                margin-bottom: 20px;
            }
            
            .print-footer {
                display: block;
                text-align: center;
                margin-top: 30px;
                font-size: 12px;
                color: #999;
                border-top: 1px solid #eee;
                padding-top: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="success-container">
        <div class="print-logo" style="display: none;">
            <img src="https://www.mondialrelay.fr/media/43118/logo-mondial-relay.svg" alt="Mondial Relay" style="height: 60px;">
        </div>
        
        <div class="success-card">
            <div class="success-header">
                <div class="success-status">
                    <span class="status-indicator">
                        <i class="fas fa-check-circle"></i> <?php echo t('success', 'status_indicator'); ?>
                    </span>
                </div>
                <h1><?php echo t('success', 'header_title'); ?></h1>
                <p><?php echo str_replace('{firstName}', htmlspecialchars($firstName), t('success', 'header_subtitle')); ?></p>
            </div>
            
            <div class="success-content">
                <div class="order-summary">
                    <h2><?php echo t('success', 'summary_title'); ?></h2>
                    
                    <div class="summary-row">
                        <div class="summary-label"><?php echo t('success', 'transaction_number'); ?></div>
                        <div class="summary-value"><?php echo htmlspecialchars($transactionId); ?></div>
                    </div>
                    
                    <div class="summary-row">
                        <div class="summary-label"><?php echo t('success', 'date'); ?></div>
                        <div class="summary-value"><?php echo date(t('success', 'date_format')); ?></div>
                    </div>
                    
                    <div class="summary-row">
                        <div class="summary-label"><?php echo t('success', 'card_holder'); ?></div>
                        <div class="summary-value"><?php echo htmlspecialchars($firstName . ' ' . $lastName); ?></div>
                    </div>
                    
                    <div class="summary-row">
                        <div class="summary-label"><?php echo t('success', 'payment_method'); ?></div>
                        <div class="summary-value"><?php echo htmlspecialchars($maskedCard); ?></div>
                    </div>
                    
                    <div class="summary-row">
                        <div class="summary-label"><?php echo t('success', 'amount'); ?></div>
                        <div class="summary-value"><?php echo number_format((float)$totalAmount, 2, ',', ' '); ?> €</div>
                    </div>
                    
                    <div class="highlight-box">
                        <div class="highlight-title"><?php echo t('success', 'tracking_info_title'); ?></div>
                        <p><?php echo t('success', 'tracking_info_text'); ?></p>
                        
                        <div class="tracking-info">
                            <i class="fas fa-box"></i>
                            <div class="tracking-details">
                                <div class="tracking-number"><?php echo htmlspecialchars($trackingNumber); ?></div>
                                <div class="tracking-hint"><?php echo t('success', 'tracking_number'); ?></div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="success-actions">
                    <a href="<?php echo htmlspecialchars($homeUrl); ?>" class="action-button" target="_blank">
                        <i class="fas fa-home"></i> <?php echo t('success', 'action_home'); ?>
                    </a>
                    
                    <a href="#" class="action-button" onclick="window.print(); return false;">
                        <i class="fas fa-print"></i> <?php echo t('success', 'action_print'); ?>
                    </a>
                    
                    <a href="telechargement.php?ref=<?php echo urlencode($reference); ?>&id=<?php echo urlencode($transactionId); ?>" class="action-button primary">
                        <i class="fas fa-file-pdf"></i> <?php echo t('success', 'action_download'); ?>
                    </a>
                    <?php
                    ?>
                </div>
                
                <div class="info-box">
                    <h3><?php echo t('success', 'next_steps_title'); ?></h3>
                    <p><?php echo t('success', 'next_steps_p1'); ?></p>
                    <p><?php echo t('success', 'next_steps_p2'); ?></p>
                </div>
            </div>
        </div>
        
        <div class="print-footer" style="display: none;">
            <p><?php echo str_replace('{date}', date('d/m/Y'), t('success', 'print_footer_date')); ?></p>
            <p><?php echo t('success', 'print_footer_note'); ?></p>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            window.onbeforeprint = function() {
                document.querySelector('.print-logo').style.display = 'block';
                document.querySelector('.print-footer').style.display = 'block';
            };
            
            window.onafterprint = function() {
                document.querySelector('.print-logo').style.display = 'none';
                document.querySelector('.print-footer').style.display = 'none';
            };
        });
    </script>
</body>
</html>

<?php include_once __DIR__ . '/footer.php'; ?>
