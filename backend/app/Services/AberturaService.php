<?php

namespace App\Services;

use App\Models\Empresa;
use Carbon\CarbonInterface;

class AberturaService
{
    private const FUSO = 'America/Sao_Paulo';

    public function abertoAgora(Empresa $empresa, CarbonInterface $agora): bool
    {
        return $this->abertoComHorarios($empresa->horarios, $agora);
    }

    /**
     * @return array{horarios: list<array{dia_semana: int, abre: string, fecha: string}>, aberto_agora: bool|null}
     */
    public function resumo(Empresa $empresa, CarbonInterface $agora): array
    {
        $horarios = $empresa->horarios()->orderBy('dia_semana')->orderBy('abre')->get()
            ->map(fn ($h) => ['dia_semana' => (int) $h->dia_semana, 'abre' => substr((string) $h->abre, 0, 5), 'fecha' => substr((string) $h->fecha, 0, 5)])
            ->values()->all();

        return ['horarios' => $horarios, 'aberto_agora' => $horarios ? $this->abertoComHorarios($horarios, $agora) : null];
    }

    /**
     * @param iterable<array{dia_semana: int|string, abre: string, fecha: string}|\ArrayAccess> $horarios
     */
    public function abertoComHorarios(iterable $horarios, CarbonInterface $agora): bool
    {
        $local = $agora->copy()->setTimezone(self::FUSO);
        $hoje = $local->dayOfWeek;
        $ontem = ($hoje + 6) % 7;
        $minuto = $local->hour * 60 + $local->minute;

        foreach ($horarios as $horario) {
            $abre = $this->minutos($horario['abre']);
            $fecha = $this->minutos($horario['fecha']);
            $dia = (int) $horario['dia_semana'];

            if ($abre < $fecha) {
                if ($dia === $hoje && $minuto >= $abre && $minuto < $fecha) {
                    return true;
                }
            } elseif ($fecha < $abre) {
                if (($dia === $hoje && $minuto >= $abre) || ($dia === $ontem && $minuto < $fecha)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function minutos(string $hora): int
    {
        [$h, $m] = array_map('intval', explode(':', $hora) + [0, 0]);

        return $h * 60 + $m;
    }
}
