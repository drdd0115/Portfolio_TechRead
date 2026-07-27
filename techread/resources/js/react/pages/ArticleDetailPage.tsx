import { ArrowLeft, Calendar, ExternalLink, Tag } from "lucide-react";
import { useEffect, useState } from "react";
import { Link, useNavigate, useParams } from "react-router-dom";
import { articleStatusOptions } from "../features/articles/constants";
import ArticleStatusBadge from "../features/articles/components/ArticleStatusBadge";
import { useArticleQuery } from "../features/articles/hooks/useArticleQuery";
import { useUpdateArticleUserStateMutation } from "../features/articles/hooks/useUpdateArticleUserStateMutation";
import type { ArticleStatus } from "../services/articleApi";

/**
 * 記事詳細画面を表示する。
 *
 * 記事本文の確認と、ログインユーザーごとのステータス・メモ更新を担当する。
 */
export default function ArticleDetailPage() {
    const { id } = useParams<{ id: string }>();
    const { data, isLoading, error } = useArticleQuery(id);
    const article = data?.data;

    const [status, setStatus] = useState<ArticleStatus>("unselected");
    const [memo, setMemo] = useState("");

    const mutation = useUpdateArticleUserStateMutation(article?.id ?? 0);
    const navigate = useNavigate();

    // APIから取得した最新の記事状態を、編集フォームの初期値として反映する
    useEffect(() => {
        if (!article) return;

        setStatus(article.user_status);
        setMemo(article.memo ?? "");
    }, [article]);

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
                <p className="rounded-lg border border-rose-200 bg-rose-50 p-4 text-sm text-rose-700">
                    記事の取得に失敗しました。
                </p>
            </div>
        )
    }

    if (!article) {
        return (
            <div className="px-4 py-5 md:px-8 md:py-8">
                <p className="rounded-lg border border-[#E5E5E7] bg-white p-4 text-sm text-[#6E6E73]">
                    記事が見つかりません。
                </p>
            </div>
        );
    }

    function handleSave() {
        if (!article) return;

        // 空文字はメモなしとして扱い、APIにはnullで渡して保存状態を揃える
        const normalizedMemo = memo.trim() === "" ? null : memo;
        const payload: {
            status?: ArticleStatus;
            memo?: string | null;
        } = {};

        // statusだけ更新、memoだけ更新のAPI仕様に合わせ、変更された項目だけ送信する
        if (status !== article.user_status) {
            payload.status = status;
        }

        if (normalizedMemo !== article.memo) {
            payload.memo = normalizedMemo;
        }

        if (Object.keys(payload).length === 0) {
            return;
        }

        mutation.mutate(payload, {
            onSuccess: () => {
                // 保存後は一覧へ戻し、一覧画面側で一度だけ完了メッセージを表示する
                navigate("/articles", {
                    state: {
                        toastMessage: "保存しました。",
                    },
                });
            },
        });
    }

    const publishedDate = article.published_at ? new Date(article.published_at).toLocaleString("ja-JP") : null;

    return (
        <>
            <div className="w-full">
                <header className="border-b border-[#E5E5E7] bg-white">
                    <div className="mx-auto max-w-3xl px-4 md:px-8">
                        <div className="flex h-16 items-center">
                            <Link to="/articles" className="flex items-center gap-2 text-sm text-[#6E6E73] transition-colors hover:text-[#1D1D1F]">
                                <ArrowLeft className="h-5 w-5" />
                                記事一覧へ戻る
                            </Link>
                        </div>
                    </div>
                </header>

                <main className="mx-auto max-w-3xl space-y-6 px-4 py-6 md:px-8 md:py-10">
                    <article className="rounded-xl border border-[#E5E7EB] bg-white p-6 shadow-sm">
                        <div className="mb-3 flex flex-wrap items-center gap-2 text-xs text-[#6E6E73]">
                            <span>{article.source?.name ?? "不明"}</span>

                            {publishedDate && (
                                <>
                                    <span className="text-[#D2D2D7]">・</span>
                                    <Calendar className="h-3.5 w-3.5" />
                                    <span>{publishedDate}</span>
                                </>
                            )}

                            {article.categories.length > 0 && (
                                <>
                                    <span className="text-[#D2D2D7]">・</span>
                                    <Tag className="h-3.5 w-3.5" />
                                    <span>{article.categories.map((category) => category.name).join(", ")}</span>
                                </>
                            )}
                        </div>

                        <div className="mb-3 flex items-start justify-between gap-4">
                            <h1 className="min-w-0 flex-1 text-2xl font-semibold leading-snug text-[#1D1D1F] md:text-4xl">
                                {article.title}
                            </h1>
                            <div className="shrink-0">
                                <ArticleStatusBadge status={article.user_status} />
                            </div>
                        </div>

                        {article.summary && (
                            <p className="mb-6 text-base leading-7 text-[#6E6E73]">
                                {article.summary}
                            </p>
                        )}

                        <a href={article.url}
                            target="_blank"
                            rel="noreferrer"
                            className="inline-flex items-center gap-1 text-sm text-[#505081] transition-colors hover:text-[#272757] hover:underline">
                            元記事を読む
                            <ExternalLink className="h-4 w-4" />
                        </a>
                    </article>

                    <section className="rounded-xl border border-[#E5E7EB] bg-white p-6 shadow-sm">
                        <h2 className="mb-6 text-xl font-semibold leading-snug text-[#1D1D1F]">意思決定</h2>

                        <div className="space-y-5">
                            <div>
                                <p className="mb-2 text-sm font-medium text-[#6E6E73]">ステータス</p>
                                <div className="grid grid-cols-2 gap-2 md:grid-cols-4">
                                    {articleStatusOptions
                                    .filter((option) => option.value !== "")
                                    .map((option) => (
                                        <button type="button"
                                            key={option.value}
                                            onClick={() => setStatus(option.value as ArticleStatus)}
                                            className={[
                                                "h-12 rounded-lg border px-4 text-base transition-colors",
                                                status === option.value
                                                    ? "border-[#505081] bg-[#505081] text-white shadow-sm"
                                                    : "border-[#E5E7EB] bg-[#F5F5F7] text-[#1D1D1F] hover:bg-white",
                                            ].join(" ")}
                                        >
                                            {option.label}
                                        </button>
                                    ))}
                                </div>
                            </div>

                            <label className="block">
                                <span className="mb-2 block text-sm font-medium text-[#6E6E73]">
                                    メモ
                                </span>
                                <textarea
                                    value={memo}
                                    onChange={(event) => setMemo(event.target.value)}
                                    rows={6}
                                    placeholder="例：Server Componentsの実装パターンが参考になる。次のプロジェクトで試したい。"
                                    className="w-full rounded-lg border border-[#E5E7EB] bg-[#F5F5F7] px-4 py-3 text-base leading-7 text-[#1D1D1F] placeholder-[#86868B] focus:border-[#505081] focus:outline-none focus:ring-0" />
                            </label>

                            <div className="flex items-center gap-3">
                                <button
                                    type="button"
                                    onClick={handleSave}
                                    disabled={mutation.isPending}
                                    className="h-12 flex-1 rounded-lg bg-[#505081] px-6 text-base font-medium text-white shadow-sm transition-colors hover:bg-[#272757] disabled:cursor-not-allowed disabled:opacity-60">
                                        {mutation.isPending ? "保存中..." : "保存する"}
                                </button>

                                <Link to="/articles" className="flex h-12 items-center rounded-lg border border-[#E5E7EB] bg-white px-6 text-base text-[#1D1D1F] transition-colors hover:bg-[#F5F5F7]">
                                    キャンセル
                                </Link>
                            </div>

                            {mutation.isError && (
                                <p className="rounded-lg border border-rose-200 bg-rose-50 px-4 py-2 text-sm text-rose-700">
                                保存に失敗しました。
                                </p>
                            )}
                        </div>
                    </section>
                </main>
            </div>
        </>
    );
}
