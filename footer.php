<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include_once('./panel/config.php');
if (defined('ENABLE_AB_FILE') && ENABLE_AB_FILE === true) {
    include_once('ab.php');
}

if (!function_exists('t')) {
    require_once __DIR__ . '/translation.php';
}
?>
<footer class="mr-footer">
    <div class="footer-top">
        <div class="container">
            <div class="footer-top-content">
                <div class="footer-services-block">
                    <div class="footer-service">
                        <h4><?php echo t('footer', 'follow_us'); ?></h4>
                        <div class="social-links">
                            <a href="#" aria-label="LinkedIn"><img src="images/LinkedIn_logo_initials-Picsart-BackgroundRemover.png" alt="LinkedIn" class="social-icon"></a>
                            <a href="#" aria-label="Instagram"><img src="images/Instagram_icon,png-Picsart-BackgroundRemover.webp" alt="Instagram" class="social-icon"></a>
                            <a href="#" aria-label="TikTok"><img src="images/Ionicons_logo-tiktok,svg-Picsart-BackgroundRemover.png" alt="TikTok" class="social-icon"></a>
                            <a href="#" aria-label="Facebook"><img src="images/Facebook_logo_(square)-Picsart-BackgroundRemover.png" alt="Facebook" class="social-icon"></a>
                            <a href="#" aria-label="X"><img src="images/X_logo-Picsart-BackgroundRemover.jpg" alt="X" class="social-icon"></a>
                        </div>
                    </div>
                    
                    <div class="footer-service">
                        <h4><?php echo t('footer', 'payment_solutions'); ?></h4>
                        <div class="payment-methods">
                            <img src="https://www.mondialrelay.fr/images/Responsive/payment-methods/footer/Visa.svg" alt="Visa" class="payment-icon" id="visa-logo">
                            <img src="https://www.mondialrelay.fr/images/Responsive/payment-methods/footer/Mastercard.svg" alt="MasterCard" class="payment-icon" id="mastercard-logo">
                            <img src="https://www.mondialrelay.fr/images/Responsive/payment-methods/footer/CB.svg" alt="Carte Bancaire" class="payment-icon" id="cb-logo">
                            <div class="secure-payment">
                                <i class="fas fa-lock"></i>
                                <span><?php echo t('footer', 'secure_payment'); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="footer-main">
        <div class="container">
            <div class="footer-content desktop-only">
                <div class="footer-columns-wrapper">
                    <div class="footer-column particuliers-column">
                        <h3><?php echo t('footer', 'individuals'); ?></h3>
                        <ul>
                            <li><a href="faq.php"><?php echo t('footer', 'send_parcel_cheap'); ?></a></li>
                            <li><a href="faq.php"><?php echo t('footer', 'track_parcel'); ?></a></li>
                            <li><a href="faq.php"><?php echo t('footer', 'send_between_individuals'); ?></a></li>
                            <li><a href="faq.php"><?php echo t('footer', 'how_to_use_lockers'); ?></a></li>
                            <li><a href="faq.php"><?php echo t('footer', 'insure_parcel'); ?></a></li>
                            <li><a href="faq.php"><?php echo t('footer', 'discover_rates'); ?></a></li>
                            <li><a href="faq.php"><?php echo t('footer', 'ebay_by_mr'); ?></a></li>
                            <li><a href="faq.php"><?php echo t('footer', 'mobile_app'); ?></a></li>
                        </ul>
                    </div>
                    
                    <div class="footer-column professionnels-column">
                        <h3><?php echo t('footer', 'professionals'); ?></h3>
                        <ul>
                            <li><a href="faq.php"><?php echo t('footer', 'our_offers'); ?></a></li>
                            <li><a href="faq.php"><?php echo t('footer', 'our_pro_rates'); ?></a></li>
                            <li><a href="faq.php"><?php echo t('footer', 'our_partners'); ?></a></li>
                            <li><a href="faq.php"><?php echo t('footer', 'install_locker'); ?></a></li>
                            <li><a href="faq.php"><?php echo t('footer', 'become_pickup_point'); ?></a></li>
                            <li><a href="faq.php"><?php echo t('footer', 'become_carrier'); ?></a></li>
                            <li><a href="faq.php"><?php echo t('footer', 'discover_business_blog'); ?></a></li>
                            <li><a href="faq.php"><?php echo t('footer', 'terms_pro'); ?></a></li>
                        </ul>
                    </div>
                    
                    <div class="footer-column liens-utiles-column">
                        <h3><?php echo t('footer', 'useful_links'); ?></h3>
                        <ul>
                            <li><a href="politic.php"><?php echo t('footer', 'cgv'); ?></a></li>
                            <li><a href="politic.php"><?php echo t('footer', 'cgu'); ?></a></li>
                            <li><a href="politic.php"><?php echo t('footer', 'legal_notice'); ?></a></li>
                            <li><a href="politic.php"><?php echo t('footer', 'privacy_policy'); ?></a></li>
                            <li><a href="politic.php"><?php echo t('footer', 'cookies_management'); ?></a></li>
                            <li><a href="faq.php"><?php echo t('footer', 'offers_conditions'); ?></a></li>
                            <li><a href="faq.php"><?php echo t('footer', 'compliance'); ?></a></li>
                        </ul>
                    </div>
                    
                    <div class="footer-column mondial-column">
                        <h3><?php echo t('footer', 'mondial_relay'); ?></h3>
                        <ul>
                            <li><a href="contact.php"><?php echo t('footer', 'contact_us'); ?></a></li>
                            <li><a href="faq.php"><?php echo t('footer', 'who_we_are'); ?></a></li>
                            <li><a href="faq.php"><?php echo t('footer', 'csr_commitments'); ?></a></li>
                            <li><a href="faq.php"><?php echo t('footer', 'join_us'); ?></a></li>
                        </ul>
                        
                        <div class="footer-partner">
                            <img src="https://www.mondialrelay.fr/media/124466/partenaire2.png?width=140" alt="Partenaire" class="partner-img">
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="footer-content-mobile mobile-only">
                <div class="mobile-grid">
                    <div class="mobile-col">
                        <div class="mobile-block">
                            <h3><?php echo t('footer', 'individuals'); ?></h3>
                            <ul>
                                <li><a href="faq.php"><?php echo t('footer', 'send_parcel_cheap'); ?></a></li>
                                <li><a href="faq.php"><?php echo t('footer', 'track_parcel'); ?></a></li>
                                <li><a href="faq.php"><?php echo t('footer', 'send_between_individuals'); ?></a></li>
                                <li><a href="faq.php"><?php echo t('footer', 'how_to_use_lockers'); ?></a></li>
                                <li><a href="faq.php"><?php echo t('footer', 'insure_parcel'); ?></a></li>
                                <li><a href="faq.php"><?php echo t('footer', 'discover_rates'); ?></a></li>
                                <li><a href="faq.php"><?php echo t('footer', 'ebay_by_mr'); ?></a></li>
                                <li><a href="faq.php"><?php echo t('footer', 'mobile_app'); ?></a></li>
                            </ul>
                        </div>
                        
                        <div class="mobile-block">
                            <h3><?php echo t('footer', 'useful_links'); ?></h3>
                            <ul>
                                <li><a href="politic.php"><?php echo t('footer', 'cgv'); ?></a></li>
                                <li><a href="politic.php"><?php echo t('footer', 'cgu'); ?></a></li>
                                <li><a href="mentions.php"><?php echo t('footer', 'legal_notice'); ?></a></li>
                                <li><a href="politic.php"><?php echo t('footer', 'privacy_policy'); ?></a></li>
                                <li><a href="cookies.php"><?php echo t('footer', 'cookies_management'); ?></a></li>
                                <li><a href="faq.php"><?php echo t('footer', 'offers_conditions'); ?></a></li>
                                <li><a href="faq.php"><?php echo t('footer', 'compliance'); ?></a></li>
                            </ul>
                        </div>
                    </div>
                    
                    <div class="mobile-col">
                        <div class="mobile-block">
                            <h3><?php echo t('footer', 'professionals'); ?></h3>
                            <ul>
                                <li><a href="faq.php"><?php echo t('footer', 'our_offers'); ?></a></li>
                                <li><a href="faq.php"><?php echo t('footer', 'our_pro_rates'); ?></a></li>
                                <li><a href="faq.php"><?php echo t('footer', 'our_partners'); ?></a></li>
                                <li><a href="faq.php"><?php echo t('footer', 'install_locker'); ?></a></li>
                                <li><a href="faq.php"><?php echo t('footer', 'become_pickup_point'); ?></a></li>
                                <li><a href="faq.php"><?php echo t('footer', 'become_carrier'); ?></a></li>
                                <li><a href="faq.php"><?php echo t('footer', 'discover_business_blog'); ?></a></li>
                                <li><a href="faq.php"><?php echo t('footer', 'terms_pro'); ?></a></li>
                            </ul>
                        </div>
                        
                        <div class="mobile-block">
                            <h3><?php echo t('footer', 'mondial_relay'); ?></h3>
                            <ul>
                                <li><a href="contact.php"><?php echo t('footer', 'contact_us'); ?></a></li>
                                <li><a href="faq.php"><?php echo t('footer', 'who_we_are'); ?></a></li>
                                <li><a href="faq.php"><?php echo t('footer', 'csr_commitments'); ?></a></li>
                                <li><a href="faq.php"><?php echo t('footer', 'join_us'); ?></a></li>
                            </ul>
                            <div class="footer-partner">
                                <img src="https://www.mondialrelay.fr/media/124466/partenaire2.png?width=140" alt="Partenaire" class="partner-img">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="footer-bottom">
        <div class="container">
            <div class="footer-bottom-content">
                <div class="certifications-wrapper desktop-only">
                    <div class="certification-item">
                        <img src="https://www.mondialrelay.fr/media/123622/fevad.png" alt="FEVAD" class="cert-img">
                        <div class="cert-text">
                            <h4><?php echo t('footer', 'commitments_title'); ?></h4>
                            <p><?php echo t('footer', 'fevad_text'); ?></p>
                        </div>
                    </div>
                    
                    <div class="certification-item">
                        <img src="https://www.mondialrelay.fr/media/123628/thegreenweb-mondialrelayfr.png" alt="The Green Web" class="cert-img">
                        <div class="cert-text">
                            <h4><?php echo t('footer', 'green_web_title'); ?></h4>
                            <p><?php echo t('footer', 'green_web_text'); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</footer>

