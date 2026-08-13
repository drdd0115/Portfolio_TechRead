import { useState, type SubmitEventHandler } from "react";
import { Link } from "react-router-dom";
import AuthLayout from "../../components/AuthLayout";
import { useForgotPasswordMutation } from "../../features/auth/hooks/useForgotPasswordMutation";
import { resolveForgotPasswordError } from "../../features/auth/resolveAuthError";
import { useAuthFormFeedback } from "../../features/auth/hooks/useAuthFormFeedback";

const FORGOT_PASSWORD_ERROR_IDS = {
    email: "forgot-password-email-error",
} as const;

/**
 * パスワード再設定リンクの送信を申請する画面。
 *
 * 登録状況を推測されないよう、Laravelから返る共通結果だけを表示する。
 */
export default function ForgotPasswordPage() {
    const forgotPasswordMutation = useForgotPasswordMutation();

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

    const [email, setEmail] = useState("");
    const emailError = getFieldError("email");

    const handleSubmit: SubmitEventHandler<HTMLFormElement> = async (e) => {
        e.preventDefault();
        clearFeedback();

        try {
            const response = await forgotPasswordMutation.mutateAsync({ email });
            showSuccessMessage(response.message);
        } catch (error: unknown) {
            const resolvedError = resolveForgotPasswordError(error);

            if (resolvedError.type === "validation") {
                showValidationErrors(resolvedError.errors);
                return;
            }

            showGeneralError(resolvedError.message);
        }
    };

    function handleEmailChange(value: string) {
        setEmail(value);
        clearFieldError("email");
        clearGeneralError();
        clearSuccessMessage();
    }

    return (
        <AuthLayout title="パスワード再設定" description="登録済みのメールアドレスを入力してください。">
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
                        メールアドレス
                    </span>

                    <input
                        type="email"
                        value={email}
                        onChange={(event) => handleEmailChange(event.target.value)}
                        required
                        maxLength={150}
                        autoComplete="email"
                        autoFocus
                        placeholder="your@email.com"
                        aria-invalid={Boolean(emailError)}
                        aria-describedby={emailError ? FORGOT_PASSWORD_ERROR_IDS.email : undefined}
                        className="h-12 w-full rounded-lg border border-[#D2D2D7] bg-white px-4 text-base text-[#1D1D1F] focus:border-[#505081] focus:outline-none"
                    />

                    {emailError && (
                        <p
                            id={FORGOT_PASSWORD_ERROR_IDS.email}
                            role="alert"
                            className="mt-2 text-sm leading-6 text-rose-700"
                        >
                            {emailError}
                        </p>
                    )}
                </label>

                <button
                    type="submit"
                    disabled={forgotPasswordMutation.isPending}
                    className="h-12 w-full rounded-lg bg-[#505081] px-5 text-base font-medium text-white transition-colors hover:bg-[#272757] disabled:cursor-not-allowed disabled:opacity-60">
                    {forgotPasswordMutation.isPending ? "送信中..." : "再設定リンクを送信"}
                </button>

                <p className="text-center text-sm leading-6 text-[#6E6E73]">
                    ログイン画面に戻る場合は
                    <Link to="/login" className="ml-1 text-[#505081] hover:underline">
                        こちら
                    </Link>
                </p>
            </form>
        </AuthLayout>
    );
}
