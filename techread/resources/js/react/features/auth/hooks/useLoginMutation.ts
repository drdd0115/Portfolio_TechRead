import { useMutation } from '@tanstack/react-query';
import { login } from "../../../services/authApi";

/**
 * ログインリクエストの送信状態を管理する。
 */
export function useLoginMutation() {
    return useMutation({
        mutationFn: login,
    });
}
