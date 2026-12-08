import { Fragment, jsx, jsxs } from "react/jsx-runtime";
import { useEffect, useState } from "react";
import { keepPreviousData, useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { useSearchParams } from "react-router-dom";
import toast from "react-hot-toast";
import { LuPencil, LuPlus, LuSearch, LuTrash2, LuUsers, LuX } from "react-icons/lu";
import { getApiError, managementApi } from "../api";
import { useAuth } from "../auth";
import { PaginationBar, ErrorState, PageHeader, SkeletonState } from "../components/Shared";
import { Modal } from "../components/Modal";
import { useLocale } from "../locale";
const emptyForm = {
  name: "",
  phone: "",
  email: "",
  address: "",
  national_id: "",
  date_of_birth: "",
  notes: ""
};
function CustomersPage() {
  const { t } = useLocale();
  const { can } = useAuth();
  const queryClient = useQueryClient();
  const [params, setParams] = useSearchParams();
  const [searchText, setSearchText] = useState(params.get("search") || "");
  const [search, setSearch] = useState(searchText);
  const [editing, setEditing] = useState(null);
  const [showForm, setShowForm] = useState(false);
  const [form, setForm] = useState(emptyForm);
  const page = Number(params.get("page") || 1);
  const canManage = can("customers.manage");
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
    if (params.get("new") === "1" && canManage) openCreate();
  }, [params, canManage]);
  const query = useQuery({
    queryKey: ["customers", { search, page }],
    queryFn: () => managementApi.customers({ search, page }),
    placeholderData: keepPreviousData
  });
  const save = useMutation({
    mutationFn: () => managementApi.saveCustomer({
      name: form.name,
      phone: form.phone,
      email: form.email || null,
      address: form.address || null,
      national_id: form.national_id || null,
      date_of_birth: form.date_of_birth || null,
      notes: form.notes || null
    }, editing?.id),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: ["customers"] });
      setShowForm(false);
      toast.success(t("customerSaved"));
    },
    onError: (error) => toast.error(getApiError(error, t("error")))
  });
  const remove = useMutation({
    mutationFn: managementApi.deleteCustomer,
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: ["customers"] });
      toast.success(t("customerDeleted"));
    },
    onError: (error) => toast.error(getApiError(error, t("error")))
  });
  function openCreate() {
    setEditing(null);
    setForm(emptyForm);
    setShowForm(true);
    setParams((current) => {
      current.delete("new");
      return current;
    }, { replace: true });
  }
  function openEdit(customer) {
    setEditing(customer);
    setForm({
      name: customer.name,
      phone: customer.phone,
      email: customer.email || "",
      address: customer.address || "",
      national_id: customer.profile?.national_id || "",
      date_of_birth: customer.profile?.date_of_birth || "",
      notes: customer.notes || ""
    });
    setShowForm(true);
  }
  function changePage(nextPage) {
    setParams((current) => {
      current.set("page", String(nextPage));
      return current;
    });
  }
  function submit(event) {
    event.preventDefault();
    save.mutate();
  }
  if (query.isLoading) return /* @__PURE__ */ jsx(SkeletonState, {});
  if (query.isError || !query.data) return /* @__PURE__ */ jsx(ErrorState, {});
  return /* @__PURE__ */ jsxs(Fragment, { children: [
    /* @__PURE__ */ jsx(PageHeader, { eyebrow: `${query.data.total} ${t("rows")}`, title: t("customers"), description: t("customerDescription"), children: canManage && /* @__PURE__ */ jsxs("button", { className: "button button--primary", onClick: openCreate, children: [
      /* @__PURE__ */ jsx(LuPlus, {}),
      t("addCustomer")
    ] }) }),
    /* @__PURE__ */ jsxs("section", { className: "panel list-panel", children: [
      /* @__PURE__ */ jsxs("div", { className: "list-toolbar", children: [
        /* @__PURE__ */ jsxs("label", { className: "search-field", children: [
          /* @__PURE__ */ jsx(LuSearch, {}),
          /* @__PURE__ */ jsx("input", { value: searchText, onChange: (event) => setSearchText(event.target.value), placeholder: t("search") })
        ] }),
        /* @__PURE__ */ jsxs("span", { className: "list-toolbar__count", children: [
          query.data.total,
          " ",
          t("rows")
        ] })
      ] }),
      query.data.data.length ? /* @__PURE__ */ jsx("div", { className: "table-scroll", children: /* @__PURE__ */ jsxs("table", { className: "data-table", children: [
        /* @__PURE__ */ jsx("thead", { children: /* @__PURE__ */ jsxs("tr", { children: [
          /* @__PURE__ */ jsx("th", { children: t("customer") }),
          /* @__PURE__ */ jsx("th", { children: t("phone") }),
          /* @__PURE__ */ jsx("th", { children: t("email") }),
          /* @__PURE__ */ jsx("th", { children: t("nationalId") }),
          /* @__PURE__ */ jsx("th", { children: t("transactions") }),
          /* @__PURE__ */ jsx("th", { children: t("actions") })
        ] }) }),
        /* @__PURE__ */ jsx("tbody", { children: query.data.data.map((customer) => /* @__PURE__ */ jsxs("tr", { children: [
          /* @__PURE__ */ jsx("td", { children: /* @__PURE__ */ jsxs("div", { className: "person-cell", children: [
            /* @__PURE__ */ jsx("span", { className: "avatar avatar--table", children: customer.name.slice(0, 1) }),
            /* @__PURE__ */ jsx("strong", { children: customer.name })
          ] }) }),
          /* @__PURE__ */ jsx("td", { dir: "ltr", className: "numeric-cell", children: customer.phone }),
          /* @__PURE__ */ jsx("td", { className: "muted-cell", children: customer.email || "\u2014" }),
          /* @__PURE__ */ jsx("td", { className: "muted-cell", children: customer.profile?.national_id || "\u2014" }),
          /* @__PURE__ */ jsx("td", { children: /* @__PURE__ */ jsx("span", { className: "count-pill", children: customer.exchange_transactions_count || 0 }) }),
          /* @__PURE__ */ jsx("td", { children: /* @__PURE__ */ jsxs("div", { className: "row-actions", children: [
            canManage && /* @__PURE__ */ jsx("button", { type: "button", className: "icon-button icon-button--small", title: t("edit"), "aria-label": `${t("edit")} ${customer.name}`, onClick: () => openEdit(customer), children: /* @__PURE__ */ jsx(LuPencil, {}) }),
            canManage && /* @__PURE__ */ jsx("button", { type: "button", className: "icon-button icon-button--small icon-button--danger", title: t("delete"), "aria-label": `${t("delete")} ${customer.name}`, disabled: remove.isPending, onClick: () => window.confirm(t("confirmDelete")) && remove.mutate(customer.id), children: /* @__PURE__ */ jsx(LuTrash2, {}) })
          ] }) })
        ] }, customer.id)) })
      ] }) }) : /* @__PURE__ */ jsxs("div", { className: "empty-state", children: [
        /* @__PURE__ */ jsx(LuUsers, {}),
        /* @__PURE__ */ jsx("strong", { children: t("customersEmpty") })
      ] }),
      /* @__PURE__ */ jsx(PaginationBar, { page: query.data.current_page, lastPage: query.data.last_page, total: query.data.total, onPage: changePage })
    ] }),
    showForm && /* @__PURE__ */ jsx(Modal, { onClose: () => setShowForm(false), labelledBy: "customer-form-title", children: /* @__PURE__ */ jsxs("section", { className: "modal-card", role: "dialog", "aria-modal": "true", "aria-labelledby": "customer-form-title", children: [
      /* @__PURE__ */ jsxs("div", { className: "modal-heading", children: [
        /* @__PURE__ */ jsxs("div", { children: [
          /* @__PURE__ */ jsx("span", { className: "eyebrow", children: t("customers") }),
          /* @__PURE__ */ jsx("h2", { id: "customer-form-title", children: editing ? t("edit") : t("addCustomer") })
        ] }),
        /* @__PURE__ */ jsx("button", { className: "icon-button", onClick: () => setShowForm(false), "aria-label": t("close"), children: /* @__PURE__ */ jsx(LuX, {}) })
      ] }),
      /* @__PURE__ */ jsxs("form", { className: "form-grid", onSubmit: submit, children: [
        /* @__PURE__ */ jsxs("label", { children: [
          t("name"),
          /* @__PURE__ */ jsx("input", { required: true, maxLength: 255, value: form.name, onChange: (event) => setForm({ ...form, name: event.target.value }) })
        ] }),
        /* @__PURE__ */ jsxs("label", { children: [
          t("phone"),
          /* @__PURE__ */ jsx("input", { required: true, maxLength: 40, dir: "ltr", value: form.phone, onChange: (event) => setForm({ ...form, phone: event.target.value }) })
        ] }),
        /* @__PURE__ */ jsxs("label", { children: [
          t("email"),
          /* @__PURE__ */ jsx("input", { type: "email", value: form.email, onChange: (event) => setForm({ ...form, email: event.target.value }) })
        ] }),
        /* @__PURE__ */ jsxs("label", { children: [
          t("nationalId"),
          /* @__PURE__ */ jsx("input", { value: form.national_id, onChange: (event) => setForm({ ...form, national_id: event.target.value }) })
        ] }),
        /* @__PURE__ */ jsxs("label", { children: [
          t("birthDate"),
          /* @__PURE__ */ jsx("input", { type: "date", value: form.date_of_birth, onChange: (event) => setForm({ ...form, date_of_birth: event.target.value }) })
        ] }),
        /* @__PURE__ */ jsxs("label", { children: [
          t("city"),
          /* @__PURE__ */ jsx("input", { value: form.address, onChange: (event) => setForm({ ...form, address: event.target.value }) })
        ] }),
        /* @__PURE__ */ jsxs("label", { className: "form-grid__wide", children: [
          t("notes"),
          /* @__PURE__ */ jsx("textarea", { rows: 3, value: form.notes, onChange: (event) => setForm({ ...form, notes: event.target.value }) })
        ] }),
        /* @__PURE__ */ jsxs("div", { className: "form-actions form-grid__wide", children: [
          /* @__PURE__ */ jsx("button", { type: "button", className: "button button--ghost", onClick: () => setShowForm(false), children: t("cancel") }),
          /* @__PURE__ */ jsxs("button", { type: "submit", className: "button button--primary", disabled: save.isPending, children: [
            save.isPending && /* @__PURE__ */ jsx("span", { className: "spinner spinner--light" }),
            t("save")
          ] })
        ] })
      ] })
    ] }) })
  ] });
}
export {
  CustomersPage
};
