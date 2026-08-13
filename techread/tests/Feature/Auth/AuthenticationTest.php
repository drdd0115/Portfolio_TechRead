<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

// 旧Blade画面へ戻らず、React共通Viewからログイン画面を表示することを保証する
test('login screen can be rendered', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertViewIs('app');
});

// API認証の成功時はReact側が遷移を制御できるよう、本文のない成功レスポンスを返す
test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $this->postJson(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
        'remember' => false,
    ])->assertNoContent();

    $this->assertAuthenticated();
});

// ユーザーの登録状況を推測されないよう、認証失敗はcredentialsキーと共通文言へ統一する
test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $this->postJson(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
        'remember' => false,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('credentials')
        ->assertJsonPath(
            'errors.credentials.0',
            'メールアドレスまたはパスワードが正しくありません。',
        )
        ->assertJsonMissingPath('errors.email');

    $this->assertGuest();
});

// フロント側の制限を回避したリクエストも、サーバー側の上限で拒否する
test('login rejects authentication fields exceeding their maximum length', function () {
    $overLimitEmail = str_repeat('a', 63)
        .'@'
        .str_repeat('b', 63)
        .'.'
        .str_repeat('c', 19)
        .'.com';

    expect(strlen($overLimitEmail))->toBe(151);

    $this->postJson(route('login.store'), [
        'email' => $overLimitEmail,
        'password' => str_repeat('a', 21),
        'remember' => false,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'email',
            'password',
        ])
        ->assertJsonMissingPath('errors.credentials');

    $this->assertGuest();
});

// 未登録メールでもパスワード誤りと同じ応答を返し、アカウント列挙を防ぐ
test('unknown email uses the same authentication failure response', function () {
    $this->postJson(route('login.store'), [
        'email' => 'unknown@example.com',
        'password' => 'password',
        'remember' => false,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('credentials')
        ->assertJsonPath(
            'errors.credentials.0',
            'メールアドレスまたはパスワードが正しくありません。',
        );

    $this->assertGuest();
});

// ログアウトAPIの成功後に認証セッションが残らないことを保証する
test('users can logout', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson(route('logout'))
        ->assertNoContent();

    $this->assertGuest();
});

// 完成版以降へ延期した認証機能が意図せず公開される回帰を防ぐ
test('two factor and passkey authentication routes are disabled', function () {
    expect(Route::has('two-factor.login'))->toBeFalse()
        ->and(Route::has('two-factor.enable'))->toBeFalse()
        ->and(Route::has('passkey.login'))->toBeFalse()
        ->and(Route::has('passkey.store'))->toBeFalse();
});
