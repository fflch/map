<?php

namespace App\Http\Controllers;

use App\Models\Pagina;
use App\Models\Registro;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PaginaController extends Controller
{
    public function show(Pagina $pagina)
    {
        return view('paginas.show', [
            'pagina' => $pagina,
            // a coleção do IEB lista as cartas a partir das próprias fichas (faixa 05xx)
            'colecao' => $pagina->slug === 'punho-de-mulher'
                ? Registro::visivel()->whereBetween('codigo', ['0500', '0599'])->with(['edicoes' => fn ($q) => $q->visivel()])->orderBy('nome')->get()
                : null,
        ]);
    }

    public function index()
    {
        return view('paginas.index', ['paginas' => Pagina::orderByDesc('no_menu')->orderBy('ordem')->orderBy('titulo')->get()]);
    }

    public function create()
    {
        return view('paginas.form', ['pagina' => new Pagina(['ordem' => 1 + (int) Pagina::max('ordem')])]);
    }

    public function store(Request $request)
    {
        return $this->gravar($request, new Pagina);
    }

    public function edit(Pagina $pagina)
    {
        return view('paginas.form', compact('pagina'));
    }

    public function update(Request $request, Pagina $pagina)
    {
        return $this->gravar($request, $pagina);
    }

    private function gravar(Request $request, Pagina $pagina)
    {
        $request->merge(['slug' => Str::slug($request->input('slug') ?: $request->input('titulo', ''))]);
        $dados = $request->validate([
            'titulo' => 'required|string|max:255',
            'slug' => ['required', 'string', 'max:100', Rule::unique('paginas')->ignore($pagina->id)],
            'conteudo' => 'nullable|string|max:2000000',
            'ordem' => 'required|integer|min:0|max:9999',
        ], attributes: ['titulo' => 'título', 'slug' => 'endereço']);
        $pagina->fill($dados + ['no_menu' => $request->boolean('no_menu')])->save();

        return redirect()->route('paginas.show', $pagina)->with('ok', 'Página salva.');
    }

    public function destroy(Pagina $pagina)
    {
        $pagina->delete();

        return redirect()->route('paginas.index')->with('ok', 'Página excluída.');
    }
}
