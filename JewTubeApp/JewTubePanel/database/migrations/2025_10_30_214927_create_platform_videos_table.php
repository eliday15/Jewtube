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
        Schema::create('platform_videos', function (Blueprint $table) {
            // Primary Key
            $table->id();
            $table->string('firebase_id', 128)->unique()->comment('Original Firestore document ID');

            // Foreign Keys
            $table->foreignId('channel_id')->constrained('platform_channels')->onDelete('cascade')->onUpdate('cascade');
            $table->foreignId('category_id')->nullable()->constrained('categories')->onDelete('set null')->onUpdate('cascade');

            // Video Information
            $table->string('video_title', 500);
            $table->text('description')->nullable();

            // Media URLs
            $table->string('video_url', 512)->nullable()->comment('AWS S3/CloudFront URL');
            $table->string('audio_url', 512)->nullable()->comment('For audio-only content');
            $table->string('thumbnail_url', 512)->nullable();

            // Video Properties
            $table->integer('duration_ms')->nullable()->comment('Duration in milliseconds');
            $table->boolean('is_mp4')->default(true);
            $table->boolean('is_audio_only')->default(false);

            // Language & Category
            $table->string('language', 50)->default('English');

            // Visibility & Status
            $table->boolean('is_public')->default(true);
            $table->boolean('is_approved')->default(false);
            $table->boolean('is_deleted')->default(false);

            // Statistics
            $table->bigInteger('view_count')->default(0);
            $table->integer('like_count')->default(0);
            $table->integer('dislike_count')->default(0);
            $table->integer('comment_count')->default(0);

            // Random field for shuffling (Firebase compatibility)
            $table->integer('random_seed')->nullable();

            // Timestamps
            $table->timestamp('upload_time')->useCurrent();
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index('firebase_id');
            $table->index('channel_id');
            $table->index('category_id');
            $table->index('is_approved');
            $table->index('is_deleted');
            $table->index('upload_time');
            $table->index('view_count');
            $table->index(['channel_id', 'upload_time']);
            $table->index(['category_id', 'upload_time']);
            $table->index(['is_approved', 'is_deleted', 'upload_time']);
            $table->fullText(['video_title', 'description'], 'video_search');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('platform_videos');
    }
};
