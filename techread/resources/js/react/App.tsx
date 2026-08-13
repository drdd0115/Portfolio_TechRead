import { Navigate, Route, Routes } from "react-router-dom";
import AppLayout from "./components/AppLayout";
import ArticleDetailPage from "./pages/ArticleDetailPage";
import ArticleListPage from "./pages/ArticleListPage";
import LoginPage from "./pages/auth/LoginPage";
import RegisterPage from "./pages/auth/RegisterPage";
import ForgotPasswordPage from "./pages/auth/ForgotPasswordPage";
import ResetPasswordPage from "./pages/auth/ResetPasswordPage";
import ConfirmPasswordPage from "./pages/auth/ConfirmPasswordPage";
import ProfileSettingsPage from "./pages/settings/ProfileSettingsPage";
import SecuritySettingsPage from "./pages/settings/SecuritySettingsPage";

/**
 * React側の画面ルーティングを定義する。
 */
export default function App() {
    return (
        <>
            <Routes>
                <Route path="/login" element={<LoginPage />} />
                <Route path="/register" element={<RegisterPage />} />
                <Route path="/forgot-password" element={<ForgotPasswordPage />} />
                <Route path="/reset-password/:token" element={<ResetPasswordPage />} />
                <Route path="/user/confirm-password" element={<ConfirmPasswordPage />} />

                {/* ルートアクセス時はMVPのメイン画面である記事一覧へ誘導する */}
                <Route path="/" element={<Navigate to="/articles" replace />} />

                <Route path="/articles"
                    element={
                        <AppLayout>
                            <ArticleListPage />
                        </AppLayout>
                    } />
                <Route path="/articles/:id"
                    element={
                        <AppLayout>
                            <ArticleDetailPage />
                        </AppLayout>
                    } />

                <Route path="/settings" element={<Navigate to="/settings/profile" replace />} />
                <Route path="/settings/profile"
                    element={
                        <AppLayout>
                            <ProfileSettingsPage />
                        </AppLayout>
                    }
                />
                <Route path="/settings/security"
                    element={
                        <AppLayout>
                            <SecuritySettingsPage />
                        </AppLayout>
                    }
                />
            </Routes>
        </>
    );
}
