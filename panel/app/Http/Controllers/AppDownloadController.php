<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Página pública para instalar la app de Android: el enlace va en cada informe por correo. */
class AppDownloadController extends Controller
{
    public function show(): View
    {
        $apk = config('panel.app.apk_path');
        $existe = is_file($apk);

        return view('app.download', [
            'disponible' => $existe,
            'tamano' => $existe ? round(filesize($apk) / 1048576, 1) : null,
            'fecha' => $existe ? date('d/m/Y', filemtime($apk)) : null,
        ]);
    }

    public function apk(): BinaryFileResponse|Response
    {
        $apk = config('panel.app.apk_path');
        abort_unless(is_file($apk), 404, 'La app todavía no está disponible.');

        return response()->download($apk, 'NEOESTADO.apk', [
            'Content-Type' => 'application/vnd.android.package-archive',
            'Cache-Control' => 'no-cache',
        ]);
    }
}
