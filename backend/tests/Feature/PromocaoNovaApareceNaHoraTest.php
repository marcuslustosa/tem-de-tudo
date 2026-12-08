<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\Promocao;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PromocaoNovaApareceNaHoraTest extends TestCase
{
    use RefreshDatabase;

    public function test_campanha_criada_depois_da_primeira_visita_ja_aparece_na_loja(): void
    {
        $empresa = Empresa::factory()->create(['ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);
        $url = "/api/empresas/{$empresa->id}/promocoes";
        $this->getJson($url)->assertOk()->assertJsonCount(0, 'data');

        Promocao::query()->create(['empresa_id' => $empresa->id, 'titulo' => 'Nova', 'descricao' => 'Oferta', 'desconto' => 0, 'ativo' => true]);

        $this->getJson($url)->assertOk()->assertJsonCount(1, 'data');
    }
}
