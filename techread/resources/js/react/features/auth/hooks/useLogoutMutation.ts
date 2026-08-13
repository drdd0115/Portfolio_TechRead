import { useMutation } from "@tanstack/react-query";
import { logout } from "../../../services/authApi";

/**
 * ログアウトリクエストの送信状態を管理する。
 */
export function useLogoutMutation() {
    return useMutation({
        mutationFn: logout,
    });
}
