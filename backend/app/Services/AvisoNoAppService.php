<?php

namespace App\Services;

use App\Models\Empresa;
use App\Models\Notification;
use Illuminate\Support\Facades\Log;

class AvisoNoAppService
{
    public function registrar(int $userId, Empresa $empresa, string $titulo, string $mensagem, ?string $imagem, string $tipo, array $extra = []): void
    {
        try {
            Notification::query()->create([
                'user_id' => $userId,
                'title' => $titulo,
                'message' => $mensagem,
                'type' => $tipo,
                'payload' => array_merge([
                    'kind' => $tipo,
                    'empresa_id' => $empresa->id,
                    'empresa_nome' => $empresa->nome,
                    'logo' => $empresa->logo ?: null,
                    'imagem' => $imagem ?: null,
                    'url' => '/detalhe_do_parceiro.html?id=' . $empresa->id,
                ], $extra),
            ]);
        } catch (\Throwable $e) {
            // O aviso no app nunca pode impedir o envio do push.
            Log::warning('Falha ao gravar aviso no app', ['user_id' => $userId, 'empresa_id' => $empresa->id, 'tipo' => $tipo, 'error' => $e->getMessage()]);
        }
    }
}
