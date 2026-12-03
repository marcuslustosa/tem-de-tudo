<?php

namespace App\Support;

use Illuminate\Support\Str;

class CategoriaPorTexto
{
    /** Ordem importa: o primeiro padrao que casar vence. */
    private const PADROES = [
        'pizzarias' => '/pizza/',
        'lanchonetes-e-hamburguerias' => '/hamburg|lanch/',
        'padarias' => '/padar|panific/',
        'cafeterias' => '/cafe/',
        'docerias-e-sorveterias' => '/doce|sorvet|confeit|bolo/',
        'bares-e-conveniencias' => '/\bbar(es)?\b|conveni|choperia|boteco/',
        'acougues-e-peixarias' => '/acoug|peixar/',
        'mercados-e-hortifruti' => '/mercad|hortifr|supermerc|quitanda/',
        'farmacias' => '/farmac|drogar/',
        'restaurantes' => '/restaur|japones|aliment|churrasc|comida|sushi/',
        'calcados' => '/calcad|sapat|tenis/',
        'moda-e-acessorios' => '/moda|roupa|vestu|acessor|boutique/',
        'eletronicos-e-celulares' => '/eletron|celular|informatic/',
        'material-de-construcao' => '/construc|ferragen|tintas/',
        'casa-e-decoracao' => '/\bcasa\b|decor|movei|utilidad/',
        'papelaria-e-livraria' => '/papelar|livrar|grafic/',
        'floriculturas-e-presentes' => '/flor|present/',
        'dentistas' => '/dentis|odonto/',
        'estetica-e-spa' => '/estetic|\bspa\b|massag/',
        'saloes-e-barbearias' => '/salao|barbear|beleza|cabele|manicure/',
        'clinicas-e-consultorios' => '/clinic|consult|saude|bem-estar|medic/',
        'academias-e-esportes' => '/academ|esporte|fitness|crossfit|pilates/',
        'pet-shops-e-veterinarios' => '/\bpet\b|pet ?shop|veterin/',
        'oticas' => '/\botica|oculos/',
        'postos-de-combustivel' => '/posto|combust|gasolin/',
        'lava-jato' => '/lava.?jato|lavagem/',
        'oficinas-e-autopecas' => '/oficin|autope|mecanic|pneu|funilaria/',
        'corretores-e-imobiliarias' => '/corret|imobil/',
        'educacao-e-cursos' => '/educa|curso|escola|idioma/',
        'reparos-e-manutencao' => '/repar|manuten|servic/',
    ];

    public static function slug(?string $texto): ?string
    {
        $normalizado = Str::lower(Str::ascii(trim((string) $texto)));

        if ($normalizado === '') {
            return null;
        }

        foreach (self::PADROES as $slug => $padrao) {
            if (preg_match($padrao, $normalizado) === 1) {
                return $slug;
            }
        }

        return null;
    }
}
