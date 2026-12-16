<?php

namespace App\Http\Controllers;

use App\Models\Arquivo;
use App\Models\Edicao;
use App\Models\Pagina;
use App\Models\Registro;
use Illuminate\Http\Request;

/**
 * Endereços do site antigo, citados em artigos e teses: continuam valendo.
 * O navegador conserva a âncora no redirecionamento, então /MAP/Catalogo.html#0031
 * chega ao catálogo com #0031, e o JavaScript da página abre a ficha.
 */
class LegadoController extends Controller
{
    private const FIXOS = [
        'index.html' => 'inicio', 'MAP_Portal.html' => 'mosaico', 'MAP.html' => 'mosaico',
        'MAP/Catalogo.html' => 'catalogo.index', 'MAP/MAP.xml' => 'catalogo.xml',
        'Catalogo/MAP=Fichas.xml' => 'catalogo.index', 'MAP_Apresenta.html' => 'inicio',
    ];

    public function __invoke(Request $request)
    {
        $caminho = rawurldecode($request->path());
        if (isset(self::FIXOS[$caminho])) {
            return redirect()->route(self::FIXOS[$caminho], status: 301);
        }
        if ($pagina = Pagina::firstWhere('url_antiga', $caminho)) {
            return redirect()->route('paginas.show', $pagina, 301);
        }
        if ($arquivo = Arquivo::firstWhere('url_antiga', $caminho)) {
            return redirect($arquivo->url(), 301);
        }
        // MAP/0031.xml, MAP/0031_dip.html, MAP/0031.html
        if (preg_match('#^(.+?)(?:_(dip|sem|atu|mod))?\.(xml|html|txt)$#', $caminho, $m)) {
            if ($edicao = Edicao::visivel()->firstWhere('url_antiga', $m[1])) {
                $camada = collect(config('map.camadas'))->search(fn ($c) => $c['sufixo'] === $m[2]);

                return redirect($m[3] === 'xml'
                    ? route('edicoes.baixar', [$edicao, 'xml'])
                    : route('edicoes.show', array_filter(['edicao' => $edicao, 'camada' => $camada])), 301);
            }
            if (preg_match('#^MAP/(\d{4})$#', $m[1], $c) && Registro::visivel()->where('codigo', $c[1])->exists()) {
                return redirect()->route($m[3] === 'xml' ? 'catalogo.ficha-xml' : 'catalogo.show', $c[1], 301);
            }
        }
        abort(404);
    }
}
