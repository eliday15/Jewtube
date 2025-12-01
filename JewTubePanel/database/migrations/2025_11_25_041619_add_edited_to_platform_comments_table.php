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
            $table->boolean('edited')->default(false)->after('comment_text');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('platform_comments', function (Blueprint $table) {
            $table->dropColumn('edited');
        });
    }
};
