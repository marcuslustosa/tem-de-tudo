<?php

namespace App\Console\Commands;

use App\Models\Promocao;
use App\Services\PromocaoInstantaneaService;
use DomainException;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class EnviarPromocoesAgendadas extends Command
{
    protected $signature = 'promocoes:enviar-agendadas';

    protected $description = 'Envia o push das campanhas agendadas cujo inicio chegou, uma única vez';

    public function handle(PromocaoInstantaneaService $servico): int
    {
        $enviadas = 0;

        $candidatas = Promocao::query()
            ->whereNotNull('inicio_em')
            ->where('inicio_em', '<=', now())
            ->whereNull('envio_agendado_em')
            ->whereNull('data_envio')
            ->whereTrue('ativo')
            ->orderBy('inicio_em')
            ->limit(200)
            ->pluck('id');

        foreach ($candidatas as $id) {
            $reservada = Promocao::query()->whereKey($id)->whereNull('envio_agendado_em')->update(['envio_agendado_em' => now()]);

            if ($reservada !== 1) {
                continue;
            }

            $promocao = Promocao::query()->with('empresa.owner')->find($id);

            if (! $promocao || ! $promocao->empresa?->owner || ! $promocao->isOperationallyAvailable()) {
                continue;
            }

            try {
                $servico->sendPromotion($promocao->empresa, $promocao, $promocao->empresa->owner);
                $enviadas++;
            } catch (DomainException $e) {
                Log::info('push agendado não enviado', ['promocao_id' => $id, 'motivo' => $e->getMessage()]);
            } catch (\Throwable $e) {
                Log::warning('push agendado falhou', ['promocao_id' => $id, 'erro' => $e->getMessage()]);
            }
        }

        $this->info("Campanhas enviadas: {$enviadas}");

        return self::SUCCESS;
    }
}
