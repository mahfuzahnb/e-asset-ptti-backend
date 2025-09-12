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
        Schema::table('purchases', function (Blueprint $table) {
            // Hapus kolom lama
            $table->dropColumn('price');
        });

        Schema::table('purchases', function (Blueprint $table) {
            // Tambahkan kolom baru total_price
            $table->decimal('total_price', 15, 2)->default(0)->after('quantity');
        });
    }

    public function down(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            // Rollback ke kolom lama price
            $table->dropColumn('total_price');
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->decimal('price', 10, 2)->default(0)->after('quantity');
        });
    }
};
