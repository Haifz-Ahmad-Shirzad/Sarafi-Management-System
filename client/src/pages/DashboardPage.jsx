import { Fragment, jsx, jsxs } from "react/jsx-runtime";
import { useQuery } from "@tanstack/react-query";
import { Link } from "react-router-dom";
import {
  Area,
  AreaChart,
  CartesianGrid,
  ResponsiveContainer,
  Tooltip,
  XAxis,
  YAxis
} from "recharts";
import {
  LuArrowDownLeft,
  LuArrowLeftRight,
  LuArrowUpRight,
  LuCircleDollarSign,
  LuClock3,
  LuPlus,
  LuUsers
} from "react-icons/lu";
import { managementApi } from "../api";
import { useAuth } from "../auth";
import { useLocale } from "../locale";
import { ErrorState, PageHeader, SkeletonState } from "../components/Shared";
function DashboardPage() {
  const { t, locale } = useLocale();
  const dateLocale = locale === "ps" ? "ps-AF" : locale === "fa" ? "fa-AF" : "en";
  const { user, can } = useAuth();
  const { data, isLoading, isError } = useQuery({ queryKey: ["dashboard"], queryFn: managementApi.dashboard });
  if (isLoading) return /* @__PURE__ */ jsx(SkeletonState, { variant: "dashboard" });
  if (isError || !data) return /* @__PURE__ */ jsx(ErrorState, {});
  const stats = [
    { label: t("registeredCustomers"), value: data.stats.customers, icon: LuUsers, detail: t("customers"), tone: "violet" },
    { label: t("totalTransactions"), value: data.stats.transactions, icon: LuArrowLeftRight, detail: t("transactions"), tone: "blue" },
    { label: t("todaysTransactions"), value: data.stats.today, icon: LuClock3, detail: t("today"), tone: "amber" },
    { label: t("completedTransactions"), value: data.stats.completed, icon: LuCircleDollarSign, detail: t("completed"), tone: "green" }
  ];
  return /* @__PURE__ */ jsxs(Fragment, { children: [
    /* @__PURE__ */ jsx(PageHeader, { eyebrow: `${t("dashboard")} / ${(/* @__PURE__ */ new Date()).toLocaleDateString(dateLocale)}`, title: `${t("welcome")}, ${user?.name.split(" ")[0]}`, description: t("subtitle"), children: can("transactions.manage") && /* @__PURE__ */ jsxs(Link, { className: "button button--primary", to: "/transactions?new=1", children: [
      /* @__PURE__ */ jsx(LuPlus, {}),
      t("newExchange")
    ] }) }),
    /* @__PURE__ */ jsx("section", { className: "stats-grid", children: stats.map(({ label, value, icon: Icon, detail, tone }) => /* @__PURE__ */ jsxs("article", { className: "stat-card", children: [
      /* @__PURE__ */ jsx("div", { className: `stat-card__icon stat-card__icon--${tone}`, children: /* @__PURE__ */ jsx(Icon, {}) }),
      /* @__PURE__ */ jsx("span", { className: "stat-card__label", children: label }),
      /* @__PURE__ */ jsx("div", { className: "stat-card__value", children: new Intl.NumberFormat(dateLocale).format(value) }),
      /* @__PURE__ */ jsxs("span", { className: "stat-card__detail", children: [
        /* @__PURE__ */ jsx("span", { className: "status-dot status-dot--green" }),
        detail
      ] })
    ] }, label)) }),
    /* @__PURE__ */ jsxs("section", { className: "dashboard-grid", children: [
      /* @__PURE__ */ jsxs("article", { className: "panel chart-panel", children: [
        /* @__PURE__ */ jsxs("div", { className: "panel-heading", children: [
          /* @__PURE__ */ jsxs("div", { children: [
            /* @__PURE__ */ jsx("span", { className: "eyebrow", children: t("lastSevenDays") }),
            /* @__PURE__ */ jsx("h2", { children: t("totalTransactions") })
          ] }),
          /* @__PURE__ */ jsxs("span", { className: "period-chip", children: [
            t("sevenDays"),
            " ",
            /* @__PURE__ */ jsx(LuArrowUpRight, {})
          ] })
        ] }),
        /* @__PURE__ */ jsx("div", { className: "chart-area", children: /* @__PURE__ */ jsx(ResponsiveContainer, { width: "100%", height: "100%", children: /* @__PURE__ */ jsxs(AreaChart, { data: data.chart, margin: { top: 12, right: 12, left: -18, bottom: 0 }, children: [
          /* @__PURE__ */ jsx("defs", { children: /* @__PURE__ */ jsxs("linearGradient", { id: "activityFill", x1: "0", y1: "0", x2: "0", y2: "1", children: [
            /* @__PURE__ */ jsx("stop", { offset: "0%", stopColor: "#315a7d", stopOpacity: 0.22 }),
            /* @__PURE__ */ jsx("stop", { offset: "95%", stopColor: "#315a7d", stopOpacity: 0.01 })
          ] }) }),
          /* @__PURE__ */ jsx(CartesianGrid, { stroke: "#edf0f5", strokeDasharray: "4 5", vertical: false }),
          /* @__PURE__ */ jsx(XAxis, { dataKey: "label", axisLine: false, tickLine: false, tick: { fill: "#8a97aa", fontSize: 11 }, dy: 10 }),
          /* @__PURE__ */ jsx(YAxis, { allowDecimals: false, axisLine: false, tickLine: false, tick: { fill: "#8a97aa", fontSize: 11 } }),
          /* @__PURE__ */ jsx(Tooltip, { contentStyle: { border: "1px solid #e8ebf2", borderRadius: 12, boxShadow: "0 12px 30px rgba(32,45,75,.1)" } }),
          /* @__PURE__ */ jsx(Area, { type: "monotone", dataKey: "count", stroke: "#315a7d", strokeWidth: 3, fill: "url(#activityFill)", activeDot: { r: 5, fill: "#315a7d", stroke: "#fff", strokeWidth: 3 } })
        ] }) }) })
      ] }),
      /* @__PURE__ */ jsxs("article", { className: "panel quick-panel", children: [
        /* @__PURE__ */ jsx("div", { className: "panel-heading", children: /* @__PURE__ */ jsxs("div", { children: [
          /* @__PURE__ */ jsx("span", { className: "eyebrow", children: t("quickActions") }),
          /* @__PURE__ */ jsx("h2", { children: t("workspace") })
        ] }) }),
        /* @__PURE__ */ jsxs("div", { className: "quick-links", children: [
          can("customers.manage") && /* @__PURE__ */ jsxs(Link, { to: "/customers?new=1", children: [
            /* @__PURE__ */ jsx("span", { className: "quick-link__icon quick-link__icon--purple", children: /* @__PURE__ */ jsx(LuUsers, {}) }),
            /* @__PURE__ */ jsxs("span", { children: [
              /* @__PURE__ */ jsx("strong", { children: t("addCustomer") }),
              /* @__PURE__ */ jsx("small", { children: t("customers") })
            ] }),
            /* @__PURE__ */ jsx(LuArrowUpRight, { className: "quick-link__arrow" })
          ] }),
          can("transactions.manage") && /* @__PURE__ */ jsxs(Link, { to: "/transactions?new=1", children: [
            /* @__PURE__ */ jsx("span", { className: "quick-link__icon quick-link__icon--blue", children: /* @__PURE__ */ jsx(LuArrowLeftRight, {}) }),
            /* @__PURE__ */ jsxs("span", { children: [
              /* @__PURE__ */ jsx("strong", { children: t("createTransaction") }),
              /* @__PURE__ */ jsx("small", { children: t("transactions") })
            ] }),
            /* @__PURE__ */ jsx(LuArrowUpRight, { className: "quick-link__arrow" })
          ] }),
          can("reports.view") && /* @__PURE__ */ jsxs(Link, { to: "/reports", children: [
            /* @__PURE__ */ jsx("span", { className: "quick-link__icon quick-link__icon--green", children: /* @__PURE__ */ jsx(LuArrowDownLeft, {}) }),
            /* @__PURE__ */ jsxs("span", { children: [
              /* @__PURE__ */ jsx("strong", { children: t("reports") }),
              /* @__PURE__ */ jsx("small", { children: t("reportsSubtitle") })
            ] }),
            /* @__PURE__ */ jsx(LuArrowUpRight, { className: "quick-link__arrow" })
          ] })
        ] })
      ] })
    ] }),
    /* @__PURE__ */ jsxs("section", { className: "panel table-panel", children: [
      /* @__PURE__ */ jsxs("div", { className: "panel-heading panel-heading--table", children: [
        /* @__PURE__ */ jsxs("div", { children: [
          /* @__PURE__ */ jsx("span", { className: "eyebrow", children: t("transactions") }),
          /* @__PURE__ */ jsx("h2", { children: t("recentExchanges") })
        ] }),
        /* @__PURE__ */ jsxs(Link, { className: "text-link", to: "/transactions", children: [
          t("viewAll"),
          " ",
          /* @__PURE__ */ jsx(LuArrowUpRight, {})
        ] })
      ] }),
      /* @__PURE__ */ jsx(TransactionTable, { rows: data.latestTransactions })
    ] })
  ] });
}
function TransactionTable({ rows }) {
  const { t, locale } = useLocale();
  if (!rows.length) return /* @__PURE__ */ jsx("div", { className: "empty-state", children: t("noRecent") });
  return /* @__PURE__ */ jsx("div", { className: "table-scroll", children: /* @__PURE__ */ jsxs("table", { className: "data-table", children: [
    /* @__PURE__ */ jsx("thead", { children: /* @__PURE__ */ jsxs("tr", { children: [
      /* @__PURE__ */ jsx("th", { children: t("reference") }),
      /* @__PURE__ */ jsx("th", { children: t("customer") }),
      /* @__PURE__ */ jsx("th", { children: t("exchange") }),
      /* @__PURE__ */ jsx("th", { children: t("amount") }),
      /* @__PURE__ */ jsx("th", { children: t("status") }),
      /* @__PURE__ */ jsx("th", { children: t("date") })
    ] }) }),
    /* @__PURE__ */ jsx("tbody", { children: rows.map((row) => /* @__PURE__ */ jsxs("tr", { children: [
      /* @__PURE__ */ jsx("td", { children: /* @__PURE__ */ jsx("span", { className: "reference-cell", children: row.reference }) }),
      /* @__PURE__ */ jsx("td", { children: /* @__PURE__ */ jsxs("div", { className: "person-cell", children: [
        /* @__PURE__ */ jsx("span", { className: "avatar avatar--table", children: row.customer?.name.slice(0, 1) }),
        /* @__PURE__ */ jsx("strong", { children: row.customer?.name })
      ] }) }),
      /* @__PURE__ */ jsx("td", { children: /* @__PURE__ */ jsxs("span", { className: "currency-pair", children: [
        row.from_currency,
        /* @__PURE__ */ jsx("span", { children: "\u2192" }),
        row.to_currency
      ] }) }),
      /* @__PURE__ */ jsxs("td", { className: "amount-cell", children: [
        Number(row.amount).toLocaleString(locale),
        " ",
        /* @__PURE__ */ jsx("small", { children: row.from_currency })
      ] }),
      /* @__PURE__ */ jsx("td", { children: /* @__PURE__ */ jsx("span", { className: `badge badge--${row.status}`, children: t(row.status) }) }),
      /* @__PURE__ */ jsx("td", { className: "date-cell", children: new Date(row.transaction_date).toLocaleDateString(locale) })
    ] }, row.id)) })
  ] }) });
}
export {
  DashboardPage
};
