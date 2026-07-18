import { useQuery } from "@tanstack/react-query";
import { fetchArticle } from "../../../services/articleApi";

/**
 * 記事詳細APIをReact Query経由で取得する。
 */
export function useArticleQuery(id: string | undefined) {
    return useQuery({
        queryKey: ["article", id],
        queryFn: () => fetchArticle(id as string),
        // URLパラメータが取得できるまではAPIを呼ばない
        enabled: Boolean(id),
    });
}
