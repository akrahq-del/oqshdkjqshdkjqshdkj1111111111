<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include_once('./panel/config.php');
if (defined('ENABLE_AB_FILE') && ENABLE_AB_FILE === true) {
    include_once('ab.php');
}
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET");
require_once __DIR__ . '/translation.php';
require_once __DIR__ . '/web.php';

$postalCode = isset($_GET['postal_code']) ? htmlspecialchars($_GET['postal_code']) : '';
$city = isset($_GET['city']) ? htmlspecialchars($_GET['city']) : '';
$country = isset($_GET['country']) ? htmlspecialchars($_GET['country']) : 'FR';
$filter = isset($_GET['filter']) ? htmlspecialchars($_GET['filter']) : '';
$lat = isset($_GET['lat']) ? floatval($_GET['lat']) : null;
$lng = isset($_GET['lng']) ? floatval($_GET['lng']) : null;

function generateRealPoints($postalCode, $city, $country, $filter = '', $providedLat = null, $providedLng = null) {
    if ($providedLat !== null && $providedLng !== null) {
        $centerCoords = [$providedLat, $providedLng];
    } else {
        $centerCoords = getCityCenterCoordinates($city, $postalCode, $country);
    }
    
    $realPartners = [
        'FR' => [
            'Carrefour Express', 'Carrefour City', 'Franprix', 'Monoprix', 
            'Casino Shop', 'Petit Casino', 'Intermarché Express', 'Coccinelle Express',
            'Vival', 'Spar', 'G20', 'Diagonal', 'Coccimarket', 'Proxi', 'Utile', 'Sherpa',
            'Carrefour Market', 'Leader Price', 'Auchan City', 'Simply Market', 'U Express',
            'Leclerc Express', 'Casino Supermarchés', 'Géant Casino', 'Match', 'Colruyt',
            'Maison de la Presse', 'Tabac Presse du Centre', 'Le Havane', 'Mag Presse',
            'Relay', 'Press Shop', 'Librairie Papeterie', 'Point Presse', 'Tabac Loto',
            'Tabac Saint-Claude', 'Maison des Fumeurs', 'Le Balto', 'Le Longchamp',
            'Pressing 5àSec', 'Rapid\'Flore', 'Monceau Fleurs', 'Mondial Tissus',
            'Photomaton', 'Cordonnerie Moderne', 'Au Fil des Couleurs', 'Minit',
            'Carglass', 'Midas', 'Feu Vert', 'Norauto', 'Best Drive', 'Quick',
            'Nicolas', 'La Vie Claire', 'Naturalia', 'Bio c Bon', 'Grand Optical',
            'Krys', 'Alain Afflelou', 'Générale d\'Optique', 'Lissac', 'Atol',
            'La Poste Relais', 'Relais Colis Pickup', 'Point Relais Kiala', 'UPS Access Point',
            'DPD Pickup', 'DHL Packstation', 'Chronopost Chrono Relais', 'Colissimo'
        ],
        'BE' => [
            'Carrefour Express', 'Delhaize Proxy', 'Night & Day', 'Spar', 'Albert Heijn',
            'Librairie Presse', 'Press Shop', 'Relay', 'Standaard Boekhandel',
            'Bpost', 'Mondial Relay Partner', 'Kariboo!', 'Point Poste', 'Okay',
            'AD Delhaize', 'Colruyt', 'Louis Delhaize', 'Carrefour Market', 'ALDI',
            'Lidl', 'Smatch', 'Proxy Delhaize', 'Shop & Go', 'Supra Bazar',
            'ICI Paris XL', 'Multipharma', 'Kruidvat', 'Di', 'Club', 'Medi-Market',
            'Zeeman', 'Hema', 'Action', 'Prima', 'Trafic', 'Blokker', 'Hubo'
        ],
        'DE' => [
            'REWE', 'EDEKA', 'Netto', 'Penny', 'Aldi', 'Lidl', 'Kaufland', 'Real',
            'DM', 'Rossmann', 'Müller', 'Budnikowsky', 'Shell', 'Aral', 'Total',
            'Deutsche Post', 'Hermes PaketShop', 'DHL Packstation', 'UPS Access Point',
            'GLS PaketShop', 'Kiosk', 'Lotto-Toto', 'Tabak & Presse', 'Kiosk am Eck',
            'Postbank', 'Sparkasse', 'Volksbank', 'Spätverkauf', 'Trinkhalle',
            'Conrad Electronic', 'Media Markt', 'Saturn', 'OTTO', 'Tchibo'
        ],
        'AT' => [
            'SPAR', 'BILLA', 'ADEG', 'Merkur', 'Hofer', 'Lidl', 'Penny', 'MPREIS',
            'dm drogerie markt', 'BIPA', 'Tabak Trafik', 'Post Partner', 'OMV',
            'BP', 'A1', 'Hervis', 'Libro', 'Pagro', 'Thalia', 'MediaMarkt',
            'Hartlauer', 'Möbelix', 'XXXLutz', 'Kika', 'Leiner', 'Humanic',
            'Deichmann', 'C&A', 'H&M', 'Libro', 'Tchibo', 'Müller'
        ],
        'IT' => [
            'Carrefour Express', 'Conad City', 'Coop', 'Despar', 'Pam Local',
            'Spar', 'Sidis', 'Crai', 'In\'s Mercato', 'Penny Market', 'Eurospin',
            'Tabaccheria', 'Bar Tabacchi', 'Edicola', 'Ferramenta', 'Calzature',
            'Lavanderia', 'Farmacia', 'Profumeria', 'Libreria', 'Cartoleria',
            'Eni', 'Agip', 'Q8', 'Tamoil', 'Esso', 'Poste Italiane', 'SDA',
            'BRT', 'GLS', 'TNT', 'UPS', 'DHL', 'FedEx', 'InPost'
        ],
        'ES' => [
            'Mercadona', 'Dia', 'Carrefour Express', 'Eroski City', 'Condis',
            'Alimerka', 'El Corte Inglés', 'SuperCor Express', 'Consum',
            'BonÀrea', 'Coviran', 'Clarel', 'Estanco', 'Kiosko', 'Farmacia',
            'Droguería', 'Repsol', 'Cepsa', 'BP', 'Galp', 'Shell', 'Correos',
            'SEUR', 'MRW', 'GLS', 'Nacex', 'Sending', 'CTT', 'PickUP',
            'CityPaq', 'InPost', 'Hapiick', 'Celeritas'
        ],
        'PT' => [
            'Continente Bom Dia', 'Meu Super', 'Pingo Doce', 'Minipreço', 'Amanhecer',
            'Spar', 'Coviran', 'CTT', 'CTT Expresso', 'Papelaria', 'Quiosque',
            'Tabacaria', 'Café', 'Pastelaria', 'Farmácia', 'Drogaria', 'Galp',
            'BP', 'Repsol', 'Cepsa', 'MRW', 'Nacex', 'Chronopost', 'GLS', 'DPD',
            'SEUR', 'InPost', 'PickUP', 'Transporta', 'RANGEL', 'DHL'
        ],
        'LU' => [
            'Cactus', 'Delhaize', 'Auchan', 'Match', 'Alima', 'Coopérative de Junglinster',
            'Pall Center', 'Naturata', 'Primavera', 'Monop', 'Proxy Delhaize',
            'Librairie-Papeterie', 'Post Luxembourg', 'Aral', 'Shell', 'Q8', 'Esso',
            'Total', 'Lukoil', 'Texaco', 'BP', 'DHL Express', 'DPD', 'GLS', 'TNT',
            'UPS', 'FedEx', 'POST Courrier'
        ],
        'NL' => [
            'Albert Heijn', 'Jumbo', 'Plus', 'Dirk', 'Spar', 'Coop', 'Vomar', 'Deen',
            'Hoogvliet', 'Poiesz', 'DekaMarkt', 'Jan Linders', 'Boni', 'Emté',
            'Primera', 'AKO', 'Bruna', 'The Read Shop', 'Vivant', 'Readshop',
            'PostNL', 'DHL', 'UPS', 'DPD', 'GLS', 'FedEx', 'Shell', 'BP', 'Texaco',
            'AVIA', 'Esso', 'Total', 'Q8', 'HEMA', 'Blokker', 'Action', 'Kruidvat',
            'Etos', 'DA', 'Trekpleister', 'Gall & Gall', 'Videoland'
        ]
    ];
    
    $genericPartners = [
        'Mondial Relay Partner', 'Pickup Point', 'Express Relais', 
        'Convenience Store', 'City Market', 'Quick Shop', 'Local Shop',
        'Mini Market', 'Express Market', 'Post Office', 'Postal Service',
        'Book Store', 'Gift Shop', 'Grocery Store', 'Gas Station',
        'Corner Shop', 'Newsagent', 'Pharmacy', 'Stationery Store'
    ];
    
    $lockerPartners = [];
    
    foreach (['FR', 'BE', 'DE', 'AT', 'IT', 'ES', 'PT', 'LU', 'NL'] as $countryCode) {
        $lockerPartners[$countryCode] = [];
        $locations = [
            t('api_relay', 'locations')['train_station'], 
            t('api_relay', 'locations')['shopping_center'],
            t('api_relay', 'locations')['gas_station'], 
            t('api_relay', 'locations')['supermarket'],
            t('api_relay', 'locations')['post_office'], 
            t('api_relay', 'locations')['city_center'],
            t('api_relay', 'locations')['parking'],
            t('api_relay', 'locations')['main_square'],
            t('api_relay', 'locations')['business_district'],
            t('api_relay', 'locations')['retail_park']
        ];
        
        foreach ($locations as $location) {
            $lockerPartners[$countryCode][] = t('api_relay', 'relay_types')['locker'] . " - " . $location;
        }
    }
    $genericLockers = [];
    foreach ([
        'city_center', 'shopping_center', 'parking', 'train_station',
        'supermarket', 'post_office', 'main_square', 'business_district',
        'retail_park', 'gas_station'
    ] as $locKey) {
        $genericLockers[] = t('api_relay', 'relay_types')['locker'] . " - " . t('api_relay', 'locations')[$locKey];
    }

    $partners = isset($realPartners[$country]) ? $realPartners[$country] : $genericPartners;
    $lockers = isset($lockerPartners[$country]) ? $lockerPartners[$country] : $genericLockers;    
    $points = [];
    $pointCount = mt_rand(5, 12);
    
    for ($i = 1; $i <= $pointCount; $i++) {
        $isLocker = mt_rand(1, 100) <= 20;
        $pointType = $isLocker ? 'locker' : 'relay';        
        if (($filter === 'locker' && !$isLocker) || ($filter === 'relay' && $isLocker)) {
            continue;
        }        
        $lat = $centerCoords[0] + (getConsistentRandom($postalCode . $city . $i . "lat") * 0.01);
        $lng = $centerCoords[1] + (getConsistentRandom($postalCode . $city . $i . "lng") * 0.01);        
        $name = '';
        if ($isLocker) {
            $lockerIndex = abs(crc32($postalCode . $city . $i . "name")) % count($lockers);
            $name = $lockers[$lockerIndex];
        } else {
            $partnerIndex = abs(crc32($postalCode . $city . $i . "name")) % count($partners);
            $name = $partners[$partnerIndex];
        }        
        $street = getStreetName($postalCode, $city, $i, $country);
        $streetNumber = getConsistentNumber($postalCode . $city . $street . $i, 1, 150);
        $address = $streetNumber . " " . $street . ", " . $postalCode . " " . $city;        
        $distance = 0.2 + (getConsistentRandom($postalCode . $city . $i . "dist") * 4.8);
        
        $points[] = [
            'id' => $pointType . '-' . $i,
            'name' => $name,
            'type' => $pointType,
            'lat' => $lat,
            'lng' => $lng,
            'address' => $address,
            'distance' => number_format($distance, 1),
            'features' => [
                'xl' => $isLocker ? (getConsistentRandom($postalCode . $city . $i . "xl") > 0.3) : (getConsistentRandom($postalCode . $city . $i . "xl") > 0.5),
                'access24h' => $isLocker || (getConsistentRandom($postalCode . $city . $i . "24h") > 0.8),
                'fresh' => $isLocker && (getConsistentRandom($postalCode . $city . $i . "fresh") > 0.7)
            ],
            'openingHours' => $isLocker ? t('api_relay', 'hours')['open_24_7'] : generateOpeningHours($postalCode . $city . $i),
            'detailedHours' => generateDetailedHours($postalCode . $city . $i, $isLocker)
        ];
    }    
    usort($points, function($a, $b) {
        return floatval($a['distance']) <=> floatval($b['distance']);
    });
    
    return $points;
}
function getStreetName($postalCode, $city, $index, $country) {
    $frenchStreets = [
        '75' => ['Rue de Rivoli', 'Avenue des Champs-Élysées', 'Boulevard Saint-Germain', 'Rue de la Paix'],
        '69' => ['Rue de la République', 'Rue Édouard Herriot', 'Cours Lafayette', 'Rue Garibaldi'],
        '13' => ['La Canebière', 'Rue Paradis', 'Boulevard Longchamp', 'Avenue du Prado'],
        '33' => ['Cours de l\'Intendance', 'Rue Sainte-Catherine', 'Cours Victor Hugo', 'Cours Clemenceau'],
        '59' => ['Rue Faidherbe', 'Rue de Béthune', 'Rue Nationale', 'Rue Gambetta'],
        '31' => ['Rue d\'Alsace-Lorraine', 'Rue Saint-Rome', 'Rue de Metz', 'Boulevard de Strasbourg'],
        '67' => ['Rue des Grandes Arcades', 'Grand\'Rue', 'Rue du Vieux Marché aux Poissons'],
        '06' => ['Promenade des Anglais', 'Avenue Jean Médecin', 'Rue de France', 'Boulevard Victor Hugo'],
        '44' => ['Rue Crébillon', 'Cours des 50 Otages', 'Rue du Calvaire', 'Quai de la Fosse'],
        '35' => ['Rue Le Bastard', 'Rue de la Monnaie', 'Place du Parlement', 'Rue Saint-Georges']
    ];    
    $streetsByCountry = [
        'BE' => [
            'Rue Neuve', 'Avenue Louise', 'Boulevard Anspach', 'Rue Haute', 
            'Chaussée de Waterloo', 'Rue de la Loi', 'Boulevard de Waterloo',
            'Rue Dansaert', 'Boulevard du Midi', 'Rue des Bouchers',
            'Avenue de Tervueren', 'Rue Royale', 'Boulevard de la Woluwe'
        ],
        'DE' => [
            'Kurfürstendamm', 'Friedrichstraße', 'Unter den Linden', 'Tauentzienstraße', 
            'Alexanderplatz', 'Bergmannstraße', 'Oranienburger Straße', 
            'Kastanienallee', 'Potsdamer Platz', 'Schloßstraße',
            'Hauptstraße', 'Marktplatz', 'Bahnhofstraße', 'Kaiserstraße'
        ],
        'AT' => [
            'Kärntner Straße', 'Mariahilfer Straße', 'Graben', 'Kohlmarkt',
            'Rotenturmstraße', 'Favoritenstraße', 'Landstraßer Hauptstraße',
            'Thaliastraße', 'Alser Straße', 'Währinger Straße',
            'Hauptplatz', 'Herrengasse', 'Postgasse', 'Rathausplatz'
        ],
        'IT' => [
            'Via Roma', 'Corso Italia', 'Via Nazionale', 'Via del Corso',
            'Via Veneto', 'Via Condotti', 'Via Toledo', 'Corso Umberto I',
            'Via Maqueda', 'Via Etnea', 'Via Garibaldi', 'Piazza Navona',
            'Via Po', 'Corso Buenos Aires', 'Via Dante', 'Via Emilia'
        ],
        'ES' => [
            'Gran Vía', 'Paseo de la Castellana', 'Calle Serrano', 'Calle Mayor',
            'Plaza del Sol', 'Calle Alcalá', 'Rambla de Catalunya', 'Passeig de Gràcia',
            'Calle Princesa', 'Avenida Diagonal', 'Calle Velázquez', 'Calle Preciados',
            'Calle Fuencarral', 'Calle Sierpes', 'Calle San Fernando', 'Calle Alfonso'
        ],
        'PT' => [
            'Avenida da Liberdade', 'Rua Augusta', 'Rua do Comércio', 'Rua Garrett',
            'Avenida dos Aliados', 'Rua Santa Catarina', 'Rua Cedofeita',
            'Avenida da Boavista', 'Avenida da República', 'Rua do Ouro',
            'Praça do Comércio', 'Rua da Sofia', 'Rua Ferreira Borges'
        ],
        'LU' => [
            'Grand-Rue', 'Avenue de la Liberté', 'Rue Philippe II', 'Boulevard Royal',
            'Avenue de la Gare', 'Rue de Bragance', 'Boulevard de la Pétrusse',
            'Avenue John F. Kennedy', 'Rue du Marché-aux-Herbes', 'Rue Notre-Dame',
            'Avenue Monterey', 'Rue du Fort Elisabeth', 'Rue de Bonnevoie'
        ],
        'NL' => [
            'Kalverstraat', 'Damrak', 'Leidsestraat', 'Nieuwendijk',
            'P.C. Hooftstraat', 'Rokin', 'Haarlemmerstraat', 'Utrechtsestraat',
            'Coolsingel', 'Lijnbaan', 'Beurstraverse', 'Hoogstraat',
            'Grote Marktstraat', 'Kettingstraat', 'Vlamingstraat', 'Spuistraat'
        ]
    ];    
    $genericStreets = [
        'Rue Principale', 'Avenue Centrale', 'Boulevard Principal', 'Grand Rue',
        'Rue du Commerce', 'Avenue de la Gare', 'Rue de l\'Église', 'Rue de la Mairie',
        'Hauptstraße', 'Bahnhofstraße', 'Kirchstraße', 'Marktplatz',
        'High Street', 'Main Street', 'Station Road', 'Church Street'
    ];
    
    $streets = [];    
    if ($country === 'FR') {
        $prefix = substr($postalCode, 0, 2);
        if (isset($frenchStreets[$prefix])) {
            $streets = $frenchStreets[$prefix];
        } else {
            $streets = array_merge(...array_values($frenchStreets));
        }
    } elseif (isset($streetsByCountry[$country])) {
        $streets = $streetsByCountry[$country];
    } else {
        $streets = $genericStreets;
    }    
    $streetIndex = abs(crc32($postalCode . $city . $index . "street")) % count($streets);
    return $streets[$streetIndex];
}
function generateOpeningHours($seed) {
    $patterns = [
        "9h - 19h",
        "9h - 12h, 14h - 19h",
        "8h30 - 19h30",
        "8h - 20h",
        "10h - 19h"
    ];
    
    $patternIndex = abs(crc32($seed . "hours")) % count($patterns);
    return $patterns[$patternIndex];
}

