<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('competitions', function (Blueprint $table) {
            $table->foreignId('category_id')
                ->nullable()
                ->constrained('categories')
                ->nullOnDelete();

            $table->string('title')->nullable();
            $table->text('description')->nullable();

            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();

            $table->unsignedInteger('duration_minutes')->default(30);
            $table->unsignedInteger('total_questions')->default(10);

            $table->decimal('entry_fee', 10, 2)->default(0);

            $table->string('status')->default('draft');
        });
    }

    public function down(): void
    {
        Schema::table('competitions', function (Blueprint $table) {
            $table->dropForeign(['category_id']);

            $table->dropColumn([
                'category_id',
                'title',
                'description',
                'starts_at',
                'ends_at',
                'duration_minutes',
                'total_questions',
                'entry_fee',
                'status',
            ]);
        });
    }
};
