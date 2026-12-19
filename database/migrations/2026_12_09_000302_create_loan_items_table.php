<?php

use App\Enums\ReturnStatus;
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
        Schema::create('loan_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('loan_id')->constrained('loans')->cascadeOnDelete();
            $table->foreignId('copy_id')->constrained('book_copies')->restrictOnDelete();
            $table->date('due_date');
            $table->date('due_date_original');
            $table->string('adjust_note', 255)->nullable();
            $table->unsignedInteger('renew_count')->default(0);
            $table->date('returned_at')->nullable();
            $table->string('return_status', 20)->default(ReturnStatus::Dipinjam->value);

            $table->index(['due_date', 'return_status']);
            $table->index(['copy_id', 'return_status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loan_items');
    }
};
