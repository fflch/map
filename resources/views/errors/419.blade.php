@extends('layouts.app')
@section('title', 'A página expirou')
@section('content')
<header class="faixa"><div class="container"><h1>A página expirou</h1><p class="sub">{{ 'Volte, recarregue a página e tente de novo.' }}</p></div></header>
<div class="container py-4"><a class="btn btn-map" href="{{ route('catalogo.index') }}">Catálogo</a> <a class="btn btn-outline-map" href="{{ route('inicio') }}">Início</a></div>
@endsection
