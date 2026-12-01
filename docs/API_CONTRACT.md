# ZooLens API Contract

Dokumen kontrak resmi antarmuka data (API Contract) antara **Laravel Backend** dan **FastAPI AI Service (YOLO11n Inference)** pada proyek ZooLens (Kelompok 10).

---

## 1. Arsitektur Komunikasi

```
[ Frontend (Blade + JS) ]
           │
           │ (1) POST /scan (multipart image, maks 8 MB)
           ▼
[ Laravel Backend ] ──(2) POST /predict (multipart file)──► [ FastAPI Service ]
                    ◄──(3) JSON detections (class_id, bbox)─┤ (YOLO11n Model)
           │
           ├─ (4) Lookup tabel 'animals' via FactsheetService
           ├─ (5) Cek badge & update riwayat (user_animals, detections)
           │
           ▼ (6) Return JSON hasil deteksi + factsheet + progress koleksi
[ Frontend (Blade UI / Scanner Overlay) ]
```

* **Service AI Endpoint:** Ditentukan lewat environment variable `AI_SERVICE_URL` di `backend/.env` (default: `http://127.0.0.1:8001`).
* **Format Koordinat Bounding Box:** `[x1, y1, x2, y2]` piksel absolut terhadap dimensi asli gambar (`image_width`, `image_height`).

---

## 2. Kelas Satwa Terpadu (Unified Class Mapping)

Model inferensi mengeluarkan `class_id` numerik 0–5. Kelas 0–4 adalah satwa dan ada di database backend, sedangkan kelas 5 adalah kelas "unknown" untuk objek yang tidak dikenali:

| Class ID | Nama Label (English) | Nama Satwa (Indonesia) | Status di Baseline COCO |
| :---: | :--- | :--- | :--- |
| `0` | `elephant` | Gajah | Pretrained (COCO ID: 20) |
| `1` | `giraffe` | Jerapah | Pretrained (COCO ID: 23) |
| `2` | `zebra` | Zebra | Pretrained (COCO ID: 22) |
| `3` | `tiger` | Harimau | Custom Fine-tune |
| `4` | `rhinoceros` | Badak | Custom Fine-tune |
| `5` | `non_class` | Tidak dikenal (bukan satwa) | Custom (kelas penampung) |

FastAPI saat ini tidak mengirim deteksi kelas 5 (dibuang di `ai-service`), sehingga foto non-satwa menghasilkan `detections` kosong. Jika suatu saat kelas 5 dikirim, backend mengabaikannya bersama `class_id` lain yang tidak ada di tabel `animals`.

---

## 3. Spesifikasi Endpoint FastAPI (`ai-service`)

### 3.1. Health Check
* **Method:** `GET`
* **Path:** `/health`
* **Deskripsi:** Memeriksa kesiapan layanan AI dan ketersediaan bobot model YOLO.

**Response (HTTP 200 OK):**
```json
{
  "status": "ok",
  "service": "zoolens-ai",
  "model_configured": true,
  "model_path": "yolo11n.pt"
}
```

---

### 3.2. Inference Predict
* **Method:** `POST`
* **Path:** `/predict`
* **Content-Type:** `multipart/form-data`

**Request Body:**
* `file`: Binary file gambar (MIME: `image/jpeg`, `image/png`, `image/webp`). Maksimal 8 MB.

**Response Sukses (HTTP 200 OK):**
```json
{
  "image_width": 1280,
  "image_height": 960,
  "detections": [
    {
      "class_id": 0,
      "class_name": "elephant",
      "confidence": 0.9245,
      "bbox": [120.5, 80.0, 640.2, 720.8]
    }
  ]
}
```

*Catatan: Jika tidak ada satwa yang terdeteksi, `detections` mengembalikan array kosong `[]`. Deteksi kelas `non_class` (`class_id` 5) dibuang di FastAPI, sehingga foto non-satwa menghasilkan `detections` kosong.*

**Error Responses:**
* `400 Bad Request`: File gambar korup atau tidak dapat dibaca (`{"detail": "Invalid image"}`).
* `413 Payload Too Large`: Ukuran file melebihi batas 8 MB (`{"detail": "Image exceeds 8 MB"}`).
* `415 Unsupported Media Type`: Format bukan JPEG, PNG, atau WEBP (`{"detail": "JPEG, PNG, or WEBP required"}`).
* `503 Service Unavailable`: File weights model belum dipasang (`{"detail": "Model not installed. Set MODEL_PATH to YOLO weights."}`).

