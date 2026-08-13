<?php

use App\Models\Article;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

test('user can delete their account', function () {
    $user = User::factory()->create([
        'password' => Hash::make('password'),
    ]);

    $article = Article::factory()->create();

    $user->articles()->attach($article);
    Password::createToken($user);

    $this->assertDatabaseHas('password_reset_tokens', [
        'email' => $user->email,
    ]);

    $this->actingAs($user)
        ->deleteJson(
            route('api.user.destroy'),
            [
                'password' => 'password',
            ],
        )
        ->assertNoContent();

    $this->assertDatabaseMissing('password_reset_tokens', [
        'email' => $user->email,
    ]);

    $this->assertModelMissing($user);
    $this->assertModelExists($article);

    $this->assertDatabaseMissing('t_user_articles', [
        'user_id' => $user->id,
        'article_id' => $article->id,
    ]);

    $this->assertGuest();
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create([
        'password' => Hash::make('password'),
    ]);

    $this->actingAs($user)
        ->deleteJson(
            route('api.user.destroy'),
            [
                'password' => 'wrong-password',
            ],
        )
        ->assertUnprocessable()
        ->assertJsonValidationErrors('password');

    $this->assertModelExists($user);

    $this->assertAuthenticatedAs($user);
});

test('password is required to delete account', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->deleteJson(route('api.user.destroy'))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('password');

    $this->assertModelExists($user);
});

test('guest cannot delete account', function () {
    $this->deleteJson(
        route('api.user.destroy'),
        [
            'password' => 'password',
        ],
    )->assertUnauthorized();
});

test('account deletion attempts are rate limited', function () {
    $user = User::factory()->create([
        'password' => Hash::make('password'),
    ]);

    $allowedAttempts = 5;

    for ($attempt = 0; $attempt < $allowedAttempts; $attempt++) {
        $this->actingAs($user)
            ->deleteJson(
                route('api.user.destroy'),
                [
                    'password' => 'wrong-password',
                ],
            )
            ->assertUnprocessable();
    }

    $this->actingAs($user)
        ->deleteJson(
            route('api.user.destroy'),
            [
                'password' => 'wrong-password',
            ],
        )
        ->assertTooManyRequests();

    $this->assertModelExists($user);
    $this->assertAuthenticatedAs($user);
});
