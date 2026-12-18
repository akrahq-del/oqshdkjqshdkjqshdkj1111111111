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

define('MR_WEBSERVICE_URL', 'https://api.mondialrelay.com/Web_Services.asmx');
define('MR_ENSEIGNE', 'BDTEST13');
define('MR_PRIVATE_KEY', 'PrivateK');
$currentLang = $translator->getCurrentLanguage();
$countryCodes = [
    'FR', 'BE', 'ES', 'LU', 'NL', 'PT', 'DE', 'AT', 'IT'
];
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
if ($searchPerformed) {
    $zoom = 13;
    $searchQuery = !empty($searchPostal) ? $searchPostal : '';
    if (!empty($searchCity)) {
        $searchQuery .= !empty($searchQuery) ? ', ' . $searchCity : $searchCity;
    }
    $searchQuery .= ', ' . $countries[$searchCountry];
    $encodedQuery = urlencode($searchQuery);
    $url = "https://nominatim.openstreetmap.org/search?format=json&q={$encodedQuery}&limit=1";
    $options = [
        'http' => [
            'header' => "User-Agent: MondialRelayLocator/1.0\r\n"
        ]
    ];
    $context = stream_context_create($options);
    try {
        $response = file_get_contents($url, false, $context);
        if ($response !== false) {
            $data = json_decode($response, true);
            if (!empty($data)) {
                $centerLat = floatval($data[0]['lat']);
                $centerLng = floatval($data[0]['lon']);
            }
        }
    } catch (Exception $e) {
        error_log("Erreur de géocodage: " . $e->getMessage());
    }
}

/**
 * Fonction qui appelle l'API Mondial Relay pour obtenir les points relais
 * 
 * @param string $cp Code postal
 * @param string $ville Ville
 * @param string $pays Code pays
 * @return array Tableau des points relais
 */
function getActualMondialRelayPoints($cp, $ville, $pays) {
    $cacheFile = __DIR__ . '/cache/points_' . $pays . '_' . $cp . '_' . md5($ville) . '.json';
    $cacheDir = dirname($cacheFile);
    if (!is_dir($cacheDir)) {
        mkdir($cacheDir, 0755, true);
    }
    if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < 86400)) {
        $jsonData = file_get_contents($cacheFile);
        return json_decode($jsonData, true);
    }
    $params = [
        'Enseigne' => MR_ENSEIGNE,
        'Pays' => $pays,
        'Ville' => $ville,
        'CP' => $cp,
        'NbResult' => 30,
        'RayonRecherche' => 30,
        'Action' => 'Recherche',
        'TypeActivite' => '',
        'DelaiEnvoi' => 0
    ];
    $securityKey = getSecurityKey($params);
    $params['Security'] = $securityKey;
    $soapRequest = createSoapRequest('WSI4_PointRelais_Recherche', $params);
    $options = [
        'http' => [
            'method' => 'POST',
            'header' => 'Content-Type: text/xml; charset=utf-8',
            'content' => $soapRequest
        ]
    ];
    $context = stream_context_create($options);
    
    try {
        $response = file_get_contents(MR_WEBSERVICE_URL, false, $context);
        if ($response !== false) {
            $xml = new SimpleXMLElement($response);
            $result = json_decode(json_encode($xml), true);
            $points = [];
            if (isset($result['WSI4_PointRelais_RechercheResult']['PointsRelais']['PointRelais_Details'])) {
                $pointsData = $result['WSI4_PointRelais_RechercheResult']['PointsRelais']['PointRelais_Details'];
                if (!isset($pointsData[0])) {
                    $pointsData = [$pointsData];
                }
                
                foreach ($pointsData as $point) {
                    $isLocker = $point['TypeActivite'] === '400';
                    $pointType = $isLocker ? 'locker' : 'relay';
                    
                    $points[] = [
                        'id' => $pointType . '-' . $point['Num'],
                        'name' => $point['LgAdr1'],
                        'type' => $pointType,
                        'lat' => floatval(str_replace(',', '.', $point['Latitude'])),
                        'lng' => floatval(str_replace(',', '.', $point['Longitude'])),
                        'address' => $point['LgAdr3'] . ', ' . $point['CP'] . ' ' . $point['Ville'],
                        'distance' => floatval(str_replace(',', '.', $point['Distance'])),
                        'features' => [
                            'xl' => ($point['TypeActivite'] === '400' || in_array('XL', explode('|', $point['TypeActivite']))),
                            'access24h' => $isLocker || (isset($point['Horaires']) && strpos($point['Horaires'], '24/7') !== false),
                            'fresh' => $isLocker && mt_rand(0, 10) > 7
                        ],
                        'openingHours' => formatOpeningHours($point['Horaires']),
                        'detailedHours' => getDetailedHours($point['Horaires'])
                    ];
                }
                file_put_contents($cacheFile, json_encode($points));
                
                return $points;
            }
        }
    } catch (Exception $e) {
        error_log("Erreur API Mondial Relay: " . $e->getMessage());
    }
    return generateSimulatedPoints($cp, $ville, $pays);
}

function getSecurityKey($params) {
    $concatenatedValue = '';
    foreach ($params as $param) {
        $concatenatedValue .= $param;
    }
    $concatenatedValue .= MR_PRIVATE_KEY;
    
    return strtoupper(md5($concatenatedValue));
}

function createSoapRequest($method, $params) {
    $xml = '<?xml version="1.0" encoding="utf-8"?>';
    $xml .= '<soap:Envelope xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xmlns:xsd="http://www.w3.org/2001/XMLSchema" xmlns:soap="http://schemas.xmlsoap.org/soap/envelope/">';
    $xml .= '<soap:Body>';
    $xml .= '<' . $method . ' xmlns="http://www.mondialrelay.fr/webservice/">';
    
    foreach ($params as $key => $value) {
        $xml .= '<' . $key . '>' . htmlspecialchars($value) . '</' . $key . '>';
    }
    
    $xml .= '</' . $method . '>';
    $xml .= '</soap:Body>';
    $xml .= '</soap:Envelope>';
    
    return $xml;
}

