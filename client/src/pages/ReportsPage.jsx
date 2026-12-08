import { Fragment, jsx, jsxs } from "react/jsx-runtime";
import { keepPreviousData, useQuery } from "@tanstack/react-query";
import { useState } from "react";
import toast from "react-hot-toast";
import { LuArrowDownToLine, LuFileSpreadsheet, LuFileText, LuFilter, LuLoaderCircle, LuShieldCheck } from "react-icons/lu";
import { api, getApiError, managementApi } from "../api";
import { ErrorState, PageHeader, SkeletonState } from "../components/Shared";
import { useLocale } from "../locale";
function ReportsPage() {
  const { t, locale } = useLocale();
  const [from, setFrom] = useState("");
  const [to, setTo] = useState("");
  const [status, setStatus] = useState("");
  const [downloading, setDownloading] = useState(null);
  const report = useQuery({
    queryKey: ["reports", { from, to, status }],
    queryFn: async () => {
      const { data } = await api.get("/reports", { params: { from, to, status } });
      return data;
    },
    placeholderData: keepPreviousData
  });
  const download = async (format) => {
    setDownloading(format);
    try {
      await managementApi.downloadReport(format);
      toast.success(t("generatedReport"));
    } catch (error) {
      toast.error(getApiError(error, t("error")));
    } finally {
      setDownloading(null);
    }
  };
  if (report.isLoading) return /* @__PURE__ */ jsx(SkeletonState, { variant: "dashboard" });
  if (report.isError || !report.data) return /* @__PURE__ */ jsx(ErrorState, {});
  const completed = report.data.data.filter((transaction) => transaction.status === "completed");
  const totalVolume = completed.reduce((sum, transaction) => sum + Number(transaction.amount), 0);
  return /* @__PURE__ */ jsxs(Fragment, { children: [
    /* @__PURE__ */ jsx(PageHeader, { eyebrow: t("reports"), title: t("reportsTitle"), description: t("reportsSubtitle") }),
    /* @__PURE__ */ jsxs("section", { className: "report-stats", children: [
      /* @__PURE__ */ jsxs("article", { className: "report-stat", children: [
        /* @__PURE__ */ jsx("span", { className: "report-stat__icon report-stat__icon--blue", children: /* @__PURE__ */ jsx(LuFileText, {}) }),
        /* @__PURE__ */ jsx("span", { children: t("transactionsTotal") }),
        /* @__PURE__ */ jsx("strong", { children: report.data.total.toLocaleString(locale) })
      ] }),
      /* @__PURE__ */ jsxs("article", { className: "report-stat", children: [
        /* @__PURE__ */ jsx("span", { className: "report-stat__icon report-stat__icon--green", children: /* @__PURE__ */ jsx(LuShieldCheck, {}) }),
        /* @__PURE__ */ jsx("span", { children: t("completedTransactions") }),
        /* @__PURE__ */ jsx("strong", { children: completed.length.toLocaleString(locale) })
      ] }),
      /* @__PURE__ */ jsxs("article", { className: "report-stat", children: [
        /* @__PURE__ */ jsx("span", { className: "report-stat__icon report-stat__icon--amber", children: /* @__PURE__ */ jsx(LuArrowDownToLine, {}) }),
        /* @__PURE__ */ jsx("span", { children: t("completedVolume") }),
        /* @__PURE__ */ jsx("strong", { children: totalVolume.toLocaleString(locale, { maximumFractionDigits: 2 }) })
      ] })
    ] }),
    /* @__PURE__ */ jsxs("section", { className: "panel report-panel", children: [
      /* @__PURE__ */ jsxs("div", { className: "panel-heading", children: [
        /* @__PURE__ */ jsxs("div", { children: [
          /* @__PURE__ */ jsx("span", { className: "eyebrow", children: t("reportFilters") }),
          /* @__PURE__ */ jsx("h2", { children: t("reportsCardTitle") })
        ] }),
        /* @__PURE__ */ jsx(LuFilter, { className: "panel-heading__icon" })
      ] }),
      /* @__PURE__ */ jsxs("div", { className: "report-filters", children: [
        /* @__PURE__ */ jsxs("label", { className: "date-filter", children: [
          /* @__PURE__ */ jsx("span", { children: t("fromDate") }),
          /* @__PURE__ */ jsx("input", { type: "date", value: from, max: to || void 0, onChange: (event) => setFrom(event.target.value) })
        ] }),
        /* @__PURE__ */ jsxs("label", { className: "date-filter", children: [
          /* @__PURE__ */ jsx("span", { children: t("toDate") }),
          /* @__PURE__ */ jsx("input", { type: "date", value: to, min: from || void 0, onChange: (event) => setTo(event.target.value) })
        ] }),
        /* @__PURE__ */ jsxs("label", { className: "report-status", children: [
          /* @__PURE__ */ jsx("span", { children: t("status") }),
          /* @__PURE__ */ jsxs("select", { value: status, onChange: (event) => setStatus(event.target.value), children: [
            /* @__PURE__ */ jsx("option", { value: "", children: t("allStatuses") }),
            /* @__PURE__ */ jsx("option", { value: "completed", children: t("completed") }),
            /* @__PURE__ */ jsx("option", { value: "pending", children: t("pending") }),
            /* @__PURE__ */ jsx("option", { value: "cancelled", children: t("cancelled") })
          ] })
        ] })
      ] }),
      /* @__PURE__ */ jsxs("div", { className: "report-summary", children: [
        /* @__PURE__ */ jsxs("div", { children: [
          /* @__PURE__ */ jsx("strong", { children: report.data.total.toLocaleString(locale) }),
          /* @__PURE__ */ jsx("span", { children: t("rows") })
        ] }),
        /* @__PURE__ */ jsx("span", { children: t("reportNote") })
      ] }),
      /* @__PURE__ */ jsxs("div", { className: "report-downloads", children: [
        /* @__PURE__ */ jsxs("button", { className: "download-card download-card--pdf", disabled: downloading !== null, onClick: () => download("pdf"), children: [
          /* @__PURE__ */ jsx("span", { className: "download-card__icon", children: /* @__PURE__ */ jsx(LuFileText, {}) }),
          /* @__PURE__ */ jsxs("span", { children: [
            /* @__PURE__ */ jsx("strong", { children: t("exportPdf") }),
            /* @__PURE__ */ jsx("small", { children: t("pdfReady") })
          ] }),
          downloading === "pdf" ? /* @__PURE__ */ jsx(LuLoaderCircle, { className: "spin" }) : /* @__PURE__ */ jsx(LuArrowDownToLine, {})
        ] }),
        /* @__PURE__ */ jsxs("button", { className: "download-card download-card--excel", disabled: downloading !== null, onClick: () => download("excel"), children: [
          /* @__PURE__ */ jsx("span", { className: "download-card__icon", children: /* @__PURE__ */ jsx(LuFileSpreadsheet, {}) }),
          /* @__PURE__ */ jsxs("span", { children: [
            /* @__PURE__ */ jsx("strong", { children: t("exportExcel") }),
            /* @__PURE__ */ jsx("small", { children: t("csvReady") })
          ] }),
          downloading === "excel" ? /* @__PURE__ */ jsx(LuLoaderCircle, { className: "spin" }) : /* @__PURE__ */ jsx(LuArrowDownToLine, {})
        ] })
      ] }),
      /* @__PURE__ */ jsx("div", { className: "report-note", children: t("reportDisclaimer") })
    ] })
  ] });
}
export {
  ReportsPage
};
