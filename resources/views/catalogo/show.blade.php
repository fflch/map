@extends('layouts.app')
@section('title', $registro->nome)
@section('descricao', Str::limit($registro->campo('descricao_conteudo_documento') ?? $registro->nome, 155))
@section('content')
@php($voz = $registro->campo('trecho_voz'))
@php($nomeacao = $registro->campo('trecho_nomeacao'))
@php($destaques = ['nome_modernizado', 'trecho_voz', 'trecho_nomeacao', 'ano_escrita', 'descricao_conteudo_documento', 'edicao_filologica_parcial', 'perfil_documental', 'rede_documental'])
<header class="faixa {{ $registro->classePerfil() }}">
  <div class="container">
    <nav class="d-flex justify-content-between small mb-3 nao-imprimir" aria-label="Fichas vizinhas">
      <a href="{{ route('catalogo.index') }}">Catálogo</a>
      <span>@if ($anterior)<a href="{{ route('catalogo.show', $anterior) }}" title="{{ $anterior->nome }}">← {{ $anterior->codigo }}</a>@endif
        @if ($proxima)<a class="ms-3" href="{{ route('catalogo.show', $proxima) }}" title="{{ $proxima->nome }}">{{ $proxima->codigo }} →</a>@endif</span>
    </nav>
    <div class="row g-4 align-items-end">
      <div class="col-lg-5">
        <h1 class="mb-2">{{ $registro->nome }}</h1>
        <p class="sub mb-0"><span class="bolinha"></span>{{ $registro->perfil ?? 'Perfil não informado' }}@if ($registro->campo('ano_escrita')), {{ $registro->campo('ano_escrita') }}@endif · ficha {{ $registro->codigo }}
          @unless ($registro->publicado)<span class="badge text-bg-warning ms-2">Oculta no portal</span>@endunless</p>
      </div>
      @if ($voz || $nomeacao)
        <div class="col-lg-7">
          <blockquote class="voz" style="border-color: var(--cor)">{{ $registro->campoHtml($voz ? 'trecho_voz' : 'trecho_nomeacao') }}
            @if ($voz && $nomeacao)<footer>{{ $registro->campoHtml('trecho_nomeacao') }}</footer>@endif</blockquote>
        </div>
      @endif
    </div>
  </div>
</header>

