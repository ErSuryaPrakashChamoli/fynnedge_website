<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Enquiries and credit score checks store the campaign (UTM) tags their visit
 * arrived with, like journey_sessions and debt_applications already do, so
 * Lead Inbox, Lead Analytics and FynnOn LMS can credit every lead to its
 * campaign. Same names as those tables; 100 characters, the length
 * CampaignAttribution keeps.
 */
return new class extends Migration
{
    private const TABLES = ['contact_enquiries', 'credit_score_checks'];

    private const TAGS = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content'];

    public function up(): void
    {
        foreach (self::TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                foreach (self::TAGS as $tag) {
                    $table->string($tag, 100)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropColumn(self::TAGS);
            });
        }
    }
};
