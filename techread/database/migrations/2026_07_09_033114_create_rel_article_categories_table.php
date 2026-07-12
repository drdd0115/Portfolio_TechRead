<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('rel_article_categories', function (Blueprint $table) {
            $table->id();

            $table->foreignId('article_id')
                ->constrained('t_articles')
                ->cascadeOnDelete();

            $table->foreignId('category_id')
                ->constrained('m_categories')
                ->cascadeOnDelete();

            $table->timestampTz('created_at')->useCurrent();

            $table->unique(['article_id', 'category_id']);
            $table->index('article_id');
            $table->index('category_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rel_article_categories');
    }
};
