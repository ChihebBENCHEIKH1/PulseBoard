import { useEffect, useState, FormEvent } from "react";
import { Link } from "react-router-dom";
import api from "@/lib/api";
import StatusBadge from "@/components/StatusBadge";
import toast from "react-hot-toast";

interface TaskDef {
  id: string;
  name: string;
  description: string;
  task_type: string;
  is_active: boolean;
  total_runs: number;
  success_rate: number | null;
  last_run: { status: string; created_at: string } | null;
  created_at: string;
}

const TASK_TYPES = [
  { value: "http_request", label: "HTTP Request" },
  { value: "data_export", label: "Data Export" },
  { value: "email_send", label: "Email Send" },
  { value: "report_generate", label: "Report Generate" },
  { value: "cleanup", label: "Cleanup" },
  { value: "custom", label: "Custom" },
];

export default function TasksPage() {
  const [tasks, setTasks] = useState<TaskDef[]>([]);
  const [loading, setLoading] = useState(true);
  const [showCreate, setShowCreate] = useState(false);

  // Create form
  const [name, setName] = useState("");
  const [description, setDescription] = useState("");
  const [taskType, setTaskType] = useState("http_request");
  const [config, setConfig] = useState('{"url": "https://httpbin.org/get", "method": "GET"}');

  const fetchTasks = async () => {
    const { data } = await api.get("/tasks/");
    setTasks(data.results);
    setLoading(false);
  };

  useEffect(() => {
    fetchTasks();
  }, []);

  const handleCreate = async (e: FormEvent) => {
    e.preventDefault();
    try {
      const parsedConfig = JSON.parse(config);
      await api.post("/tasks/", {
        name,
        description,
        task_type: taskType,
        config: parsedConfig,
      });
      toast.success("Task created");
      setShowCreate(false);
      setName("");
      setDescription("");
      fetchTasks();
    } catch {
      toast.error("Failed to create task");
    }
  };

  const handleTrigger = async (id: string) => {
    try {
      await api.post(`/tasks/${id}/trigger/`);
      toast.success("Task triggered");
      fetchTasks();
    } catch {
      toast.error("Failed to trigger task");
    }
  };

  if (loading) {
    return (
      <div className="flex h-64 items-center justify-center">
        <div className="h-8 w-8 animate-spin rounded-full border-2 border-brand-500 border-t-transparent" />
      </div>
    );
  }

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <h1 className="text-2xl font-bold">Tasks</h1>
        <button
          onClick={() => setShowCreate(!showCreate)}
          className="rounded-lg bg-brand-600 px-4 py-2 text-sm font-medium transition hover:bg-brand-700"
        >
          {showCreate ? "Cancel" : "+ New Task"}
        </button>
      </div>

      {/* Create form */}
      {showCreate && (
        <form
          onSubmit={handleCreate}
          className="space-y-4 rounded-xl border border-gray-800 bg-gray-900 p-6"
        >
          <div className="grid grid-cols-2 gap-4">
            <input
              type="text"
              placeholder="Task name"
              value={name}
              onChange={(e) => setName(e.target.value)}
              required
              className="rounded-lg border border-gray-700 bg-gray-800 px-4 py-2.5 text-sm focus:border-brand-500 focus:outline-none"
            />
            <select
              value={taskType}
              onChange={(e) => setTaskType(e.target.value)}
              className="rounded-lg border border-gray-700 bg-gray-800 px-4 py-2.5 text-sm focus:border-brand-500 focus:outline-none"
            >
              {TASK_TYPES.map((t) => (
                <option key={t.value} value={t.value}>
                  {t.label}
                </option>
              ))}
            </select>
          </div>
          <input
            type="text"
            placeholder="Description"
            value={description}
            onChange={(e) => setDescription(e.target.value)}
            className="w-full rounded-lg border border-gray-700 bg-gray-800 px-4 py-2.5 text-sm focus:border-brand-500 focus:outline-none"
          />
          <textarea
            placeholder='Config (JSON) e.g. {"url": "https://httpbin.org/get"}'
            value={config}
            onChange={(e) => setConfig(e.target.value)}
            rows={3}
            className="w-full rounded-lg border border-gray-700 bg-gray-800 px-4 py-2.5 font-mono text-sm focus:border-brand-500 focus:outline-none"
          />
          <button
            type="submit"
            className="rounded-lg bg-brand-600 px-6 py-2.5 text-sm font-medium transition hover:bg-brand-700"
          >
            Create Task
          </button>
        </form>
      )}

      {/* Tasks table */}
      <div className="rounded-xl border border-gray-800 bg-gray-900">
        <table className="w-full">
          <thead>
            <tr className="border-b border-gray-800 text-left text-xs uppercase text-gray-500">
              <th className="px-6 py-3">Name</th>
              <th className="px-6 py-3">Type</th>
              <th className="px-6 py-3">Runs</th>
              <th className="px-6 py-3">Success Rate</th>
              <th className="px-6 py-3">Last Run</th>
              <th className="px-6 py-3">Actions</th>
            </tr>
          </thead>
          <tbody className="divide-y divide-gray-800">
            {tasks.length === 0 ? (
              <tr>
                <td colSpan={6} className="px-6 py-8 text-center text-gray-600">
                  No tasks yet. Create one to get started!
                </td>
              </tr>
            ) : (
              tasks.map((task) => (
                <tr key={task.id} className="hover:bg-gray-800/50 transition">
                  <td className="px-6 py-4">
                    <Link
                      to={`/tasks/${task.id}`}
                      className="font-medium text-brand-400 hover:underline"
                    >
                      {task.name}
                    </Link>
                    {task.description && (
                      <p className="mt-0.5 text-xs text-gray-500 truncate max-w-xs">
                        {task.description}
                      </p>
                    )}
                  </td>
                  <td className="px-6 py-4 text-sm text-gray-400">
                    {task.task_type.replace("_", " ")}
                  </td>
                  <td className="px-6 py-4 text-sm">{task.total_runs}</td>
                  <td className="px-6 py-4 text-sm">
                    {task.success_rate != null ? `${task.success_rate}%` : "—"}
                  </td>
                  <td className="px-6 py-4">
                    {task.last_run ? (
                      <StatusBadge status={task.last_run.status} />
                    ) : (
                      <span className="text-sm text-gray-600">Never</span>
                    )}
                  </td>
                  <td className="px-6 py-4">
                    <button
                      onClick={() => handleTrigger(task.id)}
                      className="rounded-md bg-brand-600/20 px-3 py-1 text-xs font-medium text-brand-400 transition hover:bg-brand-600/30"
                    >
                      Trigger
                    </button>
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
