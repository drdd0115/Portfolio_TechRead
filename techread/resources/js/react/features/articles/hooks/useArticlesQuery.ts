import { useQuery } from "@tanstack/react-query";
import { fetchArticles, type ArticleListParams } from "../../../services/articleApi";

/**
 * 記事一覧APIをReact Query経由で取得する。
 */
export function useArticlesQuery(params: ArticleListParams) {
    return useQuery({
        // 検索条件ごとにキャッシュを分け、条件変更時に自動で再取得する
        queryKey: ["articles", params],
        queryFn: () => fetchArticles(params),
    });
}
