<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jalankan migration.
     */
    public function up(): void
    {
        Schema::table('consumable_movements', function (Blueprint $table) {
            // Pastikan nama kolom lama benar-benar ada: "recieve"
            $table->renameColumn('reciever', 'receiver');
        });
    }

    /**
     * Rollback migration.
     */
    public function down(): void
    {
        Schema::table('consumable_movements', function (Blueprint $table) {
            $table->renameColumn('receiver', 'reciever');
        });
    }
};
