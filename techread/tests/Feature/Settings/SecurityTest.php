<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

test('security settings page can be rendered', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('security.edit'))
        ->assertOk()
        ->assertViewIs('app');
});

test('guest cannot view security settings page', function () {
    $this->get(route('security.edit'))
        ->assertRedirect(route('login'));
});

test('deferred settings routes are disabled', function () {
    expect(Route::has('appearance.edit'))->toBeFalse()
        ->and(Route::has('well-known.passkeys'))->toBeFalse();
});
