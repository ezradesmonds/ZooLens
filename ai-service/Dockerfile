FROM python:3.11-slim

RUN apt-get update && apt-get install -y --no-install-recommends libgl1 libglib2.0-0 \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app

# Torch versi CPU dipasang dulu supaya image tidak membengkak oleh paket CUDA
RUN pip install --no-cache-dir torch torchvision --index-url https://download.pytorch.org/whl/cpu

COPY requirements.txt .
RUN pip install --no-cache-dir -r requirements.txt gdown

COPY . .

# Model tidak ada di Git. Diunduh saat build dari link Drive (variabel MODEL_URL).
ARG MODEL_URL
RUN if [ -n "$MODEL_URL" ]; then gdown --fuzzy "$MODEL_URL" -O /app/best.pt; fi

ENV MODEL_PATH=/app/best.pt

EXPOSE 8001

CMD ["sh", "-c", "python -m uvicorn app.main:app --host 0.0.0.0 --port ${PORT:-8001}"]