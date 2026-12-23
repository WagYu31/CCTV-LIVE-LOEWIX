#!/usr/bin/env python3
"""
Loewix CCTV AI Vision — Hierarchical Small-Face Detection & Recognition Pipeline
================================================================================
Specialized for long-distance, high-angle CCTV cameras (such as CAM02 Showroom).
Designed for multi-environment deployment: showroom, offices, cinemas, factories.

Stages:
  1. Full-Body Person Localization (YOLOv8 / Background ROI)
  2. Dynamic High-Res Head Crop & Digital Zoom
  3. Precision Face Detection & 5-Point Landmark Alignment (RetinaFace / YuNet)
  4. ArcFace 512-D Embedding Extraction (DeepFace)
  5. Sub-Millisecond Vector Search (FAISS)
  6. Temporal Smoothing & Anti-Flicker (carry-forward detections)
"""

import os
os.environ["CUDA_VISIBLE_DEVICES"] = "-1"
os.environ["TF_CPP_MIN_LOG_LEVEL"] = "3"
os.environ["KMP_DUPLICATE_LIB_OK"] = "TRUE"
os.environ["OMP_NUM_THREADS"] = "1"
import sys
import cv2
import time
import logging
import threading
import numpy as np
from pathlib import Path
from typing import List, Dict, Any, Optional, Tuple
from collections import defaultdict

cv2.setNumThreads(1)

from ai_engine.vector_db_faiss import vector_db, get_vector_db
from ai_engine.database import get_identity_by_id, get_identity_by_vector_id, log_cctv_detection

logger = logging.getLogger("loewix_pipeline")
PROJECT_ROOT = Path(__file__).resolve().parent.parent

# ArcFace Cosine Similarity Threshold (DeepFace distance <= 0.52 <=> Cosine Similarity >= 0.48)
DEFAULT_MATCH_THRESHOLD = float(os.environ.get("LOEWIX_MATCH_THRESHOLD", 0.42))

# Temporal smoothing: how many seconds to carry forward a detection if momentarily missed
TEMPORAL_PERSIST_SECONDS = 4.0
# Max age (seconds) for carry-forward before we stop holding
TEMPORAL_MAX_AGE = 6.0


def _compute_iou(box_a, box_b):
    """Compute Intersection-over-Union between two boxes (x, y, w, h)."""
    ax, ay, aw, ah = box_a
    bx, by, bw, bh = box_b
    x1 = max(ax, bx)
    y1 = max(ay, by)
    x2 = min(ax + aw, bx + bw)
    y2 = min(ay + ah, by + bh)
    inter = max(0, x2 - x1) * max(0, y2 - y1)
    area_a = aw * ah
    area_b = bw * bh
    union = area_a + area_b - inter
    if union <= 0:
        return 0.0
    return inter / union


