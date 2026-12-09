<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Extra content sections (a heading and a rich body each) that an admin can
 * add below a credit score page's or calculator page's main content, with
 * their Hindi twin served by HasTranslations.
 */
return new class extends Migration
{
    /**
     * @var list<string>
     */
    private array $tables = ['credit_score_pages', 'calculator_pages'];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->json('sections')->nullable();
                $table->json('sections_hi')->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->dropColumn(['sections', 'sections_hi']);
            });
        }
    }
};
