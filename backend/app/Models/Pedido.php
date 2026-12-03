<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pedido extends Model
{
    public const STATUS = ['recebido', 'preparando', 'pronto', 'entregue', 'cancelado'];

    /** Para onde cada status pode ir quando a loja atualiza. */
    public const PROXIMOS = [
        'recebido' => ['preparando', 'cancelado'],
        'preparando' => ['pronto', 'cancelado'],
        'pronto' => ['entregue'],
        'entregue' => [],
        'cancelado' => [],
    ];

    protected $fillable = ['empresa_id', 'cliente_id', 'status', 'total_centavos', 'observacao'];

    protected $casts = ['total_centavos' => 'integer'];

    public function itens(): HasMany
    {
        return $this->hasMany(PedidoItem::class);
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cliente_id');
    }

    public function emAberto(): bool
    {
        return in_array($this->status, ['recebido', 'preparando', 'pronto'], true);
    }
}
