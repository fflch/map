<?php

namespace App\Http\Controllers;

use App\Models\Arquivo;
use App\Models\Edicao;
use App\Models\Registro;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ArquivoController extends Controller
{
    /** Só estes abrem no navegador; o resto é sempre baixado (um HTML ou SVG enviado não pode rodar no site). */
    private const NO_NAVEGADOR = ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'application/pdf'];

    public function show(Request $request, Arquivo $arquivo)
    {
        // só arquivos da parte pública; os de ficha ou edição oculta exigem login
        if (! auth()->check()) {
            abort_if($arquivo->registro_id && ! Registro::visivel()->whereKey($arquivo->registro_id)->exists(), 404);
            abort_if($arquivo->edicao_id && ! Edicao::visivel()->whereKey($arquivo->edicao_id)->exists(), 404);
        }
        abort_unless(Storage::exists($arquivo->caminho), 404);

        $largura = (int) $request->query('l');
        if (in_array($largura, Arquivo::LARGURAS) && $arquivo->ehImagem() && $this->reduzir($arquivo, $largura)) {
            $caminho = $arquivo->caminhoReduzido($largura);
            $mime = 'image/jpeg';
        }
        $mime ??= $arquivo->mime;

        return Storage::response($caminho ?? $arquivo->caminho, $arquivo->nome, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => ($arquivo->registro && ! $arquivo->registro->publicado ? 'private' : 'public').', max-age=86400',
        ], in_array($mime, self::NO_NAVEGADOR) ? 'inline' : 'attachment');
    }

    /** Gera a versão menor na primeira visita. Falhou (imagem corrompida ou enorme)? Serve a original. */
    private function reduzir(Arquivo $arquivo, int $largura): bool
    {
        $destino = $arquivo->caminhoReduzido($largura);
        if (Storage::exists($destino)) {
            return true;
        }
        $conteudo = Storage::get($arquivo->caminho);
        [$w, $h] = @getimagesizefromstring($conteudo) ?: [0, 0];
        if ($w <= $largura || $w * $h > 80_000_000) {
            return false;
        }
        ini_set('memory_limit', '768M');
        if (! $imagem = @imagecreatefromstring($conteudo)) {
            return false;
        }
        $menor = imagecreatetruecolor($largura, (int) round($h * $largura / $w));
        imagefill($menor, 0, 0, imagecolorallocate($menor, 255, 255, 255));
        imagecopyresampled($menor, $imagem, 0, 0, 0, 0, $largura, imagesy($menor), $w, $h);
        ob_start();
        imagejpeg($menor, null, 82);

        return Storage::put($destino, ob_get_clean());
    }

    public function index(Request $request)
    {
        $pastas = Arquivo::whereNull('registro_id')->selectRaw('pasta, count(*) as total')->groupBy('pasta')->orderBy('pasta')->pluck('total', 'pasta');
        $pasta = $request->query('pasta');

        return view('biblioteca', [
            'pastas' => $pastas,
            'pasta' => $pasta,
            'arquivos' => $this->daBiblioteca($request)->paginate(48)->withQueryString(),
        ]);
    }

    private function daBiblioteca(Request $request)
    {
        $filtros = $request->validate(['q' => 'nullable|string|max:200', 'pasta' => 'nullable|string|max:100']);
        $termo = '%'.addcslashes($filtros['q'] ?? '', '%_\\').'%';

        return Arquivo::whereNull('registro_id')
            ->when($filtros['pasta'] ?? null, fn ($q, $p) => $q->where('pasta', $p))
            ->when($filtros['q'] ?? null, fn ($q) => $q->where(fn ($w) => $w->where('nome', 'like', $termo)->orWhere('legenda', 'like', $termo)))
            ->latest('id');
    }

    /** A biblioteca em JSON, para o seletor do editor de páginas. */
    public function lista(Request $request)
    {
        $request->validate(['ids' => 'nullable|array|max:500', 'ids.*' => 'integer', 'imagens' => 'nullable|boolean']);
        // "ids": os arquivos já usados na página, que podem ser também de uma ficha
        $consulta = $request->has('ids') ? Arquivo::whereIn('id', $request->query('ids'))->latest('id') : $this->daBiblioteca($request);
        $arquivos = $consulta->when($request->boolean('imagens'), fn ($q) => $q->where('mime', 'like', 'image/%')->where('mime', '!=', 'image/tiff'))->paginate(48);

        return [
            'arquivos' => $arquivos->getCollection()->map($this->paraJson(...)),
            'total' => $arquivos->total(),
            'proxima' => $arquivos->hasMorePages() ? $arquivos->currentPage() + 1 : null,
            'pastas' => Arquivo::whereNull('registro_id')->whereNotNull('pasta')->distinct()->orderBy('pasta')->pluck('pasta'),
        ];
    }

    private function paraJson(Arquivo $arquivo): array
    {
        return [
            'id' => $arquivo->id, 'nome' => $arquivo->nome, 'legenda' => $arquivo->legenda, 'pasta' => $arquivo->pasta,
            'tamanho' => $arquivo->tamanhoLegivel(), 'imagem' => $arquivo->ehImagem(), 'url' => $arquivo->url(),
            'miniatura' => $arquivo->ehImagem() ? $arquivo->url(400) : null,
        ];
    }

    /** Upload de capa, fac-símiles, anexos da ficha ou arquivos da biblioteca. */
    public function store(Request $request)
    {
        $dados = $request->validate([
            'arquivos' => 'required|array|max:200',
            'arquivos.*' => 'file|max:'.config('map.upload.maximo_kb'),
            'tipo' => ['required', Rule::in(array_keys(Arquivo::TIPOS))],
            'registro_id' => 'nullable|required_if:tipo,capa|exists:registros,id',
            'edicao_id' => 'nullable|required_if:tipo,facsimile|exists:edicoes,id',
            'pasta' => 'nullable|string|max:100',
            'legenda' => 'nullable|string|max:255',
        ], ['arquivos.*.uploaded' => 'O envio falhou: o arquivo pode ser maior do que o servidor aceita.']);

        $imagem = $dados['tipo'] !== 'documento';
        foreach ($request->file('arquivos') as $arquivo) {
            $this->conferirExtensao($arquivo, $imagem ? ['jpg', 'jpeg', 'jfif', 'png', 'gif', 'webp'] : config('map.upload.extensoes'), 'arquivos');
            if ($imagem && ! @getimagesize($arquivo->getRealPath())) {
                return back()->withErrors(['arquivos' => $arquivo->getClientOriginalName().' não é uma imagem válida.']);
            }
        }

        $edicao = isset($dados['edicao_id']) ? Edicao::findOrFail($dados['edicao_id']) : null;
        $registroId = $edicao?->registro_id ?? $dados['registro_id'] ?? null;
        $pagina = (int) $edicao?->facsimiles()->max('pagina');
        // "img2" antes de "img10", para que as páginas entrem na ordem
        $arquivos = collect($request->file('arquivos'))->sortBy(fn ($a) => $a->getClientOriginalName(), SORT_NATURAL);
        $enviados = [];
        foreach ($arquivos as $arquivo) {
            $enviados[] = Arquivo::guardar($arquivo->getRealPath(), $arquivo->getClientOriginalName(), [
                'registro_id' => $registroId,
                'edicao_id' => $edicao?->id,
                'tipo' => $dados['tipo'],
                'pagina' => $dados['tipo'] === 'facsimile' ? ++$pagina : null,
                'pasta' => $registroId ? null : ($dados['pasta'] ?? null ?: 'Geral'),
                'legenda' => $dados['legenda'] ?? null,
            ]);
        }

        if ($request->expectsJson()) {
            return ['arquivos' => array_map($this->paraJson(...), $enviados)];
        }

        return back()->with('ok', $arquivos->count() === 1 ? 'Arquivo enviado.' : $arquivos->count().' arquivos enviados.');
    }

    public function update(Request $request, Arquivo $arquivo)
    {
        $dados = $request->validate([
            'pagina' => 'nullable|integer|min:1|max:9999',
            'legenda' => 'nullable|string|max:255',
            'pasta' => 'nullable|string|max:100',
        ]);
        $arquivo->update(array_filter($dados, fn ($v, $k) => $k === 'legenda' || $v !== null, ARRAY_FILTER_USE_BOTH));

        return back()->with('ok', 'Arquivo atualizado.');
    }

    public function destroy(Arquivo $arquivo)
    {
        $arquivo->delete();

        return back()->with('ok', "Arquivo {$arquivo->nome} excluído.");
    }
}
