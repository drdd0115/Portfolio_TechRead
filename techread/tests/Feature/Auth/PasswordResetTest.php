<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::resetPasswords());
});

test('reset password link screen can be rendered', function () {
    $this->get(route('password.request'))
        ->assertOk()
        ->assertViewIs('app');
});

test('reset password link can be requested', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->postJson(route('password.email'), [
        'email' => $user->email,
    ])
        ->assertOk()
        ->assertJsonPath(
            'message',
            '入力されたメールアドレスが登録されている場合、再設定リンクを送信しました。',
        );

    Notification::assertSentTo($user, ResetPassword::class);
});

test('reset password screen can be rendered', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post(route('password.email'), [
        'email' => $user->email,
    ]);

    Notification::assertSentTo(
        $user,
        ResetPassword::class,
        function ($notification) use ($user) {
            $this->get(route('password.reset', [
                'token' => $notification->token,
                'email' => $user->email,
            ]))
                ->assertOk()
                ->assertViewIs('app');

            return true;
        },
    );
});

test('password can be reset with valid token', function () {
    Notification::fake();

    $user = User::factory()->create([
        'password' => 'old-password',
    ]);

    $this->post(route('password.email'), [
        'email' => $user->email,
    ]);

    Notification::assertSentTo(
        $user,
        ResetPassword::class,
        function ($notification) use ($user) {
            $this->postJson(route('password.update'), [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
                ->assertOk()
                ->assertJsonPath(
                    'message',
                    'パスワードを再設定しました。',
                );

            expect(
                Hash::check(
                    'new-password',
                    $user->fresh()->password,
                ),
            )->toBeTrue();

            expect(
                DB::table('password_reset_tokens')
                    ->where('email', $user->email)
                    ->exists(),
            )->toBeFalse();

            return true;
        },
    );
});

test('unknown email receives the same password reset response', function () {
    Notification::fake();

    $this->postJson(route('password.email'), [
        'email' => 'unknown@example.com',
    ])
        ->assertOk()
        ->assertJsonPath(
            'message',
            '入力されたメールアドレスが登録されている場合、再設定リンクを送信しました。',
        );

    Notification::assertNothingSent();
});

test('password reset link request rejects invalid email format', function () {
    $this->postJson(route('password.email'), [
        'email' => 'aaa@aaa',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email')
        ->assertJsonPath(
            'errors.email.0',
            'メールアドレスには有効なメールアドレスを入力してください。',
        );
});

test('password reset link request rejects email exceeding maximum length', function () {
    $overLimitEmail = str_repeat('a', 63)
        .'@'
        .str_repeat('b', 63)
        .'.'
        .str_repeat('c', 19)
        .'.com';

    expect(strlen($overLimitEmail))->toBe(151);

    $this->postJson(route('password.email'), [
        'email' => $overLimitEmail,
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
});

test('password reset returns confirmation error', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post(route('password.email'), [
        'email' => $user->email,
    ]);

    Notification::assertSentTo(
        $user,
        ResetPassword::class,
        function ($notification) use ($user) {
            $this->postJson(route('password.update'), [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'new-password',
                'password_confirmation' => 'different',
            ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors(
                    'password_confirmation',
                );

            return true;
        },
    );
});

test('invalid reset token is returned as token error', function () {
    $user = User::factory()->create();

    $this->postJson(route('password.update'), [
        'token' => 'invalid-token',
        'email' => $user->email,
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('token')
        ->assertJsonPath(
            'errors.token.0',
            'このパスワード再設定トークンは無効です。',
        );

    expect(
        Hash::check(
            'new-password',
            $user->fresh()->password,
        ),
    )->toBeFalse();
});
