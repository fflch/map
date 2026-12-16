<?php

namespace App\Http\Controllers;

use App\Models\Edicao;
use App\Models\Pagina;
use App\Models\Registro;
use App\Models\Versao;
use App\Services\Comparador;
use Illuminate\Http\Request;

class HistoricoController extends Controller
{
    private const TIPOS = ['ficha' => Registro::class, 'edicao' => Edicao::class, 'pagina' => Pagina::class];

    public function index(Request $request)
    {
        $filtro = $request->validate(['tipo' => 'nullable|in:ficha,edicao,pagina', 'id' => 'nullable|integer']);

        return view('historico.index', [
            'versoes' => Versao::with('user')->with('versionavel')
                ->when($filtro['tipo'] ?? null, fn ($q, $t) => $q->where('versionavel_type', self::TIPOS[$t]))
                ->when($filtro['id'] ?? null, fn ($q, $id) => $q->where('versionavel_id', $id))
                ->latest('id')->paginate(50)->withQueryString(),
        ]);
    }

    /** Compara o estado guardado com o que veio logo depois dele. */
    public function show(Versao $versao, Comparador $comparador)
    {
        $item = $versao->versionavel;
        abort_unless($item, 404, 'O item desta versão foi excluído.');
        $seguinte = $item->versoes()->where('id', '>', $versao->id)->reorder('id')->first()?->dados ?? $item->getAttributes();

        return view('historico.show', [
            'versao' => $versao,
            'item' => $item,
            'diferencas' => $comparador->comparar($versao->dados, $seguinte),
        ]);
    }

    public function restaurar(Versao $versao)
    {
        $item = $versao->versionavel;
        abort_unless($item, 404);
        $item->restaurarVersao($versao);

        return redirect()->route(...HistoricoController::destino($item))->with('ok', 'Versão restaurada. O estado anterior também ficou guardado no histórico.');
    }

    /** [rota, parâmetro] da página do item. */
    public static function destino(Registro|Edicao|Pagina $item): array
    {
        return match (true) {
            $item instanceof Registro => ['catalogo.show', $item->codigo],
            $item instanceof Edicao => ['edicoes.show', $item->id],
            default => ['paginas.show', $item->slug],
        };
    }
}
