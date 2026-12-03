<?php

namespace App\Support;

/** Ilustracoes em SVG (as do prototipo Prime Clube) para categorias e dados de demonstracao. */
class Ilustracoes
{
    public const PALETAS = [
        'o' => ['#FF6500', '#ff9a3d'], 'r' => ['#3A0E8C', '#7022E8'], 'p' => ['#7022E8', '#b085ff'], 'd' => ['#16101f', '#3A0E8C'],
        'm' => ['#FF6500', '#7022E8'], 'l' => ['#EFE8FD', '#d8c8fb'], 'c' => ['#FFE7D6', '#ffc9a3'],
    ];

    public const CATEGORIAS = [
        'restaurantes' => ['bowl', 'o'],
        'lanchonetes-e-hamburguerias' => ['burger', 'o'],
        'pizzarias' => ['fries', 'm'],
        'padarias' => ['cake', 'c'],
        'cafeterias' => ['soda', 'r'],
        'docerias-e-sorveterias' => ['icecream', 'p'],
        'bares-e-conveniencias' => ['beer', 'd'],
        'mercados-e-hortifruti' => ['veg', 'c'],
        'acougues-e-peixarias' => ['bbq', 'o'],
        'farmacias' => ['lipstick', 'l'],
        'moda-e-acessorios' => ['shirt', 'c'],
        'calcados' => ['shirt', 'p'],
        'eletronicos-e-celulares' => ['book', 'd'],
        'casa-e-decoracao' => ['cake', 'l'],
        'material-de-construcao' => ['dumbbell', 'o'],
        'papelaria-e-livraria' => ['book', 'r'],
        'floriculturas-e-presentes' => ['cake', 'm'],
        'saloes-e-barbearias' => ['scissors', 'p'],
        'estetica-e-spa' => ['lipstick', 'p'],
        'clinicas-e-consultorios' => ['book', 'l'],
        'dentistas' => ['lipstick', 'l'],
        'academias-e-esportes' => ['dumbbell', 'd'],
        'pet-shops-e-veterinarios' => ['dog', 'l'],
        'oticas' => ['book', 'c'],
        'postos-de-combustivel' => ['soda', 'd'],
        'oficinas-e-autopecas' => ['dumbbell', 'r'],
        'lava-jato' => ['soda', 'p'],
        'corretores-e-imobiliarias' => ['book', 'm'],
        'reparos-e-manutencao' => ['scissors', 'o'],
        'educacao-e-cursos' => ['book', 'r'],
    ];

