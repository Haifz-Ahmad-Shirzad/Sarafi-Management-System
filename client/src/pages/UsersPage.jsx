import { Fragment, jsx, jsxs } from "react/jsx-runtime";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import toast from "react-hot-toast";
import { LuShield, LuUserRoundCog } from "react-icons/lu";
import { getApiError, managementApi } from "../api";
import { ErrorState, PageHeader, SkeletonState } from "../components/Shared";
import { useLocale } from "../locale";
function UsersPage() {
  const { t } = useLocale();
  const queryClient = useQueryClient();
  const users = useQuery({ queryKey: ["users"], queryFn: managementApi.users });
  const changeRole = useMutation({
    mutationFn: ({ userId, roleId }) => managementApi.updateRole(userId, roleId),
    onSuccess: async () => {
      await queryClient.invalidateQueries({ queryKey: ["users"] });
      toast.success(t("updateSuccess"));
    },
    onError: (error) => toast.error(getApiError(error, t("error")))
  });
  if (users.isLoading) return /* @__PURE__ */ jsx(SkeletonState, {});
  if (users.isError || !users.data) return /* @__PURE__ */ jsx(ErrorState, {});
  return /* @__PURE__ */ jsxs(Fragment, { children: [
    /* @__PURE__ */ jsx(PageHeader, { eyebrow: t("team"), title: t("usersTitle"), description: t("teamDescription") }),
    /* @__PURE__ */ jsxs("section", { className: "panel list-panel", children: [
      /* @__PURE__ */ jsxs("div", { className: "panel-heading panel-heading--table", children: [
        /* @__PURE__ */ jsxs("div", { children: [
          /* @__PURE__ */ jsx("span", { className: "eyebrow", children: t("administration") }),
          /* @__PURE__ */ jsx("h2", { children: t("teamMembers") })
        ] }),
        /* @__PURE__ */ jsx("span", { className: "count-pill", children: users.data.data.total })
      ] }),
      /* @__PURE__ */ jsx("div", { className: "table-scroll", children: /* @__PURE__ */ jsxs("table", { className: "data-table", children: [
        /* @__PURE__ */ jsx("thead", { children: /* @__PURE__ */ jsxs("tr", { children: [
          /* @__PURE__ */ jsx("th", { children: t("teamMember") }),
          /* @__PURE__ */ jsx("th", { children: t("role") }),
          /* @__PURE__ */ jsx("th", { children: t("permissions") })
        ] }) }),
        /* @__PURE__ */ jsx("tbody", { children: users.data.data.data.map((user) => {
          const currentRole = user.roles[0];
          return /* @__PURE__ */ jsxs("tr", { children: [
            /* @__PURE__ */ jsx("td", { children: /* @__PURE__ */ jsxs("div", { className: "person-cell", children: [
              /* @__PURE__ */ jsx("span", { className: "avatar avatar--table", children: user.name.slice(0, 1) }),
              /* @__PURE__ */ jsxs("span", { children: [
                /* @__PURE__ */ jsx("strong", { children: user.name }),
                /* @__PURE__ */ jsx("small", { className: "user-email", children: user.email })
              ] })
            ] }) }),
            /* @__PURE__ */ jsxs("td", { children: [
              /* @__PURE__ */ jsxs("label", { className: "sr-only", htmlFor: `role-${user.id}`, children: [
                t("role"),
                " \u2014 ",
                user.name
              ] }),
              /* @__PURE__ */ jsxs("select", { id: `role-${user.id}`, className: "role-select", value: currentRole?.id || "", disabled: changeRole.isPending, onChange: (event) => changeRole.mutate({ userId: user.id, roleId: Number(event.target.value) }), children: [
                /* @__PURE__ */ jsx("option", { value: "", children: t("noRole") }),
                users.data.roles.map((role) => /* @__PURE__ */ jsx("option", { value: role.id, children: role.slug === "admin" ? t("admin") : t("cashier") }, role.id))
              ] })
            ] }),
            /* @__PURE__ */ jsx("td", { children: /* @__PURE__ */ jsxs("span", { className: "permission-summary", children: [
              /* @__PURE__ */ jsx(LuShield, {}),
              currentRole?.slug === "admin" ? t("allPermissions") : t("cashierPermissions")
            ] }) })
          ] }, user.id);
        }) })
      ] }) }),
      !users.data.data.data.length && /* @__PURE__ */ jsxs("div", { className: "empty-state", children: [
        /* @__PURE__ */ jsx(LuUserRoundCog, {}),
        /* @__PURE__ */ jsx("strong", { children: t("noUsers") })
      ] })
    ] })
  ] });
}
export {
  UsersPage
};
