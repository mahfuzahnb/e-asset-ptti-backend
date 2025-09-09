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
            $table->decimal('unit_price', 15, 2)->nullable()->after('price');
            $table->string('po_number')->nullable()->after('method')->comment('Required when method is pengadaan');
            $table->string('invoice_number')->nullable()->after('po_number')->comment('Required when method is non-pengadaan');
            $table->date('warranty_date')->nullable()->after('invoice_number');
            $table->text('notes')->nullable()->after('warranty_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchases', function (Blueprint $table) {
            $table->dropColumn([
                'unit_price',
                'po_number',
                'invoice_number',
                'warranty_date',
                'notes',
            ]);
        });
    }
};
