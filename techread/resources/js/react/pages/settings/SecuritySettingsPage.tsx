import { useState, type SubmitEventHandler } from "react";
import { useAuthFormFeedback } from "../../features/auth/hooks/useAuthFormFeedback";
import { resolvePasswordUpdateError } from "../../features/auth/resolveAuthError";
import SettingsLayout from "../../features/settings/components/SettingsLayout";
import { useUpdatePasswordMutation } from "../../features/settings/hooks/useUpdatePasswordMutation";

const PASSWORD_ERROR_IDS = {
    currentPassword: "current-password-error",
    password: "new-password-error",
    passwordConfirmation: "new-password-confirmation-error",
} as const;

/**
 * パスワード変更画面を表示する。
 */
export default function SecuritySettingsPage() {
    const updatePasswordMutation = useUpdatePasswordMutation();

    const [currentPassword, setCurrentPassword] = useState("");
    const [password, setPassword] = useState("");
    const [passwordConfirmation, setPasswordConfirmation] = useState("");

    const {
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
    } = useAuthFormFeedback();

    const currentPasswordError = getFieldError("current_password");
    const passwordError = getFieldError("password");
    const passwordConfirmationError = getFieldError("password_confirmation");

    const clearMessages = (): void => {
        clearGeneralError();
        clearSuccessMessage();
    };

    const clearPasswordInputs = (): void => {
        setCurrentPassword("");
        setPassword("");
        setPasswordConfirmation("");
    };

    const handleSubmit: SubmitEventHandler<HTMLFormElement> = async (e) => {
        e.preventDefault();
        clearFeedback();

        try {
            await updatePasswordMutation.mutateAsync({
                current_password: currentPassword,
                password,
                password_confirmation: passwordConfirmation,
            });

            clearPasswordInputs();
            showSuccessMessage("パスワードを更新しました。");
        } catch (error: unknown) {
            clearPasswordInputs();

            const resolvedError = resolvePasswordUpdateError(error);

            if (resolvedError.type === "validation") {
                showValidationErrors(resolvedError.errors);
                return;
            }

            showGeneralError(resolvedError.message);
        }
    };

    return (
        <SettingsLayout title="セキュリティ" description="ログインに使用するパスワードを変更できます。">
            <form onSubmit={handleSubmit} className="space-y-6">
                {successMessage && (
                    <p role="status" className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm leading-6 text-emerald-700">
                        {successMessage}
                    </p>
                )}

                {generalError && (
                    <p role="alert" className="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm leading-6 text-rose-700">
                        {generalError}
                    </p>
                )}

                <label className="block">
                    <span className="mb-2 block text-base font-medium text-[#1D1D1F]">
                        現在のパスワード
                    </span>

                    <input
                        type="password"
                        value={currentPassword}
                        onChange={(e) => {
                            setCurrentPassword(e.target.value);
                            clearFieldError("current_password");
                            clearMessages();
                        }}
                        required
                        maxLength={20}
                        autoComplete="current-password"
                        aria-invalid={Boolean(currentPasswordError)}
                        aria-describedby={currentPasswordError ? PASSWORD_ERROR_IDS.currentPassword : undefined}
                        className="h-12 w-full rounded-lg border border-[#D2D2D7] bg-white px-4 text-base text-[#1D1D1F] focus:border-[#505081] focus:outline-none"
                    />

                    {currentPasswordError && (
                        <p
                            id={PASSWORD_ERROR_IDS.currentPassword}
                            role="alert"
                            className="mt-2 text-sm leading-6 text-rose-700"
                        >
                            {currentPasswordError}
                        </p>
                    )}
                </label>

                <label className="block">
                    <span className="mb-2 block text-base font-medium text-[#1D1D1F]">
                        新しいパスワード
                    </span>

                    <input
                        type="password"
                        value={password}
                        onChange={(e) => {
                            setPassword(e.target.value);
                            clearFieldError("password");
                            clearFieldError("password_confirmation");
                            clearMessages();
                        }}
                        required
                        maxLength={20}
                        autoComplete="new-password"
                        aria-invalid={Boolean(passwordError)}
                        aria-describedby={passwordError ? PASSWORD_ERROR_IDS.password : undefined}
                        className="h-12 w-full rounded-lg border border-[#D2D2D7] bg-white px-4 text-base text-[#1D1D1F] focus:border-[#505081] focus:outline-none"
                    />

                    {passwordError && (
                        <p
                            id={PASSWORD_ERROR_IDS.password}
                            role="alert"
                            className="mt-2 text-sm leading-6 text-rose-700"
                        >
                            {passwordError}
                        </p>
                    )}
                </label>

                <label className="block">
                    <span className="mb-2 block text-base font-medium text-[#1D1D1F]">
                        新しいパスワード（確認）
                    </span>

                    <input
                        type="password"
                        value={passwordConfirmation}
                        onChange={(e) => {
                            setPasswordConfirmation(e.target.value);
                            clearFieldError("password_confirmation");
                            clearMessages();
                        }}
                        required
                        maxLength={20}
                        autoComplete="new-password"
                        aria-invalid={Boolean(passwordConfirmationError)}
                        aria-describedby={passwordConfirmationError ? PASSWORD_ERROR_IDS.passwordConfirmation : undefined}
                        className="h-12 w-full rounded-lg border border-[#D2D2D7] bg-white px-4 text-base text-[#1D1D1F] focus:border-[#505081] focus:outline-none"
                    />

                    {passwordConfirmationError && (
                        <p
                            id={PASSWORD_ERROR_IDS.passwordConfirmation}
                            role="alert"
                            className="mt-2 text-sm leading-6 text-rose-700"
                        >
                            {passwordConfirmationError}
                        </p>
                    )}
                </label>

                <button
                    type="submit"
                    disabled={updatePasswordMutation.isPending}
                    className="h-12 rounded-lg bg-[#505081] px-6 text-base font-medium text-white transition-colors hover:bg-[#272757] disabled:cursor-not-allowed disabled:opacity-60"
                >
                    {updatePasswordMutation.isPending ? "変更中..." : "パスワードを変更"}
                </button>
            </form>
        </SettingsLayout>
    )
}
