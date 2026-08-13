import { useMutation } from "@tanstack/react-query";
import { requestPasswordResetLink } from "../../../services/authApi";

/**
 * パスワード再設定リンクの送信状態を管理する。
 */
export function useForgotPasswordMutation() {
    return useMutation({
        mutationFn: requestPasswordResetLink,
    });
}
