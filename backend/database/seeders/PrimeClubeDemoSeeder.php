<?php

namespace Database\Seeders;

use App\Models\Avaliacao;
use App\Models\BonusAdesao;
use App\Models\BonusAniversario;
use App\Models\CartaoFidelidade;
use App\Models\CartaoFidelidadeMovimento;
use App\Models\CartaoFidelidadeProgresso;
use App\Models\Empresa;
use App\Models\InscricaoEmpresa;
use App\Models\LembreteAusencia;
use App\Models\Notification;
use App\Models\Pedido;
use App\Models\Ponto;
use App\Models\Produto;
use App\Models\Promocao;
use App\Models\User;
use App\Support\Ilustracoes;
use Carbon\Carbon;
use Database\Seeders\Dados\CatalogoDemo;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Demo completo para apresentar e vender: 3 lojas por categoria, clientes, vendedor, pedidos e mensagens.
 * Tudo fica em contas @demo.local e é apagado por `php artisan demo:limpar --confirmar`.
 */
class PrimeClubeDemoSeeder extends Seeder
{
    public const DOMINIO = '@demo.local';
    private const CENTRO = [-23.5880, -46.6370];

    /** @var array<string, array<string, bool>> */
    private array $colunas = [];

    public function run(): void
    {
        if (! Schema::hasTable('empresas') || ! Schema::hasTable('users')) {
            return;
        }

        $this->call(I9PlusDemoSeeder::class);

        mt_srand(20261205);
        $agora = now();
        $clientes = $this->clientes($agora);
        $vendedor = $this->vendedor();
        $categorias = DB::table('categorias')->pluck('id', 'slug');
        $indice = 0;

        foreach (CatalogoDemo::categorias() as $slug => $dados) {
            foreach ($dados['lojas'] as $n => $nome) {
                $indice++;
                $empresa = $this->loja($slug, $n + 1, $nome, $dados, $categorias[$slug] ?? null, $indice, $n === 0 && $indice % 5 === 1 ? $vendedor : null);
                $this->movimentoDaLoja($empresa, $slug, $dados, $clientes, $indice, $agora);
            }
        }

        if (Schema::hasTable('pontos')) {
            foreach ($clientes as $cliente) {
                $cliente->forceFill(['pontos' => (int) Ponto::query()->where('user_id', $cliente->id)->sum('pontos')])->save();
            }
        }

        $this->command?->info("Demo Prime Clube: {$indice} lojas e " . count($clientes) . ' clientes.');
    }

    /** @return list<User> */
    private function clientes(Carbon $agora): array
    {
        $lista = [];
        foreach (CatalogoDemo::clientes() as $i => [$nome, $telefone, $nascimento]) {
            $lista[] = $this->usuario(sprintf('cliente%02d', $i + 1) . self::DOMINIO, [
                'name' => $nome,
                'perfil' => 'cliente',
                'status' => 'ativo',
                'telefone' => $telefone,
                'data_nascimento' => sprintf($nascimento, $agora->month),
                'password' => Hash::make((string) config('demo.cliente_senha')),
                'pontos' => 0,
                'nivel' => 'Bronze',
                'email_verified_at' => $agora,
            ]);
        }

        return $lista;
    }

    private function vendedor(): User
    {
        $user = $this->usuario('vendedor' . self::DOMINIO, [
            'name' => 'Rafael Vendedor Demo',
            'perfil' => 'revenda',
            'status' => 'ativo',
            'telefone' => '(11) 97002-0001',
            'password' => Hash::make((string) config('demo.empresa_senha')),
            'creditos' => 500,
            'email_verified_at' => now(),
        ]);
        if (Schema::hasColumn('users', 'codigo_indicacao') && ! $user->codigo_indicacao) {
            $user->forceFill(['codigo_indicacao' => 'PRIMEDEM'])->save();
        }

        return $user;
    }

