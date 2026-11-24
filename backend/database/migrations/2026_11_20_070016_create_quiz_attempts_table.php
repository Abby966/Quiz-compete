
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quiz_attempts', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()->cascadeOnDelete();

            $table->foreignId('competition_id')
                ->constrained()->cascadeOnDelete();

            $table->unsignedInteger('attempt_number')->default(1);

            $table->boolean('is_official')->default(false);

            $table->enum('status', [
                'in_progress', 'completed', 'expired'
            ])->default('in_progress');

            $table->unsignedInteger('score')->default(0);
            $table->unsignedInteger('correct_answers')->default(0);
            $table->unsignedInteger('wrong_answers')->default(0);
            $table->unsignedInteger('unanswered')->default(0);

            $table->timestamp('started_at')->nullable();
            $table->timestamp('submitted_at')->nullable();

            $table->unsignedInteger('duration_seconds')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'competition_id']);
            $table->index(['competition_id', 'is_official', 'score']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_attempts');
    }
};
