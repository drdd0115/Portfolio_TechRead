<?php

use App\Models\User;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertViewIs('app');
});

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

test('guest cannot update profile information', function () {
    $this->putJson(
        route('user-profile-information.update'),
        [
            'name' => 'Test User',
            'email' => 'test@example.com',
        ],
    )->assertUnauthorized();
});

test('guest cannot retrieve authenticated user information', function () {
    $this->getJson(route('api.user.show'))
        ->assertUnauthorized();
});
