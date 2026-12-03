<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EmpresaHorario extends Model
{
    protected $table = 'empresa_horarios';

    protected $fillable = ['empresa_id', 'dia_semana', 'abre', 'fecha'];

    protected $casts = ['dia_semana' => 'integer'];
}
