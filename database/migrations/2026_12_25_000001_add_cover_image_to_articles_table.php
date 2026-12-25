<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cover images are optional: the column holds the path on the
     * public disk (e.g. covers/<hash>.jpg), never the file itself,
     * and stays null for articles without a cover.
     */
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->string('cover_image')->nullable()->after('excerpt');
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropColumn('cover_image');
        });
    }
};
