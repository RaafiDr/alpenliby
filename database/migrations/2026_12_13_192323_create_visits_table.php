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
        Schema::create('visits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('member_id')->nullable()->constrained('members')->nullOnDelete();
            $table->string('visitor_name', 100)->nullable();
            $table->timestamp('visited_at')->index();
            $table->string('purpose', 20)->default('baca');
            $table->string('method', 20)->default('qr');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();

            $table->index(['member_id', 'visited_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('visits');
    }
};
