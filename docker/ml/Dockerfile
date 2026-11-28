FROM python:3.11-slim

WORKDIR /app

COPY ml/requirements.txt /app/ml/requirements.txt
RUN pip install --no-cache-dir -r /app/ml/requirements.txt

COPY ml /app/ml
COPY data /app/data

ENV PYTHONPATH=/app/ml/src
EXPOSE 8001

CMD ["uvicorn", "emolearn_ml.serve.app:app", "--host", "0.0.0.0", "--port", "8001"]

