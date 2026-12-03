<?php

namespace Tests\Unit;

use App\Support\IcsBuilder;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class IcsBuilderTest extends TestCase
{
    private function evento(string $titulo = 'Corte', string $descricao = 'Detalhes', string $local = 'Rua A, 1'): string
    {
        return (new IcsBuilder())->evento(
            'agendamento-7@winvo',
            $titulo,
            Carbon::parse('2026-12-07 10:00', 'America/Sao_Paulo'),
            Carbon::parse('2026-12-07 11:00', 'America/Sao_Paulo'),
            $local,
            $descricao,
        );
    }

    /** Desfaz a dobra de linhas do RFC 5545 para comparar o conteudo. */
    private function desdobrar(string $ics): string
    {
        return str_replace("\r\n ", '', $ics);
    }

    public function test_estrutura_minima_e_fim_de_linha_crlf(): void
    {
        $ics = $this->evento();

        $this->assertStringStartsWith("BEGIN:VCALENDAR\r\nVERSION:2.0\r\n", $ics);
        $this->assertStringContainsString("BEGIN:VEVENT\r\n", $ics);
        $this->assertStringEndsWith("END:VEVENT\r\nEND:VCALENDAR\r\n", $ics);
        $this->assertStringNotContainsString("\n", str_replace("\r\n", '', $ics));
    }

    public function test_usa_utc_e_uid_estavel(): void
    {
        $ics = $this->evento();

        $this->assertStringContainsString("DTSTART:20261207T130000Z\r\n", $ics);
        $this->assertStringContainsString("DTEND:20261207T140000Z\r\n", $ics);
        $this->assertStringContainsString("UID:agendamento-7@winvo\r\n", $ics);
        $this->assertSame($this->evento(), $this->evento(), 'mesma entrada gera o mesmo arquivo');
    }

    public function test_escapa_virgula_ponto_e_virgula_barra_e_quebra_de_linha(): void
    {
        $ics = $this->desdobrar($this->evento('Corte, barba; e \\ mais', "linha 1\nlinha 2\r\nlinha 3"));

        $this->assertStringContainsString('SUMMARY:Corte\, barba\; e \\\\ mais', $ics);
        $this->assertStringContainsString('DESCRIPTION:linha 1\nlinha 2\nlinha 3', $ics);
    }

    public function test_dobra_linhas_longas_sem_cortar_caractere_acentuado(): void
    {
        $longo = str_repeat('Atendimento especial com açaí e pão de queijo ', 8);
        $ics = $this->evento($longo);

        foreach (explode("\r\n", $ics) as $linha) {
            $this->assertLessThanOrEqual(75, strlen($linha), "linha com mais de 75 octetos: {$linha}");
            $this->assertTrue(mb_check_encoding($linha, 'UTF-8'), 'linha dobrada no meio de um caractere');
        }
        $this->assertStringContainsString('SUMMARY:Atendimento especial com a', $this->desdobrar($ics));
        $this->assertStringContainsString(rtrim($longo), $this->desdobrar($ics));
    }

    public function test_calendario_com_varios_eventos_e_nome(): void
    {
        $ics = (new IcsBuilder())->calendario('Agenda da loja', [
            ['agendamento-1@winvo', 'A', Carbon::parse('2026-12-07 10:00', 'UTC'), Carbon::parse('2026-12-07 11:00', 'UTC'), '', ''],
            ['agendamento-2@winvo', 'B', Carbon::parse('2026-12-08 10:00', 'UTC'), Carbon::parse('2026-12-08 11:00', 'UTC'), '', ''],
        ]);

        $this->assertSame(2, substr_count($ics, 'BEGIN:VEVENT'));
        $this->assertStringContainsString("X-WR-CALNAME:Agenda da loja\r\n", $ics);
        $this->assertSame(1, substr_count($ics, 'BEGIN:VCALENDAR'));
    }
}
