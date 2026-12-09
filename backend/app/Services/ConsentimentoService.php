<?php

namespace App\Services;

use App\Models\Consentimento;
use App\Models\User;
use InvalidArgumentException;

class ConsentimentoService
{
    /** Muda quando os textos juridicos mudam; quem aceitou outra versao precisa aceitar de novo. */
    public const VERSAO_ATUAL = '2026-12-02';

    public const TIPOS = ['termos', 'privacidade', 'localizacao'];

    /** Aceites que bloqueiam o uso ate serem renovados (a localizacao e pedida na hora de usar). */
    public const OBRIGATORIOS = ['termos', 'privacidade'];

    public function registrar(User $usuario, string $tipo, string $versao = self::VERSAO_ATUAL): Consentimento
    {
        if (! in_array($tipo, self::TIPOS, true)) {
            throw new InvalidArgumentException("Tipo de consentimento inválido: {$tipo}");
        }

        return Consentimento::query()->firstOrCreate(
            ['user_id' => $usuario->id, 'tipo' => $tipo, 'versao' => $versao],
            ['aceito_em' => now()],
        );
    }

    public function registrarCadastro(User $usuario): void
    {
        foreach (self::OBRIGATORIOS as $tipo) {
            $this->registrar($usuario, $tipo);
        }
    }

    /** @return list<string> tipos obrigatorios sem aceite da versao atual */
    public function pendentes(User $usuario): array
    {
        $aceitos = Consentimento::query()
            ->where('user_id', $usuario->id)
            ->where('versao', self::VERSAO_ATUAL)
            ->whereIn('tipo', self::OBRIGATORIOS)
            ->pluck('tipo')
            ->all();

        return array_values(array_diff(self::OBRIGATORIOS, $aceitos));
    }
}
