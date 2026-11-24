<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('competition_questions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('competition_id')
                ->constrained()->cascadeOnDelete();

            $table->foreignId('question_id')
                ->constrained()->cascadeOnDelete();

            $table->unsignedInteger('points')->default(1);
            $table->unsignedInteger('position')->default(1);

            $table->timestamps();

            $table->unique(['competition_id', 'question_id']);
            $table->unique(['competition_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('competition_questions');
    }
};
