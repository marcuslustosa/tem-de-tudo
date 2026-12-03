<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\Produto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CardapioLojaTest extends TestCase
{
    use RefreshDatabase;

    private function loja(): array
    {
        $dono = User::factory()->create(['perfil' => 'empresa', 'status' => 'ativo']);
        $empresa = Empresa::factory()->create(['owner_id' => $dono->id, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);
        $this->app['auth']->forgetGuards();

        return [$empresa, ['Authorization' => 'Bearer ' . $dono->createToken('t')->plainTextToken, 'Accept' => 'application/json']];
    }

    public function test_loja_lista_o_proprio_cardapio_incluindo_pausados_e_sem_servicos(): void
    {
        [$empresa, $cab] = $this->loja();
        [$outra] = $this->loja();
        Produto::create(['empresa_id' => $empresa->id, 'nome' => 'Pizza', 'preco' => 40, 'ativo' => true, 'tipo' => 'produto']);
        Produto::create(['empresa_id' => $empresa->id, 'nome' => 'Pausado', 'preco' => 10, 'ativo' => false, 'tipo' => 'produto']);
        Produto::create(['empresa_id' => $empresa->id, 'nome' => 'Corte', 'preco' => 30, 'ativo' => true, 'tipo' => 'servico', 'duracao_min' => 30]);
        Produto::create(['empresa_id' => $outra->id, 'nome' => 'Alheio', 'preco' => 5, 'ativo' => true, 'tipo' => 'produto']);

        $nomes = array_column($this->withHeaders($cab)->getJson('/api/empresa/produtos')->assertOk()->json('data'), 'nome');

        sort($nomes);
        $this->assertSame(['Pausado', 'Pizza'], $nomes);
    }

    public function test_foto_do_produto_so_pela_loja_dona(): void
    {
        Storage::fake('public');
        [$empresa, $cab] = $this->loja();
        $meu = Produto::create(['empresa_id' => $empresa->id, 'nome' => 'Pizza', 'preco' => 40, 'ativo' => true, 'tipo' => 'produto']);
        [$outra, $cabOutra] = $this->loja();

        $this->withHeaders($cabOutra)->post("/api/empresa/produtos/{$meu->id}/imagem", ['image' => UploadedFile::fake()->image('p.jpg', 400, 400)])->assertNotFound();
        $this->app['auth']->forgetGuards();
        $url = $this->withHeaders($cab)->post("/api/empresa/produtos/{$meu->id}/imagem", ['image' => UploadedFile::fake()->image('p.jpg', 400, 400)])->assertOk()->json('data.imagem');

        $this->assertStringStartsWith('/storage/produtos/', $url);
        $this->assertSame($url, $meu->fresh()->imagem);
        $this->assertSame($url, $meu->fresh()->imagem_url);
        $this->withHeaders($cab)->post("/api/empresa/produtos/{$meu->id}/imagem", ['image' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])->assertStatus(422);
    }
}
