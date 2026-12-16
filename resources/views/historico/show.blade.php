@extends('layouts.app')
@section('title', 'O que mudou')
@section('content')
<header class="faixa"><div class="container"><h1 class="mb-0">{{ $item->titulo ?? $item->nome }}</h1><p class="sub mb-0">Alteração de {{ $versao->user->name ?? 'Sistema' }} em {{ $versao->created_at->format('d/m/Y H:i') }}</p></div></header>
<div class="container py-4">
  <div class="painel table-responsive"><table class="table"><thead><tr><th style="width: 22%">Campo</th><th>Antes</th><th>Depois</th></tr></thead><tbody>
    @forelse (array_slice($diferencas, 0, 300) as $d)<tr><td>{{ $d['campo'] }}</td><td style="overflow-wrap: anywhere">{{ Str::limit($d['antes'], 3000) }}</td><td style="overflow-wrap: anywhere">{{ Str::limit($d['depois'], 3000) }}</td></tr>
    @empty<tr><td colspan="3">O estado guardado é igual ao seguinte.</td></tr>@endforelse
  </tbody></table>
  @if (count($diferencas) > 300)<p>Mostrando 300 de {{ count($diferencas) }} diferenças.</p>@endif</div>
  <form method="POST" action="{{ route('historico.restaurar', $versao) }}" data-confirmar="Voltar o item para o estado da coluna “Antes”, desfazendo também o que veio depois?">@csrf<button class="btn btn-map">Voltar a este estado (coluna “Antes”)</button> <a class="btn btn-outline-secondary" href="{{ route('historico.index') }}">Histórico</a></form>
</div>
@endsection
