import { useQuery } from "@tanstack/react-query";
import { fetchCategories } from "../../../services/categoryApi";

/**
 * カテゴリ一覧APIをReact Query経由で取得する。
 */
export function useCategoriesQuery() {
    return useQuery({
        // カテゴリは検索条件に依存しないため、固定のqueryKeyでキャッシュする
        queryKey: ["categories"],
        queryFn: fetchCategories,
    });
}
