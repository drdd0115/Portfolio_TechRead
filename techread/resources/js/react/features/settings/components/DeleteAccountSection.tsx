import { useRef, useState, type SubmitEventHandler } from "react";
import { useAuthFormFeedback } from "../../auth/hooks/useAuthFormFeedback";
import { resolveAccountDeleteError } from "../../auth/resolveAuthError";
import { useDeleteAccountMutation } from "../hooks/useDeleteAccountMutation";

const DELETE_ACCOUNT_IDS = {
    dialogTitle: "delete-account-dialog-title",
    dialogDescription: "delete-account-dialog-description",
    passwordError: "delete-account-password-error",
} as const;

/**
 * 現在のパスワードを確認してから、取り消せないアカウント削除を実行する。
 */
export default function DeleteAccountSection() {
    const dialogRef = useRef<HTMLDialogElement>(null);
    const deleteAccountMutation = useDeleteAccountMutation();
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

    /**
     * 削除確認ダイアログを開く。
     */
    const openDialog = (): void => {
        setPassword("");
        clearFeedback();
        dialogRef.current?.showModal();
    };

    /**
     * 通信中でなければ削除確認ダイアログを閉じる。
     */
    const closeDialog = (): void => {
        if (deleteAccountMutation.isPending) {
            return;
        }

        dialogRef.current?.close();
    };

    /**
     * アカウント削除をLaravelへ要求する。
     */
    const handleSubmit: SubmitEventHandler<HTMLFormElement> = async (e) => {
        e.preventDefault();
        clearFeedback();

        try {
            await deleteAccountMutation.mutateAsync({ password });

            // 削除後はセッションと画面状態を確実にリセットする
            window.location.assign("/login");
        } catch (error: unknown) {
            // エラー後もパスワードを画面上に保持しない
            setPassword("");

            const resolvedError = resolveAccountDeleteError(error);

            if (resolvedError.type === "validation") {
                showValidationErrors(resolvedError.errors);
                return;
            }

            showGeneralError(resolvedError.message);
        }
    };

    return (
        <section className="mt-10 border-t border-[#E5E7EB] pt-8">
            <h3 className="text-xl font-semibold leading-[1.3] text-[#1D1D1F]">
                アカウント削除
            </h3>

            <p className="mt-3 text-base leading-[1.6] text-[#6E6E73]">
                アカウントと、保存した記事の状態・メモを完全に削除します。
            </p>

            <button
                type="button"
                onClick={openDialog}
                aria-haspopup="dialog"
                className="mt-6 h-12 rounded-lg border border-rose-600 px-6 text-base font-medium text-rose-700 transition-colors hover:bg-rose-50"
            >
                アカウントを削除
            </button>

            <dialog
                ref={dialogRef}
                aria-labelledby={DELETE_ACCOUNT_IDS.dialogTitle}
                aria-describedby={DELETE_ACCOUNT_IDS.dialogDescription}
                onClose={() => {
                    setPassword("");
                    clearFeedback();
                }}
                onCancel={(e) => {
                    if (deleteAccountMutation.isPending) {
                        e.preventDefault();
                    }
                }}
                className="m-auto w-[calc(100%-2rem)] max-w-lg rounded-xl border border-[#E5E7EB] bg-white p-6 text-[#1D1D1F] shadow-xl backdrop:bg-black/40 md:p-8"
            >
                <form onSubmit={handleSubmit}>
                    <h4 id={DELETE_ACCOUNT_IDS.dialogTitle} className="text-2xl font-semibold leading-[1.3] text-[#1D1D1F]">
                        アカウントを削除しますか？
                    </h4>

                    <p id={DELETE_ACCOUNT_IDS.dialogDescription} className="mt-4 text-base leading-[1.6] text-[#6E6E73]">
                        この操作は取り消せません。確認のため、現在のパスワードを入力してください。
                    </p>

                    {generalError && (
                        <p role="alert" className="mt-6 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm leading-6 text-rose-700">
                            {generalError}
                        </p>
                    )}

                    <label className="mt-6 block">
                        <span className="mb-2 block text-base font-medium text-[#1D1D1F]">
                            現在のパスワード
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
                            aria-invalid={Boolean(passwordError)}
                            aria-describedby={passwordError ? DELETE_ACCOUNT_IDS.passwordError : undefined}
                            className="h-12 w-full rounded-lg border border-[#D2D2D7] bg-white px-4 text-base text-[#1D1D1F] focus:border-[#505081] focus:outline-none"
                        />

                        {passwordError && (
                            <p
                                id={DELETE_ACCOUNT_IDS.passwordError}
                                role="alert"
                                className="mt-2 text-sm leading-6 text-rose-700"
                            >
                                {passwordError}
                            </p>
                        )}
                    </label>

                    <div className="mt-8 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button
                            type="button"
                            onClick={closeDialog}
                            disabled={deleteAccountMutation.isPending}
                            className="h-12 rounded-lg border border-[#D2D2D7] px-6 text-base font-medium text-[#1D1D1F] transition-colors hover:bg-[#F5F5F7] disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            キャンセル
                        </button>

                        <button
                            type="submit"
                            disabled={deleteAccountMutation.isPending}
                            className="h-12 rounded-lg bg-rose-700 px-6 text-base font-medium text-white transition-colors hover:bg-rose-800 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {deleteAccountMutation.isPending ? "削除中..." : "削除する"}
                        </button>
                    </div>
                </form>
            </dialog>
        </section>
    );
}
