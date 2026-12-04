<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        /*
         * Metros entre el suelo y la base del modelo 3D (aves en vuelo).
         * 0 = apoyado en el suelo, como hasta ahora. No modifica el archivo.
         */
        Schema::table('cards', function (Blueprint $table) {
            $table->decimal('model_altitude', 5, 2)
                ->default(0)
                ->after('model_final_depth');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cards', function (Blueprint $table) {
            $table->dropColumn('model_altitude');
        });
    }
};
