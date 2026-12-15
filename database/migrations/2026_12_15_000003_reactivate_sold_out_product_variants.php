<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Variants used to be deactivated automatically at zero stock and reactivated on restock.
     * is_active is now only set by admins, so undo the automatic deactivations; otherwise
     * these variants would stay hidden after a restock.
     */
    public function up(): void
    {
        DB::table('product_variants')
            ->whereIn('id', DB::table('stocks')->where('quantity', '<=', 0)->select('product_variant_id'))
            ->update(['is_active' => true]);
    }

    public function down(): void
    {
        //
    }
};
