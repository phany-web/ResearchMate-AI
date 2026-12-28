"""Private ResearchMate AI service. No model provider is needed for readiness."""
import os
import re
import secrets
from typing import Annotated

from fastapi import FastAPI, Header
from fastapi.responses import JSONResponse

app = FastAPI(title="ResearchMate AI internal", docs_url=None, redoc_url=None,
              openapi_url=None, redirect_slashes=False)
TOKEN = re.compile(r"[A-Za-z0-9_-]{32,128}")

def result(status: str, code: int = 200, **headers: str) -> JSONResponse:
    return JSONResponse({"status": status}, status_code=code,
                        headers={"Cache-Control": "no-store", **headers})

@app.get("/internal/health")
async def health() -> JSONResponse:
    return result("ok")

@app.get("/internal/ready")
async def readiness(authorization: Annotated[list[str] | None, Header()] = None) -> JSONResponse:
    expected = os.getenv("AI_SERVICE_TOKEN", "")
    if TOKEN.fullmatch(expected) is None:
        return result("unavailable", 503)
    header = authorization[0] if authorization and len(authorization) == 1 else ""
    scheme, _, candidate = header.partition(" ")
    if (scheme.lower() != "bearer" or TOKEN.fullmatch(candidate) is None
            or not secrets.compare_digest(expected.encode(), candidate.encode())):
        return result("unauthorized", 401, **{"WWW-Authenticate": "Bearer"})
    return result("ok")
