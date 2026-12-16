@extends('layouts.app')
@section('title', 'Lixeira')
@section('content')
<header class="faixa"><div class="container"><h1 class="mb-0">Lixeira</h1></div></header>
<div class="container py-4">
  @if ($registros->isEmpty() && $edicoes->isEmpty())<p>A lixeira está vazia.</p>@endif
  @foreach ([['Fichas', $registros, 'registros.restaurar'], ['Edições', $edicoes, 'edicoes.restaurar']] as [$titulo, $itens, $rota])
    @if ($itens->isNotEmpty())
      <h2>{{ $titulo }}</h2>
      <div class="painel">@foreach ($itens as $item)
        <div class="d-flex gap-3 border-bottom py-2"><span class="me-auto">{{ $item->titulo ?? $item->nome }} ({{ $item->codigo ?? $item->registro?->codigo }}), excluída em {{ $item->deleted_at->format('d/m/Y H:i') }}</span>
          <form method="POST" action="{{ route($rota, $item->id) }}">@csrf<button class="btn btn-sm btn-outline-map">Restaurar</button></form></div>
      @endforeach</div>
    @endif
  @endforeach
</div>
@endsection