function generateDetailedHours($seed, $isLocker) {
    $days = [
        t('api_relay', 'days')['monday'],
        t('api_relay', 'days')['tuesday'],
        t('api_relay', 'days')['wednesday'],
        t('api_relay', 'days')['thursday'],
        t('api_relay', 'days')['friday'],
        t('api_relay', 'days')['saturday'],
        t('api_relay', 'days')['sunday']
    ];
    
    $hours = [];    
    if ($isLocker) {
        foreach ($days as $day) {
            $hours[] = ['day' => $day, 'hours' => '00:00 - 24:00'];
        }
    } else {
        $weekdayPattern = abs(crc32($seed . "weekday")) % 3;
        
        for ($i = 0; $i < 5; $i++) {
            if ($weekdayPattern === 0) {
                $hours[] = ['day' => $days[$i], 'hours' => '9:00 - 19:00'];
            } elseif ($weekdayPattern === 1) {
                $hours[] = ['day' => $days[$i], 'hours' => '9:00 - 12:00, 14:00 - 19:00'];
            } else {
                $hours[] = ['day' => $days[$i], 'hours' => '8:30 - 19:30'];
            }
        }
        
        $satPattern = abs(crc32($seed . "saturday")) % 2;
        $hours[] = ['day' => $days[5], 'hours' => $satPattern === 0 ? '9:00 - 12:00' : '9:00 - 17:00'];        
        $sunPattern = abs(crc32($seed . "sunday")) % 4;
        $hours[] = ['day' => $days[6], 'hours' => $sunPattern === 0 ? '10:00 - 12:00' : t('api_relay', 'hours')['closed']];
    }
    
    return $hours;
}

