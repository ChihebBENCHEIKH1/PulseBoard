import uuid

from django.conf import settings
from django.db import models


class TaskDefinition(models.Model):
    """A reusable task template that users create."""

    class TaskType(models.TextChoices):
        HTTP_REQUEST = "http_request", "HTTP Request"
        DATA_EXPORT = "data_export", "Data Export"
        EMAIL_SEND = "email_send", "Email Send"
        REPORT_GENERATE = "report_generate", "Report Generate"
        CLEANUP = "cleanup", "Cleanup"
        CUSTOM = "custom", "Custom"

    id = models.UUIDField(primary_key=True, default=uuid.uuid4, editable=False)
    owner = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.CASCADE, related_name="task_definitions")
    name = models.CharField(max_length=255)
    description = models.TextField(blank=True)
    task_type = models.CharField(max_length=30, choices=TaskType.choices, default=TaskType.CUSTOM)
    config = models.JSONField(default=dict, help_text="Task-specific configuration (URL, headers, params, etc.)")
    max_retries = models.PositiveIntegerField(default=3)
    timeout_seconds = models.PositiveIntegerField(default=60)
    is_active = models.BooleanField(default=True)
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    class Meta:
        db_table = "task_definitions"
        ordering = ["-created_at"]
        indexes = [
            models.Index(fields=["owner", "-created_at"]),
            models.Index(fields=["task_type"]),
        ]

    def __str__(self):
        return f"{self.name} ({self.task_type})"


class Schedule(models.Model):
    """Cron-like schedule attached to a TaskDefinition."""

    class IntervalUnit(models.TextChoices):
        MINUTES = "minutes", "Minutes"
        HOURS = "hours", "Hours"
        DAYS = "days", "Days"

    id = models.UUIDField(primary_key=True, default=uuid.uuid4, editable=False)
    task_definition = models.OneToOneField(TaskDefinition, on_delete=models.CASCADE, related_name="schedule")
    cron_expression = models.CharField(max_length=100, blank=True, help_text="Cron expression (e.g. '*/5 * * * *')")
    interval_value = models.PositiveIntegerField(null=True, blank=True)
    interval_unit = models.CharField(max_length=10, choices=IntervalUnit.choices, blank=True)
    is_enabled = models.BooleanField(default=True)
    next_run_at = models.DateTimeField(null=True, blank=True)
    last_run_at = models.DateTimeField(null=True, blank=True)
    created_at = models.DateTimeField(auto_now_add=True)

    class Meta:
        db_table = "schedules"

    def __str__(self):
        return f"Schedule for {self.task_definition.name}"


class TaskRun(models.Model):
    """A single execution instance of a TaskDefinition."""

    class Status(models.TextChoices):
        PENDING = "pending", "Pending"
        RUNNING = "running", "Running"
        SUCCESS = "success", "Success"
        FAILURE = "failure", "Failure"
        RETRYING = "retrying", "Retrying"
        CANCELLED = "cancelled", "Cancelled"
        TIMEOUT = "timeout", "Timeout"

    id = models.UUIDField(primary_key=True, default=uuid.uuid4, editable=False)
    task_definition = models.ForeignKey(TaskDefinition, on_delete=models.CASCADE, related_name="runs")
    status = models.CharField(max_length=20, choices=Status.choices, default=Status.PENDING)
    celery_task_id = models.CharField(max_length=255, blank=True, db_index=True)
    attempt = models.PositiveIntegerField(default=1)
    started_at = models.DateTimeField(null=True, blank=True)
    completed_at = models.DateTimeField(null=True, blank=True)
    duration_ms = models.PositiveIntegerField(null=True, blank=True)
    result = models.JSONField(null=True, blank=True)
    error = models.TextField(blank=True)
    triggered_by = models.CharField(max_length=20, default="manual", help_text="manual, schedule, api")
    created_at = models.DateTimeField(auto_now_add=True)

    class Meta:
        db_table = "task_runs"
        ordering = ["-created_at"]
        indexes = [
            models.Index(fields=["task_definition", "-created_at"]),
            models.Index(fields=["status"]),
            models.Index(fields=["celery_task_id"]),
        ]

    def __str__(self):
        return f"Run {self.id} — {self.status}"
