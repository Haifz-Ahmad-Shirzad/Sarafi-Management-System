import { jsx, jsxs } from "react/jsx-runtime";
import { useLocale } from "../locale";
function LoadingState() {
  const { t } = useLocale();
  return /* @__PURE__ */ jsxs("div", { className: "loading-state", children: [
    /* @__PURE__ */ jsx("span", { className: "spinner" }),
    /* @__PURE__ */ jsx("span", { children: t("loading") })
  ] });
}
function SkeletonState({ variant = "table" }) {
  const { t } = useLocale();
  return /* @__PURE__ */ jsxs("div", { className: `skeleton-state skeleton-state--${variant}`, role: "status", "aria-live": "polite", children: [
    /* @__PURE__ */ jsx("span", { className: "sr-only", children: t("loading") }),
    /* @__PURE__ */ jsx("div", { className: "skeleton-block skeleton-heading", "aria-hidden": "true" }),
    /* @__PURE__ */ jsx("div", { className: "skeleton-block skeleton-toolbar", "aria-hidden": "true" }),
    /* @__PURE__ */ jsx("div", { className: "skeleton-rows", "aria-hidden": "true", children: Array.from({ length: variant === "dashboard" ? 4 : 6 }, (_, index) => /* @__PURE__ */ jsxs("div", { className: "skeleton-row", children: [
      /* @__PURE__ */ jsx("span", { className: "skeleton-block skeleton-avatar" }),
      /* @__PURE__ */ jsx("span", { className: "skeleton-block skeleton-primary" }),
      /* @__PURE__ */ jsx("span", { className: "skeleton-block skeleton-secondary" })
    ] }, index)) })
  ] });
}
function ErrorState({ message }) {
  const { t } = useLocale();
  return /* @__PURE__ */ jsx("div", { className: "error-state", role: "alert", children: message || t("error") });
}
function PageHeader({ eyebrow, title, description, children }) {
  return /* @__PURE__ */ jsxs("div", { className: "page-heading", children: [
    /* @__PURE__ */ jsxs("div", { children: [
      eyebrow && /* @__PURE__ */ jsx("span", { className: "eyebrow", children: eyebrow }),
      /* @__PURE__ */ jsx("h1", { children: title }),
      description && /* @__PURE__ */ jsx("p", { children: description })
    ] }),
    children && /* @__PURE__ */ jsx("div", { className: "page-heading__actions", children })
  ] });
}
function PaginationBar({ page, lastPage, total, onPage }) {
  const { t } = useLocale();
  return /* @__PURE__ */ jsxs("div", { className: "pagination", children: [
    /* @__PURE__ */ jsxs("span", { children: [
      total,
      " ",
      t("rows")
    ] }),
    /* @__PURE__ */ jsxs("div", { className: "pagination__controls", children: [
      /* @__PURE__ */ jsx("button", { disabled: page <= 1, onClick: () => onPage(page - 1), children: t("previous") }),
      /* @__PURE__ */ jsxs("span", { children: [
        t("page"),
        " ",
        page,
        " ",
        t("of"),
        " ",
        Math.max(lastPage, 1)
      ] }),
      /* @__PURE__ */ jsx("button", { disabled: page >= lastPage, onClick: () => onPage(page + 1), children: t("next") })
    ] })
  ] });
}
export {
  ErrorState,
  LoadingState,
  SkeletonState,
  PageHeader,
  PaginationBar
};
