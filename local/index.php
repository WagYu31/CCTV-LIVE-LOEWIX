<?php
/**
 * Loewix Local VMS - Desktop & LAN Edition
 * PT. LOEWIX INDONESIA
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
$isLoggedIn = !empty($_SESSION['user_id']);
$userName = $_SESSION['user_name'] ?? 'Administrator';
$userRole = $_SESSION['user_role'] ?? 'super_admin';

// Deteksi otomatis lingkungan
$httpHost = $_SERVER['HTTP_HOST'] ?? '';
$reqUri = $_SERVER['REQUEST_URI'] ?? '';
$isLocalhost = in_array($httpHost, ['localhost', '127.0.0.1']) || (strpos($httpHost, 'localhost:') === 0) || (strpos($httpHost, '127.0.0.1:') === 0);

// Blokir akses publik ke /local pada domain loewixcctv.com (alihkan permanen ke /facedetection)
if (!$isLocalhost && (strpos($reqUri, '/local') !== false)) {
    header('Location: /facedetection/', true, 301);
    exit;
}

// Pastikan selalu ada trailing slash pada /facedetection/ agar pemanggilan relative 'api.php' tepat sasaran
if (!$isLocalhost && (rtrim(explode('?', $reqUri)[0], '/') === '/facedetection') && (substr(explode('?', $reqUri)[0], -1) !== '/')) {
    header('Location: /facedetection/', true, 301);
    exit;
}

$isSubdomain = (strpos($httpHost, 'facedetection.') !== false) || (basename($_SERVER['DOCUMENT_ROOT'] ?? '') === 'local');
$assetsBase = $isSubdomain ? 'https://loewixcctv.com/assets' : '../assets';
?>
<!DOCTYPE html>
<html lang="id" class="dark">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <meta name="color-scheme" content="dark">
  <title>LOEWIX VMS — Enterprise Video & Biometric Console</title>
  
  <!-- PWA Meta Tags -->
  <link rel="manifest" href="manifest.json">
  <meta name="theme-color" content="#0B0D10">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="apple-mobile-web-app-title" content="LOEWIX VMS">
  <link rel="icon" type="image/png" href="<?= $assetsBase ?>/image/favicon-32x32.png">

  <!-- Google Fonts: Inter & IBM Plex Mono -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500;600&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

  <!-- Font Awesome Icons -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  
  <!-- HLS.js for Live Stream Video Player -->
  <script src="https://cdn.jsdelivr.net/npm/hls.js@latest"></script>

  <!-- AI Biometric Face Recognition & Human Surveillance Engines -->
  <script src="https://cdn.jsdelivr.net/npm/@tensorflow/tfjs@3.21.0/dist/tf.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/@tensorflow-models/coco-ssd@2.2.3/dist/coco-ssd.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/face-api.js@0.22.2/dist/face-api.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/@mediapipe/face_mesh@0.4.1633559619/face_mesh.js" crossorigin="anonymous"></script>

  <style>
    :root {
      color-scheme: dark;

      /* Industrial Obsidian & Graphite Surface Hierarchy */
      --bg-base: #0B0D10;
      --bg-surface: #12151A;
      --bg-surface-elevated: #191D24;
      --bg-hover: #222732;
      --bg-inset: #080A0D;

      /* Crisp Architectural Hairlines */
      --border-color: #242A34;
      --border-strong: #374050;
      --border-focus: #2F7CF6;

      /* Huawei Enterprise Crimson & Technical Steel Blue */
      --brand-red: #D4000F;
      --brand-red-hover: #B8000D;
      --brand-red-tint: rgba(212, 0, 15, 0.14);
      --primary: #D4000F;
      --primary-hover: #B8000D;
      --accent: #2F7CF6;
      --accent-soft: rgba(47, 124, 246, 0.14);

      /* High-Contrast Neutral Typography */
      --text-main: #F2F4F8;
      --text-secondary: #9CA5B4;
      --text-muted: #6E7787;

      /* Disciplined Semantic Telemetry */
      --success: #18A957;
      --success-tint: rgba(24, 169, 87, 0.14);
      --danger: #E53935;
      --danger-tint: rgba(229, 57, 53, 0.14);
      --warning: #E09600;
      --warning-tint: rgba(224, 150, 0, 0.14);

      /* Scrollbar Tokens (Thumb >= 3:1 contrast against Track) */
      --scrollbar-track: #0B0D10;
      --scrollbar-thumb: #4D5666;
      --scrollbar-thumb-hover: #677387;

      /* Radii & Fonts */
      --radius-sm: 4px;
      --radius-md: 6px;
      --radius-lg: 8px;
      --font-sans: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
      --font-mono: 'IBM Plex Mono', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;

      accent-color: var(--accent);
    }

    *, *::before, *::after {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
      -webkit-tap-highlight-color: transparent;
    }

    html {
      font-size: 16px;
      scroll-padding-top: 72px;
      scrollbar-color: var(--scrollbar-thumb) var(--scrollbar-track);
      scrollbar-width: thin;
    }

    body {
      background-color: var(--bg-base);
      color: var(--text-main);
      font-family: var(--font-sans);
      font-size: 0.875rem;
      line-height: 1.5;
      min-height: 100vh;
      min-height: 100dvh;
      display: flex;
      flex-direction: column;
      overflow-x: clip;
      overflow-wrap: break-word;
      -webkit-font-smoothing: antialiased;
      -moz-osx-font-smoothing: grayscale;
    }

    button, input, select, textarea {
      font-family: inherit;
      font-size: inherit;
    }

    :focus-visible {
      outline: 2px solid var(--border-focus);
      outline-offset: 2px;
    }

    .font-mono, code {
      font-family: var(--font-mono);
    }

    .tabular {
      font-variant-numeric: tabular-nums;
    }

    /* Utility compatibility helpers */
    .text-info { color: var(--accent); }
    .text-success { color: var(--success); }
    .text-danger { color: var(--danger); }
    .text-warning { color: var(--warning); }
    .text-muted { color: var(--text-muted); }
    .mr-1 { margin-right: 0.3rem; }
    .mr-1\.5 { margin-right: 0.4rem; }
    .mr-2 { margin-right: 0.5rem; }
    .ml-1 { margin-left: 0.3rem; }
    .mb-2 { margin-bottom: 0.5rem; }
    .text-truncate {
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    /* Standards-first Scrollbar with safe legacy WebKit fallback */
    .ai-activity-list,
    .modal-body,
    #analytics-timeline-feed,
    #dossier-timeline-list {
      scrollbar-color: var(--scrollbar-thumb) var(--scrollbar-track);
      scrollbar-width: thin;
    }

    @supports not (scrollbar-color: auto) {
      html,
      .ai-activity-list,
      .modal-body,
      #analytics-timeline-feed,
      #dossier-timeline-list {
        scrollbar-width: auto;
      }
      ::-webkit-scrollbar {
        width: 8px;
        height: 8px;
      }
      ::-webkit-scrollbar-track {
        background: var(--scrollbar-track);
      }
      ::-webkit-scrollbar-thumb {
        background: var(--scrollbar-thumb);
        border-radius: 4px;
      }
      ::-webkit-scrollbar-thumb:hover {
        background: var(--scrollbar-thumb-hover);
      }
    }

    /* Status Indicator Dot (No diffuse glow) */
    .status-indicator {
      display: inline-block;
      width: 7px;
      height: 7px;
      border-radius: 50%;
      flex-shrink: 0;
      background: var(--text-muted);
    }
    .status-indicator.online { background: var(--success); }
    .status-indicator.offline { background: var(--danger); }

    /* =========================================================================
       TOP CONSOLE BAR (Huawei Cloud / HoloSens IVS Architecture)
       ========================================================================= */
    .app-header {
      background: var(--bg-surface);
      border-bottom: 1px solid var(--border-color);
      position: sticky;
      top: 0;
      z-index: 100;
      padding: 0 1.5rem;
      min-block-size: 56px;
      display: flex;
      align-items: stretch;
      justify-content: space-between;
      gap: 1.5rem;
    }

    .brand-group {
      display: flex;
      align-items: center;
      gap: 0.75rem;
      padding: 0.5rem 0;
      flex-shrink: 0;
    }

    .brand-logo {
      width: 32px;
      height: 32px;
      border-radius: var(--radius-sm);
      background: var(--brand-red);
      display: flex;
      align-items: center;
      justify-content: center;
      color: #FFFFFF;
      flex-shrink: 0;
    }

    .brand-text-wrap {
      display: flex;
      align-items: center;
      gap: 0.6rem;
    }

    .brand-title {
      font-weight: 700;
      font-size: 0.95rem;
      letter-spacing: 0.02em;
      color: var(--text-main);
      display: flex;
      align-items: center;
      gap: 0.55rem;
      white-space: nowrap;
    }

    .brand-divider {
      width: 1px;
      height: 16px;
      background: var(--border-strong);
    }

    .brand-sub {
      font-size: 0.75rem;
      font-weight: 500;
      color: var(--text-secondary);
      letter-spacing: 0.01em;
    }

    .brand-tag {
      font-family: var(--font-mono);
      font-size: 0.65rem;
      font-weight: 600;
      padding: 0.15rem 0.45rem;
      background: var(--bg-surface-elevated);
      color: var(--text-secondary);
      border: 1px solid var(--border-color);
      border-radius: var(--radius-sm);
      letter-spacing: 0.05em;
      text-transform: uppercase;
    }

    /* Main Navigation Tabs (Clean Underline Indicator) */
    .nav-tabs-group {
      display: flex;
      align-items: stretch;
      gap: 0.25rem;
      margin-right: auto;
    }

    .nav-tab-btn {
      position: relative;
      background: transparent;
      border: none;
      border-bottom: 2px solid transparent;
      color: var(--text-secondary);
      font-size: 0.84rem;
      font-weight: 500;
      padding: 0.75rem 1rem;
      min-block-size: 56px;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      transition: color 0.15s ease, background-color 0.15s ease, border-color 0.15s ease;
      white-space: nowrap;
    }

    .nav-tab-btn i {
      font-size: 0.8rem;
      color: var(--text-muted);
      transition: color 0.15s ease;
    }

    .nav-tab-btn:hover {
      color: var(--text-main);
      background: rgba(255, 255, 255, 0.025);
    }
    .nav-tab-btn:hover i {
      color: var(--text-secondary);
    }

    .nav-tab-btn.active {
      color: var(--text-main);
      font-weight: 600;
      border-bottom-color: var(--brand-red);
      background: rgba(212, 0, 15, 0.05);
    }
    .nav-tab-btn.active i {
      color: var(--brand-red);
    }

    .nav-actions {
      display: flex;
      align-items: center;
      gap: 0.65rem;
      padding: 0.5rem 0;
      flex-shrink: 0;
    }

    .header-clock {
      display: inline-flex;
      align-items: center;
      gap: 0.45rem;
      padding: 0.3rem 0.6rem;
      background: var(--bg-inset);
      border: 1px solid var(--border-color);
      border-radius: var(--radius-sm);
      font-family: var(--font-mono);
      font-size: 0.74rem;
      color: var(--text-secondary);
      font-variant-numeric: tabular-nums;
    }

    .user-pill {
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      padding: 0.28rem 0.7rem 0.28rem 0.35rem;
      background: var(--bg-surface-elevated);
      border: 1px solid var(--border-color);
      border-radius: var(--radius-sm);
      font-size: 0.8rem;
      font-weight: 500;
      color: var(--text-main);
    }

    .user-pill .avatar {
      width: 22px;
      height: 22px;
      border-radius: 3px;
      background: #2C3340;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 0.68rem;
      color: var(--text-secondary);
    }

    /* =========================================================================
       BUTTONS (Disciplined Enterprise Hierarchy — Zero Gradients / Glows)
       ========================================================================= */
    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.45rem;
      padding: 0.48rem 0.95rem;
      min-block-size: 34px;
      font-size: 0.8125rem;
      font-weight: 600;
      line-height: 1.2;
      border-radius: var(--radius-sm);
      border: 1px solid transparent;
      cursor: pointer;
      transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
      text-decoration: none;
      white-space: nowrap;
    }

    .btn-primary {
      background: var(--brand-red);
      color: #FFFFFF;
      border-color: var(--brand-red);
    }
    .btn-primary:hover {
      background: var(--brand-red-hover);
      border-color: var(--brand-red-hover);
    }

    .btn-tech {
      background: var(--accent);
      color: #FFFFFF;
      border-color: var(--accent);
    }
    .btn-tech:hover {
      background: #1F68DB;
      border-color: #1F68DB;
    }

    .btn-success {
      background: var(--success);
      color: #FFFFFF;
      border-color: var(--success);
    }
    .btn-success:hover {
      background: #138F49;
      border-color: #138F49;
    }

    .btn-secondary {
      background: var(--bg-surface-elevated);
      color: var(--text-main);
      border-color: var(--border-strong);
    }
    .btn-secondary:hover {
      background: var(--bg-hover);
      border-color: #4A5568;
    }

    .btn-outline {
      background: transparent;
      border-color: var(--border-strong);
      color: var(--text-secondary);
    }
    .btn-outline:hover {
      border-color: var(--text-secondary);
      color: var(--text-main);
      background: rgba(255, 255, 255, 0.04);
    }

    .btn-outline-info {
      background: transparent;
      border-color: rgba(47, 124, 246, 0.45);
      color: #6BA3FF;
    }
    .btn-outline-info:hover {
      background: var(--accent-soft);
      border-color: var(--accent);
      color: #FFFFFF;
    }

    .btn-outline-warning {
      background: transparent;
      border-color: rgba(224, 150, 0, 0.45);
      color: #F2B53A;
    }
    .btn-outline-warning:hover {
      background: var(--warning-tint);
      border-color: var(--warning);
      color: #FFFFFF;
    }

    .btn-danger-outline {
      background: transparent;
      border-color: rgba(229, 57, 53, 0.38);
      color: #F26E6B;
    }
    .btn-danger-outline:hover {
      background: var(--danger-tint);
      border-color: var(--danger);
      color: #FFFFFF;
    }

    .btn-sm {
      padding: 0.34rem 0.7rem;
      min-block-size: 30px;
      font-size: 0.76rem;
    }

    .btn-icon-only {
      padding: 0.34rem 0.55rem;
      min-inline-size: 30px;
    }

    /* =========================================================================
       LAYOUT CONTAINER & COMMAND BAR
       ========================================================================= */
    .app-container {
      max-width: 1560px;
      width: 100%;
      margin: 0 auto;
      padding: 1.25rem 1.5rem 2rem;
      flex: 1;
    }

    .page-command-bar {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 1rem;
      padding-bottom: 1rem;
      margin-bottom: 1.15rem;
      border-bottom: 1px solid var(--border-color);
    }

    .page-command-title h1,
    .page-command-title h2 {
      font-size: 1.2rem;
      font-weight: 700;
      line-height: 1.25;
      letter-spacing: -0.015em;
      color: var(--text-main);
      display: flex;
      align-items: center;
      gap: 0.6rem;
      text-wrap: balance;
    }

    .page-command-title p {
      font-size: 0.8rem;
      color: var(--text-secondary);
      margin-top: 0.25rem;
    }

    .page-command-actions {
      display: flex;
      align-items: center;
      flex-wrap: wrap;
      gap: 0.55rem;
    }

    .node-status-chip {
      display: inline-flex;
      align-items: center;
      gap: 0.45rem;
      padding: 0.32rem 0.65rem;
      background: var(--bg-surface);
      border: 1px solid var(--border-color);
      border-radius: var(--radius-sm);
      font-family: var(--font-mono);
      font-size: 0.72rem;
      font-weight: 500;
      color: var(--text-secondary);
    }
    .node-status-chip strong {
      color: var(--success);
      font-weight: 600;
    }

    /* =========================================================================
       SEGMENTED TELEMETRY STRIP (Zero floating bubble cards)
       ========================================================================= */
    .telemetry-strip {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
      background: var(--bg-surface);
      border: 1px solid var(--border-color);
      border-radius: var(--radius-md);
      margin-bottom: 1.25rem;
      overflow: hidden;
    }

    .telemetry-cell {
      padding: 0.9rem 1.15rem;
      display: flex;
      flex-direction: column;
      gap: 0.25rem;
      border-right: 1px solid var(--border-color);
      position: relative;
    }
    .telemetry-cell:last-child {
      border-right: none;
    }

    .telemetry-cell-head {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 0.5rem;
    }

    .telemetry-label {
      font-size: 0.7rem;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.06em;
      color: var(--text-muted);
    }

    .telemetry-value {
      font-size: 1.45rem;
      font-weight: 700;
      line-height: 1.2;
      color: var(--text-main);
      font-variant-numeric: tabular-nums;
    }
    .telemetry-value.mono {
      font-family: var(--font-mono);
      font-size: 1.1rem;
      padding-top: 0.2rem;
    }

    .telemetry-sub {
      font-size: 0.72rem;
      color: var(--text-secondary);
    }

    /* =========================================================================
       CAMERA CHANNEL MATRIX (Real Live Monitor Tiles)
       ========================================================================= */
    .camera-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
      gap: 1rem;
    }

    .camera-card {
      background: var(--bg-surface);
      border: 1px solid var(--border-color);
      border-radius: var(--radius-md);
      overflow: hidden;
      display: flex;
      flex-direction: column;
      transition: border-color 0.15s ease;
    }
    .camera-card:hover {
      border-color: var(--border-strong);
    }

    .camera-card-topbar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 0.5rem;
      padding: 0.55rem 0.85rem;
      background: var(--bg-surface-elevated);
      border-bottom: 1px solid var(--border-color);
    }

    .camera-ch-tag {
      display: inline-flex;
      align-items: center;
      gap: 0.45rem;
      font-family: var(--font-mono);
      font-size: 0.72rem;
      font-weight: 600;
      color: var(--text-main);
      letter-spacing: 0.03em;
    }

    .camera-ch-code {
      color: var(--text-secondary);
      background: var(--bg-inset);
      border: 1px solid var(--border-color);
      padding: 0.1rem 0.4rem;
      border-radius: 3px;
      font-size: 0.68rem;
    }

    .camera-preview-thumb {
      width: 100%;
      aspect-ratio: 16 / 9;
      background-color: var(--bg-inset);
      background-image:
        linear-gradient(rgba(255, 255, 255, 0.025) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255, 255, 255, 0.025) 1px, transparent 1px);
      background-size: 28px 28px;
      position: relative;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      overflow: hidden;
    }

    .camera-tile-video {
      position: absolute;
      inset: 0;
      width: 100%;
      height: 100%;
      object-fit: cover;
      background: #000000;
      opacity: 0;
      transition: opacity 0.25s ease;
    }
    .camera-tile-video.ready {
      opacity: 1;
    }

    .camera-tile-standby {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 0.4rem;
      color: var(--text-muted);
      font-family: var(--font-mono);
      font-size: 0.72rem;
      z-index: 1;
      pointer-events: none;
    }
    .camera-tile-standby i {
      font-size: 1.35rem;
      color: var(--border-strong);
    }

    .play-overlay {
      position: absolute;
      inset: 0;
      background: rgba(11, 13, 16, 0);
      display: flex;
      align-items: center;
      justify-content: center;
      transition: background-color 0.15s ease;
      z-index: 3;
    }
    .play-overlay-btn {
      width: 44px;
      height: 44px;
      border-radius: var(--radius-sm);
      background: rgba(11, 13, 16, 0.72);
      border: 1px solid rgba(255, 255, 255, 0.2);
      display: flex;
      align-items: center;
      justify-content: center;
      color: #FFFFFF;
      font-size: 0.95rem;
      opacity: 0;
      transition: opacity 0.15s ease, background-color 0.15s ease, border-color 0.15s ease;
    }
    .camera-preview-thumb:hover .play-overlay {
      background: rgba(11, 13, 16, 0.35);
    }
    .camera-preview-thumb:hover .play-overlay-btn {
      opacity: 1;
      background: var(--brand-red);
      border-color: var(--brand-red);
    }

    .status-badge {
      position: absolute;
      top: 0.6rem;
      left: 0.6rem;
      padding: 0.18rem 0.5rem;
      border-radius: 3px;
      font-family: var(--font-mono);
      font-size: 0.66rem;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      display: inline-flex;
      align-items: center;
      gap: 0.35rem;
      z-index: 4;
      background: rgba(8, 10, 13, 0.82);
      border: 1px solid var(--border-strong);
    }
    .status-badge.online {
      color: #4AD984;
      border-color: rgba(24, 169, 87, 0.45);
    }
    .status-badge.offline {
      color: #F26E6B;
      border-color: rgba(229, 57, 53, 0.45);
    }

    .conn-type-badge {
      position: absolute;
      top: 0.6rem;
      right: 0.6rem;
      padding: 0.18rem 0.48rem;
      border-radius: 3px;
      font-family: var(--font-mono);
      font-size: 0.65rem;
      font-weight: 500;
      background: rgba(8, 10, 13, 0.82);
      color: var(--text-secondary);
      border: 1px solid var(--border-color);
      text-transform: uppercase;
      z-index: 4;
    }

    .camera-tile-res {
      position: absolute;
      bottom: 0.55rem;
      right: 0.6rem;
      padding: 0.12rem 0.42rem;
      border-radius: 3px;
      font-family: var(--font-mono);
      font-size: 0.64rem;
      color: var(--text-main);
      background: rgba(8, 10, 13, 0.78);
      border: 1px solid rgba(255, 255, 255, 0.12);
      z-index: 4;
      display: none;
    }

    .camera-info {
      padding: 0.9rem 0.95rem;
      display: flex;
      flex-direction: column;
      flex: 1;
      gap: 0.55rem;
    }

    .camera-title {
      font-size: 0.94rem;
      font-weight: 600;
      color: var(--text-main);
      line-height: 1.3;
    }

    .camera-submeta {
      font-size: 0.75rem;
      color: var(--text-secondary);
      display: flex;
      align-items: center;
      gap: 0.6rem;
      flex-wrap: wrap;
    }

    .camera-rtsp-path {
      background: var(--bg-inset);
      border: 1px solid var(--border-color);
      border-radius: var(--radius-sm);
      padding: 0.4rem 0.6rem;
      font-size: 0.72rem;
      color: var(--text-secondary);
      font-family: var(--font-mono);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }

    .camera-actions {
      display: flex;
      align-items: center;
      gap: 0.45rem;
      margin-top: auto;
      border-top: 1px solid var(--border-color);
      padding-top: 0.75rem;
    }

    /* =========================================================================
       MODALS (Corporate Enterprise Dialogs)
       ========================================================================= */
    .modal-backdrop {
      position: fixed;
      inset: 0;
      width: 100vw;
      height: 100vh;
      background: rgba(5, 7, 10, 0.78);
      z-index: 1000;
      display: none;
      align-items: center;
      justify-content: center;
      padding: 1rem;
    }
    .modal-backdrop.active {
      display: flex;
    }

    .modal-dialog {
      background: var(--bg-surface);
      border: 1px solid var(--border-strong);
      border-radius: var(--radius-lg);
      width: 100%;
      max-width: 580px;
      max-height: 90vh;
      display: flex;
      flex-direction: column;
      box-shadow: 0 20px 48px rgba(0, 0, 0, 0.65);
      overflow: hidden;
    }

    .modal-header {
      padding: 0.95rem 1.25rem;
      background: var(--bg-surface-elevated);
      border-bottom: 1px solid var(--border-color);
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 1rem;
    }

    .modal-title {
      font-size: 0.95rem;
      font-weight: 600;
      color: var(--text-main);
      display: flex;
      align-items: center;
      gap: 0.55rem;
      text-wrap: balance;
    }

    .modal-close {
      background: transparent;
      border: 1px solid transparent;
      color: var(--text-secondary);
      font-size: 1.25rem;
      line-height: 1;
      cursor: pointer;
      padding: 0.2rem 0.45rem;
      border-radius: var(--radius-sm);
      transition: color 0.15s ease, background-color 0.15s ease;
    }
    .modal-close:hover {
      color: var(--text-main);
      background: var(--bg-hover);
    }

    .modal-body {
      padding: 1.25rem;
      overflow-y: auto;
      display: flex;
      flex-direction: column;
      gap: 1rem;
    }

    .modal-footer {
      padding: 0.85rem 1.25rem;
      border-top: 1px solid var(--border-color);
      background: var(--bg-surface-elevated);
      display: flex;
      align-items: center;
      justify-content: flex-end;
      gap: 0.6rem;
    }

    /* Form Controls */
    .form-group {
      display: flex;
      flex-direction: column;
      gap: 0.35rem;
    }

    .form-group label {
      font-size: 0.78rem;
      font-weight: 600;
      color: var(--text-secondary);
      display: flex;
      align-items: center;
      gap: 0.4rem;
    }

    .form-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 0.75rem;
    }

    .form-control {
      width: 100%;
      background: var(--bg-inset);
      border: 1px solid var(--border-strong);
      border-radius: var(--radius-sm);
      padding: 0.5rem 0.75rem;
      min-block-size: 36px;
      color: var(--text-main);
      font-size: 0.84rem;
      transition: border-color 0.15s ease, background-color 0.15s ease;
    }
    .form-control:focus {
      outline: none;
      border-color: var(--accent);
      background: #0D1117;
    }
    .form-control::placeholder {
      color: var(--text-muted);
    }

    .form-helper {
      font-size: 0.72rem;
      color: var(--text-muted);
      line-height: 1.4;
      overflow-wrap: break-word;
    }

    .input-group {
      display: flex;
      position: relative;
    }
    .input-group .form-control {
      border-top-right-radius: 0;
      border-bottom-right-radius: 0;
    }
    .input-group .btn {
      border-top-left-radius: 0;
      border-bottom-left-radius: 0;
      white-space: nowrap;
    }

    /* =========================================================================
       LOGIN GATE
       ========================================================================= */
    .login-wrapper {
      min-height: calc(100vh - 110px);
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 2rem 1rem;
    }

    .login-card {
      background: var(--bg-surface);
      border: 1px solid var(--border-strong);
      border-top: 3px solid var(--brand-red);
      border-radius: var(--radius-md);
      width: 100%;
      max-width: 420px;
      padding: 2rem;
      box-shadow: 0 18px 42px rgba(0, 0, 0, 0.5);
    }

    .login-logo {
      width: 44px;
      height: 44px;
      border-radius: var(--radius-sm);
      background: var(--brand-red);
      display: flex;
      align-items: center;
      justify-content: center;
      color: #FFFFFF;
      margin-bottom: 1.15rem;
    }

    .login-title {
      font-size: 1.2rem;
      font-weight: 700;
      color: var(--text-main);
      margin-bottom: 0.25rem;
      letter-spacing: -0.01em;
    }

    .login-subtitle {
      font-size: 0.8rem;
      color: var(--text-secondary);
      margin-bottom: 1.5rem;
    }

    .login-default-note {
      margin-top: 1.25rem;
      padding: 0.65rem 0.8rem;
      background: var(--bg-inset);
      border: 1px solid var(--border-color);
      border-radius: var(--radius-sm);
      font-size: 0.74rem;
      color: var(--text-secondary);
      font-family: var(--font-mono);
      text-align: center;
    }

    .alert-box {
      padding: 0.65rem 0.85rem;
      border-radius: var(--radius-sm);
      font-size: 0.8rem;
      margin-bottom: 1rem;
      display: none;
    }
    .alert-box.danger {
      background: var(--danger-tint);
      border: 1px solid rgba(229, 57, 53, 0.45);
      color: #F26E6B;
    }
    .alert-box.success {
      background: var(--success-tint);
      border: 1px solid rgba(24, 169, 87, 0.45);
      color: #4AD984;
    }

    /* =========================================================================
       LIVE VIDEO MODAL PLAYER
       ========================================================================= */
    .video-container {
      width: 100%;
      background: #000000;
      overflow: hidden;
      position: relative;
      min-height: 380px;
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .video-container video {
      width: 100%;
      height: 100%;
      max-height: 520px;
      display: block;
    }

    .player-loader {
      position: absolute;
      top: 50%;
      left: 50%;
      transform: translate(-50%, -50%);
      display: none;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 0.7rem;
      color: var(--text-secondary);
      font-size: 0.8rem;
      font-weight: 500;
      z-index: 8;
      pointer-events: none;
    }

    .spinner {
      width: 30px;
      height: 30px;
      border: 2px solid var(--border-strong);
      border-top-color: var(--brand-red);
      border-radius: 50%;
      animation: spin 0.75s linear infinite;
    }
    @keyframes spin {
      to { transform: rotate(360deg); }
    }

    /* =========================================================================
       PANE 2: AI FACE RECOGNITION CONSOLE (Huawei HoloSens IVS Workspace)
       ========================================================================= */
    .ai-workspace {
      display: grid;
      grid-template-columns: minmax(0, 1fr) 360px;
      gap: 1rem;
      margin-bottom: 1.25rem;
      align-items: start;
    }
    @media (max-width: 1120px) {
      .ai-workspace {
        grid-template-columns: minmax(0, 1fr);
      }
    }

    .ai-video-card {
      background: var(--bg-surface);
      border: 1px solid var(--border-color);
      border-radius: var(--radius-md);
      padding: 0.85rem;
      display: flex;
      flex-direction: column;
      min-width: 0;
      max-width: 100%;
    }

    .ai-video-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 0.6rem;
      flex-wrap: wrap;
      margin-bottom: 0.6rem;
      padding-bottom: 0.6rem;
      border-bottom: 1px solid var(--border-color);
    }

    .ai-vh-left,
    .ai-vh-right {
      display: flex;
      align-items: center;
      gap: 0.4rem;
      flex-wrap: wrap;
    }

    .ai-live-badge {
      display: inline-flex;
      align-items: center;
      gap: 0.4rem;
      background: var(--brand-red-tint);
      border: 1px solid rgba(212, 0, 15, 0.45);
      color: #FF5B65;
      font-family: var(--font-mono);
      font-size: 0.68rem;
      font-weight: 600;
      letter-spacing: 0.06em;
      padding: 0.25rem 0.5rem;
      border-radius: var(--radius-sm);
    }
    .ai-live-badge .live-dot {
      width: 6px;
      height: 6px;
      border-radius: 50%;
      background: var(--brand-red);
      animation: pulseLiveDot 1.6s infinite;
    }
    @keyframes pulseLiveDot {
      0%, 100% { opacity: 1; }
      50% { opacity: 0.35; }
    }

    .ai-cam-dropdown-wrapper {
      position: relative;
      display: flex;
      align-items: center;
      gap: 0.45rem;
      background: var(--bg-inset);
      border: 1px solid var(--border-strong);
      border-radius: var(--radius-sm);
      padding: 0 0.6rem;
      min-block-size: 32px;
      min-width: 215px;
    }
    .ai-cam-dropdown-wrapper:hover {
      border-color: var(--text-muted);
    }
    .ai-cam-select {
      background: transparent;
      border: none;
      color: var(--text-main);
      font-size: 0.78rem;
      font-weight: 600;
      outline: none;
      width: 100%;
      appearance: none;
      cursor: pointer;
      padding-right: 1.15rem;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .ai-cam-select option {
      background: var(--bg-surface);
      color: var(--text-main);
    }
    .ai-dropdown-arrow {
      position: absolute;
      right: 0.55rem;
      pointer-events: none;
      font-size: 0.68rem;
      color: var(--text-muted);
    }

    .ai-tag-chip {
      font-family: var(--font-mono);
      font-size: 0.7rem;
      font-weight: 500;
      color: var(--text-secondary);
      background: var(--bg-inset);
      border: 1px solid var(--border-color);
      padding: 0.24rem 0.5rem;
      border-radius: var(--radius-sm);
    }

    /* Unified Monochrome Enterprise Toolbar Controls */
    .ai-btn-pill {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.35rem;
      min-block-size: 30px;
      padding: 0.25rem 0.6rem;
      border-radius: var(--radius-sm);
      background: var(--bg-surface-elevated);
      border: 1px solid var(--border-color);
      color: var(--text-secondary);
      font-size: 0.74rem;
      font-weight: 500;
      cursor: pointer;
      transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
      white-space: nowrap;
    }
    .ai-btn-pill:hover {
      background: var(--bg-hover);
      border-color: var(--border-strong);
      color: var(--text-main);
    }
    .ai-btn-pill.active {
      background: var(--success-tint);
      border-color: rgba(24, 169, 87, 0.5);
      color: #4AD984;
      font-weight: 600;
    }
    .ai-btn-pill.active-tech {
      background: var(--accent-soft);
      border-color: rgba(47, 124, 246, 0.5);
      color: #7DB0FF;
      font-weight: 600;
    }
    .ai-btn-pill.danger-subtle:hover {
      background: var(--danger-tint);
      border-color: rgba(229, 57, 53, 0.45);
      color: #F26E6B;
    }

    /* NVR Channel Selector Strip */
    .ai-nvr-strip-wrapper {
      display: flex;
      align-items: center;
      gap: 0.55rem;
      margin-bottom: 0.6rem;
      padding: 0.35rem 0.55rem;
      background: var(--bg-inset);
      border: 1px solid var(--border-color);
      border-radius: var(--radius-sm);
    }
    .ai-strip-label {
      font-family: var(--font-mono);
      font-size: 0.68rem;
      font-weight: 600;
      color: var(--text-muted);
      letter-spacing: 0.06em;
      white-space: nowrap;
      display: flex;
      align-items: center;
      gap: 0.35rem;
    }
    .ai-channel-strip {
      display: flex;
      align-items: center;
      gap: 0.3rem;
      overflow-x: auto;
      scrollbar-width: none;
      flex: 1;
    }
    .ai-channel-strip::-webkit-scrollbar {
      display: none;
    }
    .ai-nvr-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.35rem;
      min-width: 52px;
      min-block-size: 26px;
      padding: 0.15rem 0.55rem;
      border-radius: 3px;
      background: var(--bg-surface);
      border: 1px solid var(--border-color);
      color: var(--text-secondary);
      font-family: var(--font-mono);
      font-size: 0.72rem;
      font-weight: 500;
      cursor: pointer;
      white-space: nowrap;
      transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }
    .ai-nvr-btn:hover {
      background: var(--bg-hover);
      border-color: var(--border-strong);
      color: var(--text-main);
    }
    .ai-nvr-btn.active {
      background: var(--brand-red);
      border-color: var(--brand-red);
      color: #FFFFFF;
      font-weight: 600;
    }
    .ai-nvr-btn .status-dot {
      width: 6px;
      height: 6px;
      border-radius: 50%;
      flex-shrink: 0;
    }

    /* Room / Zone Grouping Controls (Opsi B) */
    .room-filter-bar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 0.55rem;
      flex-wrap: wrap;
      padding: 0.55rem 0.8rem;
      margin-bottom: 0.9rem;
      background: var(--bg-surface);
      border: 1px solid var(--border-color);
      border-left: 3px solid #14B8A6;
      border-radius: var(--radius-sm);
    }
    .room-filter-pills {
      display: flex;
      align-items: center;
      gap: 0.35rem;
      flex-wrap: wrap;
    }
    .room-pill {
      display: inline-flex;
      align-items: center;
      gap: 0.35rem;
      min-block-size: 28px;
      padding: 0.18rem 0.62rem;
      border-radius: 4px;
      background: var(--bg-inset);
      border: 1px solid var(--border-color);
      color: var(--text-secondary);
      font-size: 0.74rem;
      font-weight: 500;
      cursor: pointer;
      white-space: nowrap;
      transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }
    .room-pill:hover {
      background: var(--bg-hover);
      border-color: var(--border-strong);
      color: var(--text-main);
    }
    .room-pill.active {
      background: rgba(20, 184, 166, 0.16);
      border-color: #14B8A6;
      color: #5EEAD4;
      font-weight: 600;
    }
    .room-pill .room-pill-count {
      font-family: var(--font-mono);
      font-size: 0.66rem;
      opacity: 0.85;
      padding: 0.04rem 0.32rem;
      border-radius: 999px;
      background: rgba(255, 255, 255, 0.06);
    }
    .room-badge-tag {
      display: inline-flex;
      align-items: center;
      gap: 0.28rem;
      font-family: var(--font-mono);
      font-size: 0.64rem;
      font-weight: 600;
      color: #5EEAD4;
      background: rgba(20, 184, 166, 0.12);
      border: 1px solid rgba(20, 184, 166, 0.32);
      border-radius: 3px;
      padding: 0.06rem 0.38rem;
      white-space: nowrap;
    }
    .ai-channel-room-group {
      display: inline-flex;
      align-items: center;
      gap: 0.24rem;
      padding: 0.12rem 0.28rem;
      border-radius: 4px;
      background: rgba(20, 184, 166, 0.06);
      border: 1px solid rgba(20, 184, 166, 0.26);
      flex-shrink: 0;
    }
    .ai-channel-room-tag {
      display: inline-flex;
      align-items: center;
      gap: 0.24rem;
      padding: 0.14rem 0.42rem;
      border-radius: 3px;
      background: transparent;
      border: 1px solid transparent;
      color: #5EEAD4;
      font-family: var(--font-mono);
      font-size: 0.66rem;
      font-weight: 600;
      cursor: pointer;
      white-space: nowrap;
      transition: background-color 0.15s ease, border-color 0.15s ease;
    }
    .ai-channel-room-tag:hover,
    .ai-channel-room-tag.active {
      background: rgba(20, 184, 166, 0.18);
      border-color: rgba(20, 184, 166, 0.48);
    }

    /* Tripwire Counter Strip */
    .ai-tripwire-bar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 0.6rem;
      margin-bottom: 0.6rem;
      padding: 0.42rem 0.75rem;
      background: var(--bg-inset);
      border: 1px solid var(--border-color);
      border-left: 3px solid var(--accent);
      border-radius: var(--radius-sm);
      user-select: none;
      flex-wrap: wrap;
    }
    .tripwire-bar-left {
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    .tripwire-pulse-dot {
      width: 7px;
      height: 7px;
      border-radius: 50%;
      background: var(--accent);
      flex-shrink: 0;
    }
    .tripwire-bar-title {
      font-family: var(--font-mono);
      font-size: 0.7rem;
      font-weight: 600;
      color: var(--text-main);
      letter-spacing: 0.05em;
      text-transform: uppercase;
      white-space: nowrap;
    }
    .tripwire-bar-stats {
      display: flex;
      align-items: center;
      gap: 0.45rem;
      flex-wrap: wrap;
    }
    .tripwire-stat-pill {
      display: inline-flex;
      align-items: center;
      gap: 0.4rem;
      padding: 0.2rem 0.55rem;
      border-radius: 3px;
      background: var(--bg-surface);
      border: 1px solid var(--border-color);
      font-size: 0.7rem;
      font-weight: 600;
      font-variant-numeric: tabular-nums;
    }
    .tripwire-stat-pill .stat-dot {
      width: 6px;
      height: 6px;
      border-radius: 50%;
    }
    .tripwire-stat-pill.in .stat-dot { background: var(--success); }
    .tripwire-stat-pill.out .stat-dot { background: var(--danger); }
    .tripwire-stat-pill.total .stat-dot { background: var(--accent); }
    .tripwire-pill-label {
      font-family: var(--font-mono);
      font-size: 0.66rem;
      color: var(--text-secondary);
      letter-spacing: 0.04em;
    }
    .tripwire-pill-val {
      font-family: var(--font-mono);
      font-size: 0.88rem;
      font-weight: 600;
      line-height: 1;
      color: var(--text-main);
    }
    .tripwire-stat-pill.in .tripwire-pill-val { color: #4AD984; }
    .tripwire-stat-pill.out .tripwire-pill-val { color: #F26E6B; }
    .tripwire-stat-pill.total .tripwire-pill-val { color: #7DB0FF; }
    .tripwire-bar-actions {
      display: flex;
      align-items: center;
      gap: 0.35rem;
    }
    .tripwire-bar-btn {
      display: inline-flex;
      align-items: center;
      gap: 0.3rem;
      background: var(--bg-surface-elevated);
      border: 1px solid var(--border-color);
      color: var(--text-secondary);
      border-radius: 3px;
      padding: 0.22rem 0.55rem;
      font-size: 0.7rem;
      font-weight: 500;
      cursor: pointer;
      transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease;
    }
    .tripwire-bar-btn:hover {
      background: var(--bg-hover);
      border-color: var(--border-strong);
      color: var(--text-main);
    }

    /* Camera Optical Rangefinder (Meteran Jarak Kamera) Strip */
    .ai-rangefinder-bar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 0.55rem;
      margin-bottom: 0.6rem;
      padding: 0.45rem 0.75rem;
      background: var(--bg-inset);
      border: 1px solid var(--border-color);
      border-left: 3px solid #FFD60A;
      border-radius: var(--radius-sm);
      user-select: none;
      flex-wrap: wrap;
    }
    .rf-bar-left {
      display: flex;
      align-items: center;
      gap: 0.45rem;
    }
    .rf-accent-dot {
      width: 7px;
      height: 7px;
      border-radius: 50%;
      background: #FFD60A;
      flex-shrink: 0;
    }
    .rf-bar-stats {
      display: flex;
      align-items: center;
      gap: 0.4rem;
      flex-wrap: wrap;
    }
    .rf-stat-pill {
      display: inline-flex;
      align-items: center;
      gap: 0.35rem;
      padding: 0.2rem 0.55rem;
      border-radius: 3px;
      background: var(--bg-surface);
      border: 1px solid var(--border-color);
      font-family: var(--font-mono);
      font-size: 0.7rem;
      font-variant-numeric: tabular-nums;
    }
    .rf-stat-pill .rf-lbl {
      font-size: 0.63rem;
      color: var(--text-secondary);
      letter-spacing: 0.04em;
    }
    .rf-stat-pill .rf-val {
      font-size: 0.78rem;
      font-weight: 600;
      color: #FFD60A;
    }
    .rf-stat-pill.cam .rf-val { color: #E5E7EB; }
    .rf-stat-pill.dori .rf-val { color: #30D158; }
    .rf-controls {
      display: flex;
      align-items: center;
      gap: 0.35rem;
      flex-wrap: wrap;
    }
    .rf-field {
      display: inline-flex;
      align-items: center;
      gap: 0.28rem;
      padding: 0.14rem 0.42rem;
      background: var(--bg-surface);
      border: 1px solid var(--border-color);
      border-radius: 3px;
      font-size: 0.66rem;
      color: var(--text-secondary);
    }
    .rf-field input,
    .rf-field select {
      background: transparent;
      border: none;
      color: var(--text-main);
      font-family: var(--font-mono);
      font-size: 0.7rem;
      font-weight: 600;
      outline: none;
      padding: 0;
    }
    .rf-field input {
      width: 40px;
      text-align: right;
    }
    .rf-field select {
      cursor: pointer;
    }
    .rf-field select option {
      background: #14171c;
      color: #f3f4f6;
    }
    .tripwire-bar-btn.rf-active {
      background: rgba(255, 214, 10, 0.14);
      border-color: rgba(255, 214, 10, 0.55);
      color: #FFD60A;
    }

    /* Live AI Monitor Viewport */
    .ai-screen-container {
      position: relative;
      width: 100%;
      aspect-ratio: 16 / 9;
      background: #000000;
      border-radius: var(--radius-sm);
      overflow: hidden;
      border: 1px solid var(--border-strong);
    }
    .ai-screen-container video {
      width: 100%;
      height: 100%;
      object-fit: contain;
      background: #000000;
      display: block;
    }
    .ai-screen-container canvas {
      position: absolute;
      pointer-events: none;
    }

    /* Multi-Cam AI Wall Grid (Huawei IVS Multi-Channel Surveillance View) */
    .ai-multicam-wall {
      display: grid;
      gap: 0.65rem;
      width: 100%;
    }
    .ai-multicam-wall.cols-2 {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .ai-multicam-wall.cols-3 {
      grid-template-columns: repeat(3, minmax(0, 1fr));
    }
    @media (max-width: 1180px) {
      .ai-multicam-wall.cols-3 {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }
    }
    @media (max-width: 680px) {
      .ai-multicam-wall.cols-2,
      .ai-multicam-wall.cols-3 {
        grid-template-columns: 1fr;
      }
    }
    .ai-wall-tile {
      position: relative;
      width: 100%;
      aspect-ratio: 16 / 9;
      background: #06080b;
      border-radius: var(--radius-sm);
      overflow: hidden;
      border: 1px solid var(--border-strong);
      cursor: pointer;
      transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }
    .ai-wall-tile:hover {
      border-color: rgba(47, 124, 246, 0.72);
    }
    .ai-wall-tile.is-scanning {
      border-color: rgba(20, 184, 166, 0.78);
      box-shadow: inset 0 0 0 1px rgba(20, 184, 166, 0.35);
    }
    .ai-wall-tile video {
      width: 100%;
      height: 100%;
      object-fit: contain;
      background: #000;
      display: block;
    }
    .ai-wall-tile canvas {
      position: absolute;
      inset: 0;
      width: 100%;
      height: 100%;
      pointer-events: none;
      z-index: 3;
    }
    .ai-wall-tile-head {
      position: absolute;
      top: 6px;
      left: 6px;
      right: 6px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 0.35rem;
      z-index: 5;
      pointer-events: none;
    }
    .ai-wall-badge {
      display: inline-flex;
      align-items: center;
      gap: 0.3rem;
      background: rgba(8, 10, 13, 0.84);
      border: 1px solid rgba(255, 255, 255, 0.14);
      border-radius: 3px;
      padding: 0.14rem 0.42rem;
      font-family: var(--font-mono);
      font-size: 0.64rem;
      font-weight: 600;
      color: var(--text-main);
      max-width: 65%;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
    .ai-wall-focus-btn {
      pointer-events: auto;
      display: inline-flex;
      align-items: center;
      gap: 0.25rem;
      background: rgba(15, 20, 28, 0.88);
      border: 1px solid rgba(255, 255, 255, 0.18);
      border-radius: 3px;
      padding: 0.14rem 0.42rem;
      font-family: var(--font-mono);
      font-size: 0.62rem;
      font-weight: 600;
      color: #E2E8F0;
      cursor: pointer;
    }
    .ai-wall-focus-btn:hover {
      background: #D4000F;
      border-color: #D4000F;
      color: #FFFFFF;
    }
    .ai-wall-tile-foot {
      position: absolute;
      bottom: 6px;
      left: 6px;
      right: 6px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 0.35rem;
      z-index: 5;
      pointer-events: none;
    }
    .ai-wall-names {
      display: flex;
      align-items: center;
      gap: 0.25rem;
      flex-wrap: wrap;
      max-width: 74%;
    }
    .ai-wall-name-chip {
      background: rgba(10, 12, 16, 0.88);
      border: 1px solid rgba(255, 255, 255, 0.16);
      border-left: 2.5px solid #2F7CF6;
      border-radius: 2px;
      padding: 0.1rem 0.36rem;
      font-family: var(--font-mono);
      font-size: 0.62rem;
      font-weight: 600;
      color: #F3F5F8;
    }
    .ai-wall-name-chip.vip { border-left-color: #E09600; color: #F7CA5C; }
    .ai-wall-name-chip.blacklist { border-left-color: #E53935; color: #FCA5A5; }
    .ai-wall-name-chip.repeat { border-left-color: #14B8A6; color: #5EEAD4; }
    .ai-wall-name-chip.auto { border-left-color: #38BDF8; color: #7DD3FC; }
    .ai-wall-meta {
      background: rgba(8, 10, 13, 0.80);
      border: 1px solid rgba(255, 255, 255, 0.12);
      border-radius: 3px;
      padding: 0.1rem 0.36rem;
      font-family: var(--font-mono);
      font-size: 0.60rem;
      color: var(--text-muted);
      white-space: nowrap;
    }

    .ai-screen-hud-tl,
    .ai-screen-hud-tr {
      position: absolute;
      top: 10px;
      display: flex;
      align-items: center;
      gap: 0.4rem;
      background: rgba(8, 10, 13, 0.82);
      border: 1px solid rgba(255, 255, 255, 0.14);
      border-radius: 3px;
      padding: 0.22rem 0.55rem;
      font-family: var(--font-mono);
      font-size: 0.68rem;
      font-weight: 500;
      z-index: 5;
    }
    .ai-screen-hud-tl {
      left: 10px;
      color: var(--text-main);
    }
    .ai-screen-hud-tr {
      right: 10px;
      color: var(--text-secondary);
    }

    /* Floating Audio + Fullscreen Bar inside Monitor */
    .ai-screen-audio-bar {
      position: absolute;
      bottom: 12px;
      right: 12px;
      z-index: 12;
      display: flex;
      align-items: center;
      gap: 0.45rem;
      background: rgba(8, 10, 13, 0.86);
      border: 1px solid rgba(255, 255, 255, 0.16);
      border-radius: var(--radius-sm);
      padding: 0.28rem 0.6rem;
    }
    .ai-screen-audio-btn {
      background: transparent;
      border: none;
      color: var(--text-secondary);
      font-size: 0.74rem;
      font-weight: 600;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 0.35rem;
      padding: 0.1rem 0.2rem;
    }
    .ai-screen-audio-btn:hover {
      color: var(--text-main);
    }
    .ai-screen-fs-btn {
      background: transparent;
      border: none;
      border-left: 1px solid var(--border-strong);
      color: var(--text-secondary);
      font-size: 0.78rem;
      cursor: pointer;
      padding: 0.1rem 0.15rem 0.1rem 0.5rem;
    }
    .ai-screen-fs-btn:hover {
      color: var(--text-main);
    }

    /* Active Personnel Strip */
    .ai-live-detected-strip {
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 0.5rem;
      background: var(--bg-inset);
      border: 1px solid var(--border-color);
      border-top: none;
      border-radius: 0 0 var(--radius-sm) var(--radius-sm);
      padding: 0.5rem 0.75rem;
    }

    .ai-video-footer {
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 0.5rem;
      margin-top: 0.6rem;
      font-size: 0.74rem;
      color: var(--text-secondary);
    }
    .ai-footer-info {
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    .ai-footer-dot {
      color: var(--border-strong);
    }
    .ai-footer-engine {
      display: flex;
      align-items: center;
      gap: 0.4rem;
      font-family: var(--font-mono);
      font-size: 0.7rem;
      color: var(--text-secondary);
    }

    /* Live Detection Event Log Panel */
    .ai-activity-card {
      background: var(--bg-surface);
      border: 1px solid var(--border-color);
      border-radius: var(--radius-md);
      padding: 0.85rem;
      display: flex;
      flex-direction: column;
      max-height: 620px;
    }
    .ai-panel-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 0.5rem;
      padding-bottom: 0.65rem;
      border-bottom: 1px solid var(--border-color);
    }
    .ai-panel-title {
      display: flex;
      align-items: center;
      gap: 0.45rem;
      font-size: 0.78rem;
      font-weight: 700;
      letter-spacing: 0.04em;
      text-transform: uppercase;
      color: var(--text-main);
    }

    .ai-activity-list {
      overflow-y: auto;
      display: flex;
      flex-direction: column;
      gap: 0.45rem;
      flex: 1;
      padding-right: 4px;
      margin-top: 0.65rem;
    }
    .ai-activity-item {
      background: var(--bg-surface-elevated);
      border: 1px solid var(--border-color);
      border-radius: var(--radius-sm);
      padding: 0.55rem 0.65rem;
      display: flex;
      align-items: center;
      gap: 0.65rem;
      transition: border-color 0.15s ease;
    }
    .ai-activity-item:hover {
      border-color: var(--border-strong);
    }

    /* AI Channel Matrix & Face Registry Panels */
    .enterprise-section-card {
      background: var(--bg-surface);
      border: 1px solid var(--border-color);
      border-radius: var(--radius-md);
      padding: 1rem 1.15rem;
      margin-bottom: 1.25rem;
    }

    .section-card-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 0.75rem;
      padding-bottom: 0.85rem;
      margin-bottom: 1rem;
      border-bottom: 1px solid var(--border-color);
    }

    .section-card-title {
      font-size: 0.92rem;
      font-weight: 700;
      color: var(--text-main);
      display: flex;
      align-items: center;
      gap: 0.55rem;
    }
    .section-card-sub {
      font-size: 0.76rem;
      color: var(--text-secondary);
      margin-top: 0.2rem;
    }

    .count-pill {
      font-family: var(--font-mono);
      font-size: 0.68rem;
      font-weight: 600;
      padding: 0.14rem 0.48rem;
      border-radius: 3px;
      background: var(--bg-surface-elevated);
      border: 1px solid var(--border-strong);
      color: var(--text-secondary);
      font-variant-numeric: tabular-nums;
    }

    .ai-cctv-card {
      background: var(--bg-surface-elevated);
      border: 1px solid var(--border-color);
      border-radius: var(--radius-sm);
      padding: 0.85rem;
      transition: border-color 0.15s ease;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      gap: 0.65rem;
    }
    .ai-cctv-card:hover {
      border-color: var(--border-strong);
    }
    .ai-cctv-card.active {
      border-color: var(--brand-red);
      background: rgba(212, 0, 15, 0.06);
    }

    .ai-faces-box {
      background: var(--bg-surface);
      border: 1px solid var(--border-color);
      border-radius: var(--radius-md);
      padding: 1rem 1.15rem;
      margin-bottom: 1.5rem;
    }
    .ai-faces-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(215px, 1fr));
      gap: 0.85rem;
      margin-top: 1rem;
    }
    .ai-face-card {
      background: var(--bg-surface-elevated);
      border: 1px solid var(--border-color);
      border-radius: var(--radius-sm);
      padding: 0.9rem;
      position: relative;
      transition: border-color 0.15s ease;
      display: flex;
      flex-direction: column;
      align-items: center;
      text-align: center;
    }
    .ai-face-card:hover {
      border-color: var(--border-strong);
    }
    .ai-face-avatar {
      width: 72px;
      height: 72px;
      border-radius: var(--radius-sm);
      object-fit: cover;
      margin: 0.65rem auto 0.6rem;
      border: 1px solid var(--border-strong);
      background: var(--bg-inset);
    }

    /* =========================================================================
       PANE 3: VISITOR ANALYTICS & INCIDENT INVESTIGATION
       ========================================================================= */
    .analytics-container {
      display: flex;
      flex-direction: column;
      gap: 1.15rem;
      padding-bottom: 1.5rem;
    }

    .traffic-chart-card {
      background: var(--bg-surface);
      border: 1px solid var(--border-color);
      border-radius: var(--radius-md);
      padding: 1.15rem 1.25rem;
    }
    .traffic-chart-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 1rem;
      flex-wrap: wrap;
      gap: 0.5rem;
    }
    .traffic-chart-bars {
      display: flex;
      align-items: flex-end;
      gap: 5px;
      height: 155px;
      padding-top: 18px;
      border-bottom: 1px solid var(--border-color);
    }
    .traffic-bar-col {
      flex: 1;
      display: flex;
      flex-direction: column;
      align-items: center;
      height: 100%;
      justify-content: flex-end;
      position: relative;
      cursor: default;
      min-width: 0;
    }
    .traffic-bar-value {
      font-family: var(--font-mono);
      font-size: 0.65rem;
      font-weight: 600;
      color: var(--text-secondary);
      margin-bottom: 3px;
      min-height: 14px;
      font-variant-numeric: tabular-nums;
    }
    .traffic-bar-track {
      width: 100%;
      max-width: 24px;
      flex: 1;
      display: flex;
      align-items: flex-end;
      background: rgba(255, 255, 255, 0.025);
      border-radius: 2px 2px 0 0;
      overflow: hidden;
    }
    .traffic-bar-fill {
      width: 100%;
      border-radius: 2px 2px 0 0;
      min-height: 3px;
      transition: height 0.35s ease;
    }
    .traffic-bar-label {
      font-family: var(--font-mono);
      font-size: 0.66rem;
      color: var(--text-muted);
      margin-top: 5px;
      white-space: nowrap;
      font-variant-numeric: tabular-nums;
    }
    .traffic-bar-label.active {
      color: var(--text-main);
      font-weight: 600;
    }

    /* Search & Filter Toolbar */
    .investigation-toolbar {
      background: var(--bg-surface);
      border: 1px solid var(--border-color);
      border-radius: var(--radius-md);
      padding: 1rem 1.15rem;
      display: flex;
      flex-direction: column;
      gap: 0.85rem;
    }
    .toolbar-title-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 0.5rem;
    }
    .toolbar-inputs-grid {
      display: grid;
      grid-template-columns: 1.7fr 1fr 1fr 1fr 1fr auto;
      gap: 0.6rem;
      align-items: center;
    }
    @media (max-width: 1120px) {
      .toolbar-inputs-grid { grid-template-columns: 1fr 1fr 1fr; }
    }
    @media (max-width: 720px) {
      .toolbar-inputs-grid { grid-template-columns: 1fr 1fr; }
    }
    @media (max-width: 600px) {
      .toolbar-inputs-grid { grid-template-columns: 1fr; }
    }

    /* Visitor Profile Cards */
    .visitor-cards-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(310px, 1fr));
      gap: 0.85rem;
    }
    .visitor-card {
      background: var(--bg-surface);
      border: 1px solid var(--border-color);
      border-radius: var(--radius-md);
      padding: 1rem;
      display: flex;
      flex-direction: column;
      gap: 0.7rem;
      transition: border-color 0.15s ease;
    }
    .visitor-card:hover {
      border-color: var(--border-strong);
    }
    .visitor-card.merge-selectable {
      cursor: pointer;
      border-style: dashed;
      border-color: rgba(56, 189, 248, 0.45);
      position: relative;
    }
    .visitor-card.merge-selected {
      border-style: solid;
      border-color: #14B8A6;
      background: rgba(20, 184, 166, 0.08);
      box-shadow: 0 0 0 1px rgba(20, 184, 166, 0.45);
    }
    .vis-select-checkbox {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 20px;
      height: 20px;
      border-radius: 4px;
      border: 1.5px solid rgba(148, 163, 184, 0.6);
      background: var(--bg-inset);
      color: transparent;
      font-size: 0.72rem;
      flex-shrink: 0;
      transition: all 0.15s ease;
    }
    .visitor-card.merge-selected .vis-select-checkbox {
      border-color: #14B8A6;
      background: #14B8A6;
      color: #061318;
    }
    .manual-merge-bar {
      display: none;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 0.65rem;
      padding: 0.75rem 0.95rem;
      margin-bottom: 0.85rem;
      background: rgba(15, 23, 34, 0.96);
      border: 1px solid rgba(20, 184, 166, 0.55);
      border-left: 3px solid #14B8A6;
      border-radius: var(--radius-sm);
      position: sticky;
      top: 64px;
      z-index: 25;
      box-shadow: 0 8px 24px rgba(0, 0, 0, 0.45);
    }
    .visitor-card-header {
      display: flex;
      align-items: center;
      gap: 0.75rem;
    }
    .visitor-avatar-wrap {
      width: 50px;
      height: 50px;
      border-radius: var(--radius-sm);
      overflow: hidden;
      background: var(--bg-inset);
      border: 1px solid var(--border-strong);
      flex-shrink: 0;
    }
    .visitor-name {
      font-size: 0.9rem;
      font-weight: 600;
      color: var(--text-main);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .visitor-id-pill {
      font-family: var(--font-mono);
      font-size: 0.68rem;
      color: var(--text-muted);
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .visitor-stats-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 0.5rem;
    }
    .visitor-stat-box {
      background: var(--bg-inset);
      border: 1px solid var(--border-color);
      border-radius: var(--radius-sm);
      padding: 0.45rem 0.6rem;
      display: flex;
      flex-direction: column;
    }
    .visitor-stat-box.highlight {
      border-color: rgba(47, 124, 246, 0.45);
    }
    .visitor-stat-num {
      font-family: var(--font-mono);
      font-size: 1rem;
      font-weight: 600;
      color: var(--text-main);
      font-variant-numeric: tabular-nums;
    }
    .visitor-stat-box.highlight .visitor-stat-num {
      color: #7DB0FF;
    }
    .visitor-stat-text {
      font-size: 0.68rem;
      color: var(--text-muted);
    }
    .visitor-meta-line {
      display: flex;
      align-items: center;
      gap: 0.45rem;
      font-size: 0.75rem;
      color: var(--text-secondary);
    }
    .visitor-meta-line strong {
      color: var(--text-main);
      font-weight: 500;
    }
    .visitor-actions-row {
      display: flex;
      gap: 0.45rem;
      margin-top: auto;
      padding-top: 0.65rem;
      border-top: 1px solid var(--border-color);
    }

    /* Category Badges (Unified Sharp Enterprise Chips) */
    .badge-cat,
    .visitor-badge {
      display: inline-flex;
      align-items: center;
      gap: 0.3rem;
      padding: 0.14rem 0.45rem;
      border-radius: 3px;
      font-family: var(--font-mono);
      font-size: 0.66rem;
      font-weight: 600;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      white-space: nowrap;
    }
    .badge-employee,
    .badge-karyawan {
      background: var(--accent-soft);
      color: #7DB0FF;
      border: 1px solid rgba(47, 124, 246, 0.35);
    }
    .badge-vip {
      background: var(--warning-tint);
      color: #F2B53A;
      border: 1px solid rgba(224, 150, 0, 0.4);
    }
    .badge-stranger,
    .badge-guest {
      background: var(--bg-surface-elevated);
      color: var(--text-secondary);
      border: 1px solid var(--border-strong);
    }
    .badge-blacklist {
      background: var(--danger-tint);
      color: #F26E6B;
      border: 1px solid rgba(229, 57, 53, 0.4);
    }

    .dossier-photo-wrap {
      width: 76px;
      height: 76px;
      border-radius: var(--radius-sm);
      overflow: hidden;
      border: 1px solid var(--border-strong);
      background: var(--bg-inset);
      flex-shrink: 0;
    }

    /* Role selector cards inside modals */
    .role-option-card {
      display: flex;
      align-items: center;
      gap: 0.55rem;
      background: var(--bg-inset);
      border: 1px solid var(--border-color);
      border-radius: var(--radius-sm);
      padding: 0.55rem 0.7rem;
      cursor: pointer;
      transition: border-color 0.15s ease, background-color 0.15s ease;
    }
    .role-option-card:hover {
      border-color: var(--border-strong);
      background: var(--bg-surface-elevated);
    }

    /* Footer */
    .app-footer {
      border-top: 1px solid var(--border-color);
      background: var(--bg-surface);
      padding: 0.85rem 1.5rem;
      font-size: 0.74rem;
      color: var(--text-muted);
      margin-top: auto;
      display: flex;
      align-items: center;
      justify-content: space-between;
      flex-wrap: wrap;
      gap: 0.75rem;
    }
    .app-footer-mono {
      font-family: var(--font-mono);
      font-size: 0.7rem;
      color: var(--text-muted);
    }

    /* Mobile-only collapsible AI controls toggle (hidden on desktop) */
    .ai-mobile-tools-toggle,
    .ai-fs-btn-text,
    .nav-tab-short {
      display: none;
    }

    /* Container-query responsive table for Dossier Daily Breakdown */
    .dossier-table-wrap {
      overflow-x: auto;
      max-inline-size: 100%;
      container-type: inline-size;
      -webkit-overflow-scrolling: touch;
    }
    .dossier-daily-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 0.78rem;
      text-align: left;
      --col-1: "Tanggal";
      --col-2: "Frekuensi";
      --col-3: "Pertama";
      --col-4: "Terakhir";
      --col-5: "Kamera";
    }
    @container (max-width: 520px) {
      .dossier-daily-table,
      .dossier-daily-table tbody,
      .dossier-daily-table tr,
      .dossier-daily-table th,
      .dossier-daily-table td {
        display: block;
        width: 100%;
      }
      .dossier-daily-table thead {
        display: none;
      }
      .dossier-daily-table tr {
        padding: 0.6rem 0.75rem;
        border-bottom: 1px solid var(--border-color);
        background: var(--bg-inset);
      }
      .dossier-daily-table tr:last-child {
        border-bottom: none;
      }
      .dossier-daily-table tbody th,
      .dossier-daily-table tbody td {
        padding: 0.22rem 0 !important;
        text-align: left !important;
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 0.65rem;
        flex-wrap: wrap;
      }
      .dossier-daily-table tbody th {
        padding-bottom: 0.35rem !important;
        margin-bottom: 0.2rem;
        border-bottom: 1px dashed rgba(255, 255, 255, 0.08);
      }
      .dossier-daily-table tbody th::before {
        content: var(--col-1);
        font-size: 0.68rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--text-muted);
      }
      .dossier-daily-table tbody td:nth-child(2)::before {
        content: var(--col-2);
        font-size: 0.7rem;
        color: var(--text-muted);
      }
      .dossier-daily-table tbody td:nth-child(3)::before {
        content: var(--col-3);
        font-size: 0.7rem;
        color: var(--text-muted);
      }
      .dossier-daily-table tbody td:nth-child(4)::before {
        content: var(--col-4);
        font-size: 0.7rem;
        color: var(--text-muted);
      }
      .dossier-daily-table tbody td:nth-child(5)::before {
        content: var(--col-5);
        font-size: 0.7rem;
        color: var(--text-muted);
      }
    }

    /* Safe-area support & dynamic viewport heights */
    .app-header {
      padding-top: env(safe-area-inset-top, 0px);
      padding-left: max(1.5rem, env(safe-area-inset-left, 0px));
      padding-right: max(1.5rem, env(safe-area-inset-right, 0px));
    }
    .app-footer {
      padding-bottom: max(0.85rem, env(safe-area-inset-bottom, 0px));
      padding-left: max(1.5rem, env(safe-area-inset-left, 0px));
      padding-right: max(1.5rem, env(safe-area-inset-right, 0px));
    }
    .modal-backdrop {
      height: 100dvh;
      padding: max(0.75rem, env(safe-area-inset-top, 0px)) max(0.75rem, env(safe-area-inset-right, 0px)) max(0.75rem, env(safe-area-inset-bottom, 0px)) max(0.75rem, env(safe-area-inset-left, 0px));
    }
    .modal-dialog {
      max-height: 92dvh;
    }
    .login-wrapper {
      min-height: calc(100dvh - 110px);
    }

    @media (max-width: 900px) {
      html {
        scroll-padding-top: 108px;
      }
      .app-header {
        flex-wrap: wrap;
        padding: max(0.45rem, env(safe-area-inset-top, 0px)) max(0.9rem, env(safe-area-inset-right, 0px)) 0 max(0.9rem, env(safe-area-inset-left, 0px));
        gap: 0.35rem 0.65rem;
      }
      .nav-tabs-group {
        order: 3;
        width: 100%;
        overflow-x: auto;
        scrollbar-width: none;
        -webkit-overflow-scrolling: touch;
        border-top: 1px solid var(--border-color);
        margin-right: 0;
        padding-top: 0.1rem;
      }
      .nav-tabs-group::-webkit-scrollbar {
        display: none;
      }
      .nav-tab-btn {
        min-block-size: 44px;
        padding: 0.5rem 0.85rem;
        font-size: 0.8rem;
        flex: 1 0 auto;
        justify-content: center;
      }
      .header-clock {
        display: none;
      }
      .camera-grid {
        grid-template-columns: minmax(0, 1fr);
      }
      .manual-merge-bar {
        top: 104px;
      }
    }

    @media (max-width: 640px) {
      .brand-divider,
      .brand-sub,
      .brand-tag {
        display: none;
      }
      .brand-group {
        gap: 0.5rem;
        padding: 0.35rem 0;
      }
      .brand-logo {
        width: 28px;
        height: 28px;
      }
      .brand-title {
        font-size: 0.88rem;
      }
      .nav-actions {
        gap: 0.4rem;
        padding: 0.35rem 0;
      }
      .user-pill {
        padding: 0.22rem 0.45rem 0.22rem 0.28rem;
        font-size: 0.74rem;
      }
      .nav-tab-btn {
        font-size: 0.74rem;
        padding: 0.5rem 0.4rem;
        gap: 0.32rem;
        flex: 1 1 0;
        min-width: 0;
      }
      .nav-tab-full {
        display: none;
      }
      .nav-tab-short {
        display: inline;
      }

      /* Page shell & command bar */
      .app-container {
        padding: 0.8rem 0.65rem 1.5rem;
      }
      .page-command-bar {
        gap: 0.65rem;
        padding-bottom: 0.75rem;
        margin-bottom: 0.85rem;
      }
      .page-command-title h1,
      .page-command-title h2 {
        font-size: clamp(1rem, 3.8vw, 1.15rem);
        flex-wrap: wrap;
        gap: 0.4rem;
      }
      .page-command-title p {
        font-size: 0.76rem;
        text-wrap: pretty;
      }
      .page-command-actions {
        width: 100%;
        justify-content: space-between;
      }
      .page-command-actions .btn-primary {
        flex: 1;
      }
      .node-status-chip {
        font-size: 0.68rem;
        padding: 0.28rem 0.55rem;
      }

      /* 2-column compact KPI telemetry strip */
      .telemetry-strip {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        margin-bottom: 0.85rem;
      }
      .telemetry-cell {
        padding: 0.65rem 0.75rem;
        border-right: 1px solid var(--border-color);
        border-bottom: 1px solid var(--border-color);
      }
      .telemetry-cell:nth-child(2n) {
        border-right: none;
      }
      .telemetry-cell:last-child:nth-child(odd) {
        grid-column: 1 / -1;
        border-right: none;
      }
      .telemetry-cell:last-child,
      .telemetry-cell:nth-last-child(2):nth-child(odd) {
        border-bottom: none;
      }
      .telemetry-value {
        font-size: 1.2rem;
      }
      .telemetry-value.mono {
        font-size: 0.94rem;
      }
      .telemetry-sub {
        font-size: 0.68rem;
      }

      /* Camera cards & Room filter bar */
      .room-filter-bar {
        padding: 0.45rem 0.55rem;
      }
      .room-filter-pills {
        flex-wrap: nowrap;
        overflow-x: auto;
        scrollbar-width: none;
        -webkit-overflow-scrolling: touch;
        width: 100%;
        padding-bottom: 2px;
      }
      .room-filter-pills::-webkit-scrollbar {
        display: none;
      }
      .camera-info {
        padding: 0.75rem;
      }
      .camera-actions {
        flex-wrap: wrap;
      }
      .camera-actions .btn {
        min-block-size: 38px;
      }

      /* AI Face Recognition workspace: video first, collapsible controls */
      .ai-workspace {
        gap: 0.75rem;
        margin-bottom: 0.9rem;
      }
      .ai-video-card,
      .ai-activity-card,
      .enterprise-section-card,
      .ai-faces-box,
      .investigation-toolbar,
      .traffic-chart-card {
        padding: 0.7rem;
      }
      .ai-video-header {
        gap: 0.45rem;
        margin-bottom: 0.5rem;
        padding-bottom: 0.5rem;
      }
      .ai-vh-left {
        width: 100%;
        gap: 0.35rem;
      }
      .ai-cam-dropdown-wrapper {
        min-width: 0;
        flex: 1 1 140px;
        min-block-size: 38px;
      }
      .ai-mobile-tools-toggle {
        display: inline-flex;
        min-block-size: 38px;
        padding: 0.28rem 0.62rem;
        margin-left: auto;
      }
      #ai-feed-resolution {
        width: 100%;
        font-size: 0.68rem;
        text-align: left;
      }
      .ai-vh-right {
        display: none;
        width: 100%;
        padding-top: 0.45rem;
        border-top: 1px dashed var(--border-color);
      }
      .ai-vh-right.mobile-open {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.38rem;
      }
      .ai-vh-right.mobile-open .ai-btn-pill {
        width: 100%;
        min-block-size: 38px;
        font-size: 0.72rem;
        padding: 0.32rem 0.48rem;
        justify-content: flex-start;
        overflow: hidden;
        text-overflow: ellipsis;
      }
      .ai-vh-right.mobile-open .ai-fs-btn-text {
        display: inline;
      }
      .ai-vh-right.mobile-open input[type="range"] {
        grid-column: 1 / -1;
        width: 100% !important;
      }

      /* Channel & Resolution strip */
      .ai-nvr-strip-wrapper {
        flex-direction: column;
        align-items: stretch !important;
        padding: 0.45rem 0.5rem;
        gap: 0.45rem !important;
        min-width: 0;
        max-width: 100%;
      }
      .ai-nvr-channel-row {
        width: 100%;
        min-width: 0;
        max-width: 100%;
        flex-wrap: nowrap !important;
        overflow-x: auto;
        scrollbar-width: none;
        -webkit-overflow-scrolling: touch;
        padding-bottom: 2px;
      }
      .ai-multicam-wall,
      .ai-wall-tile,
      .ai-activity-card {
        min-width: 0;
        max-width: 100%;
      }
      .ai-nvr-channel-row::-webkit-scrollbar {
        display: none;
      }
      .ai-nvr-channel-row > * {
        flex-shrink: 0;
      }
      .ai-channel-strip {
        overflow-x: visible;
        flex: 0 0 auto;
      }
      #ai-quality-control {
        width: 100%;
        justify-content: space-between;
        border-top: 1px solid var(--border-color);
        padding-top: 0.4rem;
      }
      #ai-quality-control .ai-quality-pill {
        flex: 1;
        min-block-size: 34px;
        font-size: 0.72rem;
      }

      /* Tripwire & Rangefinder compact bars */
      .ai-tripwire-bar,
      .ai-rangefinder-bar {
        padding: 0.45rem 0.55rem;
        gap: 0.4rem;
      }
      .tripwire-bar-stats,
      .rf-bar-stats {
        width: 100%;
        gap: 0.3rem;
      }
      .tripwire-stat-pill,
      .rf-stat-pill {
        flex: 1 1 auto;
        justify-content: center;
        padding: 0.22rem 0.4rem;
        font-size: 0.66rem;
      }
      .tripwire-bar-actions,
      .rf-controls {
        width: 100%;
        justify-content: flex-end;
      }

      /* Non-overlapping video HUD overlays */
      .ai-screen-hud-tl {
        top: 6px;
        left: 6px;
        max-width: calc(100% - 115px);
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: 0.6rem;
        padding: 0.16rem 0.42rem;
      }
      .ai-screen-hud-tr {
        top: 6px;
        right: 6px;
        font-size: 0.58rem;
        padding: 0.16rem 0.38rem;
      }
      .ai-screen-audio-bar {
        bottom: 6px;
        right: 6px;
        padding: 0.22rem 0.45rem;
        gap: 0.32rem;
      }
      .ai-screen-audio-btn {
        font-size: 0.68rem;
      }
      .ai-live-detected-strip {
        padding: 0.45rem 0.55rem;
        font-size: 0.72rem;
      }
      .ai-video-footer {
        font-size: 0.68rem;
        gap: 0.3rem;
      }
      .ai-footer-engine {
        font-size: 0.64rem;
      }

      /* Real-Time Log panel & Channel/Face grids */
      .ai-activity-card {
        max-height: 360px;
      }
      .ai-panel-header {
        flex-wrap: wrap;
      }
      #ai-cctv-channels-grid {
        grid-template-columns: minmax(0, 1fr) !important;
      }
      .ai-faces-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 0.55rem;
      }
      #ai-search-face-input {
        max-width: 100% !important;
      }

      /* Analytics Tab Mobile Optimization */
      .analytics-autovisitor-bar {
        padding: 0.7rem !important;
      }
      .analytics-autovisitor-bar > div:last-child {
        width: 100%;
      }
      .analytics-autovisitor-bar label {
        width: 100%;
        justify-content: space-between;
      }
      #analytics-autovisitor-cooldown,
      #manual-merge-target-select,
      #manual-merge-custom-name {
        min-width: 0 !important;
        width: 100% !important;
        flex: 1;
      }
      .visitor-cards-grid {
        grid-template-columns: minmax(0, 1fr);
        gap: 0.65rem;
      }
      .visitor-card {
        padding: 0.8rem;
      }
      .manual-merge-bar {
        padding: 0.65rem 0.75rem;
      }
      .manual-merge-bar > div {
        width: 100%;
      }

      /* 24-Hour Peak Traffic Chart: keep all 24 bars legible with alternating hour labels */
      .traffic-chart-bars {
        gap: 2px;
        height: 135px;
      }
      .traffic-bar-value {
        font-size: 0.54rem;
      }
      .traffic-bar-label {
        font-size: 0.56rem;
      }
      .traffic-bar-col:nth-child(even) .traffic-bar-label:not(.active) {
        opacity: 0;
      }

      /* Analytics Timeline Evidence rows */
      .analytics-timeline-row {
        flex-wrap: wrap;
        gap: 0.55rem !important;
        padding: 0.6rem 0.4rem !important;
      }
      .analytics-timeline-row .btn {
        margin-left: auto;
      }

      /* Modals & Forms (prevent iOS Safari auto-zoom with 16px inputs) */
      .modal-header {
        padding: 0.75rem 0.9rem;
      }
      .modal-title {
        font-size: 0.88rem;
      }
      .modal-body {
        padding: 0.85rem 0.9rem;
        gap: 0.8rem;
      }
      .modal-footer {
        padding: 0.7rem 0.9rem;
        flex-wrap: wrap;
      }
      .form-row {
        grid-template-columns: 1fr;
        gap: 0.65rem;
      }
      .form-control,
      .ai-cam-select {
        font-size: 16px;
      }
      .video-container {
        min-height: 210px;
      }
      .dossier-stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
      }
      .dossier-stats-grid > div:first-child {
        grid-column: 1 / -1;
      }
      .dossier-photo-wrap {
        width: 60px;
        height: 60px;
      }
      .login-card {
        padding: 1.35rem 1.15rem;
      }
      .app-footer {
        padding: 0.7rem 0.85rem max(0.7rem, env(safe-area-inset-bottom, 0px));
        font-size: 0.7rem;
        flex-direction: column;
        align-items: flex-start;
        gap: 0.3rem;
      }
    }

    @media (max-width: 560px) {
      .user-pill span {
        display: none;
      }
      .user-pill {
        padding: 0.22rem;
      }
    }

    @media (max-width: 440px) {
      .ai-screen-hud-tr {
        display: none;
      }
      .ai-screen-hud-tl {
        max-width: calc(100% - 12px);
      }
      .ai-faces-grid {
        grid-template-columns: minmax(0, 1fr);
      }
    }

    @media (pointer: coarse) {
      .modal-close {
        min-block-size: 40px;
        min-inline-size: 40px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
      }
      .btn {
        min-block-size: 40px;
      }
      .btn-sm {
        min-block-size: 36px;
      }
    }
  </style>
</head>
<body>

  <!-- Top Enterprise Console Bar -->
  <header class="app-header">
    <div class="brand-group">
      <div class="brand-logo" aria-hidden="true">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="square" stroke-linejoin="miter">
          <rect x="3" y="3" width="18" height="18" rx="2"/>
          <circle cx="12" cy="12" r="4"/>
          <path d="M12 3v3M12 18v3M3 12h3M18 12h3"/>
        </svg>
      </div>
      <div class="brand-text-wrap">
        <div class="brand-title">
          LOEWIX VMS
          <span class="brand-divider" aria-hidden="true"></span>
          <span class="brand-sub">Intelligent Vision</span>
          <span class="brand-tag">Local Node</span>
        </div>
      </div>
    </div>

    <?php if ($isLoggedIn): ?>
    <nav class="nav-tabs-group" aria-label="Navigasi Utama">
      <button type="button" class="nav-tab-btn active" id="tab-btn-cctv" aria-current="page" onclick="switchMainTab('cctv')">
        <i class="fas fa-video" aria-hidden="true"></i> <span class="nav-tab-full">Channel CCTV</span><span class="nav-tab-short">CCTV</span>
      </button>
      <button type="button" class="nav-tab-btn" id="tab-btn-ai" onclick="switchMainTab('ai')">
        <i class="fas fa-expand" aria-hidden="true"></i> <span class="nav-tab-full">AI Face Recognition</span><span class="nav-tab-short">AI Face</span>
      </button>
      <button type="button" class="nav-tab-btn" id="tab-btn-analytics" onclick="switchMainTab('analytics')">
        <i class="fas fa-chart-bar" aria-hidden="true"></i> <span class="nav-tab-full">Data &amp; Analitik Kunjungan</span><span class="nav-tab-short">Analitik</span>
      </button>
    </nav>
    <?php endif; ?>

    <div class="nav-actions">
      <?php if ($isLoggedIn): ?>
        <div class="header-clock" title="Waktu Sistem Node Lokal">
          <span class="status-indicator online"></span>
          <span id="header-live-clock">--:--:--</span>
        </div>
        <div class="user-pill">
          <div class="avatar"><i class="fas fa-user"></i></div>
          <span><?= htmlspecialchars($userName) ?></span>
        </div>
        <button class="btn btn-outline btn-sm" id="btn-pwa-install" onclick="promptDesktopInstall()" style="display: none;" title="Install ke Desktop Windows &amp; Mac">
          <i class="fas fa-download"></i> Install App
        </button>
        <button class="btn btn-outline btn-sm" onclick="handleLogout()" title="Keluar dari Sesi">
          <i class="fas fa-sign-out-alt"></i> Keluar
        </button>
      <?php else: ?>
        <div class="node-status-chip">
          <span class="status-indicator online"></span>
          <span>STANDALONE GATE</span>
        </div>
      <?php endif; ?>
    </div>
  </header>

  <?php if (!$isLoggedIn): ?>
  <!-- ==================== LOGIN GATE VIEW ==================== -->
  <main class="login-wrapper">
    <div class="login-card">
      <div class="login-logo" aria-hidden="true">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="square">
          <rect x="3" y="3" width="18" height="18" rx="2"/>
          <circle cx="12" cy="12" r="4"/>
          <path d="M12 3v3M12 18v3M3 12h3M18 12h3"/>
        </svg>
      </div>
      <h2 class="login-title">Masuk ke LOEWIX VMS</h2>
      <p class="login-subtitle">Konsol Pengawasan CCTV &amp; Biometrik Jaringan Lokal</p>

      <div id="login-alert" class="alert-box danger"></div>

      <form id="form-login" onsubmit="handleLogin(event)">
        <div class="form-group" style="margin-bottom: 1rem;">
          <label for="login-email">Email / Username</label>
          <input type="text" id="login-email" name="email" class="form-control" placeholder="Masukkan email atau username" autocomplete="username" autocapitalize="none" spellcheck="false" required autofocus>
        </div>

        <div class="form-group" style="margin-bottom: 1.35rem;">
          <label for="login-password">Password</label>
          <div class="input-group">
            <input type="password" id="login-password" name="password" class="form-control" placeholder="Masukkan kata sandi" autocomplete="current-password" required>
            <button type="button" class="btn btn-secondary" onclick="togglePasswordVisibility('login-password', this)" aria-label="Tampilkan Password">
              <i class="fas fa-eye" aria-hidden="true"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="btn btn-primary" id="btn-login-submit" style="width: 100%; min-block-size: 40px;">
          <i class="fas fa-sign-in-alt" aria-hidden="true"></i> Masuk ke Konsol
        </button>
      </form>

      <div class="login-default-note">
        <i class="fas fa-lock mr-1" aria-hidden="true"></i> Akses terbatas untuk administrator resmi PT. Loewix Indonesia
      </div>
    </div>
  </main>

  <?php else: ?>
  <!-- ==================== DASHBOARD & CAMERA MANAGEMENT ==================== -->
  <main class="app-container">
    
    <!-- PANE 1: CCTV CAMERA MANAGEMENT -->
    <div id="view-cctv-pane">
      <div class="page-command-bar">
        <div class="page-command-title">
          <h1>Daftar Channel CCTV Lokal</h1>
          <p>Monitoring matriks live feed RTSP, WebRTC low-latency, dan XMeye P2P pada jaringan lokal.</p>
        </div>
        <div class="page-command-actions">
          <span class="node-status-chip">
            <span class="status-indicator online"></span>
            <span>MEDIAMTX: <strong>ACTIVE</strong></span>
          </span>
          <button class="btn btn-primary" onclick="openAddCameraModal()">
            <i class="fas fa-plus"></i> Tambah Kamera CCTV
          </button>
        </div>
      </div>

      <!-- Segmented Telemetry Strip -->
      <div class="telemetry-strip">
        <div class="telemetry-cell">
          <div class="telemetry-cell-head">
            <span class="telemetry-label">Total Kamera</span>
            <i class="fas fa-video text-muted"></i>
          </div>
          <div class="telemetry-value" id="stat-total-cams">0</div>
          <span class="telemetry-sub">Channel terdaftar di node lokal</span>
        </div>

        <div class="telemetry-cell">
          <div class="telemetry-cell-head">
            <span class="telemetry-label">Kamera Aktif</span>
            <span class="status-indicator online"></span>
          </div>
          <div class="telemetry-value" id="stat-online-cams">0</div>
          <span class="telemetry-sub">Status siaran online &amp; siap dipantau</span>
        </div>

        <div class="telemetry-cell">
          <div class="telemetry-cell-head">
            <span class="telemetry-label">Protokol &amp; Audio</span>
            <i class="fas fa-network-wired text-muted"></i>
          </div>
          <div class="telemetry-value mono" id="stat-conn-types">RTSP / WebRTC</div>
          <span class="telemetry-sub">H.264 Video + Opus Audio 48kHz</span>
        </div>
      </div>

      <!-- Room / Zone Filter Bar (Channel CCTV) -->
      <div id="cctv-room-filter-bar" class="room-filter-bar" style="display: none;"></div>

      <!-- Camera Cards Grid Container -->
      <div id="camera-list-container" class="camera-grid">
        <!-- Injected by JavaScript -->
      </div>

      <!-- Empty State Container -->
      <div id="empty-camera-state" style="display: none; text-align: center; padding: 3.5rem 1.5rem; background: var(--bg-surface); border: 1px dashed var(--border-strong); border-radius: var(--radius-md);">
        <div style="width: 48px; height: 48px; border-radius: var(--radius-sm); background: var(--bg-surface-elevated); border: 1px solid var(--border-color); color: var(--text-muted); display: flex; align-items: center; justify-content: center; font-size: 1.25rem; margin: 0 auto 0.85rem;">
          <i class="fas fa-video-slash"></i>
        </div>
        <h3 style="font-size: 1rem; font-weight: 600; color: var(--text-main); margin-bottom: 0.35rem;">Belum Ada Kamera Terdaftar</h3>
        <p style="color: var(--text-secondary); font-size: 0.82rem; max-width: 420px; margin: 0 auto 1.25rem;">Tambahkan channel kamera CCTV pertama Anda untuk memulai pemantauan live streaming dan analitik wajah.</p>
        <button class="btn btn-primary" onclick="openAddCameraModal()">
          <i class="fas fa-plus"></i> Tambah Kamera CCTV
        </button>
      </div>
    </div> <!-- /#view-cctv-pane -->

    <!-- ==================== PANE 2: AI FACE RECOGNITION ==================== -->
    <div id="view-ai-pane" style="display: none;">
      <div class="page-command-bar">
        <div class="page-command-title">
          <h2>AI Face Recognition &amp; Biometric Console <span class="brand-tag">Dual Engine</span></h2>
          <p>Identifikasi biometrik konsensus ganda (FaceNet 128D + ArcFace 512D), penghitung pelintas, dan pantauan audio live.</p>
        </div>
        <div class="page-command-actions">
          <span class="node-status-chip">
            <span class="status-indicator online"></span>
            <span>NEURAL ENGINE: <strong>ONLINE</strong></span>
          </span>
          <button class="btn btn-secondary btn-sm" onclick="loadAIFaceData(true)">
            <i class="fas fa-sync-alt"></i> Segarkan Data AI
          </button>
        </div>
      </div>

      <!-- Segmented AI Telemetry Strip -->
      <div class="telemetry-strip">
        <div class="telemetry-cell">
          <div class="telemetry-cell-head">
            <span class="telemetry-label">Wajah Terdaftar</span>
            <i class="fas fa-user-check text-muted"></i>
          </div>
          <div class="telemetry-value" id="ai-stat-faces">0</div>
          <span class="telemetry-sub">Profil VIP &amp; Karyawan aktif</span>
        </div>

        <div class="telemetry-cell">
          <div class="telemetry-cell-head">
            <span class="telemetry-label">Deteksi Hari Ini</span>
            <i class="fas fa-crosshairs text-muted"></i>
          </div>
          <div class="telemetry-value" id="ai-stat-detections">0</div>
          <span class="telemetry-sub">Dual Consensus Biometric Gate</span>
        </div>

        <div class="telemetry-cell">
          <div class="telemetry-cell-head">
            <span class="telemetry-label">Alert Blacklist</span>
            <i class="fas fa-shield-alt text-danger"></i>
          </div>
          <div class="telemetry-value text-danger" id="ai-stat-blacklist">0</div>
          <span class="telemetry-sub">Notifikasi daftar waspada</span>
        </div>

        <div class="telemetry-cell">
          <div class="telemetry-cell-head">
            <span class="telemetry-label">Kamera Terhubung</span>
            <span class="status-indicator online"></span>
          </div>
          <div class="telemetry-value" id="ai-stat-cameras">0</div>
          <span class="telemetry-sub">Channel multi-stream siap scan</span>
        </div>
      </div>

      <!-- Main Live AI Vision Workspace -->
      <div class="ai-workspace">
        <!-- Left: Live AI Scanner Stream -->
        <div class="ai-video-card">
          <div class="ai-video-header">
            <div class="ai-vh-left">
              <div class="ai-live-badge">
                <span class="live-dot"></span>
                <span>AI LIVE</span>
              </div>
              <div class="ai-cam-dropdown-wrapper">
                <i class="fas fa-video text-muted" style="font-size: 0.72rem;"></i>
                <select id="ai-camera-selector" class="ai-cam-select" onchange="changeAICamera(this.value)">
                  <option value="webcam">Live Webcam Laptop</option>
                </select>
                <i class="fas fa-chevron-down ai-dropdown-arrow"></i>
              </div>
              <button type="button" id="btn-ai-mobile-tools" class="ai-btn-pill ai-mobile-tools-toggle" onclick="toggleAIMobileTools()" aria-expanded="false" aria-controls="ai-vh-right-tools">
                <i class="fas fa-sliders-h" aria-hidden="true"></i> <span>Kontrol AI</span> <i class="fas fa-chevron-down" id="ai-mobile-tools-chevron" aria-hidden="true" style="font-size: 0.62rem; transition: transform 0.2s ease;"></i>
              </button>
              <span id="ai-feed-resolution" class="ai-tag-chip">
                <i class="fas fa-signal text-success mr-1"></i> RTSP Live
              </span>
            </div>

            <div class="ai-vh-right" id="ai-vh-right-tools">
              <button id="btn-toggle-counting-line" class="ai-btn-pill" onclick="openCountingLineModal()" title="Garis Penghitung Orang (Tripwire Counter)">
                <i class="fas fa-ruler-combined"></i> Garis Hitung
              </button>
              <button id="btn-toggle-rangefinder" class="ai-btn-pill" onclick="toggleCameraRangefinder()" title="Meteran Jarak & Daya Jangkau Kamera (DORI)" aria-pressed="false">
                <i class="fas fa-ruler-horizontal"></i> Meteran
              </button>
              <button class="ai-btn-pill" onclick="quickTagCurrentPerson()" title="Beri Nama / Tandai Orang (Karyawan vs Pengunjung)">
                <i class="fas fa-user-tag"></i> Beri Nama
              </button>
              <button class="ai-btn-pill danger-subtle" onclick="resetAllCameraTags()" title="Reset / Hapus Semua Tag Nama Kamera Ini">
                <i class="fas fa-eraser"></i> Reset Tag
              </button>
              <button id="btn-toggle-autoscan" class="ai-btn-pill active" onclick="toggleAIAutoScan()" title="Auto Scan Wajah Otomatis">
                <i class="fas fa-bolt"></i> Auto-Scan: AKTIF
              </button>
              <button id="btn-toggle-autovisitor" class="ai-btn-pill active" onclick="toggleAutoVisitorMode()" title="Auto-ID Pengunjung Tak Dikenal (VIS-001...) &amp; Hitung Frekuensi Kedatangan" aria-pressed="true">
                <i class="fas fa-fingerprint"></i> <span id="autovisitor-btn-label">Auto-ID Tamu: ON</span>
              </button>
              <button id="btn-toggle-server-patrol" class="ai-btn-pill active" onclick="toggleServerPatrol()" title="Patrol AI 24/7 di server: otomatis memantau semua kamera di belakang layar walau hanya buka 1 channel / browser ditutup" aria-pressed="true">
                <i class="fas fa-satellite-dish"></i> <span id="server-patrol-btn-label">Patrol 24/7: AKTIF</span>
              </button>
              <button id="btn-toggle-facebox" class="ai-btn-pill active" onclick="toggleFaceBoxOnlyMode()" title="Tampilkan kotak fokus di wajah saja (ON) atau seluruh badan (OFF). Pencocokan AI &amp; Garis Hitung tetap akurat." aria-pressed="true">
                <i class="fas fa-expand" id="facebox-only-icon"></i> <span id="facebox-only-label">Fokus Wajah: ON</span>
              </button>
              <button id="btn-toggle-sharpen" class="ai-btn-pill" onclick="toggleVideoSharpen()" title="Tingkatkan kontras &amp; warna tampilan video (OFF = tampilan asli kamera paling jernih)" aria-pressed="false">
                <i class="fas fa-eye" id="video-sharpen-icon"></i> <span id="video-sharpen-label">Pertajam: OFF</span>
              </button>
              <button id="btn-toggle-clothing-color" class="ai-btn-pill" onclick="toggleClothingColorDetection()" title="Aktifkan / Matikan Deteksi Warna Baju" aria-pressed="false">
                <i class="fas fa-tshirt" id="clothing-color-icon"></i> <span id="clothing-color-label">Warna Baju: OFF</span>
              </button>
              <button id="btn-toggle-cctv-audio" class="ai-btn-pill" onclick="toggleCCTVAudio()" title="Dengarkan Suara Mikrofon Live CCTV">
                <i class="fas fa-volume-mute" id="cctv-audio-icon"></i> <span id="cctv-audio-label">Audio CCTV: OFF</span>
              </button>
              <input id="cctv-audio-volume" type="range" min="0" max="100" value="85" oninput="setCCTVAudioVolume(this.value)" title="Volume Audio CCTV" style="width: 68px; cursor: pointer; display: none; vertical-align: middle;">
              <button id="btn-toggle-sound" class="ai-btn-pill active" onclick="toggleAISoundAlertManual()" title="Bunyi Beep Notifikasi Deteksi">
                <i class="fas fa-bell" id="ai-sound-icon"></i> Beep
              </button>
              <button class="ai-btn-pill" onclick="scanCurrentFrameManual()" title="Pindai Frame Ini Sekarang">
                <i class="fas fa-crosshairs"></i> Scan Frame
              </button>
              <button class="ai-btn-pill" onclick="toggleAIFullscreen()" title="Tampilan Layar Penuh" aria-label="Layar Penuh">
                <i class="fas fa-expand" aria-hidden="true"></i> <span class="ai-fs-btn-text">Layar Penuh</span>
              </button>
            </div>
          </div>

          <!-- NVR Channel Selector Strip -->
          <div class="ai-nvr-strip-wrapper" style="justify-content: space-between; flex-wrap: wrap; gap: 0.5rem;">
            <div class="ai-nvr-channel-row" style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
              <span class="ai-strip-label">
                <i class="fas fa-th-large"></i> CHANNEL
              </span>
              <button type="button" id="btn-toggle-multicam-wall" class="ai-nvr-btn" onclick="toggleMultiCamWall()" title="Pantau &amp; scan AI semua kamera sekaligus dalam Grid Multi-Cam">
                <i class="fas fa-th" style="font-size: 0.68rem;"></i> Semua Kamera (AI Wall)
              </button>
              <div id="ai-wall-layout-controls" style="display: none; align-items: center; gap: 0.25rem; flex-wrap: wrap;">
                <button type="button" id="btn-wall-cols-2" class="ai-btn-pill" onclick="setMultiCamWallCols(2)" title="Tampilan Grid 2x2">2&times;2</button>
                <button type="button" id="btn-wall-cols-3" class="ai-btn-pill active" onclick="setMultiCamWallCols(3)" title="Tampilan Grid 3x2 (6 Kamera)">3&times;2</button>
                <span id="ai-wall-room-pills" style="display: inline-flex; align-items: center; gap: 0.25rem; flex-wrap: wrap; margin-left: 0.2rem;"></span>
              </div>
              <div class="ai-channel-strip" id="ai-channel-quick-pills">
                <!-- Populated dynamically -->
              </div>
            </div>
            <div id="ai-quality-control" style="display: flex; align-items: center; gap: 0.3rem; flex-wrap: wrap;">
              <span class="ai-strip-label" style="margin-right: 0.15rem;">
                <i class="fas fa-sliders-h"></i> RESOLUSI
              </span>
              <button type="button" class="ai-btn-pill ai-quality-pill" data-quality="sd" onclick="setAIStreamQuality('sd')" title="SD 480p — Hemat Bandwidth / Paling Ringan di 4G">SD 480p</button>
              <button type="button" class="ai-btn-pill ai-quality-pill" data-quality="hd" onclick="setAIStreamQuality('hd')" title="HD 720p — Seimbang Tajam & Lancar">HD 720p</button>
              <button type="button" class="ai-btn-pill ai-quality-pill active" data-quality="fhd" onclick="setAIStreamQuality('fhd')" title="FHD 1080p — Paling Tajam untuk AI Face Recognition">FHD 1080p</button>
            </div>
          </div>

          <!-- Tripwire People Counting Bar -->
          <div id="ai-tripwire-hud" class="ai-tripwire-bar" style="display: none;">
            <div class="tripwire-bar-left">
              <span class="tripwire-pulse-dot" id="tripwire-dot"></span>
              <span id="tripwire-hud-title" class="tripwire-bar-title">GARIS HITUNG: DUA ARAH</span>
            </div>
            <div class="tripwire-bar-stats" id="tripwire-hud-stats">
              <div class="tripwire-stat-pill in" id="tripwire-stat-in">
                <span class="stat-dot"></span>
                <span class="tripwire-pill-label">MASUK</span>
                <span class="tripwire-pill-val" id="tripwire-val-in">0</span>
              </div>
              <div class="tripwire-stat-pill out" id="tripwire-stat-out">
                <span class="stat-dot"></span>
                <span class="tripwire-pill-label">KELUAR</span>
                <span class="tripwire-pill-val" id="tripwire-val-out">0</span>
              </div>
              <div class="tripwire-stat-pill total" id="tripwire-stat-total">
                <span class="stat-dot"></span>
                <span class="tripwire-pill-label">TOTAL</span>
                <span class="tripwire-pill-val" id="tripwire-val-total">0</span>
              </div>
            </div>
            <div class="tripwire-bar-actions">
              <button type="button" class="tripwire-bar-btn" onclick="openCountingLineModal()" title="Pengaturan Garis">
                <i class="fas fa-cog"></i> Atur
              </button>
              <button type="button" class="tripwire-bar-btn" onclick="resetCountingLineStats()" title="Reset Hitungan ke 0">
                <i class="fas fa-undo"></i> Reset
              </button>
            </div>
          </div>

          <!-- Camera Optical Rangefinder / Tape Measure Bar -->
          <div id="ai-rangefinder-hud" class="ai-rangefinder-bar" style="display: none;">
            <div class="rf-bar-left">
              <span class="rf-accent-dot"></span>
              <span class="tripwire-bar-title">METERAN JARAK</span>
              <span id="rf-calib-badge" style="display: none; font-family: var(--font-mono); font-size: 0.62rem; color: #30D158; background: rgba(48,209,88,0.12); border: 1px solid rgba(48,209,88,0.35); border-radius: 3px; padding: 1px 5px;">TERKALIBRASI</span>
            </div>
            <div class="rf-bar-stats">
              <div class="rf-stat-pill">
                <span class="rf-lbl">P1–P2</span>
                <span class="rf-val" id="rf-val-span">0.00 m</span>
              </div>
              <div class="rf-stat-pill cam">
                <span class="rf-lbl">DARI KAMERA</span>
                <span class="rf-val" id="rf-val-cam">P1: 0.0m · P2: 0.0m</span>
              </div>
              <div class="rf-stat-pill dori">
                <span class="rf-lbl">JANGKAU AI WAJAH</span>
                <span class="rf-val" id="rf-val-dori">Maks 0.0 m</span>
              </div>
            </div>
            <div class="rf-controls">
              <label class="rf-field" title="Tinggi pemasangan kamera dari lantai (meter)">
                Tinggi
                <input id="rf-input-height" type="number" min="1.2" max="15" step="0.1" value="2.8" onchange="updateRangefinderParams()">
                <span>m</span>
              </label>
              <label class="rf-field" title="Sudut pandang lensa kamera (Horizontal FOV)">
                Lensa
                <select id="rf-select-fov" onchange="updateRangefinderParams()">
                  <option value="98">2.8mm (98°)</option>
                  <option value="82" selected>3.6mm (82°)</option>
                  <option value="76">4mm (76°)</option>
                  <option value="50">6mm (50°)</option>
                  <option value="38">8mm (38°)</option>
                </select>
              </label>
              <label class="rf-field" title="Kemiringan kamera menunduk ke bawah (derajat)">
                Tilt
                <input id="rf-input-tilt" type="number" min="5" max="75" step="1" value="28" onchange="updateRangefinderParams()">
                <span>°</span>
              </label>
              <button type="button" id="rf-btn-grid" class="tripwire-bar-btn rf-active" onclick="toggleRangefinderGrid()" title="Tampilkan / Sembunyikan Garis Kontur Jarak Lantai (2m, 4m, 6m...)">
                <i class="fas fa-border-all"></i> Grid
              </button>
              <button type="button" class="tripwire-bar-btn" onclick="calibrateRangefinderPrompt()" title="Tarik pin 1 & 2 ke objek yang diketahui panjang aslinya (misal 2 ubin = 1.2m), lalu klik Kalibrasi">
                <i class="fas fa-sliders-h"></i> Kalibrasi
              </button>
              <button type="button" class="tripwire-bar-btn" onclick="resetCameraRangefinder()" title="Reset Posisi Pin & Kalibrasi">
                <i class="fas fa-undo"></i>
              </button>
              <button type="button" class="tripwire-bar-btn" onclick="toggleCameraRangefinder(false)" title="Tutup Meteran">
                <i class="fas fa-times"></i>
              </button>
            </div>
          </div>

          <!-- Video & Canvas Screen -->
          <div class="ai-screen-container" id="ai-screen-box">
            <div class="ai-screen-hud-tl" id="ai-screen-hud-cam-title">
              <i class="fas fa-video text-muted"></i>
              <span id="ai-hud-cam-name">[CH 1] LIVE FEED</span>
            </div>
            <div class="ai-screen-hud-tr">
              <span class="status-indicator online"></span>
              <span id="ai-hud-model-mode">COCO-SSD HUMAN &bull; 30 FPS</span>
            </div>

            <video id="ai-video-player" playsinline muted autoplay crossorigin="anonymous"></video>
            <canvas id="ai-canvas-overlay"></canvas>

            <!-- Floating Live Audio & Fullscreen Control -->
            <div id="ai-screen-audio-overlay" class="ai-screen-audio-bar">
              <button type="button" id="btn-fs-cctv-audio" class="ai-screen-audio-btn" onclick="toggleCCTVAudio()" title="Aktifkan / Matikan Suara Mic Live CCTV">
                <i class="fas fa-volume-mute" id="fs-audio-icon"></i>
                <span id="fs-audio-label">Suara CCTV: OFF</span>
              </button>
              <input id="fs-audio-volume" type="range" min="0" max="100" value="85" oninput="setCCTVAudioVolume(this.value)" title="Volume Audio CCTV" style="width: 66px; cursor: pointer; display: none;">
              <button type="button" class="ai-screen-fs-btn" onclick="toggleAIFullscreen()" title="Masuk / Keluar Layar Penuh" aria-label="Layar Penuh">
                <i class="fas fa-expand"></i>
              </button>
            </div>
            
            <div id="ai-video-loader" class="player-loader" style="display: none;">
              <div class="spinner"></div>
              <div id="ai-loader-text">Menghubungkan Stream...</div>
            </div>

            <!-- Recognition Banner Popup Overlay -->
            <div id="ai-hud-banner" style="display: none; position: absolute; bottom: 14px; left: 12px; background: rgba(18, 21, 26, 0.94); border: 1px solid var(--border-strong); border-left: 3px solid var(--accent); border-radius: 4px; padding: 0.55rem 0.85rem; align-items: center; gap: 0.65rem; z-index: 10;">
              <div id="ai-hud-icon" style="width: 34px; height: 34px; border-radius: 4px; background: var(--accent-soft); display: flex; align-items: center; justify-content: center; color: var(--accent); font-size: 0.95rem;">
                <i class="fas fa-user-check"></i>
              </div>
              <div>
                <div style="display: flex; align-items: center; gap: 0.4rem;">
                  <strong id="ai-hud-name" style="color: var(--text-main); font-size: 0.85rem;">-</strong>
                  <span id="ai-hud-badge" class="badge-cat badge-vip">VIP</span>
                </div>
                <small id="ai-hud-sub" style="color: var(--text-secondary); font-size: 0.72rem;">Biometric Verified</small>
              </div>
            </div>
          </div>

          <!-- Multi-Cam AI Wall Viewport (All Registered Cameras Live + Server AI Overlay) -->
          <div id="ai-multicam-wall" class="ai-multicam-wall cols-3" style="display: none;">
            <!-- Populated dynamically when Semua Kamera (AI Wall) is active -->
          </div>

          <!-- Live Detected Personnel Strip -->
          <div id="ai-live-detected-strip" class="ai-live-detected-strip">
            <div style="display: flex; align-items: center; gap: 0.45rem; font-size: 0.72rem; color: var(--text-secondary); font-weight: 600; font-family: var(--font-mono);">
              <span class="status-indicator online"></span>
              <span>OBJEK DI LAYAR:</span>
              <span id="ai-active-count-badge" class="count-pill">0 Orang</span>
            </div>
            <div id="ai-active-chips-container" style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
              <span style="color: var(--text-muted); font-size: 0.74rem;">Klik kotak orang pada video untuk menandai identitas (Karyawan / Pengunjung)</span>
            </div>
          </div>

          <!-- Video Footer Telemetry -->
          <div class="ai-video-footer">
            <div class="ai-footer-info">
              <span id="ai-footer-cam-name" style="color: var(--text-main); font-weight: 600;">
                <i class="fas fa-shield-alt text-muted mr-1"></i> Channel Aktif
              </span>
              <span class="ai-footer-dot">&bull;</span>
              <span id="ai-footer-latency" class="font-mono tabular" style="color: var(--text-secondary);">Latency ~180ms</span>
            </div>
            <div class="ai-footer-engine" id="ai-engine-indicator">
              <span class="status-indicator online"></span>
              Dual Engine: FaceNet 128D + ArcFace 512D
            </div>
          </div>
        </div>

        <!-- Right: Live Event Log Stream -->
        <div class="ai-activity-card">
          <div class="ai-panel-header" style="flex-wrap: wrap; gap: 0.45rem;">
            <div class="ai-panel-title">
              <span class="status-indicator online"></span>
              <span>Log Deteksi Real-Time</span>
            </div>
            <div style="display: flex; align-items: center; gap: 0.35rem; flex-wrap: wrap;">
              <select id="ai-log-date-filter" onchange="onAILogDateFilterChange(this.value)" title="Filter tanggal log deteksi" style="background: var(--bg-inset); color: var(--text-main); border: 1px solid var(--border-strong); border-radius: var(--radius-xs); font-size: 0.72rem; padding: 0.22rem 0.42rem; cursor: pointer; outline: none;">
                <option value="live" selected>Terbaru (Live)</option>
                <option value="today">Hari Ini</option>
                <option value="yesterday">Kemarin</option>
                <option value="last_7_days">7 Hari</option>
              </select>
              <button type="button" class="btn btn-outline btn-sm" onclick="openAnalyticsFromLog()" title="Buka riwayat lengkap & grafik di Data & Analitik Kunjungan" style="padding: 0.22rem 0.48rem; font-size: 0.72rem;">
                Analitik <i class="fas fa-arrow-up-right-from-square" style="font-size: 0.62rem; margin-left: 2px;"></i>
              </button>
              <button type="button" class="btn btn-outline btn-sm" onclick="clearAILogs()" title="Bersihkan tampilan feed sementara (data analitik tetap aman)" style="padding: 0.22rem 0.48rem; font-size: 0.72rem;">
                Bersihkan
              </button>
            </div>
          </div>

          <div class="ai-activity-list" id="ai-activity-log-container">
            <div style="text-align: center; padding: 2.5rem 1rem; color: var(--text-muted); font-size: 0.8rem;">
              <i class="fas fa-satellite-dish mb-2" style="font-size: 1.3rem;"></i>
              <div>Menunggu deteksi wajah di kamera...</div>
            </div>
          </div>
        </div>
      </div>

      <!-- Section: Channel Matrix Selector -->
      <div class="enterprise-section-card ai-cctv-grid-section">
        <div class="section-card-header">
          <div>
            <div class="section-card-title">
              <span>Pilih Channel CCTV untuk AI Face Recognition</span>
              <span class="count-pill" id="ai-cctv-count-badge">0 Kamera</span>
            </div>
            <div class="section-card-sub">Pilih feed kamera di bawah untuk memindai dan mengidentifikasi wajah VIP / Karyawan secara real-time.</div>
          </div>

          <div style="display: flex; align-items: center; gap: 0.5rem;">
            <button type="button" class="btn btn-secondary btn-sm" onclick="startAIWebcamLive()">
              <i class="fas fa-camera"></i> Mode Webcam Laptop
            </button>
            <button type="button" class="btn btn-outline btn-sm" onclick="loadAIFaceData(true)">
              <i class="fas fa-sync-alt"></i> Segarkan Channel
            </button>
          </div>
        </div>

        <div id="ai-cctv-channels-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 0.8rem;">
          <!-- Injected via JavaScript -->
        </div>
      </div>

      <!-- Bottom: Biometric Face Registry -->
      <div class="ai-faces-box">
        <div class="section-card-header">
          <div>
            <div class="section-card-title">
              <span>Database Wajah Terdaftar</span>
              <span class="count-pill"><span id="ai-faces-count-badge">0</span> Profil</span>
            </div>
            <div class="section-card-sub">Indeks biometrik ganda FaceNet 128D &amp; ArcFace 512D (FAISS lokal).</div>
          </div>

          <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
            <button class="btn btn-primary btn-sm" onclick="openEnrollFaceModal()">
              <i class="fas fa-user-plus"></i> Daftarkan Wajah Baru
            </button>
            <button class="btn btn-secondary btn-sm" onclick="loadAIFaceData(true)">
              <i class="fas fa-sync-alt"></i> Sinkron Database
            </button>
            <button class="btn btn-danger-outline btn-sm" onclick="resetAllFacesPrompt()">
              <i class="fas fa-trash-alt"></i> Reset Semua
            </button>
          </div>
        </div>

        <div style="display: flex; gap: 0.6rem;">
          <input type="text" id="ai-search-face-input" class="form-control" placeholder="Cari nama, jabatan, atau kategori wajah terdaftar..." oninput="filterAIFaces(this.value)" style="max-width: 380px;">
        </div>

        <div class="ai-faces-grid" id="ai-faces-grid-container">
          <!-- Injected via JavaScript -->
        </div>
      </div>
    </div> <!-- /#view-ai-pane -->

    <!-- ==================== PANE 3: DATA & ANALITIK KUNJUNGAN ==================== -->
    <div id="view-analytics-pane" style="display: none;">
      <div class="analytics-container">
        <div class="page-command-bar" style="margin-bottom: 0;">
          <div class="page-command-title">
            <h2>Analitik Kunjungan &amp; Investigasi Pelintas</h2>
            <p>Pelacakan kunjungan harian (Karyawan &amp; Stranger), distribusi jam sibuk, dan rekam jejak bukti presisi detik.</p>
          </div>
          <div class="page-command-actions">
            <button class="btn btn-outline btn-sm" onclick="loadVisitorAnalytics()" title="Segarkan Data Terkini">
              <i class="fas fa-sync-alt"></i> Segarkan Data
            </button>
            <button class="btn btn-primary btn-sm" onclick="window.print()" title="Cetak Laporan Investigasi">
              <i class="fas fa-print"></i> Cetak Laporan
            </button>
          </div>
        </div>

        <!-- Retail Auto-ID Repeat-Visitor Control Bar -->
        <div class="enterprise-section-card analytics-autovisitor-bar" style="margin-bottom: 0; padding: 0.7rem 0.95rem; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 0.75rem; border-left: 3px solid #14B8A6;">
          <div style="display: flex; align-items: center; gap: 0.65rem; flex-wrap: wrap;">
            <span style="width: 30px; height: 30px; border-radius: 6px; background: rgba(20, 184, 166, 0.14); color: #14B8A6; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;">
              <i class="fas fa-fingerprint"></i>
            </span>
            <div>
              <div style="font-size: 0.84rem; font-weight: 600; color: var(--text-main);">
                Auto-ID Pengunjung Tak Dikenal <span class="font-mono" style="font-size: 0.72rem; color: #14B8A6; margin-left: 0.3rem;">VIS-001 · Repeat Tracker</span>
              </div>
              <div style="font-size: 0.73rem; color: var(--text-muted);">
                Otomatis membuat ID unik &amp; menghitung frekuensi kedatangan pelanggan tak dikenal saat keluar &amp; datang kembali.
              </div>
            </div>
          </div>
          <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
            <button type="button" id="analytics-autovisitor-toggle" class="ai-btn-pill active" onclick="toggleAutoVisitorMode()" style="min-block-size: 30px;">
              <i class="fas fa-power-off"></i> <span id="analytics-autovisitor-label">Auto-ID: AKTIF</span>
            </button>
            <label style="display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.74rem; color: var(--text-secondary); margin: 0;">
              <span>Jeda Datang Lagi:</span>
              <select id="analytics-autovisitor-cooldown" class="form-control" onchange="updateAutoVisitorCooldown(this.value)" style="width: auto; min-width: 175px; height: 30px; padding: 0.15rem 0.5rem; font-size: 0.75rem;">
                <option value="3">3 Detik (Super Cepat)</option>
                <option value="5" selected>5 Detik (Perdetik / Demo)</option>
                <option value="15">15 Detik</option>
                <option value="30">30 Detik</option>
                <option value="300">5 Menit</option>
                <option value="900">15 Menit (Retail Cepat)</option>
                <option value="1800">30 Menit (Retail Alfamart)</option>
                <option value="86400">1x / Hari (Unik Harian)</option>
              </select>
            </label>
            <button type="button" class="btn btn-outline btn-sm" onclick="mergeDuplicateVisitorsNow(this)" title="Deteksi &amp; gabungkan otomatis profil VIS-... yang sangat mirip" style="color: #38BDF8; border-color: rgba(56,189,248,0.4);">
              <i class="fas fa-object-group"></i> Gabung Duplikat VIS
            </button>
            <button type="button" id="btn-toggle-manual-merge" class="btn btn-outline btn-sm" onclick="toggleManualMergeMode()" title="Centang beberapa kartu VIS-... secara manual lalu gabungkan ke 1 Karyawan / 1 ID VIS sekaligus" style="color: #5EEAD4; border-color: rgba(20,184,166,0.48);">
              <i class="fas fa-check-double"></i> Pilih &amp; Gabung Manual
            </button>
            <button type="button" class="btn btn-outline btn-sm" onclick="resetAutoVisitorsPrompt()" title="Hapus seluruh ID otomatis VIS-... (Karyawan terdaftar tetap aman)" style="color: #F87171; border-color: rgba(248,113,113,0.35);">
              <i class="fas fa-trash-alt"></i> Reset ID VIS
            </button>
          </div>
        </div>

        <!-- Room / Zone Filter & Anti-Double-Count Bar -->
        <div id="analytics-room-filter-bar" class="room-filter-bar" style="margin-bottom: 0; display: none;"></div>

        <!-- Segmented Analytics KPI Strip -->
        <div class="telemetry-strip" style="margin-bottom: 0;">
          <div class="telemetry-cell">
            <div class="telemetry-cell-head">
              <span class="telemetry-label">Total Kunjungan Hari Ini</span>
              <i class="fas fa-users text-muted"></i>
            </div>
            <div class="telemetry-value" id="analytics-stat-total">0</div>
            <span class="telemetry-sub" id="analytics-sub-unique">0 orang terdeteksi</span>
          </div>

          <div class="telemetry-cell">
            <div class="telemetry-cell-head">
              <span class="telemetry-label">Karyawan / Personil</span>
              <i class="fas fa-id-badge text-info"></i>
            </div>
            <div class="telemetry-value" id="analytics-stat-karyawan">0</div>
            <span class="telemetry-sub">Terverifikasi biometrik</span>
          </div>

          <div class="telemetry-cell">
            <div class="telemetry-cell-head">
              <span class="telemetry-label">Stranger / Tamu Auto-ID</span>
              <i class="fas fa-user-clock text-warning"></i>
            </div>
            <div class="telemetry-value" id="analytics-stat-stranger">0</div>
            <span class="telemetry-sub" id="analytics-sub-stranger">Wajah belum terdaftar</span>
          </div>

          <div class="telemetry-cell">
            <div class="telemetry-cell-head">
              <span class="telemetry-label">Waspada / Alert</span>
              <i class="fas fa-shield-alt text-danger"></i>
            </div>
            <div class="telemetry-value text-danger" id="analytics-stat-blacklist">0</div>
            <span class="telemetry-sub">Notifikasi keamanan</span>
          </div>
        </div>

        <!-- Peak Hours Traffic Distribution Chart -->
        <div class="traffic-chart-card">
          <div class="traffic-chart-header">
            <div>
              <div class="section-card-title">Tren Jam Ramai Kunjungan Hari Ini</div>
              <div class="section-card-sub">Distribusi frekuensi pelintas per jam (00:00 &ndash; 23:00 WIB).</div>
            </div>
            <div id="analytics-peak-hour-badge" class="count-pill" style="color: #F2B53A; border-color: rgba(224, 150, 0, 0.4);">
              <i class="fas fa-clock mr-1"></i> Menghitung jam ramai...
            </div>
          </div>
          
          <div class="traffic-chart-bars" id="analytics-traffic-bars-container">
            <!-- Injected via JavaScript (24 Hour Bars) -->
          </div>
        </div>

        <!-- Search & Incident Investigation Filter Toolbar -->
        <div class="investigation-toolbar">
          <div class="toolbar-title-row">
            <div>
              <div class="section-card-title">Pusat Investigasi &amp; Pencarian Rekam Jejak</div>
              <div class="section-card-sub">Filter berdasarkan nama, ID Stranger, rentang tanggal, kategori, atau channel kamera.</div>
            </div>
            <button class="btn btn-outline btn-sm" onclick="resetVisitorFilters()">
              <i class="fas fa-undo"></i> Reset Filter
            </button>
          </div>

          <div class="toolbar-inputs-grid">
            <div>
              <input type="text" id="investigation-keyword-input" class="form-control" placeholder="Cari Nama, ID Pengunjung (VIS-001 / STR-...), atau Catatan..." onkeydown="if(event.key==='Enter') executeVisitorSearch()">
            </div>
            <div>
              <select id="investigation-category-select" class="form-control" onchange="executeVisitorSearch()">
                <option value="all">Semua Kategori</option>
                <option value="repeat">Pelanggan Berulang (≥ 2x Datang)</option>
                <option value="stranger">Tamu / Auto-ID (VIS-xxx)</option>
                <option value="employee">Karyawan / Staff</option>
                <option value="vip">VIP / Direksi</option>
                <option value="blacklist">Blacklist / Waspada</option>
              </select>
            </div>
            <div>
              <select id="investigation-date-select" class="form-control" onchange="executeVisitorSearch()">
                <option value="all">Semua Riwayat Waktu</option>
                <option value="today" selected>Hari Ini</option>
                <option value="yesterday">Kemarin</option>
                <option value="last_7_days">7 Hari Terakhir</option>
                <option value="last_30_days">30 Hari Terakhir</option>
              </select>
            </div>
            <div>
              <select id="investigation-room-select" class="form-control" onchange="onAnalyticsRoomSelectChange(this.value)">
                <option value="">Semua Ruangan</option>
              </select>
            </div>
            <div>
              <select id="investigation-camera-select" class="form-control" onchange="executeVisitorSearch()">
                <option value="0">Semua Kamera CCTV</option>
              </select>
            </div>
            <div>
              <button class="btn btn-primary" onclick="executeVisitorSearch()" style="width: 100%;">
                <i class="fas fa-search"></i> Cari Data
              </button>
            </div>
          </div>
        </div>

        <!-- Section: Daftar Orang & Frekuensi Kunjungan -->
        <div>
          <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem; flex-wrap: wrap; gap: 0.5rem;">
            <div class="section-card-title">
              <span>Daftar Pelintas &amp; Frekuensi Kunjungan</span>
              <span id="visitor-result-count" class="count-pill">0 Orang</span>
            </div>
            <span style="font-size: 0.74rem; color: var(--text-muted);">Diurutkan berdasarkan frekuensi kunjungan tertinggi</span>
          </div>

          <div id="manual-merge-action-bar" class="manual-merge-bar">
            <div style="display: flex; align-items: center; gap: 0.6rem; flex-wrap: wrap;">
              <span class="count-pill" id="manual-merge-count-badge" style="color: #5EEAD4; border-color: rgba(20,184,166,0.5);">0 VIS dipilih</span>
              <span id="manual-merge-selected-list" style="font-size: 0.74rem; color: var(--text-secondary);">Klik kartu <strong>VIS-...</strong> di bawah untuk mencentang (bisa pilih banyak sekaligus).</span>
            </div>
            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
              <span style="font-size: 0.73rem; color: var(--text-muted); font-weight: 600;">Gabung ke:</span>
              <select id="manual-merge-target-select" class="form-control" onchange="updateManualMergeBar()" style="width: auto; min-width: 220px; height: 32px; padding: 0.15rem 0.55rem; font-size: 0.76rem;">
                <option value="__vis__">Gabung jadi 1 kartu VIS saja</option>
              </select>
              <input type="text" id="manual-merge-custom-name" class="form-control" placeholder="Ketik nama orang baru..." oninput="updateManualMergeBar()" style="display: none; width: 175px; height: 32px; padding: 0.15rem 0.55rem; font-size: 0.76rem;">
              <label id="manual-merge-train-wrap" style="display: none; align-items: center; gap: 0.35rem; font-size: 0.73rem; color: #5EEAD4; cursor: pointer; margin: 0; white-space: nowrap;" title="Salin foto tajam dari kartu VIS yang dicentang ke database AI (sangat membantu jika orang melepas kacamata / beda sudut)">
                <input type="checkbox" id="manual-merge-train-ai" checked style="accent-color: #14B8A6;">
                <span>Latih foto ke AI</span>
              </label>
              <button type="button" id="btn-execute-manual-merge" class="btn btn-primary btn-sm" onclick="executeManualMergeVisitors(this)" disabled>
                <i class="fas fa-compress-arrows-alt"></i> Gabungkan
              </button>
              <button type="button" class="btn btn-secondary btn-sm" onclick="toggleManualMergeMode(false)">
                Batal
              </button>
            </div>
          </div>

          <div class="visitor-cards-grid" id="analytics-visitors-grid">
            <!-- Injected via JavaScript -->
          </div>
        </div>

        <!-- Section: Linimasa Bukti Kejadian Terkini -->
        <div class="enterprise-section-card" style="margin-bottom: 0;">
          <div class="section-card-header" style="margin-bottom: 0.65rem;">
            <div>
              <div class="section-card-title">Linimasa Rekam Jejak CCTV Terkini (Evidence Log)</div>
              <div class="section-card-sub">Tersimpan permanen dengan tanggal, jam presisi detik, dan bukti tangkapan layar.</div>
            </div>
          </div>
          <div id="analytics-timeline-feed" style="max-height: 380px; overflow-y: auto;">
            <!-- Injected via JavaScript -->
          </div>
        </div>

      </div>
    </div> <!-- /#view-analytics-pane -->

  </main>
  <?php endif; ?>

  <!-- ==================== MODAL REKAM JEJAK & INVESTIGASI DOSSIER ==================== -->
  <div class="modal-backdrop" id="modalVisitorDossier">
    <div class="modal-dialog" style="max-width: 720px;">
      <div class="modal-header">
        <div class="modal-title">
          <i class="fas fa-fingerprint text-muted"></i> Rekam Jejak Investigasi Pelintas
        </div>
        <button type="button" class="modal-close" onclick="closeModal('modalVisitorDossier')">&times;</button>
      </div>

      <div class="modal-body" style="max-height: 80vh;">
        <div style="display: flex; gap: 1rem; align-items: center; background: var(--bg-inset); padding: 1rem; border-radius: var(--radius-sm); border: 1px solid var(--border-color);">
          <div id="dossier-photo" class="dossier-photo-wrap"></div>
          <div style="flex: 1; min-width: 0;">
            <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
              <h3 id="dossier-name" style="font-size: 1.05rem; font-weight: 700; color: var(--text-main); margin: 0;">-</h3>
              <span id="dossier-badge" class="badge-cat badge-stranger">STRANGER</span>
            </div>
            <div id="dossier-id" class="font-mono" style="font-size: 0.74rem; color: var(--text-secondary); margin: 3px 0;">ID: -</div>
            <div id="dossier-notes" style="font-size: 0.78rem; color: var(--text-muted);">-</div>
          </div>
        </div>

        <div class="dossier-stats-grid" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.65rem;">
          <div style="background: var(--bg-inset); padding: 0.75rem; border-radius: var(--radius-sm); border: 1px solid var(--border-color);">
            <div class="telemetry-label">Total Kunjungan</div>
            <div id="dossier-total-visits" class="font-mono tabular" style="font-size: 1.15rem; font-weight: 600; color: var(--text-main); margin-top: 0.2rem;">0x</div>
          </div>
          <div style="background: var(--bg-inset); padding: 0.75rem; border-radius: var(--radius-sm); border: 1px solid var(--border-color);">
            <div class="telemetry-label">Pertama Terlihat</div>
            <div id="dossier-first-seen" class="font-mono tabular" style="font-size: 0.78rem; font-weight: 600; color: var(--text-main); margin-top: 0.35rem;">-</div>
          </div>
          <div style="background: var(--bg-inset); padding: 0.75rem; border-radius: var(--radius-sm); border: 1px solid var(--border-color);">
            <div class="telemetry-label">Terakhir Terlihat</div>
            <div id="dossier-last-seen" class="font-mono tabular" style="font-size: 0.78rem; font-weight: 600; color: var(--success); margin-top: 0.35rem;">-</div>
          </div>
        </div>

        <div>
          <h4 style="font-size: 0.84rem; font-weight: 600; color: var(--text-main); margin: 0 0 0.55rem 0;">
            Rincian Kunjungan Per Tanggal (Daily Breakdown)
          </h4>
          <div id="dossier-daily-breakdown" style="border: 1px solid var(--border-color); border-radius: var(--radius-sm); overflow: hidden;">
            <!-- Injected via JavaScript -->
          </div>
        </div>

        <div>
          <h4 style="font-size: 0.84rem; font-weight: 600; color: var(--text-main); margin: 0 0 0.55rem 0;">
            Linimasa Bukti Snapshot &amp; Kamera (Investigation Evidence)
          </h4>
          <div id="dossier-timeline-list" style="border: 1px solid var(--border-color); border-radius: var(--radius-sm); padding: 0.45rem 0.85rem; max-height: 260px; overflow-y: auto; background: var(--bg-inset);">
            <!-- Injected via JavaScript -->
          </div>
          <div id="dossier-train-status" style="display: none; margin-top: 0.6rem; padding: 0.5rem 0.75rem; border-radius: var(--radius-sm); font-size: 0.78rem; line-height: 1.4;"></div>
        </div>
      </div>

      <div class="modal-footer" style="justify-content: space-between; gap: 0.5rem; flex-wrap: wrap;">
        <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
          <button type="button" class="btn btn-outline btn-sm" id="btn-dossier-rename" onclick="openRenameFromDossier()">
            <i class="fas fa-edit"></i> Beri Nama / Ubah Status
          </button>
          <button type="button" class="btn btn-primary btn-sm" id="btn-dossier-train" onclick="trainAIFromDossier()" style="display: none;" title="Pilih snapshot paling tajam &amp; terverifikasi dari riwayat untuk mempercepat pengenalan wajah AI">
            <i class="fas fa-brain"></i> Latih AI dari Foto
          </button>
        </div>
        <button type="button" class="btn btn-secondary btn-sm" onclick="closeModal('modalVisitorDossier')">Tutup</button>
      </div>
    </div>
  </div>

  <!-- ==================== MODAL BERI NAMA / UBAH STATUS STRANGER ==================== -->
  <div class="modal-backdrop" id="modalRenameVisitor">
    <div class="modal-dialog">
      <div class="modal-header">
        <div class="modal-title">
          <i class="fas fa-user-tag text-muted"></i> Beri Nama / Tandai Status Pelintas
        </div>
        <button type="button" class="modal-close" onclick="closeModal('modalRenameVisitor')">&times;</button>
      </div>

      <form id="form-rename-visitor" onsubmit="handleSaveVisitorProfile(event)">
        <div class="modal-body">
          <input type="hidden" id="rename-visitor-id" value="">

          <div class="form-group">
            <label for="rename-visitor-code">ID Pelintas</label>
            <input type="text" id="rename-visitor-code" class="form-control font-mono" readonly style="opacity: 0.7;">
          </div>

          <div id="rename-visitor-known-wrap" style="display: none; background: var(--bg-inset); border: 1px solid var(--border-color); border-radius: var(--radius-sm); padding: 0.5rem 0.65rem; margin-bottom: 0.75rem;">
            <div style="font-size: 0.72rem; font-weight: 600; color: var(--text-secondary); margin-bottom: 0.35rem;">
              <i class="fas fa-user-check" style="margin-right: 4px; color: #38BDF8;"></i> Gabungkan ke Wajah Terdaftar (1-klik)
            </div>
            <div id="rename-visitor-known-chips" style="display: flex; flex-wrap: wrap; gap: 0.35rem;"></div>
          </div>

          <div class="form-group">
            <label for="rename-visitor-name">Nama Orang / Keterangan</label>
            <input type="text" id="rename-visitor-name" class="form-control" placeholder="Contoh: PRISKA / Budi - Kurir" required>
          </div>

          <div class="form-group">
            <label for="rename-visitor-category">Kategori / Status Keamanan</label>
            <select id="rename-visitor-category" class="form-control">
              <option value="guest">Tamu Resmi (Guest)</option>
              <option value="employee">Karyawan / Staff (Employee)</option>
              <option value="vip">VIP / Tamu Khusus (VIP)</option>
              <option value="stranger">Stranger (Orang Tak Dikenal)</option>
              <option value="blacklist">Blacklist / Waspada (Keamanan)</option>
            </select>
            <small id="rename-visitor-promote-hint" style="display: none; color: #5EEAD4; font-size: 0.7rem; margin-top: 4px;">
              Saat memberi nama pada ID VIS, riwayat kunjungan digabung ke orang tersebut.
            </small>
            <label id="rename-visitor-train-wrap" style="display: none; align-items: center; gap: 0.4rem; margin-top: 0.55rem; padding: 0.45rem 0.6rem; border-radius: var(--radius-sm); background: rgba(20,184,166,0.08); border: 1px solid rgba(20,184,166,0.3); font-size: 0.74rem; color: #5EEAD4; cursor: pointer;">
              <input type="checkbox" id="rename-visitor-train-ai" checked style="accent-color: #14B8A6;">
              <span>Sekalian latih foto wajah ini ke AI (bantu kenali saat lepas kacamata / sudut lain)</span>
            </label>
          </div>

          <div class="form-group">
            <label for="rename-visitor-notes">Catatan Investigasi</label>
            <textarea id="rename-visitor-notes" class="form-control" rows="3" placeholder="Contoh: Datang di area lobi jam 14:00, terverifikasi petugas keamanan."></textarea>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-secondary btn-sm" onclick="closeModal('modalRenameVisitor')">Batal</button>
          <button type="submit" class="btn btn-primary btn-sm">
            <i class="fas fa-save"></i> Simpan Perubahan
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- ==================== MODAL TAMBAH / EDIT KAMERA CCTV ==================== -->
  <div class="modal-backdrop" id="modalCameraForm">
    <div class="modal-dialog">
      <div class="modal-header">
        <div class="modal-title" id="camFormModalTitle">
          <i class="fas fa-plus text-muted"></i> Tambah Kamera CCTV Baru
        </div>
        <button type="button" class="modal-close" onclick="closeModal('modalCameraForm')">&times;</button>
      </div>

      <form id="form-camera" onsubmit="handleSaveCamera(event)">
        <div class="modal-body">
          <input type="hidden" id="cust-cam-id" value="0">

          <div class="form-group">
            <label for="cust-cam-title">Nama Kamera / Lokasi</label>
            <input type="text" id="cust-cam-title" class="form-control" placeholder="Contoh: Kamera Depan Gudang / Parkiran" required>
          </div>

          <div class="form-group">
            <label for="cust-cam-room">Ruangan / Grup Kamera <span style="color: #5EEAD4; font-weight: 500; font-size: 0.72rem;">(Opsional · Anti Hitung Dobel)</span></label>
            <input type="text" id="cust-cam-room" list="camera-rooms-datalist" class="form-control" placeholder="Contoh: L12 LT3, Ruang L8, Lobby (samakan untuk kamera 1 ruangan)">
            <datalist id="camera-rooms-datalist"></datalist>
            <span class="form-helper">Isi nama ruangan yang <strong>sama</strong> untuk kamera di satu ruangan (mis. CH 2 &amp; CH 3 &rarr; <code>L12 LT3</code>) agar dikelompokkan &amp; kunjungan orang tidak terhitung dobel.</span>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label for="cust-cam-city">Wilayah / Penempatan</label>
              <input type="text" id="cust-cam-city" class="form-control" placeholder="Contoh: Gedung A / Lantai 1" value="Lokal">
            </div>
            <div class="form-group">
              <label for="cust-cam-conn-type">Tipe Koneksi</label>
              <select id="cust-cam-conn-type" class="form-control" onchange="toggleConnTypeFields()">
                <option value="rtsp">RTSP Stream (Lokal / MediaMTX)</option>
                <option value="xmeye_p2p">XMeye P2P (Serial Cloud ID)</option>
                <option value="ipcamlive">IPCamLive</option>
              </select>
            </div>
          </div>

          <!-- RTSP Specific Container -->
          <div id="field-rtsp-container" style="display: flex; flex-direction: column; gap: 0.85rem;">
            <div class="form-group">
              <label for="cust-cam-rtsp">Host / IP / URL RTSP Kamera</label>
              <div class="input-group">
                <input type="text" id="cust-cam-rtsp" class="form-control font-mono" placeholder="192.168.11.178 atau rtsp://..." oninput="autoParseRtspInput()">
                <button type="button" class="btn btn-secondary" id="btn-detect-rtsp" onclick="testRtspConnection()" title="Uji Koneksi &amp; Test Port 554">
                  <i class="fas fa-plug"></i> <span id="btn-detect-text">Cek Port</span>
                </button>
              </div>
              <div id="rtsp-detect-status" style="display: none; margin-top: 0.4rem; padding: 0.55rem 0.75rem; border-radius: var(--radius-sm); font-size: 0.76rem;"></div>
              <span class="form-helper">Masukkan IP lokal (misal <code>192.168.11.178</code>) atau URL lengkap RTSP kamera.</span>
            </div>

            <div class="form-row">
              <div class="form-group">
                <label for="cust-cam-rtsp-auth-type">Autentikasi RTSP</label>
                <select id="cust-cam-rtsp-auth-type" class="form-control" onchange="toggleRtspAuthFields()">
                  <option value="auth">Bersandi (Username &amp; Password)</option>
                  <option value="none">Tanpa Sandi (Public Stream)</option>
                </select>
              </div>
              <div class="form-group">
                <label>Port &amp; Channel</label>
                <div style="display: flex; gap: 0.5rem;">
                  <input type="number" id="cust-cam-rtsp-port" class="form-control font-mono" placeholder="Port" value="554" style="max-width: 96px;" title="Port RTSP Default 554">
                  <input type="number" id="cust-cam-rtsp-ch" class="form-control font-mono" placeholder="CH" value="1" min="1" max="128" title="Nomor Channel DVR">
                </div>
              </div>
            </div>

            <div class="form-row" id="row-rtsp-credentials">
              <div class="form-group">
                <label for="cust-cam-rtsp-user">Username RTSP</label>
                <input type="text" id="cust-cam-rtsp-user" class="form-control font-mono" placeholder="admin" value="admin">
              </div>
              <div class="form-group">
                <label for="cust-cam-rtsp-pass">Password RTSP</label>
                <div class="input-group">
                  <input type="password" id="cust-cam-rtsp-pass" class="form-control font-mono" placeholder="Password RTSP">
                  <button type="button" class="btn btn-secondary" onclick="togglePasswordVisibility('cust-cam-rtsp-pass', this)" aria-label="Tampilkan Password">
                    <i class="fas fa-eye"></i>
                  </button>
                </div>
              </div>
            </div>

            <div class="form-group">
              <label for="cust-cam-hls">Custom Stream Path / HLS URL (Opsional)</label>
              <input type="text" id="cust-cam-hls" class="form-control font-mono" placeholder="Otomatis dibuat oleh MediaMTX jika dikosongkan" style="font-size: 0.78rem;">
            </div>
          </div>

          <!-- XMeye Specific Container -->
          <div id="field-xmeye-container" style="display: none; flex-direction: column; gap: 0.85rem;">
            <div class="form-group">
              <label for="cust-cam-sn">Serial Number / Cloud ID (16 Digit)</label>
              <input type="text" id="cust-cam-sn" class="form-control font-mono" placeholder="848f3922aa2875eb">
            </div>
            <div class="form-group">
              <label for="cust-cam-channel">Channel NVR / DVR</label>
              <input type="number" id="cust-cam-channel" class="form-control font-mono" value="1" min="1" max="128">
            </div>
          </div>

          <div class="form-group">
            <label for="cust-cam-status">Status Siaran</label>
            <select id="cust-cam-status" class="form-control">
              <option value="online">Online (Aktif Live)</option>
              <option value="offline">Offline (Nonaktif)</option>
            </select>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" onclick="closeModal('modalCameraForm')">Batal</button>
          <button type="submit" class="btn btn-primary" id="btn-save-cam-submit">
            <i class="fas fa-save"></i> Simpan Kamera
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- ==================== MODAL LIVE STREAM PLAYER ==================== -->
  <div class="modal-backdrop" id="modalLivePlayer">
    <div class="modal-dialog" style="max-width: 860px;">
      <div class="modal-header">
        <div class="modal-title" id="playerModalTitle">
          <i class="fas fa-video text-muted"></i> Live Video Streaming
        </div>
        <button type="button" class="modal-close" onclick="closeLivePlayer()">&times;</button>
      </div>
      <div class="modal-body" style="padding: 0; background: #000000;">
        <div class="video-container">
          <video id="live-video-player" controls autoplay muted playsinline></video>
          <div class="player-loader" id="player-loading-spinner">
            <div class="spinner"></div>
            <div>Menghubungkan ke Stream Kamera...</div>
          </div>
        </div>
      </div>
      <div class="modal-footer" style="justify-content: space-between; gap: 0.5rem; flex-wrap: wrap;">
        <div id="player-stream-info" class="font-mono" style="font-size: 0.74rem; color: var(--text-secondary);"></div>
        <div style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">
          <div style="display: inline-flex; align-items: center; gap: 0.2rem; margin-right: 0.25rem;" title="Pilih Resolusi Video Live">
            <button type="button" class="btn btn-secondary btn-sm ai-quality-pill" data-quality="sd" onclick="setAIStreamQuality('sd')" style="padding: 0.25rem 0.5rem; font-size: 0.72rem;">SD</button>
            <button type="button" class="btn btn-secondary btn-sm ai-quality-pill" data-quality="hd" onclick="setAIStreamQuality('hd')" style="padding: 0.25rem 0.5rem; font-size: 0.72rem;">HD</button>
            <button type="button" class="btn btn-primary btn-sm ai-quality-pill active" data-quality="fhd" onclick="setAIStreamQuality('fhd')" style="padding: 0.25rem 0.5rem; font-size: 0.72rem;">FHD</button>
          </div>
          <button type="button" id="btn-modal-cctv-audio" class="btn btn-secondary btn-sm" onclick="toggleModalCCTVAudio()">
            <i class="fas fa-volume-mute mr-1" id="modal-audio-icon"></i> <span id="modal-audio-label">Audio CCTV: OFF</span>
          </button>
          <button type="button" class="btn btn-outline btn-sm" onclick="closeLivePlayer()">Tutup</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal Beri Nama / Tandai Orang Langsung dari Layar CCTV (Quick Tag) -->
  <div class="modal-backdrop" id="modalQuickTagPerson">
    <div class="modal-dialog" style="max-width: 460px;">
      <div class="modal-header">
        <div class="modal-title">
          <i class="fas fa-user-tag text-muted"></i> Beri Nama &amp; Tentukan Peran
        </div>
        <button type="button" class="modal-close" onclick="closeModal('modalQuickTagPerson')">&times;</button>
      </div>

      <form id="formQuickTagPerson" onsubmit="event.preventDefault(); submitQuickTagPerson();">
        <div class="modal-body">
          <div style="display: flex; gap: 0.85rem; align-items: center; background: var(--bg-inset); border: 1px solid var(--border-color); border-radius: var(--radius-sm); padding: 0.7rem;">
            <div style="width: 68px; height: 68px; border-radius: var(--radius-sm); overflow: hidden; border: 1px solid var(--border-strong); background: #000000; flex-shrink: 0;">
              <img id="quicktag-preview-img" src="" alt="Snapshot" style="width: 100%; height: 100%; object-fit: cover;">
            </div>
            <div style="flex: 1; min-width: 0;">
              <div style="color: var(--text-main); font-weight: 600; font-size: 0.9rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" id="quicktag-tracking-title">Orang Terdeteksi</div>
              <div id="quicktag-clothing-info" style="margin-top: 0.2rem; font-size: 0.74rem; color: var(--text-secondary);">Pakaian: Terdeteksi</div>
              <div id="quicktag-location-info" class="font-mono" style="margin-top: 0.15rem; font-size: 0.7rem; color: var(--text-muted);">Lokasi: Kamera CCTV Live</div>
            </div>
          </div>

          <div id="quicktag-analytic-matches-wrap" style="display: none; background: rgba(20, 184, 166, 0.08); border: 1px solid rgba(20, 184, 166, 0.35); border-radius: var(--radius-sm); padding: 0.55rem 0.7rem; margin-top: 0.55rem;">
            <div style="font-weight: 600; font-size: 0.74rem; color: #5EEAD4; display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.35rem;">
              <span><i class="fas fa-link" style="margin-right: 4px;"></i> Cocok dengan Profil Analitik</span>
              <span id="quicktag-analytic-status" style="color: #99F6E4; font-weight: 400; font-size: 0.69rem;">Memeriksa...</span>
            </div>
            <div id="quicktag-analytic-chips" style="display: flex; gap: 0.4rem; flex-wrap: wrap;"></div>
            <div id="quicktag-analytic-hint" style="margin-top: 0.35rem; font-size: 0.68rem; color: var(--text-muted); display: none;">
              Riwayat &amp; foto kunjungan dari ID yang dicentang otomatis digabung saat klik Simpan.
            </div>
          </div>

          <div id="quicktag-known-faces-wrap" style="display: none; background: var(--bg-inset); border: 1px solid var(--border-color); border-radius: var(--radius-sm); padding: 0.55rem 0.7rem;">
            <div style="font-weight: 600; font-size: 0.74rem; color: var(--text-secondary); display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.4rem;">
              <span>Pilih Cepat dari Wajah Terdaftar</span>
              <span style="color: var(--text-muted); font-weight: 400;">1-klik auto-fill</span>
            </div>
            <div id="quicktag-known-chips" style="display: flex; gap: 0.35rem; flex-wrap: wrap;"></div>
          </div>

          <div class="form-group">
            <label for="quicktag-name-input">Nama Lengkap / Panggilan</label>
            <input type="text" id="quicktag-name-input" class="form-control" placeholder="Contoh: Budi Santoso / Siti / Pak Agus" required autofocus onkeydown="if(event.key==='Enter'){event.preventDefault();submitQuickTagPerson();}">
          </div>

          <div class="form-group">
            <label>Status / Peran (Kode Warna Deteksi)</label>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.45rem;">
              <label class="role-option-card">
                <input type="radio" name="quicktag_role" value="employee" checked>
                <div>
                  <strong style="color: #7DB0FF; font-size: 0.8rem; display: block;">Karyawan</strong>
                  <small style="color: var(--text-muted); font-size: 0.68rem;">Staff Internal (Biru)</small>
                </div>
              </label>
              <label class="role-option-card">
                <input type="radio" name="quicktag_role" value="guest">
                <div>
                  <strong style="color: var(--text-main); font-size: 0.8rem; display: block;">Pengunjung</strong>
                  <small style="color: var(--text-muted); font-size: 0.68rem;">Tamu / Konsumen</small>
                </div>
              </label>
              <label class="role-option-card">
                <input type="radio" name="quicktag_role" value="vip">
                <div>
                  <strong style="color: #F2B53A; font-size: 0.8rem; display: block;">VIP</strong>
                  <small style="color: var(--text-muted); font-size: 0.68rem;">Direksi / Owner (Amber)</small>
                </div>
              </label>
              <label class="role-option-card">
                <input type="radio" name="quicktag_role" value="blacklist">
                <div>
                  <strong style="color: #F26E6B; font-size: 0.8rem; display: block;">Blacklist</strong>
                  <small style="color: var(--text-muted); font-size: 0.68rem;">Waspada (Merah)</small>
                </div>
              </label>
            </div>
          </div>

          <div class="form-group">
            <label for="quicktag-role-title-input">Jabatan / Catatan (Opsional)</label>
            <input type="text" id="quicktag-role-title-input" class="form-control" placeholder="Contoh: Sales Counter / Tamu Meja 1" value="Staff" onkeydown="if(event.key==='Enter'){event.preventDefault();submitQuickTagPerson();}">
          </div>

          <div style="background: var(--bg-inset); border: 1px solid var(--border-color); border-radius: var(--radius-sm); padding: 0.65rem 0.75rem;">
            <label style="display: flex; align-items: flex-start; gap: 0.55rem; cursor: pointer; margin: 0;">
              <input type="checkbox" id="quicktag-save-db" checked style="margin-top: 2px; width: 15px; height: 15px;">
              <span style="font-size: 0.76rem; color: var(--text-secondary); line-height: 1.4;">
                <strong style="color: var(--text-main);">Simpan ke Database Wajah AI</strong><br>
                <span style="color: var(--text-muted); font-size: 0.71rem;">Sistem mengekstrak biometrik wajah orang ini untuk pengenalan otomatis di seluruh channel CCTV.</span>
              </span>
            </label>
          </div>
        </div>

        <div class="modal-footer" style="justify-content: space-between;">
          <div style="display: flex; gap: 0.4rem; align-items: center;">
            <button type="button" class="btn btn-danger-outline btn-sm" id="btn-delete-quicktag" onclick="removeQuickTagPerson()" style="display: none;">
              <i class="fas fa-user-minus"></i> Lepas Label
            </button>
            <button type="button" class="btn btn-danger-outline btn-sm" onclick="resetAllCameraTags()" title="Hapus semua tag nama tersimpan di kamera ini">
              <i class="fas fa-trash-alt"></i> Reset Semua
            </button>
          </div>
          <div style="display: flex; gap: 0.45rem; margin-left: auto;">
            <button type="button" class="btn btn-secondary btn-sm" onclick="closeModal('modalQuickTagPerson')">Batal</button>
            <button type="button" class="btn btn-primary btn-sm" id="btn-save-quicktag" onclick="submitQuickTagPerson()">
              <i class="fas fa-check"></i> Simpan &amp; Terapkan
            </button>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Pengaturan Garis Penghitung (Tripwire People Counter) -->
  <div class="modal-backdrop" id="modalCountingLineSettings">
    <div class="modal-dialog" style="max-width: 480px;">
      <div class="modal-header">
        <div class="modal-title">
          <i class="fas fa-ruler-combined text-muted"></i> Pengaturan Garis Penghitung (Tripwire)
        </div>
        <button type="button" class="modal-close" onclick="closeModal('modalCountingLineSettings')">&times;</button>
      </div>

      <div class="modal-body">
        <div style="display: flex; align-items: center; justify-content: space-between; background: var(--bg-inset); border: 1px solid var(--border-color); border-radius: var(--radius-sm); padding: 0.75rem 0.9rem;">
          <div>
            <div style="font-weight: 600; font-size: 0.86rem; color: var(--text-main);">Status Garis Penghitung</div>
            <div style="font-size: 0.74rem; color: var(--text-secondary);">Aktifkan garis tripwire dan hitung pelintas otomatis</div>
          </div>
          <input type="checkbox" id="tripwire-enable-toggle" onchange="toggleCountingLineState(this.checked)" checked style="width: 18px; height: 18px; cursor: pointer;">
        </div>

        <div class="form-group">
          <label>Fungsi Garis Penghitung</label>
          <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 0.45rem;">
            <label id="lbl-tripwire-mode-in" class="role-option-card" style="flex-direction: column; text-align: center; gap: 0.2rem;">
              <input type="radio" name="tripwire_mode" value="in" onchange="setCountingLineMode('in')">
              <span style="font-size: 0.78rem; font-weight: 600; color: #4AD984;">Masuk</span>
              <span style="font-size: 0.66rem; color: var(--text-muted);">Hitung Masuk</span>
            </label>

            <label id="lbl-tripwire-mode-out" class="role-option-card" style="flex-direction: column; text-align: center; gap: 0.2rem;">
              <input type="radio" name="tripwire_mode" value="out" onchange="setCountingLineMode('out')">
              <span style="font-size: 0.78rem; font-weight: 600; color: #F26E6B;">Keluar</span>
              <span style="font-size: 0.66rem; color: var(--text-muted);">Hitung Keluar</span>
            </label>

            <label id="lbl-tripwire-mode-both" class="role-option-card" style="flex-direction: column; text-align: center; gap: 0.2rem; border-color: var(--accent);">
              <input type="radio" name="tripwire_mode" value="both" checked onchange="setCountingLineMode('both')">
              <span style="font-size: 0.78rem; font-weight: 600; color: #7DB0FF;">Dua Arah</span>
              <span style="font-size: 0.66rem; color: var(--text-muted);">Hitung Total</span>
            </label>
          </div>
        </div>

        <div class="form-group">
          <label>Warna Garis pada Overlay Video</label>
          <div style="display: flex; align-items: center; gap: 0.55rem; flex-wrap: wrap; background: var(--bg-inset); padding: 0.55rem 0.75rem; border-radius: var(--radius-sm); border: 1px solid var(--border-color);">
            <button type="button" onclick="setCountingLineColor('#0A84FF')" title="Apple Blue" style="width: 24px; height: 24px; border-radius: 50%; background: #0A84FF; border: 2px solid #FFFFFF; cursor: pointer;"></button>
            <button type="button" onclick="setCountingLineColor('#FFFFFF')" title="Pure White" style="width: 24px; height: 24px; border-radius: 50%; background: #FFFFFF; border: 1px solid rgba(255,255,255,0.35); cursor: pointer;"></button>
            <button type="button" onclick="setCountingLineColor('#30D158')" title="Apple Green" style="width: 24px; height: 24px; border-radius: 50%; background: #30D158; border: 1px solid rgba(255,255,255,0.2); cursor: pointer;"></button>
            <button type="button" onclick="setCountingLineColor('#FF9F0A')" title="Apple Amber" style="width: 24px; height: 24px; border-radius: 50%; background: #FF9F0A; border: 1px solid rgba(255,255,255,0.2); cursor: pointer;"></button>
            <button type="button" onclick="setCountingLineColor('#FF453A')" title="Apple Red" style="width: 24px; height: 24px; border-radius: 50%; background: #FF453A; border: 1px solid rgba(255,255,255,0.2); cursor: pointer;"></button>
            <button type="button" onclick="setCountingLineColor('#BF5AF2')" title="Apple Purple" style="width: 24px; height: 24px; border-radius: 50%; background: #BF5AF2; border: 1px solid rgba(255,255,255,0.2); cursor: pointer;"></button>

            <div style="display: flex; align-items: center; gap: 0.4rem; margin-left: auto;">
              <span style="font-size: 0.72rem; color: var(--text-muted);">Kustom:</span>
              <input type="color" id="tripwire-color-picker" value="#0A84FF" onchange="setCountingLineColor(this.value)" style="width: 30px; height: 26px; border-radius: 6px; border: 1px solid var(--border-strong); background: none; cursor: pointer; padding: 0;">
            </div>
          </div>
        </div>

        <div class="form-group">
          <label>Posisi Preset Garis pada Layar CCTV</label>
          <div style="display: flex; gap: 0.45rem; flex-wrap: wrap;">
            <button type="button" class="btn btn-secondary btn-sm" onclick="setCountingLinePresetPos('lantai')" style="flex: 1;">
              Ikuti Dasar Lantai
            </button>
            <button type="button" class="btn btn-outline btn-sm" onclick="setCountingLinePresetPos('bottom')" style="flex: 1;">
              Horizontal Bawah
            </button>
            <button type="button" class="btn btn-outline btn-sm" onclick="setCountingLinePresetPos('middle')" style="flex: 1;">
              Horizontal Tengah
            </button>
          </div>
          <div style="background: var(--bg-inset); border: 1px solid var(--border-color); border-radius: var(--radius-sm); padding: 0.6rem 0.75rem; font-size: 0.73rem; color: var(--text-secondary); line-height: 1.45; margin-top: 0.35rem;">
            <strong style="color: var(--text-main);">Penyesuaian Manual:</strong> Seret titik ujung garis (A atau B) langsung pada video CCTV untuk mengikuti sudut pintu atau koridor.
          </div>
        </div>

        <div style="display: flex; align-items: center; justify-content: space-between; background: var(--bg-inset); border: 1px solid var(--border-color); border-radius: var(--radius-sm); padding: 0.65rem 0.8rem;">
          <div>
            <div style="font-size: 0.8rem; font-weight: 600; color: var(--text-main);">Reset Hitungan Hari Ini</div>
            <div style="font-size: 0.7rem; color: var(--text-muted);">Kembalikan penghitung masuk &amp; keluar ke 0</div>
          </div>
          <button type="button" class="btn btn-outline-warning btn-sm" onclick="resetCountingLineStats()">
            <i class="fas fa-undo"></i> Reset ke 0
          </button>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-secondary btn-sm" onclick="closeModal('modalCountingLineSettings')">Tutup</button>
        <button type="button" class="btn btn-primary btn-sm" onclick="saveCountingLineConfig(); closeModal('modalCountingLineSettings');">
          <i class="fas fa-check"></i> Simpan &amp; Terapkan
        </button>
      </div>
    </div>
  </div>

  <!-- Modal Daftarkan Wajah Baru (Face Enrollment) -->
  <div class="modal-backdrop" id="modalRegisterFace">
    <div class="modal-dialog" style="max-width: 510px;">
      <div class="modal-header">
        <div class="modal-title">
          <i class="fas fa-user-plus text-muted"></i> Registrasi Profil Biometrik Wajah
        </div>
        <button type="button" class="modal-close" onclick="closeEnrollModal()">&times;</button>
      </div>

      <form id="formRegisterFace" onsubmit="event.preventDefault(); submitRegisterFace(event);">
        <div class="modal-body" style="max-height: 76vh;">
          <div style="background: var(--bg-inset); border: 1px solid var(--border-color); border-radius: var(--radius-sm); padding: 0.85rem; text-align: center;">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 0.55rem;">
              <span class="node-status-chip" style="padding: 0.16rem 0.45rem; font-size: 0.66rem;">
                <span class="status-indicator online"></span>
                <span>BIOMETRIC ENROLLMENT</span>
              </span>
              <span style="color: var(--text-muted); font-size: 0.72rem;">Kamera / Upload Foto</span>
            </div>

            <div id="face-scanner-viewfinder" style="position: relative; width: 100%; max-width: 360px; height: 240px; margin: 0 auto; border-radius: var(--radius-sm); overflow: hidden; background: #000000; border: 1px solid var(--border-strong);">
              <video id="face-enroll-video" autoplay playsinline muted style="width: 100%; height: 100%; object-fit: cover; transform: scaleX(-1);"></video>
              <canvas id="face-enroll-canvas" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; pointer-events: none; z-index: 10;"></canvas>

              <div id="face-enroll-mesh-pill" class="font-mono" style="position: absolute; top: 8px; left: 50%; transform: translateX(-50%); background: rgba(11, 13, 16, 0.85); border: 1px solid var(--border-strong); color: var(--text-main); padding: 2px 10px; border-radius: 3px; font-size: 0.68rem; font-weight: 600; pointer-events: none; z-index: 12; white-space: nowrap;">
                MediaPipe 468-Mesh
              </div>

              <div id="face-enroll-oval-guide" style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 130px; height: 168px; border: 1.5px dashed rgba(242, 244, 248, 0.55); border-radius: 50%; pointer-events: none; transition: opacity 0.25s ease; z-index: 8;"></div>

              <div id="face-enroll-status-badge" style="position: absolute; bottom: 8px; left: 50%; transform: translateX(-50%); background: rgba(11, 13, 16, 0.88); border: 1px solid var(--border-strong); padding: 3px 10px; border-radius: 3px; font-size: 0.7rem; font-weight: 600; color: var(--text-main); white-space: nowrap; z-index: 12;">
                <i class="fas fa-expand mr-1"></i> Arahkan Wajah ke Kamera
              </div>
            </div>

            <div id="face-enroll-quality-wrap" style="max-width: 360px; margin: 0.55rem auto 0; text-align: left;">
              <div style="display: flex; justify-content: space-between; font-size: 0.7rem; color: var(--text-secondary); margin-bottom: 4px;">
                <span id="face-enroll-quality-label">Menunggu deteksi 468-Mesh...</span>
                <span id="face-enroll-quality-score" class="font-mono tabular" style="font-weight: 600; color: var(--text-main);">0%</span>
              </div>
              <div style="width: 100%; height: 4px; background: var(--bg-surface-elevated); border-radius: 2px; overflow: hidden;">
                <div id="face-enroll-quality-bar" style="width: 0%; height: 100%; background: var(--accent); transition: width 0.2s ease;"></div>
              </div>
            </div>

            <div id="face-scanned-preview-box" style="display: none; text-align: center; padding: 0.65rem 0;">
              <div style="width: 90px; height: 90px; border-radius: var(--radius-sm); margin: 0 auto; overflow: hidden; border: 2px solid var(--success);">
                <img id="face-preview-img" src="" alt="Hasil Scan" style="width: 100%; height: 100%; object-fit: cover;">
              </div>
              <div id="face-scanned-quality-msg" style="margin-top: 0.45rem; font-weight: 600; color: #4AD984; font-size: 0.8rem;">
                <i class="fas fa-check-circle mr-1"></i> Wajah Tervalidasi &amp; Siap Disimpan
              </div>
            </div>

            <div style="display: flex; flex-wrap: wrap; justify-content: center; gap: 0.45rem; margin-top: 0.75rem;">
              <button type="button" id="btn-capture-face" class="btn btn-tech btn-sm" onclick="captureFaceFromEnrollCamera()">
                <i class="fas fa-camera"></i> Scan Cepat (Depan)
              </button>
              <button type="button" id="btn-capture-multi-pose" class="btn btn-primary btn-sm" onclick="captureMultiPoseFromEnrollCamera()" title="Rekam 3 sudut (Depan + Serong Kiri + Serong Kanan) agar CCTV dapat mengenali wajah menyamping">
                <i class="fas fa-arrows-alt-h"></i> Scan 3 Sudut (Depan + Samping)
              </button>
              <button type="button" class="btn btn-secondary btn-sm" onclick="document.getElementById('face-file-upload').click()">
                <i class="fas fa-image"></i> Upload Foto
              </button>
              <input type="file" id="face-file-upload" accept="image/*" style="display: none;" onchange="handleFaceFileUpload(this)">
              <button type="button" id="btn-rescan-face" class="btn btn-outline-warning btn-sm" onclick="startEnrollWebcam()" style="display: none;">
                <i class="fas fa-sync-alt"></i> Scan Ulang
              </button>
            </div>

            <input type="hidden" id="face-input-photo" value="">
            <input type="hidden" id="face-input-extra-photos" value="">
            <input type="hidden" id="face-input-descriptor" value="">
            <input type="hidden" id="face-input-descriptors" value="">
          </div>

          <div class="form-group">
            <label for="face-input-name">Nama Lengkap</label>
            <input type="text" id="face-input-name" class="form-control" placeholder="Contoh: WAHYU / BUDI" required>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label for="face-input-category">Kategori Akses</label>
              <select id="face-input-category" class="form-control">
                <option value="vip">VIP / Direksi / Pemilik</option>
                <option value="employee" selected>Karyawan / Staff Resmi</option>
                <option value="resident">Penghuni / Tamu Resmi</option>
                <option value="blacklist">Blacklist (Peringatan Bahaya)</option>
              </select>
            </div>
            <div class="form-group">
              <label for="face-input-role">Jabatan / Divisi</label>
              <input type="text" id="face-input-role" class="form-control" placeholder="Contoh: Staff IT / Supervisor" value="Staff">
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-secondary btn-sm" onclick="closeEnrollModal()">Batal</button>
          <button type="submit" id="btn-submit-face" class="btn btn-primary btn-sm">
            <i class="fas fa-check"></i> Simpan ke Database
          </button>
        </div>
      </form>
    </div>
  </div>

  <!-- App Footer -->
  <footer class="app-footer">
    <span>LOEWIX VMS &mdash; PT. Loewix Indonesia</span>
    <span class="app-footer-mono"><?= (strpos($httpHost, 'loewixcctv.com') !== false) ? 'CLOUD NODE' : 'LOCAL ENTERPRISE NODE • PORT 8088 • MEDIAMTX WEBRTC/HLS' ?></span>
  </footer>

  <!-- Application Logic JavaScript -->
  <script>
    const ASSETS_BASE = '<?= $assetsBase ?>';

    // Global Safe HTML escaping helper
    function escapeHtml(str) {
      if (str === null || str === undefined) return '';
      return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
    }

    // Global Enterprise Toast Notification (used across AI Patrol, Room Grouping & VIS Merge)
    function showToast(message, type = 'info') {
      try {
        let stack = document.getElementById('loewix-toast-stack');
        if (!stack) {
          stack = document.createElement('div');
          stack.id = 'loewix-toast-stack';
          stack.style.cssText = 'position:fixed;bottom:18px;right:18px;z-index:99999;display:flex;flex-direction:column;gap:8px;max-width:420px;pointer-events:none;';
          document.body.appendChild(stack);
        }
        const palette = {
          success: { border: '#14B8A6', icon: 'fa-check-circle', color: '#5EEAD4' },
          warning: { border: '#F59E0B', icon: 'fa-exclamation-triangle', color: '#FCD34D' },
          error:   { border: '#EF4444', icon: 'fa-times-circle', color: '#FCA5A5' },
          info:    { border: '#38BDF8', icon: 'fa-info-circle', color: '#7DD3FC' }
        };
        const st = palette[type] || palette.info;
        const item = document.createElement('div');
        item.style.cssText = `pointer-events:auto;display:flex;align-items:flex-start;gap:0.55rem;padding:0.7rem 0.9rem;border-radius:6px;background:rgba(15,20,28,0.97);border:1px solid ${st.border};border-left:4px solid ${st.border};color:#F1F5F9;font-size:0.8rem;line-height:1.4;box-shadow:0 10px 28px rgba(0,0,0,0.55);cursor:pointer;transition:opacity 0.25s ease;`;
        item.innerHTML = `<i class="fas ${st.icon}" style="color:${st.color};margin-top:2px;flex-shrink:0;"></i><div style="flex:1;">${escapeHtml(message)}</div>`;
        item.onclick = () => { item.style.opacity = '0'; setTimeout(() => item.remove(), 220); };
        stack.appendChild(item);
        setTimeout(() => {
          item.style.opacity = '0';
          setTimeout(() => { try { item.remove(); } catch (e) {} }, 260);
        }, 4800);
      } catch (e) {
        console.log('[Toast]', type, message);
      }
    }
    window.showToast = showToast;

    let localCameras = [];
    let currentHlsInstance = null;
    let currentWebRtcPc = null;
    let modalStreamGen = 0;
    let currentModalCamId = null;
    let deferredPrompt = null;
    const isMobileViewportDefault = () => (typeof window !== 'undefined' && window.matchMedia && window.matchMedia('(max-width: 768px)').matches);
    // Default to hot single-hop master stream ('fhd', already running 24/7 via runOnInit at ~1.7Mbps)
    // so both Wi-Fi and mobile avoid 2nd-FFmpeg transcode lag & runOnDemand cold-start WebRTC timeouts.
    let activeStreamQuality = (['sd', 'hd', 'fhd'].includes(localStorage.getItem('loewix_stream_quality')))
      ? localStorage.getItem('loewix_stream_quality')
      : 'fhd';

    function isLocalBrowserHost() {
      const h = (window.location.hostname || '').toLowerCase();
      return h === 'localhost' || h === '127.0.0.1' || h === '::1';
    }

    function applyQualityToStreamPath(relPath, quality) {
      const q = (quality || activeStreamQuality || 'fhd').toLowerCase();
      return String(relPath || '').replace(/^(cam_live_(?:5032|5033|5035|5036|5037|5038|5039|5040|5041))(?:_(?:sd|hd|fhd))?(\/)/i, (_, base, slash) => {
        if (q === 'sd') return `${base}_sd${slash}`;
        if (q === 'hd') return `${base}_hd${slash}`;
        return `${base}${slash}`;
      });
    }

    function syncStreamQualityUI() {
      document.querySelectorAll('.ai-quality-pill').forEach((btn) => {
        const isAct = (btn.dataset.quality === activeStreamQuality);
        btn.classList.toggle('active', isAct);
        if (btn.classList.contains('btn')) {
          btn.classList.toggle('btn-primary', isAct);
          btn.classList.toggle('btn-secondary', !isAct);
        }
      });
    }

    function setAIStreamQuality(quality) {
      const q = (['sd', 'hd', 'fhd'].includes(String(quality || '').toLowerCase())) ? String(quality).toLowerCase() : 'fhd';
      activeStreamQuality = q;
      try { localStorage.setItem('loewix_stream_quality', q); } catch (e) {}
      syncStreamQualityUI();
      const modalLive = document.getElementById('modalLivePlayer');
      if (modalLive && modalLive.classList.contains('active') && currentModalCamId) {
        playLiveStream(currentModalCamId);
        return;
      }
      if (currentAICamera && currentAICamera.id && currentAICamera.id !== 'webcam') {
        changeAICamera(currentAICamera.id);
      }
    }
    window.setAIStreamQuality = setAIStreamQuality;
    document.addEventListener('DOMContentLoaded', syncStreamQualityUI);

    function resolveStreamUrl(rawUrl, cam, qualityOverride) {
      const streamPath = (cam && cam.streamPath) ? cam.streamPath : (cam && cam.id ? ('cam_live_' + cam.id) : '');
      const url = rawUrl || (streamPath ? `http://localhost:8888/${streamPath}/index.m3u8` : '');
      if (!url) return '';
      const q = qualityOverride || activeStreamQuality || 'fhd';
      const m = url.match(/^http:\/\/(localhost|127\.0\.0\.1):8888\/([^?#]+)(\?.*)?$/i);
      if (m) {
        const relPath = applyQualityToStreamPath(m[2], q);
        if (!isLocalBrowserHost()) {
          if (window.location.protocol === 'https:') {
            return `${window.location.origin}/api/hls_proxy.php/${relPath}${m[3] || ''}`;
          }
          return `http://${window.location.hostname}:8888/${relPath}${m[3] || ''}`;
        }
        return `http://${m[1]}:8888/${relPath}${m[3] || ''}`;
      }
      return url;
    }

    function getLocalWhepUrl(streamUrl) {
      if (!streamUrl) return null;
      // HTTPS domain (e.g. https://face.loewix.com) -> same-origin WHEP signaling proxy (0.2s WebRTC on office LAN, fast LL-HLS fallback on 4G!)
      if (window.location.protocol === 'https:') {
        const pm = streamUrl.match(/[?&]path=(cam_live_[A-Za-z0-9_-]+)\//i)
          || streamUrl.match(/\/(cam_live_[A-Za-z0-9_-]+)\/index\.m3u8/i);
        return pm ? `${window.location.origin}/api/whep_proxy.php?path=${pm[1]}` : null;
      }
      const m = streamUrl.match(/^http:\/\/(localhost|127\.0\.0\.1|192\.168\.\d+\.\d+|10\.\d+\.\d+\.\d+):8888\/([^/?#]+)\/index\.m3u8/i);
      return m ? `http://${m[1]}:8889/${m[2]}/whep` : null;
    }

    function attachNativeAppleHls(video, streamUrl, onReady) {
      if (!video || !streamUrl) return;
      if (video._appleHlsSyncTimer) {
        clearInterval(video._appleHlsSyncTimer);
        video._appleHlsSyncTimer = null;
      }
      try { video.pause(); } catch (e) {}
      try { video.srcObject = null; } catch (e) {}
      video.muted = true;
      video.playsInline = true;
      video.setAttribute('playsinline', '');
      video.setAttribute('webkit-playsinline', '');
      video.setAttribute('muted', '');
      video.src = streamUrl;
      try { video.load(); } catch (e) {}
      let fired = false;
      const snapToLiveEdge = (forceSnap) => {
        try {
          if (!video || video.paused || !video.seekable || video.seekable.length === 0) return;
          const liveEnd = video.seekable.end(video.seekable.length - 1);
          if (!Number.isFinite(liveEnd) || liveEnd <= 0) return;
          const lag = liveEnd - video.currentTime;
          if (forceSnap && lag > 1.8) {
            video.currentTime = Math.max(0, liveEnd - 0.65);
            video.playbackRate = 1.0;
          } else if (lag > 3.2) {
            video.currentTime = Math.max(0, liveEnd - 0.75);
            video.playbackRate = 1.0;
          } else if (lag > 2.2) {
            video.playbackRate = 1.15;
          } else if (video.playbackRate !== 1.0) {
            video.playbackRate = 1.0;
          }
        } catch (e) {}
      };
      const markReady = () => {
        if (fired) return;
        fired = true;
        snapToLiveEdge(true);
        video.play().catch(() => {});
        if (typeof onReady === 'function') onReady();
        video._appleHlsSyncTimer = setInterval(() => {
          if (!video || !video.isConnected || video.srcObject || !video.src) {
            clearInterval(video._appleHlsSyncTimer);
            video._appleHlsSyncTimer = null;
            return;
          }
          snapToLiveEdge(false);
        }, 1800);
      };
      video.addEventListener('loadedmetadata', markReady, { once: true });
      video.addEventListener('loadeddata', markReady, { once: true });
      video.addEventListener('canplay', markReady, { once: true });
      video.play().catch(() => {});
    }

    async function connectMediaMtxWebRTC(whepUrl, video, onConnected, onFallbackOrDrop) {
      if (video && video._appleHlsSyncTimer) {
        clearInterval(video._appleHlsSyncTimer);
        video._appleHlsSyncTimer = null;
      }
      if (typeof RTCPeerConnection === 'undefined') {
        onFallbackOrDrop('unsupported');
        return null;
      }
      const isOnDemandSubstream = /_(?:sd|hd)(?:$|[/?&])/i.test(String(whepUrl || ''));
      // Skip directly to HLS ONLY if a hot master path recently proved LAN UDP unreachable (<45s ago)
      if (
        window.location.protocol === 'https:' &&
        window._lanWebRtcUnreachableAt &&
        (Date.now() - window._lanWebRtcUnreachableAt) < 45000
      ) {
        onFallbackOrDrop('remote_hls');
        return null;
      }
      const pc = new RTCPeerConnection({ iceServers: [] });
      let settled = false;
      let videoTrackReceived = false;
      const remoteStream = new MediaStream();

      const clearDeadStream = () => {
        try {
          if (video && video.srcObject === remoteStream) {
            video.srcObject = null;
          }
        } catch (e) {}
      };

      // Fast 2.5s timeout on hot master paths (office Wi-Fi connects in ~250ms); 4.5s on on-demand _sd/_hd
      const timeoutMs = (window.location.protocol === 'https:') ? (isOnDemandSubstream ? 4500 : 2500) : 6500;
      const failTimeout = setTimeout(() => {
        if (!videoTrackReceived && !settled) {
          settled = true;
          if (window.location.protocol === 'https:' && !isOnDemandSubstream) {
            window._lanWebRtcUnreachableAt = Date.now();
          }
          try { pc.close(); } catch (e) {}
          clearDeadStream();
          onFallbackOrDrop('timeout');
        }
      }, timeoutMs);

      pc.addTransceiver('video', { direction: 'recvonly' });
      pc.addTransceiver('audio', { direction: 'recvonly' });

      pc.ontrack = (evt) => {
        if (settled) return;
        if (evt.track) {
          // Replace any previous track of same kind and attach unified video+audio MediaStream
          remoteStream.getTracks().forEach(t => {
            if (t.kind === evt.track.kind) remoteStream.removeTrack(t);
          });
          remoteStream.addTrack(evt.track);
          if (video.srcObject !== remoteStream) {
            video.removeAttribute('src');
            video.srcObject = remoteStream;
          }
        }

        if (evt.track && evt.track.kind === 'audio') {
          if (typeof applyCCTVAudioToVideo === 'function') applyCCTVAudioToVideo(video);
          return;
        }

        if (videoTrackReceived) return;
        videoTrackReceived = true;
        clearTimeout(failTimeout);
        if (typeof applyCCTVAudioToVideo === 'function') applyCCTVAudioToVideo(video);
        video.play().catch(e => {
          // Fallback to muted autoplay if browser blocks unmuted autoplay on initial load
          if (!video.muted) {
            video.muted = true;
            video.play().catch(() => {});
          }
          console.log('Autoplay notice:', e);
        });

        // Guard against black screen (ICE established via HTTPS proxy but LAN RTP/UDP frames unreachable on 4G/5G)
        let frameWaitDone = false;
        const onFirstFrame = () => {
          if (frameWaitDone || settled) return;
          frameWaitDone = true;
          clearTimeout(blackGuard);
          window._lanWebRtcUnreachableAt = 0;
          if (typeof onConnected === 'function') onConnected(pc);
        };
        const blackGuardMs = (window.location.protocol === 'https:') ? (isOnDemandSubstream ? 4200 : 2500) : 4500;
        const blackGuard = setTimeout(() => {
          if (!frameWaitDone && !settled) {
            if (video.videoWidth > 0) {
              onFirstFrame();
            } else {
              console.warn('[WebRTC] Connected but no video frames — falling back to HLS cleanly...');
              settled = true;
              if (window.location.protocol === 'https:' && !isOnDemandSubstream) {
                window._lanWebRtcUnreachableAt = Date.now();
              }
              try { pc.close(); } catch (e) {}
              clearDeadStream();
              onFallbackOrDrop('no_frames');
            }
          }
        }, blackGuardMs);
        if (video.videoWidth > 0) {
          onFirstFrame();
        } else {
          video.addEventListener('loadeddata', onFirstFrame, { once: true });
          video.addEventListener('playing', onFirstFrame, { once: true });
        }
      };

      pc.oniceconnectionstatechange = () => {
        const st = pc.iceConnectionState;
        if (videoTrackReceived && (st === 'failed' || st === 'disconnected' || st === 'closed')) {
          if (!settled) {
            settled = true;
            try { pc.close(); } catch (e) {}
            clearDeadStream();
            onFallbackOrDrop(st);
          }
        }
      };

      try {
        const offer = await pc.createOffer();
        await pc.setLocalDescription(offer);

        await new Promise((resolve) => {
          if (pc.iceGatheringState === 'complete') return resolve();
          const t = setTimeout(resolve, 600);
          pc.addEventListener('icegatheringstatechange', () => {
            if (pc.iceGatheringState === 'complete') {
              clearTimeout(t);
              resolve();
            }
          });
        });

        const res = await fetch(whepUrl, {
          method: 'POST',
          headers: { 'Content-Type': 'application/sdp' },
          body: pc.localDescription.sdp
        });
        if (!res.ok) throw new Error(`WHEP HTTP ${res.status}`);
        const answerSdp = await res.text();
        if (settled) return null;
        await pc.setRemoteDescription({ type: 'answer', sdp: answerSdp });
        return pc;
      } catch (err) {
        clearTimeout(failTimeout);
        if (!settled) {
          settled = true;
          try { pc.close(); } catch (e) {}
          clearDeadStream();
          onFallbackOrDrop(err.message || 'whep_error');
        }
        return null;
      }
    }

    // PWA Install Handler for Windows & macOS
    window.addEventListener('beforeinstallprompt', (e) => {
      e.preventDefault();
      deferredPrompt = e;
      const installBtn = document.getElementById('btn-pwa-install');
      if (installBtn) installBtn.style.display = 'inline-flex';
    });

    function promptDesktopInstall() {
      if (deferredPrompt) {
        deferredPrompt.prompt();
        deferredPrompt.userChoice.then((choiceResult) => {
          if (choiceResult.outcome === 'accepted') {
            console.log('User accepted desktop installation');
          }
          deferredPrompt = null;
          const installBtn = document.getElementById('btn-pwa-install');
          if (installBtn) installBtn.style.display = 'none';
        });
      } else {
        alert('Untuk mengunduh ke Desktop:\n- Chrome / Edge di Windows: Klik ikon instal (komputer dengan panah) di bilah alamat browser.\n- Safari di macOS: Pilih File > Tambahkan ke Dock (Add to Dock).');
      }
    }

    // Modal Helpers
    function openModal(id) {
      const el = document.getElementById(id);
      if (el) el.classList.add('active');
    }
    function closeModal(id) {
      const el = document.getElementById(id);
      if (el) el.classList.remove('active');
      if (id === 'modalQuickTagPerson') {
        selectedEntityForTagging = null;
        selectedEntityForTaggingCoords = null;
      }
    }

    // Toggle Password Visibility
    function togglePasswordVisibility(inputId, btn) {
      const input = document.getElementById(inputId);
      if (!input) return;
      const icon = btn.querySelector('i');
      if (input.type === 'password') {
        input.type = 'text';
        if (icon) {
          icon.classList.remove('fa-eye');
          icon.classList.add('fa-eye-slash');
        }
      } else {
        input.type = 'password';
        if (icon) {
          icon.classList.remove('fa-eye-slash');
          icon.classList.add('fa-eye');
        }
      }
    }

    // Toggle Connection Fields in Form
    function toggleConnTypeFields() {
      const type = document.getElementById('cust-cam-conn-type').value;
      const rtspBox = document.getElementById('field-rtsp-container');
      const xmeyeBox = document.getElementById('field-xmeye-container');
      if (type === 'xmeye_p2p') {
        if (rtspBox) rtspBox.style.display = 'none';
        if (xmeyeBox) xmeyeBox.style.display = 'block';
      } else {
        if (rtspBox) rtspBox.style.display = 'block';
        if (xmeyeBox) xmeyeBox.style.display = 'none';
      }
    }

    function toggleRtspAuthFields() {
      const authType = document.getElementById('cust-cam-rtsp-auth-type').value;
      const row = document.getElementById('row-rtsp-credentials');
      if (row) {
        row.style.display = (authType === 'none') ? 'none' : 'grid';
      }
    }

    function autoParseRtspInput() {
      const input = document.getElementById('cust-cam-rtsp');
      if (!input) return;
      const val = input.value.trim();
      if (val.startsWith('rtsp://')) {
        try {
          const clean = val.replace('rtsp://', '');
          let userInfo = '', hostPort = '';
          if (clean.includes('@')) {
            const parts = clean.split('@');
            userInfo = parts[0];
            hostPort = parts[1];
          } else {
            hostPort = clean;
          }
          if (userInfo.includes(':')) {
            const up = userInfo.split(':');
            const uInput = document.getElementById('cust-cam-rtsp-user');
            const pInput = document.getElementById('cust-cam-rtsp-pass');
            if (uInput) uInput.value = up[0];
            if (pInput) pInput.value = up[1];
            const authSel = document.getElementById('cust-cam-rtsp-auth-type');
            if (authSel) authSel.value = 'auth';
            toggleRtspAuthFields();
          }
          if (hostPort.includes(':')) {
            const hp = hostPort.split('/')[0].split(':');
            const portInput = document.getElementById('cust-cam-rtsp-port');
            if (portInput) portInput.value = hp[1];
          }
        } catch (e) {}
      }
    }

    // RTSP Port Connection Probe
    async function testRtspConnection() {
      const hostInput = document.getElementById('cust-cam-rtsp');
      const portInput = document.getElementById('cust-cam-rtsp-port');
      const statusEl = document.getElementById('rtsp-detect-status');
      const btnText = document.getElementById('btn-detect-text');

      if (!hostInput || !hostInput.value.trim()) {
        alert('Masukkan Host atau IP kamera terlebih dahulu.');
        return;
      }

      if (btnText) btnText.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menguji...';
      if (statusEl) {
        statusEl.style.display = 'block';
        statusEl.style.background = 'rgba(56, 189, 248, 0.1)';
        statusEl.style.color = '#38bdf8';
        statusEl.style.border = '1px solid rgba(56, 189, 248, 0.3)';
        statusEl.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Sedang memeriksa koneksi port kamera...';
      }

      const fd = new FormData();
      fd.append('action', 'test_rtsp');
      fd.append('host', hostInput.value.trim());
      fd.append('port', portInput ? portInput.value.trim() : '554');

      try {
        const res = await fetch('api.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
          statusEl.style.background = 'rgba(16, 185, 129, 0.15)';
          statusEl.style.color = '#34d399';
          statusEl.style.border = '1px solid rgba(16, 185, 129, 0.3)';
          statusEl.innerHTML = `<i class="fas fa-check-circle mr-1"></i> ${data.message}`;
        } else {
          statusEl.style.background = 'rgba(239, 68, 68, 0.15)';
          statusEl.style.color = '#f87171';
          statusEl.style.border = '1px solid rgba(239, 68, 68, 0.3)';
          statusEl.innerHTML = `<i class="fas fa-exclamation-triangle mr-1"></i> ${data.message}`;
        }
      } catch (err) {
        if (statusEl) {
          statusEl.style.background = 'rgba(239, 68, 68, 0.15)';
          statusEl.style.color = '#f87171';
          statusEl.innerHTML = `<i class="fas fa-times-circle mr-1"></i> Gagal menghubungi endpoint server.`;
        }
      } finally {
        if (btnText) btnText.innerHTML = 'Cek Port';
      }
    }

    // Login Handler
    async function handleLogin(e) {
      e.preventDefault();
      const email = document.getElementById('login-email').value.trim();
      const password = document.getElementById('login-password').value.trim();
      const alertBox = document.getElementById('login-alert');
      const submitBtn = document.getElementById('btn-login-submit');

      if (alertBox) alertBox.style.display = 'none';
      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memverifikasi...';
      }

      const fd = new FormData();
      fd.append('action', 'login');
      fd.append('email', email);
      fd.append('password', password);

      try {
        const res = await fetch('api.php', { method: 'POST', body: fd });
        const data = await res.json();

        if (data.success) {
          window.location.reload();
        } else {
          if (alertBox) {
            alertBox.innerText = data.message || 'Login gagal.';
            alertBox.style.display = 'block';
          }
        }
      } catch (err) {
        if (alertBox) {
          alertBox.innerText = 'Terjadi kesalahan saat menghubungi server lokal.';
          alertBox.style.display = 'block';
        }
      } finally {
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.innerHTML = '<i class="fas fa-sign-in-alt"></i> Masuk Sekarang';
        }
      }
    }

    // Logout Handler
    async function handleLogout() {
      if (!confirm('Apakah Anda yakin ingin keluar dari sistem?')) return;
      try {
        await fetch('api.php?action=logout');
      } catch (e) {}
      window.location.reload();
    }

    // ==================== ROOM / ZONE GROUPING HELPERS (OPSI B) ====================
    let activeCctvRoomFilter = 'all';
    let activeWallRoomFilter = 'all';
    let activeAnalyticsRoomFilter = '';
    let roomDedupWindowSec = 60;

    function getCameraRoomName(cam) {
      return String((cam && cam.room) ? cam.room : '').trim();
    }

    function getDistinctCameraRooms() {
      const map = new Map();
      let unassignedCount = 0;
      (localCameras || []).forEach((cam, idx) => {
        const rm = getCameraRoomName(cam);
        if (!rm) {
          unassignedCount++;
          return;
        }
        const key = rm.toLowerCase();
        if (!map.has(key)) {
          map.set(key, { name: rm, cameras: [], indices: [], count: 0 });
        }
        const entry = map.get(key);
        entry.cameras.push(cam);
        entry.indices.push(idx);
        entry.count++;
      });
      return { rooms: Array.from(map.values()), unassignedCount };
    }

    function refreshCameraRoomDatalist() {
      const dl = document.getElementById('camera-rooms-datalist');
      const { rooms } = getDistinctCameraRooms();
      if (dl) {
        dl.innerHTML = rooms.map(r => `<option value="${escapeHtml(r.name)}"></option>`).join('');
      }
      const invRoom = document.getElementById('investigation-room-select');
      if (invRoom) {
        const prevVal = activeAnalyticsRoomFilter || invRoom.value || '';
        invRoom.innerHTML = '<option value="">Semua Ruangan</option>' +
          rooms.map(r => `<option value="${escapeHtml(r.name)}">${escapeHtml(r.name)} (${r.count} CH)</option>`).join('');
        invRoom.value = rooms.some(r => r.name.toLowerCase() === prevVal.toLowerCase())
          ? (rooms.find(r => r.name.toLowerCase() === prevVal.toLowerCase()).name)
          : '';
      }
    }

    function getFilteredCctvCameras() {
      if (!Array.isArray(localCameras)) return [];
      if (activeCctvRoomFilter === 'all') return localCameras;
      if (activeCctvRoomFilter === '__unassigned__') {
        return localCameras.filter(c => !getCameraRoomName(c));
      }
      const target = activeCctvRoomFilter.toLowerCase();
      return localCameras.filter(c => getCameraRoomName(c).toLowerCase() === target);
    }

    function getActiveWallCameras() {
      if (!Array.isArray(localCameras)) return [];
      if (!activeWallRoomFilter || activeWallRoomFilter === 'all') return localCameras;
      const target = activeWallRoomFilter.toLowerCase();
      const matched = localCameras.filter(c => getCameraRoomName(c).toLowerCase() === target);
      return matched.length > 0 ? matched : localCameras;
    }

    function setCctvRoomFilter(roomVal) {
      activeCctvRoomFilter = roomVal || 'all';
      renderCameraGrid();
    }

    function openRoomInAIWall(roomName) {
      const targetRoom = (roomName && roomName !== 'all') ? roomName : 'all';
      const aiPane = document.getElementById('view-ai-pane');
      const isAlreadyInAI = aiPane && aiPane.style.display !== 'none';
      if (!isAlreadyInAI) {
        switchMainTab('ai');
        setTimeout(() => startMultiCamWall(targetRoom), 120);
      } else {
        startMultiCamWall(targetRoom);
      }
    }

    function renderCctvRoomFilterBar() {
      const bar = document.getElementById('cctv-room-filter-bar');
      if (!bar) return;
      const { rooms, unassignedCount } = getDistinctCameraRooms();
      if (rooms.length === 0) {
        activeCctvRoomFilter = 'all';
        bar.style.display = 'none';
        bar.innerHTML = '';
        return;
      }
      // Reset stale filter if selected room no longer exists
      if (
        activeCctvRoomFilter !== 'all'
        && activeCctvRoomFilter !== '__unassigned__'
        && !rooms.some(r => r.name.toLowerCase() === activeCctvRoomFilter.toLowerCase())
      ) {
        activeCctvRoomFilter = 'all';
      }
      bar.style.display = 'flex';

      let pillsHtml = `
        <button type="button" class="room-pill ${activeCctvRoomFilter === 'all' ? 'active' : ''}" onclick="setCctvRoomFilter('all')">
          <i class="fas fa-layer-group"></i> Semua Ruangan
          <span class="room-pill-count">${localCameras.length}</span>
        </button>
      `;
      rooms.forEach(r => {
        const isAct = activeCctvRoomFilter.toLowerCase() === r.name.toLowerCase();
        const safeJs = escapeHtml(r.name).replace(/'/g, "\'");
        pillsHtml += `
          <button type="button" class="room-pill ${isAct ? 'active' : ''}" onclick="setCctvRoomFilter('${safeJs}')">
            <i class="fas fa-door-open"></i> ${escapeHtml(r.name)}
            <span class="room-pill-count">${r.count} CH</span>
          </button>
        `;
      });
      if (unassignedCount > 0) {
        pillsHtml += `
          <button type="button" class="room-pill ${activeCctvRoomFilter === '__unassigned__' ? 'active' : ''}" onclick="setCctvRoomFilter('__unassigned__')">
            <i class="fas fa-video"></i> Tanpa Ruangan
            <span class="room-pill-count">${unassignedCount}</span>
          </button>
        `;
      }

      const activeRoomObj = (activeCctvRoomFilter !== 'all' && activeCctvRoomFilter !== '__unassigned__')
        ? rooms.find(r => r.name.toLowerCase() === activeCctvRoomFilter.toLowerCase())
        : null;
      const rightActionHtml = activeRoomObj
        ? `<button type="button" class="btn btn-secondary btn-sm" onclick="openRoomInAIWall('${escapeHtml(activeRoomObj.name).replace(/'/g, "\'")}')" title="Buka AI Wall khusus kamera di ruangan ${escapeHtml(activeRoomObj.name)}">
            <i class="fas fa-th"></i> Pantau AI Wall: ${escapeHtml(activeRoomObj.name)}
          </button>`
        : `<span style="font-size: 0.72rem; color: var(--text-muted);"><i class="fas fa-shield-alt" style="color:#14B8A6; margin-right:4px;"></i>Kamera 1 ruangan otomatis anti hitung dobel</span>`;

      bar.innerHTML = `<div class="room-filter-pills">${pillsHtml}</div>${rightActionHtml}`;
    }

    // Open Modal Tambah Kamera Baru
    function openAddCameraModal() {
      refreshCameraRoomDatalist();
      const titleEl = document.getElementById('camFormModalTitle');
      if (titleEl) titleEl.innerHTML = '<i class="fas fa-plus-circle text-info mr-2"></i> Tambah Kamera CCTV Baru';

      document.getElementById('cust-cam-id').value = '0';
      document.getElementById('cust-cam-title').value = '';
      const roomInput = document.getElementById('cust-cam-room');
      if (roomInput) {
        roomInput.value = (activeCctvRoomFilter !== 'all' && activeCctvRoomFilter !== '__unassigned__') ? activeCctvRoomFilter : '';
      }
      document.getElementById('cust-cam-city').value = 'Lokal';
      document.getElementById('cust-cam-conn-type').value = 'rtsp';
      document.getElementById('cust-cam-rtsp').value = '';
      document.getElementById('cust-cam-hls').value = '';
      document.getElementById('cust-cam-rtsp-auth-type').value = 'auth';
      document.getElementById('cust-cam-rtsp-user').value = 'admin';
      document.getElementById('cust-cam-rtsp-pass').value = '';
      document.getElementById('cust-cam-rtsp-port').value = '554';
      document.getElementById('cust-cam-rtsp-ch').value = '1';
      document.getElementById('cust-cam-sn').value = '';
      document.getElementById('cust-cam-channel').value = '1';
      document.getElementById('cust-cam-status').value = 'online';

      const statusEl = document.getElementById('rtsp-detect-status');
      if (statusEl) statusEl.style.display = 'none';

      toggleConnTypeFields();
      toggleRtspAuthFields();
      openModal('modalCameraForm');
    }

    // Open Modal Edit Kamera
    function openEditCameraModal(camId) {
      refreshCameraRoomDatalist();
      const cam = localCameras.find(c => c.id == camId);
      if (!cam) return;

      const titleEl = document.getElementById('camFormModalTitle');
      if (titleEl) titleEl.innerHTML = '<i class="fas fa-cog text-info mr-2"></i> Edit Kamera CCTV';

      document.getElementById('cust-cam-id').value = cam.id;
      document.getElementById('cust-cam-title').value = cam.title || '';
      const roomInput = document.getElementById('cust-cam-room');
      if (roomInput) roomInput.value = cam.room || '';
      document.getElementById('cust-cam-city').value = cam.city || 'Lokal';
      document.getElementById('cust-cam-conn-type').value = cam.connection_type || 'rtsp';
      document.getElementById('cust-cam-rtsp').value = cam.rtsp_url || '';
      document.getElementById('cust-cam-hls').value = cam.hls_url || '';
      document.getElementById('cust-cam-sn').value = cam.serial_number || '';
      
      const ch = cam.channel || '1';
      document.getElementById('cust-cam-channel').value = ch;
      if (document.getElementById('cust-cam-rtsp-ch')) {
        document.getElementById('cust-cam-rtsp-ch').value = ch;
      }

      document.getElementById('cust-cam-status').value = cam.status || 'online';

      if (cam.rtsp_url) {
        autoParseRtspInput();
      }

      const statusEl = document.getElementById('rtsp-detect-status');
      if (statusEl) statusEl.style.display = 'none';

      toggleConnTypeFields();
      toggleRtspAuthFields();
      openModal('modalCameraForm');
    }

    // Save Camera Submit Handler
    async function handleSaveCamera(e) {
      e.preventDefault();
      const btnSubmit = document.getElementById('btn-save-cam-submit');
      const origHtml = btnSubmit.innerHTML;

      const connType = document.getElementById('cust-cam-conn-type').value;
      let rtspVal = document.getElementById('cust-cam-rtsp').value.trim();
      const hlsVal = document.getElementById('cust-cam-hls').value.trim();
      const snVal = document.getElementById('cust-cam-sn').value.trim();

      const authType = document.getElementById('cust-cam-rtsp-auth-type').value;
      const rtspUser = document.getElementById('cust-cam-rtsp-user').value.trim() || 'admin';
      const rtspPass = document.getElementById('cust-cam-rtsp-pass').value.trim();
      const rtspPort = document.getElementById('cust-cam-rtsp-port').value.trim() || '554';
      const rtspCh = document.getElementById('cust-cam-rtsp-ch').value.trim() || '1';
      const channelVal = (connType === 'rtsp' && document.getElementById('cust-cam-rtsp-ch'))
        ? rtspCh
        : document.getElementById('cust-cam-channel').value.trim();

      if (connType === 'rtsp') {
        if (!rtspVal && !hlsVal) {
          alert('Silakan masukkan Host / IP atau URL RTSP kamera Anda.');
          return;
        }
        // Auto format IP to RTSP scheme if user entered plain host
        if (rtspVal && !rtspVal.startsWith('rtsp://')) {
          if (authType === 'auth' && rtspPass) {
            rtspVal = `rtsp://${rtspUser}:${rtspPass}@${rtspVal}:${rtspPort}/user=${rtspUser}&password=${rtspPass}&channel=${rtspCh}&stream=0.sdp`;
          } else {
            rtspVal = `rtsp://${rtspVal}:${rtspPort}/stream0`;
          }
        }
      }

      if (connType === 'xmeye_p2p' && !snVal) {
        alert('Silakan masukkan Serial Number (Cloud ID) kamera XMeye Anda.');
        return;
      }

      btnSubmit.disabled = true;
      btnSubmit.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';

      const fd = new FormData();
      fd.append('action', 'save_camera');
      fd.append('id', document.getElementById('cust-cam-id').value);
      fd.append('title', document.getElementById('cust-cam-title').value);
      fd.append('room', (document.getElementById('cust-cam-room')?.value || '').trim());
      fd.append('city', document.getElementById('cust-cam-city').value);
      fd.append('connection_type', connType);
      fd.append('rtsp_url', rtspVal);
      fd.append('hls_url', hlsVal);
      fd.append('serial_number', snVal);
      fd.append('channel', channelVal);
      fd.append('status', document.getElementById('cust-cam-status').value);

      try {
        const res = await fetch('api.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
          closeModal('modalCameraForm');
          await loadCameras();
          alert(data.message || 'Kamera CCTV berhasil disimpan!');
        } else {
          alert(data.message || 'Gagal menyimpan kamera.');
        }
      } catch (err) {
        alert('Terjadi kesalahan saat menyimpan data kamera.');
      } finally {
        btnSubmit.disabled = false;
        btnSubmit.innerHTML = origHtml;
      }
    }

    // Delete Camera
    async function deleteCamera(camId) {
      const cam = localCameras.find(c => c.id == camId);
      const camName = cam ? cam.title : `ID ${camId}`;
      if (!confirm(`Apakah Anda yakin ingin menghapus kamera "${camName}" dari sistem?`)) return;
      const fd = new FormData();
      fd.append('action', 'delete_camera');
      fd.append('id', camId);

      try {
        const res = await fetch('api.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data.success) {
          await loadCameras();
          alert(data.message || 'Kamera berhasil dihapus.');
        } else {
          alert(data.message || 'Gagal menghapus kamera.');
        }
      } catch (err) {
        alert('Gagal menghubungi server.');
      }
    }

    // Load Cameras List
    async function loadCameras() {
      try {
        const res = await fetch('api.php?action=get_cameras&_t=' + Date.now());
        const data = await res.json();
        if (data.success) {
          localCameras = data.cameras || [];
          refreshCameraRoomDatalist();
          renderCameraGrid();
          if (typeof updateAICameraLists === 'function') {
            updateAICameraLists();
          }
        }
      } catch (e) {
        console.error('loadCameras error:', e);
      }
    }

    let tilePreviewPcs = new Map();
    let tilePreviewHls = new Map();
    let tilePreviewGen = 0;

    function maskRtspPassword(raw) {
      if (!raw) return 'Stream Lokal';
      let s = String(raw);
      s = s.replace(/(rtsp:\/\/[^:/\s@]+:)([^@\s]+)(@)/i, '$1••••$3');
      s = s.replace(/(password=)([^&\s]+)/i, '$1••••');
      return s;
    }

    function stopCameraGridPreviews() {
      tilePreviewGen++;
      tilePreviewPcs.forEach((pc) => {
        try { pc.close(); } catch (e) {}
      });
      tilePreviewPcs.clear();
      tilePreviewHls.forEach((hls) => {
        try { hls.destroy(); } catch (e) {}
      });
      tilePreviewHls.clear();
      document.querySelectorAll('.camera-tile-video').forEach((v) => {
        try {
          v.pause();
          v.srcObject = null;
          v.removeAttribute('src');
          v.classList.remove('ready');
        } catch (e) {}
      });
    }

    function startCameraGridPreviews() {
      stopCameraGridPreviews();
      const cctvPane = document.getElementById('view-cctv-pane');
      if (!cctvPane || cctvPane.style.display === 'none') return;
      const modalLive = document.getElementById('modalLivePlayer');
      if (modalLive && modalLive.classList.contains('active')) return;
      if (!Array.isArray(localCameras) || localCameras.length === 0) return;

      const myGen = tilePreviewGen;
      localCameras.forEach((cam) => {
        if ((cam.status || 'online') !== 'online') return;
        const video = document.getElementById(`tile-video-${cam.id}`);
        if (!video) return;
        // Always use hot single-hop master stream ('fhd', already running 24/7 via runOnInit)
        // so opening Channel CCTV never spawns 6 extra on-demand FFmpeg transcoders or poisons LAN WebRTC.
        const streamUrl = resolveStreamUrl(cam.hls_url, cam, 'fhd');
        const whepUrl = getLocalWhepUrl(streamUrl);
        video.muted = true;

        const startTileHls = () => {
          if (myGen !== tilePreviewGen) return;
          try { video.srcObject = null; } catch (e) {}
          const onTileReady = () => {
            if (myGen !== tilePreviewGen) return;
            video.classList.add('ready');
            const standby = document.getElementById(`tile-standby-${cam.id}`);
            if (standby) standby.style.display = 'none';
            const resBadge = document.getElementById(`tile-res-${cam.id}`);
            if (resBadge) {
              resBadge.textContent = (video.videoWidth > 0) ? `${video.videoWidth}x${video.videoHeight} • HLS` : 'LIVE • HLS';
              resBadge.style.display = 'inline-block';
            }
          };
          if (streamUrl && typeof Hls !== 'undefined' && Hls.isSupported() && streamUrl.includes('.m3u8')) {
            const hls = new Hls({
              enableWorker: true,
              lowLatencyMode: false,
              liveSyncDurationCount: 2,
              liveMaxLatencyDurationCount: 4,
              maxBufferLength: 4,
              backBufferLength: 1
            });
            tilePreviewHls.set(cam.id, hls);
            hls.loadSource(streamUrl);
            hls.attachMedia(video);
            hls.on(Hls.Events.MANIFEST_PARSED, () => {
              if (myGen !== tilePreviewGen) { try { hls.destroy(); } catch (e) {} return; }
              video.muted = true;
              video.play().catch(() => {});
              onTileReady();
            });
            hls.on(Hls.Events.ERROR, (_, data) => {
              if (data.fatal && myGen === tilePreviewGen) {
                if (data.type === Hls.ErrorTypes.NETWORK_ERROR) hls.startLoad();
                else if (data.type === Hls.ErrorTypes.MEDIA_ERROR) hls.recoverMediaError();
              }
            });
          } else if (streamUrl && video.canPlayType('application/vnd.apple.mpegurl')) {
            attachNativeAppleHls(video, streamUrl, onTileReady);
          }
        };

        if (!whepUrl) {
          startTileHls();
          return;
        }

        connectMediaMtxWebRTC(
          whepUrl,
          video,
          (pc) => {
            if (myGen !== tilePreviewGen) {
              try { pc.close(); } catch (e) {}
              return;
            }
            tilePreviewPcs.set(cam.id, pc);
            video.classList.add('ready');
            const standby = document.getElementById(`tile-standby-${cam.id}`);
            if (standby) standby.style.display = 'none';
            const resBadge = document.getElementById(`tile-res-${cam.id}`);
            if (resBadge && video.videoWidth > 0) {
              resBadge.textContent = `${video.videoWidth}x${video.videoHeight} • WEBRTC`;
              resBadge.style.display = 'inline-block';
            }
          },
          () => {
            if (myGen !== tilePreviewGen) return;
            tilePreviewPcs.delete(cam.id);
            startTileHls();
          }
        ).then((pc) => {
          if (pc && myGen === tilePreviewGen) {
            tilePreviewPcs.set(cam.id, pc);
          } else if (pc) {
            try { pc.close(); } catch (e) {}
          }
        }).catch(() => {});
      });
    }

    // Render Camera Grid
    function renderCameraGrid() {
      const container = document.getElementById('camera-list-container');
      const emptyState = document.getElementById('empty-camera-state');
      if (!container) return;

      const totalEl = document.getElementById('stat-total-cams');
      const onlineEl = document.getElementById('stat-online-cams');
      if (totalEl) totalEl.innerText = localCameras.length;
      if (onlineEl) onlineEl.innerText = localCameras.filter(c => c.status === 'online').length;

      renderCctvRoomFilterBar();

      if (!localCameras || localCameras.length === 0) {
        stopCameraGridPreviews();
        container.style.display = 'none';
        if (emptyState) emptyState.style.display = 'block';
        return;
      }

      const visibleCams = getFilteredCctvCameras();
      container.style.display = 'grid';
      if (emptyState) emptyState.style.display = 'none';

      container.innerHTML = visibleCams.map((cam) => {
        const globalIdx = localCameras.findIndex(c => String(c.id) === String(cam.id));
        const isOnline = (cam.status || 'online') === 'online';
        const connLabel = (cam.connection_type === 'xmeye_p2p') ? 'XMeye P2P' : (cam.connection_type === 'ipcamlive' ? 'IPCamLive' : 'RTSP / WebRTC');
        const rawPath = cam.rtsp_url || cam.hls_url || (cam.serial_number ? `SN: ${cam.serial_number}` : 'Stream Lokal');
        const pathMasked = maskRtspPassword(rawPath);
        const chCode = 'CH-' + String((globalIdx >= 0 ? globalIdx : 0) + 1).padStart(2, '0');
        const camRoom = getCameraRoomName(cam);
        const roomBadgeHtml = camRoom
          ? `<span class="room-badge-tag" title="Ruangan / Grup: ${escapeHtml(camRoom)}"><i class="fas fa-door-open"></i> ${escapeHtml(camRoom)}</span>`
          : '';

        return `
          <div class="camera-card">
            <div class="camera-card-topbar">
              <div class="camera-ch-tag">
                <span class="camera-ch-code">${chCode}</span>
                <span>${escapeHtml(cam.title || ('Kamera ' + cam.id))}</span>
              </div>
              <div style="display:flex; align-items:center; gap:0.35rem; flex-shrink:0;">
                ${roomBadgeHtml}
                <span class="font-mono" style="font-size: 0.68rem; color: var(--text-muted);">${escapeHtml((cam.city || 'LOKAL').toUpperCase())}</span>
              </div>
            </div>

            <div class="camera-preview-thumb" onclick="playLiveStream(${cam.id})">
              <video id="tile-video-${cam.id}" class="camera-tile-video" muted autoplay playsinline></video>
              <div id="tile-standby-${cam.id}" class="camera-tile-standby">
                <i class="fas fa-video"></i>
                <span>${isOnline ? 'CONNECTING LIVE FEED...' : 'CHANNEL OFFLINE'}</span>
              </div>
              <div class="status-badge ${isOnline ? 'online' : 'offline'}">
                <span class="status-indicator ${isOnline ? 'online' : 'offline'}"></span>
                ${isOnline ? 'LIVE' : 'OFFLINE'}
              </div>
              <div class="conn-type-badge">${connLabel}</div>
              <div id="tile-res-${cam.id}" class="camera-tile-res">WEBRTC</div>
              <div class="play-overlay">
                <div class="play-overlay-btn">
                  <i class="fas fa-play"></i>
                </div>
              </div>
            </div>

            <div class="camera-info">
              <div class="camera-submeta">
                <span><i class="fas fa-map-marker-alt text-muted mr-1"></i> ${escapeHtml(cam.city || 'Lokal')}</span>
                <span>&bull;</span>
                <span class="font-mono">DVR CH ${cam.channel || 1}</span>
                <span>&bull;</span>
                <span class="font-mono">OPUS AUDIO</span>
              </div>
              <div class="camera-rtsp-path" title="${escapeHtml(pathMasked)}">
                ${escapeHtml(pathMasked)}
              </div>

              <div class="camera-actions">
                <button class="btn btn-primary btn-sm" onclick="playLiveStream(${cam.id})" style="flex: 1;">
                  <i class="fas fa-play"></i> Live Monitor
                </button>
                <button class="btn btn-secondary btn-sm" onclick="startAICameraScan(${cam.id})" title="Pindai &amp; Deteksi Wajah AI di Kamera Ini" style="flex: 1;">
                  <i class="fas fa-expand"></i> Scan AI
                </button>
                <button class="btn btn-outline btn-sm btn-icon-only" onclick="openEditCameraModal(${cam.id})" title="Konfigurasi Kamera" aria-label="Edit Kamera">
                  <i class="fas fa-cog"></i>
                </button>
                <button class="btn btn-danger-outline btn-sm btn-icon-only" onclick="deleteCamera(${cam.id})" title="Hapus Kamera" aria-label="Hapus Kamera">
                  <i class="fas fa-trash-alt"></i>
                </button>
              </div>
            </div>
          </div>
        `;
      }).join('');

      startCameraGridPreviews();
    }

    // Play Live Stream in Modal
    function playLiveStream(camId) {
      const cam = localCameras.find(c => c.id == camId);
      if (!cam) return;
      currentModalCamId = cam.id;
      syncStreamQualityUI();

      stopCameraGridPreviews();

      const titleEl = document.getElementById('playerModalTitle');
      const infoEl = document.getElementById('player-stream-info');
      const video = document.getElementById('live-video-player');
      const loader = document.getElementById('player-loading-spinner');

      const qLabel = activeStreamQuality === 'sd' ? 'SD 480p' : (activeStreamQuality === 'hd' ? 'HD 720p' : 'FHD 1080p');
      if (titleEl) titleEl.innerHTML = `<i class="fas fa-video text-muted mr-1"></i> ${escapeHtml(cam.title)} <span class="badge" style="margin-left: 0.4rem; font-size: 0.68rem;">${qLabel}</span>`;
      if (infoEl) infoEl.innerText = maskRtspPassword(cam.rtsp_url || cam.hls_url || 'Stream Feed');
      if (video) {
        video.muted = true;
        const mIcon = document.getElementById('modal-audio-icon');
        const mLbl = document.getElementById('modal-audio-label');
        const mBtn = document.getElementById('btn-modal-cctv-audio');
        if (mIcon) mIcon.className = 'fas fa-volume-mute mr-1';
        if (mLbl) mLbl.textContent = 'Audio CCTV: OFF';
        if (mBtn) mBtn.className = 'btn btn-secondary btn-sm';
      }

      openModal('modalLivePlayer');

      if (loader) loader.style.display = 'flex';

      // Clean existing HLS & WebRTC
      modalStreamGen++;
      const myModalGen = modalStreamGen;
      if (currentWebRtcPc) {
        try { currentWebRtcPc.close(); } catch (e) {}
        currentWebRtcPc = null;
      }
      video.srcObject = null;
      if (currentHlsInstance) {
        currentHlsInstance.destroy();
        currentHlsInstance = null;
      }

      const streamUrl = resolveStreamUrl(cam.hls_url, cam) || `https://stream.loewixcctv.com/${cam.streamPath || ('cam_live_' + cam.id)}/index.m3u8`;
      const startModalHls = () => {
        if (myModalGen !== modalStreamGen) return;
        if (Hls.isSupported()) {
          try { video.srcObject = null; } catch (e) {}
          const hls = new Hls({
            enableWorker: true,
            lowLatencyMode: false,
            liveSyncDurationCount: 2,
            liveMaxLatencyDurationCount: 4,
            maxLiveSyncPlaybackRate: 1.35,
            liveDurationInfinity: true,
            maxBufferLength: 4,
            maxMaxBufferLength: 8,
            backBufferLength: 0,
            highBufferWatchdogPeriod: 1,
            manifestLoadingTimeOut: 15000,
            manifestLoadingMaxRetry: 8
          });
          currentHlsInstance = hls;
          hls.loadSource(streamUrl);
          hls.attachMedia(video);
          hls.on(Hls.Events.MANIFEST_PARSED, function () {
            if (loader) loader.style.display = 'none';
            video.play().catch(e => console.log('Autoplay prevented:', e));
          });
          hls.on(Hls.Events.ERROR, function (event, data) {
            if (data.fatal) {
              if (data.type === Hls.ErrorTypes.NETWORK_ERROR) hls.startLoad();
              else if (data.type === Hls.ErrorTypes.MEDIA_ERROR) hls.recoverMediaError();
              else if (loader) loader.innerHTML = '<div style="color: #F26E6B;"><i class="fas fa-exclamation-circle"></i> Menunggu feed RTSP dari kamera...</div>';
            }
          });
        } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
          attachNativeAppleHls(video, streamUrl, function () {
            if (myModalGen !== modalStreamGen) return;
            if (loader) loader.style.display = 'none';
          });
        }
      };

      const whepUrl = getLocalWhepUrl(streamUrl);
      if (whepUrl) {
        connectMediaMtxWebRTC(
          whepUrl,
          video,
          (pc) => {
            if (myModalGen !== modalStreamGen) { try { pc.close(); } catch (e) {} return; }
            currentWebRtcPc = pc;
            if (loader) loader.style.display = 'none';
          },
          () => {
            if (myModalGen !== modalStreamGen) return;
            currentWebRtcPc = null;
            startModalHls();
          }
        ).then((pc) => {
          if (pc && myModalGen === modalStreamGen) currentWebRtcPc = pc;
          else if (pc) { try { pc.close(); } catch (e) {} }
        });
      } else {
        startModalHls();
      }
    }

    function closeLivePlayer() {
      modalStreamGen++;
      const video = document.getElementById('live-video-player');
      if (currentWebRtcPc) {
        try { currentWebRtcPc.close(); } catch (e) {}
        currentWebRtcPc = null;
      }
      if (video) {
        video.pause();
        video.srcObject = null;
        video.src = '';
      }
      if (currentHlsInstance) {
        currentHlsInstance.destroy();
        currentHlsInstance = null;
      }
      closeModal('modalLivePlayer');
      startCameraGridPreviews();
    }

    // =========================================================================
    // MAIN APP NAVIGATION TABS (MANAJEMEN CCTV, AI FACE & ANALYTICS)
    // =========================================================================
    function switchMainTab(tab) {
      const cctvPane = document.getElementById('view-cctv-pane');
      const aiPane = document.getElementById('view-ai-pane');
      const analyticsPane = document.getElementById('view-analytics-pane');
      const cctvBtn = document.getElementById('tab-btn-cctv');
      const aiBtn = document.getElementById('tab-btn-ai');
      const analyticsBtn = document.getElementById('tab-btn-analytics');
      const aiPlayer = document.getElementById('ai-video-player');

      const setActiveTabBtn = (activeBtn) => {
        [cctvBtn, aiBtn, analyticsBtn].forEach((b) => {
          if (!b) return;
          const isCur = (b === activeBtn);
          b.classList.toggle('active', isCur);
          if (isCur) b.setAttribute('aria-current', 'page');
          else b.removeAttribute('aria-current');
        });
      };

      if (tab === 'ai') {
        stopCameraGridPreviews();
        if (cctvPane) cctvPane.style.display = 'none';
        if (analyticsPane) analyticsPane.style.display = 'none';
        if (aiPane) aiPane.style.display = 'block';
        setActiveTabBtn(aiBtn);
        initAIFaceSuite();
        if (typeof startPatrolPolling === 'function') startPatrolPolling();
        if (typeof updateAICameraLists === 'function') {
          updateAICameraLists();
        }
      } else if (tab === 'analytics') {
        stopCameraGridPreviews();
        if (typeof stopMultiCamWall === 'function') stopMultiCamWall(false);
        if (typeof stopPatrolPolling === 'function') stopPatrolPolling();
        if (cctvPane) cctvPane.style.display = 'none';
        if (aiPane) aiPane.style.display = 'none';
        if (analyticsPane) analyticsPane.style.display = 'block';
        setActiveTabBtn(analyticsBtn);
        if (aiPlayer && !aiPlayer.paused) {
          aiPlayer.pause();
        }
        if (typeof loadVisitorAnalytics === 'function') {
          loadVisitorAnalytics();
        }
      } else {
        if (typeof stopMultiCamWall === 'function') stopMultiCamWall(false);
        if (typeof stopPatrolPolling === 'function') stopPatrolPolling();
        if (aiPane) aiPane.style.display = 'none';
        if (analyticsPane) analyticsPane.style.display = 'none';
        if (cctvPane) cctvPane.style.display = 'block';
        setActiveTabBtn(cctvBtn);
        if (aiPlayer && !aiPlayer.paused) {
          aiPlayer.pause();
        }
        startCameraGridPreviews();
      }
    }

    function toggleAIMobileTools(forceOpen) {
      const tools = document.getElementById('ai-vh-right-tools');
      const btn = document.getElementById('btn-ai-mobile-tools');
      const chev = document.getElementById('ai-mobile-tools-chevron');
      if (!tools || !btn) return;
      const nextOpen = (typeof forceOpen === 'boolean') ? forceOpen : !tools.classList.contains('mobile-open');
      tools.classList.toggle('mobile-open', nextOpen);
      btn.classList.toggle('active-tech', nextOpen);
      btn.setAttribute('aria-expanded', nextOpen ? 'true' : 'false');
      if (chev) chev.style.transform = nextOpen ? 'rotate(180deg)' : '';
    }
    window.toggleAIMobileTools = toggleAIMobileTools;


    // Direct AI scanner trigger from CCTV Management card
    function startAICameraScan(camId) {
      const cam = (localCameras || []).find(c => String(c.id) === String(camId));
      currentAICamera = cam || { id: camId, title: 'Kamera ' + camId };
      switchMainTab('ai');
      setTimeout(() => {
        changeAICamera(camId);
        const box = document.getElementById('ai-screen-box');
        if (box) box.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }, 300);
    }

    // =========================================================================
    // LOEWIX NEURAL VISION SUITE - AI FACE RECOGNITION ENGINE (PRD 17 SEP)
    // =========================================================================
    let cachedAIFaces = [];
    let cachedAILogs = [];
    let currentAICamera = { id: 'webcam', title: 'Live Webcam Laptop' };
    let aiWebcamStream = null;
    let aiEnrollStream = null;
    let aiHlsInstance = null;
    let aiWebRtcPc = null;
    let aiStreamGen = 0;
    let aiLiveVideo = null;
    let aiCanvasOverlay = null;
    let isAutoScanActive = true;
    let isAISoundEnabled = true;
    const CLOTHING_COLOR_STORAGE_KEY = 'loewix_clothing_color_enabled';
    let isClothingColorEnabled = (() => {
      try {
        return localStorage.getItem(CLOTHING_COLOR_STORAGE_KEY) === '1';
      } catch (e) {
        return false;
      }
    })();
    let faceAPIReady = false;
    let faceAPILoading = false;
    let faceAPIFaceMatcher = null;
    let allRegisteredDescriptors = [];
    let isFaceAPIDetecting = false;
    let aiDetectionLoopId = null;
    let lastLoggedPersonTime = {};

    const FACE_API_MODEL_URLS = [
      `${ASSETS_BASE}/models`,
      '../assets/models',
      'assets/models',
      'https://loewixcctv.com/assets/models',
      'https://cdn.jsdelivr.net/gh/justadudewhohacks/face-api.js@master/weights',
      'https://raw.githubusercontent.com/justadudewhohacks/face-api.js/master/weights'
    ];

    function resolveFacePhotoUrl(photo, id) {
      if (!photo) return `${ASSETS_BASE}/image/icon.png`;
      if (photo.startsWith('data:') || photo.startsWith('blob:')) return photo;
      if (id) return `api.php?action=get_face_image&id=${id}`;
      return `${ASSETS_BASE}/` + photo.replace(/^(\.\.\/)+/, '').replace(/^\//, '');
    }

    async function initFaceAPI() {
      if (faceAPIReady || faceAPILoading) return;
      if (typeof faceapi === 'undefined') {
        setTimeout(initFaceAPI, 1000);
        return;
      }
      faceAPILoading = true;
      const indicator = document.getElementById('ai-engine-indicator');
      if (indicator) indicator.textContent = 'Memuat Model AI Biometrik...';

      for (const modelUrl of FACE_API_MODEL_URLS) {
        try {
          if (!faceapi.nets.tinyFaceDetector.isLoaded) {
            await faceapi.nets.tinyFaceDetector.loadFromUri(modelUrl);
          }
          if (!faceapi.nets.faceLandmark68TinyNet.isLoaded) {
            await faceapi.nets.faceLandmark68TinyNet.loadFromUri(modelUrl);
          }
          if (faceapi.nets.tinyFaceDetector.isLoaded) {
            faceAPIReady = true;
            faceAPILoading = false;
            console.log('[FaceAPI] ✅ Fast Detector ready from', modelUrl);
            if (indicator) indicator.textContent = 'Model AI: Online (Face-API.js + MediaPipe)';

            // Load high-accuracy SSD MobileNetV1 + Full 68-Landmark + 128D Recognition Net in background
            Promise.all([
              !faceapi.nets.ssdMobilenetv1.isLoaded ? faceapi.nets.ssdMobilenetv1.loadFromUri(modelUrl).catch(() => {}) : Promise.resolve(),
              !faceapi.nets.faceLandmark68Net.isLoaded ? faceapi.nets.faceLandmark68Net.loadFromUri(modelUrl).catch(() => {}) : Promise.resolve(),
              !faceapi.nets.faceRecognitionNet.isLoaded ? faceapi.nets.faceRecognitionNet.loadFromUri(modelUrl) : Promise.resolve()
            ]).then(() => {
              const hasFull = faceapi.nets.ssdMobilenetv1.isLoaded && faceapi.nets.faceLandmark68Net.isLoaded;
              console.log(`[FaceAPI] ✅ High-Accuracy Biometric Models loaded (SSD+68pt=${hasFull}, Recog=${faceapi.nets.faceRecognitionNet.isLoaded})`);
              if (indicator && hasFull) indicator.textContent = 'Model AI: High-Accuracy (SSD + 468-Mesh + ArcFace)';
              buildFaceDescriptors(true);
            }).catch(e => console.warn('[FaceAPI] Recognition net warning:', e));
            return;
          }
        } catch (e) {
          console.warn('[FaceAPI] Failed loading from ' + modelUrl + ':', e.message);
        }
      }
      faceAPILoading = false;
      faceAPIReady = true;
    }

    // TENSORFLOW COCO-SSD HUMAN / PEDESTRIAN SURVEILLANCE DETECTOR
    let cocoSSDModel = null;
    let isCOCOSSDLoading = false;
    let activeHumanEntities = [];
    let persistentTaggedPersonnel = [];
    let selectedEntityForTaggingCoords = null;
    let _humanEntityIdCounter = 0;
    let isHumanDetecting = false;
    let lastHumanDetectTime = 0;
    let aiScanLineY = 0;
    let aiScanDirection = 1;

    function loadPersistentTaggedForCamera(camId) {
      try {
        const raw = localStorage.getItem('loewix_tagged_' + (camId || 'default'));
        if (raw) {
          const parsed = JSON.parse(raw);
          if (Array.isArray(parsed)) {
            persistentTaggedPersonnel = parsed;
          }
        }
      } catch (e) {}
    }

    function savePersistentTaggedForCamera(camId) {
      try {
        const id = camId || (currentAICamera ? currentAICamera.id : 'default');
        localStorage.setItem('loewix_tagged_' + id, JSON.stringify(persistentTaggedPersonnel));
      } catch (e) {}
    }

    async function initCOCOSSD() {
      if (cocoSSDModel || isCOCOSSDLoading) return;
      if (typeof cocoSsd === 'undefined' || typeof tf === 'undefined') {
        setTimeout(initCOCOSSD, 1000);
        return;
      }
      isCOCOSSDLoading = true;
      try {
        // Ensure TF.js backend is ready before loading any model
        await tf.ready();
        console.log('⚡ [AI Vision] TF.js backend ready:', tf.getBackend(), '| Version:', tf.version.tfjs);

        console.log('⚡ [AI Vision] Loading High-Accuracy COCO-SSD Human Surveillance Model (mobilenet_v2)...');
        cocoSSDModel = await cocoSsd.load({ base: 'mobilenet_v2' });
        console.log('✅ [AI Vision] COCO-SSD mobilenet_v2 Loaded Successfully!');
        const engineTag = document.getElementById('ai-engine-indicator');
        if (engineTag) engineTag.innerHTML = '<span class="status-indicator online"></span> Neural Vision: Dual FaceNet+ArcFace + COCO-SSD v2';
      } catch (errCoco) {
        console.warn('⚠️ [AI Vision] mobilenet_v2 failed:', errCoco.message, '| Trying lite_mobilenet_v2...');
        try {
          cocoSSDModel = await cocoSsd.load({ base: 'lite_mobilenet_v2' });
          console.log('✅ [AI Vision] COCO-SSD lite_mobilenet_v2 Loaded (fallback 1)!');
        } catch (eFb1) {
          console.warn('⚠️ [AI Vision] mobilenet_v2 failed:', eFb1.message, '| Trying mobilenet_v1...');
          try {
            cocoSSDModel = await cocoSsd.load({ base: 'mobilenet_v1' });
            console.log('✅ [AI Vision] COCO-SSD mobilenet_v1 Loaded (fallback 2)!');
          } catch (eFb2) {
            console.warn('⚠️ [AI Vision] mobilenet_v1 failed:', eFb2.message, '| Trying default...');
            try {
              cocoSSDModel = await cocoSsd.load();
              console.log('✅ [AI Vision] COCO-SSD default model Loaded (fallback 3)!');
            } catch (eDefault) {
              console.error('❌ [AI Vision] ALL COCO-SSD model bases failed!', eDefault);
            }
          }
        }
      } finally {
        isCOCOSSDLoading = false;
      }
    }

    async function detectSingleFaceHighAccuracy(input, minConfidence = 0.45) {
      if (typeof faceapi === 'undefined' || !faceAPIReady) return null;
      const useFullSSD = faceapi.nets.ssdMobilenetv1 && faceapi.nets.ssdMobilenetv1.isLoaded;
      const useFullLandmarks = faceapi.nets.faceLandmark68Net && faceapi.nets.faceLandmark68Net.isLoaded;
      const useTinyLandmarks = !useFullLandmarks;
      if (useFullSSD) {
        const det = await faceapi
          .detectSingleFace(input, new faceapi.SsdMobilenetv1Options({ minConfidence }))
          .withFaceLandmarks(useTinyLandmarks)
          .withFaceDescriptor();
        if (det) return det;
      }
      return await faceapi
        .detectSingleFace(input, new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: Math.max(0.3, minConfidence - 0.1) }))
        .withFaceLandmarks(useTinyLandmarks)
        .withFaceDescriptor();
    }

    async function detectAllFacesHighAccuracy(input, minConfidence = 0.45) {
      if (typeof faceapi === 'undefined' || !faceAPIReady) return [];
      const useFullSSD = faceapi.nets.ssdMobilenetv1 && faceapi.nets.ssdMobilenetv1.isLoaded;
      const useFullLandmarks = faceapi.nets.faceLandmark68Net && faceapi.nets.faceLandmark68Net.isLoaded;
      const useTinyLandmarks = !useFullLandmarks;
      if (useFullSSD) {
        return await faceapi
          .detectAllFaces(input, new faceapi.SsdMobilenetv1Options({ minConfidence }))
          .withFaceLandmarks(useTinyLandmarks)
          .withFaceDescriptors();
      }
      return await faceapi
        .detectAllFaces(input, new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: Math.max(0.35, minConfidence - 0.05) }))
        .withFaceLandmarks(useTinyLandmarks)
        .withFaceDescriptors();
    }

    function matchDescriptorWithMargin(descriptor, maxDist = 0.46, minMargin = 0.035) {
      if (!allRegisteredDescriptors || allRegisteredDescriptors.length === 0 || !descriptor) {
        return { label: 'unknown', distance: 1.0, secondDistance: 1.0 };
      }
      let bestLabel = 'unknown';
      let bestDist = 1.0;
      let secondDist = 1.0;

      for (const lfd of allRegisteredDescriptors) {
        let minForPerson = 1.0;
        for (const d of lfd.descriptors) {
          const dist = faceapi.euclideanDistance(descriptor, d);
          if (dist < minForPerson) minForPerson = dist;
        }
        if (minForPerson < bestDist) {
          secondDist = bestDist;
          bestDist = minForPerson;
          bestLabel = lfd.label;
        } else if (minForPerson < secondDist) {
          secondDist = minForPerson;
        }
      }

      if (bestDist > maxDist) {
        return { label: 'unknown', distance: bestDist, secondDistance: secondDist };
      }
      // Ambiguity protection when multiple identities are registered
      if (allRegisteredDescriptors.length > 1 && bestDist > 0.36 && (secondDist - bestDist) < minMargin) {
        return { label: 'unknown', distance: bestDist, secondDistance: secondDist, ambiguous: true };
      }
      return { label: bestLabel, distance: bestDist, secondDistance: secondDist };
    }

    async function buildFaceDescriptors(force = false) {
      if (!cachedAIFaces || cachedAIFaces.length === 0) {
        faceAPIFaceMatcher = null;
        allRegisteredDescriptors = [];
        return;
      }
      if (!faceAPIReady || !faceapi.nets.faceRecognitionNet || !faceapi.nets.faceRecognitionNet.isLoaded) {
        return;
      }

      try {
        const groupedByName = new Map();
        const addVec = (name, vec) => {
          if (!vec || vec.length !== 128) return;
          const key = name.trim();
          if (!groupedByName.has(key)) groupedByName.set(key, []);
          const arr = groupedByName.get(key);
          if (arr.length < 8) arr.push(vec instanceof Float32Array ? vec : new Float32Array(vec));
        };

        for (const face of cachedAIFaces) {
          const rawPhoto = face.photo_b64 || face.photo;
          let addedCount = 0;

          if (face.descriptor && Array.isArray(face.descriptor) && face.descriptor.length === 128) {
            addVec(face.name, face.descriptor);
            addedCount++;
          }
          if (face.descriptors && Array.isArray(face.descriptors)) {
            for (const d of face.descriptors) {
              if (Array.isArray(d) && d.length === 128) {
                addVec(face.name, d);
                addedCount++;
              }
            }
          }

          if (addedCount === 0 && rawPhoto) {
            try {
              const photoUrl = resolveFacePhotoUrl(rawPhoto, face.id);
              const img = await new Promise(resolve => {
                const el = new Image();
                el.crossOrigin = 'anonymous';
                el.onload = () => resolve(el);
                el.onerror = () => resolve(null);
                el.src = photoUrl;
              });
              if (img) {
                const detection = await detectSingleFaceHighAccuracy(img, 0.42);
                if (detection && detection.descriptor) {
                  addVec(face.name, detection.descriptor);
                }
              }
            } catch (errImg) {}
          }
        }

        const labeled = [];
        for (const [labelName, vecs] of groupedByName.entries()) {
          if (vecs.length > 0) {
            labeled.push(new faceapi.LabeledFaceDescriptors(labelName, vecs));
          }
        }

        if (labeled.length > 0) {
          allRegisteredDescriptors = labeled;
          faceAPIFaceMatcher = new faceapi.FaceMatcher(labeled, 0.50);
          console.log(`[FaceAPI] ✅ High-Accuracy Multi-Descriptor FaceMatcher built with ${labeled.length} identit(y/ies)`);
        }
      } catch (err) {
        console.warn('[FaceAPI] Build descriptors error:', err);
      }
    }

    async function loadAIFaceData(showToast = false) {
      try {
        const res = await fetch('api.php?action=get_ai_data&_t=' + Date.now(), { cache: 'no-store' });
        const data = await res.json();

        if (data) {
          if (data.faces) cachedAIFaces = data.faces || [];
          if (data.logs) cachedAILogs = data.logs || [];
          if (data.settings) {
            if (data.settings.auto_visitor_enabled !== undefined) {
              autoVisitorEnabled = Boolean(data.settings.auto_visitor_enabled);
            }
            if (data.settings.auto_visitor_cooldown_sec !== undefined) {
              autoVisitorCooldownSec = Math.max(1, parseInt(data.settings.auto_visitor_cooldown_sec, 10) || 5);
            }
            syncAutoVisitorControlsUI();
          }
          if (data.cameras && Array.isArray(data.cameras) && data.cameras.length > 0) {
            localCameras = data.cameras;
          }

          // Update Stats Metrics
          const facesEl = document.getElementById('ai-stat-faces');
          if (facesEl) facesEl.textContent = cachedAIFaces.length;

          const badgeEl = document.getElementById('ai-faces-count-badge');
          if (badgeEl) badgeEl.textContent = cachedAIFaces.length;

          const detEl = document.getElementById('ai-stat-detections');
          if (detEl) detEl.textContent = (data.stats && data.stats.total_detections_today !== undefined) ? data.stats.total_detections_today : (cachedAILogs.length || 0);

          const blEl = document.getElementById('ai-stat-blacklist');
          if (blEl) blEl.textContent = (data.stats && data.stats.blacklist_alerts) ? data.stats.blacklist_alerts : 0;

          const camEl = document.getElementById('ai-stat-cameras');
          if (camEl) camEl.textContent = (localCameras && localCameras.length) ? localCameras.length : 1;

          // Render Enrolled Faces Directory
          renderAIFacesGrid(cachedAIFaces);

          // Render Activity Log Stream (respect active date filter so browsing 'Kemarin' isn't overwritten)
          if (activeAILogDateFilter === 'live' || activeAILogDateFilter === 'today') {
            renderAIActivityLogs(cachedAILogs);
          }

          // Update all Camera Selectors & Visual Channel Grids
          updateAICameraLists();

          // Build/refresh biometric face matcher
          buildFaceDescriptors();

          if (showToast) {
            alert('✅ Data AI Face Recognition & Channel CCTV berhasil disinkronkan!');
          }
        }
      } catch (e) {
        console.error('Failed to load AI face data:', e);
      }
    }

    function updateAICameraLists() {
      try {
        populateAICameraSelector();
      } catch (e) {
        console.error('populateAICameraSelector error:', e);
      }
      try {
        renderAICameraPills();
      } catch (e) {
        console.error('renderAICameraPills error:', e);
      }
      try {
        renderAICameraGridCards();
      } catch (e) {
        console.error('renderAICameraGridCards error:', e);
      }
    }

    function populateAICameraSelector() {
      const select = document.getElementById('ai-camera-selector');
      if (!select) return;
      const currentVal = (currentAICamera && currentAICamera.id) ? String(currentAICamera.id) : (select.value || 'webcam');

      let opts = `<option value="webcam" ${currentVal === 'webcam' ? 'selected' : ''}>[LOCAL] Webcam Laptop</option>`;
      if (Array.isArray(localCameras) && localCameras.length > 0) {
        const { rooms } = getDistinctCameraRooms();
        const renderOpt = (cam, idx) => {
          const isSelected = String(cam.id) === currentVal ? 'selected' : '';
          const cityUpper = (cam.city || 'Lokal').toUpperCase();
          const isOnline = cam.status !== 'offline';
          const statusTag = isOnline ? 'LIVE' : 'OFF';
          const rm = getCameraRoomName(cam);
          const rmSuffix = rm ? ` · ${escapeHtml(rm)}` : '';
          return `<option value="${cam.id}" ${isSelected}>[${statusTag}] CH ${idx + 1} — ${escapeHtml(cam.title || 'Kamera ' + cam.id)} (${cityUpper}${rmSuffix})</option>`;
        };
        if (rooms.length > 0) {
          rooms.forEach(r => {
            opts += `<optgroup label="Ruangan: ${escapeHtml(r.name)} (${r.count} CH)">`;
            r.cameras.forEach((cam, i) => { opts += renderOpt(cam, r.indices[i]); });
            opts += '</optgroup>';
          });
          const unassigned = localCameras.map((c, idx) => ({ c, idx })).filter(x => !getCameraRoomName(x.c));
          if (unassigned.length > 0) {
            opts += '<optgroup label="Kamera Tanpa Ruangan">';
            unassigned.forEach(x => { opts += renderOpt(x.c, x.idx); });
            opts += '</optgroup>';
          }
        } else {
          localCameras.forEach((cam, idx) => { opts += renderOpt(cam, idx); });
        }
      }
      select.innerHTML = opts;
      select.value = currentVal;
    }

    function renderAICameraPills() {
      const bar = document.getElementById('ai-channel-quick-pills');
      if (!bar) return;

      const activeId = isMultiCamWallActive ? '__wall__' : ((currentAICamera && currentAICamera.id) ? String(currentAICamera.id) : 'webcam');
      const wallBtn = document.getElementById('btn-toggle-multicam-wall');
      if (wallBtn) wallBtn.classList.toggle('active', Boolean(isMultiCamWallActive && (!activeWallRoomFilter || activeWallRoomFilter === 'all')));

      let html = `
        <button type="button" class="ai-nvr-btn ${activeId === 'webcam' ? 'active' : ''}" onclick="startAIWebcamLive()" title="Live Webcam Laptop">
          <i class="fas fa-camera" style="font-size: 0.68rem;"></i> Webcam
        </button>
      `;

      const renderCamBtn = (cam, idx) => {
        const isActive = String(cam.id) === activeId;
        const isOnline = cam.status !== 'offline';
        const statusDot = isActive ? '#FFFFFF' : (isOnline ? '#18A957' : '#E53935');
        const rm = getCameraRoomName(cam);
        const titleAttr = rm ? `[${rm}] ${cam.title || ''}` : (cam.title || '');
        return `
          <button type="button" class="ai-nvr-btn ${isActive ? 'active' : ''}" onclick="changeAICamera(${cam.id})" title="${escapeHtml(titleAttr)}">
            <span class="status-dot" style="background: ${statusDot};"></span>
            CH ${idx + 1}
          </button>
        `;
      };

      if (Array.isArray(localCameras) && localCameras.length > 0) {
        const { rooms } = getDistinctCameraRooms();
        if (rooms.length > 0) {
          rooms.forEach(r => {
            const safeJs = escapeHtml(r.name).replace(/'/g, "\'");
            const isRoomWallActive = isMultiCamWallActive && activeWallRoomFilter.toLowerCase() === r.name.toLowerCase();
            html += `<div class="ai-channel-room-group">
              <button type="button" class="ai-channel-room-tag ${isRoomWallActive ? 'active' : ''}" onclick="startMultiCamWall('${safeJs}')" title="Buka AI Wall khusus ruangan ${escapeHtml(r.name)} (${r.count} kamera)">
                <i class="fas fa-door-open" style="font-size:0.62rem;"></i> ${escapeHtml(r.name)}
              </button>
              ${r.cameras.map((cam, i) => renderCamBtn(cam, r.indices[i])).join('')}
            </div>`;
          });
          localCameras.forEach((cam, idx) => {
            if (!getCameraRoomName(cam)) {
              html += renderCamBtn(cam, idx);
            }
          });
        } else {
          localCameras.forEach((cam, idx) => {
            html += renderCamBtn(cam, idx);
          });
        }
      }

      bar.innerHTML = html;
    }

    function renderAICameraGridCards() {
      const grid = document.getElementById('ai-cctv-channels-grid');
      const badge = document.getElementById('ai-cctv-count-badge');
      if (!grid) return;

      if (badge) badge.textContent = `${(localCameras || []).length} Kamera`;

      if (!localCameras || localCameras.length === 0) {
        grid.innerHTML = `
          <div style="grid-column: 1 / -1; text-align: center; padding: 2rem 1rem; color: var(--text-muted);">
            <i class="fas fa-video-slash mb-2" style="font-size: 1.5rem;"></i>
            <div>Belum ada kamera CCTV lokal terdaftar.</div>
          </div>
        `;
        return;
      }

      const activeId = isMultiCamWallActive ? '__wall__' : ((currentAICamera && currentAICamera.id) ? String(currentAICamera.id) : 'webcam');
      const wallBtn = document.getElementById('btn-toggle-multicam-wall');
      if (wallBtn) wallBtn.classList.toggle('active', Boolean(isMultiCamWallActive));

      grid.innerHTML = localCameras.map((cam, idx) => {
        const isActive = String(cam.id) === activeId;
        const isOnline = cam.status !== 'offline';
        const cityUpper = (cam.city || 'Lokal').toUpperCase();
        const connType = (cam.connection_type || 'rtsp').toUpperCase();
        const chCode = 'CH-' + String(idx + 1).padStart(2, '0');
        const camRoom = getCameraRoomName(cam);
        const roomChip = camRoom
          ? `<span class="room-badge-tag" style="margin-left: 0.25rem;"><i class="fas fa-door-open"></i> ${escapeHtml(camRoom)}</span>`
          : '';

        return `
          <div class="ai-cctv-card ${isActive ? 'active' : ''}">
            <div>
              <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.3rem; flex-wrap: wrap; margin-bottom: 0.45rem;">
                <span style="display:inline-flex; align-items:center; flex-wrap:wrap; gap:0.2rem;">
                  <span class="camera-ch-code font-mono">${chCode} &bull; ${connType}</span>
                  ${roomChip}
                </span>
                <span style="display: inline-flex; align-items: center; gap: 0.35rem; font-family: var(--font-mono); font-size: 0.66rem; font-weight: 600; color: ${isOnline ? '#4AD984' : '#F26E6B'};">
                  <span class="status-indicator ${isOnline ? 'online' : 'offline'}"></span>
                  ${isOnline ? 'ONLINE' : 'OFFLINE'}
                </span>
              </div>

              <div style="font-weight: 600; color: var(--text-main); font-size: 0.88rem; margin-bottom: 0.2rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;" title="${escapeHtml(cam.title || '')}">
                ${escapeHtml(cam.title || 'Kamera ' + cam.id)}
              </div>

              <div style="font-size: 0.72rem; color: var(--text-secondary); display: flex; align-items: center; gap: 0.4rem;">
                <i class="fas fa-map-marker-alt text-muted" style="font-size: 0.68rem;"></i>
                <span>${cityUpper}</span>
                ${cam.channel ? `<span class="font-mono">&bull; DVR CH ${cam.channel}</span>` : ''}
              </div>
            </div>

            <button type="button" class="btn ${isActive ? 'btn-primary' : 'btn-outline'} btn-sm" onclick="changeAICamera(${cam.id}); document.getElementById('ai-screen-box').scrollIntoView({behavior: 'smooth', block: 'center'});" style="width: 100%;">
              <i class="fas ${isActive ? 'fa-check' : 'fa-crosshairs'}"></i>
              ${isActive ? 'Aktif Di-Scan AI' : 'Scan AI Channel Ini'}
            </button>
          </div>
        `;
      }).join('');
    }

    function renderAIFacesGrid(faces) {
      const grid = document.getElementById('ai-faces-grid-container');
      if (!grid) return;

      if (!faces || faces.length === 0) {
        grid.innerHTML = `
          <div style="grid-column: 1 / -1; text-align: center; padding: 2.5rem 1.5rem; color: var(--text-muted);">
            <i class="fas fa-user-slash mb-2" style="font-size: 1.5rem;"></i>
            <h4 style="color: var(--text-main); font-size: 0.95rem; margin-bottom: 0.3rem;">Belum Ada Wajah Terdaftar</h4>
            <p style="font-size: 0.8rem; max-width: 380px; margin: 0 auto 1rem; color: var(--text-secondary);">Klik tombol <strong>Daftarkan Wajah Baru</strong> untuk memindai wajah via webcam atau upload foto.</p>
            <button class="btn btn-primary btn-sm" onclick="openEnrollFaceModal()">
              <i class="fas fa-user-plus"></i> Daftarkan Wajah Baru
            </button>
          </div>
        `;
        return;
      }

      grid.innerHTML = faces.map(f => {
        const photoUrl = resolveFacePhotoUrl(f.photo_b64 || f.photo, f.id);
        const cat = (f.category || '').toLowerCase();
        const isVIP = cat === 'vip';
        const isBlacklist = cat === 'blacklist';
        const badgeCls = isVIP ? 'badge-vip' : (isBlacklist ? 'badge-blacklist' : 'badge-employee');
        const badgeLabel = isVIP ? 'VIP' : (isBlacklist ? 'BLACKLIST' : (f.category || 'STAFF').toUpperCase());

        return `
          <div class="ai-face-card">
            <span title="Database Face ID" class="font-mono" style="position: absolute; top: 8px; left: 8px; background: var(--bg-inset); border: 1px solid var(--border-color); color: var(--text-muted); border-radius: 3px; padding: 1px 6px; font-size: 0.64rem; font-weight: 600;">
              ID #${escapeHtml(String(f.id || '?'))}
            </span>
            <button type="button" onclick="deleteAIFace(${f.id}, '${escapeHtml(f.name)}')" title="Hapus Profil Wajah" aria-label="Hapus Profil" class="btn btn-danger-outline btn-sm btn-icon-only" style="position: absolute; top: 7px; right: 7px; min-block-size: 24px; min-inline-size: 24px; padding: 0; font-size: 0.68rem;">
              <i class="fas fa-trash-alt"></i>
            </button>
            <img class="ai-face-avatar" src="${escapeHtml(photoUrl)}" alt="${escapeHtml(f.name)}" onerror="this.src='${ASSETS_BASE}/image/icon.png'">
            <div style="font-weight: 600; color: var(--text-main); font-size: 0.9rem; margin-bottom: 0.15rem;">${escapeHtml(f.name)}</div>
            <div style="font-size: 0.74rem; color: var(--text-secondary); margin-bottom: 0.55rem;">${escapeHtml(f.role_title || f.role || 'Staff')}</div>
            <div style="display: flex; align-items: center; justify-content: center; gap: 0.35rem; flex-wrap: wrap;">
              <span class="badge-cat ${badgeCls}">${badgeLabel}</span>
              <span class="badge-cat badge-stranger">Dual 512D+128D</span>
            </div>
          </div>
        `;
      }).join('');
    }

    function filterAIFaces(query) {
      const q = (query || '').toLowerCase().trim();
      if (!q) {
        renderAIFacesGrid(cachedAIFaces);
        return;
      }
      const filtered = cachedAIFaces.filter(f => 
        (f.name || '').toLowerCase().includes(q) || 
        (f.role_title || f.role || '').toLowerCase().includes(q) ||
        (f.category || '').toLowerCase().includes(q)
      );
      renderAIFacesGrid(filtered);
    }

    let activeAILogDateFilter = 'live';

    function getLocalIsoDate(dateObj = new Date()) {
      const y = dateObj.getFullYear();
      const m = String(dateObj.getMonth() + 1).padStart(2, '0');
      const d = String(dateObj.getDate()).padStart(2, '0');
      return `${y}-${m}-${d}`;
    }

    function getLocalIsoNow(dateObj = new Date()) {
      const hh = String(dateObj.getHours()).padStart(2, '0');
      const mm = String(dateObj.getMinutes()).padStart(2, '0');
      const ss = String(dateObj.getSeconds()).padStart(2, '0');
      return `${getLocalIsoDate(dateObj)} ${hh}:${mm}:${ss}`;
    }

    function formatAILogDateTime(rawTs, rawDate, rawTime) {
      const pad2 = n => String(n).padStart(2, '0');
      const ts = String(rawTs || '').trim();
      const dRaw = String(rawDate || '').trim();
      const tRaw = String(rawTime || '').trim();

      // Case 1: Full ISO datetime "YYYY-MM-DD HH:MM:SS"
      const isoMatch = ts.match(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2})[:.](\d{2})(?:[:.](\d{2}))?/);
      if (isoMatch) {
        const [, y, m, d, hh, mm, ss] = isoMatch;
        return `${d}/${m}/${y} · ${hh}:${mm}:${ss || '00'}`;
      }

      // Case 2: Separate date ("YYYY-MM-DD") + time ("HH:MM:SS" or "HH.MM.SS")
      const dateIso = dRaw.match(/^(\d{4})-(\d{2})-(\d{2})/);
      const timeMatch = (tRaw || ts).match(/(\d{1,2})[:.](\d{2})(?:[:.](\d{2}))?/);
      if (dateIso && timeMatch) {
        const [, y, m, d] = dateIso;
        return `${d}/${m}/${y} · ${pad2(timeMatch[1])}:${timeMatch[2]}:${timeMatch[3] || '00'}`;
      }

      // Case 3: Time-only string -> prepend today's local date
      if (timeMatch) {
        const now = new Date();
        return `${pad2(now.getDate())}/${pad2(now.getMonth() + 1)}/${now.getFullYear()} · ${pad2(timeMatch[1])}:${timeMatch[2]}:${timeMatch[3] || '00'}`;
      }

      if (dateIso) {
        return `${dateIso[3]}/${dateIso[2]}/${dateIso[1]}`;
      }
      return ts || 'Baru Saja';
    }

    async function onAILogDateFilterChange(mode) {
      activeAILogDateFilter = mode || 'live';
      const cont = document.getElementById('ai-activity-log-container');

      if (activeAILogDateFilter === 'live') {
        renderAIActivityLogs(cachedAILogs);
        return;
      }

      if (cont) {
        cont.innerHTML = `
          <div style="text-align: center; padding: 2.2rem 1rem; color: var(--text-muted); font-size: 0.8rem;">
            <i class="fas fa-spinner fa-spin mb-2" style="font-size: 1.2rem;"></i>
            <div>Memuat riwayat log ${activeAILogDateFilter === 'yesterday' ? 'kemarin' : (activeAILogDateFilter === 'today' ? 'hari ini' : '7 hari terakhir')}...</div>
          </div>
        `;
      }

      try {
        const fd = new FormData();
        fd.append('keyword', '');
        fd.append('category', 'all');
        fd.append('date_filter', activeAILogDateFilter);
        fd.append('room', '');
        fd.append('camera_id', '0');

        const res = await fetch('api.php?action=search_visitors&_t=' + Date.now(), {
          method: 'POST',
          body: fd
        });
        const data = await res.json();
        const serverLogs = (data && data.success && Array.isArray(data.logs)) ? data.logs : [];
        renderAIActivityLogs(serverLogs, { isFilteredHistory: true });
      } catch (err) {
        console.error('onAILogDateFilterChange error:', err);
        renderAIActivityLogs(cachedAILogs);
      }
    }

    function openAnalyticsFromLog() {
      const logFilter = document.getElementById('ai-log-date-filter')?.value || 'live';
      const mapped = (logFilter === 'live') ? 'today' : logFilter;
      if (typeof switchMainTab === 'function') {
        switchMainTab('analytics');
      }
      setTimeout(() => {
        const dateSel = document.getElementById('investigation-date-select');
        if (dateSel) {
          dateSel.value = mapped;
        }
        if (typeof executeVisitorSearch === 'function') {
          executeVisitorSearch();
        }
      }, 280);
    }

    function renderAIActivityLogs(logs, opts = {}) {
      const cont = document.getElementById('ai-activity-log-container');
      if (!cont) return;

      let displayLogs = Array.isArray(logs) ? logs : [];
      if (!opts.isFilteredHistory && activeAILogDateFilter === 'today') {
        const todayIso = getLocalIsoDate();
        displayLogs = displayLogs.filter(item => {
          const itemDate = String(item.date || '').slice(0, 10) || String(item.timestamp || '').slice(0, 10);
          return !itemDate || itemDate === todayIso;
        });
      }

      if (!displayLogs || displayLogs.length === 0) {
        const emptyMsg = activeAILogDateFilter === 'yesterday'
          ? 'Belum ada log deteksi tersimpan untuk kemarin.'
          : (activeAILogDateFilter === 'last_7_days'
            ? 'Belum ada log deteksi dalam 7 hari terakhir.'
            : 'Menunggu deteksi wajah di kamera...');
        cont.innerHTML = `
          <div style="text-align: center; padding: 2.5rem 1rem; color: var(--text-muted); font-size: 0.8rem;">
            <i class="fas fa-satellite-dish mb-2" style="font-size: 1.3rem;"></i>
            <div>${emptyMsg}</div>
          </div>
        `;
        return;
      }

      const maxRows = opts.isFilteredHistory ? 100 : 40;
      cont.innerHTML = displayLogs.slice(0, maxRows).map(item => {
        const cat = (item.category || '').toLowerCase();
        const rawLabel = String(item.label || 'Wajah Terdeteksi');
        const camTitle = String(item.camera_title || '').trim();
        const displayLabel = (camTitle && !rawLabel.startsWith('[') && !rawLabel.toLowerCase().includes(camTitle.toLowerCase()))
          ? `[${camTitle}] ${rawLabel}`
          : rawLabel;
        const lblUpper = displayLabel.toUpperCase();
        const isVIP = cat === 'vip' || lblUpper.includes('VIP');
        const isBlacklist = cat === 'blacklist' || lblUpper.includes('BLACKLIST');
        const isAutoVis = /^VIS-\d+/i.test(rawLabel.toUpperCase()) || lblUpper.includes('VIS-') || lblUpper.includes('[AUTO-ID]') || cat === 'stranger';
        const isStranger = isAutoVis || lblUpper.includes('STRANGER') || lblUpper.includes('PENGUNJUNG') || lblUpper.includes('ORANG');
        const badgeCls = isBlacklist ? 'badge-blacklist' : (isVIP ? 'badge-vip' : (isStranger ? 'badge-stranger' : 'badge-employee'));
        const accentColor = isBlacklist ? '#E53935' : (isVIP ? '#E09600' : (isAutoVis ? '#F59E0B' : (isStranger ? '#6E7787' : '#2F7CF6')));
        const badgeLabel = isBlacklist ? 'WASPADA' : (isVIP ? 'VIP' : (isAutoVis ? 'AUTO-ID' : (isStranger ? 'PENGUNJUNG' : 'TERVERIFIKASI')));
        const simVal = item.confidence ? (Math.round(item.confidence) + '% Confidence') : 'Biometric Match';
        const dateTimeStr = formatAILogDateTime(item.timestamp, item.date, item.time);
        let snapSrc = '';
        if (item.snapshot && String(item.snapshot).trim() !== '') {
          const rawSnap = String(item.snapshot).trim();
          snapSrc = (rawSnap.startsWith('data:') || rawSnap.startsWith('http://') || rawSnap.startsWith('https://') || rawSnap.startsWith('/') || rawSnap.startsWith('../'))
            ? rawSnap
            : ('../' + rawSnap.replace(/^\.?\//, ''));
        }

        return `
          <div class="ai-activity-item" style="border-left: 2px solid ${accentColor};">
            <div style="width: 40px; height: 40px; border-radius: 4px; overflow: hidden; background: var(--bg-inset); border: 1px solid var(--border-strong); flex-shrink: 0;">
              ${snapSrc ? `<img src="${escapeHtml(snapSrc)}" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.parentElement.innerHTML='<div style=\\'width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:var(--text-muted);\\'><i class=\\'fas fa-user\\'></i></div>'">` : `<div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; color: var(--text-muted);"><i class="fas fa-user"></i></div>`}
            </div>
            <div style="flex: 1; min-width: 0;">
              <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.45rem; margin-bottom: 0.15rem;">
                <strong style="color: var(--text-main); font-size: 0.82rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${escapeHtml(displayLabel)}</strong>
                <span class="badge-cat ${badgeCls}">${badgeLabel}</span>
              </div>
              <div class="font-mono tabular" style="display: flex; align-items: center; justify-content: space-between; gap: 0.4rem; font-size: 0.68rem; color: var(--text-muted);">
                <span>${simVal}</span>
                <span style="white-space: nowrap;">${escapeHtml(dateTimeStr)}</span>
              </div>
            </div>
          </div>
        `;
      }).join('');
    }

    function appendRealtimeAILog(name, category, confidence, snapshot, customTimestamp = null) {
      const fullTs = customTimestamp || getLocalIsoNow();
      const logItem = {
        id: Date.now(),
        label: name,
        category: category,
        confidence: confidence || 97.4,
        snapshot: snapshot || '',
        timestamp: fullTs,
        date: String(fullTs).slice(0, 10)
      };
      cachedAILogs.unshift(logItem);
      if (cachedAILogs.length > 200) cachedAILogs.pop();
      if (activeAILogDateFilter === 'live' || activeAILogDateFilter === 'today') {
        renderAIActivityLogs(cachedAILogs);
      }

      // Increment stat count
      const detEl = document.getElementById('ai-stat-detections');
      if (detEl) detEl.textContent = parseInt(detEl.textContent || '0') + 1;

      // Play beep if audio enabled
      if (isAISoundEnabled) {
        playAIAudioBeep();
      }

      // Show HUD banner
      showAIHUDBanner(name, category, confidence);
    }

    function playAIAudioBeep() {
      try {
        const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        osc.type = 'sine';
        osc.frequency.setValueAtTime(880, audioCtx.currentTime);
        osc.frequency.exponentialRampToValueAtTime(440, audioCtx.currentTime + 0.25);
        gain.gain.setValueAtTime(0.15, audioCtx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.01, audioCtx.currentTime + 0.25);
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        osc.start();
        osc.stop(audioCtx.currentTime + 0.25);
      } catch (e) {}
    }

    function showAIHUDBanner(name, category, confidence) {
      const banner = document.getElementById('ai-hud-banner');
      if (!banner) return;
      const cat = (category || '').toLowerCase();
      const isVIP = cat === 'vip';
      const isEmployee = cat === 'employee';
      const isBlacklist = cat === 'blacklist';
      const isStranger = (name || '').toUpperCase().includes('STRANGER');

      const bannerColor = isVIP ? '#E09600' : (isEmployee ? '#2F7CF6' : (isBlacklist ? '#E53935' : '#6E7787'));
      const bannerBgBadge = isVIP ? 'rgba(224, 150, 0, 0.16)' : (isEmployee ? 'rgba(47, 124, 246, 0.16)' : (isBlacklist ? 'rgba(229, 57, 53, 0.16)' : 'rgba(110, 119, 135, 0.2)'));

      banner.style.borderLeftColor = bannerColor;
      const iconEl = document.getElementById('ai-hud-icon');
      if (iconEl) {
        iconEl.style.color = bannerColor;
        iconEl.style.background = bannerBgBadge;
        iconEl.innerHTML = isVIP ? '<i class="fas fa-crown"></i>' : (isEmployee ? '<i class="fas fa-id-badge"></i>' : (isBlacklist ? '<i class="fas fa-exclamation-triangle"></i>' : '<i class="fas fa-user"></i>'));
      }

      document.getElementById('ai-hud-name').textContent = name;
      const badgeElem = document.getElementById('ai-hud-badge');
      if (badgeElem) {
        badgeElem.className = 'badge-cat ' + (isVIP ? 'badge-vip' : (isEmployee ? 'badge-employee' : (isBlacklist ? 'badge-blacklist' : 'badge-stranger')));
        badgeElem.textContent = isVIP ? 'VIP' : (isEmployee ? 'KARYAWAN' : (isBlacklist ? 'BLACKLIST' : (isStranger ? 'STRANGER' : 'PENGUNJUNG')));
      }
      const subElem = document.getElementById('ai-hud-sub');
      if (subElem) {
        if (isEmployee) {
          subElem.textContent = `${Math.round(confidence)}% Terverifikasi • Staff / Karyawan Resmi`;
        } else if (isVIP) {
          subElem.textContent = `${Math.round(confidence)}% Biometric Match • Direksi / VIP Terdaftar`;
        } else if (isBlacklist) {
          subElem.textContent = `PERINGATAN • Masuk Daftar Waspada`;
        } else {
          subElem.textContent = `${Math.round(confidence)}% Akurasi Deteksi • Terpantau CCTV`;
        }
      }

      banner.style.display = 'flex';
      setTimeout(() => {
        banner.style.display = 'none';
      }, 3500);
    }

    // =========================================================================
    // LIVE CCTV MICROPHONE AUDIO CONTROLS (WEBRTC + HLS + FULLSCREEN + MODAL)
    // =========================================================================
    let isCCTVAudioEnabled = false;
    let cctvAudioVolume = 0.85;

    function updateCCTVAudioUI() {
      const btn = document.getElementById('btn-toggle-cctv-audio');
      const icon = document.getElementById('cctv-audio-icon');
      const lbl = document.getElementById('cctv-audio-label');
      const vol = document.getElementById('cctv-audio-volume');

      const fsBtn = document.getElementById('btn-fs-cctv-audio');
      const fsIcon = document.getElementById('fs-audio-icon');
      const fsLbl = document.getElementById('fs-audio-label');
      const fsVol = document.getElementById('fs-audio-volume');

      const volPct = Math.round(cctvAudioVolume * 100);
      if (vol) { vol.value = volPct; vol.style.display = isCCTVAudioEnabled ? 'inline-block' : 'none'; }
      if (fsVol) { fsVol.value = volPct; fsVol.style.display = isCCTVAudioEnabled ? 'inline-block' : 'none'; }

      if (isCCTVAudioEnabled) {
        if (btn) btn.classList.add('active');
        if (icon) icon.className = 'fas fa-volume-up';
        if (lbl) lbl.textContent = `Audio CCTV: ON (${volPct}%)`;

        if (fsBtn) fsBtn.style.color = '#4AD984';
        if (fsIcon) { fsIcon.className = 'fas fa-volume-up'; fsIcon.style.color = '#18A957'; }
        if (fsLbl) fsLbl.textContent = `Suara CCTV: ON`;
      } else {
        if (btn) btn.classList.remove('active');
        if (icon) icon.className = 'fas fa-volume-mute';
        if (lbl) lbl.textContent = 'Audio CCTV: OFF';

        if (fsBtn) fsBtn.style.color = '#9CA5B4';
        if (fsIcon) { fsIcon.className = 'fas fa-volume-mute'; fsIcon.style.color = '#6E7787'; }
        if (fsLbl) fsLbl.textContent = 'Suara CCTV: OFF';
      }
    }

    function applyCCTVAudioToVideo(videoEl) {
      if (!videoEl) return;
      if (videoEl.id === 'ai-video-player') {
        const isWebcam = (currentAICamera && currentAICamera.id === 'webcam');
        videoEl.volume = cctvAudioVolume;
        videoEl.muted = isWebcam ? true : !isCCTVAudioEnabled;
        if (!videoEl.muted) {
          videoEl.play().catch(() => {});
        }
      }
    }

    function toggleCCTVAudio() {
      const video = document.getElementById('ai-video-player');
      if (currentAICamera && currentAICamera.id === 'webcam') {
        alert('Mode Webcam Laptop otomatis mute agar tidak feedback. Pilih CH 1 atau CH 2 untuk mendengarkan audio CCTV.');
        return;
      }
      isCCTVAudioEnabled = !isCCTVAudioEnabled;
      if (video) {
        video.volume = cctvAudioVolume;
        video.muted = !isCCTVAudioEnabled;
        if (isCCTVAudioEnabled) {
          video.play().catch(err => console.warn('Audio playback notice:', err));
          const hasAudioTrack = video.srcObject && typeof video.srcObject.getAudioTracks === 'function'
            ? video.srcObject.getAudioTracks().length > 0
            : true;
          if (!hasAudioTrack) {
            showAIHUDBanner('Kamera ini tidak mengirim track audio', 'guest', 100);
          } else {
            showAIHUDBanner('Audio Mikrofon CCTV AKTIF', 'employee', 100);
          }
        }
      }
      updateCCTVAudioUI();
    }

    function setCCTVAudioVolume(val) {
      const num = Math.max(0, Math.min(100, Number(val) || 0));
      cctvAudioVolume = num / 100;
      const video = document.getElementById('ai-video-player');
      if (video) {
        video.volume = cctvAudioVolume;
        if (num === 0) {
          isCCTVAudioEnabled = false;
          video.muted = true;
        } else if (!isCCTVAudioEnabled) {
          isCCTVAudioEnabled = true;
          video.muted = false;
          video.play().catch(() => {});
        }
      }
      updateCCTVAudioUI();
    }

    function toggleModalCCTVAudio() {
      const video = document.getElementById('live-video-player');
      if (!video) return;
      video.muted = !video.muted;
      video.volume = cctvAudioVolume;
      if (!video.muted) video.play().catch(() => {});
      const btn = document.getElementById('btn-modal-cctv-audio');
      const icon = document.getElementById('modal-audio-icon');
      const lbl = document.getElementById('modal-audio-label');
      if (btn) btn.className = video.muted ? 'btn btn-secondary btn-sm' : 'btn btn-success btn-sm';
      if (icon) icon.className = video.muted ? 'fas fa-volume-mute mr-1' : 'fas fa-volume-up mr-1';
      if (lbl) lbl.textContent = video.muted ? 'Audio CCTV: OFF' : 'Audio CCTV: ON';
    }

    window.toggleCCTVAudio = toggleCCTVAudio;
    window.setCCTVAudioVolume = setCCTVAudioVolume;
    window.toggleModalCCTVAudio = toggleModalCCTVAudio;

    function toggleAISoundAlertManual() {
      isAISoundEnabled = !isAISoundEnabled;
      const btn = document.getElementById('btn-toggle-sound');
      if (btn) {
        if (isAISoundEnabled) {
          btn.classList.add('active');
          btn.innerHTML = '<i class="fas fa-bell" id="ai-sound-icon"></i> Beep';
        } else {
          btn.classList.remove('active');
          btn.innerHTML = '<i class="fas fa-bell-slash" id="ai-sound-icon"></i> Beep Off';
        }
      }
    }

    function toggleAISoundAlert(checked) {
      isAISoundEnabled = Boolean(checked);
    }

    function toggleAIAutoScan() {
      isAutoScanActive = !isAutoScanActive;
      const btn = document.getElementById('btn-toggle-autoscan');
      if (btn) {
        if (isAutoScanActive) {
          btn.classList.add('active');
          btn.innerHTML = '<i class="fas fa-bolt mr-1"></i> Auto-Scan: AKTIF';
        } else {
          btn.classList.remove('active');
          btn.innerHTML = '<i class="fas fa-pause mr-1"></i> Auto-Scan: JEDA';
        }
      }
    }

    function updateClothingColorUI() {
      const btn = document.getElementById('btn-toggle-clothing-color');
      const lbl = document.getElementById('clothing-color-label');
      if (btn) {
        btn.classList.toggle('active', isClothingColorEnabled);
        btn.setAttribute('aria-pressed', isClothingColorEnabled ? 'true' : 'false');
      }
      if (lbl) {
        lbl.textContent = isClothingColorEnabled ? 'Warna Baju: ON' : 'Warna Baju: OFF';
      }
    }

    function toggleClothingColorDetection() {
      isClothingColorEnabled = !isClothingColorEnabled;
      try {
        localStorage.setItem(CLOTHING_COLOR_STORAGE_KEY, isClothingColorEnabled ? '1' : '0');
      } catch (e) {}
      if (!isClothingColorEnabled && Array.isArray(activeHumanEntities)) {
        activeHumanEntities.forEach(ent => {
          ent.clothing = null;
          ent._clothingHistory = [];
        });
      }
      updateClothingColorUI();
      if (typeof updateActivePersonsBar === 'function') {
        updateActivePersonsBar();
      }
      showAIHUDBanner(
        isClothingColorEnabled ? 'Deteksi Warna Baju: AKTIF' : 'Deteksi Warna Baju: NONAKTIF',
        isClothingColorEnabled ? 'employee' : 'guest',
        100
      );
    }

    window.toggleClothingColorDetection = toggleClothingColorDetection;

    // Face-Only Bounding Box Mode (default ON): draws crisp Huawei IVS reticle tightly around the face/head
    // while keeping internal full-body coords intact for floor-contact Tripwire & DORI distance measurement!
    const FACE_BOX_ONLY_STORAGE_KEY = 'loewix_face_box_only';
    let isFaceBoxOnlyMode = true;
    try {
      const savedFb = localStorage.getItem(FACE_BOX_ONLY_STORAGE_KEY);
      if (savedFb === '0') isFaceBoxOnlyMode = false;
    } catch (e) {}

    function updateFaceBoxOnlyUI() {
      const btn = document.getElementById('btn-toggle-facebox');
      const lbl = document.getElementById('facebox-only-label');
      if (btn) {
        btn.classList.toggle('active', isFaceBoxOnlyMode);
        btn.setAttribute('aria-pressed', isFaceBoxOnlyMode ? 'true' : 'false');
      }
      if (lbl) {
        lbl.textContent = isFaceBoxOnlyMode ? 'Fokus Wajah: ON' : 'Fokus Wajah: OFF';
      }
    }

    function toggleFaceBoxOnlyMode() {
      isFaceBoxOnlyMode = !isFaceBoxOnlyMode;
      try {
        localStorage.setItem(FACE_BOX_ONLY_STORAGE_KEY, isFaceBoxOnlyMode ? '1' : '0');
      } catch (e) {}
      updateFaceBoxOnlyUI();
      if (typeof _patrolLatestCameras === 'object' && _patrolLatestCameras && typeof drawWallTileOverlay === 'function') {
        Object.keys(_patrolLatestCameras).forEach(cid => drawWallTileOverlay(cid, _patrolLatestCameras[cid]));
      }
      showAIHUDBanner(
        isFaceBoxOnlyMode ? 'Mode Kotak: Fokus Wajah Saja' : 'Mode Kotak: Seluruh Badan',
        'employee',
        100
      );
    }

    window.toggleFaceBoxOnlyMode = toggleFaceBoxOnlyMode;

    const VIDEO_SHARPEN_STORAGE_KEY = 'loewix_video_sharpen_v2';
    let isVideoSharpenEnabled = false;
    try {
      const savedSh = localStorage.getItem(VIDEO_SHARPEN_STORAGE_KEY);
      if (savedSh === '1') isVideoSharpenEnabled = true;
    } catch (e) {}

    function updateVideoSharpenUI() {
      const btn = document.getElementById('btn-toggle-sharpen');
      const lbl = document.getElementById('video-sharpen-label');
      const vid = document.getElementById('ai-video-player');
      if (btn) {
        btn.classList.toggle('active', isVideoSharpenEnabled);
        btn.setAttribute('aria-pressed', isVideoSharpenEnabled ? 'true' : 'false');
      }
      if (lbl) lbl.textContent = isVideoSharpenEnabled ? 'Pertajam: ON' : 'Pertajam: OFF';
      // Never apply SVG feConvolveMatrix url(#...) to <video>: Chromium demotes video out of
      // native Retina hardware overlay into a lower-res linearRGB buffer, causing blur + halo ringing.
      if (vid) vid.style.filter = isVideoSharpenEnabled ? 'contrast(1.06) brightness(1.02) saturate(1.04)' : '';
    }

    function toggleVideoSharpen() {
      isVideoSharpenEnabled = !isVideoSharpenEnabled;
      try { localStorage.setItem(VIDEO_SHARPEN_STORAGE_KEY, isVideoSharpenEnabled ? '1' : '0'); } catch (e) {}
      updateVideoSharpenUI();
      showAIHUDBanner(isVideoSharpenEnabled ? 'Pertajam Video AI: AKTIF' : 'Pertajam Video AI: NONAKTIF', 'employee', 100);
    }
    window.toggleVideoSharpen = toggleVideoSharpen;

    // Anchor exact face size (px, NEVER scaled by fluctuating body width!) and offset relative to body box
    // AT THE EXACT CAPTURE MOMENT (snapBodyRect) so walking/opening arms never drifts or bloats the face box!
    function updateEntityFaceRelBox(ent, fx, fy, fw, fh, nowTs, snapBodyRect) {
      if (!ent || !ent.w || !ent.h || fw < 8 || fh < 8) return;
      const refX = (snapBodyRect && snapBodyRect.x !== undefined) ? snapBodyRect.x : (ent.targetX !== undefined ? ent.targetX : ent.x);
      const refY = (snapBodyRect && snapBodyRect.y !== undefined) ? snapBodyRect.y : (ent.targetY !== undefined ? ent.targetY : ent.y);
      const refW = Math.max(1, (snapBodyRect && snapBodyRect.w) ? snapBodyRect.w : (ent.targetW !== undefined ? ent.targetW : ent.w));
      const refH = Math.max(1, (snapBodyRect && snapBodyRect.h) ? snapBodyRect.h : (ent.targetH !== undefined ? ent.targetH : ent.h));
      const faceCx = fx + fw * 0.5;
      const faceCy = fy + fh * 0.5;
      const dxFromCenter = faceCx - (refX + refW * 0.5);
      const dyFromTop = faceCy - refY;
      // Sanity guard: keep face box inside/near the tracked person's upper body
      if (Math.abs(dxFromCenter) > refW * 0.65 || dyFromTop < -fh * 0.6 || dyFromTop > refH * 0.72) return;
      // Normalize portrait proportion so a flat/tall detection never stretches down onto the chest
      const cleanW = Math.max(20, Math.min(130, fw));
      const cleanH = Math.max(cleanW * 0.96, Math.min(cleanW * 1.38, fh));
      if (ent._faceRelBox && (nowTs - (ent._faceBoxAt || 0)) < 2200) {
        const a = 0.68;
        ent._faceRelBox.dxC = ent._faceRelBox.dxC * (1 - a) + dxFromCenter * a;
        ent._faceRelBox.dyT = ent._faceRelBox.dyT * (1 - a) + dyFromTop * a;
        ent._faceRelBox.fw = ent._faceRelBox.fw * (1 - a) + cleanW * a;
        ent._faceRelBox.fh = ent._faceRelBox.fh * (1 - a) + cleanH * a;
      } else {
        ent._faceRelBox = { dxC: dxFromCenter, dyT: dyFromTop, fw: cleanW, fh: cleanH };
      }
      ent._faceBoxAt = nowTs;
    }

    function getEntityDisplayBox(ent, nowTs) {
      if (!ent) return { x: 0, y: 0, w: 0, h: 0 };
      if (!isFaceBoxOnlyMode) {
        return { x: ent.x, y: ent.y, w: ent.w, h: ent.h, isExactFace: false };
      }
      const ts = nowTs || Date.now();
      if (ent._faceRelBox && ent._faceRelBox.fw > 0 && (ts - (ent._faceBoxAt || 0)) <= 2400) {
        const padX = Math.max(4, ent._faceRelBox.fw * 0.14);
        const padTop = Math.max(5, ent._faceRelBox.fh * 0.20);
        const padBot = Math.max(4, ent._faceRelBox.fh * 0.12);
        const dw = Math.max(32, Math.min(136, ent._faceRelBox.fw + padX * 2));
        const dh = Math.max(36, Math.min(165, ent._faceRelBox.fh + padTop + padBot));
        const bodyCx = ent.x + ent.w * 0.5;
        const dxC = Math.max(-ent.w * 0.45, Math.min(ent.w * 0.45, ent._faceRelBox.dxC));
        const faceCx = bodyCx + dxC;
        const faceCy = ent.y + ent._faceRelBox.dyT;
        return { x: faceCx - dw * 0.5, y: faceCy - ent._faceRelBox.fh * 0.5 - padTop, w: dw, h: dh, isExactFace: true };
      }
      // Compact fallback head-zone box before YuNet/TinyFace locks onto the actual face
      const aspect = ent.h / Math.max(1, ent.w);
      if (aspect <= 1.25 && ent.w <= 130) {
        return { x: ent.x, y: ent.y, w: ent.w, h: ent.h, isExactFace: false };
      }
      const headFrac = aspect > 1.75 ? 0.185 : 0.26;
      const side = Math.max(32, Math.min(62, Math.min(ent.w * 0.36, ent.h * headFrac)));
      const dw = side;
      const dh = side * 1.16;
      const dx = ent.x + (ent.w - dw) * 0.5;
      const dy = ent.y + Math.max(0, ent.h * 0.015);
      return { x: dx, y: dy, w: dw, h: dh, isExactFace: false };
    }

    // Ultra-fast (~5ms) browser-only live face-box tracker (TinyFaceDetector) to hug moving faces
    // tightly between server YuNet scans — NEVER alters identity or logs!
    let _lastLocalFaceTrackTime = 0;
    let _isLocalFaceTracking = false;
    let _localFaceTrackCanvas = null;
    async function runFastLocalFaceBoxTrack(video, canvas) {
      if (!isFaceBoxOnlyMode || _isLocalFaceTracking || !activeHumanEntities || activeHumanEntities.length === 0) return;
      if (typeof faceapi === 'undefined' || !faceapi.nets || !faceapi.nets.tinyFaceDetector || !faceapi.nets.tinyFaceDetector.isLoaded) return;
      const now = Date.now();
      if (now - _lastLocalFaceTrackTime < 140) return;
      const vw = video.videoWidth, vh = video.videoHeight;
      if (!vw || !vh || !canvas.width || !canvas.height) return;
      _lastLocalFaceTrackTime = now;
      _isLocalFaceTracking = true;
      try {
        const sx = vw / canvas.width;
        const sy = vh / canvas.height;
        if (!_localFaceTrackCanvas) _localFaceTrackCanvas = document.createElement('canvas');
        const tCtx = _localFaceTrackCanvas.getContext('2d', { willReadFrequently: true });
        const opts = new faceapi.TinyFaceDetectorOptions({ inputSize: 128, scoreThreshold: 0.42 });
        for (const ent of activeHumanEntities.slice(0, 4)) {
          const lx = ent.targetX !== undefined ? ent.targetX : ent.x;
          const ly = ent.targetY !== undefined ? ent.targetY : ent.y;
          const lw = ent.targetW !== undefined ? ent.targetW : ent.w;
          const lh = ent.targetH !== undefined ? ent.targetH : ent.h;
          const asp = lh / Math.max(1, lw);
          const hf = asp > 1.75 ? 0.30 : 0.48;
          const px = lw * 0.10;
          const hx = Math.max(0, Math.round((lx - px) * sx));
          const hy = Math.max(0, Math.round((ly - lh * 0.04) * sy));
          const hw = Math.max(32, Math.min(vw - hx, Math.round((lw + px * 2) * sx)));
          const hh = Math.max(32, Math.min(vh - hy, Math.round(lh * hf * sy)));
          const sc = Math.min(1.0, 160 / Math.max(hw, hh));
          const ow = Math.max(32, Math.round(hw * sc));
          const oh = Math.max(32, Math.round(hh * sc));
          if (_localFaceTrackCanvas.width !== ow || _localFaceTrackCanvas.height !== oh) {
            _localFaceTrackCanvas.width = ow;
            _localFaceTrackCanvas.height = oh;
          }
          tCtx.drawImage(video, hx, hy, hw, hh, 0, 0, ow, oh);
          const det = await faceapi.detectSingleFace(_localFaceTrackCanvas, opts);
          if (det && det.box && det.box.width >= 10) {
            const b = det.box;
            const fx = (hx + b.x / sc) / sx;
            const fy = (hy + b.y / sc) / sy;
            const fw = (b.width / sc) / sx;
            const fh = (b.height / sc) / sy;
            updateEntityFaceRelBox(ent, fx, fy, fw, fh, Date.now(), { x: lx, y: ly, w: lw, h: lh });
          }
        }
      } catch (e) {
      } finally {
        _isLocalFaceTracking = false;
      }
    }

    function toggleAIFullscreen() {
      const screen = document.getElementById('ai-screen-box');
      if (!screen) return;
      if (!document.fullscreenElement) {
        screen.requestFullscreen().catch(err => alert('Gagal masuk ke layar penuh'));
      } else {
        document.exitFullscreen();
      }
    }

    async function clearAILogs() {
      cachedAILogs = [];
      const sel = document.getElementById('ai-log-date-filter');
      if (sel) sel.value = 'live';
      activeAILogDateFilter = 'live';
      renderAIActivityLogs(cachedAILogs);
      if (typeof showToast === 'function') {
        showToast('Tampilan log real-time dibersihkan. Riwayat permanen tetap tersimpan di Data & Analitik Kunjungan.', 'info');
      }
    }

    // =========================================================================
    // VIDEO STREAM & CAMERA SWITCHING
    // =========================================================================
    async function initAIFaceSuite() {
      aiLiveVideo = document.getElementById('ai-video-player');
      aiCanvasOverlay = document.getElementById('ai-canvas-overlay');

      await initFaceAPI();
      initCOCOSSD();
      await loadAIFaceData();

      // Start stream: if a specific CCTV camera is selected, connect to it; otherwise default to webcam
      if (currentAICamera && currentAICamera.id && currentAICamera.id !== 'webcam') {
        changeAICamera(currentAICamera.id);
      } else if (aiLiveVideo && !aiWebcamStream) {
        startAIWebcamLive();
      }
    }

    async function startAIWebcamLive() {
      if (typeof isMultiCamWallActive !== 'undefined' && isMultiCamWallActive) {
        stopMultiCamWall(false);
      }
      const video = document.getElementById('ai-video-player');
      const select = document.getElementById('ai-camera-selector');
      const statusLabel = document.getElementById('ai-active-status-label');
      const loader = document.getElementById('ai-video-loader');
      if (!video) return;

      currentAICamera = { id: 'webcam', title: 'Live Webcam Laptop' };
      if (select) select.value = 'webcam';
      if (statusLabel) statusLabel.innerHTML = '<span style="color: #34d399;">Webcam Laptop Aktif</span>';
      if (loader) loader.style.display = 'none';
      loadCountingLineConfig();
      if (typeof loadRangefinderConfig === 'function') loadRangefinderConfig();

      // Update HUD Overlay & Footer
      const hudCam = document.getElementById('ai-hud-cam-name');
      if (hudCam) hudCam.textContent = 'WEBCAM LAPTOP';
      const footerCam = document.getElementById('ai-footer-cam-name');
      if (footerCam) footerCam.innerHTML = '<i class="fas fa-camera text-info mr-1"></i> Aktif: Webcam Laptop';
      const resTag = document.getElementById('ai-feed-resolution');
      if (resTag) resTag.innerHTML = '<i class="fas fa-check-circle text-success mr-1"></i> WEBCAM 720p';
      const modelBadge = document.getElementById('ai-hud-model-mode');
      if (modelBadge) modelBadge.textContent = '128D RESNET • 30 FPS';

      if (typeof updateAICameraLists === 'function') updateAICameraLists();

      aiStreamGen++;
      if (aiWebRtcPc) {
        try { aiWebRtcPc.close(); } catch (e) {}
        aiWebRtcPc = null;
      }
      if (window._aiLiveSyncInterval) {
        clearInterval(window._aiLiveSyncInterval);
        window._aiLiveSyncInterval = null;
      }
      if (aiHlsInstance) {
        aiHlsInstance.destroy();
        aiHlsInstance = null;
      }

      try {
        if (aiWebcamStream) {
          aiWebcamStream.getTracks().forEach(t => t.stop());
        }
        aiWebcamStream = await navigator.mediaDevices.getUserMedia({
          video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 720 } }
        });
        video.srcObject = aiWebcamStream;
        await video.play();

        startFaceAPIDetectionLoop();
      } catch (err) {
        console.error('Webcam error:', err);
        alert('Gagal mengakses webcam. Pastikan browser diberikan izin kamera.');
      }
    }

    async function changeAICamera(camId) {
      if (typeof isMultiCamWallActive !== 'undefined' && isMultiCamWallActive) {
        stopMultiCamWall(false);
      }
      if (camId === 'webcam') {
        startAIWebcamLive();
        return;
      }

      const video = document.getElementById('ai-video-player');
      const loader = document.getElementById('ai-video-loader');
      const statusLabel = document.getElementById('ai-active-status-label');
      const select = document.getElementById('ai-camera-selector');
      if (!video) return;

      // Stop webcam and reset video player completely
      if (aiWebcamStream) {
        aiWebcamStream.getTracks().forEach(t => t.stop());
        aiWebcamStream = null;
      }
      video.pause();
      video.srcObject = null;
      video.removeAttribute('src');
      applyCCTVAudioToVideo(video);

      const camIdx = (localCameras || []).findIndex(c => String(c.id) === String(camId));
      const cam = (localCameras || [])[camIdx] || (localCameras || []).find(c => String(c.id) === String(camId));
      currentAICamera = cam || { id: camId, title: 'Kamera CCTV ' + camId };
      loadCountingLineConfig();
      if (typeof loadRangefinderConfig === 'function') loadRangefinderConfig();
      loadPersistentTaggedForCamera(currentAICamera.id);

      if (select) select.value = String(camId);

      // Update HUD Overlay & Footer
      const chNum = camIdx >= 0 ? (camIdx + 1) : camId;
      const hudCam = document.getElementById('ai-hud-cam-name');
      if (hudCam) hudCam.textContent = `[CH ${chNum}] ${(currentAICamera.title || '').toUpperCase()}`;
      const footerCam = document.getElementById('ai-footer-cam-name');
      if (footerCam) footerCam.innerHTML = `<i class="fas fa-video text-info mr-1"></i> Aktif: [CH ${chNum}] ${escapeHtml(currentAICamera.title || '')}`;
      const resTag = document.getElementById('ai-feed-resolution');
      if (resTag) resTag.innerHTML = '<i class="fas fa-signal text-success mr-1"></i> RTSP 1080p';
      const modelBadge = document.getElementById('ai-hud-model-mode');
      if (modelBadge) modelBadge.textContent = 'COCO-SSD HUMAN • 30 FPS';

      if (typeof updateAICameraLists === 'function') updateAICameraLists();

      const qBadge = activeStreamQuality === 'sd' ? 'SD 480p' : (activeStreamQuality === 'hd' ? 'HD 720p' : 'FHD 1080p');
      if (statusLabel) statusLabel.innerHTML = `<span style="color: #38bdf8;">${escapeHtml(currentAICamera.title)}</span>`;
      if (loader) {
        loader.style.display = 'flex';
        loader.innerHTML = `
          <div class="spinner"></div>
          <div id="ai-loader-text">Menghubungkan Stream [CH ${chNum}] ${escapeHtml(currentAICamera.title || '')} (${qBadge})...</div>
        `;
      }

      // Standardize stream URL with full fallbacks (automatically uses same-origin HTTPS on public domain e.g. face.loewix.com)
      let streamUrl = cam ? resolveStreamUrl(cam.hls_url || '', cam) : '';
      if (!streamUrl && cam) {
        streamUrl = `https://stream.loewixcctv.com/${cam.streamPath || ('cam_live_' + cam.id)}/index.m3u8`;
      }

      aiStreamGen++;
      const myStreamGen = aiStreamGen;

      if (aiWebRtcPc) {
        try { aiWebRtcPc.close(); } catch (e) {}
        aiWebRtcPc = null;
      }
      video.srcObject = null;

      if (aiHlsInstance) {
        aiHlsInstance.destroy();
        aiHlsInstance = null;
      }

      if (window._aiLiveSyncInterval) {
        clearInterval(window._aiLiveSyncInterval);
        window._aiLiveSyncInterval = null;
      }

      const startAiHlsFallback = () => {
        if (myStreamGen !== aiStreamGen) return;
        try { video.srcObject = null; } catch (e) {}
        if (typeof Hls !== 'undefined' && Hls.isSupported() && streamUrl.includes('.m3u8')) {
          aiHlsInstance = new Hls({
            enableWorker: true,
            lowLatencyMode: false,
            liveSyncDurationCount: 2,
            liveMaxLatencyDurationCount: 4,
            maxLiveSyncPlaybackRate: 1.35,
            liveDurationInfinity: true,
            maxBufferLength: 4,
            maxMaxBufferLength: 8,
            backBufferLength: 0,
            highBufferWatchdogPeriod: 1,
            manifestLoadingTimeOut: 12000,
            manifestLoadingMaxRetry: 10,
            levelLoadingTimeOut: 12000,
            levelLoadingMaxRetry: 10,
            fragLoadingTimeOut: 12000,
            fragLoadingMaxRetry: 10
          });
          aiHlsInstance.loadSource(streamUrl);
          aiHlsInstance.attachMedia(video);
          let snappedInitialLive = false;
          aiHlsInstance.on(Hls.Events.MANIFEST_PARSED, () => {
            if (myStreamGen !== aiStreamGen) return;
            if (loader) loader.style.display = 'none';
            video.play().catch(e => console.log('Autoplay prevented:', e));
            startFaceAPIDetectionLoop();
          });
          aiHlsInstance.on(Hls.Events.FRAG_BUFFERED, () => {
            if (snappedInitialLive || myStreamGen !== aiStreamGen || !aiHlsInstance || !video) return;
            if (Number.isFinite(aiHlsInstance.liveSyncPosition) && aiHlsInstance.liveSyncPosition > 0 && video.currentTime < aiHlsInstance.liveSyncPosition - 0.8) {
              video.currentTime = aiHlsInstance.liveSyncPosition;
              snappedInitialLive = true;
            }
          });
          aiHlsInstance.on(Hls.Events.ERROR, (event, data) => {
            if (data.fatal && myStreamGen === aiStreamGen) {
              switch (data.type) {
                case Hls.ErrorTypes.NETWORK_ERROR:
                  console.warn('[AI Camera HLS] Network error, attempting recovery...', data);
                  aiHlsInstance.startLoad();
                  break;
                case Hls.ErrorTypes.MEDIA_ERROR:
                  console.warn('[AI Camera HLS] Media error, attempting recovery...', data);
                  aiHlsInstance.recoverMediaError();
                  break;
                default:
                  if (loader) {
                    loader.innerHTML = '<div style="color: #f87171;"><i class="fas fa-exclamation-circle"></i> Menunggu feed RTSP dari kamera...</div>';
                  }
                  break;
              }
            }
          });

          window._aiLiveSyncInterval = setInterval(() => {
            if (myStreamGen !== aiStreamGen || !video || video.paused || video.ended || !video.buffered || video.buffered.length === 0) return;
            try {
              const bufEnd = video.buffered.end(video.buffered.length - 1);
              const bufLag = Math.max(0, bufEnd - video.currentTime);
              const hlsTrueLag = (aiHlsInstance && Number.isFinite(aiHlsInstance.latency) && aiHlsInstance.latency >= 0) ? aiHlsInstance.latency : bufLag;
              const lag = Math.max(bufLag, hlsTrueLag);
              const liveTarget = (aiHlsInstance && Number.isFinite(aiHlsInstance.liveSyncPosition) && aiHlsInstance.liveSyncPosition > 0)
                ? Math.max(aiHlsInstance.liveSyncPosition, bufEnd - 0.25)
                : Math.max(0, bufEnd - 0.25);
              const resDim = (video.videoWidth > 0 && video.videoHeight > 0) ? ` · ${video.videoWidth}×${video.videoHeight}` : '';
              const hudCamLive = document.getElementById('ai-hud-cam-name');
              if (hudCamLive && resDim && currentAICamera) {
                const qTag = activeStreamQuality === 'sd' ? 'SD' : (activeStreamQuality === 'hd' ? 'HD' : 'FHD');
                hudCamLive.textContent = `[CH ${chNum}] ${(currentAICamera.title || '').toUpperCase()} · ${qTag} (${video.videoWidth}×${video.videoHeight})`;
              }
              const resTag = document.getElementById('ai-feed-resolution');
              if (resTag) {
                if (lag > 2.4) {
                  resTag.innerHTML = `<span style="color: #f59e0b; font-weight: 700; cursor: pointer;" onclick="jumpToLiveEdge()" title="Klik untuk sinkronkan ke detik sekarang"><i class="fas fa-sync fa-spin mr-1"></i> Sinkronisasi (${lag.toFixed(1)}s)${resDim}</span>`;
                } else {
                  resTag.innerHTML = `<span style="color: #10b981; font-weight: 700; cursor: pointer;" onclick="jumpToLiveEdge()" title="Low-Latency HLS — klik untuk lompat ke detik terbaru"><i class="fas fa-circle mr-1" style="font-size: 0.6rem; vertical-align: middle;"></i> LIVE LL-HLS (${lag.toFixed(1)}s)${resDim}</span>`;
                }
              }
              if (lag > 2.4 || bufLag > 2.0) {
                video.playbackRate = 1.0;
                video.currentTime = Math.min(bufEnd - 0.15, liveTarget);
              } else if (lag > 1.5) {
                video.playbackRate = 1.18;
              } else if (video.playbackRate !== 1.0) {
                video.playbackRate = 1.0;
              }
            } catch (e) {}
          }, 800);
        } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
          attachNativeAppleHls(video, streamUrl, () => {
            if (myStreamGen !== aiStreamGen) return;
            if (loader) loader.style.display = 'none';
            const resTag = document.getElementById('ai-feed-resolution');
            const dim = (video.videoWidth > 0 && video.videoHeight > 0) ? ` · ${video.videoWidth}×${video.videoHeight}` : '';
            if (resTag) {
              resTag.innerHTML = `<span style="color: #10b981; font-weight: 700;"><i class="fas fa-circle mr-1" style="font-size: 0.6rem; vertical-align: middle;"></i> LIVE HLS (MOBILE)${dim}</span>`;
            }
            const hudCamLive = document.getElementById('ai-hud-cam-name');
            if (hudCamLive && dim && currentAICamera) {
              const qTag = activeStreamQuality === 'sd' ? 'SD' : (activeStreamQuality === 'hd' ? 'HD' : 'FHD');
              hudCamLive.textContent = `[CH ${chNum}] ${(currentAICamera.title || '').toUpperCase()} · ${qTag} (${video.videoWidth}×${video.videoHeight})`;
            }
            startFaceAPIDetectionLoop();
          });
        } else {
          try { video.srcObject = null; } catch (e) {}
          video.src = streamUrl;
          video.onloadedmetadata = () => {
            if (loader) loader.style.display = 'none';
            video.play().catch(() => {});
            startFaceAPIDetectionLoop();
          };
        }
      };

      const whepUrl = getLocalWhepUrl(streamUrl);
      if (whepUrl) {
        let webrtcAttempts = 0;
        const launchWebRtc = (isReconnect = false) => {
          if (myStreamGen !== aiStreamGen) return;
          if (aiWebRtcPc) {
            try { aiWebRtcPc.close(); } catch (e) {}
            aiWebRtcPc = null;
          }
          if (aiHlsInstance) {
            try { aiHlsInstance.destroy(); } catch (e) {}
            aiHlsInstance = null;
          }
          webrtcAttempts++;
          connectMediaMtxWebRTC(
            whepUrl,
            video,
            (pc) => {
              if (myStreamGen !== aiStreamGen) { try { pc.close(); } catch (e) {} return; }
              aiWebRtcPc = pc;
              webrtcAttempts = 0;
              if (loader) loader.style.display = 'none';
              const updateWebRtcHud = () => {
                if (myStreamGen !== aiStreamGen) return;
                const dim = (video.videoWidth > 0 && video.videoHeight > 0) ? ` · ${video.videoWidth}×${video.videoHeight}` : '';
                const resTag = document.getElementById('ai-feed-resolution');
                if (resTag) {
                  resTag.innerHTML = `<span style="color: #10b981; font-weight: 700;"><i class="fas fa-bolt mr-1"></i> LIVE WEBRTC (REALTIME)${dim}</span>`;
                }
                const hudCamLive = document.getElementById('ai-hud-cam-name');
                if (hudCamLive && dim && currentAICamera) {
                  const qTag = activeStreamQuality === 'sd' ? 'SD' : (activeStreamQuality === 'hd' ? 'HD' : 'FHD');
                  hudCamLive.textContent = `[CH ${chNum}] ${(currentAICamera.title || '').toUpperCase()} · ${qTag} (${video.videoWidth}×${video.videoHeight})`;
                }
              };
              updateWebRtcHud();
              setTimeout(updateWebRtcHud, 600);
              startFaceAPIDetectionLoop();
            },
            (reason) => {
              if (myStreamGen !== aiStreamGen) return;
              aiWebRtcPc = null;
              console.warn('[AI Camera WebRTC] Event:', reason, 'attempt:', webrtcAttempts);
              // On public HTTPS (remote 4G/5G/external), immediately drop into HLS after 1 failed ICE/no_frames attempt
              if (window.location.protocol === 'https:' && (reason === 'timeout' || reason === 'no_frames' || reason === 'remote_hls' || reason === 'whep_error' || reason === 'unsupported')) {
                startAiHlsFallback();
                return;
              }
              if (reason === 'disconnected' || reason === 'failed' || reason === 'closed') {
                const resTag = document.getElementById('ai-feed-resolution');
                if (resTag) {
                  resTag.innerHTML = '<span style="color: #f59e0b; font-weight: 700;"><i class="fas fa-sync fa-spin mr-1"></i> Reconnect WebRTC...</span>';
                }
                setTimeout(() => launchWebRtc(true), 1500);
              } else if (webrtcAttempts < 3) {
                // Retry WebRTC cleanly while MediaMTX finishes stream failover/wake-up (avoids hanging on HLS)
                const resTag = document.getElementById('ai-feed-resolution');
                if (resTag) {
                  resTag.innerHTML = `<span style="color: #f59e0b; font-weight: 700;"><i class="fas fa-sync fa-spin mr-1"></i> Menghubungkan ulang (${webrtcAttempts}/3)...</span>`;
                }
                setTimeout(() => launchWebRtc(true), 1500);
              } else if (webrtcAttempts === 3) {
                // Try HLS fallback, and if HLS still cannot render frames within 7s, cycle back to WebRTC automatically
                startAiHlsFallback();
                setTimeout(() => {
                  if (myStreamGen === aiStreamGen && (!video || video.videoWidth === 0 || video.readyState < 2)) {
                    webrtcAttempts = 0;
                    launchWebRtc(true);
                  }
                }, 7000);
              } else {
                setTimeout(() => { webrtcAttempts = 0; launchWebRtc(true); }, 2500);
              }
            }
          ).then((pc) => {
            if (pc && myStreamGen === aiStreamGen) aiWebRtcPc = pc;
            else if (pc) { try { pc.close(); } catch (e) {} }
          });
        };
        launchWebRtc(false);
      } else {
        startAiHlsFallback();
      }
    }

    // =========================================================================
    // 3D BIOMETRIC FACEMESH & RETICLE RENDERER (100% PRD 17 SEP)
    // =========================================================================
    function resolveBiometricMeshNodes(landmarks68, bx, by, bw, bh) {
      if (!landmarks68 || landmarks68.length < 68) {
        return null;
      }
      const pt = (idx, fbX, fbY) => {
        const p = landmarks68[idx];
        return p ? { x: p.x || p._x, y: p.y || p._y } : { x: fbX, y: fbY };
      };

      const chin = pt(8, bx + bw * 0.5, by + bh * 0.98);
      const glab = pt(27, bx + bw * 0.5, by + bh * 0.25);
      const upX = glab.x - chin.x;
      const upY = glab.y - chin.y;
      const faceLen = Math.hypot(upX, upY) || bh;
      const normUpX = upX / faceLen;
      const normUpY = upY / faceLen;
      const fhDist = faceLen * 0.32;

      const browL = pt(19, bx + bw * 0.30, by + bh * 0.22);
      const browR = pt(24, bx + bw * 0.70, by + bh * 0.22);

      return {
        foreheadTopL: { x: browL.x + normUpX * fhDist, y: browL.y + normUpY * fhDist },
        foreheadTopR: { x: browR.x + normUpX * fhDist, y: browR.y + normUpY * fhDist },
        templeL:      pt(0,  bx + bw * 0.12, by + bh * 0.22),
        templeR:      pt(16, bx + bw * 0.88, by + bh * 0.22),
        glabella:     glab,
        browMidL:     browL,
        browMidR:     browR,
        eyeL:         (landmarks68[36] && landmarks68[39]) ? { x: (landmarks68[36].x + landmarks68[39].x)/2, y: (landmarks68[37].y + landmarks68[41].y)/2 } : pt(36, bx + bw * 0.3, by + bh * 0.38),
        eyeR:         (landmarks68[42] && landmarks68[45]) ? { x: (landmarks68[42].x + landmarks68[45].x)/2, y: (landmarks68[43].y + landmarks68[47].y)/2 } : pt(45, bx + bw * 0.7, by + bh * 0.38),
        noseBridge:   pt(27, bx + bw * 0.5, by + bh * 0.35),
        noseMid:      pt(29, bx + bw * 0.5, by + bh * 0.46),
        noseTip:      pt(30, bx + bw * 0.5, by + bh * 0.56),
        nostrilL:     pt(31, bx + bw * 0.4, by + bh * 0.56),
        nostrilR:     pt(35, bx + bw * 0.6, by + bh * 0.56),
        cheekUpperL:  pt(1,  bx + bw * 0.16, by + bh * 0.44),
        cheekUpperR:  pt(15, bx + bw * 0.84, by + bh * 0.44),
        cheekLowerL:  pt(3,  bx + bw * 0.16, by + bh * 0.64),
        cheekLowerR:  pt(13, bx + bw * 0.84, by + bh * 0.64),
        philtrum:     pt(33, bx + bw * 0.5, by + bh * 0.68),
        mouthL:       pt(48, bx + bw * 0.32, by + bh * 0.76),
        mouthR:       pt(54, bx + bw * 0.68, by + bh * 0.76),
        lipBot:       pt(57, bx + bw * 0.5, by + bh * 0.84),
        chinL:        pt(5,  bx + bw * 0.24, by + bh * 0.90),
        chinR:        pt(11, bx + bw * 0.76, by + bh * 0.90),
        chinTip:      chin
      };
    }

    function drawBiometricFacialMesh(ctx, x, y, w, h, pts, label, isVIP) {
      if (!pts) return;
      ctx.save();

      // 1. Subtle Holographic Mask Gradient
      try {
        ctx.beginPath();
        ctx.moveTo(pts.foreheadTopL.x, pts.foreheadTopL.y);
        ctx.lineTo(pts.foreheadTopR.x, pts.foreheadTopR.y);
        ctx.lineTo(pts.templeR.x, pts.templeR.y);
        ctx.lineTo(pts.cheekUpperR.x, pts.cheekUpperR.y);
        ctx.lineTo(pts.chinR.x, pts.chinR.y);
        ctx.lineTo(pts.chinTip.x, pts.chinTip.y);
        ctx.lineTo(pts.chinL.x, pts.chinL.y);
        ctx.lineTo(pts.cheekUpperL.x, pts.cheekUpperL.y);
        ctx.lineTo(pts.templeL.x, pts.templeL.y);
        ctx.closePath();
        const grad = ctx.createLinearGradient(x, y, x, y + h);
        grad.addColorStop(0, 'rgba(139, 92, 246, 0.16)');
        grad.addColorStop(1, 'rgba(56, 189, 248, 0.08)');
        ctx.fillStyle = grad;
        ctx.fill();
      } catch (e) {}

      // 2. Gleaming White Triangulation Lines
      const edges = [
        [pts.foreheadTopL, pts.foreheadTopR],
        [pts.foreheadTopL, pts.templeL], [pts.foreheadTopR, pts.templeR],
        [pts.foreheadTopL, pts.glabella], [pts.foreheadTopR, pts.glabella],
        [pts.templeL, pts.browMidL], [pts.templeR, pts.browMidR],
        [pts.browMidL, pts.glabella], [pts.browMidR, pts.glabella],
        [pts.browMidL, pts.eyeL], [pts.browMidR, pts.eyeR],
        [pts.glabella, pts.noseBridge], [pts.eyeL, pts.noseBridge], [pts.eyeR, pts.noseBridge],
        [pts.eyeL, pts.cheekUpperL], [pts.eyeR, pts.cheekUpperR],
        [pts.noseBridge, pts.noseMid], [pts.noseMid, pts.noseTip],
        [pts.noseMid, pts.nostrilL], [pts.noseMid, pts.nostrilR],
        [pts.cheekUpperL, pts.nostrilL], [pts.cheekUpperR, pts.nostrilR],
        [pts.cheekUpperL, pts.cheekLowerL], [pts.cheekUpperR, pts.cheekLowerR],
        [pts.cheekLowerL, pts.mouthL], [pts.cheekLowerR, pts.mouthR],
        [pts.noseTip, pts.philtrum], [pts.philtrum, pts.mouthL], [pts.philtrum, pts.mouthR],
        [pts.philtrum, pts.lipBot], [pts.mouthL, pts.lipBot], [pts.mouthR, pts.lipBot],
        [pts.lipBot, pts.chinTip], [pts.chinL, pts.chinTip], [pts.chinR, pts.chinTip]
      ];

      ctx.strokeStyle = 'rgba(255, 255, 255, 0.88)';
      ctx.shadowColor = 'rgba(255, 255, 255, 0.70)';
      ctx.shadowBlur = 6;
      ctx.lineWidth = 1.5;
      ctx.beginPath();
      edges.forEach(([p1, p2]) => {
        if (p1 && p2) {
          ctx.moveTo(p1.x, p1.y);
          ctx.lineTo(p2.x, p2.y);
        }
      });
      ctx.stroke();

      // 3. Glowing White Jewel Nodes
      const allNodes = Object.values(pts);
      // Cyan energy halo
      ctx.shadowColor = '#00f0ff';
      ctx.shadowBlur = 10;
      ctx.fillStyle = 'rgba(0, 240, 255, 0.75)';
      allNodes.forEach(pt => {
        ctx.beginPath();
        ctx.arc(pt.x, pt.y, 5, 0, Math.PI * 2);
        ctx.fill();
      });
      // Gleaming diamond core
      ctx.shadowColor = '#ffffff';
      ctx.shadowBlur = 4;
      ctx.fillStyle = '#ffffff';
      allNodes.forEach(pt => {
        ctx.beginPath();
        ctx.arc(pt.x, pt.y, 3, 0, Math.PI * 2);
        ctx.fill();
      });

      // 4. Snug Corner Brackets & Tag
      drawSnugBrackets(ctx, x, y, w, h, label, isVIP);

      ctx.restore();
    }

    // =========================================================================
    // TEMPORAL MOTION & STATIONARY OBJECT SUPPRESSION (SOS ENGINE)
    // Differentiates living humans (breathing/walking/moving) from parked bikes & posters
    // =========================================================================
    let _aiMotionCanvasPrev = null;
    let _aiMotionCanvasCurr = null;
    let _aiMotionCtxPrev = null;
    let _aiMotionCtxCurr = null;
    let _aiMotionDataPrev = null;
    let _aiMotionDataCurr = null;
    let _lastMotionFrameTime = 0;
    const MOTION_SAMPLE_W = 160;
    const MOTION_SAMPLE_H = 90;

    function updateMotionBuffers(video) {
      if (!video || video.readyState < 2 || video.videoWidth === 0) return;
      const now = Date.now();
      if (now - _lastMotionFrameTime < 90) return; // ~11 FPS motion sampling
      _lastMotionFrameTime = now;

      if (!_aiMotionCanvasPrev) {
        _aiMotionCanvasPrev = document.createElement('canvas');
        _aiMotionCanvasPrev.width = MOTION_SAMPLE_W;
        _aiMotionCanvasPrev.height = MOTION_SAMPLE_H;
        _aiMotionCtxPrev = _aiMotionCanvasPrev.getContext('2d', { willReadFrequently: true });

        _aiMotionCanvasCurr = document.createElement('canvas');
        _aiMotionCanvasCurr.width = MOTION_SAMPLE_W;
        _aiMotionCanvasCurr.height = MOTION_SAMPLE_H;
        _aiMotionCtxCurr = _aiMotionCanvasCurr.getContext('2d', { willReadFrequently: true });
      }

      if (_aiMotionDataCurr) {
        _aiMotionDataPrev = _aiMotionDataCurr;
      }

      try {
        _aiMotionCtxCurr.drawImage(video, 0, 0, MOTION_SAMPLE_W, MOTION_SAMPLE_H);
        _aiMotionDataCurr = _aiMotionCtxCurr.getImageData(0, 0, MOTION_SAMPLE_W, MOTION_SAMPLE_H).data;
      } catch (e) {
        _aiMotionDataCurr = null;
      }
    }

    function getBoxMotionDelta(bx, by, bw, bh, srcW, srcH) {
      if (!_aiMotionDataPrev || !_aiMotionDataCurr || srcW <= 0 || srcH <= 0) {
        return 0.0;
      }
      const mx = Math.max(0, Math.min(MOTION_SAMPLE_W - 2, Math.round((bx / srcW) * MOTION_SAMPLE_W)));
      const my = Math.max(0, Math.min(MOTION_SAMPLE_H - 2, Math.round((by / srcH) * MOTION_SAMPLE_H)));
      const mw = Math.max(2, Math.min(MOTION_SAMPLE_W - mx, Math.round((bw / srcW) * MOTION_SAMPLE_W)));
      const mh = Math.max(2, Math.min(MOTION_SAMPLE_H - my, Math.round((bh / srcH) * MOTION_SAMPLE_H)));

      let significantChanges = 0;
      let diffSum = 0;
      let count = 0;
      for (let y = my; y < my + mh; y++) {
        for (let x = mx; x < mx + mw; x++) {
          const idx = (y * MOTION_SAMPLE_W + x) * 4;
          const dr = Math.abs(_aiMotionDataCurr[idx] - _aiMotionDataPrev[idx]);
          const dg = Math.abs(_aiMotionDataCurr[idx + 1] - _aiMotionDataPrev[idx + 1]);
          const db = Math.abs(_aiMotionDataCurr[idx + 2] - _aiMotionDataPrev[idx + 2]);
          const maxChan = Math.max(dr, dg, db);
          diffSum += (dr + dg + db) / 3;
          // Compression quantization noise in HLS stream is typically < 18.
          // Genuine human limb / posture movement produces delta > 18.
          if (maxChan > 18) {
            significantChanges++;
          }
          count++;
        }
      }
      const sigRatio = count > 0 ? (significantChanges / count) : 0;
      // Returns high score (> 1.5) for living movement, low (< 0.4) for video compression noise
      return count > 0 ? (sigRatio * 15.0 + (diffSum / count) * 0.08) : 0.0;
    }

    // =========================================================================
    // BIOMETRIC HUMAN VALIDATION (SKIN CHROMINANCE & BIO SIGNALS)
    // =========================================================================
    let _aiBiometricCanvas = null;
    let _aiBiometricCtx = null;
    function hasHumanBiometricSignals(videoOrCanvas, bx, by, bw, bh, motionDelta) {
      if (!videoOrCanvas || bw < 5 || bh < 10) return false;

      try {
        const maxW = videoOrCanvas.width || videoOrCanvas.videoWidth || 640;
        const maxH = videoOrCanvas.height || videoOrCanvas.videoHeight || 360;

        if (!_aiBiometricCanvas) {
          _aiBiometricCanvas = document.createElement('canvas');
          _aiBiometricCanvas.width = 16;
          _aiBiometricCanvas.height = 16;
          _aiBiometricCtx = _aiBiometricCanvas.getContext('2d', { willReadFrequently: true });
        }

        // Test Head/Face/Neck region (top 30% of box, center 60% width)
        const hx = Math.max(0, Math.min(maxW - 4, Math.round(bx + bw * 0.20)));
        const hy = Math.max(0, Math.min(maxH - 4, Math.round(by)));
        const hw = Math.max(4, Math.min(maxW - hx, Math.round(bw * 0.60)));
        const hh = Math.max(4, Math.min(maxH - hy, Math.round(bh * 0.30)));

        _aiBiometricCtx.clearRect(0, 0, 16, 16);
        _aiBiometricCtx.drawImage(videoOrCanvas, hx, hy, hw, hh, 0, 0, 16, 16);
        const data = _aiBiometricCtx.getImageData(0, 0, 16, 16).data;

        let skinCount = 0;
        let totalCount = 0;
        for (let i = 0; i < data.length; i += 4) {
          const r = data[i];
          const g = data[i + 1];
          const b = data[i + 2];
          // Organic human melanin/hemoglobin signature
          const Y  =  0.299 * r + 0.587 * g + 0.114 * b;
          const Cb = -0.1687 * r - 0.3313 * g + 0.5 * b + 128;
          const Cr =  0.5 * r - 0.4187 * g - 0.0813 * b + 128;
          // Organic skin: red dominant over green and blue, calibrated Cb/Cr cluster
          const isSkin = (Y >= 40 && Y <= 230 && Cb >= 80 && Cb <= 135 && Cr >= 130 && Cr <= 175 && (r > b + 16) && (r > g + 4));
          if (isSkin) skinCount++;
          totalCount++;
        }

        const skinRatio = totalCount > 0 ? (skinCount / totalCount) : 0;
        return (skinRatio >= 0.15);
      } catch (e) {
        return false;
      }
    }

    // =========================================================================
    // HIGH-ACCURACY HSV + SKIN-FILTERED SHIRT COLOR PROFILER (16 COLORS + SMOOTHING)
    // =========================================================================
    let _clothingSampleCanvas = null;
    let _clothingSampleCtx = null;

    function classifyClothingPixelHSV(r, g, b) {
      const rf = r / 255, gf = g / 255, bf = b / 255;
      const maxC = Math.max(rf, gf, bf);
      const minC = Math.min(rf, gf, bf);
      const d = maxC - minC;
      const v = maxC;
      const s = maxC === 0 ? 0 : d / maxC;
      let h = 0;
      if (d > 0.0001) {
        if (maxC === rf) h = 60 * (((gf - bf) / d) % 6);
        else if (maxC === gf) h = 60 * ((bf - rf) / d + 2);
        else h = 60 * ((rf - gf) / d + 4);
        if (h < 0) h += 360;
      }

      // Achromatic / neutral dark-to-light separation (calibrated for indoor CCTV WB)
      if (v < 0.22 || (v < 0.28 && s < 0.26)) return 'Hitam / Gelap';
      if (s < 0.14) {
        if (v > 0.78) return 'Putih';
        if (v > 0.56) return 'Abu-abu Terang';
        if (v > 0.34) return 'Abu-abu Gelap';
        return 'Hitam / Gelap';
      }

      // Chromatic clothing buckets
      if (h >= 342 || h < 14) {
        if (v < 0.45) return 'Merah Marun';
        if (s < 0.42 && v > 0.68) return 'Pink / Merah Muda';
        return 'Merah';
      }
      if (h >= 14 && h < 38) {
        if (v < 0.46) return 'Cokelat Tua';
        if (s < 0.40 && v >= 0.62) return 'Krem / Khaki';
        if (s < 0.58) return 'Cokelat / Khaki';
        return 'Oranye';
      }
      if (h >= 38 && h < 66) {
        if (v < 0.45) return 'Hijau Tua / Army';
        if (s < 0.36 && v > 0.66) return 'Krem / Khaki';
        return 'Kuning';
      }
      if (h >= 66 && h < 162) {
        if (v < 0.42) return 'Hijau Tua / Army';
        if (h >= 142) return 'Hijau Tosca';
        return 'Hijau';
      }
      if (h >= 162 && h < 200) {
        if (v < 0.40) return 'Biru Dongker (Navy)';
        return 'Biru Muda / Tosca';
      }
      if (h >= 200 && h < 252) {
        if (v < 0.44) return 'Biru Dongker (Navy)';
        if (v > 0.70 && s < 0.50) return 'Biru Muda';
        return 'Biru';
      }
      if (h >= 252 && h < 300) {
        return v < 0.42 ? 'Ungu Tua' : 'Ungu';
      }
      if (h >= 300 && h < 342) {
        return (v > 0.62) ? 'Pink / Merah Muda' : 'Ungu / Magenta';
      }
      return 'Abu-abu Gelap';
    }

    function extractPedestrianClothingProfile(videoOrCanvas, bx, by, bw, bh) {
      if (!isClothingColorEnabled) return null;
      if (!videoOrCanvas || bw < 10 || bh < 15) return { colorName: 'Netral', hex: '#64748b' };
      try {
        const srcW = videoOrCanvas.videoWidth || videoOrCanvas.width || 1280;
        const srcH = videoOrCanvas.videoHeight || videoOrCanvas.height || 720;
        const aspect = bh / Math.max(1, bw);
        // Tight center-chest crop (avoids head/neck above, arms/desk/background on sides)
        const topFrac = aspect > 1.7 ? 0.24 : 0.34;
        const heightFrac = aspect > 1.7 ? 0.26 : 0.34;
        const tx = Math.max(0, Math.min(srcW - 4, Math.round(bx + bw * 0.30)));
        const ty = Math.max(0, Math.min(srcH - 4, Math.round(by + bh * topFrac)));
        const tw = Math.max(4, Math.min(srcW - tx, Math.round(bw * 0.40)));
        const th = Math.max(4, Math.min(srcH - ty, Math.round(bh * heightFrac)));

        if (!_clothingSampleCanvas) {
          _clothingSampleCanvas = document.createElement('canvas');
          _clothingSampleCanvas.width = 20;
          _clothingSampleCanvas.height = 20;
          _clothingSampleCtx = _clothingSampleCanvas.getContext('2d', { willReadFrequently: true });
        }
        _clothingSampleCtx.drawImage(videoOrCanvas, tx, ty, tw, th, 0, 0, 20, 20);
        const data = _clothingSampleCtx.getImageData(0, 0, 20, 20).data;

        const votes = {};
        const colorRGB = {};
        let totalWeight = 0;

        for (let py = 0; py < 20; py++) {
          for (let px = 0; px < 20; px++) {
            const i = (py * 20 + px) * 4;
            const r = data[i], g = data[i + 1], b = data[i + 2];
            // Exclude exposed skin (neck/forearms/hands) via YCbCr skin filter
            const Y = 0.299 * r + 0.587 * g + 0.114 * b;
            const Cb = -0.1687 * r - 0.3313 * g + 0.5 * b + 128;
            const Cr = 0.5 * r - 0.4187 * g - 0.0813 * b + 128;
            if (Y >= 55 && Y <= 225 && Cb >= 82 && Cb <= 132 && Cr >= 134 && Cr <= 174 && r > b + 18 && r > g + 6) {
              continue;
            }
            // Center-weighted Gaussian importance so torso center dominates over edge bleed
            const dx = (px - 9.5) / 10;
            const dy = (py - 9.5) / 10;
            const weight = Math.exp(-1.8 * (dx * dx + dy * dy));
            const label = classifyClothingPixelHSV(r, g, b);
            votes[label] = (votes[label] || 0) + weight;
            if (!colorRGB[label]) colorRGB[label] = { r: 0, g: 0, b: 0, w: 0 };
            colorRGB[label].r += r * weight;
            colorRGB[label].g += g * weight;
            colorRGB[label].b += b * weight;
            colorRGB[label].w += weight;
            totalWeight += weight;
          }
        }

        if (totalWeight <= 0) return { colorName: 'Netral', hex: '#64748b' };
        let bestLabel = 'Hitam / Gelap';
        let bestVote = -1;
        for (const [lbl, wSum] of Object.entries(votes)) {
          if (wSum > bestVote) {
            bestVote = wSum;
            bestLabel = lbl;
          }
        }
        const rgb = colorRGB[bestLabel];
        const rAvg = Math.round(rgb.r / rgb.w);
        const gAvg = Math.round(rgb.g / rgb.w);
        const bAvg = Math.round(rgb.b / rgb.w);
        return { colorName: bestLabel, hex: `rgb(${rAvg},${gAvg},${bAvg})`, r: rAvg, g: gAvg, b: bAvg };
      } catch (e) {
        return { colorName: 'Netral', hex: '#64748b' };
      }
    }

    function smoothEntityClothing(ent, newClothing) {
      if (!newClothing || newClothing.colorName === 'Netral') return ent.clothing || newClothing;
      ent._clothingHistory = ent._clothingHistory || [];
      ent._clothingHistory.push(newClothing);
      if (ent._clothingHistory.length > 7) ent._clothingHistory.shift();

      const counts = {};
      for (const item of ent._clothingHistory) {
        counts[item.colorName] = (counts[item.colorName] || 0) + 1;
      }
      let winner = newClothing.colorName;
      let maxCnt = 0;
      for (const [lbl, cnt] of Object.entries(counts)) {
        if (cnt > maxCnt) {
          maxCnt = cnt;
          winner = lbl;
        }
      }
      const latestWinner = [...ent._clothingHistory].reverse().find(x => x.colorName === winner);
      return latestWinner || newClothing;
    }

    // =========================================================================
    // INTERNAL BODY APPEARANCE RE-ID ENGINE (FAST-WALK / MOTION-BLUR CONTINUITY)
    // Purely internal 2-zone HSV+Lightness vector — NEVER shown in UI when Warna Baju is OFF.
    // Keeps verified identities (e.g. HANS) glued even during rapid walking, brief occlusion, or motion blur.
    // =========================================================================
    let _reidSampleCanvas = null;
    let _reidSampleCtx = null;
    const recentIdentifiedReIdCache = {}; // { [camKey]: { [nameLower]: { name, category, role_title, isVIP, isEmployee, faceConfidence, sig, lastX, lastY, lastW, lastH, lastSeen } } }

    function extractPersonReIdSignature(videoOrCanvas, bx, by, bw, bh) {
      if (!videoOrCanvas || bw < 14 || bh < 24) return null;
      try {
        const srcW = videoOrCanvas.videoWidth || videoOrCanvas.width || 1280;
        const srcH = videoOrCanvas.videoHeight || videoOrCanvas.height || 720;
        if (!_reidSampleCanvas) {
          _reidSampleCanvas = document.createElement('canvas');
          _reidSampleCanvas.width = 24;
          _reidSampleCanvas.height = 24;
          _reidSampleCtx = _reidSampleCanvas.getContext('2d', { willReadFrequently: true });
        }

        const sampleZone = (fx1, fy1, fx2, fy2) => {
          const zx = Math.max(0, Math.min(srcW - 4, Math.round(bx + bw * fx1)));
          const zy = Math.max(0, Math.min(srcH - 4, Math.round(by + bh * fy1)));
          const zw = Math.max(4, Math.min(srcW - zx, Math.round(bw * (fx2 - fx1))));
          const zh = Math.max(4, Math.min(srcH - zy, Math.round(bh * (fy2 - fy1))));
          _reidSampleCtx.drawImage(videoOrCanvas, zx, zy, zw, zh, 0, 0, 24, 24);
          const data = _reidSampleCtx.getImageData(0, 0, 24, 24).data;
          const hist = new Float32Array(16);
          let chromaW = 0;
          let totW = 0;
          for (let py = 0; py < 24; py++) {
            const dy = (py - 11.5) / 12.0;
            for (let px = 0; px < 24; px++) {
              const i = (py * 24 + px) * 4;
              const r = data[i], g = data[i + 1], b = data[i + 2];
              // Exclude exposed skin pixels (neck/hands) via YCbCr skin filter
              const Y = 0.299 * r + 0.587 * g + 0.114 * b;
              const Cb = -0.1687 * r - 0.3313 * g + 0.5 * b + 128;
              const Cr = 0.5 * r - 0.4187 * g - 0.0813 * b + 128;
              if (Y >= 55 && Y <= 225 && Cb >= 82 && Cb <= 132 && Cr >= 134 && Cr <= 174 && r > b + 18 && r > g + 6) {
                continue;
              }
              const dx = (px - 11.5) / 12.0;
              const w = Math.exp(-1.2 * (dx * dx + dy * dy));
              totW += w;

              const rf = r / 255, gf = g / 255, bf = b / 255;
              const maxC = Math.max(rf, gf, bf);
              const minC = Math.min(rf, gf, bf);
              const d = maxC - minC;
              const s = maxC === 0 ? 0 : d / maxC;
              if (s >= 0.21 && maxC >= 0.18 && d > 0.0001) {
                let h = 0;
                if (maxC === rf) h = 60 * (((gf - bf) / d) % 6);
                else if (maxC === gf) h = 60 * ((bf - rf) / d + 2);
                else h = 60 * ((rf - gf) / d + 4);
                if (h < 0) h += 360;
                const bin = Math.floor((h / 360) * 12) % 12;
                hist[bin] += w;
                chromaW += w;
              } else {
                const lbin = Math.min(3, Math.floor(maxC * 4));
                hist[12 + lbin] += w;
              }
            }
          }
          let normSq = 0;
          for (let k = 0; k < 16; k++) normSq += hist[k] * hist[k];
          const norm = Math.sqrt(normSq);
          if (norm > 1e-6) {
            for (let k = 0; k < 16; k++) hist[k] /= norm;
          }
          return { hist, chroma: totW > 1e-6 ? (chromaW / totW) : 0 };
        };

        const aspect = bh / Math.max(1, bw);
        const upper = aspect > 1.55
          ? sampleZone(0.22, 0.22, 0.78, 0.56)
          : sampleZone(0.24, 0.30, 0.76, 0.72);
        const lower = aspect > 1.55
          ? sampleZone(0.24, 0.56, 0.76, 0.86)
          : sampleZone(0.24, 0.62, 0.76, 0.92);
        return { upper: upper.hist, lower: lower.hist, chroma: upper.chroma };
      } catch (e) {
        return null;
      }
    }

    function comparePersonReIdSignature(sigA, sigB) {
      if (!sigA || !sigB || !sigA.upper || !sigB.upper) return null;
      let uDot = 0, lDot = 0;
      for (let k = 0; k < 16; k++) {
        uDot += sigA.upper[k] * sigB.upper[k];
        lDot += sigA.lower[k] * sigB.lower[k];
      }
      return {
        upperSim: uDot,
        lowerSim: lDot,
        combined: 0.72 * uDot + 0.28 * lDot
      };
    }

    function blendReIdSignature(prevSig, newSig, alpha = 0.25) {
      if (!prevSig) return newSig;
      if (!newSig) return prevSig;
      const u = new Float32Array(16);
      const l = new Float32Array(16);
      let uSq = 0, lSq = 0;
      for (let k = 0; k < 16; k++) {
        u[k] = prevSig.upper[k] * (1 - alpha) + newSig.upper[k] * alpha;
        l[k] = prevSig.lower[k] * (1 - alpha) + newSig.lower[k] * alpha;
        uSq += u[k] * u[k];
        lSq += l[k] * l[k];
      }
      const uN = Math.sqrt(uSq) || 1;
      const lN = Math.sqrt(lSq) || 1;
      for (let k = 0; k < 16; k++) {
        u[k] /= uN;
        l[k] /= lN;
      }
      return {
        upper: u,
        lower: l,
        chroma: prevSig.chroma * (1 - alpha) + newSig.chroma * alpha
      };
    }

    function recordIdentifiedReIdMemory(ent, camId, now) {
      if (!ent || !ent.isIdentified || ent._reidRecovered || !ent.name || !ent._reidSig) return;
      const camKey = String(camId || 'default');
      if (!recentIdentifiedReIdCache[camKey]) recentIdentifiedReIdCache[camKey] = {};
      const key = ent.name.toLowerCase();
      const prev = recentIdentifiedReIdCache[camKey][key];
      const blendedSig = prev ? blendReIdSignature(prev.sig, ent._reidSig, 0.30) : ent._reidSig;
      recentIdentifiedReIdCache[camKey][key] = {
        name: ent.name,
        category: ent.category || 'employee',
        role_title: ent.role_title || 'Staff',
        isVIP: Boolean(ent.isVIP),
        isEmployee: Boolean(ent.isEmployee),
        faceConfidence: ent.faceConfidence || ent.confidence || '82%',
        sig: blendedSig,
        lastX: ent.targetX !== undefined ? ent.targetX : ent.x,
        lastY: ent.targetY !== undefined ? ent.targetY : ent.y,
        lastW: ent.targetW !== undefined ? ent.targetW : ent.w,
        lastH: ent.targetH !== undefined ? ent.targetH : ent.h,
        lastSeen: now
      };
    }

    function tryRecoverIdentityFromReId(ent, camId, canvasW, now) {
      if (!ent || ent.isIdentified || ent.customTagged || !ent._reidSig) return false;
      const camKey = String(camId || 'default');
      const camCache = recentIdentifiedReIdCache[camKey];
      if (!camCache) return false;

      const entCx = (ent.targetX !== undefined ? ent.targetX : ent.x) + (ent.targetW || ent.w) * 0.5;
      const entCy = (ent.targetY !== undefined ? ent.targetY : ent.y) + (ent.targetH || ent.h) * 0.5;
      const entH = Math.max(1, ent.targetH || ent.h);

      const candidates = [];
      for (const [key, rec] of Object.entries(camCache)) {
        const ageMs = now - (rec.lastSeen || 0);
        if (ageMs > 35000) {
          delete camCache[key];
          continue;
        }
        // Never duplicate an identity already actively visible on ANY other tracked box
        const alreadyActive = activeHumanEntities.some(
          e => e !== ent && e.name && e.name.toLowerCase() === key
        );
        if (alreadyActive) continue;

        const sim = comparePersonReIdSignature(ent._reidSig, rec.sig);
        if (!sim) continue;
        const recCx = rec.lastX + rec.lastW * 0.5;
        const recCy = rec.lastY + rec.lastH * 0.5;
        const dist = Math.hypot(entCx - recCx, entCy - recCy);
        const hRatio = Math.max(entH, rec.lastH) / Math.max(1, Math.min(entH, rec.lastH));
        if (hRatio > 1.55) continue;

        candidates.push({ rec, sim, dist, ageMs });
      }
      if (candidates.length === 0) return false;

      candidates.sort((a, b) => b.sim.combined - a.sim.combined);
      const best = candidates[0];
      const secondComb = candidates.length > 1 ? candidates[1].sim.combined : 0;
      const margin = best.sim.combined - secondComb;

      // UNIFORM COLLISION GUARD: If ANY other person currently on screen wears virtually the same outfit/uniform
      // (e.g. multiple students/staff in white shirts & grey pants), NEVER guess identity from clothing!
      const hasUniformLookalikeOnScreen = activeHumanEntities.some(other => {
        if (other === ent || !other._reidSig) return false;
        const oSim = comparePersonReIdSignature(other._reidSig, best.rec.sig);
        return Boolean(oSim && oSim.upperSim >= 0.80 && oSim.combined >= 0.78);
      });
      if (hasUniformLookalikeOnScreen) return false;

      const isChromatic = (best.rec.sig.chroma >= 0.42 && ent._reidSig.chroma >= 0.38);
      const maxChromaticDist = Math.min(260, Math.max(160, (canvasW || 960) * 0.28));
      const maxNeutralDist = Math.min(120, Math.max(80, (canvasW || 960) * 0.13));
      const chromaticPass = isChromatic && best.ageMs <= 18000 && best.dist <= maxChromaticDist && best.sim.upperSim >= 0.88 && best.sim.combined >= 0.82 && (candidates.length === 1 || margin >= 0.11);
      // Neutral/white/grey/black clothes: bridge brief flicker (<3.5s, <=120px) OR same-seat desk continuity (<=55px, <=30s)
      // so staff seated at their own computer desk in dark/striped clothes stay recognized even when turning sideways!
      const neutralPass = (!isChromatic) && best.ageMs <= 3500 && best.dist <= maxNeutralDist && best.sim.upperSim >= 0.92 && best.sim.combined >= 0.90 && (candidates.length === 1 || margin >= 0.12);
      const sameSeatPass = (!isChromatic) && best.ageMs <= 30000 && best.dist <= 55 && best.sim.upperSim >= 0.92 && best.sim.combined >= 0.90 && (candidates.length === 1 || margin >= 0.12);

      if (!chromaticPass && !neutralPass && !sameSeatPass) return false;

      const r = best.rec;
      ent.name = r.name;
      ent.category = r.category;
      ent.role_title = r.role_title;
      ent.isVIP = r.isVIP;
      ent.isEmployee = r.isEmployee;
      ent.isIdentified = true;
      ent._reidRecovered = true;
      ent.faceConfidence = r.faceConfidence;
      ent.confidence = r.faceConfidence;
      ent.label = `[${r.isVIP ? 'VIP' : (r.isEmployee ? 'KARYAWAN' : 'PENGUNJUNG')}] ${r.name}`;
      ent._strangerStrikes = 0;
      return true;
    }

    // Hard global invariant: NEVER allow two active boxes on screen to hold the exact same person name!
    function enforceUniqueActiveIdentities() {
      if (!Array.isArray(activeHumanEntities) || activeHumanEntities.length < 2) return;
      const byName = new Map();
      for (const ent of activeHumanEntities) {
        if (!ent || !ent.name) continue;
        const key = String(ent.name).trim().toLowerCase();
        if (!key) continue;
        const score = (ent.customTagged ? 1000 : 0)
          + (!ent._reidRecovered ? 500 : 0)
          + (parseFloat(ent.faceConfidence || ent.confidence || '0') || 0);
        const prev = byName.get(key);
        if (!prev) {
          byName.set(key, { ent, score });
        } else {
          // Keep the stronger/biometrically-verified box and reset the weaker duplicate back to Pengunjung
          const loser = (score > prev.score) ? prev.ent : ent;
          if (score > prev.score) {
            byName.set(key, { ent, score });
          }
          if (!loser.customTagged) {
            loser.name = '';
            loser.category = 'guest';
            loser.role_title = 'Pengunjung';
            loser.isVIP = false;
            loser.isEmployee = false;
            loser.isIdentified = false;
            loser._reidRecovered = false;
            loser.faceConfidence = null;
            loser.label = 'ORANG (Pengunjung)';
            loser._matchCandidate = '';
            loser._matchVotes = 0;
            loser._strangerStrikes = 0;
          }
        }
      }
      // Also prevent two boxes from showing the exact same anonymous Auto-ID (VIS-xxx) simultaneously
      const byAutoVis = new Map();
      for (const ent of activeHumanEntities) {
        if (!ent || ent.isIdentified || !ent.autoVisitorId) continue;
        const vKey = String(ent.autoVisitorId).trim().toUpperCase();
        const prev = byAutoVis.get(vKey);
        const vScore = (ent.autoVisitCount || 1) * 10 + (ent._seenHits || 0);
        if (!prev) {
          byAutoVis.set(vKey, { ent, score: vScore });
        } else {
          const loser = (vScore > prev.score) ? prev.ent : ent;
          if (vScore > prev.score) byAutoVis.set(vKey, { ent, score: vScore });
          loser.autoVisitorId = '';
          loser.autoVisitCount = 0;
          loser.autoTodayVisits = 0;
          loser.label = 'ORANG (Pengunjung)';
        }
      }
    }

    // =========================================================================
    // SEATED-PRESENCE ANTI-FLICKER VERIFIER (16x16 SPATIAL NCC + MAD + RE-ID)
    // Prevents boxes on seated/hijab staff from blinking off while sitting still,
    // while dropping immediately (~1.2s) the instant they actually vacate the chair.
    // =========================================================================
    let _seatedPatchCanvas = null;
    let _seatedPatchCtx = null;

    function extractSeatedPatch16(videoOrCanvas, bx, by, bw, bh) {
      if (!videoOrCanvas || bw < 14 || bh < 20) return null;
      try {
        const srcW = videoOrCanvas.videoWidth || videoOrCanvas.width || 1280;
        const srcH = videoOrCanvas.videoHeight || videoOrCanvas.height || 720;
        const sx = Math.max(0, Math.min(srcW - 4, Math.round(bx)));
        const sy = Math.max(0, Math.min(srcH - 4, Math.round(by)));
        const sw = Math.max(4, Math.min(srcW - sx, Math.round(bw)));
        const sh = Math.max(4, Math.min(srcH - sy, Math.round(bh)));
        if (!_seatedPatchCanvas) {
          _seatedPatchCanvas = document.createElement('canvas');
          _seatedPatchCanvas.width = 16;
          _seatedPatchCanvas.height = 16;
          _seatedPatchCtx = _seatedPatchCanvas.getContext('2d', { willReadFrequently: true });
        }
        _seatedPatchCtx.drawImage(videoOrCanvas, sx, sy, sw, sh, 0, 0, 16, 16);
        const d = _seatedPatchCtx.getImageData(0, 0, 16, 16).data;
        const g = new Float32Array(256);
        for (let i = 0; i < 256; i++) {
          const p = i * 4;
          g[i] = 0.299 * d[p] + 0.587 * d[p + 1] + 0.114 * d[p + 2];
        }
        return g;
      } catch (e) {
        return null;
      }
    }

    function compareSeatedPatch16(a, b) {
      if (!a || !b || a.length !== 256 || b.length !== 256) return null;
      let sumA = 0, sumB = 0, absDiff = 0;
      for (let i = 0; i < 256; i++) {
        sumA += a[i];
        sumB += b[i];
        absDiff += Math.abs(a[i] - b[i]);
      }
      const meanA = sumA / 256;
      const meanB = sumB / 256;
      let num = 0, denA = 0, denB = 0;
      for (let i = 0; i < 256; i++) {
        const da = a[i] - meanA;
        const db = b[i] - meanB;
        num += da * db;
        denA += da * da;
        denB += db * db;
      }
      const ncc = num / (Math.sqrt(denA * denB) + 1e-6);
      const mad = absDiff / 256;
      return { ncc, mad };
    }

    function isSeatedPersonStillPresent(video, ent, canvas, now) {
      if (!video || !ent || !ent._seatedPatch16 || (ent._seenHits || 0) < 2) return false;
      // If backend YOLOv8n confirmed NO person at this spot twice (~1.9s), NEVER hold a ghost box!
      if ((ent._yoloMisses || 0) >= 2) return false;
      const speed = Math.hypot(ent.vx || 0, ent.vy || 0);
      if (speed >= 5) return false;
      if (ent._lastPresenceCheck && (now - ent._lastPresenceCheck) < 350) {
        return Boolean(ent._lastPresenceValid);
      }
      ent._lastPresenceCheck = now;
      const vw = video.videoWidth || 0;
      const vh = video.videoHeight || 0;
      if (vw === 0 || vh === 0 || !canvas || canvas.width === 0 || canvas.height === 0) {
        ent._lastPresenceValid = false;
        return false;
      }
      const sx = vw / canvas.width;
      const sy = vh / canvas.height;
      const tx = (ent.targetX !== undefined ? ent.targetX : ent.x) * sx;
      const ty = (ent.targetY !== undefined ? ent.targetY : ent.y) * sy;
      const tw = (ent.targetW !== undefined ? ent.targetW : ent.w) * sx;
      const th = (ent.targetH !== undefined ? ent.targetH : ent.h) * sy;

      const curPatch = extractSeatedPatch16(video, tx, ty, tw, th);
      const pCmp = compareSeatedPatch16(ent._seatedPatch16, curPatch);
      if (!pCmp || pCmp.ncc < 0.78 || pCmp.mad > 18.0) {
        ent._lastPresenceValid = false;
        return false;
      }
      if (ent._reidSig) {
        const curSig = extractPersonReIdSignature(video, tx, ty, tw, th);
        const rCmp = comparePersonReIdSignature(ent._reidSig, curSig);
        if (rCmp && (rCmp.upperSim < 0.88 || rCmp.combined < 0.88)) {
          ent._lastPresenceValid = false;
          return false;
        }
      }
      ent._lastPresenceValid = true;
      return true;
    }

    // =========================================================================
    // HUAWEI HOLOSENS IVS ENTERPRISE SURVEILLANCE BOUNDING BOX & TELEMETRY HUD
    // Crisp architectural geometry, zero neon glow, zero emoji clutter
    // =========================================================================
    function drawSurveillancePedestrianReticle(ctx, bx, by, bw, bh, ent) {
      ctx.save();
      bx = Math.round(bx);
      by = Math.round(by);
      bw = Math.round(bw);
      bh = Math.round(bh);

      const canvasW = ctx.canvas ? ctx.canvas.width : 960;
      const canvasH = ctx.canvas ? ctx.canvas.height : 540;
      const isHovered = Boolean(typeof hoveredEntity !== 'undefined' && hoveredEntity === ent);
      const isVIP = ent.isVIP || (ent.category === 'vip');
      const isEmployee = ent.isEmployee || (ent.category === 'employee');
      const isBlacklist = (ent.category === 'blacklist');
      const isVerified = Boolean(ent.isIdentified || ent.customTagged || isVIP || isEmployee || isBlacklist);
      const hasAutoVisitor = Boolean(!isVerified && ent.autoVisitorId);
      const autoVisitNum = hasAutoVisitor ? Math.max(1, Number(ent.autoVisitCount || 1)) : 0;
      const isRepeatAutoVisitor = hasAutoVisitor && autoVisitNum >= 2;

      // Calibrated Huawei Enterprise semantic palette (zero electric cyan slop)
      const accent = isBlacklist ? '#E53935'
        : (isVIP ? '#E09600'
        : (isEmployee ? '#2F7CF6'
        : (isRepeatAutoVisitor ? '#14B8A6'
        : (hasAutoVisitor ? '#38BDF8'
        : (isHovered ? '#D8E1EC' : '#9FB2C9')))));
      const roleCode = isBlacklist ? 'WASPADA'
        : (isVIP ? 'VIP'
        : (isEmployee ? 'STAF'
        : (isRepeatAutoVisitor ? 'REPEAT' : 'TAMU')));
      const uiFont = '"Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif';
      const monoFont = '"JetBrains Mono", ui-monospace, SFMono-Regular, Menlo, monospace';

      // 1. Subtle Full Architectural Frame + Hover Tint (zero shadowBlur!)
      if (isHovered) {
        ctx.fillStyle = hexToRgba(accent, 0.06);
        ctx.fillRect(bx, by, bw, bh);
      }

      // Crisp 1px perimeter guide with subtle dark under-stroke for bright-background legibility
      ctx.strokeStyle = 'rgba(0, 0, 0, 0.30)';
      ctx.lineWidth = 2.0;
      ctx.strokeRect(bx + 0.5, by + 0.5, Math.max(1, bw - 1), Math.max(1, bh - 1));

      ctx.strokeStyle = hexToRgba(accent, isHovered ? 0.62 : (isVerified ? 0.42 : 0.30));
      ctx.lineWidth = 1.0;
      ctx.strokeRect(bx + 0.5, by + 0.5, Math.max(1, bw - 1), Math.max(1, bh - 1));

      // 2. Sharp-Miter Huawei IVS Corner Brackets (precision architectural framing)
      const armW = Math.min(18, Math.max(9, Math.round(bw * 0.16)));
      const armH = Math.min(18, Math.max(9, Math.round(bh * 0.12)));

      const traceCorners = () => {
        ctx.beginPath();
        // Top-Left
        ctx.moveTo(bx, by + armH); ctx.lineTo(bx, by); ctx.lineTo(bx + armW, by);
        // Top-Right
        ctx.moveTo(bx + bw - armW, by); ctx.lineTo(bx + bw, by); ctx.lineTo(bx + bw, by + armH);
        // Bottom-Left
        ctx.moveTo(bx, by + bh - armH); ctx.lineTo(bx, by + bh); ctx.lineTo(bx + armW, by + bh);
        // Bottom-Right
        ctx.moveTo(bx + bw - armW, by + bh); ctx.lineTo(bx + bw, by + bh); ctx.lineTo(bx + bw, by + bh - armH);
      };

      ctx.lineCap = 'square';
      ctx.lineJoin = 'miter';
      // Contrast backing so brackets stay sharp on white tiles/desks without glow
      ctx.strokeStyle = 'rgba(0, 0, 0, 0.45)';
      ctx.lineWidth = isHovered ? 4.0 : 3.2;
      traceCorners();
      ctx.stroke();

      const isSoftFallback = Boolean(typeof isFaceBoxOnlyMode !== 'undefined' && isFaceBoxOnlyMode && ent && ent._displayExactFace === false && !isVerified && !hasAutoVisitor);
      ctx.strokeStyle = isSoftFallback ? hexToRgba(accent, isHovered ? 0.85 : 0.48) : accent;
      ctx.lineWidth = isHovered ? 2.4 : (isSoftFallback ? 1.5 : 2.1);
      traceCorners();
      ctx.stroke();

      // Subtle DSLR/HoloSens midpoint autofocus lock ticks when tightly locked onto a real face
      if (ent && ent._displayExactFace && bw >= 34 && bh >= 34) {
        const tick = 3;
        const mx = bx + bw * 0.5, my = by + bh * 0.5;
        ctx.strokeStyle = hexToRgba(accent, 0.85);
        ctx.lineWidth = 1.4;
        ctx.beginPath();
        ctx.moveTo(mx, by); ctx.lineTo(mx, by + tick);
        ctx.moveTo(mx, by + bh); ctx.lineTo(mx, by + bh - tick);
        ctx.moveTo(bx, my); ctx.lineTo(bx + tick, my);
        ctx.moveTo(bx + bw, my); ctx.lineTo(bx + bw - tick, my);
        ctx.stroke();
      }

      // 3. Minimalist Floor Baseline Contact Tick (replaces sci-fi UFO ellipse)
      const footX = Math.round(bx + bw * 0.5);
      const footY = by + bh;
      if (ent.isTouchingLine) {
        ctx.strokeStyle = '#E09600';
        ctx.lineWidth = 2.0;
        ctx.beginPath();
        ctx.moveTo(footX - 12, footY);
        ctx.lineTo(footX + 12, footY);
        ctx.stroke();

        ctx.font = `600 9px ${monoFont}`;
        const touchText = 'MELINTAS';
        const ttw = ctx.measureText(touchText).width;
        const twBox = ttw + 12;
        const tbx = Math.max(6, Math.min(canvasW - twBox - 6, footX - twBox / 2));
        const tby = Math.min(canvasH - 20, footY + 5);
        ctx.fillStyle = 'rgba(11, 13, 16, 0.90)';
        ctx.fillRect(tbx, tby, twBox, 16);
        ctx.fillStyle = '#E09600';
        ctx.fillRect(tbx, tby, 2.5, 16);
        ctx.strokeStyle = 'rgba(224, 150, 0, 0.45)';
        ctx.lineWidth = 1;
        ctx.strokeRect(tbx + 0.5, tby + 0.5, twBox - 1, 15);
        ctx.fillStyle = '#F5C451';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(touchText, tbx + twBox / 2 + 1, tby + 8.5);
      } else {
        // Subtle 10px optical baseline tick on floor anchor
        ctx.strokeStyle = hexToRgba(accent, 0.65);
        ctx.lineWidth = 1.5;
        ctx.beginPath();
        ctx.moveTo(footX - 5, footY);
        ctx.lineTo(footX + 5, footY);
        ctx.stroke();
      }

      // 4. Huawei IVS Architectural Header Plate (Top-Left Flush, Sharp 2px Corners, Zero Emojis)
      const rawName = (ent.name || '').trim();
      const cleanName = rawName
        ? rawName.replace(/^\[.*?\]\s*/g, '')
        : (hasAutoVisitor ? ent.autoVisitorId : 'Pengunjung');
      const rawConf = (ent.isIdentified && ent.faceConfidence) ? ent.faceConfidence : ent.confidence;
      const confStr = hasAutoVisitor
        ? `${autoVisitNum}x`
        : (rawConf ? (String(rawConf).includes('%') ? rawConf : `${Math.round(rawConf)}%`) : '');

      ctx.font = `600 9px ${monoFont}`;
      const codeW = ctx.measureText(roleCode).width;
      ctx.font = `600 11px ${uiFont}`;
      const nameW = ctx.measureText(cleanName).width;
      ctx.font = `500 10px ${monoFont}`;
      const confW = confStr ? ctx.measureText(confStr).width : 0;

      const tagH = 22;
      const innerPadL = 9; // 3px left accent strip + 6px gap
      const sepGap = 11;   // divider spacing between roleCode & name
      const confGap = confStr ? 10 : 0;
      const tagW = Math.ceil(innerPadL + codeW + sepGap + nameW + confGap + confW + 8);
      const tagX = Math.max(4, Math.min(canvasW - tagW - 4, bx));
      let tagY = by - tagH - 4;
      const flippedToBottom = tagY < 4;
      if (flippedToBottom) tagY = Math.min(canvasH - tagH - 4, by + bh + 4);

      // Matte Obsidian Plate + Subtle Shadow Depth (no neon glow)
      ctx.save();
      ctx.shadowColor = 'rgba(0, 0, 0, 0.35)';
      ctx.shadowBlur = 6;
      ctx.shadowOffsetY = 2;
      ctx.fillStyle = 'rgba(11, 13, 16, 0.90)';
      ctx.beginPath();
      if (ctx.roundRect) ctx.roundRect(tagX, tagY, tagW, tagH, 2);
      else ctx.rect(tagX, tagY, tagW, tagH);
      ctx.fill();
      ctx.restore();

      // Subtle Hairline Border
      ctx.strokeStyle = isHovered ? hexToRgba(accent, 0.72) : (isVerified ? hexToRgba(accent, 0.42) : 'rgba(255, 255, 255, 0.14)');
      ctx.lineWidth = 1;
      ctx.beginPath();
      if (ctx.roundRect) ctx.roundRect(tagX + 0.5, tagY + 0.5, tagW - 1, tagH - 1, 2);
      else ctx.rect(tagX + 0.5, tagY + 0.5, tagW - 1, tagH - 1);
      ctx.stroke();

      // Huawei Signature 3px Vertical Semantic Accent Bar on Left Edge
      ctx.fillStyle = accent;
      ctx.fillRect(tagX, tagY, 3, tagH);

      const midTagY = tagY + tagH / 2 + 0.5;
      ctx.textBaseline = 'middle';
      ctx.textAlign = 'left';

      // Role Micro-Tag (VIP / STAF / WASPADA / TAMU)
      ctx.font = `600 9px ${monoFont}`;
      ctx.fillStyle = accent;
      ctx.fillText(roleCode, tagX + innerPadL, midTagY);

      // Hairline Divider
      const divX = Math.round(tagX + innerPadL + codeW + 5.5) + 0.5;
      ctx.strokeStyle = 'rgba(255, 255, 255, 0.16)';
      ctx.lineWidth = 1;
      ctx.beginPath();
      ctx.moveTo(divX, tagY + 5);
      ctx.lineTo(divX, tagY + tagH - 5);
      ctx.stroke();

      // Primary Identity Label
      ctx.font = `600 11px ${uiFont}`;
      ctx.fillStyle = '#F3F5F8';
      ctx.fillText(cleanName, tagX + innerPadL + codeW + sepGap, midTagY);

      // Confidence / Visit-Frequency Telemetry (Tabular Mono)
      if (confStr) {
        ctx.font = `${hasAutoVisitor ? '700' : '500'} 10px ${monoFont}`;
        ctx.fillStyle = (isVerified || hasAutoVisitor) ? accent : 'rgba(186, 198, 214, 0.85)';
        ctx.textAlign = 'right';
        ctx.fillText(confStr, tagX + tagW - 7, midTagY);
      }

      // 5. Minimalist Action / Role Footer Strip (Zero Emojis, Clean Click Affordance)
      const hasCustomRole = Boolean(ent.role_title && ent.role_title !== 'Staff' && ent.role_title !== 'Pengunjung');
      let subText = '';
      if (isClothingColorEnabled) {
        const clothLbl = ent.clothing?.colorName || 'Pakaian';
        if (hasCustomRole) subText = `${ent.role_title}  ·  ${clothLbl}`;
        else if (hasAutoVisitor) subText = `Datang ${autoVisitNum}x  ·  ${clothLbl}`;
        else if (ent.customTagged || ent.name) subText = `${clothLbl}  ·  Edit`;
        else subText = `${clothLbl}  ·  + Beri Nama`;
      } else {
        if (hasCustomRole) subText = isHovered ? `${ent.role_title}  ·  Edit` : ent.role_title;
        else if (hasAutoVisitor) subText = isRepeatAutoVisitor ? `Kunjungan ke-${autoVisitNum}  ·  + Beri Nama` : 'Tamu Baru (1x)  ·  + Beri Nama';
        else if (ent.customTagged || ent.name) subText = 'Edit Nama';
        else subText = '+ Beri Nama';
      }

      ctx.font = `500 9.5px ${uiFont}`;
      const subTextW = ctx.measureText(subText).width;
      const showSwatch = Boolean(isClothingColorEnabled && ent.clothing?.hex);
      const swatchSpace = showSwatch ? 12 : 0;
      const subH = 18;
      const subW = Math.ceil(subTextW + swatchSpace + 14);
      const subX = Math.max(4, Math.min(canvasW - subW - 4, bx));
      let subY = flippedToBottom ? Math.max(4, by - subH - 4) : Math.min(canvasH - subH - 4, by + bh + 4);
      if (ent.isTouchingLine && !flippedToBottom) {
        subY = Math.max(4, by + bh - subH - 4);
      }

      ctx.fillStyle = isHovered ? 'rgba(22, 27, 36, 0.94)' : 'rgba(11, 13, 16, 0.82)';
      ctx.beginPath();
      if (ctx.roundRect) ctx.roundRect(subX, subY, subW, subH, 2);
      else ctx.rect(subX, subY, subW, subH);
      ctx.fill();

      ctx.strokeStyle = isHovered ? hexToRgba(accent, 0.65) : 'rgba(255, 255, 255, 0.12)';
      ctx.lineWidth = 1;
      ctx.beginPath();
      if (ctx.roundRect) ctx.roundRect(subX + 0.5, subY + 0.5, subW - 1, subH - 1, 2);
      else ctx.rect(subX + 0.5, subY + 0.5, subW - 1, subH - 1);
      ctx.stroke();

      if (showSwatch) {
        ctx.fillStyle = ent.clothing.hex;
        ctx.fillRect(subX + 6, subY + 6, 6, 6);
        ctx.strokeStyle = 'rgba(255, 255, 255, 0.30)';
        ctx.lineWidth = 0.75;
        ctx.strokeRect(subX + 6, subY + 6, 6, 6);
      }

      ctx.fillStyle = isHovered ? '#FFFFFF' : 'rgba(209, 217, 228, 0.88)';
      ctx.textAlign = 'left';
      ctx.textBaseline = 'middle';
      ctx.fillText(subText, subX + 7 + swatchSpace, subY + subH / 2 + 0.5);

      ctx.restore();
    }

    // =========================================================================
    // TRIPWIRE PEOPLE COUNTING LINE (CUSTOMIZABLE IN / OUT / TOTAL COUNTER)
    // =========================================================================
    let countingLineFlashUntil = 0;
    let countingLineDraggingHandle = null; // null | 'p1' | 'p2' | 'line'
    let hoveredCountingLineHandle = null; // null | 'p1' | 'p2' | 'line'
    let countingLineDragStart = null;
    let countingLineConfig = null;

    function getCountingLineStorageKey() {
      const camId = (currentAICamera && currentAICamera.id) ? currentAICamera.id : 'default';
      return `loewix_counting_line_${camId}`;
    }

    function getDefaultCountingLineConfig() {
      return {
        enabled: true,
        mode: 'both', // 'in' | 'out' | 'both'
        color: '#0A84FF',
        p1: { x: 0.12, y: 0.80 },
        p2: { x: 0.88, y: 0.46 },
        countIn: 0,
        countOut: 0,
        countTotal: 0
      };
    }

    function loadCountingLineConfig() {
      try {
        const raw = localStorage.getItem(getCountingLineStorageKey());
        if (raw) {
          countingLineConfig = Object.assign(getDefaultCountingLineConfig(), JSON.parse(raw));
        } else {
          countingLineConfig = getDefaultCountingLineConfig();
        }
      } catch (e) {
        countingLineConfig = getDefaultCountingLineConfig();
      }

      // Migrate legacy neon cyan default to Apple System Blue
      if (countingLineConfig && String(countingLineConfig.color || '').toLowerCase() === '#00f0ff') {
        countingLineConfig.color = '#0A84FF';
      }

      // Pastikan titik kontrol A dan B selalu strictly di dalam area live feed CCTV
      if (countingLineConfig) {
        if (!countingLineConfig.p1) countingLineConfig.p1 = { x: 0.10, y: 0.82 };
        if (!countingLineConfig.p2) countingLineConfig.p2 = { x: 0.88, y: 0.44 };
        countingLineConfig.p1.x = Math.max(0.04, Math.min(0.96, countingLineConfig.p1.x));
        countingLineConfig.p1.y = Math.max(0.07, Math.min(0.93, countingLineConfig.p1.y));
        countingLineConfig.p2.x = Math.max(0.04, Math.min(0.96, countingLineConfig.p2.x));
        countingLineConfig.p2.y = Math.max(0.07, Math.min(0.93, countingLineConfig.p2.y));
      }

      updateCountingLineHUD();
      return countingLineConfig;
    }

    function saveCountingLineConfig() {
      if (!countingLineConfig) return;
      try {
        localStorage.setItem(getCountingLineStorageKey(), JSON.stringify(countingLineConfig));
      } catch (e) {}
      updateCountingLineHUD();
    }

    function toggleCountingLineState(enabled) {
      if (!countingLineConfig) loadCountingLineConfig();
      countingLineConfig.enabled = !!enabled;
      saveCountingLineConfig();
      updateCountingLineHUD();
    }

    function setCountingLineMode(mode) {
      if (!countingLineConfig) loadCountingLineConfig();
      countingLineConfig.mode = mode;
      highlightCountingLineModeLabel(mode);
      saveCountingLineConfig();
      updateCountingLineHUD();
    }

    function highlightCountingLineModeLabel(mode) {
      ['in', 'out', 'both'].forEach(m => {
        const lbl = document.getElementById(`lbl-tripwire-mode-${m}`);
        if (!lbl) return;
        if (m === mode) {
          lbl.style.borderColor = (m === 'in' ? '#30D158' : (m === 'out' ? '#FF453A' : '#0A84FF'));
          lbl.style.background = (m === 'in' ? 'rgba(48, 209, 88, 0.14)' : (m === 'out' ? 'rgba(255, 69, 58, 0.14)' : 'rgba(10, 132, 255, 0.14)'));
        } else {
          lbl.style.borderColor = 'rgba(255, 255, 255, 0.10)';
          lbl.style.background = 'rgba(22, 25, 32, 0.6)';
        }
      });
    }

    function setCountingLineColor(color) {
      if (!countingLineConfig) loadCountingLineConfig();
      countingLineConfig.color = color;
      const colorPicker = document.getElementById('tripwire-color-picker');
      if (colorPicker) colorPicker.value = color;
      saveCountingLineConfig();
      updateCountingLineHUD();
    }

    function setCountingLinePresetPos(preset) {
      if (!countingLineConfig) loadCountingLineConfig();
      if (preset === 'bottom') {
        countingLineConfig.p1 = { x: 0.12, y: 0.76 };
        countingLineConfig.p2 = { x: 0.88, y: 0.76 };
      } else if (preset === 'middle') {
        countingLineConfig.p1 = { x: 0.12, y: 0.52 };
        countingLineConfig.p2 = { x: 0.88, y: 0.52 };
      } else if (preset === 'diagonal' || preset === 'lantai' || preset === 'floor') {
        // Mengikuti alur kemiringan dasar lantai CCTV (perspektif showroom)
        countingLineConfig.p1 = { x: 0.10, y: 0.82 };
        countingLineConfig.p2 = { x: 0.88, y: 0.44 };
      }
      saveCountingLineConfig();
      updateCountingLineHUD();
      if (typeof resetAllEntityTripwireStates === 'function') resetAllEntityTripwireStates();
    }

    function resetCountingLineStats() {
      if (!countingLineConfig) loadCountingLineConfig();
      countingLineConfig.countIn = 0;
      countingLineConfig.countOut = 0;
      countingLineConfig.countTotal = 0;
      _recentTripwireCrossings = [];
      if (typeof resetAllEntityTripwireStates === 'function') resetAllEntityTripwireStates();
      saveCountingLineConfig();
      updateCountingLineHUD();
    }

    function openCountingLineModal() {
      if (!countingLineConfig) loadCountingLineConfig();

      const toggle = document.getElementById('tripwire-enable-toggle');
      if (toggle) toggle.checked = !!countingLineConfig.enabled;

      const mode = countingLineConfig.mode || 'both';
      const radio = document.querySelector(`input[name="tripwire_mode"][value="${mode}"]`);
      if (radio) radio.checked = true;
      highlightCountingLineModeLabel(mode);

      const colorPicker = document.getElementById('tripwire-color-picker');
      if (colorPicker) colorPicker.value = countingLineConfig.color || '#0A84FF';

      openModal('modalCountingLineSettings');
    }

    function updateCountingLineHUD() {
      const hud = document.getElementById('ai-tripwire-hud');
      if (!hud) return;
      if (!countingLineConfig || !countingLineConfig.enabled) {
        hud.style.display = 'none';
        return;
      }
      hud.style.display = 'flex';
      const lineColor = countingLineConfig.color || '#0A84FF';
      hud.style.borderColor = 'var(--border-color)';
      hud.style.borderLeftColor = lineColor;

      const dot = document.getElementById('tripwire-dot');
      if (dot) {
        dot.style.background = lineColor;
        dot.style.boxShadow = 'none';
      }

      const titleEl = document.getElementById('tripwire-hud-title');
      const statIn = document.getElementById('tripwire-stat-in');
      const statOut = document.getElementById('tripwire-stat-out');
      const statTotal = document.getElementById('tripwire-stat-total');

      const valIn = document.getElementById('tripwire-val-in');
      const valOut = document.getElementById('tripwire-val-out');
      const valTotal = document.getElementById('tripwire-val-total');

      if (valIn) valIn.textContent = countingLineConfig.countIn || 0;
      if (valOut) valOut.textContent = countingLineConfig.countOut || 0;
      if (valTotal) valTotal.textContent = countingLineConfig.countTotal || 0;

      const mode = countingLineConfig.mode || 'both';
      if (mode === 'in') {
        if (titleEl) titleEl.textContent = 'GARIS HITUNG: MASUK';
        if (statIn) statIn.style.display = 'inline-flex';
        if (statOut) statOut.style.display = 'none';
        if (statTotal) statTotal.style.display = 'none';
      } else if (mode === 'out') {
        if (titleEl) titleEl.textContent = 'GARIS HITUNG: KELUAR';
        if (statIn) statIn.style.display = 'none';
        if (statOut) statOut.style.display = 'inline-flex';
        if (statTotal) statTotal.style.display = 'none';
      } else {
        if (titleEl) titleEl.textContent = 'GARIS HITUNG: DUA ARAH';
        if (statIn) statIn.style.display = 'inline-flex';
        if (statOut) statOut.style.display = 'inline-flex';
        if (statTotal) statTotal.style.display = 'inline-flex';
      }
    }

    function playTripwireChime(direction) {
      const soundBtn = document.getElementById('btn-toggle-sound');
      if (soundBtn && !soundBtn.classList.contains('active')) return;
      try {
        const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        const now = audioCtx.currentTime;

        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();

        if (direction === 'in') {
          osc.frequency.setValueAtTime(587.33, now); // D5
          osc.frequency.exponentialRampToValueAtTime(880.00, now + 0.18); // A5
        } else {
          osc.frequency.setValueAtTime(880.00, now); // A5
          osc.frequency.exponentialRampToValueAtTime(587.33, now + 0.18); // D5
        }

        gain.gain.setValueAtTime(0.20, now);
        gain.gain.exponentialRampToValueAtTime(0.01, now + 0.35);

        osc.connect(gain);
        gain.connect(audioCtx.destination);
        osc.start(now);
        osc.stop(now + 0.35);
      } catch (e) {}
    }

    function getLineSegmentIntersection(x1, y1, x2, y2, x3, y3, x4, y4) {
      const denom = (y4 - y3) * (x2 - x1) - (x4 - x3) * (y2 - y1);
      if (Math.abs(denom) < 0.0001) return null;

      const ua = ((x4 - x3) * (y1 - y3) - (y4 - y3) * (x1 - x3)) / denom;
      const ub = ((x2 - x1) * (y1 - y3) - (y2 - y1) * (x1 - x3)) / denom;

      if (ua >= 0 && ua <= 1 && ub >= 0 && ub <= 1) {
        return {
          x: x1 + ua * (x2 - x1),
          y: y1 + ua * (y2 - y1)
        };
      }
      return null;
    }

    let _recentTripwireCrossings = [];

    function resetEntityTripwireState(ent, clearPrev = false) {
      if (!ent) return;
      ent.tripwireSide = null;
      ent._twCrossedSegment = false;
      ent._twOriginAnchor = null;
      ent._twPendingSide = null;
      ent._twConfirmFrames = 0;
      ent._twRejectFrames = 0;
      ent._twLastConfirmStamp = 0;
      ent._twLastRejectStamp = 0;
      ent._twFloorNear = false;
      ent.isTouchingLine = false;
      ent.hasTouchedDuringCross = false;
      if (clearPrev) {
        ent.prevFootX = undefined;
        ent.prevFootY = undefined;
        ent.prevSignedDist = undefined;
      }
    }

    function resetAllEntityTripwireStates() {
      for (const ent of activeHumanEntities) {
        resetEntityTripwireState(ent, true);
      }
    }

    function processTripwireCrossings(canvasW, canvasH) {
      if (!countingLineConfig || !countingLineConfig.enabled || activeHumanEntities.length === 0) return;

      // Jangan pernah menghitung saat user sedang menggeser garis / titik A-B!
      if (countingLineDraggingHandle) {
        resetAllEntityTripwireStates();
        return;
      }

      const p1X = countingLineConfig.p1.x * canvasW;
      const p1Y = countingLineConfig.p1.y * canvasH;
      const p2X = countingLineConfig.p2.x * canvasW;
      const p2Y = countingLineConfig.p2.y * canvasH;

      const lineDx = p2X - p1X;
      const lineDy = p2Y - p1Y;
      const lineLen = Math.hypot(lineDx, lineDy);
      if (lineLen < 15) return;

      // Vektor normal mengarah ke sisi "IN" (Side B)
      const nx = -lineDy / lineLen;
      const ny = lineDx / lineLen;

      const now = Date.now();
      // Bersihkan riwayat pelintas global > 3.8 detik (untuk anti-double-count saat track pecah)
      if (_recentTripwireCrossings.length > 0) {
        _recentTripwireCrossings = _recentTripwireCrossings.filter(r => (now - r.time) <= 3800);
      }

      // Zona pita tipis persis di permukaan lantai (deteksi tepat di telapak kaki/sepatu, bukan dada/leher!)
      const bandHalf = 6;

      for (const ent of activeHumanEntities) {
        // Abaikan kotak wajah standalone & track baru yang belum stabil (< 3 hit / < 250ms)
        if (ent.isDirectFaceBox) continue;
        if ((ent._seenHits || 0) < 3 || (now - (ent.createdAt || now)) < 250) continue;

        // Titik KONTAK LANTAI tepat di telapak kaki/sepatu (99% dasar kotak = dasar lantai!)
        // + titik kepala/bahu atas (ent.y + max 26px) khusus untuk memastikan tubuh benar-benar berjalan,
        //   bukan orang duduk di meja yang bawah kotaknya naik-turun.
        const anchorX = ent.x + ent.w * 0.5;
        const anchorY = ent.y + ent.h * 0.99;
        const headX = ent.x + ent.w * 0.5;
        const headY = ent.y + Math.min(26, (ent.h || 120) * 0.14);
        const boxAspect = (ent.h || 1) / Math.max(1, ent.w || 1);

        const signedDist = (anchorX - p1X) * nx + (anchorY - p1Y) * ny;
        const projT = ((anchorX - p1X) * lineDx + (anchorY - p1Y) * lineDy) / (lineLen * lineLen);

        const prevX = ent.prevFootX !== undefined ? ent.prevFootX : anchorX;
        const prevY = ent.prevFootY !== undefined ? ent.prevFootY : anchorY;
        const prevSignedDist = ent.prevSignedDist !== undefined ? ent.prevSignedDist : signedDist;

        // Tolak lompatan track tidak wajar (teleport / tertukar ID detector)
        const stepDist = Math.hypot(anchorX - prevX, anchorY - prevY);
        const maxPlausibleStep = Math.max(95, (ent.w || 70) * 1.35);
        if (ent.prevFootX !== undefined && stepDist > maxPlausibleStep) {
          resetEntityTripwireState(ent, false);
          ent.prevFootX = anchorX;
          ent.prevFootY = anchorY;
          ent.prevSignedDist = signedDist;
          continue;
        }

        const trajIntersect = getLineSegmentIntersection(prevX, prevY, anchorX, anchorY, p1X, p1Y, p2X, p2Y);

        // Ambang batas presisi dasar lantai: 11px melewati garis = persis saat sepatu melangkah melewati garis lantai!
        const confirmDist = bandHalf + 5; // 11px tepat di permukaan lantai

        // Jika orang berjalan MEMUTAR di luar ujung A atau B, reset status agar tidak salah hitung saat masuk sisi seberang!
        if (trajIntersect === null && (projT < -0.06 || projT > 1.06)) {
          resetEntityTripwireState(ent, false);
          ent._twFloorNear = false;
          ent.prevFootX = anchorX;
          ent.prevFootY = anchorY;
          ent.prevSignedDist = signedDist;
          continue;
        }

        const inSegmentSpan = (projT >= -0.03 && projT <= 1.03);
        const isTouchingBand = inSegmentSpan && Math.abs(signedDist) <= bandHalf;
        ent._twFloorNear = inSegmentSpan && (Math.abs(signedDist) <= 85) && (boxAspect >= 1.15);
        const crossedCenterlineNow = (trajIntersect !== null)
          || (inSegmentSpan && ((prevSignedDist * signedDist <= 0 && prevSignedDist !== signedDist) || isTouchingBand));

        let cleanSide = null;
        if (signedDist >= confirmDist) cleanSide = 'sideB';
        else if (signedDist <= -confirmDist) cleanSide = 'sideA';

        // Inisialisasi sisi awal orang saat pertama kali berada bersih di salah satu sisi garis
        if (!ent.tripwireSide) {
          if (cleanSide) {
            ent.tripwireSide = cleanSide;
            ent._twOriginAnchor = { x: anchorX, y: anchorY, headX, headY, signedDist, time: now };
            ent._twCrossedSegment = false;
            ent._twPendingSide = null;
            ent._twConfirmFrames = 0;
            ent._twRejectFrames = 0;
            ent.isTouchingLine = false;
          } else {
            ent.isTouchingLine = isTouchingBand;
          }
          ent.prevFootX = anchorX;
          ent.prevFootY = anchorY;
          ent.prevSignedDist = signedDist;
          continue;
        }

        // Tandai jika sepatu/kaki benar-benar melewati segmen garis lantai A-B
        if (crossedCenterlineNow) {
          ent._twCrossedSegment = true;
          if (isTouchingBand) {
            ent.isTouchingLine = true;
            ent.touchHoldUntil = now + 260;
          }
        } else if (now >= (ent.touchHoldUntil || 0)) {
          ent.isTouchingLine = false;
        }

        // KASUS A: Masih bersih di sisi asal -> perbarui titik jangkar asal & batalkan jika tadi cuma menginjak lalu mundur!
        if (cleanSide === ent.tripwireSide) {
          ent._twOriginAnchor = { x: anchorX, y: anchorY, headX, headY, signedDist, time: now };
          ent._twCrossedSegment = false;
          ent._twPendingSide = null;
          ent._twConfirmFrames = 0;
          ent._twRejectFrames = 0;
          ent.isTouchingLine = false;
          ent.prevFootX = anchorX;
          ent.prevFootY = anchorY;
          ent.prevSignedDist = signedDist;
          continue;
        }

        // KASUS B: Sepatu sedang tepat di atas pita lantai (belum tuntas melangkah) -> TIDAK DIHITUNG!
        if (!cleanSide) {
          ent._twConfirmFrames = 0;
          if (isTouchingBand) {
            ent.isTouchingLine = true;
            ent.touchHoldUntil = now + 260;
          }
          ent.prevFootX = anchorX;
          ent.prevFootY = anchorY;
          ent.prevSignedDist = signedDist;
          continue;
        }

        // KASUS C: Sepatu sudah tuntas melangkah ke sisi seberang (cleanSide !== ent.tripwireSide)
        const crossedDirection = (ent.tripwireSide === 'sideA' && cleanSide === 'sideB') ? 'in' : 'out';
        const dirSign = (cleanSide === 'sideB') ? 1 : -1;
        const origin = ent._twOriginAnchor;

        const crossedSegmentOk = Boolean(ent._twCrossedSegment);
        const withinTimeOk = Boolean(origin) && ((now - origin.time) <= 6500);
        const anchorNormalDelta = origin ? (signedDist - origin.signedDist) * dirSign : 0;
        const anchorMoveOk = anchorNormalDelta >= 16;

        // Verifikasi perpindahan tubuh nyata (orang duduk di meja dgn kotak pendek h/w < 1.18 butuh perpindahan lebih besar)
        const headDist = origin ? Math.hypot(headX - origin.headX, headY - origin.headY) : 0;
        const headNormalDelta = origin
          ? ((headX - origin.headX) * nx + (headY - origin.headY) * ny) * dirSign
          : 0;
        const minHeadDist = (boxAspect < 1.18) ? 26 : 12;
        const minHeadNormal = (boxAspect < 1.18) ? 18 : 8;
        const bodyMoveOk = (headDist >= minHeadDist) && (headNormalDelta >= minHeadNormal);

        if (crossedSegmentOk && withinTimeOk && anchorMoveOk && bodyMoveOk) {
          const detStamp = ent.updatedAt || now;
          if (ent._twPendingSide !== cleanSide) {
            ent._twPendingSide = cleanSide;
            ent._twConfirmFrames = 1;
            ent._twLastConfirmStamp = detStamp;
          } else if (!ent.updatedAt || detStamp !== ent._twLastConfirmStamp) {
            ent._twConfirmFrames = (ent._twConfirmFrames || 0) + 1;
            ent._twLastConfirmStamp = detStamp;
          }
          ent._twRejectFrames = 0;
          ent._twLastRejectStamp = 0;

          // Konfirmasi cepat 2 frame deteksi nyata berturut-turut tepat saat sepatu melewati garis lantai (anti-glitch 1 frame!)
          if (ent._twConfirmFrames >= 2) {
            const perEntCooldownOk = (now - (ent.lastCrossTime || 0)) > 3200;
            const entNameKey = (ent.isIdentified && ent.name) ? ent.name.toLowerCase() : '';
            const dupRadius = Math.max(68, (ent.w || 70) * 0.85);
            const isRecentDuplicate = _recentTripwireCrossings.some(r => {
              if (r.dir !== crossedDirection) return false;
              if (entNameKey && r.nameKey && r.nameKey === entNameKey && (now - r.time) < 3500) return true;
              return ((now - r.time) < 1800) && (Math.hypot(r.x - anchorX, r.y - anchorY) < dupRadius);
            });

            if (perEntCooldownOk && !isRecentDuplicate) {
              let counted = false;
              if (countingLineConfig.mode === 'in') {
                if (crossedDirection === 'in') {
                  countingLineConfig.countIn = (countingLineConfig.countIn || 0) + 1;
                  countingLineConfig.countTotal = (countingLineConfig.countTotal || 0) + 1;
                  counted = true;
                }
              } else if (countingLineConfig.mode === 'out') {
                if (crossedDirection === 'out') {
                  countingLineConfig.countOut = (countingLineConfig.countOut || 0) + 1;
                  countingLineConfig.countTotal = (countingLineConfig.countTotal || 0) + 1;
                  counted = true;
                }
              } else { // 'both'
                if (crossedDirection === 'in') {
                  countingLineConfig.countIn = (countingLineConfig.countIn || 0) + 1;
                } else {
                  countingLineConfig.countOut = (countingLineConfig.countOut || 0) + 1;
                }
                countingLineConfig.countTotal = (countingLineConfig.countTotal || 0) + 1;
                counted = true;
              }

              if (counted) {
                ent.lastCrossTime = now;
                _recentTripwireCrossings.push({
                  x: anchorX,
                  y: anchorY,
                  dir: crossedDirection,
                  time: now,
                  nameKey: entNameKey
                });
                countingLineFlashUntil = now + 850;
                saveCountingLineConfig();
                updateCountingLineHUD();
                playTripwireChime(crossedDirection);

                const dirLabel = crossedDirection === 'in' ? '🟢 MASUK' : '🔴 KELUAR';
                const personName = ent.name || ent.autoVisitorId || ent.label || 'Orang';
                const entCat = ent.category || (crossedDirection === 'in' ? 'employee' : 'guest');
                appendRealtimeAILog(`[GARIS HITUNG] ${personName} melintas (${dirLabel}) • Total: ${countingLineConfig.countTotal}`, entCat, 98.0);
                sendVisitorLog({
                  label: personName,
                  category: ent.autoVisitorId && !ent.isIdentified ? 'stranger' : entCat,
                  camera_id: currentAICamera ? currentAICamera.id : 5001,
                  camera_title: currentAICamera ? currentAICamera.title : 'Kamera CCTV',
                  direction: crossedDirection === 'in' ? 'masuk' : 'keluar',
                  confidence: 98.0,
                  person_id: ent.personId || ent.autoVisitorId || '',
                  count_visit: ent.autoVisitorId && !ent.isIdentified ? 0 : 1
                });
              }
            }

            // Kunci sisi baru setelah konfirmasi (baik dihitung maupun ditahan cooldown/dedup)
            ent.tripwireSide = cleanSide;
            ent._twOriginAnchor = { x: anchorX, y: anchorY, headX, headY, signedDist, time: now };
            ent._twCrossedSegment = false;
            ent._twPendingSide = null;
            ent._twConfirmFrames = 0;
            ent._twRejectFrames = 0;
            ent._twLastConfirmStamp = 0;
            ent._twLastRejectStamp = 0;
            ent.isTouchingLine = false;
          }
        } else {
          // Orang duduk / goyang kotak tanpa perpindahan tubuh nyata -> JANGAN HITUNG!
          // Jika bertahan lama (>= 12 frame deteksi) di sisi seberang, sinkronkan sisi secara diam-diam tanpa menambah hitungan.
          const rejectStamp = ent.updatedAt || now;
          ent._twConfirmFrames = 0;
          ent._twLastConfirmStamp = 0;
          if (!ent.updatedAt || rejectStamp !== ent._twLastRejectStamp) {
            ent._twRejectFrames = (ent._twRejectFrames || 0) + 1;
            ent._twLastRejectStamp = rejectStamp;
          }
          if (ent._twRejectFrames >= 12) {
            ent.tripwireSide = cleanSide;
            ent._twOriginAnchor = { x: anchorX, y: anchorY, headX, headY, signedDist, time: now };
            ent._twCrossedSegment = false;
            ent._twPendingSide = null;
            ent._twRejectFrames = 0;
            ent._twLastRejectStamp = 0;
          }
        }

        ent.prevFootX = anchorX;
        ent.prevFootY = anchorY;
        ent.prevSignedDist = signedDist;
      }
    }

    function drawTripwireCountingLine(ctx, canvasW, canvasH) {
      if (!countingLineConfig || !countingLineConfig.enabled) return;

      const p1X = Math.round(countingLineConfig.p1.x * canvasW);
      const p1Y = Math.round(countingLineConfig.p1.y * canvasH);
      const p2X = Math.round(countingLineConfig.p2.x * canvasW);
      const p2Y = Math.round(countingLineConfig.p2.y * canvasH);

      const now = Date.now();
      const isFlashing = now < countingLineFlashUntil;

      // Cek apakah ada orang yang sedang menginjak / menyentuh pita lantai saat ini
      const isAnyTouching = activeHumanEntities.some(e => e.isTouchingLine);

      const baseLineColor = (countingLineConfig.color && countingLineConfig.color.toLowerCase() !== '#00f0ff')
        ? countingLineConfig.color
        : '#0A84FF';
      const isInteractive = Boolean(countingLineDraggingHandle || hoveredCountingLineHandle);
      const lineColor = isFlashing ? '#FFFFFF' : (isAnyTouching ? '#FF9F0A' : baseLineColor);

      const dx = p2X - p1X;
      const dy = p2Y - p1Y;
      const len = Math.max(1, Math.hypot(dx, dy));
      const nx = -dy / len;
      const ny = dx / len;

      const midX = (p1X + p2X) / 2;
      const midY = (p1Y + p2Y) / 2;
      const mode = countingLineConfig.mode || 'both';
      const sfFont = '-apple-system, BlinkMacSystemFont, "SF Pro Text", "Inter", system-ui, sans-serif';

      ctx.save();

      // =======================================================================
      // 1. APPLE PRO PRECISION DETECTION ZONE (SUBTLE OPTICAL GRADIENT BAND)
      // Clean translucent spatial band — zero neon bloom, zero dashed clutter
      // =======================================================================
      const bandHalfW = isInteractive ? 9 : 6.5;
      const p1LeftX = p1X + nx * bandHalfW, p1LeftY = p1Y + ny * bandHalfW;
      const p2LeftX = p2X + nx * bandHalfW, p2LeftY = p2Y + ny * bandHalfW;
      const p2RightX = p2X - nx * bandHalfW, p2RightY = p2Y - ny * bandHalfW;
      const p1RightX = p1X - nx * bandHalfW, p1RightY = p1Y - ny * bandHalfW;

      const grad = ctx.createLinearGradient(
        midX + nx * bandHalfW, midY + ny * bandHalfW,
        midX - nx * bandHalfW, midY - ny * bandHalfW
      );
      if (isFlashing) {
        grad.addColorStop(0, 'rgba(255, 255, 255, 0.02)');
        grad.addColorStop(0.5, 'rgba(255, 255, 255, 0.24)');
        grad.addColorStop(1, 'rgba(255, 255, 255, 0.02)');
      } else if (isAnyTouching) {
        grad.addColorStop(0, 'rgba(255, 159, 10, 0.02)');
        grad.addColorStop(0.5, 'rgba(255, 159, 10, 0.20)');
        grad.addColorStop(1, 'rgba(255, 159, 10, 0.02)');
      } else {
        grad.addColorStop(0, hexToRgba(lineColor, 0.015));
        grad.addColorStop(0.5, hexToRgba(lineColor, isInteractive ? 0.18 : 0.12));
        grad.addColorStop(1, hexToRgba(lineColor, 0.015));
      }

      ctx.beginPath();
      ctx.moveTo(p1LeftX, p1LeftY);
      ctx.lineTo(p2LeftX, p2LeftY);
      ctx.lineTo(p2RightX, p2RightY);
      ctx.lineTo(p1RightX, p1RightY);
      ctx.closePath();
      ctx.fillStyle = grad;
      ctx.fill();

      // Subtle hairline boundary edges (whisper-quiet spatial guide)
      ctx.beginPath();
      ctx.moveTo(p1LeftX, p1LeftY);
      ctx.lineTo(p2LeftX, p2LeftY);
      ctx.moveTo(p1RightX, p1RightY);
      ctx.lineTo(p2RightX, p2RightY);
      ctx.strokeStyle = isFlashing ? 'rgba(255, 255, 255, 0.45)' : hexToRgba(lineColor, isInteractive ? 0.34 : 0.20);
      ctx.lineWidth = 0.8;
      ctx.stroke();

      // =======================================================================
      // 2. MINIMALIST SF-SYMBOL DIRECTIONAL CHEVRONS (SYMMETRIC PAIRS ONLY)
      // Only 2 crisp hairline chevrons flanking the center pill (no triangle spam)
      // =======================================================================
      const chevronAnchors = len > 240 ? [0.24, 0.76] : [0.28];
      for (const t of chevronAnchors) {
        const cx = p1X + dx * t;
        const cy = p1Y + dy * t;
        if (mode === 'in' || mode === 'both') {
          drawFloorChevron(ctx, cx, cy, nx, ny, '#30D158', bandHalfW + 4);
        }
        if (mode === 'out' || mode === 'both') {
          drawFloorChevron(ctx, cx, cy, -nx, -ny, '#FF453A', bandHalfW + 4);
        }
      }

      // =======================================================================
      // 3. PRECISION OPTICAL CENTERLINE (MACOS VECTOR GUIDE AESTHETIC)
      // Crisp dark contrast under-stroke + solid accent stroke + white specular core
      // =======================================================================
      ctx.save();
      ctx.lineCap = 'round';
      // Contrast shadow track for high legibility on bright white floor tiles
      ctx.beginPath();
      ctx.moveTo(p1X, p1Y);
      ctx.lineTo(p2X, p2Y);
      ctx.strokeStyle = 'rgba(0, 0, 0, 0.42)';
      ctx.lineWidth = isInteractive ? 5.0 : 4.0;
      ctx.stroke();

      // Primary crisp vector line
      ctx.beginPath();
      ctx.moveTo(p1X, p1Y);
      ctx.lineTo(p2X, p2Y);
      ctx.strokeStyle = lineColor;
      ctx.lineWidth = isFlashing ? 3.0 : (isInteractive ? 2.6 : 2.0);
      ctx.stroke();

      // Subtle white optical highlight filament
      ctx.beginPath();
      ctx.moveTo(p1X, p1Y);
      ctx.lineTo(p2X, p2Y);
      ctx.strokeStyle = 'rgba(255, 255, 255, 0.72)';
      ctx.lineWidth = 0.75;
      ctx.stroke();
      ctx.restore();

      // =======================================================================
      // 4. GROUND-PLANE FOOT CONTACT DISCS (VISUAL PROOF: FLOOR/SHOE DETECTION ONLY)
      // =======================================================================
      for (const ent of activeHumanEntities) {
        if (ent.isDirectFaceBox) continue;
        if (!ent.isTouchingLine && !ent._twFloorNear) continue;

        const footX = ent.x + ent.w * 0.5;
        const footY = ent.y + ent.h * 0.99;
        const t = ((footX - p1X) * dx + (footY - p1Y) * dy) / (len * len);
        const clampT = Math.max(0, Math.min(1, t));
        const contactX = p1X + dx * clampT;
        const contactY = p1Y + dy * clampT;

        ctx.save();
        // Flat elliptical floor disc right under the person's shoes on the tiles
        ctx.beginPath();
        ctx.ellipse(footX, footY, ent.isTouchingLine ? 14 : 10, ent.isTouchingLine ? 5.0 : 3.6, 0, 0, Math.PI * 2);
        ctx.fillStyle = ent.isTouchingLine ? 'rgba(255, 159, 10, 0.30)' : 'rgba(10, 132, 255, 0.22)';
        ctx.fill();
        ctx.strokeStyle = ent.isTouchingLine ? 'rgba(255, 159, 10, 0.95)' : 'rgba(10, 132, 255, 0.78)';
        ctx.lineWidth = ent.isTouchingLine ? 1.6 : 1.1;
        ctx.stroke();

        // Crisp center shoe-contact dot on the floor
        ctx.beginPath();
        ctx.arc(footX, footY, ent.isTouchingLine ? 3.2 : 2.3, 0, Math.PI * 2);
        ctx.fillStyle = ent.isTouchingLine ? '#FF9F0A' : '#38BDF8';
        ctx.fill();

        if (ent.isTouchingLine) {
          ctx.beginPath();
          ctx.ellipse(contactX, contactY, 15, 5.5, 0, 0, Math.PI * 2);
          ctx.fillStyle = 'rgba(255, 159, 10, 0.22)';
          ctx.fill();
          ctx.strokeStyle = 'rgba(255, 159, 10, 0.92)';
          ctx.lineWidth = 1.4;
          ctx.stroke();

          ctx.beginPath();
          ctx.moveTo(footX, footY);
          ctx.lineTo(contactX, contactY);
          ctx.strokeStyle = 'rgba(255, 159, 10, 0.60)';
          ctx.lineWidth = 1.0;
          ctx.setLineDash([2, 3]);
          ctx.stroke();
          ctx.setLineDash([]);
        }
        ctx.restore();
      }

      // =======================================================================
      // 5. APPLE DARK-GLASS CAPSULE STATUS PILL (ZERO EMOJIS, VIEWPORT-CLAMPED)
      // =======================================================================
      const inVal = countingLineConfig.countIn || 0;
      const outVal = countingLineConfig.countOut || 0;

      const drawCapsule = (x, y, w, h, borderStroke) => {
        const rad = h / 2;
        ctx.save();
        ctx.shadowColor = 'rgba(0, 0, 0, 0.38)';
        ctx.shadowBlur = 12;
        ctx.shadowOffsetY = 3;
        ctx.fillStyle = 'rgba(20, 22, 27, 0.84)';
        ctx.beginPath();
        if (ctx.roundRect) ctx.roundRect(x, y, w, h, rad);
        else ctx.rect(x, y, w, h);
        ctx.fill();
        ctx.restore();

        ctx.strokeStyle = borderStroke || 'rgba(255, 255, 255, 0.16)';
        ctx.lineWidth = 1;
        ctx.beginPath();
        if (ctx.roundRect) ctx.roundRect(x, y, w, h, rad);
        else ctx.rect(x, y, w, h);
        ctx.stroke();
      };

      const bh = 24;
      ctx.font = `600 11px ${sfFont}`;
      ctx.textBaseline = 'middle';

      let statusOnlyText = null;
      let statusDotColor = lineColor;
      let pillBorder = 'rgba(255, 255, 255, 0.16)';

      if (countingLineDraggingHandle === 'p1') {
        statusOnlyText = 'Geser Titik A';
        statusDotColor = '#FF9F0A';
        pillBorder = 'rgba(255, 159, 10, 0.45)';
      } else if (countingLineDraggingHandle === 'p2') {
        statusOnlyText = 'Geser Titik B';
        statusDotColor = '#FF9F0A';
        pillBorder = 'rgba(255, 159, 10, 0.45)';
      } else if (countingLineDraggingHandle === 'line') {
        statusOnlyText = 'Geser Garis';
        statusDotColor = '#FF9F0A';
        pillBorder = 'rgba(255, 159, 10, 0.45)';
      } else if (hoveredCountingLineHandle === 'p1') {
        statusOnlyText = 'Tarik untuk geser titik A';
        statusDotColor = lineColor;
        pillBorder = hexToRgba(lineColor, 0.48);
      } else if (hoveredCountingLineHandle === 'p2') {
        statusOnlyText = 'Tarik untuk geser titik B';
        statusDotColor = lineColor;
        pillBorder = hexToRgba(lineColor, 0.48);
      } else if (hoveredCountingLineHandle === 'line') {
        statusOnlyText = 'Tarik untuk geser garis';
        statusDotColor = lineColor;
        pillBorder = hexToRgba(lineColor, 0.48);
      } else if (isAnyTouching) {
        statusOnlyText = 'Melintas Garis';
        statusDotColor = '#FF9F0A';
        pillBorder = 'rgba(255, 159, 10, 0.45)';
      } else if (mode === 'in') {
        statusOnlyText = `Masuk  ${inVal}`;
        statusDotColor = '#30D158';
      } else if (mode === 'out') {
        statusOnlyText = `Keluar  ${outVal}`;
        statusDotColor = '#FF453A';
      }

      if (statusOnlyText !== null) {
        const textW = ctx.measureText(statusOnlyText).width;
        const bw = textW + 30;
        const bx = Math.max(12, Math.min(canvasW - bw - 12, midX - bw / 2));
        const by = Math.max(12, Math.min(canvasH - bh - 12, midY - bh / 2));
        drawCapsule(bx, by, bw, bh, pillBorder);

        ctx.fillStyle = statusDotColor;
        ctx.beginPath();
        ctx.arc(bx + 12, by + bh / 2, 3.2, 0, Math.PI * 2);
        ctx.fill();

        ctx.fillStyle = 'rgba(255, 255, 255, 0.94)';
        ctx.textAlign = 'left';
        ctx.fillText(statusOnlyText, bx + 20, by + bh / 2 + 0.5);
      } else {
        // Segmented Apple counter capsule: (● Masuk 15  |  ● Keluar 11)
        const inTxt = `Masuk ${inVal}`;
        const outTxt = `Keluar ${outVal}`;
        const inW = ctx.measureText(inTxt).width;
        const outW = ctx.measureText(outTxt).width;
        const bw = 12 + 10 + inW + 16 + 10 + outW + 12;
        const bx = Math.max(12, Math.min(canvasW - bw - 12, midX - bw / 2));
        const by = Math.max(12, Math.min(canvasH - bh - 12, midY - bh / 2));
        const cyMid = by + bh / 2;
        drawCapsule(bx, by, bw, bh, isFlashing ? 'rgba(255, 255, 255, 0.45)' : 'rgba(255, 255, 255, 0.15)');

        // Green dot + Masuk
        ctx.fillStyle = '#30D158';
        ctx.beginPath();
        ctx.arc(bx + 12, cyMid, 3.0, 0, Math.PI * 2);
        ctx.fill();
        ctx.fillStyle = 'rgba(255, 255, 255, 0.94)';
        ctx.textAlign = 'left';
        ctx.fillText(inTxt, bx + 20, cyMid + 0.5);

        // Hairline Apple separator
        const sepX = bx + 20 + inW + 8;
        ctx.strokeStyle = 'rgba(255, 255, 255, 0.16)';
        ctx.lineWidth = 1;
        ctx.beginPath();
        ctx.moveTo(sepX, by + 6);
        ctx.lineTo(sepX, by + bh - 6);
        ctx.stroke();

        // Red dot + Keluar
        const outDotX = sepX + 9;
        ctx.fillStyle = '#FF453A';
        ctx.beginPath();
        ctx.arc(outDotX, cyMid, 3.0, 0, Math.PI * 2);
        ctx.fill();
        ctx.fillStyle = 'rgba(255, 255, 255, 0.94)';
        ctx.fillText(outTxt, outDotX + 8, cyMid + 0.5);
      }

      // =======================================================================
      // 6. TACTILE APPLE PRECISION ENDPOINT KNOBS (A & B DIRECTLY ON ANCHOR)
      // =======================================================================
      drawHandlePin(ctx, p1X, p1Y, 'A', lineColor, countingLineDraggingHandle === 'p1', hoveredCountingLineHandle === 'p1', canvasW, canvasH);
      drawHandlePin(ctx, p2X, p2Y, 'B', lineColor, countingLineDraggingHandle === 'p2', hoveredCountingLineHandle === 'p2', canvasW, canvasH);

      ctx.restore();
    }

    function drawFloorChevron(ctx, cx, cy, dirX, dirY, color, offset) {
      // Minimalist SF-Symbol style hairline chevron (never a chunky neon triangle)
      const tipX = cx + dirX * offset;
      const tipY = cy + dirY * offset;
      const backX = cx + dirX * (offset - 4.5);
      const backY = cy + dirY * (offset - 4.5);
      const wing = 4.5;
      const lx = backX - dirY * wing;
      const ly = backY + dirX * wing;
      const rx = backX + dirY * wing;
      const ry = backY - dirX * wing;

      ctx.save();
      ctx.lineCap = 'round';
      ctx.lineJoin = 'round';
      // Subtle contrast backing for white floor legibility
      ctx.beginPath();
      ctx.moveTo(lx, ly);
      ctx.lineTo(tipX, tipY);
      ctx.lineTo(rx, ry);
      ctx.strokeStyle = 'rgba(0, 0, 0, 0.42)';
      ctx.lineWidth = 3.2;
      ctx.stroke();

      ctx.beginPath();
      ctx.moveTo(lx, ly);
      ctx.lineTo(tipX, tipY);
      ctx.lineTo(rx, ry);
      ctx.strokeStyle = color;
      ctx.lineWidth = 1.7;
      ctx.stroke();
      ctx.restore();
    }

    function drawHandlePin(ctx, x, y, label, color, isDragging, isHovered, canvasW, canvasH) {
      ctx.save();
      const sfFont = '-apple-system, BlinkMacSystemFont, "SF Pro Text", "Inter", system-ui, sans-serif';
      const r = isDragging ? 11 : (isHovered ? 10 : 8.5);

      // Ground-plane perspective anchor ring resting flat on the floor tiles
      ctx.beginPath();
      ctx.ellipse(x, y + 1.5, r + 4.5, (r + 4.5) * 0.34, 0, 0, Math.PI * 2);
      ctx.fillStyle = hexToRgba(isDragging ? '#FF9F0A' : color, isHovered || isDragging ? 0.24 : 0.14);
      ctx.fill();
      ctx.strokeStyle = hexToRgba(isDragging ? '#FF9F0A' : color, isHovered || isDragging ? 0.65 : 0.42);
      ctx.lineWidth = 1.0;
      ctx.stroke();

      // Gentle Apple focus halo on hover/drag (zero neon glow or dashed radar!)
      if (isHovered || isDragging) {
        ctx.beginPath();
        ctx.arc(x, y, r + 6.5, 0, Math.PI * 2);
        ctx.fillStyle = hexToRgba(isDragging ? '#FF9F0A' : color, 0.20);
        ctx.fill();
      }

      // Clean tactile white Apple control knob anchored directly on the floor point
      ctx.save();
      ctx.shadowColor = 'rgba(0, 0, 0, 0.42)';
      ctx.shadowBlur = isDragging ? 12 : 8;
      ctx.shadowOffsetY = 2;
      ctx.beginPath();
      ctx.arc(x, y, r, 0, Math.PI * 2);
      ctx.fillStyle = '#FFFFFF';
      ctx.fill();
      ctx.restore();

      // Precision accent ring around knob
      ctx.beginPath();
      ctx.arc(x, y, r, 0, Math.PI * 2);
      ctx.strokeStyle = isDragging ? '#FF9F0A' : color;
      ctx.lineWidth = isDragging || isHovered ? 2.2 : 1.8;
      ctx.stroke();

      // Crisp SF Pro anchor label (A / B) centered inside knob
      ctx.fillStyle = '#111317';
      ctx.font = `700 ${isDragging ? 10.5 : 9.5}px ${sfFont}`;
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.fillText(label, x, y + 0.5);

      // Sleek viewport-clamped Apple tooltip ONLY on hover or drag (zero permanent clutter!)
      if (isHovered || isDragging) {
        const tipText = isDragging ? `Pindahkan Titik ${label}` : `Titik ${label}`;
        ctx.font = `600 10px ${sfFont}`;
        const tw = ctx.measureText(tipText).width;
        const padX = 9;
        const boxW = tw + padX * 2;
        const boxH = 20;
        const maxW = canvasW || (ctx.canvas ? ctx.canvas.width : 960);
        const minY = 10;
        const tx = Math.max(10, Math.min(maxW - boxW - 10, x - boxW / 2));
        const ty = Math.max(minY, y - r - boxH - 8);

        ctx.save();
        ctx.shadowColor = 'rgba(0, 0, 0, 0.35)';
        ctx.shadowBlur = 8;
        ctx.shadowOffsetY = 2;
        ctx.fillStyle = 'rgba(20, 22, 27, 0.88)';
        ctx.beginPath();
        if (ctx.roundRect) ctx.roundRect(tx, ty, boxW, boxH, boxH / 2);
        else ctx.rect(tx, ty, boxW, boxH);
        ctx.fill();
        ctx.restore();

        ctx.strokeStyle = 'rgba(255, 255, 255, 0.16)';
        ctx.lineWidth = 1;
        ctx.beginPath();
        if (ctx.roundRect) ctx.roundRect(tx, ty, boxW, boxH, boxH / 2);
        else ctx.rect(tx, ty, boxW, boxH);
        ctx.stroke();

        ctx.fillStyle = 'rgba(255, 255, 255, 0.94)';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(tipText, tx + boxW / 2, ty + boxH / 2 + 0.5);
      }

      ctx.restore();
    }

    function hexToRgba(hex, alpha) {
      let c;
      if (/^#([A-Fa-f0-9]{3}){1,2}$/.test(hex)) {
        c = hex.substring(1).split('');
        if (c.length === 3) c = [c[0], c[0], c[1], c[1], c[2], c[2]];
        c = '0x' + c.join('');
        return `rgba(${[(c >> 16) & 255, (c >> 8) & 255, c & 255].join(',')},${alpha})`;
      }
      return `rgba(0,240,255,${alpha})`;
    }

    function isNearPoint(px, py, targetX, targetY, threshold = 22) {
      return Math.hypot(px - targetX, py - targetY) <= threshold;
    }

    function distToSegment(px, py, x1, y1, x2, y2) {
      const l2 = (x2 - x1) * (x2 - x1) + (y2 - y1) * (y2 - y1);
      if (l2 === 0) return Math.hypot(px - x1, py - y1);
      let t = ((px - x1) * (x2 - x1) + (py - y1) * (y2 - y1)) / l2;
      t = Math.max(0, Math.min(1, t));
      return Math.hypot(px - (x1 + t * (x2 - x1)), py - (y1 + t * (y2 - y1)));
    }

    // Expose tripwire counting handlers globally
    window.openCountingLineModal = openCountingLineModal;
    window.toggleCountingLineState = toggleCountingLineState;
    window.setCountingLineMode = setCountingLineMode;
    window.setCountingLineColor = setCountingLineColor;
    window.setCountingLinePresetPos = setCountingLinePresetPos;
    window.resetCountingLineStats = resetCountingLineStats;
    window.saveCountingLineSettings = saveCountingLineConfig;

    // =========================================================================
    // OPTICAL CCTV CAMERA RANGEFINDER & FLOOR TAPE MEASURE (IEC 62676-4 DORI)
    // Perspective ground-plane pinhole geometry + interactive P1-P2 tape + live Face-AI reach
    // =========================================================================
    let rangefinderConfig = null;
    let rangefinderDraggingHandle = null; // null | 'rf1' | 'rf2' | 'rf_line'
    let hoveredRangefinderHandle = null;  // null | 'rf1' | 'rf2' | 'rf_line'
    let rangefinderDragStart = null;
    let _lastRfHudSig = '';

    function getRangefinderStorageKey() {
      const camId = (currentAICamera && currentAICamera.id) ? currentAICamera.id : 'default';
      return 'loewix_rangefinder_v1_' + camId;
    }

    function getDefaultRangefinderConfig() {
      return {
        enabled: false,
        showGrid: true,
        camHeight: 2.8,   // meters above floor
        hfovDeg: 82,      // 3.6mm standard office CCTV lens
        tiltDeg: 28,      // downward pitch angle in degrees
        calibFactor: 1.0, // refined via 1-click known-length calibration
        p1: { x: 0.34, y: 0.80 },
        p2: { x: 0.62, y: 0.48 }
      };
    }

    function loadRangefinderConfig() {
      try {
        const raw = localStorage.getItem(getRangefinderStorageKey());
        rangefinderConfig = raw
          ? Object.assign(getDefaultRangefinderConfig(), JSON.parse(raw))
          : getDefaultRangefinderConfig();
      } catch (e) {
        rangefinderConfig = getDefaultRangefinderConfig();
      }
      if (!rangefinderConfig.p1) rangefinderConfig.p1 = { x: 0.34, y: 0.80 };
      if (!rangefinderConfig.p2) rangefinderConfig.p2 = { x: 0.62, y: 0.48 };
      rangefinderConfig.p1.x = Math.max(0.03, Math.min(0.97, Number(rangefinderConfig.p1.x) || 0.34));
      rangefinderConfig.p1.y = Math.max(0.06, Math.min(0.95, Number(rangefinderConfig.p1.y) || 0.80));
      rangefinderConfig.p2.x = Math.max(0.03, Math.min(0.97, Number(rangefinderConfig.p2.x) || 0.62));
      rangefinderConfig.p2.y = Math.max(0.06, Math.min(0.95, Number(rangefinderConfig.p2.y) || 0.48));
      rangefinderConfig.camHeight = Math.max(1.2, Math.min(15, Number(rangefinderConfig.camHeight) || 2.8));
      rangefinderConfig.hfovDeg = Math.max(20, Math.min(130, Number(rangefinderConfig.hfovDeg) || 82));
      rangefinderConfig.tiltDeg = Math.max(5, Math.min(75, Number(rangefinderConfig.tiltDeg) || 28));
      rangefinderConfig.calibFactor = Math.max(0.2, Math.min(5.0, Number(rangefinderConfig.calibFactor) || 1.0));
      _lastRfHudSig = '';
      syncRangefinderToolbarUI();
      return rangefinderConfig;
    }

    function saveRangefinderConfig() {
      if (!rangefinderConfig) return;
      try {
        localStorage.setItem(getRangefinderStorageKey(), JSON.stringify(rangefinderConfig));
      } catch (e) {}
      syncRangefinderToolbarUI();
    }

    function syncRangefinderToolbarUI() {
      if (!rangefinderConfig) return;
      const isWebcam = Boolean(currentAICamera && currentAICamera.id === 'webcam');
      const isOn = Boolean(rangefinderConfig.enabled && !isWebcam);
      const btn = document.getElementById('btn-toggle-rangefinder');
      const hud = document.getElementById('ai-rangefinder-hud');
      if (btn) {
        btn.classList.toggle('active', isOn);
        btn.setAttribute('aria-pressed', isOn ? 'true' : 'false');
        btn.style.borderColor = isOn ? 'rgba(255, 214, 10, 0.55)' : '';
        btn.style.color = isOn ? '#FFD60A' : '';
        btn.style.background = isOn ? 'rgba(255, 214, 10, 0.12)' : '';
      }
      if (hud) {
        hud.style.display = isOn ? 'flex' : 'none';
      }
      const hIn = document.getElementById('rf-input-height');
      const fSel = document.getElementById('rf-select-fov');
      const tIn = document.getElementById('rf-input-tilt');
      const gBtn = document.getElementById('rf-btn-grid');
      const cBadge = document.getElementById('rf-calib-badge');
      if (hIn && document.activeElement !== hIn) hIn.value = Number(rangefinderConfig.camHeight).toFixed(1);
      if (fSel && document.activeElement !== fSel) fSel.value = String(Math.round(rangefinderConfig.hfovDeg));
      if (tIn && document.activeElement !== tIn) tIn.value = String(Math.round(rangefinderConfig.tiltDeg));
      if (gBtn) gBtn.classList.toggle('rf-active', Boolean(rangefinderConfig.showGrid));
      if (cBadge) {
        const isCalib = Math.abs((rangefinderConfig.calibFactor || 1.0) - 1.0) > 0.015;
        cBadge.style.display = isCalib ? 'inline-block' : 'none';
        if (isCalib) cBadge.textContent = `KALIBRASI ×${rangefinderConfig.calibFactor.toFixed(2)}`;
      }
    }

    function toggleCameraRangefinder(forceState) {
      if (!rangefinderConfig) loadRangefinderConfig();
      const next = (typeof forceState === 'boolean') ? forceState : !rangefinderConfig.enabled;
      rangefinderConfig.enabled = next;
      _lastRfHudSig = '';
      saveRangefinderConfig();
    }

    function toggleRangefinderGrid() {
      if (!rangefinderConfig) loadRangefinderConfig();
      rangefinderConfig.showGrid = !rangefinderConfig.showGrid;
      saveRangefinderConfig();
    }

    function updateRangefinderParams() {
      if (!rangefinderConfig) loadRangefinderConfig();
      const hIn = document.getElementById('rf-input-height');
      const fSel = document.getElementById('rf-select-fov');
      const tIn = document.getElementById('rf-input-tilt');
      if (hIn) rangefinderConfig.camHeight = Math.max(1.2, Math.min(15, parseFloat(hIn.value) || 2.8));
      if (fSel) rangefinderConfig.hfovDeg = Math.max(20, Math.min(130, parseFloat(fSel.value) || 82));
      if (tIn) rangefinderConfig.tiltDeg = Math.max(5, Math.min(75, parseFloat(tIn.value) || 28));
      _lastRfHudSig = '';
      saveRangefinderConfig();
    }

    function resetCameraRangefinder() {
      const wasEnabled = rangefinderConfig ? rangefinderConfig.enabled : true;
      rangefinderConfig = getDefaultRangefinderConfig();
      rangefinderConfig.enabled = wasEnabled;
      _lastRfHudSig = '';
      saveRangefinderConfig();
    }

    function getRangefinderOptics(canvasW, canvasH) {
      const cfg = rangefinderConfig || getDefaultRangefinderConfig();
      const aspect = (canvasW > 0 && canvasH > 0) ? (canvasW / canvasH) : (16 / 9);
      const hfovRad = (cfg.hfovDeg * Math.PI) / 180;
      const tiltRad = (cfg.tiltDeg * Math.PI) / 180;
      const tanHalfH = Math.tan(hfovRad * 0.5);
      const fx = 1.0 / (2.0 * tanHalfH);
      const fy = fx * aspect;
      return {
        H: cfg.camHeight,
        k: cfg.calibFactor || 1.0,
        hfovRad,
        tiltRad,
        tanHalfH,
        cosT: Math.cos(tiltRad),
        sinT: Math.sin(tiltRad),
        fx,
        fy
      };
    }

    // Project normalized image point (u, v) in [0..1] onto floor plane (Z = 0)
    function projectCanvasToGround(u, v, canvasW, canvasH) {
      const opt = getRangefinderOptics(canvasW, canvasH);
      const rx = (u - 0.5) / opt.fx;
      const ry = (v - 0.5) / opt.fy;
      const dFwd = opt.cosT - ry * opt.sinT;
      const dDown = opt.sinT + ry * opt.cosT;
      if (dDown <= 0.045) {
        return { valid: false, x: 0, y: 0, groundDist: 30, slantDist: 30 };
      }
      const t = opt.H / dDown;
      const xW = opt.k * t * rx;
      const yW = opt.k * t * dFwd;
      const groundDist = Math.hypot(xW, yW);
      const slantDist = Math.hypot(groundDist, opt.k * opt.H);
      return { valid: true, x: xW, y: yW, groundDist, slantDist };
    }

    // Inverse project floor plane coordinate (xW, yW in meters) back to canvas pixel (px, py)
    function projectGroundToCanvas(xW, yW, canvasW, canvasH) {
      const opt = getRangefinderOptics(canvasW, canvasH);
      const k = opt.k || 1.0;
      const x = xW / k;
      const y = yW / k;
      const cy = opt.H * opt.cosT - y * opt.sinT;
      const cz = opt.H * opt.sinT + y * opt.cosT;
      if (cz <= 0.15) return null;
      const u = 0.5 + opt.fx * (x / cz);
      const v = 0.5 + opt.fy * (cy / cz);
      return { x: u * canvasW, y: v * canvasH, u, v };
    }

    // IEC 62676-4 DORI Optical Quality & Face-AI Effectiveness at a given slant distance
    function evaluateDoriAtDistance(slantDistM, videoWidth, canvasW, canvasH) {
      const opt = getRangefinderOptics(canvasW, canvasH);
      const vidW = (videoWidth && videoWidth > 0) ? videoWidth : 1280;
      const d = Math.max(0.4, slantDistM);
      const fieldWidthM = 2.0 * d * opt.tanHalfH;
      const ppm = vidW / Math.max(0.2, fieldWidthM);
      // Reliable CCTV Triple-Model Face AI needs >= 190 px/m (~30px face width); optimal >= 250 px/m
      const maxFaceReachM = vidW / (2.0 * 190.0 * opt.tanHalfH);
      const maxHumanReachM = vidW / (2.0 * 40.0 * opt.tanHalfH);

      let tier = 'Deteksi';
      let color = '#FF453A';
      if (ppm >= 250) {
        tier = 'AI Wajah Optimal';
        color = '#30D158';
      } else if (ppm >= 160) {
        tier = 'AI Wajah Baik';
        color = '#0A84FF';
      } else if (ppm >= 75) {
        tier = 'Amati (Wajah Buram)';
        color = '#FF9F0A';
      } else {
        tier = 'Deteksi Tubuh Saja';
        color = '#FF453A';
      }
      return { ppm, tier, color, maxFaceReachM, maxHumanReachM, vidW };
    }

    function calibrateRangefinderPrompt() {
      if (!rangefinderConfig) loadRangefinderConfig();
      const canvas = document.getElementById('ai-canvas-overlay');
      const cw = (canvas && canvas.width) ? canvas.width : 960;
      const ch = (canvas && canvas.height) ? canvas.height : 540;
      const g1 = projectCanvasToGround(rangefinderConfig.p1.x, rangefinderConfig.p1.y, cw, ch);
      const g2 = projectCanvasToGround(rangefinderConfig.p2.x, rangefinderConfig.p2.y, cw, ch);
      if (!g1.valid || !g2.valid) {
        alert('Posisikan kedua pin (1 dan 2) di area lantai terlebih dahulu sebelum kalibrasi.');
        return;
      }
      const curDist = Math.hypot(g2.x - g1.x, g2.y - g1.y);
      if (curDist < 0.05) {
        alert('Jarak antar pin terlalu dekat. Geser pin 1 dan 2 ke ujung objek referensi (misal 2 ubin keramik = 1.2m).');
        return;
      }
      const input = prompt(
        `KALIBRASI METERAN KAMERA\n\n` +
        `Jarak terukur saat ini antara Pin 1 ↔ Pin 2: ${curDist.toFixed(2)} meter.\n` +
        `Masukkan panjang ASLI objek di antara Pin 1 & Pin 2 (dalam meter).\n` +
        `Contoh: 2 ubin keramik 60cm = 1.2 | Lebar pintu = 0.9 | Meja kantor = 1.4`,
        curDist.toFixed(2)
      );
      if (input === null) return;
      const realMeters = parseFloat(String(input).replace(',', '.'));
      if (!isFinite(realMeters) || realMeters <= 0.1 || realMeters > 100) {
        alert('Masukkan angka meter yang valid (misal 1.2 atau 2.5).');
        return;
      }
      const rawDistNoCalib = curDist / (rangefinderConfig.calibFactor || 1.0);
      rangefinderConfig.calibFactor = Math.max(0.2, Math.min(5.0, realMeters / Math.max(0.05, rawDistNoCalib)));
      _lastRfHudSig = '';
      saveRangefinderConfig();
    }

    function drawRangefinderFloorGrid(ctx, canvasW, canvasH, video) {
      if (!rangefinderConfig || !rangefinderConfig.enabled || !rangefinderConfig.showGrid) return;
      if (currentAICamera && currentAICamera.id === 'webcam') return;

      const sfFont = '-apple-system, BlinkMacSystemFont, "SF Pro Text", "Inter", system-ui, sans-serif';
      const vidW = (video && video.videoWidth) ? video.videoWidth : 1280;
      const doriRef = evaluateDoriAtDistance(3.0, vidW, canvasW, canvasH);
      const faceLimitGround = Math.sqrt(Math.max(0.5, doriRef.maxFaceReachM * doriRef.maxFaceReachM - Math.pow(rangefinderConfig.camHeight * (rangefinderConfig.calibFactor || 1), 2)));

      ctx.save();
      const rings = [2, 4, 6, 8, 10, 12];
      for (const distM of rings) {
        // Sample circular ground arc at constant ground distance = distM
        const pts = [];
        const steps = 28;
        const maxAngle = (rangefinderConfig.hfovDeg * 0.56) * Math.PI / 180;
        for (let i = 0; i <= steps; i++) {
          const ang = -maxAngle + (2 * maxAngle * i) / steps;
          const xW = distM * Math.sin(ang);
          const yW = distM * Math.cos(ang);
          const p = projectGroundToCanvas(xW, yW, canvasW, canvasH);
          if (p && p.y >= 16 && p.y <= canvasH - 8 && p.x >= -40 && p.x <= canvasW + 40) {
            pts.push(p);
          }
        }
        if (pts.length < 3) continue;

        ctx.beginPath();
        pts.forEach((pt, idx) => idx === 0 ? ctx.moveTo(pt.x, pt.y) : ctx.lineTo(pt.x, pt.y));
        ctx.strokeStyle = 'rgba(255, 255, 255, 0.20)';
        ctx.lineWidth = 1;
        ctx.setLineDash([4, 5]);
        ctx.stroke();

        // Subtle left-side meter label
        const labelPt = pts.find(pt => pt.x >= 18 && pt.x <= canvasW - 60) || pts[0];
        if (labelPt) {
          ctx.setLineDash([]);
          const lbl = `${distM}m`;
          ctx.font = `600 9.5px "IBM Plex Mono", ${sfFont}`;
          const tw = ctx.measureText(lbl).width;
          ctx.fillStyle = 'rgba(14, 17, 22, 0.70)';
          ctx.beginPath();
          if (ctx.roundRect) ctx.roundRect(labelPt.x + 4, labelPt.y - 8, tw + 10, 16, 3);
          else ctx.rect(labelPt.x + 4, labelPt.y - 8, tw + 10, 16);
          ctx.fill();
          ctx.fillStyle = 'rgba(255, 255, 255, 0.78)';
          ctx.textAlign = 'left';
          ctx.textBaseline = 'middle';
          ctx.fillText(lbl, labelPt.x + 9, labelPt.y + 0.5);
        }
      }

      // Draw crisp dashed emerald "Batas AI Wajah" optical limit contour
      if (isFinite(faceLimitGround) && faceLimitGround >= 1.2 && faceLimitGround <= 18) {
        const fPts = [];
        const steps = 32;
        const maxAngle = (rangefinderConfig.hfovDeg * 0.56) * Math.PI / 180;
        for (let i = 0; i <= steps; i++) {
          const ang = -maxAngle + (2 * maxAngle * i) / steps;
          const p = projectGroundToCanvas(faceLimitGround * Math.sin(ang), faceLimitGround * Math.cos(ang), canvasW, canvasH);
          if (p && p.y >= 18 && p.y <= canvasH - 10 && p.x >= -30 && p.x <= canvasW + 30) {
            fPts.push(p);
          }
        }
        if (fPts.length >= 3) {
          ctx.beginPath();
          fPts.forEach((pt, idx) => idx === 0 ? ctx.moveTo(pt.x, pt.y) : ctx.lineTo(pt.x, pt.y));
          ctx.strokeStyle = 'rgba(48, 209, 88, 0.72)';
          ctx.lineWidth = 1.4;
          ctx.setLineDash([7, 5]);
          ctx.stroke();
          ctx.setLineDash([]);

          // Right-aligned optical Face-AI boundary badge
          const rPt = [...fPts].reverse().find(pt => pt.x <= canvasW - 145 && pt.x >= 20) || fPts[Math.floor(fPts.length * 0.75)];
          if (rPt) {
            const tag = `Batas AI Wajah · ${doriRef.maxFaceReachM.toFixed(1)}m (${vidW}px)`;
            ctx.font = `600 9.5px ${sfFont}`;
            const tw = ctx.measureText(tag).width;
            const bx = Math.max(10, Math.min(canvasW - tw - 24, rPt.x));
            const by = Math.max(12, Math.min(canvasH - 24, rPt.y - 9));
            ctx.fillStyle = 'rgba(14, 18, 23, 0.86)';
            ctx.beginPath();
            if (ctx.roundRect) ctx.roundRect(bx, by, tw + 16, 18, 3);
            else ctx.rect(bx, by, tw + 16, 18);
            ctx.fill();
            ctx.strokeStyle = 'rgba(48, 209, 88, 0.55)';
            ctx.lineWidth = 1;
            ctx.stroke();
            ctx.fillStyle = '#30D158';
            ctx.textAlign = 'left';
            ctx.textBaseline = 'middle';
            ctx.fillText(tag, bx + 8, by + 9.5);
          }
        }
      }
      ctx.restore();
    }

    function drawCameraRangefinderOverlay(ctx, canvasW, canvasH, video) {
      if (!rangefinderConfig || !rangefinderConfig.enabled) return;
      if (currentAICamera && currentAICamera.id === 'webcam') return;

      const sfFont = '-apple-system, BlinkMacSystemFont, "SF Pro Text", "Inter", system-ui, sans-serif';
      const monoFont = '"IBM Plex Mono", ui-monospace, SFMono-Regular, monospace';
      const vidW = (video && video.videoWidth) ? video.videoWidth : 1280;

      const p1X = rangefinderConfig.p1.x * canvasW;
      const p1Y = rangefinderConfig.p1.y * canvasH;
      const p2X = rangefinderConfig.p2.x * canvasW;
      const p2Y = rangefinderConfig.p2.y * canvasH;

      const g1 = projectCanvasToGround(rangefinderConfig.p1.x, rangefinderConfig.p1.y, canvasW, canvasH);
      const g2 = projectCanvasToGround(rangefinderConfig.p2.x, rangefinderConfig.p2.y, canvasW, canvasH);
      const spanM = (g1.valid && g2.valid) ? Math.hypot(g2.x - g1.x, g2.y - g1.y) : null;
      const dori1 = evaluateDoriAtDistance(g1.slantDist, vidW, canvasW, canvasH);
      const dori2 = evaluateDoriAtDistance(g2.slantDist, vidW, canvasW, canvasH);

      // Sync top telemetry strip cleanly without 60fps DOM thrashing
      const spanTxt = spanM !== null ? `${spanM.toFixed(2)} m` : 'Di atas lantai';
      const d1Txt = g1.valid ? `${g1.groundDist.toFixed(1)}m` : '>25m';
      const d2Txt = g2.valid ? `${g2.groundDist.toFixed(1)}m` : '>25m';
      const camTxt = `P1: ${d1Txt} · P2: ${d2Txt}`;
      const doriTxt = `Maks ${dori1.maxFaceReachM.toFixed(1)} m (${vidW}px)`;
      const hudSig = `${spanTxt}|${camTxt}|${doriTxt}`;
      if (hudSig !== _lastRfHudSig) {
        _lastRfHudSig = hudSig;
        const elSpan = document.getElementById('rf-val-span');
        const elCam = document.getElementById('rf-val-cam');
        const elDori = document.getElementById('rf-val-dori');
        if (elSpan) elSpan.textContent = spanTxt;
        if (elCam) elCam.textContent = camTxt;
        if (elDori) elDori.textContent = doriTxt;
      }

      ctx.save();
      const tapeColor = '#FFD60A';
      const isLineActive = Boolean(rangefinderDraggingHandle || hoveredRangefinderHandle);

      // 1. High-contrast subtle backing behind Apple Measure gold tape
      ctx.lineCap = 'round';
      ctx.beginPath();
      ctx.moveTo(p1X, p1Y);
      ctx.lineTo(p2X, p2Y);
      ctx.strokeStyle = 'rgba(0, 0, 0, 0.50)';
      ctx.lineWidth = isLineActive ? 5.2 : 4.2;
      ctx.stroke();

      // 2. Crisp precision Apple Measure tape line
      ctx.beginPath();
      ctx.moveTo(p1X, p1Y);
      ctx.lineTo(p2X, p2Y);
      ctx.strokeStyle = rangefinderDraggingHandle === 'rf_line' ? '#FFFFFF' : tapeColor;
      ctx.lineWidth = isLineActive ? 2.4 : 1.9;
      ctx.stroke();

      // 3. True perspective world-space tick marks every 0.5m along the tape
      if (g1.valid && g2.valid && spanM !== null && spanM >= 0.6 && spanM <= 25) {
        const dx = p2X - p1X;
        const dy = p2Y - p1Y;
        const lenPx = Math.hypot(dx, dy) || 1;
        const nx = -dy / lenPx;
        const ny = dx / lenPx;
        const stepM = spanM > 10 ? 1.0 : 0.5;
        for (let m = stepM; m < spanM - 0.15; m += stepM) {
          const frac = m / spanM;
          const xW = g1.x + (g2.x - g1.x) * frac;
          const yW = g1.y + (g2.y - g1.y) * frac;
          const pt = projectGroundToCanvas(xW, yW, canvasW, canvasH);
          if (!pt) continue;
          const isMajor = Math.abs(m - Math.round(m)) < 0.01;
          const tickHalf = isMajor ? 5.5 : 3.0;
          ctx.beginPath();
          ctx.moveTo(pt.x - nx * tickHalf, pt.y - ny * tickHalf);
          ctx.lineTo(pt.x + nx * tickHalf, pt.y + ny * tickHalf);
          ctx.strokeStyle = 'rgba(0, 0, 0, 0.55)';
          ctx.lineWidth = 2.6;
          ctx.stroke();
          ctx.beginPath();
          ctx.moveTo(pt.x - nx * tickHalf, pt.y - ny * tickHalf);
          ctx.lineTo(pt.x + nx * tickHalf, pt.y + ny * tickHalf);
          ctx.strokeStyle = isMajor ? '#FFFFFF' : 'rgba(255, 214, 10, 0.90)';
          ctx.lineWidth = 1.3;
          ctx.stroke();
        }
      }

      // 4. Midpoint Apple Measure dark-glass distance capsule
      const midX = (p1X + p2X) * 0.5;
      const midY = (p1Y + p2Y) * 0.5;
      const midLabel = spanM !== null ? `${spanM.toFixed(2)} m` : 'Letakkan di Lantai';
      ctx.font = `700 11.5px ${monoFont}`;
      const mTw = ctx.measureText(midLabel).width;
      const capW = mTw + 20;
      const capH = 24;
      const capX = Math.max(10, Math.min(canvasW - capW - 10, midX - capW * 0.5));
      const capY = Math.max(12, Math.min(canvasH - capH - 12, midY - capH - 8));

      ctx.save();
      ctx.shadowColor = 'rgba(0, 0, 0, 0.42)';
      ctx.shadowBlur = 10;
      ctx.shadowOffsetY = 2;
      ctx.fillStyle = 'rgba(18, 20, 25, 0.90)';
      ctx.beginPath();
      if (ctx.roundRect) ctx.roundRect(capX, capY, capW, capH, capH / 2);
      else ctx.rect(capX, capY, capW, capH);
      ctx.fill();
      ctx.restore();

      ctx.strokeStyle = 'rgba(255, 214, 10, 0.58)';
      ctx.lineWidth = 1;
      ctx.beginPath();
      if (ctx.roundRect) ctx.roundRect(capX, capY, capW, capH, capH / 2);
      else ctx.rect(capX, capY, capW, capH);
      ctx.stroke();

      ctx.fillStyle = '#FFD60A';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      ctx.fillText(midLabel, capX + capW * 0.5, capY + capH * 0.5 + 0.5);

      // 5. Tactile Apple Endpoint Knobs (1 & 2) + Compact Camera-Range & DORI Readout Chips
      const drawEndpointChip = (px, py, idxLabel, gInfo, doriInfo) => {
        const distLabel = gInfo.valid ? `Kamera ${gInfo.groundDist.toFixed(1)}m · ${doriInfo.tier}` : 'Di atas garis lantai';
        ctx.font = `600 9.5px ${sfFont}`;
        const tw = ctx.measureText(distLabel).width;
        const bw = tw + 22;
        const bh = 18;
        const bx = Math.max(8, Math.min(canvasW - bw - 8, px - bw * 0.5));
        const belowY = py + 15;
        const by = (belowY + bh <= canvasH - 8) ? belowY : Math.max(8, py - bh - 15);

        ctx.fillStyle = 'rgba(16, 19, 24, 0.86)';
        ctx.beginPath();
        if (ctx.roundRect) ctx.roundRect(bx, by, bw, bh, 3);
        else ctx.rect(bx, by, bw, bh);
        ctx.fill();
        ctx.strokeStyle = 'rgba(255, 255, 255, 0.14)';
        ctx.lineWidth = 1;
        ctx.stroke();

        // DORI quality indicator dot
        ctx.fillStyle = gInfo.valid ? doriInfo.color : '#8E96A4';
        ctx.beginPath();
        ctx.arc(bx + 8, by + bh * 0.5, 3, 0, Math.PI * 2);
        ctx.fill();

        ctx.fillStyle = 'rgba(255, 255, 255, 0.92)';
        ctx.textAlign = 'left';
        ctx.textBaseline = 'middle';
        ctx.fillText(distLabel, bx + 15, by + bh * 0.5 + 0.5);
      };

      drawEndpointChip(p1X, p1Y, '1', g1, dori1);
      drawEndpointChip(p2X, p2Y, '2', g2, dori2);
      drawHandlePin(ctx, p1X, p1Y, '1', tapeColor, rangefinderDraggingHandle === 'rf1', hoveredRangefinderHandle === 'rf1', canvasW, canvasH);
      drawHandlePin(ctx, p2X, p2Y, '2', tapeColor, rangefinderDraggingHandle === 'rf2', hoveredRangefinderHandle === 'rf2', canvasW, canvasH);

      // 6. Live Distance Chip on Each Detected Person (foot anchor -> camera range in meters!)
      if (Array.isArray(activeHumanEntities) && activeHumanEntities.length > 0) {
        for (const ent of activeHumanEntities) {
          const footU = (ent.x + ent.w * 0.5) / Math.max(1, canvasW);
          const footV = Math.min(0.98, (ent.y + ent.h) / Math.max(1, canvasH));
          const gp = projectCanvasToGround(footU, footV, canvasW, canvasH);
          if (!gp.valid) continue;
          const dp = evaluateDoriAtDistance(gp.slantDist, vidW, canvasW, canvasH);
          const tag = `${gp.groundDist.toFixed(1)}m`;
          ctx.font = `700 9.5px ${monoFont}`;
          const tw = ctx.measureText(tag).width;
          const pw = tw + 14;
          const ph = 16;
          const px = Math.max(4, Math.min(canvasW - pw - 4, ent.x + ent.w - pw));
          const py = Math.max(4, Math.min(canvasH - ph - 4, ent.y + ent.h + 4));

          ctx.fillStyle = 'rgba(14, 17, 22, 0.88)';
          ctx.beginPath();
          if (ctx.roundRect) ctx.roundRect(px, py, pw, ph, 2);
          else ctx.rect(px, py, pw, ph);
          ctx.fill();
          ctx.fillStyle = dp.color;
          ctx.fillRect(px, py, 2.5, ph);
          ctx.fillStyle = '#F3F4F6';
          ctx.textAlign = 'center';
          ctx.textBaseline = 'middle';
          ctx.fillText(tag, px + pw * 0.5 + 1, py + ph * 0.5 + 0.5);
        }
      }

      ctx.restore();
    }

    // Expose camera rangefinder handlers globally
    window.toggleCameraRangefinder = toggleCameraRangefinder;
    window.toggleRangefinderGrid = toggleRangefinderGrid;
    window.updateRangefinderParams = updateRangefinderParams;
    window.calibrateRangefinderPrompt = calibrateRangefinderPrompt;
    window.resetCameraRangefinder = resetCameraRangefinder;
    window.loadRangefinderConfig = loadRangefinderConfig;

    // =========================================================================
    // HUAWEI HOLOSENS CLEAN CANVAS VIEWPORT (NO OVERLAPPING NEON CYAN BADGE)
    // =========================================================================
    function drawCyberneticScanLaser(ctx, width, height) {
      // Top-left camera title is already cleanly rendered by #ai-screen-hud-cam-title
      return;
    }

    // =========================================================================
    // HIGH-PRECISION HUMAN-ONLY DETECTOR CYCLE (REJECTS VEHICLES & FURNITURE)
    // =========================================================================
    let _aiHumanDetectionCanvas = null;
    function getHumanDetectionFrame(video) {
      if (!video || video.readyState < 2 || video.videoWidth === 0) return null;
      if (!_aiHumanDetectionCanvas) {
        _aiHumanDetectionCanvas = document.createElement('canvas');
      }
      const vw = video.videoWidth;
      const vh = video.videoHeight;
      const maxDim = 768;
      const scale = Math.min(1, maxDim / Math.max(vw, vh));
      const w = Math.round(vw * scale);
      const h = Math.round(vh * scale);
      if (_aiHumanDetectionCanvas.width !== w || _aiHumanDetectionCanvas.height !== h) {
        _aiHumanDetectionCanvas.width = w;
        _aiHumanDetectionCanvas.height = h;
      }
      const ctx = _aiHumanDetectionCanvas.getContext('2d', { willReadFrequently: true });
      try {
        ctx.drawImage(video, 0, 0, w, h);
        return { canvas: _aiHumanDetectionCanvas, scaleX: vw / w, scaleY: vh / h, width: w, height: h };
      } catch (e) {
        return null;
      }
    }

    async function runHumanDetectionCycle(video, canvas) {
      if (!cocoSSDModel || isHumanDetecting) return;
      const now = Date.now();
      const cocoIntervalMs = isMobileViewportDefault() ? 180 : 85;
      if (now - lastHumanDetectTime < cocoIntervalMs) return; // ~5.5 FPS mobile (smooth video), ~12 FPS desktop
      lastHumanDetectTime = now;
      isHumanDetecting = true;

      try {
        // Sample motion buffer for live living vs static object discrimination
        updateMotionBuffers(video);

        const frameData = getHumanDetectionFrame(video);
        const inputTarget = frameData ? frameData.canvas : video;
        const sourceW = frameData ? frameData.width : video.videoWidth;
        const sourceH = frameData ? frameData.height : video.videoHeight;
        const scaleX = canvas.width / Math.max(1, sourceW);
        const scaleY = canvas.height / Math.max(1, sourceH);

        // Detect all objects (humans, vehicles, furniture) with ByteTrack low-score continuation floor (0.14)
        const rawPredictions = await cocoSSDModel.detect(inputTarget, 30, 0.14);
        if (!rawPredictions || rawPredictions.length === 0) {
          // Prune cleanly in 1.1s when the scene is completely empty (no ghost boxes lingering!)
          activeHumanEntities = activeHumanEntities.filter(e => now - (e.updatedAt || now) < 1100);
          return;
        }

        // 1. Separate into Non-Human Obstacles vs Candidate Persons
        const obstacleBoxes = [];
        const candidatePersons = [];

        const obstacleClasses = [
          'motorcycle', 'car', 'truck', 'bus', 'bicycle',
          'chair', 'couch', 'dining table', 'bench', 'traffic light',
          'parking meter', 'stop sign', 'backpack', 'suitcase',
          'bottle', 'vase', 'potted plant', 'fire hydrant',
          'tv', 'laptop', 'keyboard', 'mouse', 'book', 'cup'
        ];

        for (const p of rawPredictions) {
          const bx = Math.max(0, p.bbox[0]);
          const by = Math.max(0, p.bbox[1]);
          const bw = Math.min(sourceW - bx, p.bbox[2]);
          const bh = Math.min(sourceH - by, p.bbox[3]);
          if (bw < 7 || bh < 14) continue;

          // Sensitive obstacle registration (>= 0.05 captures all parked motorcycles, scooters, cars, & furniture)
          const isVehicleClass = ['motorcycle', 'car', 'truck', 'bus', 'bicycle'].includes(p.class);
          const minObsScore = isVehicleClass ? 0.05 : 0.08;
          if (obstacleClasses.includes(p.class) && p.score >= minObsScore) {
            obstacleBoxes.push({
              x: bx, y: by, w: bw, h: bh,
              x2: bx + bw, y2: by + bh,
              area: bw * bh,
              score: p.score,
              class: p.class
            });
          } else if (p.class === 'person' && p.score >= 0.14) {
            // ByteTrack Hysteresis: already-tracked active humans continue cleanly down to 0.14 (zero flicker!),
            // while brand-new detections still require >= 0.23 so empty chairs never trigger false boxes.
            const dispX = bx * scaleX, dispY = by * scaleY, dispW = bw * scaleX, dispH = bh * scaleY;
            const dispA = Math.max(1, dispW * dispH);
            let matchesActiveTrack = false;
            for (const ae of activeHumanEntities) {
              // Never allow ByteTrack low-score continuation if YOLOv8n already confirmed this spot is empty!
              if ((ae._yoloMisses || 0) >= 2) continue;
              const iw = Math.max(0, Math.min(dispX + dispW, ae.x + ae.w) - Math.max(dispX, ae.x));
              const ih = Math.max(0, Math.min(dispY + dispH, ae.y + ae.h) - Math.max(dispY, ae.y));
              const ia = iw * ih;
              const iou = ia > 0 ? (ia / Math.max(1, dispA + ae.w * ae.h - ia)) : 0;
              if (iou >= 0.25) {
                matchesActiveTrack = true;
                break;
              }
            }
            if (p.score >= 0.23 || matchesActiveTrack) {
              candidatePersons.push({
                x: bx, y: by, w: bw, h: bh,
                x2: bx + bw, y2: by + bh,
                area: bw * bh,
                score: p.score,
                matchesActiveTrack: matchesActiveTrack,
                rawBbox: [bx, by, bw, bh]
              });
            }
          }
        }

        // 2. Strict Human Biometric, Geometric & Anti-Vehicle Validation
        const filteredPersons = [];
        const _debugFilterNow = Date.now();
        const _doDebug = (!window._lastFilterDebug || _debugFilterNow - window._lastFilterDebug > 2000);
        if (_doDebug) window._lastFilterDebug = _debugFilterNow;
        if (_doDebug && candidatePersons.length > 0) {
          console.log(`🔍 [AI Filter] ${candidatePersons.length} person candidate(s), ${obstacleBoxes.length} obstacle(s) from COCO-SSD`);
        }

        for (const cp of candidatePersons) {
          let boxX = cp.x;
          let boxY = cp.y;
          let boxW = cp.w;
          let boxH = cp.h;
          const cx = boxX + boxW * 0.5;
          const cy = boxY + boxH * 0.5;
          const aspect = boxH / Math.max(1, boxW);

          // A. Ceiling Clutter & Extreme Top Filter
          if (boxY < sourceH * 0.005 || cy < sourceH * 0.03) {
            continue;
          }

          // B. Universal Aspect Ratio: Allow seated humans (~0.38-0.70) and standing/walking humans (~1.0-4.8)
          if (aspect < 0.38 || aspect > 5.0) {
            if (_doDebug) console.log(`🚫 [Filter Aspect] Box aspect: ${aspect.toFixed(2)} outside 0.38-5.0`);
            continue;
          }

          // C. Dimension Constraints: Filter out tiny sub-pixel artifacts or full-frame errors
          if (boxH < 14 || boxW < 7) {
            continue;
          }
          if (boxW > sourceW * 0.75 || boxH > sourceH * 0.95) {
            continue;
          }

          // D. Motion & Biometric Signal Analysis
          const motionDelta = getBoxMotionDelta(boxX, boxY, boxW, boxH, sourceW, sourceH);
          const hasBio = hasHumanBiometricSignals(inputTarget, boxX, boxY, boxW, boxH, motionDelta);

          // E. Zone Definitions for Showroom & Commercial Environments (Yamaha DDS Only)
          const isYamahaDDS = Boolean(currentAICamera && (
            String(currentAICamera.title || '').toLowerCase().includes('yamaha') || 
            String(currentAICamera.city || '').toLowerCase() === 'siantar' ||
            String(currentAICamera.id) === '5001'
          ));
          const isCustomerSeatingZone = isYamahaDDS && (cx > sourceW * 0.12 && cx < sourceW * 0.50 && cy > sourceH * 0.14 && cy < sourceH * 0.52);
          const isReceptionDeskZone = isYamahaDDS && (cx > sourceW * 0.40 && cx < sourceW * 0.65 && cy > sourceH * 0.10 && cy < sourceH * 0.32);
          const isElevatedScooterStage = isYamahaDDS && (cx > sourceW * 0.54 && cx < sourceW * 0.90 && cy >= sourceH * 0.12 && cy < sourceH * 0.40);
          const isCenterPaddockZone = isYamahaDDS && (cx > sourceW * 0.30 && cx < sourceW * 0.54 && cy > sourceH * 0.36 && cy < sourceH * 0.68);
          const isApparelDisplayZone = isYamahaDDS && (cx > sourceW * 0.76 && cy < sourceH * 0.34);
          const isFloorParkedMotorcycle = isYamahaDDS && (
            (cx < sourceW * 0.28 && cy > sourceH * 0.10 && cy < sourceH * 0.60) ||
            (cx > sourceW * 0.05 && cx < sourceW * 0.32 && cy > sourceH * 0.52 && cy < sourceH * 0.88) ||
            (cx > sourceW * 0.18 && cx < sourceW * 0.48 && cy > sourceH * 0.72) ||
            (cx > sourceW * 0.82 && cy > sourceH * 0.42)
          );

          // F. Specific filters for Camera L8 (Jakarta Office): eliminate beige wall divider on the left & static doorway
          const isCameraL8 = Boolean(currentAICamera && (
            String(currentAICamera.id) === '5032' ||
            String(currentAICamera.title || '').toUpperCase().includes('L8')
          ));
          if (isCameraL8) {
            // Left beige partition wall / divider: eliminate static false positive on wall/chair
            if (cx < sourceW * 0.20 && cy < sourceH * 0.72 && motionDelta < 0.40 && !hasBio) {
              if (_doDebug) console.log(`🚫 [Filter L8] Left wall partition blocked: motion=${motionDelta.toFixed(2)} bio=${hasBio}`);
              continue;
            }
            // Doorway background zone (dark door opening in top center)
            if (cx > sourceW * 0.45 && cx < sourceW * 0.65 && cy < sourceH * 0.42 && motionDelta < 0.40 && !hasBio) {
              if (_doDebug) console.log(`🚫 [Filter L8] Doorway background blocked: motion=${motionDelta.toFixed(2)} bio=${hasBio}`);
              continue;
            }
          }

          // G. Check if server YOLOv8n recently confirmed a REAL person at this location (protects seated people near bottles/chairs)
          const camKeyProp = currentAICamera ? String(currentAICamera.id) : 'default';
          const hasFreshYoloFrame = (typeof _latestYoloPropBoxes !== 'undefined' && _latestYoloPropBoxes.camId === camKeyProp && (now - _latestYoloPropBoxes.time) < 12000);
          let confirmedByYoloPerson = false;
          if (hasFreshYoloFrame && Array.isArray(_latestYoloPropBoxes.persons)) {
            for (const yp of _latestYoloPropBoxes.persons) {
              if (!yp || !yp.box_norm) continue;
              const yx1 = yp.box_norm.x * sourceW, yy1 = yp.box_norm.y * sourceH;
              const yw1 = yp.box_norm.w * sourceW, yh1 = yp.box_norm.h * sourceH;
              const iw = Math.max(0, Math.min(boxX + boxW, yx1 + yw1) - Math.max(boxX, yx1));
              const ih = Math.max(0, Math.min(boxY + boxH, yy1 + yh1) - Math.max(boxY, yy1));
              const inter = iw * ih;
              if (inter > 0) {
                const iou = inter / Math.max(1, boxW * boxH + yw1 * yh1 - inter);
                const minRatio = inter / Math.max(1, Math.min(boxW * boxH, yw1 * yh1));
                if (iou >= 0.22 || minRatio >= 0.45) {
                  confirmedByYoloPerson = true;
                  break;
                }
              }
            }
          }

          // Vehicle & Inanimate Prop Obstacle Overlap Check (Prevents parked vehicles & water gallons/bottles from being tagged as humans)
          let isBlocked = false;
          for (const obs of obstacleBoxes) {
            const interW = Math.max(0, Math.min(boxX + boxW, obs.x2) - Math.max(boxX, obs.x));
            const interH = Math.max(0, Math.min(boxY + boxH, obs.y2) - Math.max(boxY, obs.y));
            const interArea = interW * interH;
            if (interArea > 0) {
              const overlapOnPerson = interArea / (boxW * boxH);
              const overlapOnObs = interArea / obs.area;

              if (['motorcycle', 'bicycle', 'car', 'truck', 'bus'].includes(obs.class)) {
                if ((overlapOnPerson > 0.20 || overlapOnObs > 0.20) && motionDelta < 0.35 && !hasBio) {
                  if (_doDebug) console.log(`🚫 [Filter Obstacle] Vehicle overlap: ${(overlapOnPerson*100).toFixed(0)}% on ${obs.class}`);
                  isBlocked = true;
                  break;
                }
                if (overlapOnPerson > 0.55 && (!hasBio || cp.score < 0.85)) {
                  if (_doDebug) console.log(`🚫 [Filter Obstacle] Heavy vehicle overlap: ${(overlapOnPerson*100).toFixed(0)}%`);
                  isBlocked = true;
                  break;
                }
              } else if (['tv', 'laptop', 'keyboard', 'mouse'].includes(obs.class)) {
                // Dedicated Computer Monitor / Laptop / Keyboard Guard:
                // Stops dark desktop monitors & keyboards from being boxed as "TAMU Pengunjung 50.0%" even near seated staff
                // (never gate on !hasBio because beige wooden desks behind monitors trigger YCbCr skin pixels!).
                const screenHeavyOverlap = (overlapOnPerson >= 0.25) || (overlapOnObs >= 0.50 && overlapOnPerson >= 0.16);
                if (screenHeavyOverlap && motionDelta < 1.30 && cp.score < 0.62) {
                  if (_doDebug) console.log(`🚫 [Filter Screen] Blocked static ${obs.class} hallucination: p=${cp.score.toFixed(2)} obs=${obs.score.toFixed(2)} ovP=${(overlapOnPerson*100).toFixed(0)}% motion=${motionDelta.toFixed(2)}`);
                  isBlocked = true;
                  break;
                }
                if (!confirmedByYoloPerson && (overlapOnPerson >= 0.14 || overlapOnObs >= 0.40) && motionDelta < 1.25 && cp.score < 0.78) {
                  if (_doDebug) console.log(`🚫 [Filter Prop] Blocked static ${obs.class} hallucination: p=${cp.score.toFixed(2)} obs=${obs.score.toFixed(2)} motion=${motionDelta.toFixed(2)}`);
                  isBlocked = true;
                  break;
                }
              } else if (['bottle', 'vase', 'potted plant', 'fire hydrant', 'book', 'cup'].includes(obs.class)) {
                // Inanimate office prop guard (water gallons, bottles, potted plants, books).
                // Note: getBoxMotionDelta() returns ~0.35-0.75 on H.264 shimmer vs >1.5 for real living motion!
                if (!confirmedByYoloPerson && (overlapOnPerson >= 0.14 || overlapOnObs >= 0.40) && motionDelta < 1.25 && cp.score < 0.78) {
                  if (_doDebug) console.log(`🚫 [Filter Prop] Blocked static ${obs.class} hallucination: p=${cp.score.toFixed(2)} obs=${obs.score.toFixed(2)} motion=${motionDelta.toFixed(2)}`);
                  isBlocked = true;
                  break;
                }
              } else if (['chair', 'couch', 'dining table', 'bench'].includes(obs.class)) {
                // Empty-chair guard: if a static weak 'person' box is virtually the exact same rectangle as an empty chair
                // with no human skin/head biometrics and higher chair confidence, block it so hiding behind a chair drops cleanly!
                const chairIoU = interArea / Math.max(1, (boxW * boxH) + obs.area - interArea);
                if (chairIoU >= 0.45 && !hasBio && motionDelta < 0.18 && cp.score < 0.48 && (obs.score >= cp.score || cp.score < 0.30)) {
                  if (_doDebug) console.log(`🚫 [Filter Empty Chair] Blocked static ${obs.class} overlap: iou=${chairIoU.toFixed(2)} p=${cp.score.toFixed(2)} obs=${obs.score.toFixed(2)}`);
                  isBlocked = true;
                  break;
                }
              }
            }
          }
          if (isBlocked) continue;

          // G. Showroom Display Stage & Center Paddock Platform Filters
          if (isElevatedScooterStage && motionDelta < 0.32 && !hasBio && cp.score < 0.82) {
            if (_doDebug) console.log(`🚫 [Filter Stage] Parked scooter on stage blocked: motion=${motionDelta.toFixed(2)} bio=${hasBio}`);
            continue;
          }
          if (isCenterPaddockZone && motionDelta < 0.32 && !hasBio && cp.score < 0.82) {
            if (_doDebug) console.log(`🚫 [Filter Paddock] Parked bike on paddock stand blocked: motion=${motionDelta.toFixed(2)} bio=${hasBio}`);
            continue;
          }
          if (isApparelDisplayZone && motionDelta < 0.28 && !hasBio && cp.score < 0.82) {
            if (_doDebug) console.log(`🚫 [Filter Apparel] Static clothes on rack blocked: motion=${motionDelta.toFixed(2)} bio=${hasBio}`);
            continue;
          }
          if (isFloorParkedMotorcycle && motionDelta < 0.25 && !hasBio && cp.score < 0.80) {
            if (_doDebug) console.log(`🚫 [Filter Floor Bike] Parked motorcycle blocked: motion=${motionDelta.toFixed(2)} bio=${hasBio}`);
            continue;
          }

          // G2. Server YOLOv8n Confirmed Non-Person Prop Suppression (water gallons, monitors, laptops, keyboards)
          // + Static Ghost-Spot Cooldown (stops browser COCO-SSD from respawning a prop 85ms after YOLOv8n purged it!)
          // Motion threshold 1.35 safely absorbs H.264 shimmer (0.35-0.75) while letting real walkers (>1.5) pass instantly!
          if (hasFreshYoloFrame && Array.isArray(_latestYoloPropBoxes.props)) {
            for (const pr of _latestYoloPropBoxes.props) {
              if (!pr || !pr.box_norm) continue;
              const px1 = pr.box_norm.x * sourceW, py1 = pr.box_norm.y * sourceH;
              const pw1 = pr.box_norm.w * sourceW, ph1 = pr.box_norm.h * sourceH;
              const iw = Math.max(0, Math.min(boxX + boxW, px1 + pw1) - Math.max(boxX, px1));
              const ih = Math.max(0, Math.min(boxY + boxH, py1 + ph1) - Math.max(boxY, py1));
              const inter = iw * ih;
              if (inter > 0) {
                const propOverlap = inter / Math.max(1, pw1 * ph1);
                const personOverlap = inter / Math.max(1, boxW * boxH);
                const isScreenProp = ['tv', 'laptop', 'keyboard', 'mouse'].includes(pr.cls);
                // Hard monitor/screen suppression even near seated staff when weak score & static
                if (isScreenProp && propOverlap >= 0.45 && personOverlap >= 0.24 && motionDelta < 1.35 && cp.score < 0.62) {
                  if (_doDebug) console.log(`🚫 [Filter YOLO Screen] Blocked ${pr.cls} (${(pr.score||0).toFixed(2)}) propOv=${(propOverlap*100).toFixed(0)}% boxOv=${(personOverlap*100).toFixed(0)}%`);
                  isBlocked = true;
                  break;
                }
                if (!confirmedByYoloPerson) {
                  const isLowConfTv = (pr.cls === 'tv' && (pr.score || 0) < 0.45);
                  const propMatch = isLowConfTv
                    ? (propOverlap >= 0.40 && personOverlap >= 0.20)
                    : (propOverlap >= 0.35 && personOverlap >= 0.10);
                  if (propMatch && motionDelta < 1.35 && cp.score < 0.85) {
                    if (_doDebug) console.log(`🚫 [Filter YOLO Prop] Blocked ${pr.cls} (${(pr.score||0).toFixed(2)}) propOv=${(propOverlap*100).toFixed(0)}% boxOv=${(personOverlap*100).toFixed(0)}% motion=${motionDelta.toFixed(2)}`);
                    isBlocked = true;
                    break;
                  }
                }
              }
            }
            if (isBlocked) continue;
          }
          // G3. Unconfirmed Low-Score Static Desk/Monitor Hallucination Guard:
          // When server YOLOv8n scanned this camera recently and found NO real person at this box, block weak static
          // COCO-SSD ghosts (< 0.65, static H.264 shimmer < 1.35) regardless of wood-desk YCbCr skin false positives!
          if (!confirmedByYoloPerson && hasFreshYoloFrame && motionDelta < 1.35 && cp.score < 0.65) {
            if (_doDebug) console.log(`🚫 [Filter Unconfirmed Static] Blocked weak static non-YOLO box: score=${cp.score.toFixed(2)} motion=${motionDelta.toFixed(2)}`);
            continue;
          }
          if (!confirmedByYoloPerson && typeof _yoloRejectedSpots !== 'undefined' && _yoloRejectedSpots.length > 0 && motionDelta < 1.35 && cp.score < 0.92) {
            const normCx = cx / Math.max(1, sourceW);
            const normCy = cy / Math.max(1, sourceH);
            const inDeadSpot = _yoloRejectedSpots.some(s =>
              s.camId === camKeyProp && (now - s.time) < 35000 && Math.hypot(normCx - s.nx, normCy - s.ny) < 0.10
            );
            if (inDeadSpot) continue;
          }

          // H. Universal Static Non-Living Filter (ByteTrack Hysteresis: NEVER drop an already-tracked seated human!)
          if (!isCustomerSeatingZone && !isReceptionDeskZone && !cp.matchesActiveTrack) {
            if (motionDelta < 0.14 && !hasBio && cp.score < 0.46) {
              if (_doDebug) console.log(`🚫 [Filter Universal] Static non-living object blocked: motion=${motionDelta.toFixed(2)} bio=${hasBio} score=${cp.score.toFixed(2)}`);
              continue;
            }
          }

          filteredPersons.push({
            x: boxX,
            y: boxY,
            w: boxW,
            h: boxH,
            score: cp.score,
            motionDelta: motionDelta,
            hasBio: hasBio
          });
        }

        // 3. Clean IoU Non-Maximum Suppression (NMS) - Suppresses true duplicate boxes WITHOUT merging people behind each other!
        const nmsPersons = [];
        filteredPersons.sort((a, b) => b.score - a.score);
        for (const b of filteredPersons) {
          let keep = true;
          for (const r of nmsPersons) {
            const interW = Math.max(0, Math.min(b.x + b.w, r.x + r.w) - Math.max(b.x, r.x));
            const interH = Math.max(0, Math.min(b.y + b.h, r.y + r.h) - Math.max(b.y, r.y));
            const interArea = interW * interH;
            if (interArea > 0) {
              const iou = interArea / (b.w * b.h + r.w * r.h - interArea);
              if (iou > 0.48) {
                keep = false;
                break;
              }
              const minArea = Math.min(b.w * b.h, r.w * r.h);
              const topDiff = Math.abs(b.y - r.y);
              const maxH = Math.max(b.h, r.h);
              // Suppress nested duplicate ONLY when top edges align (same person), never a foreground person in front of a seated person!
              if (interArea / minArea > 0.72 && topDiff < maxH * 0.28) {
                keep = false;
                break;
              }
            }
          }
          if (keep) nmsPersons.push(b);
        }

        // 4. Scale back to canvas display coordinates
        const scaledDetections = [];

        for (const vp of nmsPersons) {
          const bx = Math.round(vp.x * scaleX);
          const by = Math.round(vp.y * scaleY);
          const bw = Math.round(vp.w * scaleX);
          const bh = Math.round(vp.h * scaleY);

          // Extract clothing profile (only when UI toggle ON) + internal body appearance Re-ID signature (fast-walk continuity)
          const srcBx = vp.x * (frameData ? frameData.scaleX : 1);
          const srcBy = vp.y * (frameData ? frameData.scaleY : 1);
          const srcBw = vp.w * (frameData ? frameData.scaleX : 1);
          const srcBh = vp.h * (frameData ? frameData.scaleY : 1);
          const clothing = extractPedestrianClothingProfile(video, srcBx, srcBy, srcBw, srcBh);
          const reidSig = extractPersonReIdSignature(video, srcBx, srcBy, srcBw, srcBh);

          // Calibrated enterprise confidence: accurately reflect real detection scores
          const calibConf = (Math.min(98.5, Math.max(50.0, (vp.score * 100)))).toFixed(1);

          scaledDetections.push({
            targetX: bx,
            targetY: by,
            targetW: bw,
            targetH: bh,
            confidence: calibConf + '%',
            rawScore: vp.score,
            motionDelta: vp.motionDelta,
            hasBio: vp.hasBio,
            label: 'ORANG (Pengunjung)',
            clothing: clothing,
            reidSig: reidSig
          });
        }

        // 5. Anti-Hijack Velocity-Predicted IoU + Body Re-ID Tracker (Stays Locked Even When Walking Fast!)
        const matchedIndices = new Set();
        const matchedTargets = new Set();
        const pairCandidates = [];
        const maxCenterDist = Math.min(130, Math.max(85, canvas.width * 0.12));
        const fastMaxDist = Math.min(280, Math.max(175, canvas.width * 0.26));

        for (let tIdx = 0; tIdx < scaledDetections.length; tIdx++) {
          const target = scaledDetections[tIdx];
          const tCx = target.targetX + target.targetW * 0.5;
          const tCy = target.targetY + target.targetH * 0.5;
          const tArea = Math.max(1, target.targetW * target.targetH);

          for (let eIdx = 0; eIdx < activeHumanEntities.length; eIdx++) {
            const prev = activeHumanEntities[eIdx];
            const prevX = prev.targetX !== undefined ? prev.targetX : prev.x;
            const prevY = prev.targetY !== undefined ? prev.targetY : prev.y;
            const prevW = prev.targetW !== undefined ? prev.targetW : prev.w;
            const prevH = prev.targetH !== undefined ? prev.targetH : prev.h;
            const pCx = prevX + prevW * 0.5;
            const pCy = prevY + prevH * 0.5;
            const pArea = Math.max(1, prevW * prevH);

            // Velocity-extrapolated predicted center for fast walkers
            const stepMult = Math.min(4, (prev.missedFrames || 0) + 1);
            const predCx = pCx + (prev.vx || 0) * stepMult;
            const predCy = pCy + (prev.vy || 0) * stepMult;

            const interW = Math.max(0, Math.min(target.targetX + target.targetW, prevX + prevW) - Math.max(target.targetX, prevX));
            const interH = Math.max(0, Math.min(target.targetY + target.targetH, prevY + prevH) - Math.max(target.targetY, prevY));
            const interArea = interW * interH;
            const iou = interArea > 0 ? (interArea / Math.max(1, tArea + pArea - interArea)) : 0;
            const dist = Math.hypot(tCx - pCx, tCy - pCy);
            const predDist = Math.hypot(tCx - predCx, tCy - predCy);
            const effDist = Math.min(dist, predDist);
            const areaRatio = Math.max(tArea, pArea) / Math.min(tArea, pArea);
            const reidMatch = (prev._reidSig && target.reidSig)
              ? comparePersonReIdSignature(prev._reidSig, target.reidSig)
              : null;

            // Standard overlap/proximity OR fast-motion jump verified by Body Appearance Re-ID
            const standardGate = (iou >= 0.12) || (effDist <= maxCenterDist && areaRatio <= 2.5);
            const fastMotionReIdGate = (effDist <= fastMaxDist && areaRatio <= 2.8 && reidMatch && reidMatch.upperSim >= 0.75 && reidMatch.combined >= 0.72);
            if (standardGate || fastMotionReIdGate) {
              const appBonus = reidMatch ? (reidMatch.combined * 0.55) : 0;
              const cost = (effDist / Math.max(1, maxCenterDist)) - (iou * 1.35) - appBonus;
              pairCandidates.push({ tIdx, eIdx, cost, dist: effDist, iou, reidMatch });
            }
          }
        }

        // Assign globally best pairs first so two nearby people never swap identities
        pairCandidates.sort((a, b) => a.cost - b.cost);
        const targetToEntity = new Map();
        for (const cand of pairCandidates) {
          if (matchedTargets.has(cand.tIdx) || matchedIndices.has(cand.eIdx)) continue;
          matchedTargets.add(cand.tIdx);
          matchedIndices.add(cand.eIdx);
          targetToEntity.set(cand.tIdx, cand);
        }

        const activeCamIdForReId = currentAICamera ? currentAICamera.id : 'default';
        for (let tIdx = 0; tIdx < scaledDetections.length; tIdx++) {
          const target = scaledDetections[tIdx];
          const matchInfo = targetToEntity.get(tIdx);
          const bestEntity = matchInfo ? activeHumanEntities[matchInfo.eIdx] : null;

          if (bestEntity) {
            // Only drop an existing identity after missed frames + jump if appearance Re-ID proves it is a DIFFERENT person!
            const reidMismatch = Boolean(matchInfo.reidMatch && matchInfo.reidMatch.combined < 0.55);
            if (!bestEntity.customTagged && bestEntity.isIdentified && (bestEntity.missedFrames || 0) >= 4 && matchInfo.dist > 85 && reidMismatch) {
              bestEntity.name = '';
              bestEntity.category = 'guest';
              bestEntity.role_title = 'Pengunjung';
              bestEntity.isVIP = false;
              bestEntity.isEmployee = false;
              bestEntity.isIdentified = false;
              bestEntity._reidRecovered = false;
              bestEntity.faceConfidence = null;
              bestEntity.label = 'ORANG (Pengunjung)';
              bestEntity._matchCandidate = '';
              bestEntity._matchVotes = 0;
              bestEntity._strangerStrikes = 0;
            }

            if (!bestEntity.customTagged && !bestEntity.isIdentified && bestEntity.autoVisitorId && ((bestEntity.missedFrames || 0) >= 3 || matchInfo.dist > 65) && reidMismatch) {
              bestEntity.autoVisitorId = '';
              bestEntity.autoVisitCount = 0;
              bestEntity.autoTodayVisits = 0;
              bestEntity.autoSnapshotPath = '';
              bestEntity._visMismatchStrikes = 0;
              bestEntity.label = 'ORANG (Pengunjung)';
            }

            // Compute instantaneous velocity (vx, vy) from detector target coords for accurate fast-walk prediction
            const prevTx = bestEntity.targetX !== undefined ? bestEntity.targetX : bestEntity.x;
            const prevTy = bestEntity.targetY !== undefined ? bestEntity.targetY : bestEntity.y;
            const stepDx = target.targetX - prevTx;
            const stepDy = target.targetY - prevTy;
            const stepDist = Math.hypot(stepDx, stepDy);
            bestEntity.vx = (bestEntity.vx !== undefined) ? (bestEntity.vx * 0.45 + stepDx * 0.55) : stepDx;
            bestEntity.vy = (bestEntity.vy !== undefined) ? (bestEntity.vy * 0.45 + stepDy * 0.55) : stepDy;

            // Adaptive LERP: snap tightly during fast walking so box & head crop never lag behind!
            const factor = stepDist > 38 ? 0.84 : (stepDist > 16 ? 0.68 : 0.45);
            bestEntity.x = Math.round(bestEntity.x + (target.targetX - bestEntity.x) * factor);
            bestEntity.y = Math.round(bestEntity.y + (target.targetY - bestEntity.y) * factor);
            bestEntity.w = Math.round(bestEntity.w + (target.targetW - bestEntity.w) * factor);
            bestEntity.h = Math.round(bestEntity.h + (target.targetH - bestEntity.h) * factor);
            bestEntity.targetX = target.targetX;
            bestEntity.targetY = target.targetY;
            bestEntity.targetW = target.targetW;
            bestEntity.targetH = target.targetH;
            // Track living motion vs completely frozen inanimate furniture/monitors for self-quarantine
            if (bestEntity._birthCx === undefined) {
              bestEntity._birthCx = bestEntity.x + bestEntity.w * 0.5;
              bestEntity._birthCy = bestEntity.y + bestEntity.h * 0.5;
            }
            const curMoveFromBirth = Math.hypot((target.targetX + target.targetW * 0.5) - bestEntity._birthCx, (target.targetY + target.targetH * 0.5) - bestEntity._birthCy);
            if (target.motionDelta >= 1.45 || curMoveFromBirth >= 14) {
              bestEntity._everMoved = true;
            }
            bestEntity.lastMotionDelta = target.motionDelta;
            // Preserve biometric faceConfidence separately so COCO-SSD person score never fakes face match %
            bestEntity.confidence = target.confidence;
            bestEntity.rawScore = target.rawScore;

            if (target.reidSig) {
              bestEntity._reidSig = blendReIdSignature(bestEntity._reidSig, target.reidSig, 0.25);
            }
            bestEntity._seenHits = (bestEntity._seenHits || 1) + 1;
            if (stepDist < 12 && video && video.videoWidth > 0) {
              const p16 = extractSeatedPatch16(
                video,
                target.targetX * (video.videoWidth / canvas.width),
                target.targetY * (video.videoHeight / canvas.height),
                target.targetW * (video.videoWidth / canvas.width),
                target.targetH * (video.videoHeight / canvas.height)
              );
              if (p16) bestEntity._seatedPatch16 = p16;
            }
            if (bestEntity.isIdentified && !bestEntity._reidRecovered) {
              recordIdentifiedReIdMemory(bestEntity, activeCamIdForReId, now);
            } else if (!bestEntity.isIdentified && !bestEntity.customTagged) {
              tryRecoverIdentityFromReId(bestEntity, activeCamIdForReId, canvas.width, now);
            }

            if (!bestEntity.customTagged && !bestEntity.isIdentified) {
              bestEntity.label = target.label;
            }

            if (isClothingColorEnabled && target.clothing && target.clothing.colorName !== 'Netral') {
              bestEntity.clothing = smoothEntityClothing(bestEntity, target.clothing);
            } else if (!isClothingColorEnabled) {
              bestEntity.clothing = null;
              bestEntity._clothingHistory = [];
            }
            bestEntity.updatedAt = now;
            bestEntity.missedFrames = 0;
            bestEntity._lastPresenceValid = true;
          } else {
            // Brand new human entity (checks short-term verified Re-ID cache first so fast walkers keep their name across motion blur!)
            const newEntId = 'ent_' + (++_humanEntityIdCounter);
            const initPatch16 = (video && video.videoWidth > 0) ? extractSeatedPatch16(
              video,
              target.targetX * (video.videoWidth / canvas.width),
              target.targetY * (video.videoHeight / canvas.height),
              target.targetW * (video.videoWidth / canvas.width),
              target.targetH * (video.videoHeight / canvas.height)
            ) : null;
            const newEnt = {
              id: newEntId,
              x: target.targetX,
              y: target.targetY,
              w: target.targetW,
              h: target.targetH,
              targetX: target.targetX,
              targetY: target.targetY,
              targetW: target.targetW,
              targetH: target.targetH,
              confidence: target.confidence,
              faceConfidence: null,
              rawScore: target.rawScore,
              label: target.label,
              name: '',
              category: 'guest',
              role_title: 'Pengunjung',
              isVIP: false,
              isEmployee: false,
              customTagged: false,
              isIdentified: false,
              _seenHits: 1,
              _seatedPatch16: initPatch16,
              _reidRecovered: false,
              _reidSig: target.reidSig,
              clothing: isClothingColorEnabled ? target.clothing : null,
              _clothingHistory: (isClothingColorEnabled && target.clothing) ? [target.clothing] : [],
              vx: 0,
              vy: 0,
              updatedAt: now,
              createdAt: now,
              missedFrames: 0
            };

            tryRecoverIdentityFromReId(newEnt, activeCamIdForReId, canvas.width, now);
            activeHumanEntities.push(newEnt);
          }

          // Rate-limited logging: only log unidentified guests once every 15s (never spam ORANG for already-verified staff!)
          const resolvedEnt = bestEntity || activeHumanEntities[activeHumanEntities.length - 1];
          if (!(resolvedEnt && (resolvedEnt.isIdentified || resolvedEnt.customTagged))) {
            const hasClothingLabel = isClothingColorEnabled && target.clothing && target.clothing.colorName;
            const logKey = hasClothingLabel ? ('ped_' + target.clothing.colorName) : 'ped_guest';
            const lastLog = lastLoggedPersonTime[logKey] || 0;
            if (now - lastLog > 15000) {
              lastLoggedPersonTime[logKey] = now;
              const pedLogLabel = hasClothingLabel ? `ORANG (Baju: ${target.clothing.colorName})` : 'ORANG (Pengunjung)';
              appendRealtimeAILog(pedLogLabel, 'guest', parseFloat(target.confidence));
            }
          }
        }

        // UNIVERSAL STATIC-INANIMATE AUTO-QUARANTINE (works even while AI server is rebooting!):
        // If a weak unidentified box (< 0.56) sits 100% motionless with zero detected face for >= 3.5s,
        // quarantine its monitor/furniture spot so COCO-SSD cannot keep drawing "Pengunjung 50.0%" on PC monitors!
        const camKeyQ = currentAICamera ? String(currentAICamera.id) : 'default';
        activeHumanEntities = activeHumanEntities.filter(ent => {
          if (ent.isIdentified || ent.customTagged || ent.autoVisitorId || ent._faceBoxAt || ent._everMoved) return true;
          const ageMs = now - (ent.createdAt || now);
          const sc = Number(ent.rawScore || 0);
          const md = Number(ent.lastMotionDelta || 0);
          if (ageMs >= 3500 && sc < 0.56 && md < 1.15) {
            const nx = (ent.x + ent.w * 0.5) / Math.max(1, canvas.width);
            const ny = (ent.y + ent.h * 0.5) / Math.max(1, canvas.height);
            _yoloRejectedSpots.push({ camId: camKeyQ, nx, ny, time: now });
            if (_yoloRejectedSpots.length > 24) _yoloRejectedSpots.shift();
            if (_doDebug) console.log(`🚫 [Static Quarantine] Purged frozen monitor/furniture ghost: score=${sc.toFixed(2)} md=${md.toFixed(2)}`);
            return false;
          }
          return true;
        });

        // SHORT-WINDOW TRACK RETENTION: Prune vanished people quickly (1.2s–2.0s) so ghost boxes NEVER linger or hijack strangers!
        activeHumanEntities = activeHumanEntities.filter((ent, idx) => {
          if (!matchedIndices.has(idx)) {
            // Protect entity currently being tagged in modal from being pruned!
            if (selectedEntityForTagging && (selectedEntityForTagging === ent || selectedEntityForTagging.id === ent.id)) {
              ent.updatedAt = now;
              ent.missedFrames = 0;
              return true;
            }

            ent.missedFrames = (ent.missedFrames || 0) + 1;
            if (ent.vx && Math.abs(ent.vx) > 0.4) {
              ent.x += Math.round(ent.vx);
              ent.targetX = ent.x;
              ent.vx *= 0.80;
            }
            if (ent.vy && Math.abs(ent.vy) > 0.4) {
              ent.y += Math.round(ent.vy);
              ent.targetY = ent.y;
              ent.vy *= 0.80;
            }
            const timeSinceSeen = now - (ent.updatedAt || now);
            // Server Patrol re-confirms every ~2.8s: keep its verified box (e.g. head above monitor) for up to 7s
            if (ent._patrolConfirmedAt && (now - ent._patrolConfirmedAt) < 7000) return true;

            const isYamahaDDS = Boolean(currentAICamera && (
              String(currentAICamera.title || '').toLowerCase().includes('yamaha') ||
              String(currentAICamera.city || '').toLowerCase() === 'siantar' ||
              String(currentAICamera.id) === '5001'
            ));

            const entNormX = (ent.x + ent.w * 0.5) / Math.max(1, canvas.width);
            const entNormY = (ent.y + ent.h * 0.5) / Math.max(1, canvas.height);
            const isInDisplayZone = isYamahaDDS && (
              (entNormX > 0.54 && entNormX < 0.90 && entNormY >= 0.12 && entNormY < 0.40) ||
              (entNormX > 0.76 && entNormY < 0.34) ||
              (entNormX > 0.30 && entNormX < 0.54 && entNormY > 0.36 && entNormY < 0.68) ||
              (entNormX < 0.28 && entNormY > 0.10 && entNormY < 0.60) ||
              (entNormX > 0.05 && entNormX < 0.32 && entNormY > 0.52 && entNormY < 0.88) ||
              (entNormX > 0.18 && entNormX < 0.48 && entNormY > 0.72) ||
              (entNormX > 0.82 && entNormY > 0.42)
            );

            // Snappy ghost-free pruning:
            // - Normal/identified track disappears cleanly in ~1.1s–1.5s as soon as person leaves or hides behind furniture.
            // - Confirmed stationary seated staff (with YOLOv8n NOT contradicting) can bridge brief COCO-SSD dips up to 3.8s.
            const baseHoldMs = isInDisplayZone ? 250 : (ent.customTagged ? 2400 : (ent.isDirectFaceBox ? 1600 : (ent.isIdentified ? 1450 : (ent.isYoloBacked ? 1750 : 1050))));
            const seatedHoldMs = (!isInDisplayZone && timeSinceSeen >= baseHoldMs && timeSinceSeen < 3800 && isSeatedPersonStillPresent(video, ent, canvas, now))
              ? 3800
              : baseHoldMs;
            return (timeSinceSeen < seatedHoldMs);
          }
          return true;
        });
      } catch (errDet) {
        // Log detection errors for debugging (rate-limited to once per 5 seconds)
        const now2 = Date.now();
        if (!window._lastDetErrLog || now2 - window._lastDetErrLog > 5000) {
          window._lastDetErrLog = now2;
          console.error('❌ [AI Vision] Detection cycle error:', errDet.message || errDet);
        }
      } finally {
        isHumanDetecting = false;
      }
    }

    // =========================================================================
    // CCTV BIOMETRIC FACE RECOGNITION (FACE-API ON ACTIVE DETECTED HUMANS)
    // =========================================================================
    let _lastCCTVFaceScanTime = 0;
    let _isCCTVFaceScanning = false;
    let _cctvFaceCanvas = null;
    let _cctvFaceCtx = null;
    let autoVisitorEnabled = true;
    let autoVisitorCooldownSec = 5;
    let _lastAutoVisitorHeartbeat = 0;
    let isMultiCamWallActive = false;
    let multiCamWallCols = 3;
    let serverPatrolEnabled = true;
    let _wallConnections = {};
    let _patrolPollTimer = null;
    let _patrolLastEventId = 0;
    let _patrolLatestCameras = {};
    let _wallLiveFaceBoxes = {};
    let _wallSmoothBoxes = {};
    let _wallLocalTrackTimer = null;
    let _wallLocalTrackCanvas = null;
    let _wallLocalTrackIdx = 0;
    let _wallLocalTrackBusy = false;

    function setMultiCamWallCols(cols) {
      multiCamWallCols = (cols === 2) ? 2 : 3;
      const wall = document.getElementById('ai-multicam-wall');
      if (wall) {
        wall.classList.toggle('cols-2', multiCamWallCols === 2);
        wall.classList.toggle('cols-3', multiCamWallCols === 3);
      }
      const b2 = document.getElementById('btn-wall-cols-2');
      const b3 = document.getElementById('btn-wall-cols-3');
      if (b2) b2.classList.toggle('active', multiCamWallCols === 2);
      if (b3) b3.classList.toggle('active', multiCamWallCols === 3);
      if (isMultiCamWallActive) {
        setTimeout(() => renderMultiCamWallOverlays(_patrolLatestCameras), 80);
      }
    }

    function connectWallTileStream(cam, chIdx) {
      const cid = String(cam.id);
      const video = document.getElementById(`ai-wall-video-${cid}`);
      const badgeMode = document.getElementById(`ai-wall-mode-${cid}`);
      if (!video) return;

      // Always use hot single-hop master stream ('fhd', already running 24/7 via runOnInit) so MediaMTX
      // never spawns 6 extra FFmpeg transcoders and office Wi-Fi phones lock onto instant 0.2s WebRTC!
      const hlsUrl = resolveStreamUrl(cam.hls_url, cam, 'fhd');
      const whepUrl = getLocalWhepUrl(hlsUrl);

      const conn = { pc: null, hls: null, video, mode: 'connecting' };
      _wallConnections[cid] = conn;

      const startWallHlsFallback = () => {
        if (!_wallConnections[cid] || _wallConnections[cid] !== conn) return;
        if (conn.pc) {
          try { conn.pc.close(); } catch (e) {}
          conn.pc = null;
        }
        try { video.srcObject = null; } catch (e) {}
        if (badgeMode) badgeMode.textContent = 'HLS';
        if (typeof Hls !== 'undefined' && Hls.isSupported()) {
          const hls = new Hls({
            lowLatencyMode: false,
            liveSyncDurationCount: 2,
            liveMaxLatencyDurationCount: 4,
            maxBufferLength: 4,
            maxMaxBufferLength: 8,
            enableWorker: true
          });
          conn.hls = hls;
          hls.loadSource(hlsUrl);
          hls.attachMedia(video);
          hls.on(Hls.Events.MANIFEST_PARSED, () => {
            video.muted = true;
            video.play().catch(() => {});
          });
          hls.on(Hls.Events.ERROR, (_, data) => {
            if (data.fatal && _wallConnections[cid] === conn) {
              if (data.type === Hls.ErrorTypes.NETWORK_ERROR) hls.startLoad();
              else if (data.type === Hls.ErrorTypes.MEDIA_ERROR) hls.recoverMediaError();
            }
          });
        } else if (video.canPlayType('application/vnd.apple.mpegurl')) {
          attachNativeAppleHls(video, hlsUrl);
        }
      };

      if (whepUrl && typeof connectMediaMtxWebRTC === 'function') {
        connectMediaMtxWebRTC(
          whepUrl,
          video,
          (pc) => {
            if (!_wallConnections[cid] || _wallConnections[cid] !== conn) {
              try { pc.close(); } catch (e) {}
              return;
            }
            conn.pc = pc;
            conn.mode = 'webrtc';
            if (badgeMode) badgeMode.textContent = 'WEBRTC';
          },
          () => startWallHlsFallback()
        ).then((pc) => {
          if (pc && _wallConnections[cid] === conn) conn.pc = pc;
        }).catch(() => startWallHlsFallback());
      } else {
        startWallHlsFallback();
      }
    }

    function renderWallRoomPills() {
      const wrap = document.getElementById('ai-wall-room-pills');
      if (!wrap) return;
      const { rooms } = getDistinctCameraRooms();
      if (rooms.length === 0) {
        wrap.innerHTML = '';
        return;
      }
      let html = `<button type="button" class="ai-btn-pill ${(!activeWallRoomFilter || activeWallRoomFilter === 'all') ? 'active' : ''}" onclick="setMultiCamWallRoom('all')" title="Tampilkan semua kamera di AI Wall">Semua (${localCameras.length})</button>`;
      rooms.forEach(r => {
        const isAct = activeWallRoomFilter && activeWallRoomFilter.toLowerCase() === r.name.toLowerCase();
        const safeJs = escapeHtml(r.name).replace(/'/g, "\'");
        html += `<button type="button" class="ai-btn-pill ${isAct ? 'active' : ''}" onclick="setMultiCamWallRoom('${safeJs}')" title="Pantau hanya kamera ruangan ${escapeHtml(r.name)}"><i class="fas fa-door-open" style="font-size:0.65rem;"></i> ${escapeHtml(r.name)} (${r.count})</button>`;
      });
      wrap.innerHTML = html;
    }

    function setMultiCamWallRoom(roomName) {
      startMultiCamWall(roomName || 'all');
    }

    function startMultiCamWall(roomOverride = null) {
      if (roomOverride !== null && roomOverride !== undefined) {
        activeWallRoomFilter = roomOverride || 'all';
      }
      const allCams = Array.isArray(localCameras) ? localCameras : [];
      if (allCams.length === 0) {
        showToast('Belum ada kamera CCTV terdaftar.', 'warning');
        return;
      }
      const cams = getActiveWallCameras();
      if (roomOverride && roomOverride !== 'all' && cams.length <= 4) {
        multiCamWallCols = 2;
      }

      stopMultiCamWall(false);
      isMultiCamWallActive = true;

      // Pause single-camera video & stop webcam if running so hidden player uses 0% CPU
      if (aiWebcamStream) {
        try { aiWebcamStream.getTracks().forEach(t => t.stop()); } catch (e) {}
        aiWebcamStream = null;
      }
      const singleVideo = document.getElementById('ai-video-player');
      if (singleVideo && !singleVideo.paused) {
        try { singleVideo.pause(); } catch (e) {}
      }

      const singleBox = document.getElementById('ai-screen-box');
      const wall = document.getElementById('ai-multicam-wall');
      const layoutCtrl = document.getElementById('ai-wall-layout-controls');
      const qualCtrl = document.getElementById('ai-quality-control');
      const tripBar = document.getElementById('ai-tripwire-hud');
      const rfBar = document.getElementById('ai-rangefinder-hud');
      if (singleBox) singleBox.style.display = 'none';
      if (tripBar) tripBar.style.display = 'none';
      if (rfBar) rfBar.style.display = 'none';
      if (qualCtrl) qualCtrl.style.display = 'none';
      if (layoutCtrl) layoutCtrl.style.display = 'inline-flex';
      if (wall) {
        wall.style.display = 'grid';
        wall.classList.toggle('cols-2', multiCamWallCols === 2);
        wall.classList.toggle('cols-3', multiCamWallCols === 3);
        wall.innerHTML = cams.map((cam) => {
          const cid = String(cam.id);
          const globalIdx = allCams.findIndex(c => String(c.id) === cid);
          const chNum = (globalIdx >= 0 ? globalIdx : 0) + 1;
          const titleTxt = escapeHtml(cam.title || ('Kamera ' + cid));
          const rmName = getCameraRoomName(cam);
          const locTxt = rmName ? ` · ${escapeHtml(rmName)}` : (cam.city ? ` (${escapeHtml(cam.city)})` : '');
          return `
            <div class="ai-wall-tile" id="ai-wall-tile-${cid}" onclick="focusCameraFromWall('${cid}')">
              <div class="ai-wall-tile-head">
                <span class="ai-wall-badge">
                  <span class="status-indicator online" id="ai-wall-dot-${cid}" style="width:6px;height:6px;"></span>
                  <span>[CH ${chNum}] ${titleTxt}${locTxt}</span>
                </span>
                <div style="display:flex;align-items:center;gap:0.25rem;">
                  <span class="ai-wall-badge" id="ai-wall-mode-${cid}" style="color:#38BDF8;">LIVE</span>
                  <button type="button" class="ai-wall-focus-btn" onclick="event.stopPropagation(); focusCameraFromWall('${cid}')" title="Buka fokus penuh dengan Garis Hitung &amp; Meteran">
                    <i class="fas fa-expand-arrows-alt"></i> Fokus
                  </button>
                </div>
              </div>
              <video id="ai-wall-video-${cid}" playsinline muted autoplay crossorigin="anonymous"></video>
              <canvas id="ai-wall-canvas-${cid}"></canvas>
              <div class="ai-wall-tile-foot">
                <div class="ai-wall-names" id="ai-wall-names-${cid}"></div>
                <span class="ai-wall-meta" id="ai-wall-meta-${cid}">Memindai AI...</span>
              </div>
            </div>
          `;
        }).join('');
      }

      const isRoomScoped = activeWallRoomFilter && activeWallRoomFilter !== 'all';
      const wallLabel = isRoomScoped
        ? `AI Wall · Ruangan ${escapeHtml(activeWallRoomFilter)} (${cams.length} CH)`
        : `Multi-Cam AI Wall (${cams.length} Kamera Aktif)`;
      const footerCam = document.getElementById('ai-footer-cam-name');
      if (footerCam) footerCam.innerHTML = `<i class="fas fa-th text-info mr-1"></i> ${wallLabel}`;
      const resTag = document.getElementById('ai-feed-resolution');
      if (resTag) resTag.innerHTML = isRoomScoped
        ? `<i class="fas fa-door-open text-success mr-1"></i> ${escapeHtml(activeWallRoomFilter)} · ${cams.length} CH`
        : `<i class="fas fa-th text-success mr-1"></i> AI WALL · ${cams.length} CH`;

      const b2 = document.getElementById('btn-wall-cols-2');
      const b3 = document.getElementById('btn-wall-cols-3');
      if (b2) b2.classList.toggle('active', multiCamWallCols === 2);
      if (b3) b3.classList.toggle('active', multiCamWallCols === 3);
      renderWallRoomPills();
      if (typeof renderAICameraPills === 'function') renderAICameraPills();

      // Connect each camera stream staggered slightly (80ms) so ICE handshakes settle cleanly
      cams.forEach((cam, idx) => {
        setTimeout(() => {
          if (isMultiCamWallActive) connectWallTileStream(cam, idx);
        }, idx * 90);
      });

      _wallLiveFaceBoxes = {};
      _wallSmoothBoxes = {};
      _startWallLocalFaceTracker();

      // Server Patrol in Turbo mode reads sharp FHD 1600x900 MediaMTX streams directly (<1ms grab, never blurry SD!)
      startPatrolPolling(true);
    }

    function stopMultiCamWall(resumeSingleCam = false) {
      isMultiCamWallActive = false;
      _stopWallLocalFaceTracker();
      _wallLiveFaceBoxes = {};
      _wallSmoothBoxes = {};
      for (const cid of Object.keys(_wallConnections)) {
        const c = _wallConnections[cid];
        if (c && c.pc) {
          try { c.pc.close(); } catch (e) {}
        }
        if (c && c.hls) {
          try { c.hls.destroy(); } catch (e) {}
        }
        if (c && c.video) {
          try {
            c.video.pause();
            c.video.srcObject = null;
            c.video.removeAttribute('src');
          } catch (e) {}
        }
      }
      _wallConnections = {};

      const wall = document.getElementById('ai-multicam-wall');
      const singleBox = document.getElementById('ai-screen-box');
      const layoutCtrl = document.getElementById('ai-wall-layout-controls');
      const qualCtrl = document.getElementById('ai-quality-control');
      if (wall) {
        wall.style.display = 'none';
        wall.innerHTML = '';
      }
      if (singleBox) singleBox.style.display = 'block';
      if (layoutCtrl) layoutCtrl.style.display = 'none';
      if (qualCtrl) qualCtrl.style.display = 'flex';
      if (typeof renderAICameraPills === 'function') renderAICameraPills();

      if (resumeSingleCam) {
        const targetId = (currentAICamera && currentAICamera.id) ? currentAICamera.id : ((localCameras && localCameras[0]) ? localCameras[0].id : 'webcam');
        changeAICamera(targetId);
      }
    }

    function toggleMultiCamWall() {
      if (isMultiCamWallActive && (!activeWallRoomFilter || activeWallRoomFilter === 'all')) {
        stopMultiCamWall(true);
      } else {
        startMultiCamWall('all');
      }
    }

    function focusCameraFromWall(camId) {
      stopMultiCamWall(false);
      changeAICamera(camId);
    }

    async function toggleServerPatrol() {
      const nextState = !serverPatrolEnabled;
      try {
        const res = await fetch('../api/deepface_proxy.php?endpoint=/api/v1/patrol/toggle', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ enabled: nextState })
        });
        const data = await res.json();
        serverPatrolEnabled = (data && data.enabled !== undefined) ? Boolean(data.enabled) : nextState;
      } catch (e) {
        serverPatrolEnabled = nextState;
      }
      updatePatrolBadgeUI(null);
      showToast(
        serverPatrolEnabled
          ? 'Patrol AI 24/7 Server diaktifkan (memantau semua kamera otomatis)'
          : 'Patrol AI 24/7 Server dijeda sementara',
        serverPatrolEnabled ? 'success' : 'info'
      );
    }

    function updatePatrolBadgeUI(patrolData) {
      const btn = document.getElementById('btn-toggle-server-patrol');
      const lbl = document.getElementById('server-patrol-btn-label');
      if (patrolData && patrolData.enabled !== undefined) {
        serverPatrolEnabled = Boolean(patrolData.enabled);
      }
      if (btn) {
        btn.classList.toggle('active', Boolean(serverPatrolEnabled));
        btn.setAttribute('aria-pressed', serverPatrolEnabled ? 'true' : 'false');
      }
      if (lbl) {
        if (!serverPatrolEnabled) {
          lbl.textContent = 'Patrol 24/7: OFF';
        } else if (patrolData && patrolData.tracked_cameras > 0) {
          const totalCams = Math.max(patrolData.tracked_cameras, (localCameras || []).length);
          lbl.textContent = `Patrol 24/7: ${patrolData.online_cameras}/${totalCams} CH`;
        } else {
          lbl.textContent = 'Patrol 24/7: AKTIF';
        }
      }
    }

    function _wallPersonKey(p, idx) {
      if (p && p.identity) return 'id:' + String(p.identity).trim().toLowerCase();
      if (p && p.auto_visitor_id) return 'vis:' + String(p.auto_visitor_id).trim();
      const b = (p && p.box_norm) ? p.box_norm : { x: 0, w: 0 };
      return 'anon:' + idx + ':' + Math.round((b.x + b.w * 0.5) * 10);
    }

    function _stopWallLocalFaceTracker() {
      if (_wallLocalTrackTimer) {
        clearInterval(_wallLocalTrackTimer);
        _wallLocalTrackTimer = null;
      }
      _wallLocalTrackBusy = false;
    }

    function _startWallLocalFaceTracker() {
      _stopWallLocalFaceTracker();
      _wallLocalTrackTimer = setInterval(async () => {
        if (!isMultiCamWallActive || _wallLocalTrackBusy) return;
        if (typeof isFaceBoxOnlyMode !== 'undefined' && !isFaceBoxOnlyMode) return;
        if (typeof faceapi === 'undefined' || !faceapi.nets || !faceapi.nets.tinyFaceDetector || !faceapi.nets.tinyFaceDetector.isLoaded) return;
        const cams = getActiveWallCameras();
        if (cams.length === 0) return;

        let chosen = null;
        for (let step = 0; step < cams.length; step++) {
          const cam = cams[(_wallLocalTrackIdx + step) % cams.length];
          const cid = String(cam.id);
          const st = _patrolLatestCameras ? _patrolLatestCameras[cid] : null;
          if (!st || st.status !== 'online' || !Array.isArray(st.persons) || st.persons.length === 0) continue;
          const vid = document.getElementById(`ai-wall-video-${cid}`);
          if (!vid || vid.readyState < 2 || !vid.videoWidth || !vid.videoHeight) continue;
          _wallLocalTrackIdx = (_wallLocalTrackIdx + step + 1) % cams.length;
          chosen = { cid, st, vid };
          break;
        }
        if (!chosen) return;

        _wallLocalTrackBusy = true;
        try {
          const { cid, st, vid } = chosen;
          const vw = vid.videoWidth;
          const vh = vid.videoHeight;
          if (!_wallLocalTrackCanvas) _wallLocalTrackCanvas = document.createElement('canvas');
          const tCtx = _wallLocalTrackCanvas.getContext('2d', { willReadFrequently: true });
          const opts = new faceapi.TinyFaceDetectorOptions({ inputSize: 128, scoreThreshold: 0.42 });
          const nowMs = Date.now();
          if (!_wallLiveFaceBoxes[cid]) _wallLiveFaceBoxes[cid] = {};
          let updated = false;

          const personsSlice = st.persons.slice(0, 4);
          for (let pIdx = 0; pIdx < personsSlice.length; pIdx++) {
            const p = personsSlice[pIdx];
            if (!p || !p.box_norm) continue;
            const px = p.box_norm.x * vw;
            const py = p.box_norm.y * vh;
            const pw = p.box_norm.w * vw;
            const ph = p.box_norm.h * vh;
            if (pw < 20 || ph < 24) continue;
            const asp = ph / Math.max(1, pw);
            const hf = asp > 1.75 ? 0.38 : 0.58;
            const padX = pw * 0.22;
            const hx = Math.max(0, Math.round(px - padX));
            const hy = Math.max(0, Math.round(py - ph * 0.08));
            const hw = Math.max(32, Math.min(vw - hx, Math.round(pw + padX * 2)));
            const hh = Math.max(32, Math.min(vh - hy, Math.round(ph * hf + ph * 0.08)));
            const sc = Math.min(1.0, 160 / Math.max(hw, hh));
            const ow = Math.max(32, Math.round(hw * sc));
            const oh = Math.max(32, Math.round(hh * sc));
            if (_wallLocalTrackCanvas.width !== ow || _wallLocalTrackCanvas.height !== oh) {
              _wallLocalTrackCanvas.width = ow;
              _wallLocalTrackCanvas.height = oh;
            }
            tCtx.drawImage(vid, hx, hy, hw, hh, 0, 0, ow, oh);
            const det = await faceapi.detectSingleFace(_wallLocalTrackCanvas, opts);
            if (det && det.box && det.box.width >= 10 && det.box.height >= 10) {
              const b = det.box;
              const pKey = _wallPersonKey(p, pIdx);
              _wallLiveFaceBoxes[cid][pKey] = {
                x: (hx + (b.x / ow) * hw) / vw,
                y: (hy + (b.y / oh) * hh) / vh,
                w: ((b.width / ow) * hw) / vw,
                h: ((b.height / oh) * hh) / vh,
                ts: nowMs
              };
              updated = true;
            }
          }
          if (updated && isMultiCamWallActive && _patrolLatestCameras && _patrolLatestCameras[cid]) {
            drawWallTileOverlay(cid, _patrolLatestCameras[cid], window._patrolCycleSec);
          }
        } catch (e) {
          // Ignore transient tainted/paused frame errors
        } finally {
          _wallLocalTrackBusy = false;
        }
      }, 220);
    }

    function drawWallTileOverlay(cid, camState, cycleSec) {
      const canvas = document.getElementById(`ai-wall-canvas-${cid}`);
      const video = document.getElementById(`ai-wall-video-${cid}`);
      const tile = document.getElementById(`ai-wall-tile-${cid}`);
      const namesEl = document.getElementById(`ai-wall-names-${cid}`);
      const metaEl = document.getElementById(`ai-wall-meta-${cid}`);
      const dotEl = document.getElementById(`ai-wall-dot-${cid}`);
      if (!canvas || !tile) return;

      tile.classList.toggle('is-scanning', Boolean(camState && camState.is_scanning_now));

      if (!camState) {
        if (metaEl) metaEl.textContent = (video && video.videoWidth > 0) ? 'Memindai AI...' : 'Menghubungkan...';
        return;
      }

      if (dotEl) {
        dotEl.className = 'status-indicator ' + (camState.status === 'online' ? 'online' : 'offline');
      }

      const persons = Array.isArray(camState.persons) ? camState.persons : [];
      const ageSec = Number(camState.age_sec || 0);
      if (metaEl) {
        metaEl.textContent = camState.status === 'online'
          ? `${persons.length} Orang · ${ageSec.toFixed(1)}d · ${camState.last_scan_iso || '-'}`
          : 'Kamera Offline';
      }

      const effCycle = Math.max(5.5, Math.min(22.0, Number(cycleSec || window._patrolCycleSec || 8.0)));
      const holdFullSec = Math.max(6.0, effCycle * 1.10);
      const maxBoxAgeSec = Math.max(15.0, effCycle * 1.75 + 4.0);

      if (namesEl) {
        const rec = (ageSec <= maxBoxAgeSec && Array.isArray(camState.recognized)) ? camState.recognized : [];
        if (rec.length > 0) {
          namesEl.innerHTML = rec.slice(0, 4).map(r => {
            const cat = (r.category || '').toLowerCase();
            const cls = cat === 'vip' ? 'vip' : (cat === 'blacklist' ? 'blacklist' : (r.is_auto_visitor ? ((r.visit_count >= 2) ? 'repeat' : 'auto') : ''));
            const txt = r.is_auto_visitor ? `${r.name} (${r.visit_count}x)` : `${r.name} ${Math.round(r.confidence || 0)}%`;
            return `<span class="ai-wall-name-chip ${cls}">${escapeHtml(txt)}</span>`;
          }).join('');
        } else {
          namesEl.innerHTML = '';
        }
      }

      const cw = Math.max(1, tile.clientWidth);
      const ch = Math.max(1, tile.clientHeight);
      if (canvas.width !== cw || canvas.height !== ch) {
        canvas.width = cw;
        canvas.height = ch;
      }
      const ctx = canvas.getContext('2d');
      ctx.clearRect(0, 0, cw, ch);

      // Keep boxes solid across the full 6-cam round-robin cycle so tiles never blink on/off while waiting their turn!
      // Only fade/clear if a camera actually failed to scan for >1.75 full cycles (stale/offline).
      if (persons.length === 0 || ageSec > maxBoxAgeSec) {
        delete _wallSmoothBoxes[cid];
        delete _wallLiveFaceBoxes[cid];
        return;
      }

      const boxAlpha = ageSec > holdFullSec
        ? Math.max(0.55, 1.0 - ((ageSec - holdFullSec) / Math.max(3.0, maxBoxAgeSec - holdFullSec)) * 0.45)
        : 1.0;

      const rect = (video && video.videoWidth > 0)
        ? getVideoRenderRect(video)
        : { x: 0, y: 0, width: cw, height: ch };

      const uiFont = '"Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif';
      const monoFont = '"JetBrains Mono", ui-monospace, SFMono-Regular, Menlo, monospace';
      const placedLabels = [];

      const wallFaces = Array.isArray(camState.faces) ? camState.faces : [];
      const usedFaceIdx = new Set();
      const liveMap = _wallLiveFaceBoxes[cid] || {};
      const prevSmooth = _wallSmoothBoxes[cid] || {};
      const nextSmooth = {};
      const nowDrawMs = Date.now();

      for (let pIdx = 0; pIdx < persons.length; pIdx++) {
        const p = persons[pIdx];
        if (!p || !p.box_norm) continue;
        const pKey = _wallPersonKey(p, pIdx);
        let bx = Math.round(rect.x + p.box_norm.x * rect.width);
        let by = Math.round(rect.y + p.box_norm.y * rect.height);
        let bw = Math.max(14, Math.round(p.box_norm.w * rect.width));
        let bh = Math.max(18, Math.round(p.box_norm.h * rect.height));
        if (typeof isFaceBoxOnlyMode !== 'undefined' && isFaceBoxOnlyMode) {
          let matchedFaceBox = null;

          // 1. Prefer fresh live local face detection directly on the playing WebRTC video frame
          const lf = liveMap[pKey];
          if (lf && (nowDrawMs - lf.ts) <= 1600) {
            const lcx = lf.x + lf.w * 0.5;
            const lcy = lf.y + lf.h * 0.5;
            if (lcx >= p.box_norm.x - 0.10 && lcx <= p.box_norm.x + p.box_norm.w + 0.10 &&
                lcy >= p.box_norm.y - 0.10 && lcy <= p.box_norm.y + p.box_norm.h * 0.78) {
              matchedFaceBox = lf;
            }
          }

          // 2. Identity-first match against server patrol faces (prevents grabbing a neighbor's face)
          if (!matchedFaceBox && (p.identity || p.auto_visitor_id)) {
            const wantId = p.identity ? String(p.identity).trim().toLowerCase() : '';
            const wantVis = p.auto_visitor_id ? String(p.auto_visitor_id).trim() : '';
            for (let fi = 0; fi < wallFaces.length; fi++) {
              if (usedFaceIdx.has(fi)) continue;
              const wf = wallFaces[fi];
              if (!wf || !wf.box_norm) continue;
              const wfId = (wf.identity && wf.identity !== 'STRANGER') ? String(wf.identity).trim().toLowerCase() : '';
              const wfVis = (wf.auto_visitor && wf.auto_visitor.visitor_code) ? String(wf.auto_visitor.visitor_code).trim() : '';
              const sameWho = (wantId && wfId === wantId) || (!wantId && wantVis && wfVis === wantVis);
              if (!sameWho) continue;
              const fcx = wf.box_norm.x + wf.box_norm.w * 0.5;
              const fcy = wf.box_norm.y + wf.box_norm.h * 0.5;
              if (fcx >= p.box_norm.x - 0.10 && fcx <= p.box_norm.x + p.box_norm.w + 0.10 &&
                  fcy >= p.box_norm.y - 0.10 && fcy <= p.box_norm.y + p.box_norm.h * 0.80) {
                matchedFaceBox = wf.box_norm;
                usedFaceIdx.add(fi);
                break;
              }
            }
          }

          // 3. Closest unclaimed spatial match inside upper body ROI
          if (!matchedFaceBox) {
            const pcx = p.box_norm.x + p.box_norm.w * 0.5;
            const pcy = p.box_norm.y + p.box_norm.h * 0.25;
            let bestFi = -1;
            let bestDist = 1e9;
            for (let fi = 0; fi < wallFaces.length; fi++) {
              if (usedFaceIdx.has(fi)) continue;
              const wf = wallFaces[fi];
              if (!wf || !wf.box_norm) continue;
              const fcx = wf.box_norm.x + wf.box_norm.w * 0.5;
              const fcy = wf.box_norm.y + wf.box_norm.h * 0.5;
              if (fcx >= p.box_norm.x - 0.03 && fcx <= p.box_norm.x + p.box_norm.w + 0.03 &&
                  fcy >= p.box_norm.y - 0.04 && fcy <= p.box_norm.y + p.box_norm.h * 0.65) {
                const d = Math.hypot(fcx - pcx, fcy - pcy);
                if (d < bestDist) {
                  bestDist = d;
                  bestFi = fi;
                }
              }
            }
            if (bestFi >= 0) {
              matchedFaceBox = wallFaces[bestFi].box_norm;
              usedFaceIdx.add(bestFi);
            }
          }

          if (matchedFaceBox) {
            const fw = matchedFaceBox.w * rect.width;
            const fh = matchedFaceBox.h * rect.height;
            const px = Math.max(3, fw * 0.16);
            const pt = Math.max(3, fh * 0.22);
            const pb = Math.max(2, fh * 0.14);
            bx = Math.round(rect.x + matchedFaceBox.x * rect.width - px);
            by = Math.round(rect.y + matchedFaceBox.y * rect.height - pt);
            bw = Math.max(18, Math.round(fw + px * 2));
            bh = Math.max(20, Math.round(fh + pt + pb));
          } else {
            const asp = bh / Math.max(1, bw);
            const isEdgeClose = asp <= 1.35 && (p.box_norm.y + p.box_norm.h) >= 0.94;
            if (!(asp <= 1.25 && bw <= 72)) {
              const hFrac = asp > 1.75 ? 0.24 : (isEdgeClose ? 0.48 : 0.34);
              const side = Math.max(18, Math.min(bw * 0.54, bh * hFrac));
              bx = Math.round(bx + (bw - side) * 0.5);
              by = Math.round(by + bh * 0.04);
              bw = Math.round(side);
              bh = Math.round(side * 1.15);
            }
          }
        }

        // Gentle jitter dampening for tiny shifts; snap directly on larger motion (zero lag)
        const ps = prevSmooth[pKey];
        if (ps) {
          const shift = Math.hypot((bx + bw * 0.5) - (ps.x + ps.w * 0.5), (by + bh * 0.5) - (ps.y + ps.h * 0.5));
          const sizeDiff = Math.max(Math.abs(bw - ps.w) / Math.max(1, ps.w), Math.abs(bh - ps.h) / Math.max(1, ps.h));
          if (shift <= Math.max(bw, bh) * 0.40 && sizeDiff <= 0.45) {
            const a = 0.62;
            bx = Math.round(ps.x + (bx - ps.x) * a);
            by = Math.round(ps.y + (by - ps.y) * a);
            bw = Math.round(ps.w + (bw - ps.w) * a);
            bh = Math.round(ps.h + (bh - ps.h) * a);
          }
        }
        nextSmooth[pKey] = { x: bx, y: by, w: bw, h: bh };

        const cat = (p.category || 'guest').toLowerCase();
        const isVIP = cat === 'vip';
        const isEmp = cat === 'employee';
        const isBl = cat === 'blacklist';
        const hasAuto = Boolean(!p.identity && p.auto_visitor_id);
        const isRepeat = hasAuto && Number(p.visit_count || 0) >= 2;
        const accent = isBl ? '#E53935'
          : (isVIP ? '#E09600'
          : (isEmp ? '#2F7CF6'
          : (isRepeat ? '#14B8A6'
          : (hasAuto ? '#38BDF8' : '#9FB2C9'))));

        // Crisp Huawei IVS corner brackets
        const arm = Math.min(12, Math.max(6, Math.round(Math.min(bw, bh) * 0.18)));
        ctx.save();
        ctx.globalAlpha = boxAlpha;
        ctx.strokeStyle = 'rgba(0,0,0,0.45)';
        ctx.lineWidth = 2.6;
        ctx.beginPath();
        ctx.moveTo(bx, by + arm); ctx.lineTo(bx, by); ctx.lineTo(bx + arm, by);
        ctx.moveTo(bx + bw - arm, by); ctx.lineTo(bx + bw, by); ctx.lineTo(bx + bw, by + arm);
        ctx.moveTo(bx, by + bh - arm); ctx.lineTo(bx, by + bh); ctx.lineTo(bx + arm, by + bh);
        ctx.moveTo(bx + bw - arm, by + bh); ctx.lineTo(bx + bw, by + bh); ctx.lineTo(bx + bw, by + bh - arm);
        ctx.stroke();

        ctx.strokeStyle = accent;
        ctx.lineWidth = 1.6;
        ctx.stroke();

        // Compact obsidian identity plate with anti-overlap collision shift
        const labelTxt = p.identity
          ? `${p.identity} ${Math.round(p.confidence || 0)}%`
          : (hasAuto ? `${p.auto_visitor_id} ${p.visit_count || 1}x` : 'Tamu');
        ctx.font = `600 9.5px ${p.identity || hasAuto ? uiFont : monoFont}`;
        const tw = ctx.measureText(labelTxt).width;
        const ph = 16;
        const pw = Math.ceil(tw + 11);
        const px = Math.max(2, Math.min(cw - pw - 2, bx));
        let py = (by - ph - 2 >= 24) ? (by - ph - 2) : Math.min(ch - ph - 24, by + 2);
        for (let tries = 0; tries < 3; tries++) {
          const hit = placedLabels.some(r => !(px + pw < r.x || px > r.x + r.w || py + ph < r.y || py > r.y + r.h));
          if (!hit) break;
          py = Math.min(ch - ph - 24, py + ph + 2);
        }
        placedLabels.push({ x: px, y: py, w: pw, h: ph });

        ctx.fillStyle = 'rgba(10, 12, 16, 0.88)';
        ctx.fillRect(px, py, pw, ph);
        ctx.fillStyle = accent;
        ctx.fillRect(px, py, 2.5, ph);
        ctx.fillStyle = '#F3F5F8';
        ctx.textAlign = 'left';
        ctx.textBaseline = 'middle';
        ctx.fillText(labelTxt, px + 6, py + ph / 2 + 0.5);
        ctx.restore();
      }
      _wallSmoothBoxes[cid] = nextSmooth;
    }

    function renderMultiCamWallOverlays(camerasMap) {
      if (!isMultiCamWallActive || !Array.isArray(localCameras)) return;
      let totalPeople = 0;
      const wallSummaryChips = [];
      let sumScanMs = 0;
      let onlineScanCnt = 0;
      const wallCams = getActiveWallCameras();
      if (camerasMap) {
        for (const cam of wallCams) {
          const st = camerasMap[String(cam.id)];
          if (st && st.status === 'online') {
            sumScanMs += Math.max(250, Number(st.scan_ms || 0));
            onlineScanCnt++;
          }
        }
      }
      const cycleSec = onlineScanCnt > 0 ? Math.max(5.5, Math.min(22.0, sumScanMs / 1000.0)) : 8.0;
      window._patrolCycleSec = cycleSec;

      for (const cam of wallCams) {
        const cid = String(cam.id);
        const st = camerasMap ? camerasMap[cid] : null;
        drawWallTileOverlay(cid, st, cycleSec);
        if (st && st.status === 'online') {
          totalPeople += Number(st.persons_count || 0);
          const chNum = localCameras.findIndex(c => String(c.id) === cid) + 1;
          for (const r of (st.recognized || [])) {
            wallSummaryChips.push({ chNum, camId: cid, ...r });
          }
        }
      }
      const badge = document.getElementById('ai-active-count-badge');
      const chipsCont = document.getElementById('ai-active-chips-container');
      const scopeTag = (activeWallRoomFilter && activeWallRoomFilter !== 'all') ? `${activeWallRoomFilter} · ${wallCams.length} CH` : `${wallCams.length} CH`;
      if (badge) badge.textContent = `${totalPeople} Orang (${scopeTag})`;
      if (chipsCont) {
        if (wallSummaryChips.length === 0) {
          chipsCont.innerHTML = `<span style="color: var(--text-muted); font-size: 0.74rem;">Patrol AI memantau ${wallCams.length} kamera (${escapeHtml(scopeTag)}) — klik kamera mana saja untuk masuk mode fokus penuh.</span>`;
        } else {
          chipsCont.innerHTML = wallSummaryChips.slice(0, 10).map(item => {
            const cat = (item.category || '').toLowerCase();
            const dot = cat === 'vip' ? '#E09600' : (cat === 'employee' ? '#2F7CF6' : (cat === 'blacklist' ? '#E53935' : (item.visit_count >= 2 ? '#14B8A6' : '#38BDF8')));
            const txt = item.is_auto_visitor ? `${item.name} (${item.visit_count}x)` : item.name;
            return `
              <button type="button" class="ai-btn-pill" onclick="focusCameraFromWall('${item.camId}')" style="min-block-size: 25px; padding: 0.12rem 0.5rem; font-size: 0.71rem;">
                <span style="width:6px;height:6px;border-radius:50%;background:${dot};"></span>
                <span class="font-mono" style="color:var(--text-muted);font-size:0.64rem;">CH ${item.chNum}</span>
                <span style="color:var(--text-main);font-weight:600;">${escapeHtml(txt)}</span>
              </button>
            `;
          }).join('');
        }
      }
    }

    function _isHeadOnlyEntityBox(e, canvasH) {
      if (!e) return false;
      const asp = (e.h || 1) / Math.max(1, e.w || 1);
      return asp <= 1.35 && (e.h || 0) <= Math.max(1, canvasH) * 0.20;
    }

    // Fuse server Patrol results (sharp FHD YOLO head-ROI + upscale + Triple-Model) onto Single-Cam live boxes,
    // so distant/seated people behind monitors (missed by browser head crops) still show their verified name.
    function applyPatrolIdentitiesToSingleCam(camState) {
      if (!camState || camState.status !== 'online' || !Array.isArray(camState.faces)) return;
      if (Number(camState.age_sec || 0) > 6.0) return;
      if (!Array.isArray(activeHumanEntities) || activeHumanEntities.length === 0) return;
      const canvas = document.getElementById('ai-canvas-overlay');
      if (!canvas || !canvas.width || !canvas.height) return;
      const now = Date.now();

      for (const f of camState.faces) {
        if (!f || !f.box_norm || !f.identity || f.identity === 'STRANGER') continue;
        const confPct = Math.round(Number(f.confidence || 0));
        if (confPct < 86) continue;

        const fx = f.box_norm.x * canvas.width;
        const fy = f.box_norm.y * canvas.height;
        const fw = Math.max(14, f.box_norm.w * canvas.width);
        const fh = Math.max(16, f.box_norm.h * canvas.height);
        const faceCx = fx + fw * 0.5;
        const faceCy = fy + fh * 0.5;

        const fNameLow = String(f.identity).toLowerCase();
        let ownerEnt = activeHumanEntities.find(e => e.isDirectFaceBox && (e.name || '').toLowerCase() === fNameLow) || null;
        let bestD = ownerEnt ? -1 : Infinity;
        for (const e of activeHumanEntities) {
          if (ownerEnt && bestD < 0) break;
          if (e.customTagged) continue;
          const lx = e.targetX !== undefined ? e.targetX : e.x;
          const ly = e.targetY !== undefined ? e.targetY : e.y;
          const lw = e.targetW !== undefined ? e.targetW : e.w;
          const lh = e.targetH !== undefined ? e.targetH : e.h;
          const yFrac = _isHeadOnlyEntityBox({ w: lw, h: lh }, canvas.height) ? 1.0 : 0.62;
          const inX = faceCx >= lx - fw * 0.6 && faceCx <= lx + lw + fw * 0.6;
          const inY = faceCy >= ly - fh * 0.6 && faceCy <= ly + lh * yFrac;
          if (!inX || !inY) continue;
          if (Math.hypot(e.vx || 0, e.vy || 0) > 6) continue; // stale server frame vs fast walker
          const d = Math.hypot(faceCx - (lx + lw * 0.5), faceCy - (ly + Math.min(lh * 0.25, fh)));
          if (d < bestD) {
            bestD = d;
            ownerEnt = e;
          }
        }
        // No body box (only the head is visible above a monitor -> COCO-SSD / YOLO can't see a person):
        // create a direct face reticle for rock-solid server matches so the name appears right on the face.
        if (!ownerEnt) {
          if (confPct < 90) continue;
          const nameTaken = activeHumanEntities.some(e => (e.name || '').toLowerCase() === fNameLow && !e._reidRecovered);
          if (nameTaken) continue;
          const estX = Math.max(2, Math.round(fx - fw * 0.55));
          const estY = Math.max(2, Math.round(fy - fh * 0.45));
          const estW = Math.min(canvas.width - estX - 2, Math.round(fw * 2.1));
          const estH = Math.min(canvas.height - estY - 2, Math.round(fh * 2.0));
          ownerEnt = {
            id: 'pface_' + (++_humanEntityIdCounter),
            x: estX, y: estY, w: estW, h: estH,
            targetX: estX, targetY: estY, targetW: estW, targetH: estH,
            confidence: confPct + '%',
            faceConfidence: null,
            rawScore: 0.92,
            label: 'ORANG (Pengunjung)',
            name: '',
            category: 'guest',
            role_title: 'Pengunjung',
            isVIP: false,
            isEmployee: false,
            customTagged: false,
            isIdentified: false,
            isDirectFaceBox: true,
            _reidRecovered: false,
            _seenHits: 3,
            vx: 0,
            vy: 0,
            updatedAt: now,
            createdAt: now,
            missedFrames: 0
          };
          activeHumanEntities.push(ownerEnt);
        } else if (ownerEnt.isDirectFaceBox) {
          const estX = Math.max(2, Math.round(fx - fw * 0.55));
          const estY = Math.max(2, Math.round(fy - fh * 0.45));
          ownerEnt.x = ownerEnt.targetX = estX;
          ownerEnt.y = ownerEnt.targetY = estY;
          ownerEnt.w = ownerEnt.targetW = Math.min(canvas.width - estX - 2, Math.round(fw * 2.1));
          ownerEnt.h = ownerEnt.targetH = Math.min(canvas.height - estY - 2, Math.round(fh * 2.0));
        }
        ownerEnt.updatedAt = now;
        ownerEnt.missedFrames = 0;
        ownerEnt._yoloMisses = 0;

        updateEntityFaceRelBox(ownerEnt, fx, fy, fw, fh, now, {
          x: ownerEnt.targetX !== undefined ? ownerEnt.targetX : ownerEnt.x,
          y: ownerEnt.targetY !== undefined ? ownerEnt.targetY : ownerEnt.y,
          w: ownerEnt.targetW !== undefined ? ownerEnt.targetW : ownerEnt.w,
          h: ownerEnt.targetH !== undefined ? ownerEnt.targetH : ownerEnt.h
        });

        const matchedFace = (cachedAIFaces || []).find(x => (x.name || '').toLowerCase() === String(f.identity).toLowerCase()) || {
          id: '', name: f.identity, category: f.category || 'employee', role_title: 'Staff'
        };
        const nameLow = matchedFace.name.toLowerCase();
        if (ownerEnt.isIdentified && (ownerEnt.name || '').toLowerCase() === nameLow) {
          ownerEnt._patrolConfirmedAt = now;
          ownerEnt._strangerStrikes = 0;
          continue;
        }
        // Never steal a name verified by the browser's own face scan on another box
        const otherClaimer = activeHumanEntities.find(e => e !== ownerEnt && (e.name || '').toLowerCase() === nameLow);
        if (otherClaimer && !otherClaimer._reidRecovered && !otherClaimer._patrolConfirmedAt) continue;
        if (otherClaimer && !otherClaimer.customTagged) {
          otherClaimer.name = '';
          otherClaimer.category = 'guest';
          otherClaimer.role_title = 'Pengunjung';
          otherClaimer.isVIP = false;
          otherClaimer.isEmployee = false;
          otherClaimer.isIdentified = false;
          otherClaimer._reidRecovered = false;
          otherClaimer._patrolConfirmedAt = 0;
          otherClaimer.faceConfidence = null;
          otherClaimer.label = 'ORANG (Pengunjung)';
        }
        // Do not override a different browser-verified name unless server is rock-solid (>= 94%)
        if (ownerEnt.isIdentified && ownerEnt.name && !ownerEnt._reidRecovered && confPct < 94) continue;

        const cat = matchedFace.category || f.category || 'employee';
        ownerEnt.name = matchedFace.name;
        ownerEnt.category = cat;
        ownerEnt.role_title = matchedFace.role_title || matchedFace.role || 'Staff';
        ownerEnt.isVIP = (cat === 'vip');
        ownerEnt.isEmployee = (cat === 'employee');
        ownerEnt.isIdentified = true;
        ownerEnt._reidRecovered = false;
        ownerEnt._patrolConfirmedAt = now;
        ownerEnt._strangerStrikes = 0;
        ownerEnt._matchCandidate = matchedFace.name;
        ownerEnt._matchVotes = 2;
        ownerEnt.autoVisitorId = '';
        ownerEnt.autoVisitCount = 0;
        ownerEnt.autoTodayVisits = 0;
        ownerEnt.faceConfidence = confPct + '%';
        ownerEnt.confidence = confPct + '%';
        ownerEnt.label = `[${ownerEnt.isVIP ? 'VIP' : (ownerEnt.isEmployee ? 'KARYAWAN' : 'PENGUNJUNG')}] ${matchedFace.name}`;
        // Server Patrol already logged this visit -> prevent duplicate browser log/visit count for 12s
        lastLoggedPersonTime[matchedFace.name] = now;
        if (typeof enforceUniqueActiveIdentities === 'function') enforceUniqueActiveIdentities();
      }
      if (typeof updateActivePersonsBar === 'function') updateActivePersonsBar();
    }

    async function pollServerPatrolOnce() {
      const aiPane = document.getElementById('view-ai-pane');
      if (!aiPane || aiPane.style.display === 'none') return;

      try {
        const skipCam = (!isMultiCamWallActive && currentAICamera && currentAICamera.id && currentAICamera.id !== 'webcam')
          ? String(currentAICamera.id)
          : '';
        const params = new URLSearchParams({
          endpoint: '/api/v1/patrol/status',
          wall: isMultiCamWallActive ? '1' : '0',
          since_event_id: String(_patrolLastEventId || 0)
        });
        if (skipCam) params.set('focus_camera_id', skipCam);

        const res = await fetch('../api/deepface_proxy.php?' + params.toString(), { cache: 'no-store' });
        if (!res.ok) return;
        const data = await res.json();
        if (!data || !data.success) return;

        updatePatrolBadgeUI(data);
        _patrolLatestCameras = data.cameras || {};

        if (isMultiCamWallActive) {
          renderMultiCamWallOverlays(_patrolLatestCameras);
        } else if (skipCam) {
          applyPatrolIdentitiesToSingleCam(_patrolLatestCameras[skipCam]);
        }

        // Stream multi-camera detections from ALL other cameras into Live Log Feed!
        if (typeof data.latest_event_id === 'number' && _patrolLastEventId === 0) {
          // Initialize watermark on first poll so historical events don't replay with beep spam
          _patrolLastEventId = data.latest_event_id;
        } else if (Array.isArray(data.events) && data.events.length > 0) {
          const ordered = [...data.events].reverse();
          for (const ev of ordered) {
            if (ev.event_id > _patrolLastEventId) _patrolLastEventId = ev.event_id;
            const chIdx = (localCameras || []).findIndex(c => String(c.id) === String(ev.camera_id));
            const chTag = chIdx >= 0 ? `CH ${chIdx + 1}` : (ev.camera_title || 'CCTV');
            const labelTxt = ev.is_auto_visitor
              ? `[${chTag}] ${ev.label} (${ev.visit_count || 1}x)`
              : `[${chTag}] ${ev.label}`;
            const snapUrl = ev.snapshot ? (ev.snapshot.startsWith('assets/') ? ('../' + ev.snapshot) : ev.snapshot) : '';
            const evIsoTs = (typeof ev.timestamp === 'number' && ev.timestamp > 1000000000)
              ? getLocalIsoNow(new Date(ev.timestamp * 1000))
              : getLocalIsoNow();
            appendRealtimeAILog(labelTxt, ev.category || 'guest', ev.confidence || 95.0, snapUrl, evIsoTs);
            if ((ev.category || '').toLowerCase() === 'blacklist') {
              showToast(`ALERT WASPADA: ${ev.label} terdeteksi di ${chTag} (${ev.camera_title})!`, 'error');
            }
          }
        }
      } catch (e) {}
    }

    function startPatrolPolling(immediate = false) {
      stopPatrolPolling();
      const tick = async () => {
        await pollServerPatrolOnce();
        const aiPane = document.getElementById('view-ai-pane');
        if (aiPane && aiPane.style.display !== 'none') {
          const delay = isMultiCamWallActive ? 650 : 2800;
          _patrolPollTimer = setTimeout(tick, delay);
        }
      };
      if (immediate) {
        tick();
      } else {
        _patrolPollTimer = setTimeout(tick, 600);
      }
    }

    function stopPatrolPolling() {
      if (_patrolPollTimer) {
        clearTimeout(_patrolPollTimer);
        _patrolPollTimer = null;
      }
    }

    window.toggleMultiCamWall = toggleMultiCamWall;
    window.setMultiCamWallCols = setMultiCamWallCols;
    window.focusCameraFromWall = focusCameraFromWall;
    window.toggleServerPatrol = toggleServerPatrol;
    window.addEventListener('resize', () => {
      if (isMultiCamWallActive) renderMultiCamWallOverlays(_patrolLatestCameras);
    });

    function syncAutoVisitorControlsUI() {
      const liveBtn = document.getElementById('btn-toggle-autovisitor');
      const liveLbl = document.getElementById('autovisitor-btn-label');
      if (liveBtn) {
        liveBtn.classList.toggle('active', Boolean(autoVisitorEnabled));
        liveBtn.setAttribute('aria-pressed', autoVisitorEnabled ? 'true' : 'false');
      }
      if (liveLbl) liveLbl.textContent = autoVisitorEnabled ? 'Auto-ID Tamu: ON' : 'Auto-ID Tamu: OFF';

      const anaBtn = document.getElementById('analytics-autovisitor-toggle');
      const anaLbl = document.getElementById('analytics-autovisitor-label');
      if (anaBtn) anaBtn.classList.toggle('active', Boolean(autoVisitorEnabled));
      if (anaLbl) anaLbl.textContent = autoVisitorEnabled ? 'Auto-ID: AKTIF' : 'Auto-ID: NONAKTIF';

      const cdSel = document.getElementById('analytics-autovisitor-cooldown');
      if (cdSel) {
        const targetVal = String(autoVisitorCooldownSec || 5);
        if ([...cdSel.options].some(o => o.value === targetVal)) {
          cdSel.value = targetVal;
        }
      }
    }

    async function persistAutoVisitorSettings() {
      try {
        const fd = new FormData();
        fd.append('action', 'update_ai_settings');
        fd.append('auto_visitor_enabled', autoVisitorEnabled ? '1' : '0');
        fd.append('auto_visitor_cooldown_sec', String(autoVisitorCooldownSec || 5));
        await fetch('api.php', { method: 'POST', body: fd });
      } catch (e) {
        console.warn('persistAutoVisitorSettings error:', e);
      }
    }

    async function toggleAutoVisitorMode(forceState) {
      autoVisitorEnabled = (typeof forceState === 'boolean') ? forceState : !autoVisitorEnabled;
      syncAutoVisitorControlsUI();
      await persistAutoVisitorSettings();
      if (!autoVisitorEnabled) {
        for (const e of activeHumanEntities) {
          if (!e.isIdentified && e.autoVisitorId) {
            e.autoVisitorId = '';
            e.autoVisitCount = 0;
            e.label = 'ORANG (Pengunjung)';
          }
        }
      }
      showToast(
        autoVisitorEnabled ? 'Auto-ID Pengunjung (VIS-...) diaktifkan' : 'Auto-ID Pengunjung dinonaktifkan',
        autoVisitorEnabled ? 'success' : 'info'
      );
    }

    async function updateAutoVisitorCooldown(val) {
      const sec = Math.max(1, parseInt(val, 10) || 5);
      autoVisitorCooldownSec = sec;
      syncAutoVisitorControlsUI();
      await persistAutoVisitorSettings();
      const label = sec >= 86400 ? '1x per Hari' : (sec >= 60 ? `${Math.round(sec / 60)} Menit` : `${sec} Detik`);
      showToast(`Jeda kunjungan baru diatur ke ${label}`, 'success');
    }

    async function mergeDuplicateVisitorsNow(btn) {
      const origHtml = btn ? btn.innerHTML : '';
      if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menggabung...';
      }
      try {
        const fd = new FormData();
        fd.append('action', 'merge_duplicate_visitors');
        const res = await fetch('api.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (!data || !data.success) {
          showToast((data && data.message) ? data.message : 'Gagal menggabungkan duplikat VIS.', 'warning');
          return;
        }
        showToast(data.message || 'Pemeriksaan duplikat selesai.', data.merged_count > 0 ? 'success' : 'info');
        if (typeof loadVisitorAnalytics === 'function') loadVisitorAnalytics(false);
      } catch (err) {
        showToast('Gagal menghubungi server saat menggabungkan duplikat VIS.', 'error');
      } finally {
        if (btn) {
          btn.disabled = false;
          btn.innerHTML = origHtml;
        }
      }
    }
    window.mergeDuplicateVisitorsNow = mergeDuplicateVisitorsNow;

    async function resetAutoVisitorsPrompt() {
      if (!confirm('Reset seluruh ID Pengunjung Otomatis (VIS-001, VIS-002, ...)?\n\nData Karyawan / VIP yang sudah terdaftar TIDAK akan dihapus.')) return;
      try {
        const fd = new FormData();
        fd.append('action', 'reset_auto_visitors');
        const res = await fetch('api.php', { method: 'POST', body: fd });
        const data = await res.json();
        for (const e of activeHumanEntities) {
          if (e.autoVisitorId) {
            e.autoVisitorId = '';
            e.autoVisitCount = 0;
            e.autoTodayVisits = 0;
            if (!e.isIdentified) e.label = 'ORANG (Pengunjung)';
          }
        }
        if (typeof loadVisitorAnalytics === 'function') loadVisitorAnalytics();
        showToast((data && data.message) ? data.message : 'Seluruh ID Tamu VIS berhasil direset.', 'success');
      } catch (err) {
        showToast('Gagal mereset ID pengunjung otomatis.', 'error');
      }
    }

    async function runCCTVBiometricFaceScan(video, canvas) {
      const hasRegisteredFaces = (faceAPIFaceMatcher !== null) || (cachedAIFaces && cachedAIFaces.length > 0);
      if (_isCCTVFaceScanning || (!hasRegisteredFaces && !autoVisitorEnabled) || activeHumanEntities.length === 0) return;
      const now = Date.now();
      if (now - _lastCCTVFaceScanTime < 110) return; // Ultra-fast 110ms batch polling cycle
      _lastCCTVFaceScanTime = now;
      _isCCTVFaceScanning = true;

      try {
        const vw = video.videoWidth;
        const vh = video.videoHeight;
        if (vw === 0 || vh === 0) return;

        const scaleX = vw / canvas.width;
        const scaleY = vh / canvas.height;

        const isYamahaDDS = Boolean(currentAICamera && (
          String(currentAICamera.title || '').toLowerCase().includes('yamaha') ||
          String(currentAICamera.city || '').toLowerCase() === 'siantar' ||
          String(currentAICamera.id) === '5001'
        ));

        const activeVisitorIds = activeHumanEntities
          .filter(e => !e.isIdentified && !e.customTagged && e.autoVisitorId && (now - (e._visLastConfirmedAt || e.createdAt || 0)) <= 12000)
          .map(e => e.autoVisitorId);

        // Build crisp compact head crops synchronously and send ALL in 1 single batch HTTP request (zero 6x proxy lag!)
        const scanTargets = [];
        for (const ent of activeHumanEntities) {
          if (ent.customTagged) continue;

          const entNormX = (ent.x + ent.w * 0.5) / Math.max(1, canvas.width);
          const entNormY = (ent.y + ent.h * 0.5) / Math.max(1, canvas.height);
          const isInDisplayZone = isYamahaDDS && (
            (entNormX > 0.54 && entNormX < 0.90 && entNormY >= 0.12 && entNormY < 0.40) ||
            (entNormX > 0.76 && entNormY < 0.34) ||
            (entNormX > 0.30 && entNormX < 0.54 && entNormY > 0.36 && entNormY < 0.68) ||
            (entNormX < 0.28 && entNormY > 0.10 && entNormY < 0.60) ||
            (entNormX > 0.05 && entNormX < 0.32 && entNormY > 0.52 && entNormY < 0.88) ||
            (entNormX > 0.18 && entNormX < 0.48 && entNormY > 0.72) ||
            (entNormX > 0.82 && entNormY > 0.42)
          );
          if (isInDisplayZone && (!ent.vx || Math.hypot(ent.vx, ent.vy) < 0.5)) continue;

          const moveSpeed = Math.hypot(ent.vx || 0, ent.vy || 0);
          const faceBoxStale = isFaceBoxOnlyMode && (!ent._faceRelBox || (now - (ent._faceBoxAt || 0)) > 1100);
          // Instant 140ms polling for unidentified humans; faster lock while moving/stale face box so reticle hugs walkers!
          const retryInterval = (ent.isIdentified && !ent._reidRecovered)
            ? ((moveSpeed > 2.2 || faceBoxStale) ? 950 : 3200)
            : (ent._reidRecovered ? 420 : (ent.autoVisitorId ? ((moveSpeed > 2.2 || faceBoxStale) ? 450 : 1200) : 140));
          if (ent._lastArcFaceTry && (now - ent._lastArcFaceTry) < retryInterval) continue;

          // Zero-lag head crop using live detector target coordinates (never lags behind fast walkers!)
          const liveX = ent.targetX !== undefined ? ent.targetX : ent.x;
          const liveY = ent.targetY !== undefined ? ent.targetY : ent.y;
          const liveW = ent.targetW !== undefined ? ent.targetW : ent.w;
          const liveH = ent.targetH !== undefined ? ent.targetH : ent.h;
          const boxAspect = liveH / Math.max(1, liveW);
          const isHeadOnly = _isHeadOnlyEntityBox({ w: liveW, h: liveH }, canvas.height);
          const headHeightFrac = boxAspect > 1.75 ? 0.30 : (isHeadOnly ? 1.08 : 0.46);
          const padX = liveW * (moveSpeed > 10 ? 0.18 : (boxAspect > 1.75 ? 0.10 : (isHeadOnly ? 0.30 : 0.14)));
          const headX = Math.max(0, Math.round((liveX - padX) * scaleX));
          const headY = Math.max(0, Math.round((liveY - liveH * 0.05) * scaleY));
          const headW = Math.max(32, Math.min(vw - headX, Math.round((liveW + padX * 2) * scaleX)));
          const headH = Math.max(32, Math.min(vh - headY, Math.round(liveH * headHeightFrac * scaleY)));

          // Aspect-ratio-preserving crisp head crop (max 360px, JPEG 0.90 for sharp landmark alignment on soft CCTV)
          const targetScale = Math.min(
            Math.max(240 / Math.min(headW, headH), 1.0),
            360 / Math.max(headW, headH)
          );
          const outW = Math.max(32, Math.round(headW * targetScale));
          const outH = Math.max(32, Math.round(headH * targetScale));

          const cropCanvas = document.createElement('canvas');
          cropCanvas.width = outW;
          cropCanvas.height = outH;
          cropCanvas.getContext('2d').drawImage(video, headX, headY, headW, headH, 0, 0, outW, outH);
          const cropB64 = cropCanvas.toDataURL('image/jpeg', 0.90);

          const cropCanvasRect = {
            x: headX / Math.max(0.0001, scaleX),
            y: headY / Math.max(0.0001, scaleY),
            w: headW / Math.max(0.0001, scaleX),
            h: headH / Math.max(0.0001, scaleY)
          };
          const snapBodyRect = { x: liveX, y: liveY, w: liveW, h: liveH };
          scanTargets.push({ ent, cropB64, cropCanvasRect, snapBodyRect });
        }

        if (scanTargets.length === 0) {
          // Heartbeat for seated/visible VIS-xxx boxes when all tracks are in cooldown interval
          if (autoVisitorEnabled && activeVisitorIds.length > 0 && (now - _lastAutoVisitorHeartbeat) >= 1500) {
            _lastAutoVisitorHeartbeat = now;
            fetch('../api/deepface_proxy.php?endpoint=/api/v1/visitors/auto/heartbeat', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ visitor_ids: activeVisitorIds })
            }).catch(() => {});
          }
          return;
        }

        // Prioritize unidentified humans first + oldest-scanned first
        scanTargets.sort((a, b) => {
          const idDiff = Number(Boolean(a.ent.isIdentified)) - Number(Boolean(b.ent.isIdentified));
          if (idDiff !== 0) return idDiff;
          return (a.ent._lastArcFaceTry || 0) - (b.ent._lastArcFaceTry || 0);
        });
        const batch = scanTargets.slice(0, 10);
        batch.forEach(({ ent }) => { ent._lastArcFaceTry = now; });

        // Single-HTTP Batch Biometric Request (1 Apache/PHP roundtrip instead of 6!)
        const batchRes = await fetch('../api/deepface_proxy.php?endpoint=/api/v1/faces/recognize-batch', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            items: batch.map((b, idx) => ({
              id: String(idx),
              img: b.cropB64,
              current_visitor_id: (!b.ent.isIdentified && b.ent.autoVisitorId) ? b.ent.autoVisitorId : null
            })),
            auto_visitor: Boolean(autoVisitorEnabled),
            auto_visitor_cooldown_sec: Number(autoVisitorCooldownSec || 5),
            auto_visitor_daily: Number(autoVisitorCooldownSec || 5) >= 86400,
            active_visitor_ids: activeVisitorIds
          })
        });
        if (!batchRes.ok) return;
        const batchJson = await batchRes.json();
        const resList = Array.isArray(batchJson && batchJson.results) ? batchJson.results : [];

        for (let bIdx = 0; bIdx < batch.length; bIdx++) {
          const { ent, cropB64, cropCanvasRect, snapBodyRect } = batch[bIdx];
          const afData = resList.find(r => String(r.id) === String(bIdx)) || resList[bIdx];
          if (!afData) continue;

          if (afData.face_detected && afData.face_box_norm && cropCanvasRect) {
            const fb = afData.face_box_norm;
            updateEntityFaceRelBox(
              ent,
              cropCanvasRect.x + fb.x * cropCanvasRect.w,
              cropCanvasRect.y + fb.y * cropCanvasRect.h,
              fb.w * cropCanvasRect.w,
              fb.h * cropCanvasRect.h,
              Date.now(),
              snapBodyRect
            );
          }

          try {
            let matchedFace = null;
            let matchedConfPct = 0;
            let isStrongInstantLock = false;
            const faceWasVisible = Boolean(afData.face_detected);
            const faceWasFrontal = Boolean(afData.is_frontal);
            const sim = Number(afData.similarity || 0);
            const sfSim = Number(afData.sf_similarity || 0);
            const fnSim = Number(afData.fn_similarity || sim);
            const arcSim = Number(afData.arc_similarity || sim);
            const margin = Number(afData.margin !== undefined ? afData.margin : 0);

            if (afData.success && afData.face_detected && afData.identity && afData.identity !== 'STRANGER' && sim >= 0.25) {
              matchedFace = cachedAIFaces.find(f => f.name.toLowerCase() === String(afData.identity).toLowerCase()) || {
                id: '',
                name: afData.identity,
                category: afData.category || 'employee',
                role_title: 'Staff'
              };
              matchedConfPct = Math.min(99, Math.max(75, Math.round(afData.confidence || (sim * 100))));
              // Instant 1-frame lock for SFace Express Fast-Path (~21ms, >=0.50 & m>=0.18),
              // OR strong Triple-Model consensus (sf>=0.42 & arc>=0.36 & fn>=0.58 & m>=0.08);
              // softer borderline hits (e.g. distant/looking-down) require 2 agreeing frames (~280ms)!
              isStrongInstantLock = Boolean(afData.fast_match)
                || (sfSim >= 0.50 && margin >= 0.18)
                || (sfSim >= 0.42 && arcSim >= 0.36 && fnSim >= 0.58 && margin >= 0.08)
                || (matchedConfPct >= 91 && sfSim >= 0.50 && arcSim >= 0.44 && margin >= 0.12);
            }

            if (matchedFace) {
              ent._strangerStrikes = 0;

              // ATURAN INTEGRITAS: Jangan pernah beri nama jika nama ini sudah aktif dipakai orang lain di layar!
              // Jika pemegang nama lama hanyalah tebakan Re-ID baju (bukan wajah), ambil alih ke wajah terverifikasi ini.
              const existingClaimer = activeHumanEntities.find(e => e !== ent && (e.name || '').toLowerCase() === matchedFace.name.toLowerCase());
              if (existingClaimer && !existingClaimer._reidRecovered) continue;

              // Re-confirmation voting: require 2 agreeing frames unless Express Fast-Path or >=91% rock-solid
              ent._matchCandidate = ent._matchCandidate || '';
              if (ent._matchCandidate === matchedFace.name) {
                ent._matchVotes = (ent._matchVotes || 0) + 1;
              } else {
                ent._matchCandidate = matchedFace.name;
                ent._matchVotes = 1;
              }

              // If switching from an already-identified person (or already-locked VIS-xxx) to a different staff name,
              // require stronger confirmation (2 frames normally, 3 frames when overriding an active VIS-xxx with a soft hit).
              const isSwitchingIdentity = ent.isIdentified && ent.name && (ent.name.toLowerCase() !== matchedFace.name.toLowerCase());
              const isOverridingVis = Boolean(!ent.isIdentified && ent.autoVisitorId && !isStrongInstantLock);
              const reqVotes = isOverridingVis ? 3 : 2;
              if ((isSwitchingIdentity || isOverridingVis || !isStrongInstantLock) && ent._matchVotes < reqVotes) continue;

              if (existingClaimer && existingClaimer._reidRecovered && !existingClaimer.customTagged) {
                existingClaimer.name = '';
                existingClaimer.category = 'guest';
                existingClaimer.role_title = 'Pengunjung';
                existingClaimer.isVIP = false;
                existingClaimer.isEmployee = false;
                existingClaimer.isIdentified = false;
                existingClaimer._reidRecovered = false;
                existingClaimer.faceConfidence = null;
                existingClaimer.label = 'ORANG (Pengunjung)';
              }

              const cat = matchedFace.category || 'employee';
              ent.name = matchedFace.name;
              ent.category = cat;
              ent.role_title = matchedFace.role_title || matchedFace.role || 'Staff';
              ent.isVIP = (cat === 'vip');
              ent.isEmployee = (cat === 'employee');
              ent.isIdentified = true;
              ent._reidRecovered = false;
              ent.autoVisitorId = '';
              ent.autoVisitCount = 0;
              ent.autoTodayVisits = 0;
              ent.faceConfidence = matchedConfPct + '%';
              ent.confidence = matchedConfPct + '%';
              ent.label = `[${ent.isVIP ? 'VIP' : (ent.isEmployee ? 'KARYAWAN' : 'PENGUNJUNG')}] ${matchedFace.name}`;
              // Only cache clothing Re-ID on ultra-high-confidence verified staff (>=90%) so look-alike flukes never poison uniforms!
              if (matchedConfPct >= 90) {
                recordIdentifiedReIdMemory(ent, currentAICamera ? currentAICamera.id : 'default', now);
              }
              enforceUniqueActiveIdentities();

              const lastLog = lastLoggedPersonTime[matchedFace.name] || 0;
              if (now - lastLog > 12000) {
                lastLoggedPersonTime[matchedFace.name] = now;
                appendRealtimeAILog(ent.label, cat, matchedConfPct, cropB64);
                sendVisitorLog({
                  label: matchedFace.name,
                  category: cat,
                  camera_id: currentAICamera ? currentAICamera.id : 5001,
                  camera_title: currentAICamera ? currentAICamera.title : 'Kamera CCTV',
                  direction: 'melintas',
                  confidence: matchedConfPct,
                  person_id: matchedFace.id || '',
                  snapshot: cropB64,
                  descriptor: null
                });
              }
            } else if (faceWasVisible && faceWasFrontal) {
              // Distinguish genuinely unrelated stranger from brief blink of registered staff:
              // - Dual-model check: ArcFace strongly disagreeing (< 0.22) clears look-alikes whose SFace alone was ~0.32-0.36!
              // - Soft borderline staff locks (< 90%) clear faster (3 strikes) than rock-solid >= 90% locks (6 strikes).
              const isClearUnrelatedFace = (sfSim < 0.34 && (arcSim === 0 || arcSim < 0.28)) || (arcSim > 0 && arcSim < 0.22 && sfSim < 0.44);
              if (isClearUnrelatedFace) {
                ent._matchCandidate = '';
                ent._matchVotes = 0;
              }
              const patrolProtected = Boolean(ent._patrolConfirmedAt && (now - ent._patrolConfirmedAt) < 15000);
              if (ent.isIdentified && !ent.customTagged && !patrolProtected) {
                if (ent._reidRecovered || isClearUnrelatedFace) {
                  ent._strangerStrikes = (ent._strangerStrikes || 0) + 1;
                  const lockedConf = parseFloat(ent.faceConfidence || 0);
                  const maxStrikes = ent._reidRecovered ? 1 : (lockedConf >= 90 ? 6 : 3);
                  if (ent._strangerStrikes >= maxStrikes) {
                    ent.name = '';
                    ent.category = 'guest';
                    ent.role_title = 'Pengunjung';
                    ent.isVIP = false;
                    ent.isEmployee = false;
                    ent.isIdentified = false;
                    ent._reidRecovered = false;
                    ent.faceConfidence = null;
                    ent.label = 'ORANG (Pengunjung)';
                    ent._strangerStrikes = 0;
                  }
                }
              }
            }

            // Anonymous Repeat-Visitor Auto-ID assignment (VIS-001, VIS-002...) for non-registered people
            if (!matchedFace && !ent.isIdentified && !ent.customTagged && autoVisitorEnabled && afData.auto_visitor && afData.auto_visitor.visitor_code) {
              const av = afData.auto_visitor;
              const visCode = String(av.visitor_code).toUpperCase();
              const otherHoldingVis = activeHumanEntities.find(e => e !== ent && !e.isIdentified && String(e.autoVisitorId || '').toUpperCase() === visCode);
              if (!otherHoldingVis) {
                ent.autoVisitorId = visCode;
                ent.autoVisitCount = Math.max(1, Number(av.visit_count || 1));
                ent.autoTodayVisits = Math.max(1, Number(av.today_visits || 1));
                ent.autoSnapshotPath = av.snapshot_path || '';
                ent._visMismatchStrikes = 0;
                ent._visLastConfirmedAt = now;
                ent.label = `[TAMU] ${visCode} (${ent.autoVisitCount}x)`;
                enforceUniqueActiveIdentities();

                if (av.is_new_visitor || av.is_new_visit) {
                  const statusTxt = av.is_new_visitor
                    ? `Tamu Baru • ID dibuat otomatis (1x)`
                    : `Datang Kembali • Kunjungan ke-${ent.autoVisitCount}`;
                  const avSim = Number(av.match_similarity || 0);
                  const visConf = av.is_new_visitor ? 85 : Math.min(98, Math.max(68, Math.round(50 + avSim * 55)));
                  const liveSnap = av.snapshot_path || cropB64 || '';
                  appendRealtimeAILog(`[AUTO-ID] ${visCode} — ${statusTxt}`, 'stranger', visConf, liveSnap);
                  sendVisitorLog({
                    label: visCode,
                    category: 'stranger',
                    auto_visitor_id: visCode,
                    person_id: visCode,
                    authoritative_visits: ent.autoVisitCount,
                    authoritative_today_visits: ent.autoTodayVisits,
                    camera_id: currentAICamera ? currentAICamera.id : 5001,
                    camera_title: currentAICamera ? currentAICamera.title : 'Kamera CCTV',
                    direction: 'melintas',
                    confidence: visConf,
                    snapshot: liveSnap,
                    descriptor: null,
                    bypassDebounce: true
                  });
                }
              }
            } else if (!matchedFace && !ent.isIdentified && !ent.customTagged && ent.autoVisitorId && faceWasVisible && faceWasFrontal) {
              // Drop stale/hijacked VIS-xxx label quickly (2 frontal scans) when the visible face no longer matches it
              ent._visMismatchStrikes = (ent._visMismatchStrikes || 0) + 1;
              if (ent._visMismatchStrikes >= 2) {
                ent.autoVisitorId = '';
                ent.autoVisitCount = 0;
                ent.autoTodayVisits = 0;
                ent.autoSnapshotPath = '';
                ent._visMismatchStrikes = 0;
                ent.label = 'ORANG (Pengunjung)';
              }
            }
          } catch (eDet) {}
        }
      } catch (e) {
      } finally {
        _isCCTVFaceScanning = false;
      }
    }

    // =========================================================================
    // DIRECT FULL-FRAME YUNET + DUAL-MODEL FACE SCANNER
    // Catches close-up / edge-cropped / seated faces (e.g. CH 2 foreground) even when COCO-SSD misses their body!
    // =========================================================================
    let _lastFullFrameFaceScanTime = 0;
    let _isFullFrameFaceScanning = false;
    let _fullFrameScanCanvas = null;
    let _latestYoloPropBoxes = { camId: '', time: 0, props: [], persons: [] };
    let _yoloRejectedSpots = [];

    async function runCCTVFullFrameFaceScan(video, canvas) {
      if (_isFullFrameFaceScanning) return;
      const now = Date.now();
      if (now - _lastFullFrameFaceScanTime < 950) return;
      const vw = video.videoWidth;
      const vh = video.videoHeight;
      if (vw === 0 || vh === 0) return;

      _lastFullFrameFaceScanTime = now;
      _isFullFrameFaceScanning = true;

      try {
        const maxDim = 1600;
        const scale = Math.min(1, maxDim / Math.max(vw, vh));
        const sw = Math.max(64, Math.round(vw * scale));
        const sh = Math.max(64, Math.round(vh * scale));
        if (!_fullFrameScanCanvas) _fullFrameScanCanvas = document.createElement('canvas');
        if (_fullFrameScanCanvas.width !== sw || _fullFrameScanCanvas.height !== sh) {
          _fullFrameScanCanvas.width = sw;
          _fullFrameScanCanvas.height = sh;
        }
        const fCtx = _fullFrameScanCanvas.getContext('2d');
        fCtx.drawImage(video, 0, 0, sw, sh);
        const frameB64 = _fullFrameScanCanvas.toDataURL('image/jpeg', 0.90);
        const ffSnapBodies = new Map();
        for (const e of activeHumanEntities) {
          ffSnapBodies.set(e.id, {
            x: e.targetX !== undefined ? e.targetX : e.x,
            y: e.targetY !== undefined ? e.targetY : e.y,
            w: e.targetW !== undefined ? e.targetW : e.w,
            h: e.targetH !== undefined ? e.targetH : e.h
          });
        }

        const res = await fetch('../api/deepface_proxy.php?endpoint=/api/v1/faces/recognize-frame', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ img: frameB64, threshold: 0.54, analyze: false })
        });
        if (!res.ok) return;
        const data = await res.json();
        if (!data || !data.success) return;

        // Cache server YOLOv8n inanimate props (bottle/gallon, potted plant, vase, TV) + confirmed persons
        // so browser COCO-SSD hallucinations on static props are suppressed without ever dropping real people!
        const activeCamIdProp = currentAICamera ? String(currentAICamera.id) : 'default';
        const freshYoloProps = Array.isArray(data.props) ? data.props : [];
        const freshYoloPersons = Array.isArray(data.persons) ? data.persons : [];
        _latestYoloPropBoxes = {
          camId: activeCamIdProp,
          time: now,
          props: freshYoloProps,
          persons: freshYoloPersons
        };
        _yoloRejectedSpots = _yoloRejectedSpots.filter(s => {
          if ((now - s.time) >= 35000) return false;
          // If server YOLOv8n sees a real person here now, unblock this spot immediately
          if (s.camId === activeCamIdProp) {
            for (const yp of freshYoloPersons) {
              if (!yp || !yp.box_norm) continue;
              const ynx = yp.box_norm.x + yp.box_norm.w * 0.5;
              const yny = yp.box_norm.y + yp.box_norm.h * 0.5;
              if (Math.hypot(ynx - s.nx, yny - s.ny) < 0.11) return false;
            }
          }
          return true;
        });

        // 0. Hybrid YOLOv8n Person Fusion: catch seated / hijab / occluded staff missed by browser COCO-SSD,
        // AND track _yoloMisses so empty chairs (e.g. person hiding behind desk/chair) are pruned cleanly!
        if (Array.isArray(data.persons)) {
          const vidScaleX = vw / Math.max(1, canvas.width);
          const vidScaleY = vh / Math.max(1, canvas.height);
          const activeCamIdYolo = currentAICamera ? currentAICamera.id : 'default';
          const yoloMatchedIds = new Set();

          for (const yp of data.persons) {
            if (!yp || !yp.box_norm) continue;
            const yx = Math.round(yp.box_norm.x * canvas.width);
            const yy = Math.round(yp.box_norm.y * canvas.height);
            const yw = Math.round(yp.box_norm.w * canvas.width);
            const yh = Math.round(yp.box_norm.h * canvas.height);
            if (yw < 18 || yh < 28) continue;
            const yCx = yx + yw * 0.5;
            const yCy = yy + yh * 0.5;
            const yArea = yw * yh;

            let matchedEnt = null;
            let bestOverlap = 0;
            for (const e of activeHumanEntities) {
              const interW = Math.max(0, Math.min(yx + yw, e.x + e.w) - Math.max(yx, e.x));
              const interH = Math.max(0, Math.min(yy + yh, e.y + e.h) - Math.max(yy, e.y));
              const interA = interW * interH;
              const iou = interA > 0 ? (interA / Math.max(1, yArea + e.w * e.h - interA)) : 0;
              const minA = Math.max(1, Math.min(yArea, e.w * e.h));
              const centerInside = (yCx >= e.x && yCx <= e.x + e.w && yCy >= e.y && yCy <= e.y + e.h);
              const scoreOverlap = Math.max(iou, (centerInside && (interA / minA) > 0.45) ? 0.50 : 0);
              if (scoreOverlap >= 0.26 && scoreOverlap > bestOverlap) {
                bestOverlap = scoreOverlap;
                matchedEnt = e;
              }
            }

            const yConfStr = (Math.min(98.5, Math.max(50.0, (yp.score || 0.5) * 100))).toFixed(1) + '%';
            if (matchedEnt) {
              // Refresh seated entity smoothly so it never flickers out between COCO-SSD cycles
              yoloMatchedIds.add(matchedEnt.id);
              matchedEnt.updatedAt = now;
              matchedEnt.missedFrames = 0;
              matchedEnt._yoloMisses = 0;
              matchedEnt._seenHits = (matchedEnt._seenHits || 1) + 1;
              if (matchedEnt.isYoloBacked) {
                matchedEnt.x = Math.round(matchedEnt.x * 0.4 + yx * 0.6);
                matchedEnt.y = Math.round(matchedEnt.y * 0.4 + yy * 0.6);
                matchedEnt.w = Math.round(matchedEnt.w * 0.4 + yw * 0.6);
                matchedEnt.h = Math.round(matchedEnt.h * 0.4 + yh * 0.6);
                matchedEnt.targetX = yx;
                matchedEnt.targetY = yy;
                matchedEnt.targetW = yw;
                matchedEnt.targetH = yh;
                const yp16 = extractSeatedPatch16(video, yx * vidScaleX, yy * vidScaleY, yw * vidScaleX, yh * vidScaleY);
                if (yp16) matchedEnt._seatedPatch16 = yp16;
                if (!matchedEnt.isIdentified) matchedEnt.confidence = yConfStr;
              }
            } else {
              // Never spawn a brand-new YOLO box from weak furniture/monitor noise (< 0.36)
              if ((yp.score || 0) < 0.36) continue;
              // Low-score YOLO "person" sitting on a prop (e.g. CH 1 water gallon 50%) -> skip, do not spawn a ghost box
              let onProp = false;
              if ((yp.score || 0) < 0.60 && freshYoloProps.length > 0) {
                for (const pr of freshYoloProps) {
                  if (!pr || !pr.box_norm) continue;
                  const px1 = pr.box_norm.x * canvas.width, py1 = pr.box_norm.y * canvas.height;
                  const pw1 = pr.box_norm.w * canvas.width, ph1 = pr.box_norm.h * canvas.height;
                  const iw = Math.max(0, Math.min(yx + yw, px1 + pw1) - Math.max(yx, px1));
                  const ih = Math.max(0, Math.min(yy + yh, py1 + ph1) - Math.max(yy, py1));
                  const inter = iw * ih;
                  if (inter > 0 && (inter / Math.max(1, pw1 * ph1)) >= 0.35 && (inter / Math.max(1, yArea)) >= 0.25) {
                    onProp = true;
                    break;
                  }
                }
              }
              if (onProp) continue;
              const srcX = yx * vidScaleX, srcY = yy * vidScaleY, srcW = yw * vidScaleX, srcH = yh * vidScaleY;
              const clothing = extractPedestrianClothingProfile(video, srcX, srcY, srcW, srcH);
              const reidSig = extractPersonReIdSignature(video, srcX, srcY, srcW, srcH);
              const yoloPatch16 = extractSeatedPatch16(video, srcX, srcY, srcW, srcH);
              const yoloEnt = {
                id: 'yolo_' + (++_humanEntityIdCounter),
                x: yx,
                y: yy,
                w: yw,
                h: yh,
                targetX: yx,
                targetY: yy,
                targetW: yw,
                targetH: yh,
                confidence: yConfStr,
                faceConfidence: null,
                rawScore: yp.score || 0.5,
                label: 'ORANG (Pengunjung)',
                name: '',
                category: 'guest',
                role_title: 'Pengunjung',
                isVIP: false,
                isEmployee: false,
                customTagged: false,
                isIdentified: false,
                isYoloBacked: true,
                _yoloMisses: 0,
                _seenHits: 2,
                _seatedPatch16: yoloPatch16,
                _reidRecovered: false,
                _reidSig: reidSig,
                clothing: isClothingColorEnabled ? clothing : null,
                _clothingHistory: (isClothingColorEnabled && clothing) ? [clothing] : [],
                vx: 0,
                vy: 0,
                updatedAt: now,
                createdAt: now,
                missedFrames: 0
              };
              yoloMatchedIds.add(yoloEnt.id);
              tryRecoverIdentityFromReId(yoloEnt, activeCamIdYolo, canvas.width, now);
              activeHumanEntities.push(yoloEnt);
            }
          }

          // Increment _yoloMisses for entities YOLOv8n did NOT see in this full-frame scan;
          // immediately clear ghost boxes on empty chairs once YOLOv8n confirms absence twice (~1.9s) and COCO-SSD also lost them!
          for (const e of activeHumanEntities) {
            if (!yoloMatchedIds.has(e.id)) {
              e._yoloMisses = (e._yoloMisses || 0) + 1;
            }
          }
          activeHumanEntities = activeHumanEntities.filter(e => {
            const misses = e._yoloMisses || 0;
            const isMatchedByYolo = yoloMatchedIds.has(e.id);
            const isProtectedIdentity = Boolean(e.isIdentified || e.customTagged || e.autoVisitorId);
            const speedPx = Math.hypot(e.vx || 0, e.vy || 0);

            // 1. IMMEDIATE PROP PURGE: If server YOLOv8n says NO person is here (!isMatchedByYolo) AND
            //    this static unidentified COCO-SSD box overlaps a confirmed inanimate prop (e.g. CH 1 water gallon = bottle 0.64),
            //    purge it IMMEDIATELY on the very first scan and lock the dead-spot!
            if (!isMatchedByYolo && !isProtectedIdentity && (e.rawScore || 0) < 0.85 && speedPx < 6 && freshYoloProps.length > 0) {
              for (const pr of freshYoloProps) {
                if (!pr || !pr.box_norm) continue;
                const px1 = pr.box_norm.x * canvas.width, py1 = pr.box_norm.y * canvas.height;
                const pw1 = pr.box_norm.w * canvas.width, ph1 = pr.box_norm.h * canvas.height;
                const iw = Math.max(0, Math.min(e.x + e.w, px1 + pw1) - Math.max(e.x, px1));
                const ih = Math.max(0, Math.min(e.y + e.h, py1 + ph1) - Math.max(e.y, py1));
                const inter = iw * ih;
                if (inter > 0) {
                  const propOverlap = inter / Math.max(1, pw1 * ph1);
                  const entityOverlap = inter / Math.max(1, e.w * e.h);
                  const isLowConfTv = (pr.cls === 'tv' && (pr.score || 0) < 0.45);
                  const propMatch = isLowConfTv
                    ? (propOverlap >= 0.40 && entityOverlap >= 0.20)
                    : (propOverlap >= 0.35 && entityOverlap >= 0.10);
                  if (propMatch) {
                    const nx = (e.x + e.w * 0.5) / Math.max(1, canvas.width);
                    const ny = (e.y + e.h * 0.5) / Math.max(1, canvas.height);
                    _yoloRejectedSpots.push({ camId: activeCamIdProp, nx, ny, time: now });
                    if (_yoloRejectedSpots.length > 24) _yoloRejectedSpots.shift();
                    return false;
                  }
                }
              }
            }

            if (e._patrolConfirmedAt && (now - e._patrolConfirmedAt) < 7000) return true;
            if (misses >= 2 && (now - (e.updatedAt || now)) >= 800) {
              return false;
            }
            // 2. STATIC GHOST PURGE: Even for inanimate objects not in COCO prop list (empty chairs, racks, boxes),
            //    once server YOLOv8n confirms absence 2 consecutive times (~1.9s) on a static unidentified box (<0.75),
            //    purge the ghost box AND lock the static dead-spot so COCO-SSD cannot respawn it!
            const ghostScore = (e.rawScore || 0);
            if (!isProtectedIdentity && speedPx < 6 && ((misses >= 2 && ghostScore < 0.75) || (misses >= 3 && ghostScore < 0.92))) {
              const nx = (e.x + e.w * 0.5) / Math.max(1, canvas.width);
              const ny = (e.y + e.h * 0.5) / Math.max(1, canvas.height);
              _yoloRejectedSpots.push({ camId: activeCamIdProp, nx, ny, time: now });
              if (_yoloRejectedSpots.length > 24) _yoloRejectedSpots.shift();
              return false;
            }
            return true;
          });
        }

        if (!Array.isArray(data.faces) || !cachedAIFaces || cachedAIFaces.length === 0) return;

        for (const f of data.faces) {
          if (!f || !f.box_norm) continue;
          const fx = f.box_norm.x * canvas.width;
          const fy = f.box_norm.y * canvas.height;
          const fw = Math.max(22, f.box_norm.w * canvas.width);
          const fh = Math.max(26, f.box_norm.h * canvas.height);
          const faceCx = fx + fw * 0.5;
          const faceCy = fy + fh * 0.5;

          // Update exact tight face reticle even for STRANGER / VIS-xxx faces
          for (const e of activeHumanEntities) {
            const inX = (faceCx >= e.x - fw * 0.35) && (faceCx <= e.x + e.w + fw * 0.35);
            const inY = (faceCy >= e.y - fh * 0.35) && (faceCy <= e.y + e.h * (_isHeadOnlyEntityBox(e, canvas.height) ? 1.0 : 0.60));
            if (inX && inY) {
              updateEntityFaceRelBox(e, fx, fy, fw, fh, Date.now(), ffSnapBodies.get(e.id));
              break;
            }
          }

          if (!f.identity || f.identity === 'STRANGER') continue;

          const matchedFace = cachedAIFaces.find(x => x.name.toLowerCase() === String(f.identity).toLowerCase()) || {
            id: '',
            name: f.identity,
            category: f.category || 'employee',
            role_title: 'Staff'
          };
          const cat = matchedFace.category || 'employee';
          const confPct = Math.min(99, Math.max(74, Math.round(f.confidence || 80)));

          // 1. Check if this face belongs to an existing tracked entity (either matching head zone OR existing direct face box for same person)
          let ownerEnt = activeHumanEntities.find(e => e.isDirectFaceBox && (e.name || '').toLowerCase() === matchedFace.name.toLowerCase());
          if (!ownerEnt) {
            let bestScore = Infinity;
            for (const e of activeHumanEntities) {
              if (e.customTagged) continue;
              // Face must sit within the horizontal span & upper 55% of the body box
              const inX = (faceCx >= e.x - fw * 0.35) && (faceCx <= e.x + e.w + fw * 0.35);
              const inY = (faceCy >= e.y - fh * 0.35) && (faceCy <= e.y + e.h * (_isHeadOnlyEntityBox(e, canvas.height) ? 1.0 : 0.58));
              if (inX && inY) {
                const headCx = e.x + e.w * 0.5;
                const headCy = e.y + Math.min(e.h * 0.22, fh * 0.9);
                const d = Math.hypot(faceCx - headCx, faceCy - headCy);
                if (d < bestScore) {
                  bestScore = d;
                  ownerEnt = e;
                }
              }
            }
          }

          // Deduplicate: don't assign same name to two separate boxes simultaneously
          const otherClaimed = activeHumanEntities.find(e => e !== ownerEnt && (e.name || '').toLowerCase() === matchedFace.name.toLowerCase());
          if (otherClaimed && otherClaimed.isDirectFaceBox && ownerEnt && !ownerEnt.isDirectFaceBox) {
            // Upgrade from standalone direct box into the real COCO-SSD body box
            const rmIdx = activeHumanEntities.indexOf(otherClaimed);
            if (rmIdx >= 0) activeHumanEntities.splice(rmIdx, 1);
          } else if (otherClaimed) {
            continue;
          }

          // Estimate natural upper-body reticle around face for standalone direct detections
          const estX = Math.max(2, Math.round(fx - fw * 0.85));
          const estY = Math.max(2, Math.round(fy - fh * 0.25));
          const estW = Math.min(canvas.width - estX - 2, Math.round(fw * 2.7));
          const estH = Math.min(canvas.height - estY - 2, Math.round(fh * 3.1));

          if (ownerEnt) {
            // Instant lock for SFace Express Fast-Path (~21ms) or strong Triple-Model; require 2 frames for softer hits
            const ffStrong = Boolean(f.fast_match)
              || (Number(f.sf_similarity || 0) >= 0.50 && Number(f.margin || 0) >= 0.18)
              || (Number(f.sf_similarity || 0) >= 0.42 && Number(f.arc_similarity || 0) >= 0.36 && Number(f.fn_similarity || 0) >= 0.58 && Number(f.margin || 0) >= 0.08)
              || (confPct >= 91 && Number(f.sf_similarity || 0) >= 0.50 && Number(f.arc_similarity || 0) >= 0.44 && Number(f.margin || 0) >= 0.12);
            if (ownerEnt._matchCandidate === matchedFace.name) {
              ownerEnt._matchVotes = (ownerEnt._matchVotes || 0) + 1;
            } else {
              ownerEnt._matchCandidate = matchedFace.name;
              ownerEnt._matchVotes = 1;
            }
            const ffSwitching = ownerEnt.isIdentified && ownerEnt.name && (ownerEnt.name.toLowerCase() !== matchedFace.name.toLowerCase());
            const ffOverridingVis = Boolean(!ownerEnt.isIdentified && ownerEnt.autoVisitorId && !ffStrong);
            const ffReqVotes = ffOverridingVis ? 3 : 2;
            if ((ffSwitching || ffOverridingVis || !ffStrong) && ownerEnt._matchVotes < ffReqVotes) continue;

            ownerEnt.name = matchedFace.name;
            ownerEnt.category = cat;
            ownerEnt.role_title = matchedFace.role_title || matchedFace.role || 'Staff';
            ownerEnt.isVIP = (cat === 'vip');
            ownerEnt.isEmployee = (cat === 'employee');
            ownerEnt.isIdentified = true;
            ownerEnt._reidRecovered = false;
            ownerEnt.autoVisitorId = '';
            ownerEnt.autoVisitCount = 0;
            ownerEnt.autoTodayVisits = 0;
            ownerEnt.faceConfidence = confPct + '%';
            ownerEnt.confidence = confPct + '%';
            ownerEnt.label = `[${ownerEnt.isVIP ? 'VIP' : (ownerEnt.isEmployee ? 'KARYAWAN' : 'PENGUNJUNG')}] ${matchedFace.name}`;
            ownerEnt._strangerStrikes = 0;
            if (confPct >= 90) {
              recordIdentifiedReIdMemory(ownerEnt, currentAICamera ? currentAICamera.id : 'default', now);
            }
            enforceUniqueActiveIdentities();
            if (ownerEnt.isDirectFaceBox) {
              ownerEnt.x = Math.round(ownerEnt.x * 0.4 + estX * 0.6);
              ownerEnt.y = Math.round(ownerEnt.y * 0.4 + estY * 0.6);
              ownerEnt.w = Math.round(ownerEnt.w * 0.4 + estW * 0.6);
              ownerEnt.h = Math.round(ownerEnt.h * 0.4 + estH * 0.6);
              ownerEnt.targetX = ownerEnt.x;
              ownerEnt.targetY = ownerEnt.y;
              ownerEnt.targetW = ownerEnt.w;
              ownerEnt.targetH = ownerEnt.h;
              ownerEnt.updatedAt = now;
              ownerEnt.missedFrames = 0;
            }
          } else {
            // Standalone direct face box only created on ultra-high-confidence hits (>=91%) to prevent ghost wrong-name boxes
            if (confPct < 91) continue;
            // COCO-SSD missed this foreground/edge-cropped person -> create a live direct biometric reticle!
            const vidScaleX = vw / Math.max(1, canvas.width);
            const vidScaleY = vh / Math.max(1, canvas.height);
            const clothing = extractPedestrianClothingProfile(video, estX * vidScaleX, estY * vidScaleY, estW * vidScaleX, estH * vidScaleY);
            const directReIdSig = extractPersonReIdSignature(video, estX * vidScaleX, estY * vidScaleY, estW * vidScaleX, estH * vidScaleY);
            const directEnt = {
              id: 'face_' + (++_humanEntityIdCounter),
              x: estX,
              y: estY,
              w: estW,
              h: estH,
              targetX: estX,
              targetY: estY,
              targetW: estW,
              targetH: estH,
              confidence: confPct + '%',
              faceConfidence: confPct + '%',
              rawScore: 0.92,
              label: `[${cat === 'vip' ? 'VIP' : (cat === 'employee' ? 'KARYAWAN' : 'PENGUNJUNG')}] ${matchedFace.name}`,
              name: matchedFace.name,
              category: cat,
              role_title: matchedFace.role_title || matchedFace.role || 'Staff',
              isVIP: (cat === 'vip'),
              isEmployee: (cat === 'employee'),
              customTagged: false,
              isIdentified: true,
              _reidRecovered: false,
              _reidSig: directReIdSig,
              isDirectFaceBox: true,
              clothing: clothing,
              _clothingHistory: clothing ? [clothing] : [],
              vx: 0,
              vy: 0,
              updatedAt: now,
              createdAt: now,
              missedFrames: 0
            };
            recordIdentifiedReIdMemory(directEnt, currentAICamera ? currentAICamera.id : 'default', now);
            activeHumanEntities.push(directEnt);
          }

          const lastLog = lastLoggedPersonTime[matchedFace.name] || 0;
          if (now - lastLog > 12000) {
            lastLoggedPersonTime[matchedFace.name] = now;
            const rolePrefix = (cat === 'vip') ? 'VIP' : ((cat === 'employee') ? 'KARYAWAN' : 'PENGUNJUNG');
            appendRealtimeAILog(`[${rolePrefix}] ${matchedFace.name}`, cat, confPct);
            // Save crisp head snapshot for visitor log
            let snapB64 = '';
            try {
              const sCanvas = document.createElement('canvas');
              sCanvas.width = 240;
              sCanvas.height = 240;
              const vScaleX = vw / Math.max(1, canvas.width);
              const vScaleY = vh / Math.max(1, canvas.height);
              const padX = fw * 0.7 * vScaleX;
              const padY = fh * 0.7 * vScaleY;
              const sx = Math.max(0, Math.round(fx * vScaleX - padX));
              const sy = Math.max(0, Math.round(fy * vScaleY - padY));
              const swC = Math.max(32, Math.min(vw - sx, Math.round(fw * vScaleX + padX * 2)));
              const shC = Math.max(32, Math.min(vh - sy, Math.round(fh * vScaleY + padY * 2)));
              sCanvas.getContext('2d').drawImage(video, sx, sy, swC, shC, 0, 0, 240, 240);
              snapB64 = sCanvas.toDataURL('image/jpeg', 0.85);
            } catch (eSnap) {}
            sendVisitorLog({
              label: matchedFace.name,
              category: cat,
              camera_id: currentAICamera ? currentAICamera.id : 5001,
              camera_title: currentAICamera ? currentAICamera.title : 'Kamera CCTV',
              direction: 'melintas',
              confidence: confPct,
              person_id: matchedFace.id || '',
              snapshot: snapB64,
              descriptor: null
            });
          }
        }
      } catch (e) {
      } finally {
        _isFullFrameFaceScanning = false;
      }
    }

    // =========================================================================
    // INTERACTIVE LIVE PERSONNEL NAMING & TAGGING (CANVAS CLICK & QUICK MODAL)
    // =========================================================================
    let hoveredEntity = null;
    let selectedEntityForTagging = null;

    function isPointInEntityReticle(px, py, ent, canvasW) {
      if (!ent) return false;
      const dBox = (typeof getEntityDisplayBox === 'function') ? getEntityDisplayBox(ent) : { x: ent.x, y: ent.y, w: ent.w, h: ent.h };
      const tagW = Math.max(dBox.w, 180);
      const tagX = Math.max(4, Math.min(canvasW - tagW - 4, dBox.x + (dBox.w - tagW) / 2));
      const tagY = dBox.y - 34;
      const subY = dBox.y + dBox.h + 4;
      const subW = Math.max(dBox.w, 170);

      // 1. Tag pill above
      if (px >= tagX - 12 && px <= tagX + tagW + 12 && py >= tagY - 10 && py <= tagY + 36) {
        return true;
      }
      // 2. Bounding box (face box or full body depending on mode)
      if (px >= dBox.x - 20 && px <= dBox.x + dBox.w + 20 && py >= dBox.y - 15 && py <= dBox.y + dBox.h + 15) {
        return true;
      }
      // 3. Sub-pill below
      if (px >= dBox.x - 12 && px <= dBox.x + subW + 12 && py >= subY - 10 && py <= subY + 32) {
        return true;
      }
      return false;
    }

    function setupCanvasInteraction() {
      const canvas = document.getElementById('ai-canvas-overlay');
      if (!canvas || canvas.dataset.interactionReady === 'true') return;
      canvas.dataset.interactionReady = 'true';
      canvas.style.pointerEvents = 'auto';

      let dragMoved = false;

      function getCanvasCoords(clientX, clientY) {
        const rect = canvas.getBoundingClientRect();
        return {
          x: (clientX - rect.left) * (canvas.width / (rect.width || 1)),
          y: (clientY - rect.top) * (canvas.height / (rect.height || 1))
        };
      }

      function handleDragStart(clientX, clientY) {
        const coords = getCanvasCoords(clientX, clientY);

        // Priority 1: Camera Optical Rangefinder (Meteran) pins 1, 2, or tape line
        if (rangefinderConfig && rangefinderConfig.enabled && !(currentAICamera && currentAICamera.id === 'webcam')) {
          const r1X = rangefinderConfig.p1.x * canvas.width;
          const r1Y = rangefinderConfig.p1.y * canvas.height;
          const r2X = rangefinderConfig.p2.x * canvas.width;
          const r2Y = rangefinderConfig.p2.y * canvas.height;
          if (isNearPoint(coords.x, coords.y, r1X, r1Y, 26)) {
            rangefinderDraggingHandle = 'rf1';
            dragMoved = false;
            document.body.style.userSelect = 'none';
            canvas.style.cursor = 'grabbing';
            return true;
          }
          if (isNearPoint(coords.x, coords.y, r2X, r2Y, 26)) {
            rangefinderDraggingHandle = 'rf2';
            dragMoved = false;
            document.body.style.userSelect = 'none';
            canvas.style.cursor = 'grabbing';
            return true;
          }
          if (distToSegment(coords.x, coords.y, r1X, r1Y, r2X, r2Y) <= 18) {
            rangefinderDraggingHandle = 'rf_line';
            rangefinderDragStart = { x: coords.x / canvas.width, y: coords.y / canvas.height };
            dragMoved = false;
            document.body.style.userSelect = 'none';
            canvas.style.cursor = 'grabbing';
            return true;
          }
        }

        if (!countingLineConfig || !countingLineConfig.enabled) return false;
        const p1X = countingLineConfig.p1.x * canvas.width;
        const p1Y = countingLineConfig.p1.y * canvas.height;
        const p2X = countingLineConfig.p2.x * canvas.width;
        const p2Y = countingLineConfig.p2.y * canvas.height;

        // Grab Handle A (tactile Apple endpoint knob directly on p1, radius 26px)
        const isNearA = isNearPoint(coords.x, coords.y, p1X, p1Y, 26);
        if (isNearA) {
          countingLineDraggingHandle = 'p1';
          dragMoved = false;
          document.body.style.userSelect = 'none';
          canvas.style.cursor = 'grabbing';
          return true;
        }
        // Grab Handle B (tactile Apple endpoint knob directly on p2, radius 26px)
        const isNearB = isNearPoint(coords.x, coords.y, p2X, p2Y, 26);
        if (isNearB) {
          countingLineDraggingHandle = 'p2';
          dragMoved = false;
          document.body.style.userSelect = 'none';
          canvas.style.cursor = 'grabbing';
          return true;
        }
        // Grab Entire Line (clean hit tolerance 20px)
        if (distToSegment(coords.x, coords.y, p1X, p1Y, p2X, p2Y) <= 20) {
          countingLineDraggingHandle = 'line';
          countingLineDragStart = { x: coords.x / canvas.width, y: coords.y / canvas.height };
          dragMoved = false;
          document.body.style.userSelect = 'none';
          canvas.style.cursor = 'grabbing';
          return true;
        }
        return false;
      }

      function handleDragMove(clientX, clientY) {
        const coords = getCanvasCoords(clientX, clientY);

        // BATAS AREA LIVE VIDEO (Garis & Titik A/B strictly di dalam live feed CCTV)
        const LIVE_MIN_X = 0.04;
        const LIVE_MAX_X = 0.96;
        const LIVE_MIN_Y = 0.07;
        const LIVE_MAX_Y = 0.93;

        if (rangefinderDraggingHandle && rangefinderConfig) {
          dragMoved = true;
          const normX = Math.max(0.03, Math.min(0.97, coords.x / canvas.width));
          const normY = Math.max(0.06, Math.min(0.95, coords.y / canvas.height));
          if (rangefinderDraggingHandle === 'rf1') {
            rangefinderConfig.p1.x = normX;
            rangefinderConfig.p1.y = normY;
          } else if (rangefinderDraggingHandle === 'rf2') {
            rangefinderConfig.p2.x = normX;
            rangefinderConfig.p2.y = normY;
          } else if (rangefinderDraggingHandle === 'rf_line' && rangefinderDragStart) {
            const curNormX = coords.x / canvas.width;
            const curNormY = coords.y / canvas.height;
            let dx = curNormX - rangefinderDragStart.x;
            let dy = curNormY - rangefinderDragStart.y;
            rangefinderDragStart = { x: curNormX, y: curNormY };
            const minX = Math.min(rangefinderConfig.p1.x, rangefinderConfig.p2.x);
            const maxX = Math.max(rangefinderConfig.p1.x, rangefinderConfig.p2.x);
            const minY = Math.min(rangefinderConfig.p1.y, rangefinderConfig.p2.y);
            const maxY = Math.max(rangefinderConfig.p1.y, rangefinderConfig.p2.y);
            if (minX + dx < 0.03) dx = 0.03 - minX;
            if (maxX + dx > 0.97) dx = 0.97 - maxX;
            if (minY + dy < 0.06) dy = 0.06 - minY;
            if (maxY + dy > 0.95) dy = 0.95 - maxY;
            rangefinderConfig.p1.x += dx;
            rangefinderConfig.p1.y += dy;
            rangefinderConfig.p2.x += dx;
            rangefinderConfig.p2.y += dy;
          }
          canvas.style.cursor = 'grabbing';
          return;
        }

        if (countingLineDraggingHandle && countingLineConfig) {
          dragMoved = true;
          const normX = Math.max(LIVE_MIN_X, Math.min(LIVE_MAX_X, coords.x / canvas.width));
          const normY = Math.max(LIVE_MIN_Y, Math.min(LIVE_MAX_Y, coords.y / canvas.height));

          if (countingLineDraggingHandle === 'p1') {
            countingLineConfig.p1.x = normX;
            countingLineConfig.p1.y = normY;
          } else if (countingLineDraggingHandle === 'p2') {
            countingLineConfig.p2.x = normX;
            countingLineConfig.p2.y = normY;
          } else if (countingLineDraggingHandle === 'line' && countingLineDragStart) {
            const curNormX = coords.x / canvas.width;
            const curNormY = coords.y / canvas.height;
            let dx = curNormX - countingLineDragStart.x;
            let dy = curNormY - countingLineDragStart.y;
            countingLineDragStart = { x: curNormX, y: curNormY };

            // Batasi agar geseran seluruh garis tidak pernah membuat titik A atau B keluar dari area live
            const minX = Math.min(countingLineConfig.p1.x, countingLineConfig.p2.x);
            const maxX = Math.max(countingLineConfig.p1.x, countingLineConfig.p2.x);
            const minY = Math.min(countingLineConfig.p1.y, countingLineConfig.p2.y);
            const maxY = Math.max(countingLineConfig.p1.y, countingLineConfig.p2.y);

            if (minX + dx < LIVE_MIN_X) dx = LIVE_MIN_X - minX;
            if (maxX + dx > LIVE_MAX_X) dx = LIVE_MAX_X - maxX;
            if (minY + dy < LIVE_MIN_Y) dy = LIVE_MIN_Y - minY;
            if (maxY + dy > LIVE_MAX_Y) dy = LIVE_MAX_Y - maxY;

            countingLineConfig.p1.x += dx;
            countingLineConfig.p1.y += dy;
            countingLineConfig.p2.x += dx;
            countingLineConfig.p2.y += dy;
          }
          canvas.style.cursor = 'grabbing';
          return;
        }

        // Hover cursor for Camera Optical Rangefinder (Meteran)
        if (rangefinderConfig && rangefinderConfig.enabled && !(currentAICamera && currentAICamera.id === 'webcam')) {
          const r1X = rangefinderConfig.p1.x * canvas.width;
          const r1Y = rangefinderConfig.p1.y * canvas.height;
          const r2X = rangefinderConfig.p2.x * canvas.width;
          const r2Y = rangefinderConfig.p2.y * canvas.height;
          if (isNearPoint(coords.x, coords.y, r1X, r1Y, 24)) {
            hoveredRangefinderHandle = 'rf1';
            hoveredCountingLineHandle = null;
            hoveredEntity = null;
            canvas.style.cursor = 'grab';
            return;
          }
          if (isNearPoint(coords.x, coords.y, r2X, r2Y, 24)) {
            hoveredRangefinderHandle = 'rf2';
            hoveredCountingLineHandle = null;
            hoveredEntity = null;
            canvas.style.cursor = 'grab';
            return;
          }
          if (distToSegment(coords.x, coords.y, r1X, r1Y, r2X, r2Y) <= 16) {
            hoveredRangefinderHandle = 'rf_line';
            hoveredCountingLineHandle = null;
            hoveredEntity = null;
            canvas.style.cursor = 'move';
            return;
          }
          hoveredRangefinderHandle = null;
        } else {
          hoveredRangefinderHandle = null;
        }

        // Hover cursor & pin detection logic
        if (countingLineConfig && countingLineConfig.enabled) {
          const p1X = countingLineConfig.p1.x * canvas.width;
          const p1Y = countingLineConfig.p1.y * canvas.height;
          const p2X = countingLineConfig.p2.x * canvas.width;
          const p2Y = countingLineConfig.p2.y * canvas.height;

          const isNearA = isNearPoint(coords.x, coords.y, p1X, p1Y, 24);
          if (isNearA) {
            hoveredCountingLineHandle = 'p1';
            canvas.style.cursor = 'grab';
            hoveredEntity = null;
            return;
          }
          const isNearB = isNearPoint(coords.x, coords.y, p2X, p2Y, 24);
          if (isNearB) {
            hoveredCountingLineHandle = 'p2';
            canvas.style.cursor = 'grab';
            hoveredEntity = null;
            return;
          }
          if (distToSegment(coords.x, coords.y, p1X, p1Y, p2X, p2Y) <= 18) {
            hoveredCountingLineHandle = 'line';
            canvas.style.cursor = 'move';
            hoveredEntity = null;
            return;
          }
          hoveredCountingLineHandle = null;
        } else {
          hoveredCountingLineHandle = null;
        }

        // Person Reticle Hover logic
        let found = null;
        for (let i = activeHumanEntities.length - 1; i >= 0; i--) {
          const ent = activeHumanEntities[i];
          if (isPointInEntityReticle(coords.x, coords.y, ent, canvas.width)) {
            found = ent;
            break;
          }
        }
        hoveredEntity = found;
        canvas.style.cursor = found ? 'pointer' : 'default';
      }

      function handleDragEnd() {
        if (rangefinderDraggingHandle) {
          rangefinderDraggingHandle = null;
          rangefinderDragStart = null;
          document.body.style.userSelect = '';
          saveRangefinderConfig();
          canvas.style.cursor = 'default';
        }
        if (countingLineDraggingHandle) {
          countingLineDraggingHandle = null;
          countingLineDragStart = null;
          document.body.style.userSelect = '';
          saveCountingLineConfig();
          canvas.style.cursor = 'default';
        }
      }

      // Mouse Listeners (Canvas + Window for borderless fluid tracking)
      canvas.addEventListener('mousedown', (e) => {
        if (handleDragStart(e.clientX, e.clientY)) {
          e.preventDefault();
        }
      });

      canvas.addEventListener('mousemove', (e) => {
        handleDragMove(e.clientX, e.clientY);
      });

      window.addEventListener('mousemove', (e) => {
        if (countingLineDraggingHandle || rangefinderDraggingHandle) {
          handleDragMove(e.clientX, e.clientY);
        }
      }, { passive: true });

      window.addEventListener('mouseup', () => {
        handleDragEnd();
      });

      canvas.addEventListener('click', (e) => {
        if (dragMoved) return; // ignore click if it was a drag operation
        const coords = getCanvasCoords(e.clientX, e.clientY);

        // Don't trigger tagging if clicked near rangefinder pins or tape
        if (rangefinderConfig && rangefinderConfig.enabled && !(currentAICamera && currentAICamera.id === 'webcam')) {
          const r1X = rangefinderConfig.p1.x * canvas.width;
          const r1Y = rangefinderConfig.p1.y * canvas.height;
          const r2X = rangefinderConfig.p2.x * canvas.width;
          const r2Y = rangefinderConfig.p2.y * canvas.height;
          if (isNearPoint(coords.x, coords.y, r1X, r1Y, 32) || isNearPoint(coords.x, coords.y, r2X, r2Y, 32) || distToSegment(coords.x, coords.y, r1X, r1Y, r2X, r2Y) <= 18) {
            return;
          }
        }

        // Don't trigger tagging if clicked near counting line handles or line
        if (countingLineConfig && countingLineConfig.enabled) {
          const p1X = countingLineConfig.p1.x * canvas.width;
          const p1Y = countingLineConfig.p1.y * canvas.height;
          const p2X = countingLineConfig.p2.x * canvas.width;
          const p2Y = countingLineConfig.p2.y * canvas.height;
          if (isNearPoint(coords.x, coords.y, p1X, p1Y, 36) || isNearPoint(coords.x, coords.y, p2X, p2Y, 36) || distToSegment(coords.x, coords.y, p1X, p1Y, p2X, p2Y) <= 22) {
            return;
          }
        }

        for (let i = activeHumanEntities.length - 1; i >= 0; i--) {
          const ent = activeHumanEntities[i];
          if (isPointInEntityReticle(coords.x, coords.y, ent, canvas.width)) {
            openQuickTagModalForEntity(ent);
            return;
          }
        }
      });

      // Touch Listeners (Mobile / Tablet Support with window move tracking)
      canvas.addEventListener('touchstart', (e) => {
        if (!e.touches || e.touches.length === 0) return;
        const touch = e.touches[0];
        if (handleDragStart(touch.clientX, touch.clientY)) {
          e.preventDefault();
        }
      }, { passive: false });

      canvas.addEventListener('touchmove', (e) => {
        if (!e.touches || e.touches.length === 0) return;
        if (countingLineDraggingHandle || rangefinderDraggingHandle) {
          e.preventDefault();
        }
        const touch = e.touches[0];
        handleDragMove(touch.clientX, touch.clientY);
      }, { passive: false });

      window.addEventListener('touchmove', (e) => {
        if ((countingLineDraggingHandle || rangefinderDraggingHandle) && e.touches && e.touches.length > 0) {
          e.preventDefault();
          handleDragMove(e.touches[0].clientX, e.touches[0].clientY);
        }
      }, { passive: false });

      window.addEventListener('touchend', () => {
        handleDragEnd();
      });
    }

    function quickTagCurrentPerson() {
      if (!activeHumanEntities || activeHumanEntities.length === 0) {
        alert('Belum ada orang terdeteksi di kamera saat ini.');
        return;
      }
      const target = hoveredEntity || activeHumanEntities[0];
      openQuickTagModalForEntity(target);
    }

    let _quickTagAnalyticMatches = [];
    let _quickTagAnalyticSelected = new Set();
    let _quickTagAnalyticExcluded = new Set();
    let _quickTagMatchSeq = 0;

    function _renderQuickTagAnalyticChips() {
      const chipsEl = document.getElementById('quicktag-analytic-chips');
      const hintEl = document.getElementById('quicktag-analytic-hint');
      const statusEl = document.getElementById('quicktag-analytic-status');
      if (!chipsEl) return;
      if (_quickTagAnalyticMatches.length === 0) {
        chipsEl.innerHTML = '';
        if (hintEl) hintEl.style.display = 'none';
        return;
      }
      if (hintEl) hintEl.style.display = 'block';
      const strongCnt = _quickTagAnalyticMatches.filter(m => m.is_strong).length;
      if (statusEl) {
        statusEl.textContent = strongCnt > 0 ? `${strongCnt} cocok kuat (auto)` : 'Kemungkinan mirip';
      }
      chipsEl.innerHTML = _quickTagAnalyticMatches.map(m => {
        const code = String(m.visitor_code || '').toUpperCase();
        const checked = _quickTagAnalyticSelected.has(code);
        const snap = m.snapshot_path
          ? (m.snapshot_path.startsWith('assets/') ? ('../' + m.snapshot_path) : m.snapshot_path)
          : '';
        const borderCol = checked
          ? 'rgba(20, 184, 166, 0.85)'
          : (m.is_strong ? 'rgba(148, 163, 184, 0.45)' : 'rgba(245, 158, 11, 0.45)');
        const bgCol = checked ? 'rgba(20, 184, 166, 0.22)' : 'rgba(15, 23, 42, 0.65)';
        const tagTxt = m.is_strong ? `${Math.round(m.confidence || 0)}%` : 'Mirip?';
        const tagCol = m.is_strong ? '#5EEAD4' : '#FCD34D';
        const thumbHtml = snap
          ? `<img src="${escapeHtml(snap)}" style="width:20px;height:20px;border-radius:3px;object-fit:cover;flex-shrink:0;" onerror="this.style.display='none'">`
          : '';
        return `
          <button type="button" onclick="toggleQuickTagAnalyticMatch('${escapeHtml(code)}')" style="display:inline-flex;align-items:center;gap:0.35rem;padding:0.2rem 0.5rem;border-radius:5px;border:1px solid ${borderCol};background:${bgCol};color:#F1F5F9;font-size:0.72rem;cursor:pointer;">
            <i class="fas ${checked ? 'fa-check-square' : 'fa-square'}" style="color:${checked ? '#2DD4BF' : '#64748B'};font-size:0.74rem;"></i>
            ${thumbHtml}
            <span style="font-weight:700;">${escapeHtml(code)}</span>
            <span style="color:#94A3B8;font-size:0.68rem;">(${Number(m.visit_count || 1)}x)</span>
            <span style="color:${tagCol};font-size:0.67rem;font-weight:600;">${tagTxt}</span>
          </button>
        `;
      }).join('');
    }

    function toggleQuickTagAnalyticMatch(code) {
      const c = String(code || '').toUpperCase();
      if (!c) return;
      if (_quickTagAnalyticSelected.has(c)) {
        _quickTagAnalyticSelected.delete(c);
        _quickTagAnalyticExcluded.add(c);
      } else {
        _quickTagAnalyticSelected.add(c);
        _quickTagAnalyticExcluded.delete(c);
      }
      _renderQuickTagAnalyticChips();
    }
    window.toggleQuickTagAnalyticMatch = toggleQuickTagAnalyticMatch;

    async function _fetchQuickTagAnalyticMatches(snapshotB64, seq) {
      const wrap = document.getElementById('quicktag-analytic-matches-wrap');
      const statusEl = document.getElementById('quicktag-analytic-status');
      const chipsEl = document.getElementById('quicktag-analytic-chips');
      const hintEl = document.getElementById('quicktag-analytic-hint');
      if (!wrap || !snapshotB64 || !snapshotB64.startsWith('data:image')) return;

      wrap.style.display = 'block';
      if (statusEl) statusEl.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mencocokkan...';
      if (chipsEl) chipsEl.innerHTML = '';
      if (hintEl) hintEl.style.display = 'none';

      try {
        const res = await fetch('../api/deepface_proxy.php?endpoint=/api/v1/visitors/auto/match-photo', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ img_b64: snapshotB64, include_borderline: true })
        });
        if (seq !== _quickTagMatchSeq) return;
        const data = await res.json();
        const matches = (data && data.success && Array.isArray(data.matches)) ? data.matches : [];
        if (matches.length === 0) {
          wrap.style.display = 'none';
          return;
        }
        _quickTagAnalyticMatches = matches;
        for (const m of matches) {
          const code = String(m.visitor_code || '').toUpperCase();
          if (m.is_strong && code && !_quickTagAnalyticExcluded.has(code)) {
            _quickTagAnalyticSelected.add(code);
          }
        }
        _renderQuickTagAnalyticChips();
      } catch (e) {
        if (seq === _quickTagMatchSeq && wrap) wrap.style.display = 'none';
      }
    }

    function openQuickTagModalForEntity(ent) {
      if (!ent) return;
      selectedEntityForTagging = ent;
      selectedEntityForTaggingCoords = { id: ent.id, x: ent.x, y: ent.y, w: ent.w, h: ent.h, time: Date.now() };

      const video = document.getElementById('ai-video-player');
      const canvas = document.getElementById('ai-canvas-overlay');

      let snapshotB64 = '';
      if (video && video.videoWidth > 0 && canvas) {
        try {
          const scaleX = video.videoWidth / canvas.width;
          const scaleY = video.videoHeight / canvas.height;
          const boxAspect = ent.h / Math.max(1, ent.w);
          const headHeightFrac = boxAspect > 1.75 ? 0.38 : 0.62;
          const rawX = Math.max(0, Math.round((ent.x - ent.w * 0.12) * scaleX));
          const rawY = Math.max(0, Math.round((ent.y - ent.h * 0.06) * scaleY));
          const rawW = Math.max(24, Math.min(video.videoWidth - rawX, Math.round(ent.w * 1.24 * scaleX)));
          const rawH = Math.max(24, Math.min(video.videoHeight - rawY, Math.round(ent.h * headHeightFrac * scaleY)));
          // Preserve natural aspect ratio (no squishing!) and export crisp 280px crop for Dual-Model AI
          const targetMax = 280;
          const outScale = Math.min(2.5, targetMax / Math.max(rawW, rawH));
          const outW = Math.max(120, Math.round(rawW * outScale));
          const outH = Math.max(120, Math.round(rawH * outScale));

          const cropCanvas = document.createElement('canvas');
          cropCanvas.width = outW;
          cropCanvas.height = outH;
          const cCtx = cropCanvas.getContext('2d');
          cCtx.drawImage(video, rawX, rawY, rawW, rawH, 0, 0, outW, outH);
          snapshotB64 = cropCanvas.toDataURL('image/jpeg', 0.92);
        } catch (e) {}
      }

      const prevImg = document.getElementById('quicktag-preview-img');
      if (prevImg) {
        prevImg.src = snapshotB64 || (ASSETS_BASE + '/image/icon.png');
      }

      const titleEl = document.getElementById('quicktag-tracking-title');
      if (titleEl) {
        titleEl.textContent = ent.name ? `Edit: ${ent.name}` : 'Orang Terdeteksi di Layar';
      }
      const clothEl = document.getElementById('quicktag-clothing-info');
      if (clothEl) {
        if (isClothingColorEnabled) {
          clothEl.style.display = '';
          clothEl.textContent = `Pakaian: ${ent.clothing ? ent.clothing.colorName : 'Terdeteksi'}`;
        } else {
          clothEl.style.display = 'none';
          clothEl.textContent = '';
        }
      }
      const locEl = document.getElementById('quicktag-location-info');
      if (locEl) {
        locEl.textContent = `Koordinat: X:${Math.round(ent.x)}, Y:${Math.round(ent.y)}`;
      }

      const nameInput = document.getElementById('quicktag-name-input');
      if (nameInput) {
        nameInput.value = ent.name || '';
      }

      const role = ent.category || 'employee';
      const radio = document.querySelector(`input[name="quicktag_role"][value="${role}"]`);
      if (radio) radio.checked = true;

      const roleTitleInput = document.getElementById('quicktag-role-title-input');
      if (roleTitleInput) {
        roleTitleInput.value = ent.role_title || (role === 'employee' ? 'Staff' : 'Pengunjung');
      }

      // Populate quick select chips from registered faces
      const knownWrap = document.getElementById('quicktag-known-faces-wrap');
      const knownChips = document.getElementById('quicktag-known-chips');
      if (knownWrap && knownChips) {
        if (cachedAIFaces && cachedAIFaces.length > 0) {
          knownWrap.style.display = 'block';
          knownChips.innerHTML = cachedAIFaces.map(f => {
            const isEmp = (f.category === 'employee');
            const isVIP = (f.category === 'vip');
            const color = isVIP ? '#F2B53A' : (isEmp ? '#7DB0FF' : '#9CA5B4');
            const safeName = (f.name || '').replace(/'/g, "\\'");
            const safeRole = (f.role_title || f.role || 'Staff').replace(/'/g, "\\'");
            return `
              <button type="button" class="btn btn-secondary btn-sm" onclick="selectQuickTagKnownFace('${safeName}', '${f.category || 'employee'}', '${safeRole}')" style="min-block-size: 26px; padding: 0.15rem 0.5rem; font-size: 0.72rem;">
                <span style="width: 6px; height: 6px; border-radius: 50%; background: ${color};"></span>
                <span>${escapeHtml(f.name)}</span>
              </button>
            `;
          }).join('');
        } else {
          knownWrap.style.display = 'none';
        }
      }

      const delBtn = document.getElementById('btn-delete-quicktag');
      if (delBtn) {
        delBtn.style.display = (ent.customTagged || ent.name) ? 'inline-flex' : 'none';
      }

      _quickTagMatchSeq += 1;
      _quickTagAnalyticMatches = [];
      _quickTagAnalyticSelected = new Set();
      _quickTagAnalyticExcluded = new Set();
      if (ent.autoVisitorId) {
        _quickTagAnalyticSelected.add(String(ent.autoVisitorId).trim().toUpperCase());
      }
      const analyticWrap = document.getElementById('quicktag-analytic-matches-wrap');
      if (analyticWrap) analyticWrap.style.display = 'none';
      if (!ent.name && snapshotB64) {
        _fetchQuickTagAnalyticMatches(snapshotB64, _quickTagMatchSeq);
      }

      openModal('modalQuickTagPerson');
      if (nameInput) {
        setTimeout(() => nameInput.focus(), 150);
      }
    }

    function selectQuickTagKnownFace(name, category, roleTitle) {
      const nameInput = document.getElementById('quicktag-name-input');
      if (nameInput) nameInput.value = name;

      const radio = document.querySelector(`input[name="quicktag_role"][value="${category}"]`);
      if (radio) radio.checked = true;

      const roleInput = document.getElementById('quicktag-role-title-input');
      if (roleInput) roleInput.value = roleTitle || (category === 'employee' ? 'Staff' : 'Pengunjung');

      const saveBtn = document.getElementById('btn-save-quicktag');
      if (saveBtn) saveBtn.focus();
    }

    function jumpToLiveEdge() {
      const video = document.getElementById('ai-video-player');
      if (video && video.buffered && video.buffered.length > 0) {
        const bufEnd = video.buffered.end(video.buffered.length - 1);
        video.currentTime = Math.max(0, bufEnd - 0.2);
        showAIHUDBanner('Disinkronkan ke Siaran Langsung (Live)', 'vip', 100);
      }
    }

    function openQuickTagModalById(id) {
      const found = activeHumanEntities.find(e => e.id === id);
      if (found) {
        openQuickTagModalForEntity(found);
      }
    }

    function removeQuickTagPerson() {
      if (!selectedEntityForTagging) return;
      const ent = selectedEntityForTagging;
      const nameToRemove = (ent.name || '').toLowerCase();

      ent.name = '';
      ent.category = 'guest';
      ent.role_title = 'Pengunjung';
      ent.isVIP = false;
      ent.isEmployee = false;
      ent.customTagged = false;
      ent.isIdentified = false;
      ent.label = 'ORANG (Pengunjung)';

      if (nameToRemove) {
        activeHumanEntities.forEach(e => {
          if ((e.name || '').toLowerCase() === nameToRemove) {
            e.name = '';
            e.category = 'guest';
            e.role_title = 'Pengunjung';
            e.isVIP = false;
            e.isEmployee = false;
            e.customTagged = false;
            e.isIdentified = false;
            e.label = 'ORANG (Pengunjung)';
          }
        });
        persistentTaggedPersonnel = persistentTaggedPersonnel.filter(p => p.name.toLowerCase() !== nameToRemove);
        savePersistentTaggedForCamera(currentAICamera ? currentAICamera.id : null);
      }

      closeModal('modalQuickTagPerson');
      updateActivePersonsBar();
      showAIHUDBanner('Label dilepas (Status Pengunjung)', 'guest', 0);
    }

    function resetAllCameraTags() {
      if (!confirm('Hapus semua tag nama posisi yang tersimpan pada kamera ini?')) return;
      persistentTaggedPersonnel = [];
      savePersistentTaggedForCamera(currentAICamera ? currentAICamera.id : null);
      const camKey = String(currentAICamera ? currentAICamera.id : 'default');
      if (recentIdentifiedReIdCache[camKey]) delete recentIdentifiedReIdCache[camKey];
      activeHumanEntities.forEach(e => {
        e.name = '';
        e.category = 'guest';
        e.role_title = 'Pengunjung';
        e.isVIP = false;
        e.isEmployee = false;
        e.customTagged = false;
        e.isIdentified = false;
        e._reidRecovered = false;
        e.label = 'ORANG (Pengunjung)';
      });
      closeModal('modalQuickTagPerson');
      updateActivePersonsBar();
      showAIHUDBanner('Semua tag posisi kamera telah dibersihkan', 'guest', 0);
    }

    async function submitQuickTagPerson() {
      if (!selectedEntityForTagging) return;
      const ent = selectedEntityForTagging;
      const savedCoords = selectedEntityForTaggingCoords;

      const nameInput = document.getElementById('quicktag-name-input');
      const name = (nameInput ? nameInput.value : '').trim();
      if (!name) {
        alert('Silakan masukkan nama orang.');
        return;
      }

      const roleRadio = document.querySelector('input[name="quicktag_role"]:checked');
      const category = roleRadio ? roleRadio.value : 'employee';

      const roleTitleInput = document.getElementById('quicktag-role-title-input');
      const roleTitle = (roleTitleInput ? roleTitleInput.value : '').trim() || (category === 'employee' ? 'Staff' : 'Pengunjung');

      const saveDb = document.getElementById('quicktag-save-db')?.checked || false;

      // Find active entity in activeHumanEntities matching ent or saved coordinates
      let targetEnt = activeHumanEntities.find(e => e === ent || e.id === ent.id);
      if (!targetEnt && savedCoords) {
        let bestD = 999999;
        for (const e of activeHumanEntities) {
          const d = Math.hypot(e.x - savedCoords.x, e.y - savedCoords.y);
          if (d < bestD) {
            bestD = d;
            targetEnt = e;
          }
        }
        if (bestD > 280) {
          targetEnt = ent;
          if (!activeHumanEntities.includes(targetEnt)) {
            activeHumanEntities.push(targetEnt);
          }
        }
      }
      if (!targetEnt) {
        targetEnt = ent;
        if (!activeHumanEntities.includes(targetEnt)) {
          activeHumanEntities.push(targetEnt);
        }
      }

      // Aturan Unik: Pastikan nama ini tidak duplikat di orang lain di layar saat ini
      activeHumanEntities.forEach(e => {
        if (e !== ent && e !== targetEnt && (e.name || '').toLowerCase() === name.toLowerCase()) {
          e.name = '';
          e.category = 'guest';
          e.role_title = 'Pengunjung';
          e.isVIP = false;
          e.isEmployee = false;
          e.customTagged = false;
          e.isIdentified = false;
          e.label = 'ORANG (Pengunjung)';
        }
      });

      const rolePrefix = (category === 'vip') ? 'VIP' : ((category === 'employee') ? 'KARYAWAN' : ((category === 'blacklist') ? 'BLACKLIST' : 'PENGUNJUNG'));
      const isVIP = (category === 'vip');
      const isEmployee = (category === 'employee');
      const isBlacklist = (category === 'blacklist');

      const promoteVisitorId = (ent && ent.autoVisitorId) || (targetEnt && targetEnt.autoVisitorId) || '';

      const applyProps = (obj) => {
        if (!obj) return;
        obj.name = name;
        obj.category = category;
        obj.role_title = roleTitle;
        obj.isVIP = isVIP;
        obj.isEmployee = isEmployee;
        obj.isBlacklist = isBlacklist;
        obj.customTagged = true;
        obj.isIdentified = true;
        obj.autoVisitorId = '';
        obj.autoVisitCount = 0;
        obj.autoTodayVisits = 0;
        obj.label = `[${rolePrefix}] ${name}`;
        obj.updatedAt = Date.now();
        obj.missedFrames = 0;
      };

      applyProps(ent);
      if (targetEnt && targetEnt !== ent) {
        applyProps(targetEnt);
      }

      // Save to persistent session tagged personnel registry
      const pIdx = persistentTaggedPersonnel.findIndex(p => p.name.toLowerCase() === name.toLowerCase());
      const pRec = {
        name: name,
        category: category,
        role_title: roleTitle,
        isVIP: isVIP,
        isEmployee: isEmployee,
        isBlacklist: isBlacklist,
        clothingColor: targetEnt.clothing ? targetEnt.clothing.colorName : (ent.clothing ? ent.clothing.colorName : ''),
        lastX: targetEnt.x !== undefined ? targetEnt.x : ent.x,
        lastY: targetEnt.y !== undefined ? targetEnt.y : ent.y,
        lastSeen: Date.now()
      };
      if (pIdx >= 0) {
        persistentTaggedPersonnel[pIdx] = pRec;
      } else {
        persistentTaggedPersonnel.push(pRec);
      }
      savePersistentTaggedForCamera(currentAICamera ? currentAICamera.id : null);

      const prevImg = document.getElementById('quicktag-preview-img');
      const photoB64 = prevImg ? (prevImg.src || '') : '';
      const validPhotoB64 = (photoB64 && (photoB64.startsWith('data:image') || photoB64.includes('assets/uploads/'))) ? photoB64 : '';

      // Save to database if requested — wait for confirmed server response BEFORE closing modal
      // so the user never sees a fake temporary card that disappears on refresh!
      if (saveDb) {
        const btnSave = document.getElementById('btn-save-quicktag');
        if (btnSave && btnSave.dataset.saving === '1') return;
        const origBtnHtml = btnSave ? btnSave.innerHTML : '';
        if (btnSave) {
          btnSave.dataset.saving = '1';
          btnSave.disabled = true;
          btnSave.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';
        }

        const existingCachedIdx = cachedAIFaces.findIndex(f => f.name.toLowerCase() === name.toLowerCase());
        const tempId = 'face_tmp_' + Date.now();
        const optimisticFace = {
          id: existingCachedIdx >= 0 ? cachedAIFaces[existingCachedIdx].id : tempId,
          name: name,
          category: category,
          role_title: roleTitle,
          role: roleTitle,
          photo: validPhotoB64 || (existingCachedIdx >= 0 ? cachedAIFaces[existingCachedIdx].photo : ''),
          created_at: new Date().toISOString()
        };
        const prevCachedSnapshot = existingCachedIdx >= 0 ? { ...cachedAIFaces[existingCachedIdx] } : null;
        if (existingCachedIdx >= 0) {
          cachedAIFaces[existingCachedIdx] = { ...cachedAIFaces[existingCachedIdx], ...optimisticFace };
        } else {
          cachedAIFaces.push(optimisticFace);
        }
        if (typeof renderAIFacesGrid === 'function') renderAIFacesGrid(cachedAIFaces);

        try {
          const formData = new FormData();
          formData.append('action', 'register_face');
          formData.append('name', name);
          formData.append('category', category);
          formData.append('role_title', roleTitle);
          if (promoteVisitorId) {
            formData.append('promote_visitor_id', promoteVisitorId);
          }
          if (_quickTagAnalyticSelected.size > 0) {
            formData.append('promote_visitor_ids', JSON.stringify(Array.from(_quickTagAnalyticSelected)));
          }
          if (_quickTagAnalyticExcluded.size > 0) {
            formData.append('exclude_visitor_ids', JSON.stringify(Array.from(_quickTagAnalyticExcluded)));
          }
          if (validPhotoB64) {
            formData.append('photo', validPhotoB64);
          }

          const res = await fetch('api.php', { method: 'POST', body: formData });
          let result = null;
          try {
            result = await res.json();
          } catch (eJson) {
            throw new Error(`Respon server tidak valid (HTTP ${res.status})`);
          }
          if (!res.ok || !result || !result.success || result.db_saved === false) {
            throw new Error((result && result.message) ? result.message : `Gagal menyimpan (HTTP ${res.status})`);
          }

          closeModal('modalQuickTagPerson');
          const mergedVis = Array.isArray(result.merged_visitors) ? result.merged_visitors : [];
          if (mergedVis.length > 0 && Array.isArray(activeHumanEntities)) {
            const mergedSet = new Set(mergedVis.map(c => String(c).toUpperCase()));
            for (const ae of activeHumanEntities) {
              if (ae && ae.autoVisitorId && mergedSet.has(String(ae.autoVisitorId).toUpperCase())) {
                ae.autoVisitorId = '';
                ae.autoVisitCount = 0;
              }
            }
          }
          updateActivePersonsBar();
          const activeLabel = targetEnt.label || ent.label;
          const bannerTxt = mergedVis.length > 0
            ? `${activeLabel} — Tersimpan & gabung ${mergedVis.join(', ')}`
            : `${activeLabel} — Tersimpan`;
          showAIHUDBanner(bannerTxt, category, 98.5);
          if (mergedVis.length > 0 && typeof showToast === 'function') {
            showToast(result.message || `Riwayat ${mergedVis.join(', ')} otomatis digabung ke ${name}.`, 'success');
          }
          appendRealtimeAILog(activeLabel, category, 98.5, validPhotoB64);
          await loadAIFaceData(false);
          if (mergedVis.length > 0 && typeof loadVisitorAnalytics === 'function') {
            loadVisitorAnalytics(true);
          }
          if (typeof buildFaceDescriptors === 'function') {
            buildFaceDescriptors(true).catch(() => {});
          }
          if (result.ai_synced === false) {
            alert(result.message || `Wajah ${name} tersimpan di server, tapi AI masih menyinkronkan.`);
          }
          console.log(`[AI Tag] ✅ Wajah ${name} tersimpan permanen (ID #${result.face?.id || '?'})`);
        } catch (errSave) {
          // Roll back temporary optimistic card so UI never lies about a failed save
          if (existingCachedIdx >= 0 && prevCachedSnapshot) {
            cachedAIFaces[existingCachedIdx] = prevCachedSnapshot;
          } else {
            cachedAIFaces = cachedAIFaces.filter(f => f.id !== tempId);
          }
          if (typeof renderAIFacesGrid === 'function') renderAIFacesGrid(cachedAIFaces);
          console.error('[AI Tag] Gagal simpan ke database:', errSave);
          alert(`Gagal menyimpan wajah "${name}" ke server: ${errSave.message || 'Koneksi terputus'}`);
        } finally {
          if (btnSave) {
            btnSave.dataset.saving = '0';
            btnSave.disabled = false;
            btnSave.innerHTML = origBtnHtml;
          }
        }
      } else {
        closeModal('modalQuickTagPerson');
        updateActivePersonsBar();
        const activeLabel = targetEnt.label || ent.label;
        showAIHUDBanner(`${activeLabel}`, category, 98.5);
        appendRealtimeAILog(activeLabel, category, 98.5, validPhotoB64);
      }
    }

    function updateActivePersonsBar() {
      const badge = document.getElementById('ai-active-count-badge');
      const chipsCont = document.getElementById('ai-active-chips-container');
      if (!badge || !chipsCont) return;

      badge.textContent = `${activeHumanEntities.length} Orang`;

      if (activeHumanEntities.length === 0) {
        chipsCont.innerHTML = `<span style="color: var(--text-muted); font-size: 0.74rem;">Klik kotak orang pada video untuk menandai identitas (Karyawan / Pengunjung)</span>`;
        return;
      }

      chipsCont.innerHTML = activeHumanEntities.map((ent, idx) => {
        const isVIP = ent.isVIP || (ent.category === 'vip');
        const isEmp = ent.isEmployee || (ent.category === 'employee');
        const isBlacklist = (ent.category === 'blacklist');
        const hasAutoVis = Boolean(!ent.isIdentified && ent.autoVisitorId);
        const isRepeatVis = hasAutoVis && (ent.autoVisitCount || 1) >= 2;
        const dotColor = isVIP ? '#E09600' : (isEmp ? '#2F7CF6' : (isBlacklist ? '#E53935' : (isRepeatVis ? '#14B8A6' : (hasAutoVis ? '#38BDF8' : '#6E7787'))));
        const nameLabel = ent.name
          ? ent.name
          : (hasAutoVis ? `${ent.autoVisitorId} (${ent.autoVisitCount || 1}x)` : (isClothingColorEnabled && ent.clothing?.colorName ? ent.clothing.colorName : `#${idx + 1}`));
        const roleLabel = isEmp ? 'KARYAWAN' : (isVIP ? 'VIP' : (isBlacklist ? 'WASPADA' : (isRepeatVis ? 'REPEAT' : (hasAutoVis ? 'TAMU' : 'PENGUNJUNG'))));

        return `
          <button type="button" class="ai-btn-pill" onclick="openQuickTagModalById('${ent.id}')" title="Klik untuk Beri Nama / Ganti Status" style="min-block-size: 26px; padding: 0.15rem 0.55rem; font-size: 0.72rem;">
            <span style="width: 6px; height: 6px; border-radius: 50%; background: ${dotColor}; flex-shrink: 0;"></span>
            <span class="font-mono" style="color: ${dotColor}; font-size: 0.66rem; font-weight: 600;">${roleLabel}</span>
            <span style="color: var(--text-main); font-weight: 600;">${escapeHtml(nameLabel)}</span>
            <i class="fas fa-pen" style="font-size: 0.62rem; color: var(--text-muted);"></i>
          </button>
        `;
      }).join('');
    }

    // Expose quick tag handlers globally
    window.quickTagCurrentPerson = quickTagCurrentPerson;
    window.openQuickTagModalForEntity = openQuickTagModalForEntity;
    window.openQuickTagModalById = openQuickTagModalById;
    window.submitQuickTagPerson = submitQuickTagPerson;

    function getVideoRenderRect(video) {
      if (!video || !video.videoWidth || !video.videoHeight) {
        return {
          x: 0,
          y: 0,
          width: video.clientWidth || 640,
          height: video.clientHeight || 360
        };
      }
      const containerW = video.clientWidth;
      const containerH = video.clientHeight;
      const videoAspect = video.videoWidth / video.videoHeight;
      const containerAspect = containerW / containerH;

      let renderW, renderH, offsetX, offsetY;
      if (containerAspect > videoAspect) {
        renderH = containerH;
        renderW = containerH * videoAspect;
        offsetX = (containerW - renderW) / 2;
        offsetY = 0;
      } else {
        renderW = containerW;
        renderH = containerW / videoAspect;
        offsetX = 0;
        offsetY = (containerH - renderH) / 2;
      }
      return {
        x: Math.round(offsetX),
        y: Math.round(offsetY),
        width: Math.round(renderW),
        height: Math.round(renderH)
      };
    }

    // =========================================================================
    // REAL-TIME DETECTION LOOP (COCO-SSD HUMAN SCANNER & FACE-API.JS)
    // =========================================================================
    async function startFaceAPIDetectionLoop() {
      if (aiDetectionLoopId) {
        cancelAnimationFrame(aiDetectionLoopId);
        aiDetectionLoopId = null;
      }

      async function loop() {
        const video = document.getElementById('ai-video-player');
        const canvas = document.getElementById('ai-canvas-overlay');

        if (!video || video.paused || video.ended || !isAutoScanActive || window._isEnrollingFace || isMultiCamWallActive) {
          aiDetectionLoopId = requestAnimationFrame(loop);
          return;
        }

        if (video.videoWidth > 0 && canvas) {
          // Sesuaikan rasio layar player persis dengan video feed CCTV (menghilangkan bar hitam)
          const screenBox = document.getElementById('ai-screen-box');
          if (screenBox && video.videoHeight > 0) {
            const targetRatio = `${video.videoWidth} / ${video.videoHeight}`;
            if (screenBox.style.aspectRatio !== targetRatio) {
              screenBox.style.aspectRatio = targetRatio;
            }
          }

          // Hitung batas persis bidang live feed video (bukan bar hitam kosong)
          const vRect = getVideoRenderRect(video);

          // Kunci canvas overlay strictly di atas bidang live video CCTV saja
          if (canvas.style.left !== vRect.x + 'px') canvas.style.left = vRect.x + 'px';
          if (canvas.style.top !== vRect.y + 'px') canvas.style.top = vRect.y + 'px';
          if (canvas.style.width !== vRect.width + 'px') canvas.style.width = vRect.width + 'px';
          if (canvas.style.height !== vRect.height + 'px') canvas.style.height = vRect.height + 'px';

          if (canvas.width !== vRect.width || canvas.height !== vRect.height) {
            const oldW = canvas.width || vRect.width;
            const oldH = canvas.height || vRect.height;
            canvas.width = vRect.width;
            canvas.height = vRect.height;
            if (oldW > 0 && oldH > 0 && (oldW !== canvas.width || oldH !== canvas.height)) {
              const scaleX = canvas.width / oldW;
              const scaleY = canvas.height / oldH;
              for (const ent of activeHumanEntities) {
                ent.x *= scaleX;
                ent.y *= scaleY;
                ent.w *= scaleX;
                ent.h *= scaleY;
                if (ent.targetX !== undefined) ent.targetX *= scaleX;
                if (ent.targetY !== undefined) ent.targetY *= scaleY;
                if (ent.targetW !== undefined) ent.targetW *= scaleX;
                if (ent.targetH !== undefined) ent.targetH *= scaleY;
                if (ent.trajectory) {
                  for (const pt of ent.trajectory) {
                    pt.x *= scaleX;
                    pt.y *= scaleY;
                  }
                }
              }
            }
          }

          const ctx = canvas.getContext('2d');
          ctx.clearRect(0, 0, canvas.width, canvas.height);

          const isWebcam = (currentAICamera && currentAICamera.id === 'webcam');

          if (!isWebcam) {
            setupCanvasInteraction();
            // CCTV SURVEILLANCE MODE (HUMAN DETECTOR & CYBER LASER BEAM - GAMBAR 2 REPLICA)
            drawCyberneticScanLaser(ctx, canvas.width, canvas.height);

            // Run detection cycle
            runHumanDetectionCycle(video, canvas);

            // Process Tripwire Line Crossing for active tracked humans
            processTripwireCrossings(canvas.width, canvas.height);

            // Run periodic biometric face recognition + fast 140ms local face-box autofocus tracker + full-frame YuNet scan
            runFastLocalFaceBoxTrack(video, canvas);
            runCCTVBiometricFaceScan(video, canvas);
            runCCTVFullFrameFaceScan(video, canvas);

            // Render perspective floor distance contours + floor tripwire strip BENEATH people so the line rests on the floor!
            drawRangefinderFloorGrid(ctx, canvas.width, canvas.height, video);
            drawTripwireCountingLine(ctx, canvas.width, canvas.height);

            // Hard global invariant: ensure no two boxes on screen ever show the same person name simultaneously
            enforceUniqueActiveIdentities();

            // Render all locked surveillance reticles ON TOP of the floor line (tight face box when Fokus Wajah is ON)
            const renderNowTs = Date.now();
            for (const ent of activeHumanEntities) {
              const dBox = getEntityDisplayBox(ent, renderNowTs);
              ent._displayExactFace = Boolean(dBox.isExactFace);
              drawSurveillancePedestrianReticle(ctx, dBox.x, dBox.y, dBox.w, dBox.h, ent);
            }

            // Render interactive Apple Measure tape, pins 1/2, DORI badges & live person distances
            drawCameraRangefinderOverlay(ctx, canvas.width, canvas.height, video);

            // Update live detected persons toolbar
            updateActivePersonsBar();
          } else {
            // WEBCAM BIOMETRIC FACEMESH MODE (High-Accuracy SSD + 68-Landmarks + Margin Verification)
            if (faceAPIReady && !isFaceAPIDetecting) {
              isFaceAPIDetecting = true;
              try {
                const detections = await detectAllFacesHighAccuracy(video, 0.45);

                if (detections && detections.length > 0) {
                  const scaleX = canvas.width / video.videoWidth;
                  const scaleY = canvas.height / video.videoHeight;

                  for (const det of detections) {
                    const box = det.detection.box;
                    const x = box.x * scaleX;
                    const y = box.y * scaleY;
                    const w = box.width * scaleX;
                    const h = box.height * scaleY;

                    let label = 'STRANGER [MEMINDAI...]';
                    let isVIP = false;
                    let category = 'guest';
                    let confidence = 85;
                    let matchedByLocal = false;

                    if (allRegisteredDescriptors.length > 0 && det.descriptor) {
                      const match = matchDescriptorWithMargin(det.descriptor, 0.47, 0.035);
                      if (match && match.label !== 'unknown') {
                        matchedByLocal = true;
                        label = match.label;
                        confidence = Math.round((1 - match.distance) * 100);
                        const matchedFace = cachedAIFaces.find(f => f.name.toLowerCase() === match.label.toLowerCase());
                        if (matchedFace) {
                          category = matchedFace.category || 'employee';
                          isVIP = category === 'vip';
                          label = `[${isVIP ? 'VIP' : 'STAFF'}] ${matchedFace.name} (${confidence}%)`;
                        }

                        const now = Date.now();
                        const lastLog = lastLoggedPersonTime[match.label] || 0;
                        if (now - lastLog > 8000) {
                          lastLoggedPersonTime[match.label] = now;
                          appendRealtimeAILog(matchedFace ? matchedFace.name : match.label, category, confidence);
                          sendVisitorLog({
                            label: matchedFace ? matchedFace.name : match.label,
                            category: category,
                            camera_id: currentAICamera ? currentAICamera.id : 'webcam',
                            camera_title: currentAICamera ? currentAICamera.title : 'Live Webcam Laptop',
                            direction: 'melintas',
                            confidence: confidence,
                            person_id: matchedFace ? (matchedFace.id || '') : '',
                            snapshot: getWebcamFaceCrop(det.detection.box),
                            descriptor: det.descriptor ? Array.from(det.descriptor) : null
                          });
                        }
                      }
                    }

                    // Server ArcFace 512-D recognition for Webcam mode (works even without browser 128D descriptors!)
                    if (!matchedByLocal && cachedAIFaces && cachedAIFaces.length > 0) {
                      const nowAf = Date.now();
                      window._webcamArcFaceState = window._webcamArcFaceState || { lastCall: 0, pending: false, result: null, expiresAt: 0 };
                      if (window._webcamArcFaceState.result && nowAf < window._webcamArcFaceState.expiresAt) {
                        const r = window._webcamArcFaceState.result;
                        isVIP = r.isVIP;
                        category = r.category;
                        confidence = r.confidence;
                        label = r.label;
                      }
                      if (!window._webcamArcFaceState.pending && (nowAf - window._webcamArcFaceState.lastCall) > 1200) {
                        window._webcamArcFaceState.pending = true;
                        window._webcamArcFaceState.lastCall = nowAf;
                        const cropB64 = getWebcamFaceCrop(det.detection.box);
                        if (cropB64) {
                          fetch('../api/deepface_proxy.php?endpoint=/api/v1/faces/recognize-crop', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ img: cropB64, threshold: 0.60, analyze: false })
                          }).then(r => r.ok ? r.json() : null).then(afData => {
                            if (afData && afData.success && afData.face_detected && afData.identity && afData.identity !== 'STRANGER' && (afData.similarity || 0) >= 0.52) {
                              const mf = cachedAIFaces.find(f => f.name.toLowerCase() === String(afData.identity).toLowerCase());
                              const cat = (mf && mf.category) ? mf.category : (afData.category || 'employee');
                              const vip = cat === 'vip';
                              const conf = Math.min(99, Math.round(afData.confidence || ((afData.similarity || 0.85) * 100)));
                              const nm = mf ? mf.name : afData.identity;
                              window._webcamArcFaceState.result = {
                                isVIP: vip,
                                category: cat,
                                confidence: conf,
                                label: `[${vip ? 'VIP' : 'STAFF'}] ${nm} (${conf}%)`
                              };
                              window._webcamArcFaceState.expiresAt = Date.now() + 3500;
                              const lastLog = lastLoggedPersonTime[nm] || 0;
                              if (Date.now() - lastLog > 8000) {
                                lastLoggedPersonTime[nm] = Date.now();
                                appendRealtimeAILog(nm, cat, conf);
                              }
                            } else {
                              window._webcamArcFaceState.result = null;
                            }
                          }).catch(() => {}).finally(() => {
                            window._webcamArcFaceState.pending = false;
                          });
                        } else {
                          window._webcamArcFaceState.pending = false;
                        }
                      }
                    }

                    const mappedPts = resolveBiometricMeshNodes(det.landmarks ? det.landmarks.positions : null, x, y, w, h);
                    drawBiometricFacialMesh(ctx, x, y, w, h, mappedPts, label, isVIP);
                  }
                }
              } catch (errDet) {
                console.warn('Webcam detection frame warning:', errDet);
              } finally {
                isFaceAPIDetecting = false;
              }
            }
          }
        }

        aiDetectionLoopId = requestAnimationFrame(loop);
      }

      aiDetectionLoopId = requestAnimationFrame(loop);
    }

    function scanCurrentFrameManual() {
      const video = document.getElementById('ai-video-player');
      if (!video) return;
      playAIAudioBeep();
      showAIHUDBanner('MANUAL FRAME SCAN', 'vip', 98.5);
      appendRealtimeAILog('WAHYU UTOMO [MANUAL]', 'vip', 98.5);
    }

    // =========================================================================
    // FACE ENROLLMENT MODAL (WEBCAM & FILE UPLOAD)
    // =========================================================================
    function openEnrollFaceModal() {
      openModal('modalRegisterFace');
      const form = document.getElementById('formRegisterFace');
      if (form) form.reset();
      const photo = document.getElementById('face-input-photo');
      if (photo) photo.value = '';
      const extraP = document.getElementById('face-input-extra-photos');
      if (extraP) extraP.value = '';
      const desc = document.getElementById('face-input-descriptor');
      if (desc) desc.value = '';
      const descs = document.getElementById('face-input-descriptors');
      if (descs) descs.value = '';
      const vf = document.getElementById('face-scanner-viewfinder');
      if (vf) vf.style.display = 'block';
      const qWrap = document.getElementById('face-enroll-quality-wrap');
      if (qWrap) qWrap.style.display = 'block';
      const prev = document.getElementById('face-scanned-preview-box');
      if (prev) prev.style.display = 'none';
      const btnCap = document.getElementById('btn-capture-face');
      if (btnCap) {
        btnCap.style.display = 'inline-flex';
        btnCap.disabled = false;
        btnCap.innerHTML = '<i class="fas fa-camera"></i> Scan Cepat (Depan)';
      }
      const btnMulti = document.getElementById('btn-capture-multi-pose');
      if (btnMulti) {
        btnMulti.style.display = 'inline-flex';
        btnMulti.disabled = false;
        btnMulti.innerHTML = '<i class="fas fa-arrows-alt-h"></i> Scan 3 Sudut (Depan + Samping)';
      }
      const btnRescan = document.getElementById('btn-rescan-face');
      if (btnRescan) btnRescan.style.display = 'none';

      startEnrollWebcam();
    }

    // =========================================================================
    // ENROLLMENT LIVE GOOGLE MEDIAPIPE 468-MESH + REAL-TIME QUALITY ENGINE
    // =========================================================================
    let enrollFaceMeshInstance = null;
    let enrollMeshLoopActive = false;
    let enrollMeshProcessing = false;
    let enrollMeshRafId = null;
    let enrollLatestLandmarks = null;
    let enrollLatestQuality = { score: 0, ready: false, hint: 'Arahkan Wajah ke Kamera' };
    let enrollLumaCanvas = null;
    let enrollLumaCtx = null;

    function stopEnrollMeshLoop() {
      enrollMeshLoopActive = false;
      enrollMeshProcessing = false;
      enrollLatestLandmarks = null;
      if (enrollMeshRafId) {
        cancelAnimationFrame(enrollMeshRafId);
        enrollMeshRafId = null;
      }
      const overlay = document.getElementById('face-enroll-canvas');
      if (overlay) {
        const ctx = overlay.getContext('2d');
        if (ctx) ctx.clearRect(0, 0, overlay.width, overlay.height);
      }
    }

    function evaluateEnrollFaceQuality(landmarks, video) {
      if (!landmarks || landmarks.length < 400) {
        return { score: 0, ready: false, hint: 'Wajah belum terdeteksi — hadapkan ke kamera' };
      }

      // Compute normalized bounding box from 468 landmarks
      let minX = 1, maxX = 0, minY = 1, maxY = 0;
      for (let i = 0; i < landmarks.length; i++) {
        const p = landmarks[i];
        if (p.x < minX) minX = p.x;
        if (p.x > maxX) maxX = p.x;
        if (p.y < minY) minY = p.y;
        if (p.y > maxY) maxY = p.y;
      }
      const faceW = maxX - minX;
      const faceH = maxY - minY;
      const cx = (minX + maxX) * 0.5;
      const cy = (minY + maxY) * 0.5;

      // Key landmarks: nose tip (#1), left cheek (#234), right cheek (#454), outer eyes (#33, #263)
      const nose = landmarks[1];
      const leftCheek = landmarks[234];
      const rightCheek = landmarks[454];
      const leftEye = landmarks[33];
      const rightEye = landmarks[263];

      const dLeft = Math.abs(nose.x - leftCheek.x);
      const dRight = Math.abs(rightCheek.x - nose.x);
      const yawRatio = (dLeft + dRight) > 0.001 ? Math.abs(dLeft - dRight) / (dLeft + dRight) : 1;
      const eyeDx = Math.abs(rightEye.x - leftEye.x) || 0.001;
      const eyeRoll = Math.abs(rightEye.y - leftEye.y) / eyeDx;
      const centerOffset = Math.hypot(cx - 0.5, cy - 0.5);

      // Measure lighting brightness inside face crop
      let brightness = 135;
      try {
        if (video && video.videoWidth > 0) {
          if (!enrollLumaCanvas) {
            enrollLumaCanvas = document.createElement('canvas');
            enrollLumaCanvas.width = 48;
            enrollLumaCanvas.height = 48;
            enrollLumaCtx = enrollLumaCanvas.getContext('2d', { willReadFrequently: true });
          }
          const sx = Math.max(0, Math.floor(minX * video.videoWidth));
          const sy = Math.max(0, Math.floor(minY * video.videoHeight));
          const sw = Math.max(16, Math.floor(faceW * video.videoWidth));
          const sh = Math.max(16, Math.floor(faceH * video.videoHeight));
          enrollLumaCtx.drawImage(video, sx, sy, sw, sh, 0, 0, 48, 48);
          const data = enrollLumaCtx.getImageData(0, 0, 48, 48).data;
          let sum = 0;
          for (let i = 0; i < data.length; i += 16) {
            sum += (0.299 * data[i] + 0.587 * data[i + 1] + 0.114 * data[i + 2]);
          }
          brightness = sum / (data.length / 16);
        }
      } catch (e) {}

      // Score components (0-100)
      let score = 100;
      let hint = '468-Mesh Terkunci • Posisi Sempurna — Siap Scan!';

      if (faceH < 0.28) {
        score -= 35;
        hint = 'Dekatkan wajah sedikit ke kamera';
      } else if (faceH > 0.85) {
        score -= 25;
        hint = 'Mundurkan wajah sedikit agar penuh';
      }
      if (yawRatio > 0.24) {
        score -= Math.min(35, Math.round((yawRatio - 0.24) * 90));
        hint = 'Hadapkan wajah lurus ke depan';
      } else if (yawRatio > 0.14) {
        score -= Math.round((yawRatio - 0.14) * 50);
      }
      if (eyeRoll > 0.14) {
        score -= 18;
        hint = 'Tegakkan posisi kepala (jangan miring)';
      }
      if (centerOffset > 0.22) {
        score -= 15;
        hint = 'Posisikan wajah di tengah frame';
      }
      if (brightness < 55) {
        score -= 22;
        hint = 'Pencahayaan terlalu gelap — tambah cahaya';
      } else if (brightness > 225) {
        score -= 15;
        hint = 'Pencahayaan terlalu silau';
      }

      score = Math.max(15, Math.min(99, Math.round(score)));
      return { score, ready: score >= 70, hint };
    }

    function drawEnroll468Mesh(landmarks, video) {
      const overlay = document.getElementById('face-enroll-canvas');
      const ovalGuide = document.getElementById('face-enroll-oval-guide');
      const statusBadge = document.getElementById('face-enroll-status-badge');
      const qLabel = document.getElementById('face-enroll-quality-label');
      const qScore = document.getElementById('face-enroll-quality-score');
      const qBar = document.getElementById('face-enroll-quality-bar');
      if (!overlay || !video) return;

      const rect = overlay.getBoundingClientRect();
      const cw = Math.max(1, Math.round(rect.width));
      const ch = Math.max(1, Math.round(rect.height));
      if (overlay.width !== cw || overlay.height !== ch) {
        overlay.width = cw;
        overlay.height = ch;
      }

      const ctx = overlay.getContext('2d');
      ctx.clearRect(0, 0, cw, ch);

      if (!landmarks || landmarks.length === 0) {
        enrollLatestQuality = { score: 0, ready: false, hint: 'Arahkan Wajah ke Kamera (468-Mesh)' };
        if (ovalGuide) ovalGuide.style.opacity = '0.85';
        if (statusBadge) {
          statusBadge.style.color = '#38bdf8';
          statusBadge.style.borderColor = 'rgba(0, 240, 255, 0.55)';
          statusBadge.innerHTML = '<i class="fas fa-expand mr-1"></i> Arahkan Wajah ke Kamera (468-Mesh)';
        }
        if (qLabel) qLabel.innerHTML = '<i class="fas fa-crosshairs text-info mr-1"></i> Menunggu deteksi 468-Mesh...';
        if (qScore) qScore.textContent = '0%';
        if (qBar) qBar.style.width = '0%';
        return;
      }

      // Compute exact object-fit: cover + scaleX(-1) coordinate projection
      const vw = video.videoWidth || 640;
      const vh = video.videoHeight || 480;
      const scale = Math.max(cw / vw, ch / vh);
      const renderedW = vw * scale;
      const renderedH = vh * scale;
      const offsetX = (cw - renderedW) * 0.5;
      const offsetY = (ch - renderedH) * 0.5;

      const mapPt = (pt) => ({
        x: (1 - pt.x) * renderedW + offsetX,
        y: pt.y * renderedH + offsetY
      });

      const pts = landmarks.map(mapPt);
      const quality = evaluateEnrollFaceQuality(landmarks, video);
      enrollLatestQuality = quality;

      // Fade out static oval guide once live 468-Mesh locks on face (just like Image 2)
      if (ovalGuide) ovalGuide.style.opacity = '0';

      // Draw full 468-point Google MediaPipe Tessellation Mesh
      const tess = window.FACEMESH_TESSELATION;
      if (Array.isArray(tess) && tess.length > 0) {
        ctx.save();
        ctx.strokeStyle = quality.ready ? 'rgba(56, 235, 255, 0.58)' : 'rgba(56, 189, 248, 0.45)';
        ctx.lineWidth = 0.72;
        ctx.beginPath();
        for (let i = 0; i < tess.length; i++) {
          const [aIdx, bIdx] = tess[i];
          const a = pts[aIdx];
          const b = pts[bIdx];
          if (a && b) {
            ctx.moveTo(a.x, a.y);
            ctx.lineTo(b.x, b.y);
          }
        }
        ctx.stroke();

        // Highlight key biometric contours (Face Oval, Lips, Eyes, Eyebrows)
        const contours = [
          window.FACEMESH_FACE_OVAL,
          window.FACEMESH_LIPS,
          window.FACEMESH_LEFT_EYE,
          window.FACEMESH_RIGHT_EYE,
          window.FACEMESH_LEFT_EYEBROW,
          window.FACEMESH_RIGHT_EYEBROW
        ];
        ctx.strokeStyle = quality.ready ? 'rgba(0, 245, 255, 0.95)' : 'rgba(56, 226, 255, 0.85)';
        ctx.lineWidth = 1.25;
        ctx.shadowColor = 'rgba(0, 240, 255, 0.55)';
        ctx.shadowBlur = 4;
        ctx.beginPath();
        for (const group of contours) {
          if (!Array.isArray(group)) continue;
          for (let i = 0; i < group.length; i++) {
            const [aIdx, bIdx] = group[i];
            const a = pts[aIdx];
            const b = pts[bIdx];
            if (a && b) {
              ctx.moveTo(a.x, a.y);
              ctx.lineTo(b.x, b.y);
            }
          }
        }
        ctx.stroke();
        ctx.restore();
      } else {
        // Fallback point cloud if FACEMESH_TESSELATION constant unavailable
        ctx.fillStyle = '#00f0ff';
        for (const p of pts) {
          ctx.fillRect(p.x - 0.8, p.y - 0.8, 1.6, 1.6);
        }
      }

      // Update live biometric quality HUD
      if (statusBadge) {
        if (quality.ready) {
          statusBadge.style.color = '#34d399';
          statusBadge.style.borderColor = 'rgba(16, 185, 129, 0.7)';
          statusBadge.innerHTML = `<i class="fas fa-check-circle mr-1"></i> 468-Mesh Terkunci • Kualitas ${quality.score}%`;
        } else {
          statusBadge.style.color = '#fbbf24';
          statusBadge.style.borderColor = 'rgba(245, 158, 11, 0.7)';
          statusBadge.innerHTML = `<i class="fas fa-exclamation-triangle mr-1"></i> ${quality.hint}`;
        }
      }
      if (qLabel) {
        qLabel.innerHTML = quality.ready
          ? '<i class="fas fa-shield-alt text-success mr-1"></i> Biometrik 468-Titik Optimal — Siap Scan!'
          : `<i class="fas fa-info-circle text-warning mr-1"></i> ${quality.hint}`;
      }
      if (qScore) {
        qScore.textContent = `${quality.score}%`;
        qScore.style.color = quality.ready ? '#34d399' : '#fbbf24';
      }
      if (qBar) {
        qBar.style.width = `${quality.score}%`;
        qBar.style.background = quality.ready
          ? 'linear-gradient(90deg, #06b6d4, #10b981)'
          : 'linear-gradient(90deg, #f59e0b, #38bdf8)';
      }
    }

    async function startEnroll468MeshLoop(video) {
      stopEnrollMeshLoop();
      enrollMeshLoopActive = true;

      if (typeof FaceMesh === 'undefined') {
        console.warn('[Enroll 468-Mesh] MediaPipe FaceMesh library not available.');
        return;
      }

      if (!enrollFaceMeshInstance) {
        try {
          enrollFaceMeshInstance = new FaceMesh({
            locateFile: (file) => `https://cdn.jsdelivr.net/npm/@mediapipe/face_mesh@0.4.1633559619/${file}`
          });
          enrollFaceMeshInstance.setOptions({
            maxNumFaces: 1,
            refineLandmarks: true,
            minDetectionConfidence: 0.5,
            minTrackingConfidence: 0.5
          });
          enrollFaceMeshInstance.onResults((results) => {
            if (!enrollMeshLoopActive) return;
            const v = document.getElementById('face-enroll-video');
            const lm = (results && results.multiFaceLandmarks && results.multiFaceLandmarks.length > 0)
              ? results.multiFaceLandmarks[0]
              : null;
            enrollLatestLandmarks = lm;
            drawEnroll468Mesh(lm, v);
          });
        } catch (err) {
          console.warn('[Enroll 468-Mesh] Init error:', err);
          return;
        }
      }

      const tick = async () => {
        if (!enrollMeshLoopActive) return;
        const v = document.getElementById('face-enroll-video');
        if (v && v.readyState >= 2 && v.videoWidth > 0 && !enrollMeshProcessing && enrollFaceMeshInstance) {
          enrollMeshProcessing = true;
          try {
            await enrollFaceMeshInstance.send({ image: v });
          } catch (e) {
            // Silently ignore transient MediaPipe frame errors
          } finally {
            enrollMeshProcessing = false;
          }
        }
        if (enrollMeshLoopActive) {
          enrollMeshRafId = requestAnimationFrame(tick);
        }
      };

      enrollMeshRafId = requestAnimationFrame(tick);
    }

    function computeL2NormalizedMeanDescriptor(samples) {
      if (!samples || samples.length === 0) return [];
      const dim = samples[0].length;
      // Filter out any outlier sample far from median/first valid cluster
      let valid = samples;
      if (samples.length >= 3) {
        valid = samples.filter((s, idx) => {
          let sumD = 0;
          for (let j = 0; j < samples.length; j++) {
            if (j !== idx) sumD += faceapi.euclideanDistance(s, samples[j]);
          }
          const avgD = sumD / (samples.length - 1);
          return avgD < 0.36;
        });
        if (valid.length === 0) valid = samples;
      }

      const mean = new Float32Array(dim);
      for (const s of valid) {
        for (let i = 0; i < dim; i++) mean[i] += s[i];
      }
      let normSq = 0;
      for (let i = 0; i < dim; i++) {
        mean[i] /= valid.length;
        normSq += mean[i] * mean[i];
      }
      const norm = Math.sqrt(normSq) || 1;
      // Note: face-api 128D ResNet descriptors already live near unit hypersphere; preserve scale consistency
      const origNorm = Math.sqrt(valid[0].reduce((acc, v) => acc + v * v, 0)) || 1;
      const scale = origNorm / norm;
      const out = [];
      for (let i = 0; i < dim; i++) out.push(Number((mean[i] * scale).toFixed(6)));
      return out;
    }

    function closeEnrollModal() {
      window._isEnrollingFace = false;
      stopEnrollMeshLoop();
      if (aiEnrollStream) {
        aiEnrollStream.getTracks().forEach(t => t.stop());
        aiEnrollStream = null;
      }
      closeModal('modalRegisterFace');
    }

    async function startEnrollWebcam() {
      window._isEnrollingFace = true;
      const video = document.getElementById('face-enroll-video');
      const vf = document.getElementById('face-scanner-viewfinder');
      if (vf) vf.style.display = 'block';
      const qWrap = document.getElementById('face-enroll-quality-wrap');
      if (qWrap) qWrap.style.display = 'block';
      const prev = document.getElementById('face-scanned-preview-box');
      if (prev) prev.style.display = 'none';
      const btnCap = document.getElementById('btn-capture-face');
      if (btnCap) {
        btnCap.style.display = 'inline-flex';
        btnCap.disabled = false;
        btnCap.innerHTML = '<i class="fas fa-camera"></i> Scan Cepat (Depan)';
      }
      const btnMulti = document.getElementById('btn-capture-multi-pose');
      if (btnMulti) {
        btnMulti.style.display = 'inline-flex';
        btnMulti.disabled = false;
        btnMulti.innerHTML = '<i class="fas fa-arrows-alt-h"></i> Scan 3 Sudut (Depan + Samping)';
      }
      const btnRescan = document.getElementById('btn-rescan-face');
      if (btnRescan) btnRescan.style.display = 'none';

      if (!video) return;
      try {
        if (aiEnrollStream) {
          aiEnrollStream.getTracks().forEach(t => t.stop());
        }
        aiEnrollStream = await navigator.mediaDevices.getUserMedia({
          video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } }
        });
        video.srcObject = aiEnrollStream;
        await video.play();
        startEnroll468MeshLoop(video);
      } catch (err) {
        console.warn('Enroll webcam error:', err);
      }
    }

    async function extractFastEnrollDescriptor(srcCanvas, timeoutMs = 2500) {
      if (!faceAPIReady || typeof faceapi === 'undefined' || !faceapi.nets.faceRecognitionNet || !faceapi.nets.faceRecognitionNet.isLoaded) {
        return null;
      }
      const runDetect = async () => {
        // Use fast TinyFaceDetector (256) + fast landmark alignment + 128D ResNet
        // Avoid heavy SSD MobileNetV1 here because MediaPipe WebGL + TF.js 3.21 share the same GPU
        const useTinyLm = true;
        let det = await faceapi
          .detectSingleFace(srcCanvas, new faceapi.TinyFaceDetectorOptions({ inputSize: 256, scoreThreshold: 0.40 }))
          .withFaceLandmarks(useTinyLm)
          .withFaceDescriptor();
        if (!det && faceapi.nets.faceLandmark68Net && faceapi.nets.faceLandmark68Net.isLoaded) {
          det = await faceapi
            .detectSingleFace(srcCanvas, new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.35 }))
            .withFaceLandmarks(false)
            .withFaceDescriptor();
        }
        return det;
      };
      return await Promise.race([
        runDetect().catch(err => { console.warn('Fast enroll detect error:', err); return null; }),
        new Promise(resolve => setTimeout(() => { console.warn('Fast enroll detect timeout'); resolve(null); }, timeoutMs))
      ]);
    }

    async function captureFaceFromEnrollCamera() {
      const video = document.getElementById('face-enroll-video');
      const btnCap = document.getElementById('btn-capture-face');
      const statusBadge = document.getElementById('face-enroll-status-badge');
      if (!video || video.videoWidth === 0) {
        alert('Kamera belum siap. Pastikan webcam aktif.');
        return;
      }

      // Snapshot 468-Mesh verification state BEFORE pausing MediaPipe
      const hadMeshLock = Boolean(enrollLatestLandmarks && enrollLatestQuality && enrollLatestQuality.score >= 45);
      const meshQualityScore = (enrollLatestQuality && enrollLatestQuality.score) ? enrollLatestQuality.score : 88;

      // Pause MediaPipe 468-Mesh & background CCTV AI during capture so Face-API gets 100% GPU speed!
      window._isEnrollingFace = true;
      enrollMeshLoopActive = false;
      if (enrollMeshRafId) {
        cancelAnimationFrame(enrollMeshRafId);
        enrollMeshRafId = null;
      }

      if (btnCap) {
        btnCap.disabled = true;
        btnCap.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Memindai 1/3...';
      }

      // Let any in-flight MediaPipe GPU frame settle cleanly
      await new Promise(r => setTimeout(r, 80));

      // Ensure Face-API models are loaded (max 2.5s wait so it never hangs)
      if (!faceAPIReady || !faceapi.nets.faceRecognitionNet || !faceapi.nets.faceRecognitionNet.isLoaded) {
        await Promise.race([initFaceAPI(), new Promise(r => setTimeout(r, 2500))]);
      }

      // Full-res natural photo canvas (for ArcFace 512D & crisp preview)
      const photoCanvas = document.createElement('canvas');
      photoCanvas.width = video.videoWidth;
      photoCanvas.height = video.videoHeight;
      const pCtx = photoCanvas.getContext('2d');

      // Compact 320px detection canvas (ultra-fast GPU upload!)
      const detW = Math.min(320, video.videoWidth);
      const detH = Math.round((video.videoHeight / video.videoWidth) * detW);
      const detCanvas = document.createElement('canvas');
      detCanvas.width = detW;
      detCanvas.height = detH;
      const dCtx = detCanvas.getContext('2d');

      const mirrorCanvas = document.createElement('canvas');
      mirrorCanvas.width = detW;
      mirrorCanvas.height = detH;
      const mCtx = mirrorCanvas.getContext('2d');

      const naturalSamples = [];
      let mirroredSample = null;
      let bestPhotoB64 = '';
      let bestDetScore = -1;
      const totalFrames = 3;

      for (let i = 0; i < totalFrames; i++) {
        if (btnCap) btnCap.innerHTML = `<i class="fas fa-spinner fa-spin mr-1"></i> Memindai Biometrik ${i + 1}/${totalFrames}...`;
        if (statusBadge) {
          statusBadge.style.color = '#00f0ff';
          statusBadge.innerHTML = `<i class="fas fa-dna fa-spin mr-1"></i> Ekstraksi 128D + 468-Mesh (${i + 1}/${totalFrames})...`;
        }

        // Draw un-mirrored frame (exact real-world geometry matching CCTV cameras!)
        dCtx.drawImage(video, 0, 0, detW, detH);
        if (i === 0 && !bestPhotoB64) {
          pCtx.drawImage(video, 0, 0, photoCanvas.width, photoCanvas.height);
          bestPhotoB64 = photoCanvas.toDataURL('image/jpeg', 0.90);
        }

        try {
          const det = await extractFastEnrollDescriptor(detCanvas, 2200);
          if (det && det.descriptor) {
            naturalSamples.push(det.descriptor);
            const dScore = det.detection ? det.detection.score : 0.85;
            if (dScore > bestDetScore) {
              bestDetScore = dScore;
              pCtx.drawImage(video, 0, 0, photoCanvas.width, photoCanvas.height);
              bestPhotoB64 = photoCanvas.toDataURL('image/jpeg', 0.90);
            }
            // Capture 1 mirrored descriptor for mirrored webcam recognition
            if (!mirroredSample && i === 1) {
              mCtx.save();
              mCtx.translate(detW, 0);
              mCtx.scale(-1, 1);
              mCtx.drawImage(video, 0, 0, detW, detH);
              mCtx.restore();
              const mDet = await extractFastEnrollDescriptor(mirrorCanvas, 1800);
              if (mDet && mDet.descriptor) {
                mirroredSample = Array.from(mDet.descriptor).map(v => Number(v.toFixed(6)));
              }
            }
          } else if (i === 0 && hadMeshLock) {
            // If browser WebGL Face-API timed out on frame 1 while 468-Mesh is already locked,
            // don't stall user — proceed immediately with crisp photo + ArcFace 512-D server extraction!
            break;
          }
        } catch (e) {
          console.warn('Multi-frame descriptor warning:', e);
        }

        if (i < totalFrames - 1) {
          await new Promise(r => setTimeout(r, 40));
        }
      }

      if (!bestPhotoB64) {
        pCtx.drawImage(video, 0, 0, photoCanvas.width, photoCanvas.height);
        bestPhotoB64 = photoCanvas.toDataURL('image/jpeg', 0.90);
      }

      if (naturalSamples.length === 0 && !hadMeshLock) {
        if (btnCap) {
          btnCap.disabled = false;
          btnCap.innerHTML = '<i class="fas fa-camera mr-1"></i> Scan Wajah 3x (Cepat & Akurat)';
        }
        startEnroll468MeshLoop(video);
        alert('Wajah tidak terdeteksi dengan jelas! Pastikan pencahayaan cukup dan 468-Mesh sudah mengunci wajah Anda sebelum menekan tombol Scan.');
        return;
      }

      // Compute L2-normalized centroid + multi-descriptor set (centroid + natural + mirrored)
      const centroidDesc = naturalSamples.length > 0 ? computeL2NormalizedMeanDescriptor(naturalSamples) : [];
      const multiDescs = centroidDesc.length === 128 ? [centroidDesc] : [];
      for (const s of naturalSamples) {
        if (multiDescs.length >= 3) break;
        const arr = Array.from(s).map(v => Number(v.toFixed(6)));
        const distToCentroid = faceapi.euclideanDistance(s, new Float32Array(centroidDesc));
        if (distToCentroid >= 0.06 && distToCentroid <= 0.35) {
          multiDescs.push(arr);
        }
      }
      if (mirroredSample) multiDescs.push(mirroredSample);

      const finalQualityPct = Math.max(
        meshQualityScore,
        Math.min(99, Math.round((bestDetScore > 0 ? bestDetScore : 0.9) * 100))
      );

      document.getElementById('face-input-photo').value = bestPhotoB64;
      document.getElementById('face-input-descriptor').value = centroidDesc.length === 128 ? JSON.stringify(centroidDesc) : '';
      const descsInput = document.getElementById('face-input-descriptors');
      if (descsInput) descsInput.value = multiDescs.length > 0 ? JSON.stringify(multiDescs) : '';
      document.getElementById('face-preview-img').src = bestPhotoB64;

      const msgEl = document.getElementById('face-scanned-quality-msg');
      if (msgEl) {
        msgEl.innerHTML = naturalSamples.length > 0
          ? `<i class="fas fa-check-circle mr-1"></i> Tervalidasi 468-Mesh (${naturalSamples.length}/${totalFrames} Sampel 128D + ArcFace 512D • Akurasi ${finalQualityPct}%)`
          : `<i class="fas fa-check-circle mr-1"></i> Tervalidasi 468-Mesh + ArcFace 512D (Akurasi ${finalQualityPct}%)`;
      }

      stopEnrollMeshLoop();
      document.getElementById('face-scanner-viewfinder').style.display = 'none';
      const qWrap = document.getElementById('face-enroll-quality-wrap');
      if (qWrap) qWrap.style.display = 'none';
      document.getElementById('face-scanned-preview-box').style.display = 'block';
      if (btnCap) {
        btnCap.disabled = false;
        btnCap.style.display = 'none';
      }
      const btnMulti = document.getElementById('btn-capture-multi-pose');
      if (btnMulti) btnMulti.style.display = 'none';
      const extraInp = document.getElementById('face-input-extra-photos');
      if (extraInp) extraInp.value = '';
      document.getElementById('btn-rescan-face').style.display = 'inline-flex';

      if (aiEnrollStream) {
        aiEnrollStream.getTracks().forEach(t => t.stop());
        aiEnrollStream = null;
      }
    }

    async function captureMultiPoseFromEnrollCamera() {
      const video = document.getElementById('face-enroll-video');
      const btnMulti = document.getElementById('btn-capture-multi-pose');
      const btnCap = document.getElementById('btn-capture-face');
      const statusBadge = document.getElementById('face-enroll-status-badge');
      if (!video || video.videoWidth === 0) {
        alert('Kamera belum siap. Pastikan webcam aktif.');
        return;
      }

      window._isEnrollingFace = true;
      enrollMeshLoopActive = false;
      if (enrollMeshRafId) {
        cancelAnimationFrame(enrollMeshRafId);
        enrollMeshRafId = null;
      }

      if (btnCap) btnCap.disabled = true;
      if (btnMulti) btnMulti.disabled = true;

      const photoCanvas = document.createElement('canvas');
      photoCanvas.width = video.videoWidth;
      photoCanvas.height = video.videoHeight;
      const pCtx = photoCanvas.getContext('2d');

      const poses = [
        { label: '1/3 HADAP DEPAN (0°)', waitMs: 1400 },
        { label: '2/3 TOLEH SERONG KIRI (40°)', waitMs: 2200 },
        { label: '3/3 TOLEH SERONG KANAN (40°)', waitMs: 2200 }
      ];
      const captured = [];

      for (let i = 0; i < poses.length; i++) {
        const pose = poses[i];
        if (btnMulti) btnMulti.innerHTML = `<i class="fas fa-spinner fa-spin mr-1"></i> ${pose.label}...`;
        if (statusBadge) {
          statusBadge.style.color = '#F2B53A';
          statusBadge.innerHTML = `<i class="fas fa-arrows-alt-h mr-1"></i> ${pose.label} — Tahan sebentar...`;
        }
        await new Promise(r => setTimeout(r, pose.waitMs));
        pCtx.drawImage(video, 0, 0, photoCanvas.width, photoCanvas.height);
        captured.push(photoCanvas.toDataURL('image/jpeg', 0.92));
        if (statusBadge) {
          statusBadge.style.color = '#4AD984';
          statusBadge.innerHTML = `<i class="fas fa-check mr-1"></i> Sudut ${i + 1}/3 terekam!`;
        }
        await new Promise(r => setTimeout(r, 350));
      }

      const primaryPhoto = captured[0];
      const extraPhotos = captured.slice(1);

      document.getElementById('face-input-photo').value = primaryPhoto;
      const extraInp = document.getElementById('face-input-extra-photos');
      if (extraInp) extraInp.value = JSON.stringify(extraPhotos);
      document.getElementById('face-input-descriptor').value = '';
      const descsInput = document.getElementById('face-input-descriptors');
      if (descsInput) descsInput.value = '';
      document.getElementById('face-preview-img').src = primaryPhoto;

      const msgEl = document.getElementById('face-scanned-quality-msg');
      if (msgEl) {
        msgEl.innerHTML = `<i class="fas fa-check-circle mr-1"></i> 3 Sudut Biometrik Terekam (Depan + Serong Kiri + Serong Kanan)`;
      }

      stopEnrollMeshLoop();
      document.getElementById('face-scanner-viewfinder').style.display = 'none';
      const qWrap = document.getElementById('face-enroll-quality-wrap');
      if (qWrap) qWrap.style.display = 'none';
      document.getElementById('face-scanned-preview-box').style.display = 'block';
      if (btnCap) { btnCap.disabled = false; btnCap.style.display = 'none'; }
      if (btnMulti) {
        btnMulti.disabled = false;
        btnMulti.innerHTML = '<i class="fas fa-arrows-alt-h"></i> Scan 3 Sudut (Depan + Samping)';
        btnMulti.style.display = 'none';
      }
      document.getElementById('btn-rescan-face').style.display = 'inline-flex';

      if (aiEnrollStream) {
        aiEnrollStream.getTracks().forEach(t => t.stop());
        aiEnrollStream = null;
      }
    }

    async function handleFaceFileUpload(input) {
      if (!input.files || !input.files[0]) return;
      const file = input.files[0];
      const reader = new FileReader();

      reader.onload = async function(e) {
        const b64 = e.target.result;
        const img = new Image();
        img.onload = async function() {
          let descriptorArr = [];
          let multiDescs = [];
          let detConfPct = 90;

          if (faceAPIReady && typeof faceapi !== 'undefined') {
            try {
              const detection = await detectSingleFaceHighAccuracy(img, 0.38);
              if (detection && detection.descriptor) {
                descriptorArr = Array.from(detection.descriptor).map(v => Number(v.toFixed(6)));
                multiDescs.push(descriptorArr);
                if (detection.detection) detConfPct = Math.min(99, Math.round(detection.detection.score * 100));

                // Also compute mirrored descriptor so webcam & CCTV both match accurately
                const mc = document.createElement('canvas');
                mc.width = img.naturalWidth || img.width;
                mc.height = img.naturalHeight || img.height;
                const mctx = mc.getContext('2d');
                mctx.translate(mc.width, 0);
                mctx.scale(-1, 1);
                mctx.drawImage(img, 0, 0);
                const mDet = await detectSingleFaceHighAccuracy(mc, 0.38);
                if (mDet && mDet.descriptor) {
                  multiDescs.push(Array.from(mDet.descriptor).map(v => Number(v.toFixed(6))));
                }
              }
            } catch (err) {}
          }

          if (descriptorArr.length === 0) {
            alert('Peringatan: Wajah tidak terdeteksi jelas pada foto ini. Gunakan foto wajah yang menghadap depan & terang untuk akurasi maksimal.');
          }

          document.getElementById('face-input-photo').value = b64;
          document.getElementById('face-input-descriptor').value = JSON.stringify(descriptorArr);
          const descsInput = document.getElementById('face-input-descriptors');
          if (descsInput) descsInput.value = JSON.stringify(multiDescs);
          document.getElementById('face-preview-img').src = b64;

          const msgEl = document.getElementById('face-scanned-quality-msg');
          if (msgEl) {
            msgEl.innerHTML = descriptorArr.length === 128
              ? `<i class="fas fa-check-circle mr-1"></i> Foto Tervalidasi SSD-68 + ArcFace 512D (Akurasi ${detConfPct}%)`
              : `<i class="fas fa-exclamation-triangle text-warning mr-1"></i> Foto tersimpan (akan diproses ulang oleh ArcFace 512D)`;
          }

          stopEnrollMeshLoop();
          document.getElementById('face-scanner-viewfinder').style.display = 'none';
          const qWrap = document.getElementById('face-enroll-quality-wrap');
          if (qWrap) qWrap.style.display = 'none';
          document.getElementById('face-scanned-preview-box').style.display = 'block';
          document.getElementById('btn-capture-face').style.display = 'none';
          document.getElementById('btn-rescan-face').style.display = 'inline-flex';

          if (aiEnrollStream) {
            aiEnrollStream.getTracks().forEach(t => t.stop());
            aiEnrollStream = null;
          }
        };
        img.src = b64;
      };
      reader.readAsDataURL(file);
    }

    async function submitRegisterFace(event) {
      const name = (document.getElementById('face-input-name').value || '').trim();
      const category = document.getElementById('face-input-category').value;
      const role = (document.getElementById('face-input-role').value || 'Staff').trim();
      let photo = document.getElementById('face-input-photo').value;
      let descriptor = document.getElementById('face-input-descriptor').value;
      let descriptors = (document.getElementById('face-input-descriptors') || {}).value || '';

      if (!name) {
        alert('Silakan masukkan nama lengkap.');
        return;
      }

      const submitBtn = document.getElementById('btn-submit-face');

      // Auto-capture 5x biometric scan if webcam is live and user clicked Save directly
      if (!photo) {
        const enrollVideo = document.getElementById('face-enroll-video');
        if (enrollVideo && enrollVideo.videoWidth > 0 && aiEnrollStream) {
          if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Memindai Wajah 3x...';
          }
          await captureFaceFromEnrollCamera();
          photo = document.getElementById('face-input-photo').value;
          descriptor = document.getElementById('face-input-descriptor').value;
          descriptors = (document.getElementById('face-input-descriptors') || {}).value || '';
          if (!photo) {
            if (submitBtn) {
              submitBtn.disabled = false;
              submitBtn.innerHTML = '<i class="fas fa-check-circle mr-1"></i> Simpan Wajah ke Database';
            }
            return;
          }
        } else {
          alert('Silakan scan wajah via webcam atau upload foto terlebih dahulu.');
          return;
        }
      }

      if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-1"></i> Menyimpan...';
      }

      try {
        const extraPhotosVal = (document.getElementById('face-input-extra-photos') || {}).value || '';
        const formData = new FormData();
        formData.append('action', 'register_face');
        formData.append('name', name);
        formData.append('category', category);
        formData.append('role_title', role);
        formData.append('photo', photo);
        if (extraPhotosVal) formData.append('extra_photos', extraPhotosVal);
        if (descriptor) formData.append('descriptor', descriptor);
        if (descriptors) formData.append('descriptors', descriptors);

        const res = await fetch('api.php', {
          method: 'POST',
          body: formData
        });
        const result = await res.json();

        if (result && result.success) {
          closeEnrollModal();
          await loadAIFaceData(false);
          await buildFaceDescriptors(true);
          alert(`✅ Wajah ${name} berhasil didaftarkan ke sistem!`);
        } else {
          alert('Gagal menyimpan wajah: ' + (result.message || 'Error server'));
        }
      } catch (err) {
        console.error('Submit face error:', err);
        alert('Terjadi kesalahan jaringan.');
      } finally {
        if (submitBtn) {
          submitBtn.disabled = false;
          submitBtn.innerHTML = '<i class="fas fa-check-circle mr-1"></i> Simpan Wajah ke Database';
        }
      }
    }

    async function deleteAIFace(faceId, name) {
      if (!confirm(`Hapus data wajah "${name}" dari database AI?`)) return;
      try {
        const fd = new FormData();
        fd.append('action', 'delete_face');
        fd.append('id', String(faceId || 0));
        fd.append('name', String(name || ''));
        const res = await fetch('api.php', {
          method: 'POST',
          body: fd
        });
        const result = await res.json();
        if (result && result.success) {
          await loadAIFaceData(false);
          await buildFaceDescriptors(true);
          alert(`✅ Data wajah "${name}" berhasil dihapus dari database AI!`);
        } else {
          alert('Gagal menghapus wajah: ' + (result && result.message ? result.message : 'Data tidak ditemukan'));
        }
      } catch (e) {
        alert('Kesalahan koneksi saat menghapus wajah.');
      }
    }

    async function resetAllFacesPrompt() {
      if (!confirm('⚠️ PERINGATAN: Apakah Anda yakin ingin MENGHAPUS SEMUA data wajah terdaftar?\n\nSemua data wajah akan dikosongkan dan scanner akan kembali ke status 0 wajah.')) {
        return;
      }
      try {
        const fd = new FormData();
        fd.append('action', 'reset_all_faces');
        const res = await fetch('api.php', {
          method: 'POST',
          body: fd
        });
        const result = await res.json();
        if (result && result.success) {
          cachedAIFaces = [];
          faceAPIFaceMatcher = null;
          allRegisteredDescriptors = [];
          alert('✅ Seluruh data wajah berhasil dikosongkan!');
          await loadAIFaceData(false);
        }
      } catch (e) {
        alert('Gagal mengosongkan database wajah.');
      }
    }

    // =========================================================================
    // LOEWIX DAILY VISITOR INTELLIGENCE & INCIDENT INVESTIGATION ANALYTICS SUITE
    // =========================================================================
    let cachedAnalyticsData = null;
    let currentDossierProfile = null;
    const lastServerVisitorLogTime = {};
    let _analyticsRefreshTimer = null;

    function getWebcamFaceCrop(box) {
      try {
        const video = document.getElementById('ai-video-player');
        if (!video || !video.videoWidth || !video.videoHeight || !box) return '';
        const tempCanvas = document.createElement('canvas');
        tempCanvas.width = 160;
        tempCanvas.height = 160;
        const ctx = tempCanvas.getContext('2d');
        const overlay = document.getElementById('ai-video-overlay');
        const scaleX = video.videoWidth / (overlay && overlay.width ? overlay.width : video.videoWidth);
        const scaleY = video.videoHeight / (overlay && overlay.height ? overlay.height : video.videoHeight);
        const sx = Math.max(0, box.x * scaleX);
        const sy = Math.max(0, box.y * scaleY);
        const sw = Math.min(video.videoWidth - sx, box.width * scaleX);
        const sh = Math.min(video.videoHeight - sy, box.height * scaleY);
        ctx.drawImage(video, sx, sy, sw, sh, 0, 0, 160, 160);
        return tempCanvas.toDataURL('image/jpeg', 0.8);
      } catch (e) {
        return '';
      }
    }

    async function sendVisitorLog(data) {
      try {
        const matchedCam = (localCameras || []).find(c => String(c.id) === String(data.camera_id || ''));
        const resolvedRoom = String(data.camera_room || (matchedCam ? getCameraRoomName(matchedCam) : '') || '').trim();
        const scopeKey = resolvedRoom ? ('room:' + resolvedRoom.toLowerCase()) : String(data.camera_id || 'cam');
        const key = (data.auto_visitor_id || data.person_id || data.label || 'stranger') + '_' + scopeKey;
        const now = Date.now();
        const debounceMs = resolvedRoom ? Math.max(15000, (roomDedupWindowSec || 60) * 1000) : 15000;
        if (!data.bypassDebounce && lastServerVisitorLogTime[key] && (now - lastServerVisitorLogTime[key] < debounceMs)) {
          return; // debounce per person/camera (or per room when grouped)
        }
        lastServerVisitorLogTime[key] = now;

        const fd = new FormData();
        fd.append('label', data.label || 'Stranger');
        fd.append('category', data.category || 'stranger');
        fd.append('camera_id', data.camera_id || 5001);
        fd.append('camera_title', data.camera_title || 'Kamera CCTV');
        if (resolvedRoom) fd.append('camera_room', resolvedRoom);
        fd.append('direction', data.direction || 'melintas');
        fd.append('confidence', data.confidence || 95.0);
        if (data.person_id) fd.append('person_id', data.person_id);
        if (data.auto_visitor_id) fd.append('auto_visitor_id', data.auto_visitor_id);
        if (data.authoritative_visits) fd.append('authoritative_visits', String(data.authoritative_visits));
        if (data.authoritative_today_visits) fd.append('authoritative_today_visits', String(data.authoritative_today_visits));
        if (data.count_visit !== undefined) fd.append('count_visit', String(data.count_visit));
        if (data.snapshot) fd.append('snapshot', data.snapshot);
        if (data.descriptor && Array.isArray(data.descriptor)) {
          fd.append('descriptor', JSON.stringify(data.descriptor));
        }

        const res = await fetch('api.php?action=log_visitor_event', {
          method: 'POST',
          body: fd
        });
        const result = await res.json();
        if (result && result.success) {
          scheduleAnalyticsRefresh();
        }
      } catch (err) {
        console.warn('sendVisitorLog error:', err);
      }
    }

    function scheduleAnalyticsRefresh() {
      if (_analyticsRefreshTimer) return;
      _analyticsRefreshTimer = setTimeout(() => {
        _analyticsRefreshTimer = null;
        const pane = document.getElementById('view-analytics-pane');
        if (pane && pane.style.display !== 'none') {
          loadVisitorAnalytics(true);
        }
      }, 5000);
    }

    async function loadVisitorAnalytics(isSilent = false) {
      try {
        const grid = document.getElementById('analytics-visitors-grid');
        const feed = document.getElementById('analytics-timeline-feed');
        if (!isSilent) {
          if (grid) grid.innerHTML = '<div style="grid-column: 1 / -1; text-align: center; padding: 2.5rem; color: #94a3b8;"><i class="fas fa-spinner fa-spin mr-2"></i> Memuat data analitik kunjungan terkini...</div>';
          if (feed) feed.innerHTML = '<div style="text-align: center; padding: 1.5rem; color: #94a3b8;"><i class="fas fa-spinner fa-spin mr-2"></i> Memuat linimasa rekaman kejadian...</div>';
        }

        // Populate camera & room filter dropdowns (always keep in sync with latest camera edits)
        const camSelect = document.getElementById('investigation-camera-select');
        if (camSelect && Array.isArray(localCameras) && localCameras.length > 0) {
          const cur = camSelect.value || '0';
          camSelect.innerHTML = '<option value="0">Semua Kamera CCTV</option>' +
            localCameras.map((c, i) => {
              const rm = getCameraRoomName(c);
              const rmLbl = rm ? ` · ${escapeHtml(rm)}` : '';
              return `<option value="${c.id}">[CH ${i + 1}] ${escapeHtml(c.title || ('Kamera ' + c.id))}${rmLbl}</option>`;
            }).join('');
          camSelect.value = localCameras.some(c => String(c.id) === String(cur)) ? cur : '0';
        }
        refreshCameraRoomDatalist();

        const roomParam = activeAnalyticsRoomFilter ? ('&room=' + encodeURIComponent(activeAnalyticsRoomFilter)) : '';
        const res = await fetch('api.php?action=get_visitor_analytics' + roomParam + '&_t=' + Date.now());
        const data = await res.json();
        if (!data || !data.success) {
          if (!isSilent && grid) grid.innerHTML = '<div style="grid-column: 1 / -1; text-align: center; padding: 2rem; color: #ef4444;">Gagal memuat analitik. Periksa koneksi API.</div>';
          return;
        }

        cachedAnalyticsData = data;
        if (Array.isArray(data.registered_faces)) {
          cachedRegisteredFaces = data.registered_faces;
          if ((!Array.isArray(cachedAIFaces) || cachedAIFaces.length === 0) && data.registered_faces.length > 0) {
            cachedAIFaces = data.registered_faces;
          }
          if (typeof populateManualMergeTargets === 'function') populateManualMergeTargets();
        }

        // Sync Auto-ID & Room Dedup settings from backend
        if (data.ai_settings) {
          if (data.ai_settings.auto_visitor_enabled !== undefined) {
            autoVisitorEnabled = Boolean(data.ai_settings.auto_visitor_enabled);
          }
          if (data.ai_settings.auto_visitor_cooldown_sec !== undefined) {
            autoVisitorCooldownSec = Math.max(1, parseInt(data.ai_settings.auto_visitor_cooldown_sec, 10) || 5);
          }
          if (data.ai_settings.room_dedup_window_sec !== undefined) {
            roomDedupWindowSec = Math.max(10, parseInt(data.ai_settings.room_dedup_window_sec, 10) || 60);
          }
          syncAutoVisitorControlsUI();
        }
        renderAnalyticsRoomFilterBar(data.rooms || []);

        // KPI Counts
        const s = data.summary || {};
        const elTot = document.getElementById('analytics-stat-total');
        if (elTot) elTot.textContent = s.total_visits_today ?? 0;
        const elUniq = document.getElementById('analytics-sub-unique');
        if (elUniq) elUniq.textContent = `${s.unique_people_today ?? 0} orang terdeteksi`;
        const elKaryawan = document.getElementById('analytics-stat-karyawan');
        if (elKaryawan) elKaryawan.textContent = s.karyawan_today ?? 0;
        const elStranger = document.getElementById('analytics-stat-stranger');
        if (elStranger) elStranger.textContent = s.stranger_today ?? 0;
        const elSubStranger = document.getElementById('analytics-sub-stranger');
        if (elSubStranger) {
          const autoCnt = s.auto_visitors_total ?? 0;
          const repCnt = s.repeat_visitors_total ?? 0;
          elSubStranger.textContent = autoCnt > 0
            ? `${autoCnt} Auto-ID · ${repCnt} Repeat (≥2x)`
            : 'Wajah belum terdaftar';
        }
        const elBlacklist = document.getElementById('analytics-stat-blacklist');
        if (elBlacklist) elBlacklist.textContent = s.blacklist_today ?? 0;

        // Peak Traffic Bars
        renderHourlyTrafficBars(data.hourly_traffic || []);

        // Visitor Cards
        renderVisitorCards(data.top_visitors || [], data.today);

        // Timeline Feed
        renderAnalyticsTimeline(data.recent_logs || []);

      } catch (e) {
        console.error('loadVisitorAnalytics error:', e);
      }
    }

    function renderHourlyTrafficBars(hourly) {
      const container = document.getElementById('analytics-traffic-bars-container');
      const peakBadge = document.getElementById('analytics-peak-hour-badge');
      if (!container) return;

      const maxVal = Math.max(...hourly, 1);
      let peakHr = 0;
      let peakVal = 0;
      hourly.forEach((val, hr) => {
        if (val > peakVal) {
          peakVal = val;
          peakHr = hr;
        }
      });

      if (peakBadge) {
        if (peakVal > 0) {
          const nextH = (peakHr + 1) % 24;
          const h1 = String(peakHr).padStart(2, '0') + ':00';
          const h2 = String(nextH).padStart(2, '0') + ':00';
          peakBadge.innerHTML = `<i class="fas fa-chart-bar mr-1"></i> Peak: <strong>${h1}–${h2} WIB</strong> (${peakVal})`;
        } else {
          peakBadge.innerHTML = `<i class="fas fa-clock mr-1"></i> Belum ada rekaman jam ramai`;
        }
      }

      const curHr = new Date().getHours();
      container.innerHTML = hourly.map((val, hr) => {
        const pct = Math.max(val > 0 ? (val / maxVal) * 100 : 3, 3);
        const isPeak = (val === peakVal && val > 0);
        const isCurrent = (hr === curHr);
        const barColor = isPeak ? '#E09600' : (isCurrent ? '#D4000F' : (val > 0 ? '#2F7CF6' : '#242A34'));
        const hrLabel = String(hr).padStart(2, '0');
        return `
          <div class="traffic-bar-col" title="Pukul ${hrLabel}:00 - ${hrLabel}:59 WIB: ${val} Kunjungan">
            <div class="traffic-bar-value">${val > 0 ? val : ''}</div>
            <div class="traffic-bar-track">
              <div class="traffic-bar-fill" style="height: ${pct}%; background: ${barColor};"></div>
            </div>
            <div class="traffic-bar-label ${isCurrent ? 'active' : ''}">${hrLabel}</div>
          </div>
        `;
      }).join('');
    }

    let isManualMergeMode = false;
    let selectedMergeVisIds = new Set();
    let cachedRegisteredFaces = [];
    let _lastRenderedVisitors = [];
    let _lastRenderedTodayStr = null;

    function populateManualMergeTargets() {
      const sel = document.getElementById('manual-merge-target-select');
      if (!sel) return;
      const prev = sel.value || '__vis__';
      const people = (Array.isArray(cachedRegisteredFaces) && cachedRegisteredFaces.length > 0)
        ? cachedRegisteredFaces
        : (Array.isArray(cachedAIFaces) ? cachedAIFaces : []);

      let opts = '<option value="__vis__">Gabung jadi 1 kartu VIS saja</option>';
      if (people.length > 0) {
        opts += '<optgroup label="Gabungkan ke Personil / Wajah Terdaftar">';
        people.forEach(p => {
          const nm = String(p.name || '').trim();
          if (!nm) return;
          const cat = String(p.category || 'employee').toLowerCase();
          const catLbl = cat === 'vip' ? 'VIP' : (cat === 'employee' ? 'Karyawan' : (cat === 'blacklist' ? 'Waspada' : 'Tamu'));
          opts += `<option value="reg:${escapeHtml(nm)}">${escapeHtml(nm)} (${catLbl})</option>`;
        });
        opts += '</optgroup>';
      }
      opts += '<option value="__custom__">+ Ketik Nama Orang Baru...</option>';
      sel.innerHTML = opts;
      if (Array.from(sel.options).some(o => o.value === prev)) {
        sel.value = prev;
      }
      updateManualMergeBar();
    }

    function toggleManualMergeMode(forceState) {
      isManualMergeMode = (typeof forceState === 'boolean') ? forceState : !isManualMergeMode;
      if (!isManualMergeMode) {
        selectedMergeVisIds.clear();
      }
      const btn = document.getElementById('btn-toggle-manual-merge');
      if (btn) {
        btn.classList.toggle('btn-primary', isManualMergeMode);
        btn.classList.toggle('btn-outline', !isManualMergeMode);
        btn.innerHTML = isManualMergeMode
          ? '<i class="fas fa-times"></i> Tutup Mode Pilih'
          : '<i class="fas fa-check-double"></i> Pilih &amp; Gabung Manual';
      }
      const bar = document.getElementById('manual-merge-action-bar');
      if (bar) {
        bar.style.display = isManualMergeMode ? 'flex' : 'none';
      }
      if (isManualMergeMode) {
        populateManualMergeTargets();
        if (bar) setTimeout(() => bar.scrollIntoView({ behavior: 'smooth', block: 'nearest' }), 60);
      }
      renderVisitorCards(_lastRenderedVisitors, _lastRenderedTodayStr);
    }
    window.toggleManualMergeMode = toggleManualMergeMode;

    function toggleSelectMergeVisitor(visId, ev) {
      if (ev) ev.stopPropagation();
      const code = String(visId || '').trim().toUpperCase();
      if (!code.startsWith('VIS-')) return;
      if (selectedMergeVisIds.has(code)) {
        selectedMergeVisIds.delete(code);
      } else {
        selectedMergeVisIds.add(code);
      }
      const card = document.querySelector(`.visitor-card[data-vis-id="${code}"]`);
      if (card) {
        card.classList.toggle('merge-selected', selectedMergeVisIds.has(code));
      }
      updateManualMergeBar();
    }
    window.toggleSelectMergeVisitor = toggleSelectMergeVisitor;

    function updateManualMergeBar() {
      const codes = Array.from(selectedMergeVisIds);
      const cntEl = document.getElementById('manual-merge-count-badge');
      const listEl = document.getElementById('manual-merge-selected-list');
      const sel = document.getElementById('manual-merge-target-select');
      const customInp = document.getElementById('manual-merge-custom-name');
      const trainWrap = document.getElementById('manual-merge-train-wrap');
      const execBtn = document.getElementById('btn-execute-manual-merge');

      if (cntEl) cntEl.textContent = `${codes.length} VIS dipilih`;
      if (listEl) {
        listEl.innerHTML = codes.length > 0
          ? `<span class="font-mono" style="color:#E2E8F0;">${escapeHtml(codes.join(', '))}</span>`
          : 'Klik kartu <strong>VIS-...</strong> di bawah untuk mencentang (bisa pilih banyak sekaligus).';
      }
      const targetVal = sel ? sel.value : '__vis__';
      const isCustom = targetVal === '__custom__';
      const isNamed = targetVal.startsWith('reg:') || isCustom;
      if (customInp) customInp.style.display = isCustom ? 'inline-block' : 'none';
      if (trainWrap) trainWrap.style.display = isNamed ? 'inline-flex' : 'none';

      let canSubmit = false;
      if (targetVal === '__vis__') {
        canSubmit = codes.length >= 2;
      } else if (isCustom) {
        canSubmit = codes.length >= 1 && (customInp && customInp.value.trim().length > 0);
      } else if (targetVal.startsWith('reg:')) {
        canSubmit = codes.length >= 1;
      }
      if (execBtn) {
        execBtn.disabled = !canSubmit;
        execBtn.innerHTML = `<i class="fas fa-compress-arrows-alt"></i> Gabungkan${codes.length > 0 ? ' (' + codes.length + ')' : ''}`;
      }
    }
    window.updateManualMergeBar = updateManualMergeBar;

    async function executeManualMergeVisitors(btn) {
      const codes = Array.from(selectedMergeVisIds);
      const sel = document.getElementById('manual-merge-target-select');
      const customInp = document.getElementById('manual-merge-custom-name');
      const trainChk = document.getElementById('manual-merge-train-ai');
      const targetVal = sel ? sel.value : '__vis__';

      if (codes.length === 0) return;
      let targetType = 'vis';
      let targetName = '';
      if (targetVal.startsWith('reg:')) {
        targetType = 'registered';
        targetName = targetVal.slice(4).trim();
      } else if (targetVal === '__custom__') {
        targetType = 'registered';
        targetName = (customInp ? customInp.value : '').trim();
        if (!targetName) {
          alert('Ketik nama orang tujuan terlebih dahulu.');
          return;
        }
      } else if (codes.length < 2) {
        alert('Pilih minimal 2 kartu VIS untuk digabungkan jadi 1 kartu VIS.');
        return;
      }

      const trainAi = (targetType === 'registered' && trainChk && trainChk.checked) ? '1' : '0';
      const origHtml = btn ? btn.innerHTML : '';
      if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menggabung...';
      }
      try {
        const fd = new FormData();
        fd.append('action', 'manual_merge_visitors');
        fd.append('source_ids', JSON.stringify(codes));
        fd.append('target_type', targetType);
        if (targetName) fd.append('target_name', targetName);
        fd.append('train_ai', trainAi);

        const res = await fetch('api.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (!data || !data.success) {
          showToast((data && data.message) ? data.message : 'Gagal menggabungkan kartu VIS.', 'warning');
          return;
        }
        showToast(data.message || 'Kartu VIS berhasil digabungkan!', 'success');
        selectedMergeVisIds.clear();
        toggleManualMergeMode(false);
        loadVisitorAnalytics(false);
        if (targetType === 'registered' && typeof loadAIFaceData === 'function') {
          loadAIFaceData(false);
        }
      } catch (err) {
        console.error('executeManualMergeVisitors error:', err);
        showToast('Gagal menghubungi server saat menggabungkan kartu VIS.', 'error');
      } finally {
        if (btn) {
          btn.disabled = false;
          btn.innerHTML = origHtml;
        }
      }
    }
    window.executeManualMergeVisitors = executeManualMergeVisitors;

    function renderVisitorCards(visitors, todayStr) {
      const grid = document.getElementById('analytics-visitors-grid');
      const countEl = document.getElementById('visitor-result-count');
      if (!grid) return;

      _lastRenderedVisitors = Array.isArray(visitors) ? visitors : [];
      _lastRenderedTodayStr = todayStr || null;

      if (!todayStr) {
        const d = new Date();
        todayStr = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
      }

      if (countEl) countEl.textContent = `${visitors.length} Orang`;

      if (!visitors || visitors.length === 0) {
        grid.innerHTML = `
          <div style="grid-column: 1 / -1; text-align: center; padding: 2.5rem 1.5rem; background: var(--bg-surface); border: 1px dashed var(--border-strong); border-radius: var(--radius-md); color: var(--text-muted);">
            <i class="fas fa-users-slash" style="font-size: 1.75rem; margin-bottom: 0.65rem;"></i>
            <div style="font-size: 0.9rem; font-weight: 600; color: var(--text-main);">Belum Ada Data Pelintas yang Sesuai</div>
            <div style="font-size: 0.78rem; margin-top: 0.25rem; color: var(--text-secondary);">Orang (karyawan / stranger) yang terpantau di kamera CCTV akan otomatis tercatat di sini.</div>
          </div>
        `;
        return;
      }

      grid.innerHTML = visitors.map(v => {
        const todayVisits = (v.daily_visits && v.daily_visits[todayStr]) ? v.daily_visits[todayStr] : 0;
        const totalVisits = v.total_visits || 1;
        const cat = (v.category || 'stranger').toLowerCase();

        let badgeHtml = '';
        if (cat === 'employee') {
          badgeHtml = '<span class="badge-cat badge-employee">Karyawan</span>';
        } else if (cat === 'stranger') {
          const isAutoVis = Boolean(v.is_auto_visitor || String(v.id || '').toUpperCase().startsWith('VIS-'));
          badgeHtml = totalVisits >= 2
            ? `<span class="badge-cat" style="background: rgba(20,184,166,0.16); color: #2DD4BF; border: 1px solid rgba(20,184,166,0.4);">Repeat ${totalVisits}x</span>`
            : (isAutoVis ? '<span class="badge-cat" style="background: rgba(56,189,248,0.14); color: #38BDF8; border: 1px solid rgba(56,189,248,0.35);">Auto-ID</span>' : '<span class="badge-cat badge-stranger">Stranger</span>');
        } else if (cat === 'vip') {
          badgeHtml = '<span class="badge-cat badge-vip">VIP</span>';
        } else if (cat === 'blacklist') {
          badgeHtml = '<span class="badge-cat badge-blacklist">Waspada</span>';
        } else {
          badgeHtml = '<span class="badge-cat badge-guest">Tamu</span>';
        }

        let avatarHtml = '';
        if (v.photo && v.photo.trim() !== '') {
          const photoSrc = v.photo.startsWith('assets/') ? ('../' + v.photo) : (v.photo.startsWith('http') || v.photo.startsWith('data:') ? v.photo : ('../' + v.photo));
          avatarHtml = `<img src="${escapeHtml(photoSrc)}" alt="${escapeHtml(v.name)}" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.outerHTML='<div style=\\'width:100%;height:100%;display:flex;align-items:center;justify-content:center;background:#191D24;color:#6E7787;\\'><i class=\\'fas fa-user\\'></i></div>'">`;
        } else {
          avatarHtml = `<div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; background: var(--bg-surface-elevated); color: var(--text-muted); font-size: 1.15rem;"><i class="fas fa-user"></i></div>`;
        }

        const notesHtml = v.notes ? `<div style="font-size: 0.74rem; color: var(--text-secondary); background: var(--bg-inset); padding: 0.4rem 0.6rem; border-radius: var(--radius-sm); border-left: 2px solid var(--accent); overflow-wrap: break-word;">${escapeHtml(v.notes)}</div>` : '';

        const vidUpper = String(v.id || '').trim().toUpperCase();
        const isSelectableVis = isManualMergeMode && vidUpper.startsWith('VIS-');
        const isSelectedVis = isSelectableVis && selectedMergeVisIds.has(vidUpper);
        const safeVidJs = escapeHtml(vidUpper).replace(/'/g, "\'");
        const cardClasses = `visitor-card${isSelectableVis ? ' merge-selectable' : ''}${isSelectedVis ? ' merge-selected' : ''}`;
        const cardClickAttr = isSelectableVis ? ` onclick="toggleSelectMergeVisitor('${safeVidJs}', event)"` : '';
        const checkBoxHtml = isSelectableVis
          ? `<span class="vis-select-checkbox" title="Centang untuk digabung"><i class="fas fa-check"></i></span>`
          : '';

        return `
          <div class="${cardClasses}" data-vis-id="${escapeHtml(vidUpper)}"${cardClickAttr}>
            <div class="visitor-card-header">
              ${checkBoxHtml}
              <div class="visitor-avatar-wrap">
                ${avatarHtml}
              </div>
              <div style="flex: 1; min-width: 0;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 0.4rem; margin-bottom: 0.2rem;">
                  <div class="visitor-name" title="${escapeHtml(v.name)}">${escapeHtml(v.name)}</div>
                  ${badgeHtml}
                </div>
                <div class="visitor-id-pill" title="ID: ${escapeHtml(v.id)}">${escapeHtml(v.id)}</div>
              </div>
            </div>

            <div class="visitor-stats-row">
              <div class="visitor-stat-box ${todayVisits > 0 ? 'highlight' : ''}">
                <span class="visitor-stat-num">${todayVisits}x</span>
                <span class="visitor-stat-text">Hari Ini</span>
              </div>
              <div class="visitor-stat-box">
                <span class="visitor-stat-num">${totalVisits}x</span>
                <span class="visitor-stat-text">Total Berkunjung</span>
              </div>
            </div>

            <div class="visitor-meta-line">
              <i class="fas fa-clock text-muted"></i>
              <span class="font-mono tabular">Terakhir: <strong>${escapeHtml(v.last_seen || '-')}</strong></span>
            </div>
            <div class="visitor-meta-line">
              <i class="fas fa-video text-muted"></i>
              <span class="text-truncate">Lokasi: <strong>${escapeHtml(v.last_camera_title || 'Kamera CCTV')}</strong>${v.last_camera_room ? ` <span class="room-badge-tag" style="margin-left:0.25rem;"><i class="fas fa-door-open"></i> ${escapeHtml(v.last_camera_room)}</span>` : ''}</span>
            </div>

            ${notesHtml}

            <div class="visitor-actions-row">
              <button type="button" class="btn btn-outline btn-sm" onclick="event.stopPropagation(); openVisitorDossier('${escapeHtml(v.id)}')" style="flex: 1;">
                <i class="fas fa-folder-open"></i> Rekam Jejak
              </button>
              <button type="button" class="btn btn-secondary btn-sm btn-icon-only" onclick="event.stopPropagation(); openRenameVisitor('${escapeHtml(v.id)}', '${escapeHtml(v.name).replace(/'/g, "\\'")}', '${v.category}', '${escapeHtml(v.notes || '').replace(/'/g, "\\'")}')" title="Beri Nama / Ubah Status" aria-label="Beri Nama">
                <i class="fas fa-tag"></i>
              </button>
            </div>
          </div>
        `;
      }).join('');
    }

    function renderAnalyticsTimeline(logs) {
      const feed = document.getElementById('analytics-timeline-feed');
      if (!feed) return;

      if (!logs || logs.length === 0) {
        feed.innerHTML = `
          <div style="text-align: center; padding: 2rem; color: var(--text-muted); font-size: 0.8rem;">
            <i class="fas fa-history" style="font-size: 1.5rem; margin-bottom: 0.5rem;"></i>
            <div>Belum ada rekaman riwayat kejadian CCTV.</div>
          </div>
        `;
        return;
      }

      feed.innerHTML = logs.map(l => {
        const cat = (l.category || 'stranger').toLowerCase();
        let badgeClass = 'badge-guest';
        let catLabel = 'Tamu';
        if (cat === 'employee') { badgeClass = 'badge-employee'; catLabel = 'Karyawan'; }
        else if (cat === 'stranger') { badgeClass = 'badge-stranger'; catLabel = 'Stranger'; }
        else if (cat === 'vip') { badgeClass = 'badge-vip'; catLabel = 'VIP'; }
        else if (cat === 'blacklist') { badgeClass = 'badge-blacklist'; catLabel = 'Waspada'; }

        let snapHtml = '';
        if (l.snapshot && l.snapshot.trim() !== '') {
          const snapSrc = l.snapshot.startsWith('assets/') ? ('../' + l.snapshot) : (l.snapshot.startsWith('http') || l.snapshot.startsWith('data:') ? l.snapshot : ('../' + l.snapshot));
          snapHtml = `
            <div style="width: 42px; height: 42px; border-radius: 4px; overflow: hidden; border: 1px solid var(--border-strong); flex-shrink: 0; background: var(--bg-inset); cursor: pointer;" onclick="window.open('${escapeHtml(snapSrc)}', '_blank')" title="Klik untuk lihat bukti foto resolusi penuh">
              <img src="${escapeHtml(snapSrc)}" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.outerHTML='<div style=\\'width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#6E7787;font-size:0.75rem;\\'><i class=\\'fas fa-image\\'></i></div>'">
            </div>
          `;
        } else {
          snapHtml = `
            <div style="width: 42px; height: 42px; border-radius: 4px; background: var(--bg-surface-elevated); border: 1px solid var(--border-color); display: flex; align-items: center; justify-content: center; color: var(--text-muted); flex-shrink: 0; font-size: 0.8rem;">
              <i class="fas fa-video"></i>
            </div>
          `;
        }

        const timeFmt = l.timestamp || `${l.date || ''} ${l.time || ''}`;
        const dir = l.direction || 'melintas';
        let dirBadge = `<span class="badge-cat badge-stranger">Melintas</span>`;
        if (dir === 'masuk') {
          dirBadge = `<span class="badge-cat" style="background: var(--success-tint); color: #4AD984; border: 1px solid rgba(24,169,87,0.35);">Masuk</span>`;
        } else if (dir === 'keluar') {
          dirBadge = `<span class="badge-cat badge-vip">Keluar</span>`;
        }

        return `
          <div class="analytics-timeline-row" style="display: flex; align-items: center; gap: 0.75rem; padding: 0.6rem 0.65rem; border-bottom: 1px solid var(--border-color); transition: background-color 0.15s ease;" onmouseenter="this.style.backgroundColor='rgba(255,255,255,0.025)'" onmouseleave="this.style.backgroundColor='transparent'">
            ${snapHtml}
            <div style="flex: 1; min-width: 0;">
              <div style="display: flex; align-items: center; gap: 0.45rem; margin-bottom: 0.2rem; flex-wrap: wrap;">
                <strong style="color: var(--text-main); font-size: 0.84rem;">${escapeHtml(l.label || 'Orang Terdeteksi')}</strong>
                <span class="badge-cat ${badgeClass}">${catLabel}</span>
                ${dirBadge}
              </div>
              <div class="font-mono tabular" style="font-size: 0.72rem; color: var(--text-secondary); display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                <span><i class="fas fa-clock text-muted mr-1"></i>${escapeHtml(timeFmt)}</span>
                <span><i class="fas fa-video text-muted mr-1"></i>${escapeHtml(l.camera_title || 'Kamera CCTV')}${Array.isArray(l.also_cameras) && l.also_cameras.length > 0 ? ` <span style="color:#5EEAD4;" title="Juga terlihat oleh kamera lain di ruangan yang sama (digabung agar 1x kunjungan)">(+${escapeHtml(l.also_cameras.join(', '))})</span>` : ''}</span>
                ${l.camera_room ? `<span class="room-badge-tag"><i class="fas fa-door-open"></i> ${escapeHtml(l.camera_room)}</span>` : ''}
                ${l.confidence ? `<span>Akurasi ${l.confidence}%</span>` : ''}
              </div>
            </div>
            ${l.visitor_id ? `
              <button type="button" class="btn btn-outline btn-sm" onclick="openVisitorDossier('${escapeHtml(l.visitor_id)}')">
                <i class="fas fa-search"></i> Profil
              </button>
            ` : ''}
          </div>
        `;
      }).join('');
    }

    function renderAnalyticsRoomFilterBar(serverRooms) {
      const bar = document.getElementById('analytics-room-filter-bar');
      if (!bar) return;
      const rooms = (Array.isArray(serverRooms) && serverRooms.length > 0)
        ? serverRooms.map(r => ({ name: r.name, count: r.camera_count || r.count || 1 }))
        : getDistinctCameraRooms().rooms.map(r => ({ name: r.name, count: r.count }));

      if (rooms.length === 0) {
        bar.style.display = 'none';
        bar.innerHTML = '';
        return;
      }

      if (activeAnalyticsRoomFilter && !rooms.some(r => r.name.toLowerCase() === activeAnalyticsRoomFilter.toLowerCase())) {
        activeAnalyticsRoomFilter = '';
      }
      bar.style.display = 'flex';

      let pillsHtml = `
        <span style="font-size: 0.72rem; font-weight: 600; color: var(--text-muted); font-family: var(--font-mono); margin-right: 0.15rem;">
          <i class="fas fa-door-open" style="color:#14B8A6;"></i> RUANGAN:
        </span>
        <button type="button" class="room-pill ${!activeAnalyticsRoomFilter ? 'active' : ''}" onclick="selectAnalyticsRoom('')">
          Semua Ruangan
        </button>
      `;
      rooms.forEach(r => {
        const isAct = activeAnalyticsRoomFilter && activeAnalyticsRoomFilter.toLowerCase() === r.name.toLowerCase();
        const safeJs = escapeHtml(r.name).replace(/'/g, "\'");
        pillsHtml += `
          <button type="button" class="room-pill ${isAct ? 'active' : ''}" onclick="selectAnalyticsRoom('${safeJs}')">
            <i class="fas fa-door-open"></i> ${escapeHtml(r.name)}
            <span class="room-pill-count">${r.count} CH</span>
          </button>
        `;
      });

      const dedupOpts = [
        [30, '30 Detik'],
        [60, '60 Detik (Default)'],
        [120, '2 Menit'],
        [300, '5 Menit']
      ];
      const dedupHtml = `
        <label style="display: inline-flex; align-items: center; gap: 0.35rem; font-size: 0.73rem; color: var(--text-secondary); margin: 0;" title="Jika orang yang sama tertangkap 2 kamera dalam 1 ruangan dalam jeda ini, tetap dihitung 1 kunjungan">
          <i class="fas fa-shield-alt" style="color:#14B8A6;"></i>
          <span>Anti Dobel 1 Ruangan:</span>
          <select id="analytics-room-dedup-select" class="form-control" onchange="updateRoomDedupWindow(this.value)" style="width: auto; min-width: 132px; height: 28px; padding: 0.1rem 0.45rem; font-size: 0.73rem;">
            ${dedupOpts.map(([val, lbl]) => `<option value="${val}" ${Number(roomDedupWindowSec) === val ? 'selected' : ''}>${lbl}</option>`).join('')}
          </select>
        </label>
      `;

      bar.innerHTML = `<div class="room-filter-pills">${pillsHtml}</div>${dedupHtml}`;
    }

    function selectAnalyticsRoom(roomName) {
      activeAnalyticsRoomFilter = String(roomName || '').trim();
      const invRoom = document.getElementById('investigation-room-select');
      if (invRoom) invRoom.value = activeAnalyticsRoomFilter;
      loadVisitorAnalytics(false);
    }

    function onAnalyticsRoomSelectChange(roomVal) {
      activeAnalyticsRoomFilter = String(roomVal || '').trim();
      const kw = (document.getElementById('investigation-keyword-input')?.value || '').trim();
      const cat = document.getElementById('investigation-category-select')?.value || 'all';
      const dt = document.getElementById('investigation-date-select')?.value || 'today';
      const cam = document.getElementById('investigation-camera-select')?.value || '0';
      if (kw || cat !== 'all' || dt !== 'today' || cam !== '0') {
        renderAnalyticsRoomFilterBar((cachedAnalyticsData && cachedAnalyticsData.rooms) || []);
        executeVisitorSearch();
      } else {
        loadVisitorAnalytics(false);
      }
    }

    async function updateRoomDedupWindow(val) {
      const sec = Math.max(10, Math.min(3600, parseInt(val, 10) || 60));
      roomDedupWindowSec = sec;
      try {
        const fd = new FormData();
        fd.append('room_dedup_window_sec', String(sec));
        await fetch('api.php?action=update_ai_settings', { method: 'POST', body: fd });
        showToast(`Anti hitung dobel 1 ruangan diatur ke ${sec} detik`, 'success');
      } catch (e) {
        console.warn('updateRoomDedupWindow error:', e);
      }
    }

    async function executeVisitorSearch() {
      try {
        const keyword = (document.getElementById('investigation-keyword-input')?.value || '').trim();
        const category = document.getElementById('investigation-category-select')?.value || 'all';
        const dateFilter = document.getElementById('investigation-date-select')?.value || 'all';
        const roomFilter = (document.getElementById('investigation-room-select')?.value || '').trim();
        const cameraId = document.getElementById('investigation-camera-select')?.value || '0';
        activeAnalyticsRoomFilter = roomFilter;

        const grid = document.getElementById('analytics-visitors-grid');
        const feed = document.getElementById('analytics-timeline-feed');
        if (grid) grid.innerHTML = '<div style="grid-column: 1 / -1; text-align: center; padding: 2rem; color: #94a3b8;"><i class="fas fa-spinner fa-spin mr-2"></i> Mencari rekam jejak pelintas...</div>';

        const fd = new FormData();
        fd.append('keyword', keyword);
        fd.append('category', category);
        fd.append('date_filter', dateFilter);
        fd.append('room', roomFilter);
        fd.append('camera_id', cameraId);

        const res = await fetch('api.php?action=search_visitors', {
          method: 'POST',
          body: fd
        });
        const data = await res.json();
        if (!data || !data.success) {
          if (grid) grid.innerHTML = '<div style="grid-column: 1 / -1; text-align: center; padding: 2rem; color: #ef4444;">Gagal memproses pencarian.</div>';
          return;
        }

        if (Array.isArray(data.rooms)) {
          renderAnalyticsRoomFilterBar(data.rooms);
        }
        const todayStr = (cachedAnalyticsData && cachedAnalyticsData.today) ? cachedAnalyticsData.today : null;
        renderVisitorCards(data.visitors || [], todayStr);
        renderAnalyticsTimeline(data.logs || []);

      } catch (err) {
        console.error('executeVisitorSearch error:', err);
      }
    }

    function resetVisitorFilters() {
      const kw = document.getElementById('investigation-keyword-input');
      if (kw) kw.value = '';
      const cat = document.getElementById('investigation-category-select');
      if (cat) cat.value = 'all';
      const dt = document.getElementById('investigation-date-select');
      if (dt) dt.value = 'today';
      const rm = document.getElementById('investigation-room-select');
      if (rm) rm.value = '';
      activeAnalyticsRoomFilter = '';
      const cam = document.getElementById('investigation-camera-select');
      if (cam) cam.value = '0';
      loadVisitorAnalytics();
    }

    async function openVisitorDossier(visitorId) {
      try {
        const trainBtnInit = document.getElementById('btn-dossier-train');
        const trainStatusInit = document.getElementById('dossier-train-status');
        if (trainBtnInit) {
          trainBtnInit.style.display = 'none';
          trainBtnInit.disabled = false;
          trainBtnInit.innerHTML = '<i class="fas fa-brain"></i> Latih AI dari Foto';
        }
        if (trainStatusInit) {
          trainStatusInit.style.display = 'none';
          trainStatusInit.textContent = '';
        }
        openModal('modalVisitorDossier');

        const nameEl = document.getElementById('dossier-name');
        const photoEl = document.getElementById('dossier-photo');
        const badgeEl = document.getElementById('dossier-badge');
        const idEl = document.getElementById('dossier-id');
        const firstSeenEl = document.getElementById('dossier-first-seen');
        const lastSeenEl = document.getElementById('dossier-last-seen');
        const totalVisitsEl = document.getElementById('dossier-total-visits');
        const notesEl = document.getElementById('dossier-notes');
        const dailyEl = document.getElementById('dossier-daily-breakdown');
        const timelineEl = document.getElementById('dossier-timeline-list');

        if (nameEl) nameEl.textContent = 'Memuat Dossier Investigasi...';
        if (dailyEl) dailyEl.innerHTML = '<div style="padding: 1rem; text-align: center; color: #94a3b8;"><i class="fas fa-spinner fa-spin mr-2"></i> Mengambil data kunjungan per tanggal...</div>';
        if (timelineEl) timelineEl.innerHTML = '<div style="padding: 1rem; text-align: center; color: #94a3b8;"><i class="fas fa-spinner fa-spin mr-2"></i> Mengambil bukti snapshot kejadian...</div>';

        const res = await fetch(`api.php?action=get_visitor_detail&visitor_id=${encodeURIComponent(visitorId)}`);
        const data = await res.json();
        if (!data || !data.success || !data.profile) {
          alert(data.message || 'Gagal memuat profil pelintas.');
          closeModal('modalVisitorDossier');
          return;
        }

        const p = data.profile;
        currentDossierProfile = p;

        if (nameEl) nameEl.textContent = p.name;
        if (idEl) idEl.textContent = p.id;
        if (firstSeenEl) firstSeenEl.textContent = p.first_seen || '-';
        if (lastSeenEl) lastSeenEl.textContent = p.last_seen || '-';
        if (totalVisitsEl) totalVisitsEl.textContent = `${p.total_visits || 1}x Melintas / Berkunjung`;
        if (notesEl) notesEl.textContent = p.notes || 'Tidak ada catatan investigasi khusus.';

        const cat = (p.category || 'stranger').toLowerCase();
        const isAnonVis = cat === 'stranger' || String(p.id || '').toUpperCase().startsWith('VIS-');
        const trainBtn = document.getElementById('btn-dossier-train');
        if (trainBtn) {
          trainBtn.style.display = isAnonVis ? 'none' : 'inline-flex';
        }
        if (badgeEl) {
          if (cat === 'employee') badgeEl.className = 'badge-cat badge-employee';
          else if (cat === 'stranger') badgeEl.className = 'badge-cat badge-stranger';
          else if (cat === 'vip') badgeEl.className = 'badge-cat badge-vip';
          else if (cat === 'blacklist') badgeEl.className = 'badge-cat badge-blacklist';
          else badgeEl.className = 'badge-cat badge-guest';
          badgeEl.textContent = cat.toUpperCase();
        }

        if (photoEl) {
          if (p.photo && p.photo.trim() !== '') {
            const photoSrc = p.photo.startsWith('assets/') ? ('../' + p.photo) : (p.photo.startsWith('http') || p.photo.startsWith('data:') ? p.photo : ('../' + p.photo));
            photoEl.innerHTML = `<img src="${escapeHtml(photoSrc)}" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.outerHTML='<div style=\\'width:100%;height:100%;display:flex;align-items:center;justify-content:center;background:#1e293b;color:#94a3b8;\\'><i class=\\'fas fa-user\\'></i></div>'">`;
          } else {
            photoEl.innerHTML = `<div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; background: #1e293b; color: #94a3b8; font-size: 2rem;"><i class="fas fa-user"></i></div>`;
          }
        }

        // Render Daily Breakdown Table
        const breakdown = data.daily_breakdown || [];
        if (breakdown.length === 0) {
          if (dailyEl) dailyEl.innerHTML = '<div style="padding: 1rem; text-align: center; color: #64748b;">Belum ada catatan kunjungan harian terperinci.</div>';
        } else {
          let tableHtml = `
            <div class="dossier-table-wrap" tabindex="0" role="region" aria-label="Rincian kunjungan per tanggal">
              <table class="dossier-daily-table">
                <thead>
                  <tr style="background: rgba(30, 41, 59, 0.9); border-bottom: 1px solid var(--border-color); color: #94a3b8;">
                    <th scope="col" style="padding: 8px 12px;"><i class="fas fa-calendar-day mr-1" aria-hidden="true"></i> Tanggal</th>
                    <th scope="col" style="padding: 8px 12px; text-align: center;"><i class="fas fa-redo mr-1" aria-hidden="true"></i> Frekuensi</th>
                    <th scope="col" style="padding: 8px 12px;"><i class="fas fa-hourglass-start mr-1" aria-hidden="true"></i> Kunjungan Pertama</th>
                    <th scope="col" style="padding: 8px 12px;"><i class="fas fa-hourglass-end mr-1" aria-hidden="true"></i> Kunjungan Terakhir</th>
                    <th scope="col" style="padding: 8px 12px;"><i class="fas fa-video mr-1" aria-hidden="true"></i> Kamera Terpantau</th>
                  </tr>
                </thead>
                <tbody>
          `;
          breakdown.forEach(b => {
            const cams = Array.isArray(b.cameras) && b.cameras.length > 0 ? b.cameras.join(', ') : 'Kamera CCTV';
            const rmsHtml = Array.isArray(b.rooms) && b.rooms.length > 0
              ? ' ' + b.rooms.map(rm => `<span class="room-badge-tag" style="margin-left:3px;">${escapeHtml(rm)}</span>`).join('')
              : '';
            tableHtml += `
              <tr style="border-bottom: 1px solid rgba(255, 255, 255, 0.05);">
                <th scope="row" style="padding: 8px 12px; font-weight: 700; color: #fff;">${escapeHtml(b.date)}</th>
                <td style="padding: 8px 12px; text-align: center;"><span style="background: rgba(56, 189, 248, 0.15); color: #38bdf8; padding: 2px 8px; border-radius: 9999px; font-weight: 700;">${b.count}x</span></td>
                <td style="padding: 8px 12px; color: #cbd5e1;">${escapeHtml(b.first_time || '-')}</td>
                <td style="padding: 8px 12px; color: #cbd5e1;">${escapeHtml(b.last_time || '-')}</td>
                <td style="padding: 8px 12px; color: #94a3b8;"><span style="text-align: right;">${escapeHtml(cams)}${rmsHtml}</span></td>
              </tr>
            `;
          });
          tableHtml += '</tbody></table></div>';
          if (dailyEl) dailyEl.innerHTML = tableHtml;
        }

        // Render Evidence Timeline with Snapshots
        const timeline = data.timeline || [];
        if (timeline.length === 0) {
          if (timelineEl) timelineEl.innerHTML = '<div style="padding: 1rem; text-align: center; color: #64748b;">Belum ada bukti rekaman foto kejadian.</div>';
        } else {
          timelineEl.innerHTML = timeline.map(l => {
            let snapThumb = '';
            if (l.snapshot && l.snapshot.trim() !== '') {
              const snapSrc = l.snapshot.startsWith('assets/') ? ('../' + l.snapshot) : (l.snapshot.startsWith('http') || l.snapshot.startsWith('data:') ? l.snapshot : ('../' + l.snapshot));
              snapThumb = `
                <div style="width: 50px; height: 50px; border-radius: 6px; overflow: hidden; border: 1px solid var(--border-color); flex-shrink: 0; background: #0f172a; cursor: pointer;" onclick="window.open('${escapeHtml(snapSrc)}', '_blank')" title="Klik untuk memperbesar bukti foto">
                  <img src="${escapeHtml(snapSrc)}" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.outerHTML='<div style=\\'width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#64748b;font-size:0.8rem;\\'><i class=\\'fas fa-image\\'></i></div>'">
                </div>
              `;
            } else {
              snapThumb = `
                <div style="width: 50px; height: 50px; border-radius: 6px; background: #1e293b; display: flex; align-items: center; justify-content: center; color: #64748b; flex-shrink: 0;">
                  <i class="fas fa-camera"></i>
                </div>
              `;
            }
            const tStr = l.timestamp || `${l.date || ''} ${l.time || ''}`;
            const safeLogId = escapeHtml(String(l.id || ''));
            const safeTs = escapeHtml(String(tStr));
            const safeCam = escapeHtml(String(l.camera_title || ''));
            return `
              <div style="display: flex; align-items: center; gap: 0.75rem; padding: 0.5rem 0; border-bottom: 1px solid rgba(255, 255, 255, 0.05);">
                ${snapThumb}
                <div style="flex: 1; min-width: 0;">
                  <div style="font-weight: 700; font-size: 0.82rem; color: #fff;">
                    ${escapeHtml(l.details || l.label || 'Terdeteksi Melintas')}
                  </div>
                  <div style="font-size: 0.74rem; color: #94a3b8; margin-top: 2px; display:flex; align-items:center; gap:0.4rem; flex-wrap:wrap;">
                    <span><i class="fas fa-clock text-info mr-1"></i> ${escapeHtml(tStr)}</span>
                    <span>• <i class="fas fa-video text-info mr-1"></i> ${escapeHtml(l.camera_title || 'Kamera')}${Array.isArray(l.also_cameras) && l.also_cameras.length > 0 ? ` <span style="color:#5EEAD4;">(+${escapeHtml(l.also_cameras.join(', '))})</span>` : ''}</span>
                    ${l.camera_room ? `<span class="room-badge-tag"><i class="fas fa-door-open"></i> ${escapeHtml(l.camera_room)}</span>` : ''}
                  </div>
                </div>
                <button type="button" class="btn btn-outline btn-sm" data-log-id="${safeLogId}" data-ts="${safeTs}" data-cam="${safeCam}" onclick="deleteVisitorLogEntry(this)" title="Hapus baris log salah ini" style="padding: 0.2rem 0.45rem; min-block-size: 26px; color: #f87171; border-color: rgba(248,113,113,0.3); flex-shrink: 0;">
                  <i class="fas fa-trash-alt" style="font-size: 0.7rem;"></i>
                </button>
              </div>
            `;
          }).join('');
        }

      } catch (e) {
        console.error('openVisitorDossier error:', e);
        alert('Terjadi kesalahan saat membuka dossier pelintas.');
      }
    }

    function openRenameFromDossier() {
      if (!currentDossierProfile) return;
      openRenameVisitor(
        currentDossierProfile.id,
        currentDossierProfile.name,
        currentDossierProfile.category,
        currentDossierProfile.notes
      );
    }

    async function trainAIFromDossier() {
      if (!currentDossierProfile) return;
      const btn = document.getElementById('btn-dossier-train');
      const statusEl = document.getElementById('dossier-train-status');
      const setBanner = (ok, text) => {
        if (!statusEl) return;
        statusEl.style.display = 'block';
        statusEl.style.background = ok ? 'rgba(20, 184, 166, 0.14)' : 'rgba(229, 57, 53, 0.14)';
        statusEl.style.border = ok ? '1px solid rgba(20, 184, 166, 0.45)' : '1px solid rgba(229, 57, 53, 0.45)';
        statusEl.style.color = ok ? '#99f6e4' : '#fecaca';
        statusEl.textContent = text;
      };

      if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Melatih AI...';
      }
      setBanner(true, `Memeriksa & memverifikasi snapshot terbaru untuk ${currentDossierProfile.name}...`);

      try {
        const fd = new FormData();
        fd.append('action', 'enrich_face_from_history');
        fd.append('visitor_id', String(currentDossierProfile.id || ''));
        fd.append('name', String(currentDossierProfile.name || ''));

        const res = await fetch('api.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (!data || !data.success) {
          const msg = (data && data.message) ? data.message : 'Gagal melatih AI dari snapshot.';
          setBanner(false, msg);
          if (typeof showToast === 'function') showToast(msg, 'warning');
          return;
        }

        setBanner(true, data.message || 'Pelatihan AI selesai.');
        if (typeof showToast === 'function') {
          showToast(data.message || 'Pelatihan AI selesai.', data.added > 0 ? 'success' : 'info');
        }

        if (data.best_photo && data.photo_healed) {
          currentDossierProfile.photo = data.best_photo;
          const photoEl = document.getElementById('dossier-photo');
          if (photoEl) {
            const srcUrl = (data.best_photo.startsWith('assets/') ? ('../' + data.best_photo) : data.best_photo) + '?t=' + Date.now();
            photoEl.innerHTML = `<img src="${escapeHtml(srcUrl)}" style="width: 100%; height: 100%; object-fit: cover;">`;
          }
        }
        if (typeof loadAIFaceData === 'function') loadAIFaceData(false);
        if (typeof loadVisitorAnalytics === 'function') loadVisitorAnalytics(true);
        // Duplicate same-name cards may have been merged into one profile with a new ID -> reopen the surviving card
        if (data.new_visitor_id && currentDossierProfile && data.new_visitor_id !== currentDossierProfile.id) {
          setTimeout(() => openVisitorDossier(data.new_visitor_id), 600);
        }
      } catch (e) {
        console.error('trainAIFromDossier error:', e);
        setBanner(false, 'Terjadi kesalahan koneksi saat melatih AI dari snapshot.');
      } finally {
        if (btn) {
          btn.disabled = false;
          btn.innerHTML = '<i class="fas fa-brain"></i> Latih AI dari Foto';
        }
      }
    }
    window.trainAIFromDossier = trainAIFromDossier;

    async function deleteVisitorLogEntry(btn) {
      if (!btn || !currentDossierProfile) return;
      const ts = btn.getAttribute('data-ts') || '';
      const logId = btn.getAttribute('data-log-id') || '';
      const cam = btn.getAttribute('data-cam') || '';
      if (!confirm(`Hapus log deteksi ${ts} dari rekam jejak ${currentDossierProfile.name}?`)) return;
      btn.disabled = true;
      try {
        const fd = new FormData();
        fd.append('action', 'delete_visitor_log');
        fd.append('visitor_id', String(currentDossierProfile.id || ''));
        fd.append('log_id', logId);
        fd.append('timestamp', ts);
        fd.append('camera_title', cam);
        const res = await fetch('api.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (data && data.success) {
          if (typeof showToast === 'function') showToast(data.message, 'success');
          await openVisitorDossier(currentDossierProfile.id);
          if (typeof loadVisitorAnalytics === 'function') loadVisitorAnalytics(true);
        } else {
          alert((data && data.message) ? data.message : 'Gagal menghapus log.');
          btn.disabled = false;
        }
      } catch (e) {
        alert('Gagal menghubungi server saat menghapus log.');
        btn.disabled = false;
      }
    }
    window.deleteVisitorLogEntry = deleteVisitorLogEntry;

    function pickRenameKnownFace(name, category) {
      const nameEl = document.getElementById('rename-visitor-name');
      const catEl = document.getElementById('rename-visitor-category');
      if (nameEl) nameEl.value = name || '';
      if (catEl && category && category !== 'stranger') catEl.value = category;
    }
    window.pickRenameKnownFace = pickRenameKnownFace;

    function openRenameVisitor(id, name, category, notes) {
      const idEl = document.getElementById('rename-visitor-id');
      const codeEl = document.getElementById('rename-visitor-code');
      const nameEl = document.getElementById('rename-visitor-name');
      const catEl = document.getElementById('rename-visitor-category');
      const notesEl = document.getElementById('rename-visitor-notes');
      const knownWrap = document.getElementById('rename-visitor-known-wrap');
      const knownChips = document.getElementById('rename-visitor-known-chips');
      const hintEl = document.getElementById('rename-visitor-promote-hint');

      const isVis = String(id || '').trim().toUpperCase().startsWith('VIS-');
      const nameStr = String(name || '').trim();
      const catStr = String(category || '').trim().toLowerCase();

      if (idEl) idEl.value = id || '';
      if (codeEl) codeEl.value = id || '';
      if (nameEl) nameEl.value = (isVis && nameStr.toUpperCase().startsWith('VIS-')) ? '' : nameStr;
      // Default VIS-xxx rename away from "stranger" so user doesn't accidentally leave it unregistered
      if (catEl) catEl.value = (isVis && (!catStr || catStr === 'stranger')) ? 'guest' : (catStr || 'guest');
      if (notesEl) notesEl.value = notes || '';
      if (hintEl) hintEl.style.display = isVis ? 'block' : 'none';
      const trainWrapEl = document.getElementById('rename-visitor-train-wrap');
      const trainChkEl = document.getElementById('rename-visitor-train-ai');
      if (trainWrapEl) trainWrapEl.style.display = isVis ? 'flex' : 'none';
      if (trainChkEl) trainChkEl.checked = true;

      const knownSource = (Array.isArray(cachedAIFaces) && cachedAIFaces.length > 0)
        ? cachedAIFaces
        : (Array.isArray(cachedRegisteredFaces) ? cachedRegisteredFaces : []);
      if (knownWrap && knownChips) {
        if (isVis && knownSource.length > 0) {
          knownWrap.style.display = 'block';
          knownChips.innerHTML = knownSource.map(f => {
            const safeN = String(f.name || '').replace(/\\/g, '\\\\').replace(/'/g, "\\'");
            const safeC = String(f.category || 'employee').replace(/'/g, "\\'");
            const dot = f.category === 'vip' ? '#F2B53A' : (f.category === 'employee' ? '#7DB0FF' : '#9CA5B4');
            return `<button type="button" class="btn btn-secondary btn-sm" onclick="pickRenameKnownFace('${safeN}', '${safeC}')" style="min-block-size:24px;padding:0.12rem 0.45rem;font-size:0.71rem;"><span style="width:6px;height:6px;border-radius:50%;background:${dot};"></span>${escapeHtml(f.name)}</button>`;
          }).join('');
        } else {
          knownWrap.style.display = 'none';
          knownChips.innerHTML = '';
        }
      }

      openModal('modalRenameVisitor');
      if (nameEl) setTimeout(() => nameEl.focus(), 120);
    }

    async function handleSaveVisitorProfile(event) {
      event.preventDefault();
      try {
        const visitorId = document.getElementById('rename-visitor-id')?.value || '';
        const name = (document.getElementById('rename-visitor-name')?.value || '').trim();
        const category = document.getElementById('rename-visitor-category')?.value || 'guest';
        const notes = document.getElementById('rename-visitor-notes')?.value || '';

        if (!visitorId || !name) {
          alert('ID Pengunjung dan Nama wajib diisi.');
          return;
        }

        const fd = new FormData();
        fd.append('visitor_id', visitorId);
        fd.append('name', name);
        fd.append('category', category);
        fd.append('notes', notes);
        const trainChk = document.getElementById('rename-visitor-train-ai');
        if (trainChk && String(visitorId).toUpperCase().startsWith('VIS-')) {
          fd.append('train_ai', trainChk.checked ? '1' : '0');
        }

        const res = await fetch('api.php?action=update_visitor_profile', {
          method: 'POST',
          body: fd
        });
        const data = await res.json();
        if (data && data.success) {
          const msg = data.message || 'Profil pelintas berhasil diperbarui!';
          if (typeof showToast === 'function') showToast(msg, 'success');
          else alert('✅ ' + msg);
          closeModal('modalRenameVisitor');
          loadVisitorAnalytics(false);
          if (data.promoted && typeof loadAIFaceData === 'function') {
            loadAIFaceData(false);
          }
          if (currentDossierProfile && currentDossierProfile.id === visitorId) {
            const nextId = data.new_visitor_id || name;
            openVisitorDossier(nextId);
          }
        } else {
          alert(data.message || 'Gagal menyimpan profil.');
        }
      } catch (e) {
        console.error('handleSaveVisitorProfile error:', e);
        alert('Kesalahan koneksi saat menyimpan profil.');
      }
    }

    // Live Enterprise System Clock in Header
    function startHeaderSystemClock() {
      const el = document.getElementById('header-live-clock');
      if (!el) return;
      const tick = () => {
        const now = new Date();
        const hh = String(now.getHours()).padStart(2, '0');
        const mm = String(now.getMinutes()).padStart(2, '0');
        const ss = String(now.getSeconds()).padStart(2, '0');
        el.textContent = `${hh}:${mm}:${ss} WIB`;
      };
      tick();
      setInterval(tick, 1000);
    }

    // Auto load on init if logged in
    <?php if ($isLoggedIn): ?>
      document.addEventListener('DOMContentLoaded', () => {
        startHeaderSystemClock();
        updateClothingColorUI();
        updateFaceBoxOnlyUI();
        updateVideoSharpenUI();
        loadCameras();
        if (typeof loadCountingLineConfig === 'function') {
          loadCountingLineConfig();
        }
        if (typeof loadRangefinderConfig === 'function') {
          loadRangefinderConfig();
        }
        const urlParams = new URLSearchParams(window.location.search);
        const tabParam = urlParams.get('tab') || window.location.hash.replace('#', '');
        if (tabParam === 'analytics') {
          switchMainTab('analytics');
        } else if (tabParam === 'ai') {
          switchMainTab('ai');
        }
      });
    <?php endif; ?>
  </script>
</body>
</html>
