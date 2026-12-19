<?php

use App\Enums\CopyCondition;
use App\Enums\CopyLocation;
use App\Enums\CopyStatus;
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
        Schema::create('book_copies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('book_id')->constrained('books')->cascadeOnDelete();
            $table->string('barcode', 40)->unique();
            $table->string('qr_token', 40)->unique();
            $table->timestamp('label_printed_at')->nullable();
            $table->foreignId('shelf_id')->nullable()->constrained('shelves')->nullOnDelete();
            $table->string('location', 20)->default(CopyLocation::DiRak->value)->index();
            $table->string('condition_', 20)->default(CopyCondition::Baik->value);
            $table->string('status', 20)->default(CopyStatus::Tersedia->value);
            $table->softDeletes();
            $table->timestamps();

            $table->index(['book_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('book_copies');
    }
};
