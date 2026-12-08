<?php

namespace Tests\Feature;

use App\Mail\ResetPasswordMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EmailESenhaTest extends TestCase
{
    use RefreshDatabase;

    private function cliente(): array
    {
        $user = User::factory()->create(['email' => 'ana@exemplo.test', 'password' => 'antiga123', 'perfil' => 'cliente', 'status' => 'ativo']);

        return [$user, ['Authorization' => 'Bearer ' . $user->createToken('t')->plainTextToken, 'Accept' => 'application/json']];
    }

    public function test_troca_de_email_exige_a_senha_atual(): void
    {
        [$user, $cabecalhos] = $this->cliente();

        $this->withHeaders($cabecalhos)->putJson('/api/perfil', ['email' => 'nova@exemplo.test'])->assertStatus(422);
        $this->withHeaders($cabecalhos)->putJson('/api/perfil', ['email' => 'nova@exemplo.test', 'current_password' => 'antiga123'])->assertOk();

        $this->assertSame('nova@exemplo.test', $user->fresh()->email);
    }

    public function test_troca_de_senha_autenticado(): void
    {
        [$user, $cabecalhos] = $this->cliente();

        $this->withHeaders($cabecalhos)->postJson('/api/auth/change-password', [
            'current_password' => 'antiga123', 'password' => 'novasenha1', 'password_confirmation' => 'novasenha1',
        ])->assertOk();

        $this->assertTrue(Hash::check('novasenha1', $user->fresh()->password));
    }

    public function test_link_de_redefinicao_vence_em_uma_hora(): void
    {
        $this->cliente();
        DB::table('password_reset_tokens')->insert(['email' => 'ana@exemplo.test', 'token' => Hash::make('abc'), 'created_at' => now()->subMinutes(61)]);

        $this->postJson('/api/auth/reset-password', [
            'email' => 'ana@exemplo.test', 'token' => 'abc', 'password' => 'novasenha1', 'password_confirmation' => 'novasenha1',
        ])->assertStatus(422);
    }

    public function test_link_do_email_aponta_para_uma_pagina_que_existe(): void
    {
        $html = (new ResetPasswordMail('abc', 'ana@exemplo.test'))->render();

        $this->assertStringContainsString('/reset_password.html?token=abc', $html);
        $this->assertFileExists(public_path('reset_password.html'));
    }
}