---

## 4. Spesifikasi Endpoint Laravel (`backend`)

### 4.1. Scan & Factsheet Resolution
* **Method:** `POST`
* **Path:** `/scan`
* **Headers:** `X-CSRF-TOKEN` (wajib untuk form web), `Accept: application/json`
* **Content-Type:** `multipart/form-data`

**Request Body:**
* `image`: File gambar kamera/galeri (jpg, jpeg, png, webp). Maksimal 8192 KB (8 MB).

**Response Sukses (HTTP 200 OK):**
```json
{
  "status": "success",
  "demo": false,
  "image": {
    "width": 1280,
    "height": 960
  },
  "detections": [
    {
      "class_id": 0,
      "confidence": 0.9245,
      "bbox": [120.5, 80.0, 640.2, 720.8],
      "animal": {
        "id": 1,
        "common_name": "Elephant",
        "scientific_name": "Elephas maximus",
        "habitat": "Hutan tropis, hutan sekunder, dan padang rumput di Asia Selatan dan Tenggara.",
        "diet": "Herbivora: rumput, daun, ranting, kulit kayu, dan buah.",
        "iucn_status": "EN"
      },
      "is_new_discovery": true,
      "badge": {
        "name": "Lencana Elephant",
        "description": "Berhasil menemukan Elephant.",
        "icon": "elephant"
      }
    }
  ],
  "progress": {
    "collected": 1,
    "total": 5,
    "percentage": 20.0
  }
}
```

*Catatan: `badge.icon` berisi kunci satwa (huruf kecil, sama dengan label model) yang dipakai view untuk memilih ikon. `iucn_status` berisi kode IUCN (EN, VU, NT, dan seterusnya).*

**Response Tidak Ada Satwa yang Dikenali (HTTP 422 Unprocessable Entity):**
```json
{
  "status": "error",
  "code": "no_animal_detected",
  "message": "Satwa tidak dikenali."
}
```

Respons ini dikembalikan jika `detections` dari FastAPI kosong, atau jika satu-satunya deteksi adalah `class_id` 5.
Jika gambar berisi satwa dan objek unknown sekaligus, deteksi unknown dibuang dan hanya satwa yang dikembalikan.

**Response Validasi Gagal (HTTP 422 Unprocessable Entity):**
```json
{
  "status": "error",
  "code": "invalid_image",
  "message": "Gambar tidak valid atau ukuran melebihi 8 MB."
}
```

**Response AI Service Tidak Tersedia (HTTP 503 Service Unavailable):**

Dikembalikan saat FastAPI tidak bisa dihubungi (mati, timeout, atau membalas error). Tidak ada fallback mock. Field `demo_available` bernilai `true` hanya jika `DEMO_MODE=true`, agar UI dapat menawarkan mode demo (lihat 4.2).

```json
{
  "status": "error",
  "code": "ai_unavailable",
  "message": "Error 503: backend FastAPI sedang down.",
  "demo_available": false
}
```

### 4.2. Mode Demo (hanya jika `DEMO_MODE=true`)
* **Method:** `POST`
* **Path:** `/scan/demo`
* **Content-Type:** `application/json`
* **Deskripsi:** Mengembalikan hasil contoh yang sudah disiapkan untuk presentasi jika FastAPI/model tidak berjalan. Ini bukan hasil deteksi AI dan harus selalu diberi label "Demo" di UI. Hasilnya tidak disimpan ke History maupun koleksi Safari.

**Request Body:**
* `sample`: salah satu dari `elephant`, `giraffe`, `zebra`, `tiger`, `rhinoceros`.

**Response Sukses (HTTP 200 OK):** sama seperti `/scan`, dengan `demo` bernilai `true` dan tambahan `message`:
```json
{
  "status": "success",
  "demo": true,
  "message": "Mode demo: ini hasil contoh, bukan deteksi AI."
}
```

Karena tidak disimpan, `is_new_discovery` selalu `false`, `badge` selalu `null`, dan `progress` menunjukkan kondisi koleksi saat ini tanpa perubahan.

**Error Responses:**
* `404 Not Found`: `DEMO_MODE` tidak aktif.
* `422 Unprocessable Entity`: nilai `sample` tidak dikenal.

*Catatan: Unggah foto sembarang ke `/scan` tetap mengembalikan 503 saat AI tidak berjalan; mode demo hanya melalui `/scan/demo`.*