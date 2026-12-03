<?php

use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/index.html'));

Route::get('/health', function () {
    return response()->json(['status' => 'OK']);
});

// Named login route to avoid middleware warnings.
Route::get('/login', function () {
    return redirect('/entrar.html');
})->name('login');

if (app()->environment(['local', 'testing'])) {
    Route::get('/debug', function () {
        return response()->json([
            'app_env' => env('APP_ENV'),
            'app_debug' => env('APP_DEBUG'),
            'storage_writable' => is_writable(storage_path()),
            'bootstrap_writable' => is_writable(base_path('bootstrap/cache')),
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
        ]);
    });
}

// Enderecos antigos que ainda podem estar salvos em aparelhos e banners.
foreach (['home', 'parceiros'] as $tela) {
    Route::get("/{$tela}_tem_de_tudo.html", function (\Illuminate\Http\Request $request) use ($tela) {
        $filtros = $request->getQueryString();

        return redirect("/{$tela}.html" . ($filtros ? "?{$filtros}" : ''));
    });
}

Route::get('/storage/{caminho}', \App\Http\Controllers\ArquivoPublicoController::class)->where('caminho', '[A-Za-z0-9_\-/.]+');

// Dynamic route for all HTML pages. Keep this after specific routes.
Route::get('/{page}', function ($page) {
    $page = str_replace('.html', '', $page);
    $filePath = public_path("{$page}.html");

    if (file_exists($filePath)) {
        return response()->file($filePath);
    }

    return abort(404, "Pagina {$page}.html nao encontrada");
})->where('page', '[a-zA-Z0-9_][a-zA-Z0-9_-]*');
