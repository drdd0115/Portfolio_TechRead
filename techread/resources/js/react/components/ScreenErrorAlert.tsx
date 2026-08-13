type ScreenErrorAlertProps = {
    id?: string;
    message: string;
};

/**
 * 画面全体の操作で発生したエラーを画面上部へ表示する。
 */
export default function ScreenErrorAlert({ id, message, }: ScreenErrorAlertProps) {
    return (
        <div className="pointer-events-none fixed inset-x-0 top-6 z-[60] flex justify-center px-4">
            <p
                id={id}
                role="alert"
                className="pointer-events-auto w-full max-w-md rounded-lg border border-rose-200 bg-white px-5 py-3 text-sm leading-6 text-rose-700 shadow-lg"
            >
                {message}
            </p>
        </div>
    )
}
