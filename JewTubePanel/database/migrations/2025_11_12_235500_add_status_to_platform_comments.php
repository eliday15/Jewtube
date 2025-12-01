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
        Schema::table('platform_comments', function (Blueprint $table) {
            // Add status column (replaces boolean is_approved)
            $table->string('status', 20)->default('approved')->after('comment_text');

            // Add rejection reason for moderation
            $table->text('rejection_reason')->nullable()->after('status');

            // Add index for status queries
            $table->index('status');
        });

        // Migrate existing data: convert is_approved to status
        DB::statement("UPDATE platform_comments SET status = CASE WHEN is_approved = 1 THEN 'approved' ELSE 'underreview' END");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('platform_comments', function (Blueprint $table) {
            $table->dropColumn(['status', 'rejection_reason']);
        });
    }
};
