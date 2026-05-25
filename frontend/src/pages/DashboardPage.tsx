import { useEffect, useState, useCallback } from "react";
import {
  BarChart,
  Bar,
  XAxis,
  YAxis,
  CartesianGrid,
  Tooltip,
  ResponsiveContainer,
  PieChart,
  Pie,
  Cell,
} from "recharts";
import { format } from "date-fns";
import api from "@/lib/api";
import StatusBadge from "@/components/StatusBadge";
import { useTaskWebSocket } from "@/hooks/useWebSocket";

interface DashboardData {
  total_tasks: number;
  active_tasks: number;
  total_runs: number;
  success_count: number;
  failure_count: number;
  avg_duration_ms: number;
  success_rate: number;
  runs_today: number;
  recent_runs: Array<{
    id: string;
    task_name: string;
    status: string;
    duration_ms: number | null;
    created_at: string;
  }>;
  hourly_stats: Array<{
    hour: string;
    count: number;
    successes: number;
    failures: number;
  }>;
}

const COLORS = ["#10b981", "#ef4444", "#f59e0b", "#6366f1"];

export default function DashboardPage() {
  const [data, setData] = useState<DashboardData | null>(null);
  const [loading, setLoading] = useState(true);

  const fetchData = async () => {
    try {
      const { data } = await api.get("/dashboard/");
      setData(data);
    } finally {
      setLoading(false);
    }
  };

  useEffect(() => {
    fetchData();
  }, []);

  const handleWsMessage = useCallback(() => {
    fetchData();
  }, []);

  useTaskWebSocket(handleWsMessage);

  if (loading) {
    return (
      <div className="flex h-64 items-center justify-center">
        <div className="h-8 w-8 animate-spin rounded-full border-2 border-brand-500 border-t-transparent" />
      </div>
    );
  }

  if (!data) return null;

  const pieData = [
    { name: "Success", value: data.success_count },
    { name: "Failure", value: data.failure_count },
    { name: "Other", value: data.total_runs - data.success_count - data.failure_count },
  ].filter((d) => d.value > 0);

  const hourlyData = data.hourly_stats.map((s) => ({
    ...s,
    hour: format(new Date(s.hour), "HH:mm"),
  }));

  return (
    <div className="space-y-8">
      <h1 className="text-2xl font-bold">Dashboard</h1>

      {/* Stats cards */}
      <div className="grid grid-cols-4 gap-4">
        {[
          { label: "Total Tasks", value: data.total_tasks, color: "brand" },
          { label: "Runs Today", value: data.runs_today, color: "blue" },
          { label: "Success Rate", value: `${data.success_rate}%`, color: "emerald" },
          { label: "Avg Duration", value: `${Math.round(data.avg_duration_ms)}ms`, color: "amber" },
        ].map((stat) => (
          <div
            key={stat.label}
            className="rounded-xl border border-gray-800 bg-gray-900 p-6"
          >
            <p className="text-sm text-gray-500">{stat.label}</p>
            <p className="mt-1 text-3xl font-bold">{stat.value}</p>
          </div>
        ))}
      </div>

      {/* Charts */}
      <div className="grid grid-cols-3 gap-6">
        <div className="col-span-2 rounded-xl border border-gray-800 bg-gray-900 p-6">
          <h2 className="mb-4 text-sm font-medium text-gray-400">Task Runs (Last 24h)</h2>
          <ResponsiveContainer width="100%" height={280}>
            <BarChart data={hourlyData}>
              <CartesianGrid strokeDasharray="3 3" stroke="#1f2937" />
              <XAxis dataKey="hour" stroke="#6b7280" fontSize={12} />
              <YAxis stroke="#6b7280" fontSize={12} />
              <Tooltip
                contentStyle={{ backgroundColor: "#111827", border: "1px solid #374151", borderRadius: "8px" }}
                labelStyle={{ color: "#9ca3af" }}
              />
              <Bar dataKey="successes" fill="#10b981" radius={[4, 4, 0, 0]} />
              <Bar dataKey="failures" fill="#ef4444" radius={[4, 4, 0, 0]} />
            </BarChart>
          </ResponsiveContainer>
        </div>

        <div className="rounded-xl border border-gray-800 bg-gray-900 p-6">
          <h2 className="mb-4 text-sm font-medium text-gray-400">Run Distribution</h2>
          {pieData.length > 0 ? (
            <ResponsiveContainer width="100%" height={280}>
              <PieChart>
                <Pie
                  data={pieData}
                  cx="50%"
                  cy="50%"
                  innerRadius={60}
                  outerRadius={100}
                  dataKey="value"
                  stroke="none"
                >
                  {pieData.map((_, index) => (
                    <Cell key={index} fill={COLORS[index % COLORS.length]} />
                  ))}
                </Pie>
                <Tooltip
                  contentStyle={{ backgroundColor: "#111827", border: "1px solid #374151", borderRadius: "8px" }}
                />
              </PieChart>
            </ResponsiveContainer>
          ) : (
            <div className="flex h-[280px] items-center justify-center text-gray-600">
              No data yet
            </div>
          )}
        </div>
      </div>

      {/* Recent runs */}
      <div className="rounded-xl border border-gray-800 bg-gray-900">
        <div className="border-b border-gray-800 px-6 py-4">
          <h2 className="text-sm font-medium text-gray-400">Recent Runs</h2>
        </div>
        <div className="divide-y divide-gray-800">
          {data.recent_runs.length === 0 ? (
            <div className="px-6 py-8 text-center text-gray-600">No runs yet. Create a task and trigger it!</div>
          ) : (
            data.recent_runs.map((run) => (
              <div key={run.id} className="flex items-center justify-between px-6 py-3">
                <div className="flex items-center gap-4">
                  <StatusBadge status={run.status} />
                  <span className="text-sm font-medium">{run.task_name}</span>
                </div>
                <div className="flex items-center gap-6 text-sm text-gray-500">
                  {run.duration_ms != null && <span>{run.duration_ms}ms</span>}
                  <span>{format(new Date(run.created_at), "MMM d, HH:mm:ss")}</span>
                </div>
              </div>
            ))
          )}
        </div>
      </div>
    </div>
  );
}
