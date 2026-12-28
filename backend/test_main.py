import os
from datetime import date, timedelta

import bcrypt
import mysql.connector
import pytest
from fastapi.testclient import TestClient

os.environ.setdefault(
    "DIYV_JWT_SECRET", "unit-test-secret-that-is-long-enough-to-sign-json-web-tokens"
)

from backend import main


@pytest.fixture
def client():
    return TestClient(main.app)


def bearer(user_id=7, role="client"):
    return {"Authorization": f"Bearer {main.issue_token(user_id, role)}"}


def client_account(user_id=7):
    return {
        "id": user_id,
        "name": "Client Example",
        "email": "client@example.com",
        "role": "client",
        "phone": None,
        "bio": None,
    }


def test_registration_hashes_password_and_returns_created(client, monkeypatch):
    saved = {}

    def save_user(query, params):
        saved["query"] = query
        saved["params"] = params
        return 23

    monkeypatch.setattr(main, "execute", save_user)
    response = client.post(
        "/auth/register",
        json={
            "name": "New Client",
            "email": "NEW@example.com",
            "password": "photography123",
        },
    )

    assert response.status_code == 201
    assert response.json() == {"created": True, "id": 23}
    assert saved["params"][1] == "new@example.com"
    assert bcrypt.checkpw(b"photography123", saved["params"][2].encode())


def test_duplicate_registration_returns_409(client, monkeypatch):
    def duplicate_user(_query, _params):
        raise mysql.connector.IntegrityError(msg="duplicate email", errno=1062)

    monkeypatch.setattr(main, "execute", duplicate_user)
    response = client.post(
        "/auth/register",
        json={
            "name": "Existing Client",
            "email": "taken@example.com",
            "password": "photography123",
        },
    )

    assert response.status_code == 409
    assert "already exists" in response.json()["detail"]


@pytest.mark.parametrize(
    "payload",
    [
        {"name": "", "email": "client@example.com", "password": "photography123"},
        {"name": "Client", "email": "invalid", "password": "photography123"},
        {"name": "Client", "email": "client@example.com", "password": "short"},
    ],
)
def test_registration_rejects_invalid_input(client, payload):
    response = client.post("/auth/register", json=payload)
    assert response.status_code == 422


def test_missing_and_invalid_bearer_tokens_return_401(client):
    assert client.get("/users/me/bookings").status_code == 401
    response = client.get(
        "/users/me/bookings", headers={"Authorization": "Bearer not-a-jwt"}
    )
    assert response.status_code == 401


def test_client_cannot_access_admin_routes(client, monkeypatch):
    monkeypatch.setattr(main, "fetch_one", lambda *_args: client_account())
    response = client.get("/admin/content", headers=bearer())
    assert response.status_code == 403


def test_admin_photo_validation_rejects_external_image_paths(client, monkeypatch):
    monkeypatch.setattr(
        main,
        "fetch_one",
        lambda *_args: {
            "id": 2,
            "name": "Admin Example",
            "email": "admin@example.com",
        },
    )
    response = client.post(
        "/admin/photos",
        headers=bearer(user_id=2, role="admin"),
        json={
            "category": "portrait",
            "title": "External image",
            "caption": "",
            "alt_text": "External image test",
            "image_path": "https://example.com/image.jpg",
            "sort_order": 0,
            "active": True,
        },
    )
    assert response.status_code == 422


def test_client_cannot_read_or_change_another_users_records(client, monkeypatch):
    monkeypatch.setattr(main, "fetch_one", lambda *_args: client_account())
    headers = bearer(user_id=7)

    bookings = client.get("/users/8/bookings", headers=headers)
    profile = client.put(
        "/users/8/profile",
        headers=headers,
        json={"name": "Changed", "phone": None, "bio": None, "password": None},
    )

    assert bookings.status_code == 403
    assert profile.status_code == 403


class BookingCursor:
    def __init__(self):
        self.results = []
        self.insert_params = None
        self.lastrowid = 65

    def execute(self, query, params=()):
        normalized = " ".join(query.split())
        if "GET_LOCK" in normalized:
            self.results.append({"lock_acquired": 1})
        elif "AS unavailable" in normalized:
            self.results.append({"unavailable": 0})
        elif "FROM users WHERE id" in normalized:
            self.results.append(
                {"name": "Account Name", "email": "account@example.com"}
            )
        elif normalized.startswith("INSERT INTO bookings"):
            self.insert_params = params
        elif "RELEASE_LOCK" not in normalized:
            raise AssertionError(f"Unexpected query in booking test: {normalized}")

    def fetchone(self):
        return self.results.pop(0)


class BookingConnection:
    def __init__(self):
        self.cursor_instance = BookingCursor()
        self.committed = False
        self.closed = False

    def cursor(self, dictionary=False):
        assert dictionary
        return self.cursor_instance

    def commit(self):
        self.committed = True

    def close(self):
        self.closed = True


def test_booking_persists_for_authenticated_owner(client, monkeypatch):
    connection = BookingConnection()
    monkeypatch.setattr(
        main,
        "fetch_one",
        lambda query, _params=(): (
            client_account() if "FROM users" in query else {"service_key": "birthday"}
        ),
    )
    monkeypatch.setattr(main, "db", lambda: connection)
    session_date = (date.today() + timedelta(days=7)).isoformat()

    response = client.post(
        "/bookings",
        headers=bearer(user_id=7),
        json={
            "service": "birthday",
            "session_date": session_date,
            "phone": "12345",
            "location": "San Isidro",
            "vision": "Outdoor portraits",
        },
    )

    assert response.status_code == 201
    assert response.json() == {"created": True, "id": 65}
    assert connection.committed
    assert connection.closed
    assert connection.cursor_instance.insert_params[:4] == (
        7,
        "Account Name",
        "account@example.com",
        "12345",
    )


def test_booking_rejects_invalid_fields_and_unauthenticated_requests(client, monkeypatch):
    monkeypatch.setattr(main, "fetch_one", lambda *_args: client_account())
    invalid = client.post(
        "/bookings",
        headers=bearer(),
        json={
            "service": "missing",
            "session_date": "not-a-date",
            "location": "",
        },
    )
    unauthorized = client.post(
        "/bookings",
        json={
            "service": "birthday",
            "session_date": (date.today() + timedelta(days=7)).isoformat(),
            "location": "San Isidro",
        },
    )
    assert invalid.status_code == 422
    assert unauthorized.status_code == 401


def test_missing_booking_returns_404_for_client_cancellation(client, monkeypatch):
    monkeypatch.setattr(
        main,
        "fetch_one",
        lambda query, _params=(): client_account() if "FROM users" in query else None,
    )
    response = client.delete("/bookings/999", headers=bearer())
    assert response.status_code == 404


def test_client_cannot_cancel_another_users_booking(client, monkeypatch):
    monkeypatch.setattr(
        main,
        "fetch_one",
        lambda query, _params=(): client_account() if "FROM users" in query else None,
    )
    response = client.delete("/bookings/999", headers=bearer(user_id=7))
    assert response.status_code == 404


def test_database_failure_returns_503(client, monkeypatch):
    def database_unavailable(*_args, **_kwargs):
        raise mysql.connector.OperationalError(msg="database stopped")

    monkeypatch.setattr(main, "fetch_one", database_unavailable)
    response = client.get("/health")
    assert response.status_code == 503
    assert "database is unavailable" in response.json()["detail"]
