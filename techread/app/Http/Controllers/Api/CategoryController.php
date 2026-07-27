<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * 記事一覧の絞り込みに使うカテゴリ一覧API。
 */
class CategoryController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        // 画面側でカテゴリボタンを安定した順序で表示できるよう名前順にする
        $categories = Category::query()
            ->orderBy('name')
            ->get();

        return CategoryResource::collection($categories);
    }
}
