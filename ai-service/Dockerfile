FROM python:3.11-slim

ENV PYTHONDONTWRITEBYTECODE=1 \
    PYTHONUNBUFFERED=1 \
    PIP_NO_CACHE_DIR=1

WORKDIR /srv

# CPU-only torch first: ~10x smaller than the default CUDA build.
RUN pip install torch --index-url https://download.pytorch.org/whl/cpu

# Install dependencies first for better layer caching.
COPY requirements.txt .
RUN pip install -r requirements.txt

# Hugging Face model cache lives on a volume so the embedding model
# downloads once, not on every container rebuild.
ENV HF_HOME=/data/hf

COPY app ./app

# Run as non-root; /data/chroma holds the persistent vector store (Phase 2).
RUN useradd --create-home appuser \
    && mkdir -p /data/chroma /data/hf \
    && chown -R appuser:appuser /data /srv
USER appuser

EXPOSE 8000

# start-period is generous: first boot downloads the embedding model.
HEALTHCHECK --interval=30s --timeout=5s --start-period=180s --retries=3 \
    CMD python -c "import urllib.request; urllib.request.urlopen('http://127.0.0.1:8000/health', timeout=3)"

CMD ["uvicorn", "app.main:app", "--host", "0.0.0.0", "--port", "8000"]
