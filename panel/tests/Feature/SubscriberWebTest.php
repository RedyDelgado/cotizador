<?php

namespace Tests\Feature;

use App\Models\Subscriber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SubscriberWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/subscribers')->assertRedirect('/login');
        $this->post('/subscribers', [])->assertRedirect('/login');
    }

    public function test_admin_can_log_in_and_out(): void
    {
        config(['panel.app.google_client_ids' => []]);
        User::factory()->create(['email' => 'admin@example.com', 'password' => 'secreto-largo']);

        $this->post('/login', ['email' => 'admin@example.com', 'password' => 'mala'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'admin@example.com', 'password' => 'secreto-largo'])->assertRedirect('/subscribers');
        $this->assertAuthenticated();
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_admin_logs_in_with_google_only_with_a_panel_account(): void
    {
        config(['panel.app.google_client_ids' => ['web-client']]);
        User::factory()->create(['email' => 'Admin@Example.com']);
        $claims = fn (string $email, string $aud = 'web-client') => ['aud' => $aud, 'iss' => 'accounts.google.com', 'email' => $email, 'email_verified' => 'true', 'exp' => time() + 60];
        Http::fake(['oauth2.googleapis.com/*' => Http::sequence()
            ->push($claims('admin@example.com', 'otro'))
            ->push($claims('suscriptor@gmail.com'))
            ->push($claims('admin@example.com')),
        ]);

        $this->get('/login')->assertOk()->assertSee('accounts.google.com/gsi/client', false)->assertSee('web-client')->assertDontSee('Contraseña');
        $this->post('/login', ['email' => 'admin@example.com', 'password' => 'password'])->assertNotFound();
        $this->post('/login/google', ['credential' => 'x'])->assertRedirect('/login')->assertSessionHasErrors('email');
        $this->post('/login/google', ['credential' => 'x'])->assertSessionHasErrors(['email' => 'Esa cuenta de Google no tiene acceso al panel.']);
        $this->assertGuest();
        $this->post('/login/google', ['credential' => 'x'])->assertRedirect('/subscribers');
        $this->assertAuthenticated();
    }

    public function test_login_page_hides_google_when_it_is_not_configured(): void
    {
        config(['panel.app.google_client_ids' => []]);

        $this->get('/login')->assertOk()->assertDontSee('gsi/client')->assertSee('Contraseña');
    }

    public function test_admin_manages_subscribers_from_the_panel(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/subscribers')->assertOk()->assertSee('Aún no hay suscriptores');
        $this->get('/subscribers/create')->assertOk()->assertSee('Compras públicas');

        // el formulario manda listas como campos repetidos (name[]) y casillas
        $this->post('/subscribers', [
            'name' => 'Grupo Indescar', 'emails' => ['g@example.com'], 'keywords' => ['cemento', 'fierro', 'Cemento', '""', '“sistema académico”', 'sistema academico'],
            'job_keywords' => ['ingeniero de sistemas ""'],
            'regions' => ['CUSCO', 'APURIMAC/ABANCAY'], 'full_report' => '1', 'job_min_salary' => '',
        ])->assertRedirectContains('/payments')->assertSessionHas('status');

        $s = Subscriber::firstOrFail();
        // comillas vacías o tipográficas fuera, y sin repetidas por tildes o mayúsculas
        $this->assertSame(['cemento', 'fierro', '"sistema académico"'], $s->keywords);
        $this->assertSame(['ingeniero de sistemas'], $s->job_keywords);
        $this->assertTrue($s->full_report);
        $this->assertFalse($s->include_uniq);
        $this->assertNull($s->job_min_salary);

        $this->get('/subscribers')->assertSee('Grupo Indescar')->assertSee('2 reg.');
        $this->get('/subscribers?q=fierro')->assertSee('Grupo Indescar');
        $this->get('/subscribers?q=inexistente')->assertDontSee('Grupo Indescar');
        $this->get("/subscribers/{$s->id}/edit")->assertOk()->assertSee('Grupo Indescar');
        $this->get("/subscribers/create?from={$s->id}")->assertOk()->assertSee('Grupo Indescar (copia)');

        $this->put("/subscribers/{$s->id}", ['name' => 'Grupo Indescar', 'emails' => ['g@example.com'], 'keywords' => ['fierro'], 'paused' => '1'])
            ->assertRedirect('/subscribers');
        $this->assertTrue($s->fresh()->paused);

        $this->patch("/subscribers/{$s->id}/toggle")->assertRedirect();
        $this->assertFalse($s->fresh()->paused);

        $this->delete("/subscribers/{$s->id}")->assertRedirect('/subscribers');
        $this->assertDatabaseCount('subscribers', 0);
    }

    public function test_form_errors_keep_what_was_typed(): void
    {
        $this->actingAs(User::factory()->create());

        $this->from('/subscribers/create')
            ->post('/subscribers', ['name' => 'Ana', 'emails' => ['malo'], 'keywords' => ['cemento']])
            ->assertRedirect('/subscribers/create')
            ->assertSessionHasErrors('emails.0');
    }

    public function test_only_the_admin_lifts_the_limits_with_unlimited(): void
    {
        $admin = User::factory()->create();
        $data = ['name' => 'Ana', 'emails' => ['ana@example.com'], 'regions' => ['CUSCO', 'PUNO', 'LIMA', 'PIURA']];

        $this->actingAs($admin)->post('/subscribers', $data)->assertSessionHasErrors('regions');
        $this->actingAs($admin)->post('/subscribers', [...$data, 'unlimited' => '1'])->assertRedirect();
        $this->assertTrue(Subscriber::firstWhere('name', 'Ana')->unlimited);
    }

    public function test_app_usage_page_lists_subscribers_and_top_searches(): void
    {
        Subscriber::create(['name' => 'Ana', 'emails' => ['ana@example.com'], 'keywords' => ['Cemento'], 'regions' => ['CUSCO'],
            'paid_until' => today()->addDays(3), 'app_seen_at' => now()]);
        Subscriber::create(['name' => 'Beto', 'emails' => ['beto@example.com'], 'keywords' => ['cemento', 'arena'], 'paid_until' => today()->addDays(3)]);

        $this->actingAs(User::factory()->create())->get('/uso-app')
            ->assertOk()->assertSeeInOrder(['Ana', 'Beto'])->assertSee('cemento')->assertSee('Los avisos push están apagados');
    }
}
