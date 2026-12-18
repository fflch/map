@extends('layouts.app')
@section('title', 'Acessos')
@section('content')
<header class="faixa"><div class="container"><h1>Acessos</h1><p class="sub">Números USP que podem entrar no sistema. Todos têm acesso total. Não é possível remover alguém da lista, apenas bloquear.</p></div></header>
<div class="container py-4">
  <form method="POST" action="{{ route('acessos.store') }}" class="painel row g-2 align-items-end mb-4">
    @csrf
    <div class="col-sm-3"><label class="form-label" for="codpes">Número USP</label><input class="form-control" id="codpes" name="codpes" inputmode="numeric" pattern="[0-9]+" value="{{ old('codpes') }}" required></div>
    <div class="col-sm-6"><label class="form-label" for="nome">Nome <span class="text-muted small">(opcional)</span></label><input class="form-control" id="nome" name="nome" value="{{ old('nome') }}" maxlength="255"></div>
    <div class="col-sm-3"><button class="btn btn-map w-100">Autorizar</button></div>
  </form>

  <div class="painel table-responsive"><table class="table mb-0 align-middle">
    <thead><tr><th>Número USP</th><th>Nome</th><th>Situação</th><th>Autorizado por</th><th></th></tr></thead>
    <tbody>
      @foreach ($doEnv as $codpes)
        <tr><td>{{ $codpes }}</td><td>{{ $usuarios[$codpes]->name ?? '' }}</td><td><span class="badge text-bg-success">Liberado</span></td><td class="small text-muted">Configuração do servidor (.env)</td><td></td></tr>
      @endforeach
      @foreach ($acessos as $a)
        @continue(in_array((string) $a->codpes, $doEnv, true))
        <tr @class(['text-muted' => $a->bloqueado])>
          <td>{{ $a->codpes }}</td>
          <td>{{ $usuarios[$a->codpes]->name ?? $a->nome }}</td>
          <td>@if ($a->bloqueado)<span class="badge text-bg-secondary">Bloqueado</span>@else<span class="badge text-bg-success">Liberado</span>@endif</td>
          <td class="small">{{ $a->autor?->name }} <span class="text-muted">{{ $a->created_at?->format('d/m/Y') }}</span></td>
          <td class="text-end">
            @unless (! $a->bloqueado && (string) $a->codpes === (string) auth()->user()->codpes)
              <form method="POST" action="{{ route('acessos.update', $a) }}">@csrf @method('PATCH')
                <input type="hidden" name="bloqueado" value="{{ $a->bloqueado ? 0 : 1 }}">
                <button @class(['btn btn-sm', 'btn-outline-danger' => ! $a->bloqueado, 'btn-outline-map' => $a->bloqueado])>{{ $a->bloqueado ? 'Desbloquear' : 'Bloquear' }}</button>
              </form>
            @endunless
          </td>
        </tr>
      @endforeach
    </tbody>
  </table></div>
</div>
@endsection
