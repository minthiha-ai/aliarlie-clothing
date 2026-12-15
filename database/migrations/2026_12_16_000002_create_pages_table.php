<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->longText('body')->nullable();
            $table->boolean('is_published')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Drafts for the pages the footer used to link to; they appear once written and published.
        foreach (['privacy-policy' => 'Privacy Policy', 'terms-conditions' => 'Terms & Conditions', 'shipping-info' => 'Shipping Info'] as $slug => $title) {
            DB::table('pages')->insert([
                'title' => $title,
                'slug' => $slug,
                'sort_order' => DB::table('pages')->count() + 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
