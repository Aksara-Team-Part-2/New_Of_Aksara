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
        Schema::create('class_schedules', function (Blueprint $table) {
            $table->unsignedInteger('id')->primary();
            $table->unsignedInteger('class_id');
            $table->enum('day', ['mon', 'tue', 'wed', 'thu', 'fri', 'sat']);
            $table->time('start_time');
            $table->time('end_time');
            $table->string('meeting_link', 150)->nullable();
            $table->timestamps();

            $table->foreign('class_id')->references('id')->on('classes')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('class_schedules');
    }
};
