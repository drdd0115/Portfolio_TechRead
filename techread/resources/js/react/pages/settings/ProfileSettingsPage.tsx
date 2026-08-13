import { useState, type SubmitEventHandler } from "react";
import ScreenErrorAlert from "../../components/ScreenErrorAlert";
import { useAuthFormFeedback } from "../../features/auth/hooks/useAuthFormFeedback";
import { resolveProfileUpdateError } from "../../features/auth/resolveAuthError";
import SettingsLayout from "../../features/settings/components/SettingsLayout";
import { useAuthenticatedUserQuery } from "../../features/settings/hooks/useAuthenticatedUserQuery";
import { useUpdateProfileMutation } from "../../features/settings/hooks/useUpdateProfileMutation";
import DeleteAccountSection from "../../features/settings/components/DeleteAccountSection";
import type { AuthenticatedUser } from "../../services/settingsApi";

const PROFILE_ERROR_IDS = {
    name: "profile-name-error",
    email: "profile-email-error",
} as const;

type ProfileFormProps = {
    user: AuthenticatedUser;
};

/**
 * 取得済みのログインユーザー情報を初期値としてプロフィールを更新する。
 */
function ProfileForm({ user }: ProfileFormProps) {
    const updateProfileMutation = useUpdateProfileMutation();

    const [name, setName] = useState(user.name);
    const [email, setEmail] = useState(user.email);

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

    const nameError = getFieldError("name");
    const emailError = getFieldError("email");

    const handleSubmit: SubmitEventHandler<HTMLFormElement> = async (e) => {
        e.preventDefault();
        clearFeedback();

        try {
            await updateProfileMutation.mutateAsync({name, email});
            showSuccessMessage("プロフィールを更新しました。");

        } catch (error: unknown) {
            const resolvedError = resolveProfileUpdateError(error);

            if (resolvedError.type === "validation") {
                showValidationErrors(resolvedError.errors);
                return;
            }

            showGeneralError(resolvedError.message);
        }
    };

    return (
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
                    ユーザー名
                </span>

                <input
                    type="text"
                    value={name}
                    onChange={(e) => {
                        setName(e.target.value);
                        clearFieldError("name");
                        clearGeneralError();
                        clearSuccessMessage();
                    }}
                    required
                    maxLength={255}
                    autoComplete="name"
                    aria-invalid={Boolean(nameError)}
                    aria-describedby={nameError ? PROFILE_ERROR_IDS.name : undefined}
                    className="h-12 w-full rounded-lg border border-[#D2D2D7] bg-white px-4 text-base text-[#1D1D1F] focus:border-[#505081] focus:outline-none"
                />

                {nameError && (
                    <p
                        id={PROFILE_ERROR_IDS.name}
                        role="alert"
                        className="mt-2 text-sm leading-6 text-rose-700"
                    >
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
                    onChange={(event) => {
                        setEmail(event.target.value);
                        clearFieldError("email");
                        clearGeneralError();
                        clearSuccessMessage();
                    }}
                    required
                    maxLength={150}
                    autoComplete="email"
                    aria-invalid={Boolean(emailError)}
                    aria-describedby={emailError ? PROFILE_ERROR_IDS.email : undefined}
                    className="h-12 w-full rounded-lg border border-[#D2D2D7] bg-white px-4 text-base text-[#1D1D1F] focus:border-[#505081] focus:outline-none"
                />

                {emailError && (
                    <p
                        id={PROFILE_ERROR_IDS.email}
                        role="alert"
                        className="mt-2 text-sm leading-6 text-rose-700"
                    >
                        {emailError}
                    </p>
                )}
            </label>

            <button
                type="submit"
                disabled={updateProfileMutation.isPending}
                className="h-12 rounded-lg bg-[#505081] px-6 text-base font-medium text-white transition-colors hover:bg-[#272757] disabled:cursor-not-allowed disabled:opacity-60"
            >
                {updateProfileMutation.isPending ? "保存中..." : "変更を保存"}
            </button>
        </form>
    );
}

/**
 * プロフィール設定画面を表示する。
 */
export default function ProfileSettingsPage() {
    const userQuery = useAuthenticatedUserQuery();

    if (userQuery.isPending) {
        return (
            <SettingsLayout title="プロフィール" description="ユーザー名とメールアドレスを変更できます。">
                <p role="status" className="text-base text-[#6E6E73]">
                    プロフィールを読み込んでいます...
                </p>
            </SettingsLayout>
        );
    }

    if (userQuery.isError) {
        return (
            <>
                <ScreenErrorAlert message="プロフィールを取得できませんでした。" />

                <SettingsLayout title="プロフィール" description="ユーザー名とメールアドレスを変更できます。">
                    <button
                        type="button"
                        onClick={() => { void userQuery.refetch(); }}
                        className="h-12 rounded-lg bg-[#505081] px-6 text-base font-medium text-white"
                    >
                        再読み込み
                    </button>
                </SettingsLayout>
            </>
        );
    }

    return (
        <SettingsLayout title="プロフィール" description="ユーザー名とメールアドレスを変更できます。">
            <ProfileForm user={userQuery.data} />
            <DeleteAccountSection />
        </SettingsLayout>
    );
}
