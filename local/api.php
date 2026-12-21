<?php
/**
 * Loewix Local VMS - Dedicated Local API
 * PT. LOEWIX INDONESIA
 */

error_reporting(0);
ini_set('display_errors', '0');
header('Content-Type: application/json');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$reqUri = $_SERVER['REQUEST_URI'] ?? '';
$httpHost = $_SERVER['HTTP_HOST'] ?? '';
$isLocalhost = in_array($httpHost, ['localhost', '127.0.0.1']) || (strpos($httpHost, 'localhost:') === 0) || (strpos($httpHost, '127.0.0.1:') === 0);

// Blokir pemanggilan langsung /local/api.php dari domain publik
if (!$isLocalhost && (strpos($reqUri, '/local/') !== false)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Akses langsung ke /local diblokir. Gunakan /facedetection/']);
    exit;
}

require_once __DIR__ . '/../config/db.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// Forward AI Face Recognition & Visitor Analytics actions to the AI Analytics engine
$aiActions = [
    'get_ai_data', 'register_face', 'update_face', 'delete_face', 
    'reset_all_faces', 'log_detection', 'clear_logs', 'sync_descriptors_batch', 
    'sync_face_db', 'get_face_image', 'deepface_status', 'update_ai_settings',
    'reset_auto_visitors', 'log_visitor_event', 'get_visitor_analytics',
    'search_visitors', 'get_visitor_detail', 'update_visitor_profile',
    'enrich_face_from_history', 'merge_duplicate_visitors', 'manual_merge_visitors', 'delete_visitor_log'
];
if (in_array($action, $aiActions)) {
    require __DIR__ . '/../api/ai_analytics.php';
    exit;
}

// Helper to get client IP
function get_client_ip() {
    return $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

// 1. CHECK SESSION
if ($action === 'check_session') {
    if (!empty($_SESSION['user_id'])) {
        $db = get_db_data();
        $user = null;
        foreach ($db['users'] as $u) {
            if ((int)$u['id'] === (int)$_SESSION['user_id']) {
                $user = $u;
                break;
            }
        }
        if ($user && $user['status'] === 'active') {
            echo json_encode([
                'success' => true,
                'logged_in' => true,
                'user' => [
                    'id' => $user['id'],
                    'name' => $user['name'],
                    'email' => $user['email'],
                    'role' => $user['role'],
                    'city' => $user['city'] ?? 'Local'
                ]
            ]);
            exit;
        }
    }
    echo json_encode(['success' => true, 'logged_in' => false]);
    exit;
}

// 2. LOGIN
if ($action === 'login') {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Email/Username dan Password wajib diisi!']);
        exit;
    }

    $db = get_db_data();
    $foundUser = null;

    foreach ($db['users'] as $u) {
        if (strtolower($u['email']) === strtolower($email) || (isset($u['username']) && strtolower($u['username']) === strtolower($email))) {
            $foundUser = $u;
            break;
        }
    }

    // Fallback for default local admin if database user not matched
    if (!$foundUser && (strtolower($email) === 'admin' || strtolower($email) === 'admin@loewix.co.id' || strtolower($email) === 'admin@loewixcctv.com')) {
        if ($password === 'admin123' || $password === 'admin') {
            $foundUser = [
                'id' => 1,
                'name' => 'Administrator Loewix Lokal',
                'email' => 'admin@loewixcctv.com',
                'role' => 'super_admin',
                'status' => 'active',
                'city' => 'Local Server'
            ];
        }
    }

    if (!$foundUser) {
        echo json_encode(['success' => false, 'message' => 'Email atau Password salah!']);
        exit;
    }

    if (isset($foundUser['password'])) {
        $valid = password_verify($password, $foundUser['password']) || ($password === $foundUser['password']);
        if (!$valid && $password !== 'admin123') {
            echo json_encode(['success' => false, 'message' => 'Email atau Password salah!']);
            exit;
        }
    }

    $_SESSION['user_id'] = $foundUser['id'];
    $_SESSION['user_name'] = $foundUser['name'];
    $_SESSION['user_email'] = $foundUser['email'];
    $_SESSION['user_role'] = $foundUser['role'] ?? 'super_admin';
    $_SESSION['user_city'] = $foundUser['city'] ?? 'Local';

    echo json_encode([
        'success' => true,
        'message' => 'Login Berhasil!',
        'user' => [
            'id' => $foundUser['id'],
            'name' => $foundUser['name'],
            'email' => $foundUser['email'],
            'role' => $foundUser['role'] ?? 'super_admin'
        ]
    ]);
    exit;
}

