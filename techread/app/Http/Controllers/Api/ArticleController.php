<?php

namespace App\Http\Controllers\Api;

use App\Actions\Articles\ListArticlesAction;
use App\Actions\Articles\ShowArticleAction;
use App\Actions\Articles\UpdateArticleUserStateAction;
use App\Actions\Articles\FetchArticlesAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Article\ArticleIndexRequest;
use App\Http\Requests\Article\ArticleUserStateRequest;
use App\Http\Resources\ArticleResource;
use App\Models\Article;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * 記事に関するAPIリクエストを受け取り、実処理をActionへ委譲する。
 *
 * ControllerはHTTP入出力の受け口に限定し、検索条件の解釈や保存処理は
 * Action・Request・Resource側へ分けて保守しやすくしている。
 */
class ArticleController extends Controller
{
    /**
     * 検索条件に一致する記事一覧を返す。
     */
    public function index(ArticleIndexRequest $request, ListArticlesAction $action)
    {
        $articles = $action->handle(
            $request->validated(),
            $request->user()
        );

        return ArticleResource::collection($articles);
    }

    /**
     * 指定された記事を、ログインユーザーに紐づく状態込みで返す。
     */
    public function show(Article $article, Request $request, ShowArticleAction $action)
    {
        $article = $action->handle($article, $request->user());

        return new ArticleResource($article);
    }

    /**
     * ログインユーザーごとの記事ステータスまたはメモを更新する。
     */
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

    /**
     * 設定済みfeedから記事を取得し、保存件数を返す。
     */
    public function fetch(FetchArticlesAction $action): JsonResponse
    {
        $result = $action();

        return response()->json([
            'message' => '記事を取得しました。',
            'created_count' => $result['created_count'],
            'updated_count' => $result['updated_count'],
        ]);
    }
}
