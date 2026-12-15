<?php
/**
 * Idempotent helper to register the 4 Lens RTSP Cameras (IP 190..193)
 * into data/loewix_db.json without touching existing cameras, faces, or visitor analytics.
 */

date_default_timezone_set('Asia/Jakarta');

$dbFile = __DIR__ . '/../data/loewix_db.json';
if (!file_exists($dbFile)) {
    fwrite(STDERR, "ERROR: Database file not found at {$dbFile}\n");
    exit(1);
}

$raw = file_get_contents($dbFile);
$db = json_decode($raw, true);
if (!is_array($db)) {
    fwrite(STDERR, "ERROR: Failed to parse JSON in {$dbFile}\n");
    exit(1);
}

if (!isset($db['cameras']) || !is_array($db['cameras'])) {
    $db['cameras'] = [];
}

$now = date('Y-m-d H:i:s');

$newCameras = [
    [
        'id' => 5035,
        'user_id' => 1,
        'title' => '6ML',
        'city' => 'IP 190',
        'connection_type' => 'rtsp',
        'rtsp_url' => 'rtsp://admin:@192.168.11.190:554/user=admin2&password=&channel=1&stream=0.sdp',
        'streamPath' => 'cam_live_5035',
        'hls_url' => 'http://localhost:8888/cam_live_5035/index.m3u8',
        'thumbnail' => 'assets/image/snapshots/cam_5035.jpg',
        'lat' => '-6.2088',
        'lng' => '106.8456',
        'platform' => 'mediamtx',
        'status' => 'online',
        'created_at' => $now,
        'serial_number' => '',
        'channel' => 1,
        'updated_at' => $now
    ],
    [
        'id' => 5036,
        'user_id' => 1,
        'title' => '3,6ML',
        'city' => 'IP 191',
        'connection_type' => 'rtsp',
        'rtsp_url' => 'rtsp://admin:@192.168.11.191:554/user=admin2&password=&channel=1&stream=0.sdp',
        'streamPath' => 'cam_live_5036',
        'hls_url' => 'http://localhost:8888/cam_live_5036/index.m3u8',
        'thumbnail' => 'assets/image/snapshots/cam_5036.jpg',
        'lat' => '-6.2088',
        'lng' => '106.8456',
        'platform' => 'mediamtx',
        'status' => 'online',
        'created_at' => $now,
        'serial_number' => '',
        'channel' => 1,
        'updated_at' => $now
    ],
    [
        'id' => 5037,
        'user_id' => 1,
        'title' => '8 ML',
        'city' => 'IP 192',
        'connection_type' => 'rtsp',
        'rtsp_url' => 'rtsp://admin:@192.168.11.192:554/user=admin2&password=&channel=1&stream=0.sdp',
        'streamPath' => 'cam_live_5037',
        'hls_url' => 'http://localhost:8888/cam_live_5037/index.m3u8',
        'thumbnail' => 'assets/image/snapshots/cam_5037.jpg',
        'lat' => '-6.2088',
        'lng' => '106.8456',
        'platform' => 'mediamtx',
        'status' => 'online',
        'created_at' => $now,
        'serial_number' => '',
        'channel' => 1,
        'updated_at' => $now
    ],
    [
        'id' => 5038,
        'user_id' => 1,
        'title' => '12 ML',
        'city' => 'IP 193',
        'connection_type' => 'rtsp',
        'rtsp_url' => 'rtsp://admin:@192.168.11.193:554/user=admin2&password=&channel=1&stream=0.sdp',
        'streamPath' => 'cam_live_5038',
        'hls_url' => 'http://localhost:8888/cam_live_5038/index.m3u8',
        'thumbnail' => 'assets/image/snapshots/cam_5038.jpg',
        'lat' => '-6.2088',
        'lng' => '106.8456',
        'platform' => 'mediamtx',
        'status' => 'online',
        'created_at' => $now,
        'serial_number' => '',
        'channel' => 1,
        'updated_at' => $now
    ]
];

$added = 0;
$updated = 0;

foreach ($newCameras as $cam) {
    $foundIdx = -1;
    foreach ($db['cameras'] as $idx => $existing) {
        $sameId = isset($existing['id']) && (int)$existing['id'] === (int)$cam['id'];
        $sameRtsp = isset($existing['rtsp_url']) && trim($existing['rtsp_url']) === $cam['rtsp_url'];
        if ($sameId || $sameRtsp) {
            $foundIdx = $idx;
            break;
        }
    }
    if ($foundIdx >= 0) {
        $db['cameras'][$foundIdx]['title'] = $cam['title'];
        $db['cameras'][$foundIdx]['city'] = $cam['city'];
        $db['cameras'][$foundIdx]['rtsp_url'] = $cam['rtsp_url'];
        $db['cameras'][$foundIdx]['streamPath'] = $cam['streamPath'];
        $db['cameras'][$foundIdx]['hls_url'] = $cam['hls_url'];
        $db['cameras'][$foundIdx]['status'] = 'online';
        $db['cameras'][$foundIdx]['updated_at'] = $now;
        $updated++;
    } else {
        $db['cameras'][] = $cam;
        $added++;
    }
}

$json = json_encode($db, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
if ($json === false) {
    fwrite(STDERR, "ERROR: JSON encode failed\n");
    exit(1);
}

if (file_put_contents($dbFile, $json, LOCK_EX) === false) {
    fwrite(STDERR, "ERROR: Failed writing {$dbFile} (check file permissions)\n");
    exit(1);
}

echo "OK: {$added} camera(s) added, {$updated} updated. Total cameras: " . count($db['cameras']) . "\n";
foreach ($db['cameras'] as $i => $c) {
    $ch = $i + 1;
    echo "  CH {$ch} [ID {$c['id']}] {$c['title']} ({$c['city']}) -> {$c['streamPath']} | {$c['rtsp_url']}\n";
}