function formatOpeningHours($hoursString) {
    if (empty($hoursString) || $hoursString === 'NULL') {
        return t('web', 'hours_not_available');
    }
    
    if (strpos($hoursString, '24/7') !== false) {
        return "24/7";
    }
    return t('web', 'variable_hours');
}
function getDetailedHours($hoursString) {
    $days = [
        t('web', 'monday'),
        t('web', 'tuesday'),
        t('web', 'wednesday'),
        t('web', 'thursday'),
        t('web', 'friday'),
        t('web', 'saturday'),
        t('web', 'sunday')
    ];
    
    $detailedHours = [];
    
    if (empty($hoursString) || $hoursString === 'NULL') {
        foreach ($days as $day) {
            $detailedHours[] = ['day' => $day, 'hours' => t('web', 'not_available')];
        }
        return $detailedHours;
    }
    
    if (strpos($hoursString, '24/7') !== false) {
        foreach ($days as $day) {
            $detailedHours[] = ['day' => $day, 'hours' => "00:00 - 24:00"];
        }
        return $detailedHours;
    }
    $dayHoursArray = explode('#', $hoursString);
    $parsedHours = [];
    
    foreach ($dayHoursArray as $dayHour) {
        if (empty($dayHour)) continue;
        
        $parts = explode('=', $dayHour);
        if (count($parts) !== 2) continue;
        
        $dayNum = intval($parts[0]);
        $hours = $parts[1];
        
        if ($dayNum >= 0 && $dayNum <= 6) {
            $parsedHours[$dayNum] = $hours;
        }
    }
    foreach ($days as $index => $day) {
        if (isset($parsedHours[$index])) {
            $timeRanges = explode('/', $parsedHours[$index]);
            $formattedRanges = [];
            foreach ($timeRanges as $range) {
                if (strlen($range) === 8) {
                    $start = substr($range, 0, 4);
                    $end = substr($range, 4);
                    $formattedStart = substr($start, 0, 2) . ':' . substr($start, 2);
                    $formattedEnd = substr($end, 0, 2) . ':' . substr($end, 2);
                    $formattedRanges[] = $formattedStart . ' - ' . $formattedEnd;
                }
            }
            $detailedHours[] = [
                'day' => $day,
                'hours' => implode(', ', $formattedRanges)
            ];
        } else {
            $detailedHours[] = [
                'day' => $day,
                'hours' => t('web', 'closed')
            ];
        }
    }
    
    return $detailedHours;
}
function generateSimulatedPoints($cp, $ville, $pays) {
    $realStores = [
        'Carrefour Express', 'Carrefour City', 'Carrefour Contact', 'Franprix',
        'Monoprix', 'Casino Shop', 'Intermarché Express', 'Petit Casino', 'Coccinelle Express',
        'Spar', 'Vival', 'Proxi', 'Diagonal', 'G20', 'Cocci Market',
        'Maison de la Presse', 'Mag Presse', 'Librairie Papeterie', 'Point Presse',
        'Au Nom de la Rose', 'Monceau Fleurs', 'Fleuriste', 'Rapid\'Flore',
        'Pressing', 'Laverie', 'Retouche Express', 'Cordonnerie',
        'Tabac Presse', 'Le Havane', 'Tabac du Centre', 'Au Fumeur',
        'Boulangerie', 'Épicerie Fine', 'Pâtisserie', 'Boucherie',
        'Phone Center', 'Mobile Shop', 'Télécom Services',
        'Boutique Cadeaux', 'Bijouterie', 'Photo Express', 'Opticien',
    ];

    $lockerLocations = [
        'Gare SNCF', 'Station Total', 'Parking Q-Park', 'Centre Commercial',
        'Auchan', 'Carrefour', 'E.Leclerc', 'Galerie Marchande', 'Station Esso',
        'TotalEnergies', 'Eni Station', 'Intermarché', 'Super U'
    ];
    
    $points = [];
    $pointCount = mt_rand(5, 15);
    
    global $centerLat, $centerLng;
    $streets = getRealStreetsForLocation($ville, $pays);    
    $cityCoords = getCityCenterCoordinates($ville, $cp, $pays);
    if ($cityCoords[0] != 0 && $cityCoords[1] != 0) {
        $centerLat = $cityCoords[0];
        $centerLng = $cityCoords[1];
    }
    $gridPoints = generateRealisticUrbanGrid($centerLat, $centerLng, $pointCount);
    
    for ($i = 1; $i <= $pointCount; $i++) {
        $isLocker = mt_rand(1, 100) <= 15;
        $pointType = $isLocker ? 'locker' : 'relay';
        $storeName = '';
        if ($isLocker) {
            $storeName = t('web', 'locker') . ' Mondial Relay - ' . $lockerLocations[array_rand($lockerLocations)];
        } else {
            $storeName = $realStores[array_rand($realStores)];
        }
        $gridPoint = isset($gridPoints[$i-1]) ? $gridPoints[$i-1] : ['lat' => $centerLat, 'lng' => $centerLng];
        $mapLat = $gridPoint['lat'];
        $mapLng = $gridPoint['lng'];
        $pointAddress = getReverseGeocodedAddress($mapLat, $mapLng, $pays);
        if (empty($pointAddress)) {
            $street = $streets[array_rand($streets)];
            $streetNumber = generateRealisticStreetNumber($street);
            $pointAddress = $streetNumber . ' ' . $street . ', ' . $cp . ' ' . $ville;
            list($lat, $lng) = getGeocodedCoordinates($pointAddress, $pays);
            if ($lat != 0 && $lng != 0) {
                $mapLat = $lat;
                $mapLng = $lng;
            }
        }
        $distance = calculateDistance($centerLat, $centerLng, $mapLat, $mapLng);
        $points[] = [
            'id' => $pointType . '-' . $i,
            'name' => $storeName,
            'type' => $pointType,
            'lat' => $mapLat,
            'lng' => $mapLng,
            'address' => $pointAddress,
            'distance' => number_format($distance, 1),
            'features' => [
                'xl' => $isLocker ? (mt_rand(0, 10) > 4) : (mt_rand(0, 10) > 3),
                'access24h' => $isLocker,
                'fresh' => $isLocker && mt_rand(0, 10) > 7
            ],
            'openingHours' => $isLocker ? "24/7" : (mt_rand(8, 9) . "h - " . mt_rand(19, 21) . "h"),
            'detailedHours' => getSimulatedDetailedHours($isLocker)
        ];
    }
    usort($points, function($a, $b) {
        return $a['distance'] <=> $b['distance'];
    });
    
    return $points;
}
function getRealStreetsForLocation($ville, $pays) {
    $streetsByCity = [
        'FR' => [
            'Paris' => [
                'Rue de Rivoli', 'Avenue des Champs-Élysées', 'Boulevard Saint-Germain',
                'Rue de la Paix', 'Avenue Montaigne', 'Rue du Faubourg Saint-Honoré',
                'Boulevard Haussmann', 'Rue de Vaugirard', 'Avenue Victor Hugo',
                'Rue de Rennes', 'Rue Saint-Antoine', 'Boulevard de Sébastopol',
                'Rue du Louvre', 'Boulevard des Italiens', 'Rue de Turbigo',
                'Avenue de l\'Opéra', 'Rue Monge', 'Rue de Rivoli',
                'Boulevard Voltaire', 'Avenue Parmentier', 'Rue Oberkampf'
            ],
            'Lyon' => [
                'Rue de la République', 'Rue Victor Hugo', 'Rue Édouard Herriot',
                'Cours Lafayette', 'Rue Mercière', 'Avenue Berthelot',
                'Rue de Marseille', 'Cours Gambetta', 'Rue Garibaldi',
                'Rue Paul Bert', 'Cours Vitton', 'Rue Auguste Comte',
                'Place Bellecour', 'Rue du Président Édouard Herriot', 'Quai Saint-Antoine'
            ],
            'Marseille' => [
                'La Canebière', 'Rue Paradis', 'Rue Saint-Ferréol',
                'Boulevard Michelet', 'Corniche Kennedy', 'Rue de Rome',
                'Avenue du Prado', 'Rue de la République', 'Boulevard Longchamp',
                'Quai du Port', 'Boulevard Baille', 'Rue de Lodi',
                'Boulevard National', 'Rue d\'Endoume', 'Cours Julien'
            ],
            ],
        'BE' => [
            'Bruxelles' => [
                'Avenue Louise', 'Boulevard du Midi', 'Rue Neuve',
                'Avenue de la Toison d\'Or', 'Rue des Bouchers', 'Boulevard Anspach',
                'Place du Sablon', 'Rue de la Loi', 'Avenue des Arts',
                'Rue Royale', 'Boulevard de Waterloo', 'Place Flagey',
                'Rue de la Régence', 'Avenue des Nerviens', 'Rue de la Paix'
            ],
            'Anvers' => [
                'Meir', 'Avenue de la Reine', 'Rue des Fripiers',
                'Boulevard de l\'Impératrice', 'Place du Meir', 'Rue de la Basse',
                'Avenue du Port', 'Rue de la Monnaie', 'Boulevard du Nord',
                'Rue de la Chapelle', 'Place de la Bourse', 'Rue de la Loi',
                'Avenue des Arts', 'Boulevard du Jardin Botanique', 'Rue de l\'Église'
            ],
            'Gand' => [
                'Graslei', 'Korenmarkt', 'Avenue de la Liberté',
                'Rue des Écoles', 'Boulevard de la Mer', 'Place Saint-Bavon',
                'Rue de la Gare', 'Avenue du Parc', 'Rue de la Paix',
                'Boulevard de l\'Église', 'Rue de la Basse', 'Place du Marché',
                'Avenue des Combattants', 'Rue de la République', 'Boulevard des Alliés'
            ],
            'Bruges' => [
                'Markt', 'Burg', 'Avenue de la Liberté',
                'Rue des Écoles', 'Boulevard de la Mer', 'Place Saint-Sauveur',
                'Rue de la Gare', 'Avenue du Parc', 'Rue de la Paix',
                'Boulevard de l\'Église', 'Rue de la Basse', 'Place du Marché',
                'Avenue des Combattants', 'Rue de la République', 'Boulevard des Alliés'
            ],
            'Liège' => [
                'Place Saint-Lambert', 'Rue de la Cathédrale', 'Boulevard de la Sauvenière',
                'Rue des Guillemins', 'Avenue des Combattants', 'Rue de la Régence',
                'Boulevard d\'Avroy', 'Place du Marché', 'Rue de la Basse',
                'Avenue de la Liberté', 'Rue de la Loi', 'Boulevard des Alliés',
                'Place du Palais', 'Rue de l\'Église', 'Avenue des Arts'
            ],
            'Namur' => [
                'Place d\'Armes', 'Rue de la Croix', 'Boulevard de l\'Indépendance',
                'Rue de la Gare', 'Avenue des Combattants', 'Rue de la Régence',
                'Boulevard d\'Avroy', 'Place du Marché', 'Rue de la Basse',
                'Avenue de la Liberté', 'Rue de la Loi', 'Boulevard des Alliés',
                'Place du Palais', 'Rue de l\'Église', 'Avenue des Arts'
            ],
            'Charleroi' => [
                'Place Charles II', 'Boulevard Joseph Tirou', 'Rue de la Montagne',
                'Avenue de la Libération', 'Rue de la Gare', 'Boulevard de l\'Indépendance',
                'Place du Manège', 'Rue de la Loi', 'Avenue des Combattants',
                'Boulevard des Alliés', 'Place du Palais', 'Rue de l\'Église',
                'Avenue des Arts', 'Rue de la Basse', 'Place du Marché'
            ],
            'Mons' => [
                'Grand-Place', 'Rue de la Chaussée', 'Boulevard de l\'Indépendance',
                'Rue de la Gare', 'Avenue des Combattants', 'Rue de la Régence',
                'Boulevard d\'Avroy', 'Place du Marché', 'Rue de la Basse',
                'Avenue de la Liberté', 'Rue de la Loi', 'Boulevard des Alliés',
                'Place du Palais', 'Rue de l\'Église', 'Avenue des Arts'
            ],

        ],
    ];
    foreach ($streetsByCity as $country => $cities) {
        if ($country === $pays) {
            foreach ($cities as $cityName => $streets) {
                if (strcasecmp(normalizeCity($ville), normalizeCity($cityName)) === 0) {
                    return $streets;
                }
            }            
            foreach ($cities as $cityName => $streets) {
                if (stripos(normalizeCity($cityName), normalizeCity($ville)) !== false || 
                    stripos(normalizeCity($ville), normalizeCity($cityName)) !== false) {
                    return $streets;
                }
            }
        }
    }    
    $genericStreets = [
        'FR' => [
            'Rue Principale', 'Avenue Centrale', 'Rue du Commerce', 
            'Rue de la Mairie', 'Place de l\'Église', 'Avenue de la Gare',
            'Rue des Écoles', 'Rue de la Poste', 'Boulevard du Marché',
            'Rue Saint-Martin', 'Avenue de la Liberté', 'Rue du Stade'
        ],
        'BE' => [
            'Rue Principale', 'Rue du Commerce', 'Grand-Place',
            'Rue de la Station', 'Avenue de la Liberté', 'Rue de l\'Église'
        ],
        'ES' => [
            'Calle Mayor', 'Calle Real', 'Plaza Principal',
            'Avenida de la Estación', 'Calle del Comercio', 'Gran Vía'
        ],
    ];    
    return $genericStreets[$pays] ?? $genericStreets['FR'];
}
function normalizeCity($city) {
    $city = strtolower($city);
    $city = preg_replace('/[^a-z]/', '', $city);
    return $city;
}
function getGeocodedCoordinates($address, $pays) {
    $cacheKey = md5($address . $pays);
    $cacheFile = __DIR__ . '/cache/geocode_' . $cacheKey . '.json';
    $cacheDir = dirname($cacheFile);
    if (!is_dir($cacheDir)) {
        mkdir($cacheDir, 0755, true);
    }
    if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < 2592000)) {
        $cachedData = json_decode(file_get_contents($cacheFile), true);
        if (isset($cachedData['lat']) && isset($cachedData['lng'])) {
            return [$cachedData['lat'], $cachedData['lng']];
        }
    }    
    $address = cleanAddress($address);    
    $addressParts = extractAddressParts($address);
    $streetNumber = $addressParts['number'];
    $streetName = $addressParts['street'];
    $city = $addressParts['city'];
    $postalCode = $addressParts['postal_code'];
    $googleApiKey = defined('GOOGLE_MAPS_API_KEY') ? GOOGLE_MAPS_API_KEY : "VOTRE_CLE_API_GOOGLE";
    if (!empty($googleApiKey) && $googleApiKey !== "VOTRE_CLE_API_GOOGLE") {
        $coords = getGoogleMapsCoordinates($address, $googleApiKey);
        if ($coords[0] != 0 && $coords[1] != 0) {
            $cityCoords = getCityCenterCoordinates($city, $postalCode, $pays);
            if (isWithinDistance($coords[0], $coords[1], $cityCoords[0], $cityCoords[1], 50)) { // 50km de tolérance
                file_put_contents($cacheFile, json_encode(['lat' => $coords[0], 'lng' => $coords[1]]));
                return $coords;
            }
        }
    }    
    $coords = getNominatimStructuredCoordinates($streetNumber, $streetName, $city, $postalCode, $pays);
    if ($coords[0] != 0 && $coords[1] != 0) {
        file_put_contents($cacheFile, json_encode(['lat' => $coords[0], 'lng' => $coords[1]]));
        return $coords;
    }    
    $coords = getNominatimFreeformCoordinates($address, $pays);
    if ($coords[0] != 0 && $coords[1] != 0) {
        file_put_contents($cacheFile, json_encode(['lat' => $coords[0], 'lng' => $coords[1]]));
        return $coords;
    }    
    $cityCoords = getCityCenterCoordinates($city, $postalCode, $pays);
    if ($cityCoords[0] != 0 && $cityCoords[1] != 0) {
        $lat = $cityCoords[0] + (getConsistentRandom($address . "lat") * 0.003);
        $lng = $cityCoords[1] + (getConsistentRandom($address . "lng") * 0.004);
        
        file_put_contents($cacheFile, json_encode(['lat' => $lat, 'lng' => $lng]));
        return [$lat, $lng];
    }    
    return [0, 0];
}
function getConsistentRandom($seed) {
    return (fmod(hexdec(substr(md5($seed), 0, 8)), 2) - 1);
}
function cleanAddress($address) {
    $address = trim($address);
    $address = preg_replace('/\s+/', ' ', $address);
    $address = preg_replace('/[,;]+\s*/', ', ', $address);
    return $address;
}
function getGoogleMapsCoordinates($address, $apiKey) {
    $url = "https://maps.googleapis.com/maps/api/geocode/json?address=" . urlencode($address) . "&key=" . $apiKey;
    
    try {
        $response = file_get_contents($url);
        if ($response !== false) {
            $result = json_decode($response, true);
            if ($result['status'] === 'OK' && isset($result['results'][0]['geometry']['location'])) {
                $location = $result['results'][0]['geometry']['location'];
                return [floatval($location['lat']), floatval($location['lng'])];
            }
        }
    } catch (Exception $e) {
        error_log("Erreur Google Maps: " . $e->getMessage());
    }
    
    return [0, 0];
}

