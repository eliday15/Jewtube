<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLecturesTable extends Migration
{
    public function up()
    {
        Schema::create('lectures', function (Blueprint $table) {
            $table->id(); // primary key local
            $table->unsignedBigInteger('external_id')->unique(); // ID externo de TorahAnytime (como 365304)
            $table->string('title');
            $table->string('speaker_name_first')->nullable();
            $table->string('speaker_name_last')->nullable();
            $table->string('speaker_title')->nullable();
            $table->string('video_url')->nullable();
            $table->string('audio_url')->nullable();
            $table->string('thumbnail_url')->nullable();
            $table->string('slug')->nullable();
            $table->timestamp('date_recorded')->nullable();
            $table->timestamp('date_to_show')->nullable();
            $table->boolean('female')->default(false);
            $table->string('language_name')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('lectures');
    }
}
