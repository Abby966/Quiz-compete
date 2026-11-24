
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('winners', function (Blueprint $table) {
            $table->id();

            $table->foreignId('competition_id')
                ->constrained()->cascadeOnDelete();

            $table->foreignId('user_id')
                ->constrained()->cascadeOnDelete();

            $table->foreignId('quiz_attempt_id')
                ->constrained()->cascadeOnDelete();

            $table->unsignedInteger('position');
            $table->unsignedInteger('final_score');

            $table->string('prize_description')->nullable();
            $table->decimal('prize_value', 10, 2)->nullable();

            $table->timestamps();

            $table->unique(['competition_id', 'position']);
            $table->unique(['competition_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('winners');
    }
};
