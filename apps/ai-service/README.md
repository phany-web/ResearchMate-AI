# ResearchMate AI internal service

This is a working, local-only foundation for future RAG processing. It does not implement PDF extraction, model inference, retrieval, or citations yet.

## Windows 11 PowerShell

From `apps/ai-service`, with Python 3.12 installed:

```powershell
py -3.12 -m venv .venv
.\.venv\Scripts\python.exe -m pip install -r requirements-dev.txt
.\.venv\Scripts\python.exe -m pytest -q
$rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
$bytes = New-Object byte[] 32
$rng.GetBytes($bytes)
$rng.Dispose()
$env:AI_SERVICE_TOKEN = [BitConverter]::ToString($bytes).Replace('-', '').ToLowerInvariant()
.\.venv\Scripts\python.exe -m uvicorn app.main:app --host 127.0.0.1 --port 8001
```

The service only listens on loopback for native development. Do not expose it to public ingress. The launch shell's token is temporary; later configure the same token in Laravel without committing credentials. `GET /internal/health` is liveness. `GET /internal/ready` requires a bearer token and returns `{"status":"ok"}` when configured and authenticated; unauthorized returns 401, misconfiguration 503. Neither claims a model is present. Laravel owns authorization and persistence; FastAPI is a private processing service.

From another PowerShell with the same token explicitly set, use `Invoke-RestMethod http://127.0.0.1:8001/internal/health` and `Invoke-RestMethod http://127.0.0.1:8001/internal/ready -Headers @{ Authorization = "Bearer $env:AI_SERVICE_TOKEN" }`.
