<?php

namespace Tests\Feature;

use App\Models\CartaoFidelidade;
use App\Models\Empresa;
use App\Models\InscricaoEmpresa;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProgressoCartoesEmLoteTest extends TestCase
{
    use RefreshDatabase;

    private function lojaComCartao(string $nome): Empresa
    {
        $empresa = Empresa::factory()->create(['nome' => $nome, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);
        CartaoFidelidade::create(['empresa_id' => $empresa->id, 'titulo' => 'Cartão', 'descricao' => 'Ganhe pontos', 'recompensa' => 'Brinde', 'meta_pontos' => 10, 'pontos_necessarios' => 10, 'ativo' => true]);

        return $empresa;
    }

    private function cabecalho(User $user): array
    {
        $this->app['auth']->forgetGuards();

        return ['Authorization' => 'Bearer ' . $user->createToken('t')->plainTextToken, 'Accept' => 'application/json'];
    }

    public function test_devolve_o_progresso_de_todas_as_lojas_vinculadas_numa_chamada(): void
    {
        $cliente = User::factory()->create(['perfil' => 'cliente', 'status' => 'ativo']);
        $a = $this->lojaComCartao('Loja A');
        $b = $this->lojaComCartao('Loja B');
        $fora = $this->lojaComCartao('Loja sem vinculo');
        foreach ([$a, $b] as $loja) {
            InscricaoEmpresa::create(['user_id' => $cliente->id, 'empresa_id' => $loja->id, 'data_inscricao' => now()]);
        }

        $resposta = $this->withHeaders($this->cabecalho($cliente))->getJson('/api/cliente/cartao-fidelidade/progresso')->assertOk();

        $ids = array_column(array_column($resposta->json('data'), 'empresa'), 'id');
        sort($ids);
        $this->assertSame([$a->id, $b->id], $ids);
        $this->assertNotContains($fora->id, $ids);
        $this->assertSame('Brinde', $resposta->json('data.0.card.recompensa_descricao'));
        $this->assertArrayHasKey('progress', $resposta->json('data.0'));
    }

    public function test_so_cliente_consulta(): void
    {
        $loja = User::factory()->create(['perfil' => 'empresa', 'status' => 'ativo']);

        $this->getJson('/api/cliente/cartao-fidelidade/progresso')->assertUnauthorized();
        $this->withHeaders($this->cabecalho($loja))->getJson('/api/cliente/cartao-fidelidade/progresso')->assertForbidden();
    }

    public function test_tela_de_beneficios_usa_uma_chamada_so(): void
    {
        $js = (string) file_get_contents(public_path('js/stitch-app.js'));

        $this->assertStringContainsString("api.request('/cliente/cartao-fidelidade/progresso'", $js);
    }
}
