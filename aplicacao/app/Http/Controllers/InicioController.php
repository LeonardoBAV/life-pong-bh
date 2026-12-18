<?php

namespace App\Http\Controllers;

use App\Dominio\Ranking\LinhaRanking;
use App\Enums\Colocacao;
use App\Enums\StatusInscricao;
use App\Models\Edicao;
use App\Models\Rachao;
use App\Services\CicloEdicao;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;

class InicioController extends Controller
{
    public function __invoke(CicloEdicao $ciclo): View
    {
        $linhas = $ciclo->ranking();

        return view('inicio', [
            'rachao' => Rachao::atual(),
            'top5' => array_slice($linhas, 0, 5),
            'ranking' => $this->paginarRanking($linhas),
            'edicoes' => Edicao::query()
                ->with(['pontuacoes' => function ($query): void {
                    $query->where('colocacao', Colocacao::Campeao)->with('atleta');
                }])
                ->withCount([
                    'inscricoes as participantes_count' => function (Builder $query): void {
                        $query->where('status', StatusInscricao::Confirmado);
                    },
                ])
                ->orderByDesc('data')
                ->orderByDesc('numero')
                ->paginate(5, pageName: 'eventos')
                ->withQueryString()
                ->fragment('eventos'),
        ]);
    }

    /**
     * @param  list<LinhaRanking>  $linhas
     */
    private function paginarRanking(array $linhas): LengthAwarePaginator
    {
        $porPagina = 10;
        $pagina = LengthAwarePaginator::resolveCurrentPage('ranking');

        return (new LengthAwarePaginator(
            array_slice($linhas, ($pagina - 1) * $porPagina, $porPagina),
            count($linhas),
            $porPagina,
            $pagina,
            [
                'path' => LengthAwarePaginator::resolveCurrentPath(),
                'pageName' => 'ranking',
            ],
        ))->withQueryString()->fragment('ranking');
    }
}
