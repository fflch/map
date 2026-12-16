<?php

namespace App\Http\Controllers;

use App\Models\Edicao;
use App\Models\Registro;
use App\Services\Importador;
use App\Services\XmlInvalido;
use App\Services\XmlMap;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class RegistroController extends Controller
{
    public function create()
    {
        return $this->formulario(new Registro(['codigo' => Registro::proximoCodigo(), 'metadados' => [], 'publicado' => false]));
    }

    public function edit(Registro $registro)
    {
        return $this->formulario($registro);
    }

    private function formulario(Registro $registro)
    {
        // sugestões dos campos de tipo "lista": valores fixos + os já usados no catálogo
        $sugestoes = [];
        $todos = Registro::pluck('metadados');
        foreach (config('map.campos') as $chave => $campo) {
            if (($campo['tipo'] ?? null) === 'lista') {
                $sugestoes[$chave] = collect($campo['opcoes'] ?? [])->merge($todos->pluck($chave))
                    ->filter(fn ($v) => $v && $v !== '-' && mb_strlen($v) <= 150)->unique()->sort()->values();
            }
        }

        return view('registros.form', compact('registro', 'sugestoes'));
    }

    public function store(Request $request)
    {
        $registro = new Registro(['metadados' => []]);
        $this->preencher($registro, $request);

        return redirect()->route('registros.edit', $registro)->with('ok', 'Ficha criada. Agora você pode enviar a capa, os arquivos e o XML da edição.');
    }

    public function update(Request $request, Registro $registro)
    {
        if ($request->filled('versao_lida') && $request->input('versao_lida') !== $registro->updated_at?->toJSON() && ! $request->boolean('forcar')) {
            return back()->withInput($request->except('versao_lida') + ['forcar' => 1])
                ->withErrors(['conflito' => 'Esta ficha foi alterada por outra pessoa enquanto você editava. Confira em outra aba; salvar de novo grava a sua versão por cima (a outra fica no histórico).']);
        }
        $this->preencher($registro, $request);

        return redirect()->route('catalogo.show', $registro)->with('ok', 'Ficha salva.');
    }

    private function preencher(Registro $registro, Request $request): void
    {
        $dados = $request->validate([
            'codigo' => ['required', 'regex:/^\w{1,20}$/', Rule::unique('registros')->ignore($registro->id)],
            'publicado' => 'boolean',
            'chamada' => 'nullable|string|max:2000',
            'referencia' => 'nullable|string|max:5000',
            'campos' => 'required|array',
            'campos.*' => 'nullable|string|max:100000',
            'campos.nome_modernizado' => 'required|string|max:255',
            'extras' => 'array',
            'extras.*.n' => 'nullable|string|max:100',
            'extras.*.v' => 'nullable|string|max:100000',
        ], attributes: ['codigo' => 'código M.A.P.', 'campos.nome_modernizado' => 'nome modernizado']);

        $campos = collect(config('map.campos'))->map(fn ($c, $chave) => trim(str_replace("\r\n", "\n", (string) ($dados['campos'][$chave] ?? ''))));
        if ($campos['codigo'] === '') {
            $campos['codigo'] = Registro::codigoDeIniciais($dados['codigo'], $campos['nome_modernizado']);
        }
        $extras = collect($dados['extras'] ?? [])->filter(fn ($e) => trim($e['n'] ?? '') !== '')
            ->map(fn ($e) => ['n' => trim($e['n']), 'v' => trim($e['v'] ?? '')])->values()->all();

        $registro->fill([
            'codigo' => $dados['codigo'],
            'publicado' => $request->boolean('publicado'),
            'chamada' => $dados['chamada'] ?? null,
            'referencia' => $dados['referencia'] ?? null,
            'metadados' => $campos->filter(fn ($v) => $v !== '')->all(),
            'extras' => $extras ?: null,
        ])->save();
    }

    public function destroy(Registro $registro)
    {
        $registro->delete();

        return redirect()->route('catalogo.index')->with('ok', "A ficha {$registro->codigo} foi para a lixeira e pode ser restaurada.");
    }

    public function lixeira()
    {
        return view('registros.lixeira', [
            'registros' => Registro::onlyTrashed()->latest('deleted_at')->get(),
            'edicoes' => Edicao::onlyTrashed()->with('registro')->latest('deleted_at')->get(),
        ]);
    }

    public function restaurar(int $id)
    {
        $registro = Registro::onlyTrashed()->findOrFail($id);
        $registro->restore();

        return redirect()->route('catalogo.show', $registro)->with('ok', 'Ficha restaurada.');
    }

    // ---------------------------------------------------------------- XML dos metadados

    public function editarXml(Registro $registro)
    {
        return view('xml', [
            'titulo' => 'XML da ficha '.$registro->codigo.' – '.$registro->nome,
            'xml' => old('xml', app(XmlMap::class)->exportar($registro)),
            'assinatura' => md5(json_encode([$registro->metadados, $registro->extras])),
            'acao' => route('registros.salvar-xml', $registro),
            'voltar' => route('catalogo.show', $registro),
        ]);
    }

    public function salvarXml(Request $request, Registro $registro, Importador $importador)
    {
        $request->validate(['xml' => 'required|string']);
        if ($request->input('assinatura') !== md5(json_encode([$registro->metadados, $registro->extras]))) {
            return back()->withInput()->withErrors(['xml' => 'A ficha foi alterada por outra pessoa enquanto você editava. Copie o seu XML, recarregue a página e aplique de novo.']);
        }
        try {
            $importador->importar($request->input('xml'), "XML editado na ficha {$registro->codigo}", [
                'registro' => $registro, 'substituir' => true, 'motivo' => 'Antes de editar o XML da ficha',
            ]);
        } catch (XmlInvalido $e) {
            return back()->withInput()->withErrors(['xml' => $e->getMessage()]);
        }

        return redirect()->route('catalogo.show', $registro)->with('ok', 'XML salvo.');
    }
}
