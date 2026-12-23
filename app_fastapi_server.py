#!/usr/bin/env python3
"""
Loewix CCTV AI Vision — High-Performance FastAPI Server
======================================================
FastAPI Server providing real-time face recognition, attribute analysis,
FAISS vector search, and WebSocket live broadcasting for CCTV streams.
"""

import os
os.environ["CUDA_VISIBLE_DEVICES"] = "-1"
os.environ["TF_CPP_MIN_LOG_LEVEL"] = "3"
os.environ["TF_ENABLE_ONEDNN_OPTS"] = "0"
os.environ["KMP_DUPLICATE_LIB_OK"] = "TRUE"
os.environ["OMP_NUM_THREADS"] = "1"
os.environ["MKL_NUM_THREADS"] = "1"
os.environ["OPENBLAS_NUM_THREADS"] = "1"
os.environ["NUMEXPR_NUM_THREADS"] = "1"
os.environ["VECLIB_MAXIMUM_THREADS"] = "1"
os.environ["OBJC_DISABLE_INITIALIZE_FORK_SAFETY"] = "YES"
import sys
import time
import json
import base64
import hashlib
import logging
import asyncio
import threading
from io import BytesIO
from pathlib import Path
from datetime import datetime
from typing import List, Dict, Any, Optional

import cv2
cv2.setNumThreads(0)
import numpy as np
from PIL import Image

from fastapi import FastAPI, Request, UploadFile, File, Form, WebSocket, WebSocketDisconnect, BackgroundTasks, HTTPException
from fastapi.middleware.cors import CORSMiddleware
from fastapi.responses import JSONResponse
from fastapi.staticfiles import StaticFiles
from pydantic import BaseModel

# Add project root to sys.path
PROJECT_ROOT = Path(__file__).resolve().parent
if str(PROJECT_ROOT) not in sys.path:
    sys.path.insert(0, str(PROJECT_ROOT))

from ai_engine.database import (
    init_db, register_identity, get_all_identities, get_identity_by_id,
    get_identity_by_vector_id, get_recent_logs, log_cctv_detection
)
from ai_engine.vector_db_faiss import (
    VectorDatabase, vector_db, get_vector_db, facenet_vector_db, get_facenet_vector_db,
    sface_vector_db, get_sface_vector_db, EMBEDDING_DIM, FACENET_DIM, SFACE_DIM
)
from ai_engine.pipeline_small_face import pipeline, DEFAULT_MATCH_THRESHOLD
from ai_engine.auto_visitor_registry import auto_visitor_registry, _is_lower_face_occluded
from ai_engine.multi_cam_patrol import multi_cam_patrol

# Configure Logging
logging.basicConfig(
    level=logging.INFO,
    format="%(asctime)s [%(levelname)s] %(name)s: %(message)s",
    datefmt="%Y-%m-%d %H:%M:%S"
)
logger = logging.getLogger("loewix_api")

# Server Config
HOST = os.environ.get("LOEWIX_API_HOST", "0.0.0.0")
PORT = int(os.environ.get("LOEWIX_API_PORT", 5050))
FACES_DIR = PROJECT_ROOT / "assets" / "uploads" / "faces"
os.makedirs(FACES_DIR, exist_ok=True)

# ---------------------------------------------------------------------------
# FastAPI Initialization
# ---------------------------------------------------------------------------
app = FastAPI(
    title="Loewix CCTV AI Vision Suite",
    description="High-Accuracy Small-Face Recognition & FAISS Vector Search API",
    version="2.0.0"
)

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)


# ---------------------------------------------------------------------------
# WebSocket Connection Manager for Live Broadcast
# ---------------------------------------------------------------------------
class ConnectionManager:
    def __init__(self):
        self.active_connections: Dict[str, List[WebSocket]] = {}

    async def connect(self, websocket: WebSocket, camera_id: str):
        await websocket.accept()
        if camera_id not in self.active_connections:
            self.active_connections[camera_id] = []
        self.active_connections[camera_id].append(websocket)
        logger.info(f"Client connected to live feed: {camera_id} (Total: {len(self.active_connections[camera_id])})")

    def disconnect(self, websocket: WebSocket, camera_id: str):
        if camera_id in self.active_connections:
            if websocket in self.active_connections[camera_id]:
                self.active_connections[camera_id].remove(websocket)

    async def broadcast_detection(self, camera_id: str, data: Dict[str, Any]):
        if camera_id in self.active_connections:
            dead_sockets = []
            for ws in self.active_connections[camera_id]:
                try:
                    await ws.send_json(data)
                except Exception:
                    dead_sockets.append(ws)
            for dead in dead_sockets:
                self.disconnect(dead, camera_id)


manager = ConnectionManager()


# ---------------------------------------------------------------------------
# Utility Functions
# ---------------------------------------------------------------------------
def decode_image_input(img_data: str) -> np.ndarray:
    """Decode base64 image (with or without header) to BGR numpy array."""
    if "," in img_data:
        img_data = img_data.split(",", 1)[1]
    img_bytes = base64.b64decode(img_data)
    pil_img = Image.open(BytesIO(img_bytes)).convert("RGB")
    np_img = np.array(pil_img)[:, :, ::-1].copy()  # Convert to BGR
    return np_img


# ---------------------------------------------------------------------------
# REST API Endpoints
# ---------------------------------------------------------------------------
@app.get("/")
@app.get("/api/v1/system/health")
@app.get("/api/deepface/health")
async def health_check():
    """System health check & vector database status."""
    return {
        "status": "online",
        "system": "Loewix CCTV AI Vision Suite",
        "version": "2.0.0",
        "model": "ArcFace",
        "detector": "retinaface",
        "metric": "cosine",
        "engine": "DeepFace ArcFace + RetinaFace + FAISS",
        "faiss_indexed_faces": vector_db.size(),
        "faiss_backend": "FAISS (Hardware Accelerated)" if vector_db.use_faiss else "Vectorized NumPy",
        "registered_identities": len(get_all_identities()),
        "auto_visitors_count": len(auto_visitor_registry.list_visitors()),
        "patrol_enabled": multi_cam_patrol.is_enabled(),
        "timestamp": datetime.now().isoformat()
    }


@app.get("/api/v1/faces/identities")
async def list_identities(location_id: Optional[str] = None):
    """List all registered identities and categories, optionally scoped to a location."""
    identities = get_all_identities(location_id=location_id)
    return {"success": True, "count": len(identities), "location_id": location_id or "all", "identities": identities}


@app.post("/api/v1/faces/register")
async def register_face(
    request: Request,
    name: Optional[str] = Form(None),
    category: Optional[str] = Form(None),
    department: Optional[str] = Form(None),
    phone: Optional[str] = Form(None),
    notes: Optional[str] = Form(None),
    location_id: Optional[str] = Form(None),
    img: Optional[UploadFile] = File(None),
    img_b64: Optional[str] = Form(None)
):
    """
    Register a new face:
    Supports both multipart/form-data and application/json:
    1. Saves photo to disk in assets/uploads/faces/<name>/
    2. Extracts 512-D ArcFace embedding
    3. Adds vector to FAISS index (per-location)
    4. Records metadata in SQLite database
    """
    content_type = request.headers.get("content-type", "").lower()
    if "application/json" in content_type:
        try:
            body = await request.json()
            name = body.get("name") or body.get("full_name")
            category = body.get("category", "employee")
            department = body.get("department", "")
            phone = body.get("phone", "")
            notes = body.get("notes", "")
            location_id = body.get("location_id") or location_id
            img_b64 = body.get("img_b64") or body.get("image") or body.get("img")
        except Exception as e:
            raise HTTPException(status_code=400, detail=f"Invalid JSON body: {e}")

    category = category or "employee"
    department = department or ""
    phone = phone or ""
    notes = notes or ""
    clean_loc = "".join(c for c in (location_id or "default") if c.isalnum() or c in ("_", "-")).lower() or "default"

    if not name:
        raise HTTPException(status_code=400, detail="Nama identitas ('name' atau 'full_name') wajib diisi.")

    clean_name = "".join(c for c in name if c.isalnum() or c in (" ", "-", "_")).strip()
    if not clean_name:
        raise HTTPException(status_code=400, detail="Nama identitas tidak valid.")

    person_dir = FACES_DIR / clean_name
    os.makedirs(person_dir, exist_ok=True)
    filename = f"face_{datetime.now().strftime('%Y%m%d_%H%M%S')}.jpg"
    photo_save_path = person_dir / filename

    np_img = None

    if img is not None:
        content = await img.read()
        pil_img = Image.open(BytesIO(content)).convert("RGB")
        np_img = np.array(pil_img)[:, :, ::-1].copy()
        cv2.imwrite(str(photo_save_path), np_img)
    elif img_b64:
        np_img = decode_image_input(img_b64)
        cv2.imwrite(str(photo_save_path), np_img)
    else:
        raise HTTPException(status_code=400, detail="Foto wajah (img upload atau img_b64) harus disertakan.")

    # Extract Dual-Model embeddings (ArcFace 512-D + FaceNet 128-D) from single YuNet detection
    face_info = pipeline.detect_face_in_crop(np_img, strict=False)
    if face_info is None or float(face_info.get("confidence", 0.0)) < 0.50:
        # Reject occluded/non-face crops so FAISS is never polluted with noisy vectors
        try:
            if photo_save_path.exists():
                photo_save_path.unlink()
        except Exception:
            pass
        logger.warning(f"⚠️ Rejected low-quality/occluded face sample for '{clean_name}' (YuNet conf={face_info.get('confidence') if face_info else 0.0})")
        return {
            "success": False,
            "message": f"Wajah pada potongan gambar '{clean_name}' terlalu buram atau tertutup objek sehingga tidak ditambahkan ke indeks AI.",
            "face_detected": False
        }

    arc_img = face_info["face_img"]
    fn_img = face_info["facenet_img"]
    sf_img = face_info.get("sface_img", arc_img)
    embedding = pipeline.extract_arcface_embedding(arc_img, detect_if_needed=False)
    fn_embedding = pipeline.extract_facenet_embedding(fn_img, detect_if_needed=False)
    sf_embedding = pipeline.extract_sface_embedding(sf_img)
    if embedding is None:
        return {
            "success": False,
            "message": f"Gagal mengekstrak vektor biometrik untuk '{clean_name}'.",
            "face_detected": False
        }

    # First register identity in DB to get identity_id
    temp_res = register_identity(
        full_name=clean_name,
        category=category,
        department=department,
        phone=phone,
        notes=notes,
        photo_path=str(photo_save_path),
        vector_index_id=-1,
        location_id=clean_loc
    )
    identity_id = temp_res["id"]

    # Add to Location-Scoped FAISS Vector DBs (ArcFace 512-D + FaceNet 128-D + SFace 128-D)
    tenant_vdb = get_vector_db(clean_loc)
    vector_pos = tenant_vdb.add_face(identity_id=identity_id, embedding=embedding)

    tenant_fndb = get_facenet_vector_db(clean_loc)
    if fn_embedding is not None:
        tenant_fndb.add_face(identity_id=identity_id, embedding=fn_embedding)

    tenant_sfdb = get_sface_vector_db(clean_loc)
    if sf_embedding is not None:
        tenant_sfdb.add_face(identity_id=identity_id, embedding=sf_embedding)

    # Mirror-flip augmentation for side-angle samples (yaw_sym < 0.60) so 1 left/right 3/4 sample covers BOTH directions!
    if float(face_info.get("yaw_sym", 1.0)) < 0.60:
        try:
            arc_flip = pipeline.extract_arcface_embedding(cv2.flip(arc_img, 1), detect_if_needed=False)
            fn_flip = pipeline.extract_facenet_embedding(cv2.flip(fn_img, 1), detect_if_needed=False)
            sf_flip = pipeline.extract_sface_embedding(cv2.flip(sf_img, 1))
            if arc_flip is not None:
                tenant_vdb.add_face(identity_id=identity_id, embedding=arc_flip)
                if clean_loc != "default":
                    vector_db.add_face(identity_id=identity_id, embedding=arc_flip)
            if fn_flip is not None:
                tenant_fndb.add_face(identity_id=identity_id, embedding=fn_flip)
                if clean_loc != "default":
                    facenet_vector_db.add_face(identity_id=identity_id, embedding=fn_flip)
            if sf_flip is not None:
                tenant_sfdb.add_face(identity_id=identity_id, embedding=sf_flip)
                if clean_loc != "default":
                    sface_vector_db.add_face(identity_id=identity_id, embedding=sf_flip)
        except Exception:
            pass

    tenant_vdb.save()
    tenant_fndb.save()
    tenant_sfdb.save()

    # Also add to default index if clean_loc != "default" so global fallback works
    if clean_loc != "default":
        vector_db.add_face(identity_id=identity_id, embedding=embedding)
        vector_db.save()
        if fn_embedding is not None:
            facenet_vector_db.add_face(identity_id=identity_id, embedding=fn_embedding)
            facenet_vector_db.save()
        if sf_embedding is not None:
            sface_vector_db.add_face(identity_id=identity_id, embedding=sf_embedding)
            sface_vector_db.save()

    # Update vector index mapping in DB
    register_identity(
        full_name=clean_name,
        category=category,
        department=department,
        phone=phone,
        notes=notes,
        photo_path=str(photo_save_path),
        vector_index_id=vector_pos,
        location_id=clean_loc
    )

    logger.info(f"✅ Successfully registered face for '{clean_name}' [Location: {clean_loc}] (ID: {identity_id}, Vector: {vector_pos})")

    return {
        "success": True,
        "message": f"Wajah untuk {clean_name} berhasil didaftarkan di lokasi {clean_loc}.",
        "identity_id": identity_id,
        "vector_index_id": vector_pos,
        "category": category,
        "location_id": clean_loc,
        "photo_path": str(photo_save_path)
    }


class FrameAnalysisRequest(BaseModel):
    camera_id: str = "CAM02"
    location_id: Optional[str] = "default"
    frame_b64: str
    threshold: Optional[float] = DEFAULT_MATCH_THRESHOLD


