<?php
/**
 * Loewix AI Vision Analytics Suite API
 * Real-Time Face Recognition & ANPR (Automatic Number Plate Recognition)
 * PT. LOEWIX INDONESIA
 */

error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', '0');

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(200);
    exit;
}

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/../config/db.php';

$action = $_GET['action'] ?? ($_POST['action'] ?? 'get_ai_data');
$db = get_db_data();
$user = get_logged_in_user();
if (!$user && !empty($_REQUEST['user_id'])) {
    $reqUserId = (int)$_REQUEST['user_id'];
    if (isset($db['users']) && is_array($db['users'])) {
        foreach ($db['users'] as $u) {
            if ((int)$u['id'] === $reqUserId && ($u['status'] ?? 'active') === 'active') {
                $user = $u;
                break;
            }
        }
    }
}

// Initialize AI collections in db if not present
if (!isset($db['ai_faces']) || !is_array($db['ai_faces'])) {
    $db['ai_faces'] = [];
}

if (!isset($db['ai_plates']) || !is_array($db['ai_plates'])) {
    $db['ai_plates'] = [
        [
            'id' => 1,
            'user_id' => 3,
            'plate_number' => 'B 1234 YMH',
            'owner_name' => 'Bambang Supriyanto',
            'vehicle_type' => 'car', // car, motorcycle, truck
            'vehicle_model' => 'Toyota Alphard Hitam',
            'category' => 'vip', // vip, employee, resident, guest, blacklist
            'notes' => 'Slot Parkir VIP A-01',
            'created_at' => '2026-08-20 10:05:00'
        ],
        [
            'id' => 2,
            'user_id' => 3,
            'plate_number' => 'B 5678 DDS',
            'owner_name' => 'Operasional Kantor Yamaha',
            'vehicle_type' => 'car',
            'vehicle_model' => 'Toyota Innova Zenix Putih',
            'category' => 'employee',
            'notes' => 'Kendaraan Dinas Pool',
            'created_at' => '2026-08-22 09:00:00'
        ],
        [
            'id' => 3,
            'user_id' => 3,
            'plate_number' => 'B 9999 DPO',
            'owner_name' => 'Plat Dicurigai',
            'vehicle_type' => 'motorcycle',
            'vehicle_model' => 'Honda Beat Hitam',
            'category' => 'blacklist',
            'notes' => 'Telah 2x melakukan pengintaian tanpa izin',
            'created_at' => '2026-08-26 15:40:00'
        ]
    ];
}

if (!isset($db['ai_logs']) || !is_array($db['ai_logs'])) {
    $db['ai_logs'] = [
        [
            'id' => 1,
            'user_id' => 3,
            'type' => 'face', // face | anpr
            'camera_id' => 5002,
            'camera_title' => 'CAM LOEWIX JAKARTA 1 - LOBBY UTAMA',
            'label' => 'Bambang Supriyanto',
            'category' => 'vip',
            'confidence' => 96.8,
            'snapshot' => '',
            'details' => 'Terdeteksi di Lobby Utama • Akses Gate Terbuka Otomatis',
            'timestamp' => date('Y-m-d H:i:s', strtotime('-15 minutes'))
        ],
        [
            'id' => 2,
            'user_id' => 3,
            'type' => 'anpr',
            'camera_id' => 5002,
            'camera_title' => 'CAM LOEWIX GATE MASUK',
            'label' => 'B 1234 YMH',
            'category' => 'vip',
            'confidence' => 98.4,
            'snapshot' => '',
            'details' => 'Toyota Alphard Hitam • Palang Pintu Masuk Otomatis Buka',
            'timestamp' => date('Y-m-d H:i:s', strtotime('-18 minutes'))
        ],
        [
            'id' => 3,
            'user_id' => 3,
            'type' => 'anpr',
            'camera_id' => 5002,
            'camera_title' => 'CAM LOEWIX GATE MASUK',
            'label' => 'B 5678 DDS',
            'category' => 'employee',
            'confidence' => 97.2,
            'snapshot' => '',
            'details' => 'Toyota Innova Zenix Putih • Masuk Area Parkir Karyawan',
            'timestamp' => date('Y-m-d H:i:s', strtotime('-45 minutes'))
        ]
    ];
}

if (!isset($db['ai_settings']) || !is_array($db['ai_settings'])) {
    $db['ai_settings'] = [
        'face_recognition_enabled' => true,
        'anpr_enabled' => true,
        'sound_alert_enabled' => true,
        'auto_gate_trigger' => true,
        'min_confidence_face' => 85,
        'min_confidence_anpr' => 80,
        'auto_visitor_enabled' => true,
        'auto_visitor_cooldown_sec' => 5,
        'room_dedup_window_sec' => 60
    ];
} else {
    if (!array_key_exists('auto_visitor_enabled', $db['ai_settings'])) {
        $db['ai_settings']['auto_visitor_enabled'] = true;
    }
    if (!array_key_exists('auto_visitor_cooldown_sec', $db['ai_settings'])) {
        $db['ai_settings']['auto_visitor_cooldown_sec'] = 5;
    }
    if (!array_key_exists('room_dedup_window_sec', $db['ai_settings'])) {
        $db['ai_settings']['room_dedup_window_sec'] = 60;
    }
}

function callFastApiJson($endpoint, $payload = null, $timeoutSec = 4) {
    $aiBaseUrl = rtrim(getenv('LOEWIX_AI_URL') ?: 'http://127.0.0.1:5050', '/');
    $url = $aiBaseUrl . '/' . ltrim($endpoint, '/');
    if (!function_exists('curl_init')) return null;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 1);
    curl_setopt($ch, CURLOPT_TIMEOUT, $timeoutSec);
    if ($payload !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json', 'Accept: application/json']);
    } else {
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Accept: application/json']);
    }
    $res = curl_exec($ch);
    $err = curl_error($ch);
    if (is_resource($ch)) @curl_close($ch);
    if ($err || !$res) return null;
    $dec = json_decode($res, true);
    return is_array($dec) ? $dec : null;
}

function isPhotoMissingOnDisk($val) {
    $v = trim((string)$val);
    if ($v === '' || $v === 'assets/image/avatar-default.png') return true;
    if (str_starts_with($v, 'data:') || str_starts_with($v, 'http://') || str_starts_with($v, 'https://')) return false;
    $root = realpath(__DIR__ . '/..');
    return !($root && is_file($root . '/' . ltrim($v, '/')));
}

function generateUniqueProfileId($profiles, $category) {
    $cat = strtolower(trim((string)$category));
    $prefix = ($cat === 'vip') ? 'VIP' : (($cat === 'blacklist') ? 'BLK' : (($cat === 'guest') ? 'GST' : 'EMP'));
    $existing = [];
    foreach ($profiles as $vp) {
        $existing[strtoupper(trim((string)($vp['id'] ?? '')))] = true;
    }
    for ($try = 0; $try < 50; $try++) {
        $cand = $prefix . '-' . date('Ymd') . '-' . sprintf('%03d', random_int(100, 999));
        if (!isset($existing[$cand])) return $cand;
    }
    return $prefix . '-' . date('YmdHis');
}

function mergeVisitorProfilesInDb(&$db, $sourceCodes, $targetName, $targetCategory = 'employee', $roleTitle = 'Tamu Terdaftar', $preferredPhoto = '') {
    $targetName = trim((string)$targetName);
    if ($targetName === '' || !isset($db['visitor_profiles']) || !is_array($db['visitor_profiles'])) {
        return ['changed' => false, 'merged_codes' => [], 'target_id' => '', 'total_visits' => 0];
    }
    $targetUp = strtoupper($targetName);
    $isAnonTarget = str_starts_with($targetUp, 'VIS-');

    $cleanSources = [];
    foreach ((array)$sourceCodes as $sc) {
        $c = strtoupper(trim((string)$sc));
        if ($c !== '' && (!$isAnonTarget || $c !== $targetUp)) {
            $cleanSources[$c] = true;
        }
    }
    if (empty($cleanSources)) {
        return ['changed' => false, 'merged_codes' => [], 'target_id' => '', 'total_visits' => 0];
    }

    // Find matching source profile indices and any existing target profile index
    $sourceIndices = [];
    $targetIdx = -1;
    foreach ($db['visitor_profiles'] as $idx => $vp) {
        $vpIdUp = strtoupper(trim((string)($vp['id'] ?? '')));
        $vpName = trim((string)($vp['name'] ?? ''));
        if ($isAnonTarget) {
            if ($vpIdUp === $targetUp) $targetIdx = $idx;
            elseif (isset($cleanSources[$vpIdUp])) $sourceIndices[] = $idx;
        } else {
            if (isset($cleanSources[$vpIdUp])) {
                $sourceIndices[] = $idx;
            } elseif ($targetIdx < 0 && strcasecmp($vpName, $targetName) === 0) {
                $targetIdx = $idx;
            }
        }
    }

    if (empty($sourceIndices)) {
        return ['changed' => false, 'merged_codes' => [], 'target_id' => '', 'total_visits' => 0];
    }

    // Sort source indices by highest total_visits desc so the richest profile becomes primary if creating target
    usort($sourceIndices, function($a, $b) use ($db) {
        return intval($db['visitor_profiles'][$b]['total_visits'] ?? 0) <=> intval($db['visitor_profiles'][$a]['total_visits'] ?? 0);
    });

    $mergedCodes = [];
    $oldIdsToRewrite = [];
    $oldNamesToRewrite = [];
    $dropIndices = [];

    if ($targetIdx < 0) {
        $targetIdx = array_shift($sourceIndices);
        $origCode = strtoupper(trim((string)($db['visitor_profiles'][$targetIdx]['id'] ?? '')));
        $origName = trim((string)($db['visitor_profiles'][$targetIdx]['name'] ?? ''));
        if ($origCode !== '') {
            $mergedCodes[] = $origCode;
            $oldIdsToRewrite[$origCode] = true;
        }
        if ($origName !== '') $oldNamesToRewrite[strtolower($origName)] = true;

        $t = &$db['visitor_profiles'][$targetIdx];
        if ($isAnonTarget) {
            $t['id'] = $targetUp;
            $t['name'] = $targetUp;
            $t['is_auto_visitor'] = true;
        } else {
            $t['id'] = generateUniqueProfileId($db['visitor_profiles'], $targetCategory);
            $t['name'] = $targetName;
            $t['category'] = $targetCategory ?: 'employee';
            $t['role_title'] = $roleTitle ?: 'Tamu Terdaftar';
            $t['is_auto_visitor'] = false;
            $prevFrom = array_filter(array_map('trim', explode(',', (string)($t['promoted_from'] ?? ''))));
            if ($origCode !== '' && !in_array($origCode, $prevFrom, true)) $prevFrom[] = $origCode;
            $t['promoted_from'] = implode(', ', $prevFrom);
            $t['notes'] = 'Digabung otomatis dari ' . implode(', ', $prevFrom);
        }
        unset($t);
    }

    $t = &$db['visitor_profiles'][$targetIdx];
    if (!isset($t['daily_visits']) || !is_array($t['daily_visits'])) $t['daily_visits'] = [];
    if (!$isAnonTarget) {
        $t['name'] = $targetName;
        if ($targetCategory !== '' && $targetCategory !== 'stranger') $t['category'] = $targetCategory;
        if ($roleTitle !== '') $t['role_title'] = $roleTitle;
        $t['is_auto_visitor'] = false;
    }

    foreach ($sourceIndices as $sIdx) {
        $src = $db['visitor_profiles'][$sIdx];
        $sCode = strtoupper(trim((string)($src['id'] ?? '')));
        $sName = trim((string)($src['name'] ?? ''));
        if ($sCode !== '') {
            $mergedCodes[] = $sCode;
            $oldIdsToRewrite[$sCode] = true;
        }
        if ($sName !== '') $oldNamesToRewrite[strtolower($sName)] = true;

        $t['total_visits'] = intval($t['total_visits'] ?? 0) + intval($src['total_visits'] ?? 0);
        if (isset($src['daily_visits']) && is_array($src['daily_visits'])) {
            foreach ($src['daily_visits'] as $d => $cnt) {
                $t['daily_visits'][$d] = intval($t['daily_visits'][$d] ?? 0) + intval($cnt);
            }
        }
        $sf = trim((string)($src['first_seen'] ?? ''));
        $tf = trim((string)($t['first_seen'] ?? ''));
        if ($sf !== '' && ($tf === '' || $sf < $tf)) $t['first_seen'] = $sf;

        $sl = trim((string)($src['last_seen'] ?? ''));
        $tl = trim((string)($t['last_seen'] ?? ''));
        if ($sl !== '' && ($tl === '' || $sl > $tl)) {
            $t['last_seen'] = $sl;
            if (!empty($src['last_camera_id'])) $t['last_camera_id'] = $src['last_camera_id'];
        }
        if (isPhotoMissingOnDisk($t['photo'] ?? '') && !isPhotoMissingOnDisk($src['photo'] ?? '')) {
            $t['photo'] = $src['photo'];
        }
        if ($sCode !== '') {
            $prevFrom = array_filter(array_map('trim', explode(',', (string)($t['promoted_from'] ?? ''))));
            if (!in_array($sCode, $prevFrom, true)) $prevFrom[] = $sCode;
            $t['promoted_from'] = implode(', ', $prevFrom);
            if (!$isAnonTarget) {
                $t['notes'] = 'Digabung otomatis dari ' . implode(', ', $prevFrom);
            } else {
                $t['notes'] = 'Digabung manual dari ' . implode(', ', $prevFrom);
            }
        }
        $dropIndices[$sIdx] = true;
    }

    if (isPhotoMissingOnDisk($t['photo'] ?? '') && !isPhotoMissingOnDisk($preferredPhoto)) {
        $t['photo'] = $preferredPhoto;
    }
    $targetId = (string)$t['id'];
    $targetCatFinal = (string)($t['category'] ?? ($isAnonTarget ? 'stranger' : 'employee'));
    $totalVisits = intval($t['total_visits'] ?? 0);
    unset($t);

    if (!empty($dropIndices)) {
        $newProfiles = [];
        foreach ($db['visitor_profiles'] as $idx => $vp) {
            if (!isset($dropIndices[$idx])) $newProfiles[] = $vp;
        }
        $db['visitor_profiles'] = $newProfiles;
    }

    if (isset($db['ai_logs']) && is_array($db['ai_logs'])) {
        foreach ($db['ai_logs'] as &$l) {
            $lVidUp = strtoupper(trim((string)($l['visitor_id'] ?? '')));
            $lLblLow = strtolower(trim((string)($l['label'] ?? '')));
            if (($lVidUp !== '' && isset($oldIdsToRewrite[$lVidUp])) || ($lLblLow !== '' && isset($oldNamesToRewrite[$lLblLow]))) {
                $l['visitor_id'] = $targetId;
                $l['label'] = $targetName;
                $l['category'] = $targetCatFinal;
            }
        }
        unset($l);
    }

    $mergedCodes = array_values(array_unique($mergedCodes));
    return [
        'changed' => true,
        'merged_codes' => $mergedCodes,
        'target_id' => $targetId,
        'total_visits' => $totalVisits
    ];
}

function resolvePhotoToDataUri($val) {
    $v = trim((string)$val);
    if ($v === '' || $v === 'assets/image/avatar-default.png') return '';
    if (str_starts_with($v, 'data:image')) return $v;
    if (str_starts_with($v, 'http://') || str_starts_with($v, 'https://')) return '';
    $root = realpath(__DIR__ . '/..');
    $abs = $root ? realpath($root . '/' . ltrim($v, '/')) : false;
    if (!$abs || !is_file($abs) || !str_starts_with($abs, $root . DIRECTORY_SEPARATOR)) return '';
    $bin = @file_get_contents($abs);
    if ($bin === false || $bin === '') return '';
    $mime = str_ends_with(strtolower($abs), '.png') ? 'image/png' : 'image/jpeg';
    return 'data:' . $mime . ';base64,' . base64_encode($bin);
}

function isRealPersonName($name) {
    $n = trim((string)$name);
    if ($n === '' || str_starts_with(strtoupper($n), 'VIS-')) return false;
    return !in_array(strtolower($n), ['stranger', 'tamu', 'pengunjung', 'unknown', 'orang (pengunjung)'], true);
}

/**
 * Make sure a named person exists in ai_faces (+ FastAPI FAISS). Tries profile photo (file OR base64),
 * then the newest high-confidence snapshot files in ai_logs. Returns ['registered' => bool, 'created' => bool].
 */
