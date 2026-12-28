import pytest
from fastapi.testclient import TestClient
from app.main import app

client = TestClient(app)
TOKEN = "test-only-credential-000000000000"

@pytest.fixture(autouse=True)
def token(monkeypatch):
    monkeypatch.setenv("AI_SERVICE_TOKEN", TOKEN)

def test_health_without_configuration(monkeypatch):
    monkeypatch.delenv("AI_SERVICE_TOKEN")
    res = client.get("/internal/health")
    assert res.status_code == 200
    assert res.json() == {"status": "ok"}
    assert res.headers["cache-control"] == "no-store"

def test_valid_token():
    res = client.get("/internal/ready", headers={"Authorization": "Bearer " + TOKEN})
    assert res.status_code == 200
    assert res.json() == {"status": "ok"}
    assert res.headers["cache-control"] == "no-store"

@pytest.mark.parametrize("headers", [
    {},
    {"Authorization": "Bearer " + "z" * 32},
    {"Authorization": "Basic " + TOKEN},
    {"Authorization": "Bearer"},
    {"Authorization": "Bearer " + TOKEN + ", Bearer " + TOKEN},
    [(b"authorization", ("Bearer " + TOKEN).encode()), (b"authorization", ("Bearer " + TOKEN).encode())],
])
def test_invalid_or_duplicate_authorization(headers):
    res = client.get("/internal/ready", headers=headers)
    assert res.status_code == 401
    assert res.json() == {"status": "unauthorized"}
    assert res.headers["www-authenticate"] == "Bearer"
    assert TOKEN not in res.text

@pytest.mark.parametrize("secret", ["", "weak", " " * 40, None])
def test_unconfigured(monkeypatch, secret):
    if secret is None:
        monkeypatch.delenv("AI_SERVICE_TOKEN")
    else:
        monkeypatch.setenv("AI_SERVICE_TOKEN", secret)
    res = client.get("/internal/ready", headers={"Authorization": "Bearer " + TOKEN})
    assert res.status_code == 503
    assert res.json() == {"status": "unavailable"}

@pytest.mark.parametrize("path", ["/docs", "/redoc", "/openapi.json"])
def test_no_public_documentation(path):
    assert client.get(path).status_code == 404
