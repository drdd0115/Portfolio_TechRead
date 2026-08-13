import { useMutation } from "@tanstack/react-query";
import { confirmPassword } from "../../../services/authApi";

/**
 * パスワード確認リクエストの送信状態を管理する。
 */
export function useConfirmPasswordMutation() {
    return useMutation({
        mutationFn: confirmPassword,
    });
}