function ensureRegisteredFaceForName(&$db, $name, $category, $roleTitle, $notes, $visitorIds = [], $extraPhotos = []) {
    global $userId;
    $name = trim((string)$name);
    if (!isRealPersonName($name)) return ['registered' => false, 'created' => false];
    if (!isset($db['ai_faces']) || !is_array($db['ai_faces'])) $db['ai_faces'] = [];
    foreach ($db['ai_faces'] as $af) {
        if (strcasecmp(trim((string)($af['name'] ?? '')), $name) === 0) {
            return ['registered' => true, 'created' => false];
        }
    }

    $cands = [];
    foreach ((array)$extraPhotos as $ep) { if (!empty($ep)) $cands[] = $ep; }
    $vidMap = [];
    foreach ((array)$visitorIds as $vid) {
        $vu = strtoupper(trim((string)$vid));
        if ($vu !== '') $vidMap[$vu] = true;
    }
    foreach (($db['visitor_profiles'] ?? []) as $vp) {
        $vu = strtoupper(trim((string)($vp['id'] ?? '')));
        if (isset($vidMap[$vu]) || strcasecmp(trim((string)($vp['name'] ?? '')), $name) === 0) {
            if (!empty($vp['photo'])) $cands[] = $vp['photo'];
            if (!empty($vp['last_snapshot'])) $cands[] = $vp['last_snapshot'];
        }
    }
    $logCount = 0;
    foreach (($db['ai_logs'] ?? []) as $l) {
        $lv = strtoupper(trim((string)($l['visitor_id'] ?? '')));
        if (!(isset($vidMap[$lv]) || strcasecmp(trim((string)($l['label'] ?? '')), $name) === 0)) continue;
        if (floatval($l['confidence'] ?? 0) < 88 || empty($l['snapshot'])) continue;
        $cands[] = $l['snapshot'];
        if (++$logCount >= 12) break;
    }

    $photoB64 = '';
    foreach ($cands as $c) {
        $photoB64 = resolvePhotoToDataUri($c);
        if ($photoB64 !== '') break;
    }
    if ($photoB64 === '') return ['registered' => false, 'created' => false];

    $cat = (trim((string)$category) === '' || strtolower($category) === 'stranger') ? 'guest' : $category;
    $photoCopy = $photoB64;
    syncFaceToDeepFaceDB($name, $photoCopy, $cat, $notes);
    $existingIds = array_column($db['ai_faces'], 'id');
    $newFaceId = count($existingIds) > 0 ? max($existingIds) + 1 : 1;
    $db['ai_faces'][] = [
        'id' => $newFaceId,
        'user_id' => $userId ?? 1,
        'name' => $name,
        'category' => $cat,
        'role_title' => $roleTitle ?: (($cat === 'vip') ? 'VIP / Member' : (($cat === 'blacklist') ? 'Waspada' : (($cat === 'employee') ? 'Staff' : 'Tamu Resmi'))),
        'photo' => $photoCopy,
        'descriptor' => null,
        'descriptors' => [],
        'notes' => $notes ?: 'Didaftarkan otomatis dari riwayat CCTV',
        'created_at' => date('Y-m-d H:i:s')
    ];
    syncEncodingJSON($name, null, $cat, $roleTitle ?: 'Member', $photoCopy);
    return ['registered' => true, 'created' => true];
}

/**
 * Heal duplicate cards that carry the SAME real name (e.g. "PRISKA" KARYAWAN VIS-001 + "PRISKA" VIP VIP-...),
 * merge them into one profile with a proper non-VIS ID and the category from ai_faces.
 */
function consolidateDuplicateNamedProfiles(&$db) {
    if (!isset($db['visitor_profiles']) || !is_array($db['visitor_profiles'])) return [];
    $faceInfo = [];
    foreach (($db['ai_faces'] ?? []) as $af) {
        $low = strtolower(trim((string)($af['name'] ?? '')));
        if ($low !== '') $faceInfo[$low] = $af;
    }
    $groups = [];
    foreach ($db['visitor_profiles'] as $idx => $vp) {
        $nm = trim((string)($vp['name'] ?? ''));
        if (!isRealPersonName($nm)) continue;
        $groups[strtolower($nm)][] = $idx;
    }

    $healed = [];
    foreach ($groups as $low => $idxs) {
        $hasVisId = false;
        foreach ($idxs as $i) {
            if (str_starts_with(strtoupper((string)($db['visitor_profiles'][$i]['id'] ?? '')), 'VIS-')) $hasVisId = true;
        }
        if (count($idxs) < 2 && !$hasVisId) continue;

        // Keep: prefer a registered (non-VIS) ID, then highest visit count
        usort($idxs, function($a, $b) use ($db) {
            $pa = $db['visitor_profiles'][$a];
            $pb = $db['visitor_profiles'][$b];
            $va = str_starts_with(strtoupper((string)($pa['id'] ?? '')), 'VIS-') ? 0 : 1;
            $vb = str_starts_with(strtoupper((string)($pb['id'] ?? '')), 'VIS-') ? 0 : 1;
            if ($va !== $vb) return $vb <=> $va;
            return intval($pb['total_visits'] ?? 0) <=> intval($pa['total_visits'] ?? 0);
        });
        $keep = $db['visitor_profiles'][$idxs[0]];
        $name = trim((string)$keep['name']);
        $fi = $faceInfo[$low] ?? null;
        $cat = $fi ? (string)($fi['category'] ?? 'employee') : ((string)($keep['category'] ?? '') !== '' && strtolower((string)$keep['category']) !== 'stranger' ? (string)$keep['category'] : 'guest');
        $role = $fi ? (string)($fi['role_title'] ?? '') : (string)($keep['role_title'] ?? '');

        $otherIds = [];
        $visCodes = [];
        foreach ($idxs as $k => $i) {
            $pid = strtoupper(trim((string)($db['visitor_profiles'][$i]['id'] ?? '')));
            if (str_starts_with($pid, 'VIS-')) $visCodes[] = $pid;
            if ($k > 0 && $pid !== '') $otherIds[] = $pid;
        }
        if (!empty($otherIds)) {
            mergeVisitorProfilesInDb($db, $otherIds, $name, $cat, $role, '');
        }

        // Re-ID the surviving named card if it still carries an anonymous VIS-xxx ID
        foreach ($db['visitor_profiles'] as &$vp) {
            if (strcasecmp(trim((string)($vp['name'] ?? '')), $name) !== 0) continue;
            $oldId = strtoupper(trim((string)($vp['id'] ?? '')));
            $vp['category'] = $cat;
            if ($role !== '') $vp['role_title'] = $role;
            $vp['is_auto_visitor'] = false;
            if (str_starts_with($oldId, 'VIS-')) {
                $newId = generateUniqueProfileId($db['visitor_profiles'], $cat);
                $vp['id'] = $newId;
                $prevFrom = array_filter(array_map('trim', explode(',', (string)($vp['promoted_from'] ?? ''))));
                if (!in_array($oldId, $prevFrom, true)) $prevFrom[] = $oldId;
                $vp['promoted_from'] = implode(', ', $prevFrom);
                $vp['notes'] = 'Digabung otomatis dari ' . implode(', ', $prevFrom);
                if (isset($db['ai_logs']) && is_array($db['ai_logs'])) {
                    foreach ($db['ai_logs'] as &$l) {
                        if (strtoupper(trim((string)($l['visitor_id'] ?? ''))) === $oldId) {
                            $l['visitor_id'] = $newId;
                            $l['label'] = $name;
                            $l['category'] = $cat;
                        }
                    }
                    unset($l);
                }
            }
            break;
        }
        unset($vp);

        // Align category on all of this person's logs
        if (isset($db['ai_logs']) && is_array($db['ai_logs'])) {
            foreach ($db['ai_logs'] as &$l) {
                if (strcasecmp(trim((string)($l['label'] ?? '')), $name) === 0) $l['category'] = $cat;
            }
            unset($l);
        }

        if (!empty($visCodes)) {
            callFastApiJson('/api/v1/visitors/auto/promote-batch', [
                'visitor_codes' => $visCodes,
                'promoted_to_name' => $name,
                'copy_snapshots_to_face' => false
            ], 10);
        }
        $healed[] = $name . (count($idxs) > 1 ? ' (' . count($idxs) . ' kartu)' : '');
    }
    return $healed;
}

function syncMergedVisitorsFromFastApi(&$db, $runDedup = false) {
    $stampFile = __DIR__ . '/../data/.vis_merge_sync.ts';
    $now = time();
    if (!$runDedup && is_file($stampFile)) {
        $last = (int)@file_get_contents($stampFile);
        if (($now - $last) < 20) {
            return ['changed' => false, 'merged_count' => 0, 'merged_pairs' => []];
        }
    }
    @file_put_contents($stampFile, (string)$now);

    // Always heal duplicate same-name cards (works even if AI Engine is busy/unreachable)
    $healedNames = consolidateDuplicateNamedProfiles($db);
    if (!empty($healedNames)) {
        save_db_data($db);
    }

    $res = $runDedup
        ? callFastApiJson('/api/v1/visitors/auto/merge-duplicates', [], 10)
        : callFastApiJson('/api/v1/visitors/auto/merged-map', null, 2);

    if (!$res || empty($res['success'])) {
        return [
            'changed' => !empty($healedNames),
            'merged_count' => count($healedNames),
            'merged_pairs' => array_map(function($h) { return "kartu ganda {$h}"; }, $healedNames),
            'ai_unreachable' => true
        ];
    }

    $changed = !empty($healedNames);
    $appliedPairs = array_map(function($h) { return "kartu ganda {$h}"; }, $healedNames);

    // 1. Merge anonymous duplicate VIS-xxx -> keep VIS-xxx
    $mergedInto = is_array($res['merged_into'] ?? null) ? $res['merged_into'] : [];
    $byKeep = [];
    foreach ($mergedInto as $dup => $keep) {
        $byKeep[strtoupper((string)$keep)][] = strtoupper((string)$dup);
    }
    foreach ($byKeep as $keepCode => $dups) {
        $mr = mergeVisitorProfilesInDb($db, $dups, $keepCode, 'stranger', 'Tamu', '');
        if (!empty($mr['changed'])) {
            $changed = true;
            foreach ($mr['merged_codes'] as $mc) {
                $appliedPairs[] = "{$mc} -> {$keepCode}";
            }
        }
    }

    // 2. Merge promoted VIS-xxx -> registered person name (only if any VIS-xxx still exists in visitor_profiles)
    $promotedTo = is_array($res['promoted_to'] ?? null) ? $res['promoted_to'] : [];
    $byName = [];
    foreach ($promotedTo as $visCode => $realName) {
        $rn = trim((string)$realName);
        if ($rn !== '') $byName[$rn][] = strtoupper((string)$visCode);
    }
    foreach ($byName as $realName => $codes) {
        $cat = '';
        $role = '';
        foreach (($db['ai_faces'] ?? []) as $af) {
            if (strcasecmp(trim((string)($af['name'] ?? '')), $realName) === 0) {
                $cat = (string)($af['category'] ?? 'employee');
                $role = (string)($af['role_title'] ?? 'Staff');
                break;
            }
        }
        if ($cat === '') {
            // Not in ai_faces: keep the category of an existing card with this name instead of forcing "employee"
            foreach (($db['visitor_profiles'] ?? []) as $vp) {
                if (strcasecmp(trim((string)($vp['name'] ?? '')), $realName) === 0 && !empty($vp['category']) && strtolower($vp['category']) !== 'stranger') {
                    $cat = (string)$vp['category'];
                    $role = (string)($vp['role_title'] ?? '');
                    break;
                }
            }
        }
        if ($cat === '') { $cat = 'guest'; $role = 'Tamu Resmi'; }
        $mr = mergeVisitorProfilesInDb($db, $codes, $realName, $cat, $role, '');
        if (!empty($mr['changed'])) {
            $changed = true;
            foreach ($mr['merged_codes'] as $mc) {
                $appliedPairs[] = "{$mc} -> {$realName}";
            }
        }
    }

    $healedAfter = consolidateDuplicateNamedProfiles($db);
    if (!empty($healedAfter)) {
        $changed = true;
        foreach ($healedAfter as $h) $appliedPairs[] = "kartu ganda {$h}";
    }
    if ($changed) {
        save_db_data($db);
    }
    return [
        'changed' => $changed,
        'merged_count' => count($appliedPairs),
        'ai_merged_now' => intval($res['merged_now'] ?? 0),
        'merged_pairs' => $appliedPairs
    ];
}

function resolveAndMergeMatchingVisitors($name, $category, $roleTitle, $preferredPhoto, $imgB64, $explicitCodes = [], $excludeCodes = [], $trainAi = false) {
    $excludeMap = [];
    foreach ((array)$excludeCodes as $ec) {
        $c = strtoupper(trim((string)$ec));
        if ($c !== '') $excludeMap[$c] = true;
    }

    $codesMap = [];
    foreach ((array)$explicitCodes as $xc) {
        $c = strtoupper(trim((string)$xc));
        if ($c !== '' && !isset($excludeMap[$c])) $codesMap[$c] = true;
    }

    // ONLY merge VIS-xxx codes explicitly chosen by the user (e.g. checked chips in Quick-Tag,
    // Manual Merge selection, or the card being renamed). Never silently pull in extra VIS-xxx.
    $allCodes = array_keys($codesMap);
    if (empty($allCodes)) {
        return ['merged_codes' => [], 'copied_angles' => 0, 'total_visits' => 0, 'target_id' => ''];
    }

    // Retire in FastAPI; only import sharp non-occluded VIS portraits when explicitly requested by user ($trainAi=true)
    $pRes = callFastApiJson('/api/v1/visitors/auto/promote-batch', [
        'visitor_codes' => $allCodes,
        'promoted_to_name' => $name,
        'copy_snapshots_to_face' => (bool)$trainAi,
        'manual_verified' => (bool)$trainAi
    ], 25);
    $copiedAngles = intval($pRes['copied_angles'] ?? 0);

    // Re-read fresh DB before merging so we never overwrite concurrent patrol logs
    $freshDb = get_db_data();
    $mr = mergeVisitorProfilesInDb($freshDb, $allCodes, $name, $category, $roleTitle, $preferredPhoto);
    $healed = consolidateDuplicateNamedProfiles($freshDb);
    if (!empty($mr['changed']) || !empty($healed)) {
        save_db_data($freshDb);
    }
    $finalTargetId = (string)($mr['target_id'] ?? '');
    foreach (($freshDb['visitor_profiles'] ?? []) as $vpF) {
        if (strcasecmp(trim((string)($vpF['name'] ?? '')), trim((string)$name)) === 0) {
            $finalTargetId = (string)($vpF['id'] ?? $finalTargetId);
            break;
        }
    }
    return [
        'merged_codes' => !empty($mr['merged_codes']) ? $mr['merged_codes'] : $allCodes,
        'copied_angles' => $copiedAngles,
        'total_visits' => intval($mr['total_visits'] ?? 0),
        'target_id' => $finalTargetId
    ];
}

function parseVisitorCodeList($raw) {
    if (is_array($raw)) return $raw;
    $s = trim((string)$raw);
    if ($s === '') return [];
    if (str_starts_with($s, '[')) {
        $dec = json_decode($s, true);
        if (is_array($dec)) return $dec;
    }
    return array_filter(array_map('trim', explode(',', $s)));
}

function promoteVisitorHistoryInDb(&$db, $visitorId, $newName, $newCategory, $roleTitle = 'Tamu Terdaftar') {
    $vidUp = strtoupper(trim((string)$visitorId));
    if ($vidUp === '') return;
    callFastApiJson('/api/v1/visitors/auto/promote', [
        'visitor_code' => $vidUp,
        'promoted_to_name' => $newName
    ]);
    mergeVisitorProfilesInDb($db, [$vidUp], $newName, $newCategory, $roleTitle, '');
}

$userId = $user ? (int)$user['id'] : (isset($_GET['user_id']) ? (int)$_GET['user_id'] : 3);
$isSuperAdmin = ($user && $user['role'] === 'super_admin');

