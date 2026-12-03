<?php

namespace App\Console\Commands;

use App\Jobs\GeocodificarEmpresa;
use App\Models\Empresa;
use Illuminate\Console\Command;

class GeocodificarEmpresas extends Command
{
    protected $signature = 'empresas:geocodificar {--limite=500 : maximo de empresas enfileiradas}';

    protected $description = 'Enfileira a geocodificacao das empresas que tem endereco e ainda nao tem coordenadas';

    public function handle(): int
    {
        $ids = Empresa::query()
            ->whereNull('latitude')
            ->whereNotNull('endereco')
            ->where('endereco', '!=', '')
            ->orderBy('id')
            ->limit(max(1, (int) $this->option('limite')))
            ->pluck('id');

        foreach ($ids as $id) {
            GeocodificarEmpresa::dispatch($id);
        }

        $this->info("{$ids->count()} empresas enfileiradas.");

        return self::SUCCESS;
    }
}
