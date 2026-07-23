import { Link } from "react-router-dom";
import type { Article } from "../../../services/articleApi";
import ArticleStatusBadge from "./ArticleStatusBadge";


type ArticleCardProps = {
    article: Article;
}

/**
 * 記事一覧に表示する記事カード。
 *
 * 一覧では詳細へ遷移しやすいよう、カード全体をリンクとして扱う。
 */
export default function ArticleCard({ article }: ArticleCardProps) {
    const publishedDate = article.published_at
        ? new Date(article.published_at).toLocaleDateString("ja-JP")
        : null;

    const categoryNames = article.categories.length > 0
        ? article.categories.map((category) => category.name).join(", ")
        : "カテゴリなし";

    return (
        <>
            <Link to={`/articles/${article.id}`} className="block rounded-xl border border-[#E5E7EB] bg-white p-6 transition-all hover:shadow-md">
                <div className="flex items-start justify-between gap-4">
                    <div className="min-w-0 flex-1">
                        <div className="mb-3 flex flex-wrap items-center gap-2 text-xs leading-5 text-[#6E6E73]">
                            <span>{article.source?.name ?? "不明"}</span>
                            <span className="text-[#D2D2D7]">・</span>
                            <span>{categoryNames}</span>

                            {publishedDate && (
                                <>
                                    <span className="text-[#D2D2D7]">・</span>
                                    <span>{publishedDate}</span>
                                </>
                            )}
                        </div>

                        <h2 className="mb-3 truncate text-xl font-semibold leading-snug text-[#1D1D1F]">
                            {article.title}
                        </h2>

                        {article.summary && (
                            <p className="line-clamp-2 text-base leading-7 text-[#6E6E73]">
                                {article.summary}
                            </p>
                        )}
                    </div>

                    <div className="shrink-0">
                        <ArticleStatusBadge status={article.user_status} />
                    </div>
                </div>
            </Link>
        </>
    )
}
