<?php

declare(strict_types=1);

require_once dirname(__DIR__, 3) . '/core/sesi.php';
require_once dirname(__DIR__, 3) . '/core/http.php';

require_api_user();
$fromLat = filter_var($_GET['from_lat'] ?? null, FILTER_VALIDATE_FLOAT);
$fromLng = filter_var($_GET['from_lng'] ?? null, FILTER_VALIDATE_FLOAT);
$toLat = filter_var($_GET['to_lat'] ?? null, FILTER_VALIDATE_FLOAT);
$toLng = filter_var($_GET['to_lng'] ?? null, FILTER_VALIDATE_FLOAT);
if ($fromLat === false || $fromLng === false || $toLat === false || $toLng === false
    || $fromLat < -90 || $fromLat > 90 || $toLat < -90 || $toLat > 90
    || $fromLng < -180 || $fromLng > 180 || $toLng < -180 || $toLng > 180) {
    json_response(['error' => 'Koordinat rute tidak valid.'], 422);
}

$config = require dirname(__DIR__, 3) . '/config/aplikasi.php';
$tarifPerKm = (float) ($config['tarif_per_km'] ?? 5000);

$distanceKm = null;
$durationMinutes = null;
$coordinates = null;
$routeSource = 'osrm';

$osrmUrl = sprintf(
    'https://router.project-osrm.org/route/v1/driving/%s,%s;%s,%s?overview=full&geometries=geojson',
    rawurlencode((string) $fromLng),
    rawurlencode((string) $fromLat),
    rawurlencode((string) $toLng),
    rawurlencode((string) $toLat)
);

$context = stream_context_create([
    'http' => [
        'timeout' => 3,
        'ignore_errors' => true,
        'header' => "User-Agent: TheRide/1.0\r\n",
    ],
]);
$rawOsrm = @file_get_contents($osrmUrl, false, $context);
if (is_string($rawOsrm) && $rawOsrm !== '') {
    $osrm = json_decode($rawOsrm, true);
    if (is_array($osrm) && ($osrm['code'] ?? '') === 'Ok' && !empty($osrm['routes'][0])) {
        $route = $osrm['routes'][0];
        $distanceKm = ((float) ($route['distance'] ?? 0)) / 1000;
        $durationMinutes = (int) max(1, round(((float) ($route['duration'] ?? 0)) / 60));
        $rawCoords = $route['geometry']['coordinates'] ?? [];
        if (is_array($rawCoords) && count($rawCoords) >= 2) {
            $coordinates = array_map(
                static fn (array $pt): array => [(float) $pt[1], (float) $pt[0]],
                $rawCoords
            );
        }
    }
}

if ($distanceKm === null || $coordinates === null) {
    $routeSource = 'haversine';
    $earthRadiusKm = 6371;
    $latDistance = deg2rad((float) $toLat - (float) $fromLat);
    $lngDistance = deg2rad((float) $toLng - (float) $fromLng);
    $a = sin($latDistance / 2) ** 2
        + cos(deg2rad((float) $fromLat)) * cos(deg2rad((float) $toLat))
        * sin($lngDistance / 2) ** 2;
    $distanceKm = $earthRadiusKm * 2 * asin(min(1, sqrt($a)));
    $durationMinutes = (int) max(1, round(($distanceKm / 30) * 60));
    $coordinates = [
        [(float) $fromLat, (float) $fromLng],
        [(float) $toLat, (float) $toLng],
    ];
}

$referenceFare = max($tarifPerKm, round(($distanceKm * $tarifPerKm) / 1000) * 1000);

json_response([
    'distance_km' => round($distanceKm, 2),
    'duration_minutes' => $durationMinutes,
    'reference_fare' => (int) $referenceFare,
    'source' => $routeSource,
    'coordinates' => $coordinates,
]);
