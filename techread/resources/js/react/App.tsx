import { Link, Route, Routes } from "react-router-dom";
import ArticleListPage from "./pages/ArticleListPage";

function HomePage() {
    return <h1>TechFeed Home</h1>;
}

function ArticleDetailPage() {
    return <h1>記事詳細</h1>
}

export default function App() {
    return (
        <>
            <nav>
                <Link to="/">ホーム</Link> | <Link to="/articles">記事一覧</Link>
            </nav>

            <Routes>
                <Route path="/" element={<HomePage />} />
                <Route path="/articles" element={<ArticleListPage />} />
                <Route path="/articles/:id" element={<ArticleDetailPage />} />
            </Routes>
        </>
    );
}
