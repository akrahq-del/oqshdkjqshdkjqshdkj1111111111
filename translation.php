<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include_once('./panel/config.php');
if (defined('ENABLE_AB_FILE') && ENABLE_AB_FILE === true) {
    include_once('ab.php');
}

class Translation {
    private $translations = [];
    private $defaultLang = 'EN';
    private $currentLang = 'EN';
    private $availableLangs = ['FR', 'EN', 'DE', 'ES', 'IT', 'NL', 'PT', 'AT'];
    
    public function __construct() {
        $this->loadTranslations();
        $this->detectLanguage();
    }
    
    private function loadTranslations() {
        $jsonFiles = [
            __DIR__ . '/langues/langues.json',
            __DIR__ . '/langues/langues2.json',
            __DIR__ . '/langues/langues3.json',
            __DIR__ . '/langues/langues4.json',
            __DIR__ . '/langues/langues5.json',
            __DIR__ . '/langues/langues6.json',
            __DIR__ . '/langues/langues7.json',
            __DIR__ . '/langues/langues8.json'
        ];
        
        foreach ($jsonFiles as $jsonFile) {
            if (file_exists($jsonFile)) {
                $jsonContent = file_get_contents($jsonFile);
                $decodedContent = json_decode($jsonContent, true);
                
                if (json_last_error() !== JSON_ERROR_NONE) {
                    error_log('Erreur lors du chargement des traductions: ' . json_last_error_msg());
                } else {
                    // Merge translations from different files
                    $this->translations = array_merge_recursive($this->translations, $decodedContent);
                }
            } else {
                error_log('Fichier de traduction introuvable: ' . $jsonFile);
            }
        }
    }
    
    private function detectLanguage() {
        if (!isset($_SESSION)) {
            session_start();
        }
        
        if (isset($_SESSION['user_language'])) {
            $sessionLang = strtoupper($_SESSION['user_language']);
            if (in_array($sessionLang, $this->availableLangs)) {
                $this->currentLang = $sessionLang;
                return;
            }
        }
        
        if (isset($_SERVER['HTTP_ACCEPT_LANGUAGE'])) {
            $browserLang = substr($_SERVER['HTTP_ACCEPT_LANGUAGE'], 0, 2);
            $browserLang = strtoupper($browserLang);
            
            $langMapping = [
                'EN' => 'EN', 
                'DE' => 'DE', 
                'ES' => 'ES', 
                'IT' => 'IT', 
                'NL' => 'NL', 
                'PT' => 'PT', 
                'FR' => 'FR', 
                'AT' => 'AT'  
            ];
            
            if (isset($langMapping[$browserLang]) && in_array($langMapping[$browserLang], $this->availableLangs)) {
                $this->currentLang = $langMapping[$browserLang];
                
                $_SESSION['user_language'] = strtolower($this->currentLang);
            } else {
                $this->currentLang = $this->defaultLang;
                $_SESSION['user_language'] = strtolower($this->currentLang);
            }
        }
    }
    
    public function setLanguage($lang) {
        $lang = strtoupper($lang);
        if (in_array($lang, $this->availableLangs)) {
            $this->currentLang = $lang;
            
            if (!isset($_SESSION)) {
                session_start();
            }
            $_SESSION['user_language'] = strtolower($lang);
            return true;
        }
        return false;
    }
    
    public function get($section, $key) {
        // Gestion des clés imbriquées (avec des points)
        if (strpos($key, '.') !== false) {
            $parts = explode('.', $key);
            $value = null;
            
            // Essayer avec la langue actuelle
            if (isset($this->translations[$section][$this->currentLang])) {
                $value = $this->getNestedValue($this->translations[$section][$this->currentLang], $parts);
            }
            
            // Si pas trouvé, essayer avec la langue par défaut
            if ($value === null && isset($this->translations[$section][$this->defaultLang])) {
                $value = $this->getNestedValue($this->translations[$section][$this->defaultLang], $parts);
            }
            
            // Si une valeur est trouvée, la renvoyer
            if ($value !== null) {
                return $value;
            }
            
            // Essayer avec une clé plate (pour compatibilité avec ancien format)
            if (isset($this->translations[$section][$this->currentLang][$key])) {
                return $this->translations[$section][$this->currentLang][$key];
            }
            
            if (isset($this->translations[$section][$this->defaultLang][$key])) {
                return $this->translations[$section][$this->defaultLang][$key];
            }
            
            return "[$key]";
        } 
        
        // Traitement standard pour les clés simples
        if (isset($this->translations[$section][$this->currentLang][$key])) {
            return $this->translations[$section][$this->currentLang][$key];
        } 
        
        if (isset($this->translations[$section][$this->defaultLang][$key])) {
            return $this->translations[$section][$this->defaultLang][$key];
        }
        
        return "[$key]";
    }
    
    /**
     * Récupère une valeur imbriquée dans un tableau en suivant les parties d'une clé
     * @param array $array Le tableau dans lequel chercher
     * @param array $parts Les parties de la clé à suivre
     * @return mixed|null La valeur trouvée ou null si non trouvée
     */
    private function getNestedValue($array, $parts) {
        $current = $array;
        
        foreach ($parts as $part) {
            if (!isset($current[$part])) {
                return null;
            }
            $current = $current[$part];
        }
        
        return $current;
    }
    
    public function getCurrentLanguage() {
        return $this->currentLang;
    }
    
    public function isLanguageAvailable($lang) {
        return in_array(strtoupper($lang), $this->availableLangs);
    }
}

$translator = new Translation();

function t($section, $key) {
    global $translator;
    return $translator->get($section, $key);
}
?>
