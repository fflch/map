@extends('layouts.app')
@if (($reason ?? null) == 'noLocalUser')
  @section('title', 'Acesso não permitido')
  @section('content')
  <header class="faixa"><div class="container"><h1>Acesso não permitido</h1><p class="sub">Esta pessoa não tem acesso ao sistema. Para obter acesso, fale com a coordenação do projeto.</p></div></header>
  <div class="container py-4"><a class="btn btn-map" href="{{ route('catalogo.index') }}">Catálogo</a> <a class="btn btn-outline-map" href="{{ route('inicio') }}">Início</a></div>
  @endsection
@else
  @section('title', 'Senha única indisponível')
  @section('content')
  <header class="faixa"><div class="container"><h1>Senha única indisponível</h1><p class="sub">O serviço de autenticação da USP não respondeu. Tente novamente mais tarde.</p></div></header>
  <div class="container py-4"><a class="btn btn-map" href="{{ route('login') }}">Tentar novamente</a> <a class="btn btn-outline-map" href="{{ route('inicio') }}">Início</a></div>
  @endsection
@endif
