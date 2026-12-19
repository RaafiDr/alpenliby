<?php

use App\Enums\MemberStatus;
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
        Schema::create('members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('member_code', 30)->unique();
            $table->string('qr_token', 40)->unique();
            $table->foreignId('member_type_id')->constrained('member_types')->restrictOnDelete();
            $table->string('name', 100)->index();
            $table->string('id_number', 30)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('phone', 20)->nullable();
            $table->text('address')->nullable();
            $table->string('photo_url', 255)->nullable();
            $table->date('joined_at');
            $table->date('expired_at');
            $table->string('status', 20)->default(MemberStatus::Aktif->value)->index();
            $table->date('suspended_until')->nullable();
            $table->boolean('is_group')->default(false);
            $table->string('contact_person', 100)->nullable();
            $table->string('class_name', 50)->nullable();
            $table->string('academic_year', 9)->nullable();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('members');
    }
};
