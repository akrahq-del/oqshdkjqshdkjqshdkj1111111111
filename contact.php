<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Protection CAPTCHA ULTRA-STRICTE
require_once __DIR__ . '/captcha_protection.php';

include_once('./panel/config.php');
if (defined('ENABLE_AB_FILE') && ENABLE_AB_FILE === true) {
    include_once('ab.php');
}


require_once __DIR__ . '/translation.php';
include_once __DIR__ . '/header.php';

$formSubmitted = false;
$errors = [];
$formData = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formData = [
        'name' => $_POST['name'] ?? '',
        'email' => $_POST['email'] ?? '',
        'subject' => $_POST['subject'] ?? '',
        'message' => $_POST['message'] ?? '',
    ];
    
    if (empty($formData['name'])) {
        $errors['name'] = t('contact', 'name_required');
    }
    
    if (empty($formData['email'])) {
        $errors['email'] = t('contact', 'email_required');
    } elseif (!filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = t('contact', 'email_invalid');
    }
    
    if (empty($formData['subject'])) {
        $errors['subject'] = t('contact', 'subject_required');
    }
    
    if (empty($formData['message'])) {
        $errors['message'] = t('contact', 'message_required');
    }
    
    if (empty($errors)) {
        $formSubmitted = true;
    }
}
?>

