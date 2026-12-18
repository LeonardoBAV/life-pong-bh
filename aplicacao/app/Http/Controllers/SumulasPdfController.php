<?php

namespace App\Http\Controllers;

use App\Enums\FasePartida;
use App\Enums\StatusEdicao;
use App\Models\Edicao;
use App\Services\GeradorPdfSumulas;
use Illuminate\Http\Response;

class SumulasPdfController extends Controller
{
    public function __invoke(Edicao $edicao, GeradorPdfSumulas $gerador): Response
    {
        abort_unless(
            $edicao->status === StatusEdicao::GruposDefinidos
            && $edicao->partidas()->where('fase', FasePartida::Grupos)->exists(),
            404,
        );

        return response($gerador->gerar($edicao), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="sumulas-edicao-'.$edicao->numero.'.pdf"',
        ]);
    }
}
