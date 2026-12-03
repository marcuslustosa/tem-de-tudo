<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'perfil',
        'telefone',
        'data_nascimento',
        'status',
        'is_active',
        'pontos',
        'pontos_pendentes',
        'nivel',
        'fcm_token',
        'email_notifications',
        'points_notifications',
        'security_notifications',
        'promotional_notifications',
        'ultimo_login',
        'ip_ultimo_login',
        'pontos_lifetime',
        'valor_gasto_total',
        'dias_consecutivos',
        'ultimo_checkin',
        'empresas_visitadas',
        'multiplicador_pontos',
        'posicao_ranking',
        'referral_code',
        'referred_by',
        'terms_accepted_at',
        'privacy_policy_accepted_at',
        'data_processing_consent_at',
        'marketing_consent',
        'consent_version',
        'creditos',
        'whatsapp',
        'expires_at',
    ];

    protected static function boot(): void
    {
        parent::boot();

        static::creating(function ($user) {
            static $supportsReferralCode = null;

            if ($supportsReferralCode === null) {
                try {
                    $supportsReferralCode = Schema::hasColumn($user->getTable(), 'referral_code');
                } catch (\Throwable) {
                    $supportsReferralCode = false;
                }
            }

            if ($supportsReferralCode && empty($user->referral_code)) {
                do {
                    $code = strtoupper(Str::random(8));
                } while (self::where('referral_code', $code)->exists());
                $user->referral_code = $code;
            }
        });

        // Conta anonimizada (exclusao): o historico de aceites sai junto.
        static::updated(function ($user) {
            if ($user->wasChanged('status') && $user->status === 'deleted') {
                try {
                    \App\Models\Consentimento::query()->where('user_id', $user->id)->delete();
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('nao foi possivel apagar os consentimentos: ' . $e->getMessage());
                }
            }
        });
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'data_nascimento' => 'date',
            'creditos' => 'decimal:2',
            'expires_at' => 'datetime',
            'pontos' => 'integer',
            'pontos_pendentes' => 'integer',
            'ultimo_login' => 'datetime',
            'email_notifications' => 'boolean',
            'points_notifications' => 'boolean',
            'security_notifications' => 'boolean',
            'promotional_notifications' => 'boolean',
            'is_active' => 'boolean',
            'pontos_lifetime' => 'integer',
            'valor_gasto_total' => 'integer',
            'dias_consecutivos' => 'integer',
            'ultimo_checkin' => 'date',
            'empresas_visitadas' => 'integer',
            'multiplicador_pontos' => 'decimal:2',
            'posicao_ranking' => 'integer',
            'terms_accepted_at' => 'datetime',
            'privacy_policy_accepted_at' => 'datetime',
            'data_processing_consent_at' => 'datetime',
            'marketing_consent' => 'boolean',
        ];
    }

    /**
     * Relacionamento com empresas (se for empresa)
     */
    public function empresa()
    {
        return $this->hasOne(Empresa::class, 'owner_id');
    }

    /**
     * Relacionamento com audit logs
     */
    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class);
    }

    /**
     * Usuários indicados por este usuário.
     */
    public function indicados()
    {
        return $this->hasMany(User::class, 'referred_by');
    }

    /**
     * Usuário que indicou este usuário.
     */
    public function quemIndicou()
    {
        return $this->belongsTo(User::class, 'referred_by');
    }

    /**
     * Relacionamento com push notifications
     */
    public function pushNotifications()
    {
        return $this->hasMany(PushNotification::class);
    }

    public function pushSubscriptions()
    {
        return $this->hasMany(PushSubscription::class);
    }

    public function dataPrivacyRequests()
    {
        return $this->hasMany(DataPrivacyRequest::class);
    }

    /**
     * Relacionamento com pagamentos
     */
    public function pagamentos()
    {
        return $this->hasMany(Pagamento::class);
    }

    /**
     * Relacionamento com check-ins (alias)
     */
    public function checkins()
    {
        return $this->hasMany(CheckIn::class);
    }

    /**
     * Relacionamento com pontos
     */
    public function pontos_historico()
    {
        return $this->hasMany(Ponto::class);
    }

    /**
     * Relacionamento com cupons
     */
    public function cupons()
    {
        return $this->hasMany(Coupon::class);
    }

    /**
     * Permissões simplificadas: admin tem todas, demais podem ser expandidas futuramente.
     */
    public function hasPermission(string $permission): bool
    {
        if ($this->perfil === 'admin') {
            return true;
        }

        $perms = $this->permissions;
        if (is_string($perms)) {
            $decoded = json_decode($perms, true);
            $perms = json_last_error() === JSON_ERROR_NONE ? $decoded : [];
        }

        if (is_array($perms)) {
            return in_array($permission, $perms);
        }

        return false;
    }

    /**
     * Relacionamento com badges conquistados
     */
    public function badges()
    {
        return $this->belongsToMany(Badge::class, 'user_badges')
                    ->withTimestamps()
                    ->withPivot('conquistado_em');
    }

    /**
     * Relacionamento com transações (para cálculo de valor gasto)
     */
    public function transacoes()
    {
        return $this->hasMany(Ponto::class)->where('tipo', 'like', '%compra%');
    }

    /**
     * Calcular nível do usuário baseado em pontos lifetime
     */
    public function calcularNivel(): array
    {
        $pontos = $this->pontos_lifetime ?? $this->pontos ?? 0;

        if ($pontos >= 5000) {
            return [
                'id' => 4,
                'nome' => 'Platina', 
                'cor' => '#e5e4e2', 
                'icone' => '💎',
                'min' => 5000, 
                'proximo' => null, 
                'multiplicador' => 1.3,
                'beneficios' => ['Bônus máx. de pontos', 'Descontos premium', 'Atendimento prioritário']
            ];
        } elseif ($pontos >= 1500) {
            return [
                'id' => 3,
                'nome' => 'Ouro', 
                'cor' => '#ffd700', 
                'icone' => '🥇',
                'min' => 1500, 
                'proximo' => 5000, 
                'multiplicador' => 1.2,
                'beneficios' => ['+20% pontos', 'Descontos especiais', 'Ofertas exclusivas']
            ];
        } elseif ($pontos >= 500) {
            return [
                'id' => 2,
                'nome' => 'Prata', 
                'cor' => '#c0c0c0', 
                'icone' => '🥈',
                'min' => 500, 
                'proximo' => 1500, 
                'multiplicador' => 1.1,
                'beneficios' => ['+10% pontos', 'Descontos iniciais']
            ];
        }

        return [
            'id' => 1,
            'nome' => 'Bronze', 
            'cor' => '#cd7f32', 
            'icone' => '🥉',
            'min' => 0, 
            'proximo' => 500, 
            'multiplicador' => 1.0,
            'beneficios' => ['Pontos básicos', 'Programa de fidelidade']
        ];
    }

    /**
     * Atualizar nível baseado em pontos lifetime
     */
    public function atualizarNivel()
    {
        $nivelAnterior = $this->nivel;
        $nivel_info = $this->calcularNivel();
        $this->nivel = $nivel_info['id'];
        $this->multiplicador_pontos = $nivel_info['multiplicador'];
        $this->save();

        // Dispara e-mail de notificação quando sobe de nível
        if ($nivelAnterior !== $nivel_info['id']) {
            try {
                $nivelNome = ucfirst($nivel_info['id']);
                \Illuminate\Support\Facades\Mail::to($this->email)
                    ->queue(new \App\Mail\PontosNotificationMail(
                        $this,
                        $this->pontos,
                        "Parabéns! Você subiu para o nível {$nivelNome}! 🎉",
                        'nivel_up'
                    ));

                // Webhook nível_up
                app(\App\Services\WebhookService::class)->disparar('nivel_up', [
                    'user_id'      => $this->id,
                    'nivel_novo'   => $nivel_info['id'],
                    'nivel_antigo' => $nivelAnterior,
                ]);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Falha ao notificar level-up', ['user_id' => $this->id, 'error' => $e->getMessage()]);
            }
        }

        return $nivel_info;
    }

    /**
     * Verificar e conquistar novos badges
     */
    public function verificarBadges()
    {
        $badges_conquistados = [];
        $badges_disponiveis = Badge::whereTrue('ativo')->get();
        
        foreach ($badges_disponiveis as $badge) {
            // Verifica se já tem o badge
            if ($this->badges()->where('badge_id', $badge->id)->exists()) {
                continue;
            }
            
            // Verifica se conquistou o badge
            if ($badge->verificarConquista($this)) {
                $this->badges()->attach($badge->id, [
                    'conquistado_em' => now()
                ]);
                $badges_conquistados[] = $badge;
            }
        }
        
        return $badges_conquistados;
    }

    /**
     * Processar check-in e atualizar estatísticas
     */
    public function processarCheckin(CheckIn $checkin)
    {
        // Atualizar pontos lifetime
        $this->pontos_lifetime += $checkin->pontos_ganhos;
        
        // Atualizar dias consecutivos
        $hoje = now()->format('Y-m-d');
        $ontem = now()->subDay()->format('Y-m-d');
        
        if ($this->ultimo_checkin?->format('Y-m-d') == $ontem) {
            $this->dias_consecutivos += 1;
        } elseif ($this->ultimo_checkin?->format('Y-m-d') != $hoje) {
            $this->dias_consecutivos = 1;
        }
        
        $this->ultimo_checkin = $hoje;
        
        // Atualizar contador de empresas visitadas
        $empresas_unicas = $this->checkIns()->distinct('empresa_id')->count();
        $this->empresas_visitadas = $empresas_unicas;
        
        $this->save();
        
        // Atualizar nível e verificar badges
        $this->atualizarNivel();
        return $this->verificarBadges();
    }

    /**
     * Processar compra e atualizar valor gasto
     */
    public function processarCompra($valor_centavos)
    {
        $this->valor_gasto_total += $valor_centavos;
        $this->save();
        
        // Atualizar nível e verificar badges
        $this->atualizarNivel();
        return $this->verificarBadges();
    }

    /**
     * Verificar se é admin
     */
    public function isAdmin(): bool
    {
        return $this->perfil === 'admin';
    }

    /**
     * Relacionamento com inscrições em empresas
     */
    public function inscricoes()
    {
        return $this->hasMany(InscricaoEmpresa::class);
    }

    /**
     * Relacionamento com empresas inscritas (através de inscricoes)
     */
    public function empresasInscritas()
    {
        return $this->belongsToMany(Empresa::class, 'inscricoes_empresa')
            ->withPivot('data_inscricao', 'ultima_visita', 'bonus_adesao_resgatado')
            ->withTimestamps();
    }

    /**
     * Relacionamento com QR Code do cliente
     */
    public function qrCode()
    {
        return $this->hasOne(QRCode::class);
    }

    /**
     * Relacionamento com progressos de cartões fidelidade
     */
    public function cartoesFidelidadeProgresso()
    {
        return $this->hasMany(CartaoFidelidadeProgresso::class);
    }

    /**
     * Relacionamento com avaliações feitas
     */
    public function avaliacoes()
    {
        return $this->hasMany(Avaliacao::class);
    }

    /**
     * Relacionamento com notificações push recebidas
     */
    public function notificacoesPush()
    {
        return $this->hasMany(NotificacaoPush::class);
    }

    /**
     * Verificar se hoje é aniversário
     */
    public function ehAniversarioHoje(): bool
    {
        if (!$this->data_nascimento) {
            return false;
        }
        
        $hoje = now();
        return $this->data_nascimento->month == $hoje->month 
            && $this->data_nascimento->day == $hoje->day;
    }


}
