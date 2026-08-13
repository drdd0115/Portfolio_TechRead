/**
 * 開発環境でのみ、ChromeのConsoleへ確認用データを出力する。
 */
export function debugLog(message: string, data?: unknown): void {
    if (!import.meta.env.DEV) {
        return;
    }

    if (data === undefined) {
        console.log(message);
        return;
    }

    console.log(message, data);
}
