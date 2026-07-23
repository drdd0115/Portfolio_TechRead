import { Calendar, Filter, RefreshCw, Search } from "lucide-react";
import ArticleCard from "../features/articles/components/ArticleCard";
import { useArticleListSearchParams } from "../features/articles/hooks/useArticleListSearchParams";
import { useArticlesQuery } from "../features/articles/hooks/useArticlesQuery";
import { useCategoriesQuery } from "../features/articles/hooks/useCategoriesQuery";
import { useRefreshArticlesMutation } from "../features/articles/hooks/useRefreshArticlesMutation";
import { useEffect, useState } from "react";
import { useLocation, useNavigate } from "react-router-dom";
import { messageTimings } from "../features/articles/messageTimings";

/**
 * 記事一覧画面を表示する。
 *
 * URLクエリと画面状態を同期しながら、検索、カテゴリ絞り込み、
 * 記事取得、更新結果メッセージの表示をまとめて扱う。
 */
export default function ArticleListPage() {
    const { queryParams, form, actions } = useArticleListSearchParams();
    const { data, isLoading, error } = useArticlesQuery(queryParams);
    const {
        data: categories,
        isLoading: isCategoriesLoading,
        error: categoriesError,
    } = useCategoriesQuery();
    const refreshMutation = useRefreshArticlesMutation();

    const location = useLocation();
    const navigate = useNavigate();
    const [toastMessage, setToastMessage] = useState<string | null>(null);
    const [isToastVisible, setIsToastVisible] = useState(false);

    // 詳細画面から戻った直後だけ、保存完了メッセージを表示する
    useEffect(() => {
        const state = location.state as { toastMessage?: string } | null;
        const message = state?.toastMessage;

        if (!message) return;

        setToastMessage(message);
        setIsToastVisible(true);

        const fadeTimerId = window.setTimeout(() => {
            setIsToastVisible(false);
        }, messageTimings.fadeOutStartMs);

        const removeTimerId = window.setTimeout(() => {
            setToastMessage(null);

            // 戻る・再読み込みで同じメッセージが再表示されないよう履歴のstateを消す
            navigate(`${location.pathname}${location.search}`, {
                replace: true,
                state: null,
            });
        }, messageTimings.removeMs);

        return () => {
            window.clearTimeout(fadeTimerId);
            window.clearTimeout(removeTimerId);
        };
    }, [location.state, location.pathname, location.search, navigate]);


    const [refreshMessage, setRefreshMessage] = useState<string | null>(null);
    const [isRefreshMessageVisible, setIsRefreshMessageVisible] = useState(false);

    // 記事更新の成功結果は一覧内の通知として一定時間だけ表示する
    useEffect(() => {
        if (!refreshMutation.isSuccess) return;

        setRefreshMessage(
            `記事を更新しました。新規：${refreshMutation.data.created_count}件 / 更新：${refreshMutation.data.updated_count}件`
        );
        setIsRefreshMessageVisible(true);

        const fadeTimerId = window.setTimeout(() => {
            setIsRefreshMessageVisible(false);
        }, messageTimings.fadeOutStartMs);

        const removeTimerId = window.setTimeout(() => {
            setRefreshMessage(null);
        }, messageTimings.removeMs);

        return () => {
            window.clearTimeout(fadeTimerId);
            window.clearTimeout(removeTimerId);
        };
    }, [refreshMutation.isSuccess, refreshMutation.data]);


    if (isLoading) {
        return (
            <div className="px-4 py-5 md:px-8 md:py-8">
                <p className="text-sm text-[#6E6E73]">読み込み中...</p>
            </div>
        );
    }

    if (error) {
        return (
            <div className="px-4 py-5 md:px-8 md:py-8">
                <div className="rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
                    記事の取得に失敗しました。
                </div>
            </div>
        );
    }

    return (
        <>
            {toastMessage && (
                <div className="pointer-events-none fixed inset-x-0 top-6 z-50 flex justify-center px-4">
                    <div
                        className={[
                            "w-full max-w-md rounded-lg border border-emerald-200 bg-white px-5 py-3 text-sm text-emerald-700 shadow-lg transition-opacity duration-700",
                            isToastVisible ? "opacity-100" : "opacity-0",
                        ].join(" ")}
                    >
                        {toastMessage}
                    </div>
                </div>
            )}
            <div className="w-full">
                <div className="mx-auto max-w-[1200px] px-4 py-6 md:px-6 md:py-10">
                    <div className="mb-8 space-y-4">
                        <form onSubmit={(event) => { event.preventDefault();  actions.applySearch(); }} className="flex flex-col gap-4 md:flex-row">
                            <div className="relative flex-1">
                                <Search className="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-[#86868B]" />
                                <input
                                    type="search"
                                    value={form.keywordInput}
                                    onChange={(event) => form.setKeywordInput(event.target.value)}
                                    placeholder="キーワードで検索..."
                                    className="h-12 w-full appearance-none rounded-lg border border-[#E5E7EB] bg-white pl-11 pr-4 text-base text-[#1D1D1F] placeholder-[#86868B] focus:!border-[#505081] focus:!outline-none focus:!ring-0 focus:!shadow-none"
                                />
                            </div>

                            <button type="submit" className="h-12 rounded-lg border border-[#E5E7EB] bg-white px-6 text-base text-[#1D1D1F] transition-colors hover:bg-[#F5F5F7]">
                                検索
                            </button>

                            <button
                                type="button"
                                onClick={() => refreshMutation.mutate()} disabled={refreshMutation.isPending}
                                className="flex h-12 items-center justify-center gap-2 rounded-lg bg-[#505081] px-6 text-base text-white shadow-sm transition-colors hover:bg-[#272757] disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <RefreshCw className={["h-5 w-5", refreshMutation.isPending ? "animate-spin" : "",].join(" ")} />
                                {refreshMutation.isPending ? "更新中..." : "記事更新"}
                            </button>
                        </form>

                        <div className="flex items-center gap-3 rounded-lg border border-[#D2D2D7] bg-white p-4">
                            <Calendar className="h-5 w-5 shrink-0 text-[#6E6E73]" />
                            <p className="text-base leading-7 text-[#6E6E73]">
                                日付絞り込みはMVP後に追加予定です。
                            </p>
                        </div>
                    </div>

                    <div className="mb-5 flex items-center gap-2 overflow-x-auto pb-2">
                        <Filter className="h-5 w-5 shrink-0 text-[#6E6E73]" />

                        {/* カテゴリは選択後すぐURLクエリへ反映し、一覧取得条件を更新する */}
                        <button
                            type="button"
                            onClick={() => actions.applyCategory("")}
                            className={[
                                "h-10 whitespace-nowrap rounded-lg px-4 text-sm transition-colors",
                                form.categoryIdInput === ""
                                    ? "bg-[#505081] text-white shadow-sm"
                                    : "border border-[#E5E7EB] bg-white text-[#1D1D1F] hover:bg-[#F5F5F7]",
                            ].join(" ")}>
                            すべて
                        </button>
                        {categories?.data.map((category) => (
                            <button
                                type="button"
                                key={category.id}
                                onClick={() => actions.applyCategory(String(category.id))}
                                disabled={isCategoriesLoading || Boolean(categoriesError)}
                                className={[
                                    "whitespace-nowrap rounded-lg px-4 py-2 text-sm transition-colors disabled:opacity-60",
                                    form.categoryIdInput === String(category.id) ? "bg-[#505081] text-white shadow-sm" : "border border-[#D2D2D7] bg-white text-[#1D1D1F] hover:bg-[#F5F5F7]",
                                ].join(" ")}
                            >
                                {category.name}
                            </button>
                        ))}
                    </div>

                    {/* メッセージ領域の高さを確保し、表示・非表示時のレイアウトずれを抑える */}
                    <div className="mb-6 min-h-10 text-sm">
                        {refreshMessage && (
                            <p
                                className={[
                                    "w-full rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-2 text-emerald-700 transition-opacity duration-700",
                                    isRefreshMessageVisible ? "opacity-100" : "opacity-0",
                                ].join(" ")}
                            >
                                {refreshMessage}
                            </p>
                        )}

                        {refreshMutation.isError && (
                            <p className="w-full rounded-lg border border-rose-200 bg-rose-50 px-4 py-2 text-rose-700">
                                記事更新に失敗しました。
                            </p>
                        )}

                        {categoriesError && (
                            <p className="w-full rounded-lg border border-amber-200 bg-amber-50 px-4 py-2 text-amber-700">
                                カテゴリの取得に失敗しました。
                            </p>
                        )}
                    </div>

                    {data && data.data.length > 0 ? (
                        <div className="mb-8 space-y-6">
                            {data.data.map((article) => (
                                <ArticleCard key={article.id} article={article} />
                            ))}
                        </div>
                    ) : (
                            <div className="rounded-lg border border-[#E5E5E7] bg-white py-16 text-center">
                                <p className="text-sm text-[#6E6E73]">
                                    記事が見つかりませんでした。記事更新を実行してください。
                                </p>
                            </div>
                    )}

                    {data && data.meta.total > 0 && (
                        <nav className="flex items-center justify-center gap-4">
                            <button
                                type="button"
                                disabled={data.meta.current_page <= 1}
                                onClick={() => actions.movePage(data.meta.current_page - 1)}
                                className="h-11 rounded-lg border border-[#E5E7EB] bg-white px-5 text-base text-[#1D1D1F] transition-colors hover:bg-[#F5F5F7] disabled:cursor-not-allowed disabled:text-[#D2D2D7]"
                            >
                                前へ
                            </button>

                            <span className="rounded-lg bg-[#505081] px-4 py-2 text-sm text-white shadow-sm">
                                {data.meta.current_page} / {data.meta.last_page}
                            </span>

                            <button
                                type="button"
                                disabled={data.meta.current_page >= data.meta.last_page}
                                onClick={() => actions.movePage(data.meta.current_page + 1)}
                                className="h-11 rounded-lg border border-[#E5E7EB] bg-white px-5 text-base text-[#1D1D1F] transition-colors hover:bg-[#F5F5F7] disabled:cursor-not-allowed disabled:text-[#D2D2D7]"
                            >
                                次へ
                            </button>
                        </nav>
                    )}
                </div>
            </div>
        </>
    );
}