@app.post("/api/v1/stream/analyze-frame")
def analyze_frame(req: FrameAnalysisRequest, background_tasks: BackgroundTasks):
    try:
        frame = decode_image_input(req.frame_b64)
    except Exception as e:
        raise HTTPException(status_code=400, detail=f"Gagal mendecode frame gambar: {e}")

    eff_threshold = req.threshold or DEFAULT_MATCH_THRESHOLD
    if eff_threshold > 0.55:
        eff_threshold = 0.48

    loc_id = req.location_id or "default"

    # Process frame through pipeline (running in worker thread pool)
    try:
        detections = pipeline.process_frame(
            frame=frame,
            camera_id=req.camera_id,
            threshold=eff_threshold,
            customer_id=loc_id
        )
    except Exception as e:
        import traceback
        traceback.print_exc()
        raise HTTPException(status_code=500, detail=f"Pipeline error: {e}")

    payload = {
        "camera_id": req.camera_id,
        "location_id": loc_id,
        "timestamp": datetime.now().isoformat(),
        "detections_count": len(detections),
        "detections": detections
    }

    # Asynchronously broadcast to WebSocket listeners
    if req.camera_id in manager.active_connections and manager.active_connections[req.camera_id]:
        background_tasks.add_task(manager.broadcast_detection, req.camera_id, payload)

    return payload


class CropRecognizeRequest(BaseModel):
    img: Optional[str] = None
    img_b64: Optional[str] = None
    camera_id: str = "CAM02"
    location_id: Optional[str] = "default"
    threshold: Optional[float] = DEFAULT_MATCH_THRESHOLD
    analyze: Optional[bool] = True


def _rank_identities(vdb, query_emb):
    """Search FAISS index and aggregate best cosine similarity per unique identity_id."""
    if query_emb is None or vdb.size() == 0:
        return []
    matches = vdb.search(query_emb, top_k=min(64, vdb.size()))
    per_identity_best = {}
    for m in matches:
        iid = int(m["identity_id"])
        sim_val = float(m["similarity"])
        if iid not in per_identity_best or sim_val > per_identity_best[iid]["similarity"]:
            per_identity_best[iid] = {"similarity": sim_val, "distance": float(m["distance"])}
    return sorted(per_identity_best.items(), key=lambda kv: kv[1]["similarity"], reverse=True)


def _match_dual_consensus(face_info: Dict[str, Any], target_vdb, target_fndb, target_sfdb=None):
    """
    Triple-Model Biometric Consensus (SFace 128-D ONNX + ArcFace 512-D + FaceNet 128-D).
    Stage 1 runs OpenCV SFace in ~3ms to reject look-alike strangers (e.g. similar glasses/hijab)
    before verifying with ArcFace 512-D and FaceNet 128-D.
    """
    matched_name = "STRANGER"
    category = "visitor"
    confidence = 0.0
    similarity = 0.0
    distance = 1.0
    margin = 0.0
    fn_similarity = 0.0
    arc_similarity = 0.0
    sf_similarity = 0.0

    if target_vdb.size() == 0:
        return matched_name, category, confidence, similarity, distance, margin, fn_similarity, arc_similarity, sf_similarity

    # Stage 1 (3ms): OpenCV SFace 128-D ONNX fast biometric gate
    use_sface = (target_sfdb is not None and target_sfdb.size() > 0 and pipeline.sface_recognizer is not None)
    sf_best_id = None
    sf_sim = 0.0
    sf_margin = 0.0
    sf_ranked = []

    if use_sface:
        sf_img = face_info.get("sface_img")
        if sf_img is None:
            sf_img = face_info.get("face_img")
        sf_emb = pipeline.extract_sface_embedding(sf_img)
        face_info["_sf_emb"] = sf_emb
        sf_ranked = _rank_identities(target_sfdb, sf_emb)
        if sf_ranked:
            sf_best_id, sf_stats = sf_ranked[0]
            sf_sim = sf_stats["similarity"]
            sf_second = sf_ranked[1][1]["similarity"] if len(sf_ranked) > 1 else 0.0
            sf_margin = round(sf_sim - sf_second, 4)
            sf_similarity = round(sf_sim, 4)

        # Pose & Quality Gate:
        # - Frontal / clean 3/4 faces proceed through normal Express + Triple Consensus.
        # - Genuine 50-72 deg side profiles (e.g. seated staff looking at a desk monitor) are NOT rejected outright
        #   when sharp & unclipped (conf >= 0.52, raw_box_min >= 20px), but MUST pass strict dual-model unanimous
        #   SFace + ArcFace agreement with wide separation margin so look-alike strangers can NEVER false-match.
        yn_conf = float(face_info.get("confidence", 1.0)) if "confidence" in face_info else 1.0
        nose_in = bool(face_info.get("nose_inside_eyes", True))
        f_sym = float(face_info.get("frontal_sym", 1.0)) if "frontal_sym" in face_info else 1.0
        is_edge_clipped = bool(face_info.get("edge_clipped", False))
        raw_box_min = float(face_info.get("raw_box_min", 99.0)) if "raw_box_min" in face_info else 99.0
        is_side_profile_lane = (yn_conf < 0.68) or (not nose_in) or (f_sym < 0.22)

        if is_side_profile_lane:
            # Always block blurry/tiny/clipped half-face crops immediately
            if yn_conf < 0.52 or is_edge_clipped or raw_box_min < 20.0 or sf_best_id is None or sf_sim < 0.44:
                return matched_name, category, confidence, similarity, distance, margin, fn_similarity, arc_similarity, sf_similarity

            # Strict Dual-Model Side-Profile Consensus: BOTH SFace AND ArcFace must agree #1 with high score + wide margin
            arc_emb_sp = pipeline.extract_arcface_embedding(face_info["face_img"], detect_if_needed=False)
            face_info["_arc_emb"] = arc_emb_sp
            arc_ranked_sp = _rank_identities(target_vdb, arc_emb_sp)
            if arc_ranked_sp:
                arc_sp_id, arc_sp_stats = arc_ranked_sp[0]
                arc_sp_sim = arc_sp_stats["similarity"]
                arc_sp_second = arc_ranked_sp[1][1]["similarity"] if len(arc_ranked_sp) > 1 else 0.0
                arc_sp_margin = round(arc_sp_sim - arc_sp_second, 4)
                arc_similarity = round(arc_sp_sim, 4)

                sf_sep_ok = (len(sf_ranked) == 1 or sf_margin >= 0.14)
                arc_sep_ok = (len(arc_ranked_sp) == 1 or arc_sp_margin >= 0.12)
                strong_side_pair = (
                    (sf_sim >= 0.46 and arc_sp_sim >= 0.54)
                    or (sf_sim >= 0.52 and arc_sp_sim >= 0.44)
                    or (sf_sim >= 0.58 and arc_sp_sim >= 0.38)
                )
                if arc_sp_id == sf_best_id and strong_side_pair and sf_sep_ok and arc_sep_ok:
                    identity = get_identity_by_id(sf_best_id) or get_identity_by_vector_id(sf_best_id)
                    if identity:
                        matched_name = identity["full_name"]
                        category = identity["category"]
                        combined = 0.55 * sf_sim + 0.45 * arc_sp_sim
                        similarity = round(combined, 4)
                        distance = round(max(0.0, 1.0 - combined), 4)
                        margin = round(min(sf_margin, arc_sp_margin), 4)
                        ratio = min(1.0, max(0.0, (combined - 0.42) / 0.34))
                        confidence = round(84.0 + (ratio * 13.0), 1)
            return matched_name, category, confidence, similarity, distance, margin, fn_similarity, arc_similarity, sf_similarity

        # Reject obvious strangers in ~17ms (eliminates glasses/hijab/look-alike false positives)
        if sf_best_id is None or sf_sim < 0.34 or (sf_sim < 0.40 and len(sf_ranked) > 1 and sf_margin < 0.06):
            return matched_name, category, confidence, similarity, distance, margin, fn_similarity, arc_similarity, sf_similarity

        # SFace ONNX Express Fast-Path (~17ms total, ZERO TensorFlow wait!):
        # Calibrated strictly above hardest real look-alike (0.4724 / 0.4576); clear staff (YAdi, PRISKA) score >= 0.54!
        if sf_sim >= 0.54 and (len(sf_ranked) == 1 or sf_margin >= 0.20):
            identity = get_identity_by_id(sf_best_id) or get_identity_by_vector_id(sf_best_id)
            if identity:
                matched_name = identity["full_name"]
                category = identity["category"]
                similarity = round(sf_sim, 4)
                distance = round(max(0.0, 1.0 - sf_sim), 4)
                margin = round(sf_margin, 4)
                ratio = min(1.0, max(0.0, (sf_sim - 0.50) / 0.26))
                confidence = round(90.0 + (ratio * 9.0), 1)
                return matched_name, category, confidence, similarity, distance, margin, fn_similarity, arc_similarity, sf_similarity

    else:
        # Fallback when SFace ONNX is unavailable: still enforce strict pose & quality gate before ArcFace!
        yn_conf = float(face_info.get("confidence", 1.0)) if "confidence" in face_info else 1.0
        nose_in = bool(face_info.get("nose_inside_eyes", True))
        f_sym = float(face_info.get("frontal_sym", 1.0)) if "frontal_sym" in face_info else 1.0
        is_edge_clipped = bool(face_info.get("edge_clipped", False))
        raw_box_min = float(face_info.get("raw_box_min", 99.0)) if "raw_box_min" in face_info else 99.0
        if yn_conf < 0.68 or (not nose_in) or f_sym < 0.22 or is_edge_clipped or raw_box_min < 20.0:
            return matched_name, category, confidence, similarity, distance, margin, fn_similarity, arc_similarity, sf_similarity

    # Stage 2: ArcFace 512-D verification (only reached for borderline 0.34..0.54 faces!)
    arc_emb = pipeline.extract_arcface_embedding(face_info["face_img"], detect_if_needed=False)
    face_info["_arc_emb"] = arc_emb
    arc_ranked = _rank_identities(target_vdb, arc_emb)
    if not arc_ranked:
        return matched_name, category, confidence, similarity, distance, margin, fn_similarity, arc_similarity, sf_similarity

    arc_best_id, arc_stats = arc_ranked[0]
    arc_sim = arc_stats["similarity"]
    arc_second = arc_ranked[1][1]["similarity"] if len(arc_ranked) > 1 else 0.0
    arc_margin = round(arc_sim - arc_second, 4)
    arc_similarity = round(arc_sim, 4)

    # Stage-2 Express Confirm: strictly above hardest look-alike (SFace 0.458 / ArcFace 0.570 & 0.472 / 0.310)
    # while accepting true TIng (0.486 / 0.730) and PRISKA (0.538 / 0.631)!
    if (
        use_sface
        and arc_best_id == sf_best_id
        and (
            (sf_sim >= 0.48 and arc_sim >= 0.60 and (len(sf_ranked) == 1 or sf_margin >= 0.16) and (len(arc_ranked) == 1 or arc_margin >= 0.14))
            or (sf_sim >= 0.52 and arc_sim >= 0.48 and (len(sf_ranked) == 1 or sf_margin >= 0.16) and (len(arc_ranked) == 1 or arc_margin >= 0.12))
        )
    ):
        identity = get_identity_by_id(sf_best_id) or get_identity_by_vector_id(sf_best_id)
        if identity:
            matched_name = identity["full_name"]
            category = identity["category"]
            combined = 0.55 * sf_sim + 0.45 * arc_sim
            similarity = round(combined, 4)
            distance = round(max(0.0, 1.0 - combined), 4)
            margin = round(min(sf_margin, arc_margin), 4)
            ratio = min(1.0, max(0.0, (combined - 0.38) / 0.38))
            confidence = round(86.0 + (ratio * 13.0), 1)
            return matched_name, category, confidence, similarity, distance, margin, fn_similarity, arc_similarity, sf_similarity

    # When SFace is active and disagrees with ArcFace, only continue to Stage 3 if SFace is strongly confident
    # (on sub-22px low-res CCTV sub-streams e.g. 800x448, ArcFace collapses to ~0.06 while SFace + FaceNet still agree!)
    if use_sface and arc_best_id != sf_best_id and not (sf_sim >= 0.42 and (len(sf_ranked) == 1 or sf_margin >= 0.12)):
        return matched_name, category, confidence, similarity, distance, margin, fn_similarity, arc_similarity, sf_similarity

    # Stage 3: FaceNet 128-D confirmation
    use_fn = (target_fndb is not None and target_fndb.size() > 0)
    fn_best_id = None
    fn_sim = 0.0
    fn_margin = 0.0
    fn_ranked = []
    fn_rank_of_winner = 99
    fn_sim_of_winner = 0.0

    winner_id = sf_best_id if use_sface else arc_best_id

    if use_fn:
        fn_emb = pipeline.extract_facenet_embedding(face_info["facenet_img"], detect_if_needed=False)
        face_info["_fn_emb"] = fn_emb
        fn_ranked = _rank_identities(target_fndb, fn_emb)
        if fn_ranked:
            fn_best_id, fn_stats = fn_ranked[0]
            fn_sim = fn_stats["similarity"]
            fn_second = fn_ranked[1][1]["similarity"] if len(fn_ranked) > 1 else 0.0
            fn_margin = round(fn_sim - fn_second, 4)
            fn_scores_by_id = {iid: st["similarity"] for iid, st in fn_ranked}
            fn_rank_by_id = {iid: idx + 1 for idx, (iid, _) in enumerate(fn_ranked)}
            fn_rank_of_winner = fn_rank_by_id.get(winner_id, 99)
            fn_sim_of_winner = float(fn_scores_by_id.get(winner_id, 0.0))
            fn_similarity = round(fn_sim_of_winner if fn_sim_of_winner > 0 else fn_sim, 4)

    tier3_lowres_used = False
    if use_sface:
        sf_arc_agree = (sf_best_id == arc_best_id)
        all_three_unanimous = use_fn and sf_arc_agree and (sf_best_id == fn_best_id)

        # Precision-first Triple-Model tiers: calibrated strictly above hardest same-office look-alikes
        # (0.4576 / 0.5699 / 0.7526 and 0.4724 / 0.3101 / 0.7353) so unregistered look-alikes never pollute logs!
        tier1_triple = (
            sf_arc_agree
            and (sf_sim >= 0.48) and ((len(sf_ranked) == 1) or (sf_margin >= 0.12))
            and (arc_sim >= 0.46) and ((len(arc_ranked) == 1) or (arc_margin >= 0.10))
            and (
                (not use_fn)
                or (fn_rank_of_winner <= 2 and fn_sim_of_winner >= 0.62)
                or (sf_sim >= 0.52 and sf_margin >= 0.16 and arc_sim >= 0.52 and arc_margin >= 0.12 and fn_sim_of_winner >= 0.56)
            )
        )
        unanimous_margin_ok = (
            ((len(sf_ranked) == 1) or (sf_margin >= 0.10))
            and ((len(arc_ranked) == 1) or (arc_margin >= 0.10))
            and ((len(fn_ranked) == 1) or (fn_margin >= 0.10))
        )
        tier2_unanimous = (
            all_three_unanimous
            and unanimous_margin_ok
            and (
                (sf_sim >= 0.47 and arc_sim >= 0.58 and fn_sim >= 0.64)
                or (sf_sim >= 0.50 and arc_sim >= 0.42 and fn_sim >= 0.62)
            )
        )
        tier2b_strong_sf_arc = (
            sf_arc_agree
            and (sf_sim >= 0.52) and ((len(sf_ranked) == 1) or (sf_margin >= 0.16))
            and (arc_sim >= 0.40) and ((len(arc_ranked) == 1) or (arc_margin >= 0.10))
            and ((not use_fn) or (fn_rank_of_winner <= 2 and fn_sim_of_winner >= 0.60))
        )
        # Tier-3 (Low-Res / Distant CCTV Rescue): raised above 0.4724 / 0.3101 / 0.7353 look-alike FP
        tier3_lowres_rescue = (
            use_fn
            and (arc_sim >= 0.36)
            and (sf_best_id == fn_best_id)
            and (sf_sim >= 0.54) and ((len(sf_ranked) == 1) or (sf_margin >= 0.18))
            and (fn_sim >= 0.68) and ((len(fn_ranked) == 1) or (fn_margin >= 0.12))
        )
        passed = tier1_triple or tier2_unanimous or tier2b_strong_sf_arc or tier3_lowres_rescue
        tier3_lowres_used = (not tier1_triple and not tier2_unanimous and not tier2b_strong_sf_arc and tier3_lowres_rescue)
    else:
        # Fallback if SFace ONNX unavailable: strict FaceNet >= 0.62 + ArcFace >= 0.46 agreement
        models_agree = (not use_fn) or (arc_best_id == fn_best_id)
        passed = (
            models_agree
            and (arc_sim >= 0.46) and ((len(arc_ranked) == 1) or (arc_margin >= 0.09))
            and ((not use_fn) or (fn_sim >= 0.62 and (len(fn_ranked) == 1 or fn_margin >= 0.06)))
        )

    if passed:
        identity = get_identity_by_id(winner_id) or get_identity_by_vector_id(winner_id)
        if identity:
            matched_name = identity["full_name"]
            category = identity["category"]
            if tier3_lowres_used:
                fn_used = fn_sim_of_winner if fn_sim_of_winner > 0 else fn_sim
                combined = 0.55 * sf_sim + 0.45 * fn_used
                similarity = round(combined, 4)
                distance = round(max(0.0, 1.0 - combined), 4)
                margin = round(sf_margin if sf_best_id != fn_best_id else min(sf_margin, fn_margin), 4)
                ratio = min(1.0, max(0.0, (combined - 0.38) / 0.40))
                confidence = round(75.0 + (ratio * 22.0), 1)
            elif use_sface and use_fn:
                combined = 0.40 * sf_sim + 0.35 * arc_sim + 0.25 * fn_sim_of_winner
                similarity = round(combined, 4)
                distance = round(max(0.0, 1.0 - combined), 4)
                if all_three_unanimous:
                    margin = round(max(min(sf_margin, arc_margin), (sf_margin + arc_margin + fn_margin) / 3.0), 4)
                else:
                    margin = round(min(sf_margin, arc_margin), 4)
                ratio = min(1.0, max(0.0, (combined - 0.28) / 0.46))
                confidence = round(75.0 + (ratio * 24.0), 1)
            elif use_sface:
                combined = 0.55 * sf_sim + 0.45 * arc_sim
                similarity = round(combined, 4)
                distance = round(max(0.0, 1.0 - combined), 4)
                margin = round(min(sf_margin, arc_margin), 4)
                ratio = min(1.0, max(0.0, (combined - 0.30) / 0.44))
                confidence = round(75.0 + (ratio * 24.0), 1)
            else:
                combined = 0.55 * fn_sim + 0.45 * arc_sim if use_fn else arc_sim
                similarity = round(combined, 4)
                distance = round(max(0.0, 1.0 - combined), 4)
                margin = round(min(fn_margin, arc_margin) if use_fn else arc_margin, 4)
                ratio = min(1.0, max(0.0, (combined - 0.44) / 0.40))
                confidence = round(74.0 + (ratio * 25.0), 1)

    return matched_name, category, confidence, similarity, distance, margin, fn_similarity, arc_similarity, sf_similarity


