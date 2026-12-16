@extends('layouts.app')
@section('title', $edicao->titulo.' – '.$registro->nome)
@section('content')
<header class="faixa {{ $registro->classePerfil() }}">
  <div class="container">
    <p class="small mb-2"><a href="{{ route('catalogo.show', $registro) }}">← {{ $registro->nome }}, ficha {{ $registro->codigo }}</a></p>
    <h1 class="mb-2">{{ $edicao->titulo }}</h1>
    @if ($edicao->creditos)<p class="sub mb-1">{!! nl2br(e($edicao->creditos)) !!}</p>@endif
    @unless ($edicao->publicada)<span class="badge text-bg-warning">Não publicada: só aparece para quem entrou no sistema</span>@endunless
    @if ($irmas->count() > 1)
      <select class="form-select form-select-sm mt-2 w-auto mw-100" aria-label="Outras edições desta ficha" onchange="location = this.value">
        @foreach ($irmas as $irma)<option value="{{ route('edicoes.show', $irma) }}" @selected($irma->id === $edicao->id)>{{ $irma->titulo }}</option>@endforeach
      </select>
    @endif
  </div>
</header>

<div class="barra-edicao">
  <div class="container py-2 d-flex flex-wrap gap-2 align-items-center">
    <div class="btn-group btn-group-sm flex-wrap" role="group" aria-label="Camada de leitura">
      @foreach ($camadas as $c => $info)
        <a href="{{ route('edicoes.show', ['edicao' => $edicao, 'camada' => $c]) }}" @class(['btn', 'btn-dark' => $c === $camada, 'btn-outline-dark' => $c !== $camada]) title="{{ $info['descricao'] }}" @if ($c === $camada) aria-current="page" @endif>{{ $info['rotulo'] }}</a>
      @endforeach
    </div>
    <div class="form-check form-switch mb-0 ms-2"><input class="form-check-input" type="checkbox" id="ver-descritores"><label class="form-check-label small" for="ver-descritores">Descritores</label></div>
    <div class="form-check form-switch mb-0"><input class="form-check-input" type="checkbox" id="ver-marcas" checked><label class="form-check-label small" for="ver-marcas">Destacar editadas</label></div>
    @auth<div class="form-check form-switch mb-0"><input class="form-check-input" type="checkbox" id="modo-edicao" @checked(request('editar'))><label class="form-check-label small fw-semibold" for="modo-edicao">Editar palavras</label></div>@endauth
    <div class="ms-auto d-flex gap-2">
      <div class="dropdown"><button class="btn btn-sm btn-outline-map dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">Baixar</button>
        <ul class="dropdown-menu dropdown-menu-end">
          <li><a class="dropdown-item" href="{{ route('edicoes.baixar', ['edicao' => $edicao, 'formato' => 'xml', 'baixar' => 1]) }}">XML completo</a></li>
          @foreach ($camadas as $info)<li><a class="dropdown-item" href="{{ route('edicoes.baixar', [$edicao, $info['sufixo']]) }}">Texto: {{ Str::lower($info['rotulo']) }}</a></li>@endforeach
          @if ($edicao->hiperedicao()->temMorfologia())<li><a class="dropdown-item" href="{{ route('edicoes.baixar', [$edicao, 'anotado']) }}">Texto com anotação morfossintática</a></li>@endif
        </ul></div>
      @auth<div class="dropdown"><button class="btn btn-sm btn-map dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">Editar</button>
        <ul class="dropdown-menu dropdown-menu-end">
          <li><a class="dropdown-item" href="{{ route('edicoes.edit', $edicao) }}">Título, créditos e fac-símiles</a></li>
          <li><a class="dropdown-item" href="{{ route('edicoes.xml', $edicao) }}">Editar XML (visual ou código)</a></li>
          <li><a class="dropdown-item" href="{{ route('historico.index', ['tipo' => 'edicao', 'id' => $edicao->id]) }}">Histórico</a></li>
        </ul></div>@endauth
    </div>
  </div>
