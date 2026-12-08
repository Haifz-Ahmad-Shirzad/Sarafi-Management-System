import { Fragment, jsx, jsxs } from "react/jsx-runtime";
import { useEffect, useState } from "react";
import { keepPreviousData, useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { useSearchParams } from "react-router-dom";
import toast from "react-hot-toast";
import { LuArrowLeftRight, LuPlus, LuSearch, LuTrash2, LuX } from "react-icons/lu";
import { getApiError, managementApi } from "../api";
import { useAuth } from "../auth";
import { ErrorState, PageHeader, PaginationBar, SkeletonState } from "../components/Shared";
import { Modal } from "../components/Modal";
import { useLocale } from "../locale";
const initialForm = {
  customer_id: "",
  type: "buy",
  from_currency: "USD",
  to_currency: "AFN",
  amount: "",
  rate: "",
  fee: "0",
  status: "completed",
  transaction_date: (/* @__PURE__ */ new Date()).toISOString().slice(0, 16),
  notes: ""
};
function TransactionsPage() {
  const { t, locale } = useLocale();
  const { can } = useAuth();
  const queryClient = useQueryClient();
  const [params, setParams] = useSearchParams();
  const [searchText, setSearchText] = useState(params.get("search") || "");
  const [search, setSearch] = useState(searchText);
  const [showForm, setShowForm] = useState(false);
  const [customerSearch, setCustomerSearch] = useState("");
  const [form, setForm] = useState(initialForm);
  const page = Number(params.get("page") || 1);
  const status = params.get("status") || "";
  const type = params.get("type") || "";
  const from = params.get("from") || "";
  const to = params.get("to") || "";
  const canManage = can("transactions.manage");
  useEffect(() => {
    const timer = window.setTimeout(() => {
      setSearch(searchText);
      setParams((current) => {
        current.delete("page");
        if (searchText) current.set("search", searchText);
        else current.delete("search");
        return current;
      }, { replace: true });
    }, 250);
    return () => window.clearTimeout(timer);
  }, [searchText, setParams]);
  useEffect(() => {
    if (params.get("new") === "1" && canManage) {
      setShowForm(true);
      setParams((current) => {
        current.delete("new");
        return current;
      }, { replace: true });
    }
  }, [params, canManage, setParams]);
  const transactions = useQuery({
    queryKey: ["transactions", { search, status, type, from, to, page }],
    queryFn: () => managementApi.transactions({ search, status, type, from, to, page }),
    placeholderData: keepPreviousData
  });
  const customers = useQuery({
    queryKey: ["customers", "transaction-form", customerSearch],
    queryFn: () => managementApi.customers({ search: customerSearch }),
    enabled: showForm
  });
  const save = useMutation({
    mutationFn: () => managementApi.saveTransaction({
      customer_id: Number(form.customer_id),
      type: form.type,
      from_currency: form.from_currency.toUpperCase(),
      to_currency: form.to_currency.toUpperCase(),
      amount: form.amount,
      rate: form.rate,
      fee: form.fee,
      status: form.status,
      transaction_date: form.transaction_date,
      notes: form.notes || void 0
    }),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: ["transactions"] });
      await queryClient.invalidateQueries({ queryKey: ["dashboard"] });
      setShowForm(false);
      setForm(initialForm);
      toast.success(t("transactionSaved"));
    },
    onError: (error) => toast.error(getApiError(error, t("error")))
  });
  const remove = useMutation({
    mutationFn: managementApi.deleteTransaction,
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: ["transactions"] });
      await queryClient.invalidateQueries({ queryKey: ["dashboard"] });
      toast.success(t("transactionDeleted"));
    },
    onError: (error) => toast.error(getApiError(error, t("error")))
  });
  const setFilter = (key, value) => {
    setParams((current) => {
      current.delete("page");
      if (value) current.set(key, value);
      else current.delete(key);
      return current;
    });
  };
  const submit = (event) => {
    event.preventDefault();
    save.mutate();
  };
  if (transactions.isLoading) return /* @__PURE__ */ jsx(SkeletonState, {});
  if (transactions.isError || !transactions.data) return /* @__PURE__ */ jsx(ErrorState, {});
  return /* @__PURE__ */ jsxs(Fragment, { children: [
    /* @__PURE__ */ jsx(PageHeader, { eyebrow: `${transactions.data.total} ${t("transactionsTotal")}`, title: t("transactions"), description: t("transactionsDescription"), children: canManage && /* @__PURE__ */ jsxs("button", { className: "button button--primary", onClick: () => setShowForm(true), children: [
      /* @__PURE__ */ jsx(LuPlus, {}),
      t("newExchange")
    ] }) }),
    /* @__PURE__ */ jsxs("section", { className: "panel list-panel", children: [
      /* @__PURE__ */ jsxs("div", { className: "filter-toolbar", children: [
        /* @__PURE__ */ jsxs("label", { className: "search-field filter-toolbar__search", children: [
          /* @__PURE__ */ jsx(LuSearch, {}),
          /* @__PURE__ */ jsx("input", { value: searchText, onChange: (event) => setSearchText(event.target.value), placeholder: t("searchTransactions") })
        ] }),
        /* @__PURE__ */ jsxs("select", { "aria-label": t("status"), value: status, onChange: (event) => setFilter("status", event.target.value), children: [
          /* @__PURE__ */ jsx("option", { value: "", children: t("allStatuses") }),
          /* @__PURE__ */ jsx("option", { value: "completed", children: t("completed") }),
          /* @__PURE__ */ jsx("option", { value: "pending", children: t("pending") }),
          /* @__PURE__ */ jsx("option", { value: "cancelled", children: t("cancelled") })
        ] }),
        /* @__PURE__ */ jsxs("select", { "aria-label": t("transactionType"), value: type, onChange: (event) => setFilter("type", event.target.value), children: [
          /* @__PURE__ */ jsx("option", { value: "", children: t("allTypes") }),
          /* @__PURE__ */ jsx("option", { value: "buy", children: t("buy") }),
          /* @__PURE__ */ jsx("option", { value: "sell", children: t("sell") })
        ] }),
        /* @__PURE__ */ jsxs("label", { className: "date-filter", children: [
          /* @__PURE__ */ jsx("span", { children: t("fromDate") }),
          /* @__PURE__ */ jsx("input", { type: "date", value: from, onChange: (event) => setFilter("from", event.target.value) })
        ] }),
        /* @__PURE__ */ jsxs("label", { className: "date-filter", children: [
          /* @__PURE__ */ jsx("span", { children: t("toDate") }),
          /* @__PURE__ */ jsx("input", { type: "date", value: to, onChange: (event) => setFilter("to", event.target.value) })
        ] })
      ] }),
      transactions.data.data.length ? /* @__PURE__ */ jsx("div", { className: "table-scroll", children: /* @__PURE__ */ jsxs("table", { className: "data-table", children: [
        /* @__PURE__ */ jsx("thead", { children: /* @__PURE__ */ jsxs("tr", { children: [
          /* @__PURE__ */ jsx("th", { children: t("reference") }),
          /* @__PURE__ */ jsx("th", { children: t("customer") }),
          /* @__PURE__ */ jsx("th", { children: t("transactionType") }),
          /* @__PURE__ */ jsx("th", { children: t("exchange") }),
          /* @__PURE__ */ jsx("th", { children: t("amount") }),
          /* @__PURE__ */ jsx("th", { children: t("converted") }),
          /* @__PURE__ */ jsx("th", { children: t("status") }),
          /* @__PURE__ */ jsx("th", { children: t("date") }),
          /* @__PURE__ */ jsx("th", { children: t("actions") })
        ] }) }),
        /* @__PURE__ */ jsx("tbody", { children: transactions.data.data.map((transaction) => /* @__PURE__ */ jsxs("tr", { children: [
          /* @__PURE__ */ jsx("td", { children: /* @__PURE__ */ jsx("span", { className: "reference-cell", children: transaction.reference }) }),
          /* @__PURE__ */ jsx("td", { children: /* @__PURE__ */ jsxs("div", { className: "person-cell", children: [
            /* @__PURE__ */ jsx("span", { className: "avatar avatar--table", children: transaction.customer?.name.slice(0, 1) }),
            /* @__PURE__ */ jsx("strong", { children: transaction.customer?.name })
          ] }) }),
          /* @__PURE__ */ jsx("td", { children: /* @__PURE__ */ jsx("span", { className: `type-chip type-chip--${transaction.type}`, children: t(transaction.type) }) }),
          /* @__PURE__ */ jsx("td", { children: /* @__PURE__ */ jsxs("span", { className: "currency-pair", children: [
            transaction.from_currency,
            /* @__PURE__ */ jsx("span", { children: "\u2192" }),
            transaction.to_currency
          ] }) }),
          /* @__PURE__ */ jsxs("td", { className: "amount-cell", children: [
            Number(transaction.amount).toLocaleString(locale),
            " ",
            /* @__PURE__ */ jsx("small", { children: transaction.from_currency })
          ] }),
          /* @__PURE__ */ jsxs("td", { className: "amount-cell", children: [
            Number(transaction.converted_amount).toLocaleString(locale),
            " ",
            /* @__PURE__ */ jsx("small", { children: transaction.to_currency })
          ] }),
          /* @__PURE__ */ jsx("td", { children: /* @__PURE__ */ jsx("span", { className: `badge badge--${transaction.status}`, children: t(transaction.status) }) }),
          /* @__PURE__ */ jsx("td", { className: "date-cell", children: new Date(transaction.transaction_date).toLocaleDateString(locale) }),
          /* @__PURE__ */ jsx("td", { children: canManage && /* @__PURE__ */ jsx("button", { className: "icon-button icon-button--small icon-button--danger", "aria-label": `${t("delete")} ${transaction.reference}`, disabled: remove.isPending, onClick: () => window.confirm(t("confirmDelete")) && remove.mutate(transaction.id), children: /* @__PURE__ */ jsx(LuTrash2, {}) }) })
        ] }, transaction.id)) })
      ] }) }) : /* @__PURE__ */ jsxs("div", { className: "empty-state", children: [
        /* @__PURE__ */ jsx(LuArrowLeftRight, {}),
        /* @__PURE__ */ jsx("strong", { children: t("noTransactions") })
      ] }),
      /* @__PURE__ */ jsx(PaginationBar, { page: transactions.data.current_page, lastPage: transactions.data.last_page, total: transactions.data.total, onPage: (next) => setFilter("page", String(next)) })
    ] }),
    showForm && /* @__PURE__ */ jsx(Modal, { onClose: () => setShowForm(false), labelledBy: "exchange-form-title", children: /* @__PURE__ */ jsxs("section", { className: "modal-card", role: "dialog", "aria-modal": "true", "aria-labelledby": "exchange-form-title", children: [
      /* @__PURE__ */ jsxs("div", { className: "modal-heading", children: [
        /* @__PURE__ */ jsxs("div", { children: [
          /* @__PURE__ */ jsx("span", { className: "eyebrow", children: t("transactions") }),
          /* @__PURE__ */ jsx("h2", { id: "exchange-form-title", children: t("createTransaction") })
        ] }),
        /* @__PURE__ */ jsx("button", { className: "icon-button", onClick: () => setShowForm(false), "aria-label": t("close"), children: /* @__PURE__ */ jsx(LuX, {}) })
      ] }),
      customers.data?.data.length === 0 && !customerSearch ? /* @__PURE__ */ jsx("div", { className: "empty-state", children: t("noCustomersForExchange") }) : /* @__PURE__ */ jsxs("form", { className: "form-grid", onSubmit: submit, children: [
        /* @__PURE__ */ jsxs("label", { className: "form-grid__wide", children: [
          t("chooseCustomer"),
          /* @__PURE__ */ jsx("input", { value: customerSearch, onChange: (event) => setCustomerSearch(event.target.value), placeholder: t("search") }),
          /* @__PURE__ */ jsxs("select", { required: true, value: form.customer_id, onChange: (event) => setForm({ ...form, customer_id: event.target.value }), children: [
            /* @__PURE__ */ jsx("option", { value: "", children: t("chooseCustomer") }),
            customers.data?.data.map((customer) => /* @__PURE__ */ jsxs("option", { value: customer.id, children: [
              customer.name,
              " \xB7 ",
              customer.phone
            ] }, customer.id))
          ] })
        ] }),
        /* @__PURE__ */ jsxs("label", { children: [
          t("transactionType"),
          /* @__PURE__ */ jsxs("select", { value: form.type, onChange: (event) => setForm({ ...form, type: event.target.value }), children: [
            /* @__PURE__ */ jsx("option", { value: "buy", children: t("buy") }),
            /* @__PURE__ */ jsx("option", { value: "sell", children: t("sell") })
          ] })
        ] }),
        /* @__PURE__ */ jsxs("label", { children: [
          t("status"),
          /* @__PURE__ */ jsxs("select", { value: form.status, onChange: (event) => setForm({ ...form, status: event.target.value }), children: [
            /* @__PURE__ */ jsx("option", { value: "completed", children: t("completed") }),
            /* @__PURE__ */ jsx("option", { value: "pending", children: t("pending") }),
            /* @__PURE__ */ jsx("option", { value: "cancelled", children: t("cancelled") })
          ] })
        ] }),
        /* @__PURE__ */ jsxs("label", { children: [
          t("fromCurrency"),
          /* @__PURE__ */ jsx("input", { required: true, maxLength: 3, minLength: 3, value: form.from_currency, onChange: (event) => setForm({ ...form, from_currency: event.target.value.toUpperCase() }), dir: "ltr" })
        ] }),
        /* @__PURE__ */ jsxs("label", { children: [
          t("toCurrency"),
          /* @__PURE__ */ jsx("input", { required: true, maxLength: 3, minLength: 3, value: form.to_currency, onChange: (event) => setForm({ ...form, to_currency: event.target.value.toUpperCase() }), dir: "ltr" })
        ] }),
        /* @__PURE__ */ jsxs("label", { children: [
          t("amount"),
          /* @__PURE__ */ jsx("input", { type: "number", min: "0.01", step: "0.01", required: true, value: form.amount, onChange: (event) => setForm({ ...form, amount: event.target.value }) })
        ] }),
        /* @__PURE__ */ jsxs("label", { children: [
          t("rate"),
          /* @__PURE__ */ jsx("input", { type: "number", min: "0.000001", step: "0.000001", required: true, value: form.rate, onChange: (event) => setForm({ ...form, rate: event.target.value }) })
        ] }),
        /* @__PURE__ */ jsxs("label", { children: [
          t("fee"),
          /* @__PURE__ */ jsx("input", { type: "number", min: "0", step: "0.01", value: form.fee, onChange: (event) => setForm({ ...form, fee: event.target.value }) })
        ] }),
        /* @__PURE__ */ jsxs("label", { children: [
          t("transactionDate"),
          /* @__PURE__ */ jsx("input", { type: "datetime-local", required: true, value: form.transaction_date, onChange: (event) => setForm({ ...form, transaction_date: event.target.value }) })
        ] }),
        /* @__PURE__ */ jsxs("label", { className: "form-grid__wide", children: [
          t("notes"),
          /* @__PURE__ */ jsx("textarea", { rows: 2, value: form.notes, onChange: (event) => setForm({ ...form, notes: event.target.value }) })
        ] }),
        /* @__PURE__ */ jsxs("div", { className: "form-actions form-grid__wide", children: [
          /* @__PURE__ */ jsx("button", { type: "button", className: "button button--ghost", onClick: () => setShowForm(false), children: t("cancel") }),
          /* @__PURE__ */ jsxs("button", { type: "submit", className: "button button--primary", disabled: save.isPending || customers.isLoading, children: [
            save.isPending && /* @__PURE__ */ jsx("span", { className: "spinner spinner--light" }),
            t("createTransaction")
          ] })
        ] })
      ] })
    ] }) })
  ] });
}
export {
  TransactionsPage
};
