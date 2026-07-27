import { useQuery } from "@tanstack/react-query";
import { fetchActiveArticleFetchRun } from "../../../services/articleFetchApi";
import { articleFetchRunKeys } from "./useArticleFetchRunQuery";

/**
 * 画面再読み込み後も更新状態を復元できるよう、実行中の処理を取得する。
 */
export function useActiveArticleFetchRunQuery() {
    return useQuery({
        queryKey: articleFetchRunKeys.active(),
        queryFn: fetchActiveArticleFetchRun,
        staleTime: 0,
        retry: 1,
    });
}
