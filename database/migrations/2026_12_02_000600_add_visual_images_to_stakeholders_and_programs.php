<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stakeholders', function (Blueprint $table) {
            $table->string('image_path')->nullable()->after('description');
        });

        Schema::table('programs', function (Blueprint $table) {
            $table->string('cover_image_path')->nullable()->after('poster_path');
        });
    }

    public function down(): void
    {
        Schema::table('programs', function (Blueprint $table) {
            $table->dropColumn('cover_image_path');
        });

        Schema::table('stakeholders', function (Blueprint $table) {
            $table->dropColumn('image_path');
        });
    }
};
