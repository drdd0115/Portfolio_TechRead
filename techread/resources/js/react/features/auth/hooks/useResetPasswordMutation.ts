import { useMutation } from "@tanstack/react-query";
import { resetPassword } from "../../../services/authApi";

/**
 * パスワード再設定リクエストの送信状態を管理する。
 */
export function useResetPasswordMutation() {
    return useMutation({
        mutationFn: resetPassword,
    });
}