</div>

<div @class(['container', 'editando' => auth()->check() && request('editar')]) id="texto">
  <p class="small text-muted mt-3 mb-0">{{ $camadas[$camada]['descricao'] }} Passe o mouse (ou toque) nas palavras coloridas para ver a forma original e as intervenções.</p>
  @php($total = max(count($paginas), (int) $facsimiles->keys()->max()))
  @for ($p = 1; $p <= $total; $p++)
    @php($imagem = $facsimiles->get($p))
    <section @class(['pagina', 'sem-imagem' => ! $imagem]) id="p{{ $p }}" aria-label="Página {{ $p }}">
      @if ($imagem)
        <div class="facsimile"><a href="{{ $imagem->url() }}" target="_blank" title="Abrir em tamanho real"><img src="{{ $imagem->url(1000) }}" alt="Fac-símile da página {{ $p }}" loading="lazy"></a></div>
      @endif
      <div class="folha"><span class="num">{{ $p }}</span><div data-pagina="{{ $p }}">{!! $paginas[$p] ?? '' !!}</div></div>
    </section>
  @endfor
  <div class="painel my-4 small"><strong>Como citar</strong><br>{{ $registro->comoCitar() }}</div>
</div>

@auth
<div class="offcanvas offcanvas-end" tabindex="-1" id="editor" data-bs-scroll="true" data-bs-backdrop="false" aria-labelledby="editor-titulo" style="--bs-offcanvas-width: 430px">
  <div class="offcanvas-header"><h2 class="offcanvas-title h4" id="editor-titulo">Palavra</h2><button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Fechar"></button></div>
  <form class="offcanvas-body" id="form-palavra">
    <div id="erro-palavra" class="alert alert-danger" role="alert" hidden></div>
    <label class="form-label fw-semibold" for="p-original">Original (diplomática)</label>
    <input class="form-control serifa fs-5" id="p-original" autocomplete="off" spellcheck="false">
    <div class="form-text" id="p-quebras" hidden>{1}, {2}… são as quebras de linha ou página dentro da palavra: mantenha-as, no lugar certo.</div>
    <div class="d-flex justify-content-between align-items-center mt-4 mb-2"><strong>Edições</strong><button type="button" class="btn btn-sm btn-outline-map" id="nova-edicao"><i class="bi bi-plus-lg"></i> Edição</button></div>
    <div id="p-edicoes"></div>
    <label class="form-label fw-semibold mt-4" for="p-descritor">Descritor paleográfico</label>
    <input class="form-control" id="p-descritor" list="descritores" autocomplete="off">
    <div class="d-flex justify-content-between align-items-center mt-4 mb-2"><strong>Morfologia</strong><button type="button" class="btn btn-sm btn-outline-map" id="nova-morfologia"><i class="bi bi-plus-lg"></i> Etiqueta</button></div>
    <div id="p-morfologia"></div>
    <div class="d-flex gap-2 mt-4"><button class="btn btn-map">Salvar</button><button type="button" class="btn btn-outline-secondary" id="proxima">Próxima palavra</button></div>
    <p class="form-text mt-3">Para juntar, dividir, incluir ou apagar palavras, use o <a href="{{ route('edicoes.xml', $edicao) }}">editor visual do XML</a>.</p>
  </form>
</div>
<datalist id="descritores">@foreach ($edicao->hiperedicao()->descritores() as $d)<option value="{{ $d }}">@endforeach</datalist>
@endauth
@endsection
@section('scripts')
<script>
window.MAP = {
  etiquetas: @json(config('map.etiquetas')),
  palavras: @json(auth()->check() ? url("/edicoes/{$edicao->id}/palavras") : null),
  camada: @json($camada),
};
</script>
<script src="{{ asset('js/edicao.js') }}?v={{ filemtime(public_path('js/edicao.js')) }}"></script>
@endsection
