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
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('user_id'); // Firebase UID
            $table->string('type'); // comment_approved, new_video, etc.
            $table->text('message');
            $table->string('comment_id')->nullable();
            $table->string('video_id')->nullable();
            $table->string('video_title')->nullable();
            $table->boolean('read')->default(false);
            $table->timestamps();

            $table->index('user_id');
            $table->index(['user_id', 'read']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