// 1. GET ALL AI DATA
if ($action === 'get_ai_data') {
    // Auto-sync ai_faces from data/encoding.json so production server DB is always up to date
    $encFile = __DIR__ . '/../data/encoding.json';
    if (file_exists($encFile)) {
        $encData = json_decode(file_get_contents($encFile), true);
        if (isset($encData['faces']) && is_array($encData['faces']) && empty($encData['faces'])) {
            // When encoding.json has been intentionally cleared, wipe server database faces too
            if (!empty($db['ai_faces'])) {
                $db['ai_faces'] = [];
                save_db_data($db);
            }
        } else if (!empty($encData['faces']) && is_array($encData['faces'])) {
            $existingNames = [];
            $initialCount = count($db['ai_faces'] ?? []);
                foreach (($db['ai_faces'] ?? []) as $f) {
                    $existingNames[strtolower(trim($f['name'] ?? ''))] = true;
                }
                // Purge obsolete dummy entries (Bambang, Siti, Tersangka)
                $db['ai_faces'] = array_values(array_filter($db['ai_faces'] ?? [], function($f) {
                    $n = strtolower(trim($f['name'] ?? ''));
                    return !in_array($n, ['bambang supriyanto', 'siti rahmawati', 'tersangka residu dpo (peringatan)']);
                }));
                $dbUpdated = (count($db['ai_faces']) !== $initialCount);

                $maxId = 0;
                foreach ($db['ai_faces'] as &$f) {
                    if (!isset($f['id']) || empty($f['id'])) {
                        $f['id'] = ++$maxId;
                        $dbUpdated = true;
                    } else if ((int)$f['id'] > $maxId) {
                        $maxId = (int)$f['id'];
                    }
                }
                unset($f);

                foreach ($db['ai_faces'] as &$efCheck) {
                    $curName = strtolower(trim($efCheck['name'] ?? ''));
                    if ($curName === 'wagyu' || $curName === 'yu' || str_contains($curName, 'wahyu')) {
                        $efCheck['category'] = 'vip';
                        $efCheck['role_title'] = 'Super Admin & Owner';
                        $dbUpdated = true;
                    }
                }
                unset($efCheck);

                foreach ($encData['faces'] as $ef) {
                    $efName = trim($ef['name'] ?? '');
                    if (!empty($efName) && !isset($existingNames[strtolower($efName)])) {
                        $isOwnerSync = (
                            stripos($efName, 'wahyu') !== false || 
                            stripos($efName, 'wagyu') !== false || 
                            strtolower($efName) === 'yu'
                        );
                        $newFace = [
                            'id' => ++$maxId,
                            'name' => $efName,
                            'category' => $isOwnerSync ? 'vip' : ($ef['category'] ?? 'employee'),
                            'role_title' => $isOwnerSync ? 'Super Admin & Owner' : ($ef['role'] ?? 'Staff'),
                            'photo' => $ef['photo'] ?? '',
                            'descriptor' => $ef['encoding'] ?? null,
                            'notes' => $isOwnerSync ? 'Super Admin Master & Owner Loewix 24/7' : 'Tersinkronisasi dari Database Biometrik Face AI',
                            'created_at' => $ef['created_at'] ?? date('Y-m-d H:i:s')
                        ];
                        $db['ai_faces'][] = $newFace;
                        $existingNames[strtolower($efName)] = true;
                        $dbUpdated = true;
                    }
                }
                if ($dbUpdated) {
                    save_db_data($db);
                }
            }
    }

    // Bidirectional sync: if $db['ai_faces'] has faces with descriptors, also ensure encoding.json has them
    // But do not run if encoding.json was intentionally emptied!
    if (!empty($db['ai_faces']) && (!isset($encData['faces']) || !empty($encData['faces']))) {
        $encUpdated = false;
        if (!isset($encData) || !is_array($encData)) {
            $encData = ['description' => 'Loewix CCTV AI Vision Face Encodings Database', 'faces' => []];
        }
        $existingEnc = [];
        foreach (($encData['faces'] ?? []) as $ef) {
            $existingEnc[strtolower(trim($ef['name'] ?? ''))] = true;
        }
        foreach ($db['ai_faces'] as $f) {
            $fn = strtolower(trim($f['name'] ?? ''));
            if (!empty($fn) && !isset($existingEnc[$fn]) && !empty($f['descriptor']) && is_array($f['descriptor'])) {
                $encData['faces'][] = [
                    'name' => $f['name'],
                    'category' => $f['category'] ?? 'employee',
                    'role' => $f['role_title'] ?? 'Staff',
                    'photo' => $f['photo'] ?? '',
                    'encoding' => array_map('floatval', $f['descriptor']),
                    'created_at' => $f['created_at'] ?? date('Y-m-d H:i:s')
                ];
                $existingEnc[$fn] = true;
                $encUpdated = true;
            }
        }
        if ($encUpdated) {
            $encData['updated_at'] = date('Y-m-d H:i:s');
            @file_put_contents($encFile, json_encode($encData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        }
    }

    $faces = [];
    $plates = [];
    $logs = [];

    foreach ($db['ai_faces'] as $f) {
        $extraPhotos = [];
        $safeName = preg_replace('/[^a-zA-Z0-9 _\-]/', '', trim($f['name'] ?? ''));
        if (!empty($safeName)) {
            $dir = realpath(__DIR__ . '/..') . '/assets/uploads/faces/' . $safeName;
            if (is_dir($dir)) {
                $files = glob($dir . '/*.{jpg,jpeg,png,webp,JPG,JPEG,PNG}', GLOB_BRACE) ?: [];
                foreach ($files as $file) {
                    $rel = 'assets/uploads/faces/' . $safeName . '/' . basename($file);
                    if ($rel !== ($f['photo'] ?? '')) {
                        $extraPhotos[] = $rel;
                    }
                }
            }
        }
        $isWahyuUser = (
            stripos($f['name'] ?? '', 'wahyu') !== false || 
            stripos($f['name'] ?? '', 'wagyu') !== false || 
            strtolower(trim($f['name'] ?? '')) === 'yu'
        );
        if ($isWahyuUser) {
            $f['category'] = 'vip';
            $f['role_title'] = 'Super Admin & Owner';
            $candidateDirect = 'assets/uploads/faces/face_wahyu_utomo.jpg';
            if (file_exists(realpath(__DIR__ . '/..') . '/' . $candidateDirect) && !in_array($candidateDirect, $extraPhotos) && $candidateDirect !== ($f['photo'] ?? '')) {
                $extraPhotos[] = $candidateDirect;
            }
            foreach (['Wahyu', 'Wahyu Utomo'] as $wDirName) {
                $wDir = realpath(__DIR__ . '/..') . '/assets/uploads/faces/' . $wDirName;
                if (is_dir($wDir)) {
                    $wFiles = glob($wDir . '/*.{jpg,jpeg,png,webp,JPG,JPEG,PNG}', GLOB_BRACE) ?: [];
                    foreach ($wFiles as $wFile) {
                        $rel = 'assets/uploads/faces/' . $wDirName . '/' . basename($wFile);
                        if (!in_array($rel, $extraPhotos) && $rel !== ($f['photo'] ?? '')) {
                            $extraPhotos[] = $rel;
                        }
                    }
                }
            }
        }
        $f['extra_photos'] = array_values(array_unique($extraPhotos));

        // Provide base64 data URIs for zero-latency, zero-CORS face descriptor building
        $projectRoot = realpath(__DIR__ . '/..');
        $photoRel = $f['photo'] ?? '';
        if (str_starts_with($photoRel, 'data:image')) {
            $f['photo_b64'] = $photoRel;
        } else {
            $photoAbs = $projectRoot . '/' . ltrim($photoRel, '/');
            if (!file_exists($photoAbs)) {
                $photoAbs = __DIR__ . '/../' . ltrim($photoRel, '/');
            }
            if (file_exists($photoAbs) && !is_dir($photoAbs) && filesize($photoAbs) < 6000000) {
                $ext = strtolower(pathinfo($photoAbs, PATHINFO_EXTENSION));
                $mime = ($ext === 'png') ? 'image/png' : (($ext === 'webp') ? 'image/webp' : 'image/jpeg');
                $f['photo_b64'] = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($photoAbs));
            } else {
                $f['photo_b64'] = '';
            }
        }

        $extraB64 = [];
        foreach (array_slice($f['extra_photos'], 0, 5) as $ep) {
            $epAbs = $projectRoot . '/' . ltrim($ep, '/');
            if (file_exists($epAbs) && !is_dir($epAbs) && filesize($epAbs) < 600000) {
                $ext = strtolower(pathinfo($epAbs, PATHINFO_EXTENSION));
                $mime = ($ext === 'png') ? 'image/png' : (($ext === 'webp') ? 'image/webp' : 'image/jpeg');
                $extraB64[] = 'data:' . $mime . ';base64,' . base64_encode(file_get_contents($epAbs));
            }
        }
        $f['extra_photos_b64'] = $extraB64;

        $faces[] = $f;
    }

    foreach ($db['ai_plates'] as $p) {
        $plates[] = $p;
    }

    foreach ($db['ai_logs'] as $l) {
        if ($isSuperAdmin || (int)($l['user_id'] ?? 0) === $userId || (int)($l['user_id'] ?? 0) === 0) {
            $logs[] = $l;
        }
    }

    $cameras = [];
    if (isset($db['cameras']) && is_array($db['cameras'])) {
        foreach ($db['cameras'] as $cam) {
            if (empty($cam['streamPath'])) {
                $cam['streamPath'] = 'cam_live_' . $cam['id'];
            }
            if (empty($cam['hls_url'])) {
                $cam['hls_url'] = "https://stream.loewixcctv.com/{$cam['streamPath']}/index.m3u8";
            } else if (strpos($cam['hls_url'], 'http://stream.loewixcctv.com') === 0) {
                $cam['hls_url'] = str_replace('http://', 'https://', $cam['hls_url']);
            }
            $cameras[] = $cam;
        }
    }

    $encFile = __DIR__ . '/../data/encoding.json';
    $encodings = [];
    if (file_exists($encFile)) {
        $encData = json_decode(file_get_contents($encFile), true);
        if (isset($encData['faces']) && is_array($encData['faces'])) {
            foreach ($encData['faces'] as $ef) {
                if (isset($ef['encoding']) && is_authentic_face_descriptor($ef['encoding'])) {
                    $encodings[] = $ef;
                }
            }
        }
    }

    $todayDate = date('Y-m-d');
    $todayLogsCount = 0;
    $blacklistAlertsToday = 0;
    foreach ($logs as $l) {
        $lDate = $l['date'] ?? substr($l['timestamp'] ?? '', 0, 10);
        if ($lDate === $todayDate) {
            $todayLogsCount++;
            if (strtolower((string)($l['category'] ?? '')) === 'blacklist') {
                $blacklistAlertsToday++;
            }
        }
    }

    echo json_encode([
        'success' => true,
        'faces' => $faces,
        'encodings' => $encodings,
        'plates' => $plates,
        'logs' => array_slice($logs, 0, 150),
        'cameras' => $cameras,
        'settings' => $db['ai_settings'] ?? [],
        'stats' => [
            'total_faces' => count($faces),
            'total_plates' => count($plates),
            'total_detections_today' => $todayLogsCount,
            'total_logs_stored' => count($logs),
            'blacklist_alerts' => $blacklistAlertsToday
        ]
    ]);
    exit;
}

function saveFacePhotoToDisk($name, $photoPath) {
    $projectRoot = realpath(__DIR__ . '/..');
    $deepfaceDBDir = $projectRoot . '/assets/uploads/faces';
    $safeName = preg_replace('/[^a-zA-Z0-9 _\-]/', '', trim($name));
    if (empty($safeName) || empty($photoPath)) {
        return ['path' => $photoPath, 'b64' => null, 'saved_to_disk' => false];
    }

    $personDir = $deepfaceDBDir . '/' . $safeName;
    if (!is_dir($personDir)) {
        @mkdir($personDir, 0777, true);
        @chmod($personDir, 0777);
    }

    if (str_starts_with($photoPath, 'data:image') || strpos($photoPath, 'data:image') === 0) {
        $parts = explode(',', $photoPath, 2);
        if (count($parts) === 2) {
            $binary = base64_decode($parts[1]);
            if ($binary !== false && strlen($binary) > 32) {
                $destFilename = 'face_' . date('Ymd_His') . '_' . rand(1000, 9999) . '.jpg';
                $destPath = $personDir . '/' . $destFilename;
                if (@file_put_contents($destPath, $binary) !== false) {
                    @chmod($destPath, 0666);
                    return [
                        'path' => 'assets/uploads/faces/' . $safeName . '/' . $destFilename,
                        'b64' => $photoPath,
                        'saved_to_disk' => true
                    ];
                }
            }
        }
        return ['path' => $photoPath, 'b64' => $photoPath, 'saved_to_disk' => false];
    }

    $absPhotoPath = $photoPath;
    if (!file_exists($absPhotoPath)) {
        $absPhotoPath = $projectRoot . '/' . ltrim($photoPath, '/');
    }
    if (file_exists($absPhotoPath)) {
        $ext = pathinfo($absPhotoPath, PATHINFO_EXTENSION) ?: 'jpg';
        $destFilename = 'face_' . date('Ymd_His') . '_' . rand(1000, 9999) . '.' . $ext;
        $destPath = $personDir . '/' . $destFilename;
        $copied = @copy($absPhotoPath, $destPath);
        if ($copied) @chmod($destPath, 0666);
        $content = @file_get_contents($absPhotoPath);
        $b64 = $content ? ('data:image/jpeg;base64,' . base64_encode($content)) : null;
        return ['path' => $photoPath, 'b64' => $b64, 'saved_to_disk' => (bool)$copied];
    }
    return ['path' => $photoPath, 'b64' => null, 'saved_to_disk' => false];
}

function pushFaceB64ToFastAPI($name, $b64Payload, $category = 'employee', $notes = '', $timeoutSec = 3) {
    if (empty($b64Payload) || !function_exists('curl_init')) return false;
    $aiBaseUrl = rtrim(getenv('LOEWIX_AI_URL') ?: 'http://127.0.0.1:5050', '/');
    $ch = curl_init("{$aiBaseUrl}/api/v1/faces/register");
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => $timeoutSec,
        CURLOPT_CONNECTTIMEOUT => 1,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode([
            'name' => $name,
            'category' => $category,
            'notes' => $notes,
            'img_b64' => $b64Payload
        ])
    ]);
    curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    @curl_close($ch);
    return ($httpCode === 200);
}

// DEEPFACE INTEGRATION: Sync face photos to DeepFace ArcFace FAISS DB
function syncFaceToDeepFaceDB($name, &$photoPath, $category = 'employee', $notes = '') {
    $saved = saveFacePhotoToDisk($name, $photoPath);
    if (!empty($saved['path'])) {
        $photoPath = $saved['path'];
    }
    if (!empty($saved['b64'])) {
        return pushFaceB64ToFastAPI($name, $saved['b64'], $category, $notes, 3);
    }
    return false;
}

function is_authentic_face_descriptor($descriptor) {
    if (!is_array($descriptor) || count($descriptor) !== 128) return false;
    $sumSq = 0.0;
    $uniqueVals = [];
    foreach ($descriptor as $v) {
        $fv = (float)$v;
        $sumSq += ($fv * $fv);
        $uniqueVals[(string)round($fv, 4)] = true;
    }
    // Real 128D ResNet embeddings: sum of squares > 0.1 and not dummy constant
    return ($sumSq >= 0.10 && count($uniqueVals) >= 15);
}

function syncEncodingJSON($name, $descriptor, $category = 'employee', $role = 'Staff', $photo = '', $oldName = '') {
    $encFile = __DIR__ . '/../data/encoding.json';
    $data = file_exists($encFile) ? json_decode(file_get_contents($encFile), true) : null;
    if (!is_array($data)) {
        $data = ['description' => 'Loewix CCTV AI Vision Face Encodings Database', 'faces' => []];
    }
    if (!isset($data['faces']) || !is_array($data['faces'])) {
        $data['faces'] = [];
    }
    $updated = false;
    $validDesc = is_authentic_face_descriptor($descriptor) ? array_map('floatval', $descriptor) : null;
    foreach ($data['faces'] as &$ef) {
        $curName = strtolower($ef['name'] ?? '');
        if ($curName === strtolower($name) || (!empty($oldName) && $curName === strtolower($oldName))) {
            $ef['name'] = $name;
            if ($validDesc !== null) $ef['encoding'] = $validDesc;
            $ef['category'] = $category;
            $ef['role'] = $role;
            if ($photo) $ef['photo'] = $photo;
            $ef['updated_at'] = date('Y-m-d H:i:s');
            $updated = true;
            break;
        }
    }
    if (!$updated) {
        $data['faces'][] = [
            'name' => $name,
            'category' => $category,
            'role' => $role,
            'photo' => $photo,
            'encoding' => $validDesc,
            'created_at' => date('Y-m-d H:i:s')
        ];
    }
    $data['updated_at'] = date('Y-m-d H:i:s');
    @file_put_contents($encFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
}

// BATCH DESCRIPTOR SYNC: Upgrade database with authentic ResNet embeddings computed in client WebGL
if ($action === 'sync_descriptors_batch') {
    $rawInput = file_get_contents('php://input');
    $payload = json_decode($rawInput, true);
    if (!is_array($payload) || !isset($payload['descriptors']) || !is_array($payload['descriptors'])) {
        echo json_encode(['success' => false, 'message' => 'Payload tidak valid']);
        exit;
    }
    $synced = 0;
    foreach ($payload['descriptors'] as $item) {
        $name = trim($item['name'] ?? '');
        $desc = $item['descriptor'] ?? null;
        $cat = $item['category'] ?? 'employee';
        $role = $item['role_title'] ?? 'Staff';
        $photo = $item['photo'] ?? '';
        if ($name && is_authentic_face_descriptor($desc)) {
            syncEncodingJSON($name, $desc, $cat, $role, $photo);
            foreach ($db['ai_faces'] as &$f) {
                if (strtolower($f['name'] ?? '') === strtolower($name)) {
                    $f['descriptor'] = array_map('floatval', $desc);
                    break;
                }
            }
            $synced++;
        }
    }
    if ($synced > 0) {
        save_db_data($db);
    }
    echo json_encode(['success' => true, 'synced_count' => $synced]);
    exit;
}

// DEEPFACE: Health check proxy
if ($action === 'deepface_status') {
    $aiBaseUrl = rtrim(getenv('LOEWIX_AI_URL') ?: 'http://127.0.0.1:5050', '/');
    $ch = curl_init("{$aiBaseUrl}/api/deepface/health");
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 3,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_HTTPHEADER => ['Accept: application/json']
    ]);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    @curl_close($ch);

    if ($httpCode === 200 && $response) {
        $data = json_decode($response, true);
        echo json_encode(['success' => true, 'deepface' => $data]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'DeepFace server tidak tersedia.',
            'error' => $curlError ?: "HTTP $httpCode",
            'hint' => 'Jalankan: python3 deepface_server.py'
        ]);
    }
    exit;
}

// DEEPFACE: Sync all registered face photos to DeepFace FAISS DB
if ($action === 'sync_face_db') {
    // 1. Tell Python server to import all faces from data/loewix_db.json directly
    $aiBaseUrl = rtrim(getenv('LOEWIX_AI_URL') ?: 'http://127.0.0.1:5050', '/');
    $pyCh = curl_init("{$aiBaseUrl}/api/v1/system/sync-web-faces");
    curl_setopt_array($pyCh, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_CONNECTTIMEOUT => 3
    ]);
    @curl_exec($pyCh);
    @curl_close($pyCh);

    $synced = 0;
    $errors = 0;
    $details = [];
    foreach ($db['ai_faces'] as &$face) {
        $fName = $face['name'] ?? '';
        $fPhoto = $face['photo'] ?? '';
        $fCat = $face['category'] ?? 'employee';
        $fNotes = $face['notes'] ?? '';
        if (!empty($fPhoto) && $fPhoto !== 'assets/image/avatar-default.png') {
            if (syncFaceToDeepFaceDB($fName, $face['photo'], $fCat, $fNotes)) {
                $synced++;
                $details[] = "$fName (OK)";
            } else {
                $errors++;
                $details[] = "$fName (Gagal)";
            }
        }
    }
    save_db_data($db);

    echo json_encode([
        'success' => true,
        'message' => "Sinkronisasi selesai: $synced wajah berhasil didaftarkan ke AI FAISS ArcFace.",
        'synced' => $synced,
        'errors' => $errors,
        'details' => $details
    ]);
    exit;
}

