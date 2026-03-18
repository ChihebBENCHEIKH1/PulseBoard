import logging
import time

import requests
from celery import shared_task
from django.utils import timezone

logger = logging.getLogger(__name__)


@shared_task(bind=True, max_retries=3, default_retry_delay=10)
def execute_task(self, run_id: str):
    """Execute a task run based on its definition config."""
    from .models import TaskRun

    run = TaskRun.objects.select_related("task_definition").get(id=run_id)
    run.status = TaskRun.Status.RUNNING
    run.started_at = timezone.now()
    run.celery_task_id = self.request.id
    run.save(update_fields=["status", "started_at", "celery_task_id"])

    _broadcast_status(run)

    definition = run.task_definition
    start = time.monotonic()

    try:
        result = _dispatch(definition.task_type, definition.config)
        elapsed_ms = int((time.monotonic() - start) * 1000)

        run.status = TaskRun.Status.SUCCESS
        run.result = result
        run.duration_ms = elapsed_ms
        run.completed_at = timezone.now()
        run.save(update_fields=["status", "result", "duration_ms", "completed_at"])

        _broadcast_status(run)
        logger.info("Task %s completed in %dms", run.id, elapsed_ms)
        return {"status": "success", "duration_ms": elapsed_ms}

    except Exception as exc:
        elapsed_ms = int((time.monotonic() - start) * 1000)
        run.duration_ms = elapsed_ms
        run.error = str(exc)

        if self.request.retries < definition.max_retries:
            run.status = TaskRun.Status.RETRYING
            run.save(update_fields=["status", "duration_ms", "error"])
            _broadcast_status(run)
            raise self.retry(exc=exc, countdown=10 * (self.request.retries + 1))

        run.status = TaskRun.Status.FAILURE
        run.completed_at = timezone.now()
        run.save(update_fields=["status", "duration_ms", "error", "completed_at"])
        _broadcast_status(run)
        logger.error("Task %s failed: %s", run.id, exc)
        return {"status": "failure", "error": str(exc)}


def _dispatch(task_type: str, config: dict) -> dict:
    """Route execution to the appropriate handler."""
    handlers = {
        "http_request": _handle_http_request,
        "data_export": _handle_data_export,
        "email_send": _handle_email_send,
        "report_generate": _handle_report_generate,
        "cleanup": _handle_cleanup,
        "custom": _handle_custom,
    }
    handler = handlers.get(task_type, _handle_custom)
    return handler(config)


def _handle_http_request(config: dict) -> dict:
    url = config.get("url", "")
    method = config.get("method", "GET").upper()
    headers = config.get("headers", {})
    body = config.get("body")
    timeout = config.get("timeout", 30)

    response = requests.request(method, url, headers=headers, json=body, timeout=timeout)
    return {
        "status_code": response.status_code,
        "body": response.text[:5000],
        "headers": dict(response.headers),
    }


def _handle_data_export(config: dict) -> dict:
    row_count = config.get("row_count", 1000)
    time.sleep(min(row_count / 500, 10))
    return {"rows_exported": row_count, "format": config.get("format", "csv")}


def _handle_email_send(config: dict) -> dict:
    time.sleep(1)
    return {"sent_to": config.get("to", "test@example.com"), "subject": config.get("subject", "No Subject")}


def _handle_report_generate(config: dict) -> dict:
    time.sleep(3)
    return {"report_type": config.get("report_type", "summary"), "pages": 12}


def _handle_cleanup(config: dict) -> dict:
    time.sleep(1)
    return {"cleaned_items": config.get("item_count", 50)}


def _handle_custom(config: dict) -> dict:
    duration = config.get("duration_seconds", 2)
    time.sleep(min(duration, 30))
    return {"message": "Custom task completed", "config": config}


def _broadcast_status(run):
    """Send task status update via Django Channels."""
    try:
        from channels.layers import get_channel_layer
        from asgiref.sync import async_to_sync

        channel_layer = get_channel_layer()
        group_name = f"tasks_{run.task_definition.owner_id}"
        async_to_sync(channel_layer.group_send)(
            group_name,
            {
                "type": "task.status",
                "data": {
                    "run_id": str(run.id),
                    "task_id": str(run.task_definition_id),
                    "task_name": run.task_definition.name,
                    "status": run.status,
                    "attempt": run.attempt,
                    "duration_ms": run.duration_ms,
                    "error": run.error,
                },
            },
        )
    except Exception as e:
        logger.warning("Failed to broadcast status: %s", e)
