import { useMemo, useState } from "react";
import { useSearchParams } from "react-router-dom";
import type { ArticleListParams, ArticleStatus } from "../../../services/articleApi";


export function useArticleListSearchParams() {
    const [searchParams, setSearchParams] = useSearchParams();

    const keyword = searchParams.get("keyword") ?? "";
    const categoryId = searchParams.get("category_id") ?? "";
    const status = (searchParams.get("status") ?? "") as ArticleStatus | "";
    const page = Number(searchParams.get("page") ?? "1");

    const [keywordInput, setKeywordInput] = useState(keyword);
    const [categoryIdInput, setCategoryIdInput] = useState(categoryId);
    const [statusInput, setStatusInput] = useState<ArticleStatus | "">(status);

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

    function movePage(nextPage: number) {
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
        },
    };
}