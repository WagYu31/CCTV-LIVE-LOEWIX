<?php
/**
 * Loewix CCTV VMS — Same-Origin HTTPS HLS Proxy Bridge
 * ====================================================
 * Proxies MediaMTX HLS playlists (.m3u8) and video segments (.mp4/.m4s/.ts)
 * over the same web origin (e.g. https://face.loewix.com/cam_live_5032/index.m3u8)
 * so external HTTPS browsers (Cloudflare Tunnel) stream live CCTV with zero
 * Mixed-Content or CORS issues and only 1 Cloudflare Tunnel route required.
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, HEAD, OPTIONS');
header('Access-Control-Allow-Headers: Range, Origin, Accept');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$rawPath = ltrim((string)($_GET['path'] ?? ''), '/');
if (!preg_match('/^cam_live_[A-Za-z0-9_-]+\/[A-Za-z0-9_.-]+$/', $rawPath)) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Invalid stream path';
    exit;
}

// Forward optional HLS query parameters (e.g. _HLS_msn, _HLS_part)
$extraParams = $_GET;
unset($extraParams['path']);
$qs = !empty($extraParams) ? ('?' . http_build_query($extraParams)) : '';

$envBase = getenv('LOEWIX_MEDIAMTX_HLS');
$inDocker = (getenv('LOEWIX_MEDIAMTX_API') !== false || $envBase !== false);
$candidates = [];
if ($envBase) {
    $candidates[] = rtrim($envBase, '/');
}
if ($inDocker) {
    $candidates[] = 'http://mediamtx:8888';
    $candidates[] = 'http://127.0.0.1:8888';
} else {
    $candidates[] = 'http://127.0.0.1:8888';
}
$candidates = array_values(array_unique($candidates));

$body = false;
$httpCode = 502;
$contentType = '';

foreach ($candidates as $base) {
    $url = $base . '/' . $rawPath . $qs;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
    curl_setopt($ch, CURLOPT_TIMEOUT, 12);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: */*']);

    $resp = curl_exec($ch);
    $errNo = curl_errno($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $ct = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    curl_close($ch);

    if ($errNo === 0 && $resp !== false && $code > 0) {
        $body = $resp;
        $httpCode = $code;
        $contentType = $ct;
        break;
    }
}

if ($body === false) {
    http_response_code(502);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'MediaMTX HLS upstream unavailable';
    exit;
}

$ext = strtolower(pathinfo($rawPath, PATHINFO_EXTENSION));
if (!$contentType) {
    if ($ext === 'm3u8') {
        $contentType = 'application/vnd.apple.mpegurl';
    } elseif ($ext === 'mp4' || $ext === 'm4s') {
        $contentType = 'video/mp4';
    } elseif ($ext === 'ts') {
        $contentType = 'video/mp2t';
    } else {
        $contentType = 'application/octet-stream';
    }
}

http_response_code($httpCode);
header('Content-Type: ' . $contentType);
if ($ext === 'm3u8') {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
} else {
    header('Cache-Control: public, max-age=10');
}
echo $body;