def _check_registered_db_full(face_info: Dict[str, Any], target_vdb, target_fndb, target_sfdb):
    """
    Full 3-model (SFace + ArcFace + FaceNet) similarity check against the registered staff DB.
    Called before assigning/minting any anonymous VIS-xxx ID so a registered employee looking
    down/angled (where Stage-1 SFace alone was < 0.34) is ALWAYS cross-checked against ALL
    registered embeddings in the database first!
    """
    reg_sf = 0.0
    reg_arc = 0.0
    reg_fn = 0.0
    if face_info is None:
        return reg_sf, reg_arc, reg_fn

    if target_sfdb is not None and target_sfdb.size() > 0 and pipeline.sface_recognizer is not None:
        sf_emb = face_info.get("_sf_emb")
        if sf_emb is None:
            sf_img = face_info.get("sface_img") if face_info.get("sface_img") is not None else face_info.get("face_img")
            if sf_img is not None:
                sf_emb = pipeline.extract_sface_embedding(sf_img)
                face_info["_sf_emb"] = sf_emb
        if sf_emb is not None:
            sf_r = _rank_identities(target_sfdb, sf_emb)
            if sf_r:
                reg_sf = float(sf_r[0][1]["similarity"])

    if target_vdb is not None and target_vdb.size() > 0:
        arc_emb = face_info.get("_arc_emb")
        if arc_emb is None and face_info.get("face_img") is not None:
            arc_emb = pipeline.extract_arcface_embedding(face_info["face_img"], detect_if_needed=False)
            face_info["_arc_emb"] = arc_emb
        if arc_emb is not None:
            arc_r = _rank_identities(target_vdb, arc_emb)
            if arc_r:
                reg_arc = float(arc_r[0][1]["similarity"])

    if target_fndb is not None and target_fndb.size() > 0:
        fn_emb = face_info.get("_fn_emb")
        if fn_emb is None and face_info.get("facenet_img") is not None:
            fn_emb = pipeline.extract_facenet_embedding(face_info["facenet_img"], detect_if_needed=False)
            face_info["_fn_emb"] = fn_emb
        if fn_emb is not None:
            fn_r = _rank_identities(target_fndb, fn_emb)
            if fn_r:
                reg_fn = float(fn_r[0][1]["similarity"])

    return round(reg_sf, 4), round(reg_arc, 4), round(reg_fn, 4)


@app.post("/api/v1/faces/recognize-crop")
@app.post("/api/deepface/find")
def recognize_crop(req: CropRecognizeRequest):
    """
    Triple-Model Biometric Consensus Recognition (SFace 128-D ONNX + ArcFace 512-D + FaceNet 128-D).
    Eliminates false positives on look-alike glasses/hijab/strangers by requiring independent neural consensus.
    """
    b64_str = req.img or req.img_b64
    if not b64_str:
        raise HTTPException(status_code=400, detail="Image base64 ('img' or 'img_b64') is required.")

    try:
        face_img = decode_image_input(b64_str)
    except Exception as e:
        raise HTTPException(status_code=400, detail=f"Invalid image: {e}")

    face_info = pipeline.detect_face_in_crop(face_img, strict=True)
    face_detected = face_info is not None
    attributes = {}

    loc_id = req.location_id or "default"
    target_vdb = get_vector_db(loc_id)
    target_fndb = get_facenet_vector_db(loc_id)
    target_sfdb = get_sface_vector_db(loc_id)
    if target_vdb.size() == 0 and loc_id != "default":
        target_vdb = vector_db
    if target_fndb.size() == 0 and loc_id != "default":
        target_fndb = facenet_vector_db
    if target_sfdb.size() == 0 and loc_id != "default":
        target_sfdb = sface_vector_db

    matched_name, category, confidence, similarity, distance, margin, fn_similarity, arc_similarity, sf_similarity = (
        "STRANGER", "visitor", 0.0, 0.0, 1.0, 0.0, 0.0, 0.0, 0.0
    )

    if face_detected and target_vdb.size() > 0:
        if req.analyze:
            attributes = pipeline.analyze_attributes(face_info["face_img"])
        (
            matched_name, category, confidence, similarity,
            distance, margin, fn_similarity, arc_similarity, sf_similarity
        ) = _match_dual_consensus(face_info, target_vdb, target_fndb, target_sfdb)

    fast_match = bool(matched_name != "STRANGER" and sf_similarity >= 0.50 and margin >= 0.18)

    return {
        "success": True,
        "face_detected": face_detected,
        "is_frontal": bool(face_info.get("is_frontal", False)) if face_info else False,
        "yaw_sym": float(face_info.get("yaw_sym", 0.0)) if face_info else 0.0,
        "identity": matched_name,
        "category": category,
        "confidence": confidence,
        "fast_match": fast_match,
        "similarity": similarity,
        "sf_similarity": sf_similarity,
        "fn_similarity": fn_similarity,
        "arc_similarity": arc_similarity,
        "distance": distance,
        "margin": margin,
        "model": "Express-SFace+TripleConsensus",
        "metric": "cosine",
        "threshold": 0.36,
        "location_id": loc_id,
        "age": attributes.get("age"),
        "gender": attributes.get("gender"),
        "dominant_emotion": attributes.get("emotion"),
        "emotion": {"dominant": attributes.get("emotion")}
    }


class BatchCropItem(BaseModel):
    id: str
    img: str
    current_visitor_id: Optional[str] = None


class BatchRecognizeRequest(BaseModel):
    items: List[BatchCropItem]
    location_id: Optional[str] = "default"
    auto_visitor: Optional[bool] = False
    auto_visitor_cooldown_sec: Optional[int] = 5
    auto_visitor_daily: Optional[bool] = False
    active_visitor_ids: Optional[List[str]] = None


@app.post("/api/v1/faces/recognize-batch")
def recognize_batch(req: BatchRecognizeRequest):
    """
    Ultra-fast single-HTTP batch recognition for multiple detected people on screen.
    Eliminates 6x PHP-proxy overhead; clear matches & strangers finish in ~17ms/face via SFace ONNX.
    Also runs Retail Anonymous Repeat-Visitor Auto-ID (VIS-001, VIS-002...) when enabled.
    """
    loc_id = req.location_id or "default"
    target_vdb = get_vector_db(loc_id)
    target_fndb = get_facenet_vector_db(loc_id)
    target_sfdb = get_sface_vector_db(loc_id)
    if target_vdb.size() == 0 and loc_id != "default":
        target_vdb = vector_db
    if target_fndb.size() == 0 and loc_id != "default":
        target_fndb = facenet_vector_db
    if target_sfdb.size() == 0 and loc_id != "default":
        target_sfdb = sface_vector_db

    auto_vis_enabled = bool(req.auto_visitor)
    cooldown_sec = max(1, int(req.auto_visitor_cooldown_sec if req.auto_visitor_cooldown_sec is not None else 5))
    daily_mode = bool(req.auto_visitor_daily)

    results = []
    for item in (req.items or [])[:12]:
        try:
            face_img = decode_image_input(item.img)
        except Exception:
            results.append({"id": item.id, "success": False, "face_detected": False, "identity": "STRANGER"})
            continue

        face_info = pipeline.detect_face_in_crop(face_img, strict=True)
        face_detected = face_info is not None
        matched_name, category, confidence, similarity, distance, margin, fn_sim, arc_sim, sf_sim = (
            "STRANGER", "visitor", 0.0, 0.0, 1.0, 0.0, 0.0, 0.0, 0.0
        )
        if face_detected and target_vdb.size() > 0:
            (
                matched_name, category, confidence, similarity,
                distance, margin, fn_sim, arc_sim, sf_sim
            ) = _match_dual_consensus(face_info, target_vdb, target_fndb, target_sfdb)

        auto_visitor_info = None
        if face_detected and matched_name == "STRANGER" and auto_vis_enabled:
            try:
                auto_visitor_info = auto_visitor_registry.match_or_enroll_unknown(
                    face_info=face_info,
                    pipeline_obj=pipeline,
                    reg_sf_sim=float(sf_sim or 0.0),
                    reg_arc_sim=float(arc_sim or 0.0),
                    reg_fn_sim=float(fn_sim or 0.0),
                    cooldown_sec=float(cooldown_sec),
                    daily_mode=daily_mode,
                    current_visitor_code=item.current_visitor_id,
                    crop_img=face_img,
                    check_registered_db_fn=lambda fi: _check_registered_db_full(fi, target_vdb, target_fndb, target_sfdb)
                )
            except Exception as av_err:
                logger.warning(f"Auto-visitor match notice: {av_err}")

        results.append({
            "id": item.id,
            "success": True,
            "face_detected": face_detected,
            "face_box_norm": face_info.get("face_box_norm") if face_info else None,
            "is_frontal": bool(face_info.get("is_frontal", False)) if face_info else False,
            "yaw_sym": float(face_info.get("yaw_sym", 0.0)) if face_info else 0.0,
            "identity": matched_name,
            "category": category,
            "confidence": confidence,
            "fast_match": bool(matched_name != "STRANGER" and sf_sim >= 0.50 and margin >= 0.18),
            "similarity": similarity,
            "sf_similarity": sf_sim,
            "fn_similarity": fn_sim,
            "arc_similarity": arc_sim,
            "margin": margin,
            "auto_visitor": auto_visitor_info
        })

    # Keep last_seen_ts fresh for currently-visible VIS-xxx tracks so seated people don't falsely re-count
    if req.active_visitor_ids:
        auto_visitor_registry.touch_active_visitors(req.active_visitor_ids)

    return {"success": True, "results": results}


