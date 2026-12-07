<?php

namespace App\Http\Controllers;

use App\Services\ContatoComercialService;
use Illuminate\Http\JsonResponse;

class ContatoController extends Controller
{
    public function __invoke(ContatoComercialService $contato): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $contato->whatsapp()]);
    }
}
