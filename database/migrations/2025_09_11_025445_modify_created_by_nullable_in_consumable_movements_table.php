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
        Schema::table('consumable_movements', function (Blueprint $table) {
            // drop FK lama dulu
            $table->dropForeign(['created_by']);
        });

        Schema::table('consumable_movements', function (Blueprint $table) {
            // ubah kolom jadi nullable
            $table->foreignId('created_by')->nullable()->change();
            // tambah lagi FK ke users
            $table->foreign('created_by')->references('id')->on('users')->cascadeOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('consumable_movements', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
        });

        Schema::table('consumable_movements', function (Blueprint $table) {
            $table->foreignId('created_by')->nullable(false)->change();
            $table->foreign('created_by')->references('id')->on('users')->cascadeOnDelete();
        });
    }
};