class AutoVisitorPromoteRequest(BaseModel):
    visitor_code: str
    promoted_to_name: Optional[str] = ""


class AutoVisitorHeartbeatRequest(BaseModel):
    visitor_ids: List[str] = []


class AutoVisitorMatchPhotoRequest(BaseModel):
    img_b64: Optional[str] = None
    img: Optional[str] = None
    include_borderline: bool = True


class AutoVisitorPromoteBatchRequest(BaseModel):
    visitor_codes: List[str] = []
    promoted_to_name: str = ""
    copy_snapshots_to_face: bool = False
    manual_verified: bool = False


class AutoVisitorManualMergeRequest(BaseModel):
    visitor_codes: List[str] = []
    target_code: Optional[str] = None


@app.get("/api/v1/visitors/auto")
def api_list_auto_visitors():
    """List all active anonymous repeat-visitor profiles (VIS-001, VIS-002...)."""
    visitors = auto_visitor_registry.list_visitors()
    repeat_count = sum(1 for v in visitors if int(v.get("visit_count", 0)) >= 2)
    return {
        "success": True,
        "count": len(visitors),
        "repeat_visitors": repeat_count,
        "visitors": visitors
    }


@app.post("/api/v1/visitors/auto/promote")
def api_promote_auto_visitor(req: AutoVisitorPromoteRequest):
    """Retire a VIS-xxx anonymous profile once promoted to an officially named face."""
    ok = auto_visitor_registry.promote_visitor(req.visitor_code, req.promoted_to_name or "")
    return {"success": True, "retired": ok, "visitor_code": req.visitor_code}


@app.post("/api/v1/visitors/auto/reset")
def api_reset_auto_visitors():
    """Reset all anonymous auto-generated VIS-xxx profiles (registered staff untouched)."""
    cleared = auto_visitor_registry.reset_all()
    return {"success": True, "cleared": cleared}


@app.post("/api/v1/visitors/auto/heartbeat")
def api_heartbeat_auto_visitors(req: AutoVisitorHeartbeatRequest):
    """Refresh last_seen_ts for active on-screen VIS-xxx tracks."""
    if req.visitor_ids:
        auto_visitor_registry.touch_active_visitors(req.visitor_ids)
    return {"success": True, "touched": len(req.visitor_ids or [])}


@app.post("/api/v1/visitors/auto/match-photo")
def api_match_photo_auto_visitors(req: AutoVisitorMatchPhotoRequest):
    """Match a face snapshot against active anonymous VIS-xxx profiles (used in Quick-Tag & registration)."""
    raw_img = req.img_b64 or req.img or ""
    if not raw_img:
        return {"success": False, "face_detected": False, "matches": [], "message": "img_b64 wajib diisi."}
    try:
        frame = decode_image_input(raw_img)
    except Exception as e:
        return {"success": False, "face_detected": False, "matches": [], "message": f"Gambar tidak valid: {e}"}
    if frame is None or getattr(frame, "size", 0) == 0:
        return {"success": False, "face_detected": False, "matches": []}

    face_info = pipeline.detect_face_in_crop(frame, strict=False)
    if face_info is None:
        return {"success": True, "face_detected": False, "matches": []}

    matches = auto_visitor_registry.find_matching_visitors(
        face_info=face_info,
        pipeline_obj=pipeline,
        include_borderline=bool(req.include_borderline)
    )
    return {
        "success": True,
        "face_detected": True,
        "count": len(matches),
        "matches": matches
    }


@app.get("/api/v1/visitors/auto/merged-map")
def api_get_merged_auto_visitors_map():
    """Return transitive MERGED_INTO_VIS-xxx and promoted mappings for lightweight PHP DB sync."""
    mp = auto_visitor_registry.get_merged_and_promoted_map()
    return {
        "success": True,
        "merged_into": mp.get("merged_into", {}),
        "promoted_to": mp.get("promoted_to", {})
    }


@app.post("/api/v1/visitors/auto/merge-duplicates")
def api_merge_duplicate_auto_visitors():
    """Run strict centroid dual-model deduplication across active VIS-xxx profiles (never resurrects purged rows)."""
    pairs = auto_visitor_registry.merge_duplicate_visitors()
    mp = auto_visitor_registry.get_merged_and_promoted_map()
    return {
        "success": True,
        "restored": [],
        "linked": [],
        "merged_now": len(pairs),
        "merged_pairs": [{"from": a, "to": b} for a, b in pairs],
        "merged_into": mp.get("merged_into", {}),
        "promoted_to": mp.get("promoted_to", {})
    }


@app.post("/api/v1/visitors/auto/merge-manual")
def api_merge_manual_auto_visitors(req: AutoVisitorManualMergeRequest):
    """Human-verified manual merge of 2+ anonymous VIS-xxx profiles into one surviving VIS-xxx ID."""
    res = auto_visitor_registry.merge_visitors_manual(req.visitor_codes, req.target_code)
    mp = auto_visitor_registry.get_merged_and_promoted_map()
    return {
        **res,
        "merged_into": mp.get("merged_into", {}),
        "promoted_to": mp.get("promoted_to", {})
    }


@app.post("/api/v1/visitors/auto/promote-batch")
def api_promote_batch_auto_visitors(req: AutoVisitorPromoteBatchRequest):
    """
    Retire one or more VIS-xxx profiles once linked to a registered name, and optionally copy their
    crisp portrait thumbnails into assets/uploads/faces/<name>/ + Triple FAISS for instant multi-angle boost.
    """
    target_name = str(req.promoted_to_name or "").strip()
    codes = sorted({str(c or "").strip().upper() for c in (req.visitor_codes or []) if str(c or "").strip()})
    if not codes:
        return {"success": True, "retired": [], "copied_angles": 0}

    # Include any already-merged aliases pointing to these codes so their portraits can also be considered
    mp = auto_visitor_registry.get_merged_and_promoted_map()
    all_codes = set(codes)
    for dup_c, keep_c in mp.get("merged_into", {}).items():
        if keep_c in all_codes:
            all_codes.add(dup_c)

    snaps = auto_visitor_registry.get_visitor_snapshots(list(all_codes))
    retired: List[str] = []
    for code in sorted(all_codes):
        if auto_visitor_registry.promote_visitor(code, target_name):
            retired.append(code)

    copied_angles = 0
    if req.copy_snapshots_to_face and target_name and snaps:
        clean_dir = _clean_face_dir_name(target_name)
        uploads_root = (PROJECT_ROOT / "assets" / "uploads").resolve()
        if clean_dir:
            with multi_cam_patrol._analyze_lock, _enrich_lock:
                ident = _find_identity_by_name(target_name)
                person_dir = FACES_DIR / clean_dir
                existing_auto = [p for p in person_dir.glob("auto_*.jpg") if p.is_file()] if person_dir.is_dir() else []
                slots = max(0, MAX_AUTO_ENRICH_FILES - len(existing_auto))
                self_vecs = _get_identity_sface_vectors(int(ident["id"])) if ident else []
                ts_tag = datetime.now().strftime("%Y%m%d_%H%M%S")
                for code, rel in snaps.items():
                    if copied_angles >= min(4, slots):
                        break
                    try:
                        abs_p = (PROJECT_ROOT / rel.lstrip("/")).resolve()
                        if not abs_p.is_relative_to(uploads_root) or not abs_p.is_file():
                            continue
                        img = cv2.imread(str(abs_p))
                        if img is None or getattr(img, "size", 0) == 0:
                            continue
                        fi = pipeline.detect_face_in_crop(img, strict=True)
                        if fi is None:
                            continue
                        sf_img = fi.get("sface_img") if fi.get("sface_img") is not None else fi.get("face_img")
                        sf_emb = pipeline.extract_sface_embedding(sf_img) if sf_img is not None else None
                        if sf_emb is None:
                            continue
                        fi["_sf_emb"] = sf_emb
                        sf_arr = np.asarray(sf_emb, dtype=np.float32).reshape(-1)
                        nrm = float(np.linalg.norm(sf_arr))
                        if nrm <= 1e-8:
                            continue
                        if _is_lower_face_occluded(sf_img):
                            continue
                        sf_norm = sf_arr / nrm
                        if self_vecs:
                            max_self_dot = max(float(np.dot(sf_norm, v)) for v in self_vecs)
                            # Always reject near-identical duplicates (>0.90). For automatic/unverified imports
                            # require >=0.56; for explicit human-verified merges (e.g. taking off glasses),
                            # trust the operator's identity confirmation after strict face & non-occlusion checks.
                            if max_self_dot > 0.90:
                                continue
                            if (not req.manual_verified) and max_self_dot < 0.56:
                                continue
                        safe_c = "".join(ch for ch in code if ch.isalnum() or ch in ("-", "_"))
                        out_path = person_dir / f"auto_vis_{safe_c}_{ts_tag}.jpg"
                        if not _save_face_training_crop(img, out_path, fi.get("face_box_norm")):
                            continue
                        if ident is not None:
                            _append_face_embeddings_to_default_dbs(int(ident["id"]), fi, add_flip_if_side=True)
                        self_vecs.append(sf_norm)
                        copied_angles += 1
                    except Exception:
                        continue
                if copied_angles > 0 and ident is not None:
                    vector_db.save()
                    facenet_vector_db.save()
                    sface_vector_db.save()
                    _save_web_faces_manifest()
                    logger.info(f"🎓 Imported {copied_angles} verified VIS portrait angle(s) into '{target_name}'")

    return {
        "success": True,
        "retired": retired,
        "copied_angles": copied_angles,
        "promoted_to_name": target_name
    }


