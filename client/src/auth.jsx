import { jsx } from "react/jsx-runtime";
import { createContext, useCallback, useContext, useEffect, useMemo, useState } from "react";
import { authApi, getApiError, hasStoredToken } from "./api";
import { useLocale } from "./locale";
const AuthContext = createContext(null);
function AuthProvider({ children }) {
  const { t } = useLocale();
  const [user, setUser] = useState(null);
  const [ready, setReady] = useState(false);
  const clearSession = useCallback(() => setUser(null), []);
  useEffect(() => {
    const handleUnauthorized = () => clearSession();
    window.addEventListener("sarafi:unauthorized", handleUnauthorized);
    if (!hasStoredToken()) {
      setReady(true);
    } else {
      authApi.me().then(setUser).catch(() => clearSession()).finally(() => setReady(true));
    }
    return () => window.removeEventListener("sarafi:unauthorized", handleUnauthorized);
  }, [clearSession]);
  const login = async (email, password) => {
    const signedInUser = await authApi.login(email, password);
    setUser(signedInUser);
  };
  const logout = async () => {
    try {
      await authApi.logout();
    } catch (error) {
      if (hasStoredToken()) throw new Error(getApiError(error, t("error")));
    } finally {
      setUser(null);
    }
  };
  const value = useMemo(() => ({
    user,
    ready,
    login,
    logout,
    can: (permission) => user?.permissions.includes(permission) ?? false
  }), [ready, t, user]);
  return /* @__PURE__ */ jsx(AuthContext.Provider, { value, children });
}
function useAuth() {
  const context = useContext(AuthContext);
  if (!context) throw new Error("useAuth must be used within AuthProvider");
  return context;
}
export {
  AuthProvider,
  useAuth
};
