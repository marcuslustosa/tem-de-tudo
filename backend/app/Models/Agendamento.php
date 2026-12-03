<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Agendamento extends Model
{
    public const CONFIRMADO = 'confirmado';
    public const CANCELADO = 'cancelado';

    protected $table = 'agendamentos';

    protected $fillable = ['empresa_id', 'user_id', 'produto_id', 'inicio', 'fim', 'status'];

    protected $casts = ['inicio' => 'datetime', 'fim' => 'datetime'];

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function servico(): BelongsTo
    {
        return $this->belongsTo(Produto::class, 'produto_id');
    }
}
