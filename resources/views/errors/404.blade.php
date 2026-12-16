@extends('layouts.app')
@section('title', 'Página não encontrada')
@section('content')
<header class="faixa"><div class="container"><h1>Página não encontrada</h1><p class="sub">{{ 'O endereço pode ter mudado. Procure no catálogo ou volte ao início.' }}</p></div></header>
<div class="container py-4"><a class="btn btn-map" href="{{ route('catalogo.index') }}">Catálogo</a> <a class="btn btn-outline-map" href="{{ route('inicio') }}">Início</a></div>
@endsection
