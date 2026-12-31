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
        Schema::table('visits', function (Blueprint $table): void {
            $table->string('guest_institution', 150)->nullable()->after('visitor_name');
            $table->string('guest_position', 100)->nullable()->after('guest_institution');
            $table->string('purpose_note', 255)->nullable()->after('purpose');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('visits', function (Blueprint $table): void {
            $table->dropColumn(['guest_institution', 'guest_position', 'purpose_note']);
        });
    }
};
