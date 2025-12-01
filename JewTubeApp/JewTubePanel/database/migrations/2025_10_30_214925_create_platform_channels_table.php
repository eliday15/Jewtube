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
        Schema::create('platform_channels', function (Blueprint $table) {
            // Primary Key
            $table->id();
            $table->string('firebase_id', 128)->unique()->comment('Original Firestore document ID');

            // Foreign Keys
            $table->foreignId('owner_id')->constrained('platform_users')->onDelete('cascade')->onUpdate('cascade');

            // Channel Information
            $table->string('channel_name', 200);
            $table->string('profile_url', 512)->nullable();
            $table->string('banner_url', 512)->nullable();
            $table->text('description')->nullable();

            // Statistics (Cached for performance)
            $table->integer('subscriber_count')->default(0);
            $table->integer('fake_subscribers')->default(0)->comment('For display purposes');
            $table->integer('video_count')->default(0);
            $table->bigInteger('total_views')->default(0);

            // Approval System
            $table->enum('status', ['pending', 'approved', 'rejected', 'suspended'])->default('pending');
            $table->json('rejection_reasons')->nullable()->comment('Array of rejection reasons');

            // Verification
            $table->boolean('is_verified')->default(false);

            // Timestamps
            $table->timestamps();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('recent_upload_time')->nullable();
            $table->softDeletes();

            // Indexes
            $table->index('firebase_id');
            $table->index('owner_id');
            $table->index('channel_name');
            $table->index('status');
            $table->index(['status', 'approved_at']);
            $table->index('recent_upload_time');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('platform_channels');
    }
};
