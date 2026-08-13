import { useState, type SubmitEventHandler } from "react";
import { Link } from "react-router-dom";
import AuthLayout from "../../components/AuthLayout";
import { useRegisterMutation } from "../../features/auth/hooks/useRegisterMutation";
import { resolveRegistrationError } from "../../features/auth/resolveAuthError";
import { useAuthFormFeedback } from "../../features/auth/hooks/useAuthFormFeedback";

const REGISTER_ERROR_IDS = {
    name: "register-name-error",
    email: "register-email-error",
    password: "register-password-error",
    passwordConfirmation: "register-password-confirmation-error",
} as const;

/**
 * ユーザー情報を登録し、登録後の記事一覧への遷移までを扱う画面。
 */
export default function RegisterPage() {
    const registerMutation = useRegisterMutation();

    const [name, setName] = useState("");
    const [email, setEmail] = useState("");
    const [password, setPassword] = useState("");
    const [passwordConfirmation, setPasswordConfirmation] = useState("");

    const {
        generalError,
        getFieldError,
        clearFieldError,
        clearGeneralError,
        clearFeedback,
        showValidationErrors,
        showGeneralError,
    } = useAuthFormFeedback();


    const handleSubmit: SubmitEventHandler<HTMLFormElement> = async (e) => {
        e.preventDefault();
        clearFeedback();

        try {
            await registerMutation.mutateAsync({
                name,
                email,
                password,
                password_confirmation: passwordConfirmation,
            });

            // 登録時にセッションとCSRFトークンが再生成されるため、
            // ページ全体を読み直して新しいトークンを取得する
            window.location.assign("/articles");
        } catch (error: unknown) {
            const resolveError = resolveRegistrationError(error);

            if (resolveError.type === "validation") {
                showValidationErrors(resolveError.errors);
                return;
            }

            showGeneralError(resolveError.message);
        }
    };

    const nameError = getFieldError("name");
    const emailError = getFieldError("email");
    const passwordError = getFieldError("password");
    const passwordConfirmationError = getFieldError("password_confirmation");

    return (
        <AuthLayout title="新規登録" description="">
            <form onSubmit={handleSubmit} className="space-y-6">
                {generalError && (
                    <p role="alert" className="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
                        {generalError}
                    </p>
                )}

                <label className="block">
                    <span className="mb-2 block text-base font-medium text-[#1D1D1F]">
                        ユーザ名
                    </span>

                    <input
                        type="text"
                        value={name}
                        onChange={(e) => {
                            setName(e.target.value);
                            clearFieldError("name");
                            clearGeneralError();
                        }}
                        required
                        maxLength={255}
                        autoComplete="name"
                        autoFocus
                        aria-invalid={Boolean(nameError)}
                        aria-describedby={nameError ? REGISTER_ERROR_IDS.name : undefined}
                        className="h-12 w-full rounded-lg border border-[#D2D2D7] bg-white px-4 text-base text-[#1D1D1F] focus:border-[#505081] focus:outline-none"
                    />
                    {nameError && (
                        <p
                            id={REGISTER_ERROR_IDS.name}
                            role="alert"
                            className="mt-2 text-sm text-rose-700">
                            {nameError}
                        </p>
                    )}
                </label>

                <label className="block">
                    <span className="mb-2 block text-base font-medium text-[#1D1D1F]">
                        メールアドレス
                    </span>

                    <input
                        type="email"
                        value={email}
                        onChange={(e) => {
                            setEmail(e.target.value);
                            clearFieldError("email");
                            clearGeneralError();
                        }}
                        required
                        maxLength={150}
                        autoComplete="email"
                        placeholder="your@email.com"
                        aria-invalid={Boolean(emailError)}
                        aria-describedby={emailError ? REGISTER_ERROR_IDS.email : undefined}
                        className="h-12 w-full rounded-lg border border-[#D2D2D7] bg-white px-4 text-base text-[#1D1D1F] focus:border-[#505081] focus:outline-none"
                    />

                    {emailError && (
                        <p
                            id={REGISTER_ERROR_IDS.email}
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
                            clearFieldError("password_confirmation");
                            clearGeneralError();
                        }}
                        required
                        placeholder="••••••••"
                        maxLength={20}
                        autoComplete="new-password"
                        aria-invalid={Boolean(passwordError)}
                        aria-describedby={passwordError ? REGISTER_ERROR_IDS.password : undefined}
                        className="h-12 w-full rounded-lg border border-[#D2D2D7] bg-white px-4 text-base text-[#1D1D1F] focus:border-[#505081] focus:outline-none"
                    />

                    {passwordError && (
                        <p
                            id={REGISTER_ERROR_IDS.password}
                            role="alert"
                            className="mt-2 text-sm text-rose-700"
                        >
                            {passwordError}
                        </p>
                    )}
                </label>

                <label className="block">
                    <span className="mb-2 block text-base font-medium text-[#1D1D1F]">
                        パスワード（確認）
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
                        placeholder="••••••••"
                        maxLength={20}
                        autoComplete="new-password"
                        aria-invalid={Boolean(passwordConfirmationError)}
                        aria-describedby={passwordConfirmationError ? REGISTER_ERROR_IDS.passwordConfirmation : undefined}
                        className="h-12 w-full rounded-lg border border-[#D2D2D7] bg-white px-4 text-base text-[#1D1D1F] focus:border-[#505081] focus:outline-none"
                    />

                    {passwordConfirmationError && (
                        <p
                            id={REGISTER_ERROR_IDS.passwordConfirmation}
                            role="alert"
                            className="mt-2 text-sm text-rose-700"
                        >
                            {passwordConfirmationError}
                        </p>
                    )}
                </label>

                <button
                    type="submit"
                    disabled={registerMutation.isPending}
                    className="h-12 w-full rounded-lg bg-[#505081] px-5 text-base font-medium text-white transition-colors hover:bg-[#272757] disabled:cursor-not-allowed disabled:opacity-60"
                >
                    {registerMutation.isPending ? "作成中..." : "アカウント作成"}
                </button>

                <p className="text-center text-sm leading-6 text-[#6E6E73]">
                    すでにアカウントをお持ちの方は
                    <Link to="/login" className="ml-1 text-[#505081] hover:underline">
                        ログイン
                    </Link>
                </p>
            </form>
        </AuthLayout>
    );
}
