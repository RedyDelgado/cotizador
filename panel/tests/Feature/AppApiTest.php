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

    public function test_review_account_uses_its_fixed_code_and_only_for_its_email(): void
    {
        Mail::fake();
        config(['panel.app.review' => ['email' => 'Revision@neoestado.com', 'code' => '246810']]);
        $this->subscriber(['emails' => ['revision@neoestado.com']]);
        $this->subscriber(['name' => 'Beto', 'emails' => ['beto@gmail.com']]);

        $this->postJson('/api/app/login/code', ['email' => 'revision@neoestado.com'])->assertOk();
        $this->postJson('/api/app/login/verify', ['email' => 'revision@neoestado.com', 'code' => '246810'])
            ->assertOk()->assertJsonPath('account.name', 'Ana');

        $this->postJson('/api/app/login/code', ['email' => 'beto@gmail.com'])->assertOk();
        $this->postJson('/api/app/login/verify', ['email' => 'beto@gmail.com', 'code' => '246810'])->assertStatus(422);
        Mail::assertSent(AppLoginCodeMail::class, 1); // solo a Beto: la cuenta de revisión no recibe correo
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

    public function test_preferences_choose_purchases_or_jobs_and_the_uniq_only_with_its_switch(): void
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

    public function test_subscriber_can_choose_the_uniq_and_stays_within_the_limits(): void
    {
        $subscriber = $this->subscriber(['include_uniq' => false]);
        Sanctum::actingAs($subscriber, ['app']);

        $this->putJson('/api/app/preferences', ['purchases' => ['enabled' => true, 'uniq' => true], 'jobs' => ['enabled' => false]])
            ->assertOk()->assertJsonPath('data.preferences.purchases.uniq', true)->assertJsonPath('data.limits.regions', 3);
        $this->assertTrue($subscriber->fresh()->include_uniq);

        $this->putJson('/api/app/preferences', [
            'purchases' => ['enabled' => true, 'regions' => ['CUSCO', 'PUNO', 'LIMA', 'PIURA']], 'jobs' => ['enabled' => false],
        ])->assertUnprocessable()->assertJsonValidationErrors(['purchases.regions' => 'Puedes seguir hasta 3 regiones.']);

        $subscriber->update(['unlimited' => true]); // solo el administrador lo marca
        $this->putJson('/api/app/preferences', [
            'purchases' => ['enabled' => true, 'regions' => ['CUSCO', 'PUNO', 'LIMA', 'PIURA'], 'unlimited' => false], 'jobs' => ['enabled' => false],
            'unlimited' => false,
        ])->assertOk()->assertJsonPath('data.unlimited', true)->assertJsonPath('data.limits.regions', null);
        $this->assertTrue($subscriber->fresh()->unlimited);
    }

    public function test_feed_shows_the_uniq_only_to_who_chose_it(): void
    {
        $subscriber = $this->subscriber(['include_uniq' => false]);
        $post = fn () => $this->postJson('/api/bot/feed', [
            'nombre' => 'Ana', 'clave' => 'Ana', 'generado' => now()->toIso8601String(),
            'compras' => [
                ['id' => 'm-1', 'fuente' => 'SEACE', 'titulo' => 'Cemento', 'entidad' => 'MUNICIPALIDAD DE SANTA ANA'],
                ['id' => 'u-1', 'fuente' => 'UNIQ', 'titulo' => 'Laptops', 'entidad' => 'UNIQ'],
                ['id' => 'm-2', 'fuente' => 'SEACE', 'titulo' => 'Papel', 'entidad' => 'UNIVERSIDAD NACIONAL INTERCULTURAL DE QUILLABAMBA'],
            ],
            'empleos' => [['id' => 'e-1', 'fuente' => 'Empleos Perú', 'titulo' => 'Ingeniero civil', 'entidad' => 'ACME']],
        ])->assertOk();
        Sanctum::actingAs(User::factory()->create(), ['bot']);
        $post();

        Sanctum::actingAs($subscriber, ['app']);
        $this->getJson('/api/app/feed')
            ->assertOk()
            ->assertJsonCount(1, 'purchases')
            ->assertJsonPath('purchases.0.id', 'm-1')
            ->assertJsonPath('jobs.0.id', 'e-1');
        $this->assertNotNull($subscriber->fresh()->app_seen_at);

        $subscriber->update(['include_uniq' => true]);
        Sanctum::actingAs(User::factory()->create(), ['bot']);
        $post();
        Sanctum::actingAs($subscriber->fresh(), ['app']);
        $this->getJson('/api/app/feed')->assertOk()->assertJsonCount(3, 'purchases');

        $subscriber->update(['paid_until' => today()->subDay()]);
        Sanctum::actingAs($subscriber->fresh(), ['app']);
        $this->getJson('/api/app/feed')->assertStatus(402)->assertJsonPath('account.status', 'expired');

        $this->assertSame(1, AppFeed::count());
    }

    public function test_new_items_are_pushed_once_to_the_registered_phones(): void
    {
        $pem = file_get_contents(base_path('tests/Fixtures/fcm-prueba.pem')); // clave de prueba, no sirve en Firebase
        $credentials = storage_path('framework/testing/fcm-test.json');
        @mkdir(dirname($credentials), 0775, true);
        file_put_contents($credentials, json_encode(['project_id' => 'neo', 'client_email' => 'bot@neo.iam', 'private_key' => $pem]));
        config(['panel.fcm.credentials' => $credentials]);
        Http::fake([
            'oauth2.googleapis.com/*' => Http::response(['access_token' => 'ya29.x']),
            'fcm.googleapis.com/*' => Http::sequence()->push(['name' => 'ok'])->push(['name' => 'ok'])
                ->push(['error' => ['status' => 'NOT_FOUND', 'details' => [['errorCode' => 'UNREGISTERED']]]], 404),
        ]);

        $subscriber = $this->subscriber();
        Sanctum::actingAs($subscriber, ['app']);
        $this->postJson('/api/app/device', ['token' => 'tok-1'])->assertOk()->assertJsonPath('push', true);

        Sanctum::actingAs(User::factory()->create(), ['bot']);
        $feed = fn (array $compras) => $this->postJson('/api/bot/feed', ['nombre' => 'Ana', 'clave' => 'Ana', 'compras' => $compras, 'empleos' => []]);
        $feed([['id' => 'm-1', 'titulo' => 'CEMENTO PORTLAND', 'nuevo' => true], ['id' => 'm-2', 'titulo' => 'Arena', 'nuevo' => false]])
            ->assertJsonPath('nuevos', 1)->assertJsonPath('avisados', 1);
        $feed([['id' => 'm-1', 'titulo' => 'CEMENTO PORTLAND', 'nuevo' => true]])->assertJsonPath('nuevos', 0); // ya avisado
        $feed([['id' => 'm-3', 'titulo' => 'Fierro', 'nuevo' => true], ['id' => 'm-4', 'titulo' => 'Ladrillo', 'nuevo' => true]])
            ->assertJsonPath('nuevos', 2)->assertJsonPath('avisados', 1);
        $feed([['id' => 'm-5', 'titulo' => 'Yeso', 'nuevo' => true]])->assertJsonPath('avisados', 0); // Firebase: ya no existe

        $this->assertSame(0, $subscriber->devices()->count());
        Http::assertSent(fn ($request) => str_contains($request->url(), 'messages:send')
            && $request['message']['notification']['title'] === '2 oportunidades nuevas'
            && $request['message']['notification']['body'] === 'Fierro y 1 más'
            && $request['message']['android']['notification']['channel_id'] === 'novedades');
        @unlink($credentials);
    }
}
