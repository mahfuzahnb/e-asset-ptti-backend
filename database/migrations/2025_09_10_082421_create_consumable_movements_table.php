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
        Schema::create('consumable_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_consumable')->constrained('consumables')->cascadeOnDelete();
            $table->foreignId('id_purchase')->nullable()->constrained('purchases')->nullOnDelete();
            $table->foreignId('reciever')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('movement_type', ['in', 'out']);
            $table->integer('qty_before');
            $table->integer('qty_after');
            $table->decimal('value_before', 15, 2)->nullable();
            $table->decimal('value_after', 15, 2)->nullable();
            $table->decimal('value_per_unit_goods_before', 15, 2)->nullable();
            $table->decimal('value_per_unit_goods_after', 15, 2)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('consumable_movements');
    }
};
