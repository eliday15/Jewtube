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
        Schema::create('subscriptions', function (Blueprint $table) {
            // Primary Key
            $table->id();

            // Foreign Keys (Junction Table)
            $table->foreignId('user_id')->constrained('platform_users')->onDelete('cascade')->onUpdate('cascade');
            $table->foreignId('channel_id')->constrained('platform_channels')->onDelete('cascade')->onUpdate('cascade');

            // Notification Preferences
            $table->boolean('notifications_enabled')->default(true);

            // Timestamps
            $table->timestamp('subscribed_at')->useCurrent();
            $table->timestamps();

            // Unique Constraint - prevent duplicate subscriptions
            $table->unique(['user_id', 'channel_id']);

            // Indexes
            $table->index('user_id');
            $table->index('channel_id');
            $table->index('subscribed_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
