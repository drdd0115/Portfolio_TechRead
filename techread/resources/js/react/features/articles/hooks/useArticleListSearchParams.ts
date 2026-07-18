import { useMemo, useState } from "react";
import { useSearchParams } from "react-router-dom";
import type { ArticleListParams, ArticleStatus } from "../../../services/articleApi";

/**
 * 記事一覧の検索条件をURLクエリとフォーム状態に分けて管理する。
 *
 * URLを共有・再読み込みしても同じ検索結果を再現できるようにする。
 */
export function useArticleListSearchParams() {
    const [searchParams, setSearchParams] = useSearchParams();

    // APIに渡す確定済み条件はURLクエリから復元する
    const keyword = searchParams.get("keyword") ?? "";
    const categoryId = searchParams.get("category_id") ?? "";
    const status = (searchParams.get("status") ?? "") as ArticleStatus | "";
    const page = Number(searchParams.get("page") ?? "1");

    // 入力途中の値はURLへ即反映せず、検索実行時に確定させる
    const [keywordInput, setKeywordInput] = useState(keyword);
    const [categoryIdInput, setCategoryIdInput] = useState(categoryId);
    const [statusInput, setStatusInput] = useState<ArticleStatus | "">(status);

    // React QueryのqueryKeyに使うため、検索条件オブジェクトを安定化する
    const queryParams: ArticleListParams = useMemo(
        () => ({
            keyword: keyword || undefined,
            category_id: categoryId || undefined,
            status: status || undefined,
            page,
        }),
        [keyword, categoryId, status, page]
    );

    function applySearch() {
        // 検索条件を変えたときは、存在しないページを参照しないよう1ページ目へ戻す
        setSearchParams((params) => {
            const next = new URLSearchParams(params);

            if (keywordInput) {
                next.set("keyword", keywordInput);
            } else {
                next.delete("keyword");
            }

            if (categoryIdInput) {
                next.set("category_id", categoryIdInput);
            } else {
                next.delete("category_id");
            }

            if (statusInput) {
                next.set("status", statusInput);
            } else {
                next.delete("status");
            }

            next.set("page", "1");
            return next;
        });
    }

    function applyCategory(categoryId: string) {
        setCategoryIdInput(categoryId);

        // カテゴリボタンは押下時にすぐ一覧へ反映したいのでURLクエリも同時に更新する
        setSearchParams((params) => {
            const next = new URLSearchParams(params);

            if (categoryId) {
                next.set("category_id", categoryId);
            } else {
                next.delete("category_id");
            }

            next.set("page", "1");
            return next;
        });
    }

    function movePage(nextPage: number) {
        // ページ移動は検索条件を維持したままpageだけを差し替える
        setSearchParams((params) => {
            const next = new URLSearchParams(params);
            next.set("page", String(nextPage));
            return next;
        });
    }

    return {
        queryParams,
        form: {
            keywordInput,
            setKeywordInput,
            categoryIdInput,
            setCategoryIdInput,
            statusInput,
            setStatusInput,
        },
        actions: {
            applySearch,
            movePage,
            applyCategory,
        },
    };
}