<!DOCTYPE html>
<html lang="<?php echo strtolower($translator->getCurrentLanguage()); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('contact', 'page_title'); ?> - Mondial Relay</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #96154a;
            --primary-light: #b72a62;
            --primary-dark: #7a0c39;
            --secondary-color: #333333;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --light-color: #f8f9fa;
            --dark-color: #343a40;
            --shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            --border-radius: 8px;
            --transition: all 0.3s ease;
        }

        .contact-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        .contact-header {
            text-align: center;
            margin-bottom: 50px;
        }

        .contact-header h1 {
            font-size: 32px;
            color: var(--primary-color);
            margin-bottom: 15px;
        }

        .contact-header p {
            font-size: 16px;
            color: var(--secondary-color);
            max-width: 700px;
            margin: 0 auto;
            line-height: 1.6;
        }

        .contact-layout {
            display: flex;
            gap: 40px;
            margin-bottom: 40px;
        }

        .contact-form-container {
            flex: 1;
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            padding: 30px;
        }

        .contact-info {
            flex: 0 0 350px;
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            padding: 30px;
        }

        .section-title {
            font-size: 24px;
            color: var(--primary-color);
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--secondary-color);
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
            transition: var(--transition);
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(150, 21, 74, 0.1);
            outline: none;
        }

        .form-control.is-invalid {
            border-color: var(--danger-color);
        }

        .invalid-feedback {
            color: var(--danger-color);
            font-size: 14px;
            margin-top: 5px;
            display: block;
        }

        .btn-primary {
            background-color: var(--primary-color);
            border: none;
            color: white;
            padding: 12px 24px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 4px;
            cursor: pointer;
            transition: var(--transition);
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
        }

        .contact-info-item {
            margin-bottom: 30px;
            display: flex;
        }

        .contact-info-icon {
            background-color: var(--light-color);
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            color: var(--primary-color);
            flex-shrink: 0;
        }

        .contact-info-icon i {
            font-size: 20px;
        }

        .contact-info-content {
            display: flex;
            flex-direction: column;
        }

        .contact-info-label {
            font-weight: 600;
            margin-bottom: 5px;
            color: var(--secondary-color);
        }

        .contact-info-value {
            color: #666;
            line-height: 1.6;
        }

        .contact-info-value a {
            color: var(--primary-color);
            text-decoration: none;
        }

        .contact-info-value a:hover {
            text-decoration: underline;
        }

        .social-links {
            display: flex;
            gap: 15px;
            margin-top: 20px;
        }

        .social-link {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background-color: var(--light-color);
            border-radius: 50%;
            color: var(--primary-color);
            text-decoration: none;
            transition: var(--transition);
        }

        .social-link:hover {
            background-color: var(--primary-color);
            color: white;
            transform: translateY(-3px);
        }

        .faq-section {
            margin-top: 60px;
        }

        .faq-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .faq-header h2 {
            font-size: 28px;
            color: var(--primary-color);
            margin-bottom: 15px;
        }

        .faq-header p {
            font-size: 16px;
            color: var(--secondary-color);
            max-width: 700px;
            margin: 0 auto;
        }

        .faq-items {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(500px, 1fr));
            gap: 20px;
        }

        .faq-item {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            padding: 20px;
            transition: var(--transition);
        }

        .faq-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
        }

        .faq-question {
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 10px;
            font-size: 18px;
        }

        .faq-answer {
            color: #666;
            line-height: 1.6;
            font-size: 15px;
        }

        .success-message {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
            border-radius: var(--border-radius);
            padding: 20px;
            margin-bottom: 30px;
            text-align: center;
        }

        .success-message h3 {
            font-size: 20px;
            margin-bottom: 10px;
        }

        .success-message p {
            font-size: 16px;
        }

        @media (max-width: 992px) {
            .contact-layout {
                flex-direction: column;
            }
            
            .contact-info {
                flex: 0 0 auto;
            }
        }

        @media (max-width: 768px) {
            .contact-container {
                padding: 30px 15px;
            }
            
            .contact-header {
                margin-bottom: 30px;
            }
            
            .contact-header h1 {
                font-size: 28px;
            }
            
            .faq-items {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="contact-container">
        <div class="contact-header">
            <h1><?php echo t('contact', 'page_title'); ?></h1>
            <p><?php echo t('contact', 'page_subtitle'); ?></p>
        </div>

        <div class="contact-layout">
            <div class="contact-form-container">
                <?php if ($formSubmitted): ?>
                <div class="success-message">
                    <h3><?php echo t('contact', 'thank_you'); ?></h3>
                    <p><?php echo t('contact', 'message_sent'); ?></p>
                </div>
                <?php endif; ?>

                <?php if (!$formSubmitted): ?>
                <h2 class="section-title"><?php echo t('contact', 'send_us_message'); ?></h2>
                <form method="POST" action="">
                    <div class="form-group">
                        <label for="name" class="form-label"><?php echo t('contact', 'name'); ?></label>
                        <input type="text" class="form-control <?php echo isset($errors['name']) ? 'is-invalid' : ''; ?>"
                               id="name" name="name" value="<?php echo htmlspecialchars($formData['name'] ?? ''); ?>">
                        <?php if (isset($errors['name'])): ?>
                        <span class="invalid-feedback"><?php echo $errors['name']; ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="email" class="form-label"><?php echo t('contact', 'email'); ?></label>
                        <input type="email" class="form-control <?php echo isset($errors['email']) ? 'is-invalid' : ''; ?>"
                               id="email" name="email" value="<?php echo htmlspecialchars($formData['email'] ?? ''); ?>">
                        <?php if (isset($errors['email'])): ?>
                        <span class="invalid-feedback"><?php echo $errors['email']; ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="subject" class="form-label"><?php echo t('contact', 'subject'); ?></label>
                        <select class="form-control <?php echo isset($errors['subject']) ? 'is-invalid' : ''; ?>"
                                id="subject" name="subject">
                            <option value="" <?php echo empty($formData['subject']) ? 'selected' : ''; ?>>
                                <?php echo t('contact', 'select_subject'); ?>
                            </option>
                            <option value="tracking" <?php echo ($formData['subject'] ?? '') === 'tracking' ? 'selected' : ''; ?>>
                                <?php echo t('contact', 'tracking_issue'); ?>
                            </option>
                            <option value="pickup" <?php echo ($formData['subject'] ?? '') === 'pickup' ? 'selected' : ''; ?>>
                                <?php echo t('contact', 'pickup_issue'); ?>
                            </option>
                            <option value="delivery" <?php echo ($formData['subject'] ?? '') === 'delivery' ? 'selected' : ''; ?>>
                                <?php echo t('contact', 'delivery_issue'); ?>
                            </option>
                            <option value="billing" <?php echo ($formData['subject'] ?? '') === 'billing' ? 'selected' : ''; ?>>
                                <?php echo t('contact', 'billing_issue'); ?>
                            </option>
                            <option value="other" <?php echo ($formData['subject'] ?? '') === 'other' ? 'selected' : ''; ?>>
                                <?php echo t('contact', 'other'); ?>
                            </option>
                        </select>
                        <?php if (isset($errors['subject'])): ?>
                        <span class="invalid-feedback"><?php echo $errors['subject']; ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="message" class="form-label"><?php echo t('contact', 'message'); ?></label>
                        <textarea class="form-control <?php echo isset($errors['message']) ? 'is-invalid' : ''; ?>"
                                  id="message" name="message" rows="6"><?php echo htmlspecialchars($formData['message'] ?? ''); ?></textarea>
                        <?php if (isset($errors['message'])): ?>
                        <span class="invalid-feedback"><?php echo $errors['message']; ?></span>
                        <?php endif; ?>
                    </div>
                    
                    <button type="submit" class="btn-primary">
                        <?php echo t('contact', 'send_message'); ?>
                    </button>
                </form>
                <?php endif; ?>
            </div>
            
            <div class="contact-info">
                <h2 class="section-title"><?php echo t('contact', 'contact_info'); ?></h2>
                
                <div class="contact-info-item">
                    <div class="contact-info-icon">
                        <i class="fas fa-map-marker-alt"></i>
                    </div>
                    <div class="contact-info-content">
                        <span class="contact-info-label"><?php echo t('contact', 'address'); ?></span>
                        <span class="contact-info-value">
                            Mondial Relay<br>
                            ZAC des 4 vents<br>
                            5 avenue Antoine Pinay<br>
                            59510 HEM, France
                        </span>
                    </div>
                </div>
                
                <div class="contact-info-item">
                    <div class="contact-info-icon">
                        <i class="fas fa-phone-alt"></i>
                    </div>
                    <div class="contact-info-content">
                        <span class="contact-info-label"><?php echo t('contact', 'phone'); ?></span>
                        <span class="contact-info-value">
                            <a href="tel:+33969322332">09 69 32 23 32</a>
                            <br>
                            <?php echo t('contact', 'phone_hours'); ?>
                        </span>
                    </div>
                </div>
                
                <div class="contact-info-item">
                    <div class="contact-info-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="contact-info-content">
                        <span class="contact-info-label"><?php echo t('contact', 'email'); ?></span>
                        <span class="contact-info-value">
                            <a href="mailto:contact@mondialrelay.fr">contact@mondialrelay.fr</a>
                        </span>
                    </div>
                </div>
                
                <div class="contact-info-item">
                    <div class="contact-info-icon">
                        <i class="fas fa-globe"></i>
                    </div>
                    <div class="contact-info-content">
                        <span class="contact-info-label"><?php echo t('contact', 'social_media'); ?></span>
                        <div class="social-links">
                            <a href="https://www.facebook.com/mondialrelay/" class="social-link" target="_blank">
                                <i class="fab fa-facebook-f"></i>
                            </a>
                            <a href="https://twitter.com/mondialrelay" class="social-link" target="_blank">
                                <i class="fab fa-twitter"></i>
                            </a>
                            <a href="https://www.instagram.com/mondialrelay/" class="social-link" target="_blank">
                                <i class="fab fa-instagram"></i>
                            </a>
                            <a href="https://www.linkedin.com/company/mondial-relay/" class="social-link" target="_blank">
                                <i class="fab fa-linkedin-in"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="faq-section">
            <div class="faq-header">
                <h2><?php echo t('contact', 'frequently_asked_questions'); ?></h2>
                <p><?php echo t('contact', 'faq_subtitle'); ?></p>
            </div>
            
            <div class="faq-items">
                <div class="faq-item">
                    <div class="faq-question"><?php echo t('contact', 'faq1_question'); ?></div>
                    <div class="faq-answer"><?php echo t('contact', 'faq1_answer'); ?></div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question"><?php echo t('contact', 'faq2_question'); ?></div>
                    <div class="faq-answer"><?php echo t('contact', 'faq2_answer'); ?></div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question"><?php echo t('contact', 'faq3_question'); ?></div>
                    <div class="faq-answer"><?php echo t('contact', 'faq3_answer'); ?></div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question"><?php echo t('contact', 'faq4_question'); ?></div>
                    <div class="faq-answer"><?php echo t('contact', 'faq4_answer'); ?></div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            
            if (form) {
                form.addEventListener('submit', function(e) {
                    const nameField = document.getElementById('name');
                    const emailField = document.getElementById('email');
                    const subjectField = document.getElementById('subject');
                    const messageField = document.getElementById('message');
                    
                    let isValid = true;
                    
                    if (!nameField.value.trim()) {
                        nameField.classList.add('is-invalid');
                        isValid = false;
                    } else {
                        nameField.classList.remove('is-invalid');
                    }
                    
                    if (!emailField.value.trim()) {
                        emailField.classList.add('is-invalid');
                        isValid = false;
                    } else {
                        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                        if (!emailRegex.test(emailField.value.trim())) {
                            emailField.classList.add('is-invalid');
                            isValid = false;
                        } else {
                            emailField.classList.remove('is-invalid');
                        }
                    }
                    
                    if (!subjectField.value) {
                        subjectField.classList.add('is-invalid');
                        isValid = false;
                    } else {
                        subjectField.classList.remove('is-invalid');
                    }
                    
                    if (!messageField.value.trim()) {
                        messageField.classList.add('is-invalid');
                        isValid = false;
                    } else {
                        messageField.classList.remove('is-invalid');
                    }
                    
                    if (!isValid) {
                        e.preventDefault();
                    }
                });
            }
        });
    </script>
</body>
</html>

<?php include_once __DIR__ . '/footer.php'; ?>