<div class="container py-4">
  @auth
    <div class="d-flex flex-wrap gap-2 mb-4 nao-imprimir">
      <a class="btn btn-map" href="{{ route('registros.edit', $registro) }}"><i class="bi bi-pencil"></i> Editar ficha e arquivos</a>
      <a class="btn btn-outline-map" href="{{ route('registros.xml', $registro) }}"><i class="bi bi-code-slash"></i> Editar XML</a>
      <a class="btn btn-outline-map" href="{{ route('historico.index', ['tipo' => 'ficha', 'id' => $registro->id]) }}"><i class="bi bi-clock-history"></i> Histórico</a>
    </div>
  @endauth
  <div class="row g-4">
    @if ($imagem = $registro->imagem())
      <div class="col-md-5 col-lg-4 capa-ficha">
        <a href="{{ $imagem->url() }}"><img src="{{ $imagem->url(1000) }}" alt="Reprodução do documento de {{ $registro->nome }}"></a>
        @if ($registro->campo('creditos_imagem') || $registro->campo('indexador_fonte'))<p class="small mt-2">{{ $registro->campo('indexador_fonte') }}@if ($registro->campo('creditos_imagem'))<br>Imagem: {{ $registro->campo('creditos_imagem') }}@endif</p>@endif
      </div>
    @endif
    <div class="col">
      @if ($registro->campo('descricao_conteudo_documento'))<p class="texto-longo">{{ $registro->campoHtml('descricao_conteudo_documento') }}</p>@endif
      @if ($registro->edicoes->isNotEmpty())
        <h2 class="secao-ficha mt-0">{{ $registro->edicoes->count() === 1 ? 'Edição filológica' : 'Edições filológicas' }}</h2>
        @foreach ($registro->edicoes as $edicao)
          <div class="painel py-3 mb-2">
            <a class="serifa fs-5" href="{{ route('edicoes.show', $edicao) }}">{{ $edicao->titulo }}</a>
            @unless ($edicao->publicada)<span class="badge text-bg-warning">Não publicada</span>@endunless
            <div class="small mt-1">Ler:
              @foreach (array_intersect_key(config('map.camadas'), array_flip($edicao->camadas ?? [])) as $c => $camada)
                <a class="me-2" href="{{ route('edicoes.show', ['edicao' => $edicao, 'camada' => $c]) }}">{{ Str::lower($camada['rotulo']) }}</a>
              @endforeach
              <span class="text-nowrap">({{ number_format($edicao->palavras, 0, ',', '.') }} palavras)</span></div>
            @if ($edicao->creditos)<div class="small mt-1">{{ $edicao->creditos }}</div>@endif
          </div>
        @endforeach
      @endif
      @if ($registro->campo('edicao_filologica_parcial'))
        <h2 class="secao-ficha">Trecho em edição modernizada</h2>
        <p class="texto-longo">{{ $registro->campoHtml('edicao_filologica_parcial') }}</p>
      @endif
      @if ($registro->referencia)<h2 class="secao-ficha">Referência</h2><p>{!! nl2br(e($registro->referencia)) !!}</p>@endif
    </div>
  </div>

  @foreach (config('map.secoes') as $secao => $titulo)
    @continue($secao === 'controle' && ! auth()->check())
    @php($campos = collect(config('map.campos'))->filter(fn ($c, $k) => $c['secao'] === $secao && ! in_array($k, $destaques) && $registro->campo($k)))
    @if ($campos->isNotEmpty())
      <h2 class="secao-ficha">{{ $titulo }}@if ($secao === 'controle') <small class="text-muted fs-6">(só para quem entrou no sistema)</small>@endif</h2>
      <dl class="dados">
        @foreach ($campos as $chave => $campo)
          <div @class(['largo' => mb_strlen($registro->campo($chave)) > 160])><dt>{{ $campo['rotulo'] }}</dt><dd>{{ $registro->campoHtml($chave) }}</dd></div>
        @endforeach
      </dl>
    @endif
  @endforeach
  @if (auth()->check() && $registro->extras)
    <h2 class="secao-ficha">Campos extras do XML</h2>
    <dl class="dados">@foreach ($registro->extras as $extra)<div><dt>{{ $extra['n'] }}</dt><dd>{{ $extra['v'] }}</dd></div>@endforeach</dl>
  @endif

  @if (($rede = $registro->rede())->isNotEmpty())
    <h2 class="secao-ficha">Rede documental</h2>
    <p>@foreach ($rede as $outra)<a class="btn btn-sm btn-outline-map me-1 mb-1" href="{{ route('catalogo.show', $outra) }}">{{ $outra->nome }}</a>@endforeach</p>
  @endif
  @if ($registro->arquivos->isNotEmpty())
    <h2 class="secao-ficha">Arquivos</h2>
    <ul>@foreach ($registro->arquivos as $arquivo)<li><a href="{{ $arquivo->url() }}">{{ $arquivo->legenda ?: $arquivo->nome }}</a> ({{ $arquivo->tamanhoLegivel() }})</li>@endforeach</ul>
  @endif

  <div class="painel mt-4 small">
    <strong>Como citar esta ficha</strong><br>{{ $registro->comoCitar() }}
    <div class="mt-2 nao-imprimir"><a href="{{ route('catalogo.ficha-xml', ['codigo' => $registro->codigo, 'baixar' => 1]) }}"><i class="bi bi-filetype-xml"></i> Baixar a ficha em XML</a></div>
  </div>
</div>
@endsection
