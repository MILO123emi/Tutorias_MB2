<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AyudaController extends Controller
{
    private const MANUALES = [
        'estudiante' => ['Estudiante', 'manual-estudiante.pdf'],
        'tutor' => ['Tutor', 'manual-tutor.pdf'],
        'administrador' => ['Administrador', 'manual-administrador.pdf'],
        'validador' => ['Validador', 'manual-validador.pdf'],
    ];

    // GET /ayuda (público)
    public function index(): Response
    {
        $manuales = collect(self::MANUALES)
            ->filter(fn (array $m) => is_file(config('tutorias.manuales_ruta').'/'.$m[1]))
            ->map(fn (array $m) => ['rol' => $m[0], 'url' => asset('manuales/'.$m[1])])
            ->values();

        return Inertia::render('Ayuda', [
            'videoUrl' => config('tutorias.video_tutorial_url') ?: null,
            'manuales' => $manuales,
            'apkDisponible' => is_file(config('tutorias.apk_ruta')),
        ]);
    }

    // GET /descargar-app (público)
    public function descargarApp(): BinaryFileResponse|RedirectResponse
    {
        $ruta = config('tutorias.apk_ruta');

        // Sin archivo todavía, se manda a la ayuda, donde se avisa que viene pronto.
        if (! is_file($ruta)) {
            return redirect()->route('ayuda')->with('aviso', 'La aplicación estará disponible pronto.');
        }

        return response()->download($ruta, 'magnus-academy.apk', [
            'Content-Type' => 'application/vnd.android.package-archive',
        ]);
    }
}
