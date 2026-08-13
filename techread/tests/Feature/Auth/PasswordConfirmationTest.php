<?php

use App\Models\User;

test('confirm password screen can be rendered', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('password.confirm'))
        ->assertOk()
        ->assertViewIs('app');
});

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

test('guest cannot confirm a password', function () {
    $this->postJson(route('password.confirm.store'), [
        'password' => 'password',
    ])->assertUnauthorized();
});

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
