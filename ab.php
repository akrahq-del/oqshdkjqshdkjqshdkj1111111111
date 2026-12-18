<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (file_exists(__DIR__ . '/panel/config.php')) {
    require_once __DIR__ . '/panel/config.php';
} else {
    die("Fichier de configuration non trouvé");
}

if (!defined('ENABLE_AB_FILE') || ENABLE_AB_FILE === false) {
    exit;
}

$isp_json_file = __DIR__ . '/isp/isp.json';
$ban_json_file = __DIR__ . '/isp/ban.json';
$bl_json_file = __DIR__ . '/isp/bl.json';
$allowed_json_file = __DIR__ . '/isp/allowed.json';
$debug_log_file = __DIR__ . '/isp/debug_log.txt';
$crawler = '/007ac9|192.comAgent|360Spider|4seohuntbot|80legs|a6-indexer|Aboundex|AbusiveBot|accelobot|acoonbot|AddThis|ADmantX|AdsBot|adscanner|adbeat|adblade|adeptivemedia|adressendeutschland|adrelevance|adroll|adstxt|adunitsolutions|adversarial-ml|adwatch|adxbid|aggregator:|ahrefsbot|aihitbot|aiohttp|airmailbot|akamai-sitesnapshot|akamai|akamai.netstoragebot|akamaiorigin|alibaba|alisamobile|alligator|almaden|amagit|amznkassocbot|analyzer|android|anonymous|anonymous-bot|answerbot|antabot|antispam|antibot|anysite|AOL|apache-httpclient|AportWorm|appengine-google|arabot|arachmo|archive.org_bot|archive.orgbot|arquivo-web-crawler|asafaweb|aserv|asianbot|Ask Jeeves|aspseek|astickymess|asterias|atnbot|attentio|attrapub|attribution|autoemailspider|TelegramBot|autowebdir|avsearch|axelspringer|axiomtelecom|BackDoorBot|backlink-checker|backlinkcrawler|backstreet|backweb|bad-ass|Bad-Neighborhood|Baidu|BaiDuSpider|Bandit|bangbangbot|Barkrowler|batchftp|baypup|bdfetch|beamusupscotty|beautybot|Bebopbot|BecomeBot|bedwig|BeebwareDirectory|beetlebot|bender|betaBot|bigbrother|Bigfoot|BigWebDirectory|bingbot|BingPreview|binlar|biocrawler|Bionic|bitlybot|bitvoxybot|bizbot|blackwidow|BLM-Crawler|Blogdigger|bloglines|blogpulse|blogsearch|blogshares|blogslive|blowfish|bluefish|blitzbot|bnf.fr_bot|boitho|boochbot|bookmark-manager|boris|Boston-Project|boutell[-_]bot|boxseabot|BPImageWalker|BpSpider|Brandprotect|Brandprotectbot|brokore|BSDSeekBot|browsershots|btbot|btdigg|builtbottough|bullseye|bumblebee|bunnybot|buscador|Butterfly|buzzbot|byindia|byindia.com|c-sensor|c4-bot|cachedview|calyxinstitute|Camcrawler|CamelStampede|cancerbot|Canon|Canon-WebRecord|captain|careerbot|careerseeker|carleson|casperbot|caster|catexplorador|catfood|ccbot|CCGCrawl|cd-preload|centurybot|cerberian|ceron.jp_bot|cert figleafbot|cfbot|cg-eye|cha0s\/\/net|changedetection|changesbot|Charlotte|Checkbot|checkprivacy|CherryPicker|chinaclaw|cipinetbot|citeseerxbot|abacho|accona|AddThis|AdsBot|ahoy|AhrefsBot|AISearchBot|alexa|altavista|anthill|appie|applebot|arale|araneo|AraybOt|ariadne|arks|aspseek|ATN_Worldwide|Atomz|baiduspider|baidu|bbot|bingbot|bing|Bjaaland|BlackWidow|BotLink|bot|boxseabot|bspider|calif|CCBot|ChinaClaw|christcrawler|CMC\/0\.01|combine|confuzzledbot|contaxe|CoolBot|cosmos|crawler|crawlpaper|crawl|curl|cusco|cyberspyder|cydralspider|dataprovider|digger|DIIbot|DotBot|downloadexpress|DragonBot|DuckDuckBot|dwcp|EasouSpider|ebiness|ecollector|elfinbot|esculapio|ESI|esther|eStyle|Ezooms|facebookexternalhit|facebook|facebot|fastcrawler|FatBot|FDSE|FELIX IDE|fetch|fido|find|Firefly|fouineur|Freecrawl|froogle|gammaSpider|gazz|gcreep|geona|Getterrobo-Plus|get|girafabot|golem|googlebot|\-google|grabber|GrabNet|griffon|Gromit|gulliver|gulper|hambot|havIndex|hotwired|htdig|HTTrack|ia_archiver|iajabot|IDBot|Informant|InfoSeek|InfoSpiders|INGRID\/0\.1|inktomi|inspectorwww|Internet Cruiser Robot|irobot|Iron33|JBot|jcrawler|Jeeves|jobo|KDD\-Explorer|KIT\-Fireball|ko_yappo_robot|label\-grabber|larbin|legs|libwww-perl|linkedin|Linkidator|linkwalker|Lockon|logo_gif_crawler|Lycos|m2e|majesticsEO|marvin|mattie|mediafox|mediapartners|MerzScope|MindCrawler|MJ12bot|mod_pagespeed|moget|Motor|msnbot|muncher|muninn|MuscatFerret|MwdSearch|NationalDirectory|naverbot|NEC\-MeshExplorer|NetcraftSurveyAgent|NetScoop|NetSeer|newscan\-online|nil|none|Nutch|ObjectsSearch|Occam|openstat.ru\/Bot|packrat|pageboy|ParaSite|patric|pegasus|perlcrawler|phpdig|piltdownman|Pimptrain|pingdom|pinterest|pjspider|PlumtreeWebAccessor|PortalBSpider|psbot|rambler|Raven|RHCS|RixBot|roadrunner|Robbie|robi|RoboCrawl|robofox|Scooter|Scrubby|Search\-AU|searchprocess|search|SemrushBot|Senrigan|seznambot|Shagseeker|sharp\-info\-agent|sift|SimBot|Site Valet|SiteSucker|skymob|SLCrawler\/2\.0|slurp|snooper|solbot|speedy|spider_monkey|SpiderBot\/1\.0|spiderline|spider|suke|tach_bw|TechBOT|TechnoratiSnoop|templeton|teoma|titin|topiclink|twitterbot|twitter|UdmSearch|Ukonline|UnwindFetchor|URL_Spider_SQL|urlck|urlresolver|Valkyrie libwww\-perl|verticrawl|Victoria|void\-bot|Voyager|VWbot_K|wapspider|WebBandit\/1\.0|webcatcher|WebCopier|WebFindBot|WebLeacher|WebMechanic|WebMoose|webquest|webreaper|webspider|webs|WebWalker|WebZip|wget|whowhere|winona|wlm|WOLP|woriobot|WWWC|XGET|xing|yahoo|YandexBot|YandexMobileBot|yandex|yeti|cizilla.com|clariabot|clshttp|clushbot|cmsworldmap|coccoc|collapsar|collector|comodo|conceptbot|conducivebot|convera|CoolBot|coolcheck|Copernic|copyscape|copyright-bot|cosmos|Covario-IDS|crawl|CrawlDaddy|crawltrack|cronjob|crossrefbot|crowdflower|Crowsnest|cse.google|cuill|curiousgeorge|curl|currybot|custo|cyberalert|cyberdog|CyberPatrol|cyveillance|d1garabicengine|DA|dailymotion|danishbot|darenet|dasblog|datafountains|DataparkSearch|dataprovider|Daum|davebot|daypopbot|dbot|dc-sakura|dCSbot|deepindex|deepnet|deeptrawl|dejan|deliciousbot|dell\s+sputnik|demandbase-bot|deploybot|dergru|detector|devon|deweb|dgd+bot|diablo|diamond|diamondbot|diavol|digg|diibot|dipsie|disco|discobot|discoverybot|dispatch|dlvr.it|dmoz|DNS|DNS-Digger|DNS-Explorer|dnslookup|docomo|dodgebot|dofus|domaincrawler|domainsbot|domainsproject|domaintools|dotbot|dotnetdotcom|dotspotsbot|download|dragonbot|drupal|dsweb|dtsearch|dualsearch|dumbot|dwaar|dxseeker|e-societyrobot|EARTHCOM|earthquake|EasyDL|EBrowse|ec2linkfinder|eCairn-Grabber|eCatch|eChooseBot|ecxi|EddieBot|EduGovSearch|egothor|eidetica.com|eidetiq|EirGrabber|eladok|electricmonk|elefante|EMail-Extraktor|EmailCollector|emailprospector|emailsiphon|EmailWolf|EMPAS_ROBOT|EnaBot|endeca|endlessjazz|EnigmaBot|enterprise_Search|enterprise_Search\/1.0|envolk|EroCrawler|ESISmartSpider|espider|esribot|EtaoSpider|etscada|eurosoft-bot|eventures|evrinid|exactseek|exalead|exekey|exensa|exif|experteer-bot|explicitnetworks|exploder|exsul|Extractor|extractorpro|EyeNetIE|ez-robot|ezooms|facebookexternalhit|facebook|facebot|facesearch|factbot|fairshare|falcon|falconsbot|faqbot|fast-search-engine|fastbot|fastbot.de|fastenbot|fastsearch|fatbot|faup\stools|favicon|favorg|faxo|FDM|feedburner|feedchecker|feedfetcher|feedjit|feedme|feedreader|Feedster|felix|fetch\sspider|fetchrover|fido|findlink|findthatfile|findxbot|findexa|Fing\sshark|finnishbot|firebat|firefly|firstgov|firstvisit|fisbot|fishbot|flaming|flashcapture|flashget|flint|flipboardproxy|FlipboardProxy|FlipboardRSS|fluffy|fly|flybot|foobot|focused_crawler|fofa|follower|FollowSite|forensiq|fosfor|fotoalbum|FoundBot|fr_crawler|frogsoda|frogtest|frontend|froogle|frontpage|fruitfl|fruitfly|ftpsearch|fuelbot|full_breadth_crawler|funnelback|FunWebProducts|furlbot|g00g1e|g00g1ebot|g10-bot|g2crawler|ganar-visitas|gazz|gcreep|gearman-job-agent|geckobot|generic|genieo|genieo\.com|genieo_crawler|genieouscreenmegod|geocheck|geoedge|geobot|GeonaBot|geonabot|geovantage|gerbil|gestalt|getintent|getintentcrawler|getright|getweb|giant|Gigabot|gigamega|gigibot|gigya|gigya-crawler|goforit|gold|gold crawler|goldfire|gonzo|goofer|googlebot|google-structured-data-testing-tool|google-survey|google-thumbnailer|gosospider|gotit|gozilla|grab|grabber|grabnet|grafula|grapefx|grapeshot|grbot|GreenBrowser|gridbot|grub-client|grub|grub.org|grubcrawler|grupthink|gsa-crawler|gsitecrawler|gslfbot|gsrch|gssbot|guggybot|guidancebot|gulp|GurujiBot|hacker|hadi|halcyon|halliburton|hansendeepLink|harvest|hcat|hclsreport-crawler|healthbot|hedgehog|helsinki|heritrix|hia|highbeam|hijbul-islam|hiqual|hitsniffer|hledej|hmview|hoge|holmes|homepagesearch|Hometown|homogefrontpagebot|hooWWWer|hostcrawler|hsnbot|hsteeler|htdig|htmlparser|httpclient|httpconnect|httpdown|httpget|httpheader|httpinettekce|httplib|httplib2|httpunit|httrack|hul-wax|humanlinks|huronbot|hverify|ia_archiver|iadro|ias[-_]adag|ias[_+|.|_]adag|ias[-_]insights|ibm\stotalaccess|ichiro|iCjobs|iCjobs-crawler|iclloader|icproject|Identify|Id-search|ie6\_autodiscovery|ienrich|iexplore.exe|iGetter|iim_bot|ilsebot|iltrovatore|image|ImageVisualsearch|imagewalker|imorebot|inagist|inbound.li parser|InboundBot|incrawler|IncyWincy|indexer|indexing|industry-brain|inet\scollector|inetbot|inetURL|infobot|infociousbot|infomine|InfoNaviRobot|infospider|infoSpider|InfoTekies|infovortice2013|infoweb-monitor|INGRID|inktomisearch.com|innerpr|insitor|instabid|integrity|intelliseek|InterGET|Internet Ninja|InternetSeer|internetVista monitoring|intelliseek|intelliseek\.\sexplorer|Intraformant|IODC/';

