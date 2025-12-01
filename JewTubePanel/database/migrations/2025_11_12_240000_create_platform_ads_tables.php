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
        // Platform Ads table
        Schema::create('platform_ads', function (Blueprint $table) {
            // Primary Key
            $table->id();
            $table->string('firebase_id', 128)->unique()->comment('Original Firestore document ID');

            // Ad Content
            $table->string('title', 255);
            $table->string('image_url', 512)->nullable()->comment('AWS S3 URL for image ads');
            $table->string('video_url', 512)->nullable()->comment('AWS S3 URL for video ads');
            $table->boolean('is_video')->default(false)->comment('True if video ad, false if image ad');

            // Ad Behavior
            $table->string('link_url', 512)->nullable()->comment('URL to open when ad is clicked');
            $table->enum('ad_type', ['whatsapp', 'instagram', 'jewtube', 'browser'])->default('browser');

            // Admin/Moderation
            $table->foreignId('created_by')->nullable()->constrained('platform_users')->onDelete('set null')->comment('Admin user who created this ad');
            $table->boolean('is_active')->default(true)->comment('Whether ad is currently shown');
            $table->boolean('is_approved')->default(true)->comment('Admin approval status');

            // Statistics (denormalized for performance)
            $table->bigInteger('impression_count')->default(0)->comment('How many times ad was shown');
            $table->bigInteger('click_count')->default(0)->comment('How many times ad was clicked');
            $table->decimal('click_through_rate', 5, 2)->default(0)->comment('CTR percentage');

            // Scheduling (optional)
            $table->timestamp('start_date')->nullable()->comment('When ad should start showing');
            $table->timestamp('end_date')->nullable()->comment('When ad should stop showing');

            // Timestamps
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index('firebase_id');
            $table->index('is_active');
            $table->index('is_video');
            $table->index('ad_type');
            $table->index(['is_active', 'is_video', 'created_at']);
            $table->index('created_at');
            $table->index('impression_count');
            $table->index('click_count');
        });

        // Platform Ad Statistics table (for detailed analytics)
        Schema::create('platform_ad_statistics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ad_id')->constrained('platform_ads')->onDelete('cascade');
            $table->foreignId('user_id')->nullable()->constrained('platform_users')->onDelete('set null')->comment('User who interacted (if logged in)');

            // Event
            $table->enum('event_type', ['impression', 'click'])->comment('Type of interaction');
            $table->timestamp('event_time')->useCurrent();

            // Context
            $table->string('user_agent', 512)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('device_type', 50)->nullable()->comment('mobile, tablet, desktop');
            $table->string('platform', 50)->nullable()->comment('ios, android, web');

            // Timestamps
            $table->timestamps();

            // Indexes
            $table->index('ad_id');
            $table->index('user_id');
            $table->index('event_type');
            $table->index('event_time');
            $table->index(['ad_id', 'event_type', 'event_time']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('platform_ad_statistics');
        Schema::dropIfExists('platform_ads');
    }
};
