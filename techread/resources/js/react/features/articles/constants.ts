import type { ArticleStatus } from "../../services/articleApi";

export const articleStatusLabels: Record<ArticleStatus, string> = {
    unselected: "未判断",
    accepted: "採用",
    pending: "保留",
    rejected: "却下",
};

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