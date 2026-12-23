<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\FasePartida;
use App\Models\Edicao;
use App\Models\Partida;

class GeradorPdfSumulas
{
    private const LARGURA = 595.28;

    private const ALTURA = 841.89;

    private const MARGEM = 18.0;

    private const COLUNAS = 2;

    private const LINHAS = 4;

    private const VAO = 8.0;

    /** @var list<string> */
    private array $paginas = [];

    private string $fluxo = '';

    public function gerar(Edicao $edicao): string
    {
        $sumulas = $this->sumulas($edicao);
        $porPagina = self::COLUNAS * self::LINHAS;
        $lotes = array_chunk($sumulas, $porPagina);
        $totalPaginas = max(count($lotes), 1);

        $this->paginas = [];

        foreach ($lotes === [] ? [[]] : $lotes as $indice => $lote) {
            $this->fluxo = '';
            $this->cabecalho($edicao, $indice + 1, $totalPaginas);
            $this->grade($lote);
            $this->paginas[] = $this->fluxo;
        }

        return $this->montar();
    }

    /**
     * @return list<array{grupo: string, jogadorA: string, jogadorB: string}>
     */
    private function sumulas(Edicao $edicao): array
    {
        $edicao->load([
            'grupos' => fn ($query) => $query->orderBy('letra'),
            'grupos.partidas' => fn ($query) => $query->orderBy('id'),
            'grupos.partidas.atletaA',
            'grupos.partidas.atletaB',
        ]);

        $sumulas = [];

        foreach ($edicao->grupos as $grupo) {
            foreach ($grupo->partidas as $partida) {
                if ($partida->fase !== FasePartida::Grupos) {
                    continue;
                }

                $sumulas[] = [
                    'grupo' => $grupo->letra,
                    'jogadorA' => $this->nome($partida, 'A'),
                    'jogadorB' => $this->nome($partida, 'B'),
                ];
            }
        }

        return $sumulas;
    }

    private function nome(Partida $partida, string $lado): string
    {
        $atleta = $lado === 'A' ? $partida->atletaA : $partida->atletaB;

        return $atleta?->nomeNaSumula() ?? '—';
    }

    private function cabecalho(Edicao $edicao, int $pagina, int $total): void
    {
        $this->texto(self::MARGEM, 28, 'Rachão da Life Pong BH', 11, true);
        $this->texto(
            self::MARGEM,
            42,
            'Edição '.$edicao->numero.' · '.$edicao->data->format('d/m/Y').' · Súmulas dos grupos',
            9,
            false,
        );
        $this->textoDireita(self::LARGURA - self::MARGEM, 42, $pagina.' / '.$total, 8, false);
        $this->linha(self::MARGEM, 50, self::LARGURA - self::MARGEM, 50);
    }

    /**
     * @param  list<array{grupo: string, jogadorA: string, jogadorB: string}>  $lote
     */
    private function grade(array $lote): void
    {
        $topoGrade = 60.0;
        $baseGrade = self::ALTURA - self::MARGEM;
        $larguraUtil = self::LARGURA - (self::MARGEM * 2);
        $alturaUtil = $baseGrade - $topoGrade;
        $cardLargura = ($larguraUtil - (self::VAO * (self::COLUNAS - 1))) / self::COLUNAS;
        $cardAltura = ($alturaUtil - (self::VAO * (self::LINHAS - 1))) / self::LINHAS;

        foreach ($lote as $indice => $sumula) {
            $coluna = $indice % self::COLUNAS;
            $linha = intdiv($indice, self::COLUNAS);
            $x = self::MARGEM + ($coluna * ($cardLargura + self::VAO));
            $y = $topoGrade + ($linha * ($cardAltura + self::VAO));
            $this->sumula($x, $y, $cardLargura, $cardAltura, $sumula);
        }
    }

    /**
     * @param  array{grupo: string, jogadorA: string, jogadorB: string}  $sumula
     */
    private function sumula(float $x, float $y, float $largura, float $altura, array $sumula): void
    {
        $this->retanguloTracejado($x, $y, $largura, $altura);

        $internoX = $x + 6;
        $internoY = $y + 6;
        $internoLargura = $largura - 12;
        $internoAltura = $altura - 12;

        $this->texto($internoX, $internoY + 10, 'Grupo '.$sumula['grupo'], 8, true);

        $tabelaY = $internoY + 16;
        $tabelaAltura = $internoAltura - 16;
        $colunaSet = 52.0;
        $colunaJogador = ($internoLargura - $colunaSet) / 2;
        $cabeca = 22.0;
        $linhaAltura = ($tabelaAltura - $cabeca) / 5;

        $this->retangulo($internoX, $tabelaY, $internoLargura, $tabelaAltura);
        $this->linha($internoX, $tabelaY + $cabeca, $internoX + $internoLargura, $tabelaY + $cabeca);
        $this->linha($internoX + $colunaSet, $tabelaY, $internoX + $colunaSet, $tabelaY + $tabelaAltura);
        $this->linha(
            $internoX + $colunaSet + $colunaJogador,
            $tabelaY,
            $internoX + $colunaSet + $colunaJogador,
            $tabelaY + $tabelaAltura,
        );

        $this->textoCentro($internoX, $tabelaY + 14, $colunaSet, 'SET', 7, true);
        $this->textoCentro(
            $internoX + $colunaSet,
            $tabelaY + 14,
            $colunaJogador,
            $this->cortar($sumula['jogadorA'], $colunaJogador - 8, 7, true),
            7,
            true,
        );
        $this->textoCentro(
            $internoX + $colunaSet + $colunaJogador,
            $tabelaY + 14,
            $colunaJogador,
            $this->cortar($sumula['jogadorB'], $colunaJogador - 8, 7, true),
            7,
            true,
        );

        for ($set = 1; $set <= 5; $set++) {
            $linhaY = $tabelaY + $cabeca + (($set - 1) * $linhaAltura);
            if ($set > 1) {
                $this->linha($internoX, $linhaY, $internoX + $internoLargura, $linhaY);
            }
            $this->textoCentro($internoX, $linhaY + ($linhaAltura / 2) + 2.5, $colunaSet, $set.'º SET', 7, false);
        }
    }

