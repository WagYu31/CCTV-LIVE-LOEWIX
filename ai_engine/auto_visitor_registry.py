#!/usr/bin/env python3
"""
Loewix CCTV AI Vision — Anonymous Repeat-Visitor Auto-ID Registry
=================================================================
Retail-grade (Alfamart / HoloSens style) anonymous repeat-visitor re-identification.
Automatically generates persistent visitor IDs (VIS-001, VIS-002, ...) for unknown
faces that are NOT registered staff/VIP/blacklist, and tracks how many times each
unique unknown visitor returns across seconds, hours, days, or weeks.

Design safeguards:
1. Completely isolated from Registered Staff / VIP / Blacklist FAISS databases.
2. Registered-Staff Shield: refuses to mint a VIS-xxx ID if a face has borderline
   similarity (>= 0.34) to any registered person (prevents blurry/side-angled staff
   from spawning duplicate VIS-xxx IDs).
3. Dual-Model Anti-Duplicate Gate: fast SFace 128-D (~3ms) matching + ArcFace 512-D
   confirmation on borderline matches & before minting new IDs.
4. Presence-Aware Cooldown: continuously tracked on-screen people (e.g. seated at
   desks or standing at counters) never inflate counts; once they leave camera view
   for >= cooldown_sec (default 5s for fast demo, configurable up to 30m or 1x/day)
   and return, their visit counter increments immediately.
"""

import os
import time
import logging
import threading
from pathlib import Path
from datetime import datetime
from typing import Dict, Any, List, Optional, Tuple

import cv2
import numpy as np

from ai_engine.database import get_db_connection

logger = logging.getLogger("loewix_auto_visitor")

PROJECT_ROOT = Path(__file__).resolve().parent.parent
SNAPSHOTS_DIR = PROJECT_ROOT / "assets" / "uploads" / "snapshots"


def _is_lower_face_occluded(aligned_bgr: Optional[np.ndarray]) -> bool:
    """
    Detect when the mouth/chin is physically hidden behind a dark/grey monitor bezel on a color
    frame (e.g. VIS-013 / Gambar 6 peeking over a screen). Skips grayscale/IR cameras where the
    upper nose/cheek patch has low chroma (R-B < 12).
    """
    if aligned_bgr is None or getattr(aligned_bgr, "ndim", 0) != 3 or aligned_bgr.shape[0] < 48 or aligned_bgr.shape[1] < 48:
        return False
    h, w = aligned_bgr.shape[:2]
    upper = aligned_bgr[int(h * 0.38):int(h * 0.58), int(w * 0.30):int(w * 0.70)].astype(np.float32)
    lower = aligned_bgr[int(h * 0.68):int(h * 0.88), int(w * 0.28):int(w * 0.72)].astype(np.float32)
    if upper.size == 0 or lower.size == 0:
        return False
    up_luma = float(upper.mean())
    lo_luma = float(lower.mean())
    lo_std = float(lower.std())
    up_rb = float((upper[:, :, 2] - upper[:, :, 0]).mean())
    lo_rb = float((lower[:, :, 2] - lower[:, :, 0]).mean())
    # Flat dark monitor bezel blocking mouth (works on IR/grayscale too)
    if lo_luma < 42.0 and lo_std < 14.0 and up_luma > lo_luma + 18.0:
        return True
    # Color frame: warm skin chroma on nose/cheeks (R-B >= 16) while mouth collapses to neutral grey/black/silver bezel
    # (e.g. VIS-013: 55.7 -> 5.5, Gambar 6: 53.5 -> -0.6; normal faces stay >= 37.1)
    if up_rb >= 16.0 and lo_rb <= min(8.0, up_rb * 0.22):
        return True
    return False


def _is_same_visitor_dual(sf_sim: float, arc_sim: float, has_arc: bool = True) -> bool:
    """
    Dual-model same-person check calibrated on real office CCTV pairs (10/10):
    - Same person across downward/occluded/smiling angles: SFace 0.538-0.586, ArcFace 0.325-0.631 -> True
    - Different people & identical twins (even glasses ArcFace 0.557, twins 0.450/0.515): SFace <= 0.450 -> False
    """
    if has_arc:
        return (
            (sf_sim >= 0.48 and arc_sim >= 0.32)
            or (sf_sim >= 0.54 and arc_sim >= 0.24)
            or (sf_sim >= 0.60)
        )
    return sf_sim >= 0.56


def _centroid_vec(vecs: Optional[List[np.ndarray]]) -> Optional[np.ndarray]:
    if not vecs:
        return None
    mean = np.mean(np.vstack(vecs), axis=0).astype(np.float32)
    nrm = float(np.linalg.norm(mean))
    if nrm < 1e-8:
        return None
    return mean / nrm


def _l2_normalize(vec: Optional[List[float]]) -> Optional[np.ndarray]:
    if vec is None:
        return None
    arr = np.asarray(vec, dtype=np.float32).reshape(-1)
    norm = float(np.linalg.norm(arr))
    if norm < 1e-8:
        return None
    return arr / norm


def _compute_sharpness(img: Optional[np.ndarray]) -> float:
    if img is None or img.size == 0:
        return 0.0
    try:
        gray = cv2.cvtColor(img, cv2.COLOR_BGR2GRAY) if img.ndim == 3 else img
        return float(cv2.Laplacian(gray, cv2.CV_64F).var())
    except Exception:
        return 0.0


def _is_plausible_human_face(aligned_bgr: Optional[np.ndarray]) -> bool:
    """
    Reject non-face background hallucinations (e.g. yellow shoe racks, doorways, shelves, flat blurs)
    before minting a new VIS-xxx ID. Skips color/skin checks on grayscale/IR night-vision frames.
    """
    if aligned_bgr is None or getattr(aligned_bgr, "ndim", 0) != 3 or aligned_bgr.shape[0] < 48 or aligned_bgr.shape[1] < 48:
        return False
    h, w = aligned_bgr.shape[:2]
    center = aligned_bgr[int(h * 0.20):int(h * 0.80), int(w * 0.20):int(w * 0.80)]
    if center.size == 0:
        return False
    gray = cv2.cvtColor(center, cv2.COLOR_BGR2GRAY)
    if float(gray.std()) < 14.0:
        return False
    c_f = center.astype(np.float32)
    chroma = float(np.abs(c_f[:, :, 2] - c_f[:, :, 0]).mean() + np.abs(c_f[:, :, 2] - c_f[:, :, 1]).mean())
    if chroma >= 10.0:
        ycrcb = cv2.cvtColor(center, cv2.COLOR_BGR2YCrCb)
        skin_mask = (
            (ycrcb[:, :, 1] >= 126) & (ycrcb[:, :, 1] <= 182)
            & (ycrcb[:, :, 2] >= 72) & (ycrcb[:, :, 2] <= 136)
        )
        if float(skin_mask.mean()) < 0.20:
            return False
        hsv = cv2.cvtColor(center, cv2.COLOR_BGR2HSV)
        # Reject vivid non-skin hues (bright yellow/green/cyan/blue racks, crates, signs)
        vivid_non_skin = (hsv[:, :, 0] >= 30) & (hsv[:, :, 0] <= 155) & (hsv[:, :, 1] >= 95)
        if float(vivid_non_skin.mean()) > 0.35:
            return False
    return True


def _save_visitor_thumbnail(
    visitor_code: str,
    crop_img: Optional[np.ndarray],
    fallback_img: Optional[np.ndarray],
    face_box_norm: Optional[Dict[str, Any]] = None
) -> str:
    """Save a crisp face-centered portrait thumbnail for an auto-generated visitor."""
    src = crop_img if (crop_img is not None and crop_img.size > 0) else fallback_img
    if src is None or src.size == 0:
        return ""
    try:
        os.makedirs(SNAPSHOTS_DIR, exist_ok=True)
        h, w = src.shape[:2]
        # When crop_img is a wide body/hallway box and we know the face location, tighten around head+shoulders
        if (
            crop_img is not None
            and src is crop_img
            and isinstance(face_box_norm, dict)
            and h >= 60 and w >= 60
        ):
            fx_n = float(face_box_norm.get("x", 0.0))
            fy_n = float(face_box_norm.get("y", 0.0))
            fw_n = float(face_box_norm.get("w", 0.0))
            fh_n = float(face_box_norm.get("h", 0.0))
            if 0.05 <= fw_n <= 0.78 and 0.05 <= fh_n <= 0.78:
                fx = fx_n * w
                fy = fy_n * h
                fw = fw_n * w
                fh = fh_n * h
                x1 = max(0, int(round(fx - fw * 0.65)))
                y1 = max(0, int(round(fy - fh * 0.55)))
                x2 = min(w, int(round(fx + fw * 1.65)))
                y2 = min(h, int(round(fy + fh * 1.90)))
                if (x2 - x1) >= 48 and (y2 - y1) >= 48:
                    src = crop_img[y1:y2, x1:x2]
                    h, w = src.shape[:2]
        max_side = 240
        scale = min(1.0, max_side / float(max(1, max(h, w))))
        if scale < 0.99:
            out_img = cv2.resize(src, (max(32, int(round(w * scale))), max(32, int(round(h * scale)))), interpolation=cv2.INTER_AREA)
        else:
            out_img = src
        safe_code = "".join(c for c in visitor_code if c.isalnum() or c in ("-", "_"))
        filename = f"vis_{safe_code}.jpg"
        out_path = SNAPSHOTS_DIR / filename
        cv2.imwrite(str(out_path), out_img, [int(cv2.IMWRITE_JPEG_QUALITY), 88])
        return f"assets/uploads/snapshots/{filename}"
    except Exception as e:
        logger.warning(f"Failed saving visitor thumbnail for {visitor_code}: {e}")
        return ""


