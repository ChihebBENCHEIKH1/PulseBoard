import { useEffect, useState, useCallback } from "react";
import { format } from "date-fns";
import api from "@/lib/api";
import StatusBadge from "@/components/StatusBadge";
import { useTaskWebSocket } from "@/hooks/useWebSocket";

interface Run {
  id: string;
  task_name: string;
  task_definition: string;
  status: string;
  attempt: number;
  duration_ms: number | null;
  triggered_by: string;
  created_at: string;
  error: string;
}

export default function RunsPage() {
  const [runs, setRuns] = useState<Run[]>([]);
  const [loading, setLoading] = useState(true);
  const [statusFilter, setStatusFilter] = useState("");

  const fetchRuns = async () => {
    const params = statusFilter ? { status: statusFilter } : {};
    const { data } = await api.get("/runs/", { params });
    setRuns(data.results);
    setLoading(false);
  };

  useEffect(() => {
    fetchRuns();
  }, [statusFilter]);

  const handleWsMessage = useCallback(() => {
    fetchRuns();
  }, [statusFilter]);

  useTaskWebSocket(handleWsMessage);

  const handleCancel = async (id: string) => {
    await api.post(`/runs/${id}/cancel/`);
    fetchRuns();
  };

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <h1 className="text-2xl font-bold">All Runs</h1>
        <select
          value={statusFilter}
          onChange={(e) => setStatusFilter(e.target.value)}
          className="rounded-lg border border-gray-700 bg-gray-800 px-3 py-2 text-sm focus:border-brand-500 focus:outline-none"
        >
          <option value="">All statuses</option>
          <option value="pending">Pending</option>
          <option value="running">Running</option>
          <option value="success">Success</option>
          <option value="failure">Failure</option>
          <option value="retrying">Retrying</option>
          <option value="cancelled">Cancelled</option>
        </select>
      </div>

      <div className="rounded-xl border border-gray-800 bg-gray-900">
        {loading ? (
          <div className="flex h-64 items-center justify-center">
            <div className="h-8 w-8 animate-spin rounded-full border-2 border-brand-500 border-t-transparent" />
          </div>
        ) : (
          <table className="w-full">
            <thead>
              <tr className="border-b border-gray-800 text-left text-xs uppercase text-gray-500">
                <th className="px-6 py-3">Task</th>
                <th className="px-6 py-3">Status</th>
                <th className="px-6 py-3">Attempt</th>
                <th className="px-6 py-3">Duration</th>
                <th className="px-6 py-3">Trigger</th>
                <th className="px-6 py-3">Time</th>
                <th className="px-6 py-3">Actions</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-800">
              {runs.length === 0 ? (
                <tr>
                  <td colSpan={7} className="px-6 py-8 text-center text-gray-600">
                    No runs found
                  </td>
                </tr>
              ) : (
                runs.map((run) => (
                  <tr key={run.id} className="hover:bg-gray-800/50 transition">
                    <td className="px-6 py-3 text-sm font-medium">{run.task_name}</td>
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
                    <td className="px-6 py-3">
                      {(run.status === "pending" || run.status === "running") && (
                        <button
                          onClick={() => handleCancel(run.id)}
                          className="text-xs text-red-400 hover:text-red-300"
                        >
                          Cancel
                        </button>
                      )}
                    </td>
                  </tr>
                ))
              )}
            </tbody>
          </table>
        )}
      </div>
    </div>
  );
}
