<?php

namespace App\Http\Controllers\Api;

use App\Actions\Articles\StartArticleFetchAction;
use App\Enums\ArticleFetchStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\ArticleFetchRunResource;
use App\Models\ArticleFetchRun;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ArticleFetchController extends Controller
{
    /**
     * 記事取得処理を受け付け、確認対象となる実行IDを返す。
     */
    public function store(Request $request, StartArticleFetchAction $action): JsonResponse
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401);

        $run = $action->handle($user);

        $message = $run->wasRecentlyCreated
            ? '記事の更新を受け付けました。'
            : '記事の更新はすでに実行中です。';

        $response = (new ArticleFetchRunResource($run))
            ->additional(['message' => $message])
            ->response();

        $response->setStatusCode(202);

        return $response;
    }

    /**
     * 指定された記事取得処理の現在状態を返す。
     */
    public function show(ArticleFetchRun $articleFetchRun): ArticleFetchRunResource
    {
        return new ArticleFetchRunResource($articleFetchRun);
    }

    /**
     * 画面再読み込み後も実行中の処理を復元できるようにする。
     */
    public function active(Request $request): JsonResponse
    {
        $run = ArticleFetchRun::query()
            ->whereIn('status', [
                ArticleFetchStatus::Queued->value,
                ArticleFetchStatus::Processing->value,
            ])
            ->latest()
            ->first();

        return response()->json([
            'data' => $run === null
                ? null
                : (new ArticleFetchRunResource($run))->resolve($request),
        ]);
    }
}