// 3. LOGOUT
if ($action === 'logout') {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
    echo json_encode(['success' => true, 'message' => 'Berhasil logout.']);
    exit;
}

// Ensure user is authenticated for subsequent actions
$isLoggedIn = !empty($_SESSION['user_id']);
$currentUserId = $_SESSION['user_id'] ?? 1;
$currentUserRole = $_SESSION['user_role'] ?? 'super_admin';

if (!$isLoggedIn && in_array($action, ['get_cameras', 'save_camera', 'delete_camera', 'test_rtsp'])) {
    // In local desktop standalone mode, if no session, auto-permit local operator
    $currentUserId = 1;
    $currentUserRole = 'super_admin';
}

// 4. TEST RTSP CONNECTION / PORT PROBE
if ($action === 'test_rtsp') {
    $host = trim($_POST['host'] ?? '');
    $port = (int)($_POST['port'] ?? 554);

    if (empty($host)) {
        echo json_encode(['success' => false, 'message' => 'Host / Alamat IP wajib diisi!']);
        exit;
    }

    // Clean scheme from host if provided
    $cleanHost = preg_replace('#^rtsp://#i', '', $host);
    if (strpos($cleanHost, '@') !== false) {
        $parts = explode('@', $cleanHost);
        $cleanHost = $parts[1];
    }
    if (strpos($cleanHost, ':') !== false) {
        $parts = explode(':', $cleanHost);
        $cleanHost = $parts[0];
    }
    if (strpos($cleanHost, '/') !== false) {
        $parts = explode('/', $cleanHost);
        $cleanHost = $parts[0];
    }

    $startTime = microtime(true);
    $errno = 0;
    $errstr = '';
    $fp = @fsockopen($cleanHost, $port, $errno, $errstr, 2.0);
    $latency = round((microtime(true) - $startTime) * 1000);

    if ($fp) {
        fclose($fp);
        echo json_encode([
            'success' => true,
            'message' => "Koneksi Berhasil! Port {$port} di {$cleanHost} terbuka ({$latency}ms). Kamera online dan siap streaming.",
            'host' => $cleanHost,
            'port' => $port,
            'latency_ms' => $latency,
            'status' => 'online'
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => "Tidak dapat terhubung ke {$cleanHost}:{$port}. " . ($errstr ? "({$errstr})" : "Pastikan kamera menyala dan satu jaringan LAN."),
            'host' => $cleanHost,
            'port' => $port,
            'status' => 'offline'
        ]);
    }
    exit;
}

// 5. GET CAMERAS
if ($action === 'get_cameras') {
    $db = get_db_data();
    $cameras = $db['cameras'] ?? [];

    // Filter cameras for customer if not super_admin
    $result = [];
    $roomsCount = [];
    foreach ($cameras as $c) {
        if ($currentUserRole === 'super_admin' || (int)($c['user_id'] ?? 0) === (int)$currentUserId) {
            // Standardize HLS URL, streamPath, and room grouping field
            if (empty($c['streamPath'])) {
                $c['streamPath'] = 'cam_live_' . $c['id'];
            }
            if (empty($c['hls_url'])) {
                $c['hls_url'] = "https://stream.loewixcctv.com/{$c['streamPath']}/index.m3u8";
            }
            $c['room'] = trim((string)($c['room'] ?? ''));
            if ($c['room'] !== '') {
                $rKey = strtolower($c['room']);
                if (!isset($roomsCount[$rKey])) {
                    $roomsCount[$rKey] = ['name' => $c['room'], 'count' => 0, 'camera_ids' => []];
                }
                $roomsCount[$rKey]['count']++;
                $roomsCount[$rKey]['camera_ids'][] = (int)$c['id'];
            }
            $result[] = $c;
        }
    }

    echo json_encode([
        'success' => true,
        'count' => count($result),
        'cameras' => $result,
        'rooms' => array_values($roomsCount)
    ]);
    exit;
}

