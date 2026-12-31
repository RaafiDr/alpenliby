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
        Schema::table('books', function (Blueprint $table): void {
            $table->string('inventory_number', 50)->nullable()->index()->after('id');
            $table->date('entry_date')->nullable()->after('inventory_number');
            $table->string('publish_city', 100)->nullable()->after('author');
            $table->string('source', 100)->nullable()->after('call_number');
            $table->string('entry_month', 30)->nullable()->after('price');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('books', function (Blueprint $table): void {
            $table->dropColumn([
                'inventory_number',
                'entry_date',
                'publish_city',
                'source',
                'entry_month',
            ]);
        });
    }
};