class SmallFaceRecognitionPipeline:
    """End-to-End Hierarchical Small Face Recognition Engine with Temporal Smoothing."""

    def __init__(self):
        self.yolo_model = None
        self.yunet_detector = None
        self.sface_recognizer = None
        self.deepface_module = None
        self._arcface_client = None
        self._facenet_client = None
        self._df_preprocessing = None
        self.models_loaded = False
        # Separate per-engine locks so fast 17ms SFace/YuNet and YOLOv8n never block behind TensorFlow!
        self._yunet_lock = threading.Lock()
        self._sface_lock = threading.Lock()
        self._yolo_lock = threading.Lock()
        self._tf_lock = threading.Lock()
        self._infer_lock = self._yunet_lock

        # Temporal smoothing cache: camera_id -> list of recent detections with timestamps
        self._temporal_cache: Dict[str, List[Dict[str, Any]]] = defaultdict(list)

        self._init_models()

    def _init_models(self):
        """Initialize models lazily."""
        # 1. OpenCV YuNet Face Detector (Built-in to OpenCV 4.5.4+, ultra-fast CNN with 5 landmarks)
        try:
            model_path = os.environ.get("YUNET_MODEL_PATH", "")
            if not model_path or not os.path.exists(model_path):
                # Search common locations or project root
                candidates = [
                    Path(__file__).parent / "face_detection_yunet_2023mar.onnx",
                    Path(__file__).parent.parent / "face_detection_yunet_2023mar.onnx",
                    Path("/tmp/face_detection_yunet_2023mar.onnx")
                ]
                for c in candidates:
                    if c.exists():
                        model_path = str(c)
                        break

            if model_path and os.path.exists(model_path):
                self.yunet_detector = cv2.FaceDetectorYN.create(
                    model=model_path,
                    config="",
                    input_size=(320, 320),
                    score_threshold=0.25,       # Lowered from 0.30 for better recall
                    nms_threshold=0.3,
                    top_k=5000
                )
                logger.info(f"✅ YuNet small-face detector loaded from {model_path}")
        except Exception as e:
            logger.warning(f"ℹ️ YuNet init notice: {e}")

        # 1b. OpenCV SFace 128-D ONNX Recognizer (3ms ultra-fast biometric consensus model)
        try:
            sface_path = os.environ.get("SFACE_MODEL_PATH", "")
            if not sface_path or not os.path.exists(sface_path):
                sf_candidates = [
                    Path.home() / ".deepface" / "weights" / "face_recognition_sface_2021dec.onnx",
                    Path(__file__).parent / "face_recognition_sface_2021dec.onnx",
                    Path(__file__).parent.parent / "face_recognition_sface_2021dec.onnx",
                ]
                for c in sf_candidates:
                    if c.exists():
                        sface_path = str(c)
                        break
            if sface_path and os.path.exists(sface_path):
                self.sface_recognizer = cv2.FaceRecognizerSF.create(sface_path, "")
                logger.info(f"✅ SFace 128-D ONNX recognizer loaded from {sface_path}")
        except Exception as e:
            logger.warning(f"ℹ️ SFace init notice: {e}")

        # 2. YOLOv8 Person Detector (Lazy loaded on demand)
        self.yolo_model = None

    def get_deepface(self):
        """Lazy load DeepFace module."""
        if self.deepface_module is None:
            try:
                try:
                    import tensorflow as tf
                    tf.config.set_visible_devices([], 'GPU')
                except Exception:
                    pass
                from deepface import DeepFace
                self.deepface_module = DeepFace
                logger.info("✅ DeepFace module loaded.")
            except ImportError:
                logger.warning("⚠️ DeepFace not yet installed in active environment.")
        return self.deepface_module

    # -----------------------------------------------------------------------
    # Tahap 1: Person Localization (YOLO — always runs in parallel with YuNet)
    # -----------------------------------------------------------------------
    def detect_persons(self, frame: np.ndarray) -> List[Tuple[int, int, int, int]]:
        """
        Detect human bodies in the full-frame image.
        Returns bounding boxes as [(x, y, w, h), ...]
        """
        h, w = frame.shape[:2]
        persons = []

        if self.yolo_model is None:
            try:
                from ultralytics import YOLO
                self.yolo_model = YOLO("yolov8n.pt")
            except Exception:
                pass

        if self.yolo_model is not None:
            try:
                try:
                    import torch
                    with torch.no_grad():
                        results = self.yolo_model(frame, classes=[0], verbose=False, conf=0.25)  # Lowered from 0.35
                except ImportError:
                    results = self.yolo_model(frame, classes=[0], verbose=False, conf=0.25)

                for r in results:
                    boxes = r.boxes.xyxy.cpu().numpy()
                    for box in boxes:
                        x1, y1, x2, y2 = map(int, box)
                        pw = max(1, x2 - x1)
                        ph = max(1, y2 - y1)
                        persons.append((x1, y1, pw, ph))
                return persons
            except Exception as e:
                logger.warning(f"YOLO person detection error: {e}")

        # Fallback: Treat full frame as search region
        return [(0, 0, w, h)]

    def detect_persons_normalized(self, frame: np.ndarray, conf: float = 0.24, return_props: bool = False):
        """
        Detect all human bodies (including seated, occluded, and hijab-wearing staff missed by browser COCO-SSD)
        using pure OpenCV DNN YOLOv8n ONNX (zero PyTorch/TensorFlow conflict, ~40-70ms on CPU)
        and return normalized [0..1] bounding boxes with confidence scores.
        Enforces strict Top-1 class check (rejects water gallons/bottles, chairs, vases, plants, TVs)
        and cross-anchor prop suppression so inanimate office objects never trigger person boxes.
        """
        h, w = frame.shape[:2]
        if h < 32 or w < 32:
            return ([], []) if return_props else []

        if self.yolo_model is None:
            try:
                onnx_candidates = [
                    PROJECT_ROOT / "yolov8n.onnx",
                    Path(__file__).parent / "yolov8n.onnx",
                ]
                onnx_path = next((str(p) for p in onnx_candidates if p.exists()), "")
                if not onnx_path:
                    return ([], []) if return_props else []
                self.yolo_model = cv2.dnn.readNetFromONNX(onnx_path)
                logger.info(f"✅ YOLOv8n ONNX person detector loaded from {onnx_path} (OpenCV DNN)")
            except Exception as e:
                logger.warning(f"ℹ️ YOLOv8n ONNX init notice: {e}")
                return ([], []) if return_props else []

        persons_out = []
        props_out = []
        # COCO compact inanimate prop classes commonly mistaken for people (exclude refrigerator so glass doors never block walking people!)
        PROP_CLASS_NAMES = {
            10: "fire_hydrant",
            24: "backpack",
            28: "suitcase",
            39: "bottle",
            58: "potted_plant",
            62: "tv",
            63: "laptop",
            64: "mouse",
            66: "keyboard",
            75: "vase",
        }

        try:
            # Letterbox resize to 640x640 preserving aspect ratio
            scale = min(640.0 / float(w), 640.0 / float(h))
            nw, nh = int(round(w * scale)), int(round(h * scale))
            resized = cv2.resize(frame, (nw, nh), interpolation=cv2.INTER_LINEAR)
            pad_x = (640 - nw) // 2
            pad_y = (640 - nh) // 2
            canvas = np.full((640, 640, 3), 114, dtype=np.uint8)
            canvas[pad_y:pad_y + nh, pad_x:pad_x + nw] = resized
            blob = cv2.dnn.blobFromImage(canvas, 1.0 / 255.0, (640, 640), swapRB=True, crop=False)

            with self._yolo_lock:
                self.yolo_model.setInput(blob)
                out = self.yolo_model.forward()[0]

            if out.ndim == 2 and out.shape[0] == 84:
                out = out.T  # (8400, 84)
            elif out.ndim == 3:
                out = out[0]
                if out.shape[0] == 84:
                    out = out.T

            # 1. Detect strong inanimate props (e.g. water gallon = bottle 0.535, potted plant, vase, TV)
            cls_scores = out[:, 4:]
            top_cls = np.argmax(cls_scores, axis=1)
            top_sc = np.max(cls_scores, axis=1)
            prop_cls_ids = list(PROP_CLASS_NAMES.keys())
            prop_mask = np.isin(top_cls, prop_cls_ids) & (top_sc >= 0.28)
            if np.any(prop_mask):
                p_rows = out[prop_mask]
                p_scs = top_sc[prop_mask]
                p_cls = top_cls[prop_mask]
                p_boxes = []
                for r in p_rows:
                    cx, cy, bw, bh = float(r[0]), float(r[1]), float(r[2]), float(r[3])
                    p_boxes.append([
                        int((cx - bw * 0.5 - pad_x) / scale),
                        int((cy - bh * 0.5 - pad_y) / scale),
                        int(bw / scale),
                        int(bh / scale),
                    ])
                p_idxs = cv2.dnn.NMSBoxes(p_boxes, p_scs.tolist(), 0.28, 0.45)
                if len(p_idxs) > 0:
                    for pi in np.array(p_idxs).reshape(-1):
                        px, py, pbw, pbh = p_boxes[int(pi)]
                        pnx = max(0.0, px / float(w))
                        pny = max(0.0, py / float(h))
                        pnw = max(0.0, min(1.0 - pnx, pbw / float(w)))
                        pnh = max(0.0, min(1.0 - pny, pbh / float(h)))
                        if pnw >= 0.02 and pnh >= 0.03:
                            props_out.append({
                                "cls": PROP_CLASS_NAMES.get(int(p_cls[int(pi)]), "prop"),
                                "score": round(float(p_scs[int(pi)]), 3),
                                "box_norm": {"x": round(pnx, 4), "y": round(pny, 4), "w": round(pnw, 4), "h": round(pnh, 4)}
                            })

            # 2. Strict Top-1 Class Check for COCO class 0 ("person"):
            # Must beat every other COCO class (bottle, chair, vase, plant, TV, etc.) on the same anchor!
            scores = out[:, 4]
            other_max = np.max(out[:, 5:], axis=1)
            mask = (scores >= conf) & (scores > other_max)
            if not np.any(mask):
                return (persons_out, props_out) if return_props else persons_out

            cand = out[mask]
            c_scores = scores[mask]
            boxes = []
            for row in cand:
                cx, cy, bw, bh = float(row[0]), float(row[1]), float(row[2]), float(row[3])
                x1 = (cx - bw * 0.5 - pad_x) / scale
                y1 = (cy - bh * 0.5 - pad_y) / scale
                bw_o = bw / scale
                bh_o = bh / scale
                boxes.append([int(x1), int(y1), int(bw_o), int(bh_o)])

            idxs = cv2.dnn.NMSBoxes(boxes, c_scores.tolist(), conf, 0.45)
            if len(idxs) == 0:
                return (persons_out, props_out) if return_props else persons_out

            for i in np.array(idxs).reshape(-1):
                bx, by, bw_o, bh_o = boxes[int(i)]
                score = float(c_scores[int(i)])
                nx = max(0.0, bx / float(w))
                ny = max(0.0, by / float(h))
                nw_n = max(0.0, min(1.0 - nx, bw_o / float(w)))
                nh_n = max(0.0, min(1.0 - ny, bh_o / float(h)))
                if nw_n < 0.035 or nh_n < 0.06 or nw_n > 0.75 or nh_n > 0.98:
                    continue

                # Cross-anchor suppression: reject weak person hallucination overlapping a strong bottle/plant/vase/TV/monitor/laptop/keyboard
                if score < 0.64 and props_out:
                    p_area = max(1e-6, nw_n * nh_n)
                    suppressed = False
                    for pr in props_out:
                        pb = pr["box_norm"]
                        is_screen_prop = pr.get("cls") in ("tv", "laptop", "keyboard", "mouse")
                        if not is_screen_prop and score >= 0.55:
                            continue
                        iw = max(0.0, min(nx + nw_n, pb["x"] + pb["w"]) - max(nx, pb["x"]))
                        ih = max(0.0, min(ny + nh_n, pb["y"] + pb["h"]) - max(ny, pb["y"]))
                        inter = iw * ih
                        if inter <= 0.0:
                            continue
                        pr_area = max(1e-6, pb["w"] * pb["h"])
                        iou = inter / max(1e-6, p_area + pr_area - inter)
                        prop_in_person = inter / pr_area
                        person_covered = inter / p_area
                        if is_screen_prop:
                            if iou >= 0.24 or (prop_in_person >= 0.55 and person_covered >= 0.28):
                                suppressed = True
                                break
                        else:
                            if iou >= 0.25 or (prop_in_person >= 0.55 and person_covered >= 0.16):
                                suppressed = True
                                break
                    if suppressed:
                        continue

                persons_out.append({
                    "score": round(score, 3),
                    "box_norm": {
                        "x": round(nx, 4),
                        "y": round(ny, 4),
                        "w": round(nw_n, 4),
                        "h": round(nh_n, 4)
                    }
                })
        except Exception as e:
            logger.debug(f"YOLOv8n ONNX detect_persons_normalized error: {e}")
        return (persons_out, props_out) if return_props else persons_out

    # -----------------------------------------------------------------------
    # Tahap 2: Auto-Crop & Digital Zoom ROI
    # -----------------------------------------------------------------------
    def extract_and_zoom_head_roi(
        self,
        full_frame: np.ndarray,
        person_box: Tuple[int, int, int, int]
    ) -> Tuple[np.ndarray, Tuple[int, int, int, int]]:
        """
        Crop the top 35% of a detected person (head & shoulders) directly from
        the native high-resolution frame, then apply enhancement.
        """
        frame_h, frame_w = full_frame.shape[:2]
        px, py, pw, ph = person_box

        # If person box is the full frame (fallback), return it directly
        if pw >= frame_w and ph >= frame_h:
            return full_frame, (0, 0, frame_w, frame_h)

        # Dynamic margins (25% horizontal padding, 15% top padding)
        pad_x = int(pw * 0.25)
        pad_y = int(ph * 0.15)

        hx1 = max(0, px - pad_x)
        hy1 = max(0, py - pad_y)
        hx2 = min(frame_w, px + pw + pad_x)
        # Head is roughly top 38% of body
        hy2 = min(frame_h, py + int(ph * 0.38) + pad_y)

        crop = full_frame[hy1:hy2, hx1:hx2].copy()
        crop_h, crop_w = crop.shape[:2]

        if crop_h < 10 or crop_w < 10:
            return crop, (hx1, hy1, crop_w, crop_h)

        # Digital Zoom & Enhancement:
        if crop_w < 160 or crop_h < 160:
            scale = max(2.0, 160.0 / max(crop_w, crop_h))
            new_w = int(crop_w * scale)
            new_h = int(crop_h * scale)
            crop_zoomed = cv2.resize(crop, (new_w, new_h), interpolation=cv2.INTER_CUBIC)

            # CLAHE on L channel
            lab = cv2.cvtColor(crop_zoomed, cv2.COLOR_BGR2LAB)
            l, a, b = cv2.split(lab)
            clahe = cv2.createCLAHE(clipLimit=2.0, tileGridSize=(8, 8))
            cl = clahe.apply(l)
            enhanced = cv2.cvtColor(cv2.merge((cl, a, b)), cv2.COLOR_LAB2BGR)
            return enhanced, (hx1, hy1, crop_w, crop_h)

        return crop, (hx1, hy1, crop_w, crop_h)

    # -----------------------------------------------------------------------
    # Tahap 3: Precision Face Detection & 5-Point ArcFace Alignment on Crop
    # -----------------------------------------------------------------------
    # Canonical 112x112 5-point reference landmarks used during ArcFace training
    _ARCFACE_REF_PTS = np.array([
        [38.2946, 51.6963],  # left eye
        [73.5318, 51.5014],  # right eye
        [56.0252, 71.7366],  # nose tip
        [41.5493, 92.3655],  # left mouth corner
        [70.7299, 92.2041],  # right mouth corner
    ], dtype=np.float32)

    def _align_face_5pt(self, img: np.ndarray, landmarks: np.ndarray) -> Optional[np.ndarray]:
        """Similarity-align face onto ArcFace canonical 112x112 grid using YuNet 5 landmarks."""
        try:
            src = np.asarray(landmarks, dtype=np.float32).reshape((5, 2))
            M, _ = cv2.estimateAffinePartial2D(src, self._ARCFACE_REF_PTS, method=cv2.LMEDS)
            if M is not None:
                return cv2.warpAffine(img, M, (112, 112), borderValue=(0, 0, 0))
        except Exception:
            pass
        return None

    def _align_face_eye_bbox(self, img: np.ndarray, box: Tuple[int, int, int, int], landmarks: np.ndarray) -> Optional[np.ndarray]:
        """Eye-horizontal rotated bounding-box crop matching DeepFace's native FaceNet alignment."""
        try:
            h, w = img.shape[:2]
            fx, fy, fw, fh = box
            eye_l, eye_r = landmarks[0], landmarks[1]
            angle = float(np.degrees(np.arctan2(float(eye_r[1] - eye_l[1]), float(eye_r[0] - eye_l[0]))))
            cx, cy = fx + fw * 0.5, fy + fh * 0.5
            M = cv2.getRotationMatrix2D((cx, cy), angle, 1.0)
            rot = cv2.warpAffine(img, M, (w, h), flags=cv2.INTER_CUBIC, borderMode=cv2.BORDER_REPLICATE)
            x1, y1 = max(0, fx), max(0, fy)
            x2, y2 = min(w, fx + fw), min(h, fy + fh)
            crop = rot[y1:y2, x1:x2]
            if crop is not None and crop.size > 0 and crop.shape[0] >= 12 and crop.shape[1] >= 12:
                return crop
        except Exception:
            pass
        return None

    @staticmethod
    def _adaptive_focus_enhance(bgr: np.ndarray, sharp: Optional[float] = None, mean_l: Optional[float] = None, std_l: Optional[float] = None) -> np.ndarray:
        """
        Adaptive software focus enhancement for soft/out-of-focus or backlit CCTV crops.
        - Applies mild LAB-CLAHE ONLY when dark/backlit/low-contrast (mean < 95 or std < 38).
        - Applies Laplacian-guided Unsharp Mask ONLY when genuinely soft (sharp < 120).
        - Already-sharp, well-lit crops are returned untouched (zero over-sharpening!).
        """
        if sharp is None or mean_l is None or std_l is None:
            gray = cv2.cvtColor(bgr, cv2.COLOR_BGR2GRAY) if bgr.ndim == 3 else bgr
            if sharp is None:
                sharp = float(cv2.Laplacian(gray, cv2.CV_64F).var())
            if mean_l is None:
                mean_l = float(gray.mean())
            if std_l is None:
                std_l = float(gray.std())
        out = bgr
        if out.ndim == 3 and (mean_l < 95.0 or std_l < 38.0):
            lab = cv2.cvtColor(out, cv2.COLOR_BGR2LAB)
            l_ch, a_ch, b_ch = cv2.split(lab)
            cl = cv2.createCLAHE(clipLimit=1.8, tileGridSize=(4, 4)).apply(l_ch)
            out = cv2.cvtColor(cv2.merge((cl, a_ch, b_ch)), cv2.COLOR_LAB2BGR)
        if sharp < 120.0:
            strength = min(1.0, max(0.35, (120.0 - sharp) / 120.0))
            blur = cv2.GaussianBlur(out, (0, 0), 1.4)
            out = cv2.addWeighted(out, 1.0 + strength, blur, -strength, 0)
        return out

    def detect_face_in_crop(self, crop: np.ndarray, strict: bool = False) -> Optional[Dict[str, Any]]:
        """
        Detect face inside the zoomed crop and return BOTH:
          - face_img (ArcFace canonical 5-point aligned 112x112)
          - facenet_img (eye-rotated bounding-box crop calibrated for FaceNet 128-D)
        When strict=True (live CCTV recognition), enforces frontal/3-quarter pose & quality gates.
        Uses Lanczos4 upscaling + adaptive 2-pass focus enhancement only when a crop is soft/backlit.
        """
        h, w = crop.shape[:2]
        if h < 20 or w < 20:
            return None

        # Upscale small crops with Lanczos4 so YuNet 5-point landmarks stay crisp on distant CCTV heads
        up_scale = 1.0
        if min(h, w) < 200:
            up_scale = min(2.5, 220.0 / float(min(h, w)))
            crop = cv2.resize(crop, (int(round(w * up_scale)), int(round(h * up_scale))), interpolation=cv2.INTER_LANCZOS4)
            h, w = crop.shape[:2]

        # Method A: OpenCV YuNet (3ms CNN with 5 facial landmarks)
        if self.yunet_detector is not None:
            try:
                crop_cx = w * 0.5
                def _face_rank_key(item):
                    f_cx = float(item[0]) + float(item[2]) * 0.5
                    center_weight = 1.0 / (1.0 + 1.8 * abs(f_cx - crop_cx) / max(1.0, float(w)))
                    return float(item[14]) * max(1.0, float(item[2]) * float(item[3])) * center_weight

                def _run_yunet(img_bgr):
                    with self._infer_lock:
                        self.yunet_detector.setInputSize((w, h))
                        _, dets = self.yunet_detector.detect(img_bgr)
                    if dets is not None and len(dets) > 0:
                        return max(dets, key=_face_rank_key)
                    return None

                best_f = _run_yunet(crop)
                used_crop = crop

                # Pass 2: if missed or low confidence (< 0.72), retry with adaptive CLAHE + Unsharp Mask
                # ONLY when the image is actually soft/out-of-focus or backlit/dark (0ms cost on sharp faces!).
                if best_f is None or float(best_f[14]) < 0.72:
                    gray_c = cv2.cvtColor(crop, cv2.COLOR_BGR2GRAY) if crop.ndim == 3 else crop
                    sh_val = float(cv2.Laplacian(gray_c, cv2.CV_64F).var())
                    ml_val = float(gray_c.mean())
                    st_val = float(gray_c.std())
                    if sh_val < 120.0 or ml_val < 95.0 or st_val < 38.0:
                        enh_crop = self._adaptive_focus_enhance(crop, sh_val, ml_val, st_val)
                        enh_f = _run_yunet(enh_crop)
                        if enh_f is not None and (best_f is None or float(enh_f[14]) > float(best_f[14]) + 0.03):
                            best_f = enh_f
                            # Keep enhanced crop for alignment when genuinely soft/dark (improves blurred recognition)
                            used_crop = enh_crop if (sh_val < 45.0 or ml_val < 85.0) else crop

                if best_f is not None:
                    crop = used_crop
                    fx, fy, fw, fh = map(int, best_f[:4])
                    conf = float(best_f[14])
                    min_conf = 0.50 if strict else 0.35
                    min_w = 18 if strict else 16
                    min_h = 20 if strict else 16

                    if conf >= min_conf and fw >= min_w and fh >= min_h:
                        landmarks = best_f[4:14].reshape((5, 2))
                        eye_l, eye_r, nose, mouth_l, mouth_r = landmarks
                        eye_dist = float(np.linalg.norm(eye_r - eye_l))
                        eye_mid_y = float(eye_l[1] + eye_r[1]) * 0.5
                        mouth_mid_y = float(mouth_l[1] + mouth_r[1]) * 0.5

                        dl = abs(float(nose[0] - eye_l[0]))
                        dr = abs(float(eye_r[0] - nose[0]))
                        raw_yaw_sym = min(dl, dr) / max(dl, dr, 1e-5)

                        # Signed nose-between-eyes symmetry: prevents extreme 70-85 deg side profiles
                        # (where the nose protrudes PAST both collapsed eyes) from falsely scoring high via abs()!
                        eye_min_x = min(float(eye_l[0]), float(eye_r[0]))
                        eye_max_x = max(float(eye_l[0]), float(eye_r[0]))
                        signed_dl = float(nose[0]) - eye_min_x
                        signed_dr = eye_max_x - float(nose[0])
                        nose_inside_eyes = bool(signed_dl > 0.0 and signed_dr > 0.0)
                        frontal_sym = (min(signed_dl, signed_dr) / max(signed_dl, signed_dr, 1e-5)) if nose_inside_eyes else 0.0
                        eye_width_ratio = eye_dist / max(1.0, float(fw))
                        is_frontal = bool(nose_inside_eyes and frontal_sym >= 0.35 and eye_width_ratio >= 0.28 and conf >= 0.72)

                        if strict:
                            # Allow frontal + 3/4 side-profile (for matching existing staff/VIS)
                            # while rejecting collapsed extreme 90-deg profiles / inverted noise
                            if eye_dist < max(6.5, fw * 0.12):
                                return None
                            if raw_yaw_sym < 0.04:
                                return None
                            if float(nose[1]) < eye_mid_y + eye_dist * 0.02 or mouth_mid_y < float(nose[1]) + eye_dist * 0.02:
                                return None

                        aligned_arc = self._align_face_5pt(crop, landmarks)
                        aligned_fn = self._align_face_eye_bbox(crop, (fx, fy, fw, fh), landmarks)
                        aligned_sf = None
                        if self.sface_recognizer is not None:
                            try:
                                aligned_sf = self.sface_recognizer.alignCrop(crop, best_f)
                            except Exception:
                                aligned_sf = aligned_arc
                        raw_box_crop = crop[max(0, fy):min(h, fy + fh), max(0, fx):min(w, fx + fw)]
                        if aligned_arc is None:
                            aligned_arc = raw_box_crop
                        if aligned_fn is None:
                            aligned_fn = raw_box_crop

                        if aligned_arc is not None and aligned_arc.size > 0 and aligned_fn is not None and aligned_fn.size > 0:
                            raw_bw = round(float(fw) / max(up_scale, 1e-5), 1)
                            raw_bh = round(float(fh) / max(up_scale, 1e-5), 1)
                            edge_clipped = bool(fx < -2 or fy < -2 or (fx + fw) > (w + 2) or (fy + fh) > (h + 2))
                            return {
                                "box": (fx, fy, fw, fh),
                                "raw_box_w": raw_bw,
                                "raw_box_h": raw_bh,
                                "raw_box_min": round(min(raw_bw, raw_bh), 1),
                                "edge_clipped": edge_clipped,
                                "face_box_norm": {
                                    "x": round(max(0.0, min(1.0, float(fx) / max(1.0, float(w)))), 4),
                                    "y": round(max(0.0, min(1.0, float(fy) / max(1.0, float(h)))), 4),
                                    "w": round(max(0.01, min(1.0, float(fw) / max(1.0, float(w)))), 4),
                                    "h": round(max(0.01, min(1.0, float(fh) / max(1.0, float(h)))), 4)
                                },
                                "confidence": conf,
                                "yaw_sym": round(frontal_sym, 3),
                                "frontal_sym": round(frontal_sym, 3),
                                "nose_inside_eyes": nose_inside_eyes,
                                "eye_width_ratio": round(eye_width_ratio, 3),
                                "is_frontal": is_frontal,
                                "landmarks": landmarks.tolist(),
                                "face_img": aligned_arc,
                                "facenet_img": aligned_fn,
                                "sface_img": aligned_sf if (aligned_sf is not None and aligned_sf.size > 0) else aligned_arc
                            }
            except Exception as e:
                logger.debug(f"YuNet detect notice: {e}")

            # When YuNet is loaded and strict=True, do NOT fall back to fake center crop!
            if strict:
                return None

        # Method B: DeepFace extraction (only if YuNet unavailable or non-strict enrollment photo)
        df = self.get_deepface()
        if df is not None:
            try:
                from deepface.modules import detection
                extracted = detection.extract_faces(
                    img_path=crop,
                    detector_backend="opencv",
                    enforce_detection=strict,
                    align=True
                )
                if extracted and len(extracted) > 0:
                    item = extracted[0]
                    conf = float(item.get("confidence", 0.0))
                    if strict and conf < 0.55:
                        return None
                    fa = item.get("facial_area", {})
                    fx = fa.get("x", 0)
                    fy = fa.get("y", 0)
                    fw = fa.get("w", w)
                    fh = fa.get("h", h)
                    face_arr = (item["face"] * 255).astype(np.uint8)[:, :, ::-1]
                    return {
                        "box": (fx, fy, fw, fh),
                        "confidence": conf,
                        "landmarks": [],
                        "face_img": face_arr,
                        "facenet_img": face_arr
                    }
            except Exception:
                if strict:
                    return None

        if strict:
            return None

        # Non-strict enrollment fallback only
        fx, fy = int(w * 0.15), int(h * 0.1)
        fw, fh = int(w * 0.7), int(h * 0.8)
        fb_crop = crop[fy:fy+fh, fx:fx+fw]
        return {
            "box": (fx, fy, fw, fh),
            "confidence": 0.5,
            "landmarks": [],
            "face_img": fb_crop,
            "facenet_img": fb_crop
        }

    # -----------------------------------------------------------------------
    # Tahap 4 & 5: Triple-Model Embeddings (SFace 128-D + FaceNet 128-D + ArcFace 512-D)
    # -----------------------------------------------------------------------
    def _get_tf_model_client(self, model_name: str):
        """Lazily cache DeepFace Keras model client + preprocessing for fast direct tensor forward pass."""
        if model_name == "ArcFace" and self._arcface_client is not None:
            return self._arcface_client, self._df_preprocessing
        if model_name == "Facenet" and self._facenet_client is not None:
            return self._facenet_client, self._df_preprocessing
        df = self.get_deepface()
        if df is None:
            return None, None
        try:
            from deepface.modules import modeling, preprocessing
            self._df_preprocessing = preprocessing
            if model_name == "ArcFace":
                self._arcface_client = modeling.build_model(task="facial_recognition", model_name="ArcFace")
                return self._arcface_client, preprocessing
            elif model_name == "Facenet":
                self._facenet_client = modeling.build_model(task="facial_recognition", model_name="Facenet")
                return self._facenet_client, preprocessing
        except Exception as e:
            logger.warning(f"Direct TF model client init fallback for {model_name}: {e}")
        return None, None

    def extract_sface_embedding(self, sface_img: np.ndarray) -> Optional[List[float]]:
        """Extract 128-D OpenCV SFace ONNX embedding (~17ms) from an alignCrop 112x112 face."""
        if sface_img is None or sface_img.size == 0 or self.sface_recognizer is None:
            return None
        try:
            with self._sface_lock:
                feat = self.sface_recognizer.feature(sface_img)
            if feat is not None and feat.size == 128:
                return feat.reshape(-1).astype(np.float32).tolist()
        except Exception as e:
            logger.warning(f"SFace embedding error: {e}")
        return None

    def extract_facenet_embedding(
        self,
        face_img: np.ndarray,
        detect_if_needed: bool = False,
        require_face: bool = False
    ) -> Optional[List[float]]:
        """Extract 128-D FaceNet embedding via direct Keras tensor forward pass (exact DeepFace parity)."""
        if face_img is None or face_img.size == 0:
            return None

        target_img = face_img
        if detect_if_needed:
            face_info = self.detect_face_in_crop(face_img, strict=require_face)
            if face_info and face_info.get("facenet_img") is not None and face_info["facenet_img"].size > 0:
                target_img = face_info["facenet_img"]
            elif require_face:
                return None

        try:
            client, prep = self._get_tf_model_client("Facenet")
            if client is not None and prep is not None:
                x = prep.resize_image(target_img, (160, 160))
                x = prep.normalize_input(x, normalization="Facenet")
                with self._tf_lock:
                    out = client.model(x, training=False).numpy()[0]
                return out.astype(np.float32).tolist()

            df = self.get_deepface()
            if df is None:
                return None
            with self._tf_lock:
                results = df.represent(
                    img_path=target_img,
                    model_name="Facenet",
                    detector_backend="skip",
                    enforce_detection=False,
                    align=False,
                    normalization="Facenet"
                )
            if results and len(results) > 0:
                return results[0]["embedding"]
        except Exception as e:
            logger.warning(f"FaceNet embedding error: {e}")
        return None

    def extract_arcface_embedding(
        self,
        face_img: np.ndarray,
        detect_if_needed: bool = True,
        require_face: bool = False
    ) -> Optional[List[float]]:
        """
        Extract 512-D ArcFace embedding vector via direct Keras tensor forward pass (exact DeepFace parity).
        When require_face=True, returns None immediately if no real face is visible.
        """
        if face_img is None or face_img.size == 0:
            return None

        target_img = face_img
        if detect_if_needed:
            face_info = self.detect_face_in_crop(face_img, strict=require_face)
            if face_info and face_info.get("face_img") is not None and face_info["face_img"].size > 0:
                target_img = face_info["face_img"]
            elif require_face:
                return None

        try:
            client, prep = self._get_tf_model_client("ArcFace")
            if client is not None and prep is not None:
                x = prep.resize_image(target_img, (112, 112))
                x = prep.normalize_input(x, normalization="base")
                with self._tf_lock:
                    out = client.model(x, training=False).numpy()[0]
                return out.astype(np.float32).tolist()

            df = self.get_deepface()
            if df is None:
                return None
            with self._tf_lock:
                results = df.represent(
                    img_path=target_img,
                    model_name="ArcFace",
                    detector_backend="skip",
                    enforce_detection=False,
                    align=False
                )
            if results and len(results) > 0:
                return results[0]["embedding"]
        except Exception as e:
            logger.warning(f"ArcFace embedding error: {e}")
        return None

    def analyze_attributes(self, face_img: np.ndarray) -> Dict[str, Any]:
        """Analyze age, gender, and emotion if pre-cached weights exist, otherwise return defaults."""
        weights_dir = Path.home() / ".deepface" / "weights"
        # Only invoke heavy deepface analyze if weights are already cached
        if not (weights_dir / "facial_expression_model_weights.h5").exists():
            return {"age": 28, "gender": "Unknown", "emotion": "neutral"}

        df = self.get_deepface()
        if df is None:
            return {"age": 28, "gender": "Unknown", "emotion": "neutral"}

        try:
            res = df.analyze(
                img_path=face_img,
                actions=["emotion", "gender"],
                detector_backend="skip",
                enforce_detection=False,
                silent=True
            )
            if res and len(res) > 0:
                r = res[0]
                return {
                    "age": int(r.get("age", 28)),
                    "gender": "Laki-laki" if r.get("dominant_gender", "").lower() in ["man", "male"] else "Perempuan",
                    "emotion": r.get("dominant_emotion", "neutral")
                }
        except Exception:
            pass
        return {"age": 28, "gender": "Unknown", "emotion": "neutral"}

    # -----------------------------------------------------------------------
    # Tahap 6: Temporal Smoothing (Anti-Flicker)
    # -----------------------------------------------------------------------
    def _merge_with_temporal_cache(
        self, camera_id: str, current_detections: List[Dict[str, Any]]
    ) -> List[Dict[str, Any]]:
        """
        Merge current frame detections with the temporal cache to prevent
        flickering/disappearing detections. If a previously-detected person
        is not found in the current frame, their detection is "carried forward"
        for up to TEMPORAL_PERSIST_SECONDS with a decaying confidence indicator.
        """
        now = time.time()
        cached = self._temporal_cache.get(camera_id, [])

        # Tag current detections with timestamp
        for d in current_detections:
            d["_last_seen"] = now
            d["_first_seen"] = now

        # Try to match cached detections to current detections via IoU
        matched_cache_indices = set()
        for det in current_detections:
            bbox = det.get("bounding_box", {})
            det_box = (bbox.get("x", 0), bbox.get("y", 0), bbox.get("w", 30), bbox.get("h", 30))
            best_iou = 0.0
            best_idx = -1
            for ci, cached_det in enumerate(cached):
                cb = cached_det.get("bounding_box", {})
                c_box = (cb.get("x", 0), cb.get("y", 0), cb.get("w", 30), cb.get("h", 30))
                iou = _compute_iou(det_box, c_box)
                if iou > best_iou:
                    best_iou = iou
                    best_idx = ci
            if best_iou > 0.15 and best_idx >= 0:
                matched_cache_indices.add(best_idx)
                # Carry forward first_seen from cache for tracking continuity
                det["_first_seen"] = cached[best_idx].get("_first_seen", now)

        # Carry forward unmatched cached detections (anti-flicker)
        merged = list(current_detections)
        for ci, cached_det in enumerate(cached):
            if ci in matched_cache_indices:
                continue
            age = now - cached_det.get("_last_seen", now)
            if age < TEMPORAL_PERSIST_SECONDS:
                # Still within persistence window — carry forward with age marker
                carryover = dict(cached_det)
                carryover["_carried_forward"] = True
                carryover["_age"] = age
                # Check it doesn't overlap with a current detection (spatial dedup)
                cb = carryover.get("bounding_box", {})
                c_box = (cb.get("x", 0), cb.get("y", 0), cb.get("w", 30), cb.get("h", 30))
                is_dup = False
                for det in current_detections:
                    db = det.get("bounding_box", {})
                    d_box = (db.get("x", 0), db.get("y", 0), db.get("w", 30), db.get("h", 30))
                    if _compute_iou(c_box, d_box) > 0.20:
                        is_dup = True
                        break
                if not is_dup:
                    merged.append(carryover)

        # Update cache (keep entries alive up to TEMPORAL_MAX_AGE)
        self._temporal_cache[camera_id] = [
            d for d in merged
            if (now - d.get("_last_seen", now)) < TEMPORAL_MAX_AGE
        ]

        # Clean output: remove internal temporal metadata from response
        output = []
        for d in merged:
            clean = {k: v for k, v in d.items() if not k.startswith("_")}
            output.append(clean)

        return output

    # -----------------------------------------------------------------------
    # Full Frame Pipeline Execution
    # -----------------------------------------------------------------------
    def process_frame(
        self,
        frame: np.ndarray,
        camera_id: str = "CAM02",
        threshold: float = DEFAULT_MATCH_THRESHOLD,
        customer_id: str = "default"
    ) -> List[Dict[str, Any]]:
        """
        Execute full multi-scale pipeline on uncompressed CCTV frame:
        1. Parallel YuNet + YOLO detection (both always run, merged via IoU dedup)
        2. ArcFace 512-D Embedding & FAISS Vector Matching
        3. Temporal Smoothing (anti-flicker carry-forward)
        """
        start_time = time.time()
        frame_h, frame_w = frame.shape[:2]
        candidate_faces = []

        # ===================================================================
        # METHOD A: YuNet Full-Frame Small Face Detection (fast, direct face)
        # ===================================================================
        if self.yunet_detector is not None:
            try:
                self.yunet_detector.setInputSize((frame_w, frame_h))
                _, yn_faces = self.yunet_detector.detect(frame)
                if yn_faces is not None:
                    for f in yn_faces:
                        fx, fy, fw, fh = map(int, f[:4])
                        conf = float(f[14])
                        aspect = fh / max(1, fw)
                        # Lowered filter: conf >= 0.35 (was 0.45), min 12px (was 16px)
                        if conf >= 0.35 and fw >= 12 and fh >= 12 and (0.55 <= aspect <= 2.0):
                            pad_x = max(4, int(fw * 0.35))
                            pad_y = max(4, int(fh * 0.35))
                            cx1 = max(0, fx - pad_x)
                            cy1 = max(0, fy - pad_y)
                            cx2 = min(frame_w, fx + fw + pad_x)
                            cy2 = min(frame_h, fy + fh + pad_y)
                            
                            face_crop = frame[cy1:cy2, cx1:cx2].copy()
                            if face_crop.shape[0] >= 12 and face_crop.shape[1] >= 12:
                                candidate_faces.append({
                                    "box": (fx, fy, fw, fh),
                                    "person_box": (cx1, cy1, cx2 - cx1, int((cy2 - cy1) * 2.8)),
                                    "conf": conf,
                                    "face_crop": face_crop,
                                    "source": "yunet_small_face"
                                })
            except Exception as e:
                logger.warning(f"YuNet full-frame detection notice: {e}")

        # ===================================================================
        # METHOD B: YOLO Person Detection → Head Crop → Face Detection
        # NOW RUNS IN PARALLEL (not fallback) — always runs to catch missed faces
        # ===================================================================
        persons = self.detect_persons(frame)
        for person_box in persons:
            px, py, pw, ph = person_box
            if pw >= frame_w and ph >= frame_h and len(candidate_faces) > 0:
                continue  # Skip whole-frame fallback if we already found specific faces

            zoomed_crop, roi_offset = self.extract_and_zoom_head_roi(frame, person_box)
            if zoomed_crop is None or zoomed_crop.size == 0:
                continue

            face_info = self.detect_face_in_crop(zoomed_crop)
            if face_info is not None:
                face_img = face_info["face_img"]
                if face_img is not None and face_img.size > 0:
                    hx, hy, rw, rh = roi_offset
                    scale_x = rw / max(1, zoomed_crop.shape[1])
                    scale_y = rh / max(1, zoomed_crop.shape[0])
                    fx, fy, fw, fh = face_info["box"]
                    gx = int(hx + (fx * scale_x))
                    gy = int(hy + (fy * scale_y))
                    gw = max(8, int(fw * scale_x))
                    gh = max(8, int(fh * scale_y))

                    # IoU-based deduplication against existing candidates
                    is_dup = False
                    new_box = (gx, gy, gw, gh)
                    for existing in candidate_faces:
                        ex_box = existing["box"]
                        if _compute_iou(new_box, ex_box) > 0.25:
                            is_dup = True
                            break

                    if not is_dup:
                        candidate_faces.append({
                            "box": (gx, gy, gw, gh),
                            "person_box": person_box,
                            "conf": face_info.get("confidence", 0.75),
                            "face_crop": face_img,
                            "source": "person_zoom"
                        })

        # ===================================================================
        # Recognition & Attribute Analysis for each detected face
        # ===================================================================
        vdb = get_vector_db(customer_id)
        detections = []
        for idx, item in enumerate(candidate_faces):
            gx, gy, gw, gh = item["box"]
            face_img = item["face_crop"]
            person_box = item["person_box"]

            # Digital Zoom & Enhancement for Recognition
            ch, cw = face_img.shape[:2]
            if cw < 112 or ch < 112:
                scale = max(2.0, 112.0 / max(cw, ch, 1))
                face_zoomed = cv2.resize(face_img, (int(cw * scale), int(ch * scale)), interpolation=cv2.INTER_CUBIC)
            else:
                face_zoomed = face_img

            # Extract 512-D ArcFace embedding
            embedding = self.extract_arcface_embedding(face_zoomed)

            matched_name = "STRANGER"
            category = "visitor"
            confidence = 0.0
            similarity = 0.0
            distance = 1.0
            identity_id = None

            # FAISS Vector Search (Per-Customer Index)
            if embedding is not None and vdb.size() > 0:
                matches = vdb.search(embedding, top_k=1)
                if matches:
                    best = matches[0]
                    sim = best["similarity"]
                    dist = best["distance"]
                    eff_threshold = max(threshold, 0.48) if (gw < 28 or gh < 28) else threshold
                    if sim >= eff_threshold:
                        target_id = int(best["identity_id"])
                        identity = get_identity_by_id(target_id) or get_identity_by_vector_id(target_id)
                        if identity:
                            identity_id = identity["id"]
                            matched_name = identity["full_name"]
                            category = identity["category"]
                            similarity = sim
                            distance = dist
                            ratio = min(1.0, (sim - threshold) / max(0.01, 1.0 - threshold))
                            confidence = round(75.0 + (ratio * 24.5), 1)

            # Analyze attributes with caching
            if matched_name != "STRANGER" and hasattr(self, "_attr_cache") and matched_name in self._attr_cache:
                attributes = self._attr_cache[matched_name]
            else:
                attributes = self.analyze_attributes(face_zoomed)
                if matched_name != "STRANGER":
                    if not hasattr(self, "_attr_cache"):
                        self._attr_cache = {}
                    self._attr_cache[matched_name] = attributes

            # Save snapshot
            snapshot_rel_path = None
            try:
                snapshots_dir = PROJECT_ROOT / "assets" / "uploads" / "snapshots"
                os.makedirs(snapshots_dir, exist_ok=True)
                snap_filename = f"snap_{camera_id}_{int(time.time()*1000)}_{idx}.jpg"
                snap_full_path = snapshots_dir / snap_filename
                cv2.imwrite(str(snap_full_path), face_zoomed)
                snapshot_rel_path = f"/assets/uploads/snapshots/{snap_filename}"
            except Exception as e:
                logger.warning(f"Could not save snapshot: {e}")

            # Record detection in SQLite database
            log_cctv_detection(
                camera_id=camera_id,
                identity_id=identity_id,
                matched_name=matched_name,
                category=category,
                similarity_score=similarity,
                distance=distance,
                bounding_box={"x": gx, "y": gy, "w": gw, "h": gh},
                age=attributes.get("age"),
                gender=attributes.get("gender"),
                emotion=attributes.get("emotion"),
                snapshot_path=snapshot_rel_path,
                is_alert=(category in ["blacklist", "vip"]),
                location_id=customer_id
            )

            detections.append({
                "identity": matched_name,
                "category": category,
                "confidence": confidence,
                "similarity": similarity,
                "distance": distance,
                "bounding_box": {"x": gx, "y": gy, "w": gw, "h": gh},
                "person_box": {"x": person_box[0], "y": person_box[1], "w": person_box[2], "h": person_box[3]},
                "attributes": attributes,
                "snapshot_url": snapshot_rel_path,
                "detection_source": item["source"]
            })

        # ===================================================================
        # Temporal Smoothing: merge with cache to prevent flickering
        # ===================================================================
        smoothed_detections = self._merge_with_temporal_cache(camera_id, detections)

        duration_ms = round((time.time() - start_time) * 1000, 1)
        logger.info(f"Processed frame for {camera_id}: {len(detections)} raw + {len(smoothed_detections) - len(detections)} carried = {len(smoothed_detections)} total in {duration_ms}ms")
        return smoothed_detections


# Global singleton instance
pipeline = SmallFaceRecognitionPipeline()
