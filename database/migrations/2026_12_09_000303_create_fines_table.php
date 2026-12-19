<?php

use App\Enums\FineStatus;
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
        Schema::create('fines', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_item_id')->constrained('loan_items')->cascadeOnDelete();
            $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $table->unsignedInteger('late_days')->default(0);
            $table->decimal('rate_applied', 10, 2)->nullable();
            $table->date('due_date_ref')->nullable();
            $table->decimal('amount', 12, 2);
            $table->string('reason', 20);
            $table->string('status', 20)->default(FineStatus::BelumBayar->value);
            $table->timestamp('paid_at')->nullable();
            $table->string('note', 255)->nullable();

            $table->index(['member_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('fines');
    }
};
