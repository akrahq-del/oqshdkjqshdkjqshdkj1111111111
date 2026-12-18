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

$filter = isset($_GET['filter']) ? htmlspecialchars($_GET['filter']) : '';
$trackingNumber = isset($_GET['track-number']) ? htmlspecialchars($_GET['track-number']) : '';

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

$currentLang = $translator->getCurrentLanguage();

$countryCodes = ['FR', 'BE', 'ES', 'LU', 'NL', 'PT', 'DE', 'AT', 'IT'];
$countries = [];
foreach ($countryCodes as $code) {
    $countries[$code] = t('countries', $code);
}

$searchCity = isset($_GET['city']) ? htmlspecialchars($_GET['city']) : '';
$searchPostal = isset($_GET['postal_code']) ? htmlspecialchars($_GET['postal_code']) : '';
$searchCountry = isset($_GET['country']) ? htmlspecialchars($_GET['country']) : 'FR';

$defaultLat = 48.8566;
$defaultLng = 2.3522;
$defaultZoom = 5;
$centerLat = $defaultLat;
$centerLng = $defaultLng;
$zoom = $defaultZoom;

$searchPerformed = (!empty($searchCity) || !empty($searchPostal));

// Fonction pour obtenir les coordonnées d'une ville avec Nominatim (OpenStreetMap)
function getGeoCoordinates($city, $postalCode, $countryCode) {
    $query = [];
    
    if (!empty($postalCode)) {
        $query[] = "postalcode=" . urlencode($postalCode);
    }
    
    if (!empty($city)) {
        $query[] = "city=" . urlencode($city);
    }
    
    if (!empty($countryCode)) {
        $query[] = "country=" . urlencode($countryCode);
    }
    
    if (empty($query)) {
        return null;
    }
    
    $url = "https://nominatim.openstreetmap.org/search?" . implode("&", $query) . "&format=json&limit=1";
    
    $opts = [
        'http' => [
            'method' => "GET",
            'header' => "User-Agent: Mondial-Relay/1.0\r\n"
        ]
    ];
    
    $context = stream_context_create($opts);
    $response = @file_get_contents($url, false, $context);
    
    if ($response === false) {
        return null;
    }
    
    $data = json_decode($response, true);
    
    if (empty($data)) {
        return null;
    }
    
    return [
        'lat' => floatval($data[0]['lat']),
        'lon' => floatval($data[0]['lon']),
        'display_name' => $data[0]['display_name']
    ];
}

// Récupérer les coordonnées de la ville recherchée si une recherche a été effectuée
if ($searchPerformed) {
    $coordinates = getGeoCoordinates($searchCity, $searchPostal, $searchCountry);
    
    if ($coordinates !== null) {
        $centerLat = $coordinates['lat'];
        $centerLng = $coordinates['lon'];
        $zoom = 13; // Zoom approprié pour une ville
    }
}
?>

