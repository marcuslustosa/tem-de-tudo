<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\InscricaoEmpresa;
use App\Models\User;
use App\Services\ConsentimentoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FichaDoClienteEFotoDoCartaoTest extends TestCase
{
    use RefreshDatabase;

    private function loja(): array
    {
        $dono = User::factory()->create(['perfil' => 'empresa', 'status' => 'ativo']);
        $empresa = Empresa::factory()->create(['owner_id' => $dono->id, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);

        return [$empresa, $dono->createToken('t')->plainTextToken];
    }

    private function cartao(string $token): int
    {
        return (int) $this->withToken($token)->postJson('/api/empresa/cartao-fidelidade', [
            'titulo' => 'Cartão', 'recompensa_descricao' => 'Pizza grátis', 'pontos_necessarios' => 10, 'ativo' => true,
        ])->assertCreated()->json('data.id');
    }

    public function test_cartao_fidelidade_aceita_foto_ao_criar_trocar_e_tirar(): void
    {
        Storage::fake('public');
        [$empresa, $token] = $this->loja();

        $id = (int) $this->withToken($token)->post('/api/empresa/cartao-fidelidade', [
            'titulo' => 'Cartão', 'recompensa_descricao' => 'Pizza grátis', 'pontos_necessarios' => 10,
            'imagem' => UploadedFile::fake()->image('c.jpg', 1200, 600),
        ], ['Accept' => 'application/json'])->assertCreated()->json('data.id');
        $primeira = $this->withToken($token)->getJson("/api/empresa/cartao-fidelidade/{$id}")->json('data.imagem_url');
        $this->assertNotEmpty($primeira);

        $this->withToken($token)->post("/api/empresa/cartao-fidelidade/{$id}", [
            '_method' => 'PUT', 'imagem' => UploadedFile::fake()->image('d.jpg', 1200, 600),
        ], ['Accept' => 'application/json'])->assertOk();
        $segunda = $this->withToken($token)->getJson("/api/empresa/cartao-fidelidade/{$id}")->json('data.imagem_url');
        $this->assertNotSame($primeira, $segunda);

        $this->getJson("/api/empresas/{$empresa->id}")->assertOk()->assertJsonPath('data.cartao_fidelidade.imagem_url', $segunda);

        $this->withToken($token)->post("/api/empresa/cartao-fidelidade/{$id}", ['_method' => 'PUT', 'remover_imagem' => '1'], ['Accept' => 'application/json'])->assertOk();
        $this->assertNull($this->withToken($token)->getJson("/api/empresa/cartao-fidelidade/{$id}")->json('data.imagem_url'));
    }

    public function test_foto_do_cartao_recusa_arquivo_invalido_e_arquivo_grande(): void
    {
        Storage::fake('public');
        [, $token] = $this->loja();
        $id = $this->cartao($token);

        foreach ([UploadedFile::fake()->create('doc.pdf', 20, 'application/pdf'), UploadedFile::fake()->image('grande.jpg', 800, 400)->size(5000)] as $arquivo) {
            $this->app['auth']->forgetGuards();
            $this->withToken($token)->post("/api/empresa/cartao-fidelidade/{$id}", ['_method' => 'PUT', 'imagem' => $arquivo], ['Accept' => 'application/json'])
                ->assertStatus(422)->assertJsonValidationErrors('imagem');
        }
    }

    public function test_falha_ao_guardar_a_foto_avisa_e_mantem_a_foto_anterior(): void
    {
        Storage::fake('public');
        [, $token] = $this->loja();
        $id = (int) $this->withToken($token)->post('/api/empresa/cartao-fidelidade', [
            'titulo' => 'Cartão', 'recompensa_descricao' => 'Pizza grátis', 'pontos_necessarios' => 10,
            'imagem' => UploadedFile::fake()->image('c.jpg', 1200, 600),
        ], ['Accept' => 'application/json'])->assertCreated()->json('data.id');
        $antes = $this->withToken($token)->getJson("/api/empresa/cartao-fidelidade/{$id}")->json('data.imagem_url');

        config(['filesystems.disks.public.root' => __FILE__]);
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->post("/api/empresa/cartao-fidelidade/{$id}", [
            '_method' => 'PUT', 'imagem' => UploadedFile::fake()->image('d.jpg', 1200, 600),
        ], ['Accept' => 'application/json'])->assertStatus(503)->assertJsonPath('success', false);

        $this->assertSame($antes, $this->withToken($token)->getJson("/api/empresa/cartao-fidelidade/{$id}")->json('data.imagem_url'));
    }

    public function test_ficha_do_cliente_traz_contato_pontos_e_historico(): void
    {
        [$empresa, $token] = $this->loja();
        $cartao = $this->cartao($token);
        $cliente = User::factory()->create(['perfil' => 'cliente', 'name' => 'Ana Beatriz Souza', 'email' => 'ana@exemplo.com', 'telefone' => '11999990000', 'data_nascimento' => '1990-05-04']);
        InscricaoEmpresa::create(['user_id' => $cliente->id, 'empresa_id' => $empresa->id, 'data_inscricao' => now()->subMonth(), 'bonus_adesao_resgatado' => false]);
        $this->withToken($token)->postJson("/api/empresa/cartao-fidelidade/{$cartao}/clientes/{$cliente->id}/adicionar-ponto")->assertOk();

        $this->withToken($token)->getJson("/api/empresa/clientes/{$cliente->id}")
            ->assertOk()
            ->assertJsonPath('data.nome', 'Ana Beatriz Souza')
            ->assertJsonPath('data.email', 'ana@exemplo.com')
            ->assertJsonPath('data.telefone', '11999990000')
            ->assertJsonPath('data.data_nascimento', '1990-05-04')
            ->assertJsonPath('data.cartoes.0.recompensa', 'Pizza grátis')
            ->assertJsonPath('data.cartoes.0.pontos', 1)
            ->assertJsonPath('data.cartoes.0.necessarios', 10)
            ->assertJsonCount(1, 'data.historico');
    }

    public function test_loja_nao_ve_ficha_de_cliente_que_nao_e_do_seu_clube(): void
    {
        [$minha, $token] = $this->loja();
        [$outra] = $this->loja();
        $daOutra = User::factory()->create(['perfil' => 'cliente']);
        InscricaoEmpresa::create(['user_id' => $daOutra->id, 'empresa_id' => $outra->id, 'data_inscricao' => now(), 'bonus_adesao_resgatado' => false]);
        $semClube = User::factory()->create(['perfil' => 'cliente']);

        $this->withToken($token)->getJson("/api/empresa/clientes/{$daOutra->id}")->assertNotFound();
        $this->withToken($token)->getJson("/api/empresa/clientes/{$semClube->id}")->assertNotFound();
    }

    public function test_cliente_que_aceitou_a_politica_antiga_precisa_aceitar_de_novo(): void
    {
        $cliente = User::factory()->create(['perfil' => 'cliente']);
        app(ConsentimentoService::class)->registrar($cliente, 'termos', '2026-12-02');
        app(ConsentimentoService::class)->registrar($cliente, 'privacidade', '2026-12-02');

        $this->assertSame(['termos', 'privacidade'], app(ConsentimentoService::class)->pendentes($cliente));
    }
}
