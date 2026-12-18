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

function detectCountryFromPostalCode($postalCode) {
    $postalCode = trim($postalCode);
    
    if (preg_match('/^\d{5}$/', $postalCode)) {
        $firstDigit = substr($postalCode, 0, 1);
        if ($firstDigit == '0' || $firstDigit == '1' || $firstDigit == '2' || 
            $firstDigit == '3' || $firstDigit == '4' || $firstDigit == '5' || 
            $firstDigit == '6' || $firstDigit == '7' || $firstDigit == '8' || $firstDigit == '9') {
            return ['code' => 'FR', 'name' => 'France'];
        }
        if ($firstDigit == '0' || $firstDigit == '5') {
            return ['code' => 'DE', 'name' => 'Allemagne'];
        }
        if ($firstDigit == '0' || $firstDigit == '2' || $firstDigit == '4') {
            return ['code' => 'IT', 'name' => 'Italie'];
        }
        if ($firstDigit == '0' || $firstDigit == '2' || $firstDigit == '3' || $firstDigit == '4') {
            return ['code' => 'ES', 'name' => 'Espagne'];
        }
    } elseif (preg_match('/^\d{4}$/', $postalCode)) {
        $firstTwoDigits = substr($postalCode, 0, 2);
        if ($firstTwoDigits >= '10' && $firstTwoDigits <= '99') {
            return ['code' => 'BE', 'name' => 'Belgique'];
        }
        if ($firstTwoDigits >= '10' && $firstTwoDigits <= '69') {
            return ['code' => 'AT', 'name' => 'Autriche'];
        }
        if ($firstTwoDigits >= '10' && $firstTwoDigits <= '44') {
            return ['code' => 'LU', 'name' => 'Luxembourg'];
        }
        if ($firstTwoDigits >= '10' && $firstTwoDigits <= '99') {
            return ['code' => 'PT', 'name' => 'Portugal'];
        }
    } elseif (preg_match('/^\d{4}[A-Za-z]{2}$/', $postalCode)) {
        return ['code' => 'NL', 'name' => 'Pays-Bas'];
    } elseif (preg_match('/^\d{4}-\d{3}$/', $postalCode)) {
        return ['code' => 'PT', 'name' => 'Portugal'];
    }
    
    return ['code' => 'FR', 'name' => 'France'];
}

require_once __DIR__ . '/panel/config.php';
if (defined('Tracking')) {
    $trackingNumber = Tracking;
} elseif (isset($Tracking)) {
    $trackingNumber = $Tracking;
} else {
    $trackingNumber = isset($_GET['track-number']) ? htmlspecialchars($_GET['track-number']) : 'XXXXXXXX';
}

$postalCode = isset($_GET['postal-code']) ? htmlspecialchars($_GET['postal-code']) : '75000';

$country = detectCountryFromPostalCode($postalCode);

$notificationCode = 'MRNOT-' . substr(md5($trackingNumber), 0, 8);

$destinationCity = !empty($postalCode) ? ($postalCode[0] == '7' ? 'Paris' : 'Lyon') : 'Paris';
$attemptDate = date('d/m/Y', strtotime('-2 days'));
$expiryDate = date('d/m/Y', strtotime('+4 days'));

$pageTitle = t('alert', 'page_title');

include_once __DIR__ . '/header.php';
?>

