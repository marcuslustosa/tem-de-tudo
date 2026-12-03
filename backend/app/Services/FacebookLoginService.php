<?php

namespace App\Services;

use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class FacebookLoginService
{
    private const ESTADO_MIN = 10;
    private const CODIGO_SEG = 120;

    public function ligado(): bool
    {
        return filled(config('services.facebook.client_id')) && filled(config('services.facebook.client_secret'));
    }

    /** @return array{0:string,1:string} url do Facebook e o valor do cookie que prende o login a este navegador */
    public function urlDeEntrada(): array
    {
        $estado = Str::random(48);
        $navegador = Str::random(40);
        Cache::put("fb_estado:{$estado}", hash('sha256', $navegador), now()->addMinutes(self::ESTADO_MIN));

        return ['https://www.facebook.com/' . $this->versao() . '/dialog/oauth?' . http_build_query([
            'client_id' => config('services.facebook.client_id'),
            'redirect_uri' => config('services.facebook.redirect'),
            'state' => $estado,
            'scope' => 'email,public_profile',
            'response_type' => 'code',
        ]), $navegador];
    }

    /** Confere o state contra o cookie do navegador e consome; um state so serve uma vez. */
    public function estadoValido(?string $estado, ?string $navegador): bool
    {
        if (! is_string($estado) || $estado === '' || ! is_string($navegador) || $navegador === '') {
            return false;
        }
        $esperado = Cache::pull("fb_estado:{$estado}");

        return is_string($esperado) && hash_equals($esperado, hash('sha256', $navegador));
    }

    /** Troca o code do Facebook por um codigo nosso de uso unico, ja com o usuario resolvido. */
    public function concluir(string $code, string $navegador): string
    {
        $perfil = $this->perfilDoFacebook($code);
        $user = $this->usuarioPara($perfil);

        $codigo = Str::random(48);
        Cache::put("fb_login:{$codigo}", ['id' => $user->id, 'nav' => hash('sha256', $navegador)], now()->addSeconds(self::CODIGO_SEG));

        return $codigo;
    }

    public function usuarioDoCodigo(?string $codigo, ?string $navegador): ?User
    {
        if (! is_string($codigo) || $codigo === '' || ! is_string($navegador) || $navegador === '') {
            return null;
        }
        $dados = Cache::get("fb_login:{$codigo}");
        if (! is_array($dados) || ! hash_equals((string) ($dados['nav'] ?? ''), hash('sha256', $navegador))) {
            return null;
        }
        if (Cache::pull("fb_login:{$codigo}") === null) {
            return null;
        }

        return User::query()->find($dados['id'] ?? 0);
    }

    private function perfilDoFacebook(string $code): array
    {
        $base = 'https://graph.facebook.com/' . $this->versao();
        $token = Http::timeout(10)->get("{$base}/oauth/access_token", [
            'client_id' => config('services.facebook.client_id'),
            'client_secret' => config('services.facebook.client_secret'),
            'redirect_uri' => config('services.facebook.redirect'),
            'code' => $code,
        ])->json('access_token');
        if (! $token) {
            throw new DomainException('falha');
        }

        $perfil = Http::timeout(10)->get("{$base}/me", [
            'fields' => 'id,name,email',
            'access_token' => $token,
            'appsecret_proof' => hash_hmac('sha256', $token, (string) config('services.facebook.client_secret')),
        ])->json();
        if (empty($perfil['id'])) {
            throw new DomainException('falha');
        }
        if (empty($perfil['email'])) {
            throw new DomainException('email');
        }

        return $perfil;
    }

    private function usuarioPara(array $perfil): User
    {
        $facebookId = (string) $perfil['id'];
        $email = mb_strtolower(trim((string) $perfil['email']));

        // Conta ja existente com o mesmo e-mail nao e vinculada: o cadastro por senha nao confirma e-mail.
        $user = User::query()->where('facebook_id', $facebookId)->first()
            ?? User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if ($user) {
            if (($user->perfil ?? 'cliente') !== 'cliente') {
                throw new DomainException('conta');
            }
            if (Schema::hasColumn('users', 'status') && strtolower((string) $user->status) !== 'ativo') {
                throw new DomainException('inativa');
            }
            if ((string) $user->facebook_id !== $facebookId) {
                throw new DomainException('existe');
            }

            return $user;
        }

        $pg = DB::connection()->getDriverName() === 'pgsql';
        $dados = [
            'name' => Str::limit(trim((string) ($perfil['name'] ?? 'Cliente')), 120, ''),
            'email' => $email,
            'password' => Hash::make(Str::random(40)),
            'perfil' => 'cliente',
        ];
        foreach (['status' => 'ativo', 'pontos' => 0, 'nivel' => 'Bronze', 'email_verified_at' => now()] as $coluna => $valor) {
            if (Schema::hasColumn('users', $coluna)) {
                $dados[$coluna] = $valor;
            }
        }
        if (Schema::hasColumn('users', 'is_active')) {
            $dados['is_active'] = $pg ? 'true' : true;
        }

        $user = User::create($dados);
        $user->forceFill(['facebook_id' => $facebookId])->save();

        return $user;
    }

    private function versao(): string
    {
        return (string) config('services.facebook.graph_version', 'v21.0');
    }
}
