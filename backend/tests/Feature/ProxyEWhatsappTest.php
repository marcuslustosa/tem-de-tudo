<?php

namespace Tests\Feature;

use Tests\TestCase;

class ProxyEWhatsappTest extends TestCase
{
    public function test_redirecionamento_atras_do_proxy_do_railway_continua_em_https(): void
    {
        $resposta = $this->withHeaders(['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'winvo.up.railway.app', 'X-Forwarded-Port' => '443'])
            ->get('/', ['REMOTE_ADDR' => '10.0.0.5']);

        $resposta->assertRedirect();
        $this->assertStringStartsWith('https://', (string) $resposta->headers->get('Location'));
    }

    public function test_botao_de_whatsapp_da_lista_de_clientes_esta_no_bundle_servido(): void
    {
        $fonte = (string) file_get_contents(public_path('js/stitch-app.js'));
        $bundle = (string) file_get_contents(public_path('dist/stitch-app.min.js'));

        $this->assertStringContainsString('function whatsappLink(', $fonte);
        $this->assertStringContainsString('https://wa.me/', $bundle);
    }
}
