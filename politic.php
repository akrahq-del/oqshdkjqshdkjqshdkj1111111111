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
$section = isset($_GET['section']) ? $_GET['section'] : 'privacy';
$validSections = ['privacy', 'terms', 'cookies', 'legal'];
if (!in_array($section, $validSections)) {
    $section = 'privacy';
}

$currentLang = $translator->getCurrentLanguage();
?>

<!DOCTYPE html>
<html lang="<?php echo strtolower($currentLang); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('politic', 'page_title'); ?> - Mondial Relay</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #96154a;
            --primary-light: #b72a62;
            --primary-dark: #7a0c39;
            --secondary-color: #333333;
            --light-gray: #f5f5f5;
            --medium-gray: #e0e0e0;
            --dark-gray: #666666;
            --shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            --border-radius: 8px;
            --transition: all 0.3s ease;
        }

        body {
            font-family: 'Montserrat', sans-serif;
            color: #333;
            background-color: #f5f5f5;
            margin: 0;
            padding: 0;
        }

        .politic-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }

        .politic-header {
            text-align: center;
            margin-bottom: 40px;
        }

        .politic-header h1 {
            font-size: 32px;
            color: var(--primary-color);
            margin-bottom: 15px;
            font-weight: 700;
        }

        .politic-header p {
            font-size: 16px;
            color: var(--secondary-color);
            max-width: 800px;
            margin: 0 auto;
            line-height: 1.6;
        }

        .politic-nav {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            margin-bottom: 30px;
            overflow: auto;
        }

        .politic-nav-container {
            display: flex;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .politic-nav-item {
            padding: 15px 25px;
            white-space: nowrap;
            color: var(--secondary-color);
            text-decoration: none;
            font-weight: 500;
            transition: var(--transition);
            position: relative;
        }

        .politic-nav-item:hover {
            color: var(--primary-color);
            background-color: rgba(150, 21, 74, 0.05);
        }

        .politic-nav-item.active {
            color: var(--primary-color);
            font-weight: 600;
        }

        .politic-nav-item.active:after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 3px;
            background-color: var(--primary-color);
        }

        .politic-content {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            padding: 40px;
        }

        .section {
            margin-bottom: 50px;
        }

        .section:last-child {
            margin-bottom: 0;
        }

        .section-title {
            color: var(--primary-color);
            font-size: 24px;
            margin-bottom: 20px;
            font-weight: 600;
            border-bottom: 1px solid var(--medium-gray);
            padding-bottom: 15px;
        }

        .section-content {
            line-height: 1.8;
            color: var(--secondary-color);
        }

        .section-content h3 {
            font-size: 20px;
            color: var(--primary-dark);
            margin-top: 30px;
            margin-bottom: 15px;
        }

        .section-content p {
            margin-bottom: 20px;
        }

        .section-content ul, .section-content ol {
            margin-bottom: 20px;
            padding-left: 20px;
        }

        .section-content li {
            margin-bottom: 10px;
        }

        .section-content table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        .section-content table th, .section-content table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--medium-gray);
        }

        .section-content table th {
            background-color: var(--light-gray);
            font-weight: 600;
        }

        .section-content table tr:nth-child(even) {
            background-color: #fafafa;
        }

        .data-protection-rights {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 30px;
            margin-bottom: 30px;
        }

        .right-card {
            background-color: var(--light-gray);
            padding: 20px;
            border-radius: var(--border-radius);
            border-left: 3px solid var(--primary-color);
        }

        .right-card h4 {
            color: var(--primary-color);
            margin-top: 0;
            margin-bottom: 10px;
            font-size: 18px;
        }

        .right-card p {
            margin: 0;
            font-size: 14px;
        }

        .contact-dpo {
            background-color: var(--light-gray);
            padding: 25px;
            border-radius: var(--border-radius);
            margin-top: 30px;
            border-left: 4px solid var(--primary-color);
        }

        .contact-dpo h3 {
            margin-top: 0 !important;
            color: var(--primary-color) !important;
        }

        .cookie-types {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }

        .cookie-type {
            background-color: var(--light-gray);
            padding: 20px;
            border-radius: var(--border-radius);
        }

        .cookie-type h4 {
            color: var(--primary-color);
            margin-top: 0;
            margin-bottom: 10px;
            font-size: 18px;
        }

        .cookie-type p {
            margin: 0;
            font-size: 14px;
        }

        .cookie-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }

        .cookie-table th, .cookie-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid var(--medium-gray);
        }

        .cookie-table th {
            background-color: var(--light-gray);
            font-weight: 600;
        }

        .legal-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }

        .legal-item {
            padding: 15px;
            background-color: var(--light-gray);
            border-radius: var(--border-radius);
        }

        .legal-item label {
            font-weight: 600;
            display: block;
            margin-bottom: 5px;
            color: var(--primary-color);
        }

        .legal-item p {
            margin: 0;
        }

        .view-policy-link {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
        }

        .view-policy-link:hover {
            text-decoration: underline;
        }

        .last-updated {
            font-style: italic;
            color: var(--dark-gray);
            text-align: right;
            margin-top: 30px;
            font-size: 14px;
        }

        @media (max-width: 768px) {
            .politic-content {
                padding: 25px;
            }

            .data-protection-rights {
                grid-template-columns: 1fr;
            }

            .cookie-types {
                grid-template-columns: 1fr;
            }

            .legal-list {
                grid-template-columns: 1fr;
            }

            .section-title {
                font-size: 22px;
            }

            .section-content h3 {
                font-size: 18px;
            }
        }

        @media (max-width: 480px) {
            .politic-nav-item {
                padding: 12px 15px;
                font-size: 14px;
            }

            .politic-content {
                padding: 20px 15px;
            }
        }

        @media print {
            .politic-nav {
                display: none;
            }

            .politic-content {
                box-shadow: none;
                padding: 0;
            }

            .politic-container {
                padding: 0;
            }
        }
    </style>
