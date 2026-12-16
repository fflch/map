@extends('layouts.app')
@section('content')
<header class="capa">
  <div class="container">
    <h1>Mulheres na<br>América Portuguesa</h1>
    <p class="lead my-4">Catálogo e edições digitais de documentos escritos por mulheres, ou que relatam a sua fala, entre 1500 e 1822, no espaço atlântico português.</p>
    <a class="btn btn-light btn-lg me-2 mb-2" href="{{ route('mosaico') }}">Conheça as catalogadas</a>
    <a class="btn btn-outline-light btn-lg mb-2" href="{{ route('catalogo.index') }}">Pesquisar no catálogo</a>
  </div>
</header>

<section class="container py-5">
  <div class="row gy-5 gx-lg-5">
    <div class="col-lg-7 texto-longo">
      <p>M.A.P. é um projeto conduzido por pesquisadoras do Grupo de Pesquisas Humanidades Digitais da Universidade de São Paulo, abrigado no Núcleo de Apoio à Pesquisa em Etimologia e História da Língua Portuguesa (NEHiLP) e ligado ao Laboratório Virtual de Humanidades Digitais (LaViHD).</p>
      <p>O projeto reúne fontes documentais para os estudos filológicos e para a história das mulheres no Brasil: cartas, petições, denúncias e processos, transcritos em camadas que vão da letra do manuscrito à ortografia de hoje.</p>
      @if ($sobre = $menuPaginas->firstWhere('slug', 'projeto'))<p><a href="{{ route('paginas.show', $sobre) }}">Leia o projeto completo</a></p>@endif
    </div>
    <div class="col-lg-5">
      <div class="row g-4">
        <div class="col-6"><div class="numero"><strong>{{ $fichas }}</strong> mulheres catalogadas</div></div>
        <div class="col-6"><div class="numero" style="--cor: var(--teal)"><strong>{{ $edicoes }}</strong> edições filológicas</div></div>
        <div class="col-6"><div class="numero" style="--cor: var(--amarelo)"><strong>{{ number_format($palavras, 0, ',', '.') }}</strong> palavras editadas</div></div>
        @if ($anos->de)<div class="col-6"><div class="numero" style="--cor: var(--roxo)"><strong>{{ $anos->de }}–{{ $anos->ate }}</strong> datas dos documentos</div></div>@endif
      </div>
    </div>
  </div>
</section>

@if ($nomes->isNotEmpty())
<section class="nuvem" aria-label="Nomes mais frequentes no catálogo">
  <div class="container">
    @foreach ($nomes as $nome => $vezes)
      <a href="{{ route('catalogo.index', ['q' => $nome]) }}" style="font-size: {{ round(1 + min(sqrt($vezes), 5) * .75, 2) }}rem; opacity: {{ min(1, .6 + $vezes * .05) }}" title="{{ $vezes }} {{ $vezes > 1 ? 'catalogadas' : 'catalogada' }}">{{ $nome }}</a>
    @endforeach
  </div>
</section>
@endif

@if ($destaque->isNotEmpty())
<section class="container py-5">
  <h2 class="mb-4">Documentos para ler</h2>
  <div class="cartoes">@each('partials.cartao', $destaque, 'registro')</div>
</section>
@endif
@endsection
