import { useMutation } from "@tanstack/react-query";
import { updatePassword } from "../../../services/settingsApi";

/**
 * ログインユーザーのパスワードを更新する。
 */
export function useUpdatePasswordMutation() {
    return useMutation({
        mutationFn: updatePassword,
    });
}
