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
        Schema::create('consumables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_item')->constrained('items')->cascadeOnDelete();
            $table->foreignId('id_unit')->constrained('units')->cascadeOnDelete();
            $table->integer('qty')->default(0);
            $table->decimal('value', 15, 2)->nullable();
            $table->decimal('value_per_unit_goods', 15, 2)->nullable();
            $table->foreignId('last_update_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('Managed_by')->nullable()->constrained('departments')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('consumables');
    }
};
