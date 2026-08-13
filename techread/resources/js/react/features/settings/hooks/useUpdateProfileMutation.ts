import {useMutation, useQueryClient} from "@tanstack/react-query";
import { updateProfile } from "../../../services/settingsApi";
import { authenticatedUserQueryKey } from "./useAuthenticatedUserQuery";

/**
 * プロフィール更新後にログインユーザー情報を再取得する。
 */
export function useUpdateProfileMutation() {
    const queryClient = useQueryClient();

    return useMutation({
        mutationFn: updateProfile,
        onSuccess: async () => {
            await queryClient.invalidateQueries({
                queryKey: authenticatedUserQueryKey,
            });
        },
    });
}