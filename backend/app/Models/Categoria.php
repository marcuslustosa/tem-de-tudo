<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Categoria extends Model
{
    use \App\Models\Concerns\PgSafeBooleans;
    use HasFactory;

    protected $table = 'categorias';

    protected $fillable = [
        'name',
        'slug',
        'active',
        'position',
        'parent_id',
        'icone',
        'tipo',
    ];

    protected $casts = [
        'active' => 'boolean',
        'position' => 'integer',
    ];
}

