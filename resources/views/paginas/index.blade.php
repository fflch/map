@extends('layouts.app')
@section('title', 'Páginas')
@section('content')
<header class="faixa"><div class="container"><h1 class="mb-0">Páginas</h1></div></header>
<div class="container py-4">
  <p><a class="btn btn-map" href="{{ route('paginas.create') }}">Nova página</a></p>
  <div class="painel table-responsive"><table class="table mb-0"><thead><tr><th>Título</th><th>No menu</th><th>Ordem</th><th></th></tr></thead><tbody>
    @foreach ($paginas as $p)<tr><td><a href="{{ route('paginas.show', $p) }}">{{ $p->titulo }}</a></td><td>{{ $p->no_menu ? 'Sim' : 'Não' }}</td><td>{{ $p->ordem }}</td><td><a href="{{ route('paginas.edit', $p) }}">Editar</a></td></tr>@endforeach
  </tbody></table></div>
</div>
@endsection
