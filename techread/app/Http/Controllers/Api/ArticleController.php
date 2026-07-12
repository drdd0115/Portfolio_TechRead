<?php

namespace App\Http\Controllers\Api;

use App\Actions\Articles\ListArticlesAction;
use App\Actions\Articles\ShowArticleAction;
use App\Actions\Articles\UpdateArticleUserStateAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Article\ArticleIndexRequest;
use App\Http\Requests\Article\ArticleUserStateRequest;
use App\Http\Resources\ArticleResource;
use App\Models\Article;
use Illuminate\Http\Request;

class ArticleController extends Controller
{
    public function index(ArticleIndexRequest $request, ListArticlesAction $action)
    {
        $articles = $action->handle(
            $request->validated(),
            $request->user()
        );

        return ArticleResource::collection($articles);
    }

    public function show(Article $article, Request $request, ShowArticleAction $action)
    {
        $article = $action->handle($article, $request->user());

        return new ArticleResource($article);
    }

    public function updateUserState(Article $article,
        ArticleUserStateRequest $request,
        UpdateArticleUserStateAction $action)
    {
        $article = $action->handle(
            $article,
            $request->user(),
            $request->validated()
        );

        return new ArticleResource($article);
    }
}
