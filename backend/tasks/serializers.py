from rest_framework import serializers

from .models import Schedule, TaskDefinition, TaskRun


class ScheduleSerializer(serializers.ModelSerializer):
    class Meta:
        model = Schedule
        fields = ("id", "cron_expression", "interval_value", "interval_unit", "is_enabled", "next_run_at", "last_run_at")
        read_only_fields = ("id", "next_run_at", "last_run_at")


class TaskRunSerializer(serializers.ModelSerializer):
    task_name = serializers.CharField(source="task_definition.name", read_only=True)

    class Meta:
        model = TaskRun
        fields = (
            "id", "task_definition", "task_name", "status", "celery_task_id",
            "attempt", "started_at", "completed_at", "duration_ms",
            "result", "error", "triggered_by", "created_at",
        )
        read_only_fields = fields


class TaskDefinitionSerializer(serializers.ModelSerializer):
    schedule = ScheduleSerializer(required=False, allow_null=True)
    last_run = serializers.SerializerMethodField()
    total_runs = serializers.SerializerMethodField()
    success_rate = serializers.SerializerMethodField()

    class Meta:
        model = TaskDefinition
        fields = (
            "id", "name", "description", "task_type", "config",
            "max_retries", "timeout_seconds", "is_active",
            "schedule", "last_run", "total_runs", "success_rate",
            "created_at", "updated_at",
        )
        read_only_fields = ("id", "created_at", "updated_at")

    def get_last_run(self, obj):
        run = obj.runs.first()
        if run:
            return TaskRunSerializer(run).data
        return None

    def get_total_runs(self, obj):
        return obj.runs.count()

    def get_success_rate(self, obj):
        total = obj.runs.count()
        if total == 0:
            return None
        success = obj.runs.filter(status=TaskRun.Status.SUCCESS).count()
        return round(success / total * 100, 1)

    def create(self, validated_data):
        schedule_data = validated_data.pop("schedule", None)
        validated_data["owner"] = self.context["request"].user
        task_def = TaskDefinition.objects.create(**validated_data)
        if schedule_data:
            Schedule.objects.create(task_definition=task_def, **schedule_data)
        return task_def

    def update(self, instance, validated_data):
        schedule_data = validated_data.pop("schedule", None)
        for attr, value in validated_data.items():
            setattr(instance, attr, value)
        instance.save()

        if schedule_data is not None:
            Schedule.objects.update_or_create(
                task_definition=instance, defaults=schedule_data
            )
        return instance


class DashboardSerializer(serializers.Serializer):
    total_tasks = serializers.IntegerField()
    active_tasks = serializers.IntegerField()
    total_runs = serializers.IntegerField()
    success_count = serializers.IntegerField()
    failure_count = serializers.IntegerField()
    avg_duration_ms = serializers.FloatField()
    success_rate = serializers.FloatField()
    runs_today = serializers.IntegerField()
    recent_runs = TaskRunSerializer(many=True)
    hourly_stats = serializers.ListField()
