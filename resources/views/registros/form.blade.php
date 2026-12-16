@extends('layouts.app')
@section('title', $registro->exists ? 'Editar '.$registro->nome : 'Nova ficha')
@section('content')
@php($valor = fn ($chave) => old("campos.$chave", $registro->metadados[$chave] ?? ''))
<header class="faixa"><div class="container"><h1 class="mb-0">{{ $registro->exists ? $registro->nome : 'Nova ficha' }}</h1>
  @if ($registro->exists)<p class="sub mb-0">Ficha {{ $registro->codigo }}. <a href="{{ route('catalogo.show', $registro) }}">Ver no portal</a></p>@endif</div></header>
<div class="container py-4">
  <form method="POST" action="{{ $registro->exists ? route('registros.update', $registro) : route('registros.store') }}" id="ficha" novalidate>
    @csrf
    @if ($registro->exists) @method('PUT')<input type="hidden" name="versao_lida" value="{{ $registro->updated_at?->toJSON() }}">@endif
    @if (old('forcar'))<input type="hidden" name="forcar" value="1">@endif
    <div class="painel row g-3 mx-0">
      <div class="col-md-3"><label class="form-label fw-semibold" for="codigo">Código M.A.P. *</label>
        <input class="form-control @error('codigo') is-invalid @enderror" id="codigo" name="codigo" value="{{ old('codigo', $registro->codigo) }}" required>
        <div class="form-text">Identifica a ficha no XML e no endereço.</div></div>
      <div class="col-md-5"><label class="form-label fw-semibold" for="chamada">Frase no mosaico do portal</label>
        <textarea class="form-control" id="chamada" name="chamada" rows="2">{{ old('chamada', $registro->chamada) }}</textarea>
        <div class="form-text">Em branco, usa o trecho de nomeação (se for curto) ou o nome.</div></div>
      <div class="col-md-4"><label class="form-label fw-semibold" for="referencia">Referência bibliográfica</label>
        <textarea class="form-control" id="referencia" name="referencia" rows="2">{{ old('referencia', $registro->referencia) }}</textarea></div>
      <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" role="switch" id="publicado" name="publicado" value="1" @checked(old('_token') ? old('publicado') : $registro->publicado)>
        <label class="form-check-label fw-semibold" for="publicado">Visível no portal</label></div></div>
    </div>

    <ul class="nav nav-pills mb-3 gap-1" role="tablist">
      @foreach (config('map.secoes') as $secao => $titulo)
        <li class="nav-item" role="presentation"><button type="button" @class(['nav-link', 'active' => $loop->first]) data-bs-toggle="pill" data-bs-target="#s-{{ $secao }}" role="tab">{{ $titulo }}</button></li>
      @endforeach
    </ul>
    <div class="tab-content painel">
      @foreach (config('map.secoes') as $secao => $titulo)
        <div @class(['tab-pane', 'show active' => $loop->first]) id="s-{{ $secao }}" role="tabpanel">
          <div class="row g-4">
            @foreach (array_filter(config('map.campos'), fn ($c) => $c['secao'] === $secao) as $chave => $campo)
              @php($tipo = $campo['tipo'] ?? 'texto')
              <div class="{{ $tipo === 'longo' ? 'col-12' : 'col-md-6' }}">
                <label class="form-label fw-semibold mb-1" for="c-{{ $chave }}">{{ $campo['rotulo'] }}@if ($chave === 'nome_modernizado') *@endif</label>
                @if ($tipo === 'longo')
                  <textarea class="form-control" id="c-{{ $chave }}" name="campos[{{ $chave }}]" rows="{{ min(12, max(3, (int) ceil(mb_strlen($valor($chave)) / 110))) }}">{{ $valor($chave) }}</textarea>
                @elseif ($tipo === 'opcao')
                  <select class="form-select" id="c-{{ $chave }}" name="campos[{{ $chave }}]"><option value="">Não informado</option>
                    @foreach (array_unique(array_filter([...$campo['opcoes'], $valor($chave)])) as $o)<option @selected($valor($chave) === $o)>{{ $o }}</option>@endforeach</select>
                @else
                  <input class="form-control @error("campos.$chave") is-invalid @enderror" id="c-{{ $chave }}" name="campos[{{ $chave }}]" value="{{ $valor($chave) }}" @if ($tipo === 'lista') list="l-{{ $chave }}" @endif @if ($tipo === 'numero') inputmode="numeric" @endif>
                  @if ($tipo === 'lista')<datalist id="l-{{ $chave }}">@foreach ($sugestoes[$chave] ?? [] as $s)<option value="{{ $s }}">@endforeach</datalist>@endif
                @endif
                @if (! empty($campo['ajuda']) || ! empty($campo['exemplo']))<div class="form-text">{{ $campo['ajuda'] ?? '' }} @if (! empty($campo['exemplo']))Ex.: <em>{{ $campo['exemplo'] }}</em>@endif</div>@endif
              </div>
            @endforeach
            @if ($secao === 'controle')
              <div class="col-12"><strong>Campos extras do XML</strong><div class="form-text mb-2">Pares nome/valor fora do padrão M.A.P.; são exportados junto com a ficha.</div>
                @foreach (array_merge(old('extras', $registro->extras ?? []), [['n' => '', 'v' => '']]) as $i => $extra)
                  <div class="input-group mb-2"><input class="form-control" style="max-width: 15rem" name="extras[{{ $i }}][n]" value="{{ $extra['n'] ?? '' }}" placeholder="nome" aria-label="Nome do campo extra"><input class="form-control" name="extras[{{ $i }}][v]" value="{{ $extra['v'] ?? '' }}" placeholder="valor" aria-label="Valor do campo extra"></div>
                @endforeach</div>
            @endif
          </div>
        </div>
      @endforeach
    </div>
    <div class="d-flex gap-2 sticky-bottom bg-white border p-3 mb-4"><button class="btn btn-map">Salvar ficha</button><a class="btn btn-outline-secondary" href="{{ $registro->exists ? route('catalogo.show', $registro) : route('catalogo.index') }}">Cancelar</a></div>
  </form>

  @if ($registro->exists)
    <h2 id="edicoes">Edições (texto em XML)</h2>
    <div class="painel">
      @foreach ($registro->edicoes as $edicao)
        <div class="d-flex flex-wrap gap-3 border-bottom pb-2 mb-2"><a class="me-auto" href="{{ route('edicoes.show', $edicao) }}">{{ $edicao->titulo }}</a>
          <a href="{{ route('edicoes.edit', $edicao) }}">Dados e fac-símiles</a><a href="{{ route('edicoes.xml', $edicao) }}">XML</a></div>
      @endforeach
      <form method="POST" action="{{ route('edicoes.store', $registro) }}" enctype="multipart/form-data" class="row g-2 align-items-end">
        @csrf
        <div class="col-md-5"><label class="form-label" for="xml">XML do eDictor para nova edição</label><input class="form-control" type="file" id="xml" name="xml" accept=".xml" required></div>
        <div class="col-md-5"><label class="form-label" for="titulo">Título (opcional)</label><input class="form-control" id="titulo" name="titulo" placeholder="Ex.: Carta 2"></div>
        <div class="col-md-2"><button class="btn btn-outline-map w-100">Enviar XML</button></div>
        <div class="form-text">Se o XML trouxer os metadados M.A.P., eles também completam esta ficha.</div>
      </form>
    </div>
    <h2 id="arquivos">Capa e arquivos</h2>
    <div class="painel">
      @include('partials.arquivos', ['arquivos' => $registro->arquivos->whereIn('tipo', ['capa', 'documento'])->sortBy('tipo'), 'campo' => null])
      <form method="POST" action="{{ route('arquivos.store') }}" enctype="multipart/form-data" class="row g-2 align-items-end mt-2">
        @csrf<input type="hidden" name="registro_id" value="{{ $registro->id }}">
        <div class="col-md-5"><label class="form-label" for="arquivos-f">Arquivos</label><input class="form-control" type="file" id="arquivos-f" name="arquivos[]" multiple required></div>
        <div class="col-md-3"><label class="form-label" for="tipo">Usar como</label><select class="form-select" id="tipo" name="tipo"><option value="capa">Imagem de capa</option><option value="documento">Documento / anexo</option></select></div>
        <div class="col-md-2"><label class="form-label" for="legenda">Legenda</label><input class="form-control" id="legenda" name="legenda"></div>
        <div class="col-md-2"><button class="btn btn-outline-map w-100">Enviar</button></div>
        <div class="form-text">A capa mostrada é a mais recente. Anexos aparecem na ficha pública. Fac-símiles das páginas são enviados em cada edição.</div>
      </form>
    </div>
    <form method="POST" action="{{ route('registros.destroy', $registro) }}" data-confirmar="Mandar a ficha {{ $registro->codigo }} para a lixeira?">@csrf @method('DELETE')<button class="btn btn-outline-danger">Mandar ficha para a lixeira</button></form>
  @endif
</div>
@endsection
@section('scripts')
<script>
  let alterado = false;
  const ficha = document.getElementById('ficha');
  ficha.addEventListener('input', () => alterado = true);
  ficha.addEventListener('submit', () => alterado = false);
  addEventListener('beforeunload', e => { if (alterado) e.preventDefault(); });
</script>
@endsection
