<?php

namespace App\Console\Commands;

use App\Models\BonusAniversario;
use App\Models\Empresa;
use App\Services\BonusAniversarioService;
use DomainException;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProcessarBonusAniversario extends Command
{
    protected $signature = 'bonus:aniversario';

    protected $description = 'Envia o push do bonus de aniversario a quem faz aniversario hoje, uma vez por ano em cada loja';

    public function handle(BonusAniversarioService $servico): int
    {
        $lojas = 0;
        $enviados = 0;

        $empresaIds = BonusAniversario::query()->whereTrue('ativo')->distinct()->pluck('empresa_id');

        foreach (Empresa::query()->with('owner')->whereIn('id', $empresaIds)->cursor() as $empresa) {
            $bonus = $servico->activeCompanyBonus($empresa);

            if (! $bonus || ! $empresa->owner) {
                continue;
            }

            try {
                $resultado = $servico->sendToEligibleCustomers($empresa, $bonus, $empresa->owner, true);
                $lojas++;
                $enviados += (int) ($resultado['delivery']['enviados'] ?? 0);
            } catch (DomainException) {
                continue;
            } catch (\Throwable $e) {
                Log::warning('bonus aniversario falhou para a loja', ['empresa_id' => $empresa->id, 'erro' => $e->getMessage()]);
            }
        }

        $this->info("Lojas processadas: {$lojas}; avisos enviados: {$enviados}");

        return self::SUCCESS;
    }
}