    private function loja(string $slug, int $n, string $nome, array $dados, ?int $categoriaId, int $indice, ?User $vendedor): Empresa
    {
        [$objeto, $paleta] = Ilustracoes::daCategoria($slug);
        $chave = "{$slug}-{$n}";
        $cor = CatalogoDemo::cores()[$indice % count(CatalogoDemo::cores())];
        $dono = $this->usuario("loja.{$chave}" . self::DOMINIO, [
            'name' => 'Responsável ' . $nome,
            'perfil' => 'empresa',
            'status' => 'ativo',
            'telefone' => sprintf('(11) 96%03d-%04d', $indice, $indice * 7),
            'password' => Hash::make((string) config('demo.empresa_senha')),
            'email_verified_at' => now(),
        ]);

        $logo = $this->arquivo("empresas/logos/demo/{$chave}.svg", Ilustracoes::logo($nome, $cor, $objeto, explode(' ', $nome)[0]));
        $capa = $this->arquivo("empresas/banners/demo/{$chave}.svg", Ilustracoes::arte($objeto, $paleta, 1280, 480, 0.5));
        $ruas = CatalogoDemo::ruas();
        $bairros = CatalogoDemo::bairros();
        $instagram = '@' . preg_replace('/[^a-z0-9]/', '', mb_strtolower($this->semAcento($nome)));

        $empresa = Empresa::query()->where('owner_id', $dono->id)->first() ?? new Empresa();
        $this->preencher($empresa, [
            'owner_id' => $dono->id,
            'user_id' => $dono->id,
            'nome' => $nome,
            'categoria' => DB::table('categorias')->where('slug', $slug)->value('name') ?? $slug,
            'categoria_id' => $categoriaId,
            'ramo' => $slug,
            'descricao' => $dados['descricao'],
            'telefone' => sprintf('(11) 3%03d-%04d', $indice, $indice * 13 % 10000),
            'whatsapp' => sprintf('(11) 98%03d-%04d', $indice, $indice * 17 % 10000),
            'instagram' => $instagram,
            'endereco' => sprintf('%s, %d - %s, São Paulo - SP', $ruas[$indice % count($ruas)], 100 + $indice * 7, $bairros[$indice % count($bairros)]),
            'cnpj' => sprintf('%02d.%03d.%03d/0001-%02d', 40 + intdiv($indice, 100), $indice, $indice * 3, $indice % 97),
            'logo' => $logo,
            'banner' => $capa,
            'cor_marca' => $cor,
            'latitude' => self::CENTRO[0] + (mt_rand(-350, 350) / 10000),
            'longitude' => self::CENTRO[1] + (mt_rand(-350, 350) / 10000),
            'points_multiplier' => 1.0,
            'ativo' => true,
            'status' => Empresa::STATUS_ACTIVE,
            'revenda_id' => $vendedor?->id,
        ]);
        $empresa->saveQuietly();

        $this->horarios($empresa, in_array($slug, ['bares-e-conveniencias', 'postos-de-combustivel'], true) ? ['10:00', '23:00'] : ['09:00', '19:00']);
        $this->cardapio($empresa, $chave, $objeto, $paleta, $dados);

        return $empresa;
    }

