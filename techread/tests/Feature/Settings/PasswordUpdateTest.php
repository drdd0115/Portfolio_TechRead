<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

// 現在のパスワードを確認できたユーザーだけが認証情報を更新できることを保証する
test('password can be updated', function () {
    $user = User::factory()->create([
        'password' => Hash::make('password'),
    ]);

    $this->actingAs($user)
        ->putJson(
            route('user-password.update'),
            [
                'current_password' => 'password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ],
        )
        ->assertOk();

    expect(
        Hash::check(
            'new-password',
            $user->refresh()->password,
        ),
    )->toBeTrue();
});

// 現在のパスワードが誤っている場合は、保存済みハッシュを変更しない
test('current password must be correct', function () {
    $user = User::factory()->create([
        'password' => Hash::make('password'),
    ]);

    $originalPassword = $user->password;

    $this->actingAs($user)
        ->putJson(
            route('user-password.update'),
            [
                'current_password' => 'wrong-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ],
        )
        ->assertUnprocessable()
        ->assertJsonValidationErrors('current_password');

    expect($user->refresh()->password)
        ->toBe($originalPassword);
});

// 入力ミスによって意図しないパスワードへ変更されることを防ぐ
test('password confirmation must match', function () {
    $user = User::factory()->create([
        'password' => Hash::make('password'),
    ]);

    $this->actingAs($user)
        ->putJson(
            route('user-password.update'),
            [
                'current_password' => 'password',
                'password' => 'new-password',
                'password_confirmation' => 'different-password',
            ],
        )
        ->assertUnprocessable()
        ->assertJsonValidationErrors('password_confirmation');
});

// 認証画面間で統一した20文字の上限を、サーバー側でも保証する
test('password cannot exceed twenty characters', function () {
    $user = User::factory()->create([
        'password' => Hash::make('password'),
    ]);

    $this->actingAs($user)
        ->putJson(
            route('user-password.update'),
            [
                'current_password' => 'password',
                'password' => str_repeat('a', 21),
                'password_confirmation' => str_repeat('a', 21),
            ],
        )
        ->assertUnprocessable()
        ->assertJsonValidationErrors('password');
});

// 未認証ユーザーがパスワード更新処理へ到達できないことを保証する
test('guest cannot update password', function () {
    $this->putJson(
        route('user-password.update'),
        [
            'current_password' => 'password',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ],
    )->assertUnauthorized();
});
