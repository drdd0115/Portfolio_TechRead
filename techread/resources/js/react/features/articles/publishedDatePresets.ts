import type { PublishedDateRange } from "./types";

const articleDateTimeZone = "Asia/Tokyo";

type DateParts = {
    year: number;
    month: number;
    day: number;
};

function getTokyoDateParts(date: Date): DateParts {
    const parts = new Intl.DateTimeFormat("en-US", {
        timeZone: articleDateTimeZone,
        year: "numeric",
        month: "2-digit",
        day: "2-digit",
    }).formatToParts(date);

    const values = Object.fromEntries(
        parts.map((part) => [
            part.type,
            part.value,
        ])
    );

    return {
        year: Number(values.year),
        month: Number(values.month),
        day: Number(values.day),
    };
}

function formatUtcDate(date: Date): string {
    const year = date.getUTCFullYear();
    const month = String(date.getUTCMonth() + 1).padStart(2, "0");
    const day = String(date.getUTCDate()).padStart(2, "0");

    return `${year}-${month}-${day}`;
}

export function createRecentDateRange(days: number, baseDate = new Date()): PublishedDateRange {
    const { year, month, day } = getTokyoDateParts(baseDate);
    const to = new Date(Date.UTC(year, month - 1, day));

    const from = new Date(to);
    from.setUTCDate(from.getUTCDate() - (days - 1));

    return {
        from: formatUtcDate(from),
        to: formatUtcDate(to),
    };
}
