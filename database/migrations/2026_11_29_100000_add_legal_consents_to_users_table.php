<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Declaración de edad, consentimientos opcionales y versión de los textos
 * legales aceptados al registrarse en la app. Las cuentas anteriores quedan
 * en null: no declararon nada.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('age_confirmed_at')->nullable();
            // null = rechazado; la fecha es cuando lo aceptó.
            $table->timestamp('marketing_consent_at')->nullable();
            $table->timestamp('statistics_consent_at')->nullable();
            $table->string('privacy_version', 20)->nullable();
            $table->string('terms_version', 20)->nullable();
            $table->timestamp('legal_accepted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'age_confirmed_at',
                'marketing_consent_at',
                'statistics_consent_at',
                'privacy_version',
                'terms_version',
                'legal_accepted_at',
            ]);
        });
    }
};