if (!is_dir(__DIR__ . '/isp')) {
    mkdir(__DIR__ . '/isp', 0777, true);
    chmod(__DIR__ . '/isp', 0777);
}

function debugLog($message) {
    $timestamp = date('Y-m-d H:i:s');
    $logMessage = "[$timestamp] $message\n";
    file_put_contents($GLOBALS['debug_log_file'], $logMessage, FILE_APPEND);
}

function loadJsonFile($file) {
    if (!file_exists($file) || filesize($file) === 0) {
        file_put_contents($file, '[]');
        chmod($file, 0666);
        return [];
    }
    
    $content = file_get_contents($file);
    $content = preg_replace(['!/\*.*?\*/!s', '!//.*?$!m'], '', $content);
    $data = json_decode(trim($content), true);
    
    return (json_last_error() === JSON_ERROR_NONE && is_array($data)) ? $data : [];
}

function writeJsonFile($file, $data) {
    $result = file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT));
    if ($result !== false) {
        chmod($file, 0666);
    }
    return $result !== false;
}

function getUserIP() {
    $headers = ['HTTP_CF_CONNECTING_IP', 'HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'];
    foreach ($headers as $header) {
        if (isset($_SERVER[$header])) {
            return $_SERVER[$header];
        }
    }
    return '';
}

