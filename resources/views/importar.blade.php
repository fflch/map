@extends('layouts.app')
@section('title', 'Carregar XML')
@section('content')
<header class="faixa"><div class="container"><h1 class="mb-0">Carregar XML</h1><p class="sub mb-0"><a href="{{ route('xml.index') }}">Ver todos os XML</a></p></div></header>
<div class="container py-4">
  @foreach (session('relatorios', []) as $nome => $r)
    <div class="alert {{ isset($r['erro']) ? 'alert-danger' : 'alert-success' }}">
      <strong>{{ $nome }}</strong>:
      @if (isset($r['erro'])) não foi importado. {{ $r['erro'] }}
      @else
        {{ count($r['criados']) }} {{ count($r['criados']) === 1 ? 'ficha criada' : 'fichas criadas' }}, {{ count($r['atualizados']) }} {{ count($r['atualizados']) === 1 ? 'atualizada' : 'atualizadas' }}, {{ $r['iguais'] }} sem mudança.
        @foreach (array_slice([...$r['criados'], ...$r['atualizados']], 0, 60) as $c)<a class="me-1" href="{{ route('catalogo.show', $c) }}">{{ $c }}</a>@endforeach
        @foreach ($r['edicoes'] as $e)<div><a href="{{ route('edicoes.show', $e['id']) }}">{{ $e['titulo'] }}</a> ({{ $e['codigo'] }}): edição {{ $e['nova'] ? 'criada' : ($e['alterada'] ? 'atualizada' : 'sem mudança') }}.</div>@endforeach
        @if ($r['avisos'])<ul class="mb-0 mt-1">@foreach ($r['avisos'] as $a)<li>{{ $a }}</li>@endforeach</ul>@endif
      @endif
    </div>
  @endforeach
  <div class="row g-4">
    <div class="col-lg-7">
      <form method="POST" action="{{ route('importar') }}" enctype="multipart/form-data" class="painel">
        @csrf
        <label class="form-label fw-semibold" for="arquivos">Arquivos XML *</label>
        <input class="form-control mb-4" type="file" id="arquivos" name="arquivos[]" accept=".xml" multiple required>
        <label class="form-label fw-semibold" for="ficha">Ficha de destino</label>
        <select class="form-select" id="ficha" name="ficha"><option value="">Descobrir pelo código do XML ou pelo nome do arquivo</option>
          @foreach ($registros as $r)<option value="{{ $r->codigo }}" @selected(old('ficha') === $r->codigo)>{{ $r->nome }} ({{ $r->codigo }})</option>@endforeach</select>
        <div class="form-text mb-4">Necessária apenas quando o XML do eDictor não diz a que ficha pertence.</div>
        <fieldset class="mb-4"><legend class="fs-6 fw-semibold">Quando a ficha já existe</legend>
          <div class="form-check"><input class="form-check-input" type="radio" name="modo" value="preencher" id="m1" @checked(old('modo', 'preencher') === 'preencher')><label class="form-check-label" for="m1">Atualizar só os campos preenchidos no XML</label></div>
          <div class="form-check"><input class="form-check-input" type="radio" name="modo" value="substituir" id="m2" @checked(old('modo') === 'substituir')><label class="form-check-label" for="m2">Substituir tudo: campo vazio no XML apaga o da ficha</label></div></fieldset>
        <div class="form-check form-switch mb-4"><input class="form-check-input" type="checkbox" name="publicado" value="1" id="pub" @checked(old('publicado'))><label class="form-check-label" for="pub">Fichas novas já ficam visíveis no portal</label></div>
        <button class="btn btn-map">Carregar</button>
      </form>
    </div>
    <div class="col-lg-5">
      <h2 class="h4">O que pode ser enviado</h2>
      <ul>
        <li><strong>Catálogo</strong> (como o MAP.xml): várias fichas de uma vez, dentro de &lt;registros&gt;.</li>
        <li><strong>Documento</strong> (como o 0031.xml): os metadados da ficha e o texto editado no eDictor.</li>
        <li><strong>Só o texto do eDictor</strong>: escolha a ficha, ou comece o nome do arquivo pelo código (0031.xml).</li>
      </ul>
      <p>Código que ainda não existe cria uma ficha nova. A versão anterior de tudo o que muda fica no <a href="{{ route('historico.index') }}">histórico</a>.</p>
      <p>Imagens e outros arquivos são enviados depois, na edição da ficha.</p>
    </div>
  </div>
</div>
@endsection
