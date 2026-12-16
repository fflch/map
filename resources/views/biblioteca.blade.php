@extends('layouts.app')
@section('title', 'Biblioteca de arquivos')
@section('content')
<header class="faixa"><div class="container"><h1 class="mb-0">Biblioteca de arquivos</h1><p class="sub mb-0">Manuais, relatórios e imagens das páginas. São públicos para quem tiver o link.</p></div></header>
<div class="container py-4">
  <form method="POST" action="{{ route('arquivos.store') }}" enctype="multipart/form-data" class="painel row g-2 align-items-end mx-0">
    @csrf<input type="hidden" name="tipo" value="documento">
    <div class="col-md-5"><label class="form-label" for="arquivos">Enviar arquivos</label><input class="form-control" type="file" id="arquivos" name="arquivos[]" multiple required></div>
    <div class="col-md-3"><label class="form-label" for="pasta">Pasta</label><input class="form-control" id="pasta" name="pasta" list="pastas" value="{{ $pasta }}"></div>
    <div class="col-md-2"><label class="form-label" for="legenda">Legenda</label><input class="form-control" id="legenda" name="legenda"></div>
    <div class="col-md-2"><button class="btn btn-map w-100">Enviar</button></div>
  </form>
  <datalist id="pastas">@foreach ($pastas as $nome => $n)<option value="{{ $nome }}">@endforeach</datalist>
  <div class="d-flex flex-wrap gap-2 mb-3">
    <a @class(['btn btn-sm', 'btn-dark' => ! $pasta, 'btn-outline-dark' => $pasta]) href="{{ route('arquivos.index') }}">Todas</a>
    @foreach ($pastas as $nome => $n)<a @class(['btn btn-sm', 'btn-dark' => $pasta === $nome, 'btn-outline-dark' => $pasta !== $nome]) href="{{ route('arquivos.index', ['pasta' => $nome]) }}">{{ $nome }} ({{ $n }})</a>@endforeach
  </div>
  <form class="row g-2 mb-3">
    @if ($pasta)<input type="hidden" name="pasta" value="{{ $pasta }}">@endif
    <div class="col-sm-5"><input class="form-control" type="search" name="q" value="{{ request('q') }}" placeholder="Nome ou legenda" aria-label="Buscar arquivo"></div>
    <div class="col-auto"><button class="btn btn-map">Buscar</button></div>
  </form>
  @if ($arquivos->isEmpty())<p>Nenhum arquivo encontrado.</p>@endif
  @include('partials.arquivos', ['arquivos' => $arquivos, 'campo' => 'pasta'])
  <div class="mt-4">{{ $arquivos->onEachSide(1)->links() }}</div>
</div>
@endsection
