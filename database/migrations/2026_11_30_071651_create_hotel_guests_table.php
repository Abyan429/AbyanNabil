<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hotel_guests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('full_name');
            $table->string('identity_type');
            $table->text('identity_number');
            $table->string('phone');
            $table->string('email')->nullable();
            $table->text('address');
            $table->string('nationality')->default('Indonesia');
            $table->string('emergency_contact_name');
            $table->string('emergency_contact_phone');
            $table->unsignedInteger('guest_count')->default(1);
            $table->text('notes')->nullable();
            $table->string('id_document_path')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['full_name', 'phone']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hotel_guests');
    }
};
