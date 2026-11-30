<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoPushSenhaTest extends TestCase
{
    use RefreshDatabase;

    public function test_cliente_de_teste_de_push_usa_a_senha_configurada_e_nao_uma_fixa(): void
    {
        config(['demo.cliente_senha' => 'Senha#DoAmbiente2026']);

        $this->artisan('app:ensure-demo-access', ['--sync-passwords' => true])->assertSuccessful();

        $push = User::query()->where('email', 'cliente.push@demo.local')->firstOrFail();
        $this->assertFalse(Hash::check('password', $push->password));
        $this->assertTrue(Hash::check('Senha#DoAmbiente2026', $push->password));
    }

    public function test_seeder_demo_nao_deixa_contas_com_senha_fixa(): void
    {
        config([
            'demo.admin_senha' => 'Admin#DoAmbiente2026',
            'demo.empresa_senha' => 'Empresa#DoAmbiente2026',
            'demo.cliente_senha' => 'Senha#DoAmbiente2026',
        ]);
        User::factory()->create(['email' => 'texano@demo.local', 'perfil' => 'empresa', 'password' => Hash::make('password')]);
        User::factory()->create(['email' => 'maria@demo.local', 'perfil' => 'cliente', 'password' => Hash::make('trocada-pela-maria')]);

        $this->seed(\Database\Seeders\I9PlusDemoSeeder::class);

        $this->assertTrue(Hash::check('Empresa#DoAmbiente2026', User::where('email', 'texano@demo.local')->value('password')));
        $this->assertTrue(Hash::check('trocada-pela-maria', User::where('email', 'maria@demo.local')->value('password')));

        $comSenhaFixa = User::query()->get()->filter(fn (User $u) => Hash::check('password', $u->password));
        $this->assertSame([], $comSenhaFixa->pluck('email')->all());
    }
}