def _analyze_full_frame(
    frame: np.ndarray,
    location_id: str = "default",
    auto_visitor: bool = False,
    auto_visitor_cooldown_sec: int = 5,
    auto_visitor_daily: bool = False,
    continuous_visitor_ids: Optional[set] = None,
    save_crops: bool = False,
    fast_roi_mode: bool = False,
    cached_faces: Optional[List[Dict[str, Any]]] = None
) -> Dict[str, Any]:
    """
    Unified Full-Frame YOLOv8n + YuNet + Triple-Model Consensus + Auto-ID Visitor analyzer.
    Shared by both /api/v1/faces/recognize-frame and the 24/7 Multi-Cam Server Patrol worker.
    When fast_roi_mode=True, runs YuNet ONLY on sharp FHD head ROIs cropped from YOLOv8n
    persons (45x fewer pixels than scanning blank walls/ceilings, ~120-200ms vs 1,300ms!).
    """
    fh_img, fw_img = frame.shape[:2]
    loc_id = location_id or "default"
    target_vdb = get_vector_db(loc_id)
    target_fndb = get_facenet_vector_db(loc_id)
    target_sfdb = get_sface_vector_db(loc_id)
    if target_vdb.size() == 0 and loc_id != "default":
        target_vdb = vector_db
    if target_fndb.size() == 0 and loc_id != "default":
        target_fndb = facenet_vector_db
    if target_sfdb.size() == 0 and loc_id != "default":
        target_sfdb = sface_vector_db

    results_out = []
    # Hybrid YOLOv8n full-frame person + inanimate-prop localization (rejects water gallons/bottles/vases/plants/monitors!)
    # conf=0.36 suppresses static black desktop monitor hallucinations (~0.289 on CH 2) while keeping seated & walking staff (>= 0.39).
    yolo_persons, yolo_props = (
        pipeline.detect_persons_normalized(frame, conf=0.36, return_props=True)
        if (fw_img >= 32 and fh_img >= 32)
        else ([], [])
    )

    if pipeline.yunet_detector is None or (target_vdb.size() == 0 and not auto_visitor) or fw_img < 32 or fh_img < 32:
        return {"success": True, "faces": results_out, "persons": yolo_persons, "props": yolo_props, "frame_w": fw_img, "frame_h": fh_img}

    cont_set = continuous_visitor_ids or set()
    now_eval_ts = time.time()
    cache_list = [cf for cf in (cached_faces or []) if cf and (now_eval_ts - float(cf.get("verified_ts", 0.0))) <= 25.0]

    def _box_close(b1, b2) -> bool:
        if not b1 or not b2:
            return False
        x1, y1, w1, h1 = float(b1["x"]), float(b1["y"]), max(1e-4, float(b1["w"])), max(1e-4, float(b1["h"]))
        x2, y2, w2, h2 = float(b2["x"]), float(b2["y"]), max(1e-4, float(b2["w"])), max(1e-4, float(b2["h"]))
        iw = max(0.0, min(x1 + w1, x2 + w2) - max(x1, x2))
        ih = max(0.0, min(y1 + h1, y2 + h2) - max(y1, y2))
        inter = iw * ih
        iou = inter / max(1e-6, w1 * h1 + w2 * h2 - inter)
        if iou >= 0.35:
            return True
        cx1, cy1 = x1 + w1 * 0.5, y1 + h1 * 0.5
        cx2, cy2 = x2 + w2 * 0.5, y2 + h2 * 0.5
        return ((cx1 - cx2) ** 2 + (cy1 - cy2) ** 2) ** 0.5 <= max(w1, h1, w2, h2) * 0.55

    def _evaluate_detected_face(face_info, box_norm_dict, roi_crop, yunet_conf_val):
        # Fast stationary-face reuse (AI Wall / Patrol): if a person stays at the same spot within 25s
        # and 3ms SFace confirms the exact same face (>= 0.46), skip ~1.2s TensorFlow ArcFace+FaceNet!
        sf_norm_vec = None
        if pipeline.sface_recognizer is not None:
            sf_img = face_info.get("sface_img")
            if sf_img is None:
                sf_img = face_info.get("face_img")
            if sf_img is not None and getattr(sf_img, "size", 0) > 0:
                raw_sf = face_info.get("_sf_emb")
                if raw_sf is None:
                    raw_sf = pipeline.extract_sface_embedding(sf_img)
                    face_info["_sf_emb"] = raw_sf
                if raw_sf is not None:
                    arr_sf = np.asarray(raw_sf, dtype=np.float32).reshape(-1)
                    nrm = float(np.linalg.norm(arr_sf))
                    if nrm > 1e-8:
                        sf_norm_vec = arr_sf / nrm

        if fast_roi_mode and cache_list and sf_norm_vec is not None:
            best_cf = None
            best_cf_sim = 0.0
            for cf in cache_list:
                if not _box_close(box_norm_dict, cf.get("box_norm")):
                    continue
                c_vec = cf.get("sf_vec")
                if c_vec is None or getattr(c_vec, "shape", None) != sf_norm_vec.shape:
                    continue
                s = float(np.dot(sf_norm_vec, c_vec))
                if s > best_cf_sim:
                    best_cf_sim = s
                    best_cf = cf
            cache_face_ok = (
                float(yunet_conf_val) >= 0.68
                and not ("frontal_sym" in face_info and float(face_info.get("frontal_sym", 1.0)) < 0.22)
            )
            if best_cf is not None and best_cf_sim >= 0.54 and cache_face_ok:
                c_entry = dict(best_cf["entry"])
                c_entry["box_norm"] = box_norm_dict
                c_entry["yunet_conf"] = round(float(yunet_conf_val), 3)
                c_entry["_sf_vec"] = sf_norm_vec
                c_entry["_cached_hit"] = True
                c_entry["_verified_ts"] = float(best_cf.get("verified_ts", now_eval_ts))
                if save_crops and roi_crop is not None and getattr(roi_crop, "size", 0) > 0:
                    c_entry["_crop_img"] = roi_crop.copy()
                av_c = c_entry.get("auto_visitor")
                if isinstance(av_c, dict) and av_c.get("visitor_code"):
                    av_copy = dict(av_c)
                    av_copy["is_new_visitor"] = False
                    av_copy["is_new_visit"] = False
                    c_entry["auto_visitor"] = av_copy
                    auto_visitor_registry.touch_active_visitors([str(av_copy["visitor_code"])])
                results_out.append(c_entry)
                return

        matched_name, category, confidence, similarity, distance, margin, fn_sim, arc_sim, sf_sim = (
            "STRANGER", "visitor", 0.0, 0.0, 1.0, 0.0, 0.0, 0.0, 0.0
        )
        if target_vdb.size() > 0:
            (
                matched_name, category, confidence, similarity,
                distance, margin, fn_sim, arc_sim, sf_sim
            ) = _match_dual_consensus(face_info, target_vdb, target_fndb, target_sfdb)

        # Disabled by default to prevent gradual FAISS drift/poisoning on twins or glasses wearers;
        # users can explicitly train clean angles via "Latih AI dari Foto" (or set LOEWIX_AUTO_ENRICH=1).
        if os.environ.get("LOEWIX_AUTO_ENRICH", "0") == "1" and matched_name != "STRANGER" and loc_id == "default" and sf_sim >= 0.58 and margin >= 0.22:
            try:
                _auto_enrich_registered_face(matched_name, face_info, roi_crop)
            except Exception as enrich_err:
                logger.debug(f"Auto-enrich notice: {enrich_err}")

        auto_visitor_info = None
        if matched_name == "STRANGER" and auto_visitor:
            try:
                if cont_set:
                    auto_visitor_registry.touch_active_visitors(list(cont_set))
                auto_visitor_info = auto_visitor_registry.match_or_enroll_unknown(
                    face_info=face_info,
                    pipeline_obj=pipeline,
                    reg_sf_sim=float(sf_sim or 0.0),
                    reg_arc_sim=float(arc_sim or 0.0),
                    reg_fn_sim=float(fn_sim or 0.0),
                    cooldown_sec=float(auto_visitor_cooldown_sec),
                    daily_mode=bool(auto_visitor_daily),
                    current_visitor_code=None,
                    continuous_visitor_codes=cont_set,
                    crop_img=roi_crop,
                    check_registered_db_fn=lambda fi: _check_registered_db_full(fi, target_vdb, target_fndb, target_sfdb)
                )
            except Exception as av_err:
                logger.debug(f"Full-frame auto-visitor notice: {av_err}")

        entry = {
            "identity": matched_name,
            "category": category,
            "confidence": confidence,
            "fast_match": bool(matched_name != "STRANGER" and sf_sim >= 0.50 and margin >= 0.18),
            "similarity": similarity,
            "sf_similarity": sf_sim,
            "fn_similarity": fn_sim,
            "arc_similarity": arc_sim,
            "margin": margin,
            "yunet_conf": round(float(yunet_conf_val), 3),
            "auto_visitor": auto_visitor_info,
            "box_norm": box_norm_dict
        }
        if sf_norm_vec is not None:
            entry["_sf_vec"] = sf_norm_vec
            entry["_verified_ts"] = now_eval_ts
        if save_crops and roi_crop is not None and getattr(roi_crop, "size", 0) > 0:
            entry["_crop_img"] = roi_crop.copy()
        results_out.append(entry)

    # FAST ROI MODE (Multi-Cam Patrol / AI Wall):
    # Crop each YOLOv8n person's sharp FHD head/upper-body region directly (~15ms/person instead of 700ms scanning walls!)
    if fast_roi_mode and len(yolo_persons) > 0:
        sorted_persons = sorted(yolo_persons, key=lambda p: float(p.get("score", 0.0)) * float(p["box_norm"]["w"] * p["box_norm"]["h"]), reverse=True)
        for p in sorted_persons[:6]:
            pb = p["box_norm"]
            px = pb["x"] * fw_img
            py = pb["y"] * fh_img
            pw = pb["w"] * fw_img
            ph = pb["h"] * fh_img
            if pw < 18 or ph < 24:
                continue
            box_aspect = ph / max(1.0, pw)
            head_frac = 0.36 if box_aspect > 1.75 else 0.54
            pad_x = pw * 0.18
            hx1 = max(0, int(round(px - pad_x)))
            hy1 = max(0, int(round(py - ph * 0.06)))
            hx2 = min(fw_img, int(round(px + pw + pad_x)))
            hy2 = min(fh_img, int(round(py + ph * head_frac)))
            head_roi = frame[hy1:hy2, hx1:hx2]
            if head_roi.size == 0 or head_roi.shape[0] < 16 or head_roi.shape[1] < 16:
                continue
            scale = min(
                max(220.0 / max(1, min(head_roi.shape[0], head_roi.shape[1])), 1.0),
                320.0 / max(1, max(head_roi.shape[0], head_roi.shape[1]))
            )
            if scale > 1.05 or scale < 0.95:
                roi_proc = cv2.resize(
                    head_roi,
                    (max(32, int(round(head_roi.shape[1] * scale))), max(32, int(round(head_roi.shape[0] * scale)))),
                    interpolation=cv2.INTER_LANCZOS4 if scale > 1.0 else cv2.INTER_AREA
                )
            else:
                roi_proc = head_roi

            face_info = pipeline.detect_face_in_crop(roi_proc, strict=True)
            if face_info is None:
                continue
            if scale > 1.05 and "raw_box_min" in face_info:
                face_info["raw_box_min"] = round(float(face_info["raw_box_min"]) / max(scale, 1e-5), 1)
            roi_w = float(hx2 - hx1)
            roi_h = float(hy2 - hy1)
            fbn = face_info.get("face_box_norm")
            if isinstance(fbn, dict) and float(fbn.get("w", 0.0)) > 0.0 and float(fbn.get("h", 0.0)) > 0.0:
                # detect_face_in_crop may upscale roi_proc a second time when min(h, w) < 200;
                # use face_box_norm (normalized to that exact upscaled crop) to avoid right/down box drift!
                norm_box = {
                    "x": round(max(0.0, min(1.0, (hx1 + float(fbn["x"]) * roi_w) / fw_img)), 4),
                    "y": round(max(0.0, min(1.0, (hy1 + float(fbn["y"]) * roi_h) / fh_img)), 4),
                    "w": round(max(0.01, min(1.0, (float(fbn["w"]) * roi_w) / fw_img)), 4),
                    "h": round(max(0.01, min(1.0, (float(fbn["h"]) * roi_h) / fh_img)), 4)
                }
            else:
                fbx, fby, fbw, fbh = face_info["box"]
                inv_s = 1.0 / max(scale, 1e-5)
                norm_box = {
                    "x": round(max(0.0, min(1.0, (hx1 + fbx * inv_s) / fw_img)), 4),
                    "y": round(max(0.0, min(1.0, (hy1 + fby * inv_s) / fh_img)), 4),
                    "w": round(max(0.01, min(1.0, (fbw * inv_s) / fw_img)), 4),
                    "h": round(max(0.01, min(1.0, (fbh * inv_s) / fh_img)), 4)
                }
            _evaluate_detected_face(face_info, norm_box, head_roi, face_info.get("confidence", 0.7))

        return {
            "success": True,
            "faces": results_out,
            "persons": yolo_persons,
            "props": yolo_props,
            "frame_w": fw_img,
            "frame_h": fh_img
        }

    # Normalize resolution for full-frame YuNet:
    # - In fast_roi_mode with 0 YOLO persons: lightweight 800px scan (~30ms) to catch edge-cropped faces (e.g. CH6 left edge)
    # - Otherwise (Single-Cam Focus recognize-frame): sharp 1440..1600px full scan
    det_frame = frame
    if fast_roi_mode:
        if fw_img > 860:
            dn_ratio = 800.0 / float(fw_img)
            det_frame = cv2.resize(frame, (800, max(64, int(round(fh_img * dn_ratio)))), interpolation=cv2.INTER_AREA)
    else:
        if fw_img < 1440:
            up_ratio = 1440.0 / float(fw_img)
            det_frame = cv2.resize(frame, (1440, max(64, int(round(fh_img * up_ratio)))), interpolation=cv2.INTER_CUBIC)
        elif fw_img > 1680:
            dn_ratio = 1600.0 / float(fw_img)
            det_frame = cv2.resize(frame, (1600, max(64, int(round(fh_img * dn_ratio)))), interpolation=cv2.INTER_AREA)
    det_h, det_w = det_frame.shape[:2]

    with pipeline._yunet_lock:
        pipeline.yunet_detector.setInputSize((det_w, det_h))
        _, raw_faces = pipeline.yunet_detector.detect(det_frame)

    if raw_faces is None or len(raw_faces) == 0:
        return {"success": True, "faces": results_out, "persons": yolo_persons, "props": yolo_props, "frame_w": fw_img, "frame_h": fh_img}

    # Sort largest / highest-confidence faces first and evaluate up to 10 clear faces
    valid_faces = []
    for f in raw_faces:
        fx, fy, fw, fh = map(int, f[:4])
        conf = float(f[14])
        if conf >= 0.48 and fw >= 16 and fh >= 18:
            valid_faces.append((conf * fw * fh, f))
    valid_faces.sort(key=lambda item: item[0], reverse=True)

    for _, f in valid_faces[:10]:
        fx, fy, fw, fh = map(int, f[:4])
        conf = float(f[14])
        lm = f[4:14].reshape((5, 2))
        eye_l, eye_r, nose, mouth_l, mouth_r = lm
        eye_dist = float(np.linalg.norm(eye_r - eye_l))
        eye_mid_y = float(eye_l[1] + eye_r[1]) * 0.5
        mouth_mid_y = float(mouth_l[1] + mouth_r[1]) * 0.5
        if eye_dist < max(6.5, fw * 0.12):
            continue
        dl = abs(float(nose[0] - eye_l[0]))
        dr = abs(float(eye_r[0] - nose[0]))
        raw_yaw_sym = min(dl, dr) / max(dl, dr, 1e-5)
        if raw_yaw_sym < 0.04:
            continue
        eye_min_x = min(float(eye_l[0]), float(eye_r[0]))
        eye_max_x = max(float(eye_l[0]), float(eye_r[0]))
        signed_dl = float(nose[0]) - eye_min_x
        signed_dr = eye_max_x - float(nose[0])
        nose_inside_eyes = bool(signed_dl > 0.0 and signed_dr > 0.0)
        frontal_sym = (min(signed_dl, signed_dr) / max(signed_dl, signed_dr, 1e-5)) if nose_inside_eyes else 0.0
        eye_width_ratio = eye_dist / max(1.0, float(fw))
        if float(nose[1]) < eye_mid_y + eye_dist * 0.02 or mouth_mid_y < float(nose[1]) + eye_dist * 0.02:
            continue

        # Crop head ROI from ORIGINAL SHARP frame (even if YuNet ran at 800px!)
        rx_scale = float(fw_img) / float(det_w)
        ry_scale = float(fh_img) / float(det_h)
        sfx, sfy, sfw, sfh = int(round(fx * rx_scale)), int(round(fy * ry_scale)), int(round(fw * rx_scale)), int(round(fh * ry_scale))
        pad = int(max(sfw, sfh) * 0.60)
        cx1 = max(0, sfx - pad)
        cy1 = max(0, sfy - pad)
        cx2 = min(fw_img, sfx + sfw + pad)
        cy2 = min(fh_img, sfy + sfh + pad)
        roi = frame[cy1:cy2, cx1:cx2]
        if roi.size == 0:
            continue
        scale = max(240.0 / max(1, min(roi.shape[0], roi.shape[1])), 1.0)
        scale = min(scale, 420.0 / max(1, max(roi.shape[0], roi.shape[1])))
        if scale > 1.05:
            roi_up = cv2.resize(
                roi,
                (max(32, int(round(roi.shape[1] * scale))), max(32, int(round(roi.shape[0] * scale)))),
                interpolation=cv2.INTER_CUBIC
            )
        else:
            roi_up = roi

        face_info = pipeline.detect_face_in_crop(roi_up, strict=True)
        if face_info is None:
            # Fallback to direct landmark alignment from full-frame YuNet when already high-confidence
            aligned_arc = pipeline._align_face_5pt(det_frame, lm)
            aligned_fn = pipeline._align_face_eye_bbox(det_frame, (fx, fy, fw, fh), lm)
            aligned_sf = None
            if pipeline.sface_recognizer is not None:
                try:
                    aligned_sf = pipeline.sface_recognizer.alignCrop(det_frame, f)
                except Exception:
                    aligned_sf = aligned_arc
            if aligned_arc is None or aligned_fn is None:
                continue
            face_info = {
                "box": (fx, fy, fw, fh),
                "confidence": conf,
                "yaw_sym": round(frontal_sym, 3),
                "frontal_sym": round(frontal_sym, 3),
                "nose_inside_eyes": nose_inside_eyes,
                "eye_width_ratio": round(eye_width_ratio, 3),
                "is_frontal": bool(nose_inside_eyes and frontal_sym >= 0.35 and eye_width_ratio >= 0.28 and conf >= 0.72),
                "landmarks": lm.tolist(),
                "face_img": aligned_arc,
                "facenet_img": aligned_fn,
                "sface_img": aligned_sf if (aligned_sf is not None and aligned_sf.size > 0) else aligned_arc
            }

        norm_box = {
            "x": round(fx / det_w, 4),
            "y": round(fy / det_h, 4),
            "w": round(fw / det_w, 4),
            "h": round(fh / det_h, 4)
        }
        _evaluate_detected_face(face_info, norm_box, roi, conf)

    return {
        "success": True,
        "faces": results_out,
        "persons": yolo_persons,
        "props": yolo_props,
        "frame_w": fw_img,
        "frame_h": fh_img
    }


