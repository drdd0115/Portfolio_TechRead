import { apiClient } from "./apiClient";
import type { Category } from "./articleApi";

export type CategoryListResponse = {
  data: Category[];
};

export async function fetchCategories(): Promise<CategoryListResponse> {
  const response = await apiClient.get<CategoryListResponse>("/categories");

  return response.data;
}