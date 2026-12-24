<?php
/**
 * Loewix CCTV VMS — Same-Origin HTTPS HLS Proxy Bridge
 * ====================================================
 * Proxies MediaMTX HLS playlists (.m3u8) and video segments (.mp4/.m4s/.ts)
 * over the same web origin (e.g. https://face.loewix.com/cam_live_5032/index.m3u8)
 * so external HTTPS browsers (Cloudflare Tunnel) stream live CCTV with zero
 * Mixed-Content or CORS issues and only 1 Cloudflare Tunnel route required.
 */

@ini_set('display_errors', '0');

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, HEAD, OPTIONS');
header('Access-Control-Allow-Headers: Range, Origin, Accept');
header('Access-Control-Expose-Headers: Content-Length, Content-Range, Accept-Ranges');

$reqMethod = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if ($reqMethod === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$pathInfo = ltrim((string)($_SERVER['PATH_INFO'] ?? ''), '/');
$rawPath = ($pathInfo !== '') ? $pathInfo : ltrim((string)($_GET['path'] ?? ''), '/');
if (!preg_match('/^cam_live_[A-Za-z0-9_-]+\/[A-Za-z0-9_.-]+$/', $rawPath)) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Invalid stream path';
    exit;
}

// Forward safe HLS query parameters (keep session=, drop blocking LL-HLS _HLS_msn/_HLS_part
// so PHP workers never stall waiting on MediaMTX long-polls when mobile opens 6 cameras over 4G/5G).
$extraParams = $_GET;
unset($extraParams['path'], $extraParams['_HLS_msn'], $extraParams['_HLS_part'], $extraParams['_HLS_skip']);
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
    unset($ch);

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
if (!$contentType || $ext === 'm3u8') {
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

if ($ext === 'm3u8') {
    http_response_code($httpCode);
    header('Content-Type: ' . $contentType);
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    // Rewrite playlists for universal iOS Safari (AVPlayer) + Android/Desktop (hls.js) compatibility:
    // 1) Route relative URIs through /api/hls_proxy.php (same-origin HTTPS over Cloudflare Tunnel)
    // 2) Strip incompatible Opus-in-fMP4 audio rendition from HLS master playlists (Apple AVPlayer
    //    refuses to decode HLS fMP4 with CODECS="avc1...,opus" -> black screen on iPhone 4G/5G;
    //    LAN WebRTC continues to carry full Opus 48kHz audio directly from MediaMTX)
    // 3) Convert LL-HLS v10 blocking directives to standard v7 1-second fMP4 HLS so Cloudflare
    //    Tunnel and PHP workers never stall/starve when opening 6 cameras on mobile networks.
    if ($httpCode === 200 && is_string($body) && str_contains($body, '#EXTM3U')) {
        $streamDir = dirname($rawPath);
        $hasOpusAudio = (stripos($body, ',opus') !== false || stripos($body, 'opus"') !== false);
        $proxyUri = static function (string $rel) use ($streamDir): string {
            $rel = trim($rel);
            if ($rel === '' || preg_match('/^https?:\/\//i', $rel) || str_starts_with($rel, '/api/hls_proxy.php')) {
                return $rel;
            }
            $qPos = strpos($rel, '?');
            $file = ($qPos !== false) ? substr($rel, 0, $qPos) : $rel;
            $qStr = ($qPos !== false) ? substr($rel, $qPos + 1) : '';
            $targetPath = $streamDir . '/' . ltrim($file, '/');
            // Use PATH_INFO (/api/hls_proxy.php/cam_live_xxx/seg.mp4?session=...) so URLs end with
            // real .m3u8 / .mp4 extensions required by Apple iOS Safari AVPlayer & strict HLS clients.
            return '/api/hls_proxy.php/' . $targetPath . ($qStr !== '' ? ('?' . $qStr) : '');
        };
        $lines = preg_split("/\r\n|\n|\r/", $body);
        $outLines = [];
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '') {
                continue;
            }
            if (str_starts_with($trimmed, '#EXT-X-VERSION:')) {
                $outLines[] = '#EXT-X-VERSION:7';
                continue;
            }
            // Strip LL-HLS blocking reload & partial-segment directives for rock-solid mobile/Cloudflare playback
            if (
                str_starts_with($trimmed, '#EXT-X-SERVER-CONTROL:') ||
                str_starts_with($trimmed, '#EXT-X-PART-INF:') ||
                str_starts_with($trimmed, '#EXT-X-PART:') ||
                str_starts_with($trimmed, '#EXT-X-PRELOAD-HINT:') ||
                str_starts_with($trimmed, '#EXT-X-SKIP:') ||
                str_starts_with($trimmed, '#EXT-X-RENDITION-REPORT:')
            ) {
                continue;
            }
            // Strip Opus audio track from HLS master playlist so iOS Safari AVPlayer renders H.264 video immediately
            if ($hasOpusAudio && str_starts_with($trimmed, '#EXT-X-MEDIA:TYPE=AUDIO')) {
                continue;
            }
            if ($hasOpusAudio && str_starts_with($trimmed, '#EXT-X-STREAM-INF:')) {
                $line = preg_replace('/,opus(?=["\s,]|$)/i', '', $line);
                $line = preg_replace('/,AUDIO="[^"]*"/i', '', $line);
            }
            if (str_starts_with($trimmed, '#')) {
                $outLines[] = preg_replace_callback('/URI="([^"]+)"/', static function ($m) use ($proxyUri) {
                    return 'URI="' . $proxyUri($m[1]) . '"';
                }, $line);
            } else {
                $outLines[] = $proxyUri($trimmed);
            }
        }
        // For media playlists (#EXTINF), trim to latest 3 segments (~3s sliding window) and advance
        // #EXT-X-MEDIA-SEQUENCE monotonically per RFC 8216 so Apple AVPlayer (iOS Safari) starts near
        // the live edge (~2s latency) instead of buffering 6–9 seconds behind live!
        $hasSegments = false;
        foreach ($outLines as $ol) {
            if (str_starts_with($ol, '#EXTINF:')) {
                $hasSegments = true;
                break;
            }
        }
        if ($hasSegments) {
            $headerLines = [];
            $segments = [];
            $curMeta = [];
            $inSegments = false;
            foreach ($outLines as $ol) {
                if (
                    str_starts_with($ol, '#EXTINF:') ||
                    str_starts_with($ol, '#EXT-X-PROGRAM-DATE-TIME:') ||
                    str_starts_with($ol, '#EXT-X-DISCONTINUITY')
                ) {
                    $inSegments = true;
                    $curMeta[] = $ol;
                } elseif (!$inSegments) {
                    $headerLines[] = $ol;
                } elseif (str_starts_with($ol, '#')) {
                    $curMeta[] = $ol;
                } else {
                    $curMeta[] = $ol;
                    $segments[] = $curMeta;
                    $curMeta = [];
                }
            }
            $keepSegments = 3;
            $dropCount = max(0, count($segments) - $keepSegments);
            if ($dropCount > 0) {
                $segments = array_slice($segments, $dropCount);
                foreach ($headerLines as &$hl) {
                    if (preg_match('/^#EXT-X-MEDIA-SEQUENCE:(\d+)/', $hl, $sm)) {
                        $hl = '#EXT-X-MEDIA-SEQUENCE:' . ((int)$sm[1] + $dropCount);
                        break;
                    }
                }
                unset($hl);
            }
            $rebuilt = $headerLines;
            foreach ($segments as $segLines) {
                foreach ($segLines as $sl) {
                    $rebuilt[] = $sl;
                }
            }
            $outLines = $rebuilt;
        }
        $body = implode("\n", $outLines) . "\n";
    }
    header('Content-Length: ' . strlen($body));
    if ($reqMethod !== 'HEAD') {
        echo $body;
    }
    exit;
}

