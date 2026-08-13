import type { ArticleStatus } from "../../services/articleApi";

// APIのstatus値と画面表示ラベルを同じ場所で管理する
export const articleStatusLabels: Record<ArticleStatus, string> = {
    unselected: "未判断",
    accepted: "採用",
    pending: "保留",
    rejected: "却下",
};

// 詳細画面と一覧絞り込みで共通利用するステータス選択肢
export const articleStatusOptions: Array<{
    value: ArticleStatus | "";
    label: string;
}> = [
    { value: "", label: "すべて" },
    { value: "unselected", label: "未判断" },
    { value: "accepted", label: "採用" },
    { value: "pending", label: "保留" },
    { value: "rejected", label: "却下" },
];
