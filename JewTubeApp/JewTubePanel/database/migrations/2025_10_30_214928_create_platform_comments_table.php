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
        Schema::create('platform_comments', function (Blueprint $table) {
            // Primary Key
            $table->id();
            $table->string('firebase_id', 128)->unique()->comment('Original Firestore document ID');

            // Foreign Keys
            $table->foreignId('video_id')->constrained('platform_videos')->onDelete('cascade')->onUpdate('cascade');
            $table->foreignId('user_id')->constrained('platform_users')->onDelete('cascade')->onUpdate('cascade');
            $table->foreignId('parent_id')->nullable()->constrained('platform_comments')->onDelete('cascade')->comment('For nested replies');

            // Comment Content
            $table->text('comment_text');

            // Statistics
            $table->integer('like_count')->default(0);
            $table->integer('dislike_count')->default(0);

            // Approval System (for moderation)
            $table->boolean('is_approved')->default(true);

            // Timestamps
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index('firebase_id');
            $table->index('video_id');
            $table->index('user_id');
            $table->index('parent_id');
            $table->index(['video_id', 'created_at']);
            $table->index('is_approved');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('platform_comments');
    }
};
