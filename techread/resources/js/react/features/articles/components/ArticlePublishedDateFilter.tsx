import type { PublishedDateRange } from "../types";
import { createRecentDateRange } from "../publishedDatePresets";
import { useEffect, useState } from "react";

type ArticlePublishedDateFilterProps = {
    from: string;
    to: string;
    onApply: (range: PublishedDateRange) => void;
};

/**
 * 記事の公開日を指定期間で絞り込む。
 */
export default function ArticlePublishedDateFilter({ from, to, onApply }: ArticlePublishedDateFilterProps) {
    const [fromInput, setFromInput] = useState(from);
    const [toInput, setToInput] = useState(to);
    const [dateError, setDateError] = useState<string | null>(null);

    useEffect(() => {
        setFromInput(from);
        setToInput(to);
        setDateError(null);
    }, [from, to]);

    const todayRange = createRecentDateRange(1);
    const today = todayRange.to;
    const sevenDaysRange = createRecentDateRange(7);
    const thirtyDaysRange = createRecentDateRange(30);
    const startDateMax = toInput !== "" && toInput < today ? toInput : today;

    function handleApply() {
        const hasFutureDate =
            (fromInput !== "" && fromInput > today) || (toInput !== "" && toInput > today);

        if (hasFutureDate) {
            setDateError("公開日は今日以前の日付を選択してください。");
            return;
        }

        if (fromInput !== "" && toInput !== "" && fromInput > toInput) {
            setDateError("終了日は開始日以降の日付を選択してください。");
            return;
        }

        setDateError(null);
        onApply({ from: fromInput, to: toInput });
    }

    function handleClear() {
        setFromInput("");
        setToInput("");
        setDateError(null);
        onApply({ from: "", to: "" });
    }

    function handlePreset(days: number) {
        const range = createRecentDateRange(days);

        setFromInput(range.from);
        setToInput(range.to);
        setDateError(null);
        onApply(range);
    }

    const isAllSelected = from === "" && to === "";

    function isSameRange(range: PublishedDateRange): boolean {
        return (from === range.from && to === range.to);
    }

    return (
        <div className="rounded-lg border border-[#D2D2D7] bg-white p-4">
            <div className="mb-4 flex gap-2 overflow-x-auto pb-2">
                <button
                    type="button"
                    onClick={handleClear}
                    aria-pressed={isAllSelected}
                    className={[
                        "h-10 whitespace-nowrap rounded-lg px-4 text-sm transition-colors",
                        isAllSelected
                            ? "bg-[#505081] text-white shadow-sm"
                            : "border border-[#D2D2D7] bg-white text-[#1D1D1F] hover:bg-[#F5F5F7]",
                    ].join(" ")}
                >
                    すべて
                </button>

                <button
                    type="button"
                    onClick={() => handlePreset(1)}
                    aria-pressed={isSameRange(todayRange)}
                    className={[
                        "h-10 whitespace-nowrap rounded-lg px-4 text-sm transition-colors",
                        isSameRange(todayRange)
                            ? "bg-[#505081] text-white shadow-sm"
                            : "border border-[#D2D2D7] bg-white text-[#1D1D1F] hover:bg-[#F5F5F7]",
                    ].join(" ")}
                >
                    今日
                </button>

                <button
                    type="button"
                    onClick={() => handlePreset(7)}
                    aria-pressed={isSameRange(sevenDaysRange)}
                    className={[
                        "h-10 whitespace-nowrap rounded-lg px-4 text-sm transition-colors",
                        isSameRange(sevenDaysRange)
                            ? "bg-[#505081] text-white shadow-sm"
                            : "border border-[#D2D2D7] bg-white text-[#1D1D1F] hover:bg-[#F5F5F7]",
                    ].join(" ")}
                >
                    直近7日
                </button>

                <button
                    type="button"
                    onClick={() => handlePreset(30)}
                    aria-pressed={isSameRange(thirtyDaysRange)}
                    className={[
                        "h-10 whitespace-nowrap rounded-lg px-4 text-sm transition-colors",
                        isSameRange(thirtyDaysRange)
                            ? "bg-[#505081] text-white shadow-sm"
                            : "border border-[#D2D2D7] bg-white text-[#1D1D1F] hover:bg-[#F5F5F7]",
                    ].join(" ")}
                >
                    直近30日
                </button>
            </div>

            <div className="flex flex-col gap-4 md:flex-row md:items-end">
                <label className="flex flex-1 flex-col gap-2">
                    <span className="text-sm font-medium text-[#6E6E73]">
                        開始日
                    </span>
                    <input type="date"
                        value={fromInput}
                        max={startDateMax}
                        aria-invalid={dateError !== null}
                        aria-describedby={dateError ? "published-date-error" : undefined}
                        onChange={(event) => { setFromInput(event.target.value); setDateError(null); }}
                        className="h-12 rounded-lg border border-[#D2D2D7] bg-white px-4 text-base text-[#1D1D1F]"
                    />
                </label>

                <label className="flex flex-1 flex-col gap-2">
                    <span className="text-sm font-medium text-[#6E6E73]">
                        終了日
                    </span>
                    <input type="date"
                        value={toInput}
                        min={fromInput || undefined}
                        max={today}
                        aria-invalid={dateError !== null}
                        aria-describedby={dateError ? "published-date-error" : undefined}
                        onChange={(event) => { setToInput(event.target.value); setDateError(null); }}
                        className="h-12 rounded-lg border border-[#D2D2D7] bg-white px-4 text-base text-[#1D1D1F]"
                    />
                </label>

                <div className="flex gap-2">
                    <button type="button" onClick={handleApply} className="h-12 rounded-lg bg-[#505081] px-5 text-base text-white">
                        適用
                    </button>

                    <button type="button" onClick={handleClear} className="h-12 rounded-lg border border-[#D2D2D7] bg-white px-5 text-base text-[#1D1D1F]">
                        解除
                    </button>
                </div>
            </div>

            {dateError && (
                <p id="published-date-error" role="alert" className="mt-3 text-sm text-rose-700">
                    {dateError}
                </p>
            )}
        </div>
    )
}
