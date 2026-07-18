import { useMutation, useQueryClient } from "@tanstack/react-query";
import { updateArticleUserState, type UpdateArticleUserStatePayload } from "../../../services/articleApi";

/**
 * 記事に対するユーザー別ステータス・メモを更新する。
 */
export function useUpdateArticleUserStateMutation(articleId: number) {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: (payload: UpdateArticleUserStatePayload) => updateArticleUserState(articleId, payload),
        onSuccess: (response) => {
            // 詳細画面のキャッシュは更新後レスポンスで即時反映する
            queryClient.setQueryData(["article", String(articleId)], response);
            // 一覧画面のステータス表示も変わるため、一覧キャッシュは再取得対象にする
            queryClient.invalidateQueries({ queryKey: ["articles"] });
        },
    });
}