// Binary segments (.mp4 / .m4s / .ts): full HTTP Range (206 Partial Content), Accept-Ranges & HEAD support
// required by iOS Safari / Apple AVPlayer for fMP4 HLS playback.
header('Content-Type: ' . $contentType);
header('Cache-Control: public, max-age=10');
header('Accept-Ranges: bytes');

$totalLen = strlen($body);
$rangeHdr = $_SERVER['HTTP_RANGE'] ?? '';
if ($httpCode === 200 && $totalLen > 0 && preg_match('/^bytes=(\d*)-(\d*)$/i', trim($rangeHdr), $rm)) {
    $start = ($rm[1] !== '') ? (int)$rm[1] : 0;
    $end = ($rm[2] !== '') ? (int)$rm[2] : ($totalLen - 1);
    if ($rm[1] === '' && $rm[2] !== '') {
        // Suffix byte range: bytes=-500
        $suffix = (int)$rm[2];
        $start = max(0, $totalLen - $suffix);
        $end = $totalLen - 1;
    }
    if ($end >= $totalLen) {
        $end = $totalLen - 1;
    }
    if ($start > $end || $start >= $totalLen) {
        http_response_code(416);
        header("Content-Range: bytes */{$totalLen}");
        exit;
    }
    $chunkLen = $end - $start + 1;
    http_response_code(206);
    header("Content-Range: bytes {$start}-{$end}/{$totalLen}");
    header('Content-Length: ' . $chunkLen);
    if ($reqMethod !== 'HEAD') {
        echo substr($body, $start, $chunkLen);
    }
    exit;
}

http_response_code($httpCode);
header('Content-Length: ' . $totalLen);
if ($reqMethod !== 'HEAD') {
    echo $body;
}
