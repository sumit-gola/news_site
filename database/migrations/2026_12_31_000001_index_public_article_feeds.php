<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->index(['status', 'deleted_at', 'published_at'], 'articles_public_latest');
            $table->index(['status', 'deleted_at', 'views', 'published_at'], 'articles_public_trending');
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropIndex('articles_public_trending');
            $table->dropIndex('articles_public_latest');
        });
    }
};
