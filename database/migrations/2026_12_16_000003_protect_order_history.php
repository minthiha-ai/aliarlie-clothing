<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->string('product_name')->nullable()->after('product_variant_id');
            $table->string('sku')->nullable()->after('product_name');
            $table->string('size')->nullable()->after('sku');
            $table->string('color')->nullable()->after('size');
        });

        DB::table('order_items')
            ->join('product_variants', 'product_variants.id', '=', 'order_items.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->select('order_items.id', 'products.name', 'product_variants.sku', 'product_variants.size', 'product_variants.color')
            ->orderBy('order_items.id')
            ->each(function (object $item): void {
                DB::table('order_items')->where('id', $item->id)->update([
                    'product_name' => $item->name,
                    'sku' => $item->sku,
                    'size' => $item->size,
                    'color' => $item->color,
                ]);
            });

        $this->setDeleteRule('order_items', 'product_variant_id', 'product_variants', 'restrict');
        $this->setDeleteRule('orders', 'customer_id', 'customers', 'restrict');
        $this->setDeleteRule('products', 'category_id', 'categories', 'restrict');
    }

    public function down(): void
    {
        $this->setDeleteRule('order_items', 'product_variant_id', 'product_variants', 'cascade');
        $this->setDeleteRule('orders', 'customer_id', 'customers', 'cascade');
        $this->setDeleteRule('products', 'category_id', 'categories', 'cascade');

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['product_name', 'sku', 'size', 'color']);
        });
    }

    private function setDeleteRule(string $table, string $column, string $references, string $rule): void
    {
        Schema::table($table, fn (Blueprint $blueprint) => $blueprint->dropForeign([$column]));
        Schema::table($table, fn (Blueprint $blueprint) => $blueprint->foreign($column)->references('id')->on($references)->onDelete($rule));
    }
};
