<?php

namespace App\Http\Controllers\Api;

use App\Actions\Users\DeleteUserAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\DeleteAccountRequest;
use App\Models\User;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class AuthenticatedUserDeletionController extends Controller
{
    /**
     * ログインユーザーのアカウントを削除する。
     */
    public function __invoke(DeleteAccountRequest $request, DeleteUserAction $deleteUser): Response
    {
        $user = $request->user();

        abort_unless($user instanceof User, 401);
        $deleteUser->execute($user);

        // 削除済みユーザーを再保存しないようremember_tokenを更新せずログアウトする
        Auth::logoutCurrentDevice();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
