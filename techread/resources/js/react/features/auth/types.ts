/**
 * Laravelがフィールドごとに返すバリデーションエラー。
 */
export type LaravelValidationErrors = Record<string, string[]>;

/**
 * Laravelの認証APIから返る共通エラー形式。
 */
export type LaravelErrorResponse = {
    message?: string;
    errors?: LaravelValidationErrors;
};
