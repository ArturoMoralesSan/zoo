<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Configuración del diploma de reconocimiento (una sola fila, DiplomaSetting::current()).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diploma_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('is_enabled')->default(true);
            // Nivel mínimo que da derecho al diploma (null = el nivel no cuenta).
            $table->foreignId('level_id')->nullable()->constrained('levels')->nullOnDelete();
            // Total donado mínimo en MXN (null = las donaciones no cuentan).
            $table->decimal('min_donation_amount', 10, 2)->nullable();
            $table->string('signer_name')->nullable();
            $table->string('signer_title')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diploma_settings');
    }
};
