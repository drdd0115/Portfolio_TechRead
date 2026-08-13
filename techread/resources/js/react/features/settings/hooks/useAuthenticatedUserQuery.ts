import { useQuery } from "@tanstack/react-query";
import { getAuthenticatedUser } from "../../../services/settingsApi";

export const authenticatedUserQueryKey = ["authenticated-user"] as const;

/**
 * 設定画面で利用するログインユーザー情報を取得する。
 */
export function useAuthenticatedUserQuery() {
    return useQuery({
        queryKey: authenticatedUserQueryKey,
        queryFn: getAuthenticatedUser,
    });
}