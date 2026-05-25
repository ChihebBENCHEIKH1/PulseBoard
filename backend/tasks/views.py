from datetime import timedelta

from django.db.models import Avg, Count, Q
from django.db.models.functions import TruncHour
from django.utils import timezone
from rest_framework import permissions, status, viewsets
from rest_framework.decorators import action
from rest_framework.response import Response
from rest_framework.views import APIView

from .celery_tasks import execute_task
from .models import TaskDefinition, TaskRun
from .serializers import DashboardSerializer, TaskDefinitionSerializer, TaskRunSerializer


class TaskDefinitionViewSet(viewsets.ModelViewSet):
    serializer_class = TaskDefinitionSerializer

    def get_queryset(self):
        return (
            TaskDefinition.objects.filter(owner=self.request.user)
            .select_related("schedule")
            .prefetch_related("runs")
        )

    @action(detail=True, methods=["post"])
    def trigger(self, request, pk=None):
        """Manually trigger a task execution."""
        task_def = self.get_object()
        if not task_def.is_active:
            return Response(
                {"error": "Task is not active"}, status=status.HTTP_400_BAD_REQUEST
            )

        run = TaskRun.objects.create(
            task_definition=task_def,
            triggered_by="manual",
        )
        execute_task.delay(str(run.id))

        return Response(
            TaskRunSerializer(run).data,
            status=status.HTTP_202_ACCEPTED,
        )

    @action(detail=True, methods=["get"])
    def runs(self, request, pk=None):
        """List runs for a specific task definition."""
        task_def = self.get_object()
        runs = task_def.runs.all()

        status_filter = request.query_params.get("status")
        if status_filter:
            runs = runs.filter(status=status_filter)

        page = self.paginate_queryset(runs)
        if page is not None:
            serializer = TaskRunSerializer(page, many=True)
            return self.get_paginated_response(serializer.data)

        serializer = TaskRunSerializer(runs, many=True)
        return Response(serializer.data)


class TaskRunViewSet(viewsets.ReadOnlyModelViewSet):
    serializer_class = TaskRunSerializer

    def get_queryset(self):
        return TaskRun.objects.filter(
            task_definition__owner=self.request.user
        ).select_related("task_definition")

    @action(detail=True, methods=["post"])
    def cancel(self, request, pk=None):
        """Cancel a pending or running task."""
        run = self.get_object()
        if run.status not in (TaskRun.Status.PENDING, TaskRun.Status.RUNNING):
            return Response(
                {"error": "Can only cancel pending or running tasks"},
                status=status.HTTP_400_BAD_REQUEST,
            )

        from pulseboard.celery import app as celery_app

        if run.celery_task_id:
            celery_app.control.revoke(run.celery_task_id, terminate=True)

        run.status = TaskRun.Status.CANCELLED
        run.completed_at = timezone.now()
        run.save(update_fields=["status", "completed_at"])

        return Response(TaskRunSerializer(run).data)


class DashboardView(APIView):
    def get(self, request):
        user = request.user
        now = timezone.now()
        today_start = now.replace(hour=0, minute=0, second=0, microsecond=0)
        last_24h = now - timedelta(hours=24)

        task_qs = TaskDefinition.objects.filter(owner=user)
        run_qs = TaskRun.objects.filter(task_definition__owner=user)

        total_runs = run_qs.count()
        success_count = run_qs.filter(status=TaskRun.Status.SUCCESS).count()
        failure_count = run_qs.filter(status=TaskRun.Status.FAILURE).count()

        avg_duration = run_qs.filter(
            duration_ms__isnull=False
        ).aggregate(avg=Avg("duration_ms"))["avg"] or 0

        hourly_stats = (
            run_qs.filter(created_at__gte=last_24h)
            .annotate(hour=TruncHour("created_at"))
            .values("hour")
            .annotate(
                count=Count("id"),
                successes=Count("id", filter=Q(status=TaskRun.Status.SUCCESS)),
                failures=Count("id", filter=Q(status=TaskRun.Status.FAILURE)),
            )
            .order_by("hour")
        )

        data = {
            "total_tasks": task_qs.count(),
            "active_tasks": task_qs.filter(is_active=True).count(),
            "total_runs": total_runs,
            "success_count": success_count,
            "failure_count": failure_count,
            "avg_duration_ms": round(avg_duration, 1),
            "success_rate": round(success_count / total_runs * 100, 1) if total_runs > 0 else 0,
            "runs_today": run_qs.filter(created_at__gte=today_start).count(),
            "recent_runs": run_qs[:10],
            "hourly_stats": list(hourly_stats),
        }

        serializer = DashboardSerializer(data)
        return Response(serializer.data)


class HealthView(APIView):
    permission_classes = (permissions.AllowAny,)

    def get(self, request):
        health = {"status": "healthy", "timestamp": timezone.now().isoformat()}

        # Check DB
        try:
            from django.db import connection
            with connection.cursor() as cursor:
                cursor.execute("SELECT 1")
            health["database"] = "connected"
        except Exception:
            health["database"] = "disconnected"
            health["status"] = "degraded"

        # Check Redis
        try:
            from django.core.cache import cache
            cache.set("health_check", "ok", 10)
            health["redis"] = "connected"
        except Exception:
            health["redis"] = "disconnected"
            health["status"] = "degraded"

        # Check Celery
        try:
            from pulseboard.celery import app as celery_app
            inspector = celery_app.control.inspect(timeout=2)
            workers = inspector.active_queues()
            health["celery"] = "connected" if workers else "no_workers"
        except Exception:
            health["celery"] = "disconnected"

        status_code = 200 if health["status"] == "healthy" else 503
        return Response(health, status=status_code)
