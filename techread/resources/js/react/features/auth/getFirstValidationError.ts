import type { LaravelValidationErrors } from "./types";

/**
 * 指定した入力項目に対する先頭のエラーメッセージを取得する。
 */
export function getFirstValidationError(errors: LaravelValidationErrors, field: string): string | undefined {
    const [firstError] = errors[field] ?? [];
    return firstError;
}
