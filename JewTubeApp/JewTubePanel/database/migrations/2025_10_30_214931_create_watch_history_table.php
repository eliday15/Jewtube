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
        Schema::create('watch_history', function (Blueprint $table) {
            // Primary Key
            $table->id();

            // Foreign Keys
            $table->foreignId('user_id')->constrained('platform_users')->onDelete('cascade')->onUpdate('cascade');
            $table->foreignId('video_id')->constrained('platform_videos')->onDelete('cascade')->onUpdate('cascade');

            // Watch Information
            $table->integer('watch_duration_ms')->nullable()->comment('How long user watched (milliseconds)');
            $table->integer('video_position_ms')->nullable()->comment('Last playback position');
            $table->boolean('completed')->default(false);

            // Timestamps
            $table->timestamp('watched_at')->useCurrent();
            $table->timestamps();

            // Indexes
            $table->index('user_id');
            $table->index('video_id');
            $table->index(['user_id', 'watched_at']);
            $table->index('watched_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('watch_history');
    }
};
