<?php
header('Content-Type: text/html; charset=UTF-8');

// associative array jisme har country ke liye 10 popular cities list ki gayi hain
$CITY_MAP = [
    'India' => ['Delhi','Mumbai','Bengaluru','Chennai','Kolkata','Hyderabad','Pune','Ahmedabad','Jaipur','Chandigarh'],
    'USA' => ['New York','Los Angeles','Chicago','San Francisco','Houston','Dallas','Boston','Seattle','Miami','Atlanta'],
    'United Kingdom' => ['London','Manchester','Birmingham','Leeds','Liverpool','Edinburgh','Glasgow','Bristol','Cardiff','Belfast'],
    'Canada' => ['Toronto','Vancouver','Montreal','Calgary','Ottawa','Edmonton','Quebec City','Winnipeg','Hamilton','Victoria'],
    'Australia' => ['Sydney','Melbourne','Brisbane','Perth','Adelaide','Canberra','Gold Coast','Hobart','Darwin','Newcastle'],
    'Germany' => ['Berlin','Munich','Frankfurt','Hamburg','Cologne','Stuttgart','Düsseldorf','Dresden','Leipzig','Nuremberg'],
    'France' => ['Paris','Lyon','Marseille','Toulouse','Nice','Bordeaux','Nantes','Lille','Strasbourg','Montpellier'],
    'Italy' => ['Rome','Milan','Naples','Turin','Florence','Bologna','Genoa','Venice','Verona','Palermo'],
    'Japan' => ['Tokyo','Osaka','Kyoto','Yokohama','Nagoya','Sapporo','Fukuoka','Kobe','Hiroshima','Sendai'],
    'China' => ['Beijing','Shanghai','Guangzhou','Shenzhen','Chengdu','Wuhan','Hangzhou','Xi\'an','Nanjing','Tianjin'],
    'Brazil' => ['São Paulo','Rio de Janeiro','Brasília','Salvador','Fortaleza','Belo Horizonte','Curitiba','Recife','Porto Alegre','Manaus'],
    'Spain' => ['Madrid','Barcelona','Valencia','Seville','Bilbao','Zaragoza','Málaga','Murcia','Palma','Las Palmas']
];

// Ek khali array banaya gaya hai jisme user ke selected countries store hongi
$countries = [];
// Check karte hai ke POST request mein 'countries' naam ka array aaya hai ya nahi
if (!empty($_POST['countries']) && is_array($_POST['countries'])) {
    // Har country value ko trim karke validate karta hai
    foreach ($_POST['countries'] as $c) {
        $c = trim($c); // extra spaces hata deta hai
        if ($c !== '') $countries[] = $c; // agar empty nahi hai to list mein daal deta hai
    }
}

// Agar koi bhi country select nahi hui hai to default message option show karta hai
if (empty($countries)) {
    echo "<option value=''>Select a country first</option>";
    exit; // script yahin ruk jaata hai
}

// Ab sabhi selected countries ke cities ek saath collect karte hain
$all = [];
foreach ($countries as $c) {
    if (isset($CITY_MAP[$c])) 
        $all = array_merge($all, $CITY_MAP[$c]); // country ke cities ko merge kar deta hai
}

// Duplicate cities hata ke unique bana deta hai aur alphabetically sort karta hai
$all = array_values(array_unique($all));
sort($all, SORT_NATURAL | SORT_FLAG_CASE);

// Agar koi city nahi mili to message show karega
if (empty($all)) {
    echo "<option value=''>No cities found</option>";
    exit;
}

// Har city ke liye ek <option> element generate karta hai aur HTML escaping bhi karta hai
foreach ($all as $city) {
    $esc = htmlspecialchars($city, ENT_QUOTES, 'UTF-8'); // XSS protection
    echo "<option value='{$esc}'>{$esc}</option>"; 
}
