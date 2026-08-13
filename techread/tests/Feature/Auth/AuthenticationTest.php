<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

test('login screen can be rendered', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertViewIs('app');
});

test('users can authenticate using the login screen', function () {
    $user = User::factory()->create();

    $this->postJson(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
        'remember' => false,
    ])->assertNoContent();

    $this->assertAuthenticated();
});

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

test('users can logout', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->postJson(route('logout'))
        ->assertNoContent();

    $this->assertGuest();
});

test('two factor and passkey authentication routes are disabled', function () {
    expect(Route::has('two-factor.login'))->toBeFalse()
        ->and(Route::has('two-factor.enable'))->toBeFalse()
        ->and(Route::has('passkey.login'))->toBeFalse()
        ->and(Route::has('passkey.store'))->toBeFalse();
});