</head>
<body>
    <div class="politic-container">
        <div class="politic-header">
            <h1><?php echo t('politic', 'page_title'); ?></h1>
            <p><?php echo t('politic', 'page_subtitle'); ?></p>
        </div>

        <div class="politic-nav">
            <div class="politic-nav-container">
                <a href="?section=privacy" class="politic-nav-item <?php echo $section === 'privacy' ? 'active' : ''; ?>">
                    <?php echo t('politic', 'nav_privacy'); ?>
                </a>
                <a href="?section=terms" class="politic-nav-item <?php echo $section === 'terms' ? 'active' : ''; ?>">
                    <?php echo t('politic', 'nav_terms'); ?>
                </a>
                <a href="?section=cookies" class="politic-nav-item <?php echo $section === 'cookies' ? 'active' : ''; ?>">
                    <?php echo t('politic', 'nav_cookies'); ?>
                </a>
                <a href="?section=legal" class="politic-nav-item <?php echo $section === 'legal' ? 'active' : ''; ?>">
                    <?php echo t('politic', 'nav_legal'); ?>
                </a>
            </div>
        </div>

        <div class="politic-content">
            <?php if ($section === 'privacy'): ?>
                <div class="section">
                    <h2 class="section-title"><?php echo t('politic', 'privacy_title'); ?></h2>
                    <div class="section-content">
                        <p><?php echo t('politic', 'privacy_intro'); ?></p>

                        <h3><?php echo t('politic', 'privacy_collect_title'); ?></h3>
                        <p><?php echo t('politic', 'privacy_collect_text'); ?></p>

                        <table>
                            <thead>
                                <tr>
                                    <th><?php echo t('politic', 'table_data_type'); ?></th>
                                    <th><?php echo t('politic', 'table_purpose'); ?></th>
                                    <th><?php echo t('politic', 'table_retention'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><?php echo t('politic', 'data_type_contact'); ?></td>
                                    <td><?php echo t('politic', 'data_purpose_contact'); ?></td>
                                    <td><?php echo t('politic', 'data_retention_contact'); ?></td>
                                </tr>
                                <tr>
                                    <td><?php echo t('politic', 'data_type_account'); ?></td>
                                    <td><?php echo t('politic', 'data_purpose_account'); ?></td>
                                    <td><?php echo t('politic', 'data_retention_account'); ?></td>
                                </tr>
                                <tr>
                                    <td><?php echo t('politic', 'data_type_transaction'); ?></td>
                                    <td><?php echo t('politic', 'data_purpose_transaction'); ?></td>
                                    <td><?php echo t('politic', 'data_retention_transaction'); ?></td>
                                </tr>
                                <tr>
                                    <td><?php echo t('politic', 'data_type_technical'); ?></td>
                                    <td><?php echo t('politic', 'data_purpose_technical'); ?></td>
                                    <td><?php echo t('politic', 'data_retention_technical'); ?></td>
                                </tr>
                            </tbody>
                        </table>

                        <h3><?php echo t('politic', 'privacy_sharing_title'); ?></h3>
                        <p><?php echo t('politic', 'privacy_sharing_text'); ?></p>

                        <h3><?php echo t('politic', 'privacy_partners_title'); ?></h3>
                        <p><?php echo t('politic', 'privacy_partners_text'); ?></p>

                        <h3><?php echo t('politic', 'privacy_legal_title'); ?></h3>
                        <p><?php echo t('politic', 'privacy_legal_text'); ?></p>

                        <h3><?php echo t('politic', 'privacy_consent_title'); ?></h3>
                        <p><?php echo t('politic', 'privacy_consent_text'); ?></p>

                        <h3><?php echo t('politic', 'privacy_rights_title'); ?></h3>
                        <p><?php echo t('politic', 'privacy_rights_text'); ?></p>

                        <div class="data-protection-rights">
                            <div class="right-card">
                                <h4><?php echo t('politic', 'right_access'); ?></h4>
                                <p><?php echo t('politic', 'right_access_desc'); ?></p>
                            </div>
                            <div class="right-card">
                                <h4><?php echo t('politic', 'right_rectification'); ?></h4>
                                <p><?php echo t('politic', 'right_rectification_desc'); ?></p>
                            </div>
                            <div class="right-card">
                                <h4><?php echo t('politic', 'right_erasure'); ?></h4>
                                <p><?php echo t('politic', 'right_erasure_desc'); ?></p>
                            </div>
                            <div class="right-card">
                                <h4><?php echo t('politic', 'right_restriction'); ?></h4>
                                <p><?php echo t('politic', 'right_restriction_desc'); ?></p>
                            </div>
                            <div class="right-card">
                                <h4><?php echo t('politic', 'right_portability'); ?></h4>
                                <p><?php echo t('politic', 'right_portability_desc'); ?></p>
                            </div>
                            <div class="right-card">
                                <h4><?php echo t('politic', 'right_object'); ?></h4>
                                <p><?php echo t('politic', 'right_object_desc'); ?></p>
                            </div>
                        </div>

                        <div class="contact-dpo">
                            <h3><?php echo t('politic', 'contact_dpo_title'); ?></h3>
                            <p><?php echo t('politic', 'contact_dpo_text'); ?></p>
                            <p>
                                <strong>Email:</strong> dpo@mondialrelay.com<br>
                                <strong><?php echo t('politic', 'postal_address'); ?>:</strong><br>
                                Mondial Relay<br>
                                <?php echo t('politic', 'dpo_department'); ?><br>
                                ZAC des 4 Vents<br>
                                5 avenue Antoine Pinay<br>
                                59510 Hem, France
                            </p>
                        </div>

                        <p class="last-updated"><?php echo t('politic', 'last_updated'); ?>: 12/01/2025</p>
                    </div>
                </div>

            <?php elseif ($section === 'terms'): ?>
                <div class="section">
                    <h2 class="section-title"><?php echo t('politic', 'terms_title'); ?></h2>
                    <div class="section-content">
                        <p><?php echo t('politic', 'terms_intro'); ?></p>

                        <h3><?php echo t('politic', 'terms_definitions_title'); ?></h3>
                        <p><?php echo t('politic', 'terms_definitions_text'); ?></p>

                        <h3><?php echo t('politic', 'terms_application_title'); ?></h3>
                        <p><?php echo t('politic', 'terms_application_text'); ?></p>

                        <h3><?php echo t('politic', 'terms_services_title'); ?></h3>
                        <p><?php echo t('politic', 'terms_services_text'); ?></p>
                        <p><strong><?php echo t('politic', 'terms_important_note'); ?>:</strong> <?php echo t('politic', 'terms_important_text'); ?></p>

                        <h3><?php echo t('politic', 'terms_price_title'); ?></h3>
                        <p><?php echo t('politic', 'terms_price_text'); ?></p>

                        <h3><?php echo t('politic', 'terms_payment_title'); ?></h3>
                        <p><?php echo t('politic', 'terms_payment_text'); ?></p>

                        <h3><?php echo t('politic', 'terms_delivery_title'); ?></h3>
                        <p><?php echo t('politic', 'terms_delivery_text'); ?></p>

                        <h3><?php echo t('politic', 'terms_pickup_title'); ?></h3>
                        <p><?php echo t('politic', 'terms_pickup_text'); ?></p>

                        <h3><?php echo t('politic', 'terms_home_title'); ?></h3>
                        <p><?php echo t('politic', 'terms_home_text'); ?></p>

                        <h3><?php echo t('politic', 'terms_liability_title'); ?></h3>
                        <p><?php echo t('politic', 'terms_liability_text'); ?></p>

                        <h3><?php echo t('politic', 'terms_right_withdrawal_title'); ?></h3>
                        <p><?php echo t('politic', 'terms_right_withdrawal_text'); ?></p>

                        <h3><?php echo t('politic', 'terms_complaints_title'); ?></h3>
                        <p><?php echo t('politic', 'terms_complaints_text'); ?></p>

                        <h3><?php echo t('politic', 'terms_applicable_law_title'); ?></h3>
                        <p><?php echo t('politic', 'terms_applicable_law_text'); ?></p>

                        <p class="last-updated"><?php echo t('politic', 'last_updated'); ?>: 01/06/2023</p>
                    </div>
                </div>

            <?php elseif ($section === 'cookies'): ?>
                <div class="section">
                    <h2 class="section-title"><?php echo t('politic', 'cookies_title'); ?></h2>
                    <div class="section-content">
                        <p><?php echo t('politic', 'cookies_intro'); ?></p>

                        <h3><?php echo t('politic', 'cookies_what_title'); ?></h3>
                        <p><?php echo t('politic', 'cookies_what_text'); ?></p>

                        <h3><?php echo t('politic', 'cookies_types_title'); ?></h3>
                        <p><?php echo t('politic', 'cookies_types_text'); ?></p>

                        <div class="cookie-types">
                            <div class="cookie-type">
                                <h4><?php echo t('politic', 'cookies_necessary_title'); ?></h4>
                                <p><?php echo t('politic', 'cookies_necessary_text'); ?></p>
                            </div>
                            <div class="cookie-type">
                                <h4><?php echo t('politic', 'cookies_preferences_title'); ?></h4>
                                <p><?php echo t('politic', 'cookies_preferences_text'); ?></p>
                            </div>
                            <div class="cookie-type">
                                <h4><?php echo t('politic', 'cookies_statistics_title'); ?></h4>
                                <p><?php echo t('politic', 'cookies_statistics_text'); ?></p>
                            </div>
                            <div class="cookie-type">
                                <h4><?php echo t('politic', 'cookies_marketing_title'); ?></h4>
                                <p><?php echo t('politic', 'cookies_marketing_text'); ?></p>
                            </div>
                        </div>

                        <h3><?php echo t('politic', 'cookies_control_title'); ?></h3>
                        <p><?php echo t('politic', 'cookies_control_text'); ?></p>

                        <h3><?php echo t('politic', 'cookies_browser_title'); ?></h3>
                        <p><?php echo t('politic', 'cookies_browser_text'); ?></p>
                        <ul>
                            <li><strong>Google Chrome:</strong> chrome://settings/cookies</li>
                            <li><strong>Mozilla Firefox:</strong> about:preferences#privacy</li>
                            <li><strong>Safari:</strong> Préférences > Confidentialité</li>
                            <li><strong>Microsoft Edge:</strong> edge://settings/privacy</li>
                        </ul>

                        <h3><?php echo t('politic', 'cookies_third_party_title'); ?></h3>
                        <p><?php echo t('politic', 'cookies_third_party_text'); ?></p>

                        <table class="cookie-table">
                            <thead>
                                <tr>
                                    <th><?php echo t('politic', 'cookies_provider'); ?></th>
                                    <th><?php echo t('politic', 'cookies_purpose'); ?></th>
                                    <th><?php echo t('politic', 'cookies_policy_link'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>Google Analytics</td>
                                    <td><?php echo t('politic', 'cookies_analytics_purpose'); ?></td>
                                    <td><a href="https://policies.google.com/privacy" target="_blank" class="view-policy-link"><?php echo t('politic', 'view_policy'); ?></a></td>
                                </tr>
                                <tr>
                                    <td>Facebook</td>
                                    <td><?php echo t('politic', 'cookies_facebook_purpose'); ?></td>
                                    <td><a href="https://www.facebook.com/policy/cookies/" target="_blank" class="view-policy-link"><?php echo t('politic', 'view_policy'); ?></a></td>
                                </tr>
                                <tr>
                                    <td>Hotjar</td>
                                    <td><?php echo t('politic', 'cookies_hotjar_purpose'); ?></td>
                                    <td><a href="https://www.hotjar.com/legal/policies/privacy/" target="_blank" class="view-policy-link"><?php echo t('politic', 'view_policy'); ?></a></td>
                                </tr>
                            </tbody>
                        </table>

                        <p class="last-updated"><?php echo t('politic', 'last_updated'); ?>: 01/06/2023</p>
                    </div>
                </div>

            <?php elseif ($section === 'legal'): ?>
                <div class="section">
                    <h2 class="section-title"><?php echo t('politic', 'legal_title'); ?></h2>
                    <div class="section-content">
                        <p><?php echo t('politic', 'legal_intro'); ?></p>

                        <h3><?php echo t('politic', 'legal_company_title'); ?></h3>
                        <div class="legal-list">
                            <div class="legal-item">
                                <label><?php echo t('politic', 'legal_form'); ?></label>
                                <p>Société par Actions Simplifiée (SAS)</p>
                            </div>
                            <div class="legal-item">
                                <label><?php echo t('politic', 'legal_capital'); ?></label>
                                <p>8 000 000 €</p>
                            </div>
                            <div class="legal-item">
                                <label><?php echo t('politic', 'legal_registration'); ?></label>
                                <p>RCS Lille Métropole 385 218 631</p>
                            </div>
                            <div class="legal-item">
                                <label><?php echo t('politic', 'legal_vat'); ?></label>
                                <p>FR 22 385 218 631</p>
                            </div>
                            <div class="legal-item">
                                <label><?php echo t('politic', 'legal_address'); ?></label>
                                <p>ZAC des 4 Vents<br>5 avenue Antoine Pinay<br>59510 Hem, France</p>
                            </div>
                            <div class="legal-item">
                                <label><?php echo t('politic', 'legal_phone'); ?></label>
                                <p>+33 3 20 20 37 77</p>
                            </div>
                            <div class="legal-item">
                                <label><?php echo t('politic', 'legal_email'); ?></label>
                                <p>contact@mondialrelay.fr</p>
                            </div>
                        </div>

                        <h3><?php echo t('politic', 'legal_director_title'); ?></h3>
                        <p><?php echo t('politic', 'legal_director_text'); ?></p>

                        <h3><?php echo t('politic', 'legal_hosting_title'); ?></h3>
                        <p>OVH<br>
                        SAS au capital de 10 174 560 €<br>
                        RCS Lille Métropole 424 761 419 00045<br>
                        2 rue Kellermann, 59100 Roubaix, France</p>

                        <h3><?php echo t('politic', 'legal_ip_title'); ?></h3>
                        <p><?php echo t('politic', 'legal_ip_text'); ?></p>

                        <h3><?php echo t('politic', 'legal_warning_title'); ?></h3>
                        <p><?php echo t('politic', 'legal_warning_text'); ?></p>

                        <h3><?php echo t('politic', 'legal_disputes_title'); ?></h3>
                        <p><?php echo t('politic', 'legal_disputes_text'); ?></p>

                        <h3><?php echo t('politic', 'legal_mediation_title'); ?></h3>
                        <p><?php echo t('politic', 'legal_mediation_text'); ?></p>

                        <h3><?php echo t('politic', 'legal_online_dispute_title'); ?></h3>
                        <p><?php echo t('politic', 'legal_online_dispute_text'); ?></p>
                        <p><a href="https://ec.europa.eu/consumers/odr/" target="_blank" class="view-policy-link">https://ec.europa.eu/consumers/odr/</a></p>

                        <h3><?php echo t('politic', 'legal_governing_law_title'); ?></h3>
                        <p><?php echo t('politic', 'legal_governing_law_text'); ?></p>

                        <p class="last-updated"><?php echo t('politic', 'last_updated'); ?>: 13/01/2025</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const navContainer = document.querySelector('.politic-nav-container');
            const activeTab = document.querySelector('.politic-nav-item.active');
            
            if (activeTab && navContainer) {
                setTimeout(function() {
                    navContainer.scrollLeft = activeTab.offsetLeft - (navContainer.clientWidth / 2) + (activeTab.clientWidth / 2);
                }, 100);
            }
        });
    </script>
</body>
</html>

<?php include_once __DIR__ . '/footer.php'; ?>
