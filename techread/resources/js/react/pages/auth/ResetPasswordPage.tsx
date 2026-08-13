import { useState, type SubmitEventHandler } from "react";
import { Link, useParams, useSearchParams } from "react-router-dom";
import AuthLayout from "../../components/AuthLayout";
import { useResetPasswordMutation } from "../../features/auth/hooks/useResetPasswordMutation";
import { resolveResetPasswordError } from "../../features/auth/resolveAuthError";
import { useAuthFormFeedback } from "../../features/auth/hooks/useAuthFormFeedback";

const RESET_PASSWORD_ERROR_IDS = {
    password: "reset-password-password-error",
    passwordConfirmation: "reset-password-confirmation-error",
} as const;

/**
 * 再設定メールに含まれるトークンを使用して、パスワードを更新する画面。
 */
export default function ResetPasswordPage() {
    const { token = "" } = useParams<{ token: string }>();
    const [searchParams] = useSearchParams();
    const resetPasswordMutation = useResetPasswordMutation();

    // メールアドレスは本人確認に必要だが、再設定画面では変更できないURL由来の値として扱う
    const email = searchParams.get("email") ?? "";
    const [password, setPassword] = useState("");
    const [passwordConfirmation, setPasswordConfirmation] = useState("");

    const {
        generalError,
        successMessage,
        getFieldError,
        clearFieldError,
        clearGeneralError,
        clearFeedback,
        showValidationErrors,
        showGeneralError,
        showSuccessMessage,
    } = useAuthFormFeedback();

    const emailError = getFieldError("email");
    const passwordError = getFieldError("password");
    const passwordConfirmationError = getFieldError("password_confirmation");
    const tokenError = getFieldError("token");

    const linkError = tokenError ?? emailError;
    const screenError = generalError ?? linkError;

    const handleSubmit: SubmitEventHandler<HTMLFormElement> = async (e) => {
        e.preventDefault();

        clearFeedback();

        if (token === "" || email === "") {
            showGeneralError("パスワード再設定リンクを確認できませんでした。再設定メールからもう一度アクセスしてください。");
            return;
        }

        try {
            const response = await resetPasswordMutation.mutateAsync({
                token,
                email,
                password,
                password_confirmation: passwordConfirmation,
            });

            setPassword("");
            setPasswordConfirmation("");
            showSuccessMessage(response.message);
        } catch (error: unknown) {
            const resolvedError = resolveResetPasswordError(error);

            if (resolvedError.type === "validation") {
                showValidationErrors(resolvedError.errors);
                return;
            }
            showGeneralError(resolvedError.message);
        }
    };

    if (successMessage) {
        return (
            <AuthLayout title="パスワードを再設定しました。">
                <div className="space-y-6">
                    <p role="status" className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm leading-6 text-emerald-700">
                        {successMessage}
                    </p>

                    <Link to="/login" className="flex h-12 w-full items-center justify-center rounded-lg bg-[#505081] px-5 text-base font-medium text-white transition-colors hover:bg-[#272757]">
                        ログイン画面へ
                    </Link>
                </div>
            </AuthLayout>
        );
    }

    return (
        <AuthLayout title="パスワード再設定" description="新しいパスワードを入力してください。">
            <form onSubmit={handleSubmit} className="space-y-6">
                {screenError && (
                    <p role="alert" className="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm leading-6 text-rose-700">
                        {screenError}
                    </p>
                )}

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
                            clearGeneralError();
                        }}
                        required
                        maxLength={20}
                        autoComplete="new-password"
                        placeholder="••••••••"
                        aria-invalid={Boolean(passwordError)}
                        aria-describedby={passwordError ? RESET_PASSWORD_ERROR_IDS.password : undefined}
                        className="h-12 w-full rounded-lg border border-[#D2D2D7] bg-white px-4 text-base text-[#1D1D1F] focus:border-[#505081] focus:outline-none"
                    />

                    {passwordError && (
                        <p
                            id={RESET_PASSWORD_ERROR_IDS.password}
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
                            clearGeneralError();
                        }}
                        required
                        maxLength={20}
                        autoComplete="new-password"
                        placeholder="••••••••"
                        aria-invalid={Boolean(passwordConfirmationError)}
                        aria-describedby={passwordConfirmationError ? RESET_PASSWORD_ERROR_IDS.passwordConfirmation : undefined}
                        className="h-12 w-full rounded-lg border border-[#D2D2D7] bg-white px-4 text-base text-[#1D1D1F] focus:border-[#505081] focus:outline-none"
                    />
                    {passwordConfirmationError && (
                        <p
                            id={RESET_PASSWORD_ERROR_IDS.passwordConfirmation}
                            role="alert"
                            className="mt-2 text-sm leading-6 text-rose-700"
                        >
                            {passwordConfirmationError}
                        </p>
                    )}
                </label>

                <button
                    type="submit"
                    disabled={resetPasswordMutation.isPending}
                    className="h-12 w-full rounded-lg bg-[#505081] px-5 text-base font-medium text-white transition-colors hover:bg-[#272757] disabled:cursor-not-allowed disabled:opacity-60"
                >
                    {resetPasswordMutation.isPending ? "再設定中..." : "パスワードを再設定"}
                </button>
            </form>
        </AuthLayout>
    );
}
