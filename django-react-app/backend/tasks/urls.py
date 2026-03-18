from django.urls import include, path
from rest_framework.routers import DefaultRouter

from .views import DashboardView, HealthView, TaskDefinitionViewSet, TaskRunViewSet

router = DefaultRouter()
router.register(r"tasks", TaskDefinitionViewSet, basename="task")
router.register(r"runs", TaskRunViewSet, basename="run")

urlpatterns = [
    path("", include(router.urls)),
    path("dashboard/", DashboardView.as_view(), name="dashboard"),
    path("health/", HealthView.as_view(), name="health"),
]
