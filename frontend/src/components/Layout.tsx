import { NavLink, Outlet } from "react-router-dom";
import { useAuthStore } from "@/stores/authStore";
import clsx from "clsx";

const navItems = [
  { to: "/", label: "Dashboard", icon: "📊" },
  { to: "/tasks", label: "Tasks", icon: "⚡" },
  { to: "/runs", label: "Runs", icon: "📋" },
];

export default function Layout() {
  const { user, logout } = useAuthStore();

  return (
    <div className="flex h-screen">
      {/* Sidebar */}
      <aside className="flex w-64 flex-col border-r border-gray-800 bg-gray-900">
        <div className="flex h-16 items-center gap-2 px-6">
          <div className="h-8 w-8 rounded-lg bg-brand-600 flex items-center justify-center text-sm font-bold">
            P
          </div>
          <span className="text-lg font-semibold">PulseBoard</span>
        </div>

        <nav className="flex-1 px-3 py-4 space-y-1">
          {navItems.map((item) => (
            <NavLink
              key={item.to}
              to={item.to}
              end={item.to === "/"}
              className={({ isActive }) =>
                clsx(
                  "flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition",
                  isActive
                    ? "bg-brand-600/20 text-brand-400"
                    : "text-gray-400 hover:bg-gray-800 hover:text-gray-200"
                )
              }
            >
              <span>{item.icon}</span>
              {item.label}
            </NavLink>
          ))}
        </nav>

        <div className="border-t border-gray-800 p-4">
          <div className="flex items-center justify-between">
            <span className="text-sm text-gray-400 truncate">{user?.email}</span>
            <button
              onClick={logout}
              className="text-xs text-gray-500 hover:text-red-400 transition"
            >
              Logout
            </button>
          </div>
        </div>
      </aside>

      {/* Main content */}
      <main className="flex-1 overflow-auto bg-gray-950 p-8">
        <Outlet />
      </main>
    </div>
  );
}
