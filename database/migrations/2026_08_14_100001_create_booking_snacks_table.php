<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_snacks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('snack_id')->constrained()->cascadeOnDelete();
            $table->string('snack_name');
            $table->unsignedBigInteger('price_at_purchase');
            $table->unsignedInteger('quantity')->default(1);
            $table->timestamps();

            $table->unique(['booking_id', 'snack_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_snacks');
    }
};