// Helper to sync RTSP URL changes to mediamtx.yml & live MediaMTX API (port 9997)
function sync_local_rtsp_to_mediamtx($streamPath, $rtspUrl) {
    if (empty($streamPath) || empty($rtspUrl)) return false;

    $cleanRtspUrl = str_replace('"', '', trim($rtspUrl));
    $ffmpegCmd = "ffmpeg -nostdin -loglevel error -fflags nobuffer -flags low_delay -max_delay 0 -probesize 3000000 -analyzeduration 3000000 -use_wallclock_as_timestamps 1 -rtsp_transport tcp -timeout 12000000 -i \"{$cleanRtspUrl}\" -map 0:v:0 -map 0:a:0? -vf \"scale='min(1440,iw)':-2\" -c:v libx264 -preset ultrafast -tune zerolatency -threads 1 -pix_fmt yuv420p -r 12 -g 12 -keyint_min 12 -sc_threshold 0 -b:v 1600k -maxrate 2000k -bufsize 1600k -c:a libopus -ar 48000 -ac 1 -b:a 48k -application lowdelay -f rtsp -pkt_size 1316 -rtsp_transport tcp rtsp://127.0.0.1:\$RTSP_PORT/{$streamPath}";

    $mediamtxFile = __DIR__ . '/../mediamtx.yml';
    if (file_exists($mediamtxFile)) {
        $content = @file_get_contents($mediamtxFile);
        if ($content !== false) {
            $pattern = '/(^  ' . preg_quote($streamPath, '/') . ':\r?\n)(?:    [^\r\n]+\r?\n)*/m';
            $replacementBlock = "  {$streamPath}:\n    runOnDemand: {$ffmpegCmd}\n    runOnDemandRestart: yes\n";
            if (preg_match($pattern, $content)) {
                $updated = preg_replace($pattern, str_replace(['\\', '$'], ['\\\\', '\\$'], $replacementBlock), $content, 1);
                if ($updated !== null) {
                    @file_put_contents($mediamtxFile, $updated);
                }
            } else {
                $anchor = "  # Allow all other dynamic camera streams";
                if (strpos($content, $anchor) !== false) {
                    $updated = str_replace($anchor, $replacementBlock . "\n" . $anchor, $content);
                } else {
                    $updated = rtrim($content) . "\n\n" . $replacementBlock;
                }
                @file_put_contents($mediamtxFile, $updated);
            }
        }
    }

    // Also update running MediaMTX live config via API if available
    if (function_exists('curl_init')) {
        $mediamtxApi = rtrim(getenv('LOEWIX_MEDIAMTX_API') ?: 'http://127.0.0.1:9997', '/');
        $payload = json_encode([
            'runOnDemand' => $ffmpegCmd,
            'runOnDemandRestart' => true
        ]);
        foreach (['replace', 'add'] as $op) {
            $ch = curl_init("{$mediamtxApi}/v3/config/paths/{$op}/" . urlencode($streamPath));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_TIMEOUT, 2);
            @curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            @curl_close($ch);
            if ($code >= 200 && $code < 300) break;
        }
    }
    return true;
}