@app.post("/api/v1/faces/recognize-frame")
def recognize_full_frame(req: CropRecognizeRequest):
    """
    Direct Full-Frame YuNet Multi-Face Detection + Dual-Model Consensus Recognition.
    Catches close-up, seated, or edge-cropped people (e.g. head+shoulders at bottom of CCTV)
    that body detectors like COCO-SSD miss or merge with background people.
    Returns normalized [0..1] face bounding boxes and identities.
    """
    b64_str = req.img or req.img_b64
    if not b64_str:
        raise HTTPException(status_code=400, detail="Image base64 ('img' or 'img_b64') is required.")

    try:
        frame = decode_image_input(b64_str)
    except Exception as e:
        raise HTTPException(status_code=400, detail=f"Invalid image: {e}")

    return _analyze_full_frame(frame=frame, location_id=req.location_id or "default", auto_visitor=False)


class PatrolToggleRequest(BaseModel):
    enabled: bool = True


class PatrolIngestFrameRequest(BaseModel):
    camera_id: str
    img: str


@app.post("/api/v1/patrol/ingest-frame")
def api_patrol_ingest_frame(req: PatrolIngestFrameRequest):
    """
    Ultra-fast (~120ms) AI analysis for an already-playing Multi-Cam AI Wall tile in the browser.
    Updates live patrol state immediately without waiting for server RTSP handshakes.
    """
    if not req.img:
        raise HTTPException(status_code=400, detail="img base64 is required")
    try:
        frame = decode_image_input(req.img)
    except Exception as e:
        raise HTTPException(status_code=400, detail=f"Invalid image: {e}")
    state = multi_cam_patrol.ingest_browser_frame(req.camera_id, frame)
    return {"success": True, "camera": state}


@app.get("/api/v1/patrol/status")
def api_patrol_status(
    wall: int = 0,
    skip_camera_id: Optional[str] = None,
    focus_camera_id: Optional[str] = None,
    since_event_id: int = 0
):
    """
    Live Multi-Cam AI Wall & 24/7 Server Patrol status snapshot.
    Pass wall=1 when the Multi-Cam Wall grid is open to boost scan cadence to turbo.
    Pass skip_camera_id=<id> when Single-Cam Focus mode is already scanning that channel.
    """
    if wall:
        multi_cam_patrol.mark_wall_active(12.0, clear_skips=not bool(skip_camera_id))
    if skip_camera_id:
        multi_cam_patrol.mark_skip_camera(skip_camera_id, 12.0)
    if focus_camera_id:
        multi_cam_patrol.mark_focus_camera(focus_camera_id, 12.0)
    return multi_cam_patrol.get_status(since_event_id=since_event_id)


@app.post("/api/v1/patrol/toggle")
def api_patrol_toggle(req: PatrolToggleRequest):
    """Enable or pause 24/7 Multi-Cam Server AI Patrol."""
    multi_cam_patrol.set_enabled(req.enabled)
    return {"success": True, "enabled": multi_cam_patrol.is_enabled()}


@app.get("/api/v1/logs/detections")
async def get_detection_logs(
    camera_id: Optional[str] = None,
    location_id: Optional[str] = None,
    limit: int = 50
):
    """Fetch recent detection logs for audit feed."""
    logs = get_recent_logs(camera_id=camera_id, location_id=location_id, limit=limit)
    return {"success": True, "count": len(logs), "logs": logs}



FAISS_MANIFEST_PATH = PROJECT_ROOT / "data" / "faiss_sync_manifest.json"
MANIFEST_SCHEMA_VERSION = 2
MAX_AUTO_ENRICH_FILES = 8
MAX_SYNC_CANDIDATES_PER_PERSON = 10
_enrich_lock = threading.Lock()
_auto_enrich_last_ts: Dict[str, float] = {}


class EnrichFromSnapshotsRequest(BaseModel):
    name: str
    snapshots: List[str] = []
    max_add: int = 6


def _clean_face_dir_name(name: str) -> str:
    return "".join(c for c in (name or "") if c.isalnum() or c in (" ", "-", "_")).strip()


def _compute_face_sharpness(img: Optional[np.ndarray]) -> float:
    if img is None or getattr(img, "size", 0) == 0:
        return 0.0
    gray = cv2.cvtColor(img, cv2.COLOR_BGR2GRAY) if img.ndim == 3 else img
    return float(cv2.Laplacian(gray, cv2.CV_64F).var())


def _save_face_training_crop(
    img: np.ndarray,
    out_path: Path,
    face_box_norm: Optional[Dict[str, Any]] = None,
    max_side: int = 360
) -> bool:
    if img is None or getattr(img, "size", 0) == 0:
        return False
    h, w = img.shape[:2]
    crop = img
    if isinstance(face_box_norm, dict) and w > 40 and h > 40:
        fw = float(face_box_norm.get("w", 0.0)) * w
        fh = float(face_box_norm.get("h", 0.0)) * h
        fx = float(face_box_norm.get("x", 0.0)) * w
        fy = float(face_box_norm.get("y", 0.0)) * h
        if fw >= 18.0 and fh >= 18.0:
            x1 = max(0, int(round(fx - fw * 0.65)))
            y1 = max(0, int(round(fy - fh * 0.70)))
            x2 = min(w, int(round(fx + fw + fw * 0.65)))
            y2 = min(h, int(round(fy + fh + fh * 0.55)))
            if (x2 - x1) >= 40 and (y2 - y1) >= 40:
                crop = img[y1:y2, x1:x2]
    ch, cw = crop.shape[:2]
    if max(ch, cw) > max_side:
        sc = float(max_side) / float(max(ch, cw))
        crop = cv2.resize(crop, (max(32, int(round(cw * sc))), max(32, int(round(ch * sc)))), interpolation=cv2.INTER_AREA)
    out_path.parent.mkdir(parents=True, exist_ok=True)
    return bool(cv2.imwrite(str(out_path), crop, [int(cv2.IMWRITE_JPEG_QUALITY), 90]))


def _find_identity_by_name(name: str) -> Optional[Dict[str, Any]]:
    target = (name or "").strip().lower()
    if not target:
        return None
    for ident in get_all_identities():
        if str(ident.get("full_name", "")).strip().lower() == target:
            return ident
    return None


def _get_identity_sface_vectors(identity_id: int) -> List[np.ndarray]:
    vecs: List[np.ndarray] = []
    if len(sface_vector_db.vectors_mem) != len(sface_vector_db.id_map):
        return vecs
    for iid, vec in zip(sface_vector_db.id_map, sface_vector_db.vectors_mem):
        if int(iid) == int(identity_id):
            arr = np.asarray(vec, dtype=np.float32).reshape(-1)
            nrm = float(np.linalg.norm(arr))
            if nrm > 1e-8:
                vecs.append(arr / nrm)
    return vecs


def _evaluate_sface_against_identity(sf_emb: Any, identity_id: int):
    """Returns (is_top1, self_sim, second_sim, has_others)."""
    ranked = _rank_identities(sface_vector_db, sf_emb)
    if not ranked:
        return False, 0.0, 0.0, False
    is_top1 = int(ranked[0][0]) == int(identity_id)
    self_sim = 0.0
    second_sim = 0.0
    has_others = False
    for iid, stats in ranked:
        if int(iid) == int(identity_id):
            self_sim = float(stats["similarity"])
        elif not has_others:
            second_sim = float(stats["similarity"])
            has_others = True
    return is_top1, self_sim, second_sim, has_others


def _append_face_embeddings_to_default_dbs(identity_id: int, face_info: Dict[str, Any], add_flip_if_side: bool = True) -> bool:
    arc_img = face_info.get("face_img")
    fn_img = face_info.get("facenet_img", arc_img)
    sf_img = face_info.get("sface_img", arc_img)
    if arc_img is None or getattr(arc_img, "size", 0) == 0:
        return False

    arc_emb = face_info.get("_arc_emb")
    if arc_emb is None:
        arc_emb = pipeline.extract_arcface_embedding(arc_img, detect_if_needed=False)
    fn_emb = face_info.get("_fn_emb")
    if fn_emb is None and fn_img is not None:
        fn_emb = pipeline.extract_facenet_embedding(fn_img, detect_if_needed=False)
    sf_emb = face_info.get("_sf_emb")
    if sf_emb is None and sf_img is not None:
        sf_emb = pipeline.extract_sface_embedding(sf_img)

    if arc_emb is None or sf_emb is None:
        return False

    vector_db.add_face(identity_id, arc_emb)
    sface_vector_db.add_face(identity_id, sf_emb)
    if fn_emb is not None:
        facenet_vector_db.add_face(identity_id, fn_emb)

    if add_flip_if_side and float(face_info.get("frontal_sym", 1.0)) < 0.65:
        try:
            arc_flip = pipeline.extract_arcface_embedding(cv2.flip(arc_img, 1), detect_if_needed=False)
            fn_flip = pipeline.extract_facenet_embedding(cv2.flip(fn_img, 1), detect_if_needed=False) if fn_img is not None else None
            sf_flip = pipeline.extract_sface_embedding(cv2.flip(sf_img, 1)) if sf_img is not None else None
            if arc_flip is not None:
                vector_db.add_face(identity_id, arc_flip)
            if fn_flip is not None:
                facenet_vector_db.add_face(identity_id, fn_flip)
            if sf_flip is not None:
                sface_vector_db.add_face(identity_id, sf_flip)
        except Exception:
            pass
    return True


def _list_person_extra_files(person_dir: Path, primary_resolved: Optional[Path] = None) -> List[Path]:
    """List person gallery files prioritizing manual uploads over auto-enriched CCTV snapshots."""
    if not person_dir.is_dir():
        return []
    manual_files: List[Path] = []
    auto_files: List[Path] = []
    for p in person_dir.iterdir():
        if not p.is_file() or p.suffix.lower() not in (".jpg", ".jpeg", ".png", ".webp"):
            continue
        if p.name.startswith("face_synced_"):
            continue
        if primary_resolved is not None:
            try:
                if p.resolve() == primary_resolved:
                    continue
            except Exception:
                pass
        if p.name.startswith("auto_"):
            auto_files.append(p)
        else:
            manual_files.append(p)
    manual_files.sort(key=lambda p: p.stat().st_mtime, reverse=True)
    auto_files.sort(key=lambda p: p.stat().st_mtime, reverse=True)
    return manual_files + auto_files


def _compute_web_faces_fingerprint(ai_faces: List[Dict[str, Any]]) -> str:
    entries = []
    for face in sorted(ai_faces or [], key=lambda x: str(x.get("name", "")).strip().lower()):
        name = str(face.get("name", "")).strip()
        if not name:
            continue
        category = str(face.get("category", "employee"))
        photo = str(face.get("photo", ""))
        primary_meta = None
        primary_resolved = None
        if photo.startswith("data:image"):
            primary_meta = ["data", len(photo), hashlib.sha256(photo.encode("utf-8", errors="ignore")).hexdigest()[:16]]
        elif photo and photo != "assets/image/avatar-default.png":
            pf = PROJECT_ROOT / photo.lstrip("/")
            if pf.is_file():
                st = pf.stat()
                primary_meta = [photo, int(st.st_size), int(st.st_mtime_ns)]
                primary_resolved = pf.resolve()
        clean_dir = _clean_face_dir_name(name)
        extras_meta = []
        if clean_dir:
            cap = MAX_SYNC_CANDIDATES_PER_PERSON - (1 if primary_meta is not None else 0)
            for ef in _list_person_extra_files(FACES_DIR / clean_dir, primary_resolved)[:max(0, cap)]:
                st = ef.stat()
                extras_meta.append([ef.name, int(st.st_size), int(st.st_mtime_ns)])
        entries.append([name, category, primary_meta, extras_meta])
    raw = json.dumps({"v": MANIFEST_SCHEMA_VERSION, "entries": entries}, separators=(",", ":")).encode("utf-8")
    return hashlib.sha256(raw).hexdigest()


def _save_web_faces_manifest(ai_faces: Optional[List[Dict[str, Any]]] = None):
    try:
        if ai_faces is None:
            web_db_path = PROJECT_ROOT / "data" / "loewix_db.json"
            if not web_db_path.exists():
                return
            with open(web_db_path, "r", encoding="utf-8") as f:
                ai_faces = json.load(f).get("ai_faces", [])
        payload = {
            "schema_version": MANIFEST_SCHEMA_VERSION,
            "fingerprint": _compute_web_faces_fingerprint(ai_faces),
            "counts": [vector_db.size(), facenet_vector_db.size(), sface_vector_db.size()],
            "saved_at": datetime.now().isoformat()
        }
        FAISS_MANIFEST_PATH.parent.mkdir(parents=True, exist_ok=True)
        tmp_path = FAISS_MANIFEST_PATH.with_suffix(".json.tmp")
        with open(tmp_path, "w", encoding="utf-8") as f:
            json.dump(payload, f)
        tmp_path.replace(FAISS_MANIFEST_PATH)
    except Exception as e:
        logger.debug(f"Could not save FAISS manifest: {e}")