// PROXY FACE IMAGE WITH FULL CORS HEADERS
if ($action === 'get_face_image') {
    $faceId = (int)($_GET['id'] ?? 0);
    $path = trim($_GET['path'] ?? '');
    $targetPath = '';
    $projectRoot = realpath(__DIR__ . '/..');

    if ($faceId > 0 && !empty($db['ai_faces'])) {
        foreach ($db['ai_faces'] as $f) {
            if ((int)$f['id'] === $faceId) {
                $targetPath = $f['photo'] ?? '';
                break;
            }
        }
    } elseif (!empty($path)) {
        $targetPath = $path;
    }

    if (!empty($targetPath)) {
        if (str_starts_with($targetPath, 'data:image')) {
            $parts = explode(',', $targetPath);
            if (count($parts) === 2) {
                header('Access-Control-Allow-Origin: *');
                header('Content-Type: image/jpeg');
                echo base64_decode($parts[1]);
                exit;
            }
        }
        $abs = $projectRoot . '/' . ltrim($targetPath, '/');
        if (!file_exists($abs)) {
            $abs = __DIR__ . '/../' . ltrim($targetPath, '/');
        }
        if (file_exists($abs) && !is_dir($abs)) {
            $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
            $mime = ($ext === 'png') ? 'image/png' : (($ext === 'webp') ? 'image/webp' : 'image/jpeg');
            header('Access-Control-Allow-Origin: *');
            header('Content-Type: ' . $mime);
            readfile($abs);
            exit;
        }
    }
    header('HTTP/1.1 404 Not Found');
    exit;
}

// 2. REGISTER / UPDATE FACE
if ($action === 'register_face' || $action === 'update_face') {
    $editId = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $category = trim($_POST['category'] ?? 'employee'); // vip, employee, resident, blacklist, guest
    $roleTitle = trim($_POST['role_title'] ?? 'Tamu Terdaftar');
    $photo = trim($_POST['photo'] ?? '');
    $notes = trim($_POST['notes'] ?? '');
    $promoteVisitorId = trim($_POST['promote_visitor_id'] ?? '');
    $promoteVisitorIds = parseVisitorCodeList($_POST['promote_visitor_ids'] ?? '');
    if ($promoteVisitorId !== '') $promoteVisitorIds[] = $promoteVisitorId;
    $excludeVisitorIds = parseVisitorCodeList($_POST['exclude_visitor_ids'] ?? '');

    if (empty($name)) {
        echo json_encode(['success' => false, 'message' => 'Nama lengkap wajib diisi.']);
        exit;
    }

    if (stripos($name, 'wahyu') !== false || stripos($name, 'wagyu') !== false || strtolower($name) === 'yu') {
        $category = 'vip';
        $roleTitle = 'Super Admin & Owner';
    }

    $descriptor = null;
    if (!empty($_POST['descriptor'])) {
        $rawDesc = is_array($_POST['descriptor']) ? $_POST['descriptor'] : json_decode($_POST['descriptor'], true);
        if (is_array($rawDesc) && count($rawDesc) === 128) {
            $descriptor = array_map('floatval', $rawDesc);
        }
    }

    $descriptors = [];
    if (!empty($_POST['descriptors'])) {
        $rawDescs = is_array($_POST['descriptors']) ? $_POST['descriptors'] : json_decode($_POST['descriptors'], true);
        if (is_array($rawDescs)) {
            foreach ($rawDescs as $dItem) {
                if (is_array($dItem) && count($dItem) === 128 && is_authentic_face_descriptor($dItem)) {
                    $descriptors[] = array_map('floatval', $dItem);
                    if (count($descriptors) >= 6) break;
                }
            }
        }
    }
    if ($descriptor === null && !empty($descriptors)) {
        $descriptor = $descriptors[0];
    }

    if ($editId > 0) {
        $found = false;
        foreach ($db['ai_faces'] as &$f) {
            if ((int)$f['id'] === $editId) {
                $oldName = $f['name'] ?? '';
                $f['name'] = $name;
                $f['category'] = $category;
                $f['role_title'] = $roleTitle;
                if (!empty($photo)) {
                    // Auto-sync photo to DeepFace ArcFace FAISS DB & convert base64 to clean file path
                    syncFaceToDeepFaceDB($name, $photo, $category, $notes);
                    $f['photo'] = $photo;
                }
                if ($descriptor !== null) {
                    $f['descriptor'] = $descriptor;
                }
                if (!empty($descriptors)) {
                    $f['descriptors'] = $descriptors;
                }
                $effectiveDesc = $descriptor ?: ($f['descriptor'] ?? null);
                syncEncodingJSON($name, $effectiveDesc, $category, $f['role_title'] ?? 'Staff', $f['photo'] ?? '', $oldName);
                $f['notes'] = $notes;
                $f['updated_at'] = date('Y-m-d H:i:s');
                $found = true;
                $savedFace = $f;
                break;
            }
        }
        if ($found) {
            save_db_data($db);
            echo json_encode(['success' => true, 'message' => 'Data wajah berhasil diperbarui & disinkronkan ke AI ArcFace!', 'face' => $savedFace]);
            exit;
        }
    }

    $extraPhotosPayload = [];
    if (!empty($_POST['extra_photos'])) {
        $rawExtras = is_array($_POST['extra_photos']) ? $_POST['extra_photos'] : json_decode($_POST['extra_photos'], true);
        if (is_array($rawExtras)) {
            foreach ($rawExtras as $ep) {
                if (is_string($ep) && str_starts_with($ep, 'data:image')) {
                    $extraPhotosPayload[] = $ep;
                    if (count($extraPhotosPayload) >= 4) break;
                }
            }
        }
    }

    // If a face with the exact same name already exists (e.g. Quick Tag multi-angle from CCTV or 3-Pose Re-Enroll),
    // add new angle photos into assets/uploads/faces/<name>/ + Dual FAISS WITHOUT creating a duplicate card
    // and WITHOUT overwriting the clean primary enrollment portrait.
    foreach ($db['ai_faces'] as &$existingFace) {
        if (strtolower(trim($existingFace['name'] ?? '')) === strtolower($name)) {
            $existingFace['category'] = $category;
            if (!empty($roleTitle) && $roleTitle !== 'Tamu Terdaftar') {
                $existingFace['role_title'] = $roleTitle;
            }
            $extraPhotoPath = $photo;
            $aiSynced = false;
            if (!empty($extraPhotoPath) && $extraPhotoPath !== 'assets/image/avatar-default.png') {
                $aiSynced = syncFaceToDeepFaceDB($existingFace['name'], $extraPhotoPath, $category, $notes);
                if (empty($existingFace['photo']) || $existingFace['photo'] === 'assets/image/avatar-default.png') {
                    $existingFace['photo'] = $extraPhotoPath;
                }
            }
            foreach ($extraPhotosPayload as $epB64) {
                $epCopy = $epB64;
                if (syncFaceToDeepFaceDB($existingFace['name'], $epCopy, $category, $notes)) {
                    $aiSynced = true;
                }
            }
            if ($descriptor !== null) {
                if (!isset($existingFace['descriptors']) || !is_array($existingFace['descriptors'])) {
                    $existingFace['descriptors'] = !empty($existingFace['descriptor']) ? [$existingFace['descriptor']] : [];
                }
                if (count($existingFace['descriptors']) < 6) {
                    $existingFace['descriptors'][] = $descriptor;
                }
                if (empty($existingFace['descriptor'])) {
                    $existingFace['descriptor'] = $descriptor;
                }
            }
            $existingFace['updated_at'] = date('Y-m-d H:i:s');
            $savedExisting = $existingFace;
            unset($existingFace);
            save_db_data($db);
            $b64ForMatch = str_starts_with($photo, 'data:image') ? $photo : (!empty($extraPhotosPayload[0]) ? $extraPhotosPayload[0] : '');
            $mergeRes = resolveAndMergeMatchingVisitors(
                $savedExisting['name'],
                $category,
                $savedExisting['role_title'] ?? $roleTitle,
                $savedExisting['photo'] ?? '',
                $b64ForMatch,
                $promoteVisitorIds,
                $excludeVisitorIds
            );
            $mergedList = $mergeRes['merged_codes'] ?? [];
            $msg = "Sampel multi-sudut berhasil ditambahkan ke profil {$savedExisting['name']} (tanpa duplikat).";
            if (!empty($mergedList)) {
                $msg .= ' Riwayat ' . implode(', ', $mergedList) . ' otomatis digabung.';
            }
            echo json_encode([
                'success' => true,
                'multi_angle_added' => true,
                'ai_synced' => $aiSynced,
                'merged_visitors' => $mergedList,
                'copied_angles' => intval($mergeRes['copied_angles'] ?? 0),
                'message' => $msg,
                'face' => $savedExisting
            ]);
            exit;
        }
    }
    unset($existingFace);

    // Save photo files to disk FIRST, then persist to loewix_db.json + encoding.json BEFORE calling FastAPI.
    // Guarantees the registered face is NEVER lost if FastAPI is still booting/rebuilding FAISS or if the user refreshes!
    $pendingFastApiB64 = [];
    $photoSavedToDisk = false;
    $storedPhoto = 'assets/image/avatar-default.png';
    if (!empty($photo) && $photo !== 'assets/image/avatar-default.png') {
        $savedMain = saveFacePhotoToDisk($name, $photo);
        $storedPhoto = !empty($savedMain['path']) ? $savedMain['path'] : $photo;
        $photoSavedToDisk = !empty($savedMain['saved_to_disk']);
        if (!empty($savedMain['b64'])) $pendingFastApiB64[] = $savedMain['b64'];
    }
    foreach ($extraPhotosPayload as $epB64) {
        $savedExtra = saveFacePhotoToDisk($name, $epB64);
        if (!empty($savedExtra['b64'])) $pendingFastApiB64[] = $savedExtra['b64'];
    }

    // Re-read latest DB immediately before writing to avoid lost-update race with concurrent patrol logs
    $db = get_db_data();
    if (!isset($db['ai_faces']) || !is_array($db['ai_faces'])) {
        $db['ai_faces'] = [];
    }
    $existingIds = array_column($db['ai_faces'], 'id');
    $newId = count($existingIds) > 0 ? max($existingIds) + 1 : 1;

    $newFace = [
        'id' => $newId,
        'user_id' => $userId,
        'name' => $name,
        'category' => $category,
        'role_title' => $roleTitle,
        'photo' => $storedPhoto,
        'descriptor' => $descriptor,
        'descriptors' => !empty($descriptors) ? $descriptors : ($descriptor ? [$descriptor] : []),
        'notes' => $notes,
        'created_at' => date('Y-m-d H:i:s')
    ];

    $db['ai_faces'][] = $newFace;
    $saveSuccess = save_db_data($db);
    if (!$saveSuccess) {
        echo json_encode([
            'success' => false,
            'db_saved' => false,
            'message' => 'Gagal menulis data/loewix_db.json di server. Cek izin tulis folder data/.'
        ]);
        exit;
    }

    // Also mirror to encoding.json
    syncEncodingJSON($name, $descriptor, $category, $roleTitle, $storedPhoto);

    // Push embeddings to FastAPI first so promote-batch can also import matching VIS portrait angles directly
    $aiSynced = false;
    foreach ($pendingFastApiB64 as $b64Item) {
        if (pushFaceB64ToFastAPI($name, $b64Item, $category, $notes, 4)) {
            $aiSynced = true;
        }
    }

    // Automatically match & merge ALL strong-matching anonymous VIS-xxx profiles (e.g. VIS-001 + VIS-006)
    $primaryB64 = !empty($pendingFastApiB64[0]) ? $pendingFastApiB64[0] : (str_starts_with($photo, 'data:image') ? $photo : '');
    $mergeRes = resolveAndMergeMatchingVisitors(
        $name,
        $category,
        $roleTitle,
        $storedPhoto,
        $primaryB64,
        $promoteVisitorIds,
        $excludeVisitorIds
    );
    $mergedList = $mergeRes['merged_codes'] ?? [];
    $msg = $aiSynced
        ? "Data wajah {$name} berhasil didaftarkan & disinkronkan ke AI!"
        : "Data wajah {$name} tersimpan permanen di server (AI sedang menyinkronkan, klik Segarkan Data AI jika belum langsung terbaca).";
    if (!empty($mergedList)) {
        $msg .= ' Riwayat ' . implode(', ', $mergedList) . ' otomatis digabung.';
    }

    echo json_encode([
        'success' => true,
        'db_saved' => true,
        'photo_saved_to_disk' => $photoSavedToDisk,
        'ai_synced' => $aiSynced,
        'merged_visitors' => $mergedList,
        'copied_angles' => intval($mergeRes['copied_angles'] ?? 0),
        'message' => $msg,
        'face' => $newFace
    ]);
    exit;
}

// 3. REGISTER NEW VEHICLE PLATE (ANPR)
if ($action === 'register_plate') {
    $plateNumber = strtoupper(trim($_POST['plate_number'] ?? ''));
    $ownerName = trim($_POST['owner_name'] ?? '');
    $vehicleType = trim($_POST['vehicle_type'] ?? 'car'); // car, motorcycle, truck
    $vehicleModel = trim($_POST['vehicle_model'] ?? 'Kendaraan');
    $category = trim($_POST['category'] ?? 'resident'); // vip, employee, resident, guest, blacklist
    $notes = trim($_POST['notes'] ?? '');

    if (empty($plateNumber)) {
        echo json_encode(['success' => false, 'message' => 'Nomor Plat Kendaraan wajib diisi.']);
        exit;
    }

    $existingIds = array_column($db['ai_plates'], 'id');
    $newId = count($existingIds) > 0 ? max($existingIds) + 1 : 1;

    $newPlate = [
        'id' => $newId,
        'user_id' => $userId,
        'plate_number' => $plateNumber,
        'owner_name' => $ownerName,
        'vehicle_type' => $vehicleType,
        'vehicle_model' => $vehicleModel,
        'category' => $category,
        'notes' => $notes,
        'created_at' => date('Y-m-d H:i:s')
    ];

    $db['ai_plates'][] = $newPlate;
    save_db_data($db);

    echo json_encode(['success' => true, 'message' => 'Nomor plat kendaraan berhasil didaftarkan!', 'plate' => $newPlate]);
    exit;
}

// 4. LOG REAL-TIME DETECTION EVENT (FROM CLIENT / WEBCAM / RTSP SAMPLER)
if ($action === 'log_detection') {
    $type = trim($_POST['type'] ?? 'face'); // face | anpr
    $cameraId = (int)($_POST['camera_id'] ?? 5002);
    $cameraTitle = trim($_POST['camera_title'] ?? 'CAM CCTV LOEWIX');
    $label = trim($_POST['label'] ?? 'Unknown');
    $category = trim($_POST['category'] ?? 'unknown');
    $confidence = (float)($_POST['confidence'] ?? 95.0);
    $snapshot = trim($_POST['snapshot'] ?? '');
    $registeredPhoto = trim($_POST['registered_photo'] ?? '');
    $gender = trim($_POST['gender'] ?? 'Male');
    $mask = trim($_POST['mask'] ?? 'Not worn');
    $details = trim($_POST['details'] ?? 'Terdeteksi oleh AI Scanner');
    // DeepFace attributes
    $age = !empty($_POST['age']) ? (int)$_POST['age'] : null;
    $emotion = trim($_POST['emotion'] ?? '');
    $engine = trim($_POST['engine'] ?? '');

    // If base64 snapshot provided, save to disk to optimize database performance
    if (!empty($snapshot) && strpos($snapshot, 'data:image') === 0) {
        $uploadDir = __DIR__ . '/../assets/snapshots/';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0777, true);
        }
        $parts = explode(',', $snapshot);
        if (count($parts) === 2) {
            $binaryData = base64_decode($parts[1]);
            if ($binaryData !== false) {
                $filename = 'snap_' . time() . '_' . rand(1000, 9999) . '.jpg';
                if (@file_put_contents($uploadDir . $filename, $binaryData)) {
                    $snapshot = 'assets/snapshots/' . $filename;
                }
            }
        }
    }

    $existingIds = array_column($db['ai_logs'], 'id');
    $newId = count($existingIds) > 0 ? max($existingIds) + 1 : 1;

    $logTs = !empty($_POST['timestamp']) ? trim($_POST['timestamp']) : date('Y-m-d H:i:s');
    $newLog = [
        'id' => $newId,
        'user_id' => $userId,
        'type' => $type,
        'camera_id' => $cameraId,
        'camera_title' => $cameraTitle,
        'label' => $label,
        'category' => $category,
        'confidence' => $confidence,
        'snapshot' => $snapshot,
        'registered_photo' => $registeredPhoto,
        'gender' => $gender,
        'mask' => $mask,
        'age' => $age,
        'emotion' => $emotion,
        'engine' => $engine,
        'details' => $details,
        'timestamp' => $logTs,
        'date' => substr($logTs, 0, 10),
        'time' => substr($logTs, 11, 8)
    ];

    array_unshift($db['ai_logs'], $newLog);

    // Keep last 5000 logs so yesterday & multi-day history stay intact
    if (count($db['ai_logs']) > 5000) {
        $db['ai_logs'] = array_slice($db['ai_logs'], 0, 5000);
    }

    save_db_data($db);

    echo json_encode(['success' => true, 'log' => $newLog]);
    exit;
}

