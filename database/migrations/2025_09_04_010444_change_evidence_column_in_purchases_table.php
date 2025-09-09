<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropColumn('evidence');   // hapus kolom lama
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->json('evidence')->nullable(); // buat ulang sebagai JSON
        });
    }

    public function down(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropColumn('evidence');   // hapus kolom json
        });

        Schema::table('purchases', function (Blueprint $table) {
            $table->string('evidence')->nullable(); // balikin ke string
        });
    }
};
