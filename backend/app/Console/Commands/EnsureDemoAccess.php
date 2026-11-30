<?php

namespace App\Console\Commands;

use App\Models\Empresa;
use App\Models\InscricaoEmpresa;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

class EnsureDemoAccess extends Command
{
    protected $signature = 'app:ensure-demo-access {--sync-passwords : Atualiza a senha mesmo quando o usuario ja existe}';
    protected $description = 'Garante 1 acesso de demo por perfil (admin, empresa, cliente) para handoff';

    public function handle(): int
    {
        if (!$this->isDemoAccessEnabled()) {
            $this->info('DEMO_ACCESS_ENABLED=false: provisionamento de acessos demo desativado.');
            return self::SUCCESS;
        }

        $syncPasswords = (bool) $this->option('sync-passwords');

        // Mesma fonte do seeder: config/demo.php. Ler env() aqui deixava os dois
        // caminhos livres para divergir, e um `config:cache` no deploy faria
        // este comando cair silenciosamente nos defaults locais.
        $admin = $this->upsertUser(
            email: (string) config('demo.admin_email'),
            name: (string) config('demo.admin_nome'),
            perfil: 'admin',
            password: (string) config('demo.admin_senha'),
            telefone: '(11) 99999-1001',
            syncPassword: $syncPasswords
        );

        $empresaUser = $this->upsertUser(
            email: (string) config('demo.empresa_email'),
            name: (string) config('demo.empresa_nome'),
            perfil: 'empresa',
            password: (string) config('demo.empresa_senha'),
            telefone: '(11) 99999-1002',
            syncPassword: $syncPasswords
        );

        $cliente = $this->upsertUser(
            email: (string) config('demo.cliente_email'),
            name: (string) config('demo.cliente_nome'),
            perfil: 'cliente',
            password: (string) config('demo.cliente_senha'),
            telefone: '(11) 99999-1003',
            syncPassword: $syncPasswords
        );

        $empresaId = $this->ensureEmpresaForOwner($empresaUser);
        $pushClient = $this->ensurePushTestCustomer($empresaId);

        $this->line('');
        $this->info('Acessos de demo garantidos com sucesso:');
        $this->line("- Admin:   {$admin->email}");
        $this->line("- Empresa: {$empresaUser->email}");
        $this->line("- Cliente: {$cliente->email}");
        $this->line("- Push:    {$pushClient->email}");
        if ($empresaId !== null) {
            $this->line("- Empresa vinculada ID: {$empresaId}");
        }

        if (!$syncPasswords) {
            $this->warn('Senha nao foi forçada para usuarios preexistentes (--sync-passwords nao informado).');
        }

        return self::SUCCESS;
    }

    private function isDemoAccessEnabled(): bool
    {
        $value = config('demo.acesso_habilitado');
        if (is_bool($value)) {
            return $value;
        }

        return in_array(strtolower((string) $value), ['1', 'true', 'yes', 'on'], true);
    }

    private function upsertUser(
        string $email,
        string $name,
        string $perfil,
        string $password,
        string $telefone,
        bool $syncPassword
    ): User {
        $user = User::query()->firstOrNew(['email' => strtolower(trim($email))]);
        $isNew = !$user->exists;
        $roleColumn = $this->resolveUsersRoleColumn();

        if (Schema::hasColumn('users', 'name')) {
            $user->name = $name;
        }
        if (Schema::hasColumn('users', $roleColumn)) {
            $user->{$roleColumn} = $perfil;
        }
        if ($roleColumn !== 'perfil' && Schema::hasColumn('users', 'perfil')) {
            $user->perfil = $perfil;
        }
        if (Schema::hasColumn('users', 'status')) {
            $user->status = 'ativo';
        }
        if (Schema::hasColumn('users', 'telefone')) {
            $user->telefone = $telefone;
        }
        if (Schema::hasColumn('users', 'is_active')) {
            $user->is_active = $this->dbBooleanValue('users', 'is_active', true);
        }

        if (!$user->email_verified_at) {
            $user->email_verified_at = now();
        }

        if (Schema::hasColumn('users', 'terms_accepted_at') && !$user->terms_accepted_at) {
            $user->terms_accepted_at = now();
        }

        if (Schema::hasColumn('users', 'privacy_policy_accepted_at') && !$user->privacy_policy_accepted_at) {
            $user->privacy_policy_accepted_at = now();
        }

        if (Schema::hasColumn('users', 'data_processing_consent_at') && !$user->data_processing_consent_at) {
            $user->data_processing_consent_at = now();
        }

        if (Schema::hasColumn('users', 'marketing_consent')) {
            $user->marketing_consent = $this->dbBooleanValue('users', 'marketing_consent', false);
        }

        if (Schema::hasColumn('users', 'consent_version') && empty($user->consent_version)) {
            $user->consent_version = (string) config('privacy.default_consent_version', 'v1');
        }

        if ($isNew || $syncPassword) {
            $user->password = Hash::make($password);
        }

        if ($perfil === 'admin' && Schema::hasColumn('users', 'permissions')) {
            $permissions = [
                'manage_system',
                'manage_users',
                'view_reports',
                'manage_companies',
                'manage_promotions',
            ];
            $user->permissions = json_encode($permissions);
        }

        $user->save();

        $label = strtoupper($perfil);
        if ($isNew) {
            $this->info("{$label}: criado ({$user->email})");
        } else {
            $this->info("{$label}: atualizado ({$user->email})");
        }

        return $user;
    }