// 5. DELETE ENTITY
if ($action === 'delete_face') {
    $faceId = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
    $reqName = trim($_POST['name'] ?? $_GET['name'] ?? '');
    $deletedName = $reqName;

    $initialCount = count($db['ai_faces'] ?? []);
    foreach (($db['ai_faces'] ?? []) as $f) {
        if (($faceId > 0 && (int)($f['id'] ?? 0) === $faceId) || ($faceId <= 0 && $reqName !== '' && strtolower(trim($f['name'] ?? '')) === strtolower($reqName))) {
            $deletedName = $f['name'] ?? $deletedName;
            break;
        }
    }

    $db['ai_faces'] = array_values(array_filter($db['ai_faces'] ?? [], function($f) use ($faceId, $reqName) {
        if ($faceId > 0) {
            return (int)($f['id'] ?? 0) !== $faceId;
        }
        if ($reqName !== '') {
            return strtolower(trim($f['name'] ?? '')) !== strtolower($reqName);
        }
        return true;
    }));
    $removedCount = $initialCount - count($db['ai_faces']);
    save_db_data($db);

    if (!empty($deletedName)) {
        $encFile = __DIR__ . '/../data/encoding.json';
        if (file_exists($encFile)) {
            $encData = json_decode(file_get_contents($encFile), true);
            if (isset($encData['faces']) && is_array($encData['faces'])) {
                $encData['faces'] = array_values(array_filter($encData['faces'], fn($ef) => strtolower(trim($ef['name'] ?? '')) !== strtolower(trim($deletedName))));
                $encData['updated_at'] = date('Y-m-d H:i:s');
                @file_put_contents($encFile, json_encode($encData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            }
        }
        // Also remove uploaded photo folder for this person so deleted faces do not resurrect on sync
        $safeDel = preg_replace('/[^a-zA-Z0-9 _\-]/', '', trim($deletedName));
        if ($safeDel !== '' && $safeDel !== '.' && $safeDel !== '..') {
            $delDir = __DIR__ . '/../assets/uploads/faces/' . $safeDel;
            if (is_dir($delDir)) {
                foreach (glob($delDir . '/*') ?: [] as $fPath) {
                    if (is_file($fPath)) @unlink($fPath);
                }
                @rmdir($delDir);
            }
        }
    }
    echo json_encode([
        'success' => ($removedCount > 0 || !empty($deletedName)),
        'deleted' => $removedCount,
        'deleted_name' => $deletedName,
        'message' => $removedCount > 0 ? 'Wajah terdaftar berhasil dihapus.' : 'Data wajah tidak ditemukan.'
    ]);
    exit;
}

if ($action === 'reset_all_faces') {
    $db['ai_faces'] = [];
    save_db_data($db);
    $encFile = __DIR__ . '/../data/encoding.json';
    @file_put_contents($encFile, json_encode([
        'description' => 'Loewix CCTV AI Vision Face Encodings Database',
        'updated_at' => date('Y-m-d H:i:s'),
        'faces' => []
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    echo json_encode(['success' => true, 'message' => 'Semua data biometrik wajah berhasil direset total.']);
    exit;
}

if ($action === 'delete_plate') {
    $plateId = (int)($_POST['id'] ?? $_GET['id'] ?? 0);
    $db['ai_plates'] = array_values(array_filter($db['ai_plates'] ?? [], fn($p) => (int)($p['id'] ?? 0) !== $plateId));
    save_db_data($db);
    echo json_encode(['success' => true, 'message' => 'Nomor plat terdaftar berhasil dihapus.']);
    exit;
}

if ($action === 'clear_logs') {
    $db['ai_logs'] = [];
    save_db_data($db);
    echo json_encode(['success' => true, 'message' => 'Seluruh riwayat deteksi AI berhasil dibersihkan.']);
    exit;
}

// 6. UPDATE AI SETTINGS
if ($action === 'update_ai_settings') {
    $cur = $db['ai_settings'] ?? [];
    $parseBool = function($val, $default) {
        if ($val === null) return $default;
        if (is_bool($val)) return $val;
        $s = strtolower(trim((string)$val));
        if (in_array($s, ['1', 'true', 'yes', 'on'], true)) return true;
        if (in_array($s, ['0', 'false', 'no', 'off'], true)) return false;
        return $default;
    };

    $cur['face_recognition_enabled'] = $parseBool($_POST['face_recognition_enabled'] ?? null, $cur['face_recognition_enabled'] ?? true);
    $cur['anpr_enabled'] = $parseBool($_POST['anpr_enabled'] ?? null, $cur['anpr_enabled'] ?? true);
    $cur['sound_alert_enabled'] = $parseBool($_POST['sound_alert_enabled'] ?? null, $cur['sound_alert_enabled'] ?? true);
    $cur['auto_gate_trigger'] = $parseBool($_POST['auto_gate_trigger'] ?? null, $cur['auto_gate_trigger'] ?? true);
    if (isset($_POST['min_confidence_face'])) $cur['min_confidence_face'] = (int)$_POST['min_confidence_face'];
    if (isset($_POST['min_confidence_anpr'])) $cur['min_confidence_anpr'] = (int)$_POST['min_confidence_anpr'];
    if (isset($_POST['auto_visitor_enabled'])) {
        $cur['auto_visitor_enabled'] = $parseBool($_POST['auto_visitor_enabled'], true);
    }
    if (isset($_POST['auto_visitor_cooldown_sec'])) {
        $cd = (int)$_POST['auto_visitor_cooldown_sec'];
        if ($cd < 1) $cd = 1;
        if ($cd > 86400) $cd = 86400;
        $cur['auto_visitor_cooldown_sec'] = $cd;
    }
    if (isset($_POST['room_dedup_window_sec'])) {
        $rd = (int)$_POST['room_dedup_window_sec'];
        if ($rd < 10) $rd = 10;
        if ($rd > 3600) $rd = 3600;
        $cur['room_dedup_window_sec'] = $rd;
    }

    $db['ai_settings'] = $cur;
    save_db_data($db);
    echo json_encode(['success' => true, 'settings' => $db['ai_settings']]);
    exit;
}

// 6b. RESET AUTO-GENERATED ANONYMOUS VISITORS (VIS-001...) WITHOUT TOUCHING REGISTERED STAFF
if ($action === 'reset_auto_visitors') {
    $aiReset = callFastApiJson('/api/v1/visitors/auto/reset', []);
    $removedProfiles = 0;
    if (isset($db['visitor_profiles']) && is_array($db['visitor_profiles'])) {
        $before = count($db['visitor_profiles']);
        $db['visitor_profiles'] = array_values(array_filter($db['visitor_profiles'], function($vp) {
            $id = strtoupper((string)($vp['id'] ?? ''));
            $isAuto = !empty($vp['is_auto_visitor']) || str_starts_with($id, 'VIS-');
            return !$isAuto;
        }));
        $removedProfiles = $before - count($db['visitor_profiles']);
    }
    if (isset($db['ai_logs']) && is_array($db['ai_logs'])) {
        $db['ai_logs'] = array_values(array_filter($db['ai_logs'], function($l) {
            $vid = strtoupper((string)($l['visitor_id'] ?? ''));
            return !str_starts_with($vid, 'VIS-');
        }));
    }
    save_db_data($db);
    echo json_encode([
        'success' => true,
        'cleared_profiles' => $removedProfiles,
        'ai_cleared' => (int)($aiReset['cleared'] ?? 0),
        'message' => 'Seluruh ID Pengunjung Otomatis (VIS-...) berhasil direset.'
    ]);
    exit;
}

// =========================================================================
// VISITOR & PERSONNEL INTELLIGENCE, FREQUENCY ANALYTICS & STRANGER RE-ID
// =========================================================================

function calc_face_descriptor_distance($desc1, $desc2) {
    if (!is_array($desc1) || !is_array($desc2) || count($desc1) !== 128 || count($desc2) !== 128) {
        return 999.0;
    }
    $sum = 0.0;
    for ($i = 0; $i < 128; $i++) {
        $diff = ((float)$desc1[$i]) - ((float)$desc2[$i]);
        $sum += ($diff * $diff);
    }
    return sqrt($sum);
}

/**
 * Build camera_id -> room map and distinct room summary list from $db['cameras'].
 */
function buildCameraRoomLookup($db) {
    $byId = [];
    $roomsMap = [];
    foreach (($db['cameras'] ?? []) as $cam) {
        $cid = (int)($cam['id'] ?? 0);
        $room = trim((string)($cam['room'] ?? ''));
        if ($cid > 0) {
            $byId[$cid] = $room;
        }
        if ($room !== '') {
            $rk = strtolower($room);
            if (!isset($roomsMap[$rk])) {
                $roomsMap[$rk] = ['name' => $room, 'camera_count' => 0, 'camera_ids' => []];
            }
            $roomsMap[$rk]['camera_count']++;
            if ($cid > 0) $roomsMap[$rk]['camera_ids'][] = $cid;
        }
    }
    return ['by_id' => $byId, 'rooms' => array_values($roomsMap)];
}

/**
 * Resolve a log entry's room: prefer live camera assignment (so newly grouped rooms cover
 * earlier logs from those cameras retroactively), falling back to stored camera_room.
 */
function resolveLogCameraRoom($log, $camRoomById) {
    $cid = (int)($log['camera_id'] ?? 0);
    if ($cid > 0 && isset($camRoomById[$cid]) && $camRoomById[$cid] !== '') {
        return $camRoomById[$cid];
    }
    return trim((string)($log['camera_room'] ?? ''));
}

// 7. LOG VISITOR / STRANGER DETECTION EVENT
if ($action === 'log_visitor_event') {
    $now = date('Y-m-d H:i:s');
    $today = date('Y-m-d');
    $time = date('H:i:s');

    $label = trim($_POST['label'] ?? 'Stranger');
    $category = trim($_POST['category'] ?? 'stranger'); // employee | vip | stranger | guest | blacklist
    $cameraId = (int)($_POST['camera_id'] ?? 5001);
    $cameraTitle = trim($_POST['camera_title'] ?? 'CCTV Camera');
    $camRoomLookup = buildCameraRoomLookup($db);
    $camRoomById = $camRoomLookup['by_id'];
    $cameraRoom = trim((string)($_POST['camera_room'] ?? ''));
    if ($cameraRoom === '' && isset($camRoomById[$cameraId])) {
        $cameraRoom = $camRoomById[$cameraId];
    }
    $direction = trim($_POST['direction'] ?? 'melintas'); // masuk | keluar | melintas
    $confidence = (float)($_POST['confidence'] ?? 95.0);
    $personId = trim($_POST['person_id'] ?? '');
    $autoVisitorId = strtoupper(trim($_POST['auto_visitor_id'] ?? ''));
    if ($autoVisitorId === '' && str_starts_with(strtoupper($personId), 'VIS-')) {
        $autoVisitorId = strtoupper($personId);
    }
    $authVisits = isset($_POST['authoritative_visits']) ? max(1, (int)$_POST['authoritative_visits']) : 0;
    $authTodayVisits = isset($_POST['authoritative_today_visits']) ? max(1, (int)$_POST['authoritative_today_visits']) : 0;
    $countVisitFlag = !isset($_POST['count_visit']) || ((string)$_POST['count_visit'] !== '0');
    $snapshotRaw = trim($_POST['snapshot'] ?? '');
    $rawDescriptor = $_POST['descriptor'] ?? null;
    $descriptor = null;
    if (is_string($rawDescriptor)) {
        $descriptor = json_decode($rawDescriptor, true);
    } else if (is_array($rawDescriptor)) {
        $descriptor = $rawDescriptor;
    }

    // Save base64 snapshot to disk for permanent evidence storage
    $snapshotPath = '';
    if (!empty($snapshotRaw) && str_starts_with($snapshotRaw, 'data:image')) {
        $uploadDir = __DIR__ . '/../assets/uploads/snapshots/';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0777, true);
        }
        $parts = explode(',', $snapshotRaw);
        if (count($parts) === 2) {
            $bin = base64_decode($parts[1]);
            if ($bin !== false) {
                $filename = 'snap_vis_' . date('Ymd_His') . '_' . rand(100, 999) . '.jpg';
                if (@file_put_contents($uploadDir . $filename, $bin)) {
                    $snapshotPath = 'assets/uploads/snapshots/' . $filename;
                }
            }
        }
    } else if (!empty($snapshotRaw)) {
        $snapshotPath = $snapshotRaw;
    }

    if (!isset($db['visitor_profiles']) || !is_array($db['visitor_profiles'])) {
        $db['visitor_profiles'] = [];
    }

    $matchedProfile = null;
    $matchedIndex = -1;

    if ($autoVisitorId !== '') {
        // Authoritative Auto-ID anonymous repeat visitor (VIS-001, VIS-002...) from AI Engine
        foreach ($db['visitor_profiles'] as $idx => $vp) {
            if (strtoupper(trim((string)($vp['id'] ?? ''))) === $autoVisitorId) {
                $matchedProfile = &$db['visitor_profiles'][$idx];
                $matchedIndex = $idx;
                break;
            }
        }
    } else if ($category !== 'stranger') {
        // Employee / VIP / Registered match
        foreach ($db['visitor_profiles'] as $idx => $vp) {
            if ((!empty($personId) && ($vp['id'] == $personId)) || (strtolower(trim($vp['name'])) === strtolower($label))) {
                $matchedProfile = &$db['visitor_profiles'][$idx];
                $matchedIndex = $idx;
                break;
            }
        }
    } else {
        // Stranger re-identification via 128D Face Descriptor
        if (is_array($descriptor) && count($descriptor) === 128) {
            $bestDistance = 999.0;
            $bestIdx = -1;
            foreach ($db['visitor_profiles'] as $idx => $vp) {
                if (($vp['category'] ?? '') === 'stranger' && isset($vp['descriptor']) && is_array($vp['descriptor'])) {
                    $dist = calc_face_descriptor_distance($descriptor, $vp['descriptor']);
                    if ($dist < $bestDistance) {
                        $bestDistance = $dist;
                        $bestIdx = $idx;
                    }
                }
            }
            // Threshold for Face-API.js euclidean distance (0.55 is strict match)
            if ($bestDistance < 0.55 && $bestIdx >= 0) {
                $matchedProfile = &$db['visitor_profiles'][$bestIdx];
                $matchedIndex = $bestIdx;
            }
        }
    }

    // Same-room cross-camera anti-double-counting deduplication (Opsi B):
    // When multiple cameras monitor the SAME room (e.g. CH 2 & CH 3 in "L12 LT3"), seeing the same
    // person on another camera in that room within room_dedup_window_sec (default 60s) updates their
    // last_seen & attaches the secondary camera to the existing visit row WITHOUT incrementing visits!
    if ($matchedProfile && $cameraRoom !== '' && isset($db['ai_logs']) && is_array($db['ai_logs'])) {
        $roomDedupSec = max(10, min(3600, (int)($db['ai_settings']['room_dedup_window_sec'] ?? 60)));
        $nowTs = strtotime($now);
        $matchIdUp = strtoupper(trim((string)($matchedProfile['id'] ?? '')));
        $matchNameLow = strtolower(trim((string)($matchedProfile['name'] ?? '')));
        $dedupIdx = -1;

        foreach ($db['ai_logs'] as $lIdx => $lEntry) {
            $lTs = strtotime((string)($lEntry['timestamp'] ?? ''));
            if ($lTs <= 0) continue;
            $ageSec = $nowTs - $lTs;
            if ($ageSec > $roomDedupSec) {
                break; // ai_logs is ordered newest-first
            }
            if ($ageSec < -5) continue;

            $samePerson = (
                ($matchIdUp !== '' && strtoupper(trim((string)($lEntry['visitor_id'] ?? ''))) === $matchIdUp)
                || ($matchNameLow !== '' && strtolower(trim((string)($lEntry['label'] ?? ''))) === $matchNameLow)
            );
            if (!$samePerson) continue;

            $lRoom = resolveLogCameraRoom($lEntry, $camRoomById);
            if ($lRoom === '' || strcasecmp($lRoom, $cameraRoom) !== 0) continue;

            $isDiffCamSameRoom = ((int)($lEntry['camera_id'] ?? 0) !== $cameraId);
            $isSameCamStaffDup = (!$isDiffCamSameRoom && $autoVisitorId === '' && $ageSec <= min(25, $roomDedupSec));
            if ($isDiffCamSameRoom || $isSameCamStaffDup) {
                $dedupIdx = $lIdx;
                break;
            }
        }

        if ($dedupIdx >= 0) {
            $matchedProfile['last_seen'] = $now;
            $matchedProfile['last_camera_room'] = $cameraRoom;
            $db['ai_logs'][$dedupIdx]['camera_room'] = $cameraRoom;
            $origCamTitle = trim((string)($db['ai_logs'][$dedupIdx]['camera_title'] ?? ''));
            if ($cameraTitle !== '' && strcasecmp($origCamTitle, $cameraTitle) !== 0) {
                $alsoCams = is_array($db['ai_logs'][$dedupIdx]['also_cameras'] ?? null)
                    ? $db['ai_logs'][$dedupIdx]['also_cameras']
                    : [];
                $alreadyListed = false;
                foreach ($alsoCams as $ac) {
                    if (strcasecmp((string)$ac, $cameraTitle) === 0) {
                        $alreadyListed = true;
                        break;
                    }
                }
                if (!$alreadyListed) {
                    $alsoCams[] = $cameraTitle;
                    $db['ai_logs'][$dedupIdx]['also_cameras'] = $alsoCams;
                }
            }
            save_db_data($db);
            echo json_encode([
                'success' => true,
                'deduplicated' => true,
                'dedup_reason' => 'same_room',
                'room' => $cameraRoom,
                'visitor' => $matchedProfile,
                'log' => $db['ai_logs'][$dedupIdx]
            ]);
            exit;
        }
    }

    // Update existing profile or create new one
    if ($matchedProfile) {
        if ($countVisitFlag) {
            if ($autoVisitorId !== '' && $authVisits > 0) {
                $matchedProfile['total_visits'] = max((int)($matchedProfile['total_visits'] ?? 0) + 1, $authVisits);
            } else {
                $matchedProfile['total_visits'] = ($matchedProfile['total_visits'] ?? 0) + 1;
            }
            if (!isset($matchedProfile['daily_visits']) || !is_array($matchedProfile['daily_visits'])) {
                $matchedProfile['daily_visits'] = [];
            }
            if ($autoVisitorId !== '' && $authTodayVisits > 0) {
                $matchedProfile['daily_visits'][$today] = max((int)($matchedProfile['daily_visits'][$today] ?? 0) + 1, $authTodayVisits);
            } else {
                $matchedProfile['daily_visits'][$today] = ($matchedProfile['daily_visits'][$today] ?? 0) + 1;
            }
        }
        $matchedProfile['last_seen'] = $now;
        $matchedProfile['last_camera_id'] = $cameraId;
        $matchedProfile['last_camera_title'] = $cameraTitle;
        $matchedProfile['last_camera_room'] = $cameraRoom;
        $matchedProfile['last_direction'] = $direction;
        if (!empty($snapshotPath)) {
            $matchedProfile['last_snapshot'] = $snapshotPath;
            if (empty($matchedProfile['photo']) || ($autoVisitorId !== '' && str_contains($snapshotPath, 'vis_VIS-'))) {
                $matchedProfile['photo'] = $snapshotPath;
            }
        }
        if (is_array($descriptor) && count($descriptor) === 128) {
            $matchedProfile['descriptor'] = $descriptor;
        }
    } else {
        // Create new visitor profile
        $isAutoVis = ($autoVisitorId !== '');
        $isStranger = ($category === 'stranger' || $isAutoVis);
        if ($isAutoVis) {
            $newId = $autoVisitorId;
            $newName = $autoVisitorId;
        } else {
            $prefix = $isStranger ? 'STR' : 'EMP';
            $num = count($db['visitor_profiles']) + 1;
            $newId = $prefix . '-' . date('Ymd') . '-' . sprintf('%03d', $num);
            $newName = $isStranger ? ('Stranger #' . sprintf('%02d', $num)) : $label;
        }
        $initTotal = ($isAutoVis && $authVisits > 0) ? $authVisits : 1;
        $initToday = ($isAutoVis && $authTodayVisits > 0) ? $authTodayVisits : 1;

        $newProfile = [
            'id' => $newId,
            'name' => $newName,
            'category' => $isAutoVis ? 'stranger' : $category,
            'role_title' => $isAutoVis ? 'Pengunjung Auto-ID' : ($isStranger ? 'Pengunjung Tidak Dikenal' : 'Personil Terdaftar'),
            'is_auto_visitor' => $isAutoVis,
            'photo' => $snapshotPath,
            'last_snapshot' => $snapshotPath,
            'first_seen' => $now,
            'last_seen' => $now,
            'total_visits' => $initTotal,
            'daily_visits' => [
                $today => $initToday
            ],
            'last_camera_id' => $cameraId,
            'last_camera_title' => $cameraTitle,
            'last_camera_room' => $cameraRoom,
            'last_direction' => $direction,
            'notes' => $isAutoVis ? 'Auto-ID biometrik oleh Loewix AI Vision (Repeat-Visitor Tracker)' : ($isStranger ? 'Terdeteksi otomatis oleh AI Camera' : 'Profil terdaftar resmi'),
            'descriptor' => (is_array($descriptor) && count($descriptor) === 128) ? $descriptor : null
        ];
        $db['visitor_profiles'][] = $newProfile;
        $matchedProfile = $newProfile;
    }

    // Record persistent detection event in ai_logs
    if (!isset($db['ai_logs']) || !is_array($db['ai_logs'])) {
        $db['ai_logs'] = [];
    }
    $logId = count($db['ai_logs']) > 0 ? (max(array_column($db['ai_logs'], 'id')) + 1) : 1;

    $roomDetailTag = ($cameraRoom !== '') ? " [Ruangan: {$cameraRoom}]" : '';
    $newLog = [
        'id' => $logId,
        'user_id' => $userId,
        'visitor_id' => $matchedProfile['id'],
        'label' => $matchedProfile['name'],
        'category' => $matchedProfile['category'],
        'confidence' => $confidence,
        'camera_id' => $cameraId,
        'camera_title' => $cameraTitle,
        'camera_room' => $cameraRoom,
        'direction' => $direction,
        'snapshot' => $snapshotPath ?: ($matchedProfile['photo'] ?? ''),
        'timestamp' => $now,
        'date' => $today,
        'time' => $time,
        'details' => "[{$direction}] {$matchedProfile['name']} di {$cameraTitle}{$roomDetailTag} (Total kunjungan: {$matchedProfile['total_visits']}x)"
    ];

    array_unshift($db['ai_logs'], $newLog);
    // Keep last 5000 logs (~7-10 days across 6 cameras) for yesterday & multi-day investigation
    if (count($db['ai_logs']) > 5000) {
        $db['ai_logs'] = array_slice($db['ai_logs'], 0, 5000);
    }

    save_db_data($db);

    echo json_encode([
        'success' => true,
        'visitor' => $matchedProfile,
        'log' => $newLog
    ]);
    exit;
}

function shouldPreferRegisteredFaceAvatar($curPhoto, $regPhoto) {
    $reg = trim((string)$regPhoto);
    if ($reg === '' || str_starts_with($reg, 'data:image') || isPhotoMissingOnDisk($reg)) {
        return false;
    }
    $cur = trim((string)$curPhoto);
    if (isPhotoMissingOnDisk($cur)) return true;
    return str_contains($cur, 'assets/uploads/snapshots/') || str_contains($cur, 'vis_VIS-');
}

function buildRegisteredFacesSummary($db) {
    $byLow = [];
    foreach (($db['ai_faces'] ?? []) as $af) {
        $nm = trim((string)($af['name'] ?? ''));
        if (!isRealPersonName($nm)) continue;
        $low = strtolower($nm);
        // Use the configured primary enrollment photo on disk; fall back to extra_photos only if missing or base64
        $photo = trim((string)($af['photo'] ?? ''));
        $isBase64 = str_starts_with($photo, 'data:image');
        if (!$isBase64 && isPhotoMissingOnDisk($photo)) $photo = '';
        if ($photo === '' || $isBase64) {
            $firstCleanFile = '';
            foreach ((array)($af['extra_photos'] ?? []) as $ep) {
                $epStr = trim((string)$ep);
                if ($epStr === '' || str_starts_with($epStr, 'data:image') || isPhotoMissingOnDisk($epStr)) continue;
                if ($firstCleanFile === '') $firstCleanFile = $epStr;
                if (!str_contains(basename($epStr), 'auto_')) {
                    $photo = $epStr;
                    break;
                }
            }
            if (($photo === '' || $isBase64) && $firstCleanFile !== '') {
                $photo = $firstCleanFile;
            }
        }
        $byLow[$low] = [
            'name' => $nm,
            'category' => strtolower(trim((string)($af['category'] ?? 'employee'))) ?: 'employee',
            'role_title' => trim((string)($af['role_title'] ?? 'Staff')),
            'photo' => $photo
        ];
    }
    foreach (($db['visitor_profiles'] ?? []) as $vp) {
        $nm = trim((string)($vp['name'] ?? ''));
        $idUp = strtoupper(trim((string)($vp['id'] ?? '')));
        if (!isRealPersonName($nm) || str_starts_with($idUp, 'VIS-')) continue;
        $low = strtolower($nm);
        if (!isset($byLow[$low])) {
            $photo = trim((string)($vp['photo'] ?? ''));
            if (isPhotoMissingOnDisk($photo)) $photo = '';
            $cat = strtolower(trim((string)($vp['category'] ?? 'guest')));
            if ($cat === '' || $cat === 'stranger') $cat = 'guest';
            $byLow[$low] = [
                'name' => $nm,
                'category' => $cat,
                'role_title' => trim((string)($vp['role_title'] ?? 'Tamu Resmi')),
                'photo' => $photo
            ];
        }
    }
    $list = array_values($byLow);
    usort($list, fn($a, $b) => strcasecmp($a['name'], $b['name']));
    return ['list' => $list, 'by_low' => $byLow];
}

// 8. GET VISITOR INTELLIGENCE & FREQUENCY ANALYTICS
if ($action === 'manual_merge_visitors') {
    $sourceIds = parseVisitorCodeList($_POST['source_ids'] ?? $_GET['source_ids'] ?? '');
    $targetType = strtolower(trim((string)($_POST['target_type'] ?? 'registered')));
    $targetName = trim((string)($_POST['target_name'] ?? ''));
    $targetCategory = strtolower(trim((string)($_POST['target_category'] ?? '')));
    $trainAiRaw = strtolower(trim((string)($_POST['train_ai'] ?? '1')));
    $trainAi = in_array($trainAiRaw, ['1', 'true', 'yes', 'on'], true);

    $cleanIds = [];
    foreach ($sourceIds as $sid) {
        $c = strtoupper(trim((string)$sid));
        if ($c !== '') $cleanIds[$c] = true;
    }
    // Also pull in any prior VIS aliases recorded in promoted_from so AI SQLite retires all of them too
    foreach (($db['visitor_profiles'] ?? []) as $vpA) {
        $vpIdUp = strtoupper(trim((string)($vpA['id'] ?? '')));
        if (isset($cleanIds[$vpIdUp]) && !empty($vpA['promoted_from'])) {
            foreach (explode(',', (string)$vpA['promoted_from']) as $alias) {
                $alUp = strtoupper(trim($alias));
                if (str_starts_with($alUp, 'VIS-')) $cleanIds[$alUp] = true;
            }
        }
    }
    $cleanList = array_values(array_keys($cleanIds));

    if (empty($cleanList)) {
        echo json_encode(['success' => false, 'message' => 'Pilih minimal 1 kartu VIS terlebih dahulu.']);
        exit;
    }

    if ($targetType === 'vis') {
        $visOnly = array_values(array_filter($cleanList, fn($c) => str_starts_with($c, 'VIS-')));
        if (count($visOnly) < 2) {
            echo json_encode(['success' => false, 'message' => 'Pilih minimal 2 kartu VIS untuk digabungkan menjadi 1 ID VIS.']);
            exit;
        }
        // Keep the earliest/lowest VIS-xxx number as primary
        usort($visOnly, function($a, $b) {
            $na = (int)preg_replace('/\D+/', '', $a);
            $nb = (int)preg_replace('/\D+/', '', $b);
            return $na <=> $nb;
        });
        $keepCode = $visOnly[0];
        $dupCodes = array_slice($visOnly, 1);

        callFastApiJson('/api/v1/visitors/auto/merge-manual', [
            'visitor_codes' => $visOnly,
            'target_code' => $keepCode
        ], 15);

        $freshDb = get_db_data();
        $mr = mergeVisitorProfilesInDb($freshDb, $dupCodes, $keepCode, 'stranger', 'Pengunjung Auto-ID', '');
        if (!empty($mr['changed'])) {
            save_db_data($freshDb);
        }
        $mergedList = !empty($mr['merged_codes']) ? $mr['merged_codes'] : $dupCodes;
        echo json_encode([
            'success' => true,
            'target_type' => 'vis',
            'target_id' => $keepCode,
            'merged_codes' => $mergedList,
            'copied_angles' => 0,
            'total_visits' => intval($mr['total_visits'] ?? 0),
            'message' => 'Berhasil menggabungkan ' . implode(', ', $mergedList) . " ke {$keepCode}!"
        ]);
        exit;
    }

    // Merge into a named / registered person (e.g. Chika, PRISKA, or new custom name)
    if (!isRealPersonName($targetName)) {
        echo json_encode(['success' => false, 'message' => 'Pilih nama personil terdaftar atau ketik nama tujuan yang valid.']);
        exit;
    }

    $regInfo = buildRegisteredFacesSummary($db);
    $foundReg = $regInfo['by_low'][strtolower($targetName)] ?? null;
    if ($foundReg) {
        $targetName = $foundReg['name']; // preserve exact canonical casing (e.g. "Chika")
        if ($targetCategory === '' || $targetCategory === 'stranger') {
            $targetCategory = $foundReg['category'];
        }
        $roleTitle = $foundReg['role_title'] ?: 'Staff';
        $prefPhoto = $foundReg['photo'] ?: '';
    } else {
        if ($targetCategory === '' || $targetCategory === 'stranger') {
            $targetCategory = 'guest';
        }
        $roleTitle = ($targetCategory === 'vip') ? 'VIP / Member' : (($targetCategory === 'blacklist') ? 'Waspada' : (($targetCategory === 'employee') ? 'Staff' : 'Tamu Resmi'));
        $prefPhoto = '';
        // Register new named person in ai_faces from the selected VIS cards' best snapshot
        $regDb = get_db_data();
        $regRes = ensureRegisteredFaceForName($regDb, $targetName, $targetCategory, $roleTitle, 'Digabungkan manual dari ' . implode(', ', $cleanList), $cleanList, []);
        if (!empty($regRes['created'])) {
            save_db_data($regDb);
            foreach (($regDb['ai_faces'] ?? []) as $afNew) {
                if (strcasecmp(trim((string)($afNew['name'] ?? '')), $targetName) === 0 && !isPhotoMissingOnDisk($afNew['photo'] ?? '')) {
                    $prefPhoto = (string)$afNew['photo'];
                    break;
                }
            }
        }
    }

    $mRes = resolveAndMergeMatchingVisitors($targetName, $targetCategory, $roleTitle, $prefPhoto, '', $cleanList, [], $trainAi);
    $mergedCodes = !empty($mRes['merged_codes']) ? $mRes['merged_codes'] : $cleanList;
    $copiedAngles = intval($mRes['copied_angles'] ?? 0);

    $msg = 'Berhasil menggabungkan ' . count($mergedCodes) . ' kartu (' . implode(', ', $mergedCodes) . ") ke {$targetName}!";
    if ($trainAi && $copiedAngles > 0) {
        $msg .= " +{$copiedAngles} sudut wajah tajam berhasil dilatih ke AI (membantu kenali tanpa kacamata / sudut baru).";
    } elseif ($trainAi) {
        $msg .= ' Foto yang buram otomatis dilewati demi menjaga akurasi AI.';
    }

    echo json_encode([
        'success' => true,
        'target_type' => 'registered',
        'target_name' => $targetName,
        'target_id' => $mRes['target_id'] ?? '',
        'merged_codes' => $mergedCodes,
        'copied_angles' => $copiedAngles,
        'total_visits' => intval($mRes['total_visits'] ?? 0),
        'message' => $msg
    ]);
    exit;
}

if ($action === 'merge_duplicate_visitors') {
    $sync = syncMergedVisitorsFromFastApi($db, true);
    if (!empty($sync['ai_unreachable'])) {
        echo json_encode(['success' => false, 'message' => 'AI Engine tidak merespons saat menggabungkan duplikat VIS.']);
        exit;
    }
    $cnt = intval($sync['merged_count'] ?? 0);
    $aiNow = intval($sync['ai_merged_now'] ?? 0);
    $pairs = $sync['merged_pairs'] ?? [];
    if ($cnt > 0) {
        $msg = "Berhasil menggabungkan {$cnt} profil duplikat: " . implode(', ', array_slice($pairs, 0, 8)) . ($cnt > 8 ? ' ...' : '.');
    } elseif ($aiNow > 0) {
        $msg = "Berhasil menggabungkan {$aiNow} profil duplikat di AI Engine.";
    } else {
        $msg = 'Tidak ditemukan profil VIS duplikat yang cocok untuk digabung.';
    }
    echo json_encode([
        'success' => true,
        'merged_count' => max($cnt, $aiNow),
        'merged_pairs' => $pairs,
        'message' => $msg
    ]);
    exit;
}

if ($action === 'get_visitor_analytics') {
    $today = date('Y-m-d');
    if (!isset($db['visitor_profiles'])) $db['visitor_profiles'] = [];
    if (!isset($db['ai_logs'])) $db['ai_logs'] = [];
    // Lightweight (throttled 20s) sync of any VIS-xxx duplicates merged/promoted in FastAPI SQLite
    syncMergedVisitorsFromFastApi($db, false);

    $roomFilter = trim((string)($_GET['room'] ?? $_POST['room'] ?? ''));
    if (strtolower($roomFilter) === 'all') $roomFilter = '';
    $camRoomLookup = buildCameraRoomLookup($db);
    $camRoomById = $camRoomLookup['by_id'];

    // Calculate Today's KPI metrics (optionally scoped to selected room)
    $totalVisitsToday = 0;
    $karyawanToday = 0;
    $strangerToday = 0;
    $blacklistToday = 0;
    $todayPeopleMap = [];
    $hourlyTraffic = array_fill(0, 24, 0);

    $filteredLogs = [];
    $roomTotalByKey = [];
    $roomTodayByKey = [];
    $roomLastSeenByKey = [];
    $roomLastCamByKey = [];

    foreach ($db['ai_logs'] as $l) {
        $lRoom = resolveLogCameraRoom($l, $camRoomById);
        if ($roomFilter !== '' && strcasecmp($lRoom, $roomFilter) !== 0) {
            continue;
        }
        $l['camera_room'] = $lRoom;
        $filteredLogs[] = $l;

        $vIdKey = strtoupper(trim((string)($l['visitor_id'] ?? '')));
        $vNameKey = strtolower(trim((string)($l['label'] ?? '')));
        $logDate = $l['date'] ?? substr($l['timestamp'] ?? '', 0, 10);

        if ($roomFilter !== '') {
            if ($vIdKey !== '') {
                $roomTotalByKey['id:' . $vIdKey] = ($roomTotalByKey['id:' . $vIdKey] ?? 0) + 1;
                if ($logDate === $today) $roomTodayByKey['id:' . $vIdKey] = ($roomTodayByKey['id:' . $vIdKey] ?? 0) + 1;
                if (!isset($roomLastSeenByKey['id:' . $vIdKey])) {
                    $roomLastSeenByKey['id:' . $vIdKey] = $l['timestamp'] ?? '';
                    $roomLastCamByKey['id:' . $vIdKey] = $l['camera_title'] ?? '';
                }
            }
            if ($vNameKey !== '') {
                $roomTotalByKey['nm:' . $vNameKey] = ($roomTotalByKey['nm:' . $vNameKey] ?? 0) + 1;
                if ($logDate === $today) $roomTodayByKey['nm:' . $vNameKey] = ($roomTodayByKey['nm:' . $vNameKey] ?? 0) + 1;
                if (!isset($roomLastSeenByKey['nm:' . $vNameKey])) {
                    $roomLastSeenByKey['nm:' . $vNameKey] = $l['timestamp'] ?? '';
                    $roomLastCamByKey['nm:' . $vNameKey] = $l['camera_title'] ?? '';
                }
            }
        }

        if ($logDate === $today) {
            $totalVisitsToday++;
            $cat = strtolower($l['category'] ?? '');
            if ($cat === 'stranger') {
                $strangerToday++;
            } else if ($cat === 'blacklist') {
                $blacklistToday++;
            } else {
                $karyawanToday++;
            }

            $vId = $l['visitor_id'] ?? ($l['label'] ?? '');
            if ($vId) $todayPeopleMap[$vId] = true;

            $hour = (int)date('H', strtotime($l['timestamp']));
            if ($hour >= 0 && $hour < 24) {
                $hourlyTraffic[$hour]++;
            }
        }
    }

    // Prepare visitor profiles (room-scoped counts when a room filter is active)
    $regFacesSummary = buildRegisteredFacesSummary($db);
    $regByLow = $regFacesSummary['by_low'];
    $profiles = [];
    foreach ($db['visitor_profiles'] as $vp) {
        $p = $vp;
        unset($p['descriptor']);
        $nmLow = strtolower(trim((string)($p['name'] ?? '')));
        $curPhoto = trim((string)($p['photo'] ?? ''));
        $regPhoto = $regByLow[$nmLow]['photo'] ?? '';
        if (shouldPreferRegisteredFaceAvatar($curPhoto, $regPhoto)) {
            $p['photo'] = $regPhoto;
        } elseif (isPhotoMissingOnDisk($curPhoto) && !isPhotoMissingOnDisk($p['last_snapshot'] ?? '')) {
            $p['photo'] = $p['last_snapshot'];
        }
        $lCid = (int)($p['last_camera_id'] ?? 0);
        $p['last_camera_room'] = ($lCid > 0 && !empty($camRoomById[$lCid]))
            ? $camRoomById[$lCid]
            : trim((string)($p['last_camera_room'] ?? ''));

        if ($roomFilter !== '') {
            $idK = 'id:' . strtoupper(trim((string)($p['id'] ?? '')));
            $nmK = 'nm:' . strtolower(trim((string)($p['name'] ?? '')));
            $rTot = $roomTotalByKey[$idK] ?? ($roomTotalByKey[$nmK] ?? 0);
            if ($rTot <= 0) continue;
            $rToday = $roomTodayByKey[$idK] ?? ($roomTodayByKey[$nmK] ?? 0);
            $p['total_visits'] = $rTot;
            $p['daily_visits'] = [$today => $rToday];
            $p['last_seen'] = $roomLastSeenByKey[$idK] ?? ($roomLastSeenByKey[$nmK] ?? ($p['last_seen'] ?? ''));
            $p['last_camera_title'] = $roomLastCamByKey[$idK] ?? ($roomLastCamByKey[$nmK] ?? ($p['last_camera_title'] ?? ''));
            $p['last_camera_room'] = $roomFilter;
            $p['room_filtered'] = true;
        }
        $profiles[] = $p;
    }

    // Sort visitor profiles by today's visits, then total visits
    usort($profiles, function($a, $b) use ($today) {
        $aToday = $a['daily_visits'][$today] ?? 0;
        $bToday = $b['daily_visits'][$today] ?? 0;
        if ($aToday !== $bToday) {
            return $bToday <=> $aToday;
        }
        return ($b['total_visits'] ?? 0) <=> ($a['total_visits'] ?? 0);
    });

    $lightProfiles = array_slice($profiles, 0, 50);
    $recentLogs = array_slice($filteredLogs, 0, 50);

    $repeatVisitorsTotal = 0;
    $autoVisitorsTotal = 0;
    foreach ($profiles as $vp) {
        if ((int)($vp['total_visits'] ?? 0) >= 2) $repeatVisitorsTotal++;
        $vidUp = strtoupper((string)($vp['id'] ?? ''));
        if (!empty($vp['is_auto_visitor']) || str_starts_with($vidUp, 'VIS-')) $autoVisitorsTotal++;
    }

    echo json_encode([
        'success' => true,
        'today' => $today,
        'active_room' => $roomFilter,
        'rooms' => $camRoomLookup['rooms'],
        'registered_faces' => array_map(fn($r) => ['name' => $r['name'], 'category' => $r['category'], 'role_title' => $r['role_title']], $regFacesSummary['list']),
        'summary' => [
            'total_visits_today' => $totalVisitsToday,
            'unique_people_today' => count($todayPeopleMap),
            'karyawan_today' => $karyawanToday,
            'stranger_today' => $strangerToday,
            'blacklist_today' => $blacklistToday,
            'total_registered_profiles' => count($profiles),
            'repeat_visitors_total' => $repeatVisitorsTotal,
            'auto_visitors_total' => $autoVisitorsTotal
        ],
        'ai_settings' => $db['ai_settings'],
        'hourly_traffic' => $hourlyTraffic,
        'top_visitors' => $lightProfiles,
        'recent_logs' => $recentLogs
    ]);
    exit;
}

// 9. SEARCH & INVESTIGATION ENGINE
if ($action === 'search_visitors') {
    $keyword = strtolower(trim($_POST['keyword'] ?? $_GET['keyword'] ?? ''));
    $catFilter = strtolower(trim($_POST['category'] ?? $_GET['category'] ?? 'all'));
    $repeatOnly = !empty($_POST['repeat_only']) || !empty($_GET['repeat_only']) || ($catFilter === 'repeat');
    if ($catFilter === 'repeat') $catFilter = 'all';
    $dateFilter = trim($_POST['date_filter'] ?? $_GET['date_filter'] ?? 'all');
    $camFilter = (int)($_POST['camera_id'] ?? $_GET['camera_id'] ?? 0);
    $roomFilter = trim((string)($_POST['room'] ?? $_GET['room'] ?? ''));
    if (strtolower($roomFilter) === 'all') $roomFilter = '';

    if (!isset($db['visitor_profiles'])) $db['visitor_profiles'] = [];
    if (!isset($db['ai_logs'])) $db['ai_logs'] = [];

    $camRoomLookup = buildCameraRoomLookup($db);
    $camRoomById = $camRoomLookup['by_id'];

    $today = date('Y-m-d');
    $startDate = '';
    if ($dateFilter === 'today') {
        $startDate = $today;
    } else if ($dateFilter === 'yesterday') {
        $startDate = date('Y-m-d', strtotime('-1 day'));
    } else if ($dateFilter === 'last_7_days') {
        $startDate = date('Y-m-d', strtotime('-7 days'));
    } else if ($dateFilter === 'last_30_days') {
        $startDate = date('Y-m-d', strtotime('-30 days'));
    } else if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFilter)) {
        $startDate = $dateFilter;
    }

    // Filter matching logs
    $matchingLogs = [];
    $matchedVisitorIds = [];
    $matchedVisitorNames = [];
    $scopedCountsByKey = [];
    $scopedTodayByKey = [];

    foreach ($db['ai_logs'] as $l) {
        $logDate = $l['date'] ?? substr($l['timestamp'] ?? '', 0, 10);
        $lCat = strtolower($l['category'] ?? '');
        $lCam = (int)($l['camera_id'] ?? 0);
        $lName = strtolower($l['label'] ?? '');
        $lVisId = strtolower($l['visitor_id'] ?? '');
        $lRoom = resolveLogCameraRoom($l, $camRoomById);

        // Date check
        if (!empty($startDate)) {
            if ($dateFilter === 'yesterday' || preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFilter)) {
                if ($logDate !== $startDate) continue;
            } else if ($dateFilter === 'today') {
                if ($logDate !== $today) continue;
            } else {
                if ($logDate < $startDate) continue;
            }
        }

        // Category check
        if ($catFilter !== 'all' && $lCat !== $catFilter) {
            continue;
        }

        // Room check
        if ($roomFilter !== '' && strcasecmp($lRoom, $roomFilter) !== 0) {
            continue;
        }

        // Camera check
        if ($camFilter > 0 && $lCam !== $camFilter) {
            continue;
        }

        // Keyword check
        if (!empty($keyword)) {
            $matchKey = (
                str_contains($lName, $keyword)
                || str_contains($lVisId, $keyword)
                || str_contains(strtolower($l['camera_title'] ?? ''), $keyword)
                || str_contains(strtolower($lRoom), $keyword)
            );
            if (!$matchKey) continue;
        }

        $l['camera_room'] = $lRoom;
        $matchingLogs[] = $l;
        if (!empty($l['visitor_id'])) {
            $matchedVisitorIds[$l['visitor_id']] = true;
            $kId = 'id:' . strtoupper(trim((string)$l['visitor_id']));
            $scopedCountsByKey[$kId] = ($scopedCountsByKey[$kId] ?? 0) + 1;
            if ($logDate === $today) $scopedTodayByKey[$kId] = ($scopedTodayByKey[$kId] ?? 0) + 1;
        }
        if ($lName !== '') {
            $matchedVisitorNames[$lName] = true;
            $kNm = 'nm:' . $lName;
            $scopedCountsByKey[$kNm] = ($scopedCountsByKey[$kNm] ?? 0) + 1;
            if ($logDate === $today) $scopedTodayByKey[$kNm] = ($scopedTodayByKey[$kNm] ?? 0) + 1;
        }
    }

    // Filter matching visitor profiles
    $regFacesSearch = buildRegisteredFacesSummary($db);
    $regByLowSearch = $regFacesSearch['by_low'];
    $hasScopedLocationFilter = ($roomFilter !== '' || $camFilter > 0);
    $matchingProfiles = [];
    foreach ($db['visitor_profiles'] as $vp) {
        $vId = $vp['id'] ?? '';
        $vName = strtolower($vp['name'] ?? '');
        $vCat = strtolower($vp['category'] ?? '');

        $hasLogMatch = isset($matchedVisitorIds[$vId]) || ($vName !== '' && isset($matchedVisitorNames[$vName]));
        $directKeywordMatch = empty($keyword) || str_contains($vName, $keyword) || str_contains(strtolower($vId), $keyword);
        $catMatch = ($catFilter === 'all' || $vCat === $catFilter);

        $matchesScope = $hasScopedLocationFilter
            ? ($hasLogMatch && $directKeywordMatch)
            : ($hasLogMatch || $directKeywordMatch);

        if ($matchesScope && $catMatch) {
            $p = $vp;
            unset($p['descriptor']);
            $curPhotoS = trim((string)($p['photo'] ?? ''));
            $regPhotoS = $regByLowSearch[$vName]['photo'] ?? '';
            if (shouldPreferRegisteredFaceAvatar($curPhotoS, $regPhotoS)) {
                $p['photo'] = $regPhotoS;
            } elseif (isPhotoMissingOnDisk($curPhotoS) && !isPhotoMissingOnDisk($p['last_snapshot'] ?? '')) {
                $p['photo'] = $p['last_snapshot'];
            }
            $lCid = (int)($p['last_camera_id'] ?? 0);
            $p['last_camera_room'] = ($lCid > 0 && !empty($camRoomById[$lCid]))
                ? $camRoomById[$lCid]
                : trim((string)($p['last_camera_room'] ?? ''));
            if ($hasScopedLocationFilter) {
                $idK = 'id:' . strtoupper(trim((string)$vId));
                $nmK = 'nm:' . $vName;
                $sTot = $scopedCountsByKey[$idK] ?? ($scopedCountsByKey[$nmK] ?? 0);
                $sTod = $scopedTodayByKey[$idK] ?? ($scopedTodayByKey[$nmK] ?? 0);
                $p['total_visits'] = $sTot;
                $p['daily_visits'] = [$today => $sTod];
                if ($roomFilter !== '') $p['last_camera_room'] = $roomFilter;
            }
            $repeatMatch = (!$repeatOnly || (int)($p['total_visits'] ?? 0) >= 2);
            if ($repeatMatch) {
                $matchingProfiles[] = $p;
            }
        }
    }
    usort($matchingProfiles, function($a, $b) {
        return (int)($b['total_visits'] ?? 0) <=> (int)($a['total_visits'] ?? 0);
    });

    echo json_encode([
        'success' => true,
        'active_room' => $roomFilter,
        'rooms' => $camRoomLookup['rooms'],
        'count_visitors' => count($matchingProfiles),
        'count_logs' => count($matchingLogs),
        'visitors' => array_slice($matchingProfiles, 0, 50),
        'logs' => array_slice($matchingLogs, 0, 100)
    ]);
    exit;
}

