@extends('layouts.app')
@section('title', 'Acesso não permitido')
@section('content')
<header class="faixa"><div class="container"><h1>Acesso não permitido</h1><p class="sub">{{ 'Entre com a sua senha única para continuar.' }}</p></div></header>
<div class="container py-4"><a class="btn btn-map" href="{{ route('catalogo.index') }}">Catálogo</a> <a class="btn btn-outline-map" href="{{ route('inicio') }}">Início</a></div>
@endsection
