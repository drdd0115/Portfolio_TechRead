import { Link } from "react-router-dom";
import { articleStatusLabels, articleStatusOptions } from "../features/articles/constants";
import { useArticleListSearchParams } from "../features/articles/hooks/useArticleListSearchParams";
import { useArticlesQuery } from "../features/articles/hooks/useArticlesQuery";
import type { ArticleStatus } from "../services/articleApi";
import { useCategoriesQuery } from "../features/articles/hooks/useCategoriesQuery";

export default function ArticleListPage() {
    const { queryParams, form, actions } = useArticleListSearchParams();
    const { data, isLoading, error } = useArticlesQuery(queryParams);
    const {
        data: categories,
        isLoading: isCategoriesLoading,
        error: categoriesError,
    } = useCategoriesQuery();

    if (isLoading) return <p>読み込み中...</p>;
    if (error) return <p>記事の取得に失敗しました。</p>;

    return (
        <>
            <main>
                <h1>記事一覧</h1>

                <form onSubmit={(event) => {
                    event.preventDefault();
                    actions.applySearch();
                }}>
                    <input
                        type="search"
                        value={form.keywordInput}
                        onChange={(event) => form.setKeywordInput(event.target.value)}
                        placeholder="キーワード"
                    />

                    <select
                        value={form.categoryIdInput}
                        onChange={(event) => form.setCategoryIdInput(event.target.value)}
                        disabled={isCategoriesLoading || Boolean(categoriesError)}
                    >
                        <option value="">すべてのカテゴリ</option>

                        {categories?.data.map((category) => (
                            <option key={category.id} value={String(category.id)}>
                                {category.name}
                            </option>
                        ))}
                    </select>

                    <select
                        value={form.statusInput}
                        onChange={(event) =>
                            form.setStatusInput(event.target.value as ArticleStatus | "")
                        }
                    >
                        {articleStatusOptions.map((option) => (
                            <option key={option.value || "all"} value={option.value}>
                                {option.label}
                            </option>
                        ))}
                    </select>

                    <button type="submit">検索</button>
                </form>

                <ul>
                    {data?.data.map((article) => (
                        <li key={article.id}>
                            <article>
                                <h2>
                                    <Link to={`/articles/${article.id}`}>
                                        {article.title}
                                    </Link>
                                </h2>

                                {article.summary && <p>{article.summary}</p>}

                                <p>
                                    取得元: {article.source?.name ?? "不明"} / 状態:{" "}
                                    {articleStatusLabels[article.user_status]}
                                </p>

                                <p>
                                    カテゴリ:{" "}
                                    {article.categories.length > 0
                                        ? article.categories.map((category) => category.name).join(", ")
                                        : "なし"}
                                </p>

                                {article.published_at && (
                                    <p>
                                        公開日:{" "}
                                        {new Date(article.published_at).toLocaleString()}
                                    </p>
                                )}
                            </article>
                        </li>
                    ))}
                </ul>

                {data && (
                    <nav>
                        <button
                            type="button"
                            disabled={data.meta.current_page <= 1}
                            onClick={() => actions.movePage(data.meta.current_page - 1)}
                        >
                            前へ
                        </button>

                        <span>
                            {data.meta.current_page} / {data.meta.last_page}
                        </span>

                        <button
                            type="button"
                            disabled={data.meta.current_page >= data.meta.last_page}
                            onClick={() => actions.movePage(data.meta.current_page + 1)}
                        >
                            次へ
                        </button>
                    </nav>
                )}
            </main>
        </>
    );
}
