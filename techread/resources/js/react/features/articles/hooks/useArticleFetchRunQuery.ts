import { useEffect, useState } from "react";
import { useQuery } from "@tanstack/react-query";
import { fetchArticleFetchRun, type ArticleFetchStatus } from "../../../services/articleFetchApi";

const pollingIntervalMs = 3_000;
const pollingLimitMs = 5 * 60 * 1_000;

export const articleFetchRunKeys = {
    all: ["article-fetch-runs"] as const,
    active: () => [...articleFetchRunKeys.all, "active"] as const,
    detail: (id: string | null) =>
        [...articleFetchRunKeys.all, "detail", id] as const,
};

function isTerminalStatus(status: ArticleFetchStatus | undefined): boolean {
    return status === "succeeded" || status === "failed";
}

/**
 * 実行中だけ状態APIを確認し、長時間応答がない場合はポーリングを止める。
 */
export function useArticleFetchRunQuery(runId: string | null) {
    const [hasPollingTimedOut, setHasPollingTimeOut] = useState(false);

    useEffect(() => {
        setHasPollingTimeOut(false);

        if (runId === null) return;

        const timeoutId = window.setTimeout(() => {
            setHasPollingTimeOut(true);
        }, pollingLimitMs);

        return () => {
            window.clearTimeout(timeoutId);
        };
    }, [runId]);

    const query = useQuery({
        queryKey: articleFetchRunKeys.detail(runId),
        queryFn: () => {
            if (runId === null) {
                throw new Error("Article fetch run ID is required.");
            }
            return fetchArticleFetchRun(runId);
        },
        enabled: runId !== null && !hasPollingTimedOut,
        refetchInterval: (currentQuery) => {
            if (runId === null) {
                return false;
            }

            const status = currentQuery.state.data?.data.status;

            // 状態をまだ取得できていない場合も、一時的な通信失敗として確認を継続する
            return isTerminalStatus(status)
                ? false
                : pollingIntervalMs;
        },
        refetchIntervalInBackground: false,
        retry: 1,
    });

    return {
        ...query,
        hasPollingTimedOut,
    };
}