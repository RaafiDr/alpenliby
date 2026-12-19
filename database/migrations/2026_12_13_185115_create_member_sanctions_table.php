<?php

use App\Enums\SanctionStatus;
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
        Schema::create('member_sanctions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->restrictOnDelete();
            $table->string('type', 20);
            $table->string('reason', 255);
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->boolean('auto_generated')->default(true);
            $table->string('status', 20)->default(SanctionStatus::Aktif->value)->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['member_id', 'status']);
            $table->index(['type', 'start_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('member_sanctions');
    }
};
