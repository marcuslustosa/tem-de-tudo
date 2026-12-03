<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmpresaEvento extends Model
{
    public const TIPOS = ['visualizacao', 'whatsapp', 'rota'];

    public const UPDATED_AT = null;

    protected $table = 'empresa_eventos';

    protected $fillable = ['empresa_id', 'tipo'];
}