function curl_request($url) {
    debugLog("Tentative de récupération depuis URL: " . $url);
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => false,
            CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36'
        ]);
        
        $data = curl_exec($ch);
        $curl_error = curl_error($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($data !== false) {
            debugLog("Récupération réussie avec cURL. HTTP code: " . $http_code);
            return $data;
        } else {
            debugLog("Échec de la récupération avec cURL. Erreur: " . $curl_error);
        }
    } else {
        debugLog("cURL n'est pas disponible");
    }
    if (function_exists('file_get_contents')) {
        $context = stream_context_create([
            'ssl' => ['verify_peer' => false, 'verify_peer_name' => false],
            'http' => [
                'timeout' => 10,
                'header' => "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36\r\n"
            ]
        ]);
        
        $data = @file_get_contents($url, false, $context);
        if ($data !== false) {
            debugLog("Récupération réussie avec file_get_contents");
            return $data;
        } else {
            debugLog("Échec de la récupération avec file_get_contents");
        }
    } else {
        debugLog("file_get_contents n'est pas disponible");
    }
    
    if (function_exists('fopen')) {
        try {
            $handle = @fopen($url, "r");
            if ($handle) {
                $data = "";
                while (!feof($handle)) {
                    $data .= fread($handle, 8192);
                }
                fclose($handle);
                debugLog("Récupération réussie avec fopen/fread");
                return $data;
            } else {
                debugLog("Échec de l'ouverture du flux avec fopen");
            }
        } catch (Exception $e) {
            debugLog("Exception lors de l'utilisation de fopen: " . $e->getMessage());
        }
    }
    
    debugLog("Toutes les méthodes de récupération ont échoué pour l'URL: " . $url);
    return false;
}

