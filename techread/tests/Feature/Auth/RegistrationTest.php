<?php

use App\Models\User;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $this->get(route('register'))
        ->assertOk()
        ->assertViewIs('app');
});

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