    private function montar(): string
    {
        $objetos = [];
        $objetos[] = '<< /Type /Catalog /Pages 2 0 R >>';

        $idsPaginas = [];
        $proximoId = 3;
        $conteudos = [];

        foreach ($this->paginas as $fluxo) {
            $idsPaginas[] = $proximoId;
            $conteudos[] = [$proximoId, $proximoId + 1, $fluxo];
            $proximoId += 2;
        }

        $fonteNormal = $proximoId;
        $fonteNegrito = $proximoId + 1;

        $kids = implode(' ', array_map(fn (int $id): string => $id.' 0 R', $idsPaginas));
        $objetos[] = '<< /Type /Pages /Kids ['.$kids.'] /Count '.count($idsPaginas).' >>';

        foreach ($conteudos as [$idPagina, $idFluxo, $fluxo]) {
            $objetos[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.self::LARGURA.' '.self::ALTURA.'] /Contents '.$idFluxo.' 0 R /Resources << /Font << /F1 '.$fonteNormal.' 0 R /F2 '.$fonteNegrito.' 0 R >> >> >>';
            $objetos[] = '<< /Length '.strlen($fluxo).' >>'."\nstream\n".$fluxo."\nendstream";
        }

        $objetos[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objetos[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        $pdf = "%PDF-1.4\n";
        $offsets = [0];

        foreach ($objetos as $indice => $objeto) {
            $offsets[] = strlen($pdf);
            $pdf .= ($indice + 1)." 0 obj\n".$objeto."\nendobj\n";
        }

        $inicioXref = strlen($pdf);
        $pdf .= 'xref'."\n0 ".(count($objetos) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";

        for ($i = 1; $i <= count($objetos); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= 'trailer << /Size '.(count($objetos) + 1).' /Root 1 0 R >>'."\n";
        $pdf .= "startxref\n".$inicioXref."\n%%EOF";

        return $pdf;
    }

    private function texto(float $x, float $topo, string $texto, float $tamanho, bool $negrito): void
    {
        $fonte = $negrito ? 'F2' : 'F1';
        $this->fluxo .= sprintf(
            "BT /%s %.2F Tf %.2F %.2F Td (%s) Tj ET\n",
            $fonte,
            $tamanho,
            $x,
            $this->pdfY($topo),
            $this->escapar($texto),
        );
    }

    private function textoDireita(float $direita, float $topo, string $texto, float $tamanho, bool $negrito): void
    {
        $this->texto($direita - $this->larguraTexto($texto, $tamanho, $negrito), $topo, $texto, $tamanho, $negrito);
    }

    private function textoCentro(float $x, float $topo, float $largura, string $texto, float $tamanho, bool $negrito): void
    {
        $textoLargura = $this->larguraTexto($texto, $tamanho, $negrito);
        $this->texto($x + max(($largura - $textoLargura) / 2, 2), $topo, $texto, $tamanho, $negrito);
    }

    private function linha(float $x1, float $y1, float $x2, float $y2): void
    {
        $this->fluxo .= sprintf(
            "0.6 w %.2F %.2F m %.2F %.2F l S\n",
            $x1,
            $this->pdfY($y1),
            $x2,
            $this->pdfY($y2),
        );
    }

    private function retangulo(float $x, float $y, float $largura, float $altura): void
    {
        $this->fluxo .= sprintf(
            "0.8 w %.2F %.2F %.2F %.2F re S\n",
            $x,
            $this->pdfY($y + $altura),
            $largura,
            $altura,
        );
    }

    private function retanguloTracejado(float $x, float $y, float $largura, float $altura): void
    {
        $this->fluxo .= "[2 2] 0 d\n";
        $this->fluxo .= sprintf(
            "0.7 w %.2F %.2F %.2F %.2F re S\n",
            $x,
            $this->pdfY($y + $altura),
            $largura,
            $altura,
        );
        $this->fluxo .= "[] 0 d\n";
    }

    private function pdfY(float $topo): float
    {
        return self::ALTURA - $topo;
    }

    private function escapar(string $texto): string
    {
        $convertido = iconv('UTF-8', 'Windows-1252//TRANSLIT', $texto);

        if ($convertido === false) {
            $convertido = $texto;
        }

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $convertido);
    }

    private function larguraTexto(string $texto, float $tamanho, bool $negrito): float
    {
        return mb_strlen($texto) * $tamanho * ($negrito ? 0.56 : 0.5);
    }

    private function cortar(string $texto, float $maximo, float $tamanho, bool $negrito): string
    {
        if ($this->larguraTexto($texto, $tamanho, $negrito) <= $maximo) {
            return $texto;
        }

        while ($texto !== '' && $this->larguraTexto($texto.'…', $tamanho, $negrito) > $maximo) {
            $texto = mb_substr($texto, 0, -1);
        }

        return $texto.'…';
    }
}