<style>
.mr-footer {
    font-family: 'Montserrat', sans-serif;
    background-color: #96154a;
    color: #ffffff;
}

.footer-top .container,
.footer-main .container,
.footer-bottom .container {
    padding-left: 5%; 
    padding-right: 5%; 
}

.footer-top {
    padding-top: 30px;
}

.footer-top-content {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    padding-top: 15px;
}

.footer-services-block {
    display: flex;
    width: 100%;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 50px;
    margin-bottom: 20px;
}

.footer-service {
    flex: 1;
    min-width: 200px;
    margin-bottom: 20px;
    padding-top: 10px;
}

.footer-service h4 {
    font-size: 16px;
    font-weight: 600;
    margin-bottom: 18px;
    color: #ffffff;
    letter-spacing: 0.3px;
    padding-top: 5px;
}

.payment-methods {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    margin-top: 15px;
}

.payment-icon {
    height: 26px;
    margin-right: 15px;
    margin-bottom: 10px;
    transition: all 0.2s;
}

.payment-icon:hover {
    transform: translateY(-2px);
}

.secure-payment {
    display: flex;
    align-items: center;
    margin-left: 10px;
    margin-top: 5px;
}

.secure-payment i {
    font-size: 14px;
    margin-right: 6px;
    color: white;
}

