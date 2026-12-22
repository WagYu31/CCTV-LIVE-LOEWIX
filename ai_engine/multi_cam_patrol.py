#!/usr/bin/env python3
"""
Loewix CCTV AI Vision — 24/7 Multi-Camera Background Patrol Engine
==================================================================
Monitors ALL registered CCTV cameras continuously on the server (round-robin,
CPU-friendly single inference worker + overlapped RTSP grabber), even when no
browser is open or the operator is focused on a single channel.

Key features:
1. Smart Source Selection: prefers already-ready MediaMTX H.264 streams
   (zero extra camera slots, ~0.35s grab) without waking idle runOnDemand
   FFmpeg transcoders; falls back to direct LAN RTSP snapshot grab (~1.1s)
   when idle.
2. Full AI Stack per Camera: YOLOv8n person localization + YuNet multi-face
   detection + Triple-Model Staff/VIP/Blacklist consensus + Anonymous Auto-ID
   (VIS-001, VIS-002...) repeat-visitor tracking.
3. Turbo vs Eco Cadence: boosts scan speed (~0.25s pause) whenever the browser
   Multi-Cam AI Wall is open, and runs cool eco cadence (~1.0s pause) 24/7
   when no browser is viewing.
4. Zero Duplicate Work: skips whichever channel the operator is actively
   scanning in Single-Cam Focus mode, while still patrolling all other channels
   and streaming detections into the Real-Time Log & Visitor Analytics DB.
"""

import os
import json
import time
import logging
import threading
from concurrent.futures import ThreadPoolExecutor, as_completed
import urllib.request
import urllib.parse
from pathlib import Path
from datetime import datetime
from typing import Dict, Any, List, Optional, Callable

import cv2
import numpy as np

logger = logging.getLogger("loewix_patrol")

PROJECT_ROOT = Path(__file__).resolve().parent.parent
WEB_DB_PATH = PROJECT_ROOT / "data" / "loewix_db.json"
SNAPSHOTS_DIR = PROJECT_ROOT / "assets" / "uploads" / "snapshots"


def _set_ffmpeg_rtsp_env():
    opts = os.environ.get("OPENCV_FFMPEG_CAPTURE_OPTIONS", "")
    if "rtsp_transport" not in opts:
        os.environ["OPENCV_FFMPEG_CAPTURE_OPTIONS"] = "rtsp_transport;tcp|stimeout;4000000|analyzeduration;600000|probesize;600000"


def _read_web_db_safe() -> Dict[str, Any]:
    if not WEB_DB_PATH.exists():
        return {}
    try:
        with open(WEB_DB_PATH, "r", encoding="utf-8") as f:
            data = json.load(f)
            return data if isinstance(data, dict) else {}
    except Exception as e:
        logger.debug(f"Patrol web DB read notice: {e}")
        return {}


def _get_ready_mediamtx_paths() -> set:
    """Query MediaMTX API (2ms) for currently-ready paths so we never wake idle transcoders."""
    ready = set()
    api_base = os.environ.get("LOEWIX_MEDIAMTX_API", "").strip().rstrip("/")
    candidates = [api_base] if api_base else ["http://mediamtx:9997", "http://127.0.0.1:9997"]
    for base in candidates:
        if not base:
            continue
        try:
            req = urllib.request.Request(f"{base}/v3/paths/list", headers={"Accept": "application/json"})
            with urllib.request.urlopen(req, timeout=1.2) as resp:
                if resp.status == 200:
                    payload = json.loads(resp.read().decode("utf-8", errors="ignore"))
                    for item in (payload.get("items") or []):
                        if item.get("ready") and item.get("name"):
                            ready.add(str(item["name"]))
                    return ready
        except Exception:
            continue
    return ready


def _resolve_mediamtx_rtsp_base() -> str:
    env_rtsp = os.environ.get("LOEWIX_MEDIAMTX_RTSP", "").strip().rstrip("/")
    if env_rtsp:
        return env_rtsp
    if os.environ.get("LOEWIX_MEDIAMTX_API", "").startswith("http://mediamtx"):
        return "rtsp://mediamtx:8555"
    return "rtsp://127.0.0.1:8555"


def _grab_single_frame(rtsp_url: str) -> Optional[np.ndarray]:
    """Grab one decoded BGR frame from an RTSP stream safely with timeout."""
    if not rtsp_url:
        return None
    _set_ffmpeg_rtsp_env()
    cap = None
    try:
        cap = cv2.VideoCapture(rtsp_url, cv2.CAP_FFMPEG)
        if not cap.isOpened():
            return None
        cap.set(cv2.CAP_PROP_BUFFERSIZE, 1)
        frame = None
        # Read up to 2 frames so first valid IDR frame is cleanly decoded
        for _ in range(2):
            ok, img = cap.read()
            if ok and img is not None and img.size > 0:
                frame = img
                break
        return frame
    except Exception as e:
        logger.debug(f"Frame grab error for {rtsp_url}: {e}")
        return None
    finally:
        if cap is not None:
            try:
                cap.release()
            except Exception:
                pass