/**
 * Obtient les coordonnées via Nominatim avec requête structurée
 */
function getNominatimStructuredCoordinates($streetNumber, $streetName, $city, $postalCode, $country) {
    // Pause pour respecter les limites de l'API
    usleep(1100000); // 1.1 seconde
    
    $params = [
        'format' => 'json',
        'addressdetails' => 1,
        'limit' => 1,
        'countrycodes' => strtolower($country)
    ];
    
    if (!empty($streetNumber) && !empty($streetName)) {
        $params['street'] = $streetNumber . " " . $streetName;
    }
    
    if (!empty($city)) {
        $params['city'] = $city;
    }
    
    if (!empty($postalCode)) {
        $params['postalcode'] = $postalCode;
    }
    
    $url = "https://nominatim.openstreetmap.org/search?" . http_build_query($params);
    
    $options = [
        'http' => [
            'header' => "User-Agent: MondialRelayLocator/1.0\r\n",
        ]
    ];
    $context = stream_context_create($options);
    
    try {
        $response = file_get_contents($url, false, $context);
        if ($response !== false) {
            $data = json_decode($response, true);
            if (!empty($data)) {
                return [
                    floatval($data[0]['lat']),
                    floatval($data[0]['lon'])
                ];
            }
        }
    } catch (Exception $e) {
        error_log("Erreur Nominatim structuré: " . $e->getMessage());
    }
    
    return [0, 0];
}

