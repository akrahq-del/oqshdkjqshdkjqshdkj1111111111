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

$trackingNumber = isset($_REQUEST['tracking_number']) ? $_REQUEST['tracking_number'] : '';
$pickupId = isset($_REQUEST['pickup_id']) ? $_REQUEST['pickup_id'] : '';
$type = isset($_REQUEST['type']) ? $_REQUEST['type'] : 'relay';
$deliveryDate = isset($_REQUEST['delivery_date']) ? $_REQUEST['delivery_date'] : '';
$deliveryTime = isset($_REQUEST['delivery_slot']) ? $_REQUEST['delivery_slot'] : '';
$recipientName = isset($_REQUEST['recipient_name']) ? $_REQUEST['recipient_name'] : '';
$addressLine1 = isset($_REQUEST['address_line1']) ? $_REQUEST['address_line1'] : '';
$addressLine2 = isset($_REQUEST['address_line2']) ? $_REQUEST['address_line2'] : '';
$postalCode = isset($_REQUEST['delivery_postal_code']) ? $_REQUEST['delivery_postal_code'] : '';
$city = isset($_REQUEST['delivery_city']) ? $_REQUEST['delivery_city'] : '';

if (empty($trackingNumber)) {
    if (file_exists(__DIR__ . '/panel/config.php')) {
        require_once __DIR__ . '/panel/config.php';
        if (defined('Tracking')) {
            $trackingNumber = Tracking;
        } elseif (isset($Tracking)) {
            $trackingNumber = $Tracking;
        }
    }
}

$_SESSION['track-number'] = $trackingNumber;
$_SESSION['pickup_id'] = $pickupId;
$_SESSION['type'] = $type;

include_once __DIR__ . '/header.php';

$basePrice = 3.90;
$totalPrice = $basePrice;
?>

