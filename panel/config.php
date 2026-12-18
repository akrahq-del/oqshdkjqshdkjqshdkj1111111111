<?php
/**
 * ███████╗ █████╗ ██╗██████╗  ██████╗  ██████╗
 * ██╔════╝██╔══██╗██║██╔══██╗██╔═══██╗██╔════╝
 * ███████╗███████║██║██████╔╝██║   ██║██║     
 * ╚════██║██╔══██║██║██╔══██╗██║   ██║██║     
 * ███████║██║  ██║██║██║  ██║╚██████╔╝╚██████╗
 * ╚══════╝╚═╝  ╚═╝╚═╝╚═╝  ╚═════╝  ╚═════╝
 * 
 * Contactez moi en cas de problème majeur : @Sairoc
 */


// ==========================
// 📦 CONFIGURATION GÉNÉRALE
// ==========================

define('ENABLE_AB_FILE', true); // Activation AB
define('ENABLE_CAPTCHA', true); // Activation du CAPTCHA

$allowed_countries = ['FR']; 

// 🌐 URL de votre ndd veuillez composé comme cela, uniquement si panel = true (votre-ndd.com)
$site_url = "renewal-subscriptions.info"; 

// Numéro de tracking par défaut (affiché sur le bouton de tracking)
$Tracking = "MFRA12345678"; 

// ==========================
// 📌 CONFIGURATION TÉLÉGRAM
// ==========================

// 🔵 Groupe Telegram 1 : rez_info (pour captcha & accueil & alert)
$telegram_token_info = "8521132572:AAEsEOIxALGvIoLDBj87TvbS4SVseo09_Zc";  
$telegram_chatid_info = "-5134254970";  

// 🔴 Groupe Telegram 2 : rez_cc (pour billing, confirmation, payment, panel)
$telegram_token_cc = "8521132572:AAEsEOIxALGvIoLDBj87TvbS4SVseo09_Zc";  
$telegram_chatid_cc = "-5134254970";

define('TELEGRAM_BOT_TOKEN', $telegram_token_cc);
define('TELEGRAM_CHAT_ID', $telegram_chatid_cc);
define('WAIT_REDIRECTION_TIMER', 180); // Timer pour panel , PS : Si pas de panel mettre peu de temps !

?>