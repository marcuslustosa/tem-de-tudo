<?php

namespace App\Services;

use App\Models\Empresa;
use App\Models\InscricaoEmpresa;
use App\Models\NotificacaoPush;
use App\Models\Promocao;
use App\Models\PromocaoResgate;
use App\Models\PushSubscription;
use App\Models\User;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PromocaoInstantaneaService
{
    public const WEEKLY_SEND_LIMIT = 5;
    public const WEEKLY_SEND_WINDOW_DAYS = 7;

    public const LOG_STATUS_PENDING = 'pending';
    public const LOG_STATUS_SENT = 'sent';
    public const LOG_STATUS_FAILED = 'failed';
    public const LOG_STATUS_NO_SUBSCRIPTION = 'no_subscription';

    public function __construct(
        private readonly WebPushDeliveryService $pushDeliveryService
    ) {
    }

    public function companyPromotions(Empresa $empresa)
    {
        $query = Promocao::query()
            ->where('empresa_id', $empresa->id);

        if (Schema::hasColumn('promocoes', 'ativo')) {
            $query->orderByDesc('ativo');
        }

        if (Schema::hasColumn('promocoes', 'created_at')) {
            $query->orderByDesc('created_at');
        } else {
            $query->orderByDesc('id');
        }

        return $query;
    }

    public function latestCompanyPromotion(Empresa $empresa): ?Promocao
    {
        return $this->companyPromotions($empresa)->first();
    }

    public function publicPromotions(Empresa $empresa): array
    {
        return $this->companyPromotions($empresa)
            ->get()
            ->filter(fn (Promocao $promocao) => $promocao->isOperationallyAvailable())
            ->map(fn (Promocao $promocao) => $this->serializePromotion($promocao, [
                'viewer_status' => 'available',
                'can_self_redeem' => false,
                'can_present_qr' => false,
                'redeemed_at' => null,
            ]))
            ->values()
            ->all();
    }

    public function customerPromotions(Empresa $empresa, User $customer): array
    {
        $inscricao = $this->findInscricao($empresa, $customer);
        $items = $this->companyPromotions($empresa)
            ->get()
            ->filter(fn (Promocao $promocao) => $promocao->isOperationallyAvailable())
            ->map(fn (Promocao $promocao) => $this->serializePromotionForViewer($promocao, $customer, $inscricao))
            ->values()
            ->all();

        $availableCount = collect($items)->where('viewer_status', 'available')->count();
        $redeemedCount = collect($items)->where('viewer_status', 'redeemed')->count();

        return [
            'status' => $items === []
                ? 'unavailable'
                : ($availableCount > 0 ? 'available' : ($redeemedCount > 0 ? 'redeemed' : 'not_linked')),
            'message' => $this->customerPromotionsMessage($items, $inscricao !== null),
            'items' => $items,
            'available_count' => $availableCount,
            'redeemed_count' => $redeemedCount,
            'can_validate_any' => $availableCount > 0,
        ];
    }

    public function listPromotionsForCustomer(User $customer, ?int $empresaId = null): array
    {
        $inscricaoQuery = InscricaoEmpresa::query()->where('user_id', $customer->id);
        if ($empresaId) {
            $inscricaoQuery->where('empresa_id', $empresaId);
        }

        $linkedCompanies = $inscricaoQuery->pluck('empresa_id')->unique()->values();
        if ($empresaId && $linkedCompanies->isEmpty()) {
            $empresa = Empresa::query()->publiclyVisible()->find($empresaId);
            if (!$empresa) {
                return [];
            }

            return $this->companyPromotions($empresa)
                ->get()
                ->filter(fn (Promocao $promocao) => $promocao->isOperationallyAvailable())
                ->map(fn (Promocao $promocao) => array_merge(
                    $this->serializePromotion($promocao),
                    [
                        'viewer_status' => 'not_linked',
                        'message' => 'Vincule-se a empresa para ficar elegível a esta promoção.',
                        'can_self_redeem' => false,
                        'can_present_qr' => false,
                        'redeemed_at' => null,
                        'empresa' => [
                            'id' => $empresa->id,
                            'nome' => $empresa->nome,
                            'logo' => $empresa->logo,
                            'categoria' => $empresa->categoria ?? $empresa->ramo ?? null,
                            'categoria_slug' => $this->slugDaCategoria($empresa),
                            'public_page_url' => '/detalhe_do_parceiro.html?id=' . $empresa->id,
                        ],
                    ]
                ))
                ->values()
                ->all();
        }

        if ($linkedCompanies->isEmpty()) {
            return [];
        }

        $companies = Empresa::query()
            ->publiclyVisible()
            ->whereIn('id', $linkedCompanies->all())
            ->get()
            ->keyBy('id');

        $items = [];
        foreach ($linkedCompanies as $companyId) {
            $empresa = $companies->get((int) $companyId);
            if (!$empresa) {
                continue;
            }

            $snapshot = $this->customerPromotions($empresa, $customer);
            foreach ($snapshot['items'] as $item) {
                $items[] = array_merge($item, [
                    'empresa' => [
                        'id' => $empresa->id,
                        'nome' => $empresa->nome,
                        'logo' => $empresa->logo,
                        'categoria' => $empresa->categoria ?? $empresa->ramo ?? null,
                        'categoria_slug' => $this->slugDaCategoria($empresa),
                        'public_page_url' => '/detalhe_do_parceiro.html?id=' . $empresa->id,
                    ],
                ]);
            }
        }

        return $items;
    }

    public function savePromotion(Empresa $empresa, array $payload, ?Promocao $promocao = null): Promocao
    {
        $titulo = trim((string) ($payload['titulo'] ?? $promocao?->titulo ?? ''));
        $descricao = $this->normalizeNullableString($payload['descricao'] ?? $promocao?->descricao ?? null);
        $brinde = $this->normalizeNullableString($payload['brinde'] ?? $promocao?->brinde ?? null);
        $imagem = $this->normalizeNullableString($payload['imagem'] ?? $promocao?->imagem ?? null);
        $notificationTitle = $this->normalizeNullableString($payload['notification_title'] ?? $promocao?->notification_title ?? null)
            ?: $titulo;
        $notificationBody = $this->normalizeNullableString($payload['notification_body'] ?? $promocao?->notification_body ?? null)
            ?: Str::limit((string) $descricao, 120, '');
        $ativo = array_key_exists('ativo', $payload)
            ? (bool) $payload['ativo']
            : (bool) ($promocao?->ativo ?? true);
        $validade = $this->normalizeNullableString($payload['validade'] ?? $payload['data_expiracao'] ?? $promocao?->validade ?? $promocao?->data_fim ?? null);
        $desconto = array_key_exists('desconto', $payload)
            ? (float) $payload['desconto']
            : ($promocao?->desconto ?? 0);
        $tipoRecompensa = $this->normalizeNullableString($payload['tipo_recompensa'] ?? $payload['tipo'] ?? $promocao?->tipo_recompensa ?? null);

        if ($imagem === null) {
            throw new DomainException('A promoção instantânea exige imagem.');
        }

        $inicioEm = array_key_exists('inicio_em', $payload) ? $this->parseHorarioLocal($payload['inicio_em']) : $promocao?->inicio_em;
        $fimEm = array_key_exists('fim_em', $payload) ? $this->parseHorarioLocal($payload['fim_em']) : $promocao?->fim_em;

        if ($inicioEm && $fimEm && $fimEm->lte($inicioEm)) {
            throw new DomainException('O fim da campanha precisa ser depois do inicio.');
        }

        if ($fimEm) {
            $validade = $fimEm->copy()->setTimezone(Promocao::FUSO)->toDateString();
        }

        $status = $this->determineLegacyStatus($ativo, $validade, $fimEm);
        $data = [
            'empresa_id' => $empresa->id,
            'titulo' => $titulo,
            'descricao' => $descricao,
            'imagem' => $imagem,
            'ativo' => $status === Promocao::STATUS_ACTIVE ? $ativo : false,
            'status' => $status,
        ];

        if (Schema::hasColumn('promocoes', 'brinde')) {
            $data['brinde'] = $brinde;
        }
        if (Schema::hasColumn('promocoes', 'notification_title')) {
            $data['notification_title'] = Str::limit($notificationTitle, 80, '');
        }
        if (Schema::hasColumn('promocoes', 'notification_body')) {
            $data['notification_body'] = Str::limit($notificationBody, 120, '');
        }
        if (Schema::hasColumn('promocoes', 'validade')) {
            $data['validade'] = $validade;
        }
        if (Schema::hasColumn('promocoes', 'data_fim')) {
            $data['data_fim'] = $validade;
        }
        if (Schema::hasColumn('promocoes', 'data_inicio') && (!$promocao?->data_inicio || $inicioEm)) {
            $data['data_inicio'] = ($inicioEm ?? now())->copy()->setTimezone(Promocao::FUSO)->toDateString();
        }
        if (Schema::hasColumn('promocoes', 'inicio_em')) {
            $data['inicio_em'] = $inicioEm;
            $data['fim_em'] = $fimEm;
        }
        foreach (['texto_curto', 'destaque', 'linha_inferior'] as $campo) {
            if (Schema::hasColumn('promocoes', $campo) && array_key_exists($campo, $payload)) {
                $data[$campo] = $this->normalizeNullableString($payload[$campo]);
            }
        }
        if (Schema::hasColumn('promocoes', 'desconto')) {
            $data['desconto'] = $desconto;
        }
        if (Schema::hasColumn('promocoes', 'pontos_necessarios')) {
            $data['pontos_necessarios'] = array_key_exists('pontos_necessarios', $payload)
                ? (int) $payload['pontos_necessarios']
                : (int) ($promocao?->pontos_necessarios ?? 0);
        }
        if (Schema::hasColumn('promocoes', 'desconto_percentual')) {
            $data['desconto_percentual'] = array_key_exists('desconto_percentual', $payload)
                ? (float) $payload['desconto_percentual']
                : (float) ($promocao?->desconto_percentual ?? 0);
        }
        if (Schema::hasColumn('promocoes', 'desconto_valor')) {
            $data['desconto_valor'] = array_key_exists('desconto_valor', $payload)
                ? (float) $payload['desconto_valor']
                : (float) ($promocao?->desconto_valor ?? 0);
        }
        if (Schema::hasColumn('promocoes', 'tipo_recompensa')) {
            $data['tipo_recompensa'] = $tipoRecompensa;
        }
        if (Schema::hasColumn('promocoes', 'quantidade_disponivel') && array_key_exists('quantidade_disponivel', $payload)) {
            $data['quantidade_disponivel'] = $payload['quantidade_disponivel'] !== null
                ? (int) $payload['quantidade_disponivel']
                : null;
        }
        if (Schema::hasColumn('promocoes', 'qtd_disponivel') && array_key_exists('qtd_disponivel', $payload)) {
            $data['qtd_disponivel'] = $payload['qtd_disponivel'] !== null
                ? (int) $payload['qtd_disponivel']
                : null;
        }
        if (Schema::hasColumn('promocoes', 'termos_condicoes') && array_key_exists('termos_condicoes', $payload)) {
            $data['termos_condicoes'] = $this->normalizeNullableString($payload['termos_condicoes']);
        }
        if (Schema::hasColumn('promocoes', 'visualizacoes')) {
            $data['visualizacoes'] = array_key_exists('visualizacoes', $payload)
                ? (int) $payload['visualizacoes']
                : (int) ($promocao?->visualizacoes ?? 0);
        }
        if (Schema::hasColumn('promocoes', 'resgates')) {
            $data['resgates'] = array_key_exists('resgates', $payload)
                ? (int) $payload['resgates']
                : (int) ($promocao?->resgates ?? 0);
        }
        if (Schema::hasColumn('promocoes', 'usos')) {
            $data['usos'] = array_key_exists('usos', $payload)
                ? (int) $payload['usos']
                : (int) ($promocao?->usos ?? 0);
        }
        if (Schema::hasColumn('promocoes', 'total_envios')) {
            $data['total_envios'] = array_key_exists('total_envios', $payload)
                ? (int) $payload['total_envios']
                : (int) ($promocao?->total_envios ?? 0);
        }
        if (Schema::hasColumn('promocoes', 'qtd_resgatada')) {
            $data['qtd_resgatada'] = array_key_exists('qtd_resgatada', $payload)
                ? (int) $payload['qtd_resgatada']
                : (int) ($promocao?->qtd_resgatada ?? 0);
        }
        if (Schema::hasColumn('promocoes', 'limite_por_usuario')) {
            $data['limite_por_usuario'] = array_key_exists('limite_por_usuario', $payload)
                ? max(1, (int) $payload['limite_por_usuario'])
                : (int) ($promocao?->limite_por_usuario ?? 1);
        }

        $pgsqlBooleanAttributes = $this->extractPgsqlBooleanAttributes('promocoes', $data, ['ativo']);

        if ($promocao) {
            return DB::transaction(function () use ($promocao, $data, $pgsqlBooleanAttributes): Promocao {
                $promocao->update($data);
                $this->applyPgsqlBooleanAttributes('promocoes', (int) $promocao->getKey(), $pgsqlBooleanAttributes);

                return $promocao->refresh();
            });
        }

        return DB::transaction(function () use ($data, $pgsqlBooleanAttributes): Promocao {
            $created = Promocao::query()->create($data);
            $this->applyPgsqlBooleanAttributes('promocoes', (int) $created->getKey(), $pgsqlBooleanAttributes);

            return $created->refresh();
        });
    }

    public function deletePromotion(Promocao $promocao): void
    {
        $this->deleteStoredImageIfNeeded($promocao->imagem);
        $promocao->delete();
    }

    public function validatePromotion(Empresa $empresa, Promocao $promocao, User $customer, User $validator): array
    {
        $this->guardCompanyPromotionOwnership($empresa, $promocao);

        if (!$promocao->isOperationallyAvailable()) {
            throw new DomainException($promocao->isExpired()
                ? 'Promoção expirada.'
                : 'Promoção inativa ou indisponível.');
        }

        $inscricao = $this->findInscricao($empresa, $customer);
        if (!$inscricao) {
            throw new DomainException('Cliente não está vinculado a esta empresa.');
        }

        if ($this->findRedemption($promocao, $customer)) {
            throw new DomainException('Promoção já validada para este cliente.');
        }

        $timestamp = now();

        try {
            DB::transaction(function () use ($promocao, $empresa, $customer, $validator, $inscricao, $timestamp): void {
                $duplicate = PromocaoResgate::query()
                    ->where('promocao_id', $promocao->id)
                    ->where('user_id', $customer->id)
                    ->lockForUpdate()
                    ->exists();

                if ($duplicate) {
                    throw new DomainException('Promoção já validada para este cliente.');
                }

                PromocaoResgate::query()->create([
                    'promocao_id' => $promocao->id,
                    'empresa_id' => $empresa->id,
                    'user_id' => $customer->id,
                    'status' => PromocaoResgate::STATUS_REDEEMED,
                    'redeemed_at' => $timestamp,
                    'validated_by' => $validator->id,
                ]);

                if (Schema::hasColumn('promocoes', 'resgates')) {
                    Promocao::query()->whereKey($promocao->id)->increment('resgates');
                }
                if (Schema::hasColumn('promocoes', 'usos')) {
                    Promocao::query()->whereKey($promocao->id)->increment('usos');
                }
                if (Schema::hasColumn('promocoes', 'qtd_resgatada')) {
                    Promocao::query()->whereKey($promocao->id)->increment('qtd_resgatada');
                }

                $inscricao->update([
                    'ultima_visita' => $timestamp,
                ]);
            });
        } catch (QueryException $e) {
            if ($this->isDuplicateRedemptionConstraint($e)) {
                throw new DomainException('Promoção já validada para este cliente.', 0, $e);
            }

            throw $e;
        }

        app(IndicacaoService::class)->liberarNaPrimeiraCompra((int) $customer->id);

        return $this->customerPromotions($empresa, $customer);
    }

    public function weeklySendStatus(Empresa $empresa): array
    {
        $limit = $this->weeklySendLimit();
        $unlimited = $limit <= 0;
        $windowDays = $this->weeklySendWindowDays();
        $used = Promocao::query()
            ->where('empresa_id', $empresa->id)
            ->whereNotNull('data_envio')
            ->where('data_envio', '>=', now()->subDays($windowDays))
            ->count();

        return [
            'limit' => $limit,
            'unlimited' => $unlimited,
            'window_days' => $windowDays,
            'used' => $used,
            'remaining' => $unlimited ? PHP_INT_MAX : max(0, $limit - $used),
        ];
    }

    public function sendPromotion(Empresa $empresa, Promocao $promocao, User $actor): array
    {
        $this->guardCompanyPromotionOwnership($empresa, $promocao);

        if (!$promocao->isOperationallyAvailable()) {
            throw new DomainException($promocao->isExpired()
                ? 'Promoção expirada.'
                : 'Promoção inativa ou indisponível.');
        }

        if ($promocao->foiEnviada()) {
            throw new DomainException('Esta promoção já foi enviada por push no MVP atual. Crie uma nova promoção para um novo disparo.');
        }

        $weeklyStatus = $this->weeklySendStatus($empresa);
        if (empty($weeklyStatus['unlimited']) && $weeklyStatus['remaining'] <= 0) {
            throw new DomainException(sprintf(
                'Limite de envio atingido. Cada empresa pode enviar no máximo %d promoções instantâneas a cada %d dias.',
                $weeklyStatus['limit'],
                $weeklyStatus['window_days']
            ));
        }

        $inscricoes = InscricaoEmpresa::query()
            ->with('user')
            ->where('empresa_id', $empresa->id)
            ->get()
            ->filter(fn (InscricaoEmpresa $inscricao) => $inscricao->user && $this->isCustomer($inscricao->user))
            ->values();

        if ($inscricoes->isEmpty()) {
            throw new DomainException('Nenhum cliente vinculado a empresa para receber esta promoção.');
        }

        $auth = $this->pushDeliveryService->auth();

        $targetUserIds = $inscricoes->pluck('user_id')->unique()->values();
        $subscriptionsByUser = PushSubscription::query()
            ->active()
            ->whereIn('user_id', $targetUserIds->all())
            ->get()
            ->groupBy('user_id');

        $sentAt = now();
        $title = $empresa->tituloDoAviso($promocao->notificationTitle());
        $body = $promocao->notificationBody();
        $payload = [
            'type' => 'promocao',
            'empresa_id' => $empresa->id,
            'promocao_id' => $promocao->id,
            'url' => '/detalhe_do_parceiro.html?id=' . $empresa->id,
            'image' => $promocao->imageUrl(),
        ];
        if ($empresa->logo) {
            $payload['icon'] = $empresa->logo;
        }

        $stats = [
            'status' => $auth === null ? 'config_missing' : 'pending',
            'config_missing' => $auth === null,
            'message' => $auth === null ? 'Configuração de push pendente no servidor.' : null,
            'total_elegiveis' => $inscricoes->count(),
            'total_com_subscription' => 0,
            'enviados' => 0,
            'falhas' => 0,
            'ignorados_sem_subscription' => 0,
            'ignorados_sem_vinculo' => 0,
            'total_targeted' => $inscricoes->count(),
            'total_with_subscription' => 0,
            'total_sent' => 0,
            'total_failed' => 0,
            'total_without_subscription' => 0,
        ];

        foreach ($inscricoes as $inscricao) {
            $customer = $inscricao->user;
            if (!$customer) {
                continue;
            }

            $log = NotificacaoPush::query()->create([
                'user_id' => $customer->id,
                'empresa_id' => $empresa->id,
                'promocao_id' => $promocao->id,
                'tipo' => 'promocao',
                'titulo' => $title,
                'mensagem' => $body,
                'imagem' => $promocao->imagem,
                'status' => self::LOG_STATUS_PENDING,
                'erro' => null,
                'enviado' => false,
                'data_envio' => null,
            ]);
            app(AvisoNoAppService::class)->registrar($customer->id, $empresa, $title, $body, $promocao->imageUrl(), 'promocao', ['promocao_id' => $promocao->id]);

            $subscriptions = $subscriptionsByUser->get($customer->id, collect());
            if ($subscriptions->isEmpty()) {
                $stats['ignorados_sem_subscription']++;
                $stats['total_without_subscription']++;
                $log->update([
                    'status' => self::LOG_STATUS_NO_SUBSCRIPTION,
                    'erro' => 'Cliente sem subscription push ativa.',
                    'data_envio' => $sentAt,
                ]);
                continue;
            }

            $stats['total_com_subscription']++;
            $stats['total_with_subscription']++;

            $result = $auth === null
                ? [
                    'sent' => false,
                    'error' => 'Configuração de push pendente no servidor.',
                    'status' => 'config_missing',
                    'config_missing' => true,
                ]
                : $this->pushDeliveryService->deliverToSubscriptions($subscriptions, $title, $body, $payload, $auth);

            if ($result['sent']) {
                $stats['enviados']++;
                $stats['total_sent']++;
                $log->update([
                    'status' => self::LOG_STATUS_SENT,
                    'erro' => $result['error'] ?: null,
                    'enviado' => true,
                    'data_envio' => $sentAt,
                ]);
            } else {
                $stats['falhas']++;
                $stats['total_failed']++;
                $log->update([
                    'status' => self::LOG_STATUS_FAILED,
                    'erro' => $result['error'] ?: 'Falha ao entregar push para este cliente.',
                    'data_envio' => $sentAt,
                ]);
            }
        }

        if (($stats['enviados'] ?? 0) > 0) {
            DB::transaction(function () use ($promocao, $sentAt): void {
                $promocao->update([
                    'data_envio' => $sentAt,
                ]);
            });

            $promocao->refresh();
            if (Schema::hasColumn('promocoes', 'total_envios')) {
                $promocao->update([
                    'total_envios' => (int) ($promocao->total_envios ?? 0) + $stats['total_sent'],
                ]);
            }
        }

        if (($stats['enviados'] ?? 0) > 0) {
            $stats['status'] = 'sent';
            $stats['config_missing'] = false;
        } elseif (($stats['config_missing'] ?? false) === true) {
            $stats['status'] = 'config_missing';
        } elseif (($stats['total_com_subscription'] ?? 0) === 0) {
            $stats['status'] = 'no_subscription';
            $stats['message'] = 'A promoção esta pronta, mas nenhum cliente vinculado ativou notificações neste dispositivo ainda. Peça para o cliente clicar em Ativar notificações no app.';
        } else {
            $stats['status'] = 'failed';
            $stats['message'] = 'Não foi possível entregar a promoção para os clientes com notificações ativas.';
        }

        return [
            'promocao' => $this->serializePromotion($promocao->refresh()),
            'weekly_limit' => $this->weeklySendStatus($empresa),
            'delivery' => $stats,
        ];
    }

    private function weeklySendLimit(): int
    {
        // 0 (ou negativo) = ilimitado. Padrao agora e ilimitado; defina a env para limitar.
        return max(0, (int) env('PROMOTION_WEEKLY_SEND_LIMIT', 0));
    }

    private function weeklySendWindowDays(): int
    {
        return max(1, (int) env('PROMOTION_WEEKLY_SEND_WINDOW_DAYS', self::WEEKLY_SEND_WINDOW_DAYS));
    }

    public function serializePromotion(Promocao $promocao, array $extra = []): array
    {
        $status = $promocao->isExpired()
            ? 'expired'
            : ($promocao->isOperationallyAvailable()
                ? 'available'
                : ($promocao->ativo && ! $promocao->jaComecou() ? 'scheduled' : 'inactive'));

        return array_merge([
            'id' => $promocao->id,
            'empresa_id' => $promocao->empresa_id,
            'titulo' => $promocao->titulo,
            'descricao' => $promocao->descricao,
            'brinde' => $promocao->brinde,
            'imagem' => $promocao->imagem,
            'imagem_url' => $promocao->imageUrl(),
            'desconto' => $promocao->desconto,
            'preco' => $promocao->desconto,
            'tipo' => $promocao->tipo_recompensa,
            'tipo_recompensa' => $promocao->tipo_recompensa,
            'data_inicio' => optional($promocao->data_inicio)->toDateString(),
            'validade' => optional($promocao->expirationDate())->toDateString(),
            'data_expiracao' => optional($promocao->expirationDate())->toDateString(),
            'inicio_em' => $promocao->inicio_em?->utc()->toIso8601String(),
            'fim_em' => $promocao->fim_em?->utc()->toIso8601String(),
            'texto_curto' => $promocao->texto_curto,
            'destaque' => $promocao->destaque,
            'linha_inferior' => $promocao->linha_inferior,
            'notification_title' => $promocao->notificationTitle(),
            'notification_body' => $promocao->notificationBody(),
            'ativo' => (bool) $promocao->ativo,
            'status' => $status,
            'legacy_status' => $promocao->status ?: $this->determineLegacyStatus((bool) $promocao->ativo, optional($promocao->expirationDate())->toDateString(), $promocao->fim_em),
            'enviada_em' => optional($promocao->data_envio)->toIso8601String(),
            'data_envio' => optional($promocao->data_envio)->toIso8601String(),
            'total_envios' => (int) ($promocao->total_envios ?? 0),
        ], $extra);
    }

    private function serializePromotionForViewer(
        Promocao $promocao,
        ?User $viewer,
        ?InscricaoEmpresa $inscricao
    ): array {
        $base = $this->serializePromotion($promocao);

        if (!$viewer || !$this->isCustomer($viewer)) {
            return array_merge($base, [
                'viewer_status' => 'public',
                'message' => 'Promoção publica disponível. A validação acontece no estabelecimento.',
                'can_self_redeem' => false,
                'can_present_qr' => false,
                'redeemed_at' => null,
            ]);
        }

        if (!$inscricao) {
            return array_merge($base, [
                'viewer_status' => 'not_linked',
                'message' => 'Vincule-se a empresa para ficar elegível a esta promoção.',
                'can_self_redeem' => false,
                'can_present_qr' => false,
                'redeemed_at' => null,
            ]);
        }

        $resgate = $this->findRedemption($promocao, $viewer);
        if ($resgate) {
            return array_merge($base, [
                'viewer_status' => 'redeemed',
                'message' => 'Promoção já validada anteriormente para este cliente.',
                'can_self_redeem' => false,
                'can_present_qr' => false,
                'redeemed_at' => optional($resgate->redeemed_at)->toIso8601String(),
            ]);
        }

        return array_merge($base, [
            'viewer_status' => 'available',
            'message' => 'Apresente seu QR Code no estabelecimento para validar.',
            'can_self_redeem' => false,
            'can_present_qr' => true,
            'redeemed_at' => null,
        ]);
    }

    private function customerPromotionsMessage(array $items, bool $hasLink): string
    {
        if ($items === []) {
            return 'Nenhuma promoção ativa no momento.';
        }

        if (!$hasLink) {
            return 'Promoções visíveis, mas o cliente precisa estar vinculado para ficar elegível.';
        }

        $available = collect($items)->where('viewer_status', 'available')->count();
        if ($available > 0) {
            return 'Cliente com promoção disponível para validação no estabelecimento.';
        }

        $redeemed = collect($items)->where('viewer_status', 'redeemed')->count();
        if ($redeemed > 0) {
            return 'Todas as promoções atuais desta empresa já foram utilizadas por este cliente.';
        }

        return 'Nenhuma promoção elegível para este cliente no momento.';
    }

    private function guardCompanyPromotionOwnership(Empresa $empresa, Promocao $promocao): void
    {
        if ($promocao->empresa_id !== $empresa->id) {
            throw new DomainException('Empresa não pode operar promoção de outra empresa.');
        }
    }

    private function findInscricao(Empresa $empresa, User $customer): ?InscricaoEmpresa
    {
        return InscricaoEmpresa::query()
            ->where('empresa_id', $empresa->id)
            ->where('user_id', $customer->id)
            ->first();
    }

    private function findRedemption(Promocao $promocao, User $customer): ?PromocaoResgate
    {
        return PromocaoResgate::query()
            ->where('promocao_id', $promocao->id)
            ->where('user_id', $customer->id)
            ->where('status', PromocaoResgate::STATUS_REDEEMED)
            ->latest('id')
            ->first();
    }

    private function isCustomer(User $user): bool
    {
        $perfil = Str::lower(trim((string) ($user->perfil ?? $user->role ?? $user->tipo ?? '')));

        return in_array($perfil, ['cliente', 'customer'], true);
    }

    private function parseHorarioLocal(mixed $valor): ?Carbon
    {
        $texto = trim((string) $valor);

        return $texto === '' ? null : Carbon::parse($texto, Promocao::FUSO)->utc();
    }

    private function determineLegacyStatus(bool $ativo, ?string $validade, ?Carbon $fimEm = null): string
    {
        $fim = $fimEm ?? ($validade ? Carbon::parse($validade, Promocao::FUSO)->endOfDay() : null);

        if ($fim && now()->gt($fim)) {
            return Promocao::STATUS_EXPIRED;
        }

        return $ativo ? Promocao::STATUS_ACTIVE : Promocao::STATUS_PAUSED;
    }

    private function normalizeNullableString($value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = trim((string) $value);

        return $normalized === '' ? null : $normalized;
    }

    private function deleteStoredImageIfNeeded(?string $path): void
    {
        $path = trim((string) $path);
        if ($path === '' || str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/storage/')) {
            return;
        }

        Storage::disk('public')->delete($path);
    }

    private function extractPgsqlBooleanAttributes(string $table, array &$data, array $columns): array
    {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            return [];
        }

        $values = [];
        foreach ($columns as $column) {
            if (!array_key_exists($column, $data) || !$this->isBooleanColumn($table, $column)) {
                continue;
            }

            $values[$column] = (bool) $data[$column];
            unset($data[$column]);
        }

        return $values;
    }

    private function applyPgsqlBooleanAttributes(string $table, int $id, array $values): void
    {
        if ($values === []) {
            return;
        }

        $payload = [];
        foreach ($values as $column => $value) {
            $payload[$column] = DB::raw($value ? 'true' : 'false');
        }

        DB::table($table)->where('id', $id)->update($payload);
    }

    private function isBooleanColumn(string $table, string $column): bool
    {
        if (!Schema::hasTable($table) || !Schema::hasColumn($table, $column)) {
            return false;
        }

        try {
            $type = strtolower((string) Schema::getColumnType($table, $column));

            return in_array($type, ['bool', 'boolean'], true);
        } catch (\Throwable) {
            return false;
        }
    }

    private function isDuplicateRedemptionConstraint(QueryException $e): bool
    {
        return str_contains(Str::lower($e->getMessage()), 'promocao_resgates_promocao_user_unique');
    }


    /** @var array<int, ?string> */
    private array $slugsDeCategoria = [];

    private function slugDaCategoria(Empresa $empresa): ?string
    {
        $id = (int) ($empresa->categoria_id ?? 0);
        if ($id <= 0) {
            return null;
        }

        return $this->slugsDeCategoria[$id] ??= DB::table('categorias')->where('id', $id)->value('slug');
    }

}