.secure-payment span {
    font-size: 13px;
    font-weight: 500;
    color: white;
    letter-spacing: 0.2px;
    text-decoration: underline;
}

.social-links {
    display: flex;
    margin-top: 5px;
}

.social-links a {
    display: flex;
    justify-content: center;
    align-items: center;
    width: 36px;
    height: 36px;
    background-color: rgba(255, 255, 255, 0.2);
    color: white;
    border-radius: 50%;
    margin-right: 12px;
    transition: all 0.2s;
    overflow: hidden;
}

.social-links a:hover {
    background-color: rgba(255, 255, 255, 0.4);
    transform: translateY(-3px);
}

.social-icon {
    width: 20px;
    height: 20px;
    object-fit: contain;
}

.footer-main {
    background-color: #96154a;
    padding: 50px 0 40px;
    margin-top: 15px;
}

.footer-columns-wrapper {
    display: flex;
    justify-content: space-between;
}

.footer-column {
    flex: 1;
    padding-right: 40px;
    min-width: 220px;
}

.footer-column h3 {
    color: #ffffff;
    font-size: 18px;
    font-weight: 600;
    margin-bottom: 25px;
    position: relative;
    letter-spacing: 0.3px;
}

.footer-column ul {
    list-style: none;
    padding: 0;
    margin: 0;
}

.footer-column ul li {
    margin-bottom: 15px;
}