class AutoVisitorRegistry:
    """Thread-safe persistent biometric gallery for anonymous repeat visitors (VIS-001..)."""

    def __init__(self):
        self._lock = threading.RLock()
        self._visitors: Dict[int, Dict[str, Any]] = {}          # id -> metadata dict
        self._code_to_id: Dict[str, int] = {}                  # "VIS-001" -> id
        self._sf_ids: List[int] = []                           # parallel list of visitor_id
        self._sf_vecs: List[np.ndarray] = []                   # parallel list of 128-D L2-norm vecs
        self._arc_ids: List[int] = []                          # parallel list of visitor_id
        self._arc_vecs: List[np.ndarray] = []                  # parallel list of 512-D L2-norm vecs
        self._pending_candidates: List[Dict[str, Any]] = []    # multi-frame staging pool before minting new VIS-xxx
        self._initialized = False

    def init_and_load(self):
        """Create SQLite tables if needed and load all active VIS-xxx profiles into RAM."""
        with self._lock:
            conn = get_db_connection()
            cur = conn.cursor()
            cur.execute("""
            CREATE TABLE IF NOT EXISTS auto_visitors (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                visitor_code TEXT UNIQUE NOT NULL,
                visit_count INTEGER NOT NULL DEFAULT 1,
                today_date TEXT NOT NULL,
                today_visits INTEGER NOT NULL DEFAULT 1,
                first_seen_ts REAL NOT NULL,
                last_seen_ts REAL NOT NULL,
                last_visit_ts REAL NOT NULL,
                best_quality REAL NOT NULL DEFAULT 0.0,
                snapshot_path TEXT DEFAULT '',
                promoted_to_name TEXT DEFAULT '',
                is_active INTEGER NOT NULL DEFAULT 1
            );
            """)
            cur.execute("""
            CREATE TABLE IF NOT EXISTS auto_visitor_vectors (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                visitor_id INTEGER NOT NULL,
                model_type TEXT NOT NULL,
                vector_blob BLOB NOT NULL,
                quality REAL DEFAULT 0.0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (visitor_id) REFERENCES auto_visitors(id) ON DELETE CASCADE
            );
            """)
            cur.execute("CREATE INDEX IF NOT EXISTS idx_autovis_active ON auto_visitors(is_active);")
            cur.execute("CREATE INDEX IF NOT EXISTS idx_autovis_vec_vid ON auto_visitor_vectors(visitor_id, model_type);")
            conn.commit()
            conn.close()

            self._pending_candidates = []
            self._reload_cache_locked()
            self._initialized = True
            logger.info(
                f"🛍️ Auto-Visitor Registry ready: {len(self._visitors)} active profiles "
                f"({len(self._sf_vecs)} SFace + {len(self._arc_vecs)} ArcFace vectors)"
            )

    def _ensure_ready(self):
        if not self._initialized:
            self.init_and_load()

    def _reload_cache_locked(self):
        conn = get_db_connection()
        cur = conn.cursor()
        cur.execute("SELECT * FROM auto_visitors WHERE is_active = 1 ORDER BY id ASC")
        rows = [dict(r) for r in cur.fetchall()]

        self._visitors = {}
        self._code_to_id = {}
        for r in rows:
            vid = int(r["id"])
            self._visitors[vid] = r
            self._code_to_id[str(r["visitor_code"]).upper()] = vid

        self._sf_ids = []
        self._sf_vecs = []
        self._arc_ids = []
        self._arc_vecs = []

        if self._visitors:
            cur.execute("""
                SELECT v.visitor_id, v.model_type, v.vector_blob
                FROM auto_visitor_vectors v
                INNER JOIN auto_visitors a ON a.id = v.visitor_id
                WHERE a.is_active = 1
                ORDER BY v.id ASC
            """)
            for vr in cur.fetchall():
                vid = int(vr["visitor_id"])
                mtype = str(vr["model_type"])
                vec = np.frombuffer(vr["vector_blob"], dtype=np.float32).copy()
                norm = float(np.linalg.norm(vec))
                if norm < 1e-8:
                    continue
                vec = vec / norm
                if mtype == "sface" and vec.shape[0] == 128:
                    self._sf_ids.append(vid)
                    self._sf_vecs.append(vec)
                elif mtype == "arcface" and vec.shape[0] == 512:
                    self._arc_ids.append(vid)
                    self._arc_vecs.append(vec)

        conn.close()

    def _search_vectors_locked(
        self,
        query_norm: Optional[np.ndarray],
        ids_list: List[int],
        vecs_list: List[np.ndarray]
    ) -> List[Tuple[int, float]]:
        """Vectorized cosine search returning [(visitor_id, best_sim), ...] sorted desc."""
        if query_norm is None or not vecs_list:
            return []
        mat = np.vstack(vecs_list)
        sims = np.dot(mat, query_norm)
        per_vid: Dict[int, float] = {}
        for idx, sim_val in enumerate(sims):
            vid = ids_list[idx]
            sv = float(sim_val)
            if vid not in per_vid or sv > per_vid[vid]:
                per_vid[vid] = sv
        return sorted(per_vid.items(), key=lambda kv: kv[1], reverse=True)

    def _next_visitor_code_locked(self, conn) -> str:
        cur = conn.cursor()
        cur.execute("SELECT MAX(id) AS max_id FROM auto_visitors")
        row = cur.fetchone()
        next_num = int(row["max_id"] or 0) + 1
        while True:
            code = f"VIS-{next_num:03d}"
            cur.execute("SELECT 1 FROM auto_visitors WHERE visitor_code = ? LIMIT 1", (code,))
            if cur.fetchone() is None:
                return code
            next_num += 1

    def touch_active_visitors(self, visitor_codes: List[str], now_ts: Optional[float] = None):
        """
        Keep last_seen_ts fresh for VIS-xxx profiles currently tracked on screen
        so seated/stationary people who look away briefly never falsely increment visits.
        """
        if not visitor_codes:
            return
        self._ensure_ready()
        ts = float(now_ts if now_ts is not None else time.time())
        touched_ids = []
        with self._lock:
            for code in visitor_codes:
                vid = self._code_to_id.get(str(code or "").strip().upper())
                if vid is not None and vid in self._visitors:
                    self._visitors[vid]["last_seen_ts"] = ts
                    touched_ids.append(vid)
            if touched_ids:
                try:
                    conn = get_db_connection()
                    cur = conn.cursor()
                    cur.executemany(
                        "UPDATE auto_visitors SET last_seen_ts = ? WHERE id = ?",
                        [(ts, vid) for vid in set(touched_ids)]
                    )
                    conn.commit()
                    conn.close()
                except Exception as e:
                    logger.debug(f"Heartbeat update notice: {e}")

    def _count_vectors_for_visitor_locked(self, vid: int, model_type: str) -> int:
        ids = self._sf_ids if model_type == "sface" else self._arc_ids
        return sum(1 for x in ids if x == vid)

    def _max_self_sim_locked(self, vid: int, query_norm: np.ndarray, model_type: str) -> float:
        ids = self._sf_ids if model_type == "sface" else self._arc_ids
        vecs = self._sf_vecs if model_type == "sface" else self._arc_vecs
        best = -1.0
        for i, x in enumerate(ids):
            if x == vid:
                s = float(np.dot(vecs[i], query_norm))
                if s > best:
                    best = s
        return best

    def match_or_enroll_unknown(
        self,
        face_info: Dict[str, Any],
        pipeline_obj,
        reg_sf_sim: float = 0.0,
        reg_arc_sim: float = 0.0,
        reg_fn_sim: float = 0.0,
        cooldown_sec: float = 5.0,
        daily_mode: bool = False,
        current_visitor_code: Optional[str] = None,
        continuous_visitor_codes: Optional[set] = None,
        crop_img: Optional[np.ndarray] = None,
        now_ts: Optional[float] = None,
        check_registered_db_fn=None,
        require_multi_frame: bool = True
    ) -> Optional[Dict[str, Any]]:
        """
        Match an unknown (non-registered) face against the anonymous VIS-xxx gallery,
        or enroll a brand-new VIS-xxx if it passes strict quality & registered-staff shields.

        Returns None when the face is too blurry/angled, too close to a registered staff
        member, or in an ambiguous match zone (waits for next clearer frame instead of
        spawning duplicate IDs).
        """
        if face_info is None:
            return None
        self._ensure_ready()

        ts = float(now_ts if now_ts is not None else time.time())
        today_str = datetime.fromtimestamp(ts).strftime("%Y-%m-%d")

        # 1. Extract or reuse SFace 128-D embedding (~3ms)
        sf_img = face_info.get("sface_img")
        if sf_img is None:
            sf_img = face_info.get("face_img")
        if sf_img is None or getattr(sf_img, "size", 0) == 0:
            return None

        raw_sf = face_info.get("_sf_emb")
        if raw_sf is None and pipeline_obj is not None:
            raw_sf = pipeline_obj.extract_sface_embedding(sf_img)
            face_info["_sf_emb"] = raw_sf
        sf_norm = _l2_normalize(raw_sf)

        # Fallback to ArcFace-only if SFace ONNX is unavailable
        raw_arc = face_info.get("_arc_emb")
        arc_norm = _l2_normalize(raw_arc) if raw_arc is not None else None
        if sf_norm is None and arc_norm is None and pipeline_obj is not None:
            arc_img = face_info.get("face_img")
            if arc_img is not None:
                raw_arc = pipeline_obj.extract_arcface_embedding(arc_img, detect_if_needed=False)
                face_info["_arc_emb"] = raw_arc
                arc_norm = _l2_normalize(raw_arc)
        if sf_norm is None and arc_norm is None:
            return None

        conf = float(face_info.get("confidence", 0.0))
        box = face_info.get("box") or (0, 0, 40, 40)
        box_w = int(box[2]) if len(box) >= 4 else 40
        box_h = int(box[3]) if len(box) >= 4 else 40
        box_min = min(box_w, box_h)
        raw_box_min = float(face_info.get("raw_box_min", box_min))
        edge_clipped = bool(face_info.get("edge_clipped", False))

        reg_full_checked = (reg_arc_sim > 0.0 and reg_fn_sim > 0.0)

        def _ensure_full_reg_check():
            nonlocal reg_sf_sim, reg_arc_sim, reg_fn_sim, reg_full_checked
            if reg_full_checked or check_registered_db_fn is None:
                return
            reg_full_checked = True
            try:
                res_reg = check_registered_db_fn(face_info)
                if isinstance(res_reg, (tuple, list)) and len(res_reg) >= 3:
                    reg_sf_sim = max(reg_sf_sim, float(res_reg[0] or 0.0))
                    reg_arc_sim = max(reg_arc_sim, float(res_reg[1] or 0.0))
                    reg_fn_sim = max(reg_fn_sim, float(res_reg[2] or 0.0))
            except Exception as reg_chk_err:
                logger.debug(f"Full registered DB cross-check notice: {reg_chk_err}")

        # True signed frontal symmetry (blocks 65-85 deg extreme side profiles whose nose pokes past both eyes)
        if "frontal_sym" in face_info and "nose_inside_eyes" in face_info and "eye_width_ratio" in face_info:
            frontal_sym = float(face_info.get("frontal_sym", 0.0))
            nose_inside_eyes = bool(face_info.get("nose_inside_eyes", False))
            eye_width_ratio = float(face_info.get("eye_width_ratio", 0.0))
        elif isinstance(face_info.get("landmarks"), (list, tuple)) and len(face_info["landmarks"]) >= 3:
            el, er, nose = face_info["landmarks"][0], face_info["landmarks"][1], face_info["landmarks"][2]
            emin = min(float(el[0]), float(er[0]))
            emax = max(float(el[0]), float(er[0]))
            sdl = float(nose[0]) - emin
            sdr = emax - float(nose[0])
            nose_inside_eyes = bool(sdl > 0.0 and sdr > 0.0)
            frontal_sym = (min(sdl, sdr) / max(sdl, sdr, 1e-5)) if nose_inside_eyes else 0.0
            edist = float(((float(er[0]) - float(el[0])) ** 2 + (float(er[1]) - float(el[1])) ** 2) ** 0.5)
            eye_width_ratio = edist / max(1.0, float(box_w))
        else:
            frontal_sym = float(face_info.get("yaw_sym", 0.0))
            nose_inside_eyes = frontal_sym >= 0.30
            eye_width_ratio = 0.42 if nose_inside_eyes else 0.20

        sharpness = _compute_sharpness(sf_img)
        quality = round(
            min(1.0, conf) * 0.40
            + min(1.0, frontal_sym / 0.70) * 0.35
            + min(1.0, eye_width_ratio / 0.48) * 0.10
            + min(1.0, sharpness / 90.0) * 0.15,
            4
        )

        with self._lock:
            matched_vid: Optional[int] = None
            match_sim: float = 0.0
            ambiguous: bool = False

            sf_ranked = self._search_vectors_locked(sf_norm, self._sf_ids, self._sf_vecs) if sf_norm is not None else []
            best_sf_vid = sf_ranked[0][0] if sf_ranked else None
            best_sf = sf_ranked[0][1] if sf_ranked else 0.0
            second_sf = sf_ranked[1][1] if len(sf_ranked) > 1 else 0.0
            sf_margin = best_sf - second_sf

            # Dual-model anti-hijack matching:
            # - SFace-only express path ONLY at ultra-high similarity (>= 0.56) & wide margin (>= 0.14)
            #   so two different people of the same gender can never merge in a small 2-3 person gallery!
            # - All other candidates (>= 0.28) are ALWAYS cross-verified with ArcFace 512-D.
            cand_arc = 0.0
            has_arc_gallery = bool(self._arc_vecs)
            if best_sf_vid is not None and best_sf >= 0.56 and (len(sf_ranked) == 1 or sf_margin >= 0.14):
                matched_vid = best_sf_vid
                match_sim = best_sf
                cand_arc = best_sf if not has_arc_gallery else 0.0
            elif best_sf_vid is not None and best_sf >= 0.28:
                if has_arc_gallery and arc_norm is None and pipeline_obj is not None and face_info.get("face_img") is not None:
                    raw_arc = pipeline_obj.extract_arcface_embedding(face_info["face_img"], detect_if_needed=False)
                    face_info["_arc_emb"] = raw_arc
                    arc_norm = _l2_normalize(raw_arc)
                arc_ranked = self._search_vectors_locked(arc_norm, self._arc_ids, self._arc_vecs) if (has_arc_gallery and arc_norm is not None) else []
                arc_map = dict(arc_ranked)
                sf_map = dict(sf_ranked)
                best_arc_vid = arc_ranked[0][0] if arc_ranked else None
                best_arc = arc_ranked[0][1] if arc_ranked else 0.0
                second_arc = arc_ranked[1][1] if len(arc_ranked) > 1 else 0.0
                arc_margin = best_arc - second_arc
                cand_arc = float(arc_map.get(best_sf_vid, 0.0))
                sf_for_arc = float(sf_map.get(best_arc_vid, 0.0)) if best_arc_vid is not None else 0.0

                if best_arc_vid == best_sf_vid and ((best_sf >= 0.42 and cand_arc >= 0.34) or (best_sf >= 0.48 and cand_arc >= 0.30)):
                    matched_vid = best_sf_vid
                    match_sim = round(0.55 * best_sf + 0.45 * cand_arc, 4)
                elif best_sf >= 0.50 and cand_arc >= 0.30 and (len(sf_ranked) == 1 or sf_margin >= 0.06):
                    # Same person looking down / occluded chin (SFace strong, ArcFace mildly lower)
                    matched_vid = best_sf_vid
                    match_sim = round(0.65 * best_sf + 0.35 * cand_arc, 4)
                elif best_arc_vid is not None and best_arc >= 0.44 and sf_for_arc >= 0.44 and (len(arc_ranked) == 1 or arc_margin >= 0.08):
                    # Require strong SFace too so glasses-wearers (ArcFace ~0.55, SFace ~0.38) never hijack each other
                    matched_vid = best_arc_vid
                    match_sim = round(0.50 * sf_for_arc + 0.50 * best_arc, 4)
                    cand_arc = best_arc
                elif best_sf >= 0.42 or (best_sf >= 0.34 and (not has_arc_gallery or arc_norm is None or cand_arc >= 0.24)) or (best_arc >= 0.36 and sf_for_arc >= 0.28):
                    # Ambiguous zone — wait for clearer frame instead of minting a duplicate VIS-xxx ID!
                    ambiguous = True
                # Otherwise SFace was moderate (e.g. 0.32-0.43) while ArcFace strongly disagreed (< 0.24):
                # treat as a genuinely different person and allow enrollment into their own VIS-xxx ID!

            # ------------------------------------------------------------------
            # CASE A: MATCHED EXISTING ANONYMOUS VISITOR (VIS-xxx)
            # ------------------------------------------------------------------
            if matched_vid is not None and matched_vid in self._visitors:
                # Registered-Staff Shield BEFORE assigning any existing VIS-xxx ID:
                # prevents a downward/sideways registered employee (e.g. YAdi) from hijacking an unrelated VIS-xxx!
                if reg_sf_sim >= 0.28 or best_sf < 0.56:
                    _ensure_full_reg_check()
                is_staff_match_suspect = (
                    reg_sf_sim >= 0.36
                    or (reg_sf_sim >= 0.30 and reg_arc_sim >= 0.42)
                    or (reg_sf_sim >= 0.30 and reg_fn_sim >= 0.64)
                )
                overwhelming_vis_win = (
                    best_sf >= 0.56
                    and best_sf >= (reg_sf_sim + 0.16)
                    and (not has_arc_gallery or cand_arc >= 0.42)
                )
                if is_staff_match_suspect and not overwhelming_vis_win:
                    return None

                vis = self._visitors[matched_vid]
                vis_code = str(vis["visitor_code"])
                prev_last_seen = float(vis["last_seen_ts"] or 0.0)
                absence_gap = max(0.0, ts - prev_last_seen)

                # Reset daily bucket when calendar day rolls over
                if str(vis.get("today_date", "")) != today_str:
                    vis["today_date"] = today_str
                    vis["today_visits"] = 0

                cont_codes_up = {str(c).strip().upper() for c in (continuous_visitor_codes or set()) if c}
                is_continuous_track = bool(
                    (current_visitor_code and str(current_visitor_code).strip().upper() == vis_code.upper())
                    or (vis_code.upper() in cont_codes_up)
                )

                is_new_visit = False
                if is_continuous_track:
                    is_new_visit = False
                elif daily_mode or cooldown_sec >= 86400:
                    is_new_visit = (int(vis["today_visits"]) == 0)
                else:
                    eff_cooldown = max(1.0, float(cooldown_sec))
                    is_new_visit = (absence_gap >= eff_cooldown)

                if is_new_visit:
                    vis["visit_count"] = int(vis["visit_count"]) + 1
                    vis["today_visits"] = int(vis["today_visits"]) + 1
                    vis["last_visit_ts"] = ts
                vis["last_seen_ts"] = ts

                # Upgrade portrait ONLY if new crop is genuinely frontal, sharp, and noticeably better
                new_snap = vis.get("snapshot_path") or ""
                if (
                    quality > float(vis.get("best_quality", 0.0)) + 0.06
                    and conf >= 0.80
                    and nose_inside_eyes
                    and frontal_sym >= 0.40
                    and eye_width_ratio >= 0.30
                    and raw_box_min >= 24.0
                    and not edge_clipped
                    and _is_plausible_human_face(sf_img)
                ):
                    saved_snap = _save_visitor_thumbnail(
                        vis_code, crop_img, face_info.get("face_img"), face_box_norm=face_info.get("face_box_norm")
                    )
                    if saved_snap:
                        new_snap = saved_snap
                        vis["snapshot_path"] = saved_snap
                        vis["best_quality"] = quality

                # Persist metadata update
                conn = get_db_connection()
                cur = conn.cursor()
                cur.execute("""
                    UPDATE auto_visitors
                    SET visit_count = ?, today_date = ?, today_visits = ?,
                        last_seen_ts = ?, last_visit_ts = ?, best_quality = ?, snapshot_path = ?
                    WHERE id = ?
                """, (
                    int(vis["visit_count"]), vis["today_date"], int(vis["today_visits"]),
                    float(vis["last_seen_ts"]), float(vis["last_visit_ts"]),
                    float(vis["best_quality"]), new_snap, matched_vid
                ))

                # Adaptive multi-angle & multi-lens enrichment (up to 10 diverse vectors per visitor).
                # Requires strong dual-model consensus (SFace + ArcFace) so a different person's face can NEVER
                # poison an existing VIS-xxx profile!
                is_likely_staff = (
                    ((reg_sf_sim >= 0.32 and reg_arc_sim >= 0.28) or reg_sf_sim >= 0.44 or reg_arc_sim >= 0.38)
                    if reg_arc_sim > 0.0
                    else (reg_sf_sim >= 0.36)
                )
                arc_enrichment_ok = (not has_arc_gallery) or (cand_arc >= 0.38) or (best_sf >= 0.62)
                did_enrich = False
                if (
                    sf_norm is not None
                    and match_sim >= 0.48
                    and best_sf >= 0.46
                    and arc_enrichment_ok
                    and (len(sf_ranked) == 1 or second_sf < 0.28)
                    and not is_likely_staff
                    and quality >= 0.62
                    and conf >= 0.78
                    and nose_inside_eyes
                    and frontal_sym >= 0.30
                    and eye_width_ratio >= 0.28
                    and self._count_vectors_for_visitor_locked(matched_vid, "sface") < 10
                    and self._max_self_sim_locked(matched_vid, sf_norm, "sface") <= 0.90
                ):
                    cur.execute(
                        "INSERT INTO auto_visitor_vectors (visitor_id, model_type, vector_blob, quality) VALUES (?, ?, ?, ?)",
                        (matched_vid, "sface", sf_norm.astype(np.float32).tobytes(), quality)
                    )
                    self._sf_ids.append(matched_vid)
                    self._sf_vecs.append(sf_norm)
                    did_enrich = True

                    if arc_norm is None and pipeline_obj is not None and face_info.get("face_img") is not None:
                        raw_arc = pipeline_obj.extract_arcface_embedding(face_info["face_img"], detect_if_needed=False)
                        face_info["_arc_emb"] = raw_arc
                        arc_norm = _l2_normalize(raw_arc)
                    if arc_norm is not None and self._count_vectors_for_visitor_locked(matched_vid, "arcface") < 10:
                        cur.execute(
                            "INSERT INTO auto_visitor_vectors (visitor_id, model_type, vector_blob, quality) VALUES (?, ?, ?, ?)",
                            (matched_vid, "arcface", arc_norm.astype(np.float32).tobytes(), quality)
                        )
                        self._arc_ids.append(matched_vid)
                        self._arc_vecs.append(arc_norm)

                conn.commit()
                conn.close()

                # Do NOT auto-merge VIS profiles inline during live scans (prevents 1 noisy vector from
                # silently bridging two different people); deduplication runs only when triggered explicitly.

                return {
                    "visitor_code": vis_code,
                    "visit_count": int(vis["visit_count"]),
                    "today_visits": int(vis["today_visits"]),
                    "is_new_visitor": False,
                    "is_new_visit": is_new_visit,
                    "match_similarity": round(float(match_sim), 4),
                    "snapshot_path": vis.get("snapshot_path") or "",
                    "first_seen": datetime.fromtimestamp(float(vis["first_seen_ts"])).strftime("%Y-%m-%d %H:%M:%S"),
                    "last_seen": datetime.fromtimestamp(float(vis["last_seen_ts"])).strftime("%Y-%m-%d %H:%M:%S"),
                }

            # ------------------------------------------------------------------
            # CASE B: STRICT REAL-FACE GATE + FULL REGISTERED DB + FULL VIS DB CHECK
            # Never mint a VIS-xxx ID impulsively: verify it's a real sharp human face,
            # cross-check ALL 3 registered staff models (SFace+ArcFace+FaceNet), AND
            # cross-check ALL existing VIS-xxx profiles (vectors + centroids) first!
            # ------------------------------------------------------------------
            if ambiguous:
                return None

            # Layer 1: Strict Real-Face & Anti-Background Quality Gate
            # Blocks empty racks/shelves (VIS-140), tiny upscaled blurry blobs (VIS-141),
            # clipped edges, extreme side profiles, and monitor-occluded faces.
            if (
                conf < 0.82
                or not nose_inside_eyes
                or frontal_sym < 0.40
                or eye_width_ratio < 0.30
                or sharpness < 24.0
                or box_min < 24
                or raw_box_min < 24.0
                or edge_clipped
                or _is_lower_face_occluded(sf_img)
                or not _is_plausible_human_face(sf_img)
            ):
                return None

            # Layer 2: Mandatory Full 3-Model Registered-Staff Database Cross-Check
            _ensure_full_reg_check()
            is_likely_staff_enroll = (
                reg_sf_sim >= 0.32
                or (reg_sf_sim >= 0.25 and reg_arc_sim >= 0.38)
                or (reg_sf_sim >= 0.25 and reg_fn_sim >= 0.60)
                or (reg_sf_sim >= 0.22 and reg_arc_sim >= 0.46 and reg_fn_sim >= 0.62)
            )
            if is_likely_staff_enroll:
                return None

            # Layer 3: Exhaustive Existing-VIS Database Cross-Check (SFace + ArcFace + Centroids)
            if arc_norm is None and pipeline_obj is not None and face_info.get("face_img") is not None:
                raw_arc = pipeline_obj.extract_arcface_embedding(face_info["face_img"], detect_if_needed=False)
                face_info["_arc_emb"] = raw_arc
                arc_norm = _l2_normalize(raw_arc)

            sf_by_vid_chk: Dict[int, List[np.ndarray]] = {}
            for v_id_c, vec_c in zip(self._sf_ids, self._sf_vecs):
                sf_by_vid_chk.setdefault(v_id_c, []).append(vec_c)
            cent_best_vid: Optional[int] = None
            cent_best_sim: float = 0.0
            if sf_norm is not None:
                for v_id_c, vlist_c in sf_by_vid_chk.items():
                    cvec = _centroid_vec(vlist_c)
                    if cvec is not None:
                        csim = float(np.dot(cvec, sf_norm))
                        if csim > cent_best_sim:
                            cent_best_sim = csim
                            cent_best_vid = v_id_c

            arc_ranked = self._search_vectors_locked(arc_norm, self._arc_ids, self._arc_vecs) if (arc_norm is not None and self._arc_vecs) else []
            arc_map_chk = dict(arc_ranked)
            sf_map_chk = dict(sf_ranked)
            arc_vid = arc_ranked[0][0] if arc_ranked else None
            arc_top = arc_ranked[0][1] if arc_ranked else 0.0
            arc_second = arc_ranked[1][1] if len(arc_ranked) > 1 else 0.0
            arc_margin = arc_top - arc_second
            sf_for_arc_vid = sf_map_chk.get(arc_vid, 0.0) if arc_vid is not None else 0.0
            arc_for_cent = arc_map_chk.get(cent_best_vid, 0.0) if cent_best_vid is not None else 0.0

            rescue_vid: Optional[int] = None
            rescue_sim: float = 0.0
            if (
                arc_vid is not None
                and arc_top >= 0.42
                and (len(arc_ranked) == 1 or arc_margin >= 0.06)
                and (sf_for_arc_vid >= 0.38 or (arc_top >= 0.52 and sf_for_arc_vid >= 0.32))
                and arc_vid in self._visitors
            ):
                rescue_vid = arc_vid
                rescue_sim = float(arc_top)
            elif (
                cent_best_vid is not None
                and cent_best_sim >= 0.46
                and (not arc_map_chk or arc_for_cent >= 0.34)
                and cent_best_vid in self._visitors
            ):
                rescue_vid = cent_best_vid
                rescue_sim = float(cent_best_sim)

            if rescue_vid is not None:
                # Found existing visitor in DB via ArcFace/Centroid -> reuse existing VIS-xxx ID!
                vis = self._visitors[rescue_vid]
                vis_code = str(vis["visitor_code"])
                prev_last_seen = float(vis["last_seen_ts"] or 0.0)
                absence_gap = max(0.0, ts - prev_last_seen)
                if str(vis.get("today_date", "")) != today_str:
                    vis["today_date"] = today_str
                    vis["today_visits"] = 0
                cont_codes_up = {str(c).strip().upper() for c in (continuous_visitor_codes or set()) if c}
                is_continuous = bool(
                    (current_visitor_code and str(current_visitor_code).strip().upper() == vis_code.upper())
                    or (vis_code.upper() in cont_codes_up)
                )
                is_new_visit = False if is_continuous else (
                    (int(vis["today_visits"]) == 0) if (daily_mode or cooldown_sec >= 86400)
                    else (absence_gap >= max(1.0, float(cooldown_sec)))
                )
                if is_new_visit:
                    vis["visit_count"] = int(vis["visit_count"]) + 1
                    vis["today_visits"] = int(vis["today_visits"]) + 1
                    vis["last_visit_ts"] = ts
                vis["last_seen_ts"] = ts
                conn = get_db_connection()
                cur = conn.cursor()
                cur.execute("""
                    UPDATE auto_visitors
                    SET visit_count = ?, today_date = ?, today_visits = ?, last_seen_ts = ?, last_visit_ts = ?
                    WHERE id = ?
                """, (int(vis["visit_count"]), vis["today_date"], int(vis["today_visits"]), ts, float(vis["last_visit_ts"]), rescue_vid))
                if rescue_sim >= 0.44 and sf_norm is not None and self._count_vectors_for_visitor_locked(rescue_vid, "sface") < 10:
                    cur.execute(
                        "INSERT INTO auto_visitor_vectors (visitor_id, model_type, vector_blob, quality) VALUES (?, ?, ?, ?)",
                        (rescue_vid, "sface", sf_norm.astype(np.float32).tobytes(), quality)
                    )
                    self._sf_ids.append(rescue_vid)
                    self._sf_vecs.append(sf_norm)
                    if arc_norm is not None and self._count_vectors_for_visitor_locked(rescue_vid, "arcface") < 10:
                        cur.execute(
                            "INSERT INTO auto_visitor_vectors (visitor_id, model_type, vector_blob, quality) VALUES (?, ?, ?, ?)",
                            (rescue_vid, "arcface", arc_norm.astype(np.float32).tobytes(), quality)
                        )
                        self._arc_ids.append(rescue_vid)
                        self._arc_vecs.append(arc_norm)
                conn.commit()
                conn.close()
                return {
                    "visitor_code": vis_code,
                    "visit_count": int(vis["visit_count"]),
                    "today_visits": int(vis["today_visits"]),
                    "is_new_visitor": False,
                    "is_new_visit": is_new_visit,
                    "match_similarity": round(float(rescue_sim), 4),
                    "snapshot_path": vis.get("snapshot_path") or "",
                    "first_seen": datetime.fromtimestamp(float(vis["first_seen_ts"])).strftime("%Y-%m-%d %H:%M:%S"),
                    "last_seen": datetime.fromtimestamp(float(vis["last_seen_ts"])).strftime("%Y-%m-%d %H:%M:%S"),
                }

            # Hold if borderline similar to ANY existing VIS-xxx profile instead of minting a duplicate
            if best_sf >= 0.32 or cent_best_sim >= 0.32 or (arc_top >= 0.36 and sf_for_arc_vid >= 0.24):
                return None

            # ------------------------------------------------------------------
            # LAYER 4: MULTI-FRAME PENDING-CANDIDATE CONFIRMATION GATE
            # Do NOT mint a brand-new VIS-xxx ID on 1 single capture! Stage the face
            # and confirm it across >= 2 independent captures (>= 1.2s apart) that
            # both fail to match Registered Staff & existing VIS-xxx profiles.
            # ------------------------------------------------------------------
            extra_sf_vecs: List[np.ndarray] = []
            extra_arc_vecs: List[np.ndarray] = []
            best_crop_for_save = crop_img
            best_face_for_save = face_info.get("face_img")
            best_sf_img_for_save = sf_img
            best_fbn_for_save = face_info.get("face_box_norm")
            best_quality_for_save = quality
            best_sf_for_save = sf_norm
            best_arc_for_save = arc_norm

            if require_multi_frame and sf_norm is not None:
                # Prune stale pending candidates (> 120s old)
                self._pending_candidates = [
                    pc for pc in self._pending_candidates
                    if (ts - float(pc.get("last_ts", 0.0))) <= 120.0
                ]
                best_pc_idx = -1
                best_pc_sim = 0.0
                for idx_pc, pc in enumerate(self._pending_candidates):
                    pc_sf = pc.get("sf_vec")
                    if pc_sf is None:
                        continue
                    sim_pc = float(np.dot(pc_sf, sf_norm))
                    if sim_pc > best_pc_sim:
                        best_pc_sim = sim_pc
                        best_pc_idx = idx_pc

                matched_pc = None
                if best_pc_idx >= 0 and best_pc_sim >= 0.46:
                    cand_pc = self._pending_candidates[best_pc_idx]
                    pc_arc = cand_pc.get("arc_vec")
                    arc_ok_pc = (pc_arc is None or arc_norm is None or float(np.dot(pc_arc, arc_norm)) >= 0.28)
                    if arc_ok_pc:
                        matched_pc = cand_pc

                if matched_pc is None:
                    # 1st clean sighting -> stage in pending pool and wait for confirmation frame!
                    self._pending_candidates.append({
                        "first_ts": ts,
                        "last_ts": ts,
                        "quality": quality,
                        "sf_vec": sf_norm,
                        "arc_vec": arc_norm,
                        "crop_img": crop_img.copy() if (crop_img is not None and getattr(crop_img, "size", 0) > 0) else None,
                        "face_img": face_info["face_img"].copy() if (face_info.get("face_img") is not None and getattr(face_info["face_img"], "size", 0) > 0) else None,
                        "sf_img": sf_img.copy() if (sf_img is not None and getattr(sf_img, "size", 0) > 0) else None,
                        "face_box_norm": dict(face_info["face_box_norm"]) if isinstance(face_info.get("face_box_norm"), dict) else None,
                    })
                    if len(self._pending_candidates) > 60:
                        self._pending_candidates = self._pending_candidates[-60:]
                    return None

                # Matched a staged pending candidate! Keep the sharpest capture, and wait until >= 1.2s elapsed
                if quality > float(matched_pc.get("quality", 0.0)):
                    matched_pc["quality"] = quality
                    matched_pc["sf_vec_best"] = sf_norm
                    matched_pc["arc_vec_best"] = arc_norm
                    matched_pc["crop_img"] = crop_img.copy() if (crop_img is not None and getattr(crop_img, "size", 0) > 0) else matched_pc.get("crop_img")
                    matched_pc["face_img"] = face_info["face_img"].copy() if (face_info.get("face_img") is not None and getattr(face_info["face_img"], "size", 0) > 0) else matched_pc.get("face_img")
                    matched_pc["sf_img"] = sf_img.copy() if (sf_img is not None and getattr(sf_img, "size", 0) > 0) else matched_pc.get("sf_img")
                    matched_pc["face_box_norm"] = dict(face_info["face_box_norm"]) if isinstance(face_info.get("face_box_norm"), dict) else matched_pc.get("face_box_norm")
                matched_pc["last_ts"] = ts

                if (ts - float(matched_pc["first_ts"])) < 1.2:
                    return None

                # Confirmed across >= 2 independent captures (>= 1.2s apart) -> pop from pending & mint!
                self._pending_candidates.pop(best_pc_idx)
                best_quality_for_save = float(matched_pc.get("quality", quality))
                if matched_pc.get("crop_img") is not None:
                    best_crop_for_save = matched_pc["crop_img"]
                if matched_pc.get("face_img") is not None:
                    best_face_for_save = matched_pc["face_img"]
                if matched_pc.get("sf_img") is not None:
                    best_sf_img_for_save = matched_pc["sf_img"]
                if matched_pc.get("face_box_norm") is not None:
                    best_fbn_for_save = matched_pc["face_box_norm"]
                best_sf_for_save = matched_pc.get("sf_vec_best") if matched_pc.get("sf_vec_best") is not None else matched_pc.get("sf_vec", sf_norm)
                best_arc_for_save = matched_pc.get("arc_vec_best") if matched_pc.get("arc_vec_best") is not None else matched_pc.get("arc_vec", arc_norm)
                # Keep the second frame's vector too if distinct (<= 0.90) for instant multi-angle resilience
                other_sf = sf_norm if (best_sf_for_save is not sf_norm) else matched_pc.get("sf_vec")
                if other_sf is not None and best_sf_for_save is not None and float(np.dot(best_sf_for_save, other_sf)) <= 0.90:
                    extra_sf_vecs.append(other_sf)
                other_arc = arc_norm if (best_arc_for_save is not arc_norm) else matched_pc.get("arc_vec")
                if other_arc is not None and best_arc_for_save is not None and float(np.dot(best_arc_for_save, other_arc)) <= 0.92:
                    extra_arc_vecs.append(other_arc)

            # ------------------------------------------------------------------
            # CASE C: ENROLL CONFIRMED BRAND-NEW ANONYMOUS VISITOR (VIS-001, ...)
            # ------------------------------------------------------------------
            conn = get_db_connection()
            cur = conn.cursor()
            vis_code = self._next_visitor_code_locked(conn)
            snap_path = _save_visitor_thumbnail(
                vis_code, best_crop_for_save, best_face_for_save, face_box_norm=best_fbn_for_save
            )

            cur.execute("""
                INSERT INTO auto_visitors
                (visitor_code, visit_count, today_date, today_visits, first_seen_ts, last_seen_ts, last_visit_ts, best_quality, snapshot_path, is_active)
                VALUES (?, 1, ?, 1, ?, ?, ?, ?, ?, 1)
            """, (vis_code, today_str, ts, ts, ts, best_quality_for_save, snap_path))
            new_vid = int(cur.lastrowid)

            # Store original + mirror-flip + 2nd-frame embeddings (handles left/right turns immediately!)
            vec_rows = []
            if best_sf_for_save is not None:
                vec_rows.append((new_vid, "sface", best_sf_for_save.astype(np.float32).tobytes(), best_quality_for_save))
                self._sf_ids.append(new_vid)
                self._sf_vecs.append(best_sf_for_save)
                if pipeline_obj is not None and best_sf_img_for_save is not None:
                    sf_flip = _l2_normalize(pipeline_obj.extract_sface_embedding(cv2.flip(best_sf_img_for_save, 1)))
                    if sf_flip is not None:
                        vec_rows.append((new_vid, "sface", sf_flip.astype(np.float32).tobytes(), best_quality_for_save))
                        self._sf_ids.append(new_vid)
                        self._sf_vecs.append(sf_flip)
            for esf in extra_sf_vecs:
                vec_rows.append((new_vid, "sface", esf.astype(np.float32).tobytes(), quality))
                self._sf_ids.append(new_vid)
                self._sf_vecs.append(esf)

            if best_arc_for_save is not None:
                vec_rows.append((new_vid, "arcface", best_arc_for_save.astype(np.float32).tobytes(), best_quality_for_save))
                self._arc_ids.append(new_vid)
                self._arc_vecs.append(best_arc_for_save)
                if pipeline_obj is not None and best_face_for_save is not None:
                    arc_flip = _l2_normalize(
                        pipeline_obj.extract_arcface_embedding(cv2.flip(best_face_for_save, 1), detect_if_needed=False)
                    )
                    if arc_flip is not None:
                        vec_rows.append((new_vid, "arcface", arc_flip.astype(np.float32).tobytes(), best_quality_for_save))
                        self._arc_ids.append(new_vid)
                        self._arc_vecs.append(arc_flip)
            for earc in extra_arc_vecs:
                vec_rows.append((new_vid, "arcface", earc.astype(np.float32).tobytes(), quality))
                self._arc_ids.append(new_vid)
                self._arc_vecs.append(earc)

            if vec_rows:
                cur.executemany(
                    "INSERT INTO auto_visitor_vectors (visitor_id, model_type, vector_blob, quality) VALUES (?, ?, ?, ?)",
                    vec_rows
                )

            conn.commit()
            conn.close()

            self._visitors[new_vid] = {
                "id": new_vid,
                "visitor_code": vis_code,
                "visit_count": 1,
                "today_date": today_str,
                "today_visits": 1,
                "first_seen_ts": ts,
                "last_seen_ts": ts,
                "last_visit_ts": ts,
                "best_quality": best_quality_for_save,
                "snapshot_path": snap_path,
                "promoted_to_name": "",
                "is_active": 1
            }
            self._code_to_id[vis_code.upper()] = new_vid
            logger.info(f"🆕 Auto-generated confirmed visitor {vis_code} (conf={conf:.2f}, raw_box={raw_box_min:.0f}px, frontal={frontal_sym:.2f}, eye_r={eye_width_ratio:.2f}, sharp={sharpness:.1f})")

            return {
                "visitor_code": vis_code,
                "visit_count": 1,
                "today_visits": 1,
                "is_new_visitor": True,
                "is_new_visit": True,
                "match_similarity": 0.85,
                "snapshot_path": snap_path,
                "first_seen": datetime.fromtimestamp(ts).strftime("%Y-%m-%d %H:%M:%S"),
                "last_seen": datetime.fromtimestamp(ts).strftime("%Y-%m-%d %H:%M:%S"),
            }

    def list_visitors(self) -> List[Dict[str, Any]]:
        self._ensure_ready()
        with self._lock:
            today_str = datetime.now().strftime("%Y-%m-%d")
            out = []
            for vis in sorted(self._visitors.values(), key=lambda x: (-int(x["visit_count"]), -float(x["last_seen_ts"]))):
                tv = int(vis["today_visits"]) if str(vis.get("today_date", "")) == today_str else 0
                out.append({
                    "id": vis["visitor_code"],
                    "visitor_code": vis["visitor_code"],
                    "visit_count": int(vis["visit_count"]),
                    "today_visits": tv,
                    "first_seen": datetime.fromtimestamp(float(vis["first_seen_ts"])).strftime("%Y-%m-%d %H:%M:%S"),
                    "last_seen": datetime.fromtimestamp(float(vis["last_seen_ts"])).strftime("%Y-%m-%d %H:%M:%S"),
                    "snapshot_path": vis.get("snapshot_path") or "",
                    "best_quality": float(vis.get("best_quality", 0.0)),
                })
            return out

    def find_matching_visitors(
        self,
        face_info: Optional[Dict[str, Any]],
        pipeline_obj=None,
        include_borderline: bool = True
    ) -> List[Dict[str, Any]]:
        """
        Find all active VIS-xxx profiles matching a given face crop (used when naming/registering
        a person so their full existing Analytics history — including split VIS IDs — is merged).
        Returns matches sorted by (is_strong desc, sf_sim desc, visit_count desc).
        """
        if face_info is None:
            return []
        self._ensure_ready()

        sf_img = face_info.get("sface_img") if face_info.get("sface_img") is not None else face_info.get("face_img")
        raw_sf = face_info.get("_sf_emb")
        if raw_sf is None and pipeline_obj is not None and sf_img is not None:
            raw_sf = pipeline_obj.extract_sface_embedding(sf_img)
            face_info["_sf_emb"] = raw_sf
        sf_norm = _l2_normalize(raw_sf)

        raw_arc = face_info.get("_arc_emb")
        if raw_arc is None and pipeline_obj is not None and face_info.get("face_img") is not None and self._arc_vecs:
            raw_arc = pipeline_obj.extract_arcface_embedding(face_info["face_img"], detect_if_needed=False)
            face_info["_arc_emb"] = raw_arc
        arc_norm = _l2_normalize(raw_arc)

        if sf_norm is None and arc_norm is None:
            return []

        merged_info = self.get_merged_and_promoted_map()
        aliases_by_keep: Dict[str, List[str]] = {}
        for dup_c, keep_c in merged_info.get("merged_into", {}).items():
            aliases_by_keep.setdefault(keep_c, []).append(dup_c)

        today_str = datetime.now().strftime("%Y-%m-%d")
        matches: List[Dict[str, Any]] = []
        with self._lock:
            sf_map = dict(self._search_vectors_locked(sf_norm, self._sf_ids, self._sf_vecs)) if sf_norm is not None else {}
            has_arc_gallery = bool(self._arc_vecs and arc_norm is not None)
            arc_map = dict(self._search_vectors_locked(arc_norm, self._arc_ids, self._arc_vecs)) if has_arc_gallery else {}

            sf_by_vid: Dict[int, List[np.ndarray]] = {}
            for v_id, vec in zip(self._sf_ids, self._sf_vecs):
                sf_by_vid.setdefault(v_id, []).append(vec)
            for vid, vis in self._visitors.items():
                sf_sim = float(sf_map.get(vid, 0.0))
                arc_sim = float(arc_map.get(vid, 0.0))
                vis_has_arc = has_arc_gallery and (vid in arc_map)
                sf_cent = _centroid_vec(sf_by_vid.get(vid))
                cent_sim = float(np.dot(sf_cent, sf_norm)) if (sf_cent is not None and sf_norm is not None) else sf_sim
                # Strict pre-checked suggestion: both models + centroid must strongly agree (blocks twins & glasses bias)
                is_strong = bool(
                    sf_sim >= 0.56
                    and cent_sim >= 0.50
                    and (not vis_has_arc or arc_sim >= 0.40)
                )
                is_borderline = (
                    (not is_strong)
                    and include_borderline
                    and (
                        (sf_sim >= 0.46 and cent_sim >= 0.40 and (not vis_has_arc or arc_sim >= 0.30))
                    )
                )
                if not is_strong and not is_borderline:
                    continue
                code = str(vis["visitor_code"]).upper()
                conf_pct = round(min(99.0, max(62.0, 50.0 + sf_sim * 80.0)), 1)
                tv = int(vis["today_visits"]) if str(vis.get("today_date", "")) == today_str else 0
                matches.append({
                    "visitor_code": code,
                    "is_strong": is_strong,
                    "confidence": conf_pct,
                    "sf_similarity": round(sf_sim, 4),
                    "arc_similarity": round(arc_sim, 4),
                    "visit_count": int(vis["visit_count"]),
                    "today_visits": tv,
                    "snapshot_path": str(vis.get("snapshot_path") or ""),
                    "merged_aliases": sorted(aliases_by_keep.get(code, [])),
                })

        matches.sort(key=lambda m: (1 if m["is_strong"] else 0, m["sf_similarity"], m["visit_count"]), reverse=True)
        return matches

    def get_merged_and_promoted_map(self) -> Dict[str, Dict[str, str]]:
        """
        Return transitive merge mappings (MERGED_INTO_VIS-xxx) and promoted visitor-to-name
        mappings from SQLite so PHP loewix_db.json stays 100% in sync without duplicate cards.
        """
        self._ensure_ready()
        raw_merged: Dict[str, str] = {}
        promoted_to: Dict[str, str] = {}
        with self._lock:
            conn = get_db_connection()
            cur = conn.cursor()
            cur.execute("""
                SELECT visitor_code, promoted_to_name
                FROM auto_visitors
                WHERE is_active = 0 AND promoted_to_name IS NOT NULL AND promoted_to_name != ''
            """)
            for row in cur.fetchall():
                code = str(row["visitor_code"]).strip().upper()
                target = str(row["promoted_to_name"]).strip()
                if not code or not target or target == "AUTO_PURGED_REGISTERED":
                    continue
                if target.startswith("MERGED_INTO_"):
                    raw_merged[code] = target[len("MERGED_INTO_"):].strip().upper()
                else:
                    promoted_to[code] = target
            conn.close()

        # Resolve transitive merge chains (e.g. VIS-009 -> VIS-006 -> VIS-001)
        merged_into: Dict[str, str] = {}
        for dup_c in raw_merged:
            cur_c = dup_c
            seen = {cur_c}
            while cur_c in raw_merged and raw_merged[cur_c] not in seen:
                cur_c = raw_merged[cur_c]
                seen.add(cur_c)
            if cur_c in promoted_to:
                promoted_to[dup_c] = promoted_to[cur_c]
            elif cur_c != dup_c:
                merged_into[dup_c] = cur_c

        return {"merged_into": merged_into, "promoted_to": promoted_to}

    def get_visitor_snapshots(self, visitor_codes: List[str]) -> Dict[str, str]:
        """Return {VIS-xxx: snapshot_path} for given codes (active or recently retired)."""
        self._ensure_ready()
        codes_up = sorted({str(c or "").strip().upper() for c in (visitor_codes or []) if str(c or "").strip()})
        if not codes_up:
            return {}
        out: Dict[str, str] = {}
        with self._lock:
            conn = get_db_connection()
            cur = conn.cursor()
            placeholders = ",".join("?" for _ in codes_up)
            cur.execute(f"SELECT visitor_code, snapshot_path FROM auto_visitors WHERE UPPER(visitor_code) IN ({placeholders})", codes_up)
            for row in cur.fetchall():
                sp = str(row["snapshot_path"] or "").strip()
                if sp:
                    out[str(row["visitor_code"]).strip().upper()] = sp
            conn.close()
        return out

    def promote_visitor(self, visitor_code: str, promoted_to_name: str = "") -> bool:
        """Retire a VIS-xxx profile from the anonymous gallery once named/registered officially."""
        self._ensure_ready()
        code_up = str(visitor_code or "").strip().upper()
        if not code_up:
            return False
        with self._lock:
            target_name = str(promoted_to_name or "").strip()
            vid = self._code_to_id.get(code_up)
            conn = get_db_connection()
            cur = conn.cursor()
            if vid is not None:
                cur.execute(
                    "UPDATE auto_visitors SET is_active = 0, promoted_to_name = ? WHERE id = ?",
                    (target_name, vid)
                )
            else:
                # Also relabel previously AUTO_PURGED_REGISTERED zombie rows so PHP sync merges them cleanly
                cur.execute(
                    "UPDATE auto_visitors SET is_active = 0, promoted_to_name = ? WHERE UPPER(visitor_code) = ? AND (promoted_to_name IS NULL OR promoted_to_name IN ('', 'AUTO_PURGED_REGISTERED'))",
                    (target_name, code_up)
                )
            changed = cur.rowcount > 0
            conn.commit()
            conn.close()
            if vid is not None:
                self._reload_cache_locked()
            if changed:
                logger.info(f"⭐ Promoted & retired anonymous {code_up} -> '{target_name}'")
            return changed

    def _match_visitor_vectors_to_registered(self, sf_vecs, arc_vecs, sf_vdb, arc_vdb):
        """
        Return (is_match, best_identity_id, sf_score, arc_score) against registered FAISS.
        Uses centroid similarity (not single-outlier max), requires SFace and ArcFace to agree on the
        EXACT same identity_id, and enforces a strict margin against the runner-up (prevents twins or
        glasses wearers from ever matching the wrong registered person).
        """
        has_sf_db = sf_vdb is not None and sf_vdb.size() > 0
        has_arc_db = arc_vdb is not None and arc_vdb.size() > 0
        sf_cent = _centroid_vec(sf_vecs)
        arc_cent = _centroid_vec(arc_vecs)
        if sf_cent is None or not has_sf_db:
            return False, None, 0.0, 0.0

        def _rank_cent(vdb, cent_vec):
            hits = vdb.search(cent_vec.tolist(), top_k=min(32, vdb.size())) or []
            best_by_id: Dict[int, float] = {}
            for h in hits:
                iid = int(h.get("identity_id", 0))
                sv = float(h.get("similarity", 0.0))
                if iid > 0 and (iid not in best_by_id or sv > best_by_id[iid]):
                    best_by_id[iid] = sv
            return sorted(best_by_id.items(), key=lambda kv: kv[1], reverse=True)

        sf_ranked = _rank_cent(sf_vdb, sf_cent)
        if not sf_ranked:
            return False, None, 0.0, 0.0
        best_sf_id, best_sf = sf_ranked[0]
        second_sf = sf_ranked[1][1] if len(sf_ranked) > 1 else 0.0
        sf_margin = best_sf - second_sf

        if has_arc_db and arc_cent is not None:
            arc_ranked = _rank_cent(arc_vdb, arc_cent)
            if not arc_ranked:
                return False, None, best_sf, 0.0
            best_arc_id, best_arc = arc_ranked[0]
            if best_arc_id != best_sf_id:
                return False, None, best_sf, best_arc
            matched = bool(best_sf >= 0.56 and best_arc >= 0.42 and (len(sf_ranked) == 1 or sf_margin >= 0.16))
            return matched, best_sf_id, best_sf, best_arc

        matched = bool(best_sf >= 0.62 and (len(sf_ranked) == 1 or sf_margin >= 0.18))
        return matched, best_sf_id, best_sf, 0.0

    def restore_falsely_purged_visitors(self, sf_vdb=None, arc_vdb=None, get_identity_fn=None) -> Dict[str, List[str]]:
        """
        Keep AUTO_PURGED_REGISTERED rows safely isolated: NEVER silently relabel them to an employee's
        real name (which would automatically merge unrelated VIS-xxx history into a person's dossier).
        Only explicit user actions via promote_visitor() should bind a VIS-xxx to a named profile.
        """
        return {"restored": [], "linked": []}

    def purge_registered_overlaps(self, sf_vdb=None, arc_vdb=None, sf_thresh: float = 0.36, arc_thresh: float = 0.36, get_identity_fn=None) -> List[str]:
        """
        Auto-heal: retire any active VIS-xxx profile whose stored face vectors clearly match
        an officially registered Staff/VIP/Blacklist identity (prevents stale VIS-003 hijacking Chika).
        """
        self._ensure_ready()
        retired_codes: List[str] = []
        with self._lock:
            sf_by_vid: Dict[int, List[np.ndarray]] = {}
            for vid, vec in zip(self._sf_ids, self._sf_vecs):
                if vid in self._visitors:
                    sf_by_vid.setdefault(vid, []).append(vec)
            arc_by_vid: Dict[int, List[np.ndarray]] = {}
            for vid, vec in zip(self._arc_ids, self._arc_vecs):
                if vid in self._visitors:
                    arc_by_vid.setdefault(vid, []).append(vec)

            to_retire: Dict[int, str] = {}
            for vid in list(self._visitors.keys()):
                matched, best_iid, ms, ma = self._match_visitor_vectors_to_registered(
                    sf_by_vid.get(vid, []), arc_by_vid.get(vid, []), sf_vdb, arc_vdb
                )
                if matched:
                    # Always mark AUTO_PURGED_REGISTERED (never silently relabel into a person's dossier!)
                    to_retire[vid] = "AUTO_PURGED_REGISTERED"

            if to_retire:
                conn = get_db_connection()
                cur = conn.cursor()
                for vid, target_label in to_retire.items():
                    code = str(self._visitors[vid]["visitor_code"])
                    retired_codes.append(code)
                    cur.execute(
                        "UPDATE auto_visitors SET is_active = 0, promoted_to_name = ? WHERE id = ?",
                        (target_label, vid)
                    )
                conn.commit()
                conn.close()
                self._reload_cache_locked()
                logger.info(f"🛡️ Auto-purged {len(retired_codes)} VIS profile(s) overlapping registered staff: {retired_codes}")
        return retired_codes

    def merge_duplicate_visitors(self, sf_thresh: float = 0.42, arc_thresh: float = 0.42) -> List[Tuple[str, str]]:
        """
        Auto-merge active VIS-xxx profiles whose stored vectors strongly match the same person
        (e.g. two frontal profiles minted across different lighting/lenses). Keeps the earlier ID
        (upgrading its portrait if the duplicate was sharper/more frontal), combines visit counts,
        transfers diverse vectors up to 10/model, and retires the duplicate.
        """
        self._ensure_ready()
        merged_pairs: List[Tuple[str, str]] = []
        with self._lock:
            ordered_ids = sorted(self._visitors.keys())
            if len(ordered_ids) < 2:
                return merged_pairs

            sf_by_vid: Dict[int, List[np.ndarray]] = {}
            for vid, vec in zip(self._sf_ids, self._sf_vecs):
                sf_by_vid.setdefault(vid, []).append(vec)
            arc_by_vid: Dict[int, List[np.ndarray]] = {}
            for vid, vec in zip(self._arc_ids, self._arc_vecs):
                arc_by_vid.setdefault(vid, []).append(vec)

            def _pair_max(a_vecs, b_vecs) -> float:
                if not a_vecs or not b_vecs:
                    return 0.0
                return float(np.max(np.dot(np.vstack(a_vecs), np.vstack(b_vecs).T)))

            def _pair_centroid(a_vecs, b_vecs) -> float:
                ca = _centroid_vec(a_vecs)
                cb = _centroid_vec(b_vecs)
                if ca is None or cb is None:
                    return 0.0
                return float(np.dot(ca, cb))

            retired = set()
            conn = None
            try:
                for i, keep_id in enumerate(ordered_ids):
                    if keep_id in retired:
                        continue
                    for dup_id in ordered_ids[i + 1:]:
                        if dup_id in retired:
                            continue
                        sf_sim = _pair_centroid(sf_by_vid.get(keep_id), sf_by_vid.get(dup_id))
                        arc_sim = _pair_centroid(arc_by_vid.get(keep_id), arc_by_vid.get(dup_id))
                        has_arc_pair = bool(arc_by_vid.get(keep_id) and arc_by_vid.get(dup_id))
                        # Strict centroid agreement prevents 1 polluted vector from bridging two different people,
                        # while still catching strong ArcFace matches across pose/glasses changes (e.g. sf=0.48, arc=0.88)
                        if has_arc_pair:
                            same_person = bool(
                                (sf_sim >= 0.54 and arc_sim >= 0.36)
                                or (sf_sim >= 0.60 and arc_sim >= 0.28)
                                or (sf_sim >= 0.50 and arc_sim >= 0.48)
                                or (sf_sim >= 0.46 and arc_sim >= 0.65)
                            )
                        else:
                            same_person = bool(sf_sim >= 0.60)
                        if not same_person:
                            continue
                        if conn is None:
                            conn = get_db_connection()
                        cur = conn.cursor()
                        keep = self._visitors[keep_id]
                        dup = self._visitors[dup_id]
                        keep_code = str(keep["visitor_code"])
                        dup_code = str(dup["visitor_code"])

                        new_total = int(keep["visit_count"]) + int(dup["visit_count"])
                        same_day = str(keep.get("today_date", "")) == str(dup.get("today_date", ""))
                        new_today = (int(keep["today_visits"]) + int(dup["today_visits"])) if same_day else max(int(keep["today_visits"]), int(dup["today_visits"]))
                        new_today_date = max(str(keep.get("today_date", "")), str(dup.get("today_date", "")))
                        new_first = min(float(keep["first_seen_ts"]), float(dup["first_seen_ts"]))
                        new_last = max(float(keep["last_seen_ts"]), float(dup["last_seen_ts"]))
                        new_last_visit = max(float(keep["last_visit_ts"]), float(dup["last_visit_ts"]))
                        new_qual = float(keep.get("best_quality", 0.0))
                        new_snap = str(keep.get("snapshot_path") or "")
                        if float(dup.get("best_quality", 0.0)) > new_qual and dup.get("snapshot_path"):
                            new_qual = float(dup["best_quality"])
                            new_snap = str(dup["snapshot_path"])

                        cur.execute("""
                            UPDATE auto_visitors
                            SET visit_count = ?, today_date = ?, today_visits = ?,
                                first_seen_ts = ?, last_seen_ts = ?, last_visit_ts = ?,
                                best_quality = ?, snapshot_path = ?
                            WHERE id = ?
                        """, (new_total, new_today_date, new_today, new_first, new_last, new_last_visit, new_qual, new_snap, keep_id))

                        for mtype, store in (("sface", sf_by_vid), ("arcface", arc_by_vid)):
                            existing_vecs = store.setdefault(keep_id, [])
                            for dv in store.get(dup_id, []):
                                if len(existing_vecs) >= 10:
                                    break
                                max_s = max((float(np.dot(ev, dv)) for ev in existing_vecs), default=-1.0)
                                if max_s <= 0.90:
                                    cur.execute(
                                        "INSERT INTO auto_visitor_vectors (visitor_id, model_type, vector_blob, quality) VALUES (?, ?, ?, ?)",
                                        (keep_id, mtype, dv.astype(np.float32).tobytes(), new_qual)
                                    )
                                    existing_vecs.append(dv)

                        cur.execute(
                            "UPDATE auto_visitors SET is_active = 0, promoted_to_name = ? WHERE id = ?",
                            (f"MERGED_INTO_{keep_code}", dup_id)
                        )
                        keep.update({
                            "visit_count": new_total, "today_date": new_today_date, "today_visits": new_today,
                            "first_seen_ts": new_first, "last_seen_ts": new_last, "last_visit_ts": new_last_visit,
                            "best_quality": new_qual, "snapshot_path": new_snap
                        })
                        retired.add(dup_id)
                        merged_pairs.append((dup_code, keep_code))

                if conn is not None:
                    conn.commit()
                    conn.close()
                    self._reload_cache_locked()
                    logger.info(f"🔗 Auto-merged {len(merged_pairs)} duplicate VIS profile(s): {merged_pairs}")
            except Exception as e:
                if conn is not None:
                    conn.close()
                logger.warning(f"Auto-merge duplicate notice: {e}")
        return merged_pairs

    def merge_visitors_manual(self, source_codes: List[str], target_code: Optional[str] = None) -> Dict[str, Any]:
        """
        Human-verified manual merge of 2+ anonymous VIS-xxx profiles into one surviving VIS-xxx ID.
        Combines visit counts, transfers diverse SFace/ArcFace vectors (up to 10/model), keeps the
        highest-quality portrait, and marks duplicates as MERGED_INTO_<keep_code>.
        """
        self._ensure_ready()
        clean_codes = sorted({str(c or "").strip().upper() for c in (source_codes or []) if str(c or "").strip().upper().startswith("VIS-")})
        t_up = str(target_code or "").strip().upper()
        if t_up.startswith("VIS-") and t_up not in clean_codes:
            clean_codes.append(t_up)

        with self._lock:
            active_ids = [self._code_to_id[c] for c in clean_codes if c in self._code_to_id]
            if len(active_ids) < 2:
                keep_code = t_up if t_up.startswith("VIS-") else (clean_codes[0] if clean_codes else "")
                return {"success": True, "keep_code": keep_code, "merged_codes": [], "total_visits": 0}

            if t_up in self._code_to_id:
                keep_id = self._code_to_id[t_up]
            else:
                keep_id = min(active_ids)
            dup_ids = [vid for vid in sorted(active_ids) if vid != keep_id]

            sf_by_vid: Dict[int, List[np.ndarray]] = {}
            for vid, vec in zip(self._sf_ids, self._sf_vecs):
                sf_by_vid.setdefault(vid, []).append(vec)
            arc_by_vid: Dict[int, List[np.ndarray]] = {}
            for vid, vec in zip(self._arc_ids, self._arc_vecs):
                arc_by_vid.setdefault(vid, []).append(vec)

            keep = self._visitors[keep_id]
            keep_code = str(keep["visitor_code"])
            merged_codes: List[str] = []

            conn = get_db_connection()
            try:
                cur = conn.cursor()
                for dup_id in dup_ids:
                    dup = self._visitors[dup_id]
                    dup_code = str(dup["visitor_code"])

                    new_total = int(keep["visit_count"]) + int(dup["visit_count"])
                    same_day = str(keep.get("today_date", "")) == str(dup.get("today_date", ""))
                    new_today = (int(keep["today_visits"]) + int(dup["today_visits"])) if same_day else max(int(keep["today_visits"]), int(dup["today_visits"]))
                    new_today_date = max(str(keep.get("today_date", "")), str(dup.get("today_date", "")))
                    new_first = min(float(keep["first_seen_ts"]), float(dup["first_seen_ts"]))
                    new_last = max(float(keep["last_seen_ts"]), float(dup["last_seen_ts"]))
                    new_last_visit = max(float(keep["last_visit_ts"]), float(dup["last_visit_ts"]))
                    new_qual = float(keep.get("best_quality", 0.0))
                    new_snap = str(keep.get("snapshot_path") or "")
                    if float(dup.get("best_quality", 0.0)) > new_qual and dup.get("snapshot_path"):
                        new_qual = float(dup["best_quality"])
                        new_snap = str(dup["snapshot_path"])

                    cur.execute("""
                        UPDATE auto_visitors
                        SET visit_count = ?, today_date = ?, today_visits = ?,
                            first_seen_ts = ?, last_seen_ts = ?, last_visit_ts = ?,
                            best_quality = ?, snapshot_path = ?
                        WHERE id = ?
                    """, (new_total, new_today_date, new_today, new_first, new_last, new_last_visit, new_qual, new_snap, keep_id))

                    for mtype, store in (("sface", sf_by_vid), ("arcface", arc_by_vid)):
                        existing_vecs = store.setdefault(keep_id, [])
                        for dv in store.get(dup_id, []):
                            if len(existing_vecs) >= 10:
                                break
                            max_s = max((float(np.dot(ev, dv)) for ev in existing_vecs), default=-1.0)
                            if max_s <= 0.90:
                                cur.execute(
                                    "INSERT INTO auto_visitor_vectors (visitor_id, model_type, vector_blob, quality) VALUES (?, ?, ?, ?)",
                                    (keep_id, mtype, dv.astype(np.float32).tobytes(), new_qual)
                                )
                                existing_vecs.append(dv)

                    cur.execute(
                        "UPDATE auto_visitors SET is_active = 0, promoted_to_name = ? WHERE id = ?",
                        (f"MERGED_INTO_{keep_code}", dup_id)
                    )
                    keep.update({
                        "visit_count": new_total, "today_date": new_today_date, "today_visits": new_today,
                        "first_seen_ts": new_first, "last_seen_ts": new_last, "last_visit_ts": new_last_visit,
                        "best_quality": new_qual, "snapshot_path": new_snap
                    })
                    merged_codes.append(dup_code)

                conn.commit()
                conn.close()
                self._reload_cache_locked()
                logger.info(f"🔗 Manually merged VIS profiles {merged_codes} -> {keep_code}")
                return {
                    "success": True,
                    "keep_code": keep_code,
                    "merged_codes": merged_codes,
                    "total_visits": int(keep["visit_count"])
                }
            except Exception as e:
                conn.close()
                logger.warning(f"Manual merge VIS error: {e}")
                return {"success": False, "keep_code": keep_code, "merged_codes": [], "error": str(e)}

    def reset_all(self) -> int:
        """Clear all anonymous auto-generated VIS-xxx profiles and their vectors."""
        self._ensure_ready()
        with self._lock:
            count = len(self._visitors)
            conn = get_db_connection()
            cur = conn.cursor()
            cur.execute("DELETE FROM auto_visitor_vectors")
            cur.execute("DELETE FROM auto_visitors")
            cur.execute("DELETE FROM sqlite_sequence WHERE name IN ('auto_visitors', 'auto_visitor_vectors')")
            conn.commit()
            conn.close()
            self._pending_candidates = []
            self._reload_cache_locked()
            # Clean up auto-visitor snapshot thumbnails
            try:
                if SNAPSHOTS_DIR.is_dir():
                    for p in SNAPSHOTS_DIR.glob("vis_VIS-*.jpg"):
                        p.unlink(missing_ok=True)
            except Exception:
                pass
            logger.info(f"🧹 Reset Auto-Visitor Registry ({count} anonymous profiles cleared)")
            return count


auto_visitor_registry = AutoVisitorRegistry()
