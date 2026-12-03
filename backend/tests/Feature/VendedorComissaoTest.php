<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Comissao;
use App\Models\Empresa;
use App\Models\User;
use App\Services\BillingService;
use App\Services\ComissaoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class VendedorComissaoTest extends TestCase
{
    use RefreshDatabase;

    private function vendedor(array $extra = []): User
    {
        return User::factory()->create(array_merge(['perfil' => 'revenda', 'status' => 'ativo', 'creditos' => 500], $extra));
    }

    private function como(User $user): array
    {
        return ['Authorization' => 'Bearer ' . $user->createToken('teste')->plainTextToken, 'Accept' => 'application/json'];
    }

    private function pagarPrimeiraFatura(Empresa $empresa): void
    {
        $faturas = app(BillingService::class);
        $assinatura = $faturas->createSubscription($empresa->id, 'basic');
        $faturas->markInvoicePaid($faturas->generateInvoice($assinatura, now()->addDays(5))->id);
    }

    private function cadastroPublico(array $extra = []): \Illuminate\Testing\TestResponse
    {
        return $this->postJson('/api/auth/register', array_merge([
            'perfil' => 'empresa',
            'name' => 'Maria Responsavel',
            'responsavel' => 'Maria Responsavel',
            'nome_fantasia' => 'Pizzaria da Maria',
            'email' => 'maria.pizza@example.test',
            'telefone' => '(11) 98888-0000',
            'categoria' => 'Pizzaria',
            'cnpj' => '12.345.678/0001-90',
            'endereco' => 'Rua das Flores, 100, Sao Paulo',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'terms' => true,
        ], $extra));
    }

    public function test_empresa_criada_pelo_vendedor_nasce_vinculada(): void
    {
        $vendedor = $this->vendedor();

        $this->withHeaders($this->como($vendedor))
            ->postJson('/api/revenda/empresas', ['nome' => 'Padaria Nova', 'email' => 'padaria.v@example.test', 'senha' => 'segredo123'])
            ->assertCreated();

        $this->assertSame($vendedor->id, (int) Empresa::query()->where('nome', 'Padaria Nova')->value('revenda_id'));
    }

    public function test_me_devolve_codigo_de_indicacao_estavel_e_gera_na_primeira_vez(): void
    {
        $vendedor = $this->vendedor();

        $primeiro = $this->withHeaders($this->como($vendedor))->getJson('/api/revenda/me')->assertOk()->json('data.codigo_indicacao');
        $segundo = $this->withHeaders($this->como($vendedor))->getJson('/api/revenda/me')->json('data.codigo_indicacao');

        $this->assertMatchesRegularExpression('/^[A-Z0-9]{8}$/', $primeiro);
        $this->assertSame($primeiro, $segundo);
        $this->assertStringContainsString($primeiro, (string) $this->withHeaders($this->como($vendedor))->getJson('/api/revenda/me')->json('data.link'));
    }

    public function test_cadastro_com_codigo_de_indicacao_vincula_o_vendedor(): void
    {
        $vendedor = $this->vendedor();
        $codigo = app(ComissaoService::class)->codigoDoVendedor($vendedor);

        $this->cadastroPublico(['codigo_vendedor' => strtolower($codigo)])->assertCreated();

        $this->assertSame($vendedor->id, (int) Empresa::query()->where('nome', 'Pizzaria da Maria')->value('revenda_id'));
    }

    public function test_codigo_inexistente_nao_bloqueia_o_cadastro(): void
    {
        $this->cadastroPublico(['codigo_vendedor' => 'NAOEXISTE'])->assertCreated();

        $this->assertNull(Empresa::query()->where('nome', 'Pizzaria da Maria')->value('revenda_id'));
    }

    public function test_codigo_de_quem_nao_e_vendedor_nao_vincula(): void
    {
        $cliente = User::factory()->create(['perfil' => 'cliente', 'status' => 'ativo', 'codigo_indicacao' => 'CLIENTE1']);

        $this->cadastroPublico(['codigo_vendedor' => 'CLIENTE1'])->assertCreated();

        $this->assertNull(Empresa::query()->where('nome', 'Pizzaria da Maria')->value('revenda_id'));
    }

    public function test_cadastro_publico_vincula_categoria_e_geocodifica(): void
    {
        config(['services.geocoder.enabled' => true]);
        Http::fake(['*' => Http::response([['lat' => '-23.55', 'lon' => '-46.63']], 200)]);

        $this->cadastroPublico()->assertCreated();

        $empresa = Empresa::query()->where('nome', 'Pizzaria da Maria')->firstOrFail();
        $this->assertSame(Categoria::query()->where('slug', 'pizzarias')->value('id'), $empresa->categoria_id);
        $this->assertEqualsWithDelta(-23.55, (float) $empresa->latitude, 0.0001);
    }

    public function test_primeira_fatura_paga_gera_uma_unica_comissao(): void
    {
        config(['winvo.comissao_centavos' => 5000]);
        $vendedor = $this->vendedor();
        $empresa = Empresa::factory()->create(['revenda_id' => $vendedor->id, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);
        $faturas = app(BillingService::class);
        $assinatura = $faturas->createSubscription($empresa->id, 'basic');

        $faturas->markInvoicePaid($faturas->generateInvoice($assinatura, now()->addDays(5))->id);
        $faturas->markInvoicePaid($faturas->generateInvoice($assinatura, now()->addDays(35))->id);

        $comissao = Comissao::query()->where('empresa_id', $empresa->id)->sole();
        $this->assertSame($vendedor->id, (int) $comissao->revenda_id);
        $this->assertSame(5000, $comissao->valor_centavos);
        $this->assertSame('pendente', $comissao->status);
        $this->assertSame(now()->format('Y-m'), $comissao->competencia);
    }

    public function test_loja_ativada_sem_pagamento_nao_gera_comissao(): void
    {
        config(['winvo.comissao_centavos' => 5000]);
        $vendedor = $this->vendedor();
        $empresa = Empresa::factory()->create(['revenda_id' => $vendedor->id, 'ativo' => false, 'status' => Empresa::STATUS_PENDING]);

        $empresa->update(['ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);

        $this->assertSame(0, Comissao::query()->count());
    }

    public function test_comissao_zero_nao_cria_registro_quando_valor_nao_configurado(): void
    {
        config(['winvo.comissao_centavos' => 0]);
        $vendedor = $this->vendedor();

        Empresa::factory()->create(['revenda_id' => $vendedor->id, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);

        $this->assertSame(0, Comissao::query()->count());
    }

    public function test_empresa_sem_vendedor_nao_gera_comissao(): void
    {
        config(['winvo.comissao_centavos' => 5000]);

        Empresa::factory()->create(['ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);

        $this->assertSame(0, Comissao::query()->count());
    }

    public function test_vendedor_so_enxerga_as_proprias_comissoes(): void
    {
        config(['winvo.comissao_centavos' => 5000]);
        $eu = $this->vendedor();
        $outro = $this->vendedor();
        $this->pagarPrimeiraFatura(Empresa::factory()->create(['nome' => 'Minha Loja', 'revenda_id' => $eu->id, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE]));
        Empresa::factory()->count(2)->create(['revenda_id' => $outro->id, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE])
            ->each(fn (Empresa $loja) => $this->pagarPrimeiraFatura($loja));

        $resposta = $this->withHeaders($this->como($eu))->getJson('/api/revenda/comissoes')->assertOk();

        $this->assertSame(1, $resposta->json('data.empresas_ativadas'));
        $this->assertSame(5000, $resposta->json('data.total_centavos'));
        $this->assertSame(['Minha Loja'], array_column($resposta->json('data.itens'), 'nome'));
    }

    public function test_comissoes_so_para_perfil_revenda(): void
    {
        $empresa = User::factory()->create(['perfil' => 'empresa', 'status' => 'ativo']);

        $this->getJson('/api/revenda/comissoes')->assertStatus(401);
        $this->withHeaders($this->como($empresa))->getJson('/api/revenda/comissoes')->assertStatus(403);
    }

    public function test_vendedor_ve_na_lista_as_lojas_que_trouxe_pelo_codigo(): void
    {
        $vendedor = $this->vendedor();
        Empresa::factory()->create(['nome' => 'Veio Pelo Link', 'revenda_id' => $vendedor->id, 'created_by' => null]);

        $nomes = array_column($this->withHeaders($this->como($vendedor))->getJson('/api/revenda/empresas')->assertOk()->json('data'), 'nome');

        $this->assertContains('Veio Pelo Link', $nomes);
    }

    public function test_codigo_de_indicacao_e_unico_no_banco(): void
    {
        User::factory()->create(['codigo_indicacao' => 'DUPLICA1']);

        $this->expectException(\Illuminate\Database\QueryException::class);
        User::factory()->create(['codigo_indicacao' => 'DUPLICA1']);
    }

    public function test_front_guarda_o_codigo_do_link_e_envia_no_cadastro_da_empresa(): void
    {
        $js = (string) file_get_contents(public_path('js/stitch-app.js'));
        $painel = (string) file_get_contents(public_path('revenda_painel.html'));

        $this->assertStringContainsString("get('vendedor')", $js);
        $this->assertStringContainsString("payload.codigo_vendedor = vendedor", $js);
        $this->assertStringContainsString("api.request('/revenda/comissoes'", $js);
        foreach (['revLink', 'revCopiar', 'revComissaoMes', 'revAtivadasMes'] as $id) {
            $this->assertStringContainsString("id=\"{$id}\"", $painel);
        }
    }
}
