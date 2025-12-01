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
        Schema::table('platform_videos', function (Blueprint $table) {
            $table->boolean('has_valid_file')->default(false)->after('is_deleted');
            $table->index('has_valid_file');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('platform_videos', function (Blueprint $table) {
            $table->dropIndex(['has_valid_file']);
            $table->dropColumn('has_valid_file');
        });
    }
};
