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
        Schema::create('platform_reports', function (Blueprint $table) {
            $table->id();
            $table->string('firebase_id')->unique()->nullable(); // For Firebase sync if needed
            $table->foreignId('reported_by_user_id')->constrained('platform_users')->onDelete('cascade');

            // Reported item (one of these will be filled)
            $table->foreignId('video_id')->nullable()->constrained('platform_videos')->onDelete('cascade');
            $table->foreignId('comment_id')->nullable()->constrained('platform_comments')->onDelete('cascade');
            $table->foreignId('channel_id')->nullable()->constrained('platform_channels')->onDelete('cascade');

            $table->enum('report_type', ['video', 'comment', 'channel', 'user'])->index();
            $table->string('reason'); // Report category (sexual content, violence, etc.)
            $table->text('description')->nullable(); // Additional details from reporter

            $table->enum('status', ['pending', 'under_review', 'resolved', 'dismissed'])->default('pending')->index();

            // Admin resolution
            $table->foreignId('resolved_by_user_id')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('resolved_at')->nullable();
            $table->text('admin_notes')->nullable();

            $table->timestamps();

            // Indexes for common queries
            $table->index(['status', 'created_at']);
            $table->index(['report_type', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('platform_reports');
    }
};
