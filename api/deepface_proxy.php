<?php
/**
 * Loewix CCTV AI Vision — HTTPS Proxy Bridge
 * ===========================================
 * Safely bridges HTTPS browser requests from loewixcctv.com to local FastAPI daemon (127.0.0.1:5050)
 * Eliminates Mixed-Content SSL blocking, CORS headers issues, and external firewall port requirements.
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$endpoint = $_GET['endpoint'] ?? ($_POST['endpoint'] ?? '/api/deepface/health');

// Ensure leading slash
if (!str_starts_with($endpoint, '/')) {
    $endpoint = '/' . $endpoint;
}

// Forward any extra GET query parameters (e.g. wall=1, skip_camera_id=5035, since_event_id=12)
$extraParams = $_GET;
unset($extraParams['endpoint']);
if (!empty($extraParams)) {
    $qs = http_build_query($extraParams);
    if ($qs !== '') {
        $endpoint .= (str_contains($endpoint, '?') ? '&' : '?') . $qs;
    }
}

// Auto-discover active AI engine:
// - Outside Docker (e.g. aaPanel PHP-84): hits 127.0.0.1:5050 directly with 0ms DNS overhead
// - Inside Docker: tries configured LOEWIX_AI_URL -> ai:5050 -> host.docker.internal:5050 -> 127.0.0.1:5050
$envHost = getenv('LOEWIX_AI_URL');
$inDocker = (getenv('LOEWIX_MEDIAMTX_API') !== false || getenv('LOEWIX_MEDIAMTX_HLS') !== false);
$candidateHosts = array_values(array_unique(array_filter(
    $inDocker
        ? [$envHost ? rtrim($envHost, '/') : null, 'http://ai:5050', 'http://host.docker.internal:5050', 'http://127.0.0.1:5050']
        : [$envHost ? rtrim($envHost, '/') : null, 'http://127.0.0.1:5050']
)));

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$body = ($method === 'POST') ? file_get_contents('php://input') : null;

$response = false;
$httpCode = 0;
$curlError = '';

foreach ($candidateHosts as $targetHost) {
    $url = $targetHost . $endpoint;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 1);

    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Accept: application/json']);
    } else {
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json']);
    }

    $resp = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    if (is_resource($ch)) {
        @curl_close($ch);
    }

    if (!$err && $resp !== false && $code > 0) {
        $response = $resp;
        $httpCode = $code;
        $curlError = '';
        break;
    }
    $curlError = $err ?: "HTTP $code";
}

if ($curlError || !$response) {
    http_response_code(200);
    echo json_encode([
        'status' => 'offline',
        'success' => false,
        'message' => 'Loewix AI Vision Daemon (127.0.0.1:5050) is offline or unreachable.',
        'error' => $curlError ?: "HTTP $httpCode"
    ]);
    exit;
}

http_response_code($httpCode ?: 200);
echo $response;
