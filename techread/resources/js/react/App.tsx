import { Navigate, Route, Routes } from "react-router-dom";
import AppLayout from "./components/AppLayout";
import ArticleDetailPage from "./pages/ArticleDetailPage";
import ArticleListPage from "./pages/ArticleListPage";

/**
 * React側の画面ルーティングを定義する。
 */
export default function App() {
    return (
        <>
            <Routes>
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
            </Routes>
        </>
    );
}