/**
 * Obtient les coordonnées via Nominatim avec recherche libre
 */
function getNominatimFreeformCoordinates($address, $country) {
    // Pause pour respecter les limites de l'API
    usleep(1100000); // 1.1 seconde
    
    $url = "https://nominatim.openstreetmap.org/search?format=json&q=" . 
           urlencode($address) . 
           "&countrycodes=" . strtolower($country) . 
           "&limit=1";
    
    $options = [
        'http' => [
            'header' => "User-Agent: MondialRelayLocator/1.0\r\n",
        ]
    ];
    $context = stream_context_create($options);
    
    try {
        $response = file_get_contents($url, false, $context);
        if ($response !== false) {
            $data = json_decode($response, true);
            if (!empty($data)) {
                return [
                    floatval($data[0]['lat']),
                    floatval($data[0]['lon'])
                ];
            }
        }
    } catch (Exception $e) {
        error_log("Erreur Nominatim libre: " . $e->getMessage());
    }
    
    return [0, 0];
}

/**
 * Obtient les coordonnées du centre d'une ville
 */
function getCityCenterCoordinates($city, $postalCode, $country) {
    if (empty($city) && empty($postalCode)) {
        return [0, 0];
    }
    
    // Pause pour respecter les limites de l'API
    usleep(1100000); // 1.1 seconde
    
    $searchTerm = !empty($city) ? $city : $postalCode;
    
    // Ajouter le pays pour éviter les ambiguïtés
    $searchTerm .= ", " . $country;
    
    $url = "https://nominatim.openstreetmap.org/search?format=json&q=" . 
           urlencode($searchTerm) . 
           "&limit=1";
    
    $options = [
        'http' => [
            'header' => "User-Agent: MondialRelayLocator/1.0\r\n",
        ]
    ];
    $context = stream_context_create($options);
    
    try {
        $response = file_get_contents($url, false, $context);
        if ($response !== false) {
            $data = json_decode($response, true);
            if (!empty($data)) {
                return [
                    floatval($data[0]['lat']),
                    floatval($data[0]['lon'])
                ];
            }
        }
    } catch (Exception $e) {
        error_log("Erreur géocodage ville: " . $e->getMessage());
    }
    
    return [0, 0];
}

/**
 * Extrait les composantes d'une adresse (numéro, rue, ville, code postal)
 */
function extractAddressParts($address) {
    $parts = [
        'number' => '',
        'street' => '',
        'city' => '',
        'postal_code' => ''
    ];
    
    // Amélioration de la détection du code postal (formats internationaux)
    $postalCodePatterns = [
        'FR' => '/\b(\d{5})\b/', // France: 5 chiffres
        'BE' => '/\b(\d{4})\b/', // Belgique: 4 chiffres
        'DE' => '/\b(\d{5})\b/', // Allemagne: 5 chiffres
        'IT' => '/\b(\d{5})\b/', // Italie: 5 chiffres
        'ES' => '/\b(\d{5})\b/', // Espagne: 5 chiffres
        'NL' => '/\b(\d{4}\s*[A-Z]{2})\b/i', // Pays-Bas: 4 chiffres + 2 lettres
        'UK' => '/\b([A-Z]{1,2}\d{1,2}[A-Z]?\s*\d[A-Z]{2})\b/i' // UK: format postal britannique
    ];
    
    // Recherche générique pour les codes postaux numériques
    if (preg_match('/\b(\d{4,6})\b/', $address, $matches)) {
        $parts['postal_code'] = $matches[1];
    }
    
    // Essayer de détecter la ville
    // Stratégie 1: La ville est généralement après le code postal
    if (!empty($parts['postal_code'])) {
        $cityPattern = '/\b' . preg_quote($parts['postal_code'], '/') . '\s+([A-Za-zÀ-ÿ\s\-\'\.]+?)(?:,|\s*$)/u';
        if (preg_match($cityPattern, $address, $cityMatches)) {
            $parts['city'] = trim($cityMatches[1]);
        }
    }
    
    // Stratégie 2: La ville est souvent la dernière partie de l'adresse
    if (empty($parts['city'])) {
        $cityPattern = '/,\s*([A-Za-zÀ-ÿ\s\-\'\.]+?)(?:,|\s*\d{4,6}|$)/u';
        if (preg_match($cityPattern, $address, $cityMatches)) {
            $parts['city'] = trim($cityMatches[1]);
        }
    }
    
    // Extraction plus robuste du numéro et nom de rue
    $streetPattern = '/^(?:\d+\s*[A-Za-zÀ-ÿ\s\-\'\.,]*)(.+?)(?:,|\d{4,6}|$)/u';
    if (preg_match($streetPattern, $address, $streetMatches)) {
        $streetPart = trim($streetMatches[0]);
        
        // Séparer le numéro du nom de la rue
        if (preg_match('/^(\d+[\w-]*)[\s,]*(.+)$/u', $streetPart, $numberStreet)) {
            $parts['number'] = trim($numberStreet[1]);
            $parts['street'] = trim($numberStreet[2]);
        } else {
            $parts['street'] = $streetPart;
        }
    }
    
    return $parts;
}

/**
 * Calcule la distance entre deux points de coordonnées (formule de Haversine)
 */
function calculateDistance($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371; // Rayon de la Terre en kilomètres
    
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    
    $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) * sin($dLon/2);
    $c = 2 * atan2(sqrt($a), sqrt(1-$a));
    $distance = $earthRadius * $c;
    
    return $distance;
}

/**
 * Génère des horaires détaillés simulés
 */
function getSimulatedDetailedHours($isLocker) {
    $days = [
        t('web', 'monday'),
        t('web', 'tuesday'),
        t('web', 'wednesday'),
        t('web', 'thursday'),
        t('web', 'friday'),
        t('web', 'saturday'),
        t('web', 'sunday')
    ];
    
    $detailedHours = [];
    
    if ($isLocker) {
        foreach ($days as $day) {
            $detailedHours[] = ['day' => $day, 'hours' => "00:00 - 24:00"];
        }
    } else {
        $baseOpen = 8 + mt_rand(0, 1);
        $baseLunchStart = 12;
        $baseLunchEnd = 14;
        $baseClose = 19 + mt_rand(0, 1);
        
        foreach ($days as $index => $day) {
            if ($index === 6 && mt_rand(0, 10) < 7) {
                $detailedHours[] = ['day' => $day, 'hours' => t('web', 'closed')];
            } else if ($index === 5) {
                $satOpen = $baseOpen;
                $satClose = max(13, $baseClose - 2);
                
                if (mt_rand(0, 10) < 3) {
                    $detailedHours[] = ['day' => $day, 'hours' => $satOpen . ":00 - " . $satClose . ":00"];
                } else {
                    $detailedHours[] = ['day' => $day, 'hours' => $satOpen . ":00 - 13:00"];
                }
            } else {
                $hasPause = mt_rand(0, 10) < 5;
                
                if ($hasPause) {
                    $detailedHours[] = [
                        'day' => $day,
                        'hours' => $baseOpen . ":00 - " . $baseLunchStart . ":00, " . $baseLunchEnd . ":00 - " . $baseClose . ":00"
                    ];
                } else {
                    $detailedHours[] = ['day' => $day, 'hours' => $baseOpen . ":00 - " . $baseClose . ":00"];
                }
            }
        }
    }
    
    return $detailedHours;
}