<!DOCTYPE html>
<html lang="<?php echo strtolower($currentLang); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('select', 'page_title'); ?></title>
    
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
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
        
        .select-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .page-header {
            text-align: center;
            margin-bottom: 30px;
            position: relative;
        }
        
        .page-header .step-indicator {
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
            background-color: var(--primary-color);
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
        }
        
        .step.active .step-number {
            background-color: var(--primary-color);
        }
        
        .step.active .step-title {
            color: var(--primary-color);
            font-weight: 600;
        }
        
        .step:not(.active) .step-number {
            background-color: #999;
        }
        
        .page-header h1 {
            color: var(--primary-color);
            font-size: 28px;
            margin-bottom: 15px;
            font-weight: 700;
        }
        
        .page-header p {
            color: var(--text-color);
            line-height: 1.6;
            max-width: 800px;
            margin: 0 auto;
            font-size: 16px;
        }
        
        .alert-box {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            padding: 20px;
            margin-bottom: 30px;
            border-left: 4px solid var(--primary-color);
            display: flex;
            align-items: flex-start;
        }
        
        .alert-icon {
            color: var(--primary-color);
            font-size: 24px;
            margin-right: 15px;
            padding-top: 3px;
        }
        
        .alert-content h3 {
            margin: 0 0 10px;
            color: var(--primary-color);
            font-size: 18px;
            font-weight: 600;
        }
        
        .alert-content p {
            margin: 0;
            color: var(--text-color);
            font-size: 15px;
            line-height: 1.5;
        }
        
        .parcel-info {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            padding: 20px;
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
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
            font-size: 24px;
        }
        
        .parcel-details {
            flex: 1;
        }
        
        .parcel-details h3 {
            margin: 0 0 8px;
            font-size: 16px;
            font-weight: 600;
            color: var(--secondary-color);
        }
        
        .parcel-details p {
            margin: 0;
            font-size: 14px;
            color: #666;
        }
        
        .parcel-tracking {
            padding: 12px 15px;
            background-color: #f9f9f9;
            border-radius: var(--border-radius-sm);
            font-weight: 600;
            color: var(--primary-color);
            font-size: 16px;
            letter-spacing: 1px;
        }
        
        .search-panel {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            padding: 25px;
            margin-bottom: 30px;
        }
        
        .search-form {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .form-group {
            flex: 1;
            min-width: 200px;
        }
        
        .form-group.postal-code {
            flex: 0 0 150px;
        }
        
        .form-group.country {
            flex: 0 0 200px;
        }
        
        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--text-color);
            font-size: 14px;
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius-sm);
            font-size: 15px;
            transition: var(--transition);
        }
        
        .form-group input:focus,
        .form-group select:focus {
            border-color: var(--primary-color);
            outline: none;
            box-shadow: 0 0 0 3px rgba(150,21,74,0.1);
        }
        
        .search-button {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: var(--border-radius-sm);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            flex: 0 0 auto;
            align-self: flex-end;
            min-width: 120px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .search-button:hover {
            background-color: var(--primary-dark);
        }
        
        .search-button i {
            margin-right: 8px;
        }
        
        .results-container {
            display: flex;
            flex-direction: column;
        }
        
        .filters {
            display: flex;
            gap: 10px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }
        
        .filter-chip {
            background-color: white;
            border: 1px solid var(--border-color);
            border-radius: 20px;
            padding: 10px 15px;
            font-size: 14px;
            display: flex;
            align-items: center;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .filter-chip:hover {
            background-color: var(--hover-color);
        }
        
        .filter-chip.active {
            background-color: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }
        
        .filter-chip i {
            margin-right: 8px;
            font-size: 14px;
        }
        
        .results-layout {
            display: flex;
            gap: 20px;
            min-height: 600px;
        }
        
        .pickup-list {
            flex: 0 0 350px;
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            overflow-y: auto;
            max-height: 600px;
            border: 1px solid var(--border-color);
            display: flex;
            flex-direction: column;
        }
        
        .list-title {
            padding: 15px 20px;
            background-color: #f8f8f8;
            border-bottom: 1px solid var(--border-color);
            font-weight: 600;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .results-count {
            font-size: 14px;
            color: #666;
            font-weight: normal;
        }
        
        .pickup-item {
            padding: 20px;
            border-bottom: 1px solid var(--border-color);
            transition: var(--transition);
            cursor: pointer;
        }
        
        .pickup-item:hover, .pickup-item.active {
            background-color: var(--hover-color);
        }
        
        .pickup-item-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
        }
        
        .pickup-name {
            font-weight: 600;
            color: var(--primary-color);
            font-size: 16px;
        }
        
        .pickup-distance {
            font-size: 14px;
            color: #666;
        }
        
        .pickup-address {
            font-size: 14px;
            color: var(--text-color);
            margin-bottom: 12px;
            line-height: 1.4;
        }
        
        .pickup-features {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            margin-bottom: 12px;
        }
        
        .pickup-type {
            background-color: #eef1f5;
            color: #4a5568;
            font-size: 12px;
            padding: 3px 8px;
            border-radius: 12px;
            display: inline-block;
        }
        
        .pickup-hours {
            font-size: 13px;
            color: #666;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
        }
        
        .pickup-hours i {
            margin-right: 5px;
            color: #888;
        }
        
        .select-button {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            transition: var (--transition);
            width: 100%;
            text-align: center;
        }
        
        .select-button:hover {
            background-color: var(--primary-dark);
        }
        
        .map-container {
            flex: 1;
            border-radius: var (--border-radius);
            overflow: hidden;
            box-shadow: var (--shadow);
            border: 1px solid var(--border-color);
            height: 600px;
            position: relative;
        }
        
        .map-container-inner {
            height: 100%;
        }
        
        .custom-marker {
            width: 36px;
            height: 36px;
            text-align: center;
            line-height: 36px;
            background-color: var(--primary-color);
            color: white;
            border-radius: 50%;
            font-weight: bold;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
        
        .custom-marker.selected {
            background-color: var(--success-color);
            transform: scale(1.2);
            z-index: 1000 !important;
        }
        
        .selection-panel {
            background-color: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow);
            padding: 25px;
            margin-top: 30px;
            display: none;
        }
        
        .selection-panel.active {
            display: block;
        }
        
        .selected-point-details {
            display: flex;
            align-items: flex-start;
            margin-bottom: 20px;
        }
        
        .point-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background-color: #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 25px;
            color: var(--primary-color);
            margin-right: 20px;
            flex-shrink: 0;
        }
        
        .point-info {
            flex: 1;
        }
        
        .point-info h3 {
            font-size: 18px;
            color: var(--primary-color);
            margin: 0 0 8px;
        }
        
        .point-info p {
            font-size: 14px;
            color: var(--text-color);
            margin: 0 0 5px;
            line-height: 1.5;
        }
        
        .point-info .info-label {
            font-weight: 600;
            margin-right: 5px;
        }
        
        .point-features {
            display: flex;
            gap: 10px;
            margin-top: 10px;
            flex-wrap: wrap;
        }
        
        .confirm-button {
            background-color: var(--success-color);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: var(--border-radius-sm);
            font-weight: 600;
            font-size: 16px;
            cursor: pointer;
            transition: var (--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
            min-width: 200px;
        }
        
        .confirm-button:hover {
            background-color: #218838;
            transform: translateY(-2px);
        }
        
        .confirm-button:disabled {
            background-color: #cccccc;
            cursor: not-allowed;
        }
        
        .confirm-button i {
            margin-right: 8px;
        }
        
        .no-results {
            padding: 30px 20px;
            text-align: center;
            color: #666;
            font-style: italic;
        }
        
        .marker-popup {
            max-width: 280px;
        }
        
        .marker-popup h3 {
            color: var(--primary-color);
            margin: 0 0 10px;
            font-size: 16px;
            font-weight: 600;
        }
        
        .marker-popup p {
            margin: 0 0 8px;
            font-size: 14px;
            line-height: 1.4;
        }
        
        .marker-popup-button {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: var(--border-radius-sm);
            display: inline-block;
            margin-top: 10px;
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            text-align: center;
            width: 100%;
            cursor: pointer;
            transition: var(--transition);
        }
        
        .marker-popup-button:hover {
            background-color: var(--primary-dark);
        }
        
        .tooltip {
            position: relative;
            display: inline-block;
            cursor: pointer;
        }
        
        .tooltip-icon {
            color: #888;
            font-size: 14px;
            margin-left: 5px;
        }
        
        .tooltip .tooltip-content {
            position: absolute;
            bottom: 125%;
            left: 50%;
            transform: translateX(-50%) scale(0.8);
            background: white;
            padding: 15px;
            border-radius: var(--border-radius-sm);
            box-shadow: var(--shadow);
            font-size: 13px;
            min-width: 220px;
            opacity: 0;
            visibility: hidden;
            transition: all 0.2s;
            z-index: 100;
            text-align: left;
        }
        
        .tooltip:hover .tooltip-content {
            opacity: 1;
            visibility: visible;
            transform: translateX(-50%) scale(1);
        }
        
        .hours-list {
            margin: 0;
            padding: 0;
            list-style: none;
        }
        
        .hours-list li {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
            padding-bottom: 5px;
            border-bottom: 1px solid #f2f2f2;
        }
        
        .hours-list li:last-child {
            margin-bottom: 0;
            padding-bottom: 0;
            border-bottom: none;
        }
        
        .day {
            font-weight: 600;
            min-width: 100px;
        }
        
        .time {
            color: #666;
        }
        
        .loader-overlay {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.8);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 1000;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s;
        }
        
        .loader-overlay.active {
            opacity: 1;
            visibility: visible;
        }
        
        .loader {
            border: 4px solid #f3f3f3;
            border-radius: 50%;
            border-top: 4px solid var(--primary-color);
            width: 40px;
            height: 40px;
            animation: spin 2s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        @media (max-width: 900px) {
            .results-layout {
                flex-direction: column;
            }
            
            .pickup-list {
                flex: 0 0 auto;
                max-height: 400px;
                order: 2;
            }
            
            .map-container {
                height: 400px;
                order: 1;
                margin-bottom: 15px;
            }
            
            .step-indicator {
                flex-direction: column;
                align-items: flex-start;
                margin-left: 20px;
            }
            
            .step {
                margin: 5px 0;
            }
            
            .selected-point-details {
                flex-direction: column;
            }
            
            .point-icon {
                margin: 0 auto 15px;
            }
            
            .point-info {
                text-align: center;
            }
            
            .point-features {
                justify-content: center;
            }
        }
        
        @media (max-width: 600px) {
            .search-form {
                flex-direction: column;
                gap: 10px;
            }
            
            .form-group,
            .form-group.postal-code,
            .form-group.country {
                flex: 1 1 100%;
                min-width: 100%;
            }
            
            .search-button {
                width: 100%;
            }
            
            .map-container {
                height: 350px;
            }
            
            .parcel-info {
                flex-direction: column;
                text-align: center;
            }
            
            .parcel-icon {
                margin: 0 auto;
            }
        }
        
        .delivery-time-selector {
            margin-top: 25px;
            margin-bottom: 20px;
            padding: 20px;
            background-color: #f9f9f9;
            border-radius: var(--border-radius);
            border: 1px solid #eaeaea;
        }
        
        .delivery-time-title {
            font-size: 16px;
            color: var(--secondary-color);
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        .date-selector, .time-slot-selector {
            margin-bottom: 15px;
        }
        
        .form-select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius-sm);
            font-size: 14px;
            margin-top: 5px;
            background-color: white;
        }
        
        .identity-notice {
            display: flex;
            align-items: center;
            padding: 15px;
            margin: 20px 0;
            background-color: #fff9e6;
            border-left: 3px solid #ffc107;
            border-radius: var(--border-radius-sm);
        }
        
        .notice-icon {
            color: #ffc107;
            font-size: 20px;
            margin-right: 15px;
        }
        
        .identity-notice p {
            margin: 0;
            font-size: 14px;
            color: #856404;
        }
    </style>
</head>
<body>
    <div class="select-container">
        <div class="page-header">
            <div class="step-indicator">
                <div class="step">
                    <div class="step-number">1</div>
                    <div class="step-title"><?php echo t('select', 'step1'); ?></div>
                </div>
                <div class="step active">
                    <div class="step-number">2</div>
                    <div class="step-title"><?php echo t('select', 'step2'); ?></div>
                </div>
                <div class="step">
                    <div class="step-number">3</div>
                    <div class="step-title"><?php echo t('select', 'step3'); ?></div>
                </div>
                <div class="step">
                    <div class="step-number">4</div>
                    <div class="step-title"><?php echo t('select', 'step4'); ?></div>
                </div>
            </div>
            
            <h1><?php echo t('select', 'header_title'); ?></h1>
            <p><?php echo t('select', 'header_description'); ?></p>
        </div>
        
        <div class="alert-box">
            <div class="alert-icon">
                <i class="fas fa-info-circle"></i>
            </div>
            <div class="alert-content">
                <h3><?php echo t('select', 'alert_title'); ?></h3>
                <p><?php echo t('select', 'alert_message'); ?></p>
            </div>
        </div>
        
        <div class="parcel-info">
            <div class="parcel-icon">
                <i class="fas fa-box"></i>
            </div>
            <div class="parcel-details">
                <h3><?php echo t('select', 'parcel_info_title'); ?></h3>
                <p><?php echo t('select', 'parcel_info_details'); ?></p>
            </div>
            <div class="parcel-tracking">
                <?php echo $trackingNumber; ?>
            </div>
        </div>
        
        <div class="search-panel">
            <form class="search-form" method="GET" action="select.php">
                <input type="hidden" name="filter" value="<?php echo $filter; ?>">
                <input type="hidden" name="track-number" value="<?php echo $trackingNumber; ?>">
                
                <div class="form-group postal-code">
                    <label for="postal_code"><?php echo t('select', 'form_postal_code'); ?></label>
                    <input type="text" id="postal_code" name="postal_code" value="<?php echo $searchPostal; ?>" placeholder="<?php echo t('select', 'postal_code_placeholder'); ?>">
                </div>
                
                <div class="form-group">
                    <label for="city"><?php echo t('select', 'form_city'); ?></label>
                    <input type="text" id="city" name="city" value="<?php echo $searchCity; ?>" placeholder="<?php echo t('select', 'city_placeholder'); ?>">
                </div>
                
                <div class="form-group country">
                    <label for="country"><?php echo t('select', 'form_country'); ?></label>
                    <select id="country" name="country">
                        <?php foreach($countries as $code => $name): ?>
                            <option value="<?php echo $code; ?>" <?php echo ($searchCountry === $code) ? 'selected' : ''; ?>>
                                <?php echo $name; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button type="submit" class="search-button">
                    <i class="fas fa-search"></i> <?php echo t('select', 'search_button'); ?>
                </button>
            </form>
        </div>
        
        <?php if ($searchPerformed): ?>
        <div class="filters">
            <div class="filter-chip <?php echo (empty($filter) || $filter == 'all') ? 'active' : ''; ?>" data-filter="all">
                <i class="fas fa-check-circle"></i> <?php echo t('select', 'filter_all'); ?>
            </div>
            <div class="filter-chip <?php echo ($filter == 'relay') ? 'active' : ''; ?>" data-filter="relay">
                <i class="fas fa-store"></i> <?php echo t('select', 'filter_relay'); ?>
            </div>
            <div class="filter-chip <?php echo ($filter == 'locker') ? 'active' : ''; ?>" data-filter="locker">
                <i class="fas fa-box"></i> <?php echo t('select', 'filter_locker'); ?>
            </div>
            <div class="filter-chip" data-filter="xl">
                <i class="fas fa-expand-arrows-alt"></i> <?php echo t('select', 'filter_xl'); ?>
            </div>
            <div class="filter-chip" data-filter="fresh">
                <i class="fas fa-snowflake"></i> <?php echo t('select', 'filter_fresh'); ?>
            </div>
        </div>
        
        <div class="results-container">
            <div class="results-layout">
                <div class="pickup-list">
                    <div class="list-title">
                        <?php echo t('select', 'list_title'); ?>
                        <span class="results-count" id="resultsCount">(<?php echo t('select', 'loading'); ?>)</span>
                    </div>
                    <div id="pickupItems">
                        <div class="no-results" id="noResults" style="display: none;">
                            <?php echo t('select', 'no_results'); ?>
                        </div>
                    </div>
                </div>
                
                <div class="map-container">
                    <div class="loader-overlay" id="mapLoader">
                        <div class="loader"></div>
                    </div>
                    <div id="mapContainer" class="map-container-inner"></div>
                </div>
            </div>
            
            <div class="selection-panel" id="selectionPanel">
                <div class="selected-point-details">
                    <div class="point-icon" id="selectedPointIcon">
                        <i class="fas fa-store"></i>
                    </div>
                    <div class="point-info">
                        <h3 id="selectedPointName">Nom du point</h3>
                        <p id="selectedPointAddress">Adresse du point</p>
                        <p><span class="info-label"><?php echo t('select', 'distance'); ?>:</span> <span id="selectedPointDistance">0</span> <?php echo t('select', 'distance_unit'); ?></p>
                        <p><span class="info-label"><?php echo t('select', 'hours'); ?>:</span> <span id="selectedPointHours">Horaires du point</span></p>
                        <div class="point-features" id="selectedPointFeatures">
                        </div>
                    </div>
                </div>

                <div class="delivery-time-selector">
                    <h3 class="delivery-time-title"><?php echo t('select', 'delivery_time_title'); ?></h3>
                    
                    <div class="date-selector">
                        <label for="delivery-date"><?php echo t('select', 'delivery_date_label'); ?></label>
                        <select id="delivery-date" name="delivery-date" class="form-select">
                        </select>
                    </div>
                    
                    <div class="time-slot-selector">
                        <label for="delivery-slot"><?php echo t('select', 'delivery_slot_label'); ?></label>
                        <select id="delivery-slot" name="delivery-slot" class="form-select">
                            <option value="morning"><?php echo t('select', 'time_slot_morning'); ?></option>
                            <option value="afternoon"><?php echo t('select', 'time_slot_afternoon'); ?></option>
                            <option value="evening"><?php echo t('select', 'time_slot_evening'); ?></option>
                        </select>
                    </div>
                </div>
                
                <div class="identity-notice" id="identityRequiredMsg" style="display: none;">
                    <div class="notice-icon">
                        <i class="fas fa-id-card"></i>
                    </div>
                    <p><?php echo t('select', 'identity_notice'); ?></p>
                </div>
                
                <button type="button" class="confirm-button" id="confirmButton">
                    <i class="fas fa-check-circle"></i> <?php echo t('select', 'confirm_button'); ?>
                </button>
            </div>
        </div>
        <?php endif; ?>
    </div>
    
    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            <?php if ($searchPerformed): ?>
            const mapLoader = document.getElementById('mapLoader');
            mapLoader.classList.add('active');
            
            const map = L.map('mapContainer').setView([<?php echo $centerLat; ?>, <?php echo $centerLng; ?>], <?php echo $zoom; ?>);
            
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);
            
            let selectedPoint = null;
            let selectedMarker = null;
            
            const fetchPickupPoints = async () => {
                try {
                    console.log("Début du chargement des points relais");
                    
                    const simulatedPoints = generateSimulatedPickupPoints(
                        <?php echo $centerLat; ?>, 
                        <?php echo $centerLng; ?>, 
                        "<?php echo addslashes($searchCity); ?>", 
                        "<?php echo addslashes($searchPostal); ?>"
                    );
                    
                    const timestamp = new Date().getTime();
                    
                    const apiUrl = `api_relay_points.php?postal_code=<?php echo urlencode($searchPostal); ?>&city=<?php echo urlencode($searchCity); ?>&country=<?php echo urlencode($searchCountry); ?>&filter=<?php echo urlencode($filter); ?>&lat=<?php echo $centerLat; ?>&lng=<?php echo $centerLng; ?>&_=${timestamp}`;
                    console.log("Appel API:", apiUrl);
                    
                    const response = await fetch(apiUrl);
                    console.log("État de la réponse API:", response.status);
                    
                    if (!response.ok) {
                        throw new Error(`Erreur API: ${response.status} - ${response.statusText}`);
                    }
                    
                    const responseText = await response.text();
                    console.log("Début de la réponse API:", responseText.substring(0, 100) + "...");
                    
                    let data;
                    try {
                        data = JSON.parse(responseText);
                        console.log(`API a retourné ${data.length} points`);
                    } catch (parseError) {
                        console.error("Erreur de parsing JSON:", parseError);
                        console.log("Contenu de la réponse:", responseText);
                        throw new Error("Format de réponse invalide");
                    }
                    
                    if (!data || !Array.isArray(data) || data.length === 0) {
                        console.log("Aucun point retourné par l'API, utilisation des données simulées");
                        return simulatedPoints;
                    }
                    
                    return data;
                } catch (error) {
                    console.error("Erreur lors du chargement des points:", error);
                    
                    console.log("Utilisation des données simulées suite à une erreur");
                    return generateSimulatedPickupPoints(
                        <?php echo $centerLat; ?>, 
                        <?php echo $centerLng; ?>, 
                        "<?php echo addslashes($searchCity); ?>", 
                        "<?php echo addslashes($searchPostal); ?>"
                    );
                }
            };
            
            function generateSimulatedPickupPoints(centerLat, centerLng, city, postalCode) {
                console.log("Génération de points simulés pour", city, postalCode);
                
                // Données organisées par pays pour les enseignes Mondial Relay
                const storeNamesByCountry = {
                    'FR': [
                        "Carrefour Express", "Carrefour City", "Franprix", "Monoprix", 
                        "Casino Shop", "Petit Casino", "Intermarché Express", "Coccinelle Express",
                        "Vival", "Spar", "Tabac Presse du Centre", "Le Havane", "Mag Presse",
                        "Relay", "Press Shop", "Maison de la Presse", "Pressing 5àSec", 
                        "Rapid'Flore", "Monceau Fleurs", "La Poste Relais"
                    ],
                    'BE': [
                        "Carrefour Express", "Delhaize Proxy", "Night & Day", "Spar", "Albert Heijn",
                        "Librairie Presse", "Press Shop", "Relay", "Standaard Boekhandel",
                        "Bpost", "Mondial Relay Partner", "Kariboo!", "Point Poste", "Okay",
                        "AD Delhaize", "Colruyt", "Louis Delhaize"
                    ],
                    'DE': [
                        "REWE", "EDEKA", "Netto", "Penny", "Aldi", "Lidl", "Kaufland", "Real",
                        "DM", "Rossmann", "Müller", "Deutsche Post", "Hermes PaketShop", 
                        "DHL Packstation", "UPS Access Point", "GLS PaketShop", "Kiosk", "Lotto-Toto"
                    ],
                    'AT': [
                        "SPAR", "BILLA", "ADEG", "Merkur", "Hofer", "Lidl", "Penny", "MPREIS",
                        "dm drogerie markt", "BIPA", "Tabak Trafik", "Post Partner", "OMV"
                    ],
                    'IT': [
                        "Carrefour Express", "Conad City", "Coop", "Despar", "Pam Local",
                        "Spar", "Sidis", "Tabaccheria", "Bar Tabacchi", "Edicola", "Farmacia",
                        "Poste Italiane", "SDA", "BRT", "GLS", "TNT", "UPS", "DHL"
                    ],
                    'ES': [
                        "Mercadona", "Dia", "Carrefour Express", "Eroski City", "Condis",
                        "El Corte Inglés", "SuperCor Express", "Consum", "Estanco", "Kiosko", 
                        "Farmacia", "Correos", "SEUR", "MRW", "GLS", "Nacex", "Sending"
                    ],
                    'PT': [
                        "Continente Bom Dia", "Meu Super", "Pingo Doce", "Minipreço", "Amanhecer",
                        "Spar", "Coviran", "CTT", "CTT Expresso", "Papelaria", "Quiosque",
                        "Tabacaria", "Café", "Farmácia"
                    ],
                    'LU': [
                        "Cactus", "Delhaize", "Auchan", "Match", "Alima", "Post Luxembourg", 
                        "Librairie-Papeterie", "DHL Express", "DPD", "GLS", "TNT", "UPS"
                    ],
                    'NL': [
                        "Albert Heijn", "Jumbo", "Plus", "Dirk", "Spar", "Coop", "Vomar", 
                        "Primera", "AKO", "Bruna", "The Read Shop", "PostNL", "DHL", "UPS", "DPD"
                    ]
                };
                
                // Données organisées par pays pour les lockers
                const lockerLocationsByCountry = {
                    'FR': [
                        "Centre Commercial", "Gare SNCF", "Station Total", "Centre-ville", 
                        "Intermarché", "Galerie Marchande", "Carrefour", "Auchan", "Leclerc",
                        "Parking Souterrain", "Place du Marché", "Quartier d'Affaires"
                    ],
                    'BE': [
                        "Centre Commercial", "Gare Centrale", "Station Q8", "Centre-ville",
                        "Delhaize", "Galerie Commerçante", "Carrefour", "Colruyt", "Parking Public"
                    ],
                    'DE': [
                        "Einkaufszentrum", "Hauptbahnhof", "Aral Station", "Stadtmitte",
                        "REWE Markt", "Einkaufspassage", "Kaufland", "Aldi", "Lidl",
                        "Parkhaus", "Marktplatz", "Geschäftsviertel"
                    ],
                    'AT': [
                        "Einkaufszentrum", "Hauptbahnhof", "OMV Station", "Stadtmitte",
                        "SPAR Markt", "Einkaufspassage", "Merkur", "Hofer", "Parkgarage"
                    ],
                    'IT': [
                        "Centro Commerciale", "Stazione Centrale", "Stazione Eni", "Centro Città",
                        "Coop", "Galleria Commerciale", "Carrefour", "Esselunga", "Parcheggio"
                    ],
                    'ES': [
                        "Centro Comercial", "Estación de Tren", "Estación Repsol", "Centro Ciudad",
                        "Mercadona", "Galería Comercial", "Carrefour", "El Corte Inglés", "Parking"
                    ],
                    'PT': [
                        "Centro Comercial", "Estação Ferroviária", "Estação Galp", "Centro da Cidade",
                        "Continente", "Galeria Comercial", "Pingo Doce", "Parque de Estacionamento"
                    ],
                    'LU': [
                        "Centre Commercial", "Gare Centrale", "Station Total", "Centre-ville",
                        "Cactus", "Galerie Marchande", "Auchan", "Parking Public"
                    ],
                    'NL': [
                        "Winkelcentrum", "Centraal Station", "Shell Station", "Stadscentrum",
                        "Albert Heijn", "Winkelgalerij", "Jumbo", "Parkeergarage"
                    ]
                };
                
                // Données organisées par pays pour les rues courantes
                const streetsByCountry = {
                    'FR': [
                        "Rue de la Paix", "Avenue des Champs-Élysées", "Boulevard Saint-Germain", 
                        "Rue du Commerce", "Avenue Victor Hugo", "Rue Nationale", "Rue de la République",
                        "Avenue Jean Jaurès", "Boulevard Haussmann", "Rue Saint-Honoré",
                        "Avenue Foch", "Rue de Rivoli", "Place de la Concorde", "Rue du Faubourg Saint-Honoré"
                    ],
                    'BE': [
                        "Rue Neuve", "Avenue Louise", "Boulevard Anspach", "Rue Haute", 
                        "Chaussée de Waterloo", "Rue de la Loi", "Boulevard de Waterloo",
                        "Rue Dansaert", "Boulevard du Midi", "Rue des Bouchers",
                        "Avenue de Tervueren", "Rue Royale", "Boulevard de la Woluwe"
                    ],
                    'DE': [
                        "Kurfürstendamm", "Friedrichstraße", "Unter den Linden", "Tauentzienstraße",
                        "Alexanderplatz", "Bergmannstraße", "Oranienburger Straße", "Kaiserstraße",
                        "Kastanienallee", "Potsdamer Platz", "Schloßstraße", "Hauptstraße"
                    ],
                    'AT': [
                        "Kärntner Straße", "Mariahilfer Straße", "Graben", "Kohlmarkt",
                        "Rotenturmstraße", "Favoritenstraße", "Landstraßer Hauptstraße",
                        "Thaliastraße", "Alser Straße", "Währinger Straße", "Hauptplatz"
                    ],
                    'IT': [
                        "Via Roma", "Corso Italia", "Via Nazionale", "Via del Corso",
                        "Via Veneto", "Via Condotti", "Via Toledo", "Corso Umberto I",
                        "Via Maqueda", "Via Etnea", "Via Garibaldi", "Piazza Navona",
                        "Via Po", "Corso Buenos Aires", "Via Dante", "Via Emilia"
                    ],
                    'ES': [
                        "Gran Vía", "Paseo de la Castellana", "Calle Serrano", "Calle Mayor",
                        "Plaza del Sol", "Calle Alcalá", "Rambla de Catalunya", "Passeig de Gràcia",
                        "Calle Princesa", "Avenida Diagonal", "Calle Velázquez", "Calle Preciados"
                    ],
                    'PT': [
                        "Avenida da Liberdade", "Rua Augusta", "Rua do Comércio", "Rua Garrett",
                        "Avenida dos Aliados", "Rua Santa Catarina", "Rua Cedofeita",
                        "Avenida da Boavista", "Avenida da República", "Rua do Ouro"
                    ],
                    'LU': [
                        "Grand-Rue", "Avenue de la Liberté", "Rue Philippe II", "Boulevard Royal",
                        "Avenue de la Gare", "Rue de Bragance", "Boulevard de la Pétrusse",
                        "Avenue John F. Kennedy", "Rue du Marché-aux-Herbes", "Rue Notre-Dame"
                    ],
                    'NL': [
                        "Kalverstraat", "Damrak", "Leidsestraat", "Nieuwendijk",
                        "P.C. Hooftstraat", "Rokin", "Haarlemmerstraat", "Utrechtsestraat",
                        "Coolsingel", "Lijnbaan", "Beurstraverse", "Hoogstraat"
                    ]
                };
                
                // Déterminer le pays à partir de l'URL
                const urlParams = new URLSearchParams(window.location.search);
                const country = urlParams.get('country') || 'FR';
                
                // Sélectionner les listes appropriées selon le pays
                const storeNames = storeNamesByCountry[country] || storeNamesByCountry['FR'];
                const lockerLocations = lockerLocationsByCountry[country] || lockerLocationsByCountry['FR'];
                const streets = streetsByCountry[country] || streetsByCountry['FR'];
                
                const count = Math.min(15, 5 + Math.floor(Math.random() * 10));
                const points = [];
                
                // Cache pour stocker les résultats de géocodage inverse
                const addressCache = {};
                
                for (let i = 0; i < count; i++) {
                    const isLocker = Math.random() < 0.15;
                    const pointType = isLocker ? 'locker' : 'relay';
                    
                    // Générer des coordonnées réalistes autour du centre
                    const latOffset = (Math.random() - 0.5) * 0.02;
                    const lngOffset = (Math.random() - 0.5) * 0.02;
                    const pointLat = centerLat + latOffset;
                    const pointLng = centerLng + lngOffset;
                    
                    const name = isLocker 
                        ? `Locker Mondial Relay - ${lockerLocations[Math.floor(Math.random() * lockerLocations.length)]}`
                        : storeNames[Math.floor(Math.random() * storeNames.length)];
                    
                    // Point avec une adresse temporaire qui sera mise à jour
                    const point = {
                        id: `${pointType}-${i+1}`,
                        name: name,
                        type: pointType,
                        lat: pointLat,
                        lng: pointLng,
                        // Adresse temporaire qui sera mise à jour par géocodage inverse
                        address: `${postalCode} ${city}`,
                        distance: (Math.random() * 2 + 0.2).toFixed(1),
                        features: {
                            xl: Math.random() > 0.4,
                            access24h: isLocker || Math.random() > 0.8,
                            fresh: isLocker && Math.random() > 0.7
                        },
                        openingHours: isLocker ? "24/7" : "9:00 - 19:00",
                        detailedHours: generateDetailedHours(isLocker)
                    };
                    
                    points.push(point);
                    
                    // Démarrer le géocodage inverse pour ce point
                    fetchReverseGeocoding(pointLat, pointLng, i, point);
                }
                
                return points.sort((a, b) => parseFloat(a.distance) - parseFloat(b.distance));
                
                // Fonction pour obtenir l'adresse à partir des coordonnées
                async function fetchReverseGeocoding(lat, lng, index, pointObj) {
                    const cacheKey = `${lat.toFixed(6)},${lng.toFixed(6)}`;
                    
                    // Vérifier si cette coordonnée est déjà en cache
                    if (addressCache[cacheKey]) {
                        pointObj.address = addressCache[cacheKey];
                        return;
                    }
                    
                    try {
                        // Limiter les requêtes pour éviter les limitations d'API
                        await new Promise(resolve => setTimeout(resolve, index * 200));
                        
                        const url = `https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&zoom=18&addressdetails=1`;
                        const response = await fetch(url, {
                            headers: {
                                'User-Agent': 'Mondial-Relay/1.0'
                            }
                        });
                        
                        if (response.ok) {
                            const data = await response.json();
                            
                            if (data && data.display_name) {
                                // Construire une adresse formatée
                                let formattedAddress = '';
                                
                                if (data.address) {
                                    const addr = data.address;
                                    let streetParts = [];
                                    
                                    // Numéro de rue si disponible
                                    if (addr.house_number) {
                                        streetParts.push(addr.house_number);
                                    }
                                    
                                    // Nom de rue
                                    if (addr.road) {
                                        streetParts.push(addr.road);
                                    } else if (addr.pedestrian) {
                                        streetParts.push(addr.pedestrian);
                                    } else if (addr.footway) {
                                        streetParts.push(addr.footway);
                                    } else if (addr.street) {
                                        streetParts.push(addr.street);
                                    }
                                    
                                    // Adresse complète
                                    if (streetParts.length > 0) {
                                        formattedAddress = streetParts.join(' ');
                                        if (addr.postcode) {
                                            formattedAddress += `, ${addr.postcode}`;
                                        }
                                        if (addr.city || addr.town || addr.village || addr.municipality) {
                                            formattedAddress += ` ${addr.city || addr.town || addr.village || addr.municipality}`;
                                        }
                                    } else {
                                        // Si pas de rue trouvée, utiliser l'adresse complète
                                        formattedAddress = data.display_name;
                                    }
                                } else {
                                    formattedAddress = data.display_name;
                                }
                                
                                // Mettre à jour l'adresse dans l'objet point
                                pointObj.address = formattedAddress;
                                
                                // Stocker dans le cache
                                addressCache[cacheKey] = formattedAddress;
                                
                                // Forcer la mise à jour de l'affichage
                                updatePickupItemAddress(pointObj.id, formattedAddress);
                            }
                        }
                    } catch (error) {
                        console.error('Erreur lors du géocodage inverse:', error);
                    }
                }
                
                // Fonction pour mettre à jour l'affichage d'un point relais avec la nouvelle adresse
                function updatePickupItemAddress(pointId, address) {
                    const pickupItem = document.querySelector(`.pickup-item[data-id="${pointId}"]`);
                    if (pickupItem) {
                        const addressElement = pickupItem.querySelector('.pickup-address');
                        if (addressElement) {
                            addressElement.textContent = address;
                        }
                    }
                    
                    // Mettre à jour aussi dans les markers
                    const marker = markers[pointId];
                    if (marker && marker.getPopup) {
                        const popup = marker.getPopup();
                        if (popup) {
                            const popupContent = popup.getContent();
                            if (popupContent) {
                                const updatedContent = popupContent.replace(
                                    /<p>.*?<\/p>/,
                                    `<p>${address}</p>`
                                );
                                popup.setContent(updatedContent);
                            }
                        }
                    }
                }
            }
            
            function generateDetailedHours(isLocker) {
                const days = [
                    '<?php echo t('select', 'days_of_week')['monday']; ?>',
                    '<?php echo t('select', 'days_of_week')['tuesday']; ?>',
                    '<?php echo t('select', 'days_of_week')['wednesday']; ?>',
                    '<?php echo t('select', 'days_of_week')['thursday']; ?>',
                    '<?php echo t('select', 'days_of_week')['friday']; ?>',
                    '<?php echo t('select', 'days_of_week')['saturday']; ?>',
                    '<?php echo t('select', 'days_of_week')['sunday']; ?>'
                ];
                
                const hours = [];
                
                for (let i = 0; i < 7; i++) {
                    if (isLocker) {
                        hours.push({
                            day: days[i],
                            hours: "00:00 - 24:00"
                        });
                    } else {
                        if (i === 6) {
                            hours.push({
                                day: days[i],
                                hours: Math.random() > 0.7 ? "10:00 - 13:00" : "Fermé"
                            });
                        } else if (i === 5) {
                            hours.push({
                                day: days[i],
                                hours: "9:00 - " + (Math.random() > 0.5 ? "17:00" : "12:00")
                            });
                        } else {
                            const hasPause = Math.random() > 0.5;
                            hours.push({
                                day: days[i],
                                hours: hasPause ? 
                                    "9:00 - 12:00, 14:00 - 19:00" : 
                                    "9:00 - 19:00"
                            });
                        }
                    }
                }
                
                return hours;
            }
            
            setTimeout(async () => {
                try {
                    document.getElementById('resultsCount').textContent = "(<?php echo t('select', 'loading'); ?>)";
                    mapLoader.classList.add('active');
                    
                    await new Promise(resolve => setTimeout(resolve, 500));
                    
                    const pickupPoints = await fetchPickupPoints();
                    
                    mapLoader.classList.remove('active');
                    
                    if (!pickupPoints || pickupPoints.length === 0) {
                        document.getElementById('noResults').style.display = 'block';
                        document.getElementById('resultsCount').textContent = "(0 <?php echo t('select', 'results_count'); ?>)";
                        console.error("Aucun point relais n'a été trouvé ou retourné par l'API");
                        return;
                    }
                    
                    document.getElementById('resultsCount').textContent = `(${pickupPoints.length} <?php echo t('select', 'results_count'); ?>)`;
                    
                    const markers = {};
                    const bounds = L.latLngBounds();
                    
                    pickupPoints.forEach(point => {
                        bounds.extend([point.lat, point.lng]);
                        
                        const iconHtml = point.type === 'locker' ? 
                            '<i class="fas fa-box"></i>' : 
                            '<i class="fas fa-store"></i>';
                        
                        const markerIcon = L.divIcon({
                            html: iconHtml,
                            className: `custom-marker ${point.type}`,
                            iconSize: [36, 36]
                        });
                        
                        const marker = L.marker([point.lat, point.lng], {
                            icon: markerIcon,
                            title: point.name
                        }).addTo(map);
                        
                        const featureBadges = [];
                        if (point.type === 'locker') {
                            featureBadges.push('<span class="pickup-type">Locker</span>');
                        } else {
                            featureBadges.push('<span class="pickup-type">Point Relais®</span>');
                        }
                        if (point.features.xl) {
                            featureBadges.push('<span class="pickup-type">XL</span>');
                        }
                        if (point.features.fresh) {
                            featureBadges.push('<span class="pickup-type">FRESH</span>');
                        }
                        if (point.features.access24h) {
                            featureBadges.push('<span class="pickup-type">24/7</span>');
                        }
                        
                        const popupContent = `
                            <div class="marker-popup">
                                <h3>${point.name}</h3>
                                <p>${point.address}</p>
                                <p><strong>Distance:</strong> ${point.distance} km</p>
                                <p><strong>Horaires:</strong> ${point.openingHours}</p>
                                <div class="pickup-features">
                                    ${featureBadges.join(' ')}
                                </div>
                                <button class="marker-popup-button" data-id="${point.id}">
                                    Sélectionner ce point
                                </button>
                            </div>
                        `;
                        
                        const popup = marker.bindPopup(popupContent);
                        
                        popup.on('popupopen', () => {
                            setTimeout(() => {
                                const selectButton = document.querySelector(`.marker-popup-button[data-id="${point.id}"]`);
                                if (selectButton) {
                                    selectButton.addEventListener('click', (e) => {
                                        e.preventDefault();
                                        selectPickupPoint(point, marker);
                                    });
                                }
                            }, 10);
                        });
                        
                        markers[point.id] = {
                            marker: marker,
                            point: point
                        };
                    });
                    
                    if (pickupPoints.length > 1) {
                        map.fitBounds(bounds, { padding: [50, 50], maxZoom: 15 });
                    } else if (pickupPoints.length === 1) {
                        map.setView([pickupPoints[0].lat, pickupPoints[0].lng], 15);
                    } else {
                        map.setView([<?php echo $centerLat; ?>, <?php echo $centerLng; ?>], 12);
                    }
                    
                    displayPickupPoints(pickupPoints, markers);
                    
                    const filterChips = document.querySelectorAll('.filter-chip');
                    filterChips.forEach(chip => {
                        chip.addEventListener('click', () => {
                            const filter = chip.getAttribute('data-filter');
                            
                            if (filter === 'all' || filter === 'relay' || filter === 'locker') {
                                document.querySelectorAll('.filter-chip[data-filter="all"], .filter-chip[data-filter="relay"], .filter-chip[data-filter="locker"]')
                                       .forEach(c => c.classList.remove('active'));
                                chip.classList.add('active');
                            } else {
                                chip.classList.toggle('active');
                            }
                            
                            applyFilters(pickupPoints, markers);
                        });
                    });
                    
                    function displayPickupPoints(points, markers) {
                        console.log(`Affichage de ${points.length} points relais dans la liste`);
                        const container = document.getElementById('pickupItems');
                        const noResults = document.getElementById('noResults');
                        
                        container.innerHTML = '';
                        
                        if (points.length === 0) {
                            console.log("Aucun point à afficher");
                            noResults.style.display = 'block';
                            return;
                        }
                        
                        noResults.style.display = 'none';
                        
                        points.sort((a, b) => parseFloat(a.distance) - parseFloat(b.distance));
                        
                        points.forEach(point => {
                            if (!point.features) point.features = { xl: false, access24h: false, fresh: false };
                            if (!point.detailedHours) point.detailedHours = generateDetailedHours(point.type === 'locker');

                            const featureBadges = [];
                            if (point.type === 'locker') {
                                featureBadges.push('<span class="pickup-type">Locker</span>');
                            } else {
                                featureBadges.push('<span class="pickup-type">Point Relais®</span>');
                            }
                            if (point.features.xl) {
                                featureBadges.push('<span class="pickup-type">XL</span>');
                            }
                            if (point.features.fresh) {
                                featureBadges.push('<span class="pickup-type">FRESH</span>');
                            }
                            if (point.features.access24h) {
                                featureBadges.push('<span class="pickup-type">24/7</span>');
                            }
                            
                            const hoursListHtml = point.detailedHours.map(hour => `
                                <li>
                                    <span class="day">${hour.day}</span>
                                    <span class="time">${hour.hours}</span>
                                </li>
                            `).join('');
                            
                            const item = document.createElement('div');
                            item.className = 'pickup-item';
                            item.setAttribute('data-id', point.id);
                            item.innerHTML = `
                                <div class="pickup-item-header">
                                    <div class="pickup-name">${point.name}</div>
                                    <div class="pickup-distance">${point.distance} km</div>
                                </div>
                                <div class="pickup-address">${point.address}</div>
                                <div class="pickup-features">
                                    ${featureBadges.join('')}
                                </div>
                                <div class="pickup-hours">
                                    <i class="fas fa-clock"></i> ${point.openingHours}
                                    <span class="tooltip">
                                        <i class="fas fa-info-circle tooltip-icon"></i>
                                        <div class="tooltip-content">
                                            <ul class="hours-list">
                                                ${hoursListHtml}
                                            </ul>
                                        </div>
                                    </span>
                                </div>
                                <button class="select-button" data-id="${point.id}">
                                    Choisir ce point
                                </button>
                            `;
                            
                            item.querySelector('.select-button').addEventListener('click', function(e) {
                                e.preventDefault();
                                e.stopPropagation();
                                const pointId = this.getAttribute('data-id');
                                if (markers[pointId]) {
                                    selectPickupPoint(markers[pointId].point, markers[pointId].marker);
                                }
                            });
                            
                            item.addEventListener('click', function(e) {
                                if (e.target.className === 'select-button') {
                                    return;
                                }
                                
                                document.querySelectorAll('.pickup-item').forEach(el => {
                                    el.classList.remove('active');
                                });
                                this.classList.add('active');
                                
                                const pointId = this.getAttribute('data-id');
                                if (markers[pointId]) {
                                    const marker = markers[pointId].marker;
                                    map.setView([point.lat, point.lng], 16);
                                    marker.openPopup();
                                }
                            });
                            
                            container.appendChild(item);
                        });
                    }
                    
                    function selectPickupPoint(point, marker) {
                        if (selectedMarker) {
                            const prevIconHtml = selectedPoint.type === 'locker' ? 
                                '<i class="fas fa-box"></i>' : 
                                '<i class="fas fa-store"></i>';
                            
                            selectedMarker.setIcon(L.divIcon({
                                html: prevIconHtml,
                                className: `custom-marker ${selectedPoint.type}`,
                                iconSize: [36, 36]
                            }));
                        }
                        
                        selectedPoint = point;
                        selectedMarker = marker;
                        
                        const iconHtml = point.type === 'locker' ? 
                            '<i class="fas fa-box"></i>' : 
                            '<i class="fas fa-store"></i>';
                        
                        marker.setIcon(L.divIcon({
                            html: iconHtml,
                            className: `custom-marker ${point.type} selected`,
                            iconSize: [36, 36]
                        }));
                        
                        marker.closePopup();
                        
                        document.querySelectorAll('.pickup-item').forEach(el => {
                            el.classList.remove('active');
                        });
                        
                        const listItem = document.querySelector(`.pickup-item[data-id="${point.id}"]`);
                        if (listItem) {
                            listItem.classList.add('active');
                            listItem.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                        }
                        
                        updateSelectionPanel(point);
                        
                        const selectionPanel = document.getElementById('selectionPanel');
                        selectionPanel.classList.add('active');
                        
                        setTimeout(() => {
                            selectionPanel.scrollIntoView({ 
                                behavior: 'smooth', 
                                block: 'center' 
                            });
                        }, 100);
                    }
                    
                    function updateSelectionPanel(point) {
                        const iconElement = document.getElementById('selectedPointIcon');
                        iconElement.innerHTML = point.type === 'locker' ? 
                            '<i class="fas fa-box"></i>' : 
                            '<i class="fas fa-store"></i>';
                        
                        document.getElementById('selectedPointName').textContent = point.name;
                        document.getElementById('selectedPointAddress').textContent = point.address;
                        document.getElementById('selectedPointDistance').textContent = point.distance;
                        document.getElementById('selectedPointHours').textContent = point.openingHours;
                        
                        const featuresContainer = document.getElementById('selectedPointFeatures');
                        featuresContainer.innerHTML = '';
                        
                        if (point.type === 'locker') {
                            featuresContainer.innerHTML += '<span class="pickup-type">Locker</span>';
                        } else {
                            featuresContainer.innerHTML += '<span class="pickup-type">Point Relais®</span>';
                        }
                        
                        if (point.features.xl) {
                            featuresContainer.innerHTML += '<span class="pickup-type">XL</span>';
                        }
                        if (point.features.fresh) {
                            featuresContainer.innerHTML += '<span class="pickup-type">FRESH</span>';
                        }
                        if (point.features.access24h) {
                            featuresContainer.innerHTML += '<span class="pickup-type">24/7</span>';
                        }

                        generateAvailableDates();
                        
                        const identityNotice = document.getElementById('identityRequiredMsg');
                        if (identityNotice) {
                            identityNotice.style.display = point.type === 'relay' ? 'flex' : 'none';
                        }
                    }
                    
                    function applyFilters(points, markers) {
                        const mainFilter = document.querySelector('.filter-chip.active[data-filter="all"], .filter-chip.active[data-filter="relay"], .filter-chip.active[data-filter="locker"]');
                        const mainFilterValue = mainFilter ? mainFilter.getAttribute('data-filter') : 'all';
                        
                        const featureFilters = [];
                        document.querySelectorAll('.filter-chip.active').forEach(chip => {
                            const filter = chip.getAttribute('data-filter');
                            if (!['all', 'relay', 'locker'].includes(filter)) {
                                featureFilters.push(filter);
                            }
                        });
                        
                        const filteredPoints = points.filter(point => {
                            if (mainFilterValue === 'relay' && point.type !== 'relay') return false;
                            if (mainFilterValue === 'locker' && point.type !== 'locker') return false;
                            
                            if (featureFilters.includes('xl') && !point.features.xl) return false;
                            if (featureFilters.includes('fresh') && !point.features.fresh) return false;
                            if (featureFilters.includes('24h') && !point.features.access24h) return false;
                            
                            return true;
                        });
                        
                        displayPickupPoints(filteredPoints, markers);
                        
                        document.getElementById('resultsCount').textContent = `(${filteredPoints.length} <?php echo t('select', 'results_count'); ?>)`;
                        
                        for (let id in markers) {
                            const marker = markers[id].marker;
                            const point = markers[id].point;
                            
                            const isVisible = filteredPoints.some(p => p.id === id);
                            
                            if (isVisible) {
                                if (!map.hasLayer(marker)) {
                                    marker.addTo(map);
                                }
                            } else {
                                if (map.hasLayer(marker)) {
                                    map.removeLayer(marker);
                                }
                            }
                        }
                    }
                    
                    document.getElementById('confirmButton').addEventListener('click', function() {
                        if (selectedPoint) {
                            const selectedDate = document.getElementById('delivery-date').value;
                            const selectedSlot = document.getElementById('delivery-slot').value;
                            
                            window.location.href = `billing.php?pickup_id=${encodeURIComponent(selectedPoint.id)}&track-number=${encodeURIComponent('<?php echo $trackingNumber; ?>')}&type=${encodeURIComponent(selectedPoint.type)}&delivery_date=${encodeURIComponent(selectedDate)}&delivery_slot=${encodeURIComponent(selectedSlot)}`;
                        } else {
                            alert('<?php echo t('select', 'select_point_alert'); ?>');
                        }
                    });
                    
                } catch (error) {
                    console.error('Erreur lors du traitement des points:', error);
                    mapLoader.classList.remove('active');
                    document.getElementById('noResults').style.display = 'block';
                    document.getElementById('noResults').textContent = "<?php echo t('select', 'error_loading'); ?>";
                    document.getElementById('resultsCount').textContent = "(<?php echo t('select', 'error'); ?>)";
                }
            }, 500);
            
            function generateAvailableDates() {
                const dateSelect = document.getElementById('delivery-date');
                if (!dateSelect) return;
                
                dateSelect.innerHTML = '';
                
                const today = new Date();
                let currentDate = new Date(today);
                currentDate.setDate(today.getDate() + 1);
                
                for (let i = 0; i < 14; i++) {
                    if (currentDate.getDay() !== 0) {
                        const dateOption = document.createElement('option');
                        
                        const day = String(currentDate.getDate()).padStart(2, '0');
                        const month = String(currentDate.getMonth() + 1).padStart(2, '0');
                        const year = currentDate.getFullYear();
                        const formattedDate = `${day}/${month}/${year}`;
                        
                        const dayNames = [
                            '<?php echo t('select', 'days_of_week')['sunday']; ?>',
                            '<?php echo t('select', 'days_of_week')['monday']; ?>',
                            '<?php echo t('select', 'days_of_week')['tuesday']; ?>',
                            '<?php echo t('select', 'days_of_week')['wednesday']; ?>',
                            '<?php echo t('select', 'days_of_week')['thursday']; ?>',
                            '<?php echo t('select', 'days_of_week')['friday']; ?>',
                            '<?php echo t('select', 'days_of_week')['saturday']; ?>'
                        ];
                        const dayName = dayNames[currentDate.getDay()];
                        
                        dateOption.value = formattedDate;
                        dateOption.textContent = `${dayName} ${formattedDate}`;
                        dateSelect.appendChild(dateOption);
                    }
                    
                    currentDate.setDate(currentDate.getDate() + 1);
                }
            }
            
            function selectPickupPoint(point, marker) {
                if (selectedMarker) {
                    const prevIconHtml = selectedPoint.type === 'locker' ? 
                        '<i class="fas fa-box"></i>' : 
                        '<i class="fas fa-store"></i>';
                    
                    selectedMarker.setIcon(L.divIcon({
                        html: prevIconHtml,
                        className: `custom-marker ${selectedPoint.type}`,
                        iconSize: [36, 36]
                    }));
                }
                
                selectedPoint = point;
                selectedMarker = marker;
                
                const iconHtml = point.type === 'locker' ? 
                    '<i class="fas fa-box"></i>' : 
                    '<i class="fas fa-store"></i>';
                
                marker.setIcon(L.divIcon({
                    html: iconHtml,
                    className: `custom-marker ${point.type} selected`,
                    iconSize: [36, 36]
                }));
                
                marker.closePopup();
                
                document.querySelectorAll('.pickup-item').forEach(el => {
                    el.classList.remove('active');
                });
                
                const listItem = document.querySelector(`.pickup-item[data-id="${point.id}"]`);
                if (listItem) {
                    listItem.classList.add('active');
                    listItem.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
                
                updateSelectionPanel(point);
                
                document.getElementById('selectionPanel').classList.add('active');
                
                const identityNotice = document.getElementById('identityRequiredMsg');
                if (identityNotice) {
                    identityNotice.style.display = point.type === 'relay' ? 'flex' : 'none';
                }
            }
            
            function updateSelectionPanel(point) {
                const iconElement = document.getElementById('selectedPointIcon');
                iconElement.innerHTML = point.type === 'locker' ? 
                    '<i class="fas fa-box"></i>' : 
                    '<i class="fas fa-store"></i>';
                
                document.getElementById('selectedPointName').textContent = point.name;
                document.getElementById('selectedPointAddress').textContent = point.address;
                document.getElementById('selectedPointDistance').textContent = point.distance;
                document.getElementById('selectedPointHours').textContent = point.openingHours;
                
                const featuresContainer = document.getElementById('selectedPointFeatures');
                featuresContainer.innerHTML = '';
                
                if (point.type === 'locker') {
                    featuresContainer.innerHTML += '<span class="pickup-type">Locker</span>';
                } else {
                    featuresContainer.innerHTML += '<span class="pickup-type">Point Relais®</span>';
                }
                
                if (point.features.xl) {
                    featuresContainer.innerHTML += '<span class="pickup-type">XL</span>';
                }
                if (point.features.fresh) {
                    featuresContainer.innerHTML += '<span class="pickup-type">FRESH</span>';
                }
                if (point.features.access24h) {
                    featuresContainer.innerHTML += '<span class="pickup-type">24/7</span>';
                }
                
                generateAvailableDates();
                
                const identityNotice = document.getElementById('identityRequiredMsg');
                if (identityNotice) {
                    identityNotice.style.display = point.type === 'relay' ? 'flex' : 'none';
                }
            }
            
            <?php endif; ?>
        });
    </script>
</body>
</html>

<?php include_once __DIR__ . '/footer.php'; ?>