class _PersistentRtspReader:
    """
    Lightweight persistent MediaMTX FHD H.264 stream reader.
    Keeps buffer drained to the live edge via grab() and decodes ~3-4 FPS so AI Patrol
    can fetch a sharp 1600x900 FHD frame in <1ms (zero 3.5s RTSP handshake delay!).
    Auto-closes cleanly after 20s idle so idle runOnDemand transcoders sleep normally.
    """

    def __init__(self, url: str):
        self.url = url
        self._lock = threading.Lock()
        self._latest_frame: Optional[np.ndarray] = None
        self._latest_ts: float = 0.0
        self._last_used_ts: float = time.time()
        self._stop_evt = threading.Event()
        self._thread = threading.Thread(target=self._loop, daemon=True)
        self._thread.start()

    def get_frame(self, max_age_sec: float = 4.0) -> Optional[np.ndarray]:
        with self._lock:
            self._last_used_ts = time.time()
            if self._latest_frame is not None and (time.time() - self._latest_ts) <= max_age_sec:
                return self._latest_frame.copy()
            return None

    def is_alive(self) -> bool:
        return self._thread.is_alive() and not self._stop_evt.is_set()

    def stop(self):
        self._stop_evt.set()

    def _loop(self):
        _set_ffmpeg_rtsp_env()
        cap = None
        try:
            cap = cv2.VideoCapture(self.url, cv2.CAP_FFMPEG)
            if not cap.isOpened():
                return
            cap.set(cv2.CAP_PROP_BUFFERSIZE, 1)
            last_decode = 0.0
            fail_streak = 0
            while not self._stop_evt.is_set():
                if (time.time() - self._last_used_ts) > 20.0:
                    break
                ok = cap.grab()
                if not ok:
                    fail_streak += 1
                    if fail_streak >= 15:
                        break
                    time.sleep(0.05)
                    continue
                fail_streak = 0
                now = time.time()
                if (now - last_decode) >= 0.45:
                    ret, frame = cap.retrieve()
                    if ret and frame is not None and frame.size > 0:
                        with self._lock:
                            self._latest_frame = frame
                            self._latest_ts = now
                        last_decode = now
        except Exception:
            pass
        finally:
            self._stop_evt.set()
            if cap is not None:
                try:
                    cap.release()
                except Exception:
                    pass


def _save_patrol_crop(prefix: str, img: Optional[np.ndarray]) -> str:
    if img is None or getattr(img, "size", 0) == 0:
        return ""
    try:
        os.makedirs(SNAPSHOTS_DIR, exist_ok=True)
        h, w = img.shape[:2]
        scale = min(1.0, 240.0 / float(max(1, max(h, w))))
        out = cv2.resize(img, (max(32, int(round(w * scale))), max(32, int(round(h * scale)))), interpolation=cv2.INTER_AREA) if scale < 0.99 else img
        fname = f"patrol_{prefix}_{datetime.now().strftime('%Y%m%d_%H%M%S')}.jpg"
        cv2.imwrite(str(SNAPSHOTS_DIR / fname), out, [int(cv2.IMWRITE_JPEG_QUALITY), 85])
        return f"assets/uploads/snapshots/{fname}"
    except Exception:
        return ""


def _post_visitor_event_to_php(fields: Dict[str, Any]) -> bool:
    """Persist detection into visitor_profiles + ai_logs via PHP ai_analytics.php."""
    env_web = os.environ.get("LOEWIX_WEB_URL", "").strip().rstrip("/")
    candidates = [env_web] if env_web else ["http://web", "http://127.0.0.1:8098", "http://127.0.0.1:8088"]
    encoded = urllib.parse.urlencode({k: str(v) for k, v in fields.items() if v is not None}).encode("utf-8")
    for base in candidates:
        if not base:
            continue
        url = f"{base}/api/ai_analytics.php?action=log_visitor_event"
        try:
            req = urllib.request.Request(
                url,
                data=encoded,
                headers={"Content-Type": "application/x-www-form-urlencoded", "Accept": "application/json"},
                method="POST"
            )
            with urllib.request.urlopen(req, timeout=3.0) as resp:
                if resp.status == 200:
                    return True
        except Exception:
            continue
    return False


def _match_face_to_person(face_box: Dict[str, float], persons: List[Dict[str, Any]]) -> Optional[int]:
    """Attach a normalized face detection to its owning normalized person body box."""
    fx, fy, fw, fh = face_box["x"], face_box["y"], face_box["w"], face_box["h"]
    fcx = fx + fw * 0.5
    fcy = fy + fh * 0.5
    best_idx = None
    best_dist = 999.0
    for idx, p in enumerate(persons):
        pb = p["box_norm"]
        px, py, pw, ph = pb["x"], pb["y"], pb["w"], pb["h"]
        in_x = (fcx >= px - fw * 0.35) and (fcx <= px + pw + fw * 0.35)
        in_y = (fcy >= py - fh * 0.35) and (fcy <= py + ph * 0.60)
        if in_x and in_y:
            hcx = px + pw * 0.5
            hcy = py + min(ph * 0.22, fh * 0.9)
            d = float(np.hypot(fcx - hcx, fcy - hcy))
            if d < best_dist:
                best_dist = d
                best_idx = idx
    return best_idx


