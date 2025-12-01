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
        Schema::create('platform_users', function (Blueprint $table) {
            // Primary Key
            $table->id();
            $table->string('firebase_uid', 128)->unique()->comment('Original Firebase UID');

            // Authentication
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();

            // Profile Information
            $table->string('first_name', 100)->nullable();
            $table->string('last_name', 100)->nullable();
            $table->string('display_name', 200)->nullable();
            $table->string('photo_url', 512)->nullable();
            $table->text('bio')->nullable();

            // Preferences
            $table->string('language', 10)->default('en');
            $table->string('theme', 20)->default('light');

            // Notification Settings
            $table->boolean('email_notifications')->default(true);
            $table->boolean('subscribe_notifications')->default(true);
            $table->boolean('comment_notifications')->default(true);

            // Privacy Settings
            $table->boolean('show_subscriptions')->default(true);
            $table->boolean('show_watch_history')->default(false);

            // Admin & Roles
            $table->boolean('is_admin')->default(false);

            // Payments (Stripe)
            $table->string('stripe_id')->unique()->nullable();
            $table->integer('coins')->default(0);

            // Timestamps
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index('email');
            $table->index('firebase_uid');
            $table->index('display_name');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('platform_users');
    }
};
