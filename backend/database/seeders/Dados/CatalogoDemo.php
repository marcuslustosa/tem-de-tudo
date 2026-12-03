<?php

namespace Database\Seeders\Dados;

/** Lojas, itens e serviços fictícios do demo: 3 lojas por categoria. */
class CatalogoDemo
{
    /**
     * slug => [lojas, descrição, recompensa, itens [nome, descrição, preço], serviços [nome, minutos, preço]]
     *
     * @return array<string, array{lojas: list<string>, descricao: string, recompensa: string, itens: list<array{0:string,1:string,2:float}>, servicos: list<array{0:string,1:int,2:float}>}>
     */
    public static function categorias(): array
    {
        return [
            'restaurantes' => ['lojas' => ['Cantina Dona Lena', 'Sabor da Vila', 'Bistrô Alecrim'], 'descricao' => 'Comida caseira feita na hora, prato do dia e almoço executivo.', 'recompensa' => 'Prato executivo cortesia',
                'itens' => [['Prato executivo', 'Arroz, feijão, salada e proteína do dia', 32.9], ['Parmegiana da casa', 'Filé empanado com molho e queijo gratinado', 46.0], ['Salada completa', 'Folhas, grãos, frango grelhado e molho da casa', 29.5], ['Suco natural', 'Laranja, limão ou abacaxi com hortelã', 9.0]], 'servicos' => []],
            'lanchonetes-e-hamburguerias' => ['lojas' => ['Brasa Burguer', 'Smash do Bairro', 'Lanchonete Ponto Certo'], 'descricao' => 'Hambúrgueres artesanais, porções e milk-shakes.', 'recompensa' => 'Combo smash grátis',
                'itens' => [['Smash bacon', 'Pão brioche, 2 carnes, cheddar e bacon', 31.9], ['X-salada', 'Carne 150 g, queijo, alface e tomate', 24.9], ['Batata frita média', 'Porção crocante com sal e alecrim', 18.5], ['Milk-shake', 'Chocolate, morango ou ninho, 400 ml', 19.9]], 'servicos' => []],
            'pizzarias' => ['lojas' => ['Pizzaria Forno de Lenha', 'Napoli em Casa', 'Pizza da Esquina'], 'descricao' => 'Pizza de forno a lenha, massa de longa fermentação.', 'recompensa' => 'Pizza broto doce cortesia',
                'itens' => [['Margherita', 'Molho de tomate, muçarela de búfala e manjericão', 58.0], ['Calabresa', 'Calabresa fatiada, cebola e azeitonas', 54.0], ['Quatro queijos', 'Muçarela, provolone, gorgonzola e parmesão', 62.0], ['Refrigerante 2 L', 'Cola ou guaraná', 14.0]], 'servicos' => []],
            'padarias' => ['lojas' => ['Padaria Pão Quente', 'Panificadora São Jorge', 'Doce Trigo Padaria'], 'descricao' => 'Pães saindo do forno o dia todo, café e confeitaria.', 'recompensa' => 'Café com pão na chapa',
                'itens' => [['Pão francês (6 un.)', 'Fornada fresquinha', 6.0], ['Pão na chapa', 'Pão francês com manteiga na chapa', 7.5], ['Bolo de fubá (fatia)', 'Receita da casa', 8.0], ['Café com leite', 'Copo de 300 ml', 7.0]], 'servicos' => []],
            'cafeterias' => ['lojas' => ['Grão Nobre Café', 'Café da Praça', 'Coado & Cia'], 'descricao' => 'Cafés especiais, métodos filtrados e doces artesanais.', 'recompensa' => 'Espresso duplo cortesia',
                'itens' => [['Espresso', 'Grão especial torrado na semana', 7.0], ['Cappuccino', 'Espresso, leite vaporizado e cacau', 13.5], ['Coado V60', 'Café do dia no método V60', 14.0], ['Pão de queijo (3 un.)', 'Feito na casa', 9.0]], 'servicos' => []],
            'docerias-e-sorveterias' => ['lojas' => ['Gelato da Nonna', 'Doce Encanto', 'Sorveteria Pinguim'], 'descricao' => 'Sorvetes artesanais, açaí e doces finos.', 'recompensa' => 'Casquinha dupla grátis',
                'itens' => [['Sorvete 2 bolas', 'Escolha dois sabores do dia', 16.0], ['Açaí 500 ml', 'Com granola, banana e leite em pó', 22.0], ['Brigadeiro gourmet', 'Unidade', 4.5], ['Torta de limão (fatia)', 'Massa amanteigada e merengue', 14.0]], 'servicos' => []],
            'bares-e-conveniencias' => ['lojas' => ['Bar do Zeca', 'Empório da Esquina', 'Boteco Vila Nova'], 'descricao' => 'Petiscos, chope gelado e conveniência 24 horas.', 'recompensa' => 'Porção de fritas cortesia',
                'itens' => [['Chope 300 ml', 'Pilsen gelado', 11.0], ['Porção de mandioca', 'Mandioca frita com bacon', 34.0], ['Bolinho de bacalhau (6 un.)', 'Receita portuguesa', 36.0], ['Água de coco', 'Garrafa 500 ml', 9.0]], 'servicos' => []],
            'mercados-e-hortifruti' => ['lojas' => ['Hortifruti Bom Preço', 'Mercadinho da Vila', 'Quitanda Verde'], 'descricao' => 'Frutas, verduras e mercearia com preço justo.', 'recompensa' => 'Cesta de frutas da estação',
                'itens' => [['Cesta de frutas', 'Seleção da estação, 3 kg', 29.9], ['Kit salada', 'Alface, tomate, pepino e cenoura', 12.9], ['Ovos caipiras (12 un.)', 'Granja local', 16.0], ['Pão integral', 'Fatiado, 500 g', 11.5]], 'servicos' => []],
            'acougues-e-peixarias' => ['lojas' => ['Açougue Boi de Ouro', 'Peixaria Mar Aberto', 'Casa de Carnes Pampa'], 'descricao' => 'Cortes selecionados, peixes frescos e kits para churrasco.', 'recompensa' => '1 kg de linguiça artesanal',
                'itens' => [['Picanha (kg)', 'Corte bovino maturado', 89.9], ['Kit churrasco', 'Contrafilé, linguiça e frango, 2 kg', 99.0], ['Filé de tilápia (kg)', 'Fresco do dia', 49.9], ['Linguiça artesanal (kg)', 'Toscana da casa', 32.0]], 'servicos' => []],
            'farmacias' => ['lojas' => ['Farmácia Saúde Já', 'Drogaria Vida Leve', 'Farmácia do Povo'], 'descricao' => 'Medicamentos, higiene e beleza com atendimento farmacêutico.', 'recompensa' => '15% em dermocosméticos',
                'itens' => [['Protetor solar FPS 50', 'Toque seco, 120 ml', 59.9], ['Vitamina C 1 g', '30 comprimidos efervescentes', 24.9], ['Kit escova e creme dental', 'Escova macia e creme 90 g', 18.9], ['Álcool em gel 500 ml', '70%', 12.0]], 'servicos' => [['Aferição de pressão', 15, 0.0], ['Aplicação de injetável', 15, 15.0]]],
            'moda-e-acessorios' => ['lojas' => ['Brechó Vitrine', 'Ateliê Flor de Lis', 'Loja Estilo Urbano'], 'descricao' => 'Roupas e acessórios com curadoria e peças únicas.', 'recompensa' => 'Uma peça grátis até R$ 50',
                'itens' => [['Camiseta básica', 'Algodão, várias cores', 49.9], ['Calça jeans', 'Modelagem reta', 129.0], ['Bolsa de couro', 'Alça regulável', 189.0], ['Lenço estampado', 'Seda sintética', 39.0]], 'servicos' => []],
            'calcados' => ['lojas' => ['Pé Direito Calçados', 'Sapataria Passo Firme', 'Tênis & Cia'], 'descricao' => 'Calçados confortáveis para o dia a dia e esportes.', 'recompensa' => 'Meia esportiva cortesia',
                'itens' => [['Tênis casual', 'Solado confortável', 199.0], ['Sandália feminina', 'Tiras ajustáveis', 89.0], ['Chinelo slide', 'Leve e macio', 49.0], ['Kit meias (3 pares)', 'Cano médio', 35.0]], 'servicos' => [['Conserto de solado', 30, 45.0]]],
            'eletronicos-e-celulares' => ['lojas' => ['Conecta Celulares', 'Tech da Vila', 'Cabo & Carregador'], 'descricao' => 'Acessórios, capinhas e assistência técnica.', 'recompensa' => 'Película grátis',
                'itens' => [['Capinha antiimpacto', 'Diversos modelos', 39.9], ['Carregador turbo', 'USB-C 20 W', 69.9], ['Fone sem fio', 'Bluetooth 5.3', 149.0], ['Película de vidro', 'Aplicação na hora', 29.9]], 'servicos' => [['Troca de tela', 60, 249.0], ['Limpeza interna', 40, 79.0]]],
            'casa-e-decoracao' => ['lojas' => ['Casa Aconchego', 'Decora Mais', 'Lar & Estilo'], 'descricao' => 'Decoração, utilidades e presentes para a casa.', 'recompensa' => 'Vela aromática cortesia',
                'itens' => [['Vela aromática', 'Lavanda, 200 g', 39.0], ['Jogo de toalhas', '4 peças', 119.0], ['Vaso de cerâmica', 'Feito à mão', 69.0], ['Manta para sofá', 'Tricô', 99.0]], 'servicos' => []],
            'material-de-construcao' => ['lojas' => ['Constrói Fácil', 'Depósito Bom Tijolo', 'Casa do Construtor'], 'descricao' => 'Material básico, ferragens e tintas.', 'recompensa' => 'Rolo de pintura cortesia',
                'itens' => [['Cimento 50 kg', 'CP II', 38.0], ['Tinta acrílica 18 L', 'Branco fosco', 289.0], ['Kit ferramentas', '12 peças', 99.0], ['Lâmpada LED 12 W', 'Branca fria', 9.9]], 'servicos' => []],
            'papelaria-e-livraria' => ['lojas' => ['Papelaria Ponto & Vírgula', 'Livraria Página Um', 'Papel & Arte'], 'descricao' => 'Material escolar, livros e presentes criativos.', 'recompensa' => 'Caderno universitário grátis',
                'itens' => [['Caderno universitário', '10 matérias', 34.9], ['Kit canetas coloridas', '12 cores', 24.9], ['Livro de receitas', 'Capa dura', 59.0], ['Mochila escolar', 'Resistente à água', 129.0]], 'servicos' => [['Impressão e encadernação', 20, 12.0]]],
            'floriculturas-e-presentes' => ['lojas' => ['Flor do Campo', 'Jardim Encantado', 'Presentes & Flores'], 'descricao' => 'Buquês, arranjos e presentes para datas especiais.', 'recompensa' => 'Rosa avulsa cortesia',
                'itens' => [['Buquê de rosas', '12 rosas vermelhas', 129.0], ['Orquídea em vaso', 'Phalaenopsis', 89.0], ['Cesta de café da manhã', 'Para duas pessoas', 159.0], ['Cartão personalizado', 'Escrito à mão', 9.0]], 'servicos' => []],
            'saloes-e-barbearias' => ['lojas' => ['Barbearia Navalha de Ouro', 'Studio Bela Hair', 'Salão Charme'], 'descricao' => 'Corte, barba, coloração e escova.', 'recompensa' => 'Corte grátis',
                'itens' => [['Pomada modeladora', 'Efeito matte, 100 g', 45.0], ['Óleo para barba', '30 ml', 39.0]], 'servicos' => [['Corte masculino', 30, 45.0], ['Barba completa', 30, 35.0], ['Escova', 45, 60.0]]],
            'estetica-e-spa' => ['lojas' => ['Spa Serenidade', 'Estética Pele de Seda', 'Clínica Bem-Estar'], 'descricao' => 'Limpeza de pele, massagens e tratamentos.', 'recompensa' => 'Hidratação facial cortesia',
                'itens' => [['Kit skincare', 'Sabonete, tônico e hidratante', 129.0], ['Óleo de massagem', '120 ml', 49.0]], 'servicos' => [['Limpeza de pele', 60, 150.0], ['Massagem relaxante', 50, 130.0]]],
            'clinicas-e-consultorios' => ['lojas' => ['Clínica Vida Plena', 'Consultório Saúde em Dia', 'Fisio Movimento'], 'descricao' => 'Consultas, exames e fisioterapia com hora marcada.', 'recompensa' => 'Avaliação cortesia',
                'itens' => [['Check-up básico', 'Pacote de exames de rotina', 199.0]], 'servicos' => [['Consulta clínica', 30, 180.0], ['Sessão de fisioterapia', 50, 120.0]]],
            'dentistas' => ['lojas' => ['Sorriso Perfeito Odontologia', 'Dental Center Vila', 'Odonto Feliz'], 'descricao' => 'Clínico geral, limpeza e clareamento.', 'recompensa' => 'Limpeza cortesia',
                'itens' => [['Kit clareamento caseiro', 'Moldeira e gel', 249.0]], 'servicos' => [['Limpeza e profilaxia', 40, 150.0], ['Avaliação odontológica', 30, 0.0]]],
            'academias-e-esportes' => ['lojas' => ['Academia Força Total', 'Studio Movimento', 'CrossBox Vila'], 'descricao' => 'Musculação, funcional e aulas em grupo.', 'recompensa' => 'Uma semana grátis',
                'itens' => [['Diária', 'Acesso livre no dia', 30.0], ['Garrafa esportiva', '750 ml', 35.0], ['Whey 900 g', 'Sabor baunilha', 139.0]], 'servicos' => [['Aula experimental', 60, 0.0], ['Avaliação física', 40, 60.0]]],
            'pet-shops-e-veterinarios' => ['lojas' => ['Pet Feliz', 'Clínica Vet Amigo Fiel', 'Mundo Pet'], 'descricao' => 'Banho e tosa, rações e veterinário.', 'recompensa' => 'Banho grátis',
                'itens' => [['Ração premium 3 kg', 'Cães adultos', 89.0], ['Petisco natural', '100 g', 19.9], ['Brinquedo mordedor', 'Borracha atóxica', 29.9]], 'servicos' => [['Banho e tosa', 60, 70.0], ['Consulta veterinária', 30, 150.0]]],
            'oticas' => ['lojas' => ['Ótica Visão Clara', 'Ótica Olhar Bonito', 'Ótica Central'], 'descricao' => 'Óculos de grau, solares e lentes de contato.', 'recompensa' => 'Limpeza e ajuste grátis',
                'itens' => [['Óculos de sol', 'Proteção UV400', 189.0], ['Armação de grau', 'Acetato', 249.0], ['Kit limpeza', 'Spray e flanela', 25.0]], 'servicos' => [['Exame de vista', 30, 80.0]]],
            'postos-de-combustivel' => ['lojas' => ['Posto Estrela', 'Auto Posto Avenida', 'Posto Rota Sul'], 'descricao' => 'Combustível, troca de óleo e loja de conveniência.', 'recompensa' => 'Lavagem simples cortesia',
                'itens' => [['Café da conveniência', 'Copo 200 ml', 6.0], ['Aditivo para radiador', '1 L', 29.0], ['Água mineral', '500 ml', 4.0]], 'servicos' => [['Troca de óleo', 30, 149.0], ['Calibragem e checagem', 10, 0.0]]],
            'oficinas-e-autopecas' => ['lojas' => ['Oficina Mecânica do Tonho', 'Auto Peças Pistão', 'Centro Automotivo Vila'], 'descricao' => 'Mecânica geral, peças e revisão.', 'recompensa' => 'Alinhamento grátis',
                'itens' => [['Palheta limpador (par)', 'Universal', 59.0], ['Óleo 5W30 (1 L)', 'Sintético', 49.0], ['Lâmpada farol H4', 'Par', 45.0]], 'servicos' => [['Revisão completa', 120, 299.0], ['Alinhamento e balanceamento', 60, 120.0]]],
            'lava-jato' => ['lojas' => ['Lava Rápido Brilho', 'Espuma Car Wash', 'Lava-Jato Gota d\'Água'], 'descricao' => 'Lavagem completa, polimento e higienização.', 'recompensa' => 'Lavagem completa grátis',
                'itens' => [['Cheirinho para carro', 'Vários aromas', 12.0], ['Pano de microfibra', 'Kit 3 unidades', 25.0]], 'servicos' => [['Lavagem simples', 30, 40.0], ['Lavagem completa', 60, 80.0], ['Higienização interna', 120, 180.0]]],
            'corretores-e-imobiliarias' => ['lojas' => ['Imobiliária Lar Doce Lar', 'Corretora Chave Certa', 'Imóveis da Vila'], 'descricao' => 'Venda e locação de imóveis na região.', 'recompensa' => 'Avaliação de imóvel cortesia',
                'itens' => [['Avaliação de imóvel', 'Laudo simples', 300.0]], 'servicos' => [['Visita a imóvel', 60, 0.0], ['Assessoria de documentação', 60, 250.0]]],
            'reparos-e-manutencao' => ['lojas' => ['Faz Tudo Reparos', 'Eletricista Luz Certa', 'Encanador Pronto Socorro'], 'descricao' => 'Elétrica, hidráulica e pequenos reparos em casa.', 'recompensa' => 'Visita técnica grátis',
                'itens' => [['Chuveiro elétrico', 'Com instalação a combinar', 129.0], ['Kit vedação', 'Fita e veda-rosca', 15.0]], 'servicos' => [['Visita técnica', 60, 80.0], ['Instalação de chuveiro', 60, 90.0]]],
            'educacao-e-cursos' => ['lojas' => ['Escola de Idiomas Fluente', 'Cursinho Aprova', 'Wizard da Vila'], 'descricao' => 'Idiomas, reforço escolar e cursos livres.', 'recompensa' => 'Material didático cortesia',
                'itens' => [['Apostila de inglês', 'Nível básico', 89.0], ['Curso de Excel (online)', '20 horas', 149.0]], 'servicos' => [['Aula experimental', 50, 0.0], ['Aula particular', 60, 90.0]]],
        ];
    }

