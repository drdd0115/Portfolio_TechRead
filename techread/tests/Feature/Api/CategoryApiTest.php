<?php

use App\Models\Category;
use App\Models\User;

// カテゴリ一覧は記事検索条件に使うため、認証済みユーザーだけ取得できる
it('requires authentication to list categories', function () {
    $this->getJson('/api/categories')
        ->assertUnauthorized();
});

// 登録済みカテゴリがAPIレスポンスに含まれることを確認する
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
