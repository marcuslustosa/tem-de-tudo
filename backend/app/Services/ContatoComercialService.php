<?php

namespace App\Services;

use SimpleSoftwareIO\QrCode\Facades\QrCode;

class ContatoComercialService
{
    private const MENSAGEM = 'Olá! Quero cadastrar minha empresa no Prime Clube.';

    private const NUMERO_DE_EXEMPLO = '11999990000';

    public function __construct(private LoyaltyProgramService $programa)
    {
    }

    /** @return array{link: ?string, qr: ?string} */
    public function whatsapp(): array
    {
        $numero = preg_replace('/\D/', '', (string) (config('services.contato_whatsapp')
            ?: ($this->programa->settings()['support_whatsapp'] ?? '')));

        if (strlen($numero) < 10 || $numero === self::NUMERO_DE_EXEMPLO) {
            return ['link' => null, 'qr' => null];
        }

        $comPais = strlen($numero) > 11 ? $numero : '55' . $numero;
        $link = 'https://wa.me/' . $comPais . '?text=' . rawurlencode(self::MENSAGEM);

        return ['link' => $link, 'qr' => (string) QrCode::size(196)->margin(0)->generate($link)];
    }
}
