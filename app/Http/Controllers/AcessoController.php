<?php

namespace App\Http\Controllers;

use App\Models\Acesso;
use App\Models\User;
use Illuminate\Http\Request;

class AcessoController extends Controller
{
    public function index()
    {
        $acessos = Acesso::with('autor')->orderBy('bloqueado')->orderBy('nome')->orderBy('codpes')->get();
        $doEnv = Acesso::doEnv();
        $codigos = array_merge($doEnv, $acessos->pluck('codpes')->map(fn ($c) => (string) $c)->all());
        $usuarios = User::whereIn('codpes', $codigos)->get()->keyBy('codpes');

        return view('acessos.index', compact('acessos', 'doEnv', 'usuarios'));
    }

    public function store(Request $request)
    {
        $dados = $request->validate([
            'codpes' => 'required|integer|min:1|max:99999999|unique:acessos,codpes',
            'nome' => 'nullable|string|max:255',
        ], ['codpes.unique' => 'Este número USP já está na lista. Se estiver bloqueado, use “Desbloquear”.'],
            ['codpes' => 'número USP']);

        Acesso::create($dados + ['user_id' => $request->user()->id]);

        return redirect()->route('acessos.index')->with('ok', "Número USP {$dados['codpes']} autorizado.");
    }

    public function update(Request $request, Acesso $acesso)
    {
        $bloquear = $request->boolean('bloqueado');
        if ($bloquear && (string) $acesso->codpes === (string) $request->user()->codpes) {
            return back()->with('alert-danger', 'Você não pode bloquear o seu próprio número USP.');
        }

        $acesso->update(['bloqueado' => $bloquear]);

        return redirect()->route('acessos.index')
            ->with('ok', "Número USP {$acesso->codpes} ".($bloquear ? 'bloqueado.' : 'desbloqueado.'));
    }
}