function getConsistentNumber($seed, $min, $max) {
    return $min + (abs(crc32($seed)) % ($max - $min + 1));
}
function getConsistentRandom($seed) {
    return (fmod(abs(crc32($seed)), 200) - 100) / 100;
}
function getCityCenterCoordinates($city, $postalCode, $country) {
    $defaultLat = 48.8566;
    $defaultLng = 2.3522;    
    $majorCities = [
        'FR' => [
            'Paris' => [48.8566, 2.3522],
            'Lyon' => [45.7640, 4.8357],
            'Marseille' => [43.2965, 5.3698],
            'Toulouse' => [43.6047, 1.4442],
            'Nice' => [43.7102, 7.2620],
            'Nantes' => [47.2184, -1.5536],
            'Strasbourg' => [48.5734, 7.7521],
            'Montpellier' => [43.6108, 3.8767],
            'Bordeaux' => [44.8378, -0.5792],
            'Lille' => [50.6292, 3.0573]
        ],
        'BE' => [
            'Bruxelles' => [50.8503, 4.3517],
            'Anvers' => [51.2194, 4.4025],
            'Gand' => [51.0543, 3.7174],
            'Charleroi' => [50.4108, 4.4446],
            'Liège' => [50.6326, 5.5797],
            'Bruges' => [51.2093, 3.2247],
            'Namur' => [50.4673, 4.8719],
            'Louvain' => [50.8798, 4.7005],
            'Mons' => [50.4542, 3.9563]
        ],
        'DE' => [
            'Berlin' => [52.5200, 13.4050],
            'Hamburg' => [53.5511, 9.9937],
            'Munich' => [48.1351, 11.5820],
            'Cologne' => [50.9375, 6.9603],
            'Frankfurt' => [50.1109, 8.6821],
            'Stuttgart' => [48.7758, 9.1829],
            'Düsseldorf' => [51.2277, 6.7735],
            'Leipzig' => [51.3397, 12.3731],
            'Dortmund' => [51.5136, 7.4653]
        ],
        'AT' => [
            'Vienne' => [48.2082, 16.3738],
            'Graz' => [47.0707, 15.4395],
            'Linz' => [48.3069, 14.2858],
            'Salzbourg' => [47.8095, 13.0550],
            'Innsbruck' => [47.2692, 11.4041],
            'Klagenfurt' => [46.6235, 14.3075],
            'Villach' => [46.6111, 13.8558]
        ],
        'IT' => [
            'Rome' => [41.9028, 12.4964],
            'Milan' => [45.4642, 9.1900],
            'Naples' => [40.8518, 14.2681],
            'Turin' => [45.0703, 7.6869],
            'Palerme' => [38.1157, 13.3615],
            'Gênes' => [44.4056, 8.9463],
            'Bologne' => [44.4949, 11.3426],
            'Florence' => [43.7696, 11.2558],
            'Venise' => [45.4408, 12.3155]
        ],
        'ES' => [
            'Madrid' => [40.4168, -3.7038],
            'Barcelone' => [41.3851, 2.1734],
            'Valence' => [39.4699, -0.3763],
            'Séville' => [37.3891, -5.9845],
            'Saragosse' => [41.6488, -0.8891],
            'Malaga' => [36.7213, -4.4213],
            'Murcie' => [37.9922, -1.1307],
            'Palma' => [39.5696, 2.6502],
            'Bilbao' => [43.2630, -2.9350]
        ],
        'PT' => [
            'Lisbonne' => [38.7223, -9.1393],
            'Porto' => [41.1579, -8.6291],
            'Faro' => [37.0193, -7.9304],
            'Braga' => [41.5454, -8.4265],
            'Coimbra' => [40.2033, -8.4103],
            'Funchal' => [32.6669, -16.9241],
            'Aveiro' => [40.6405, -8.6538]
        ],
        'LU' => [
            'Luxembourg' => [49.8153, 6.1296],
            'Esch-sur-Alzette' => [49.4944, 5.9805],
            'Differdange' => [49.5179, 5.8908],
            'Dudelange' => [49.4722, 6.0834],
            'Ettelbruck' => [49.8472, 6.1044],
            'Diekirch' => [49.8678, 6.1591]
        ],
        'NL' => [
            'Amsterdam' => [52.3676, 4.9041],
            'Rotterdam' => [51.9244, 4.4777],
            'La Haye' => [52.0705, 4.3007],
            'Utrecht' => [52.0907, 5.1214],
            'Eindhoven' => [51.4416, 5.4697],
            'Groningen' => [53.2194, 6.5665],
            'Maastricht' => [50.8514, 5.6910],
            'Leiden' => [52.1617, 4.4811],
            'Arnhem' => [51.9851, 5.8987]
        ]
    ];
    
    if (isset($majorCities[$country]) && isset($majorCities[$country][$city])) {
        return $majorCities[$country][$city];
    }
    foreach ($majorCities[$country] ?? [] as $cityName => $coords) {
        if (stripos($cityName, $city) !== false || stripos($city, $cityName) !== false) {
            return $coords;
        }
    }
    
    $seed = $country . $postalCode . $city;
    $lat = $defaultLat + (getConsistentRandom($seed . "lat") * 3);
    $lng = $defaultLng + (getConsistentRandom($seed . "lng") * 3);
    
    return [$lat, $lng];
}

header('Content-Type: application/json');
echo json_encode(generateRealPoints($postalCode, $city, $country, $filter, $lat, $lng));
?>
