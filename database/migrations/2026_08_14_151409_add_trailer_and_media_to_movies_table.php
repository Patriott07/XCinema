<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tambah kolom media film: trailer (YouTube), jenis proyeksi, dan harga dasar.
     */
    public function up(): void
    {
        Schema::table('movies', function (Blueprint $table) {
            $table->string('trailer_url')->nullable()->after('poster_url');
            $table->string('projection_type')->default('2D')->after('duration_minutes');
            $table->unsignedBigInteger('base_price')->nullable()->after('projection_type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('movies', function (Blueprint $table) {
            $table->dropColumn(['trailer_url', 'projection_type', 'base_price']);
        });
    }
};
