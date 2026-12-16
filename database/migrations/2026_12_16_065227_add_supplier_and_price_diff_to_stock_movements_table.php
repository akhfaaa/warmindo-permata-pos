<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('stock_movements')) {
            Schema::table('stock_movements', function (Blueprint $table) {
                if (!Schema::hasColumn('stock_movements', 'supplier_id')) {
                    $table->foreignUuid('supplier_id')
                        ->nullable()
                        ->constrained('suppliers')
                        ->nullOnDelete();
                }
                if (!Schema::hasColumn('stock_movements', 'unit_cost')) {
                    $table->decimal('unit_cost', 12, 2)->nullable();
                }
                if (!Schema::hasColumn('stock_movements', 'previous_unit_cost')) {
                    $table->decimal('previous_unit_cost', 12, 2)->nullable();
                }
                if (!Schema::hasColumn('stock_movements', 'price_diff')) {
                    $table->decimal('price_diff', 12, 2)->default(0);
                }
                if (!Schema::hasColumn('stock_movements', 'total_cost')) {
                    $table->decimal('total_cost', 12, 2)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('stock_movements')) {
            Schema::table('stock_movements', function (Blueprint $table) {
                if (Schema::hasColumn('stock_movements', 'supplier_id')) {
                    $table->dropForeign(['supplier_id']);
                    $table->dropColumn('supplier_id');
                }
                foreach (['unit_cost', 'previous_unit_cost', 'price_diff', 'total_cost'] as $col) {
                    if (Schema::hasColumn('stock_movements', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
