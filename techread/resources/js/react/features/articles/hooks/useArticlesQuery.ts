import { useQuery } from "@tanstack/react-query";
import { fetchArticles, type ArticleListParams } from "../../../services/articleApi";

export function useArticlesQuery(params: ArticleListParams) {
    return useQuery({
        queryKey: ["articles", params],
        queryFn: () => fetchArticles(params),
    });
}