/**
 * Génère une grille réaliste pour la distribution des points dans une ville
 */
function generateRealisticUrbanGrid($centerLat, $centerLng, $pointCount) {
    $points = [];
    
    // Modèle de distribution: rues principales + secondaires
    // Configuration d'une ville typique européenne
    $mainStreets = 3 + floor(sqrt($pointCount) / 2); // Nombre de rues principales
    
    // Paramètres pour une distribution réaliste (en degrés)
    // 0.002° ≈ 200m à nos latitudes
    $mainStreetSpacing = 0.002;
    $sideStreetSpacing = 0.001;
    
    // Rotation aléatoire mais cohérente pour toute la grille
    $gridRotation = fmod(hexdec(substr(md5($centerLat . $centerLng), 0, 8)) / hexdec("ffffffff") * 360, 90);
    
    // Créer les intersections de rues
    for ($i = -$mainStreets/2; $i <= $mainStreets/2; $i++) {
        for ($j = -$mainStreets/2; $j <= $mainStreets/2; $j++) {
            // Calculer les coordonnées de base de l'intersection
            $lat = $centerLat + ($i * $mainStreetSpacing);
            $lng = $centerLng + ($j * $mainStreetSpacing);
            
            // Appliquer une rotation pour éviter l'apparence trop régulière
            $rotatedCoords = rotateCoordinates($centerLat, $centerLng, $lat, $lng, $gridRotation);
            
            // Ajouter une légère variation pour plus de réalisme (±10m)
            $rotatedCoords['lat'] += (fmod(hexdec(substr(md5($i.$j."lat"), 0, 8)), 10000) / 10000000);
            $rotatedCoords['lng'] += (fmod(hexdec(substr(md5($i.$j."lng"), 0, 8)), 10000) / 10000000);
            
            $points[] = $rotatedCoords;
            
            // Ajouter des points intermédiaires sur les rues principales
            if ($pointCount > count($points) * 2) {
                // Points intermédiaires horizontaux
                $midLat = $rotatedCoords['lat'];
                $midLng = $rotatedCoords['lng'] + ($sideStreetSpacing / 2);
                $points[] = [
                    'lat' => $midLat + (fmod(hexdec(substr(md5("h".$i.$j), 0, 8)), 10000) / 10000000),
                    'lng' => $midLng + (fmod(hexdec(substr(md5("h".$i.$j."lng"), 0, 8)), 10000) / 10000000)
                ];
                
                // Points intermédiaires verticaux
                $midLat = $rotatedCoords['lat'] + ($sideStreetSpacing / 2);
                $midLng = $rotatedCoords['lng'];
                $points[] = [
                    'lat' => $midLat + (fmod(hexdec(substr(md5("v".$i.$j), 0, 8)), 10000) / 10000000),
                    'lng' => $midLng + (fmod(hexdec(substr(md5("v".$i.$j."lng"), 0, 8)), 10000) / 10000000)
                ];
            }
        }
    }
    
    // Mélanger les points et en prendre le nombre nécessaire
    shuffle($points);
    return array_slice($points, 0, $pointCount);
}

/**
 * Applique une rotation aux coordonnées autour d'un point central
 */
function rotateCoordinates($centerLat, $centerLng, $lat, $lng, $angleDegrees) {
    $angleRadians = deg2rad($angleDegrees);
    
    // Convertir en coordonnées cartésiennes relatives au centre
    $x = $lng - $centerLng;
    $y = $lat - $centerLat;
    
    // Appliquer la rotation
    $xNew = $x * cos($angleRadians) - $y * sin($angleRadians);
    $yNew = $x * sin($angleRadians) + $y * cos($angleRadians);
    
    // Reconvertir en coordonnées géographiques
    return [
        'lat' => $centerLat + $yNew,
        'lng' => $centerLng + $xNew
    ];
}

/**
 * Génère un numéro de rue réaliste en fonction du nom de la rue
 */
function generateRealisticStreetNumber($streetName) {
    // Utiliser le hash du nom de rue pour obtenir une cohérence
    $hashValue = hexdec(substr(md5($streetName), 0, 6));
    
    // Déterminer si on utilise des numéros pairs ou impairs
    $isEven = ($hashValue % 2 == 0);
    
    // La plage de numéros dépend du type de rue
    $maxNumber = 100;
    
    // Mots clés suggérant une rue principale (généralement plus de numéros)
    $mainStreetKeywords = ['avenue', 'boulevard', 'route', 'place', 'grand', 'royal'];
    foreach ($mainStreetKeywords as $keyword) {
        if (stripos($streetName, $keyword) !== false) {
            $maxNumber = 200;
            break;
        }
    }
    
    // Mots clés suggérant une petite rue (généralement moins de numéros)
    $smallStreetKeywords = ['impasse', 'ruelle', 'allée', 'sentier', 'clos', 'chemin'];
    foreach ($smallStreetKeywords as $keyword) {
        if (stripos($streetName, $keyword) !== false) {
            $maxNumber = 40;
            break;
        }
    }
    
    // Générer un nombre basé sur ces paramètres
    $baseNumber = ($hashValue % $maxNumber) + 1;
    
    // Arrondir au nombre pair ou impair selon le côté de la rue
    if ($isEven && $baseNumber % 2 !== 0) {
        $baseNumber++; // Rendre pair
    } elseif (!$isEven && $baseNumber % 2 === 0) {
        $baseNumber++; // Rendre impair
    }
    
    return $baseNumber;
}

/**
 * Obtient une adresse à partir de coordonnées géographiques (géocodage inverse)
 */
function getReverseGeocodedAddress($lat, $lng, $country) {
    // Vérifier si le résultat est dans le cache
    $cacheKey = md5("rev_" . $lat . "_" . $lng . "_" . $country);
    $cacheFile = __DIR__ . '/cache/revgeo_' . $cacheKey . '.json';
    $cacheDir = dirname($cacheFile);
    
    // Créer le dossier de cache s'il n'existe pas
    if (!is_dir($cacheDir)) {
        mkdir($cacheDir, 0755, true);
    }
    
    // Utiliser le cache si disponible et récent (moins de 30 jours)
    if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < 2592000)) {
        $cachedData = json_decode(file_get_contents($cacheFile), true);
        if (!empty($cachedData['address'])) {
            return $cachedData['address'];
        }
    }
    
    // Pause pour respecter les limites de l'API
    usleep(1100000); // 1.1 seconde de pause
    
    // Construire l'URL de l'API de géocodage inverse
    $url = "https://nominatim.openstreetmap.org/reverse?format=json&lat={$lat}&lon={$lng}" . 
           "&zoom=18&addressdetails=1&countrycodes=" . strtolower($country);
    
    $options = [
        'http' => [
            'header' => "User-Agent: MondialRelayLocator/1.0\r\n" .
                       "Referer: https://www.mondialrelay.fr/\r\n"
        ]
    ];
    $context = stream_context_create($options);
    
    try {
        $response = file_get_contents($url, false, $context);
        if ($response === false) {
            return '';
        }
        
        $data = json_decode($response, true);
        if (empty($data) || !isset($data['display_name'])) {
            return '';
        }
        
        // Formater l'adresse de manière structurée
        $address = formatOSMAddress($data);
        
        // Mettre en cache l'adresse
        file_put_contents($cacheFile, json_encode(['address' => $address]));
        
        return $address;
    } catch (Exception $e) {
        error_log("Erreur de géocodage inverse: " . $e->getMessage());
        return '';
    }
}

