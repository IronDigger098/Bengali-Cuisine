def test_health_is_public(client):
    resp = client.get("/health")
    assert resp.status_code == 200
    body = resp.json()
    assert body["status"] == "ok"
    assert body["service"] == "bengali-cuisine-ai"


def test_internal_ping_rejects_missing_token(client):
    assert client.get("/internal/ping").status_code == 401


def test_internal_ping_rejects_wrong_token(client):
    resp = client.get("/internal/ping", headers={"X-Internal-Token": "wrong"})
    assert resp.status_code == 401


def test_internal_ping_accepts_valid_token(client):
    resp = client.get("/internal/ping", headers={"X-Internal-Token": "test-token"})
    assert resp.status_code == 200
    assert resp.json()["authenticated"] is True
