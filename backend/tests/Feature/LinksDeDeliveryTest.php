<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LinksDeDeliveryTest extends TestCase
{
    use RefreshDatabase;

    private function loja(): array
    {
        $dono = User::factory()->create(['perfil' => 'empresa', 'status' => 'ativo']);
        $empresa = Empresa::factory()->create(['owner_id' => $dono->id, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);

        return [$dono, $empresa];
    }

    private function comoDono(User $dono): static
    {
        $this->app['auth']->forgetGuards();

        return $this->withHeaders(['Authorization' => 'Bearer ' . $dono->createToken('t')->plainTextToken, 'Accept' => 'application/json']);
    }

    public function test_loja_salva_os_links_e_o_app_mostra_so_os_preenchidos(): void
    {
        [$dono, $empresa] = $this->loja();

        $this->comoDono($dono)->putJson('/api/empresa/perfil', [
            'empresa_link_ifood' => 'https://www.ifood.com.br/delivery/sao-paulo-sp/pizzaria-torres/abc',
            'empresa_link_99food' => '',
            'empresa_link_keeta' => 'https://keeta.com/br/loja/123',
        ])->assertOk();

        $this->comoDono($dono)->getJson('/api/empresa/perfil')
            ->assertJsonPath('data.empresa.link_ifood', 'https://www.ifood.com.br/delivery/sao-paulo-sp/pizzaria-torres/abc')
            ->assertJsonPath('data.empresa.link_99food', '');

        $this->app['auth']->forgetGuards();
        $this->getJson("/api/empresas/{$empresa->id}")
            ->assertOk()
            ->assertJsonPath('data.delivery', [
                ['nome' => 'iFood', 'url' => 'https://www.ifood.com.br/delivery/sao-paulo-sp/pizzaria-torres/abc'],
                ['nome' => 'Keeta', 'url' => 'https://keeta.com/br/loja/123'],
            ]);
    }

    public function test_link_que_nao_e_https_e_recusado(): void
    {
        [$dono, $empresa] = $this->loja();

        foreach (['javascript:alert(1)', 'http://www.ifood.com.br/loja', 'ifood.com.br/loja', 'https://'] as $link) {
            $this->comoDono($dono)->putJson('/api/empresa/perfil', ['empresa_link_ifood' => $link])
                ->assertStatus(422)->assertJsonValidationErrors('empresa_link_ifood');
        }

        $this->assertNull($empresa->fresh()->link_ifood);
    }
}
