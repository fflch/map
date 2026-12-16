<?php

namespace App\Http\Controllers;

use App\Models\Edicao;
use App\Models\Registro;
use App\Services\Importador;
use App\Services\XmlInvalido;
use App\Services\XmlMap;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EdicaoController extends Controller
{
    private function visivel(int $id): Edicao
    {
        return Edicao::visivel()->with(['registro', 'facsimiles'])->findOrFail($id);
    }

    public function show(Request $request, int $edicao)
    {
        $edicao = $this->visivel($edicao);
        $disponiveis = array_intersect_key(config('map.camadas'), array_flip($edicao->camadas ?? ['diplomatica']));
        $camada = isset($disponiveis[$request->query('camada')]) ? $request->query('camada') : array_key_last($disponiveis);

        return view('edicoes.show', [
            'edicao' => $edicao,
            'registro' => $edicao->registro,
            'camadas' => $disponiveis,
            'camada' => $camada,
            'paginas' => $edicao->hiperedicao()->paginas($camada),
            'facsimiles' => $edicao->facsimiles->keyBy('pagina'),
            'irmas' => $edicao->registro->edicoes()->visivel()->get(['id', 'titulo', 'ordem']),
        ]);
    }

    public function baixar(int $edicao, string $formato)
    {
        $edicao = $this->visivel($edicao);
        $nome = $edicao->registro->codigo.($edicao->registro->edicoes()->count() > 1 ? '-'.$edicao->ordem : '');
        if ($formato === 'xml') {
            return $this->respostaXml($edicao->registro->xml($edicao), "$nome.xml");
        }

        $camada = collect(config('map.camadas'))->search(fn ($c) => $c['sufixo'] === $formato);
        abort_unless($camada || $formato === 'anotado', 404);
        $texto = $camada ? $edicao->hiperedicao()->texto($camada) : $edicao->hiperedicao()->anotado();

        return response($texto)->withHeaders([
            'Content-Type' => 'text/plain; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$nome}_$formato.txt\"",
        ]);
    }

    /** Nova edição a partir de um XML do eDictor enviado na página da ficha. */
    public function store(Request $request, Registro $registro, Importador $importador)
    {
        $request->validate(['xml' => 'required|file|max:'.config('map.upload.maximo_kb'), 'titulo' => 'nullable|string|max:255']);
        $this->conferirExtensao($request->file('xml'), ['xml'], 'xml');
        $edicao = new Edicao([
            'registro_id' => $registro->id,
            'titulo' => $request->input('titulo') ?: pathinfo($request->file('xml')->getClientOriginalName(), PATHINFO_FILENAME),
            'ordem' => 1 + (int) $registro->edicoes()->max('ordem'),
        ]);
        try {
            $relatorio = $importador->importar($request->file('xml')->get(), $request->file('xml')->getClientOriginalName(), [
                'registro' => $registro, 'edicao' => $edicao,
            ]);
        } catch (XmlInvalido $e) {
            return back()->withErrors(['xml' => $e->getMessage()]);
        }
        if (! $edicao->exists) {
            return back()->withErrors(['xml' => 'O XML não tem a parte do texto (<body>). Os metadados que ele trazia foram aplicados à ficha.']);
        }

        return redirect()->route('edicoes.edit', $edicao)->with('ok', 'Edição importada. Envie agora os fac-símiles.')->with('avisos', $relatorio['avisos']);
    }

    public function edit(Edicao $edicao)
    {
        return view('edicoes.form', ['edicao' => $edicao->load(['registro', 'facsimiles'])]);
    }

    public function update(Request $request, Edicao $edicao)
    {
        $dados = $request->validate([
            'titulo' => 'required|string|max:255',
            'creditos' => 'nullable|string|max:5000',
            'ordem' => 'required|integer|min:1|max:9999',
            'publicada' => 'boolean',
        ], attributes: ['titulo' => 'título']);
        $edicao->update(['publicada' => $request->boolean('publicada')] + $dados);

        return redirect()->route('edicoes.show', $edicao)->with('ok', 'Edição salva.');
    }

    public function destroy(Edicao $edicao)
    {
        $edicao->delete();

        return redirect()->route('catalogo.show', $edicao->registro)->with('ok', 'A edição foi para a lixeira e pode ser restaurada.');
    }

    public function restaurar(int $id)
    {
        $edicao = Edicao::onlyTrashed()->findOrFail($id);
        $edicao->restore();

        return redirect()->route('edicoes.show', $edicao)->with('ok', 'Edição restaurada.');
    }

    // ---------------------------------------------------------------- XML completo

    private function assinatura(Edicao $edicao): string
    {
        return md5($edicao->xml.json_encode([$edicao->registro->metadados, $edicao->registro->extras]));
    }

    public function editarXml(Edicao $edicao)
    {
        return view('xml', [
            'titulo' => 'XML da edição – '.$edicao->titulo,
            'xml' => old('xml', app(XmlMap::class)->exportar($edicao->registro, $edicao)),
            'assinatura' => $this->assinatura($edicao),
            'acao' => route('edicoes.salvar-xml', $edicao),
            'voltar' => route('edicoes.show', $edicao),
            'visual' => XmlMap::dadosDoEditor(),
        ]);
    }

    public function salvarXml(Request $request, Edicao $edicao, Importador $importador)
    {
        $request->validate(['xml' => 'required|string']);
        if ($request->input('assinatura') !== $this->assinatura($edicao)) {
            return back()->withInput()->withErrors(['xml' => 'A edição foi alterada por outra pessoa enquanto você editava. Copie o seu XML, recarregue a página e aplique de novo.']);
        }
        try {
            $relatorio = $importador->importar($request->input('xml'), "XML editado em {$edicao->titulo}", [
                'edicao' => $edicao, 'substituir' => true, 'motivo' => 'Antes de editar o XML',
            ]);
            if (! $relatorio['edicoes']) {
                throw new XmlInvalido('O documento ficou sem a parte do texto (<body>); a edição não foi alterada.');
            }
        } catch (XmlInvalido $e) {
            return back()->withInput()->withErrors(['xml' => $e->getMessage()]);
        }

        return redirect()->route('edicoes.show', $edicao)->with('ok', 'XML salvo.');
    }

    // ---------------------------------------------------------------- Palavra a palavra (JSON)

    public function palavra(Edicao $edicao, string $palavra)
    {
        try {
            return $edicao->hiperedicao()->palavra($palavra);
        } catch (XmlInvalido $e) {
            abort(404, $e->getMessage());
        }
    }

    public function salvarPalavra(Request $request, Edicao $edicao, string $palavra)
    {
        $dados = $request->validate([
            'assinatura' => 'required|string',
            'original' => 'nullable|string|max:1000',
            'descritor' => ['nullable', 'string', 'max:100', 'regex:/^[\w -]*$/u'],
            'edicoes' => 'array|max:30',
            'edicoes.*.t' => ['required', 'string', 'max:30', 'distinct', 'regex:/^[\w-]+$/u'],
            'edicoes.*.v' => 'nullable|string|max:1000',
            'morfologia' => 'array|max:30',
            'morfologia.*.v' => 'required|string|max:60',
            'morfologia.*.texto' => 'nullable|string|max:200',
            'camada' => 'nullable|string',
        ], attributes: ['edicoes.*.t' => 'tipo da edição', 'morfologia.*.v' => 'etiqueta morfológica']);
        $dados['original'] = (string) ($dados['original'] ?? '');
        $dados['descritor'] = (string) ($dados['descritor'] ?? '');
        $dados['edicoes'] ??= [];
        $dados['morfologia'] ??= [];

        try {
            // a trava serializa quem edita palavras diferentes da mesma edição ao mesmo tempo
            $edicao = DB::transaction(function () use ($edicao, $palavra, $dados) {
                $edicao = Edicao::lockForUpdate()->findOrFail($edicao->id);
                $h = $edicao->hiperedicao();
                $h->atualizarPalavra($palavra, $dados);
                $edicao->xml = $h->xml();
                $edicao->save();

                return $edicao;
            });
        } catch (XmlInvalido $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $camada = array_key_exists($dados['camada'] ?? '', config('map.camadas')) ? $dados['camada'] : 'diplomatica';

        return ['paginas' => $edicao->hiperedicao()->paginas($camada), 'palavra' => Str::limit($palavra, 50)];
    }
}
