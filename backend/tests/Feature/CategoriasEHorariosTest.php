<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Empresa;
use App\Models\EmpresaHorario;
use App\Services\AberturaService;
use App\Support\CategoriaPorTexto;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CategoriasEHorariosTest extends TestCase
{
    use RefreshDatabase;

    private const MIGRATION = '2026_12_03_000001_marketplace_categorias_catalogo.php';

    private function rodarMigration(): void
    {
        (require database_path('migrations/' . self::MIGRATION))->up();
    }

    public function test_migration_cria_as_30_categorias_do_spec_sem_duplicar(): void
    {
        $this->rodarMigration();
        $this->rodarMigration();

        $ativas = Categoria::query()->whereTrue('active')->get();

        $this->assertCount(30, $ativas);
        $this->assertCount(30, $ativas->pluck('slug')->unique());
        $this->assertContains('lanchonetes-e-hamburguerias', $ativas->pluck('slug')->all());
        $this->assertContains('corretores-e-imobiliarias', $ativas->pluck('slug')->all());
    }

    public function test_categorias_antigas_ficam_inativas_e_a_rota_publica_lista_so_as_30(): void
    {
        $this->rodarMigration();

        $this->assertSame(0, Categoria::query()->whereTrue('active')->whereIn('slug', ['mercados', 'beleza', 'servicos'])->count());

        $resposta = $this->getJson('/api/categorias')->assertOk();
        $this->assertCount(30, $resposta->json('data'));
    }

    public function test_cada_categoria_tem_tipo_valido(): void
    {
        $this->rodarMigration();

        $invalidas = Categoria::query()->whereTrue('active')->whereNotIn('tipo', ['produto', 'servico', 'ambos'])->count();

        $this->assertSame(0, $invalidas);
    }

    public function test_empresa_existente_recebe_categoria_id_pelo_texto_livre(): void
    {
        $empresa = Empresa::factory()->create(['categoria' => 'Hamburgueria', 'ramo' => null]);
        $viaRamo = Empresa::factory()->create(['categoria' => null, 'ramo' => 'Farmácia']);
        $sem = Empresa::factory()->create(['categoria' => 'Assunto sem correspondencia', 'ramo' => null]);
        DB::table('empresas')->update(['categoria_id' => null]);

        $this->rodarMigration();

        $id = fn (string $slug) => Categoria::query()->where('slug', $slug)->value('id');
        $this->assertSame($id('lanchonetes-e-hamburguerias'), Empresa::find($empresa->id)->categoria_id);
        $this->assertSame($id('farmacias'), Empresa::find($viaRamo->id)->categoria_id);
        $this->assertNull(Empresa::find($sem->id)->categoria_id);
    }

    public function test_empresa_nova_recebe_categoria_id_pelo_texto_ao_salvar(): void
    {
        $pizzaria = Empresa::factory()->create(['categoria' => 'Pizzaria Bella', 'ramo' => null]);
        $manual = Empresa::factory()->create(['categoria' => 'Pizzaria', 'ramo' => null, 'categoria_id' => Categoria::query()->where('slug', 'oticas')->value('id')]);

        $this->assertSame(Categoria::query()->where('slug', 'pizzarias')->value('id'), $pizzaria->fresh()->categoria_id);
        $this->assertSame(Categoria::query()->where('slug', 'oticas')->value('id'), $manual->fresh()->categoria_id, 'categoria escolhida a mao nao e sobrescrita');
    }

    public function test_trocar_o_texto_da_categoria_atualiza_o_categoria_id_automatico(): void
    {
        $empresa = Empresa::factory()->create(['categoria' => 'Pizzaria', 'ramo' => null]);

        $empresa->update(['categoria' => 'Padaria', 'categoria_id' => null]);

        $this->assertSame(Categoria::query()->where('slug', 'padarias')->value('id'), $empresa->fresh()->categoria_id);
    }

    public function test_texto_livre_vira_slug_da_categoria(): void
    {
        $this->assertSame('restaurantes', CategoriaPorTexto::slug('Restaurante'));
        $this->assertSame('restaurantes', CategoriaPorTexto::slug('Alimentação'));
        $this->assertSame('moda-e-acessorios', CategoriaPorTexto::slug('Moda/Beleza'));
        $this->assertSame('clinicas-e-consultorios', CategoriaPorTexto::slug('Saúde e Bem-estar'));
        $this->assertSame('reparos-e-manutencao', CategoriaPorTexto::slug('Servicos'));
        $this->assertSame('saloes-e-barbearias', CategoriaPorTexto::slug('SALÃO DE BELEZA'));
        $this->assertNull(CategoriaPorTexto::slug('Assunto sem correspondencia'));
        $this->assertNull(CategoriaPorTexto::slug(''));
    }

    private function empresaComHorarios(array $linhas): Empresa
    {
        $empresa = Empresa::factory()->create();

        foreach ($linhas as [$dia, $abre, $fecha]) {
            EmpresaHorario::create(['empresa_id' => $empresa->id, 'dia_semana' => $dia, 'abre' => $abre, 'fecha' => $fecha]);
        }

        return $empresa->fresh();
    }

    private function agora(string $quando): Carbon
    {
        return Carbon::parse($quando, 'America/Sao_Paulo');
    }

    public function test_aberto_agora_dentro_do_expediente(): void
    {
        // 2026-12-07 e uma segunda-feira (dia_semana 1)
        $empresa = $this->empresaComHorarios([[1, '09:00', '18:00']]);
        $servico = new AberturaService();

        $this->assertTrue($servico->abertoAgora($empresa, $this->agora('2026-12-07 10:30')));
        $this->assertFalse($servico->abertoAgora($empresa, $this->agora('2026-12-07 18:00')));
        $this->assertFalse($servico->abertoAgora($empresa, $this->agora('2026-12-07 08:59')));
    }

    public function test_aberto_agora_cruzando_meia_noite(): void
    {
        // bar: segunda 18:00 ate terca 02:00
        $empresa = $this->empresaComHorarios([[1, '18:00', '02:00']]);
        $servico = new AberturaService();

        $this->assertTrue($servico->abertoAgora($empresa, $this->agora('2026-12-07 23:00')));
        $this->assertTrue($servico->abertoAgora($empresa, $this->agora('2026-12-08 01:00')));
        $this->assertFalse($servico->abertoAgora($empresa, $this->agora('2026-12-08 02:00')));
        $this->assertFalse($servico->abertoAgora($empresa, $this->agora('2026-12-08 18:30')));
    }

    public function test_fechado_em_dia_sem_expediente(): void
    {
        $empresa = $this->empresaComHorarios([[1, '09:00', '18:00']]);

        $this->assertFalse((new AberturaService())->abertoAgora($empresa, $this->agora('2026-12-08 10:00')));
    }

    public function test_empresa_sem_horarios_conta_como_nao_informado(): void
    {
        $empresa = Empresa::factory()->create();

        $this->assertFalse((new AberturaService())->abertoAgora($empresa, $this->agora('2026-12-07 10:00')));
    }

    public function test_aceita_hora_com_segundos_e_fuso_diferente_do_utc(): void
    {
        $empresa = $this->empresaComHorarios([[1, '09:00:00', '18:00:00']]);

        // 13:00 UTC = 10:00 em Sao Paulo
        $this->assertTrue((new AberturaService())->abertoAgora($empresa, Carbon::parse('2026-12-07 13:00', 'UTC')));
    }

    public function test_migration_nao_quebra_quando_rodada_sem_tabelas_opcionais(): void
    {
        DB::statement('DROP TABLE IF EXISTS empresa_horarios');

        $this->rodarMigration();

        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable('empresa_horarios'));
    }
}