function getIpInfo($ip) {
    debugLog("Tentative de récupération des informations pour IP: " . $ip);
    
    $ipinfo = curl_request("http://pro.ip-api.com/json/" . $ip . "?key=5Vd0oItzYt1zsQV");
    
    if (!empty($ipinfo)) {
        $ipinfo_json = json_decode($ipinfo, true);
        if (is_array($ipinfo_json) && isset($ipinfo_json['status']) && $ipinfo_json['status'] === 'success') {
            debugLog("Informations récupérées avec succès depuis ip-api.com");
            
            if (isset($ipinfo_json['org']) && !isset($ipinfo_json['isp'])) {
                $ipinfo_json['isp'] = $ipinfo_json['org'];
            }
            if (!isset($ipinfo_json['as']) && isset($ipinfo_json['isp'])) {
                $ipinfo_json['as'] = $ipinfo_json['isp'];
            }
            
            debugLog("Informations IP trouvées: ISP=" . ($ipinfo_json['isp'] ?? 'non défini') . 
                    ", Pays=" . ($ipinfo_json['country'] ?? 'non défini') . 
                    ", Code pays=" . ($ipinfo_json['countryCode'] ?? 'non défini'));
                    
            return $ipinfo_json;
        } else {
            debugLog("Format de réponse invalide depuis ip-api.com");
        }
    } else {
        debugLog("Aucune réponse de ip-api.com");
    }
    
    $ipinfo = curl_request("http://ipinfo.io/" . $ip . "/json");
    
    if (!empty($ipinfo)) {
        $ipinfo_json = json_decode($ipinfo, true);
        if (is_array($ipinfo_json)) {
            debugLog("Informations récupérées avec succès depuis ipinfo.io");
            if (isset($ipinfo_json['org']) && !isset($ipinfo_json['isp'])) {
                $ipinfo_json['isp'] = $ipinfo_json['org'];
                $ipinfo_json['as'] = $ipinfo_json['org'];
            }
            
            if (!isset($ipinfo_json['countryCode']) && isset($ipinfo_json['country'])) {
                $ipinfo_json['countryCode'] = $ipinfo_json['country'];
            }
            
            debugLog("Informations IP trouvées via ipinfo.io: ISP=" . ($ipinfo_json['isp'] ?? 'non défini') . 
                    ", Pays=" . ($ipinfo_json['country'] ?? 'non défini') . 
                    ", Code pays=" . ($ipinfo_json['countryCode'] ?? 'non défini'));
                    
            return $ipinfo_json;
        } else {
            debugLog("Format de réponse invalide depuis ipinfo.io");
        }
    } else {
        debugLog("Aucune réponse de ipinfo.io");
    }
    
    $ipinfo = curl_request("https://extreme-ip-lookup.com/json/" . $ip);
    
    if (!empty($ipinfo)) {
        $ipinfo_json = json_decode($ipinfo, true);
        if (is_array($ipinfo_json)) {
            debugLog("Informations récupérées avec succès depuis extreme-ip-lookup.com");
            
            if (!isset($ipinfo_json['isp']) && isset($ipinfo_json['org'])) {
                $ipinfo_json['isp'] = $ipinfo_json['org'];
            }
            if (!isset($ipinfo_json['as'])) {
                $ipinfo_json['as'] = $ipinfo_json['isp'] ?? 'unknown';
            }
            if (!isset($ipinfo_json['countryCode'])) {
                $ipinfo_json['countryCode'] = $ipinfo_json['countryCode'] ?? $ipinfo_json['country'] ?? 'unknown';
            }
            
            debugLog("Informations IP trouvées via extreme-ip-lookup: ISP=" . ($ipinfo_json['isp'] ?? 'non défini') . 
                    ", Pays=" . ($ipinfo_json['country'] ?? 'non défini') . 
                    ", Code pays=" . ($ipinfo_json['countryCode'] ?? 'non défini'));
                    
            return $ipinfo_json;
        } else {
            debugLog("Format de réponse invalide depuis extreme-ip-lookup.com");
        }
    } else {
        debugLog("Aucune réponse de extreme-ip-lookup.com");
    }
    
    debugLog("Impossible de récupérer des informations IP valides pour " . $ip);
    return false;
}

