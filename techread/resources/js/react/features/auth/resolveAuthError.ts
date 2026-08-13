import axios from "axios";
import type { LaravelErrorResponse, LaravelValidationErrors } from "./types";

type ResolvedAuthError = { type: "validation"; errors: LaravelValidationErrors } | { type: "general"; message: string };

const AUTH_HTTP_ERROR_MESSAGES: Record<number, string> = {
    419: "セッションの有効期限が切れました。画面を再読み込みして、もう一度お試しください。",
    429: "操作回数が上限に達しました。しばらく時間を置いてから、もう一度お試しください。",
};

const NETWORK_ERROR_MESSAGE = "通信に失敗しました。インターネット接続を確認して、もう一度お試しください。";
const SERVER_ERROR_MESSAGE = "サーバーで問題が発生しました。時間を置いてから、もう一度お試しください。";
const LOGIN_DEFAULT_ERROR_MESSAGE = "ログインに失敗しました。入力内容を確認して、もう一度お試しください。";
const LOGOUT_DEFAULT_ERROR_MESSAGE = "ログアウトに失敗しました。もう一度お試しください。";
const REGISTER_DEFAULT_ERROR_MESSAGE = "アカウントの作成に失敗しました。入力内容を確認して、もう一度お試しください。";
const FORGOT_PASSWORD_DEFAULT_ERROR_MESSAGE = "再設定リンクの送信に失敗しました。入力内容を確認して、もう一度お試しください。";
const RESET_PASSWORD_DEFAULT_ERROR_MESSAGE = "パスワードの再設定に失敗しました。入力内容を確認して、もう一度お試しください。";
const CONFIRM_PASSWORD_DEFAULT_ERROR_MESSAGE = "パスワードの確認に失敗しました。もう一度お試しください。";
const PROFILE_UPDATE_DEFAULT_ERROR_MESSAGE = "プロフィールの更新に失敗しました。もう一度お試しください。";
const PASSWORD_UPDATE_DEFAULT_ERROR_MESSAGE = "パスワードの更新に失敗しました。もう一度お試しください。";
const ACCOUNT_DELETE_DEFAULT_ERROR_MESSAGE = "アカウントを削除できませんでした。もう一度お試しください。";

function resolveAuthFormError(error: unknown, defaultMessage: string): ResolvedAuthError {
    const commonErrorMessage = resolveCommonAuthError(error);

    if (commonErrorMessage) {
        return {
            type: "general",
            message: commonErrorMessage,
        };
    }

    if (!axios.isAxiosError<LaravelErrorResponse>(error)) {
        return {
            type: "general",
            message: defaultMessage,
        };
    }

    const validationErrors = error.response?.data.errors ?? {};

    if (Object.keys(validationErrors).length > 0) {
        return {
            type: "validation",
            errors: validationErrors,
        };
    }

    return {
        type: "general",
        message: defaultMessage,
    };
}

/**
 * 認証リクエストで共通する通信エラーを画面表示用の文言へ変換する。
 *
 * バリデーションエラーなど、呼び出し元で処理するエラーの場合はnullを返す。
 */
function resolveCommonAuthError(error: unknown): string | null {
    if (!axios.isAxiosError<LaravelErrorResponse>(error)) {
        return NETWORK_ERROR_MESSAGE;
    }

    const response = error.response;

    if (!response) {
        return NETWORK_ERROR_MESSAGE;
    }

    const statusMessage = AUTH_HTTP_ERROR_MESSAGES[response.status];

    if (statusMessage) {
        return statusMessage;
    }

    if (response.status >= 500) {
        return SERVER_ERROR_MESSAGE;
    }

    return null;
}

/**
 * ログインリクエストのエラーを画面表示用の形式へ変換する。
 */
export function resolveAuthError(error: unknown): ResolvedAuthError {
    return resolveAuthFormError(
        error,
        LOGIN_DEFAULT_ERROR_MESSAGE,
    );
}

/**
 * ログアウトリクエストのエラーを画面表示用の文言へ変換する。
 */
export function resolveLogoutError(error: unknown): string {
    return resolveCommonAuthError(error) ?? LOGOUT_DEFAULT_ERROR_MESSAGE;
}

/**
 * 新規登録リクエストのエラーを画面表示用の形式へ変換する。
 */
export function resolveRegistrationError(error: unknown): ResolvedAuthError {
    return resolveAuthFormError(
        error,
        REGISTER_DEFAULT_ERROR_MESSAGE,
    );
}

/**
 * パスワード再設定リンク送信時のエラーを画面表示用の形式へ変換する。
 */

export function resolveForgotPasswordError(error: unknown): ResolvedAuthError {
    return resolveAuthFormError(
        error,
        FORGOT_PASSWORD_DEFAULT_ERROR_MESSAGE,
    );
}

/**
 * パスワード再設定時のエラーを画面表示用の形式へ変換する。
 */
export function resolveResetPasswordError(error: unknown): ResolvedAuthError {
    return resolveAuthFormError(
        error,
        RESET_PASSWORD_DEFAULT_ERROR_MESSAGE,
    );
}

/**
 * パスワード確認時のエラーを画面表示用の形式へ変換する。
 */
export function resolveConfirmPasswordError(error: unknown): ResolvedAuthError {
    return resolveAuthFormError(
        error,
        CONFIRM_PASSWORD_DEFAULT_ERROR_MESSAGE,
    );
}

/**
 * プロフィール更新時のエラーを画面表示用の形式へ変換する。
 */
export function resolveProfileUpdateError(error: unknown): ResolvedAuthError {
    return resolveAuthFormError(
        error,
        PROFILE_UPDATE_DEFAULT_ERROR_MESSAGE,
    );
}

/**
 * パスワード更新時のエラーを画面表示用の形式へ変換する。
 */
export function resolvePasswordUpdateError(error: unknown): ResolvedAuthError {
    return resolveAuthFormError(
        error,
        PASSWORD_UPDATE_DEFAULT_ERROR_MESSAGE,
    );
}

/**
 * アカウント削除時のエラーを画面表示用の形式へ変換する。
 */
export function resolveAccountDeleteError(error: unknown): ResolvedAuthError {
    return resolveAuthFormError(
        error,
        ACCOUNT_DELETE_DEFAULT_ERROR_MESSAGE,
    );
}