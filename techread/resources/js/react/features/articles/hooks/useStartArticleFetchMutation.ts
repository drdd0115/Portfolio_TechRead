import { useMutation } from "@tanstack/react-query";
import { startArticleFetch } from "../../../services/articleFetchApi";

/**
 * 記事取得の開始をAPIへ依頼し、監視対象となる実行情報を受け取る。
 */
export function useStartArticleFetchMutation() {
    return useMutation({
        mutationFn: startArticleFetch,
    });
}
