import { apiClient, webClient } from "./apiClient";

export type AuthenticatedUser = {
    id: number;
    name: string;
    email: string;
    email_verified_at: string | null;
};

type AuthenticatedUserResourceResponse = {
    data: AuthenticatedUser;
};

export type UpdateProfilePayload = {
    name: string;
    email: string;
};

export type UpdatePasswordPayload = {
    current_password: string;
    password: string;
    password_confirmation: string;
};

export type DeleteAccountPayload = {
    password: string;
};

/**
 * ログインユーザーのプロフィール情報を取得する。
 */
export async function getAuthenticatedUser(): Promise<AuthenticatedUser> {
    const response = await apiClient.get<AuthenticatedUserResourceResponse>("/user");
    return response.data.data;
}

/**
 * Fortifyへプロフィール更新を要求する。
 */
export async function updateProfile(payload: UpdateProfilePayload): Promise<void> {
    await webClient.put<void>(
        "/user/profile-information",
        payload,
    );
}

/**
 * Fortifyへパスワード更新を要求する。
 */
export async function updatePassword(payload: UpdatePasswordPayload): Promise<void> {
    await webClient.put<void>(
        "/user/password",
        payload,
    );
}

/**
 * ログインユーザーのアカウント削除を要求する。
 */
export async function deleteAccount(payload: DeleteAccountPayload): Promise<void> {
    await apiClient.delete<void>(
        "/user",
        {data: payload},
    );
}