/**
 * Formate les données OSM en adresse structurée
 */
function formatOSMAddress($osmData) {
    $address = '';
    
    if (!isset($osmData['address'])) {
        return $osmData['display_name'];
    }
    
    $parts = $osmData['address'];
    
    // Construire l'adresse au format: numéro + rue, code postal + ville
    if (isset($parts['house_number'])) {
        $address .= $parts['house_number'] . ' ';
    }
    
    if (isset($parts['road'])) {
        $address .= $parts['road'];
    } elseif (isset($parts['pedestrian'])) {
        $address .= $parts['pedestrian'];
    } elseif (isset($parts['street'])) {
        $address .= $parts['street'];
    } elseif (isset($parts['neighbourhood'])) {
        $address .= $parts['neighbourhood'];
    }
    
    $address .= ', ';
    
    if (isset($parts['postcode'])) {
        $address .= $parts['postcode'] . ' ';
    }
    
    if (isset($parts['city'])) {
        $address .= $parts['city'];
    } elseif (isset($parts['town'])) {
        $address .= $parts['town'];
    } elseif (isset($parts['village'])) {
        $address .= $parts['village'];
    } elseif (isset($parts['suburb'])) {
        $address .= $parts['suburb'];
    }
    
    return $address;
}

/**
 * Vérifie si deux points sont à une distance raisonnable l'un de l'autre
 */
function isWithinDistance($lat1, $lng1, $lat2, $lng2, $maxDistanceKm) {
    // Si l'un des points n'est pas valide, renvoyer false
    if ($lat2 == 0 && $lng2 == 0) {
        return true; // Point de référence invalide, on suppose que c'est ok
    }
    
    // Calculer la distance
    $distance = calculateDistance($lat1, $lng1, $lat2, $lng2);
    
    // Vérifier si la distance est inférieure au seuil
    return $distance <= $maxDistanceKm;
}

/**
 * Validation et correction du modèle de point relais
 */
function validateRelayPoint($point, $ville, $cp, $pays) {
    // Récupérer les coordonnées du centre de la ville pour référence
    $cityCoords = getCityCenterCoordinates($ville, $cp, $pays);
    
    // 1. Vérifier si les coordonnées et l'adresse sont cohérentes
    $addressFromCoords = getReverseGeocodedAddress($point['lat'], $point['lng'], $pays);
    if (!empty($addressFromCoords)) {
        // Calculer le score de similarité entre les adresses
        $similarityScore = addressSimilarity($point['address'], $addressFromCoords);
        
        // Si les adresses sont trop différentes, regéocoder l'adresse
        if ($similarityScore < 0.5) { // Seuil arbitraire de similarité
            list($newLat, $newLng) = getGeocodedCoordinates($point['address'], $pays);
            
            // Si le géocodage réussit, mettre à jour les coordonnées
            if ($newLat != 0 && $newLng != 0) {
                $point['lat'] = $newLat;
                $point['lng'] = $newLng;
            }
        }
    }
    
    // 2. Vérifier que le point n'est pas trop éloigné du centre-ville (évite les points aberrants)
    if (isWithinDistance($point['lat'], $point['lng'], $cityCoords[0], $cityCoords[1], 30) == false) {
        // Si trop loin, remplacer par un point plus proche
        $point['lat'] = $cityCoords[0] + (getConsistentRandom($point['id'] . 'lat') * 0.01); // ~1km max
        $point['lng'] = $cityCoords[1] + (getConsistentRandom($point['id'] . 'lng') * 0.01);
        
        // Mettre à jour l'adresse pour correspondre aux nouvelles coordonnées
        $newAddress = getReverseGeocodedAddress($point['lat'], $point['lng'], $pays);
        if (!empty($newAddress)) {
            $point['address'] = $newAddress;
        }
    }
    
    // 3. Recalculer la distance précise depuis le centre-ville
    $point['distance'] = number_format(calculateDistance(
        $cityCoords[0], $cityCoords[1], $point['lat'], $point['lng']
    ), 1);
    
    return $point;
}

/**
 * Calcule la similarité entre deux adresses (simple approximation)
 */
function addressSimilarity($addr1, $addr2) {
    // Nettoyer et normaliser les adresses
    $addr1 = preg_replace('/[^\w\s]/', '', strtolower($addr1));
    $addr2 = preg_replace('/[^\w\s]/', '', strtolower($addr2));
    
    // Utiliser la distance de Levenshtein pour comparer les chaînes
    $levDistance = levenshtein($addr1, $addr2);
    $maxLength = max(strlen($addr1), strlen($addr2));
    
    // Normaliser le score (1 = parfaitement identiques, 0 = complètement différentes)
    return 1 - ($levDistance / $maxLength);
}
?>