    /** @return list<array{0:string,1:string,2:string}> nome, telefone e data de nascimento dos clientes do demo */
    public static function clientes(): array
    {
        return [
            ['Ana Beatriz Souza', '(11) 97001-0001', '1992-%02d-08'], ['Bruno Henrique Lima', '(11) 97001-0002', '1988-03-15'], ['Carla Mendes', '(11) 97001-0003', '1995-%02d-21'],
            ['Diego Fernandes', '(11) 97001-0004', '1990-07-02'], ['Eduarda Rocha', '(11) 97001-0005', '1998-11-30'], ['Felipe Araújo', '(11) 97001-0006', '1985-%02d-12'],
            ['Gabriela Nunes', '(11) 97001-0007', '1993-01-19'], ['Henrique Castro', '(11) 97001-0008', '1987-09-05'], ['Isabela Martins', '(11) 97001-0009', '2000-04-27'],
            ['João Pedro Alves', '(11) 97001-0010', '1996-06-14'], ['Larissa Teixeira', '(11) 97001-0011', '1991-10-09'], ['Marcelo Ribeiro', '(11) 97001-0012', '1983-12-22'],
        ];
    }

    /** @return list<string> */
    public static function comentarios(): array
    {
        return [
            'Atendimento rápido e tudo muito caprichado.', 'Gostei muito do programa de pontos, já vou na terceira visita.', 'Ambiente limpo e equipe atenciosa.',
            'Preço justo e qualidade boa. Recomendo!', 'Resgatei meu prêmio sem burocracia, só mostrei o QR.', 'Voltarei mais vezes, adorei.',
        ];
    }

    /** @return list<string> */
    public static function ruas(): array
    {
        return ['Rua Domingos de Morais', 'Rua Vergueiro', 'Avenida Lins de Vasconcelos', 'Rua Joaquim Távora', 'Rua França Pinto', 'Rua Afonso Celso', 'Rua Humberto I', 'Rua Santa Cruz', 'Rua Pelotas', 'Rua Correia Dias'];
    }

    /** @return list<string> */
    public static function bairros(): array
    {
        return ['Vila Mariana', 'Paraíso', 'Vila Clementino', 'Saúde', 'Aclimação'];
    }

    /** @return list<string> */
    public static function cores(): array
    {
        return ['#E8590C', '#7022E8', '#3A0E8C', '#D6336C', '#0CA678', '#1C7ED6', '#F08C00', '#AE3EC9', '#2B8A3E', '#C92A2A'];
    }
}
