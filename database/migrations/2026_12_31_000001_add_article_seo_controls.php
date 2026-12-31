<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('article_meta', function (Blueprint $table) {
            $table->string('language', 2)->nullable();
            $table->string('image_alt')->nullable();
            $table->boolean('noindex')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('article_meta', function (Blueprint $table) {
            $table->dropColumn(['language', 'image_alt', 'noindex']);
        });
    }
};
