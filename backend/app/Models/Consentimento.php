<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Consentimento extends Model
{
    protected $table = 'consentimentos';

    protected $fillable = ['user_id', 'tipo', 'versao', 'aceito_em'];

    protected $casts = ['aceito_em' => 'datetime'];
}
