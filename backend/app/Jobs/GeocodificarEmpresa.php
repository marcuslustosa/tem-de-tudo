<?php

namespace App\Jobs;

use App\Models\Empresa;
use App\Services\GeocodificacaoService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\RateLimited;

class GeocodificarEmpresa implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 5;

    public function __construct(public int $empresaId)
    {
        $this->afterCommit = true;
    }

    /** @return list<object> */
    public function middleware(): array
    {
        return [new RateLimited('geocoder')];
    }

    public function handle(GeocodificacaoService $servico): void
    {
        $empresa = Empresa::find($this->empresaId);

        if ($empresa === null || blank($empresa->endereco)) {
            return;
        }

        $coordenadas = $servico->coordenadas($empresa->endereco);

        if ($coordenadas === null) {
            return;
        }

        $empresa->forceFill(['latitude' => $coordenadas['lat'], 'longitude' => $coordenadas['lng']])->saveQuietly();
    }
}
