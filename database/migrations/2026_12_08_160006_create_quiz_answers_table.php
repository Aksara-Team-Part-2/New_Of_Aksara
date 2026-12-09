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
        Schema::create('quiz_answers', function (Blueprint $table) {
            $table->unsignedInteger('id')->primary();
            $table->unsignedInteger('quiz_attempt_id');
            $table->unsignedInteger('quiz_question_id');
            $table->char('choice', 1);
            $table->timestamps();

            $table->unique(['quiz_attempt_id', 'quiz_question_id']);
            $table->foreign('quiz_attempt_id')->references('id')->on('quiz_attempts')->cascadeOnDelete();
            $table->foreign('quiz_question_id')->references('id')->on('quiz_questions')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quiz_answers');
    }
};
