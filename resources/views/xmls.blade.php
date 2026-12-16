@extends('layouts.app')
@section('title', 'XML')
@section('content')
<header class="faixa">
  <div class="container">
    <h1>XML</h1>
    <p class="sub">Cada linha é um arquivo XML. As páginas do portal, do catálogo e das edições são geradas a partir deles.</p>
    @auth
      <a class="btn btn-light me-2" href="{{ route('importar') }}"><i class="bi bi-upload"></i> Carregar XML</a>
      <a class="btn btn-outline-light me-2" href="{{ route('registros.create') }}"><i class="bi bi-plus-lg"></i> Criar ficha sem arquivo</a>
    @else
      <a class="btn btn-light me-2" href="{{ route('login') }}">Entre com a senha única para carregar e editar</a>
    @endauth
    <a class="btn btn-outline-light" href="{{ route('catalogo.xml', ['baixar' => 1]) }}"><i class="bi bi-download"></i> Baixar o catálogo inteiro (MAP.xml)</a>
  </div>
</header>
<div class="container py-4">
  <form class="row g-2 mb-3">
    <div class="col-sm-5"><input class="form-control" type="search" name="q" value="{{ request('q') }}" placeholder="Nome, código ou palavra do texto" aria-label="Buscar XML"></div>
    <div class="col-sm-4"><select class="form-select" name="mostrar" aria-label="Mostrar" onchange="this.form.submit()"><option value="">Todos os XML</option><option value="texto" @selected(request('mostrar') === 'texto')>Com texto editado (hiperedição)</option><option value="ficha" @selected(request('mostrar') === 'ficha')>Só com a ficha (metadados)</option></select></div>
    <div class="col-auto"><button class="btn btn-map">Buscar</button></div>
  </form>
  <div class="painel table-responsive p-0"><table class="table table-hover align-middle mb-0">
    <thead><tr><th>Arquivo</th><th>Documento</th><th>Ver em HTML</th><th>XML</th>@auth<th>Editar</th>@endauth</tr></thead>
    <tbody>
      @forelse ($registros as $registro)
        @forelse ($registro->edicoes as $edicao)
          <tr>
            <td class="text-nowrap"><i class="bi bi-filetype-xml"></i> {{ $registro->codigo }}{{ $registro->edicoes->count() > 1 ? '-'.$edicao->ordem : '' }}.xml</td>
            <td><a href="{{ route('catalogo.show', $registro) }}">{{ $registro->nome }}</a><div class="small text-muted">{{ $edicao->titulo }}, {{ number_format($edicao->palavras, 0, ',', '.') }} palavras @unless ($registro->publicado && $edicao->publicada)<span class="badge text-bg-warning">Oculta</span>@endunless</div></td>
            <td class="small">@foreach (array_intersect_key(config('map.camadas'), array_flip($edicao->camadas ?? [])) as $c => $info)<a class="me-2 d-inline-block" href="{{ route('edicoes.show', ['edicao' => $edicao, 'camada' => $c]) }}">{{ $info['rotulo'] }}</a>@endforeach</td>
            <td class="small text-nowrap"><a href="{{ route('edicoes.baixar', [$edicao, 'xml']) }}" target="_blank">Ver</a> · <a href="{{ route('edicoes.baixar', ['edicao' => $edicao, 'formato' => 'xml', 'baixar' => 1]) }}">Baixar</a></td>
            @auth<td class="small"><a class="me-2 d-inline-block" href="{{ route('registros.edit', $registro) }}">Campos da ficha</a><a class="me-2 d-inline-block" href="{{ route('edicoes.show', ['edicao' => $edicao, 'editar' => 1]) }}">Palavras</a><a class="me-2 d-inline-block" href="{{ route('edicoes.xml', $edicao) }}">Código XML</a><a class="d-inline-block" href="{{ route('edicoes.edit', $edicao) }}">Fac-símiles</a></td>@endauth
          </tr>
        @empty
          <tr>
            <td class="text-nowrap"><i class="bi bi-filetype-xml"></i> {{ $registro->codigo }}.xml</td>
            <td><a href="{{ route('catalogo.show', $registro) }}">{{ $registro->nome }}</a><div class="small text-muted">Só a ficha, sem texto editado @unless ($registro->publicado)<span class="badge text-bg-warning">Oculta</span>@endunless</div></td>
            <td class="small"><a href="{{ route('catalogo.show', $registro) }}">Ficha</a></td>
            <td class="small text-nowrap"><a href="{{ route('catalogo.ficha-xml', $registro->codigo) }}" target="_blank">Ver</a> · <a href="{{ route('catalogo.ficha-xml', ['codigo' => $registro->codigo, 'baixar' => 1]) }}">Baixar</a></td>
            @auth<td class="small"><a class="me-2 d-inline-block" href="{{ route('registros.edit', $registro) }}">Campos da ficha</a><a class="me-2 d-inline-block" href="{{ route('registros.xml', $registro) }}">Código XML</a><a class="d-inline-block" href="{{ route('registros.edit', $registro) }}#edicoes">Enviar texto</a></td>@endauth
          </tr>
        @endforelse
      @empty
        <tr><td colspan="5">Nenhum XML encontrado.</td></tr>
      @endforelse
    </tbody>
  </table></div>
  {{ $registros->onEachSide(1)->links() }}
</div>
@endsection