    private function horarios(Empresa $empresa, array $faixa): void
    {
        if (! Schema::hasTable('empresa_horarios')) {
            return;
        }
        DB::table('empresa_horarios')->where('empresa_id', $empresa->id)->delete();
        foreach (range(1, 6) as $dia) {
            DB::table('empresa_horarios')->insert(['empresa_id' => $empresa->id, 'dia_semana' => $dia, 'abre' => $faixa[0], 'fecha' => $faixa[1], 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    private function cardapio(Empresa $empresa, string $chave, string $objeto, string $paleta, array $dados): void
    {
        $paletas = array_keys(Ilustracoes::PALETAS);
        foreach ($dados['itens'] as $i => [$nome, $descricao, $preco]) {
            $foto = $this->arquivo("produtos/demo/{$chave}-{$i}.svg", Ilustracoes::arte($objeto, $paletas[($i + 1) % count($paletas)], 400, 400, 0.6));
            $this->produto($empresa, ['nome' => $nome, 'descricao' => $descricao, 'preco' => $preco, 'categoria' => $i < 2 ? 'Destaques' : 'Mais pedidos', 'imagem' => $foto, 'tipo' => 'produto', 'ativo' => true]);
        }
        foreach ($dados['servicos'] as [$nome, $minutos, $preco]) {
            $this->produto($empresa, ['nome' => $nome, 'descricao' => "Atendimento com hora marcada ({$minutos} min).", 'preco' => $preco, 'categoria' => 'Serviços', 'tipo' => 'servico', 'duracao_min' => $minutos, 'ativo' => true]);
        }
    }

    private function produto(Empresa $empresa, array $dados): Produto
    {
        $produto = Produto::query()->where('empresa_id', $empresa->id)->where('nome', $dados['nome'])->first() ?? new Produto();
        $this->preencher($produto, ['empresa_id' => $empresa->id] + $dados);
        $produto->save();

        return $produto;
    }

    /** @param list<User> $clientes */
    private function movimentoDaLoja(Empresa $empresa, string $slug, array $dados, array $clientes, int $indice, Carbon $agora): void
    {
        [$objeto, $paleta] = Ilustracoes::daCategoria($slug);
        $chave = "{$slug}-{$indice}";
        $dono = User::query()->find($empresa->owner_id);

        $cartao = CartaoFidelidade::query()->firstOrNew(['empresa_id' => $empresa->id, 'titulo' => 'Cartão Fidelidade']);
        $this->preencher($cartao, ['empresa_id' => $empresa->id, 'titulo' => 'Cartão Fidelidade', 'descricao' => 'Ganhe 1 ponto a cada visita e troque pelo prêmio.', 'regra_ganho' => 'Ganhe 1 ponto a cada visita', 'pontos_por_visita' => 1, 'pontos_necessarios' => 10, 'meta_pontos' => 10, 'recompensa' => $dados['recompensa'], 'recompensa_descricao' => $dados['recompensa'], 'ativo' => true]);
        $cartao->save();

        $bonus = BonusAdesao::query()->firstOrNew(['empresa_id' => $empresa->id]);
        $this->preencher($bonus, ['empresa_id' => $empresa->id, 'titulo' => 'Ganhe 10% na primeira compra', 'descricao' => 'Leia o QR da loja, vincule-se e mostre seu QR no caixa.', 'tipo_desconto' => 'porcentagem', 'valor_desconto' => 10, 'imagem' => $this->arquivo("bonus_adesao/demo/{$chave}.svg", Ilustracoes::arte($objeto, 'm', 800, 450, 0.5)), 'ativo' => true, 'data_expiracao' => $agora->copy()->addMonths(6), 'limite_por_cliente' => 1, 'tipo' => BonusAdesao::TYPE_ADHESION_BONUS, 'ordem' => 1, 'termos' => 'Válido uma vez, com validação no balcão.']);
        $bonus->save();

        $aniversario = BonusAniversario::query()->firstOrNew(['empresa_id' => $empresa->id, 'titulo' => 'Feliz aniversário!']);
        $this->preencher($aniversario, ['empresa_id' => $empresa->id, 'titulo' => 'Feliz aniversário!', 'descricao' => 'No mês do seu aniversário tem presente esperando por você.', 'presente' => $dados['recompensa'], 'imagem' => $this->arquivo("bonus_aniversario/demo/{$chave}.svg", Ilustracoes::arte('cake', 'p', 800, 450, 0.5)), 'dias_validade' => 30, 'notification_title' => 'Feliz aniversário!', 'notification_body' => 'Passe na loja e valide seu presente com o QR Code.', 'ativo' => true]);
        $aniversario->save();

        if (Schema::hasTable((new LembreteAusencia())->getTable())) {
            $lembrete = LembreteAusencia::query()->firstOrNew(['empresa_id' => $empresa->id]);
            $this->preencher($lembrete, ['empresa_id' => $empresa->id, 'dias_ausencia' => 30, 'dias_sem_visita' => 30, 'titulo' => 'Sentimos sua falta!', 'mensagem' => 'Volte esta semana e ganhe ponto em dobro.', 'ativo' => true]);
            $lembrete->save();
        }

        $promoAtiva = $this->promocao($empresa, "Especial da semana em {$empresa->nome}", $dados['itens'][0][0] . ' com 15% de desconto mostrando o app.', "promocoes/demo/{$chave}-1.svg", Ilustracoes::arte($objeto, $paleta, 800, 450, 0.55), $agora->copy()->subDay(), $agora->copy()->addDays(10));
        $this->promocao($empresa, 'Happy hour do Prime Clube', 'Ponto em dobro das 17h às 19h para quem é do clube.', "promocoes/demo/{$chave}-2.svg", Ilustracoes::arte($objeto, 'r', 800, 450, 0.55), $agora->copy()->addDays(2)->setTime(17, 0), $agora->copy()->addDays(9)->setTime(19, 0));

        $produtos = Produto::query()->where('empresa_id', $empresa->id)->where('tipo', 'produto')->get();
        $comentarios = CatalogoDemo::comentarios();
        $escolhidos = array_map(fn ($j) => $clientes[($indice + $j * 3) % count($clientes)], range(0, 3));

        foreach ($escolhidos as $k => $cliente) {
            $inscricao = InscricaoEmpresa::query()->firstOrNew(['user_id' => $cliente->id, 'empresa_id' => $empresa->id]);
            $diasVinculo = 3 + (($indice * 7 + $k * 11) % 80);
            $this->preencher($inscricao, ['user_id' => $cliente->id, 'empresa_id' => $empresa->id, 'data_inscricao' => $agora->copy()->subDays($diasVinculo), 'ultima_visita' => $agora->copy()->subDays($k % 6), 'bonus_adesao_resgatado' => $k % 2 === 0]);
            $inscricao->save();

            $visitas = 1 + (($indice + $k) % 4);
            CartaoFidelidadeMovimento::query()->where('cartao_fidelidade_id', $cartao->id)->where('user_id', $cliente->id)->where('descricao', 'like', '[DEMO]%')->delete();
            for ($v = 0; $v < $visitas; $v++) {
                $mov = new CartaoFidelidadeMovimento();
                $this->preencher($mov, ['cartao_fidelidade_id' => $cartao->id, 'empresa_id' => $empresa->id, 'user_id' => $cliente->id, 'pontos' => 1, 'tipo' => CartaoFidelidadeMovimento::TYPE_EARNED, 'descricao' => '[DEMO] Visita registrada no balcão', 'created_by' => $dono?->id]);
                $mov->save();
                $quando = $agora->copy()->subDays(($v * 2 + $k) % 7)->setTime(11 + ($v * 3 + $k) % 9, 15);
                $mov->forceFill(['created_at' => $quando, 'updated_at' => $quando])->saveQuietly();
            }
            if (Schema::hasTable('pontos')) {
                $ponto = Ponto::query()->firstOrNew(['user_id' => $cliente->id, 'empresa_id' => $empresa->id, 'descricao' => '[DEMO] Pontos das visitas']);
                $this->preencher($ponto, ['user_id' => $cliente->id, 'empresa_id' => $empresa->id, 'descricao' => '[DEMO] Pontos das visitas', 'pontos' => $visitas * 10, 'tipo' => 'visita']);
                $ponto->save();
            }
            $progresso = CartaoFidelidadeProgresso::query()->firstOrNew(['user_id' => $cliente->id, 'cartao_fidelidade_id' => $cartao->id]);
            $this->preencher($progresso, ['user_id' => $cliente->id, 'cartao_fidelidade_id' => $cartao->id, 'pontos_atuais' => min(10, $visitas + ($k % 5)), 'vezes_resgatado' => $k % 4 === 0 ? 1 : 0, 'ultimo_ponto' => $agora->copy()->subDays($k % 6)]);
            $progresso->save();

            if ($k < 3) {
                $avaliacao = Avaliacao::query()->firstOrNew(['user_id' => $cliente->id, 'empresa_id' => $empresa->id]);
                $this->preencher($avaliacao, ['user_id' => $cliente->id, 'empresa_id' => $empresa->id, 'estrelas' => 4 + (($indice + $k) % 2), 'comentario' => $comentarios[($indice + $k) % count($comentarios)]]);
                $avaliacao->save();
            }

            if ($k < 2 && $produtos->isNotEmpty()) {
                $this->pedido($empresa, $cliente, $produtos->take(2 + $k)->values(), ['recebido', 'preparando', 'pronto', 'entregue'][($indice + $k) % 4], $agora->copy()->subHours(($indice + $k) % 30));
            }

            if ($k < 4) {
                $this->mensagem($cliente, "promo-{$empresa->id}", $promoAtiva->titulo, "{$empresa->nome} · válido por 10 dias.", "/detalhe_do_parceiro.html?id={$empresa->id}", '/storage/' . $promoAtiva->getRawOriginal('imagem'), $agora->copy()->subHours($k * 5 + $indice % 12));
            }
        }

        foreach (array_slice($clientes, 0, 3) as $cliente) {
            if (Carbon::parse($cliente->data_nascimento)->month === $agora->month) {
                $this->mensagem($cliente, 'aniversario', 'Feliz aniversário!', 'Suas lojas do Prime Clube prepararam presentes para você este mês.', '/recompensas.html', null, $agora->copy()->subDay());
            }
        }
    }

    private function promocao(Empresa $empresa, string $titulo, string $descricao, string $caminhoImagem, string $svg, Carbon $inicio, Carbon $fim): Promocao
    {
        $this->arquivo($caminhoImagem, $svg);
        $promocao = Promocao::query()->firstOrNew(['empresa_id' => $empresa->id, 'titulo' => $titulo]);
        $this->preencher($promocao, [
            'empresa_id' => $empresa->id, 'titulo' => $titulo, 'descricao' => $descricao, 'imagem' => $caminhoImagem,
            'notification_title' => $titulo, 'notification_body' => $descricao, 'desconto' => 15, 'desconto_percentual' => 15, 'pontos_necessarios' => 0,
            'data_inicio' => $inicio, 'data_fim' => $fim, 'validade' => $fim->copy()->setTimezone(Promocao::FUSO)->toDateString(),
            'inicio_em' => $inicio->copy()->utc(), 'fim_em' => $fim->copy()->utc(), 'envio_agendado_em' => $inicio->isPast() ? $inicio->copy()->utc() : null,
            'texto_curto' => 'Só para quem é do clube', 'destaque' => '15% OFF', 'linha_inferior' => 'Mostre seu QR no caixa',
            'status' => Promocao::STATUS_ACTIVE, 'ativo' => true, 'quantidade_disponivel' => 100, 'qtd_disponivel' => 100, 'limite_por_usuario' => 1,
        ]);
        $promocao->save();

        return $promocao;
    }

    private function pedido(Empresa $empresa, User $cliente, $produtos, string $status, Carbon $quando): void
    {
        if (! Schema::hasTable('pedidos')) {
            return;
        }
        $obs = '[DEMO] Retiro no balcão';
        $pedido = Pedido::query()->where('empresa_id', $empresa->id)->where('cliente_id', $cliente->id)->where('observacao', $obs)->first();
        if ($pedido) {
            return;
        }
        $linhas = $produtos->map(fn (Produto $p, $i) => ['produto_id' => $p->id, 'nome' => $p->nome, 'preco_centavos' => (int) round(((float) $p->preco) * 100), 'quantidade' => 1 + $i % 2])->all();
        $pedido = Pedido::create(['empresa_id' => $empresa->id, 'cliente_id' => $cliente->id, 'status' => $status, 'total_centavos' => array_sum(array_map(fn ($l) => $l['preco_centavos'] * $l['quantidade'], $linhas)), 'observacao' => $obs]);
        $pedido->itens()->createMany($linhas);
        $pedido->forceFill(['created_at' => $quando, 'updated_at' => $quando])->saveQuietly();
    }

    private function mensagem(User $cliente, string $tipo, string $titulo, string $texto, string $url, ?string $imagem, Carbon $quando): void
    {
        if (! Schema::hasTable('notifications')) {
            return;
        }
        $n = Notification::query()->where('user_id', $cliente->id)->where('title', $titulo)->first() ?? new Notification();
        $this->preencher($n, ['user_id' => $cliente->id, 'title' => $titulo, 'message' => $texto, 'type' => $tipo, 'payload' => ['url' => $url, 'imagem' => $imagem, 'demo' => true]]);
        $n->save();
        $n->forceFill(['created_at' => $quando, 'updated_at' => $quando])->saveQuietly();
    }

    private function usuario(string $email, array $dados): User
    {
        $user = User::query()->where('email', $email)->first() ?? new User();
        if ($user->exists) {
            unset($dados['password']);
        }
        $this->preencher($user, ['email' => $email] + $dados);
        $user->save();

        return $user;
    }

    private function arquivo(string $caminho, string $conteudo): string
    {
        Storage::disk('public')->put($caminho, $conteudo);

        return '/storage/' . $caminho;
    }

    private function semAcento(string $texto): string
    {
        return strtr($texto, ['á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ç' => 'c', 'Á' => 'a', 'É' => 'e', 'Ó' => 'o', '\'' => '']);
    }

    private function preencher(Model $model, array $dados): void
    {
        $tabela = $model->getTable();
        $this->colunas[$tabela] ??= array_fill_keys(Schema::getColumnListing($tabela), true);
        $pg = DB::connection()->getDriverName() === 'pgsql';
        $filtrado = [];
        foreach (array_intersect_key($dados, $this->colunas[$tabela]) as $coluna => $valor) {
            if (is_bool($valor) && $pg) {
                $valor = $valor ? 'true' : 'false';
            }
            $filtrado[$coluna] = $valor;
        }
        $model->forceFill($filtrado);
    }
}
