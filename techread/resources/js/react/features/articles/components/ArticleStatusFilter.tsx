import { ListChecks } from "lucide-react";
import { articleStatusOptions } from "../constants";
import type { ArticleStatus } from "../../../services/articleApi";

type ArticleStatusFilterProps = {
    value: ArticleStatus | "";
    onChange: (status: ArticleStatus | "") => void;
};

/**
 * ユーザーごとの判断状態を選択し、記事一覧へ即時反映する。
 */
export default function ArticleStatusFilter({ value, onChange }: ArticleStatusFilterProps) {
    return (

        <div className="flex min-w-0 items-center gap-2">
            <ListChecks aria-hidden="true" className="h-5 w-5 shrink-0 text-[#6E6E73]" />

            <div role="group" className="flex min-w-0 flex-1 gap-2 overflow-x-auto pb-2" aria-label="ステータスで絞り込む">
                {articleStatusOptions.map((option) => (
                    <button
                        key={option.value || "all"}
                        type="button"
                        onClick={() => onChange(option.value)}
                        aria-pressed={value === option.value}
                        className={[
                            "h-10 whitespace-nowrap rounded-lg px-4 text-sm transition-colors",
                            value === option.value
                                ? "bg-[#505081] text-white shadow-sm"
                                : "border border-[#D2D2D7] bg-white text-[#1D1D1F] hover:bg-[#F5F5F7]",
                        ].join(" ")}>
                            {option.label}
                    </button>
                ))}
            </div>
        </div>
    )
}
