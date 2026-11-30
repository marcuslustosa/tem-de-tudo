<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ExcluirContaTest extends TestCase
{
    use RefreshDatabase;

    public function test_cliente_exclui_a_propria_conta_confirmando_a_senha(): void
    {
        $cliente = User::factory()->create([
            'perfil' => 'cliente',
            'status' => 'ativo',
            'email' => 'sai@example.com',
            'password' => Hash::make('senha-forte-123'),
        ]);
        Sanctum::actingAs($cliente);

        $this->deleteJson('/api/auth/delete-account', ['password' => 'senha-forte-123'])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertNotSame('sai@example.com', $cliente->fresh()->email);
    }
}