class MultiCamPatrolWorker:
    """Background 24/7 AI patrol across all registered cameras."""

    def __init__(self):
        self._lock = threading.RLock()
        self._thread: Optional[threading.Thread] = None
        self._stop_evt = threading.Event()
        self._enabled = True
        self._turbo_until = 0.0
        self._skip_cam_until: Dict[str, float] = {}
        self._camera_states: Dict[str, Dict[str, Any]] = {}
        self._recent_events: List[Dict[str, Any]] = []
        self._event_seq = 0
        self._last_logged_staff: Dict[str, float] = {}     # "camId:name" -> ts
        self._last_logged_room_entity: Dict[str, Any] = {} # "room_low:entity_low" -> (ts, cam_id)
        self._room_active_vis: Dict[str, Dict[str, float]] = {}  # room_low -> {vis_code: last_seen_ts}
        self._room_dedup_sec: int = 60                     # same-room cross-camera dedup window (sec)
        self._cam_active_vis: Dict[str, Dict[str, float]] = {}  # camId -> {vis_code: last_seen_ts}
        self._cam_vis_misses: Dict[str, Dict[str, int]] = {}    # camId -> {vis_code: consecutive_missed_scans}
        self._global_active_vis: Dict[str, float] = {}     # vis_code -> last_seen_ts across ALL cameras!
        self._persistent_readers: Dict[str, _PersistentRtspReader] = {}  # stream_path -> reader
        self._prev_thumb: Dict[str, np.ndarray] = {}      # camId -> 128x72 gray thumbnail for empty-room skip
        self._last_full_scan_ts: Dict[str, float] = {}    # camId -> last full inference ts
        self._last_ingest_ts: Dict[str, float] = {}        # camId -> last browser wall ingest ts
        self._focus_cam_until: Dict[str, float] = {}       # camId -> Single-Cam focus TTL (always scanned via persistent reader)
        self._cam_face_cache: Dict[str, List[Dict[str, Any]]] = {}  # camId -> stationary verified faces (25s TTL)
        self._analyze_lock = threading.Lock()
        self._analyze_frame_fn: Optional[Callable] = None
        self._auto_visitor_registry = None
        self._total_cycles = 0
        self._active_scanning_cam: Optional[str] = None

    def configure(self, analyze_frame_fn: Callable, auto_visitor_registry_obj):
        self._analyze_frame_fn = analyze_frame_fn
        self._auto_visitor_registry = auto_visitor_registry_obj

    def start(self):
        if self._thread is not None and self._thread.is_alive():
            return
        self._stop_evt.clear()
        self._thread = threading.Thread(target=self._run_loop, name="LoewixMultiCamPatrol", daemon=True)
        self._thread.start()
        logger.info("🛰️ 24/7 Multi-Cam Server AI Patrol started.")

    def stop(self):
        self._stop_evt.set()
        if self._thread is not None:
            self._thread.join(timeout=2.0)

    def set_enabled(self, enabled: bool):
        with self._lock:
            self._enabled = bool(enabled)
        logger.info(f"🛰️ Multi-Cam Server Patrol set to {'ENABLED' if enabled else 'PAUSED'}")

    def is_enabled(self) -> bool:
        with self._lock:
            return self._enabled

    def mark_wall_active(self, ttl_sec: float = 10.0, clear_skips: bool = False):
        """Boost scan cadence to turbo while the Multi-Cam AI Wall is open in a browser."""
        with self._lock:
            self._turbo_until = max(self._turbo_until, time.time() + ttl_sec)
            if clear_skips:
                self._skip_cam_until.clear()

    def mark_focus_camera(self, camera_id: Optional[str], ttl_sec: float = 12.0):
        """
        Keep scanning the camera opened in Single-Cam Focus with the sharp persistent FHD reader
        (YOLO head-ROI + upscale reads distant/seated faces that browser crops miss), so the browser
        can fuse server-verified names onto its live boxes.
        """
        if not camera_id:
            return
        with self._lock:
            cid = str(camera_id)
            self._focus_cam_until[cid] = time.time() + ttl_sec
            self._skip_cam_until.pop(cid, None)

    def _get_focus_ids(self, now: float) -> set:
        with self._lock:
            return {cid for cid, until in self._focus_cam_until.items() if now < until}

    def mark_skip_camera(self, camera_id: Optional[str], ttl_sec: float = 10.0):
        """Avoid duplicating work on the camera currently being scanned live in Single-Cam mode."""
        if not camera_id:
            return
        with self._lock:
            self._skip_cam_until[str(camera_id)] = time.time() + ttl_sec

    def _is_camera_skipped(self, camera_id: str, now: float) -> bool:
        with self._lock:
            until = self._skip_cam_until.get(str(camera_id), 0.0)
            return now < until

    def _get_cameras_and_settings(self):
        db = _read_web_db_safe()
        cams = db.get("cameras") or []
        settings = db.get("ai_settings") or {}
        auto_vis_enabled = bool(settings.get("auto_visitor_enabled", True))
        cooldown_sec = max(1, int(settings.get("auto_visitor_cooldown_sec", 5) or 5))
        daily_mode = cooldown_sec >= 86400
        self._room_dedup_sec = max(10, min(3600, int(settings.get("room_dedup_window_sec", 60) or 60)))
        return cams, auto_vis_enabled, cooldown_sec, daily_mode

    def scan_single_camera(
        self,
        cam: Dict[str, Any],
        ready_paths: set,
        auto_vis_enabled: bool,
        cooldown_sec: int,
        daily_mode: bool,
        frame_override: Optional[np.ndarray] = None,
        skip_grab: bool = False
    ) -> Dict[str, Any]:
        """Grab & analyze one camera frame, update live state, and log events."""
        cam_id = str(cam.get("id", ""))
        title = str(cam.get("title") or f"Camera {cam_id}")
        city = str(cam.get("city") or "")
        room = str(cam.get("room") or "").strip()
        room_low = room.lower()
        stream_path = str(cam.get("streamPath") or f"cam_live_{cam_id}")
        rtsp_url = str(cam.get("rtsp_url") or "")

        t0 = time.time()
        with self._lock:
            self._active_scanning_cam = cam_id

        frame = frame_override
        source_used = "wall_live" if frame is not None else "rtsp"
        if frame is None and not skip_grab:
            # Prefer already-ready MediaMTX H.264 stream (never wakes idle runOnDemand transcoders!)
            if stream_path in ready_paths:
                mtx_url = f"{_resolve_mediamtx_rtsp_base()}/{stream_path}"
                frame = _grab_single_frame(mtx_url)
                source_used = "mediamtx"
            if frame is None and rtsp_url:
                frame = _grab_single_frame(rtsp_url)
                source_used = "rtsp_direct"

        now = time.time()
        if frame is None:
            state = {
                "camera_id": cam_id,
                "title": title,
                "city": city,
                "room": room,
                "streamPath": stream_path,
                "status": "offline",
                "source": source_used,
                "last_scan_ts": now,
                "last_scan_iso": datetime.fromtimestamp(now).strftime("%H:%M:%S"),
                "scan_ms": int((now - t0) * 1000),
                "persons_count": 0,
                "persons": [],
                "faces": [],
                "recognized": []
            }
            with self._lock:
                self._camera_states[cam_id] = state
                self._active_scanning_cam = None
            return state

        # Empty-room motion skip (2ms instead of 150ms when room is completely empty & static!)
        gray_thumb = cv2.resize(cv2.cvtColor(frame, cv2.COLOR_BGR2GRAY), (128, 72), interpolation=cv2.INTER_AREA)
        with self._lock:
            prev_state = self._camera_states.get(cam_id)
            prev_thumb = self._prev_thumb.get(cam_id)
            last_full_ts = self._last_full_scan_ts.get(cam_id, 0.0)
        if (
            prev_state is not None
            and prev_state.get("status") == "online"
            and int(prev_state.get("persons_count", 0)) == 0
            and prev_thumb is not None
            and (now - last_full_ts) < 5.0
        ):
            mad = float(np.mean(np.abs(gray_thumb.astype(np.float32) - prev_thumb.astype(np.float32))))
            if mad < 1.8:
                refreshed = dict(prev_state)
                refreshed["last_scan_ts"] = time.time()
                refreshed["last_scan_iso"] = datetime.now().strftime("%H:%M:%S")
                refreshed["scan_ms"] = int((time.time() - t0) * 1000)
                with self._lock:
                    self._camera_states[cam_id] = refreshed
                    self._active_scanning_cam = None
                return refreshed

        with self._lock:
            self._prev_thumb[cam_id] = gray_thumb
            self._last_full_scan_ts[cam_id] = now

        # Determine which VIS-xxx codes are continuously visible across THIS camera, SAME ROOM, OR ANY overlapping camera!
        with self._lock:
            prev_vis_map = dict(self._cam_active_vis.get(cam_id, {}))
            prev_miss_map = dict(self._cam_vis_misses.get(cam_id, {}))
            room_vis_snap = dict(self._room_active_vis.get(room_low, {})) if room_low else {}
            global_vis_snap = dict(self._global_active_vis)
        # Keep continuous presence across overlapping cameras (CH2/CH3 in same room) & slow cycles!
        presence_window = max(65.0, float(cooldown_sec) * 3.0)
        room_presence_window = max(presence_window, float(self._room_dedup_sec))
        active_vis_for_cam = {code for code, ts in prev_vis_map.items() if (now - ts) <= presence_window}
        active_vis_for_room = {code for code, ts in room_vis_snap.items() if (now - ts) <= room_presence_window}
        active_vis_global = {code for code, ts in global_vis_snap.items() if (now - ts) <= max(35.0, float(cooldown_sec) * 2.5)}
        continuous_vis_set = active_vis_for_cam | active_vis_for_room | active_vis_global

        if self._analyze_frame_fn is None:
            with self._lock:
                self._active_scanning_cam = None
            return {}

        with self._lock:
            cached_for_cam = [
                cf for cf in self._cam_face_cache.get(cam_id, [])
                if (now - float(cf.get("verified_ts", 0.0))) <= 25.0
            ]

        with self._analyze_lock:
            try:
                analysis = self._analyze_frame_fn(
                    frame=frame,
                    location_id="default",
                    auto_visitor=auto_vis_enabled,
                    auto_visitor_cooldown_sec=cooldown_sec,
                    auto_visitor_daily=daily_mode,
                    continuous_visitor_ids=continuous_vis_set,
                    save_crops=True,
                    fast_roi_mode=True,
                    cached_faces=cached_for_cam
                )
            except TypeError:
                analysis = self._analyze_frame_fn(
                    frame=frame,
                    location_id="default",
                    auto_visitor=auto_vis_enabled,
                    auto_visitor_cooldown_sec=cooldown_sec,
                    auto_visitor_daily=daily_mode,
                    continuous_visitor_ids=continuous_vis_set,
                    save_crops=True
                )

        faces_raw = analysis.get("faces") or []
        persons_raw = analysis.get("persons") or []

        # Fuse face identities onto YOLOv8n body boxes for crisp Huawei IVS tile rendering
        persons_out = []
        for p in persons_raw:
            persons_out.append({
                "box_norm": p["box_norm"],
                "score": round(float(p.get("score", 0.5)), 3),
                "identity": "",
                "category": "guest",
                "confidence": round(float(p.get("score", 0.5)) * 100.0, 1),
                "auto_visitor_id": "",
                "visit_count": 0
            })

        seen_vis_this_frame: Dict[str, float] = {}
        recognized_summary = []
        claimed_names = set()
        claimed_vis = set()

        for f in faces_raw:
            ident = str(f.get("identity") or "STRANGER")
            cat = str(f.get("category") or "visitor")
            conf = float(f.get("confidence") or 0.0)
            av = f.get("auto_visitor")
            box_norm = f.get("box_norm")

            p_idx = _match_face_to_person(box_norm, persons_out) if (box_norm and persons_out) else None

            if ident != "STRANGER":
                name_key = ident.lower()
                if name_key in claimed_names:
                    continue
                claimed_names.add(name_key)
                if p_idx is not None:
                    persons_out[p_idx]["identity"] = ident
                    persons_out[p_idx]["category"] = cat
                    persons_out[p_idx]["confidence"] = round(conf, 1)
                else:
                    # Fallback direct head box when body occluded
                    persons_out.append({
                        "box_norm": box_norm,
                        "score": 0.9,
                        "identity": ident,
                        "category": cat,
                        "confidence": round(conf, 1),
                        "auto_visitor_id": "",
                        "visit_count": 0
                    })
                recognized_summary.append({"name": ident, "category": cat, "confidence": round(conf, 1), "is_auto_visitor": False, "visit_count": 0})
                self._record_patrol_detection(
                    cam_id=cam_id, cam_title=title, label=ident, category=cat,
                    confidence=conf, is_auto_visitor=False, visit_count=0, today_visits=0,
                    is_new_visit=False, snapshot_path=f.get("_snapshot_path", ""),
                    crop_img=f.get("_crop_img"), now=now, cam_room=room
                )
            elif av and av.get("visitor_code"):
                vcode = str(av["visitor_code"]).upper()
                if vcode in claimed_vis:
                    continue
                claimed_vis.add(vcode)
                vcount = int(av.get("visit_count", 1))
                vtoday = int(av.get("today_visits", 1))
                av_sim = float(av.get("match_similarity") or 0.0)
                vis_conf = 85.0 if av.get("is_new_visitor") else round(min(98.0, max(68.0, 50.0 + av_sim * 55.0)), 1)
                seen_vis_this_frame[vcode] = now
                if p_idx is not None:
                    persons_out[p_idx]["auto_visitor_id"] = vcode
                    persons_out[p_idx]["visit_count"] = vcount
                    persons_out[p_idx]["category"] = "stranger"
                    persons_out[p_idx]["confidence"] = vis_conf
                else:
                    persons_out.append({
                        "box_norm": box_norm,
                        "score": 0.85,
                        "identity": "",
                        "category": "stranger",
                        "confidence": vis_conf,
                        "auto_visitor_id": vcode,
                        "visit_count": vcount
                    })
                recognized_summary.append({"name": vcode, "category": "stranger", "confidence": vis_conf, "is_auto_visitor": True, "visit_count": vcount})
                if av.get("is_new_visitor") or av.get("is_new_visit"):
                    self._record_patrol_detection(
                        cam_id=cam_id, cam_title=title, label=vcode, category="stranger",
                        confidence=vis_conf, is_auto_visitor=True, visit_count=vcount, today_visits=vtoday,
                        is_new_visit=True, snapshot_path=av.get("snapshot_path", ""),
                        crop_img=None, now=now, cam_room=room
                    )

        # Refresh active VIS-xxx presence map for this camera:
        # Allow up to 2 consecutive scans without visible face while people are still present in the room
        # (prevents seated desk workers glancing down at their keyboard from incrementing visit counts!)
        next_vis_map = dict(seen_vis_this_frame)
        next_miss_map: Dict[str, int] = {code: 0 for code in seen_vis_this_frame}
        for old_code, old_ts in prev_vis_map.items():
            if old_code in next_vis_map:
                continue
            misses = int(prev_miss_map.get(old_code, 0)) + 1
            if len(persons_out) > 0 and misses <= 2 and (now - old_ts) <= presence_window:
                next_vis_map[old_code] = old_ts
                next_miss_map[old_code] = misses

        with self._lock:
            self._cam_active_vis[cam_id] = next_vis_map
            self._cam_vis_misses[cam_id] = next_miss_map
            if room_low:
                rm_map = self._room_active_vis.setdefault(room_low, {})
                for code in seen_vis_this_frame:
                    rm_map[code] = now
                prune_rm = max(120.0, float(self._room_dedup_sec) * 2.0)
                self._room_active_vis[room_low] = {c: t for c, t in rm_map.items() if (now - t) <= prune_rm}
            for code in seen_vis_this_frame:
                self._global_active_vis[code] = now
            # Prune stale global presence entries (> 120s unseen on ALL cameras)
            self._global_active_vis = {c: t for c, t in self._global_active_vis.items() if (now - t) <= 120.0}
            if next_vis_map and self._auto_visitor_registry is not None:
                self._auto_visitor_registry.touch_active_visitors(list(next_vis_map.keys()), now_ts=now)

        # Clean NMS deduplication on persons_out so overlapping Tamu + VIS/Staff boxes never clutter small Wall tiles!
        if len(persons_out) > 1:
            def _prio(p):
                if p.get("identity"):
                    return 300.0 + float(p.get("confidence", 0.0))
                if p.get("auto_visitor_id"):
                    return 200.0 + float(p.get("visit_count", 1))
                return float(p.get("score", 0.0)) * 100.0

            ordered = sorted(persons_out, key=_prio, reverse=True)
            kept = []
            for cand in ordered:
                cb = cand["box_norm"]
                cx1, cy1, cx2, cy2 = cb["x"], cb["y"], cb["x"] + cb["w"], cb["y"] + cb["h"]
                c_area = max(1e-6, cb["w"] * cb["h"])
                dup = False
                for kp in kept:
                    kb = kp["box_norm"]
                    kx1, ky1, kx2, ky2 = kb["x"], kb["y"], kb["x"] + kb["w"], kb["y"] + kb["h"]
                    iw = max(0.0, min(cx2, kx2) - max(cx1, kx1))
                    ih = max(0.0, min(cy2, ky2) - max(cy1, ky1))
                    inter = iw * ih
                    if inter <= 0.0:
                        continue
                    k_area = max(1e-6, kb["w"] * kb["h"])
                    iou = inter / max(1e-6, c_area + k_area - inter)
                    contain = inter / min(c_area, k_area)
                    if iou >= 0.45 or (contain >= 0.72 and not cand.get("identity")):
                        dup = True
                        break
                if not dup:
                    kept.append(cand)
            persons_out = kept

        # Strip raw numpy crops/vectors from public faces list & refresh stationary-face cache (25s TTL)
        public_faces = []
        next_face_cache = []
        for f in faces_raw:
            pf = {k: v for k, v in f.items() if not k.startswith("_")}
            public_faces.append(pf)
            sf_vec = f.get("_sf_vec")
            if sf_vec is not None and f.get("box_norm"):
                is_named = bool(f.get("identity") and f.get("identity") != "STRANGER")
                av_obj = f.get("auto_visitor")
                is_vis = bool(isinstance(av_obj, dict) and av_obj.get("visitor_code"))
                if is_named or is_vis:
                    next_face_cache.append({
                        "box_norm": dict(f["box_norm"]),
                        "sf_vec": sf_vec,
                        "entry": pf,
                        "verified_ts": float(f.get("_verified_ts", now))
                    })
        with self._lock:
            self._cam_face_cache[cam_id] = next_face_cache

        scan_ms = int((time.time() - t0) * 1000)
        state = {
            "camera_id": cam_id,
            "title": title,
            "city": city,
            "room": room,
            "streamPath": stream_path,
            "status": "online",
            "source": source_used,
            "last_scan_ts": time.time(),
            "last_scan_iso": datetime.now().strftime("%H:%M:%S"),
            "scan_ms": scan_ms,
            "frame_w": int(analysis.get("frame_w", frame.shape[1])),
            "frame_h": int(analysis.get("frame_h", frame.shape[0])),
            "persons_count": len(persons_out),
            "persons": persons_out,
            "faces": public_faces,
            "recognized": recognized_summary
        }
        with self._lock:
            self._camera_states[cam_id] = state
            self._active_scanning_cam = None
        return state

    def _record_patrol_detection(
        self,
        cam_id: str,
        cam_title: str,
        label: str,
        category: str,
        confidence: float,
        is_auto_visitor: bool,
        visit_count: int,
        today_visits: int,
        is_new_visit: bool,
        snapshot_path: str,
        crop_img: Optional[np.ndarray],
        now: float,
        cam_room: str = ""
    ):
        room_clean = str(cam_room or "").strip()
        room_low = room_clean.lower()
        room_dedup_sec = float(max(10, int(getattr(self, "_room_dedup_sec", 60) or 60)))

        # Debounce registered staff per camera (30s) AND across same-room cameras (room_dedup_sec)
        if not is_auto_visitor:
            key = f"{cam_id}:{label.lower()}"
            last_t = self._last_logged_staff.get(key, 0.0)
            if (now - last_t) < 30.0:
                return
            if room_low:
                rkey = f"{room_low}:{label.lower()}"
                prev_rm = self._last_logged_room_entity.get(rkey)
                if prev_rm and (now - float(prev_rm[0])) < room_dedup_sec:
                    return
                self._last_logged_room_entity[rkey] = (now, cam_id)
            self._last_logged_staff[key] = now
        elif room_low:
            # Auto-ID VIS-xxx: suppress cross-camera double-counting within the SAME room
            rkey = f"{room_low}:{label.lower()}"
            prev_rm = self._last_logged_room_entity.get(rkey)
            if prev_rm and str(prev_rm[1]) != str(cam_id) and (now - float(prev_rm[0])) < room_dedup_sec:
                return
            self._last_logged_room_entity[rkey] = (now, cam_id)

        snap = snapshot_path
        if not snap and crop_img is not None:
            snap = _save_patrol_crop(f"{cam_id}_{label[:12]}", crop_img)

        with self._lock:
            self._event_seq += 1
            ev = {
                "event_id": self._event_seq,
                "timestamp": now,
                "time_str": datetime.fromtimestamp(now).strftime("%H:%M:%S"),
                "camera_id": cam_id,
                "camera_title": cam_title,
                "camera_room": room_clean,
                "label": label,
                "category": category,
                "confidence": round(float(confidence), 1),
                "is_auto_visitor": is_auto_visitor,
                "visit_count": visit_count,
                "snapshot": snap
            }
            self._recent_events.insert(0, ev)
            if len(self._recent_events) > 80:
                self._recent_events = self._recent_events[:80]

        # Persist asynchronously to PHP Visitor Analytics DB (works 24/7 even with browser closed!)
        payload = {
            "label": label,
            "category": "stranger" if is_auto_visitor else category,
            "camera_id": cam_id,
            "camera_title": cam_title,
            "camera_room": room_clean,
            "direction": "melintas",
            "confidence": round(float(confidence), 1),
            "person_id": label if is_auto_visitor else "",
            "snapshot": snap
        }
        if is_auto_visitor:
            payload["auto_visitor_id"] = label
            payload["authoritative_visits"] = max(1, visit_count)
            payload["authoritative_today_visits"] = max(1, today_visits)

        threading.Thread(target=_post_visitor_event_to_php, args=(payload,), daemon=True).start()

    def ingest_browser_frame(self, camera_id: str, frame: np.ndarray) -> Dict[str, Any]:
        """
        Ultra-fast (~120ms) frame analysis for an already-playing Multi-Cam AI Wall tile.
        Eliminates 3-4s RTSP handshake latency so all 6 tiles get live AI boxes in ~1-2 seconds!
        """
        cams, auto_vis_enabled, cooldown_sec, daily_mode = self._get_cameras_and_settings()
        cam_id_str = str(camera_id)
        cam_obj = next((c for c in cams if str(c.get("id", "")) == cam_id_str), None)
        if cam_obj is None:
            cam_obj = {"id": cam_id_str, "title": f"Camera {cam_id_str}", "city": "", "streamPath": f"cam_live_{cam_id_str}", "rtsp_url": ""}
        with self._lock:
            self._last_ingest_ts[cam_id_str] = time.time()
            self._turbo_until = max(self._turbo_until, time.time() + 12.0)
        return self.scan_single_camera(
            cam=cam_obj,
            ready_paths=set(),
            auto_vis_enabled=auto_vis_enabled,
            cooldown_sec=cooldown_sec,
            daily_mode=daily_mode,
            frame_override=frame
        )

    def get_status(self, since_event_id: int = 0) -> Dict[str, Any]:
        now = time.time()
        with self._lock:
            is_turbo = now < self._turbo_until
            cams_out = {}
            online_cnt = 0
            total_persons = 0
            for cid, st in self._camera_states.items():
                age = round(max(0.0, now - float(st.get("last_scan_ts", now))), 1)
                copy_st = dict(st)
                copy_st["age_sec"] = age
                copy_st["is_scanning_now"] = (self._active_scanning_cam == cid)
                cams_out[cid] = copy_st
                is_skipped_live = self._is_camera_skipped(cid, now)
                if st.get("status") == "online" and (age < 65.0 or is_skipped_live):
                    online_cnt += 1
                    total_persons += int(st.get("persons_count", 0))
            new_events = [e for e in self._recent_events if e["event_id"] > since_event_id][:25]
            return {
                "success": True,
                "enabled": self._enabled,
                "mode": "turbo" if is_turbo else "eco_24_7",
                "total_cycles": self._total_cycles,
                "online_cameras": online_cnt,
                "tracked_cameras": len(cams_out),
                "total_persons_detected": total_persons,
                "active_scanning_camera": self._active_scanning_cam,
                "latest_event_id": self._event_seq,
                "cameras": cams_out,
                "events": new_events
            }

    def _run_loop(self):
        # Short boot delay so FAISS & models finish warming up cleanly first
        time.sleep(2.5)
        while not self._stop_evt.is_set():
            try:
                if not self.is_enabled():
                    time.sleep(1.0)
                    continue

                cams, auto_vis_enabled, cooldown_sec, daily_mode = self._get_cameras_and_settings()
                if not cams:
                    time.sleep(3.0)
                    continue

                ready_paths = _get_ready_mediamtx_paths()
                scanned_any = False

                # Filter cameras that actually need a server RTSP grab (skip active single-cam & freshly wall-ingested tiles!)
                now_cycle = time.time()
                due_cams = []
                for cam in cams:
                    cam_id = str(cam.get("id", ""))
                    if not cam_id:
                        continue
                    if self._is_camera_skipped(cam_id, now_cycle):
                        continue
                    with self._lock:
                        last_ing = self._last_ingest_ts.get(cam_id, 0.0)
                    if (now_cycle - last_ing) < 7.0:
                        continue
                    due_cams.append(cam)

                if due_cams:
                    with self._lock:
                        is_turbo_now = time.time() < self._turbo_until

                    # Prune dead/stale persistent readers
                    for sp_key in list(self._persistent_readers.keys()):
                        if (not self._persistent_readers[sp_key].is_alive()) or (sp_key not in ready_paths):
                            self._persistent_readers[sp_key].stop()
                            del self._persistent_readers[sp_key]

                    # Non-blocking Turbo path when Multi-Cam Wall is open:
                    # Immediately analyze every camera whose persistent FHD reader already has a live frame (<1ms!),
                    # and spin up readers asynchronously without stalling the whole 6-camera cycle!
                    if is_turbo_now:
                        ready_frames = []
                        fallback_cams = []
                        for c in due_cams:
                            sp = str(c.get("streamPath") or f"cam_live_{c.get('id', '')}")
                            if sp in ready_paths:
                                mtx_url = f"{_resolve_mediamtx_rtsp_base()}/{sp}"
                                rdr = self._persistent_readers.get(sp)
                                if rdr is None or not rdr.is_alive():
                                    rdr = _PersistentRtspReader(mtx_url)
                                    self._persistent_readers[sp] = rdr
                                fr = rdr.get_frame(max_age_sec=3.0)
                                if fr is not None:
                                    ready_frames.append((c, fr))
                                else:
                                    fallback_cams.append(c)
                            else:
                                fallback_cams.append(c)

                        for cam, grabbed_frame in ready_frames:
                            if self._stop_evt.is_set() or not self.is_enabled():
                                break
                            try:
                                self.scan_single_camera(
                                    cam=cam,
                                    ready_paths=ready_paths,
                                    auto_vis_enabled=auto_vis_enabled,
                                    cooldown_sec=cooldown_sec,
                                    daily_mode=daily_mode,
                                    frame_override=grabbed_frame,
                                    skip_grab=True
                                )
                                scanned_any = True
                            except Exception as cam_err:
                                logger.warning(f"Patrol turbo scan notice: {cam_err}")
                            if self._stop_evt.wait(0.03):
                                break

                        # Only do brief fallback grab if NO persistent readers were warmed up yet
                        if not ready_frames and fallback_cams:
                            self._stop_evt.wait(0.35)
                    else:
                        # Single-Cam Focus camera: scan first via persistent FHD reader (<1ms grab, no RTSP handshake)
                        focus_ids = self._get_focus_ids(time.time())
                        if focus_ids:
                            eco_cams = []
                            for c in due_cams:
                                cid_f = str(c.get("id", ""))
                                sp_f = str(c.get("streamPath") or f"cam_live_{cid_f}")
                                if cid_f in focus_ids and sp_f in ready_paths:
                                    rdr_f = self._persistent_readers.get(sp_f)
                                    if rdr_f is None or not rdr_f.is_alive():
                                        rdr_f = _PersistentRtspReader(f"{_resolve_mediamtx_rtsp_base()}/{sp_f}")
                                        self._persistent_readers[sp_f] = rdr_f
                                    fr_f = rdr_f.get_frame(max_age_sec=3.0)
                                    if fr_f is not None:
                                        try:
                                            self.scan_single_camera(
                                                cam=c,
                                                ready_paths=ready_paths,
                                                auto_vis_enabled=auto_vis_enabled,
                                                cooldown_sec=cooldown_sec,
                                                daily_mode=daily_mode,
                                                frame_override=fr_f,
                                                skip_grab=True
                                            )
                                            scanned_any = True
                                        except Exception as f_err:
                                            logger.warning(f"Patrol focus scan notice: {f_err}")
                                    continue
                                eco_cams.append(c)
                            # Other cameras: slower eco round (at most every ~6s) so the focused channel stays fast
                            if eco_cams and (time.time() - getattr(self, "_last_eco_round_ts", 0.0)) >= 6.0:
                                due_cams = eco_cams
                                self._last_eco_round_ts = time.time()
                            else:
                                due_cams = []

                        # Eco 24/7 mode (browser closed): grab concurrently via 3-worker pool
                        def _grab_for_cam(c):
                            sp = str(c.get("streamPath") or f"cam_live_{c.get('id', '')}")
                            ru = str(c.get("rtsp_url") or "")
                            fr = None
                            if sp in ready_paths:
                                fr = _grab_single_frame(f"{_resolve_mediamtx_rtsp_base()}/{sp}")
                            if fr is None and ru:
                                fr = _grab_single_frame(ru)
                            return c, fr

                        with ThreadPoolExecutor(max_workers=max(1, min(3, len(due_cams)))) as pool:
                            futures = [pool.submit(_grab_for_cam, c) for c in due_cams]
                            for fut in as_completed(futures):
                                if self._stop_evt.is_set() or not self.is_enabled():
                                    break
                                try:
                                    cam, grabbed_frame = fut.result()
                                    self.scan_single_camera(
                                        cam=cam,
                                        ready_paths=ready_paths,
                                        auto_vis_enabled=auto_vis_enabled,
                                        cooldown_sec=cooldown_sec,
                                        daily_mode=daily_mode,
                                        frame_override=grabbed_frame,
                                        skip_grab=True
                                    )
                                    scanned_any = True
                                except Exception as cam_err:
                                    logger.warning(f"Patrol scan notice: {cam_err}")
                                if self._stop_evt.wait(0.05):
                                    break

                with self._lock:
                    self._total_cycles += 1
                    is_turbo = time.time() < self._turbo_until
                if not scanned_any:
                    self._stop_evt.wait(1.0)
                elif not is_turbo:
                    self._stop_evt.wait(0.6)
            except Exception as loop_err:
                logger.warning(f"Patrol loop notice: {loop_err}")
                self._stop_evt.wait(2.0)


multi_cam_patrol = MultiCamPatrolWorker()
