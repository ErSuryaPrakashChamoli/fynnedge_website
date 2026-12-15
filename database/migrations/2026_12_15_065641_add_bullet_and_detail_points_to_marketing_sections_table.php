<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Two lists an admin can edit on a marketing section, with their Hindi twins
 * served by HasTranslations: short ✓ bullet points (a list of strings) and
 * numbered points with a title and a detail line. The homepage Debt
 * Consolidation feature is the first placement that shows them.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('marketing_sections', function (Blueprint $table) {
            $table->json('bullet_points')->nullable();
            $table->json('bullet_points_hi')->nullable();
            $table->json('detail_points')->nullable();
            $table->json('detail_points_hi')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('marketing_sections', function (Blueprint $table) {
            $table->dropColumn(['bullet_points', 'bullet_points_hi', 'detail_points', 'detail_points_hi']);
        });
    }
};