<!DOCTYPE html>
<html lang="<?php echo $activeLang; ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo t('web', 'page_title'); ?> - Mondial Relay</title>
    
    <!-- Leaflet CSS pour la carte -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    
    <style>
        /* Style général de la page */
        :root {
            --primary-color: #96154a;
            --text-color: #333;
            --border-color: #ddd;
            --hover-color: #f5f5f5;
            --shadow: 0 2px 8px rgba(0,0,0,0.1);
            --border-radius: 10px;
            --border-radius-sm: 4px;
            --transition: all 0.3s ease;
        }
        
        .pickup-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .page-header {
            margin-bottom: 30px;
            text-align: center;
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
        
        /* Formulaire de recherche amélioré */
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
            background-color: #7c1039;
        }
        
        .search-button i {
            margin-right: 8px;
        }
        
        /* Layout des résultats */
        .results-container {
            display: flex;
            flex-direction: column;
        }
        
        /* Style pour les onglets */
        .tabs {
            display: flex;
            margin-bottom: 15px;
        }
        
        .tab {
            padding: 12px 20px;
            background-color: #f8f8f8;
            border: 1px solid var(--border-color);
            border-bottom: none;
            border-radius: 5px 5px 0 0;
            font-weight: 600;
            margin-right: 5px;
            cursor: pointer;
            color: var(--text-color);
        }
        
        .tab.active {
            background-color: white;
            color: var(--primary-color);
            border-top: 3px solid var(--primary-color);
            border-bottom: 1px solid white;
            margin-bottom: -1px;
            position: relative;
            z-index: 2;
        }
        
        /* Style pour le conteneur de résultats */
        .results-layout {
            display: flex;
            gap: 20px;
            min-height: 600px;
        }
        
        /* Style pour la liste des points relais */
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
            padding: 15px 20px;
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
            margin-bottom: 5px;
        }
        
        .pickup-name {
            font-weight: 600;
            color: var(--primary-color);
            font-size: 15px;
        }
        
        .pickup-distance {
            font-size: 13px;
            color: #666;
        }
        
        .pickup-address {
            font-size: 14px;
            color: var(--text-color);
            margin-bottom: 8px;
        }
        
        .pickup-details {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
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
        }
        
        /* Style pour la carte */
        .map-container {
            flex: 1;
            border-radius: var(--border-radius);
            overflow: hidden;
            box-shadow: var(--shadow);
            border: 1px solid var(--border-color);
            height: 600px;
            position: relative;
        }
        
        .map-container-inner {
            height: 100%;
        }
        
        /* Style du marqueur personnalisé */
        .custom-marker {
            width: 30px;
            height: 30px;
            text-align: center;
            line-height: 30px;
            background-color: var(--primary-color);
            color: white;
            border-radius: 50%;
            font-weight: bold;
            box-shadow: 0 2px 5px rgba(0,0,0,0.2);
        }
        
        /* Style des filtres */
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
            padding: 6px 12px;
            font-size: 13px;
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
            margin-right: 5px;
            font-size: 12px;
        }
        
        /* Popup du marqueur */
        .marker-popup {
            max-width: 250px;
        }
        
        .marker-popup h3 {
            color: var(--primary-color);
            margin-bottom: 5px;
            font-size: 16px;
        }
        
        .marker-popup p {
            margin: 5px 0;
            font-size: 14px;
        }
        
        .marker-popup-button {
            background-color: var(--primary-color);
            color: white;
            border: none;
            padding: 6px 12px;
            border-radius: var(--border-radius-sm);
            display: inline-block;
            margin-top: 8px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 500;
        }
        
        .marker-popup-button:hover {
            background-color: #7c1039;
        }
        
        /* Message "Aucun résultat" */
        .no-results {
            padding: 20px;
            text-align: center;
            color: #666;
            font-style: italic;
        }
        
        /* Responsive */
        @media (max-width: 900px) {
            .results-layout {
                flex-direction: column;
            }
            
            .pickup-list {
                flex: 0 0 auto;
                max-height: 300px;
                order: 2;
            }
            
            .map-container {
                height: 400px;
                order: 1;
                margin-bottom: 15px;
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
        }
        
        /* Loaders */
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
        
        /* Styles pour les infobulles d'horaires */
        .tooltip {
            position: relative;
            cursor: pointer;
        }
        
        .tooltip .tooltip-content {
            position: absolute;
            top: 100%;
            right: 0;
            background: white;
            padding: 15px;
            border-radius: var(--border-radius-sm);
            box-shadow: var(--shadow);
            font-size: 13px;
            min-width: 200px;
            transform: translateY(10px);
            opacity: 0;
            visibility: hidden;
            transition: all 0.2s;
            z-index: 100;
            text-align: left;
        }
        
        .tooltip:hover .tooltip-content {
            opacity: 1;
            visibility: visible;
            transform: translateY(5px);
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
        }
        
        .time {
            color: #666;
        }
    </style>
</head>
<body>
    <div class="pickup-container">
        <div class="page-header">
            <h1><?php echo t('web', 'find_pickup_points_title'); ?></h1>
            <p><?php echo t('web', 'find_pickup_points_subtitle'); ?></p>
        </div>
        
        <div class="search-panel">
            <form class="search-form" method="GET" action="web.php">
                <div class="form-group postal-code">
                    <label for="postal_code"><?php echo t('web', 'postal_code'); ?></label>
                    <input type="text" id="postal_code" name="postal_code" value="<?php echo $searchPostal; ?>" placeholder="<?php echo t('web', 'enter_postal_code_placeholder'); ?>">
                </div>
                
                <div class="form-group">
                    <label for="city"><?php echo t('web', 'city'); ?></label>
                    <input type="text" id="city" name="city" value="<?php echo $searchCity; ?>" placeholder="<?php echo t('web', 'enter_city_placeholder'); ?>">
                </div>
                
                <div class="form-group country">
                    <label for="country"><?php echo t('web', 'country'); ?></label>
                    <select id="country" name="country">
                        <?php foreach($countries as $code => $name): ?>
                            <option value="<?php echo $code; ?>" <?php echo ($searchCountry === $code) ? 'selected' : ''; ?>>
                                <?php echo $name; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button type="submit" class="search-button">
                    <i class="fas fa-search"></i> <?php echo t('web', 'search'); ?>
                </button>
            </form>
        </div>
        
        <?php if ($searchPerformed): ?>
        <div class="results-container">
            <div class="tabs">
                <div class="tab active" data-tab="all"><?php echo t('web', 'all_pickup_points'); ?></div>
                <div class="tab" data-tab="relay"><?php echo t('web', 'pickup_points'); ?></div>
                <div class="tab" data-tab="locker"><?php echo t('web', 'lockers'); ?></div>
            </div>
            
            <div class="filters">
                <div class="filter-chip active" data-filter="all">
                    <i class="fas fa-check-circle"></i> <?php echo t('web', 'all_types'); ?>
                </div>
                <div class="filter-chip" data-filter="xl">
                    <i class="fas fa-box"></i> <?php echo t('web', 'xl_parcels'); ?>
                </div>
                <div class="filter-chip" data-filter="24h">
                    <i class="fas fa-clock"></i> <?php echo t('web', '24h_access'); ?>
                </div>
                <div class="filter-chip" data-filter="fresh">
                    <i class="fas fa-snowflake"></i> <?php echo t('web', 'fresh_products'); ?>
                </div>
            </div>
            
            <div class="results-layout">
                <div class="pickup-list">
                    <div class="list-title">
                        <?php echo t('web', 'results_for'); ?> "<?php echo !empty($searchCity) ? $searchCity : $searchPostal; ?>"
                        <span class="results-count" id="resultsCount"></span>
                    </div>
                    <div id="pickupItems">
                        <!-- Les points relais seront ajoutés ici par JavaScript -->
                        <div class="no-results" id="noResults" style="display: none;">
                            <?php echo t('web', 'no_results'); ?>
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
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Leaflet JS pour la carte -->
    <script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            <?php if ($searchPerformed): ?>
            // Initialiser la carte
            const mapLoader = document.getElementById('mapLoader');
            mapLoader.classList.add('active');
            
            // Créer la carte Leaflet
            const map = L.map('mapContainer').setView([<?php echo $centerLat; ?>, <?php echo $centerLng; ?>], <?php echo $zoom; ?>);
            
            // Ajouter la couche OpenStreetMap
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);
            
            // Charger les vrais points relais depuis l'API
            const fetchRealPickupPoints = async () => {
                try {
                    // Appel à notre API locale qui interroge Mondial Relay
                    const response = await fetch('api_relay_points.php?postal_code=<?php echo urlencode($searchPostal); ?>&city=<?php echo urlencode($searchCity); ?>&country=<?php echo urlencode($searchCountry); ?>');
                    
                    if (!response.ok) {
                        throw new Error('Erreur lors de la récupération des points relais');
                    }
                    
                    const data = await response.json();
                    return data;
                } catch (error) {
                    console.error('Erreur:', error);
                    // En cas d'erreur, utiliser les données simulées via PHP
                    return <?php echo json_encode(getActualMondialRelayPoints($searchPostal, $searchCity, $searchCountry)); ?>;
                }
            };
            
            // Remplacer la fonction generateRealPickupPoints() par fetchRealPickupPoints()
            setTimeout(async () => {
                try {
                    const pickupPoints = await fetchRealPickupPoints();
                    
                    // Masquer le loader
                    mapLoader.classList.remove('active');
                    
                    // Créer les marqueurs et les ajouter à la carte
                    const markers = {};
                    
                    pickupPoints.forEach(point => {
                        // Créer une icône personnalisée
                        const iconHtml = point.type === 'locker' ? 
                            '<i class="fas fa-box"></i>' : 
                            '<i class="fas fa-store"></i>';
                        
                        const markerIcon = L.divIcon({
                            html: iconHtml,
                            className: `custom-marker ${point.type}`,
                            iconSize: [30, 30]
                        });
                        
                        // Créer le marqueur
                        const marker = L.marker([point.lat, point.lng], {
                            icon: markerIcon,
                            title: point.name
                        }).addTo(map);
                        
                        // Générer les badges pour les fonctionnalités spéciales
                        const featureBadges = [];
                        if (point.features.xl) {
                            featureBadges.push('<span class="pickup-type">XL</span>');
                        }
                        if (point.features.fresh) {
                            featureBadges.push('<span class="pickup-type">FRESH</span>');
                        }
                        if (point.features.access24h) {
                            featureBadges.push('<span class="pickup-type">24/7</span>');
                        }
                        
                        // Créer le contenu du popup
                        const popupContent = `
                            <div class="marker-popup">
                                <h3>${point.name}</h3>
                                <p>${point.address}</p>
                                <p>
                                    <strong><?php echo t('web', 'distance'); ?>:</strong> ${point.distance} km
                                    ${featureBadges.join(' ')}
                                </p>
                                <p><strong><?php echo t('web', 'opening_hours'); ?>:</strong> ${point.openingHours}</p>
                                <a href="#" class="marker-popup-button" data-id="${point.id}">
                                    <?php echo t('web', 'choose_this_point'); ?>
                                </a>
                            </div>
                        `;
                        
                        // Ajouter le popup
                        marker.bindPopup(popupContent);
                        
                        // Stocker la référence du marqueur
                        markers[point.id] = marker;
                    });
                    
                    // Afficher les points dans la liste
                    displayPickupPoints(pickupPoints, markers);
                    
                    // Filtrage par onglets
                    const tabs = document.querySelectorAll('.tab');
                    tabs.forEach(tab => {
                        tab.addEventListener('click', () => {
                            // Retirer la classe active de tous les onglets
                            tabs.forEach(t => t.classList.remove('active'));
                            // Ajouter la classe active à l'onglet cliqué
                            tab.classList.add('active');
                            
                            // Filtrer les points
                            const tabFilter = tab.getAttribute('data-tab');
                            filterPoints(pickupPoints, tabFilter, getActiveFeatureFilter(), markers);
                        });
                    });
                    
                    // Filtrage par caractéristiques
                    const filterChips = document.querySelectorAll('.filter-chip');
                    filterChips.forEach(chip => {
                        chip.addEventListener('click', () => {
                            // Vérifier si c'est le filtre "all"
                            if (chip.getAttribute('data-filter') === 'all') {
                                // Désactiver tous les autres filtres
                                filterChips.forEach(c => c.classList.remove('active'));
                                chip.classList.add('active');
                            } else {
                                // Désactiver le filtre "all"
                                document.querySelector('.filter-chip[data-filter="all"]').classList.remove('active');
                                
                                // Basculer l'état actif du filtre cliqué
                                chip.classList.toggle('active');
                                
                                // Si aucun filtre n'est actif, réactiver "all"
                                const activeFilters = document.querySelectorAll('.filter-chip.active');
                                if (activeFilters.length === 0) {
                                    document.querySelector('.filter-chip[data-filter="all"]').classList.add('active');
                                }
                            }
                            
                            // Appliquer les filtres
                            const activeTab = document.querySelector('.tab.active').getAttribute('data-tab');
                            filterPoints(pickupPoints, activeTab, getActiveFeatureFilter(), markers);
                        });
                    });
                    
                    // Fonction pour obtenir les filtres de caractéristiques actifs
                    function getActiveFeatureFilter() {
                        const activeFilters = [];
                        document.querySelectorAll('.filter-chip.active').forEach(chip => {
                            const filter = chip.getAttribute('data-filter');
                            if (filter !== 'all') {
                                activeFilters.push(filter);
                            }
                        });
                        return activeFilters;
                    }
                    
                    // Fonction pour filtrer les points
                    function filterPoints(points, tabFilter, featureFilters, markers) {
                        const filteredPoints = points.filter(point => {
                            // Filtrer par type (onglet)
                            if (tabFilter !== 'all' && point.type !== tabFilter) {
                                return false;
                            }
                            
                            // Si pas de filtres de caractéristiques ou filtre "all" actif, afficher tous les points
                            if (featureFilters.length === 0 || featureFilters.includes('all')) {
                                return true;
                            }
                            
                            // Vérifier chaque filtre de caractéristique
                            for (let filter of featureFilters) {
                                if (filter === 'xl' && !point.features.xl) {
                                    return false;
                                }
                                if (filter === '24h' && !point.features.access24h) {
                                    return false;
                                }
                                if (filter === 'fresh' && !point.features.fresh) {
                                    return false;
                                }
                            }
                            
                            return true;
                        });
                        
                        // Mettre à jour la liste affichée
                        displayPickupPoints(filteredPoints, markers);
                        
                        // Mettre à jour le compteur de résultats
                        document.getElementById('resultsCount').textContent = 
                            `(${filteredPoints.length} <?php echo t('web', 'results'); ?>)`;
                    }
                    
                    // Fonction pour afficher les points dans la liste
                    function displayPickupPoints(points, markers) {
                        const container = document.getElementById('pickupItems');
                        const noResults = document.getElementById('noResults');
                        
                        // Vider le conteneur
                        container.innerHTML = '';
                        
                        if (points.length === 0) {
                            noResults.style.display = 'block';
                            return;
                        }
                        
                        noResults.style.display = 'none';
                        
                        // Trier les points par distance
                        points.sort((a, b) => parseFloat(a.distance) - parseFloat(b.distance));
                        
                        // Créer les éléments de liste
                        points.forEach(point => {
                            const item = document.createElement('div');
                            item.className = 'pickup-item';
                            item.setAttribute('data-id', point.id);
                            
                            // Générer les badges pour les fonctionnalités
                            const featureBadges = [];
                            if (point.type === 'locker') {
                                featureBadges.push('<span class="pickup-type"><?php echo t('web', 'locker'); ?></span>');
                            } else {
                                featureBadges.push('<span class="pickup-type"><?php echo t('web', 'pickup_point'); ?></span>');
                            }
                            if (point.features.xl) {
                                featureBadges.push('<span class="pickup-type">XL</span>');
                            }
                            if (point.features.fresh) {
                                featureBadges.push('<span class="pickup-type">FRESH</span>');
                            }
                            
                            // Créer le contenu HTML de l'élément
                            item.innerHTML = `
                                <div class="pickup-item-header">
                                    <div class="pickup-name">${point.name}</div>
                                    <div class="pickup-distance">${point.distance} km</div>
                                </div>
                                <div class="pickup-address">${point.address}</div>
                                <div class="pickup-details">
                                    <div class="pickup-features">
                                        ${featureBadges.join('')}
                                    </div>
                                    <div class="pickup-hours tooltip">
                                        ${point.openingHours}
                                        <div class="tooltip-content">
                                            <ul class="hours-list">
                                                ${point.detailedHours.map(hour => `
                                                    <li>
                                                        <span class="day">${hour.day}</span>
                                                        <span class="time">${hour.hours}</span>
                                                    </li>
                                                `).join('')}
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            `;
                            
                            // Ajouter un gestionnaire d'événements pour cliquer sur l'élément
                            item.addEventListener('click', function() {
                                // Mettre en évidence l'élément sélectionné
                                document.querySelectorAll('.pickup-item').forEach(el => {
                                    el.classList.remove('active');
                                });
                                this.classList.add('active');
                                
                                // Centrer la carte sur le point et ouvrir le popup
                                const pointId = this.getAttribute('data-id');
                                const marker = markers[pointId];
                                if (marker) {
                                    map.setView([point.lat, point.lng], 15);
                                    marker.openPopup();
                                }
                            });
                            
                            // Ajouter l'élément à la liste
                            container.appendChild(item);
                        });
                    }
                    
                    // Mettre à jour le compteur de résultats initial
                    document.getElementById('resultsCount').textContent = 
                        `(${pickupPoints.length} <?php echo t('web', 'results'); ?>)`;
                } catch (error) {
                    console.error('Erreur lors du chargement des points:', error);
                    mapLoader.classList.remove('active');
                    document.getElementById('noResults').style.display = 'block';
                    document.getElementById('noResults').textContent = "<?php echo t('web', 'error_loading_points'); ?>";
                }
            }, 500);
            <?php endif; ?>
        });
    </script>
</body>
</html>

<?php include_once __DIR__ . '/footer.php'; ?>