$user_ip = getUserIP();
$_SESSION['ip'] = $user_ip;
$ua = $_SERVER['HTTP_USER_AGENT'] ?? '';

if (stripos($ua, 'google') !== false || preg_match($crawler, $ua)) {
    $blacklist = loadJsonFile($bl_json_file);
    $blacklist[] = [
        'ip' => $user_ip,
        'type' => 'bot',
        'user_agent' => $ua,
        'date' => date('Y-m-d H:i:s')
    ];
    writeJsonFile($bl_json_file, $blacklist);
    header('HTTP/1.0 401 Unauthorized');
    die('Unauthorized access - Bot detected');
}

$ip_info = getIpInfo($user_ip);

$proxy = false;
$hosting = false;

if (!$ip_info || !isset($ip_info['countryCode']) || !isset($ip_info['isp'])) {
    if (isset($allowed_countries[0])) {
        $allowed_users = loadJsonFile($allowed_json_file);
        $user_found = false;
        
        foreach ($allowed_users as $user) {
            if (isset($user['ip']) && $user['ip'] === $user_ip) {
                $country_code = $user['country'];
                $isp = $user['isp'];
                $as = $user['as'];
                $user_found = true;
                break;
            }
        }
        
        if (!$user_found) {
            $country_code = $allowed_countries[0];
            $isp = "default_isp";
            $as = "default_as";
            $country = "Default Country";
        }
    } else {
        $banned = loadJsonFile($ban_json_file);
        $banned[] = [
            'ip' => $user_ip,
            'isp' => 'unknown',
            'country' => 'unknown',
            'reason' => 'api_error',
            'date' => date('Y-m-d H:i:s')
        ];
        writeJsonFile($ban_json_file, $banned);
        header('HTTP/1.0 401 Unauthorized');
        die('Unauthorized access - Cannot verify your connection');
    }
} else {
    $isp = $ip_info['isp'] ?? '';
    $as = $ip_info['as'] ?? '';
    $country = $ip_info['country'] ?? '';
    $country_code = $ip_info['countryCode'] ?? '';
    $proxy = isset($ip_info['proxy']) && $ip_info['proxy'] === true;
    $hosting = isset($ip_info['hosting']) && $ip_info['hosting'] === true;

    $_SESSION['as'] = $as;
    $_SESSION['country'] = $country;
    $_SESSION['countryCode'] = $country_code;
}

