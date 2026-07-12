import { useQuery } from "@tanstack/react-query";
import { fetchCategories } from "../../../services/categoryApi";

export function useCategoriesQuery() {
    return useQuery({
        queryKey: ["categories"],
        queryFn: fetchCategories,
    });
}