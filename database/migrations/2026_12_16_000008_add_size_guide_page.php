<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * An empty draft. Product pages show a "Size guide" button once it is published.
     */
    public function up(): void
    {
        DB::table('pages')->insertOrIgnore([
            'title' => 'Size Guide',
            'slug' => 'size-guide',
            'body' => null,
            'is_published' => false,
            'sort_order' => 4,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('pages')->where('slug', 'size-guide')->whereNull('body')->delete();
    }
};
