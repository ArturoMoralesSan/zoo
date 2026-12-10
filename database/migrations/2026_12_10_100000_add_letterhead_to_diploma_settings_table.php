<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Membrete del diploma: imagen (PNG o JPG) en el disco público que reemplaza
 * la franja verde con el logo en la parte superior del PDF.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('diploma_settings', function (Blueprint $table) {
            $table->string('letterhead_path')->nullable()->after('signer_title');
        });
    }

    public function down(): void
    {
        Schema::table('diploma_settings', function (Blueprint $table) {
            $table->dropColumn('letterhead_path');
        });
    }
};
