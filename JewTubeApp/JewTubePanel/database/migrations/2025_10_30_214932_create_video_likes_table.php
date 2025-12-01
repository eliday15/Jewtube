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
        Schema::create('video_likes', function (Blueprint $table) {
            // Primary Key
            $table->id();

            // Foreign Keys
            $table->foreignId('user_id')->constrained('platform_users')->onDelete('cascade')->onUpdate('cascade');
            $table->foreignId('video_id')->constrained('platform_videos')->onDelete('cascade')->onUpdate('cascade');

            // Like/Dislike Type
            $table->enum('like_type', ['like', 'dislike']);

            // Timestamps
            $table->timestamps();

            // Unique Constraint - user can only like/dislike once
            $table->unique(['user_id', 'video_id']);

            // Indexes
            $table->index('user_id');
            $table->index('video_id');
            $table->index('like_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('video_likes');
    }
};
