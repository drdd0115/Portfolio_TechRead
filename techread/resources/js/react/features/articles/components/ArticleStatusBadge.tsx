import { articleStatusLabels } from "../constants";
import type { ArticleStatus } from "../../../services/articleApi";

type ArticleStatusBadgeProps = {
    status: ArticleStatus;
};

const statusClassNames: Record<ArticleStatus, string> = {
    unselected: "border-[#D2D2D7] bg-[#F5F5F7] text-[#6E6E73]",
    accepted: "border-emerald-200 bg-emerald-50 text-emerald-700",
    pending: "border-amber-200 bg-amber-50 text-amber-700",
    rejected: "border-rose-200 bg-rose-50 text-rose-700",
};

/**
 * 記事の判断状態をラベルと色で表示する。
 */
export default function ArticleStatusBadge({ status }: ArticleStatusBadgeProps) {
    return (
        <>
            <span className={["inline-flex shrink-0 whitespace-nowrap items-center rounded-full border px-3 py-1 text-xs font-medium",
                statusClassNames[status],].join(" ")}>
                {articleStatusLabels[status]}
            </span>
        </>
    );
}
