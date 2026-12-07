<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * An optional button an editor can place in one corner of an article's
     * cover image, shown on the blog card and on the article page.
     */
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->string('image_button_label')->nullable();
            $table->string('image_button_label_hi', 500)->nullable();
            $table->string('image_button_url')->nullable();
            $table->string('image_button_position', 20)->default('bottom_right');
            $table->boolean('image_button_opens_new_tab')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropColumn([
                'image_button_label',
                'image_button_label_hi',
                'image_button_url',
                'image_button_position',
                'image_button_opens_new_tab',
            ]);
        });
    }
};
