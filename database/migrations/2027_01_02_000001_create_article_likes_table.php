<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Likes are a reader's public thumbs-up on an article: a
     * many-to-many between users and articles. Unlike bookmarks
     * (private), the count is shown to everyone, so the table is
     * named for the article side. The unique pair makes liking the
     * same article twice impossible at the database level, and
     * both sides cascade, so deleting a user or an article never
     * leaves orphan rows behind.
     */
    public function up(): void
    {
        Schema::create('article_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'article_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('article_likes');
    }
};
