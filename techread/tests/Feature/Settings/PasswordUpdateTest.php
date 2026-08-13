<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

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
