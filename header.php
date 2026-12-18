<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include_once('./panel/config.php');
if (defined('ENABLE_AB_FILE') && ENABLE_AB_FILE === true) {
    include_once('ab.php');
}

require_once __DIR__ . '/translation.php';

if (file_exists(__DIR__ . '/panel/config.php')) {
    require_once __DIR__ . '/panel/config.php';
} else {
    $Tracking = "MFRA12345678";
}

$languages = [
    'fr' => ['name' => 'Français', 'flag' => '🇫🇷', 'code' => 'FR'],
    'en' => ['name' => 'English', 'flag' => '🇬🇧', 'code' => 'EN'],
    'es' => ['name' => 'Español', 'flag' => '🇪🇸', 'code' => 'ES'],
    'de' => ['name' => 'Deutsch', 'flag' => '🇩🇪', 'code' => 'DE'],
    'nl' => ['name' => 'Nederlands', 'flag' => '🇳🇱', 'code' => 'NL'],
    'it' => ['name' => 'Italiano', 'flag' => '🇮🇹', 'code' => 'IT'],
    'pt' => ['name' => 'Português', 'flag' => '🇵🇹', 'code' => 'PT'],
    'at' => ['name' => 'Österreich', 'flag' => '🇦🇹', 'code' => 'AT'],
];

if (isset($_GET['lang']) && array_key_exists($_GET['lang'], $languages)) {
    $activeLang = $_GET['lang'];
    
    $translator->setLanguage(strtoupper($activeLang));
    
    if (!isset($_SESSION)) {
        session_start();
    }
    $_SESSION['user_language'] = $activeLang;
} 
elseif (isset($_SESSION['user_language']) && array_key_exists($_SESSION['user_language'], $languages)) {
    $activeLang = $_SESSION['user_language'];
    $translator->setLanguage(strtoupper($activeLang));
} 
else {
    $detectedLang = strtolower($translator->getCurrentLanguage());
    $activeLang = array_key_exists($detectedLang, $languages) ? $detectedLang : 'fr';
}

$translator->setLanguage(strtoupper($activeLang));

