<?php

use App\Models\User;

// プロフィール設定もReact共通Viewから表示することを保証する
test('profile page is displayed', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertViewIs('app');
});

// 画面に必要な公開項目だけを返し、パスワードをAPIへ露出しない
test('authenticated user information can be retrieved', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->getJson(route('api.user.show'))
        ->assertOk()
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.name', $user->name)
        ->assertJsonPath('data.email', $user->email)
        ->assertJsonMissingPath('data.password');
});

// メール変更時は将来の確認機能に備え、確認済み状態を解除する
test('profile information can be updated', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->putJson(
            route('user-profile-information.update'),
            [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ],
        )
        ->assertOk();

    $user->refresh();

    expect($user->name)->toBe('Test User');
    expect($user->email)->toBe('test@example.com');
    expect($user->email_verified_at)->toBeNull();
});

// 名前だけの変更で、既存のメール確認済み状態を失わないことを保証する
test('email verification status is unchanged when email address is unchanged', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->putJson(
            route('user-profile-information.update'),
            [
                'name' => 'Test User',
                'email' => $user->email,
            ],
        )
        ->assertOk();

    expect(
        $user->refresh()->email_verified_at,
    )->not->toBeNull();
});

// 他ユーザーのメールアドレスを登録できないよう、一意性を保証する
test('profile update rejects an email already used by another user', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    $this->actingAs($user)
        ->putJson(
            route('user-profile-information.update'),
            [
                'name' => 'Test User',
                'email' => $otherUser->email,
            ],
        )
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

// 検証失敗時に一部だけ更新されず、元のプロフィールを保持する
test('profile update rejects invalid profile fields', function () {
    $user = User::factory()->create();

    $originalName = $user->name;
    $originalEmail = $user->email;

    $this->actingAs($user)
        ->putJson(
            route('user-profile-information.update'),
            [
                'name' => str_repeat('a', 256),
                'email' => 'invalid-email',
            ],
        )
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'name',
            'email',
        ]);

    $user->refresh();

    expect($user->name)->toBe($originalName)
        ->and($user->email)->toBe($originalEmail);
});

// 未認証ユーザーがプロフィール更新処理へ到達できないことを保証する
test('guest cannot update profile information', function () {
    $this->putJson(
        route('user-profile-information.update'),
        [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ],
    )->assertUnauthorized();
});

// 認証情報APIから第三者がユーザー情報を取得できないことを保証する
test('guest cannot retrieve authenticated user information', function () {
    $this->getJson(route('api.user.show'))
        ->assertUnauthorized();
});
