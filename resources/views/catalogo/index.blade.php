@extends('layouts.app')
@section('title', 'Catálogo')
@section('content')
<header class="faixa">
  <div class="container">
    <h1>Catálogo</h1>
    <form class="row g-2 mt-2" id="busca" data-bs-theme="dark">
      <div class="col-lg-4"><label class="form-label small mb-1" for="q">Busca na ficha e no texto das edições</label>
        <input class="form-control" type="search" id="q" name="q" value="{{ request('q') }}"></div>
      @foreach (['perfil' => ['Perfil', $perfis], 'tipo' => ['Tipo de documento', $tipos], 'arquivo' => ['Arquivo de guarda', $arquivos]] as $campo => [$rotulo, $valores])
        <div class="col-sm-6 col-lg"><label class="form-label small mb-1" for="{{ $campo }}">{{ $rotulo }}</label>
          <select class="form-select" id="{{ $campo }}" name="{{ $campo }}"><option value="">Todos</option>
            @foreach ($valores as $v)<option @selected(request($campo) === $v)>{{ $v }}</option>@endforeach
          </select></div>
      @endforeach
      <div class="col-12 d-flex flex-wrap gap-3 align-items-end">
        <div><label class="form-label small mb-1" for="de">De (ano)</label><input class="form-control" style="width: 6.5rem" type="number" min="1300" max="1999" id="de" name="de" value="{{ request('de') }}"></div>
        <div><label class="form-label small mb-1" for="ate">Até (ano)</label><input class="form-control" style="width: 6.5rem" type="number" min="1300" max="1999" id="ate" name="ate" value="{{ request('ate') }}"></div>
        <div><label class="form-label small mb-1" for="ordem">Ordem</label><select class="form-select" id="ordem" name="ordem">@foreach ($ordens as $v => $r)<option value="{{ $v }}" @selected(request('ordem', 'nome') === $v)>{{ $r }}</option>@endforeach</select></div>
        <div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="edicao" value="1" id="edicao" @checked(request('edicao'))><label class="form-check-label" for="edicao">Só com edição filológica</label></div>
        @if (request('situacao'))<input type="hidden" name="situacao" value="ocultas">@endif
        <button class="btn btn-light">Buscar</button>
        @if (request()->except('page'))<a class="btn btn-link px-0" href="{{ route('catalogo.index') }}">Limpar</a>@endif
      </div>
    </form>
  </div>
</header>
<div class="container py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <strong>{{ $registros->total() }} {{ $registros->total() === 1 ? 'ficha' : 'fichas' }}{{ request('situacao') ? ' ocultas no portal' : '' }}</strong>
    <div>
      @auth<a class="btn btn-sm btn-map" href="{{ route('registros.create') }}"><i class="bi bi-plus-lg"></i> Nova ficha</a>
        <a class="btn btn-sm btn-outline-map" href="{{ route('importar') }}">Carregar XML</a>@endauth
      <a class="btn btn-sm btn-outline-map" href="{{ route('catalogo.xml', ['baixar' => 1]) }}"><i class="bi bi-filetype-xml"></i> Catálogo completo em XML</a>
    </div>
  </div>
  @if ($registros->isEmpty())
    <p class="texto-longo">Nenhuma ficha encontrada. Tente menos palavras ou <a href="{{ route('catalogo.index') }}">veja o catálogo inteiro</a>.</p>
  @endif
  <div class="cartoes mb-4">@each('partials.cartao', $registros, 'registro')</div>
  {{ $registros->onEachSide(1)->links() }}
</div>
@endsection
@section('scripts')
<script>
  // links antigos: /MAP/Catalogo.html#0031
  const antigo = decodeURIComponent(location.hash).match(/^#\[?(\d{4})/);
  if (antigo) location.replace(@json(url('/catalogo')) + '/' + antigo[1]);
</script>
@endsection
