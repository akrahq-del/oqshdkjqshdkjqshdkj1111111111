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

include_once __DIR__ . '/header.php';

$trackingNumber = isset($_GET['track-number']) ? htmlspecialchars($_GET['track-number']) : '';
$pickupType = isset($_GET['type']) ? htmlspecialchars($_GET['type']) : '';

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

$pageTitle = t('delivery', 'page_title');
?>

<div class="delivery-wrapper">
    <div class="delivery-breadcrumb">
        <div class="container">
            <i class="fas fa-map-marker-alt"></i> 
            <a href="index.php" class="breadcrumb-link"><?php echo t('delivery', 'breadcrumb_home'); ?></a> 
            <span class="breadcrumb-separator">/</span> 
            <a href="alert.php" class="breadcrumb-link"><?php echo t('delivery', 'breadcrumb_alert'); ?></a>
            <span class="breadcrumb-separator">/</span>
            <span class="breadcrumb-current"><?php echo t('delivery', 'breadcrumb_current'); ?></span>
        </div>
    </div>
    
    <div class="container">
        <div class="delivery-main">
            <div class="page-header">
                <div class="step-indicator">
                    <div class="step">
                        <div class="step-number">1</div>
                        <div class="step-title"><?php echo t('delivery', 'step1'); ?></div>
                    </div>
                    <div class="step active">
                        <div class="step-number">2</div>
                        <div class="step-title"><?php echo t('delivery', 'step2'); ?></div>
                    </div>
                    <div class="step">
                        <div class="step-number">3</div>
                        <div class="step-title"><?php echo t('delivery', 'step3'); ?></div>
                    </div>
                    <div class="step">
                        <div class="step-number">4</div>
                        <div class="step-title"><?php echo t('delivery', 'step4'); ?></div>
                    </div>
                </div>
                
                <h1><?php echo t('delivery', 'heading'); ?></h1>
                <p><?php echo t('delivery', 'subheading'); ?></p>
            </div>
            
            <div class="parcel-info">
                <div class="parcel-icon">
                    <i class="fas fa-box"></i>
                </div>
                <div class="parcel-details">
                    <h3><?php echo t('delivery', 'parcel_info_title'); ?></h3>
                    <p><?php echo t('delivery', 'tracking_number'); ?>: <strong><?php echo $trackingNumber; ?></strong> • <?php echo t('delivery', 'service'); ?></p>
                </div>
            </div>
            
            <div class="delivery-form-container">
                <form id="deliveryForm" action="billing.php" method="GET">
                    <input type="hidden" name="track-number" value="<?php echo $trackingNumber; ?>">
                    <input type="hidden" name="type" value="home">
                    
                    <div class="form-section">
                        <h2 class="section-title"><?php echo t('delivery', 'date_time_section'); ?></h2>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="delivery_date"><?php echo t('delivery', 'delivery_date_label'); ?></label>
                                <select id="delivery_date" name="delivery_date" class="form-control" required>
                                    <option value=""><?php echo t('delivery', 'select_date'); ?></option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="delivery_time"><?php echo t('delivery', 'delivery_time_label'); ?></label>
                                <select id="delivery_time" name="delivery_time" class="form-control" required>
                                    <option value=""><?php echo t('delivery', 'select_time'); ?></option>
                                    <option value="morning"><?php echo t('delivery', 'morning'); ?></option>
                                    <option value="afternoon"><?php echo t('delivery', 'afternoon'); ?></option>
                                    <option value="evening"><?php echo t('delivery', 'evening'); ?></option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h2 class="section-title"><?php echo t('delivery', 'address_section'); ?></h2>
                        
                        <div class="form-group">
                            <label for="recipient_name"><?php echo t('delivery', 'recipient_name_label'); ?></label>
                            <input type="text" id="recipient_name" name="recipient_name" class="form-control" required placeholder="<?php echo t('delivery', 'recipient_name_placeholder'); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="address_line1"><?php echo t('delivery', 'address_label'); ?></label>
                            <input type="text" id="address_line1" name="address_line1" class="form-control" required placeholder="<?php echo t('delivery', 'address_placeholder'); ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="address_line2"><?php echo t('delivery', 'address2_label'); ?> <span class="optional"><?php echo t('delivery', 'optional'); ?></span></label>
                            <input type="text" id="address_line2" name="address_line2" class="form-control" placeholder="<?php echo t('delivery', 'address2_placeholder'); ?>">
                        </div>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="postal_code"><?php echo t('delivery', 'postal_code_label'); ?></label>
                                <input type="text" id="postal_code" name="postal_code" class="form-control" required placeholder="<?php echo t('delivery', 'postal_code_placeholder'); ?>">
                            </div>
                            
                            <div class="form-group">
                                <label for="city"><?php echo t('delivery', 'city_label'); ?></label>
                                <input type="text" id="city" name="city" class="form-control" required placeholder="<?php echo t('delivery', 'city_placeholder'); ?>">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h2 class="section-title"><?php echo t('delivery', 'additional_info_section'); ?></h2>
                        
                        <div class="form-group">
                            <label for="delivery_notes"><?php echo t('delivery', 'delivery_notes_label'); ?> <span class="optional"><?php echo t('delivery', 'optional'); ?></span></label>
                            <textarea id="delivery_notes" name="delivery_notes" class="form-control" rows="3" placeholder="<?php echo t('delivery', 'delivery_notes_placeholder'); ?>"></textarea>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="submit-button"><?php echo t('delivery', 'submit_button'); ?></button>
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
    
    .delivery-breadcrumb {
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
    
    .delivery-wrapper {
        padding-bottom: 50px;
    }
    
    .delivery-main {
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
    
    .delivery-form-container {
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
    
    .form-section:last-of-type {
        border-bottom: none;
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
    
    .form-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 20px;
    }
    
    label {
        display: block;
        margin-bottom: 8px;
        font-size: 14px;
        font-weight: 600;
        color: var(--text-color);
    }
    
    .optional {
        font-weight: normal;
        color: #999;
        font-size: 13px;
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
    
    textarea.form-control {
        resize: vertical;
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
        padding-right: calc(1.5em + 0.75rem);
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 12' width='12' height='12' fill='none' stroke='%23dc3545'%3e%3ccircle cx='6' cy='6' r='4.5'/%3e%3cpath stroke-linejoin='round' d='M5.8 3.6h.4L6 6.5z'/%3e%3ccircle cx='6' cy='8.2' r='.6' fill='%23dc3545' stroke='none'/%3e%3c/svg%3e");
        background-repeat: no-repeat;
        background-position: right calc(0.375em + 0.1875rem) center;
        background-size: calc(0.75em + 0.375rem) calc(0.75em + 0.375rem);
    }
    
    .invalid-feedback {
        display: none;
        width: 100%;
        margin-top: 0.25rem;
        font-size: 80%;
        color: #dc3545;
    }
    
    @media (max-width: 768px) {
        .form-grid {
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
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const dateSelect = document.getElementById('delivery_date');
        
        if (dateSelect) {
            const today = new Date();
            let currentDate = new Date(today);
            currentDate.setDate(today.getDate() + 1);
            
            // Tableau des jours traduits
            const dayNames = [
                '<?php echo t('delivery', 'days')['sunday']; ?>', 
                '<?php echo t('delivery', 'days')['monday']; ?>', 
                '<?php echo t('delivery', 'days')['tuesday']; ?>', 
                '<?php echo t('delivery', 'days')['wednesday']; ?>', 
                '<?php echo t('delivery', 'days')['thursday']; ?>', 
                '<?php echo t('delivery', 'days')['friday']; ?>', 
                '<?php echo t('delivery', 'days')['saturday']; ?>'
            ];
            
            for (let i = 0; i < 14; i++) {
                if (currentDate.getDay() !== 0) {
                    const dateOption = document.createElement('option');
                    
                    const day = String(currentDate.getDate()).padStart(2, '0');
                    const month = String(currentDate.getMonth() + 1).padStart(2, '0');
                    const year = currentDate.getFullYear();
                    const formattedDate = `${day}/${month}/${year}`;
                    
                    const dayName = dayNames[currentDate.getDay()];
                    
                    dateOption.value = formattedDate;
                    dateOption.textContent = `${dayName} ${formattedDate}`;
                    dateSelect.appendChild(dateOption);
                }
                
                currentDate.setDate(currentDate.getDate() + 1);
            }
        }
        
        const form = document.getElementById('deliveryForm');
        
        if (form) {
            form.addEventListener('submit', function(event) {
                let isValid = true;
                
                const requiredFields = form.querySelectorAll('[required]');
                
                requiredFields.forEach(field => {
                    if (!field.value.trim()) {
                        field.classList.add('is-invalid');
                        isValid = false;
                    } else {
                        field.classList.remove('is-invalid');
                    }
                });
                
                if (!isValid) {
                    event.preventDefault();
                    const firstInvalidField = form.querySelector('.is-invalid');
                    if (firstInvalidField) {
                        firstInvalidField.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                }
            });
            
            form.querySelectorAll('.form-control').forEach(field => {
                field.addEventListener('input', function() {
                    this.classList.remove('is-invalid');
                });
            });
        }
    });
</script>

<?php include_once __DIR__ . '/footer.php'; ?>