    private function resolveUsersRoleColumn(): string
    {
        if (Schema::hasColumn('users', 'perfil')) {
            return 'perfil';
        }
        if (Schema::hasColumn('users', 'role')) {
            return 'role';
        }
        if (Schema::hasColumn('users', 'tipo')) {
            return 'tipo';
        }

        return 'perfil';
    }

    private function ensureEmpresaForOwner(User $owner): ?int
    {
        if (!Schema::hasTable('empresas')) {
            return null;
        }

        $defaults = [
            'nome' => (string) config('demo.empresa_razao'),
            'ramo' => 'restaurante',
            'categoria' => 'Restaurante',
            'descricao' => 'Galpao gastronomico com almoco executivo, happy hour e fidelizacao por QR Code.',
            'endereco' => 'Rua do Mercado, 128 - Centro, Sao Paulo - SP',
            'telefone' => '(11) 4002-1101',
            'whatsapp' => '(11) 98888-2101',
            'instagram' => '@malaguetagalpao',
            'facebook' => 'malaguetagalpao',
            'cnpj' => (string) config('demo.empresa_cnpj'),
            'ativo' => $this->dbBooleanValue('empresas', 'ativo', true),
            'status' => Empresa::STATUS_ACTIVE,
            'points_multiplier' => 1.0,
            'logo' => '/img/logo.png',
        ];

        $empresa = Empresa::query()->where('owner_id', $owner->id)->first();
        if (!$empresa && Schema::hasColumn('empresas', 'cnpj')) {
            $empresa = Empresa::query()
                ->where('cnpj', $defaults['cnpj'])
                ->first();
        }
        if (!$empresa && Schema::hasColumn('empresas', 'nome')) {
            $empresa = Empresa::query()
                ->whereRaw('LOWER(nome) = ?', [mb_strtolower((string) $defaults['nome'], 'UTF-8')])
                ->first();
        }

        if ($empresa) {
            $empresa->fill($defaults);
            if ((int) ($empresa->owner_id ?? 0) === 0 || (int) $empresa->owner_id === (int) $owner->id) {
                $empresa->owner_id = $owner->id;
            }
            $empresa->save();
            return (int) $empresa->id;
        }

        $empresa = new Empresa();
        $empresa->owner_id = $owner->id;
        $empresa->fill($defaults);
        $empresa->save();

        return (int) $empresa->id;
    }

    private function ensurePushTestCustomer(?int $empresaId): User
    {
        $customer = $this->upsertUser(
            email: 'cliente.push@demo.local',
            name: 'Cliente Push iPhone',
            perfil: 'cliente',
            password: (string) config('demo.cliente_senha'),
            telefone: '(11) 99999-1004',
            syncPassword: true
        );

        if ($empresaId !== null && Schema::hasTable('inscricoes_empresa')) {
            InscricaoEmpresa::query()->firstOrCreate(
                [
                    'user_id' => $customer->id,
                    'empresa_id' => $empresaId,
                ],
                [
                    'data_inscricao' => now(),
                    'ultima_visita' => null,
                    'bonus_adesao_resgatado' => false,
                ]
            );
        }

        return $customer;
    }

    /**
     * Garante serializacao compativel de boolean entre bancos.
     * Postgres rejeita inteiro em coluna boolean em alguns ambientes.
     */
    private function dbBooleanValue(string $table, string $column, bool $value)
    {
        try {
            $driver = DB::connection()->getDriverName();
            // PostgreSQL nao aceita inteiro em coluna boolean em alguns cenarios.
            // Forcamos literal textual para evitar mismatch (boolean vs integer).
            if ($driver === 'pgsql') {
                return $value ? 'true' : 'false';
            }

            if (!Schema::hasColumn($table, $column)) {
                return $value;
            }

            $columnType = strtolower((string) Schema::getColumnType($table, $column));

            if (in_array($columnType, ['tinyint', 'smallint', 'int', 'integer'], true)) {
                return $value ? 1 : 0;
            }
        } catch (\Throwable) {
            // fallback para tipo nativo PHP
        }

        return $value;
    }
}