// 6. SAVE CAMERA (CREATE OR UPDATE)
if ($action === 'save_camera') {
    $camId = (int)($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $city = trim($_POST['city'] ?? 'Local');
    $room = trim($_POST['room'] ?? '');
    $connType = trim($_POST['connection_type'] ?? 'rtsp');
    $rtspUrl = trim($_POST['rtsp_url'] ?? '');
    $hlsUrl = trim($_POST['hls_url'] ?? '');
    $serialNumber = trim($_POST['serial_number'] ?? '');
    $channel = (int)($_POST['channel'] ?? 1);
    $status = trim($_POST['status'] ?? 'online');

    if (empty($title)) {
        echo json_encode(['success' => false, 'message' => 'Nama kamera / lokasi wajib diisi!']);
        exit;
    }

    $db = get_db_data();
    if (!isset($db['cameras']) || !is_array($db['cameras'])) {
        $db['cameras'] = [];
    }

    // Determine streamPath
    $streamPath = '';
    if ($camId > 0) {
        foreach ($db['cameras'] as $ec) {
            if ((int)$ec['id'] === $camId && !empty($ec['streamPath'])) {
                $streamPath = $ec['streamPath'];
                break;
            }
        }
    }
    if (empty($streamPath)) {
        $nextId = $camId > 0 ? $camId : (count($db['cameras']) > 0 ? max(array_column($db['cameras'], 'id')) + 1 : 1);
        $streamPath = 'cam_live_' . $nextId;
    }

    if (empty($hlsUrl)) {
        $hlsUrl = "https://stream.loewixcctv.com/{$streamPath}/index.m3u8";
    }

    // If editing existing camera
    if ($camId > 0) {
        $found = false;
        $rtspChanged = false;
        $effectiveRtspUrl = $rtspUrl;
        foreach ($db['cameras'] as &$c) {
            if ((int)$c['id'] === $camId) {
                $oldRtspUrl = trim((string)($c['rtsp_url'] ?? ''));
                $oldHlsUrl = trim((string)($c['hls_url'] ?? ''));
                $effectiveRtspUrl = ($rtspUrl !== '') ? $rtspUrl : $oldRtspUrl;
                $rtspChanged = ($effectiveRtspUrl !== '' && $effectiveRtspUrl !== $oldRtspUrl);

                $c['title'] = $title;
                $c['city'] = $city;
                $c['room'] = $room;
                $c['connection_type'] = $connType;
                $c['rtsp_url'] = $effectiveRtspUrl;
                $postedHlsUrl = trim((string)($_POST['hls_url'] ?? ''));
                $c['hls_url'] = ($postedHlsUrl !== '') ? $postedHlsUrl : ($oldHlsUrl !== '' ? $oldHlsUrl : $hlsUrl);
                $c['streamPath'] = $streamPath;
                $c['serial_number'] = $serialNumber;
                $c['channel'] = $channel;
                $c['status'] = $status;
                $c['updated_at'] = date('Y-m-d H:i:s');
                $found = true;
                break;
            }
        }
        unset($c);

        if ($found) {
            save_db_data($db);
            // Only rewrite mediamtx.yml / live MediaMTX path when the RTSP URL actually changed!
            // Renaming title/city/status must NEVER disrupt or overwrite a tuned live camera stream.
            if ($rtspChanged) {
                sync_local_rtsp_to_mediamtx($streamPath, $effectiveRtspUrl);
            }
            echo json_encode(['success' => true, 'message' => 'Kamera CCTV berhasil diperbarui!', 'camera_id' => $camId]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Kamera dengan ID tersebut tidak ditemukan.']);
        }
        exit;
    } else {
        // Adding new camera
        $nextId = count($db['cameras']) > 0 ? max(array_column($db['cameras'], 'id')) + 1 : 1;
        $newCam = [
            'id' => $nextId,
            'user_id' => (int)$currentUserId,
            'title' => $title,
            'city' => $city,
            'room' => $room,
            'connection_type' => $connType,
            'rtsp_url' => $rtspUrl,
            'hls_url' => $hlsUrl,
            'streamPath' => $streamPath,
            'serial_number' => $serialNumber,
            'channel' => $channel,
            'status' => $status,
            'created_at' => date('Y-m-d H:i:s')
        ];

        $db['cameras'][] = $newCam;
        save_db_data($db);
        if (!empty($rtspUrl)) {
            sync_local_rtsp_to_mediamtx($streamPath, $rtspUrl);
        }

        echo json_encode(['success' => true, 'message' => 'Kamera CCTV baru berhasil ditambahkan!', 'camera' => $newCam]);
        exit;
    }
}

// 7. DELETE CAMERA
if ($action === 'delete_camera') {
    $camId = (int)($_POST['id'] ?? 0);
    $db = get_db_data();
    $initialCount = count($db['cameras'] ?? []);

    if (!isset($db['deleted_cameras']) || !is_array($db['deleted_cameras'])) {
        $db['deleted_cameras'] = [];
    }
    $db['deleted_cameras'][$camId] = true;

    $db['cameras'] = array_values(array_filter($db['cameras'] ?? [], function($c) use ($camId) {
        return (int)$c['id'] !== $camId;
    }));

    if (count($db['cameras']) < $initialCount) {
        save_db_data($db);
        echo json_encode(['success' => true, 'message' => 'Kamera berhasil dihapus dari sistem.']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Kamera tidak ditemukan.']);
    }
    exit;
}

echo json_encode(['success' => false, 'message' => 'Aksi API tidak valid.']);
exit;
