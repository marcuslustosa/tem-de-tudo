<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use App\Models\AuditLog;
use App\Models\Empresa;
use App\Models\User;
use App\Services\RelatorioOperacionalService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class AdminReportController extends Controller
{
    private function hasTable(string $table): bool
    {
        try {
            return Schema::hasTable($table);
        } catch (\Throwable) {
            return false;
        }
    }

    private function hasColumn(string $table, string $column): bool
    {
        try {
            return Schema::hasTable($table) && Schema::hasColumn($table, $column);
        } catch (\Throwable) {
            return false;
        }
    }

    private function resolveUserRoleColumn(): string
    {
        // Verificar qual coluna existe para perfil/role
        if (Schema::hasColumn('users', 'perfil')) {
            return 'perfil';
        }
        if (Schema::hasColumn('users', 'role')) {
            return 'role';
        }
        return 'tipo'; // Fallback padrão
    }

    private function empresasUsersQuery()
    {
        $roleColumn = $this->resolveUserRoleColumn();
        if (!$roleColumn) {
            return null;
        }

        return DB::table('users')->whereIn(DB::raw("LOWER({$roleColumn})"), ['empresa', 'estabelecimento', 'parceiro', 'lojista']);
    }

    private function countEmpresasTotal(): int
    {
        try {
            if (!$this->hasTable('empresas')) {
                return 0;
            }

            return Empresa::count();
        } catch (\Throwable $e) {
            Log::warning('Falha ao contar empresas totais', ['error' => $e->getMessage()]);
            return 0;
        }
    }

    private function countEmpresasAtivas(): int
    {
        try {
            if (!$this->hasTable('empresas')) {
                return 0;
            }

            if ($this->hasColumn('empresas', 'ativo')) {
                return Empresa::whereTrue('ativo')->count();
            }

            if ($this->hasColumn('empresas', 'status')) {
                return Empresa::where('status', 'ativo')->count();
            }

            return Empresa::count();
        } catch (\Throwable $e) {
            Log::warning('Falha ao contar empresas ativas', ['error' => $e->getMessage()]);
            return 0;
        }
    }

    /**
     * Obter logs de auditoria com filtros
     */
    public function getAuditLogs(Request $request)
    {
        $query = AuditLog::query();

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('days')) {
            $query->recent($request->days);
        }

        if ($request->boolean('security_only')) {
            $query->securityEvents();
        }

        $logs = $query->with(['user', 'admin'])
            ->orderByDesc('created_at')
            ->paginate((int) $request->get('per_page', 50));

        return response()->json([
            'success' => true,
            'data' => [
                'data' => $logs->items(),
                'total' => $logs->total(),
                'current_page' => $logs->currentPage(),
                'per_page' => $logs->perPage(),
                'last_page' => $logs->lastPage()
            ]
        ]);
    }

    /**
     * Obter relatorio de usuarios
     */
    public function getUsersReport(Request $request)
    {
        $perPage = max(1, min((int) $request->get('per_page', 100), 500));
        $query = User::query();

        if ($request->boolean('active_only')) {
            if ($this->hasColumn('users', 'is_active')) {
                $query->whereTrue('is_active');
            } elseif ($this->hasColumn('users', 'status')) {
                $query->where('status', 'ativo');
            }
        }

        if ($request->filled('created_after')) {
            $query->where('created_at', '>=', $request->created_after);
        }

        $columns = ['id', 'name', 'email', 'created_at'];
        foreach (['perfil', 'status', 'is_active', 'pontos', 'updated_at', 'last_login'] as $col) {
            if ($this->hasColumn('users', $col)) {
                $columns[] = $col;
            }
        }

        $users = $query->select($columns)->orderByDesc('created_at')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => [
                'data' => $users->items(),
                'total' => $users->total(),
                'current_page' => $users->currentPage(),
                'per_page' => $users->perPage(),
                'last_page' => $users->lastPage()
            ]
        ]);
    }

    /**
     * Dashboard stats para admin
     */
    public function dashboardStats(Request $request)
    {
        try {
            $hasUsers = $this->hasTable('users');
            $checkinsTable = $this->hasTable('check_ins')
                ? 'check_ins'
                : ($this->hasTable('checkins') ? 'checkins' : null);
            $hasCheckins = $checkinsTable !== null;
            $hasPontos = $this->hasTable('pontos');
            $hasPontosCol = $hasPontos && $this->hasColumn('pontos', 'pontos');
            $hasPromocoes = $this->hasTable('promocoes');
            $hasCoupons = $this->hasTable('coupons');
            $hasValorCol = $hasCoupons && $this->hasColumn('coupons', 'valor_desconto');
            $hasCustoCol = $hasCoupons && $this->hasColumn('coupons', 'custo_pontos');

            $usuarios = $hasUsers ? User::count() : 0;
            $empresas = $this->countEmpresasTotal();
            $promocoes = $hasPromocoes ? DB::table('promocoes')->count() : 0;
            $resgates = $hasCoupons ? DB::table('coupons')->whereIn('status', ['used', 'utilizado'])->count() : 0;

            $volume = 0.0;
            if ($hasCoupons) {
                if ($hasValorCol) {
                    $volume = (float) DB::table('coupons')->sum('valor_desconto');
                } elseif ($hasCustoCol) {
                    $volume = (float) DB::table('coupons')->sum('custo_pontos');
                }
            }

            $stats = [
                'total_users' => $usuarios,
                'total_empresas' => $empresas,
                'total_pontos_distribuidos' => $hasPontosCol ? DB::table('pontos')->sum('pontos') : 0,
                'total_checkins' => $hasCheckins ? DB::table($checkinsTable)->count() : 0,
                'users_ativos_hoje' => ($hasUsers && $this->hasColumn('users', 'updated_at')) ? User::where('updated_at', '>=', today())->count() : 0,
                'empresas_ativas' => $this->countEmpresasAtivas(),
                // Estrutura esperada pelo frontend
                'totais' => [
                    'usuarios' => $usuarios,
                    'empresas' => $empresas,
                    'campanhas' => $promocoes,
                    'resgates' => $resgates,
                    'volume' => (float) $volume,
                ],
                // Chaves de fallback no frontend
                'usuarios' => $usuarios,
                'empresas' => $empresas,
                'promocoes' => $promocoes,
                'resgates' => $resgates,
                'volume' => (float) $volume,
                'crescimento_texto' => 'Dados consolidados',
            ];

            return response()->json([
                'success' => true,
                'data' => $stats,
            ]);
        } catch (\Throwable $e) {
            Log::error('Erro ao carregar dashboard admin', [
                'error' => $e->getMessage(),
                'user_id' => $request->user()?->id,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Dashboard carregado com dados disponíveis.',
                'data' => [
                    'total_users' => $this->hasTable('users') ? User::count() : 0,
                    'total_empresas' => $this->countEmpresasTotal(),
                    'total_pontos_distribuidos' => 0,
                    'total_checkins' => 0,
                    'users_ativos_hoje' => 0,
                    'empresas_ativas' => $this->countEmpresasAtivas(),
                    'totais' => [
                        'usuarios' => $this->hasTable('users') ? User::count() : 0,
                        'empresas' => $this->countEmpresasTotal(),
                        'campanhas' => 0,
                        'resgates' => 0,
                        'volume' => 0.0,
                    ],
                    'usuarios' => $this->hasTable('users') ? User::count() : 0,
                    'empresas' => $this->countEmpresasTotal(),
                    'promocoes' => 0,
                    'resgates' => 0,
                    'volume' => 0.0,
                    'crescimento_texto' => 'Dados consolidados',
                ],
            ], 200);
        }
    }

    public function summary(Request $request)
    {
        try {
            /** @var RelatorioOperacionalService $service */
            $service = app(RelatorioOperacionalService::class);

            return response()->json([
                'success' => true,
                'data' => $service->adminSummary(),
            ]);
        } catch (\Throwable $e) {
            Log::error('Erro ao carregar resumo admin da Fase 7', [
                'error' => $e->getMessage(),
                'user_id' => $request->user()?->id,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Não foi possível carregar o resumo administrativo agora.',
            ], 500);
        }
    }

    /**
     * Atividade recente para admin
     */
    public function recentActivity(Request $request)
    {
        try {
            if (!$this->hasTable('audit_logs')) {
                return response()->json(['success' => true, 'data' => []]);
            }

            $query = DB::table('audit_logs')->orderByDesc('audit_logs.created_at')->limit(20);

            if ($this->hasTable('users')) {
                $query->leftJoin('users', 'audit_logs.user_id', '=', 'users.id')
                    ->addSelect('users.name as user_name');
                if ($this->hasColumn('users', 'perfil')) {
                    $query->addSelect('users.perfil');
                } else {
                    $query->addSelect(DB::raw("'usuario' as perfil"));
                }
            } else {
                $query->addSelect(DB::raw("'Sistema' as user_name"), DB::raw("'sistema' as perfil"));
            }

            $query->addSelect(
                'audit_logs.id',
                'audit_logs.action',
                'audit_logs.details',
                'audit_logs.created_at'
            );

            $activities = $query->get()->map(function ($activity) {
                $titulo = $this->formatAction($activity->action ?? 'atividade');
                $detalhe = is_array($activity->details) ? json_encode($activity->details) : (string) ($activity->details ?? '');

                return [
                    'id' => $activity->id,
                    'acao' => $titulo,
                    'usuario' => $activity->user_name ?? 'Sistema',
                    'perfil' => $activity->perfil ?? 'sistema',
                    'detalhes' => $detalhe,
                    'created_at' => $activity->created_at,
                    // chaves esperadas pelo frontend
                    'titulo' => $titulo,
                    'descricao' => $detalhe,
                    'message' => $titulo,
                    'detalhe' => $detalhe,
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $activities,
            ]);
        } catch (\Exception $e) {
            Log::error('Erro ao carregar atividade recente', [
                'error' => $e->getMessage(),
                'user_id' => $request->user()->id ?? null,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Erro ao carregar atividade recente',
            ], 500);
        }
    }

    public function exportResumoCsv(Request $request)
    {
        try {
            $totUsuarios = User::count();
            $totEmpresas = $this->countEmpresasTotal();
            $totPromocoes = $this->hasTable('promocoes') ? DB::table('promocoes')->count() : 0;
            $totResgates = $this->hasTable('coupons')
                ? DB::table('coupons')->whereIn('status', ['used', 'utilizado'])->count()
                : 0;
            $totPontos = $this->hasTable('pontos') ? DB::table('pontos')->sum('pontos') : 0;

            $rows = [
                ['metrica', 'valor'],
                ['usuarios', $totUsuarios],
                ['empresas', $totEmpresas],
                ['promocoes', $totPromocoes],
                ['resgates', $totResgates],
                ['pontos_distribuidos', $totPontos],
                ['gerado_em', now()->toDateTimeString()],
            ];

            $csv = implode("\n", array_map(function ($row) {
                return implode(',', array_map(function ($value) {
                    $val = (string) $value;
                    $escaped = str_replace('"', '""', $val);
                    return '"' . $escaped . '"';
                }, $row));
            }, $rows));

            return response($csv, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="relatorio-admin.csv"',
            ]);
        } catch (\Throwable $e) {
            Log::error('Erro ao exportar relatório admin', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Não foi possível gerar o relatório.',
            ], 500);
        }
    }

    /**
     * Formatar acao para exibicao
     */
    private function formatAction($action)
    {
        $actions = [
            'user_registered' => 'Novo usuário registrado',
            'user_login' => 'Login realizado',
            'admin_login' => 'Login administrativo',
            'user_logout' => 'Logout realizado',
            'pontos_ganhos' => 'Pontos ganhos',
            'cupom_resgatado' => 'Cupom resgatado',
            'qr_code_criado' => 'QR Code criado',
            'empresa_criada' => 'Empresa criada',
        ];

        return $actions[$action] ?? ucfirst(str_replace('_', ' ', (string) $action));
    }
}
