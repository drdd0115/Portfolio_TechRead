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
        Schema::create('t_user_articles', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->foreignId('article_id')
                ->constrained('t_articles')
                ->cascadeOnDelete();

            $table->text('memo')->nullable();
            $table->boolean('is_favorite')->default(false);
            $table->string('status', 20)->default('unselected');
            $table->string('read_status', 10)->default('unread');
            $table->timestampTz('decided_at')->nullable();
            $table->timestampTz('read_at')->nullable();

            $table->timestamps();

            $table->unique(['user_id', 'article_id']);
            $table->index(['user_id', 'status']);
            $table->index(['user_id', 'is_favorite']);
            $table->index(['user_id', 'read_status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('t_user_articles');
    }
};