    private const OBJETOS = [
        'burger' => '<path d="M6 26C6 12 54 12 54 26z" fill="#F4A340"/><circle cx="20" cy="18" r="1.2" fill="#fff8"/><circle cx="30" cy="15" r="1.2" fill="#fff8"/><circle cx="40" cy="18" r="1.2" fill="#fff8"/><path d="M4 28c4 3 8-2 12 1s8-2 12 1 8-2 12 1 8-2 14 0v3H4z" fill="#5DBB46"/><path d="M6 31h48l-10 9-6-6z" fill="#FFC928"/><rect x="5" y="33" width="50" height="9" rx="4.5" fill="#6B3A1E"/><path d="M6 44h48c0 7-6 9-10 9H16c-4 0-10-2-10-9z" fill="#E89536"/>',
        'fries' => '<path d="M20 22l-3-16 4 15M26 21l-1-17 3 16M32 21l1-16 2 16M38 22l3-15-1 16M23 22l-6-12 7 11M36 22l5-11-3 12" stroke="#FFD23F" stroke-width="5" stroke-linecap="round"/><path d="M14 22h32l-4 32H18z" fill="#E63A2E"/><path d="M14 22h32l-1 6H15z" fill="#B82A21"/><circle cx="30" cy="38" r="6" fill="#FFD23F"/>',
        'soda' => '<path d="M34 4l-4 12" stroke="#fff" stroke-width="3" stroke-linecap="round"/><path d="M16 14h28l-4 42H20z" fill="#FF6500"/><rect x="14" y="12" width="32" height="6" rx="3" fill="#fff"/><path d="M19 30h22l-1 10H20z" fill="#fff9"/>',
        'dog' => '<path d="M12 18c-6 0-8 14-4 18l8-6z" fill="#8A5A3B"/><path d="M48 18c6 0 8 14 4 18l-8-6z" fill="#8A5A3B"/><ellipse cx="30" cy="32" rx="18" ry="20" fill="#E8B887"/><ellipse cx="30" cy="42" rx="10" ry="8" fill="#F6DCC0"/><circle cx="23" cy="28" r="2.6" fill="#1b1630"/><circle cx="37" cy="28" r="2.6" fill="#1b1630"/><ellipse cx="30" cy="38" rx="4" ry="3" fill="#1b1630"/><path d="M30 41v4M26 46c2 2 6 2 8 0" stroke="#1b1630" stroke-width="1.6" fill="none" stroke-linecap="round"/>',
        'bowl' => '<path d="M8 34h44l-5 16H13z" fill="#7022E8"/><ellipse cx="30" cy="34" rx="22" ry="5" fill="#9b6bff"/><path d="M20 30c-3-3 1-7 4-4l12-6c0-4 6-4 5 0 4 0 4 6 0 5l-12 6c1 4-4 6-5 2-4 1-6-1-4-3z" fill="#fff"/>',
        'veg' => '<circle cx="22" cy="26" r="11" fill="#E63A2E"/><path d="M22 15c0-4 3-6 5-6" stroke="#5DBB46" stroke-width="3" fill="none" stroke-linecap="round"/><path d="M34 34l14-26c3 1 4 3 3 6L40 38z" fill="#FF8A1F"/><path d="M48 8c2-4 6-4 8-2-3 0-5 2-6 4" fill="#5DBB46"/><circle cx="40" cy="22" r="7" fill="#9BCB3C"/><path d="M8 34h44l-4 20H12z" fill="#C98A4A"/><path d="M10 40h40M12 46h36" stroke="#A86C33" stroke-width="2"/>',
        'lipstick' => '<rect x="12" y="30" width="14" height="24" rx="2" fill="#1b1630"/><rect x="14" y="20" width="10" height="12" fill="#C9A13B"/><path d="M14 20V10l10-5v15z" fill="#E6305A"/><rect x="32" y="22" width="18" height="32" rx="5" fill="#ffffffcc"/><rect x="36" y="14" width="10" height="9" rx="2" fill="#C9A13B"/><path d="M36 34h10" stroke="#FF6500" stroke-width="3" stroke-linecap="round"/>',
        'dumbbell' => '<rect x="4" y="22" width="8" height="18" rx="2" fill="#1b1630"/><rect x="12" y="18" width="8" height="26" rx="2" fill="#FF6500"/><rect x="40" y="18" width="8" height="26" rx="2" fill="#FF6500"/><rect x="48" y="22" width="8" height="18" rx="2" fill="#1b1630"/><rect x="20" y="28" width="20" height="6" rx="3" fill="#cfc6e4"/>',
        'book' => '<path d="M6 14c8-3 16-3 24 2v36c-8-5-16-5-24-2z" fill="#fff"/><path d="M54 14c-8-3-16-3-24 2v36c8-5 16-5 24-2z" fill="#f1eaff"/><path d="M10 22h14M10 28h14M10 34h10M36 22h14M36 28h14M36 34h10" stroke="#7022E8" stroke-width="2" stroke-linecap="round"/><path d="M42 6l4 8 8 1-6 6 2 8-8-4-8 4 2-8-6-6 8-1z" fill="#FF6500"/>',
        'bbq' => '<path d="M6 46L54 14" stroke="#9a90b4" stroke-width="3" stroke-linecap="round"/><rect x="12" y="34" width="12" height="12" rx="3" transform="rotate(-34 18 40)" fill="#8B3A1E"/><rect x="24" y="27" width="10" height="10" rx="2" transform="rotate(-34 29 32)" fill="#E63A2E"/><rect x="33" y="20" width="12" height="12" rx="3" transform="rotate(-34 39 26)" fill="#8B3A1E"/><path d="M14 56c2-6 6-6 4-12 6 4 6 8 4 12M34 56c2-5 6-5 4-10 5 3 5 7 3 10" fill="#FF6500"/>',
        'shirt' => '<path d="M20 6l-14 9 5 10 6-3v32h26V22l6 3 5-10-14-9c0 5-5 8-10 8S20 11 20 6z" fill="#fff"/><path d="M24 30h12M24 36h12" stroke="#FF6500" stroke-width="2.5" stroke-linecap="round"/><rect x="38" y="40" width="12" height="10" rx="2" fill="#FF6500" transform="rotate(12 44 45)"/>',
        'sushi' => '<circle cx="18" cy="34" r="12" fill="#1b1630"/><circle cx="18" cy="34" r="9" fill="#fff"/><circle cx="18" cy="34" r="4" fill="#FF8A5B"/><circle cx="42" cy="34" r="12" fill="#1b1630"/><circle cx="42" cy="34" r="9" fill="#fff"/><circle cx="42" cy="34" r="4" fill="#5DBB46"/><path d="M8 52h44" stroke="#C98A4A" stroke-width="4" stroke-linecap="round"/>',
        'icecream' => '<path d="M20 30l10 26 10-26z" fill="#E8B060"/><path d="M22 34l16 0M24 40h12" stroke="#c78a3a" stroke-width="1.5"/><circle cx="24" cy="24" r="9" fill="#FF9EC0"/><circle cx="36" cy="24" r="9" fill="#9BE3C5"/><circle cx="30" cy="15" r="9" fill="#FFF1C1"/>',
        'beer' => '<rect x="14" y="18" width="26" height="36" rx="4" fill="#FFB52E"/><path d="M40 26h6a5 5 0 0 1 0 10h-6" stroke="#fff" stroke-width="4" fill="none"/><path d="M12 18c0-8 10-8 12-4 2-5 12-5 14 0 4-2 6 2 4 6H12z" fill="#fff"/><path d="M20 28v20M27 28v20M34 28v20" stroke="#ffffff66" stroke-width="2"/>',
        'scissors' => '<circle cx="16" cy="44" r="7" stroke="#fff" stroke-width="4" fill="none"/><circle cx="44" cy="44" r="7" stroke="#fff" stroke-width="4" fill="none"/><path d="M20 39L44 8M40 39L16 8" stroke="#fff" stroke-width="4" stroke-linecap="round"/>',
        'cake' => '<rect x="10" y="30" width="40" height="22" rx="4" fill="#FF9EC0"/><path d="M10 38c5 4 8-4 13 0s8-4 14 0 8-4 13 0" stroke="#fff" stroke-width="3" fill="none"/><rect x="28" y="16" width="4" height="14" fill="#fff"/><path d="M30 8c3 4 3 6 0 8-3-2-3-4 0-8z" fill="#FFC928"/>',
    ];

