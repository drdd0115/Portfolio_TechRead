import { useState, type SubmitEventHandler } from "react";
import { Link } from "react-router-dom";
import AuthLayout from "../../components/AuthLayout";
import { useAuthFormFeedback } from "../../features/auth/hooks/useAuthFormFeedback";
import { useConfirmPasswordMutation } from "../../features/auth/hooks/useConfirmPasswordMutation";
import { resolveConfirmPasswordError } from "../../features/auth/resolveAuthError";

const CONFIRM_PASSWORD_ERROR_IDS = { password: "confirm-password-error" } as const;

/**
 * 重要操作を続行する前に、ログインユーザーのパスワードを確認する。
 */
export default function ConfirmPasswordPage() {
    const confirmPasswordMutation = useConfirmPasswordMutation();
    const [password, setPassword] = useState("");

    const {
        generalError,
        getFieldError,
        clearFieldError,
        clearGeneralError,
        clearFeedback,
        showValidationErrors,
        showGeneralError,
    } = useAuthFormFeedback();

    const passwordError = getFieldError("password");

    const handleSubmit: SubmitEventHandler<HTMLFormElement> = async (e) => {
        e.preventDefault();
        clearFeedback();

        try {
            const response = await confirmPasswordMutation.mutateAsync({ password });

            window.location.assign(response.redirect_to);
        } catch (error: unknown) {
            const resolvedError = resolveConfirmPasswordError(error);

            if (resolvedError.type === "validation") {
                showValidationErrors(resolvedError.errors);
                return;
            }

            showGeneralError(resolvedError.message);
        }
    };

    return (
        <AuthLayout title="パスワード確認" description="安全のため、パスワードをもう一度入力してください。">
            <form onSubmit={handleSubmit} className="space-y-6">
                {generalError && (
                    <p role="alert" className="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm leading-6 text-rose-700">
                        {generalError}
                    </p>
                )}

                <label className="block">
                    <span className="mb-2 block text-base font-medium text-[#1D1D1F]">
                        パスワード
                    </span>

                    <input
                        type="password"
                        value={password}
                        onChange={(e) => {
                            setPassword(e.target.value);
                            clearFieldError("password");
                            clearGeneralError();
                        }}
                        required
                        maxLength={20}
                        autoComplete="current-password"
                        autoFocus
                        placeholder="••••••••"
                        aria-invalid={Boolean(passwordError)}
                        aria-describedby={passwordError ? CONFIRM_PASSWORD_ERROR_IDS.password : undefined
                        }
                        className="h-12 w-full rounded-lg border border-[#D2D2D7] bg-white px-4 text-base text-[#1D1D1F] focus:border-[#505081] focus:outline-none"
                    />

                    {passwordError && (
                        <p
                            id={CONFIRM_PASSWORD_ERROR_IDS.password}
                            role="alert"
                            className="mt-2 text-sm leading-6 text-rose-700"
                        >
                            {passwordError}
                        </p>
                    )}
                </label>

                <button
                    type="submit"
                    disabled={confirmPasswordMutation.isPending}
                    className="h-12 w-full rounded-lg bg-[#505081] px-5 text-base font-medium text-white transition-colors hover:bg-[#272757] disabled:cursor-not-allowed disabled:opacity-60"
                >
                    {confirmPasswordMutation.isPending ? "確認中..." : "パスワードを確認"}
                </button>

                <p className="text-center text-sm leading-6">
                    <Link to="/articles" className="text-[#505081] hover:underline">
                        記事一覧へ戻る
                    </Link>
                </p>
            </form>
        </AuthLayout>
    )
}
