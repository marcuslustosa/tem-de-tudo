<?php

namespace App\Console\Commands;

use App\Models\EmpresaEvento;
use Illuminate\Console\Command;

class PodarEventosEmpresa extends Command
{
    protected $signature = 'empresa-eventos:podar {--dias=90 : manter apenas os ultimos N dias}';

    protected $description = 'Apaga contagens de visualizacao/WhatsApp/rota mais antigas que o limite';

    public function handle(): int
    {
        $apagados = EmpresaEvento::query()->where('created_at', '<', now()->subDays(max(1, (int) $this->option('dias'))))->delete();

        $this->info("{$apagados} registros apagados.");

        return self::SUCCESS;
    }
}
