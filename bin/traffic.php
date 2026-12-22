<?php
declare(strict_types=1);

function baseUrl(): ?string
{
    if ($url = getenv('TRAFFIC_BASE_URL')) {
        return rtrim($url, '/');
    }
    $routes = json_decode(base64_decode(getenv('PLATFORM_ROUTES') ?: ''), true) ?: [];
    foreach ($routes as $url => $route) {
        if (!empty($route['primary'])) {
            return rtrim($url, '/');
        }
    }

    return null;
}

function nextPath(): string
{
    $slugs = ['tents', 'sleeping-bags', 'backpacks', 'footwear', 'jackets', 'stoves', 'climbing', 'lighting'];
    $roll = mt_rand(1, 100);

    return match (true) {
        $roll <= 45 => '/category/' . $slugs[array_rand($slugs)],
        $roll <= 80 => '/product/' . mt_rand(1, 480),
        $roll <= 93 => '/',
        default => '/reports/sales',
    };
}

$base = baseUrl();
$delay = max(50, (int) (getenv('TRAFFIC_DELAY_MS') ?: 400));
if (getenv('TRAFFIC_ENABLED') === '0' || $base === null) {
    echo "Traffic is off.\n";
    while (true) {
        sleep(3600);
    }
}

echo "Browsing $base\n";
$curl = curl_init();
curl_setopt_array($curl, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 30, CURLOPT_USERAGENT => 'northpeak-traffic/1.0']);
while (true) {
    $path = nextPath();
    curl_setopt($curl, CURLOPT_URL, $base . $path);
    curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    printf("%s %d %.2fs\n", $path, $status, curl_getinfo($curl, CURLINFO_TOTAL_TIME));
    if ($status === 0 || $status >= 500) {
        sleep(5);
    }
    usleep(mt_rand((int) ($delay * 500), (int) ($delay * 1500)));
}
