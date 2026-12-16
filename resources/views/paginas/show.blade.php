@extends('layouts.app')
@section('title', $pagina->titulo)
@section('content')
<header class="faixa"><div class="container"><h1 class="mb-0">{{ $pagina->titulo }}</h1></div></header>
<div class="container py-4">
  @auth<p class="nao-imprimir"><a class="btn btn-sm btn-map" href="{{ route('paginas.edit', $pagina) }}">Editar página</a> <a class="btn btn-sm btn-outline-map" href="{{ route('historico.index', ['tipo' => 'pagina', 'id' => $pagina->id]) }}">Histórico</a></p>@endauth
  <div class="conteudo">{!! $pagina->conteudo !!}</div>
  @if ($colecao)
    <h2 class="mt-4">Cartas da coleção</h2>
    @foreach ($colecao as $registro)
      <h3 class="h5 mt-3"><a href="{{ route('catalogo.show', $registro) }}">{{ $registro->nome }}</a></h3>
      <ul>@foreach ($registro->edicoes as $edicao)<li><a href="{{ route('edicoes.show', $edicao) }}">{{ $edicao->titulo }}</a></li>@endforeach</ul>
    @endforeach
  @endif
</div>
@endsection
