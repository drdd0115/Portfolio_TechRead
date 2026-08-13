<?php

use App\Models\User;
use Laravel\Fortify\Features;

// Fortifyで登録機能を有効にした環境だけ、関連する契約を検証する
beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

// 旧Blade画面へ戻らず、React共通Viewから新規登録画面を表示することを保証する
test('registration screen can be rendered', function () {
    $this->get(route('register'))
        ->assertOk()
        ->assertViewIs('app');
});

// 登録APIの成功後は、そのままアプリを利用できる認証状態になることを保証する
test('new users can register', function () {
    $this->postJson(route('register.store'), [
        'name' => 'John Doe',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])
        ->assertCreated();

    $this->assertAuthenticated();
});

// メールアドレスの一意性をサーバー側でも保証し、既存アカウントとの衝突を防ぐ
test('users can not register with an existing email address', function () {
    $user = User::factory()->create();

    $this->postJson(route('register.store'), [
        'name' => 'John Doe',
        'email' => $user->email,
        'password' => 'password',
        'password_confirmation' => 'password',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');

    $this->assertGuest();
});

// フロント側の制限を回避した登録情報も、サーバー側の上限で拒否する
test('registration rejects authentication fields exceeding their maximum length', function () {
    $overLimitEmail = str_repeat('a', 63)
        .'@'
        .str_repeat('b', 63)
        .'.'
        .str_repeat('c', 19)
        .'.com';

    expect(strlen($overLimitEmail))->toBe(151);

    $this->postJson(route('register.store'), [
        'name' => 'テストユーザー',
        'email' => $overLimitEmail,
        'password' => str_repeat('a', 21),
        'password_confirmation' => str_repeat('a', 21),
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'email',
            'password',
        ]);

    $this->assertGuest();
});

// 到達不能な形式のメールアドレスがアカウントへ保存されることを防ぐ
test('registration rejects email without a qualified domain', function () {
    $this->postJson(route('register.store'), [
        'name' => 'テストユーザー',
        'email' => 'aaa@aaa',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email')
        ->assertJsonPath(
            'errors.email.0',
            'メールアドレスには有効なメールアドレスを入力してください。',
        );

    $this->assertGuest();
});

// 確認用パスワードの不一致を対象欄へ日本語で表示できるレスポンス契約を保証する
test('registration returns a Japanese message when passwords do not match', function () {
    $this->postJson(route('register.store'), [
        'name' => 'テストユーザー',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'different',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('password_confirmation')
        ->assertJsonPath(
            'errors.password_confirmation.0',
            'パスワードと確認用パスワードが一致しません。',
        );

    $this->assertGuest();
});
