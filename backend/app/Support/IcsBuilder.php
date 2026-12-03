<?php

namespace App\Support;

use Carbon\CarbonInterface;

class IcsBuilder
{
    /** Um evento so, em um calendario completo (arquivo para "adicionar ao calendario"). */
    public function evento(string $uid, string $titulo, CarbonInterface $inicio, CarbonInterface $fim, string $local, string $descricao): string
    {
        return $this->montar(null, [[$uid, $titulo, $inicio, $fim, $local, $descricao]]);
    }

    /**
     * @param list<array{0: string, 1: string, 2: CarbonInterface, 3: CarbonInterface, 4: string, 5: string}> $eventos
     */
    public function calendario(string $nome, array $eventos): string
    {
        return $this->montar($nome, $eventos);
    }

    private function montar(?string $nome, array $eventos): string
    {
        $linhas = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Prime Clube//Agenda//PT-BR', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH'];

        if ($nome !== null) {
            $linhas[] = 'X-WR-CALNAME:' . $this->texto($nome);
        }

        foreach ($eventos as [$uid, $titulo, $inicio, $fim, $local, $descricao]) {
            $linhas[] = 'BEGIN:VEVENT';
            $linhas[] = 'UID:' . $uid;
            $linhas[] = 'DTSTAMP:' . $this->data($inicio);
            $linhas[] = 'DTSTART:' . $this->data($inicio);
            $linhas[] = 'DTEND:' . $this->data($fim);
            $linhas[] = 'SUMMARY:' . $this->texto($titulo);
            if ($local !== '') {
                $linhas[] = 'LOCATION:' . $this->texto($local);
            }
            if ($descricao !== '') {
                $linhas[] = 'DESCRIPTION:' . $this->texto($descricao);
            }
            $linhas[] = 'STATUS:CONFIRMED';
            $linhas[] = 'END:VEVENT';
        }

        $linhas[] = 'END:VCALENDAR';

        return implode("\r\n", array_map(fn (string $l) => $this->dobrar($l), $linhas)) . "\r\n";
    }

    private function data(CarbonInterface $quando): string
    {
        return $quando->copy()->utc()->format('Ymd\THis\Z');
    }

    private function texto(string $valor): string
    {
        $valor = str_replace(["\r\n", "\r"], "\n", $valor);

        return str_replace(['\\', ';', ',', "\n"], ['\\\\', '\;', '\\,', '\\n'], $valor);
    }

    /** RFC 5545: no maximo 75 octetos por linha, continuando com um espaco, sem partir um caractere UTF-8. */
    private function dobrar(string $linha): string
    {
        if (strlen($linha) <= 75) {
            return $linha;
        }

        $partes = [];
        $atual = '';

        foreach (mb_str_split($linha) as $caractere) {
            if (strlen($atual) + strlen($caractere) > 75) {
                $partes[] = $atual;
                $atual = ' ';
            }
            $atual .= $caractere;
        }

        $partes[] = $atual;

        return implode("\r\n", $partes);
    }
}
