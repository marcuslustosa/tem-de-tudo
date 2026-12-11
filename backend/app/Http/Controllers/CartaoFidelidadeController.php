<?php

namespace App\Http\Controllers;

use App\Models\CartaoFidelidade;
use App\Models\Empresa;
use App\Models\User;
use App\Services\CartaoFidelidadeService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class CartaoFidelidadeController extends Controller
{
    public function __construct(
        private readonly CartaoFidelidadeService $cartaoService
    ) {
    }

    public function index(): JsonResponse
    {
        $empresa = $this->resolveOwnedEmpresa(Auth::user());
        if (!$empresa) {
            return $this->empresaNaoEncontrada();
        }

        $cards = $this->cartaoService->companyCards($empresa)
            ->get()
            ->map(fn (CartaoFidelidade $card) => $this->cartaoService->serializeCard($card))
            ->values();

        return response()->json([
            'success' => true,
            'data' => $cards,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $empresa = $this->resolveOwnedEmpresa(Auth::user());
        if (!$empresa) {
            return $this->empresaNaoEncontrada();
        }

        $payload = $this->comFoto($request, $this->validatePayload($request));
        $card = $this->cartaoService->saveCard($empresa, $payload);

        return response()->json([
            'success' => true,
            'message' => 'Cartão fidelidade salvo com sucesso.',
            'data' => $this->cartaoService->serializeCard($card),
        ], 201);
    }

    public function show(int $id): JsonResponse
    {
        $card = CartaoFidelidade::query()->find($id);
        if (!$card) {
            return $this->cartaoNaoEncontrado();
        }

        if (!$this->canAccessCard(Auth::user(), $card)) {
            return $this->forbidden('Você não pode visualizar este cartão fidelidade.');
        }

        return response()->json([
            'success' => true,
            'data' => $this->cartaoService->serializeCard($card),
        ]);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $card = CartaoFidelidade::query()->find($id);
        if (!$card) {
            return $this->cartaoNaoEncontrado();
        }

        if (!$this->canAccessCard(Auth::user(), $card)) {
            return $this->forbidden('Você não pode alterar este cartão fidelidade.');
        }

        $payload = $this->comFoto($request, $this->validatePayload($request, true), $card);
        $updated = $this->cartaoService->saveCard($card->empresa, $payload, $card);

        return response()->json([
            'success' => true,
            'message' => 'Cartão fidelidade atualizado com sucesso.',
            'data' => $this->cartaoService->serializeCard($updated),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $card = CartaoFidelidade::query()->find($id);
        if (!$card) {
            return $this->cartaoNaoEncontrado();
        }

        if (!$this->canAccessCard(Auth::user(), $card)) {
            return $this->forbidden('Você não pode remover este cartão fidelidade.');
        }

        $this->cartaoService->saveCard($card->empresa, ['ativo' => false], $card);
        $card->delete();

        return response()->json(['success' => true, 'message' => 'Cartão excluído.']);
    }

    public function toggle(Request $request, int $id): JsonResponse
    {
        $card = CartaoFidelidade::query()->find($id);
        if (!$card) {
            return $this->cartaoNaoEncontrado();
        }

        if (!$this->canAccessCard(Auth::user(), $card)) {
            return $this->forbidden('Você não pode alterar este cartão fidelidade.');
        }

        $validated = $request->validate([
            'ativo' => 'sometimes|boolean',
        ]);

        $updated = $this->cartaoService->saveCard($card->empresa, [
            'ativo' => array_key_exists('ativo', $validated)
                ? (bool) $validated['ativo']
                : !(bool) $card->ativo,
        ], $card);

        return response()->json([
            'success' => true,
            'message' => $updated->ativo
                ? 'Cartão fidelidade ativado com sucesso.'
                : 'Cartão fidelidade desativado com sucesso.',
            'data' => $this->cartaoService->serializeCard($updated),
        ]);
    }

    /** Progresso de todas as lojas em que o cliente está vinculado, numa chamada só. */
    public function progressoClienteTodos(): JsonResponse
    {
        $user = Auth::user();
        if ($this->normalizePerfil($user->perfil ?? $user->role ?? $user->tipo ?? null) !== 'cliente') {
            return $this->forbidden('Apenas clientes podem consultar o progresso do cartão fidelidade.');
        }

        $empresas = Empresa::query()
            ->publiclyVisible()
            ->whereIn('id', \App\Models\InscricaoEmpresa::query()->where('user_id', $user->id)->select('empresa_id'))
            ->get();

        $itens = $empresas->map(fn (Empresa $empresa) => array_merge($this->cartaoService->customerCardSnapshot($empresa, $user), [
            'empresa' => [
                'id' => $empresa->id,
                'nome' => $empresa->nome,
                'status' => $empresa->operationalStatus(),
                'ativo' => (bool) $empresa->ativo,
            ],
        ]))->values();

        return response()->json(['success' => true, 'data' => $itens]);
    }

    public function progressoCliente(int $empresaId): JsonResponse
    {
        $user = Auth::user();
        if ($this->normalizePerfil($user->perfil ?? $user->role ?? $user->tipo ?? null) !== 'cliente') {
            return $this->forbidden('Apenas clientes podem consultar o progresso do cartão fidelidade.');
        }

        $empresa = Empresa::query()->publiclyVisible()->find($empresaId);
        if (!$empresa) {
            return response()->json([
                'success' => false,
                'message' => 'Empresa indisponível para consulta do cartão fidelidade.',
            ], 404);
        }

        $snapshot = $this->cartaoService->customerCardSnapshot($empresa, $user);

        return response()->json([
            'success' => true,
            'message' => $snapshot['message'],
            'data' => array_merge($snapshot, [
                'empresa' => [
                    'id' => $empresa->id,
                    'nome' => $empresa->nome,
                    'status' => $empresa->operationalStatus(),
                    'ativo' => (bool) $empresa->ativo,
                ],
            ]),
        ]);
    }

    public function adicionarPonto(Request $request, int $id, int $clienteId): JsonResponse
    {
        $empresa = $this->resolveOwnedEmpresa(Auth::user());
        if (!$empresa) {
            return $this->empresaNaoEncontrada();
        }

        $card = CartaoFidelidade::query()->find($id);
        if (!$card) {
            return $this->cartaoNaoEncontrado();
        }

        $customer = User::query()->find($clienteId);
        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Cliente não encontrado.',
            ], 404);
        }

        if ($this->normalizePerfil($customer->perfil ?? $customer->role ?? $customer->tipo ?? null) !== 'cliente') {
            return response()->json([
                'success' => false,
                'message' => 'A fidelidade só pode ser operada para clientes.',
            ], 422);
        }

        try {
            $snapshot = $this->cartaoService->addVisitPoint($empresa, $card, $customer, Auth::user());
        } catch (DomainException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 409);
        }

        return response()->json([
            'success' => true,
            'message' => 'Ponto registrado com sucesso.',
            'data' => [
                'cliente' => [
                    'id' => $customer->id,
                    'nome' => $customer->name,
                    'telefone' => $customer->telefone,
                ],
                'cartao_fidelidade' => $snapshot,
            ],
        ]);
    }

    public function resgatar(Request $request, int $id, int $clienteId): JsonResponse
    {
        $empresa = $this->resolveOwnedEmpresa(Auth::user());
        if (!$empresa) {
            return $this->empresaNaoEncontrada();
        }

        $card = CartaoFidelidade::query()->find($id);
        if (!$card) {
            return $this->cartaoNaoEncontrado();
        }

        $customer = User::query()->find($clienteId);
        if (!$customer) {
            return response()->json([
                'success' => false,
                'message' => 'Cliente não encontrado.',
            ], 404);
        }

        if ($this->normalizePerfil($customer->perfil ?? $customer->role ?? $customer->tipo ?? null) !== 'cliente') {
            return response()->json([
                'success' => false,
                'message' => 'A fidelidade só pode ser operada para clientes.',
            ], 422);
        }

        try {
            $snapshot = $this->cartaoService->redeemReward($empresa, $card, $customer, Auth::user());
        } catch (DomainException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 409);
        }

        return response()->json([
            'success' => true,
            'message' => 'Recompensa validada com sucesso.',
            'data' => [
                'cliente' => [
                    'id' => $customer->id,
                    'nome' => $customer->name,
                    'telefone' => $customer->telefone,
                ],
                'cartao_fidelidade' => $snapshot,
            ],
        ]);
    }

    private function validatePayload(Request $request, bool $partial = false): array
    {
        $rules = [
            'titulo' => ($partial ? 'sometimes' : 'required') . '|string|max:80',
            'descricao' => 'nullable|string|max:280',
            'regra_ganho' => 'nullable|string|max:160',
            'pontos_por_visita' => 'nullable|integer|min:1|max:100',
            'pontos_necessarios' => 'nullable|integer|min:1|max:500',
            'recompensa_descricao' => 'nullable|string|max:280',
            'data_expiracao' => 'nullable|date',
            'ativo' => 'sometimes|boolean',
            'imagem' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'remover_imagem' => 'sometimes|boolean',
        ];

        return $request->validate($rules);
    }

    private function comFoto(Request $request, array $payload, ?CartaoFidelidade $card = null): array
    {
        unset($payload['imagem'], $payload['remover_imagem']);
        if ($request->hasFile('imagem')) {
            $novo = $this->guardarFoto($request->file('imagem'));
            $this->apagarFoto($card);
            $payload['imagem'] = $novo;
        } elseif ($request->boolean('remover_imagem')) {
            $this->apagarFoto($card);
            $payload['imagem'] = null;
        }

        return $payload;
    }

    private function guardarFoto(\Illuminate\Http\UploadedFile $arquivo): string
    {
        $config = config('filesystems.disks.public');
        try {
            $caminho = Storage::build(array_merge($config, ['throw' => true]))->putFile('cartao_fidelidade', $arquivo);
        } catch (\Throwable $e) {
            Log::error('Falha ao guardar a foto do cartão fidelidade', ['erro' => $e->getMessage()]);
            $caminho = false;
        }

        if (! is_string($caminho) || $caminho === '') {
            throw new \Illuminate\Http\Exceptions\HttpResponseException(response()->json([
                'success' => false,
                'message' => 'Não foi possível guardar a foto agora. Tente de novo em instantes.',
            ], 503));
        }

        return $caminho;
    }

    private function apagarFoto(?CartaoFidelidade $card): void
    {
        $atual = (string) ($card?->imagem ?? '');
        if ($atual !== '' && ! preg_match('#^(https?://|/)#', $atual)) {
            Storage::disk('public')->delete($atual);
        }
    }

    private function canAccessCard(User $user, CartaoFidelidade $card): bool
    {
        if ($this->normalizePerfil($user->perfil ?? $user->role ?? $user->tipo ?? null) !== 'empresa') {
            return false;
        }

        $empresa = $this->resolveOwnedEmpresa($user);

        return $empresa?->id === $card->empresa_id;
    }

    private function resolveOwnedEmpresa(User $user): ?Empresa
    {
        if (method_exists($user, 'empresa')) {
            $empresa = $user->empresa()->first();
            if ($empresa instanceof Empresa) {
                return $empresa;
            }
        }

        $query = Empresa::query();
        if (isset($user->empresa_id) && is_numeric($user->empresa_id)) {
            $empresa = (clone $query)->find((int) $user->empresa_id);
            if ($empresa instanceof Empresa) {
                return $empresa;
            }
        }

        if (Schema::hasColumn('empresas', 'owner_id')) {
            $empresa = (clone $query)->where('owner_id', $user->id)->first();
            if ($empresa instanceof Empresa) {
                return $empresa;
            }
        }

        if (Schema::hasColumn('empresas', 'user_id')) {
            $empresa = (clone $query)->where('user_id', $user->id)->first();
            if ($empresa instanceof Empresa) {
                return $empresa;
            }
        }

        return null;
    }

    private function normalizePerfil(?string $perfil): ?string
    {
        if (!$perfil) {
            return null;
        }

        $value = strtolower(trim($perfil));
        if (in_array($value, ['empresa', 'estabelecimento', 'parceiro', 'lojista'], true)) {
            return 'empresa';
        }

        if (in_array($value, ['cliente', 'customer'], true)) {
            return 'cliente';
        }

        if (in_array($value, ['admin', 'administrador', 'master', 'admin_master', 'administrador_master'], true)) {
            return 'admin';
        }

        return $value;
    }

    private function forbidden(string $message): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
        ], 403);
    }

    private function empresaNaoEncontrada(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Empresa não encontrada.',
        ], 404);
    }

    private function cartaoNaoEncontrado(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Cartão fidelidade não encontrado.',
        ], 404);
    }
}
