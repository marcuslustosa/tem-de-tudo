<?php

namespace Tests\Feature;

use App\Models\Avaliacao;
use App\Models\CartaoFidelidade;
use App\Models\Empresa;
use App\Models\Notification;
use App\Models\Pedido;
use App\Models\Produto;
use App\Models\Promocao;
use App\Models\User;
use Database\Seeders\Dados\CatalogoDemo;
use Database\Seeders\PrimeClubeDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoCompletoTest extends TestCase
{
    use RefreshDatabase;

    private function lojasDoDemo()
    {
        return Empresa::query()->whereIn('owner_id', User::query()->where('email', 'like', 'loja.%@demo.local')->pluck('id'));
    }

    public function test_demo_tem_3_lojas_por_categoria_com_tudo_preenchido_e_nao_duplica(): void
    {
        Storage::fake('public');
        $this->seed(PrimeClubeDemoSeeder::class);
        $this->seed(PrimeClubeDemoSeeder::class);

        $lojas = $this->lojasDoDemo()->get();
        $this->assertCount(count(CatalogoDemo::categorias()) * 3, $lojas);
        $this->assertSame(3, $lojas->groupBy('categoria_id')->map->count()->unique()->sole());

        $ids = $lojas->pluck('id');
        $this->assertSame(0, $lojas->filter(fn ($l) => ! $l->logo || ! $l->banner || ! $l->latitude || ! $l->descricao || ! $l->whatsapp)->count());
        $this->assertSame($lojas->count(), Produto::query()->whereIn('empresa_id', $ids)->where('tipo', 'produto')->whereNotNull('imagem')->distinct()->count('empresa_id'));
        $this->assertSame($lojas->count(), CartaoFidelidade::query()->whereIn('empresa_id', $ids)->count());
        $this->assertSame($lojas->count() * 2, Promocao::query()->whereIn('empresa_id', $ids)->count());
        $this->assertGreaterThan(0, Promocao::query()->whereIn('empresa_id', $ids)->where('inicio_em', '>', now())->count());
        $this->assertGreaterThanOrEqual($lojas->count() * 2, Avaliacao::query()->whereIn('empresa_id', $ids)->count());
        $this->assertGreaterThan(0, Pedido::query()->whereIn('empresa_id', $ids)->count());
        $this->assertSame(12, User::query()->where('email', 'like', 'cliente__@demo.local')->count());
        $this->assertGreaterThan(0, Notification::query()->whereIn('user_id', User::query()->where('email', 'like', 'cliente__@demo.local')->pluck('id'))->count());
        $this->assertSame('revenda', User::query()->where('email', 'vendedor@demo.local')->value('perfil'));
        $this->assertNotNull(User::query()->where('email', 'malagueta@demo.local')->first());
        Storage::disk('public')->assertExists('produtos/demo/restaurantes-1-0.svg');
    }

    public function test_limpar_demo_so_apaga_com_confirmacao_e_preserva_dados_reais(): void
    {
        Storage::fake('public');
        $this->seed(PrimeClubeDemoSeeder::class);
        $real = Empresa::factory()->create(['nome' => 'Loja de Verdade']);

        $this->artisan('demo:limpar')->assertSuccessful();
        $this->assertGreaterThan(0, $this->lojasDoDemo()->count());

        $this->artisan('demo:limpar', ['--confirmar' => true])->assertSuccessful();

        $this->assertSame(0, User::query()->where('email', 'like', '%@demo.local')->count());
        $this->assertSame(0, Empresa::query()->where('id', '!=', $real->id)->whereHas('owner', fn ($q) => $q->where('email', 'like', '%@demo.local'))->count());
        $this->assertNotNull($real->fresh());
        $this->assertNotNull(User::find($real->owner_id));
        Storage::disk('public')->assertMissing('produtos/demo/restaurantes-1-0.svg');
    }
}
