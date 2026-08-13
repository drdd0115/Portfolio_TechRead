import { Filter, RefreshCw, Search } from "lucide-react";
import ArticleCard from "../features/articles/components/ArticleCard";
import { useArticleListSearchParams } from "../features/articles/hooks/useArticleListSearchParams";
import { useArticlesQuery } from "../features/articles/hooks/useArticlesQuery";
import { useCategoriesQuery } from "../features/articles/hooks/useCategoriesQuery";
import { useQueryClient } from "@tanstack/react-query";
import { useEffect, useRef, useState } from "react";
import { useLocation, useNavigate } from "react-router-dom";
import { messageTimings } from "../features/articles/messageTimings";
import { useStartArticleFetchMutation } from "../features/articles/hooks/useStartArticleFetchMutation";
import { useArticleFetchRunQuery } from "../features/articles/hooks/useArticleFetchRunQuery";
import { useActiveArticleFetchRunQuery } from "../features/articles/hooks/useActiveArticleFetchRunQuery";
import type { ArticleFetchStatus } from "../services/articleFetchApi";
import ArticleStatusFilter from "../features/articles/components/ArticleStatusFilter";
import ArticlePublishedDateFilter from "../features/articles/components/ArticlePublishedDateFilter";

type ArticleFetchButtonState = {
    label: string;
    isRunning: boolean;
};

