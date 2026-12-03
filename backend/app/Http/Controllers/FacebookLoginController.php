<?php

namespace App\Http\Controllers;

use App\Services\FacebookLoginService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class FacebookLoginController extends Controller
{
    public function __construct(private FacebookLoginService $facebook)
    {
    }

    public function status(): JsonResponse
    {
        return response()->json(['success' => true, 'enabled' => $this->facebook->ligado()]);
    }

    public function redirecionar(): RedirectResponse
    {
        if (! $this->facebook->ligado()) {
            return $this->voltar('fb_erro', 'desativado');
        }

        [$url, $navegador] = $this->facebook->urlDeEntrada();

        return redirect()->away($url)->withCookie(cookie('fb_nav', $navegador, 10, '/api/auth/facebook', null, request()->isSecure(), true, false, 'lax'));
    }

    public function retorno(Request $request): RedirectResponse
    {
        if (! $this->facebook->ligado()) {
            return $this->voltar('fb_erro', 'desativado');
        }
        if (! $this->facebook->estadoValido($request->query('state'), $request->cookie('fb_nav'))) {
            return $this->voltar('fb_erro', 'sessao');
        }
        if ($request->filled('error') || ! $request->filled('code')) {
            return $this->voltar('fb_erro', 'cancelado');
        }

        try {
            return $this->voltar('fb', $this->facebook->concluir((string) $request->query('code'), (string) $request->cookie('fb_nav')));
        } catch (DomainException $e) {
            return $this->voltar('fb_erro', in_array($e->getMessage(), ['email', 'conta', 'inativa', 'existe'], true) ? $e->getMessage() : 'falha');
        } catch (\Throwable $e) {
            Log::warning('Login pelo Facebook falhou: ' . $e->getMessage());

            return $this->voltar('fb_erro', 'falha');
        }
    }

    public function trocar(Request $request): JsonResponse
    {
        $user = $this->facebook->usuarioDoCodigo($request->input('codigo'), $request->cookie('fb_nav'));
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Este acesso expirou. Toque em Entrar com Facebook de novo.'], 422);
        }

        return response()->json([
            'success' => true,
            'token' => $user->createToken('auth_token')->plainTextToken,
            'token_type' => 'Bearer',
            'user' => array_merge($user->toArray(), ['perfil' => 'cliente']),
            'redirect_to' => '/meus_pontos.html',
        ]);
    }

    private function voltar(string $chave, string $valor): RedirectResponse
    {
        return redirect('/entrar.html?' . http_build_query([$chave => $valor]));
    }
}
