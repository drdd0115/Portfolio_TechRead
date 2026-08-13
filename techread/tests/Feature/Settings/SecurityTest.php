<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

// 認証済みユーザーだけがReactのセキュリティ設定画面を表示できることを保証する
test('security settings page can be rendered', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('security.edit'))
        ->assertOk()
        ->assertViewIs('app');
});

// 未認証ユーザーをログイン画面へ戻し、設定画面を公開しない
test('guest cannot view security settings page', function () {
    $this->get(route('security.edit'))
        ->assertRedirect(route('login'));
});

// 完成版以降へ延期した外観設定とPasskeyのルートが意図せず公開される回帰を防ぐ
test('deferred settings routes are disabled', function () {
    expect(Route::has('appearance.edit'))->toBeFalse()
        ->and(Route::has('well-known.passkeys'))->toBeFalse();
});
