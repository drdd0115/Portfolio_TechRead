<?php

use App\Models\User;

// セキュリティ操作前の確認画面をReact共通Viewから表示することを保証する
test('confirm password screen can be rendered', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('password.confirm'))
        ->assertOk()
        ->assertViewIs('app');
});

// 確認成功をセッションへ記録し、React側へ安全な遷移先を返す
test('password can be confirmed', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson(route('password.confirm.store'), [
            'password' => 'password',
        ])
        ->assertCreated()
        ->assertJsonPath('confirmed', true)
        ->assertJsonPath('redirect_to', url('/articles'))
        ->assertSessionHas('auth.password_confirmed_at');
});

// 誤ったパスワードでは確認済み時刻を記録せず、保護操作を許可しない
test('password confirmation fails with an incorrect password', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson(route('password.confirm.store'), [
            'password' => 'incorrect-password',
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('password')
        ->assertJsonPath(
            'errors.password.0',
            'パスワードが正しくありません。',
        )
        ->assertSessionMissing('auth.password_confirmed_at');
});

// 第三者が未認証のままパスワード確認状態を作れないことを保証する
test('guest cannot confirm a password', function () {
    $this->postJson(route('password.confirm.store'), [
        'password' => 'password',
    ])->assertUnauthorized();
});

// 保護画面から遷移した場合は、確認後に元の操作へ戻れることを保証する
test('password confirmation returns the intended url', function () {
    $user = User::factory()->create();
    $intendedUrl = url('/settings/security');

    $this->actingAs($user)
        ->withSession([
            'url.intended' => $intendedUrl,
        ])
        ->postJson(route('password.confirm.store'), [
            'password' => 'password',
        ])
        ->assertCreated()
        ->assertJsonPath('confirmed', true)
        ->assertJsonPath('redirect_to', $intendedUrl)
        ->assertSessionHas('auth.password_confirmed_at');
});
