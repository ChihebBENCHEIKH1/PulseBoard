import pytest
from django.contrib.auth import get_user_model
from rest_framework.test import APIClient

from tasks.models import TaskDefinition, TaskRun

User = get_user_model()


@pytest.fixture
def api_client():
    return APIClient()


@pytest.fixture
def user(db):
    return User.objects.create_user(
        email="test@example.com", username="testuser", password="StrongPass123!"
    )


@pytest.fixture
def auth_client(api_client, user):
    api_client.force_authenticate(user=user)
    return api_client


@pytest.fixture
def task_def(user):
    return TaskDefinition.objects.create(
        owner=user,
        name="Test HTTP Task",
        task_type="http_request",
        config={"url": "https://httpbin.org/get", "method": "GET"},
    )


@pytest.mark.django_db
class TestTaskDefinitionAPI:
    def test_create_task(self, auth_client):
        response = auth_client.post("/api/tasks/", {
            "name": "My Task",
            "task_type": "custom",
            "config": {"duration_seconds": 2},
        }, format="json")
        assert response.status_code == 201
        assert response.data["name"] == "My Task"

    def test_list_tasks(self, auth_client, task_def):
        response = auth_client.get("/api/tasks/")
        assert response.status_code == 200
        assert len(response.data["results"]) == 1

    def test_retrieve_task(self, auth_client, task_def):
        response = auth_client.get(f"/api/tasks/{task_def.id}/")
        assert response.status_code == 200
        assert response.data["name"] == "Test HTTP Task"

    def test_update_task(self, auth_client, task_def):
        response = auth_client.patch(
            f"/api/tasks/{task_def.id}/",
            {"name": "Updated Name"},
            format="json",
        )
        assert response.status_code == 200
        assert response.data["name"] == "Updated Name"

    def test_delete_task(self, auth_client, task_def):
        response = auth_client.delete(f"/api/tasks/{task_def.id}/")
        assert response.status_code == 204

    def test_isolation_between_users(self, api_client, task_def):
        other_user = User.objects.create_user(
            email="other@example.com", username="other", password="StrongPass123!"
        )
        api_client.force_authenticate(user=other_user)
        response = api_client.get("/api/tasks/")
        assert len(response.data["results"]) == 0

    def test_unauthenticated(self, api_client):
        response = api_client.get("/api/tasks/")
        assert response.status_code == 401


@pytest.mark.django_db
class TestTaskRunAPI:
    def test_list_runs(self, auth_client, task_def):
        TaskRun.objects.create(task_definition=task_def, status="success")
        response = auth_client.get("/api/runs/")
        assert response.status_code == 200
        assert len(response.data["results"]) == 1

    def test_cancel_pending_run(self, auth_client, task_def):
        run = TaskRun.objects.create(task_definition=task_def, status="pending")
        response = auth_client.post(f"/api/runs/{run.id}/cancel/")
        assert response.status_code == 200
        assert response.data["status"] == "cancelled"

    def test_cannot_cancel_completed_run(self, auth_client, task_def):
        run = TaskRun.objects.create(task_definition=task_def, status="success")
        response = auth_client.post(f"/api/runs/{run.id}/cancel/")
        assert response.status_code == 400


@pytest.mark.django_db
class TestDashboard:
    def test_dashboard(self, auth_client, task_def):
        TaskRun.objects.create(task_definition=task_def, status="success", duration_ms=100)
        TaskRun.objects.create(task_definition=task_def, status="failure", duration_ms=200)
        response = auth_client.get("/api/dashboard/")
        assert response.status_code == 200
        assert response.data["total_tasks"] == 1
        assert response.data["total_runs"] == 2
        assert response.data["success_rate"] == 50.0


@pytest.mark.django_db
class TestHealth:
    def test_health_endpoint(self, api_client):
        response = api_client.get("/api/health/")
        assert response.status_code in (200, 503)
        assert "status" in response.data
