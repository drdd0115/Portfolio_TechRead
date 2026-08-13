import { useState, type SubmitEventHandler } from "react";
import { Link } from "react-router-dom";
import AuthLayout from "../../components/AuthLayout";
import { useLoginMutation } from "../../features/auth/hooks/useLoginMutation";
import { resolveAuthError } from "../../features/auth/resolveAuthError";
import { useAuthFormFeedback } from "../../features/auth/hooks/useAuthFormFeedback";

const LOGIN_ERROR_IDS = {
    email: "login-email-error",
    password: "login-password-error",
    credentials: "login-credentials-error",
} as const;

/**
 * メールアドレスとパスワードでログインする画面。
 *
 * 認証情報の不一致はcredentialsエラーとしてパスワード欄の下へ表示する。
 */
export default function LoginPage() {
    const loginMutation = useLoginMutation();
    const [email, setEmail] = useState("");
    const [password, setPassword] = useState("");
    const [remember, setRemember] = useState(false);

    const {
        generalError,
        getFieldError,
        clearFieldError,
        clearGeneralError,
        clearFeedback,
        showValidationErrors,
        showGeneralError,
    } = useAuthFormFeedback();

    const handleSubmit: SubmitEventHandler<HTMLFormElement> = async (event) => {
        event.preventDefault();
        clearFeedback();

        try {
            await loginMutation.mutateAsync({
                email,
                password,
                remember,
            });

            window.location.assign("/articles");
        } catch (error: unknown) {
            const resolvedError = resolveAuthError(error);

            if (resolvedError.type === "validation") {
                showValidationErrors(resolvedError.errors);
                return;
            }

            showGeneralError(resolvedError.message);
        }
    };

    const emailError = getFieldError("email");
    const passwordError = getFieldError("password");
    const credentialsError = getFieldError("credentials");
    const displayedPasswordError = passwordError ?? credentialsError;

    const passwordErrorId = passwordError
        ? LOGIN_ERROR_IDS.password : credentialsError
        ? LOGIN_ERROR_IDS.credentials : undefined;

    return (
        <AuthLayout title="ログイン">
            <form onSubmit={handleSubmit} className="space-y-6">
                {generalError && (
                    <p
                        role="alert"
                        className="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                        {generalError}
                    </p>
                )}

                <label className="block">
                    <span className="mb-2 block text-base font-medium text-[#1D1D1F]">メールアドレス</span>
                    <input
                        type="email"
                        value={email}
                        onChange={(e) => {
                            setEmail(e.target.value);
                            clearFieldError("email");
                            clearFieldError("credentials");
                            clearGeneralError();
                        }}
                        required
                        maxLength={150}
                        autoComplete="email"
                        aria-invalid={Boolean(emailError)}
                        aria-describedby={emailError ? LOGIN_ERROR_IDS.email : undefined}
                        placeholder="your@email.com"
                        className="h-12 w-full rounded-lg border border-[#D2D2D7] bg-white px-4 text-base text-[#1D1D1F] focus:border-[#505081] focus:outline-none"
                    />
                    {emailError && (
                        <p
                            id={LOGIN_ERROR_IDS.email}
                            role="alert"
                            className="mt-2 text-sm text-rose-700"
                        >
                            {emailError}
                        </p>
                    )}
                </label>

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
                            clearFieldError("credentials");
                            clearGeneralError();
                        }}
                        required
                        maxLength={20}
                        autoComplete="current-password"
                        placeholder="••••••••"
                        aria-invalid={Boolean(displayedPasswordError)}
                        aria-describedby={passwordErrorId}
                        className="h-12 w-full rounded-lg border border-[#D2D2D7] bg-white px-4 text-base text-[#1D1D1F] focus:border-[#505081] focus:outline-none"
                    />

                    {displayedPasswordError && (
                        <p id={passwordErrorId} role="alert" className="mt-2 text-sm text-rose-700">
                            {displayedPasswordError}
                        </p>
                    )}
                </label>

                <label className="flex items-center gap-3 text-sm text-[#6E6E73]">
                    <input
                        type="checkbox"
                        checked={remember}
                        onChange={(e) => setRemember(e.target.checked)}
                        className="h-4 w-4 rounded border-[#D2D2D7] text-[#505081]"
                    />
                    ログイン状態を保持する
                </label>

                <button
                    type="submit"
                    disabled={loginMutation.isPending}
                    className="h-12 w-full rounded-lg bg-[#505081] px-5 text-base font-medium text-white transition-colors hover:bg-[#272757] disabled:cursor-not-allowed disabled:opacity-60">
                    {loginMutation.isPending ? "ログイン中..." : "ログイン"}
                </button>

                <div className="space-y-4 pt-1 text-center text-sm leading-6">
                    <Link to="/forgot-password" className="inline-block text-[#505081] hover:underline">
                        パスワードを忘れた場合
                    </Link>

                    <p className="text-[#6E6E73]">
                        アカウントをお持ちでない方は
                        <Link to="/register" className="ml-1 text-[#505081] hover:underline">
                            新規登録
                        </Link>
                    </p>
                </div>
            </form>
        </AuthLayout>
    );
}
