<?php

namespace Tests\Feature;

use App\Exceptions\HorarioIndisponivel;
use App\Models\Agendamento;
use App\Models\Empresa;
use App\Models\EmpresaHorario;
use App\Models\Produto;
use App\Models\User;
use App\Services\AgendamentoService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AgendamentoTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $loja;
    private Produto $servico;
    private User $cliente;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2026-12-02 12:00', 'America/Sao_Paulo')->utc());

        $this->loja = Empresa::factory()->create(['nome' => 'Barbearia Central', 'endereco' => 'Rua A, 10', 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);
        // segunda-feira (dia 1), das 09:00 as 18:00
        EmpresaHorario::create(['empresa_id' => $this->loja->id, 'dia_semana' => 1, 'abre' => '09:00', 'fecha' => '18:00']);
        $this->servico = Produto::create(['empresa_id' => $this->loja->id, 'nome' => 'Corte', 'preco' => 50, 'tipo' => 'servico', 'duracao_min' => 60, 'ativo' => true]);
        $this->cliente = User::factory()->create(['perfil' => 'cliente', 'status' => 'ativo', 'name' => 'Joana Silva']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function sp(string $quando): Carbon
    {
        return Carbon::parse($quando, 'America/Sao_Paulo');
    }

    private function reservar(string $quando, ?User $cliente = null): Agendamento
    {
        return app(AgendamentoService::class)->reservar($this->loja->fresh(), $cliente ?? $this->cliente, $this->servico, $this->sp($quando));
    }

    private function motivo(callable $fazer): string
    {
        try {
            $fazer();
        } catch (HorarioIndisponivel $e) {
            return $e->motivo;
        }

        return 'reservou';
    }

    private function headers(User $user): array
    {
        return ['Authorization' => 'Bearer ' . $user->createToken('agenda')->plainTextToken, 'Accept' => 'application/json'];
    }

    public function test_reserva_cria_agendamento_com_fim_pela_duracao_do_servico(): void
    {
        $ag = $this->reservar('2026-12-07 10:00');

        $this->assertSame('confirmado', $ag->status);
        $this->assertTrue($ag->inicio->equalTo(Carbon::parse('2026-12-07 13:00', 'UTC')));
        $this->assertTrue($ag->fim->equalTo(Carbon::parse('2026-12-07 14:00', 'UTC')));
    }

    public function test_dois_clientes_no_mesmo_horario_so_um_reserva(): void
    {
        $outro = User::factory()->create(['perfil' => 'cliente', 'status' => 'ativo']);
        $this->reservar('2026-12-07 10:00');

        $this->assertSame('ocupado', $this->motivo(fn () => $this->reservar('2026-12-07 10:00', $outro)));
        $this->assertSame(1, Agendamento::query()->count());
    }

    public function test_horario_sobreposto_e_recusado_e_o_colado_e_aceito(): void
    {
        $this->reservar('2026-12-07 10:00');

        $this->assertSame('ocupado', $this->motivo(fn () => $this->reservar('2026-12-07 10:30')));
        $this->assertSame('ocupado', $this->motivo(fn () => $this->reservar('2026-12-07 09:30')));
        $this->assertSame('reservou', $this->motivo(fn () => $this->reservar('2026-12-07 11:00')));
        $this->assertSame('reservou', $this->motivo(fn () => $this->reservar('2026-12-07 09:00')));
    }

    public function test_horario_no_passado_e_recusado(): void
    {
        Carbon::setTestNow($this->sp('2026-12-07 12:00')->utc());

        $this->assertSame('passado', $this->motivo(fn () => $this->reservar('2026-12-07 10:00')));
        $this->assertSame('passado', $this->motivo(fn () => $this->reservar('2026-12-07 12:00')));
    }

    public function test_horario_fora_do_expediente_e_recusado(): void
    {
        $this->assertSame('fora_do_expediente', $this->motivo(fn () => $this->reservar('2026-12-07 08:00')));
        $this->assertSame('fora_do_expediente', $this->motivo(fn () => $this->reservar('2026-12-07 17:30')));
        $this->assertSame('fora_do_expediente', $this->motivo(fn () => $this->reservar('2026-12-08 10:00')));
        $this->assertSame('reservou', $this->motivo(fn () => $this->reservar('2026-12-07 17:00')));
    }

    public function test_pausa_no_meio_do_servico_conta_como_fora_do_expediente(): void
    {
        EmpresaHorario::query()->where('empresa_id', $this->loja->id)->delete();
        EmpresaHorario::create(['empresa_id' => $this->loja->id, 'dia_semana' => 1, 'abre' => '09:00', 'fecha' => '12:00']);
        EmpresaHorario::create(['empresa_id' => $this->loja->id, 'dia_semana' => 1, 'abre' => '13:00', 'fecha' => '18:00']);

        $this->assertSame('fora_do_expediente', $this->motivo(fn () => $this->reservar('2026-12-07 11:30')));
        $this->assertSame('reservou', $this->motivo(fn () => $this->reservar('2026-12-07 13:00')));
    }

    public function test_so_reserva_servico_da_propria_loja(): void
    {
        $comum = Produto::create(['empresa_id' => $this->loja->id, 'nome' => 'Shampoo', 'preco' => 30, 'tipo' => 'produto', 'ativo' => true]);
        $outraLoja = Empresa::factory()->create();
        $alheio = Produto::create(['empresa_id' => $outraLoja->id, 'nome' => 'Corte', 'preco' => 40, 'tipo' => 'servico', 'duracao_min' => 30, 'ativo' => true]);
        $servico = app(AgendamentoService::class);
        $quando = $this->sp('2026-12-07 10:00');

        $this->assertSame('servico_invalido', $this->motivo(fn () => $servico->reservar($this->loja, $this->cliente, $comum, $quando)));
        $this->assertSame('servico_invalido', $this->motivo(fn () => $servico->reservar($this->loja, $this->cliente, $alheio, $quando)));
    }

    public function test_banco_impede_duas_reservas_confirmadas_no_mesmo_inicio(): void
    {
        $linha = ['empresa_id' => $this->loja->id, 'user_id' => $this->cliente->id, 'produto_id' => $this->servico->id, 'inicio' => '2026-12-07 13:00:00', 'fim' => '2026-12-07 14:00:00', 'status' => 'confirmado', 'created_at' => now(), 'updated_at' => now()];
        DB::table('agendamentos')->insert($linha);

        $this->expectException(QueryException::class);
        DB::table('agendamentos')->insert($linha);
    }

    public function test_cancelar_libera_o_horario(): void
    {
        $ag = $this->reservar('2026-12-07 10:00');

        $this->withHeaders($this->headers($this->cliente))->deleteJson("/api/cliente/agendamentos/{$ag->id}")->assertOk();

        $this->assertSame('cancelado', $ag->fresh()->status);
        $this->assertSame('reservou', $this->motivo(fn () => $this->reservar('2026-12-07 10:00')));
    }

    public function test_endpoint_cria_agendamento_para_cliente_logado(): void
    {
        $resposta = $this->withHeaders($this->headers($this->cliente))->postJson('/api/cliente/agendamentos', [
            'empresa_id' => $this->loja->id,
            'servico_id' => $this->servico->id,
            'inicio' => '2026-12-07T10:00:00-03:00',
        ])->assertCreated();

        $resposta->assertJsonPath('data.status', 'confirmado');
        $this->assertStringContainsString('/api/cliente/agendamentos/' . $resposta->json('data.id') . '.ics', $resposta->json('data.ics_url'));
    }

    public function test_endpoint_devolve_422_com_motivo_quando_horario_indisponivel(): void
    {
        $this->reservar('2026-12-07 10:00');

        $this->withHeaders($this->headers($this->cliente))->postJson('/api/cliente/agendamentos', [
            'empresa_id' => $this->loja->id,
            'servico_id' => $this->servico->id,
            'inicio' => '2026-12-07T10:00:00-03:00',
        ])->assertStatus(422)->assertJsonPath('motivo', 'ocupado');
    }

    public function test_endpoint_exige_login_de_cliente(): void
    {
        $this->postJson('/api/cliente/agendamentos', [])->assertStatus(401);
    }

    public function test_horarios_livres_listam_so_o_que_cabe_e_esta_livre(): void
    {
        $this->reservar('2026-12-07 10:00');

        $livres = $this->getJson("/api/empresas/{$this->loja->id}/horarios-livres?data=2026-12-07&servico_id={$this->servico->id}")
            ->assertOk()->json('data');

        $this->assertContains('09:00', $livres);
        $this->assertContains('11:00', $livres);
        $this->assertContains('17:00', $livres);
        $this->assertNotContains('10:00', $livres);
        $this->assertNotContains('09:30', $livres);
        $this->assertNotContains('17:30', $livres);
        $this->assertNotContains('08:00', $livres);
    }

    public function test_horarios_livres_valida_a_data(): void
    {
        $this->getJson("/api/empresas/{$this->loja->id}/horarios-livres?data=ontem&servico_id={$this->servico->id}")->assertStatus(422);
    }

    public function test_cliente_baixa_o_ics_do_proprio_agendamento_e_nao_o_de_outro(): void
    {
        $ag = $this->reservar('2026-12-07 10:00');
        $outro = User::factory()->create(['perfil' => 'cliente', 'status' => 'ativo']);

        $propria = $this->withHeaders($this->headers($this->cliente))->get("/api/cliente/agendamentos/{$ag->id}.ics")->assertOk();
        $this->assertStringContainsString('text/calendar', $propria->headers->get('Content-Type'));
        $this->assertStringContainsString('SUMMARY:Corte - Barbearia Central', $propria->getContent());
        $this->assertStringContainsString('DTSTART:20261207T130000Z', $propria->getContent());

        $this->app['auth']->forgetGuards();
        $this->withHeaders($this->headers($outro))->get("/api/cliente/agendamentos/{$ag->id}.ics")->assertStatus(404);
    }

    public function test_empresa_define_expediente_e_le_de_volta(): void
    {
        $dono = User::factory()->create(['perfil' => 'empresa', 'status' => 'ativo']);
        Empresa::factory()->create(['owner_id' => $dono->id, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);
        $h = $this->headers($dono);

        $this->withHeaders($h)->putJson('/api/empresa/horarios', ['horarios' => [
            ['dia_semana' => 2, 'abre' => '08:00', 'fecha' => '12:00'],
            ['dia_semana' => 2, 'abre' => '13:00', 'fecha' => '18:00'],
            ['dia_semana' => 5, 'abre' => '18:00', 'fecha' => '02:00'],
        ]])->assertOk();

        $lidos = $this->withHeaders($h)->getJson('/api/empresa/horarios')->assertOk()->json('data');
        $this->assertCount(3, $lidos);
        $this->assertSame('08:00', $lidos[0]['abre']);
    }

    public function test_expediente_invalido_retorna_422(): void
    {
        $dono = User::factory()->create(['perfil' => 'empresa', 'status' => 'ativo']);
        Empresa::factory()->create(['owner_id' => $dono->id, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);
        $h = $this->headers($dono);

        $this->withHeaders($h)->putJson('/api/empresa/horarios', ['horarios' => [['dia_semana' => 9, 'abre' => '08:00', 'fecha' => '12:00']]])->assertStatus(422);
        $this->withHeaders($h)->putJson('/api/empresa/horarios', ['horarios' => [['dia_semana' => 1, 'abre' => '8h', 'fecha' => '12:00']]])->assertStatus(422);
        $this->withHeaders($h)->putJson('/api/empresa/horarios', ['horarios' => [['dia_semana' => 1, 'abre' => '09:00', 'fecha' => '09:00']]])->assertStatus(422);
    }

    public function test_cadastro_de_servico_valida_a_duracao_quando_informada(): void
    {
        $dono = User::factory()->create(['perfil' => 'empresa', 'status' => 'ativo']);
        $empresa = Empresa::factory()->create(['owner_id' => $dono->id, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);
        $h = $this->headers($dono);

        $this->withHeaders($h)->postJson('/api/empresa/produtos', ['nome' => 'Escova', 'preco' => 40, 'tipo' => 'servico', 'duracao_min' => 3])->assertStatus(422);
        $this->withHeaders($h)->postJson('/api/empresa/produtos', ['nome' => 'Escova', 'preco' => 40, 'tipo' => 'servico', 'duracao_min' => 45])->assertSuccessful();

        $this->assertSame(45, (int) Produto::query()->where('empresa_id', $empresa->id)->where('nome', 'Escova')->value('duracao_min'));
    }

    public function test_agenda_assinavel_da_loja_usa_token_e_mostra_so_o_primeiro_nome(): void
    {
        $this->reservar('2026-12-07 10:00');
        $token = $this->loja->fresh()->tokenDaAgenda();

        $resposta = $this->get("/api/agenda/{$token}.ics")->assertOk();

        $this->assertStringContainsString('text/calendar', $resposta->headers->get('Content-Type'));
        $this->assertStringContainsString('Corte - Joana', $resposta->getContent());
        $this->assertStringNotContainsString('Silva', $resposta->getContent());
        $this->assertSame($token, $this->loja->fresh()->tokenDaAgenda(), 'token estavel');
        $this->get('/api/agenda/' . str_repeat('x', 40) . '.ics')->assertStatus(404);
    }

    public function test_empresa_lista_so_os_proprios_servicos(): void
    {
        $dono = User::factory()->create(['perfil' => 'empresa', 'status' => 'ativo']);
        $minha = Empresa::factory()->create(['owner_id' => $dono->id, 'ativo' => true, 'status' => Empresa::STATUS_ACTIVE]);
        Produto::create(['empresa_id' => $minha->id, 'nome' => 'Escova', 'preco' => 40, 'tipo' => 'servico', 'duracao_min' => 45, 'ativo' => true]);
        Produto::create(['empresa_id' => $minha->id, 'nome' => 'Shampoo', 'preco' => 30, 'tipo' => 'produto', 'ativo' => true]);

        $nomes = array_column($this->withHeaders($this->headers($dono))->getJson('/api/empresa/servicos')->assertOk()->json('data'), 'nome');

        $this->assertSame(['Escova'], $nomes);
    }

    public function test_telas_de_agendamento_existem_no_front(): void
    {
        $js = (string) file_get_contents(public_path('js/stitch-app.js'));
        $detalhe = (string) file_get_contents(public_path('detalhe_do_parceiro.html'));

        $this->assertStringContainsString('id="agendarBox"', $detalhe);
        $this->assertStringContainsString('async function montarAgendamento', $js);
        $this->assertStringContainsString("montarAgendamento(selectedCompanyId)", $js);
        $this->assertFileExists(public_path('agenda_loja.html'));
        $this->assertStringContainsString('agenda_loja: empresa.agendaLoja', $js);
        $this->assertStringContainsString('/agenda_loja.html', (string) file_get_contents(public_path('dashboard_parceiro.html')));
    }
}
