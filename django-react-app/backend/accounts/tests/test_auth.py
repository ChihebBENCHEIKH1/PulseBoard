import pytest
from django.contrib.auth import get_user_model
from rest_framework.test import APIClient

User = get_user_model()


@pytest.fixture
def api_client():
    return APIClient()


@pytest.fixture
def user(db):
    return User.objects.create_user(
        email="test@example.com",
        username="testuser",
        password="StrongPass123!",
    )


@pytest.mark.django_db
class TestRegistration:
    def test_register_success(self, api_client):
        response = api_client.post("/api/auth/register/", {
            "email": "new@example.com",
            "username": "newuser",
            "password": "StrongPass123!",
            "password_confirm": "StrongPass123!",
        })
        assert response.status_code == 201
        assert response.data["email"] == "new@example.com"

    def test_register_password_mismatch(self, api_client):
        response = api_client.post("/api/auth/register/", {
            "email": "new@example.com",
            "username": "newuser",
            "password": "StrongPass123!",
            "password_confirm": "WrongPass",
        })
        assert response.status_code == 400

    def test_register_duplicate_email(self, api_client, user):
        response = api_client.post("/api/auth/register/", {
            "email": "test@example.com",
            "username": "another",
            "password": "StrongPass123!",
            "password_confirm": "StrongPass123!",
        })
        assert response.status_code == 400


@pytest.mark.django_db
class TestLogin:
    def test_login_success(self, api_client, user):
        response = api_client.post("/api/auth/login/", {
            "email": "test@example.com",
            "password": "StrongPass123!",
        })
        assert response.status_code == 200
        assert "access" in response.data
        assert "refresh" in response.data

    def test_login_invalid_credentials(self, api_client, user):
        response = api_client.post("/api/auth/login/", {
            "email": "test@example.com",
            "password": "wrong",
        })
        assert response.status_code == 401


@pytest.mark.django_db
class TestMe:
    def test_me_authenticated(self, api_client, user):
        api_client.force_authenticate(user=user)
        response = api_client.get("/api/auth/me/")
        assert response.status_code == 200
        assert response.data["email"] == "test@example.com"

    def test_me_unauthenticated(self, api_client):
        response = api_client.get("/api/auth/me/")
        assert response.status_code == 401
