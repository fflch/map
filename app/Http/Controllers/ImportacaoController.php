<?php

namespace App\Http\Controllers;

use App\Models\Registro;
use App\Services\Importador;
use App\Services\XmlInvalido;
use Illuminate\Http\Request;

class ImportacaoController extends Controller
{
    public function create()
    {
        return view('importar', ['registros' => Registro::orderBy('nome')->get(['codigo', 'nome'])]);
    }

    /** Vários arquivos de uma vez; cada um é uma transação, e o erro de um não impede os demais. */
    public function store(Request $request, Importador $importador)
    {
        $request->validate([
            'arquivos' => 'required|array|max:200',
            'arquivos.*' => 'file|max:'.config('map.upload.maximo_kb'),
            'ficha' => 'nullable|exists:registros,codigo',
            'modo' => 'required|in:preencher,substituir',
        ], attributes: ['arquivos' => 'arquivos XML']);

        $opcoes = [
            'substituir' => $request->input('modo') === 'substituir',
            'publicado' => $request->boolean('publicado'),
            'registro' => $request->filled('ficha') ? Registro::firstWhere('codigo', $request->input('ficha')) : null,
        ];
        $relatorios = [];
        foreach ($request->file('arquivos') as $arquivo) {
            $nome = $arquivo->getClientOriginalName();
            $this->conferirExtensao($arquivo, ['xml'], 'arquivos');
            try {
                $relatorios[$nome] = $importador->importar($arquivo->get(), $nome, $opcoes);
            } catch (XmlInvalido $e) {
                $relatorios[$nome] = ['erro' => $e->getMessage()];
            }
        }

        return redirect()->route('importar')->with('relatorios', $relatorios);
    }
}
