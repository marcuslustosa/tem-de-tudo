<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class ArquivoPublicoController extends Controller
{
    private const PASTAS = ['produtos', 'empresas', 'promocoes', 'banners', 'bonus_adesao', 'bonus_aniversario', 'lembrete_retorno', 'cartao_fidelidade', 'qrcodes', 'cupons'];

    private const TIPOS = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif', 'svg' => 'image/svg+xml'];

    public function __invoke(string $caminho): Response
    {
        $extensao = strtolower(pathinfo($caminho, PATHINFO_EXTENSION));
        $pasta = explode('/', $caminho, 2)[0];
        if (str_contains($caminho, '..') || ! isset(self::TIPOS[$extensao]) || ! in_array($pasta, self::PASTAS, true)) {
            abort(404);
        }

        $disco = Storage::disk('public');
        if (! $disco->exists($caminho)) {
            abort(404);
        }

        return $disco->response($caminho, basename($caminho), [
            'Content-Type' => self::TIPOS[$extensao],
            'Cache-Control' => $pasta === 'qrcodes' ? 'public, max-age=300' : 'public, max-age=604800',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
        ], 'inline');
    }
}