if (!isset($allowed_countries) || !is_array($allowed_countries) || !in_array($country_code, $allowed_countries)) {
    $banned = loadJsonFile($ban_json_file);
    $banned[] = [
        'ip' => $user_ip,
        'isp' => $isp ?? 'unknown',
        'country' => $country_code ?? 'unknown',
        'reason' => 'country_not_allowed',
        'date' => date('Y-m-d H:i:s')
    ];
    writeJsonFile($ban_json_file, $banned);
    header('HTTP/1.0 401 Unauthorized');
    die('Unauthorized access - Country not allowed');
}
if ($proxy || $hosting) {
    $blacklist = loadJsonFile($bl_json_file);
    $blacklist[] = [
        'ip' => $user_ip,
        'isp' => $isp ?? 'unknown',
        'country' => $country_code ?? 'unknown',
        'type' => $proxy ? 'proxy' : 'hosting',
        'date' => date('Y-m-d H:i:s')
    ];
    writeJsonFile($bl_json_file, $blacklist);
    header('HTTP/1.0 401 Unauthorized');
    die('Unauthorized access - Proxy or hosting detected');
}

$allowed_users = loadJsonFile($allowed_json_file);
$user_exists = false;
foreach ($allowed_users as $user) {
    if (isset($user['ip']) && $user['ip'] === $user_ip) {
        $user_exists = true;
        break;
    }
}

if (!$user_exists) {
    $allowed_users[] = [
        'ip' => $user_ip,
        'isp' => $isp ?? 'unknown',
        'as' => $as ?? 'unknown',
        'country' => $country_code ?? 'unknown',
        'date' => date('Y-m-d H:i:s')
    ];
    writeJsonFile($allowed_json_file, $allowed_users);
}