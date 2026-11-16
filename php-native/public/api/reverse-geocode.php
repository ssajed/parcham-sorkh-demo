<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    respond(405, ['error' => 'method_not_allowed']);
}

$lat = filter_input(INPUT_GET, 'lat', FILTER_VALIDATE_FLOAT);
$lon = filter_input(INPUT_GET, 'lon', FILTER_VALIDATE_FLOAT);

if ($lat === false || $lat === null || $lon === false || $lon === null
    || $lat < 38.13 || $lat > 38.36 || $lon < 48.13 || $lon > 48.47) {
    respond(422, ['error' => 'invalid_coordinates']);
}

$cacheDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'parcham-sorkh-geocoding';
if (!is_dir($cacheDirectory) && !@mkdir($cacheDirectory, 0700, true) && !is_dir($cacheDirectory)) {
    respond(503, ['error' => 'cache_unavailable']);
}

$cacheKey = hash('sha256', number_format($lat, 5, '.', '') . ',' . number_format($lon, 5, '.', ''));
$cacheFile = $cacheDirectory . DIRECTORY_SEPARATOR . $cacheKey . '.json';
$cached = @file_get_contents($cacheFile);
if ($cached !== false) {
    $record = json_decode($cached, true);
    if (is_array($record) && isset($record['expires_at'], $record['address']) && $record['expires_at'] > time()) {
        respond(200, ['address' => $record['address'], 'source' => 'OpenStreetMap']);
    }
}

$lock = @fopen($cacheDirectory . DIRECTORY_SEPARATOR . 'nominatim.lock', 'c');
if ($lock === false || !flock($lock, LOCK_EX)) {
    if (is_resource($lock)) {
        fclose($lock);
    }
    respond(503, ['error' => 'geocoding_busy']);
}

$lastRequestFile = $cacheDirectory . DIRECTORY_SEPARATOR . 'last-request';
$lastRequest = (float) (@file_get_contents($lastRequestFile) ?: 0);
$waitMicroseconds = 1100000 - (int) ((microtime(true) - $lastRequest) * 1000000);
if ($waitMicroseconds > 0) {
    usleep($waitMicroseconds);
}

$url = 'https://nominatim.openstreetmap.org/reverse?format=jsonv2&addressdetails=1&accept-language=fa&lat='
    . rawurlencode((string) $lat) . '&lon=' . rawurlencode((string) $lon) . '&zoom=18';
$context = stream_context_create([
    'http' => [
        'method' => 'GET',
        'timeout' => 8,
        'ignore_errors' => true,
        'header' => "User-Agent: ParachamSorkhPreview/1.0 (https://github.com/ssajed/parcham-sorkh)\r\nAccept: application/json\r\n",
    ],
]);
$body = @file_get_contents($url, false, $context);
@file_put_contents($lastRequestFile, (string) microtime(true), LOCK_EX);
flock($lock, LOCK_UN);
fclose($lock);

if ($body === false) {
    respond(502, ['error' => 'geocoding_unavailable']);
}

$data = json_decode($body, true);
if (!is_array($data) || empty($data['display_name'])) {
    respond(404, ['error' => 'address_not_found']);
}

$parts = [];
$address = is_array($data['address'] ?? null) ? $data['address'] : [];
foreach (['road', 'pedestrian', 'neighbourhood', 'suburb', 'quarter', 'city_district', 'town', 'city', 'county'] as $key) {
    $part = trim((string) ($address[$key] ?? ''));
    if ($part !== '' && !in_array($part, $parts, true)) {
        $parts[] = $part;
    }
}
$label = implode('، ', array_slice($parts, 0, 4));
if ($label === '') {
    $label = (string) $data['display_name'];
}
if (preg_match('/^.{0,120}/us', $label, $matches) === 1) {\n    $label = $matches[0];\n}

@file_put_contents($cacheFile, json_encode([
    'address' => $label,
    'expires_at' => time() + 2592000,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);

respond(200, ['address' => $label, 'source' => 'OpenStreetMap']);