    /** @return array{0:string,1:string} objeto e paleta da categoria */
    public static function daCategoria(string $slug): array
    {
        return self::CATEGORIAS[$slug] ?? ['bowl', 'm'];
    }

    public static function objetos(): array
    {
        return array_keys(self::OBJETOS);
    }

    public static function arte(string $objeto, string $paleta = 'm', int $largura = 160, int $altura = 100, float $escala = 0.62): string
    {
        [$a, $b] = self::PALETAS[$paleta] ?? self::PALETAS['m'];
        $id = 'g' . substr(md5($objeto . $paleta . $largura . $altura), 0, 8);
        $s = min($largura, $altura) * $escala / 60;
        $x = ($largura - 60 * $s) / 2;
        $y = ($altura - 60 * $s) / 2;
        $cx = $largura / 2;
        $cy = $altura / 2;
        $r = min($largura, $altura) * 0.48;
        $sombraY = $y + 60 * $s * 0.98;
        $obj = self::OBJETOS[$objeto] ?? self::OBJETOS['bowl'];

        return '<svg viewBox="0 0 ' . $largura . ' ' . $altura . '" preserveAspectRatio="xMidYMid slice" xmlns="http://www.w3.org/2000/svg">'
            . '<defs><linearGradient id="' . $id . '" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="' . $a . '"/><stop offset="1" stop-color="' . $b . '"/></linearGradient>'
            . '<pattern id="' . $id . 'p" width="8" height="8" patternUnits="userSpaceOnUse"><circle cx="2" cy="2" r="1" fill="#fff" opacity=".18"/></pattern>'
            . '<radialGradient id="' . $id . 'r"><stop offset="0" stop-color="#fff" stop-opacity=".35"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></radialGradient></defs>'
            . '<rect width="' . $largura . '" height="' . $altura . '" fill="url(#' . $id . ')"/><rect width="' . $largura . '" height="' . $altura . '" fill="url(#' . $id . 'p)"/>'
            . '<circle cx="' . $cx . '" cy="' . $cy . '" r="' . $r . '" fill="url(#' . $id . 'r)"/>'
            . '<ellipse cx="' . $cx . '" cy="' . $sombraY . '" rx="' . (26 * $s) . '" ry="' . (3.5 * $s) . '" fill="#000" opacity=".18"/>'
            . '<g transform="translate(' . $x . ' ' . $y . ') scale(' . $s . ')">' . $obj . '</g></svg>';
    }

    /** Logo de loja sem imagem: iniciais sobre a cor da loja. */
    public static function logo(string $nome, string $cor, string $objeto, string $curto = ''): string
    {
        $palavras = array_values(array_filter(preg_split('/\s+/', trim($nome)) ?: [], fn ($p) => mb_strlen($p) > 2));
        $iniciais = mb_strtoupper(implode('', array_map(fn ($p) => mb_substr($p, 0, 1), array_slice($palavras, 0, 2))));
        $esc = fn (string $t) => htmlspecialchars($t, ENT_QUOTES | ENT_XML1, 'UTF-8');
        $obj = self::OBJETOS[$objeto] ?? self::OBJETOS['bowl'];

        return '<svg viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg"><rect width="100" height="100" fill="#fff"/>'
            . '<rect x="8" y="8" width="84" height="84" rx="20" fill="' . $esc($cor) . '"/>'
            . '<g transform="translate(26 12) scale(.8)" opacity=".28">' . $obj . '</g>'
            . '<text x="50" y="62" text-anchor="middle" font-family="Fredoka,Poppins,Arial,sans-serif" font-weight="700" font-size="34" fill="#fff">' . $esc($iniciais) . '</text>'
            . '<text x="50" y="80" text-anchor="middle" font-family="Poppins,Arial,sans-serif" font-weight="600" font-size="8.5" fill="#fff" opacity=".9">' . $esc(mb_strtoupper($curto)) . '</text></svg>';
    }
}
