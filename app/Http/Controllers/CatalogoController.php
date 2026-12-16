<?php

namespace App\Http\Controllers;

use App\Models\Registro;
use App\Services\XmlMap;
use Illuminate\Http\Request;

class CatalogoController extends Controller
{
    private const ORDENS = ['nome' => 'Nome', 'ano' => 'Ano', 'codigo' => 'Código'];

    public function index(Request $request)
    {
        $filtros = $request->validate([
            'q' => 'nullable|string|max:200',
            'perfil' => 'nullable|string|max:200',
            'tipo' => 'nullable|string|max:200',
            'arquivo' => 'nullable|string|max:255',
            'de' => 'nullable|integer',
            'ate' => 'nullable|integer',
            'edicao' => 'nullable|boolean',
            'situacao' => 'nullable|in:ocultas',
            'ordem' => 'nullable|in:'.implode(',', array_keys(self::ORDENS)),
        ]);
        $ordem = $filtros['ordem'] ?? 'nome';

        $registros = Registro::visivel()->with(['capa', 'primeiroFacsimile'])->withCount(['edicoes' => fn ($q) => $q->visivel()])
            ->buscar($filtros['q'] ?? null)
            ->when($filtros['perfil'] ?? null, fn ($q, $v) => $q->where('perfil', $v))
            ->when($filtros['tipo'] ?? null, fn ($q, $v) => $q->where('tipo_documento', $v))
            ->when($filtros['arquivo'] ?? null, fn ($q, $v) => $q->where('arquivo_guarda', $v))
            ->when($filtros['de'] ?? null, fn ($q, $v) => $q->where('ano', '>=', $v))
            ->when($filtros['ate'] ?? null, fn ($q, $v) => $q->where('ano', '<=', $v))
            ->when($filtros['edicao'] ?? null, fn ($q) => $q->whereHas('edicoes', fn ($e) => $e->visivel()))
            ->when(auth()->check() && ($filtros['situacao'] ?? null), fn ($q) => $q->where('publicado', false))
            ->when($ordem === 'ano', fn ($q) => $q->orderByRaw('ano is null')->orderBy('ano'))
            ->orderBy($ordem === 'codigo' ? 'codigo' : 'nome')->orderBy('codigo')
            ->paginate(24)->withQueryString();

        $valores = fn (string $coluna) => Registro::visivel()->whereNotNull($coluna)->distinct()->orderBy($coluna)->pluck($coluna);

        return view('catalogo.index', [
            'registros' => $registros,
            'ordens' => self::ORDENS,
            'perfis' => $valores('perfil'),
            'tipos' => $valores('tipo_documento'),
            'arquivos' => $valores('arquivo_guarda'),
        ]);
    }

    public function show(string $codigo)
    {
        $registro = $this->ficha($codigo);
        $registro->load(['capa', 'edicoes' => fn ($q) => $q->visivel(), 'arquivos' => fn ($q) => $q->where('tipo', 'documento')]);

        return view('catalogo.show', [
            'registro' => $registro,
            'anterior' => Registro::visivel()->where('codigo', '<', $registro->codigo)->orderByDesc('codigo')->first(),
            'proxima' => Registro::visivel()->where('codigo', '>', $registro->codigo)->orderBy('codigo')->first(),
        ]);
    }

    public function fichaXml(string $codigo)
    {
        $registro = $this->ficha($codigo);

        return $this->respostaXml($registro->xml(), $registro->codigo.'.xml');
    }

    /** MAP.xml: o catálogo inteiro, sempre atual. */
    public function xml(XmlMap $xml)
    {
        return $this->respostaXml($xml->exportarTodos(Registro::visivel()->orderBy('codigo')->lazy(), auth()->check()), 'MAP.xml');
    }

    private function ficha(string $codigo): Registro
    {
        return Registro::visivel()->where('codigo', $codigo)->firstOrFail();
    }
}