// 10. GET INDIVIDUAL VISITOR INVESTIGATION PROFILE & DOSSIER
if ($action === 'get_visitor_detail') {
    $visitorId = trim($_POST['visitor_id'] ?? $_GET['visitor_id'] ?? '');
    if (empty($visitorId)) {
        echo json_encode(['success' => false, 'message' => 'visitor_id wajib diisi.']);
        exit;
    }

    if (!isset($db['visitor_profiles'])) $db['visitor_profiles'] = [];
    if (!isset($db['ai_logs'])) $db['ai_logs'] = [];
    if (!empty(consolidateDuplicateNamedProfiles($db))) {
        save_db_data($db);
    }

    $profile = null;
    foreach ($db['visitor_profiles'] as $vp) {
        if (($vp['id'] ?? '') === $visitorId || strtolower(trim($vp['name'] ?? '')) === strtolower($visitorId)) {
            $profile = $vp;
            break;
        }
    }
    if (!$profile) {
        // Old VIS-xxx / merged ID -> follow promoted_from to the surviving card
        $vidUpLookup = strtoupper($visitorId);
        foreach ($db['visitor_profiles'] as $vp) {
            $from = array_map('trim', explode(',', strtoupper((string)($vp['promoted_from'] ?? ''))));
            if (in_array($vidUpLookup, $from, true)) {
                $profile = $vp;
                break;
            }
        }
    }

    if (!$profile) {
        echo json_encode(['success' => false, 'message' => 'Profil pengunjung tidak ditemukan.']);
        exit;
    }

    // Gather all logs for this visitor
    $camRoomLookup = buildCameraRoomLookup($db);
    $camRoomById = $camRoomLookup['by_id'];
    $logs = [];
    $dailyBreakdown = [];

    foreach ($db['ai_logs'] as $l) {
        if (($l['visitor_id'] ?? '') === $profile['id'] || strtolower(trim($l['label'] ?? '')) === strtolower($profile['name'])) {
            $lRoom = resolveLogCameraRoom($l, $camRoomById);
            $l['camera_room'] = $lRoom;
            $logs[] = $l;
            $d = $l['date'] ?? substr($l['timestamp'] ?? '', 0, 10);
            if (!isset($dailyBreakdown[$d])) {
                $dailyBreakdown[$d] = [
                    'date' => $d,
                    'count' => 0,
                    'first_time' => $l['timestamp'],
                    'last_time' => $l['timestamp'],
                    'cameras' => [],
                    'rooms' => []
                ];
            }
            $dailyBreakdown[$d]['count']++;
            if ($l['timestamp'] < $dailyBreakdown[$d]['first_time']) {
                $dailyBreakdown[$d]['first_time'] = $l['timestamp'];
            }
            if ($l['timestamp'] > $dailyBreakdown[$d]['last_time']) {
                $dailyBreakdown[$d]['last_time'] = $l['timestamp'];
            }
            if (!empty($l['camera_title']) && !in_array($l['camera_title'], $dailyBreakdown[$d]['cameras'])) {
                $dailyBreakdown[$d]['cameras'][] = $l['camera_title'];
            }
            if ($lRoom !== '' && !in_array($lRoom, $dailyBreakdown[$d]['rooms'])) {
                $dailyBreakdown[$d]['rooms'][] = $lRoom;
            }
        }
    }

    // Sort daily breakdown by date desc
    krsort($dailyBreakdown);
    unset($profile['descriptor']);
    $curPhotoD = trim((string)($profile['photo'] ?? ''));
    $regDet = buildRegisteredFacesSummary($db);
    $pLow = strtolower(trim((string)($profile['name'] ?? '')));
    $regPhotoD = $regDet['by_low'][$pLow]['photo'] ?? '';
    if (shouldPreferRegisteredFaceAvatar($curPhotoD, $regPhotoD)) {
        $profile['photo'] = $regPhotoD;
    } elseif (isPhotoMissingOnDisk($curPhotoD)) {
        foreach ($logs as $lg) {
            if (!isPhotoMissingOnDisk($lg['snapshot'] ?? '')) {
                $profile['photo'] = $lg['snapshot'];
                break;
            }
        }
    }

    echo json_encode([
        'success' => true,
        'profile' => $profile,
        'daily_breakdown' => array_values($dailyBreakdown),
        'timeline' => array_slice($logs, 0, 100)
    ]);
    exit;
}

