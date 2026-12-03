<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Comissao extends Model
{
    protected $table = 'comissoes';

    protected $fillable = ['revenda_id', 'empresa_id', 'valor_centavos', 'status', 'competencia'];

    protected $casts = ['valor_centavos' => 'integer'];

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }
}
