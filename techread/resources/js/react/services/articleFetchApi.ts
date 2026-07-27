import { apiClient } from "./apiClient";

export type ArticleFetchStatus =
    | "queued"
    | "processing"
    | "succeeded"
    | "failed";

export type ArticleFetchRun = {
    id: string;
    status: ArticleFetchStatus;
    created_count: number;
    updated_count: number;
    started_at: string | null;
    finished_at: string | null;
    created_at: string;
};

export type ArticleFetchRunResponse = {
    data: ArticleFetchRun;
    message?: string;
};

export type ActiveArticleFetchRunResponse = {
    data: ArticleFetchRun | null;
};

/**
 * 記事取得処理を開始する。
 */
export async function startArticleFetch(): Promise<ArticleFetchRunResponse> {
    const response = await apiClient.post<ArticleFetchRunResponse>(
        "/article-fetch-runs"
    );
    return response.data;
}

/**
 * 指定された記事取得処理の状態を取得する。
 */
export async function fetchArticleFetchRun(id: string): Promise<ArticleFetchRunResponse> {
    const response = await apiClient.get<ArticleFetchRunResponse>(
        `/article-fetch-runs/${id}`
    );

    return response.data;
}

/**
 * 画面表示時に実行中の記事取得処理を復元する。
 */
export async function fetchActiveArticleFetchRun(): Promise<ActiveArticleFetchRunResponse> {
    const response = await apiClient.get<ActiveArticleFetchRunResponse>(
        "/article-fetch-runs/active"
    );
    return response.data;
}