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
        Schema::create('t_articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_id')
                ->constrained('m_article_sources')
                ->cascadeOnDelete();

            $table->string('title');
            $table->text('summary')->nullable();
            $table->string('url', 2048)->unique();
            $table->timestampTz('published_at')->nullable();
            $table->timestampTz('fetched_at')->useCurrent();

            $table->timestamps();

            $table->index('source_id');
            $table->index('published_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('t_articles');
    }
};
