import { Fragment, jsx, jsxs } from "react/jsx-runtime";
import { useState } from "react";
import { Navigate } from "react-router-dom";
import toast from "react-hot-toast";
import { LuArrowUpRight, LuCircleDollarSign, LuLockKeyhole, LuShieldCheck } from "react-icons/lu";
import { useAuth } from "../auth";
import { getApiError } from "../api";
import { useLocale } from "../locale";
function LoginPage() {
  const { user, ready, login } = useAuth();
  const { t, locale, setLocale } = useLocale();
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState("");
  if (!ready) return /* @__PURE__ */ jsx("div", { className: "login-loading", children: t("loading") });
  if (user) return /* @__PURE__ */ jsx(Navigate, { to: "/", replace: true });
  const submit = async (event) => {
    event.preventDefault();
    setSubmitting(true);
    setError("");
    try {
      await login(email, password);
    } catch (loginError) {
      setError(getApiError(loginError, t("loginError")));
      toast.error(t("loginError"));
    } finally {
      setSubmitting(false);
    }
  };
  return /* @__PURE__ */ jsxs("div", { className: "login-page", children: [
    /* @__PURE__ */ jsxs("section", { className: "login-aside", children: [
      /* @__PURE__ */ jsxs("div", { className: "login-brand", children: [
        /* @__PURE__ */ jsx("span", { className: "brand__mark", children: "S" }),
        /* @__PURE__ */ jsx("strong", { children: "SARAFI" })
      ] }),
      /* @__PURE__ */ jsxs("div", { className: "login-aside__content", children: [
        /* @__PURE__ */ jsxs("span", { className: "login-kicker", children: [
          /* @__PURE__ */ jsx(LuCircleDollarSign, {}),
          " ",
          t("secureOperations")
        ] }),
        /* @__PURE__ */ jsxs("h1", { children: [
          t("loginHeadline"),
          /* @__PURE__ */ jsx("br", {}),
          /* @__PURE__ */ jsx("span", { children: t("loginHeadlineEmphasis") })
        ] }),
        /* @__PURE__ */ jsx("p", { children: t("loginMarketing") })
      ] }),
      /* @__PURE__ */ jsxs("div", { className: "login-trust", children: [
        /* @__PURE__ */ jsx(LuShieldCheck, {}),
        /* @__PURE__ */ jsx("span", { children: t("protectedTeam") }),
        /* @__PURE__ */ jsx("span", { className: "login-trust__status", children: t("systemsSecure") })
      ] }),
      /* @__PURE__ */ jsx("div", { className: "login-orbit login-orbit--one" }),
      /* @__PURE__ */ jsx("div", { className: "login-orbit login-orbit--two" })
    ] }),
    /* @__PURE__ */ jsxs("section", { className: "login-main", children: [
      /* @__PURE__ */ jsx("div", { className: "login-language", children: /* @__PURE__ */ jsxs("select", { "aria-label": t("language"), value: locale, onChange: (event) => setLocale(event.target.value), children: [
        /* @__PURE__ */ jsx("option", { value: "en", children: "English" }),
        /* @__PURE__ */ jsx("option", { value: "ps", children: "\u067E\u069A\u062A\u0648" }),
        /* @__PURE__ */ jsx("option", { value: "fa", children: "\u062F\u0631\u06CC" })
      ] }) }),
      /* @__PURE__ */ jsxs("div", { className: "login-card", children: [
        /* @__PURE__ */ jsx("span", { className: "login-card__icon", children: /* @__PURE__ */ jsx(LuLockKeyhole, {}) }),
        /* @__PURE__ */ jsx("span", { className: "eyebrow", children: t("businessBalance") }),
        /* @__PURE__ */ jsx("h2", { children: t("loginTitle") }),
        /* @__PURE__ */ jsx("p", { children: t("loginSubtitle") }),
        /* @__PURE__ */ jsxs("form", { onSubmit: submit, className: "login-form", children: [
          /* @__PURE__ */ jsxs("label", { children: [
            t("email"),
            /* @__PURE__ */ jsx("input", { type: "email", autoComplete: "username", required: true, value: email, onChange: (event) => setEmail(event.target.value), placeholder: "you@company.com" })
          ] }),
          /* @__PURE__ */ jsxs("label", { children: [
            t("password"),
            /* @__PURE__ */ jsx("input", { type: "password", autoComplete: "current-password", required: true, value: password, onChange: (event) => setPassword(event.target.value), placeholder: "\u2022\u2022\u2022\u2022\u2022\u2022\u2022\u2022\u2022\u2022\u2022\u2022" })
          ] }),
          error && /* @__PURE__ */ jsx("div", { className: "form-error", role: "alert", children: error }),
          /* @__PURE__ */ jsx("button", { type: "submit", className: "button button--primary button--wide", disabled: submitting, children: submitting ? /* @__PURE__ */ jsx("span", { className: "spinner spinner--light" }) : /* @__PURE__ */ jsxs(Fragment, { children: [
            t("signIn"),
            /* @__PURE__ */ jsx(LuArrowUpRight, {})
          ] }) })
        ] }),
        /* @__PURE__ */ jsxs("div", { className: "login-card__foot", children: [
          /* @__PURE__ */ jsx(LuShieldCheck, {}),
          /* @__PURE__ */ jsx("span", { children: t("remember") })
        ] })
      ] }),
      /* @__PURE__ */ jsxs("span", { className: "login-copyright", children: [
        "\xA9 ",
        (/* @__PURE__ */ new Date()).getFullYear(),
        " ",
        t("workspaceFooter")
      ] })
    ] })
  ] });
}
export {
  LoginPage
};
