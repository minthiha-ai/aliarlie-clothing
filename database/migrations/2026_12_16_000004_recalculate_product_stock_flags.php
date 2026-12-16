<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Admins could set "in stock" by hand, so it drifted from the real quantities.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('instock')->default(false)->change();
        });

        $inStock = DB::table('product_variants')
            ->join('stocks', 'stocks.product_variant_id', '=', 'product_variants.id')
            ->where('product_variants.is_active', true)
            ->where('stocks.quantity', '>', 0)
            ->distinct()
            ->pluck('product_variants.product_id');

        DB::table('products')->whereIn('id', $inStock)->update(['instock' => true]);
        DB::table('products')->whereNotIn('id', $inStock)->update(['instock' => false]);
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('instock')->default(true)->change();
        });
    }
};