function getArticleFetchButtonState(isRestoring: boolean, isStarting: boolean, status: ArticleFetchStatus | undefined): ArticleFetchButtonState {
    if (isRestoring) {
        return {
            label: "確認中...",
            isRunning: true,
        };
    }

    if (isStarting) {
        return {
            label: "受付中...",
            isRunning: true,
        };
    }

    switch (status) {
        case "queued":
            return {
                label: "更新待ち...",
                isRunning: true,
            };

        case "processing":
            return {
                label: "更新中...",
                isRunning: true,
            };

        default:
            return {
                label: "記事更新",
                isRunning: false,
            };
    }
}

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

    const location = useLocation();
    const navigate = useNavigate();
    const [toastMessage, setToastMessage] = useState<string | null>(null);
    const [isToastVisible, setIsToastVisible] = useState(false);

    const queryClient = useQueryClient();
    const startFetchMutation = useStartArticleFetchMutation();
    const activeFetchRunQuery = useActiveArticleFetchRunQuery();
    const [activeFetchRunId, setActiveFetchRunId] = useState<string | null>(null);
    const [refreshErrorMessage, setRefreshErrorMessage] = useState<string | null>(null);

    const fetchRunQuery = useArticleFetchRunQuery(activeFetchRunId);

    const restoredActiveRunRef = useRef(false);
    const handledTerminalRunIdRef = useRef<string | null>(null);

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
    const [isRefreshErrorVisible, setIsRefreshErrorVisible] = useState(false);

    // Jobの完了結果は一覧内の通知として一定時間だけ表示する
    useEffect(() => {
        if (refreshMessage === null) return;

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
    }, [refreshMessage]);

    // 受付エラーとJob失敗を同じ表示時間で通知する
    useEffect(() => {
        if (refreshErrorMessage === null) return;

        setIsRefreshErrorVisible(true);

        const fadeTimerId = window.setTimeout(() => {
            setIsRefreshErrorVisible(false);
        }, messageTimings.fadeOutStartMs);

        const removeTimerId = window.setTimeout(() => {
            setRefreshErrorMessage(null);
        }, messageTimings.removeMs);

        return () => {
            window.clearTimeout(fadeTimerId);
            window.clearTimeout(removeTimerId);
        };
    }, [refreshErrorMessage]);

    // 再読み込み後も、すでに実行中の記事更新を引き続き監視する
    useEffect(() => {
        if (restoredActiveRunRef.current || activeFetchRunQuery.isPending) {
            return;
        }

        restoredActiveRunRef.current = true;
        const activeRun = activeFetchRunQuery.data?.data;

        if (activeRun) {
            setActiveFetchRunId(activeRun.id);
        }
    }, [activeFetchRunQuery.data,activeFetchRunQuery.isPending,]);

    useEffect(() => {
        const run = fetchRunQuery.data?.data;

        if (!run ||
            (run.status !== "succeeded" && run.status !== "failed") ||
            handledTerminalRunIdRef.current === run.id)
        {
            return;
        }

        handledTerminalRunIdRef.current = run.id;

        if (run.status === "succeeded") {
            // 検索条件ごとの記事一覧キャッシュをまとめて最新状態へ更新する
            void queryClient.invalidateQueries({
                queryKey: ["articles"],
            });

            setRefreshMessage(
                `記事更新が完了しました。新規：${run.created_count}件 / 更新：${run.updated_count}件`
            );
        } else {
            setRefreshErrorMessage(
                "記事更新に失敗しました。時間をおいて再度お試しください。"
            );
        }

        setActiveFetchRunId(null);
    }, [fetchRunQuery.data, queryClient,]);

    const fetchStatus = fetchRunQuery.data?.data.status;

    const articleFetchButtonState = getArticleFetchButtonState(
        activeFetchRunQuery.isPending,
        startFetchMutation.isPending,
        fetchStatus
    );

    // 新しい記事更新を始める前に、前回の通知状態を解除する
    const handleRefresh = () => {
        setRefreshMessage(null);
        setRefreshErrorMessage(null);
        handledTerminalRunIdRef.current = null;

        startFetchMutation.reset();

        startFetchMutation.mutate(undefined, {
            onSuccess: (response) => {
                setActiveFetchRunId(response.data.id);
            },
            onError: () => {
                setRefreshErrorMessage(
                    "記事更新の受付に失敗しました。"
                );
            },
        });
    };

    const hasArticleFilters = Boolean(
        queryParams.keyword ||
        queryParams.category_id ||
        queryParams.status ||
        queryParams.published_from ||
        queryParams.published_to
    );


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
                                    maxLength={100}
                                    placeholder="キーワードで検索..."
                                    className="h-12 w-full appearance-none rounded-lg border border-[#E5E7EB] bg-white pl-11 pr-4 text-base text-[#1D1D1F] placeholder-[#86868B] focus:!border-[#505081] focus:!outline-none focus:!ring-0 focus:!shadow-none"
                                />
                            </div>

                            <button type="submit" className="h-12 rounded-lg border border-[#E5E7EB] bg-white px-6 text-base text-[#1D1D1F] transition-colors hover:bg-[#F5F5F7]">
                                検索
                            </button>

                            <button
                                type="button"
                                onClick={handleRefresh}
                                disabled={articleFetchButtonState.isRunning}
                                className="flex h-12 items-center justify-center gap-2 rounded-lg bg-[#505081] px-6 text-base text-white shadow-sm transition-colors hover:bg-[#272757] disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <RefreshCw className={["h-5 w-5", articleFetchButtonState.isRunning ? "animate-spin" : "",].join(" ")} />
                                {articleFetchButtonState.label}
                            </button>
                        </form>

                        <ArticlePublishedDateFilter from={form.publishedFromInput} to={form.publishedToInput} onApply={actions.applyPublishedDateRange} />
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

                    <div className="mb-5">
                        <ArticleStatusFilter value={form.statusInput} onChange={(status) => actions.applyStatus(status)} />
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

                        {refreshErrorMessage && (
                            <p
                                className={[
                                    "w-full rounded-lg border border-rose-200 bg-rose-50 px-4 py-2 text-rose-700 transition-opacity duration-700",
                                    isRefreshErrorVisible ? "opacity-100" : "opacity-0",
                                ].join(" ")}
                            >
                                {refreshErrorMessage}
                            </p>
                        )}

                        {categoriesError && (
                            <p className="w-full rounded-lg border border-amber-200 bg-amber-50 px-4 py-2 text-amber-700">
                                カテゴリの取得に失敗しました。
                            </p>
                        )}

                        {fetchRunQuery.hasPollingTimedOut && (
                            <p className="w-full rounded-lg border border-amber-200 bg-amber-50 px-4 py-2 text-amber-700">
                                記事更新に時間がかかっています。しばらくしてから画面を再読み込みしてください。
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
                                {hasArticleFilters
                                    ? "条件に一致する記事が見つかりませんでした。"
                                    : "記事がまだ登録されていません。記事更新を実行してください。"}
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
