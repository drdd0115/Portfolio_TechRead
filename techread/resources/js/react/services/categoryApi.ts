import { apiClient } from "./apiClient";
import type { Category } from "./articleApi";

export type CategoryListResponse = {
  data: Category[];
};

/**
 * 記事一覧のカテゴリ絞り込みに使うカテゴリ一覧を取得する。
 */
export async function fetchCategories(): Promise<CategoryListResponse> {
  const response = await apiClient.get<CategoryListResponse>("/categories");

  return response.data;
}
