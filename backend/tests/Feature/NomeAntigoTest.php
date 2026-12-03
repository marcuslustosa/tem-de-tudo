<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NomeAntigoTest extends TestCase
{
    use RefreshDatabase;

    public function test_enderecos_das_telas_nao_levam_o_nome_antigo(): void
    {
        $this->assertSame([], array_map('basename', glob(public_path('*tem_de_tudo*')) ?: []));
        $this->assertFileExists(public_path('home.html'));
        $this->assertFileExists(public_path('parceiros.html'));
    }

    public function test_link_antigo_continua_abrindo_a_tela_nova_com_os_filtros(): void
    {
        $this->get('/parceiros_tem_de_tudo.html?categoria=beleza')->assertRedirect('/parceiros.html?categoria=beleza');
        $this->get('/home_tem_de_tudo.html')->assertRedirect('/home.html');
    }

    public function test_nome_antigo_salvo_nas_configuracoes_aparece_como_prime_clube(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('admin-settings.json', json_encode(['platform_name' => 'Tem de Tudo']));
        Sanctum::actingAs(User::factory()->create(['perfil' => 'admin']), ['*']);

        $this->getJson('/api/admin/settings')->assertOk()->assertJsonPath('data.platform_name', 'Prime Clube');

        Storage::disk('local')->put('admin-settings.json', json_encode(['platform_name' => 'Winvo']));
        $this->getJson('/api/admin/settings')->assertOk()->assertJsonPath('data.platform_name', 'Prime Clube');

        Storage::disk('local')->put('admin-settings.json', json_encode(['platform_name' => 'Prime Tela']));
        $this->getJson('/api/admin/settings')->assertOk()->assertJsonPath('data.platform_name', 'Prime Clube');
    }

    public function test_estado_do_servico_e_emails_nao_citam_o_nome_antigo(): void
    {
        $arquivos = [public_path('status.php'), ...glob(resource_path('views/emails/*.blade.php')) ?: []];

        foreach ($arquivos as $arquivo) {
            $this->assertDoesNotMatchRegularExpression("/'tem-de-tudo'|www\.temdetudo/", (string) file_get_contents($arquivo), basename($arquivo));
        }
    }
}
