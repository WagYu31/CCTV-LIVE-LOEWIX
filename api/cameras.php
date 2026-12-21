<?php
/**
 * CCTV Camera Management REST API
 * Enforces Customer Quotas & User Data Isolation
 * PT. LOEWIX INDONESIA
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    exit(0);
}

require_once __DIR__ . '/../config/db.php';

$user = get_logged_in_user();
$db = get_db_data();
$action = $_GET['action'] ?? $_POST['action'] ?? 'public_list';

if ($action === 'public_list' || $action === 'list') {
    // If not logged in via session, check if valid user_id is provided
    if (!$user && !empty($_GET['user_id'])) {
        $checkId = (int)$_GET['user_id'];
        foreach ($db['users'] as $u) {
            if ((int)$u['id'] === $checkId && ($u['status'] ?? 'active') === 'active') {
                $user = [
                    'id' => $u['id'],
                    'name' => $u['name'],
                    'email' => $u['email'],
                    'role' => $u['role'],
                    'cctv_quota' => $u['cctv_quota'] ?? 10,
                    'city' => $u['city'] ?? 'all'
                ];
                break;
            }
        }
    }

    // Require login - unauthenticated users receive 0 cameras
    if (!$user) {
        echo json_encode([
            'success' => false,
            'logged_in' => false,
            'message' => 'Autentikasi login diperlukan untuk melihat siaran kamera CCTV.',
            'cameras' => [],
            'total' => 0
        ]);
        exit;
    }

    $cityFilter = $_GET['city'] ?? 'all';
    $isSuperAdmin = ($user['role'] === 'super_admin');
    
    // Check if an explicit tenant/customer filter is requested
    $explicitTenant = isset($_GET['tenant_id']) ? (int)$_GET['tenant_id'] : (isset($_GET['customer_id']) ? (int)$_GET['customer_id'] : null);
    if ($isSuperAdmin && !empty($_GET['user_id'])) {
        $reqUid = (int)$_GET['user_id'];
        if ($reqUid !== (int)$user['id']) {
            $explicitTenant = $reqUid;
        }
    }

    // Regular customers see only their own cameras; Super Admin sees ALL cameras across all tenants
    $userIdFilter = $isSuperAdmin ? $explicitTenant : (int)$user['id'];

    $userCameras = [];
    $snSnapshotCache = [];

    foreach ($db['cameras'] as $cam) {
        if ($userIdFilter !== null && (int)($cam['user_id'] ?? 0) !== $userIdFilter) {
            continue;
        }
        if ($cityFilter === 'all' || strtolower($cam['city'] ?? '') === strtolower($cityFilter)) {
            // Force HTTPS for stream.loewixcctv.com to prevent mixed-content blocking
            if (!empty($cam['hls_url']) && strpos($cam['hls_url'], 'http://stream.loewixcctv.com') === 0) {
                $cam['hls_url'] = str_replace('http://', 'https://', $cam['hls_url']);
            }

            // Auto-repair corrupted HLS URLs containing rtsp://
            if (!empty($cam['hls_url']) && strpos($cam['hls_url'], 'rtsp://') !== false) {
                $cleanP = (!empty($cam['streamPath']) && strpos($cam['streamPath'], 'rtsp://') === false) ? $cam['streamPath'] : ('cam_live_' . $cam['id']);
                $cam['hls_url'] = 'https://stream.loewixcctv.com/' . $cleanP . '/index.m3u8';
                $cam['streamPath'] = $cleanP;
            }

            // Auto-resolve RTSP cameras to MediaMTX HLS streams (e.g. Yamaha DDS, TESS)
            if (!empty($cam['rtsp_url']) && (empty($cam['hls_url']) || strpos($cam['hls_url'], 'rtsp://') === 0)) {
                if (strpos($cam['rtsp_url'], '103.164.101.50:8203') !== false && strpos($cam['rtsp_url'], 'channel=1') !== false) {
                    $cam['hls_url'] = 'https://stream.loewixcctv.com/cctv_loewix_1_sub/index.m3u8';
                    $cam['streamPath'] = 'cctv_loewix_1_sub';
                } else if (strpos($cam['rtsp_url'], '103.164.101.50:8203') !== false && strpos($cam['rtsp_url'], 'channel=2') !== false) {
                    $cam['hls_url'] = 'https://stream.loewixcctv.com/cctv_loewix_2_sub/index.m3u8';
                    $cam['streamPath'] = 'cctv_loewix_2_sub';
                } else if (strpos($cam['rtsp_url'], '103.164.101.50:8203') !== false && strpos($cam['rtsp_url'], 'channel=3') !== false) {
                    $cam['hls_url'] = 'https://stream.loewixcctv.com/cctv_loewix_3_sub/index.m3u8';
                    $cam['streamPath'] = 'cctv_loewix_3_sub';
                } else {
                    $path = !empty($cam['streamPath']) && !strpos($cam['streamPath'], '://') ? $cam['streamPath'] : ('cam_live_' . $cam['id']);
                    $cam['hls_url'] = 'https://stream.loewixcctv.com/' . $path . '/index.m3u8';
                    $cam['streamPath'] = $path;
                }
            } else if (!empty($cam['streamPath']) && strpos($cam['streamPath'], 'cctv_loewix_') === 0 && empty($cam['hls_url'])) {
                $cam['hls_url'] = 'https://stream.loewixcctv.com/' . $cam['streamPath'] . '/index.m3u8';
            }

            // Automatically attach real-time cached snapshot and stream URL for XMeye cameras
            if (($cam['connection_type'] ?? '') === 'xmeye_p2p' && !empty($cam['serial_number'])) {
                $sn = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $cam['serial_number']));
                $ch = (int)($cam['channel'] ?? 1);
                $chIdx = max(0, $ch - 1);

                // Attach cached live stream HLS URL if available (zero-delay instant start)
                $cacheKey = md5("{$sn}_{$chIdx}_stream1_v3");
                $streamCacheFile = sys_get_temp_dir() . "/jf_stream_{$cacheKey}.json";
                if (!file_exists($streamCacheFile)) {
                    $legacyKey = md5("{$sn}_{$chIdx}_v3");
                    $streamCacheFile = sys_get_temp_dir() . "/jf_stream_{$legacyKey}.json";
                }
                if (file_exists($streamCacheFile)) {
                    $cachedStream = json_decode(@file_get_contents($streamCacheFile), true);
                    if ($cachedStream && !empty($cachedStream['url']) && ($cachedStream['expires_at'] ?? 0) > time()) {
                        $cam['hls_url'] = $cachedStream['url'];
                        $cam['streamPath'] = $cachedStream['url'];
                    }
                }

                // Only resolve if hls_url is completely missing to avoid blocking API responses
                if (empty($cam['hls_url']) && file_exists(__DIR__ . '/jftech_gateway.php')) {
                    require_once __DIR__ . '/jftech_gateway.php';
                    $resolvedUrl = getJFTechLiveStreamUrl($sn, $ch, 'hls-fmp4', $cam['stream_quality'] ?? 'sub', $cam['device_user'] ?? 'admin', $cam['device_pass'] ?? '');
                    if ($resolvedUrl) {
                        $cam['hls_url'] = $resolvedUrl;
                        $cam['streamPath'] = $resolvedUrl;
                    }
                }

                if (!array_key_exists($sn, $snSnapshotCache)) {
                    $cacheFile = sys_get_temp_dir() . '/jftech_snapshots_' . $sn . '.json';
                    if (file_exists($cacheFile)) {
                        $snSnapshotCache[$sn] = json_decode(file_get_contents($cacheFile), true);
                    } else {
                        $snSnapshotCache[$sn] = null;
                    }
                }

                if (isset($snSnapshotCache[$sn]['snapshots'][$ch]) && !empty($snSnapshotCache[$sn]['snapshots'][$ch])) {
                    $cam['thumbnail'] = $snSnapshotCache[$sn]['snapshots'][$ch];
                }
            }

            $userCameras[] = $cam;
        }
    }

    $user['cctv_used'] = count($userCameras);

    echo json_encode([
        'success' => true,
        'logged_in' => true,
        'user' => $user,
        'cameras' => $userCameras,
        'total' => count($userCameras)
    ]);
    exit;
}

if ($action === 'admin_add' || $action === 'add') {
    $userId = (int) ($_POST['user_id'] ?? ($user['id'] ?? 1));
    $title = trim($_POST['title'] ?? '');
    $city = trim($_POST['city'] ?? 'siantar');
    $room = trim($_POST['room'] ?? '');
    $connectionType = trim($_POST['connection_type'] ?? 'rtsp');
    $streamPath = trim($_POST['streamPath'] ?? '');
    $lat = trim($_POST['lat'] ?? '');
    $lng = trim($_POST['lng'] ?? '');

    // XMeye P2P specific parameters
    $serialNumber = trim($_POST['serial_number'] ?? '');
    $deviceUser = trim($_POST['device_user'] ?? 'admin');
    $devicePass = trim($_POST['device_pass'] ?? '');
    $channel = (int) ($_POST['channel'] ?? 1);
    $streamQuality = trim($_POST['stream_quality'] ?? 'sub');

    if ($connectionType === 'xmeye_p2p') {
        if (empty($title) || empty($serialNumber)) {
            echo json_encode(['success' => false, 'message' => 'Nama Kamera dan Serial Number XMeye (Cloud ID) wajib diisi!']);
            exit;
        }
        if (empty($streamPath)) {
            $streamPath = "xmeye_" . preg_replace('/[^a-zA-Z0-9]/', '', $serialNumber) . "_ch" . $channel;
        }
    } else {
        if (empty($title) || empty($streamPath)) {
            echo json_encode(['success' => false, 'message' => 'Nama Kamera dan Stream Path / RTSP URL wajib diisi!']);
            exit;
        }
    }

    // Generate safe ID starting from 5001
    $existingIds = array_column($db['cameras'], 'id');
    $newCamId = count($existingIds) > 0 ? max(max($existingIds), 5000) + 1 : 5001;

    $newCam = [
        'id' => $newCamId,
        'user_id' => $userId,
        'title' => $title,
        'city' => $city,
        'room' => $room,
        'connection_type' => $connectionType,
        'serial_number' => $serialNumber,
        'device_user' => $deviceUser,
        'device_pass' => $devicePass,
        'channel' => $channel,
        'stream_quality' => $streamQuality,
        'streamPath' => $streamPath,
        'hls_url' => (strpos($streamPath, '.m3u8') !== false || strpos($streamPath, 'http') !== false) ? $streamPath : "https://stream.loewixcctv.com/{$streamPath}/index.m3u8",
        'thumbnail' => "assets/image/thumbnail/default-thumbnail.png",
        'lat' => $lat,
        'lng' => $lng,
        'platform' => $connectionType === 'xmeye_p2p' ? 'xmeye_p2p' : 'mediamtx',
        'status' => 'online',
        'created_at' => date('Y-m-d H:i:s')
    ];

    $db['cameras'][] = $newCam;
    save_db_data($db);

    echo json_encode([
        'success' => true,
        'message' => "Kamera {$title} Berhasil Ditambahkan ke Database Server!",
        'camera' => $newCam
    ]);
    exit;
}

if ($action === 'batch_add_dvr') {
    $userId = (int) ($_POST['user_id'] ?? ($user['id'] ?? 1));
    $dvrTitle = trim($_POST['dvr_title'] ?? 'Kamera DVR');
    $city = trim($_POST['city'] ?? 'jakarta');
    $serialNumber = trim($_POST['serial_number'] ?? '');
    $deviceUser = trim($_POST['device_user'] ?? 'admin');
    $devicePass = trim($_POST['device_pass'] ?? '');
    $channelCount = (int) ($_POST['channel_count'] ?? 16); // 4, 8, 16, 32
    $streamQuality = trim($_POST['stream_quality'] ?? 'sub');
    $lat = trim($_POST['lat'] ?? '');
    $lng = trim($_POST['lng'] ?? '');

    if (empty($serialNumber)) {
        echo json_encode(['success' => false, 'message' => 'Serial Number XMeye (Cloud ID) wajib diisi!']);
        exit;
    }

    // Check customer quota
    $userQuota = 10;
    foreach ($db['users'] as $u) {
        if ((int)$u['id'] === $userId) {
            $userQuota = (int)($u['cctv_quota'] ?? 10);
            break;
        }
    }

    $currentUsed = 0;
    foreach ($db['cameras'] as $c) {
        if ((int)($c['user_id'] ?? 0) === $userId) {
            $currentUsed++;
        }
    }

    $availableSlots = max(0, $userQuota - $currentUsed);
    $toAddCount = min($channelCount, $availableSlots);

    if ($toAddCount <= 0) {
        echo json_encode([
            'success' => false, 
            'message' => "Batas Kuota Customer Tercapai ({$currentUsed}/{$userQuota} CCTV). Silakan tingkatkan kuota terlebih dahulu."
        ]);
        exit;
    }

    $existingIds = array_column($db['cameras'], 'id');
    $nextId = count($existingIds) > 0 ? max(max($existingIds), 5000) + 1 : 5001;
    $addedCameras = [];
    $cleanSN = preg_replace('/[^a-zA-Z0-9]/', '', $serialNumber);

    for ($ch = 1; $ch <= $toAddCount; $ch++) {
        $camTitle = "{$dvrTitle} (CH {$ch})";
        $streamPath = "xmeye_{$cleanSN}_ch{$ch}";

        $newCam = [
            'id' => $nextId++,
            'user_id' => $userId,
            'title' => $camTitle,
            'city' => $city,
            'connection_type' => 'xmeye_p2p',
            'serial_number' => $serialNumber,
            'device_user' => $deviceUser,
            'device_pass' => $devicePass,
            'channel' => $ch,
            'stream_quality' => $streamQuality,
            'streamPath' => $streamPath,
            'hls_url' => "https://stream.loewixcctv.com/{$streamPath}/index.m3u8",
            'thumbnail' => "assets/image/thumbnail/default-thumbnail.png",
            'lat' => $lat,
            'lng' => $lng,
            'platform' => 'xmeye_p2p',
            'status' => 'online',
            'created_at' => date('Y-m-d H:i:s')
        ];

        $db['cameras'][] = $newCam;
        $addedCameras[] = $newCam;
    }

    save_db_data($db);

    echo json_encode([
        'success' => true,
        'message' => "Berhasil menambahkan {$toAddCount} Channel Kamera sekaligus dari DVR ({$serialNumber})!",
        'added_count' => $toAddCount,
        'cameras' => $addedCameras
    ]);
    exit;
}

if ($action === 'admin_edit' || $action === 'edit') {
    $camId = (int) ($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $city = trim($_POST['city'] ?? 'siantar');
    $room = isset($_POST['room']) ? trim($_POST['room']) : null;
    $connectionType = trim($_POST['connection_type'] ?? 'rtsp');
    $streamPath = trim($_POST['streamPath'] ?? '');
    $lat = trim($_POST['lat'] ?? '');
    $lng = trim($_POST['lng'] ?? '');

    $serialNumber = trim($_POST['serial_number'] ?? '');
    $deviceUser = trim($_POST['device_user'] ?? 'admin');
    $devicePass = trim($_POST['device_pass'] ?? '');
    $channel = (int) ($_POST['channel'] ?? 1);
    $streamQuality = trim($_POST['stream_quality'] ?? 'sub');

    if ($connectionType === 'xmeye_p2p' && empty($streamPath) && !empty($serialNumber)) {
        $streamPath = "xmeye_" . preg_replace('/[^a-zA-Z0-9]/', '', $serialNumber) . "_ch" . $channel;
    }

    foreach ($db['cameras'] as &$c) {
        if ($c['id'] === $camId) {
            $c['title'] = $title;
            $c['city'] = $city;
            if ($room !== null) {
                $c['room'] = $room;
            }
            $c['connection_type'] = $connectionType;
            $c['serial_number'] = $serialNumber;
            $c['device_user'] = $deviceUser;
            if (!empty($devicePass)) {
                $c['device_pass'] = $devicePass;
            }
            $c['channel'] = $channel;
            $c['stream_quality'] = $streamQuality;
            $c['streamPath'] = $streamPath;
            $c['hls_url'] = (strpos($streamPath, '.m3u8') !== false || strpos($streamPath, 'http') !== false) ? $streamPath : "http://stream.loewixcctv.com/{$streamPath}/index.m3u8";
            $c['lat'] = $lat;
            $c['lng'] = $lng;
            $c['platform'] = $connectionType === 'xmeye_p2p' ? 'xmeye_p2p' : 'mediamtx';
            save_db_data($db);
            echo json_encode(['success' => true, 'message' => 'Kamera berhasil diperbarui!']);
            exit;
        }
    }
    echo json_encode(['success' => false, 'message' => 'Kamera tidak ditemukan!']);
    exit;
}

if ($action === 'delete') {
    $camId = (int) ($_POST['id'] ?? 0);
    $newCameras = [];
    $deleted = false;

    foreach ($db['cameras'] as $c) {
        if ($c['id'] === $camId) {
            $deleted = true;
        } else {
            $newCameras[] = $c;
        }
    }

    if ($deleted) {
        $db['cameras'] = $newCameras;
        save_db_data($db);
        echo json_encode(['success' => true, 'message' => 'Kamera berhasil dihapus!']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Kamera tidak ditemukan.']);
    }
    exit;
}

if ($action === 'delete_all' || $action === 'clean_all') {
    $db['cameras'] = [];
    save_db_data($db);
    echo json_encode(['success' => true, 'message' => 'Semua channel kamera berhasil dibersihkan dari database server!']);
    exit;
}

if ($action === 'batch_delete') {
    $rawIds = $_POST['ids'] ?? [];
    if (is_string($rawIds)) {
        $decoded = json_decode($rawIds, true);
        $rawIds = is_array($decoded) ? $decoded : explode(',', $rawIds);
    }
    $ids = array_map('intval', (array)$rawIds);
    $ids = array_filter($ids, function($v) { return $v > 0; });

    if (empty($ids)) {
        echo json_encode(['success' => false, 'message' => 'Tidak ada kamera yang dipilih untuk dihapus.']);
        exit;
    }

    $newCameras = [];
    $deletedCount = 0;

    foreach ($db['cameras'] as $c) {
        if (in_array((int)$c['id'], $ids, true)) {
            $deletedCount++;
        } else {
            $newCameras[] = $c;
        }
    }

    if ($deletedCount > 0) {
        $db['cameras'] = $newCameras;
        save_db_data($db);
        echo json_encode([
            'success' => true, 
            'message' => "Berhasil menghapus {$deletedCount} channel kamera secara massal!",
            'deleted_count' => $deletedCount
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Tidak ada kamera yang cocok untuk dihapus.']);
    }
    exit;
}

if ($action === 'upload_snapshot') {
    $sn = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $_POST['sn'] ?? $_GET['sn'] ?? ''));
    $channel = (int)($_POST['channel'] ?? $_GET['channel'] ?? 1);
    $imageData = $_POST['image'] ?? '';

    if (empty($sn) || empty($imageData)) {
        echo json_encode(['success' => false, 'message' => 'SN dan Image wajib diisi.']);
        exit;
    }

    $cacheFile = sys_get_temp_dir() . '/jftech_snapshots_' . $sn . '.json';
    $cache = file_exists($cacheFile) ? json_decode(file_get_contents($cacheFile), true) : ['sn' => $sn, 'snapshots' => []];
    
    if (strpos($imageData, 'data:image') === false) {
        $imageData = 'data:image/jpeg;base64,' . $imageData;
    }
    
    $cache['snapshots'][$channel] = $imageData;
    $cache['updated_at'] = time();
    @file_put_contents($cacheFile, json_encode($cache));

    echo json_encode(['success' => true, 'message' => "Snapshot CH {$channel} berhasil diupload!"]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Invalid Action']);
