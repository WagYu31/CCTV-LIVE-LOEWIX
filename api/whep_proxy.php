<?php
/**
 * Loewix CCTV VMS — Same-Origin HTTPS WebRTC (WHEP) Signaling Proxy
 * ==================================================================
 * Proxies WebRTC WHEP SDP offer/answer negotiation over HTTPS
 * (e.g. POST https://face.loewix.com/api/whep_proxy.php?path=cam_live_5032)
 * to local MediaMTX (:8889) so office LAN browsers stream true 0.2s realtime
 * WebRTC directly from 192.168.11.2:8189 with zero Mixed-Content errors.
 */

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Accept');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Method Not Allowed';
    exit;
}

$streamPath = trim((string)($_GET['path'] ?? ''));
if (!preg_match('/^cam_live_[A-Za-z0-9_-]+$/', $streamPath)) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Invalid stream path';
    exit;
}

$sdpOffer = file_get_contents('php://input');
if (!$sdpOffer || strpos($sdpOffer, 'v=0') === false) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Invalid SDP offer';
    exit;
}

$envBase = getenv('LOEWIX_MEDIAMTX_WEBRTC');
$inDocker = (getenv('LOEWIX_MEDIAMTX_API') !== false || getenv('LOEWIX_MEDIAMTX_HLS') !== false);
$candidates = [];
if ($envBase) {
    $candidates[] = rtrim($envBase, '/');
}
if ($inDocker) {
    $candidates[] = 'http://mediamtx:8889';
    $candidates[] = 'http://127.0.0.1:8889';
} else {
    $candidates[] = 'http://127.0.0.1:8889';
}
$candidates = array_values(array_unique($candidates));

$body = false;
$httpCode = 502;
$contentType = 'application/sdp';

foreach ($candidates as $base) {
    $url = $base . '/' . $streamPath . '/whep';
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $sdpOffer);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
    curl_setopt($ch, CURLOPT_TIMEOUT, 6);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/sdp',
        'Accept: application/sdp'
    ]);

    $resp = curl_exec($ch);
    $errNo = curl_errno($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $ct = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    curl_close($ch);

    if ($errNo === 0 && $resp !== false && $code > 0) {
        $body = $resp;
        $httpCode = $code;
        if ($ct) {
            $contentType = $ct;
        }
        break;
    }
}

if ($body === false) {
    http_response_code(502);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'MediaMTX WHEP signaling upstream unavailable';
    exit;
}

http_response_code($httpCode);
header('Content-Type: ' . $contentType);
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
echo $body;
