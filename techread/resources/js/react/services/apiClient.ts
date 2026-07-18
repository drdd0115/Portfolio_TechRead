import axios from 'axios';

// Laravelのwebルート配下でAPIを呼ぶため、Bladeに埋め込んだCSRFトークンを共通設定に使う
const csrfToken = document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content;

export const apiClient = axios.create({
    baseURL: '/api',
    headers: {
        Accept: 'application/json',
        ...(csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {}),
    },
});
