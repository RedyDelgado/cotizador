<?php

namespace Tests\Feature;

use Tests\TestCase;

class AppDownloadTest extends TestCase
{
    public function test_page_is_public_and_says_when_the_apk_is_missing(): void
    {
        config(['panel.app.apk_path' => sys_get_temp_dir().'/no-existe-'.uniqid().'.apk']);

        $this->get('/app')->assertOk()->assertSee('muy pronto');
        $this->get('/app/NEOESTADO.apk')->assertNotFound();
    }

    public function test_apk_downloads_with_the_android_type(): void
    {
        $apk = tempnam(sys_get_temp_dir(), 'apk');
        file_put_contents($apk, 'PK fake');
        config(['panel.app.apk_path' => $apk]);

        $this->get('/app')->assertOk()->assertSee('Descargar para Android');
        $this->get('/app/NEOESTADO.apk')->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.android.package-archive')
            ->assertDownload('NEOESTADO.apk');
        unlink($apk);
    }

    public function test_privacy_policy_is_public(): void
    {
        $this->get('/privacidad')->assertOk()->assertSee('Política de privacidad de NEOESTADO')->assertSee('29733');
    }

    public function test_terms_of_service_are_public(): void
    {
        $this->get('/terminos')->assertOk()->assertSee('Términos del servicio de NEOESTADO')->assertSee('29571');
    }
}
