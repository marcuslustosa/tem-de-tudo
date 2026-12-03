<?php

namespace App\Exceptions;

use DomainException;

class HorarioIndisponivel extends DomainException
{
    public const MENSAGENS = [
        'servico_invalido' => 'Este serviço não está disponível para agendamento.',
        'passado' => 'Esse horário já passou.',
        'fora_do_expediente' => 'A loja não atende nesse horário.',
        'ocupado' => 'Esse horário acabou de ser ocupado. Escolha outro.',
    ];

    public function __construct(public readonly string $motivo)
    {
        parent::__construct(self::MENSAGENS[$motivo] ?? 'Horário indisponível.');
    }
}
