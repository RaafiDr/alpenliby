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
        Schema::create('member_types', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 50);
            $table->unsignedInteger('max_loans');
            $table->unsignedInteger('loan_days');
            $table->unsignedInteger('max_renewals')->default(1);
            $table->decimal('fine_per_day', 10, 2);
            $table->unsignedInteger('membership_months')->default(12);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('member_types');
    }
};
