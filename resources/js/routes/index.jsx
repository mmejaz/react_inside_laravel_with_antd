import React, { lazy } from "react";
import { Navigate, Outlet, Route, Routes, useLocation } from "react-router-dom";
import NotFoundPage from "../components/NotFoundPage";
import PageLoader from "../components/PageLoader";
import RequirePermission from "../components/RequirePermission";
import ThemeProvider from "../components/ThemeProvider";
import { modules } from "../config/modules";
import { useSession, useUser } from "../hooks/useAuth";
import AdminLayout from "../layouts/AdminLayout";
import ForgotPasswordPage from "../modules/auth/pages/ForgotPasswordPage";
import LoginPage from "../modules/auth/pages/LoginPage";
import ResetPasswordPage from "../modules/auth/pages/ResetPasswordPage";

// Not in the menu.
const ChartsPage = lazy(() => import("../modules/charts/pages/ChartsPage"));
const ProfilePage = lazy(() => import("../modules/profile/pages/ProfilePage"));
const SecurityPage = lazy(() => import("../modules/security/pages/SecurityPage"));

function RequireAuth() {
    const user = useUser();
    const location = useLocation();
    return user ? <Outlet /> : <Navigate to="/login" replace state={{ from: location }} />;
}

// Logging in sets the user, which sends them back to the page they asked for.
function GuestOnly() {
    const user = useUser();
    const location = useLocation();
    return user ? <Navigate to={location.state?.from ?? "/"} replace /> : <Outlet />;
}

export default function AppRoutes() {
    const { isPending } = useSession();

    return (
        <ThemeProvider>
            {isPending ? (
                <PageLoader className="h-screen" />
            ) : (
                <Routes>
                    <Route element={<GuestOnly />}>
                        <Route path="/login" element={<LoginPage />} />
                        <Route path="/forgot-password" element={<ForgotPasswordPage />} />
                        <Route path="/reset-password/:token" element={<ResetPasswordPage />} />
                    </Route>
                    <Route element={<RequireAuth />}>
                        <Route element={<AdminLayout />}>
                            {modules.map(({ path, viewPermission, Page }) => (
                                <Route
                                    key={path}
                                    path={path}
                                    element={
                                        <RequirePermission path={path} permission={viewPermission}>
                                            <Page />
                                        </RequirePermission>
                                    }
                                />
                            ))}
                            <Route path="/charts" element={<ChartsPage />} />
                            <Route path="/profile" element={<ProfilePage />} />
                            <Route path="/security" element={<SecurityPage />} />
                            <Route path="*" element={<NotFoundPage />} />
                        </Route>
                    </Route>
                </Routes>
            )}
        </ThemeProvider>
    );
}
