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


def _save_visitor_thumbnail(visitor_code: str, crop_img: Optional[np.ndarray], fallback_img: Optional[np.ndarray]) -> str:
    """Save a crisp portrait thumbnail for an auto-generated visitor."""
    src = crop_img if (crop_img is not None and crop_img.size > 0) else fallback_img
    if src is None or src.size == 0:
        return ""
    try:
        os.makedirs(SNAPSHOTS_DIR, exist_ok=True)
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
        cooldown_sec: float = 5.0,
        daily_mode: bool = False,
        current_visitor_code: Optional[str] = None,
        continuous_visitor_codes: Optional[set] = None,
        crop_img: Optional[np.ndarray] = None,
        now_ts: Optional[float] = None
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
        yaw_sym = float(face_info.get("yaw_sym", 0.0))
        sharpness = _compute_sharpness(sf_img)
        box = face_info.get("box") or (0, 0, 40, 40)
        box_min = min(int(box[2]), int(box[3])) if len(box) >= 4 else 40
        quality = round(
            min(1.0, conf) * 0.45
            + min(1.0, yaw_sym / 0.65) * 0.35
            + min(1.0, sharpness / 90.0) * 0.20,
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

            # Fast SFace match (~0.2ms search!)
            if best_sf_vid is not None and best_sf >= 0.44 and (len(sf_ranked) == 1 or sf_margin >= 0.05):
                matched_vid = best_sf_vid
                match_sim = best_sf
            elif best_sf_vid is not None and best_sf >= 0.32:
                # Borderline zone: verify with ArcFace 512-D before deciding match vs ambiguous
                if arc_norm is None and pipeline_obj is not None and face_info.get("face_img") is not None:
                    raw_arc = pipeline_obj.extract_arcface_embedding(face_info["face_img"], detect_if_needed=False)
                    face_info["_arc_emb"] = raw_arc
                    arc_norm = _l2_normalize(raw_arc)
                arc_ranked = self._search_vectors_locked(arc_norm, self._arc_ids, self._arc_vecs) if arc_norm is not None else []
                arc_map = dict(arc_ranked)
                best_arc_vid = arc_ranked[0][0] if arc_ranked else None
                best_arc = arc_ranked[0][1] if arc_ranked else 0.0
                cand_arc = float(arc_map.get(best_sf_vid, 0.0))

                if best_arc_vid == best_sf_vid and (cand_arc >= 0.34 or (best_sf >= 0.37 and cand_arc >= 0.29)):
                    matched_vid = best_sf_vid
                    match_sim = round(0.55 * best_sf + 0.45 * cand_arc, 4)
                elif best_arc_vid is not None and best_arc >= 0.42:
                    matched_vid = best_arc_vid
                    match_sim = best_arc
                elif best_sf >= 0.33 or best_arc >= 0.30:
                    # Ambiguous zone — wait for a clearer frame instead of creating duplicate ID!
                    ambiguous = True

            # ------------------------------------------------------------------
            # CASE A: MATCHED EXISTING ANONYMOUS VISITOR (VIS-xxx)
            # ------------------------------------------------------------------
            if matched_vid is not None and matched_vid in self._visitors:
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

                # Upgrade portrait if new crop is noticeably sharper & more frontal
                new_snap = vis.get("snapshot_path") or ""
                if quality > float(vis.get("best_quality", 0.0)) + 0.08 and conf >= 0.70 and yaw_sym >= 0.28:
                    saved_snap = _save_visitor_thumbnail(vis_code, crop_img, face_info.get("face_img"))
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

                # Adaptive multi-angle enrichment (up to 5 diverse angle pairs = 10 SFace vectors)
                if (
                    sf_norm is not None
                    and match_sim >= 0.46
                    and quality >= 0.62
                    and conf >= 0.72
                    and yaw_sym >= 0.25
                    and self._count_vectors_for_visitor_locked(matched_vid, "sface") < 10
                    and self._max_self_sim_locked(matched_vid, sf_norm, "sface") <= 0.90
                ):
                    cur.execute(
                        "INSERT INTO auto_visitor_vectors (visitor_id, model_type, vector_blob, quality) VALUES (?, ?, ?, ?)",
                        (matched_vid, "sface", sf_norm.astype(np.float32).tobytes(), quality)
                    )
                    self._sf_ids.append(matched_vid)
                    self._sf_vecs.append(sf_norm)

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
            # CASE B: AMBIGUOUS OR BLOCKED BY REGISTERED-STAFF SHIELD / QUALITY GATE
            # ------------------------------------------------------------------
            if ambiguous:
                return None

            # Registered-Staff Shield: never mint VIS-xxx for a blurry/sideways/distant registered employee!
            if reg_sf_sim >= 0.26 or reg_arc_sim >= 0.26:
                return None

            # Strict Enrollment Quality Gate (prevents blurry/motion-smear/distant duplicate IDs)
            if conf < 0.72 or yaw_sym < 0.25 or sharpness < 20.0 or box_min < 24:
                return None

            # Final ArcFace anti-duplicate cross-check before minting a brand-new ID
            if arc_norm is None and pipeline_obj is not None and face_info.get("face_img") is not None:
                raw_arc = pipeline_obj.extract_arcface_embedding(face_info["face_img"], detect_if_needed=False)
                face_info["_arc_emb"] = raw_arc
                arc_norm = _l2_normalize(raw_arc)

            if arc_norm is not None and self._arc_vecs:
                arc_ranked = self._search_vectors_locked(arc_norm, self._arc_ids, self._arc_vecs)
                if arc_ranked:
                    arc_vid, arc_top = arc_ranked[0]
                    if arc_top >= 0.38 and arc_vid in self._visitors:
                        # Caught by ArcFace across extreme angle/lighting -> match existing visitor!
                        vis = self._visitors[arc_vid]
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
                        """, (int(vis["visit_count"]), vis["today_date"], int(vis["today_visits"]), ts, float(vis["last_visit_ts"]), arc_vid))
                        conn.commit()
                        conn.close()
                        return {
                            "visitor_code": vis_code,
                            "visit_count": int(vis["visit_count"]),
                            "today_visits": int(vis["today_visits"]),
                            "is_new_visitor": False,
                            "is_new_visit": is_new_visit,
                            "match_similarity": round(float(arc_top), 4),
                            "snapshot_path": vis.get("snapshot_path") or "",
                            "first_seen": datetime.fromtimestamp(float(vis["first_seen_ts"])).strftime("%Y-%m-%d %H:%M:%S"),
                            "last_seen": datetime.fromtimestamp(float(vis["last_seen_ts"])).strftime("%Y-%m-%d %H:%M:%S"),
                        }
                    if arc_top >= 0.31:
                        return None

            # ------------------------------------------------------------------
            # CASE C: ENROLL BRAND-NEW ANONYMOUS VISITOR (VIS-001, VIS-002, ...)
            # ------------------------------------------------------------------
            conn = get_db_connection()
            cur = conn.cursor()
            vis_code = self._next_visitor_code_locked(conn)
            snap_path = _save_visitor_thumbnail(vis_code, crop_img, face_info.get("face_img"))

            cur.execute("""
                INSERT INTO auto_visitors
                (visitor_code, visit_count, today_date, today_visits, first_seen_ts, last_seen_ts, last_visit_ts, best_quality, snapshot_path, is_active)
                VALUES (?, 1, ?, 1, ?, ?, ?, ?, ?, 1)
            """, (vis_code, today_str, ts, ts, ts, quality, snap_path))
            new_vid = int(cur.lastrowid)

            # Store original + mirror-flip embeddings (handles left/right turns on return visits!)
            vec_rows = []
            if sf_norm is not None:
                vec_rows.append((new_vid, "sface", sf_norm.astype(np.float32).tobytes(), quality))
                self._sf_ids.append(new_vid)
                self._sf_vecs.append(sf_norm)
                if pipeline_obj is not None:
                    sf_flip = _l2_normalize(pipeline_obj.extract_sface_embedding(cv2.flip(sf_img, 1)))
                    if sf_flip is not None:
                        vec_rows.append((new_vid, "sface", sf_flip.astype(np.float32).tobytes(), quality))
                        self._sf_ids.append(new_vid)
                        self._sf_vecs.append(sf_flip)

            if arc_norm is not None:
                vec_rows.append((new_vid, "arcface", arc_norm.astype(np.float32).tobytes(), quality))
                self._arc_ids.append(new_vid)
                self._arc_vecs.append(arc_norm)
                if pipeline_obj is not None and face_info.get("face_img") is not None:
                    arc_flip = _l2_normalize(
                        pipeline_obj.extract_arcface_embedding(cv2.flip(face_info["face_img"], 1), detect_if_needed=False)
                    )
                    if arc_flip is not None:
                        vec_rows.append((new_vid, "arcface", arc_flip.astype(np.float32).tobytes(), quality))
                        self._arc_ids.append(new_vid)
                        self._arc_vecs.append(arc_flip)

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
                "best_quality": quality,
                "snapshot_path": snap_path,
                "promoted_to_name": "",
                "is_active": 1
            }
            self._code_to_id[vis_code.upper()] = new_vid
            logger.info(f"🆕 Auto-generated visitor {vis_code} (conf={conf:.2f}, yaw={yaw_sym:.2f}, sharp={sharpness:.1f})")

            return {
                "visitor_code": vis_code,
                "visit_count": 1,
                "today_visits": 1,
                "is_new_visitor": True,
                "is_new_visit": True,
                "match_similarity": 1.0,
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

    def promote_visitor(self, visitor_code: str, promoted_to_name: str = "") -> bool:
        """Retire a VIS-xxx profile from the anonymous gallery once named/registered officially."""
        self._ensure_ready()
        code_up = str(visitor_code or "").strip().upper()
        if not code_up:
            return False
        with self._lock:
            vid = self._code_to_id.get(code_up)
            if vid is None:
                return False
            conn = get_db_connection()
            cur = conn.cursor()
            cur.execute(
                "UPDATE auto_visitors SET is_active = 0, promoted_to_name = ? WHERE id = ?",
                (str(promoted_to_name or "").strip(), vid)
            )
            conn.commit()
            conn.close()
            self._reload_cache_locked()
            logger.info(f"⭐ Promoted & retired anonymous {code_up} -> '{promoted_to_name}'")
            return True

    def purge_registered_overlaps(self, sf_vdb=None, arc_vdb=None, sf_thresh: float = 0.36, arc_thresh: float = 0.36) -> List[str]:
        """
        Auto-heal: retire any active VIS-xxx profile whose stored face vectors clearly match
        an officially registered Staff/VIP/Blacklist identity (prevents stale VIS-003 hijacking Chika).
        """
        self._ensure_ready()
        retired_codes: List[str] = []
        with self._lock:
            to_retire = set()
            if sf_vdb is not None and sf_vdb.size() > 0:
                for vid, vec in zip(self._sf_ids, self._sf_vecs):
                    if vid in to_retire or vid not in self._visitors:
                        continue
                    hits = sf_vdb.search(vec.tolist(), top_k=1)
                    if hits and float(hits[0].get("similarity", 0.0)) >= sf_thresh:
                        to_retire.add(vid)
            if arc_vdb is not None and arc_vdb.size() > 0:
                for vid, vec in zip(self._arc_ids, self._arc_vecs):
                    if vid in to_retire or vid not in self._visitors:
                        continue
                    hits = arc_vdb.search(vec.tolist(), top_k=1)
                    if hits and float(hits[0].get("similarity", 0.0)) >= arc_thresh:
                        to_retire.add(vid)

            if to_retire:
                conn = get_db_connection()
                cur = conn.cursor()
                for vid in to_retire:
                    code = str(self._visitors[vid]["visitor_code"])
                    retired_codes.append(code)
                    cur.execute(
                        "UPDATE auto_visitors SET is_active = 0, promoted_to_name = 'AUTO_PURGED_REGISTERED' WHERE id = ?",
                        (vid,)
                    )
                conn.commit()
                conn.close()
                self._reload_cache_locked()
                logger.info(f"🛡️ Auto-purged {len(retired_codes)} VIS profile(s) overlapping registered staff: {retired_codes}")
        return retired_codes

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
