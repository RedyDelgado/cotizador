<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Límites por suscriptor (el administrador puede marcar a alguien «sin límites»), uso de la app y avisos push:
     * los celulares donde entró cada suscriptor y lo que ya se le avisó.
     */
    public function up(): void
    {
        Schema::table('subscribers', function (Blueprint $table) {
            $table->boolean('unlimited')->default(false)->after('paused');
            $table->timestamp('app_seen_at')->nullable()->after('unlimited');
        });

        Schema::create('app_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscriber_id')->constrained()->cascadeOnDelete();
            $table->string('token', 255)->unique();
            $table->string('platform', 20)->default('android');
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });

        Schema::table('app_feeds', function (Blueprint $table) {
            $table->json('notified')->nullable()->after('jobs');
        });

        // quien ya sigue más de lo que permiten los límites queda «sin límites» (no se le quita nada)
        $columns = ['keywords', 'regions', 'entities', 'job_keywords', 'job_regions'];
        foreach (DB::table('subscribers')->get(['id', ...$columns]) as $row) {
            foreach ($columns as $column) {
                if (count(json_decode($row->{$column} ?? '[]', true) ?: []) > config('panel.limits.'.$column)) {
                    DB::table('subscribers')->where('id', $row->id)->update(['unlimited' => true]);
                    break;
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('app_feeds', function (Blueprint $table) {
            $table->dropColumn('notified');
        });
        Schema::dropIfExists('app_devices');
        Schema::table('subscribers', function (Blueprint $table) {
            $table->dropColumn(['unlimited', 'app_seen_at']);
        });
    }
};
