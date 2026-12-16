@extends('layouts.app')
@section('title', 'Histórico')
@section('content')
<header class="faixa"><div class="container"><h1 class="mb-0">Histórico</h1><p class="sub mb-0">Cada linha guarda como o item estava antes da alteração.</p></div></header>
<div class="container py-4">
  @if ($versoes->isEmpty())<p>Nenhuma alteração registrada.</p>@else
  <div class="painel table-responsive"><table class="table mb-0"><thead><tr><th>Quando</th><th>Item</th><th>Quem</th><th>Observação</th><th></th></tr></thead><tbody>
    @foreach ($versoes as $v)
      <tr><td class="text-nowrap">{{ $v->created_at->format('d/m/Y H:i') }}</td>
        <td>@if ($v->versionavel)<a href="{{ route(...App\Http\Controllers\HistoricoController::destino($v->versionavel)) }}">{{ $v->versionavel->titulo ?? $v->versionavel->nome }}</a>@else Item excluído @endif</td>
        <td>{{ $v->user->name ?? 'Sistema' }}</td><td>{{ $v->motivo }}</td>
        <td>@if ($v->versionavel)<a href="{{ route('historico.show', $v) }}">O que mudou</a>@endif</td></tr>
    @endforeach
  </tbody></table></div>
  {{ $versoes->onEachSide(1)->links() }}@endif
</div>
@endsection
