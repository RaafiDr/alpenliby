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
        Schema::create('book_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('copy_id')->constrained('book_copies')->cascadeOnDelete();
            $table->timestamp('moved_at')->useCurrent();
            $table->string('movement_type', 30)->index();
            $table->foreignId('from_shelf_id')->nullable()->constrained('shelves')->nullOnDelete();
            $table->foreignId('to_shelf_id')->nullable()->constrained('shelves')->nullOnDelete();
            $table->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete();
            $table->unsignedBigInteger('loan_item_id')->nullable()->index();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('note', 255)->nullable();

            $table->index(['copy_id', 'moved_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('book_movements');
    }
};
