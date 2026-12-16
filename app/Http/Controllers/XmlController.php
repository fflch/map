<?php

namespace App\Http\Controllers;

use App\Models\Registro;
use Illuminate\Http\Request;

/** Lista de todos os XML: um por documento editado, ou só o da ficha quando ainda não há texto. */
class XmlController extends Controller
{
    public function __invoke(Request $request)
    {
        $filtros = $request->validate([
            'q' => 'nullable|string|max:200',
            'mostrar' => 'nullable|in:texto,ficha',
        ]);
        $mostrar = $filtros['mostrar'] ?? null;

        return view('xmls', [
            'registros' => Registro::visivel()
                ->with(['edicoes' => fn ($q) => $q->visivel()->select(['id', 'registro_id', 'titulo', 'ordem', 'publicada', 'palavras', 'paginas', 'camadas', 'updated_at'])])
                ->buscar($filtros['q'] ?? null)
                ->when($mostrar === 'texto', fn ($q) => $q->whereHas('edicoes', fn ($e) => $e->visivel()))
                ->when($mostrar === 'ficha', fn ($q) => $q->whereDoesntHave('edicoes', fn ($e) => $e->visivel()))
                ->orderBy('codigo')->select(['id', 'codigo', 'nome', 'publicado', 'updated_at'])
                ->paginate(40)->withQueryString(),
        ]);
    }
}