def _can_skip_faiss_rebuild(ai_faces: List[Dict[str, Any]]) -> bool:
    if not FAISS_MANIFEST_PATH.is_file():
        return False
    if vector_db.size() == 0 or facenet_vector_db.size() == 0 or sface_vector_db.size() == 0:
        return False
    if len(sface_vector_db.vectors_mem) != sface_vector_db.size():
        return False
    for db_obj in (vector_db, facenet_vector_db, sface_vector_db):
        if db_obj.use_faiss and db_obj.index is not None and db_obj.index.ntotal != db_obj.size():
            return False
    try:
        with open(FAISS_MANIFEST_PATH, "r", encoding="utf-8") as f:
            manifest = json.load(f)
    except Exception:
        return False
    if int(manifest.get("schema_version", 0)) != MANIFEST_SCHEMA_VERSION:
        return False
    if manifest.get("counts") != [vector_db.size(), facenet_vector_db.size(), sface_vector_db.size()]:
        return False
    if manifest.get("fingerprint") != _compute_web_faces_fingerprint(ai_faces):
        return False
    for iid in set(vector_db.id_map):
        if get_identity_by_id(int(iid)) is None and get_identity_by_vector_id(int(iid)) is None:
            return False
    return True


def _auto_enrich_registered_face(matched_name: str, face_info: Dict[str, Any], roi_crop: Optional[np.ndarray]) -> bool:
    """
    Ultra-safe automatic online self-learning: saves a sharp, distinct CCTV angle for an already-registered
    person ONLY on an unmistakable match (SFace >= 0.56, second_sim < 0.34, margin >= 0.22) so twins and
    look-alikes can never cross-contaminate each other. Permanently capped at MAX_AUTO_ENRICH_FILES.
    """
    if roi_crop is None or getattr(roi_crop, "size", 0) == 0:
        return False
    name_key = (matched_name or "").strip().lower()
    if not name_key:
        return False
    now_ts = time.time()
    if (now_ts - _auto_enrich_last_ts.get(name_key, 0.0)) < 90.0:
        return False

    clean_dir = _clean_face_dir_name(matched_name)
    if not clean_dir:
        return False
    person_dir = FACES_DIR / clean_dir
    existing_auto = [p for p in person_dir.glob("auto_*.jpg") if p.is_file()] if person_dir.is_dir() else []
    if len(existing_auto) >= MAX_AUTO_ENRICH_FILES:
        _auto_enrich_last_ts[name_key] = now_ts + 3600.0
        return False

    conf = float(face_info.get("confidence", 0.0))
    box = face_info.get("box") or (0, 0, 0, 0)
    if (
        conf < 0.78
        or not bool(face_info.get("nose_inside_eyes", False))
        or float(face_info.get("frontal_sym", 0.0)) < 0.38
        or float(face_info.get("eye_width_ratio", 0.0)) < 0.30
        or min(int(box[2]), int(box[3])) < 24
    ):
        return False

    sf_img = face_info.get("sface_img") if face_info.get("sface_img") is not None else face_info.get("face_img")
    if _compute_face_sharpness(sf_img) < 28.0:
        return False

    sf_emb = face_info.get("_sf_emb")
    if sf_emb is None:
        return False
    sf_arr = np.asarray(sf_emb, dtype=np.float32).reshape(-1)
    nrm = float(np.linalg.norm(sf_arr))
    if nrm <= 1e-8:
        return False
    sf_norm = sf_arr / nrm

    with _enrich_lock:
        if (time.time() - _auto_enrich_last_ts.get(name_key, 0.0)) < 90.0:
            return False
        existing_auto = [p for p in person_dir.glob("auto_*.jpg") if p.is_file()] if person_dir.is_dir() else []
        if len(existing_auto) >= MAX_AUTO_ENRICH_FILES:
            return False
        ident = _find_identity_by_name(matched_name)
        if not ident:
            return False
        iid = int(ident["id"])
        is_top1, self_sim, second_sim, has_others = _evaluate_sface_against_identity(sf_emb, iid)
        if not is_top1 or self_sim < 0.56:
            return False
        if has_others and (second_sim >= 0.34 or (self_sim - second_sim) < 0.22):
            return False
        self_vecs = _get_identity_sface_vectors(iid)
        if self_vecs and max(float(np.dot(sf_norm, v)) for v in self_vecs) > 0.88:
            _auto_enrich_last_ts[name_key] = time.time()
            return False

        out_name = f"auto_live_{datetime.now().strftime('%Y%m%d_%H%M%S')}.jpg"
        out_path = person_dir / out_name
        if not _save_face_training_crop(roi_crop, out_path, face_info.get("face_box_norm")):
            return False
        if not _append_face_embeddings_to_default_dbs(iid, face_info, add_flip_if_side=True):
            try:
                out_path.unlink()
            except Exception:
                pass
            return False

        vector_db.save()
        facenet_vector_db.save()
        sface_vector_db.save()
        _save_web_faces_manifest()
        _auto_enrich_last_ts[name_key] = time.time()
        logger.info(
            f"🧠 Auto-learned new CCTV angle for '{matched_name}' "
            f"(sf={self_sim:.3f}, 2nd={second_sim:.3f}, auto={len(existing_auto) + 1}/{MAX_AUTO_ENRICH_FILES})"
        )
        return True


@app.post("/api/v1/faces/enrich-from-snapshots")
def api_enrich_from_snapshots(req: EnrichFromSnapshotsRequest):
    """
    Select the sharpest, most diverse verified snapshots from a registered person's historical
    investigation timeline, save them into assets/uploads/faces/<name>/, and add their SFace +
    ArcFace + FaceNet embeddings directly to live FAISS indexes for faster & stronger recognition.
    """
    name = (req.name or "").strip()
    if not name:
        return {"success": False, "message": "Nama profil wajib diisi."}
    clean_dir = _clean_face_dir_name(name)
    if not clean_dir:
        return {"success": False, "message": "Nama profil tidak valid."}

    # Lock ordering: multi_cam_patrol._analyze_lock -> _enrich_lock (matches _analyze_full_frame, prevents deadlock & TF/FAISS races)
    with multi_cam_patrol._analyze_lock, _enrich_lock:
        ident = _find_identity_by_name(name)
        if not ident:
            return {
                "success": False,
                "message": f"Profil '{name}' belum terdaftar di AI Engine. Daftarkan 1 foto dulu melalui menu Registrasi."
            }
        iid = int(ident["id"])
        self_vecs = _get_identity_sface_vectors(iid)
        if not self_vecs:
            return {
                "success": False,
                "message": f"Profil '{name}' belum memiliki vektor biometrik awal. Daftarkan 1 foto dulu atau klik Segarkan Data AI."
            }

        person_dir = FACES_DIR / clean_dir
        existing_auto = [p for p in person_dir.glob("auto_*.jpg") if p.is_file()] if person_dir.is_dir() else []
        remaining_slots = max(0, MAX_AUTO_ENRICH_FILES - len(existing_auto))
        max_add = min(max(1, min(8, int(req.max_add or 6))), remaining_slots)

        # Anchor strictly to ORIGINAL manual reference photo(s) (NOT previous auto_*.jpg!)
        # so the gallery can NEVER drift from a person toward a twin or look-alike across runs.
        anchor_sf_vecs: List[np.ndarray] = []
        anchor_arc_vecs: List[np.ndarray] = []
        if person_dir.is_dir():
            for mf in sorted(person_dir.iterdir(), key=lambda p: p.stat().st_mtime, reverse=True):
                if not mf.is_file() or mf.suffix.lower() not in (".jpg", ".jpeg", ".png", ".webp"):
                    continue
                if mf.name.startswith(("auto_", "avatar_healed_", "face_synced_")):
                    continue
                try:
                    m_img = cv2.imread(str(mf))
                    if m_img is None or getattr(m_img, "size", 0) == 0:
                        continue
                    m_fi = pipeline.detect_face_in_crop(m_img, strict=False)
                    m_sf_img = (m_fi.get("sface_img") if m_fi else None)
                    if m_sf_img is None:
                        m_sf_img = m_fi["face_img"] if m_fi else m_img
                    m_sf = pipeline.extract_sface_embedding(m_sf_img)
                    if m_sf is not None:
                        a = np.asarray(m_sf, dtype=np.float32).reshape(-1)
                        n = float(np.linalg.norm(a))
                        if n > 1e-8:
                            anchor_sf_vecs.append(a / n)
                    m_arc_img = m_fi["face_img"] if m_fi else m_img
                    m_arc = pipeline.extract_arcface_embedding(m_arc_img, detect_if_needed=False)
                    if m_arc is not None:
                        a = np.asarray(m_arc, dtype=np.float32).reshape(-1)
                        n = float(np.linalg.norm(a))
                        if n > 1e-8:
                            anchor_arc_vecs.append(a / n)
                    if len(anchor_sf_vecs) >= 3:
                        break
                except Exception:
                    continue
        if not anchor_sf_vecs:
            anchor_sf_vecs = list(self_vecs)

        uploads_root = (PROJECT_ROOT / "assets" / "uploads").resolve()
        seen_paths = set()
        candidates = []
        checked = 0
        rejected_quality = 0
        rejected_mismatch = 0

        for rel in (req.snapshots or []):
            if checked >= 60:
                break
            rel_clean = str(rel or "").strip().lstrip("/")
            if not rel_clean or rel_clean in seen_paths or rel_clean.startswith(("http://", "https://", "data:")):
                continue
            seen_paths.add(rel_clean)
            try:
                abs_path = (PROJECT_ROOT / rel_clean).resolve()
                if not abs_path.is_relative_to(uploads_root) or not abs_path.is_file():
                    continue
            except Exception:
                continue

            img = cv2.imread(str(abs_path))
            if img is None or getattr(img, "size", 0) == 0 or min(img.shape[0], img.shape[1]) < 24:
                continue
            checked += 1

            face_info = pipeline.detect_face_in_crop(img, strict=True)
            if face_info is None:
                rejected_quality += 1
                continue
            conf = float(face_info.get("confidence", 0.0))
            box = face_info.get("box") or (0, 0, 0, 0)
            fsym = float(face_info.get("frontal_sym", 0.0))
            ewr = float(face_info.get("eye_width_ratio", 0.0))
            sf_img = face_info.get("sface_img") if face_info.get("sface_img") is not None else face_info.get("face_img")
            sharp = _compute_face_sharpness(sf_img)
            if conf < 0.78 or not bool(face_info.get("nose_inside_eyes", False)) or fsym < 0.38 or ewr < 0.30 or sharp < 26.0 or min(int(box[2]), int(box[3])) < 24 or _is_lower_face_occluded(sf_img):
                rejected_quality += 1
                continue

            sf_emb = pipeline.extract_sface_embedding(sf_img) if sf_img is not None else None
            if sf_emb is None:
                rejected_quality += 1
                continue
            face_info["_sf_emb"] = sf_emb
            sf_arr = np.asarray(sf_emb, dtype=np.float32).reshape(-1)
            nrm = float(np.linalg.norm(sf_arr))
            if nrm <= 1e-8:
                rejected_quality += 1
                continue
            sf_norm = sf_arr / nrm

            # Verify against manual anchor (blocks drift!) + rank against all other registered staff
            anchor_sf_sim = max((float(np.dot(sf_norm, v)) for v in anchor_sf_vecs), default=0.0)
            is_top1, self_sim, second_sim, has_others = _evaluate_sface_against_identity(sf_emb, iid)
            if not is_top1 or anchor_sf_sim < 0.56 or (has_others and (second_sim >= 0.34 or (self_sim - second_sim) < 0.18)):
                rejected_mismatch += 1
                continue

            # Dual-model ArcFace confirmation against manual anchor (blocks twins & glasses look-alikes)
            if anchor_arc_vecs and face_info.get("face_img") is not None:
                arc_emb = pipeline.extract_arcface_embedding(face_info["face_img"], detect_if_needed=False)
                if arc_emb is None:
                    rejected_quality += 1
                    continue
                face_info["_arc_emb"] = arc_emb
                a_arr = np.asarray(arc_emb, dtype=np.float32).reshape(-1)
                a_nrm = float(np.linalg.norm(a_arr))
                if a_nrm <= 1e-8:
                    rejected_quality += 1
                    continue
                anchor_arc_sim = max(float(np.dot(a_arr / a_nrm, v)) for v in anchor_arc_vecs)
                if anchor_arc_sim < 0.44:
                    rejected_mismatch += 1
                    continue

            q_score = sharp * conf * (0.5 + 0.5 * fsym) * (0.7 + 0.3 * self_sim)
            candidates.append({
                "img": img,
                "face_info": face_info,
                "sf_norm": sf_norm,
                "self_sim": self_sim,
                "sharp": sharp,
                "q_score": q_score,
                "rel": rel_clean
            })

        candidates.sort(key=lambda c: c["q_score"], reverse=True)
        added = 0
        best_photo = ""
        ts_tag = datetime.now().strftime("%Y%m%d_%H%M%S")

        for cand in candidates:
            if added >= max_add:
                break
            max_sim_existing = max((float(np.dot(cand["sf_norm"], v)) for v in self_vecs), default=0.0)
            if max_sim_existing > 0.89:
                continue
            out_name = f"auto_hist_{ts_tag}_{added + 1}.jpg"
            out_path = person_dir / out_name
            if not _save_face_training_crop(cand["img"], out_path, cand["face_info"].get("face_box_norm")):
                continue
            if not _append_face_embeddings_to_default_dbs(iid, cand["face_info"], add_flip_if_side=True):
                try:
                    out_path.unlink()
                except Exception:
                    pass
                continue
            self_vecs.append(cand["sf_norm"])
            added += 1
            if not best_photo:
                best_photo = f"assets/uploads/faces/{clean_dir}/{out_name}"

        if not best_photo:
            if existing_auto:
                newest_auto = max(existing_auto, key=lambda p: p.stat().st_mtime)
                best_photo = f"assets/uploads/faces/{clean_dir}/{newest_auto.name}"
            elif candidates:
                avatar_path = person_dir / f"avatar_healed_{ts_tag}.jpg"
                if _save_face_training_crop(candidates[0]["img"], avatar_path, candidates[0]["face_info"].get("face_box_norm")):
                    best_photo = f"assets/uploads/faces/{clean_dir}/{avatar_path.name}"

        if added > 0:
            vector_db.save()
            facenet_vector_db.save()
            sface_vector_db.save()
            _save_web_faces_manifest()
            logger.info(
                f"🎓 Enriched '{name}' with {added} verified snapshot angle(s) "
                f"(checked={checked}, passed={len(candidates)}, rej_qual={rejected_quality}, rej_id={rejected_mismatch})"
            )

        total_files = len([p for p in person_dir.iterdir() if p.is_file() and p.suffix.lower() in (".jpg", ".jpeg", ".png", ".webp")]) if person_dir.is_dir() else 0
        total_auto = len(existing_auto) + added

        if checked == 0:
            msg = f"Belum ada file snapshot tersimpan untuk {name}."
        elif added > 0:
            msg = f"Berhasil melatih AI dengan {added} sudut wajah baru untuk {name} (dari {checked} snapshot, total {total_files} foto referensi)."
        elif remaining_slots == 0:
            msg = f"{name} sudah memiliki batas maksimal {MAX_AUTO_ENRICH_FILES} foto latihan otomatis (total {total_files} foto referensi)."
        elif candidates:
            msg = f"Semua {len(candidates)} snapshot {name} yang lolos verifikasi sudah sangat mirip dengan referensi yang ada (sudut sudah lengkap)."
        else:
            msg = f"Dari {checked} snapshot {name}, belum ada yang cukup tajam/frontal untuk dijadikan data latih (ditolak kualitas: {rejected_quality}, ditolak kecocokan: {rejected_mismatch})."

        return {
            "success": True,
            "name": name,
            "added": added,
            "checked": checked,
            "passed": len(candidates),
            "rejected_quality": rejected_quality,
            "rejected_mismatch": rejected_mismatch,
            "total_auto": total_auto,
            "total_files": total_files,
            "best_photo": best_photo,
            "message": msg
        }


