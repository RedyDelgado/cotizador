<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** App móvil: qué quiere recibir cada suscriptor, códigos de ingreso por correo y lo último que encontró el bot. */
    public function up(): void
    {
        Schema::table('subscribers', function (Blueprint $table) {
            $table->boolean('wants_purchases')->default(true)->after('include_uniq'); // compras públicas (SEACE)
            $table->boolean('wants_jobs')->default(true)->after('job_min_salary');     // ofertas de empleo
        });

        Schema::create('app_login_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscriber_id')->constrained()->cascadeOnDelete();
            $table->string('email', 120);
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->index('email');
        });

        Schema::create('app_feeds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscriber_id')->unique()->constrained()->cascadeOnDelete();
            $table->timestamp('generated_at');
            $table->json('purchases');
            $table->json('jobs');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_feeds');
        Schema::dropIfExists('app_login_codes');
        Schema::table('subscribers', function (Blueprint $table) {
            $table->dropColumn(['wants_purchases', 'wants_jobs']);
        });
    }
};
