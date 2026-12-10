<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Empresa;
use App\Services\CardapioService;
use App\Models\Produto;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProdutoController extends Controller
{
    /**
     * Listar produtos de uma empresa
     */
    public function index(Request $request, $empresaId)
    {
        try {
            if (!Schema::hasTable('empresas')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Catálogo indisponível neste ambiente.',
                    'data' => [],
                    'produtos' => [],
                    'empresa' => null,
                ]);
            }

            $empresa = Empresa::find($empresaId);
            if (!$empresa) {
                return response()->json([
                    'success' => false,
                    'message' => 'Empresa não encontrada.',
                ], 404);
            }

            if (!Schema::hasTable('produtos')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Catálogo indisponível neste ambiente.',
                    'data' => [],
                    'produtos' => [],
                    'empresa' => [
                        'id' => $empresa->id,
                        'nome' => $empresa->nome,
                        'points_multiplier' => (float) ($empresa->points_multiplier ?? 1),
                    ],
                ]);
            }

            $query = Produto::query()->where('empresa_id', $empresaId);

            if (Schema::hasColumn('produtos', 'ativo')) {
                $query->whereTrue('ativo');
            }

            if ($request->filled('categoria') && Schema::hasColumn('produtos', 'categoria')) {
                $query->where('categoria', $request->input('categoria'));
            }

            if ($request->filled('search') && Schema::hasColumn('produtos', 'nome')) {
                $query->whereRaw('LOWER(nome) LIKE ?', ['%' . mb_strtolower(trim((string) $request->input('search'))) . '%']);
            }

            $query->orderBy('id');

            $produtos = $query->get();
            $multiplicador = (float) ($empresa->points_multiplier ?? 1);

            $produtos->each(function ($produto) use ($multiplicador) {
                $produto->imagem_url = $produto->imagem_url;
                $produto->pontos_calculados = $produto->calcularPontos($multiplicador);
            });

            return response()->json([
                'success' => true,
                'data' => $produtos,
                'produtos' => $produtos,
                'secoes' => app(CardapioService::class)->secoes($empresa),
                'vitrine' => app(CardapioService::class)->vitrine($empresa),
                'empresa' => [
                    'id' => $empresa->id,
                    'nome' => $empresa->nome,
                    'points_multiplier' => $multiplicador,
                ],
            ]);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Erro ao carregar produtos da empresa', [
                'empresa_id' => $empresaId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro ao carregar produtos no momento.',
            ], 500);
        }
    }

    /**
     * Mostrar um produto especifico
     */
    public function show($empresaId, $id)
    {
        try {
            if (!Schema::hasTable('produtos')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Catálogo indisponível neste ambiente.',
                ], 404);
            }

            $query = Produto::where('empresa_id', $empresaId)
                ->where('id', $id)
                ->with('empresa');

            if (Schema::hasColumn('produtos', 'ativo')) {
                $query->whereTrue('ativo');
            }

            $produto = $query->firstOrFail();

            $produto->imagem_url = $produto->imagem_url;
            $produto->pontos_calculados = $produto->calcularPontos((float) ($produto->empresa->points_multiplier ?? 1));

            return response()->json([
                'success' => true,
                'produto' => $produto,
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Produto não encontrado',
            ], 404);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Erro ao carregar produto da empresa', [
                'empresa_id' => $empresaId,
                'produto_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro ao carregar produto no momento.',
            ], 500);
        }
    }

    /**
     * Criar novo produto (apenas dono da empresa)
     */
    public function store(Request $request, $empresaId = null)
    {
        try {
            $user = Auth::user();
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Não autenticado.',
                ], 401);
            }

            $resolvedEmpresaId = $this->resolveOwnedEmpresaId($empresaId, $user->id);
            if (!$resolvedEmpresaId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Empresa não encontrada para este usuário.',
                ], 404);
            }

            Empresa::where('id', $resolvedEmpresaId)
                ->where('owner_id', $user->id)
                ->firstOrFail();

            $validated = $request->validate([
                'nome' => 'required|string|max:255',
                'descricao' => 'nullable|string',
                'preco' => 'required|numeric|min:0',
                'categoria' => 'nullable|string|max:100',
                'imagem' => 'nullable|string|url',
                'estoque' => 'nullable|integer|min:0',
                'pontos_gerados' => 'nullable|integer|min:0',
                'tipo' => 'nullable|in:produto,servico',
                'duracao_min' => 'nullable|integer|min:5|max:480',
            ]);

            $validated['empresa_id'] = $resolvedEmpresaId;

            $produto = Produto::create($validated);

            return response()->json([
                'success' => true,
                'message' => 'Produto criado com sucesso',
                'produto' => $produto,
            ], 201);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Empresa não encontrada para este usuário.',
            ], 404);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Erro ao criar produto', [
                'empresa_id' => $empresaId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro ao criar produto.',
            ], 500);
        }
    }

    /**
     * Atualizar produto (apenas dono da empresa)
     */
    public function update(Request $request, $empresaId, $id = null)
    {
        if ($id === null) {
            $id = $empresaId;
            $empresaId = null;
        }

        try {
            $user = Auth::user();
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Não autenticado.',
                ], 401);
            }

            $resolvedEmpresaId = $this->resolveOwnedEmpresaId($empresaId, $user->id);
            if (!$resolvedEmpresaId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Empresa não encontrada para este usuário.',
                ], 404);
            }

            Empresa::where('id', $resolvedEmpresaId)
                ->where('owner_id', $user->id)
                ->firstOrFail();

            $produto = Produto::where('empresa_id', $resolvedEmpresaId)
                ->where('id', $id)
                ->firstOrFail();

            $validated = $request->validate([
                'nome' => 'sometimes|string|max:255',
                'descricao' => 'nullable|string',
                'preco' => 'sometimes|numeric|min:0',
                'categoria' => 'nullable|string|max:100',
                'imagem' => 'nullable|string|url',
                'ativo' => 'sometimes|boolean',
                'estoque' => 'nullable|integer|min:0',
                'pontos_gerados' => 'nullable|integer|min:0',
                'tipo' => 'nullable|in:produto,servico',
                'duracao_min' => 'nullable|integer|min:5|max:480',
            ]);

            $produto->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Produto atualizado com sucesso',
                'produto' => $produto,
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Produto ou empresa não encontrado para este usuário.',
            ], 404);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Erro ao atualizar produto', [
                'empresa_id' => $empresaId,
                'produto_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro ao atualizar produto.',
            ], 500);
        }
    }

    /**
     * Deletar produto (apenas dono da empresa)
     */
    public function destroy($empresaId, $id = null)
    {
        if ($id === null) {
            $id = $empresaId;
            $empresaId = null;
        }

        try {
            $user = Auth::user();
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'Não autenticado.',
                ], 401);
            }

            $resolvedEmpresaId = $this->resolveOwnedEmpresaId($empresaId, $user->id);
            if (!$resolvedEmpresaId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Empresa não encontrada para este usuário.',
                ], 404);
            }

            Empresa::where('id', $resolvedEmpresaId)
                ->where('owner_id', $user->id)
                ->firstOrFail();

            $produto = Produto::where('empresa_id', $resolvedEmpresaId)
                ->where('id', $id)
                ->firstOrFail();

            $produto->delete();

            return response()->json([
                'success' => true,
                'message' => 'Produto removido com sucesso',
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Produto ou empresa não encontrado para este usuário.',
            ], 404);
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Erro ao remover produto', [
                'empresa_id' => $empresaId,
                'produto_id' => $id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro ao remover produto.',
            ], 500);
        }
    }

    /**
     * Cardapio da propria loja, com itens pausados e sem os servicos da agenda.
     */
    public function minhaLista(Request $request)
    {
        $empresaId = $this->resolveOwnedEmpresaId(null, (int) $request->user()->id);
        if (!$empresaId) {
            return response()->json(['success' => false, 'message' => 'Empresa não encontrada para este usuário.'], 404);
        }

        $produtos = Produto::query()
            ->where('empresa_id', $empresaId)
            ->where(fn ($q) => $q->whereNull('tipo')->orWhere('tipo', '!=', 'servico'))
            ->orderBy('id')
            ->get();

        $empresa = Empresa::find($empresaId);

        return response()->json(['success' => true, 'data' => $produtos, 'secoes' => $empresa ? app(CardapioService::class)->secoes($empresa) : [], 'vitrine' => $empresa ? app(CardapioService::class)->vitrine($empresa) : null]);
    }

    /**
     * Foto do item do cardapio enviada do aparelho.
     */
    public function enviarImagem(Request $request, $id)
    {
        $empresaId = $this->resolveOwnedEmpresaId(null, (int) $request->user()->id);
        $produto = $empresaId ? Produto::where('empresa_id', $empresaId)->find($id) : null;
        if (!$produto) {
            return response()->json(['success' => false, 'message' => 'Produto não encontrado.'], 404);
        }

        $request->validate(['image' => 'required|image|mimes:jpeg,jpg,png,webp|max:4096']);

        $anterior = (string) ($produto->imagem ?? '');
        if (str_starts_with($anterior, '/storage/produtos/')) {
            Storage::disk('public')->delete(substr($anterior, strlen('/storage/')));
        }

        $produto->imagem = Storage::url($request->file('image')->store('produtos', 'public'));
        $produto->save();

        return response()->json(['success' => true, 'data' => ['id' => $produto->id, 'imagem' => $produto->imagem]]);
    }

    private function resolveOwnedEmpresaId($empresaId, int $ownerId): ?int
    {
        if ($empresaId !== null) {
            return (int) $empresaId;
        }

        $ownedId = Empresa::where('owner_id', $ownerId)->value('id');

        return $ownedId ? (int) $ownedId : null;
    }
}