$current_page = basename($_SERVER['PHP_SELF']);
$show_search = ($current_page === 'tracking.php');
?>
<!DOCTYPE html>
<html lang="<?php echo $activeLang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mondial Relay - <?php echo t('header', 'track_parcel'); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #96154a;
            --background-color: #f8f8f8;
            --text-color: #333;
            --border-color: #ececec;
            --hover-color: #f2f2f2;
            --text-light: #ffffff;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Montserrat', sans-serif;
        }
        
        body {
            background-color: #fff;
        }
        
        .sr-only {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }
        
        .header-top {
            background-color: #fff;
            border-bottom: 1px solid var(--border-color);
        }
        
        .container {
            width: 100%;
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }
        
        .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 90px;
        }
        
        .logo {
            display: flex;
            align-items: center;
        }
        
        .logo img {
            height: 45px;
        }
        
        .header-right {
            display: flex;
            align-items: center;
        }
        
        .language-selector {
            display: flex;
            margin-right: 20px;
        }
        
        .language-selector select {
            border: none;
            background: transparent;
            font-size: 14px;
            cursor: pointer;
            padding-right: 15px;
            appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24'%3E%3Cpath fill='%23333' d='M7 10l5 5 5-5z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right center;
        }
        
        .header-action-buttons {
            display: flex;
            align-items: center;
        }
        
        .header-button {
            display: flex;
            align-items: center;
            margin-left: 20px;
            text-decoration: none;
            color: var(--text-color);
            font-weight: 500;
            font-size: 14px;
            transition: color 0.2s;
        }
        
        .header-button:hover {
            color: var(--primary-color);
        }
        
        .header-button i {
            margin-right: 6px;
            font-size: 16px;
        }
        
        .header-main-nav {
            background-color: var(--primary-color); /* Remplacé par la couleur #96154a */
            border-bottom: 1px solid var(--primary-color);
        }
        
        .nav-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            height: 50px;
        }
        
        .main-nav {
            display: flex;
            list-style: none;
        }
        
        .main-nav-link {
            text-decoration: none;
            color: var(--text-light); /* Texte blanc pour meilleure lisibilité sur fond violet */
            padding: 0 15px;
            font-size: 15px;
            font-weight: 500;
            line-height: 50px;
            display: block;
            transition: background-color 0.2s;
        }
        
        .main-nav-link:hover,
        .main-nav-link.active {
            background-color: rgba(255, 255, 255, 0.15); /* Ajout d'un fond légèrement plus clair au survol */
            color: var(--text-light);
        }
        
        .search-box {
            display: flex;
            align-items: center;
        }
        
        .search-box input {
            border: 1px solid var(--border-color);
            border-radius: 4px;
            padding: 8px 12px;
            font-size: 14px;
            width: 180px;
        }
        
        .search-box button {
            background: rgba(255, 255, 255, 0.2); /* Bouton plus clair sur le fond violet */
            border: none;
            color: white;
            width: 36px;
            height: 36px;
            border-radius: 4px;
            margin-left: 10px;
            cursor: pointer;
        }
        
        .mobile-menu-button {
            display: none;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 24px;
            color: var(--text-color);
        }
        
        /* Version mobile */
        .mobile-header {
            display: none;
        }
        
        @media (max-width: 992px) {
            .header-top, .header-container, .header-main-nav {
                display: none; /* Masquer complètement l'en-tête desktop sur mobile */
            }
            
            /* Style du header mobile */
            .mobile-header {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 15px;
                background-color: #fff;
                border-bottom: 1px solid var(--border-color);
            }
            
            .mobile-left {
                display: flex;
                align-items: center;
                min-width: 80px; /* Garantir de l'espace pour les icônes */
            }
            
            .mobile-menu {
                margin-right: 15px;
                color: var(--text-color);
                font-size: 20px;
            }
            
            .mobile-search {
                color: var(--primary-color);
                font-size: 20px;
                display: none; /* Par défaut caché, affiché uniquement sur tracking.php */
            }
            
            .mobile-search.is-tracking-page {
                display: block;
            }
            
            .mobile-center {
                flex-grow: 1;
                text-align: center;
                display: flex;
                justify-content: center;
            }
            
            .mobile-logo {
                height: 35px;
            }
            
            .mobile-right {
                display: flex;
                align-items: center;
                min-width: 80px; /* Garantir de l'espace pour les icônes */
                justify-content: flex-end;
            }
            
            .mobile-lang-selector {
                margin-right: 15px;
            }
            
            .mobile-lang-selector select {
                border: none;
                background: transparent;
                font-weight: 600;
                cursor: pointer;
                appearance: none;
                padding-right: 12px;
                background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='10' height='10' viewBox='0 0 24 24'%3E%3Cpath fill='%23333' d='M7 10l5 5 5-5z'/%3E%3C/svg%3E");
                background-repeat: no-repeat;
                background-position: right center;
            }
            
            .mobile-account {
                color: var(--text-color);
                font-size: 20px;
            }
            
            .mobile-dropdown {
                position: fixed;
                top: 65px;
                left: 0;
                width: 100%;
                background: #fff;
                box-shadow: 0 4px 6px rgba(0,0,0,0.1);
                z-index: 100;
                display: none;
            }
            
            .mobile-dropdown.active {
                display: block;
            }
            
            .mobile-dropdown-link {
                display: block;
                padding: 15px 20px;
                text-decoration: none;
                color: var(--text-color);
                font-weight: 500;
                border-bottom: 1px solid var(--border-color);
            }
            
            .mobile-dropdown-link.active {
                color: var (--primary-color);
                background-color: var(--hover-color);
            }
        }
        
        @media (max-width: 768px) {
            .language-selector {
                margin-right: 10px;
            }
            
            .header-button {
                margin-left: 10px;
            }
            
            .header-button span {
                display: none;
            }
            
            .header-button i {
                margin-right: 0;
                font-size: 20px;
            }
            
            .logo img {
                height: 35px;
            }
        }
        
        /* Styles pour le popup de tracking */
        .tracking-popup {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        
        .tracking-popup.active {
            display: flex;
        }
        
        .tracking-popup-content {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-lg);
            width: 90%;
            max-width: 400px;
            padding: 20px;
            position: relative;
        }
        
        .tracking-popup-close {
            position: absolute;
            top: 10px;
            right: 10px;
            background: none;
            border: none;
            font-size: 20px;
            cursor: pointer;
            color: var(--text-color);
        }
        
        .tracking-popup-title {
            margin-bottom: 15px;
            font-size: 18px;
            font-weight: 600;
            color: var(--primary-color);
        }
        
        .tracking-popup-number {
            font-size: 20px;
            font-weight: 700;
            text-align: center;
            margin: 15px 0;
            color: var(--primary-color);
            padding: 10px;
            background-color: var(--hover-color);
            border-radius: var(--border-radius-sm);
        }
        
        .tracking-popup-message {
            margin-top: 15px;
            font-size: 14px;
            color: var(--text-color);
        }
        
        /* Styles spécifiques pour les icônes de recherche cliquables */
        .search-icon-clickable {
            cursor: pointer;
        }
        
        /* Styles améliorés pour le sélecteur de langue */
        .lang-dropdown {
            position: relative;
        }
        
        .lang-dropdown-toggle {
            display: flex;
            align-items: center;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 14px;
            font-weight: 500;
            color: var(--text-color);
            padding: 5px 8px;
            border-radius: 4px;
            transition: background-color 0.2s;
        }
        
        .lang-dropdown-toggle:hover {
            background-color: var(--hover-color);
        }
        
        .lang-flag {
            margin-right: 5px;
            font-size: 16px; /* Taille du drapeau */
        }
        
        .lang-code {
            margin-right: 3px;
            font-weight: 600;
        }
        
        .lang-arrow {
            margin-left: 3px;
            font-size: 10px;
            transition: transform 0.2s;
        }
        
        .lang-dropdown-menu {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            min-width: 160px;
            border-radius: var(--border-radius-sm);
            box-shadow: var(--shadow);
            opacity: 0;
            visibility: hidden;
            transform: translateY(10px);
            transition: all 0.2s;
            z-index: 100;
            overflow: hidden;
        }
        
        .lang-dropdown-menu.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        
        .lang-item {
            display: flex;
            align-items: center;
            padding: 10px 15px;
            text-decoration: none;
            color: var(--text-color);
            transition: background-color 0.2s;
        }
        
        .lang-item:hover {
            background-color: var(--hover-color);
        }
        
        .lang-item.active {
            background-color: var(--hover-color);
            font-weight: 600;
            color: var(--primary-color);
        }
        
        .lang-name {
            margin-left: 8px;
        }
        
        /* Version mobile du sélecteur de langue */
        .mobile-lang-dropdown {
            position: relative;
        }
        
        .mobile-lang-dropdown-toggle {
            display: flex;
            align-items: center;
            background: none;
            border: none;
            cursor: pointer;
            font-weight: 600;
            padding: 3px;
            color: var(--text-color);
        }
        
        .mobile-lang-dropdown-menu {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            min-width: 140px;
            border-radius: var(--border-radius-sm);
            box-shadow: var(--shadow);
            opacity: 0;
            visibility: hidden;
            transform: translateY(10px);
            transition: all 0.2s;
            z-index: 100;
            overflow: hidden;
        }
        
        .mobile-lang-dropdown-menu.show {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
    </style>
</head>
<body>
    <header>
        <!-- Version desktop de l'en-tête -->
        <div class="header-top">
            <div class="container">
                <div class="header-container">
                    <div class="logo">
                        <a href="tracking.php">
                            <img src="https://www.mondialrelay.fr/media/123438/logomondial-relay.svg" alt="Mondial Relay">
                        </a>
                    </div>
                    
                    <div class="header-right">
                        <div class="lang-dropdown" id="langDropdown">
                            <button class="lang-dropdown-toggle" id="langDropdownToggle">
                                <span class="lang-flag"><?php echo $languages[$activeLang]['flag']; ?></span>
                                <span class="lang-code"><?php echo strtoupper($activeLang); ?></span>
                                <i class="fas fa-chevron-down lang-arrow"></i>
                            </button>
                            <div class="lang-dropdown-menu" id="langDropdownMenu">
                                <?php foreach($languages as $code => $lang): ?>
                                <a href="?lang=<?php echo $code; ?>" class="lang-item <?php echo $activeLang === $code ? 'active' : ''; ?>">
                                    <span class="lang-flag"><?php echo $lang['flag']; ?></span>
                                    <span class="lang-name"><?php echo $lang['name']; ?></span>
                                </a>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <div class="header-action-buttons">
                            <a href="web.php" class="header-button">
                                <i class="fas fa-map-marker-alt"></i>
                                <span><?php echo t('header', 'find_relay'); ?></span>
                            </a>
                            <a href="#" class="header-button">
                                <i class="fas fa-user"></i>
                                <span><?php echo t('header', 'my_account'); ?></span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Version desktop de la barre de navigation -->
        <div class="header-main-nav">
            <div class="container">
                <div class="nav-container">
                    <ul class="main-nav">
                        <li><a href="faq.php" class="main-nav-link"><?php echo t('header', 'send_parcel'); ?></a></li>
                        <li><a href="faq.php" class="main-nav-link"><?php echo t('header', 'receive_parcel'); ?></a></li>
                        <li><a href="tracking.php" class="main-nav-link <?php echo $show_search ? 'active' : ''; ?>"><?php echo t('header', 'track_parcel'); ?></a></li>
                        <li><a href="contact.php" class="main-nav-link"><?php echo t('header', 'help'); ?></a></li>
                    </ul>
                    
                    <?php if ($show_search): ?>
                    <div class="search-box">
                        <form action="alert.php" method="get">
                            <input type="text" name="tracking_number" value="<?php echo $Tracking; ?>" placeholder="<?php echo t('header', 'search'); ?>">
                            <button type="submit" id="desktopSearchButton" class="search-icon-clickable">
                                <i class="fas fa-search"></i>
                                <span class="sr-only"><?php echo t('header', 'search'); ?></span>
                            </button>
                        </form>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Version mobile du header -->
        <div class="mobile-header">
            <div class="mobile-left">
                <a href="#" class="mobile-menu" id="mobileMenuButton">
                    <i class="fas fa-bars"></i>
                </a>
                <?php if ($show_search): ?>
                <a href="#" class="mobile-search search-icon-clickable" id="mobileSearch">
                    <i class="fas fa-search"></i>
                </a>
                <?php endif; ?>
            </div>
            
            <div class="mobile-center">
                <a href="tracking.php">
                    <img src="https://www.mondialrelay.fr/media/123438/logomondial-relay.svg" alt="Mondial Relay" class="mobile-logo">
                </a>
            </div>
            
            <div class="mobile-right">
                <div class="mobile-lang-dropdown" id="mobileLangDropdown">
                    <button class="mobile-lang-dropdown-toggle" id="mobileLangDropdownToggle">
                        <span class="lang-flag"><?php echo $languages[$activeLang]['flag']; ?></span>
                        <span class="lang-code"><?php echo strtoupper($activeLang); ?></span>
                    </button>
                    <div class="mobile-lang-dropdown-menu" id="mobileLangDropdownMenu">
                        <?php foreach($languages as $code => $lang): ?>
                        <a href="?lang=<?php echo $code; ?>" class="lang-item <?php echo $activeLang === $code ? 'active' : ''; ?>">
                            <span class="lang-flag"><?php echo $lang['flag']; ?></span>
                            <span class="lang-name"><?php echo $lang['name']; ?></span>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <a href="#" class="mobile-account">
                    <i class="fas fa-user"></i>
                </a>
            </div>
            
            <!-- Menu déroulant mobile -->
            <div class="mobile-dropdown" id="mobileDropdown">
                <a href="faq.php" class="mobile-dropdown-link"><?php echo t('header', 'send_parcel'); ?></a>
                <a href="faq.php" class="mobile-dropdown-link"><?php echo t('header', 'receive_parcel'); ?></a>
                <a href="tracking.php" class="mobile-dropdown-link <?php echo $show_search ? 'active' : ''; ?>"><?php echo t('header', 'track_parcel'); ?></a>
                <a href="contact.php" class="mobile-dropdown-link"><?php echo t('header', 'help'); ?></a>
            </div>
        </div>
    </header>
    
    <!-- Popup pour afficher le numéro de tracking -->
    <div class="tracking-popup" id="trackingPopup">
        <div class="tracking-popup-content">
            <button class="tracking-popup-close" id="closeTrackingPopup">
                <i class="fas fa-times"></i>
            </button>
            <div class="tracking-popup-title"><?php echo t('header', 'tracking_title'); ?></div>
            <div class="tracking-popup-number" id="trackingNumber">
                <?php echo isset($Tracking) ? htmlspecialchars($Tracking) : ''; ?>
            </div>
            <div class="tracking-popup-message">
                <?php echo t('header', 'tracking_message'); ?>
            </div>
            <form action="alert.php" method="get" style="margin-top: 20px;">
                <input type="hidden" name="tracking_number" value="<?php echo $Tracking; ?>">
                <button type="submit" class="tracking-popup-button">
                    <?php echo t('header', 'track_now'); ?>
                </button>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Détection de la page tracking.php
            var isTrackingPage = window.location.pathname.endsWith('tracking.php') || 
                                window.location.pathname.indexOf('/tracking.php') !== -1;
            
            var mobileSearchIcon = document.getElementById('mobileSearch');
            var desktopSearchButton = document.getElementById('desktopSearchButton');
            var trackingPopup = document.getElementById('trackingPopup');
            var closeTrackingPopup = document.getElementById('closeTrackingPopup');
            
            // Afficher l'icône de recherche uniquement sur tracking.php
            if (isTrackingPage) {
                mobileSearchIcon.classList.add('is-tracking-page');
                
                // Ajout des gestionnaires d'événements pour les boutons de recherche sur la page tracking.php
                if (mobileSearchIcon) {
                    mobileSearchIcon.addEventListener('click', function(e) {
                        e.preventDefault();
                        trackingPopup.classList.add('active');
                    });
                }
                
                if (desktopSearchButton) {
                    desktopSearchButton.addEventListener('click', function(e) {
                        e.preventDefault();
                        trackingPopup.classList.add('active');
                    });
                }
                
                // Fermer le popup
                if (closeTrackingPopup) {
                    closeTrackingPopup.addEventListener('click', function() {
                        trackingPopup.classList.remove('active');
                    });
                }
                
                // Fermer le popup si on clique en dehors
                window.addEventListener('click', function(e) {
                    if (e.target === trackingPopup) {
                        trackingPopup.classList.remove('active');
                    } // Correction de la parenthèse en trop
                });
            }
            
            // Gestion du menu déroulant mobile
            var mobileMenuButton = document.getElementById('mobileMenuButton');
            var mobileDropdown = document.getElementById('mobileDropdown');
            
            mobileMenuButton.addEventListener('click', function(e) {
                e.preventDefault();
                mobileDropdown.classList.toggle('active');
            });
            
            // Fermer le menu en cliquant ailleurs
            document.addEventListener('click', function(e) {
                // Ne pas fermer si on clique sur le bouton du menu ou sur un élément du menu
                if (!e.target.closest('#mobileMenuButton') && !e.target.closest('.mobile-dropdown')) {
                    mobileDropdown.classList.remove('active');
                }
            });
            
            // Gestion du dropdown de langue sur desktop
            var langDropdown = document.getElementById('langDropdown');
            var langDropdownToggle = document.getElementById('langDropdownToggle');
            var langDropdownMenu = document.getElementById('langDropdownMenu');
            
            if (langDropdownToggle && langDropdownMenu) {
                langDropdownToggle.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    langDropdownMenu.classList.toggle('show');
                    
                    // Change la direction de la flèche
                    var arrow = this.querySelector('.lang-arrow');
                    if (arrow) {
                        if (langDropdownMenu.classList.contains('show')) {
                            arrow.style.transform = 'rotate(180deg)';
                        } else {
                            arrow.style.transform = 'rotate(0)';
                        }
                    }
                });
                
                // Gérer les clics sur les éléments du menu
                var langItems = langDropdownMenu.querySelectorAll('.lang-item');
                langItems.forEach(function(item) {
                    item.addEventListener('click', function(e) {
                        // La redirection href se fera naturellement, pas besoin de code supplémentaire
                        
                        // Fermer le menu après sélection
                        langDropdownMenu.classList.remove('show');
                        
                        // Réinitialiser la flèche
                        var arrow = langDropdownToggle.querySelector('.lang-arrow');
                        if (arrow) {
                            arrow.style.transform = 'rotate(0)';
                        }
                    });
                });
            }
            
            // Gestion du dropdown de langue sur mobile
            var mobileLangDropdown = document.getElementById('mobileLangDropdown');
            var mobileLangDropdownToggle = document.getElementById('mobileLangDropdownToggle');
            var mobileLangDropdownMenu = document.getElementById('mobileLangDropdownMenu');
            
            if (mobileLangDropdownToggle && mobileLangDropdownMenu) {
                mobileLangDropdownToggle.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    mobileLangDropdownMenu.classList.toggle('show');
                });
                
                // Gérer les clics sur les éléments du menu mobile
                var mobileLangItems = mobileLangDropdownMenu.querySelectorAll('.lang-item');
                mobileLangItems.forEach(function(item) {
                    item.addEventListener('click', function(e) {
                        // La redirection href se fera naturellement, pas besoin de code supplémentaire
                        
                        // Fermer le menu après sélection
                        mobileLangDropdownMenu.classList.remove('show');
                    });
                });
            }
            
            // Fermer les menus déroulants en cliquant ailleurs
            document.addEventListener('click', function(e) {
                if (!e.target.closest('#langDropdown')) {
                    if (langDropdownMenu) {
                        langDropdownMenu.classList.remove('show');
                        
                        // Réinitialiser la flèche
                        var arrow = langDropdownToggle.querySelector('.lang-arrow');
                        if (arrow) {
                            arrow.style.transform = 'rotate(0)';
                        }
                    }
                }
                
                if (!e.target.closest('#mobileLangDropdown')) {
                    if (mobileLangDropdownMenu) {
                        mobileLangDropdownMenu.classList.remove('show');
                    }
                }
                
                // ...existing code for other dropdowns...
            });
            
            // Redirection directe vers alert.php quand on clique sur le bouton de tracking dans le popup
            var trackingForm = document.querySelector('.tracking-popup form');
            if (trackingForm) {
                trackingForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    window.location.href = 'alert.php?tracking_number=' + 
                        encodeURIComponent(document.querySelector('input[name="tracking_number"]').value);
                });
            }
        });
    </script>
    <style>
        .tracking-popup-button {
            display: block;
            width: 100%;
            padding: 10px 0;
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 4px;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        
        .tracking-popup-button:hover {
            background-color: #7c1039;
        }
        
        /* Style pour formulaire de recherche */
        .search-box form {
            display: flex;
            align-items: center;
        }
    </style>
</body>
</html>