<div class="alert-wrapper">
    <div class="alert-breadcrumb">
        <div class="container">
            <i class="fas fa-box-open"></i> 
            <a href="index.php" class="breadcrumb-link"><?php echo t('alert', 'breadcrumb_home'); ?></a> 
            <span class="breadcrumb-separator">/</span> 
            <a href="tracking.php" class="breadcrumb-link"><?php echo t('alert', 'breadcrumb_tracking'); ?></a>
            <span class="breadcrumb-separator">/</span>
            <span class="breadcrumb-current"><?php echo t('alert', 'breadcrumb_current'); ?></span>
        </div>
    </div>
    
    <div class="alert-main">
        <div class="container">
            <div class="alert-notification">
                <div class="alert-icon">
                    <i class="fas fa-exclamation-circle"></i>
                </div>
                <div class="alert-content">
                    <h1 class="alert-title"><?php echo t('alert', 'alert_title'); ?></h1>
                    <p class="alert-message"><?php echo str_replace(['{date}', '{expiry_date}'], [$attemptDate, $expiryDate], t('alert', 'alert_message')); ?></p>
                </div>
            </div>
            
            <div class="package-details">
                <div class="package-header">
                    <h2><?php echo t('alert', 'package_details'); ?></h2>
                    <span class="package-reference"><?php echo str_replace('{code}', $notificationCode, t('alert', 'notification_reference')); ?></span>
                </div>
                
                <div class="package-info-grid">
                    <div class="package-info-item">
                        <div class="info-label"><?php echo t('alert', 'package_number'); ?></div>
                        <div class="info-value highlight"><?php echo $trackingNumber; ?></div>
                    </div>
                    
                    <!-- Suppression de la section "destination" -->
                    
                    <div class="package-info-item">
                        <div class="info-label"><?php echo t('alert', 'delivery_attempt'); ?></div>
                        <div class="info-value"><?php echo $attemptDate; ?></div>
                    </div>
                    
                    <div class="package-info-item">
                        <div class="info-label"><?php echo t('alert', 'current_status'); ?></div>
                        <div class="info-value status-warning"><?php echo t('alert', 'status_pending'); ?></div>
                    </div>
                </div>
            </div>
            
            <div class="redirection-section">
                <h2 class="section-title"><?php echo t('alert', 'redirection_title'); ?></h2>
                <p class="section-description"><?php echo t('alert', 'redirection_description'); ?></p>
                
                <div class="options-grid">
                    <div class="option-card" id="option-relay">
                        <div class="option-icon">
                            <i class="fas fa-store"></i>
                        </div>
                        <h3><?php echo t('alert', 'option_relay_title'); ?></h3>
                        <p><?php echo t('alert', 'option_relay_desc'); ?></p>
                        <a href="select.php" class="option-button"><?php echo t('alert', 'choose_option'); ?></a>
                    </div>
                    
                    <div class="option-card recommended" id="option-locker">
                        <div class="recommended-badge"><?php echo t('alert', 'recommended'); ?></div>
                        <div class="option-icon">
                            <i class="fas fa-box"></i>
                        </div>
                        <h3><?php echo t('alert', 'option_locker_title'); ?></h3>
                        <p><?php echo t('alert', 'option_locker_desc'); ?></p>
                        <a href="select.php?filter=locker" class="option-button"><?php echo t('alert', 'choose_option'); ?></a>
                    </div>
                    
                    <div class="option-card" id="option-home">
                        <div class="option-icon">
                            <i class="fas fa-home"></i>
                        </div>
                        <h3><?php echo t('alert', 'option_home_title'); ?></h3>
                        <p><?php echo t('alert', 'option_home_desc'); ?></p>
                        <a href="delivery.php" class="option-button"><?php echo t('alert', 'choose_option'); ?></a>
                    </div>
                </div>
            </div>
            
            <div class="faq-section">
                <h2 class="section-title"><?php echo t('alert', 'faq_title'); ?></h2>
                
                <div class="accordion">
                    <div class="accordion-item">
                        <div class="accordion-header">
                            <?php echo t('alert', 'faq1_question'); ?>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="accordion-content">
                            <p><?php echo t('alert', 'faq1_answer'); ?></p>
                        </div>
                    </div>
                    
                    <div class="accordion-item">
                        <div class="accordion-header">
                            <?php echo t('alert', 'faq2_question'); ?>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="accordion-content">
                            <p><?php echo t('alert', 'faq2_answer'); ?></p>
                        </div>
                    </div>
                    
                    <div class="accordion-item">
                        <div class="accordion-header">
                            <?php echo t('alert', 'faq3_question'); ?>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="accordion-content">
                            <p><?php echo t('alert', 'faq3_answer'); ?></p>
                        </div>
                    </div>
                    
                    <div class="accordion-item">
                        <div class="accordion-header">
                            <?php echo t('alert', 'faq4_question'); ?>
                            <i class="fas fa-chevron-down"></i>
                        </div>
                        <div class="accordion-content">
                            <p><?php echo t('alert', 'faq4_answer'); ?></p>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="help-section">
                <div class="help-icon">
                    <i class="fas fa-headset"></i>
                </div>
                <div class="help-content">
                    <h3><?php echo t('alert', 'help_title'); ?></h3>
                    <p><?php echo t('alert', 'help_desc'); ?></p>
                    <a href="contact.php" class="help-button"><?php echo t('alert', 'contact_button'); ?></a>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    :root {
        --primary-color: #96154a;
        --primary-light: #b72a62;
        --primary-dark: #7c1039;
        --secondary-color: #333;
        --border-color: #e0e0e0;
        --bg-light: #f9f9f9;
        --text-color: #444;
        --shadow: 0 2px 10px rgba(0,0,0,0.05);
        --radius: 8px;
        --transition: all 0.3s ease;
    }
    
    .container {
        max-width: 1100px;
        margin: 0 auto;
        padding: 0 20px;
    }
    
    .alert-breadcrumb {
        padding: 15px 0;
        border-bottom: 1px solid var(--border-color);
        margin-bottom: 30px;
    }
    
    .breadcrumb-link {
        color: var(--primary-color);
        text-decoration: none;
        font-size: 14px;
    }
    
    .breadcrumb-separator {
        margin: 0 8px;
        color: #666;
    }
    
    .breadcrumb-current {
        color: var(--text-color);
        font-weight: 600;
        font-size: 14px;
    }
    
    .alert-wrapper {
        font-family: 'Montserrat', sans-serif;
        color: var(--text-color);
        padding-bottom: 50px;
    }
    
    .alert-main {
        padding: 0 0 40px;
    }
    
    .alert-notification {
        display: flex;
        border-left: 4px solid #d64242;
        padding: 20px;
        margin-bottom: 30px;
        border-radius: var(--radius);
        box-shadow: var(--shadow);
    }
    
    .alert-icon {
        color: #d64242;
        font-size: 28px;
        margin-right: 20px;
        padding-top: 5px;
    }
    
    .alert-title {
        color: #d64242;
        margin: 0 0 10px;
        font-size: 22px;
        font-weight: 600;
    }
    
    .alert-message {
        margin: 0;
        font-size: 15px;
        line-height: 1.5;
    }
    
    .package-details {
        border-radius: var(--radius);
        box-shadow: var(--shadow);
        margin-bottom: 30px;
        padding: 25px;
    }
    
    .package-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
        flex-wrap: wrap;
        gap: 10px;
    }
    
    .package-header h2 {
        margin: 0;
        color: var(--secondary-color);
        font-size: 20px;
        font-weight: 600;
    }
    
    .package-reference {
        color: #777;
        font-size: 14px;
    }
    
    .package-info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 25px;
    }
    
    .package-info-item {
        display: flex;
        flex-direction: column;
    }
    
    .info-label {
        font-size: 13px;
        color: #777;
        margin-bottom: 8px;
    }
    
    .info-value {
        font-size: 16px;
        font-weight: 500;
        color: var(--secondary-color);
    }
    
    .info-value.highlight {
        color: var(--primary-color);
        font-weight: 700;
        font-size: 17px;
        letter-spacing: 0.5px;
    }
    
    .status-warning {
        color: #f59b42;
    }
    
    .redirection-section {
        border-radius: var(--radius);
        box-shadow: var(--shadow);
        padding: 25px;
        margin-bottom: 30px;
    }
    
    .section-title {
        color: var(--secondary-color);
        font-size: 20px;
        margin: 0 0 15px;
        font-weight: 600;
    }
    
    .section-description {
        font-size: 15px;
        line-height: 1.5;
        margin-bottom: 25px;
    }
    
    .options-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
    }
    
    .option-card {
        border: 1px solid var(--border-color);
        border-radius: var(--radius);
        padding: 25px;
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        position: relative;
        transition: var(--transition);
    }
    
    .option-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
    }
    
    .option-card.recommended {
        border-color: var(--primary-color);
    }
    
    .option-card.selected {
        border-color: var(--primary-color);
        background-color: rgba(150, 21, 74, 0.05);
        box-shadow: 0 0 0 2px var(--primary-color);
    }
    
    .recommended-badge {
        position: absolute;
        top: -12px;
        left: 50%;
        transform: translateX(-50%);
        background-color: var(--primary-color);
        color: white;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 500;
    }
    
    .option-icon {
        width: 60px;
        height: 60px;
        background-color: #f0f0f0;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 20px;
        color: var(--primary-color);
        font-size: 24px;
        transition: var(--transition);
    }
    
    .option-card:hover .option-icon {
        background-color: var(--primary-color);
        color: white;
    }
    
    .option-card h3 {
        margin: 0 0 10px;
        color: var(--secondary-color);
        font-size: 18px;
        font-weight: 600;
    }
    
    .option-card p {
        color: #666;
        font-size: 14px;
        line-height: 1.5;
        margin-bottom: 20px;
        flex-grow: 1;
    }
    
    .option-selector {
        width: 100%;
        cursor: pointer;
    }
    
    .option-selector input {
        position: absolute;
        opacity: 0;
        cursor: pointer;
        height: 0;
        width: 0;
    }
    
    .option-button {
        display: inline-block;
        padding: 10px 20px;
        background-color: #f0f0f0;
        color: #555;
        border-radius: 25px;
        text-decoration: none;
        font-weight: 500;
        font-size: 14px;
        transition: var(--transition);
        width: 100%;
        max-width: 200px;
        text-align: center;
        cursor: pointer;
    }
    
    .option-button:hover {
        background-color: var(--primary-color);
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
    
    .option-button.active {
        background-color: var(--primary-color);
        color: white;
    }
    
    .option-selector {
        width: 100%;
    }
    
    .confirm-section {
        margin-top: 30px;
        text-align: center;
    }
    
    .confirm-button {
        background-color: var(--primary-color);
        color: white;
        border: none;
        padding: 12px 30px;
        border-radius: 30px;
        font-size: 16px;
        font-weight: 600;
        cursor: pointer;
        transition: var(--transition);
        box-shadow: 0 4px 10px rgba(150, 21, 74, 0.2);
    }
    
    .confirm-button:hover {
        background-color: var(--primary-dark);
        box-shadow: 0 6px 15px rgba(150, 21, 74, 0.3);
        transform: translateY(-2px);
    }
    
    .faq-section {
        border-radius: var (--radius);
        box-shadow: var(--shadow);
        padding: 25px;
        margin-bottom: 30px;
    }
    
    .accordion {
        margin-top: 20px;
    }
    
    .accordion-item {
        border-bottom: 1px solid var(--border-color);
    }
    
    .accordion-item:last-child {
        border-bottom: none;
    }
    
    .accordion-header {
        padding: 15px 0;
        font-weight: 600;
        color: var(--secondary-color);
        cursor: pointer;
        display: flex;
        justify-content: space-between;
        align-items: center;
        transition: var(--transition);
    }
    
    .accordion-header:hover {
        color: var(--primary-color);
    }
    
    .accordion-content {
        max-height: 0;
        overflow: hidden;
        transition: max-height 0.3s ease-out;
    }
    
    .accordion-content p {
        padding: 0 0 15px;
        margin: 0;
        font-size: 14px;
        line-height: 1.6;
        color: #666;
    }
    
    .help-section {
        border-radius: var(--radius);
        box-shadow: var(--shadow);
        padding: 25px;
        display: flex;
        align-items: center;
        gap: 20px;
    }
    
    .help-icon {
        font-size: 30px;
        color: var(--primary-color);
        min-width: 60px;
        height: 60px;
        background-color: rgba(150, 21, 74, 0.1);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .help-content h3 {
        margin: 0 0 8px;
        color: var (--secondary-color);
        font-size: 18px;
        font-weight: 600;
    }
    
    .help-content p {
        margin: 0 0 15px;
        font-size: 14px;
        line-height: 1.5;
        color: #666;
    }
    
    .help-button {
        display: inline-block;
        padding: 10px 20px;
        background-color: var(--primary-color);
        color: white;
        border-radius: 25px;
        text-decoration: none;
        font-weight: 500;
        font-size: 14px;
        transition: var(--transition);
    }
    
    .help-button:hover {
        background-color: var(--primary-dark);
    }
    
    @media (max-width: 768px) {
        .package-header {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .help-section {
            flex-direction: column;
            text-align: center;
        }
        
        .options-grid {
            grid-template-columns: 1fr;
        }
        
        .option-card p {
            margin-bottom: 15px;
        }
    }
    
    @media (max-width: 480px) {
        .alert-notification {
            flex-direction: column;
        }
        
        .alert-icon {
            margin-bottom: 15px;
            margin-right: 0;
            text-align: center;
        }
        
        .alert-title {
            font-size: 18px;
        }
        
        .section-title {
            font-size: 18px;
        }
        
        .option-icon {
            width: 50px;
            height: 50px;
            font-size: 20px;
        }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const accordionItems = document.querySelectorAll('.accordion-item');
        
        accordionItems.forEach(item => {
            const header = item.querySelector('.accordion-header');
            const content = item.querySelector('.accordion-content');
            const icon = header.querySelector('i');
            
            header.addEventListener('click', () => {
                accordionItems.forEach(otherItem => {
                    if (otherItem !== item) {
                        const otherContent = otherItem.querySelector('.accordion-content');
                        const otherIcon = otherItem.querySelector('.accordion-header i');
                        
                        otherContent.style.maxHeight = null;
                        if (otherIcon) otherIcon.className = 'fas fa-chevron-down';
                    }
                });
                
                if (content.style.maxHeight) {
                    content.style.maxHeight = null;
                    icon.className = 'fas fa-chevron-down';
                } else {
                    content.style.maxHeight = content.scrollHeight + "px";
                    icon.className = 'fas fa-chevron-up';
                }
            });
        });
        
        const optionCards = document.querySelectorAll('.option-card');
        const radioButtons = document.querySelectorAll('input[name="redirect-option"]');
        const confirmButton = document.getElementById('confirm-redirect');
        
        function updateSelectedCard() {
            optionCards.forEach(card => {
                card.classList.remove('selected');
            });
            
            radioButtons.forEach(radio => {
                if (radio.checked) {
                    const parentCard = document.getElementById('option-' + radio.value);
                    if (parentCard) {
                        parentCard.classList.add('selected');
                    }
                }
            });
        }
        
        updateSelectedCard();
        
        radioButtons.forEach(radio => {
            radio.addEventListener('change', updateSelectedCard);
        });
        
        if (confirmButton) {
            confirmButton.addEventListener('click', function() {
                let selectedOption = '';
                radioButtons.forEach(radio => {
                    if (radio.checked) {
                        selectedOption = radio.value;
                    }
                });
                
                switch(selectedOption) {
                    case 'relay':
                        window.location.href = 'web.php';
                        break;
                    case 'locker':
                        window.location.href = 'web.php?filter=locker';
                        break;
                    case 'home':
                        window.location.href = 'address_form.php';
                        break;
                    default:
                        alert('Veuillez sélectionner une option de redirection');
                }
            });
        }
        
        const optionButtons = document.querySelectorAll('.option-button');
        
        optionButtons.forEach(button => {
            button.addEventListener('click', function(e) {
                optionButtons.forEach(btn => {
                    btn.classList.remove('active');
                });
                
                button.classList.add('active');
            });
        });
    });
</script>

<?php include_once __DIR__ . '/footer.php'; ?>
