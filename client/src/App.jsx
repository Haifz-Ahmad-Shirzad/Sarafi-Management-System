import { jsx, jsxs } from "react/jsx-runtime";
import { Navigate, Route, Routes } from "react-router-dom";
import { useAuth } from "./auth";
import { Workspace } from "./components/Workspace";
import { LoadingState } from "./components/Shared";
import { CustomersPage } from "./pages/CustomersPage";
import { DashboardPage } from "./pages/DashboardPage";
import { LoginPage } from "./pages/LoginPage";
import { ReportsPage } from "./pages/ReportsPage";
import { TransactionsPage } from "./pages/TransactionsPage";
import { UsersPage } from "./pages/UsersPage";
import { useLocale } from "./locale";
function ProtectedRoute({ permission, children }) {
  const { user, ready, can } = useAuth();
  const { t } = useLocale();
  if (!ready) return /* @__PURE__ */ jsx(LoadingState, {});
  if (!user) return /* @__PURE__ */ jsx(Navigate, { to: "/login", replace: true });
  if (permission && !can(permission)) return /* @__PURE__ */ jsx("div", { className: "access-denied", children: t("accessDenied") });
  return children;
}
function ProtectedWorkspace() {
  return /* @__PURE__ */ jsx(ProtectedRoute, { children: /* @__PURE__ */ jsx(Workspace, {}) });
}
function App() {
  return /* @__PURE__ */ jsxs(Routes, { children: [
    /* @__PURE__ */ jsx(Route, { path: "/login", element: /* @__PURE__ */ jsx(LoginPage, {}) }),
    /* @__PURE__ */ jsxs(Route, { element: /* @__PURE__ */ jsx(ProtectedWorkspace, {}), children: [
      /* @__PURE__ */ jsx(Route, { index: true, element: /* @__PURE__ */ jsx(ProtectedRoute, { permission: "transactions.view", children: /* @__PURE__ */ jsx(DashboardPage, {}) }) }),
      /* @__PURE__ */ jsx(Route, { path: "customers", element: /* @__PURE__ */ jsx(ProtectedRoute, { permission: "customers.view", children: /* @__PURE__ */ jsx(CustomersPage, {}) }) }),
      /* @__PURE__ */ jsx(Route, { path: "transactions", element: /* @__PURE__ */ jsx(ProtectedRoute, { permission: "transactions.view", children: /* @__PURE__ */ jsx(TransactionsPage, {}) }) }),
      /* @__PURE__ */ jsx(Route, { path: "reports", element: /* @__PURE__ */ jsx(ProtectedRoute, { permission: "reports.view", children: /* @__PURE__ */ jsx(ReportsPage, {}) }) }),
      /* @__PURE__ */ jsx(Route, { path: "team", element: /* @__PURE__ */ jsx(ProtectedRoute, { permission: "users.manage", children: /* @__PURE__ */ jsx(UsersPage, {}) }) })
    ] }),
    /* @__PURE__ */ jsx(Route, { path: "*", element: /* @__PURE__ */ jsx(Navigate, { to: "/", replace: true }) })
  ] });
}
export {
  App as default
};
