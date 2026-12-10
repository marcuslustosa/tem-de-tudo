<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AcessoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AcessoController extends Controller
{
    public function __construct(private AcessoService $acessos)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $dados = $request->validate(['busca' => 'required|string|min:2|max:100']);

        return response()->json(['success' => true, 'data' => $this->acessos->buscar($dados['busca'])]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $usuario = User::query()->find($id);
        if (! $usuario || ! $this->acessos->podeGerenciar($usuario)) {
            return response()->json(['success' => false, 'message' => 'Conta não encontrada.'], 404);
        }

        $dados = $request->validate([
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($usuario->id)],
            'senha' => 'sometimes|nullable|string|min:8|max:128',
            'gerar_senha' => 'sometimes|boolean',
        ]);
        $gerar = (bool) ($dados['gerar_senha'] ?? false);
        $email = isset($dados['email']) ? mb_strtolower(trim($dados['email'])) : null;
        $senha = $dados['senha'] ?? null;
        if ($email === null && $senha === null && ! $gerar) {
            return response()->json(['success' => false, 'message' => 'Informe o novo e-mail ou a nova senha.', 'errors' => ['email' => ['Nada para alterar.']]], 422);
        }

        $resultado = $this->acessos->atualizar($usuario, $email, $gerar ? null : $senha, $gerar);

        AuditLog::logEvent('admin_alterou_acesso', (int) $request->user()->id, $request, [
            'alvo_id' => $usuario->id,
            'email_alterado' => $email !== null,
            'senha_alterada' => $gerar || $senha !== null,
        ]);

        return response()->json(['success' => true, 'message' => 'Acesso atualizado.', 'data' => $resultado]);
    }
}
