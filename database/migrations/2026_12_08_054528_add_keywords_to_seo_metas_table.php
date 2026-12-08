<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Comma-separated meta keywords for any SEO-able record or Page SEO row.
     *
     * No `_hi` twin: the tag is read only by crawlers, which never send the
     * Hindi locale cookie, so they always receive the English page.
     */
    public function up(): void
    {
        Schema::table('seo_metas', function (Blueprint $table) {
            $table->text('keywords')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('seo_metas', function (Blueprint $table) {
            $table->dropColumn('keywords');
        });
    }
};
