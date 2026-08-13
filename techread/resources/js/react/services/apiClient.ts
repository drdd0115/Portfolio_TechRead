import axios from 'axios';

// Laravelのwebルート配下でAPIを呼ぶため、Bladeに埋め込んだCSRFトークンを共通設定に使う
const csrfToken = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content;

const sharedHeaders = { Accept: "application/json", ...(csrfToken ? { "X-CSRF-TOKEN": csrfToken } : {}) };

// Fortifyなど、/api以外のLaravelルートを呼び出す
export const webClient = axios.create({
    headers: sharedHeaders,
});

// 記事機能など、/api配下のルートを呼び出す
export const apiClient = axios.create({
    baseURL: '/api',
    headers: sharedHeaders,
});
