from django.contrib import admin

from .models import Schedule, TaskDefinition, TaskRun


@admin.register(TaskDefinition)
class TaskDefinitionAdmin(admin.ModelAdmin):
    list_display = ("name", "task_type", "owner", "is_active", "created_at")
    list_filter = ("task_type", "is_active")
    search_fields = ("name",)


@admin.register(Schedule)
class ScheduleAdmin(admin.ModelAdmin):
    list_display = ("task_definition", "cron_expression", "is_enabled", "next_run_at")
    list_filter = ("is_enabled",)


@admin.register(TaskRun)
class TaskRunAdmin(admin.ModelAdmin):
    list_display = ("id", "task_definition", "status", "attempt", "duration_ms", "created_at")
    list_filter = ("status",)
    readonly_fields = ("celery_task_id",)
