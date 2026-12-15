<?php

namespace Tests\Feature;

use App\Mail\AppLoginCodeMail;
use App\Models\AppFeed;
use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AppApiTest extends TestCase
{
    use RefreshDatabase;

    private function subscriber(array $extra = []): Subscriber
    {
        return Subscriber::create([
            'name' => 'Ana', 'emails' => ['Ana.Perez@gmail.com', 'otra@example.com'], 'keywords' => ['cemento'],
            'regions' => ['CUSCO'], 'include_uniq' => true, 'job_keywords' => ['ingeniero'], 'paid_until' => today()->addDays(5),
            ...$extra,
        ]);
    }

    public function test_registered_email_gets_a_code_and_logs_in_with_it(): void
    {
        Mail::fake();
        $subscriber = $this->subscriber();

        $this->postJson('/api/app/login/code', ['email' => 'ana.perez@GMAIL.com'])->assertOk();

        $code = null;
        Mail::assertSent(AppLoginCodeMail::class, function (AppLoginCodeMail $mail) use (&$code) {
            $code = $mail->code;

            return $mail->hasTo('ana.perez@gmail.com');
        });

        $token = $this->postJson('/api/app/login/verify', ['email' => 'ana.perez@gmail.com', 'code' => $code])
            ->assertOk()
            ->assertJsonPath('account.name', 'Ana')
            ->assertJsonPath('account.active', true)
            ->json('token');

        $this->withToken($token)->getJson('/api/app/me')->assertOk()->assertJsonPath('account', null)->assertJsonPath('data.name', 'Ana');
        $this->assertSame(['app'], $subscriber->tokens()->first()->abilities);
    }

    public function test_unregistered_email_is_told_so_and_gets_no_mail(): void
    {
        Mail::fake();
        $this->subscriber();

        $this->postJson('/api/app/login/code', ['email' => 'nadie@gmail.com'])->assertNotFound();
        Mail::assertNothingSent();
    }

    public function test_wrong_code_fails_and_too_many_attempts_expire_it(): void
    {
        Mail::fake();
        $this->subscriber();
        $this->postJson('/api/app/login/code', ['email' => 'ana.perez@gmail.com'])->assertOk();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/app/login/verify', ['email' => 'ana.perez@gmail.com', 'code' => '000000'])->assertStatus(422);
        }
        $this->postJson('/api/app/login/verify', ['email' => 'ana.perez@gmail.com', 'code' => '000000'])
            ->assertStatus(422)->assertJsonPath('message', 'El código venció. Pide uno nuevo.');
    }

    public function test_google_login_checks_the_audience_and_the_registered_email(): void
    {
        config(['panel.app.google_client_ids' => ['web-client']]);
        $this->subscriber();
        Http::fake(['oauth2.googleapis.com/*' => Http::sequence()
            ->push(['aud' => 'otro', 'iss' => 'accounts.google.com', 'email' => 'ana.perez@gmail.com', 'email_verified' => 'true', 'exp' => time() + 60])
            ->push(['aud' => 'web-client', 'iss' => 'accounts.google.com', 'email' => 'ana.perez@gmail.com', 'email_verified' => 'true', 'exp' => time() + 60]),
        ]);

        $this->postJson('/api/app/login/google', ['id_token' => 'x'])->assertUnauthorized();
        $this->postJson('/api/app/login/google', ['id_token' => 'x'])->assertOk()->assertJsonStructure(['token']);
    }

    public function test_app_token_cannot_use_the_admin_or_bot_api(): void
    {
        Sanctum::actingAs($this->subscriber(), ['app']);

        $this->getJson('/api/subscribers')->assertForbidden();
        $this->getJson('/api/bot/profiles')->assertForbidden();
    }

    public function test_preferences_choose_purchases_or_jobs_and_never_the_uniq(): void
    {
        $subscriber = $this->subscriber();
        Sanctum::actingAs($subscriber, ['app']);

        $this->putJson('/api/app/preferences', [
            'purchases' => ['enabled' => true, 'entities' => ['UNIQ']],
            'jobs' => ['enabled' => false],
        ])->assertUnprocessable()->assertJsonValidationErrors('purchases.entities.0');

        $this->putJson('/api/app/preferences', ['purchases' => ['enabled' => false], 'jobs' => ['enabled' => false]])
            ->assertUnprocessable()->assertJsonValidationErrors('purchases.enabled');

        $this->putJson('/api/app/preferences', [
            'purchases' => ['enabled' => false],
            'jobs' => ['enabled' => true, 'keywords' => 'docente, ingeniero', 'regions' => ['cusco'], 'min_salary' => 2500],
        ])->assertOk()
            ->assertJsonPath('data.preferences.purchases.enabled', false)
            ->assertJsonPath('data.preferences.jobs.keywords', ['docente', 'ingeniero'])
            ->assertJsonPath('data.preferences.jobs.regions', ['CUSCO']);

        $this->assertTrue($subscriber->fresh()->send_now);
        $this->assertSame(['cemento'], $subscriber->fresh()->keywords); // apagadas, sus palabras se conservan

        // lo apagado no se le busca: ni compras ni la UNIQ que el administrador le había puesto
        Sanctum::actingAs(User::factory()->create(), ['bot']);
        $this->getJson('/api/bot/profiles')
            ->assertJsonMissingPath('data.0.palabras_clave')
            ->assertJsonMissingPath('data.0.entidades')
            ->assertJsonPath('data.0.empleo_palabras', 'docente,ingeniero')
            ->assertJsonPath('data.0.empleo_sueldo_min', '2500');
    }

    public function test_feed_has_what_the_bot_found_without_the_uniq(): void
    {
        $subscriber = $this->subscriber();
        Sanctum::actingAs(User::factory()->create(), ['bot']);
        $this->postJson('/api/bot/feed', [
            'nombre' => 'Ana', 'clave' => 'Ana', 'generado' => now()->toIso8601String(),
            'compras' => [
                ['id' => 'm-1', 'fuente' => 'SEACE', 'titulo' => 'Cemento', 'entidad' => 'MUNICIPALIDAD DE SANTA ANA'],
                ['id' => 'u-1', 'fuente' => 'UNIQ', 'titulo' => 'Laptops', 'entidad' => 'UNIQ'],
                ['id' => 'm-2', 'fuente' => 'SEACE', 'titulo' => 'Papel', 'entidad' => 'UNIVERSIDAD NACIONAL INTERCULTURAL DE QUILLABAMBA'],
            ],
            'empleos' => [['id' => 'e-1', 'fuente' => 'Empleos Perú', 'titulo' => 'Ingeniero civil', 'entidad' => 'ACME']],
        ])->assertOk();

        Sanctum::actingAs($subscriber, ['app']);
        $this->getJson('/api/app/feed')
            ->assertOk()
            ->assertJsonCount(1, 'purchases')
            ->assertJsonPath('purchases.0.id', 'm-1')
            ->assertJsonPath('jobs.0.id', 'e-1');

        $subscriber->update(['paid_until' => today()->subDay()]);
        $this->getJson('/api/app/feed')->assertStatus(402)->assertJsonPath('account.status', 'expired');

        $this->assertSame(1, AppFeed::count());
    }
}
