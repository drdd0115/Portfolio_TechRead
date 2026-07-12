<?php

use App\Models\Category;
use App\Models\User;

it('requires authentication to list categories', function () {
    $this->getJson('/api/categories')
        ->assertUnauthorized();
});

it('lists categories', function () {
    $user = User::factory()->create();

    Category::factory()->create(['name' => 'Laravel']);
    Category::factory()->create(['name' => 'React']);

    $this->actingAs($user)
        ->getJson('/api/categories')
        ->assertOk()
        ->assertJsonFragment(['name' => 'Laravel'])
        ->assertJsonFragment(['name' => 'React']);
});
