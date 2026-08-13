import { useCallback, useState } from "react";
import { getFirstValidationError } from "../getFirstValidationError";
import type { LaravelValidationErrors } from "../types";

/**
 * 認証フォームの入力エラー・画面エラー・成功メッセージを管理する。
 */
export function useAuthFormFeedback() {
    const [validationErrors, setValidationErrors] = useState<LaravelValidationErrors>({});
    const [generalError, setGeneralError] = useState<string | null>(null);
    const [successMessage, setSuccessMessage] = useState<string | null>(null);

    const getFieldError = useCallback(
        (field: string): string | undefined => {
            return getFirstValidationError(validationErrors, field);
        },
        [validationErrors],
    );

    const clearFieldError = useCallback((field: string): void => {
        setValidationErrors((currentErrors) => {
            if (currentErrors[field] === undefined) {
                return currentErrors;
            }

            const nextErrors = { ...currentErrors };

            delete nextErrors[field];
            return nextErrors;
        });
    }, []);

    const clearGeneralError = useCallback((): void => {
        setGeneralError(null);
    }, []);

    const clearSuccessMessage = useCallback((): void => {
        setSuccessMessage(null);
    }, []);

    const clearFeedback = useCallback((): void => {
        setValidationErrors({});
        setGeneralError(null);
        setSuccessMessage(null);
    }, []);

    const showValidationErrors = useCallback((errors: LaravelValidationErrors): void => {
        setValidationErrors(errors);
        setGeneralError(null);
        setSuccessMessage(null);
    }, []);

    const showGeneralError = useCallback((message: string): void => {
        setValidationErrors({});
        setGeneralError(message);
        setSuccessMessage(null);
    }, []);

    const showSuccessMessage = useCallback((message: string): void => {
        setValidationErrors({});
        setGeneralError(null);
        setSuccessMessage(message);
    }, []);

    return {
        generalError,
        successMessage,
        getFieldError,
        clearFieldError,
        clearGeneralError,
        clearSuccessMessage,
        clearFeedback,
        showValidationErrors,
        showGeneralError,
        showSuccessMessage,
    };
}
