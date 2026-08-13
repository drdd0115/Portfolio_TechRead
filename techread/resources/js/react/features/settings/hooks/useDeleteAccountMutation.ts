import { useMutation, useQueryClient } from "@tanstack/react-query";
import { deleteAccount } from "../../../services/settingsApi";

/**
 * アカウント削除後にブラウザ内のキャッシュを破棄する。
 */
export function useDeleteAccountMutation() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: deleteAccount,
        onSuccess: () => { queryClient.clear(); },
    });
}