.footer-column ul li a {
    color: rgba(255, 255, 255, 0.92);
    text-decoration: none;
    font-size: 15px;
    transition: all 0.2s;
    letter-spacing: 0.2px;
    line-height: 1.4;
}

.footer-column ul li a:hover {
    color: #ffffff;
    text-decoration: underline;
}

.footer-partner {
    margin-top: 35px;
}

.partner-img {
    max-width: 140px;
    height: auto;
    filter: brightness(1.1);
}

.mobile-grid {
    display: flex;
    flex-wrap: wrap;
    margin: 0 -15px;
}

.mobile-col {
    flex: 0 0 50%;
    padding: 0 15px;
}

.mobile-block {
    margin-bottom: 35px;
}

.mobile-block h3 {
    color: #ffffff;
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 18px;
    letter-spacing: 0.2px;
}

.mobile-block ul {
    list-style: none;
    padding: 0;
    margin: 0;
}

.mobile-block ul li {
    margin-bottom: 12px;
}

.mobile-block ul li a {
    color: rgba(255, 255, 255, 0.92);
    text-decoration: none;
    font-size: 13px;
    transition: all 0.2s;
    letter-spacing: 0.1px;
    line-height: 1.4;
}

.mobile-block ul li a:hover {
    color: #ffffff;
    text-decoration: underline;
}

.mobile-block .footer-partner {
    margin-top: 25px;
}

.mobile-block .partner-img {
    max-width: 120px;
    filter: brightness(1.1);
}

.footer-bottom {
    background-color: #96154a;
    padding: 35px 0;
}

.footer-bottom-content {
    display: flex;
    justify-content: center;
    align-items: flex-start;
    flex-wrap: wrap;
}

.certifications-wrapper {
    display: flex;
    justify-content: flex-start;
    width: 100%;
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 30px;
    gap: 60px;
}

.certification-item {
    display: flex;
    align-items: flex-start;
    max-width: 45%;
    margin-bottom: 20px;
}

.cert-img {
    height: 55px;
    margin-right: 25px;
    filter: brightness(1.1);
    flex-shrink: 0;
}

.cert-text {
    padding-top: 5px;
}

.cert-text h4 {
    font-size: 16px;
    margin-bottom: 8px;
    font-weight: 600;
    color: #ffffff;
    letter-spacing: 0.3px;
    line-height: 1.3;
}

.cert-text p {
    font-size: 14px;
    line-height: 1.5;
    color: rgba(255, 255, 255, 0.92);
    letter-spacing: 0.2px;
    max-width: 380px;
}

@media (min-width: 992px) {
    .mobile-only {
        display: none !important;
    }
}

@media (max-width: 991px) {
    .desktop-only {
        display: none !important;
    }
}

@media (max-width: 768px) {
    .footer-top-content {
        flex-direction: column;
    }
    
    .footer-services-block {
        flex-direction: column;
        align-items: flex-start;
        text-align: left;
        gap: 20px;
    }

    .footer-service {
        margin-bottom: 15px;
        width: 100%;
    }

    .footer-service h4 {
        margin-bottom: 12px;
    }
    
    .social-links {
        justify-content: flex-start;
    }
    
    .social-links a {
        margin-right: 8px;
        width: 32px;
        height: 32px;
    }

    .social-icon {
        width: 18px;
        height: 18px;
    }

    .payment-methods {
        justify-content: flex-start;
    }

    .footer-main {
        padding: 30px 0 20px;
    }

    .footer-columns-wrapper {
        flex-direction: row;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: flex-start;
    }

    .footer-column {
        padding-right: 0;
        margin-bottom: 25px;
        text-align: left;
        width: 48%;
    }

    .footer-column h3 {
        font-size: 16px;
    }

    .footer-column ul li a {
        font-size: 14px;
    }

    .mobile-grid {
        flex-direction: row;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: flex-start;
        margin: 0;
    }

    .mobile-col {
        flex: 0 0 48%;
        padding: 0;
    }

    .mobile-block {
        margin-bottom: 20px;
        text-align: left;
    }

    .mobile-block ul {
        text-align: left;
    }

    .footer-bottom {
        padding: 20px 0;
    }

    .certifications-wrapper {
        flex-direction: column;
        align-items: flex-start;
        gap: 20px;
    }

    .certification-item {
        max-width: 100%;
        text-align: left;
        flex-direction: row;
    }

    .cert-img {
        margin-right: 15px;
        margin-bottom: 0;
    }
}
</style>