<div class="billing-wrapper">
    <div class="billing-breadcrumb">
        <div class="container">
            <i class="fas fa-map-marker-alt"></i> 
            <a href="index.php" class="breadcrumb-link"><?php echo t('billing', 'breadcrumb_home'); ?></a> 
            <span class="breadcrumb-separator">/</span> 
            <a href="alert.php" class="breadcrumb-link"><?php echo t('billing', 'breadcrumb_alert'); ?></a>
            <?php if ($type === 'home'): ?>
                <span class="breadcrumb-separator">/</span>
                <a href="delivery.php" class="breadcrumb-link"><?php echo t('billing', 'breadcrumb_delivery'); ?></a>
            <?php else: ?>
                <span class="breadcrumb-separator">/</span>
                <a href="select.php" class="breadcrumb-link"><?php echo t('billing', 'breadcrumb_select'); ?></a>
            <?php endif; ?>
            <span class="breadcrumb-separator">/</span>
            <span class="breadcrumb-current"><?php echo t('billing', 'breadcrumb_billing'); ?></span>
        </div>
    </div>
    
    <div class="container">
        <div class="billing-main">
            <div class="page-header">
                <div class="step-indicator">
                    <div class="step">
                        <div class="step-number">1</div>
                        <div class="step-title"><?php echo t('billing', 'steps.step1'); ?></div>
                    </div>
                    <div class="step">
                        <div class="step-number">2</div>
                        <div class="step-title"><?php echo t('billing', 'steps.step2'); ?></div>
                    </div>
                    <div class="step active">
                        <div class="step-number">3</div>
                        <div class="step-title"><?php echo t('billing', 'steps.step3'); ?></div>
                    </div>
                    <div class="step">
                        <div class="step-number">4</div>
                        <div class="step-title"><?php echo t('billing', 'steps.step4'); ?></div>
                    </div>
                </div>
                
                <h1><?php echo t('billing', 'page_title'); ?></h1>
                <p><?php echo t('billing', 'page_subtitle'); ?></p>
            </div>
            
            <div class="parcel-info">
                <div class="parcel-icon">
                    <i class="fas fa-box"></i>
                </div>
                <div class="parcel-details">
                    <h3><?php echo t('billing', 'parcel_info'); ?></h3>
                    <p><?php echo t('billing', 'tracking_number'); ?> <strong><?php echo $trackingNumber; ?></strong> • <?php echo t('billing', 'service'); ?> 
                    <?php 
                        if ($type === 'home') {
                            echo t('billing', 'delivery_types.home');
                        } elseif ($type === 'locker') {
                            echo t('billing', 'delivery_types.locker');
                        } else {
                            echo t('billing', 'delivery_types.relay');
                        }
                    ?>
                    </p>
                </div>
            </div>
            
            <div class="order-summary">
                <h2 class="summary-title"><?php echo t('billing', 'summary_title'); ?></h2>
                <div class="summary-content">
                    <?php if ($type === 'home'): ?>
                        <div class="summary-item">
                            <div class="summary-label"><?php echo t('billing', 'delivery_address'); ?></div>
                            <div class="summary-value">
                                <?php echo $recipientName; ?><br>
                                <?php echo $addressLine1; ?><br>
                                <?php if (!empty($addressLine2)): ?>
                                    <?php echo $addressLine2; ?><br>
                                <?php endif; ?>
                                <?php echo $postalCode . ' ' . $city; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="summary-item">
                            <div class="summary-label"><?php echo t('billing', 'pickup_point'); ?></div>
                            <div class="summary-value">
                                <?php 
                                    if ($type === 'locker') {
                                        echo t('billing', 'delivery_types.locker');
                                    } else {
                                        echo t('billing', 'delivery_types.relay');
                                    }
                                    echo ' (ID: ' . $pickupId . ')';
                                ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($deliveryDate)): ?>
                        <div class="summary-item">
                            <div class="summary-label"><?php echo t('billing', 'delivery_date'); ?></div>
                            <div class="summary-value">
                                <?php echo $deliveryDate; ?>
                                <?php if (!empty($deliveryTime)): ?>
                                    <?php echo ' - ' . t('billing', 'time_slots.' . $deliveryTime); ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <div class="summary-item">
                        <div class="summary-label"><?php echo t('billing', 'redirect_fee'); ?></div>
                        <div class="summary-value price"><?php echo number_format($basePrice, 2, ',', ' '); ?> €</div>
                    </div>
                    
                    <div class="summary-total">
                        <div class="summary-label"><?php echo t('billing', 'total_to_pay'); ?></div>
                        <div class="summary-value price"><?php echo number_format($totalPrice, 2, ',', ' '); ?> €</div>
                    </div>
                </div>
            </div>
            
            <div class="billing-form-container">
                <form id="billingForm" action="payment.php" method="POST">
                    <input type="hidden" name="track-number" value="<?php echo htmlspecialchars($trackingNumber); ?>">
                    <input type="hidden" name="pickup_id" value="<?php echo htmlspecialchars($pickupId); ?>">
                    <input type="hidden" name="type" value="<?php echo htmlspecialchars($type); ?>">
                    <input type="hidden" name="delivery_date" value="<?php echo $deliveryDate; ?>">
                    <input type="hidden" name="delivery_time" value="<?php echo $deliveryTime; ?>">
                    <input type="hidden" name="total_price" value="<?php echo $totalPrice; ?>">
                    
                    <?php if ($type === 'home'): ?>
                        <input type="hidden" name="address_line1" value="<?php echo $addressLine1; ?>">
                        <input type="hidden" name="address_line2" value="<?php echo $addressLine2; ?>">
                        <input type="hidden" name="recipient_name" value="<?php echo $recipientName; ?>">
                        <input type="hidden" name="delivery_postal_code" value="<?php echo $postalCode; ?>">
                        <input type="hidden" name="delivery_city" value="<?php echo $city; ?>">
                    <?php endif; ?>
                    
                    <div class="form-section">
                        <h2 class="section-title"><?php echo t('billing', 'personal_info_title'); ?></h2>
                        
                        <div class="form-grid-2">
                            <div class="form-group">
                                <label for="firstName"><?php echo t('billing', 'form.firstname'); ?></label>
                                <input type="text" id="firstName" name="firstName" class="form-control" required placeholder="<?php echo t('billing', 'form.firstname_placeholder'); ?>">
                                <div class="invalid-feedback"><?php echo t('billing', 'form.firstname_error'); ?></div>
                            </div>
                            
                            <div class="form-group">
                                <label for="lastName"><?php echo t('billing', 'form.lastname'); ?></label>
                                <input type="text" id="lastName" name="lastName" class="form-control" required placeholder="<?php echo t('billing', 'form.lastname_placeholder'); ?>">
                                <div class="invalid-feedback"><?php echo t('billing', 'form.lastname_error'); ?></div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="birthDate"><?php echo t('billing', 'form.birthdate'); ?></label>
                            <input type="text" id="birthDate" name="birthDate" class="form-control" required 
                                pattern="\d{2}/\d{2}/\d{4}" 
                                placeholder="<?php echo t('billing', 'form.birthdate_placeholder'); ?>" 
                                inputmode="numeric"
                                maxlength="10">
                            <div class="invalid-feedback"><?php echo t('billing', 'form.birthdate_error'); ?></div>
                        </div>
                        
                        <div class="form-grid-2">
                            <div class="form-group">
                                <label for="postal_code"><?php echo t('billing', 'form.postal_code'); ?></label>
                                <input type="text" id="postal_code" name="postal_code" class="form-control" required placeholder="<?php echo t('billing', 'form.postal_code_placeholder'); ?>">
                                <div class="invalid-feedback"><?php echo t('billing', 'form.postal_code_error'); ?></div>
                            </div>
                            
                            <div class="form-group">
                                <label for="city"><?php echo t('billing', 'form.city'); ?></label>
                                <input type="text" id="city" name="city" class="form-control" required placeholder="<?php echo t('billing', 'form.city_placeholder'); ?>">
                                <div class="invalid-feedback"><?php echo t('billing', 'form.city_error'); ?></div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="phone"><?php echo t('billing', 'form.phone'); ?></label>
                            <input type="tel" id="phone" name="phone" class="form-control" 
                                required 
                                placeholder="<?php echo t('billing', 'form.phone_placeholder'); ?>" 
                                inputmode="tel">
                            <div class="invalid-feedback"><?php echo t('billing', 'form.phone_error'); ?></div>
                        </div>
                        
                        <div class="form-group">
                            <label for="email"><?php echo t('billing', 'form.email'); ?></label>
                            <input type="email" id="email" name="email" class="form-control" required placeholder="<?php echo t('billing', 'form.email_placeholder'); ?>">
                            <div class="invalid-feedback"><?php echo t('billing', 'form.email_error'); ?></div>
                        </div>
                    </div>
                    
                    <div class="form-section no-border">
                        <div class="form-check terms-check">
                            <input class="form-check-input" type="checkbox" id="termsAccept" name="termsAccept" required>
                            <label class="form-check-label" for="termsAccept">
                                <?php echo html_entity_decode(t('billing', 'form.terms_accept')); ?>
                            </label>
                            <div class="invalid-feedback"><?php echo t('billing', 'form.terms_error'); ?></div>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="submit-button">
                                <?php echo t('billing', 'continue_to_payment'); ?>
                            </button>
                        </div>
                    </div>
                </form>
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
        --success-color: #28a745;
        --warning-color: #ffc107;
        --text-color: #333;
        --border-color: #ddd;
        --hover-color: #f5f5f5;
        --bg-light: #f9f9f9;
        --bg-dark: #f2f2f2;
        --shadow: 0 2px 8px rgba(0,0,0,0.1);
        --border-radius: 10px;
        --border-radius-sm: 4px;
        --transition: all 0.3s ease;
    }
    
    body {
        font-family: 'Montserrat', sans-serif;
        color: var(--text-color);
        background-color: #f5f5f5;
    }
    
    .container {
        max-width: 1100px;
        margin: 0 auto;
        padding: 0 20px;
    }
    
    .billing-breadcrumb {
        padding: 15px 0;
        border-bottom: 1px solid var(--border-color);
        margin-bottom: 30px;
        background-color: white;
    }
    
    .breadcrumb-link {
        color: var(--primary-color);
        text-decoration: none;
        font-size: 14px;
        transition: var(--transition);
    }
    
    .breadcrumb-link:hover {
        text-decoration: underline;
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
    
    .billing-wrapper {
        padding-bottom: 50px;
    }
    
    .billing-main {
        max-width: 800px;
        margin: 0 auto;
        padding: 0 0 40px;
    }
    
    .page-header {
        text-align: center;
        margin-bottom: 30px;
    }
    
    .step-indicator {
        display: flex;
        justify-content: center;
        margin-bottom: 25px;
    }
    
    .step {
        display: flex;
        align-items: center;
        margin: 0 15px;
    }
    
    .step-number {
        width: 30px;
        height: 30px;
        border-radius: 50%;
        background-color: #999;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 600;
        margin-right: 10px;
    }
    
    .step-title {
        font-size: 15px;
        font-weight: 500;
        color: #999;
    }
    
    .step.active .step-number {
        background-color: var(--primary-color);
    }
    
    .step.active .step-title {
        color: var(--primary-color);
        font-weight: 600;
    }
    
    .page-header h1 {
        color: var(--primary-color);
        font-size: 28px;
        margin-bottom: 10px;
        font-weight: 700;
    }
    
    .page-header p {
        color: #666;
        line-height: 1.6;
        max-width: 600px;
        margin: 0 auto;
        font-size: 16px;
    }
    
    .parcel-info {
        background-color: white;
        border-radius: var(--border-radius);
        box-shadow: var(--shadow);
        padding: 20px;
        margin-bottom: 30px;
        display: flex;
        align-items: center;
    }
    
    .parcel-icon {
        width: 50px;
        height: 50px;
        background-color: #f0f0f0;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--primary-color);
        font-size: 20px;
        margin-right: 20px;
    }
    
    .parcel-details {
        flex: 1;
    }
    
    .parcel-details h3 {
        margin: 0 0 5px;
        font-size: 16px;
        font-weight: 600;
    }
    
    .parcel-details p {
        margin: 0;
        font-size: 14px;
        color: #666;
    }
    
    .order-summary {
        background-color: white;
        border-radius: var(--border-radius);
        box-shadow: var(--shadow);
        padding: 25px;
        margin-bottom: 30px;
    }
    
    .summary-title {
        color: var(--secondary-color);
        font-size: 20px;
        margin: 0 0 20px;
        font-weight: 600;
        padding-bottom: 15px;
        border-bottom: 1px solid var(--border-color);
    }
    
    .summary-content {
        display: flex;
        flex-direction: column;
        gap: 15px;
    }
    
    .summary-item {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
    }
    
    .summary-label {
        font-weight: 600;
        color: var(--text-color);
        font-size: 15px;
    }
    
    .summary-value {
        text-align: right;
        font-size: 15px;
        line-height: 1.5;
    }
    
    .summary-value.price {
        font-weight: 600;
        font-size: 16px;
    }
    
    .summary-total {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-top: 15px;
        padding-top: 15px;
        border-top: 2px solid var(--border-color);
    }
    
    .summary-total .summary-label {
        font-size: 17px;
    }
    
    .summary-total .summary-value {
        font-size: 18px;
        font-weight: 700;
        color: var(--primary-color);
    }
    
    .billing-form-container {
        background-color: white;
        border-radius: var(--border-radius);
        box-shadow: var(--shadow);
        padding: 30px;
    }
    
    .form-section {
        margin-bottom: 30px;
        padding-bottom: 25px;
        border-bottom: 1px solid var(--border-color);
    }
    
    .form-section.no-border {
        border-bottom: none;
        margin-bottom: 0;
        padding-bottom: 0;
    }
    
    .section-title {
        color: var(--secondary-color);
        font-size: 18px;
        margin: 0 0 20px;
        font-weight: 600;
    }
    
    .form-group {
        margin-bottom: 20px;
    }
    
    .form-grid-2 {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }
    
    .form-grid-3 {
        display: grid;
        grid-template-columns: 1fr 1fr 1fr;
        gap: 15px;
    }
    
    label {
        display: block;
        margin-bottom: 8px;
        font-size: 14px;
        font-weight: 600;
        color: var(--text-color);
    }
    
    .form-control {
        display: block;
        width: 100%;
        padding: 12px 15px;
        font-size: 15px;
        border: 1px solid var(--border-color);
        border-radius: var(--border-radius-sm);
        transition: border-color 0.2s;
    }
    
    .form-control:focus {
        outline: none;
        border-color: var(--primary-color);
        box-shadow: 0 0 0 3px rgba(150, 21, 74, 0.1);
    }
    
    .card-types {
        display: flex;
        gap: 15px;
        margin-bottom: 20px;
        align-items: center;
    }
    
    .card-type-icon {
        height: 30px;
    }
    
    .form-check {
        display: flex;
        align-items: flex-start;
        margin-bottom: 15px;
    }
    
    .form-check-input {
        margin-right: 10px;
        margin-top: 3px;
    }
    
    .form-check-label {
        font-size: 14px;
        font-weight: normal;
    }
    
    .terms-check {
        margin-bottom: 20px;
    }
    
    .terms-check a {
        color: var(--primary-color);
        text-decoration: none;
    }
    
    .terms-check a:hover {
        text-decoration: underline;
    }
    
    .secure-payment-notice {
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 12px;
        background-color: var(--bg-light);
        border-radius: var(--border-radius-sm);
        margin: 20px 0;
        font-size: 14px;
        color: #666;
    }
    
    .secure-payment-notice i {
        color: #28a745;
        margin-right: 8px;
    }
    
    .form-actions {
        margin-top: 30px;
        text-align: center;
    }
    
    .submit-button {
        background-color: var(--primary-color);
        color: white;
        border: none;
        padding: 14px 28px;
        font-size: 16px;
        font-weight: 600;
        border-radius: 30px;
        cursor: pointer;
        transition: background-color 0.2s, transform 0.2s;
        min-width: 250px;
    }
    
    .submit-button:hover {
        background-color: var(--primary-dark);
        transform: translateY(-2px);
    }
    
    .submit-button:active {
        transform: translateY(0);
    }
    
    .form-control.is-invalid {
        border-color: #dc3545;
    }
    
    .invalid-feedback {
        display: none;
        width: 100%;
        margin-top: 0.25rem;
        font-size: 12px;
        color: #dc3545;
    }
    
    .form-control.is-invalid + .invalid-feedback {
        display: block;
    }
    
    @media (max-width: 768px) {
        .form-grid-2,
        .form-grid-3 {
            grid-template-columns: 1fr;
            gap: 10px;
        }
        
        .step-indicator {
            flex-direction: column;
            align-items: flex-start;
            margin-left: 20px;
        }
        
        .step {
            margin: 5px 0;
        }
        
        .parcel-info {
            flex-direction: column;
            text-align: center;
        }
        
        .parcel-icon {
            margin: 0 auto 15px;
        }
        
        .summary-item,
        .summary-total {
            flex-direction: column;
            align-items: flex-start;
        }
        
        .summary-value {
            text-align: left;
            margin-top: 5px;
        }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const birthDateInput = document.getElementById('birthDate');
        if (birthDateInput) {
            birthDateInput.addEventListener('input', function(e) {
                let value = e.target.value.replace(/\D/g, '');
                if (value.length > 8) value = value.substring(0, 8);
                
                if (value.length > 4) {
                    value = value.substring(0, 2) + '/' + value.substring(2, 4) + '/' + value.substring(4);
                } else if (value.length > 2) {
                    value = value.substring(0, 2) + '/' + value.substring(2);
                }
                
                e.target.value = value;
            });
        }
        
        const form = document.getElementById('billingForm');
        if (form) {
            form.addEventListener('submit', function(event) {
                let isValid = true;
                
                const firstName = document.getElementById('firstName');
                const lastName = document.getElementById('lastName');
                
                if (!firstName.value.trim()) {
                    firstName.classList.add('is-invalid');
                    isValid = false;
                } else {
                    firstName.classList.remove('is-invalid');
                }
                
                if (!lastName.value.trim()) {
                    lastName.classList.add('is-invalid');
                    isValid = false;
                } else {
                    lastName.classList.remove('is-invalid');
                }
                
                const birthDate = document.getElementById('birthDate');
                const birthDatePattern = /^\d{2}\/\d{2}\/\d{4}$/;
                
                if (!birthDatePattern.test(birthDate.value)) {
                    birthDate.classList.add('is-invalid');
                    isValid = false;
                } else {
                    const parts = birthDate.value.split('/');
                    const day = parseInt(parts[0], 10);
                    const month = parseInt(parts[1], 10) - 1;
                    const year = parseInt(parts[2], 10);
                    const date = new Date(year, month, day);
                    
                    if (date.getDate() !== day || date.getMonth() !== month || date.getFullYear() !== year || year < 1900) {
                        birthDate.classList.add('is-invalid');
                        isValid = false;
                    } else {
                        birthDate.classList.remove('is-invalid');
                    }
                }
                
                const postalCode = document.getElementById('postal_code');
                const city = document.getElementById('city');
                
                if (!postalCode.value.trim()) {
                    postalCode.classList.add('is-invalid');
                    isValid = false;
                } else {
                    postalCode.classList.remove('is-invalid');
                }
                
                if (!city.value.trim()) {
                    city.classList.add('is-invalid');
                    isValid = false;
                } else {
                    city.classList.remove('is-invalid');
                }
                
                const phone = document.getElementById('phone');
                if (!phone.value.trim() || phone.value.length < 10) {
                    phone.classList.add('is-invalid');
                    isValid = false;
                } else {
                    phone.classList.remove('is-invalid');
                }
                
                const email = document.getElementById('email');
                const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                
                if (!emailPattern.test(email.value)) {
                    email.classList.add('is-invalid');
                    isValid = false;
                } else {
                    email.classList.remove('is-invalid');
                }
                
                const termsAccept = document.getElementById('termsAccept');
                if (!termsAccept.checked) {
                    document.querySelector('.terms-check .invalid-feedback').style.display = 'block';
                    isValid = false;
                } else {
                    document.querySelector('.terms-check .invalid-feedback').style.display = 'none';
                }
                
                if (!isValid) {
                    event.preventDefault();
                    
                    const firstInvalid = form.querySelector('.is-invalid, .invalid-feedback[style="display: block"]');
                    if (firstInvalid) {
                        firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                }
            });
            
            form.querySelectorAll('input, select').forEach(element => {
                element.addEventListener('input', function() {
                    this.classList.remove('is-invalid');
                    const feedbackElement = this.nextElementSibling;
                    if (feedbackElement && feedbackElement.classList.contains('invalid-feedback')) {
                        feedbackElement.style.display = 'none';
                    }
                });
            });
            
            const termsAccept = document.getElementById('termsAccept');
            termsAccept.addEventListener('change', function() {
                if (this.checked) {
                    document.querySelector('.terms-check .invalid-feedback').style.display = 'none';
                }
            });
        }
    });
</script>

<?php include_once __DIR__ . '/footer.php'; ?>