// 11. UPDATE VISITOR PROFILE (RENAME / RECLASSIFY / ADD INVESTIGATION NOTES)
if ($action === 'update_visitor_profile') {
    $visitorId = trim($_POST['visitor_id'] ?? '');
    $newName = trim($_POST['name'] ?? '');
    $newCategory = trim($_POST['category'] ?? '');
    $notes = trim($_POST['notes'] ?? '');

    if (empty($visitorId) || empty($newName)) {
        echo json_encode(['success' => false, 'message' => 'ID Pengunjung dan Nama wajib diisi.']);
        exit;
    }

    $vidUp = strtoupper($visitorId);
    $nameLow = strtolower($newName);
    $hasRealCustomName = (
        !str_starts_with(strtoupper($newName), 'VIS-')
        && !in_array($nameLow, ['stranger', 'tamu', 'pengunjung', 'unknown', 'orang (pengunjung)'], true)
    );
    // If user gave a real name to a VIS-xxx profile (e.g. "PRISKA") but forgot to change dropdown from "stranger",
    // automatically upgrade to "guest" so it registers into AI/FAISS and merges matching VIS duplicates!
    if (str_starts_with($vidUp, 'VIS-') && $hasRealCustomName && ($newCategory === '' || strtolower($newCategory) === 'stranger')) {
        $newCategory = 'guest';
    }

    if (!isset($db['visitor_profiles'])) $db['visitor_profiles'] = [];

    $found = false;
    $updatedProfile = null;
    foreach ($db['visitor_profiles'] as &$vp) {
        if (($vp['id'] ?? '') === $visitorId) {
            $oldName = $vp['name'];
            $vp['name'] = $newName;
            if (!empty($newCategory)) $vp['category'] = $newCategory;
            if ($notes !== '') $vp['notes'] = $notes;
            $found = true;
            $updatedProfile = $vp;

            // Also update matching entries in ai_logs
            if (isset($db['ai_logs']) && is_array($db['ai_logs'])) {
                foreach ($db['ai_logs'] as &$l) {
                    if (($l['visitor_id'] ?? '') === $visitorId || ($l['label'] ?? '') === $oldName) {
                        $l['label'] = $newName;
                        if (!empty($newCategory)) $l['category'] = $newCategory;
                    }
                }
                unset($l);
            }
            break;
        }
    }
    unset($vp);

    if ($found) {
        // If promoting a VIS-xxx anonymous visitor to an official person category, retire VIS-xxx in AI Engine
        // and enroll their captured face portrait into registered FAISS so future visits show their real name!
        $vidUp = strtoupper($visitorId);
        $promoteB64 = '';
        $snapPhotoForPromote = '';
        $isPromotingVis = (str_starts_with($vidUp, 'VIS-') && ($hasRealCustomName || (!empty($newCategory) && strtolower($newCategory) !== 'stranger')));
        if ($isPromotingVis) {
            $snapPhoto = $updatedProfile['photo'] ?? ($updatedProfile['last_snapshot'] ?? '');
            $snapPhotoForPromote = $snapPhoto;
            // Photo may be a file path OR base64 data URI (CCTV snapshot) -> register into ai_faces + FAISS either way
            $promoteB64 = resolvePhotoToDataUri($snapPhoto);
            $roleTitleReg = ($newCategory === 'vip') ? 'VIP / Member' : (($newCategory === 'blacklist') ? 'Waspada' : (($newCategory === 'employee') ? 'Staff' : 'Tamu Resmi'));
            $regRes = ensureRegisteredFaceForName($db, $newName, $newCategory, $roleTitleReg, $notes ?: "Dipromosikan dari {$vidUp}", [$vidUp], [$snapPhoto]);
            if ($promoteB64 === '' && !empty($regRes['created'])) {
                foreach ($db['ai_faces'] as $afR) {
                    if (strcasecmp(trim((string)($afR['name'] ?? '')), $newName) === 0) {
                        $promoteB64 = resolvePhotoToDataUri($afR['photo'] ?? '');
                        break;
                    }
                }
            }
        }
        save_db_data($db);
        $mergedVisitors = [];
        $newVisitorId = $visitorId;
        if ($isPromotingVis) {
            $roleTitleP = ($newCategory === 'vip') ? 'VIP / Member' : (($newCategory === 'blacklist') ? 'Waspada' : (($newCategory === 'employee') ? 'Staff' : 'Tamu Resmi'));
            $trainAiSingle = in_array(strtolower(trim((string)($_POST['train_ai'] ?? '0'))), ['1', 'true', 'yes', 'on'], true);
            $mRes = resolveAndMergeMatchingVisitors($newName, $newCategory, $roleTitleP, $snapPhotoForPromote, $promoteB64, [$vidUp], [], $trainAiSingle);
            $mergedVisitors = $mRes['merged_codes'] ?? [];
            $copiedSingle = intval($mRes['copied_angles'] ?? 0);
            if (!empty($mRes['target_id'])) {
                $newVisitorId = $mRes['target_id'];
            }
        }
        $msg = $isPromotingVis
            ? "Profil {$newName} berhasil didaftarkan ke AI & diperbarui!"
            : "Profil {$newName} berhasil diperbarui!";
        if (count($mergedVisitors) > 1) {
            $msg .= ' Duplikat ' . implode(', ', $mergedVisitors) . ' otomatis digabung.';
        } elseif ($isPromotingVis && count($mergedVisitors) === 1) {
            $msg .= ' Riwayat ' . $mergedVisitors[0] . ' berhasil dihubungkan.';
        }
        if ($isPromotingVis && !empty($copiedSingle)) {
            $msg .= " +{$copiedSingle} sudut wajah dilatih ke AI.";
        }
        echo json_encode([
            'success' => true,
            'promoted' => $isPromotingVis,
            'new_visitor_id' => $newVisitorId,
            'message' => $msg,
            'merged_visitors' => $mergedVisitors,
            'profile' => $updatedProfile
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Profil pengunjung tidak ditemukan.']);
    }
    exit;
}

// 12. ENRICH REGISTERED FACE FROM VERIFIED HISTORICAL TIMELINE SNAPSHOTS
if ($action === 'enrich_face_from_history') {
    $visitorId = trim($_POST['visitor_id'] ?? $_GET['visitor_id'] ?? '');
    $reqName = trim($_POST['name'] ?? $_GET['name'] ?? '');

    if ($visitorId === '' && $reqName === '') {
        echo json_encode(['success' => false, 'message' => 'visitor_id atau name wajib diisi.']);
        exit;
    }

    $profiles = is_array($db['visitor_profiles'] ?? null) ? $db['visitor_profiles'] : [];
    $aiFaces = is_array($db['ai_faces'] ?? null) ? $db['ai_faces'] : [];
    $aiLogs = is_array($db['ai_logs'] ?? null) ? $db['ai_logs'] : [];

    $profile = null;
    foreach ($profiles as $vp) {
        $vpId = trim((string)($vp['id'] ?? ''));
        $vpName = trim((string)($vp['name'] ?? ''));
        if (($visitorId !== '' && $vpId === $visitorId) || ($reqName !== '' && strcasecmp($vpName, $reqName) === 0)) {
            $profile = $vp;
            break;
        }
    }

    $targetName = $profile ? trim((string)($profile['name'] ?? '')) : $reqName;
    $targetVid = $profile ? trim((string)($profile['id'] ?? '')) : $visitorId;

    $isRegistered = false;
    foreach ($aiFaces as $af) {
        if (strcasecmp(trim((string)($af['name'] ?? '')), $targetName) === 0) {
            $targetName = trim((string)$af['name']); // preserve exact canonical casing
            $isRegistered = true;
            break;
        }
    }

    // Self-heal: a named card (e.g. "PRISKA") whose photo was base64 never reached ai_faces/FAISS -> register it now
    $autoRegistered = false;
    if (!$isRegistered && $profile && isRealPersonName($targetName)) {
        $regDb = get_db_data();
        $regRes = ensureRegisteredFaceForName(
            $regDb,
            $targetName,
            (string)($profile['category'] ?? 'guest'),
            (string)($profile['role_title'] ?? ''),
            'Didaftarkan otomatis dari Rekam Jejak CCTV',
            array_filter(array_map('trim', array_merge([$targetVid], explode(',', (string)($profile['promoted_from'] ?? '')))))
        );
        if (!empty($regRes['registered'])) {
            consolidateDuplicateNamedProfiles($regDb);
            save_db_data($regDb);
            $db = $regDb;
            $aiLogs = is_array($db['ai_logs'] ?? null) ? $db['ai_logs'] : [];
            foreach (($db['visitor_profiles'] ?? []) as $vp2) {
                if (strcasecmp(trim((string)($vp2['name'] ?? '')), $targetName) === 0) {
                    $targetVid = trim((string)($vp2['id'] ?? $targetVid));
                    break;
                }
            }
            $isRegistered = true;
            $autoRegistered = !empty($regRes['created']);
        }
    }

    if (!$isRegistered) {
        echo json_encode([
            'success' => false,
            'message' => 'Profil ini belum terdaftar resmi dan belum ada foto wajah yang jelas. Gunakan "Beri Nama / Ubah Status" dan pilih Karyawan/VIP/Tamu Resmi terlebih dahulu.'
        ]);
        exit;
    }

    $projectRoot = realpath(__DIR__ . '/..');
    $uploadsRoot = realpath(__DIR__ . '/../assets/uploads');
    $highConfSnaps = [];
    $midConfSnaps = [];
    $seen = [];

    foreach ($aiLogs as $l) {
        $lVid = trim((string)($l['visitor_id'] ?? ''));
        $lLabel = trim((string)($l['label'] ?? ''));
        if (!(($targetVid !== '' && $lVid === $targetVid) || strcasecmp($lLabel, $targetName) === 0)) {
            continue;
        }
        $snap = ltrim(trim((string)($l['snapshot'] ?? '')), '/');
        if ($snap === '' || isset($seen[$snap]) || str_starts_with($snap, 'data:') || str_starts_with($snap, 'http://') || str_starts_with($snap, 'https://')) {
            continue;
        }
        $seen[$snap] = true;
        $abs = $projectRoot ? realpath($projectRoot . '/' . $snap) : false;
        if (!$abs || !$uploadsRoot || !str_starts_with($abs, $uploadsRoot . DIRECTORY_SEPARATOR) || !is_file($abs)) {
            continue;
        }
        $conf = floatval($l['confidence'] ?? 0);
        if ($conf >= 88.0) {
            $highConfSnaps[] = $snap;
            if (count($highConfSnaps) >= 60) break;
        } elseif ($conf >= 80.0 && count($midConfSnaps) < 30) {
            $midConfSnaps[] = $snap;
        }
    }

    $snapshots = $highConfSnaps;
    if (count($snapshots) < 30 && !empty($midConfSnaps)) {
        $snapshots = array_slice(array_merge($snapshots, $midConfSnaps), 0, 60);
    }

    if (empty($snapshots)) {
        echo json_encode([
            'success' => false,
            'message' => "Belum ada snapshot dengan file gambar valid untuk {$targetName}. Tunggu beberapa detik hingga kamera menangkap wajah."
        ]);
        exit;
    }

    $aiRes = callFastApiJson('/api/v1/faces/enrich-from-snapshots', [
        'name' => $targetName,
        'snapshots' => $snapshots,
        'max_add' => 6
    ], 60);

    if (!$aiRes || !is_array($aiRes)) {
        echo json_encode([
            'success' => false,
            'message' => 'AI Engine tidak merespons atau timeout saat melatih snapshot. Coba lagi sebentar.'
        ]);
        exit;
    }

    // Auto-heal missing primary avatar photo on disk (e.g. legacy deleted enrollment JPG)
    $bestPhoto = trim((string)($aiRes['best_photo'] ?? ''));
    $photoHealed = false;
    if (!empty($aiRes['success']) && $bestPhoto !== '') {
        $isMissingPhoto = function($val) use ($projectRoot) {
            $v = trim((string)$val);
            if ($v === '' || $v === 'assets/image/avatar-default.png') return true;
            if (str_starts_with($v, 'data:') || str_starts_with($v, 'http://') || str_starts_with($v, 'https://')) return false;
            return !($projectRoot && is_file($projectRoot . '/' . ltrim($v, '/')));
        };

        $freshDb = get_db_data();
        if (isset($freshDb['ai_faces']) && is_array($freshDb['ai_faces'])) {
            foreach ($freshDb['ai_faces'] as &$af) {
                if (strcasecmp(trim((string)($af['name'] ?? '')), $targetName) === 0 && $isMissingPhoto($af['photo'] ?? '')) {
                    $af['photo'] = $bestPhoto;
                    $photoHealed = true;
                }
            }
            unset($af);
        }
        if (isset($freshDb['visitor_profiles']) && is_array($freshDb['visitor_profiles'])) {
            foreach ($freshDb['visitor_profiles'] as &$vp) {
                $vpId = trim((string)($vp['id'] ?? ''));
                $vpName = trim((string)($vp['name'] ?? ''));
                if ((($targetVid !== '' && $vpId === $targetVid) || strcasecmp($vpName, $targetName) === 0) && $isMissingPhoto($vp['photo'] ?? '')) {
                    $vp['photo'] = $bestPhoto;
                    $photoHealed = true;
                }
            }
            unset($vp);
        }
        if ($photoHealed) {
            save_db_data($freshDb);
        }
    }

    $aiRes['photo_healed'] = $photoHealed;
    $aiRes['auto_registered'] = $autoRegistered;
    $aiRes['new_visitor_id'] = $targetVid;
    if ($autoRegistered) {
        $aiRes['message'] = "Wajah {$targetName} otomatis didaftarkan ke Database Wajah AI. " . ($aiRes['message'] ?? '');
    }
    if ($photoHealed && !empty($aiRes['message'])) {
        $aiRes['message'] .= ' Foto profil utama yang sebelumnya hilang juga otomatis dipulihkan.';
    }
    echo json_encode($aiRes);
    exit;
}

// 13. DELETE A SINGLE MISMATCHED LOG ENTRY FROM A VISITOR DOSSIER & RECALC COUNTS
if ($action === 'delete_visitor_log') {
    $visitorId = trim($_POST['visitor_id'] ?? '');
    $logId = trim($_POST['log_id'] ?? '');
    $timestamp = trim($_POST['timestamp'] ?? '');
    $cameraTitle = trim($_POST['camera_title'] ?? '');

    if ($logId === '' && $timestamp === '') {
        echo json_encode(['success' => false, 'message' => 'log_id atau timestamp wajib diisi.']);
        exit;
    }

    $freshDb = get_db_data();
    $logs = is_array($freshDb['ai_logs'] ?? null) ? $freshDb['ai_logs'] : [];
    $removed = false;
    $newLogs = [];
    foreach ($logs as $l) {
        if (!$removed) {
            $idMatch = ($logId !== '' && (string)($l['id'] ?? '') === $logId);
            $tsVal = trim((string)($l['timestamp'] ?? trim(($l['date'] ?? '') . ' ' . ($l['time'] ?? ''))));
            $tsMatch = ($timestamp !== '' && $tsVal === $timestamp && ($cameraTitle === '' || trim((string)($l['camera_title'] ?? '')) === $cameraTitle));
            if ($idMatch || $tsMatch) {
                $removed = true;
                continue;
            }
        }
        $newLogs[] = $l;
    }

    if (!$removed) {
        echo json_encode(['success' => false, 'message' => 'Baris log tidak ditemukan.']);
        exit;
    }

    $freshDb['ai_logs'] = $newLogs;
    if ($visitorId !== '' && is_array($freshDb['visitor_profiles'] ?? null)) {
        foreach ($freshDb['visitor_profiles'] as &$vp) {
            if (($vp['id'] ?? '') !== $visitorId && strcasecmp((string)($vp['name'] ?? ''), $visitorId) !== 0) continue;
            $daily = [];
            $tsList = [];
            foreach ($newLogs as $l) {
                if (($l['visitor_id'] ?? '') === $vp['id'] || strcasecmp(trim((string)($l['label'] ?? '')), trim((string)($vp['name'] ?? ''))) === 0) {
                    $d = $l['date'] ?? substr((string)($l['timestamp'] ?? ''), 0, 10);
                    if ($d !== '') $daily[$d] = intval($daily[$d] ?? 0) + 1;
                    if (!empty($l['timestamp'])) $tsList[] = (string)$l['timestamp'];
                }
            }
            $vp['daily_visits'] = $daily;
            $vp['total_visits'] = array_sum($daily);
            if (!empty($tsList)) {
                sort($tsList);
                $vp['first_seen'] = $tsList[0];
                $vp['last_seen'] = $tsList[count($tsList) - 1];
            }
            break;
        }
        unset($vp);
    }
    save_db_data($freshDb);
    echo json_encode(['success' => true, 'message' => 'Log salah berhasil dihapus & jumlah kunjungan diperbarui.']);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Action tidak dikenali.']);
exit;
