import { useMutation } from "@tanstack/react-query";
import { register } from "../../../services/authApi";

/**
 * 新規登録リクエストの送信状態を管理する。
 */
export function useRegisterMutation() {
    return useMutation({
        mutationFn: register,
    });
}
