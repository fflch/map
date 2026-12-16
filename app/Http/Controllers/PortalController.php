<?php

namespace App\Http\Controllers;

use App\Models\Edicao;
use App\Models\Registro;

class PortalController extends Controller
{
    public function inicio()
    {
        $edicoes = Edicao::visivel()->where('publicada', true);

        return view('portal.inicio', [
            'fichas' => Registro::visivel()->count(),
            'edicoes' => (clone $edicoes)->count(),
            'palavras' => (clone $edicoes)->sum('palavras'),
            'anos' => Registro::visivel()->selectRaw('min(ano) as de, max(ano) as ate')->first(),
            'destaque' => Registro::visivel()->whereHas('edicoes', fn ($q) => $q->where('publicada', true)->whereHas('facsimiles'))->with(['capa', 'primeiroFacsimile'])->inRandomOrder()->limit(3)->get(),
            // os mesmos nomes da antiga imagem da nuvem, agora contados do catálogo
            'nomes' => Registro::visivel()->pluck('nome')->map(fn ($n) => preg_replace('/^(D\.|Dona)\s+/u', '', $n))
                ->countBy(fn ($n) => strtok($n, ' '))->sortDesc()->take(45)->sortBy(fn ($n, $nome) => crc32($nome)),
        ]);
    }

    /** A página /MAP.html: todas as catalogadas, montada a partir dos XML. */
    public function mosaico()
    {
        $ordem = ['Autora' => 0, 'Autora indireta' => 1];
        $registros = Registro::visivel()->orderBy('nome')->get(['id', 'codigo', 'nome', 'perfil', 'chamada', 'metadados'])
            ->sortBy(fn ($r) => $ordem[$r->perfil] ?? 2);

        return view('portal.mosaico', compact('registros'));
    }

    public function mapa()
    {
        $pontos = [];
        foreach (Registro::visivel()->orderBy('nome')->get(['id', 'codigo', 'nome', 'ano', 'metadados']) as $registro) {
            if (! $ponto = $registro->ponto()) {
                continue;
            }
            $chave = round($ponto[0], 3).','.round($ponto[1], 3);
            $pontos[$chave] ??= ['lat' => $ponto[1], 'lng' => $ponto[0], 'local' => $registro->local('escrita') ?? $registro->local('nascimento'), 'fichas' => []];
            $pontos[$chave]['fichas'][] = ['nome' => $registro->nome, 'ano' => $registro->ano, 'url' => route('catalogo.show', $registro)];
        }

        return view('portal.mapa', ['pontos' => array_values($pontos)]);
    }
}
