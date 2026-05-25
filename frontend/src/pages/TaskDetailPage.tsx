import { useEffect, useState, useCallback } from "react";
import { useParams } from "react-router-dom";
import { format } from "date-fns";
import api from "@/lib/api";
import StatusBadge from "@/components/StatusBadge";
import { useTaskWebSocket } from "@/hooks/useWebSocket";
import toast from "react-hot-toast";

interface TaskDetail {
  id: string;
  name: string;
  description: string;
  task_type: string;
  config: Record<string, unknown>;
  max_retries: number;
  timeout_seconds: number;
  is_active: boolean;
  total_runs: number;
  success_rate: number | null;
  created_at: string;
}

interface Run {
  id: string;
  status: string;
  attempt: number;
  duration_ms: number | null;
  result: unknown;
  error: string;
  triggered_by: string;
  created_at: string;
}

export default function TaskDetailPage() {
  const { id } = useParams<{ id: string }>();
  const [task, setTask] = useState<TaskDetail | null>(null);
  const [runs, setRuns] = useState<Run[]>([]);

  const fetchData = async () => {
    const [taskRes, runsRes] = await Promise.all([
      api.get(`/tasks/${id}/`),
      api.get(`/tasks/${id}/runs/`),
    ]);
    setTask(taskRes.data);
    setRuns(runsRes.data.results);
  };

  useEffect(() => {
    fetchData();
  }, [id]);

  const handleWsMessage = useCallback(() => {
    fetchData();
  }, [id]);

  useTaskWebSocket(handleWsMessage);

  const handleTrigger = async () => {
    try {
      await api.post(`/tasks/${id}/trigger/`);
      toast.success("Task triggered");
      fetchData();
    } catch {
      toast.error("Failed to trigger");
    }
  };

  if (!task) {
    return (
      <div className="flex h-64 items-center justify-center">
        <div className="h-8 w-8 animate-spin rounded-full border-2 border-brand-500 border-t-transparent" />
      </div>
    );
  }

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <div>
          <h1 className="text-2xl font-bold">{task.name}</h1>
          {task.description && (
            <p className="mt-1 text-sm text-gray-500">{task.description}</p>
          )}
        </div>
        <button
          onClick={handleTrigger}
          className="rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium transition hover:bg-brand-700"
        >
          Trigger Run
        </button>
      </div>

      {/* Config card */}
      <div className="grid grid-cols-2 gap-6">
        <div className="rounded-xl border border-gray-800 bg-gray-900 p-6 space-y-3">
          <h2 className="text-sm font-medium text-gray-400">Configuration</h2>
          <div className="grid grid-cols-2 gap-3 text-sm">
            <div>
              <span className="text-gray-500">Type:</span>{" "}
              <span className="capitalize">{task.task_type.replace("_", " ")}</span>
            </div>
            <div>
              <span className="text-gray-500">Active:</span>{" "}
              <span>{task.is_active ? "Yes" : "No"}</span>
            </div>
            <div>
              <span className="text-gray-500">Max Retries:</span> {task.max_retries}
            </div>
            <div>
              <span className="text-gray-500">Timeout:</span> {task.timeout_seconds}s
            </div>
          </div>
          <pre className="mt-3 overflow-auto rounded-lg bg-gray-800 p-3 text-xs text-gray-300">
            {JSON.stringify(task.config, null, 2)}
          </pre>
        </div>

        <div className="rounded-xl border border-gray-800 bg-gray-900 p-6 space-y-3">
          <h2 className="text-sm font-medium text-gray-400">Statistics</h2>
          <div className="grid grid-cols-2 gap-4">
            <div className="rounded-lg bg-gray-800 p-4 text-center">
              <p className="text-2xl font-bold">{task.total_runs}</p>
              <p className="text-xs text-gray-500">Total Runs</p>
            </div>
            <div className="rounded-lg bg-gray-800 p-4 text-center">
              <p className="text-2xl font-bold">
                {task.success_rate != null ? `${task.success_rate}%` : "—"}
              </p>
              <p className="text-xs text-gray-500">Success Rate</p>
            </div>
          </div>
        </div>
      </div>

      {/* Runs table */}
      <div className="rounded-xl border border-gray-800 bg-gray-900">
        <div className="border-b border-gray-800 px-6 py-4">
          <h2 className="text-sm font-medium text-gray-400">Run History</h2>
        </div>
        <table className="w-full">
          <thead>
            <tr className="border-b border-gray-800 text-left text-xs uppercase text-gray-500">
              <th className="px-6 py-3">Status</th>
              <th className="px-6 py-3">Attempt</th>
              <th className="px-6 py-3">Duration</th>
              <th className="px-6 py-3">Triggered By</th>
              <th className="px-6 py-3">Time</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-gray-800">
            {runs.length === 0 ? (
              <tr>
                <td colSpan={5} className="px-6 py-8 text-center text-gray-600">
                  No runs yet
                </td>
              </tr>
            ) : (
              runs.map((run) => (
                <tr key={run.id} className="hover:bg-gray-800/50 transition">
                  <td className="px-6 py-3">
                    <StatusBadge status={run.status} />
                  </td>
                  <td className="px-6 py-3 text-sm">{run.attempt}</td>
                  <td className="px-6 py-3 text-sm">
                    {run.duration_ms != null ? `${run.duration_ms}ms` : "—"}
                  </td>
                  <td className="px-6 py-3 text-sm text-gray-400 capitalize">
                    {run.triggered_by}
                  </td>
                  <td className="px-6 py-3 text-sm text-gray-500">
                    {format(new Date(run.created_at), "MMM d, HH:mm:ss")}
                  </td>
                </tr>
              ))
            )}
          </tbody>
        </table>
      </div>
    </div>
  );
}