def sync_registered_faces_from_web_db(force_rebuild: bool = True):
    """
    Synchronize registered faces from data/loewix_db.json into SQLite + Triple FAISS indexes
    (ArcFace 512-D, FaceNet 128-D, SFace 128-D). When force_rebuild=False (startup), skips
    re-embedding if the saved manifest fingerprint matches and all indexes + SQLite IDs are intact.
    """
    web_db_path = PROJECT_ROOT / "data" / "loewix_db.json"
    if not web_db_path.exists():
        return 0

    try:
        with open(web_db_path, "r", encoding="utf-8") as f:
            data = json.load(f)
    except Exception as e:
        logger.warning(f"Could not read {web_db_path}: {e}")
        return 0

    ai_faces = data.get("ai_faces", [])

    if not force_rebuild and ai_faces and _can_skip_faiss_rebuild(ai_faces):
        logger.info(
            f"⚡ FAISS manifest unchanged — skipped rebuild! Loaded "
            f"{vector_db.size()} ArcFace + {facenet_vector_db.size()} FaceNet + {sface_vector_db.size()} SFace vectors in <1s."
        )
        return len(ai_faces)

    if not ai_faces:
        vector_db.clear()
        facenet_vector_db.clear()
        sface_vector_db.clear()
        vector_db.save()
        facenet_vector_db.save()
        sface_vector_db.save()
        _save_web_faces_manifest(ai_faces)
        return 0

    # Atomic offline rebuild: keep live FAISS serving 100% of registered staff during rebuild
    # so registered employees NEVER spawn duplicate VIS-xxx IDs while indexes are updating!
    tmp_vdb = VectorDatabase(dim=EMBEDDING_DIM, index_path=vector_db.index_path, load_existing=False)
    tmp_fndb = VectorDatabase(dim=FACENET_DIM, index_path=facenet_vector_db.index_path, load_existing=False)
    tmp_sfdb = VectorDatabase(dim=SFACE_DIM, index_path=sface_vector_db.index_path, load_existing=False)

    synced_count = 0

    for face in ai_faces:
        name = face.get("name", "").strip()
        category = face.get("category", "employee")
        photo = face.get("photo", "")
        notes = face.get("notes", "")

        if not name:
            continue

        # Collect primary enrollment photo + up to 9 additional clear multi-angle samples in assets/uploads/faces/<name>/
        candidate_imgs = []
        primary_rel = ""
        if photo.startswith("data:image"):
            try:
                img_p = decode_image_input(photo)
                if img_p is not None and img_p.size > 0:
                    candidate_imgs.append((img_p, True))
            except Exception:
                pass
        elif photo and photo != "assets/image/avatar-default.png":
            primary_rel = photo
            photo_file = PROJECT_ROOT / photo.lstrip("/")
            if photo_file.exists():
                try:
                    img_p = cv2.imread(str(photo_file))
                    if img_p is not None and img_p.size > 0:
                        candidate_imgs.append((img_p, True))
                except Exception:
                    pass

        clean_dir_name = _clean_face_dir_name(name)
        person_dir = FACES_DIR / clean_dir_name
        if clean_dir_name and person_dir.is_dir():
            primary_resolved = (PROJECT_ROOT / primary_rel.lstrip("/")).resolve() if (primary_rel and (PROJECT_ROOT / primary_rel.lstrip("/")).exists()) else None
            for ef in _list_person_extra_files(person_dir, primary_resolved):
                if len(candidate_imgs) >= MAX_SYNC_CANDIDATES_PER_PERSON:
                    break
                try:
                    img_e = cv2.imread(str(ef))
                    if img_e is not None and img_e.size > 0:
                        candidate_imgs.append((img_e, False))
                except Exception:
                    pass

        if candidate_imgs:
            identity = register_identity(
                full_name=name,
                category=category,
                notes=notes,
                photo_path=photo if not photo.startswith("data:image") else ""
            )
            added_for_person = 0
            added_arc_vecs = []
            added_sf_vecs = []
            for np_img, is_primary in candidate_imgs:
                try:
                    face_info = pipeline.detect_face_in_crop(np_img, strict=False)
                    if not is_primary and (face_info is None or float(face_info.get("confidence", 0.0)) < 0.55):
                        continue
                    arc_img = face_info["face_img"] if face_info else np_img
                    fn_img = face_info["facenet_img"] if face_info else np_img
                    sf_img = face_info.get("sface_img", arc_img) if face_info else np_img

                    arc_emb = pipeline.extract_arcface_embedding(arc_img, detect_if_needed=False)
                    fn_emb = pipeline.extract_facenet_embedding(fn_img, detect_if_needed=False)
                    sf_emb = pipeline.extract_sface_embedding(sf_img)
                    if arc_emb is not None or sf_emb is not None:
                        arc_novel = False
                        if arc_emb is not None:
                            v_np = np.asarray(arc_emb, dtype=np.float32)
                            v_norm = v_np / (np.linalg.norm(v_np) + 1e-8)
                            if is_primary or not any(float(np.dot(v_norm, prev)) > 0.97 for prev in added_arc_vecs):
                                tmp_vdb.add_face(identity["id"], arc_emb)
                                added_arc_vecs.append(v_norm)
                                arc_novel = True

                        sf_novel = False
                        if sf_emb is not None:
                            s_np = np.asarray(sf_emb, dtype=np.float32)
                            s_norm = s_np / (np.linalg.norm(s_np) + 1e-8)
                            # Deduplicate SFace independently so mild CCTV ArcFace blur-collapse never drops distinct SFace angles
                            if is_primary or not any(float(np.dot(s_norm, prev)) > 0.97 for prev in added_sf_vecs):
                                tmp_sfdb.add_face(identity["id"], sf_emb)
                                added_sf_vecs.append(s_norm)
                                sf_novel = True

                        if not arc_novel and not sf_novel:
                            continue

                        if fn_emb is not None:
                            tmp_fndb.add_face(identity["id"], fn_emb)
                        added_for_person += 1

                        # Always add horizontal mirror-flip + mild CCTV-scale (26px) augmentation on primary sample
                        # (bridges sharp close-up webcam enrollment <-> distant ceiling CCTV without polluting ArcFace!)
                        if is_primary or (face_info and float(face_info.get("yaw_sym", 1.0)) < 0.65):
                            arc_flip = pipeline.extract_arcface_embedding(cv2.flip(arc_img, 1), detect_if_needed=False)
                            fn_flip = pipeline.extract_facenet_embedding(cv2.flip(fn_img, 1), detect_if_needed=False)
                            sf_flip = pipeline.extract_sface_embedding(cv2.flip(sf_img, 1))
                            if arc_flip is not None:
                                vf = np.asarray(arc_flip, dtype=np.float32)
                                vf_norm = vf / (np.linalg.norm(vf) + 1e-8)
                                if not any(float(np.dot(vf_norm, prev)) > 0.985 for prev in added_arc_vecs):
                                    tmp_vdb.add_face(identity["id"], arc_flip)
                                    added_arc_vecs.append(vf_norm)
                            if fn_flip is not None:
                                tmp_fndb.add_face(identity["id"], fn_flip)
                            if sf_flip is not None:
                                tmp_sfdb.add_face(identity["id"], sf_flip)
                        if is_primary:
                            # Mild CCTV-distance scale (26px) ONLY for SFace + FaceNet (ArcFace collapses on blur)
                            sf_lr = cv2.resize(cv2.resize(sf_img, (26, 26), interpolation=cv2.INTER_AREA), (112, 112), interpolation=cv2.INTER_CUBIC)
                            fn_lr = cv2.resize(cv2.resize(fn_img, (26, 26), interpolation=cv2.INTER_AREA), (160, 160), interpolation=cv2.INTER_CUBIC)
                            sf_lr_emb = pipeline.extract_sface_embedding(sf_lr)
                            fn_lr_emb = pipeline.extract_facenet_embedding(fn_lr, detect_if_needed=False)
                            if sf_lr_emb is not None:
                                tmp_sfdb.add_face(identity["id"], sf_lr_emb)
                            if fn_lr_emb is not None:
                                tmp_fndb.add_face(identity["id"], fn_lr_emb)
                except Exception as e:
                    logger.warning(f"Failed auto-syncing sample for '{name}': {e}")
            if added_for_person > 0:
                synced_count += 1
                logger.info(f"✅ Synced '{name}' ({category}) with {added_for_person} angle(s) into Triple FAISS.")

    # Atomic swap into live FAISS indexes (<1ms) + persist to disk
    vector_db.replace_from(tmp_vdb)
    facenet_vector_db.replace_from(tmp_fndb)
    sface_vector_db.replace_from(tmp_sfdb)
    vector_db.save()
    facenet_vector_db.save()
    sface_vector_db.save()
    _save_web_faces_manifest(ai_faces)
    logger.info(f"🎉 Triple FAISS sync complete: {vector_db.size()} ArcFace + {facenet_vector_db.size()} FaceNet + {sface_vector_db.size()} SFace vectors.")
    try:
        auto_visitor_registry.purge_registered_overlaps(
            sface_vector_db, vector_db,
            get_identity_fn=lambda iid: get_identity_by_id(iid) or get_identity_by_vector_id(iid)
        )
    except Exception as purge_err:
        logger.warning(f"Auto-visitor overlap purge notice: {purge_err}")
    return synced_count


@app.post("/api/v1/system/sync-web-faces")
@app.get("/api/v1/system/sync-web-faces")
def api_sync_web_faces():
    """Trigger manual or automatic sync from web database to Dual FAISS vector DBs."""
    count = sync_registered_faces_from_web_db(force_rebuild=True)
    return {
        "success": True,
        "synced": count,
        "total_indexed_faces": vector_db.size(),
        "total_facenet_faces": facenet_vector_db.size()
    }


@app.post("/api/v1/system/rebuild-index")
@app.post("/api/deepface/clear_cache")
def rebuild_faiss_index():
    """Rebuild BOTH ArcFace 512-D and FaceNet 128-D FAISS indexes cleanly from web DB."""
    count = sync_registered_faces_from_web_db(force_rebuild=True)
    logger.info(f"Rebuilt Dual FAISS vector index with {count} faces.")
    return {
        "success": True,
        "indexed_faces": count,
        "total_faces": vector_db.size(),
        "total_facenet_faces": facenet_vector_db.size()
    }


# ---------------------------------------------------------------------------
# WebSocket Endpoint for Real-Time HUD Overlay
# ---------------------------------------------------------------------------
@app.websocket("/ws/live/{camera_id}")
async def websocket_live_feed(websocket: WebSocket, camera_id: str):
    """
    WebSocket connection for real-time CCTV detection overlay.
    Browser connects to ws://<host>:<port>/ws/live/CAM02
    """
    await manager.connect(websocket, camera_id)
    try:
        while True:
            # Keep-alive ping/pong
            msg = await websocket.receive_text()
            if msg == "ping":
                await websocket.send_text("pong")
    except WebSocketDisconnect:
        manager.disconnect(websocket, camera_id)
        logger.info(f"Client disconnected from {camera_id}")


# ---------------------------------------------------------------------------
# Startup & Pre-Warm Models
# ---------------------------------------------------------------------------
@app.on_event("startup")
async def startup_event():
    init_db()
    auto_visitor_registry.init_and_load()
    # Sync Triple FAISS from web DB using manifest cache on startup (~2s when unchanged; force rebuild via Segarkan Data AI)
    try:
        sync_registered_faces_from_web_db(force_rebuild=False)
    except Exception as e:
        logger.warning(f"Startup face sync notice: {e}")
    # Note: Do NOT auto-resurrect AUTO_PURGED_REGISTERED zombies or auto-merge VIS profiles on boot;
    # users can run strict centroid dedup explicitly via "Gabung Duplikat VIS".
    logger.info("=" * 65)
    logger.info("🚀 LOEWIX CCTV AI VISION — FastAPI Server Started")
    logger.info(f"   API Address   : http://{HOST}:{PORT}")
    logger.info(f"   ArcFace 512-D : {vector_db.size()} vectors loaded")
    logger.info(f"   FaceNet 128-D : {facenet_vector_db.size()} vectors loaded")
    logger.info("=" * 65)

    # Start 24/7 Multi-Cam Server AI Patrol across all registered cameras
    multi_cam_patrol.configure(_analyze_full_frame, auto_visitor_registry)
    if os.environ.get("LOEWIX_PATROL_AUTOSTART", "1") != "0":
        multi_cam_patrol.start()


if __name__ == "__main__":
    import uvicorn
    uvicorn.run("app_fastapi_server:app", host=HOST, port=PORT, reload=False, workers=1)
