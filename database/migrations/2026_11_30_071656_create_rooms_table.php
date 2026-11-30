<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table): void {
            $table->id();
            $table->string('room_number')->unique();
            $table->foreignId('room_type_id')->constrained();
            $table->unsignedInteger('floor')->nullable();
            $table->unsignedInteger('capacity')->default(2);
            $table->decimal('price_per_night', 12, 2);
            $table->text('description')->nullable();
            $table->string('status', 30)->default('available');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'room_type_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rooms');
    }
};
