import { apiClient } from "./apiClient";

export type ArticleStatus = "unselected" | "accepted" | "pending" | "rejected";

export type ArticleSource = {
    id: number;
    name: string;
};

export type Category = {
    id: number;
    name: string;
};

export type Article = {
    id: number;
    title: string;
    summary: string | null;
    url: string;
    published_at: string | null;
    fetched_at: string;
    source: ArticleSource | null;
    categories: Category[];
    user_status: ArticleStatus;
    memo: string | null;
};

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type PaginatedResponse<T> = {
    data: T[];
    links: {
        first: string | null;
        last: string | null;
        prev: string | null;
        next: string | null;
    };
    meta: {
        current_page: number;
        from: number | null;
        last_page: number;
        links: PaginationLink[];
        path: string;
        per_page: number;
        to: number | null;
        total: number;
    };
};

export type ArticleListParams = {
    keyword?: string;
    category_id?: string;
    status?: ArticleStatus | "";
    page?: number;
};

export type ArticleResponse = {
    data: Article;
};

export type UpdateArticleUserStatePayload = {
    status?: ArticleStatus;
    memo?: string | null;
};

export type FetchArticlesResponse = {
    message: string;
    created_count: number;
    updated_count: number;
};

/**
 * 記事一覧を検索条件つきで取得する。
 */
export async function fetchArticles(
    params: ArticleListParams = {}
): Promise<PaginatedResponse<Article>> {
    const response = await apiClient.get<PaginatedResponse<Article>>('/articles', {
        params,
    });
    return response.data;
}

/**
 * 記事詳細を取得する。
 */
export async function fetchArticle(id: string): Promise<ArticleResponse> {
    const response = await apiClient.get<ArticleResponse>(`/articles/${id}`);
    return response.data;
}

/**
 * ユーザーごとの記事状態を更新する。
 */
export async function updateArticleUserState(
    id: number,
    payload: UpdateArticleUserStatePayload
): Promise<ArticleResponse> {
    const response = await apiClient.patch<ArticleResponse>(
        `/articles/${id}/user-state`,
        payload
    );
    return response.data;
}

/**
 * feedから最新記事を取得して保存する。
 */
export async function fetchLatestArticles(): Promise<FetchArticlesResponse> {
    const response = await apiClient.post<FetchArticlesResponse>("/articles/fetch");
    return response.data;
}
