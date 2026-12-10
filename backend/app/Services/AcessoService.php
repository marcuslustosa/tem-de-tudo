<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AcessoService
{
    /** Perfis cujo login o admin pode gerenciar; contas administrativas ficam de fora. */
    public const PERFIS = ['cliente', 'empresa'];

    public function buscar(string $termo): array
    {
        $like = '%' . mb_strtolower(trim($termo)) . '%';
        $lojas = DB::table('empresas')->whereRaw('LOWER(nome) LIKE ?', [$like])->whereNotNull('owner_id')->pluck('owner_id');

        $usuarios = User::query()
            ->whereIn('perfil', self::PERFIS)
            ->where(fn ($q) => $q->whereRaw('LOWER(name) LIKE ?', [$like])
                ->orWhereRaw('LOWER(email) LIKE ?', [$like])
                ->orWhereIn('id', $lojas))
            ->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'email', 'perfil', 'status']);

        $nomeDaLoja = DB::table('empresas')->whereIn('owner_id', $usuarios->pluck('id'))->pluck('nome', 'owner_id');

        return $usuarios->map(fn (User $u) => [
            'id' => $u->id,
            'nome' => $u->name,
            'email' => $u->email,
            'perfil' => $u->perfil,
            'status' => $u->status,
            'loja' => $nomeDaLoja[$u->id] ?? null,
        ])->values()->all();
    }

    public function podeGerenciar(User $usuario): bool
    {
        return in_array(strtolower((string) $usuario->perfil), self::PERFIS, true);
    }

    /** Troca e-mail e/ou senha; a senha gerada só é devolvida aqui, nunca fica guardada em texto. */
    public function atualizar(User $usuario, ?string $email, ?string $senha, bool $gerarSenha): array
    {
        $senhaGerada = $gerarSenha ? Str::password(12, symbols: false) : null;
        $novaSenha = $senhaGerada ?? $senha;

        DB::transaction(function () use ($usuario, $email, $novaSenha) {
            if ($email !== null) {
                $usuario->email = $email;
            }
            if ($novaSenha !== null) {
                $usuario->password = $novaSenha;
            }
            $usuario->save();

            if ($novaSenha !== null) {
                $usuario->tokens()->delete();
            }
        });

        return ['id' => $usuario->id, 'email' => $usuario->email, 'senha' => $senhaGerada];
    }
}
