<?php

namespace App\Services;

use App\Exceptions\HorarioIndisponivel;
use App\Models\Agendamento;
use App\Models\Empresa;
use App\Models\Produto;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class AgendamentoService
{
    private const FUSO = 'America/Sao_Paulo';
    private const PASSO_VERIFICACAO_MIN = 15;
    private const PASSO_GRADE_MIN = 30;

    public function __construct(private readonly AberturaService $abertura)
    {
    }

    /** @throws HorarioIndisponivel */
    public function reservar(Empresa $empresa, User $cliente, Produto $servico, CarbonInterface $inicio): Agendamento
    {
        [$inicio, $fim] = $this->janela($empresa, $servico, $inicio);

        return DB::transaction(function () use ($empresa, $cliente, $servico, $inicio, $fim) {
            // Serializa as reservas da mesma loja no PostgreSQL (no SQLite o proprio banco ja e serial).
            Empresa::query()->whereKey($empresa->id)->lockForUpdate()->first();

            if ($this->ocupado($empresa->id, $inicio, $fim)) {
                throw new HorarioIndisponivel('ocupado');
            }

            try {
                return Agendamento::query()->create([
                    'empresa_id' => $empresa->id,
                    'user_id' => $cliente->id,
                    'produto_id' => $servico->id,
                    'inicio' => $inicio,
                    'fim' => $fim,
                    'status' => Agendamento::CONFIRMADO,
                ]);
            } catch (UniqueConstraintViolationException) {
                throw new HorarioIndisponivel('ocupado');
            }
        });
    }

    /** @return list<string> horarios iniciais livres do dia (HH:MM, horario de Sao Paulo) */
    public function horariosLivres(Empresa $empresa, Produto $servico, CarbonInterface $dia): array
    {
        $comeco = Carbon::instance($dia)->setTimezone(self::FUSO)->startOfDay();
        $livres = [];

        for ($minuto = 0; $minuto < 24 * 60; $minuto += self::PASSO_GRADE_MIN) {
            $inicio = $comeco->copy()->addMinutes($minuto);

            try {
                [$ini, $fim] = $this->janela($empresa, $servico, $inicio);
            } catch (HorarioIndisponivel) {
                continue;
            }

            if (! $this->ocupado($empresa->id, $ini, $fim)) {
                $livres[] = $inicio->format('H:i');
            }
        }

        return $livres;
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     * @throws HorarioIndisponivel
     */
    private function janela(Empresa $empresa, Produto $servico, CarbonInterface $inicio): array
    {
        if ((int) $servico->empresa_id !== (int) $empresa->id || $servico->tipo !== 'servico' || ! $servico->duracao_min) {
            throw new HorarioIndisponivel('servico_invalido');
        }

        $inicio = Carbon::instance($inicio)->setSecond(0)->setMicro(0)->setTimezone(config('app.timezone'));
        $fim = $inicio->copy()->addMinutes((int) $servico->duracao_min);

        if ($inicio->lte(now())) {
            throw new HorarioIndisponivel('passado');
        }

        for ($ponto = $inicio->copy(); $ponto->lt($fim); $ponto->addMinutes(self::PASSO_VERIFICACAO_MIN)) {
            if (! $this->abertura->abertoComHorarios($empresa->horarios, $ponto)) {
                throw new HorarioIndisponivel('fora_do_expediente');
            }
        }

        return [$inicio, $fim];
    }

    private function ocupado(int $empresaId, CarbonInterface $inicio, CarbonInterface $fim): bool
    {
        return Agendamento::query()
            ->where('empresa_id', $empresaId)
            ->where('status', Agendamento::CONFIRMADO)
            ->where('inicio', '<', $fim)
            ->where('fim', '>', $inicio)
            ->exists();
    }
}
