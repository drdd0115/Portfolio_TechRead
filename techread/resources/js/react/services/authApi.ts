import { webClient } from './apiClient';

export type LoginPayload = {
    email: string;
    password: string;
    remember: boolean;
};

export type RegisterPayload = {
    name: string;
    email: string;
    password: string;
    password_confirmation: string;
};

export type ForgotPasswordPayload = {
    email: string;
};

export type ForgotPasswordResponse = {
    message: string;
};

export type ResetPasswordPayload = {
    token: string;
    email: string;
    password: string;
    password_confirmation: string;
};

export type ResetPasswordResponse = {
    message: string;
};

export type ConfirmPasswordPayload = {
    password: string;
};

export type ConfirmPasswordResponse = {
    confirmed: boolean;
    redirect_to: string;
};

/**
 * パスワード再設定リンクの送信をLaravelへ要求する。
 */
export async function requestPasswordResetLink(payload: ForgotPasswordPayload): Promise<ForgotPasswordResponse> {
    const response = await webClient.post<ForgotPasswordResponse>(
        "/forgot-password",
        payload,
    );

    return response.data;
}

/**
 * Fortifyへ認証情報を送信する。
 */
export async function login(payload: LoginPayload): Promise<void> {
    await webClient.post<void>("/login", payload);
}

/**
 * Fortifyへログアウトリクエストを送信する。
 *
 * セッションの破棄とCSRFトークンの再生成はLaravel側で行う。
 */
export async function logout(): Promise<void> {
    await webClient.post<void>("/logout");
}

/**
 * Fortifyへ新規登録情報を送信する。
 *
 * 登録成功後はLaravel側でログイン状態になる。
 */
export async function register(payload: RegisterPayload): Promise<void> {
    await webClient.post<void>("/register", payload);
}

/**
 * Fortifyへパスワード再設定情報を送信する。
 */
export async function resetPassword(payload: ResetPasswordPayload): Promise<ResetPasswordResponse> {
    const response = await webClient.post<ResetPasswordResponse>(
        "/reset-password",
        payload,
    );

    return response.data;
}

/**
 * 重要操作を続行するため、ログインユーザーのパスワードを確認する。
 */
export async function confirmPassword(payload: ConfirmPasswordPayload): Promise<ConfirmPasswordResponse> {
    const response = await webClient.post<ConfirmPasswordResponse>(
        "/user/confirm-password",
        payload,
    );
    return response.data;
}
