import { useMutation, useQueryClient } from "@tanstack/react-query";
import { fetchLatestArticles } from "../../../services/articleApi";

/**
 * feedから最新記事を取得する更新処理を実行する。
 */
export function useRefreshArticlesMutation() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: fetchLatestArticles,
        onSuccess: () => {
            // 新しい記事が保存された可能性があるため、一覧キャッシュを破棄して再取得させる
            queryClient.invalidateQueries({ queryKey: ["articles"] });
        },
    });
}
