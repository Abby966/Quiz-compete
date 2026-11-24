
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained()->cascadeOnDelete();

            $table->foreignId('competition_id')
                ->constrained()->cascadeOnDelete();

            $table->string('reference')->unique();
            $table->decimal('amount', 10, 2);

            $table->enum('method', ['telebirr'])->default('telebirr');

            $table->enum('status', [
                'pending', 'approved', 'rejected', 'revoked'
            ])->default('pending');

            $table->foreignId('approved_by')
                ->nullable()->constrained('users')->nullOnDelete();

            $table->timestamp('approved_at')->nullable();
            $table->text('admin_notes')->nullable();

            $table->timestamps();

            $table->index(['user_id', 'competition_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
