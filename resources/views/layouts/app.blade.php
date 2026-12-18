<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@hasSection('title')@yield('title') · @endif M.A.P. – Mulheres na América Portuguesa</title>
  <meta name="description" content="@yield('descricao', 'Catálogo e edições filológicas digitais de documentos escritos por mulheres, ou que relatam a sua fala, na América Portuguesa entre 1500 e 1822.')">
  <link rel="icon" href="{{ asset('favicon.png') }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=EB+Garamond:ital,wght@0,400..700;1,400..700&family=Open+Sans:wght@400;600&display=swap">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" integrity="sha384-XGjxtQfXaH2tnPFa9x+ruJTuLE3Aa6LhHSWRr1XeTyhezb4abCG4ccI5AkVDxqC+" crossorigin="anonymous">
  <link rel="stylesheet" href="{{ asset('css/map.css') }}?v={{ filemtime(public_path('css/map.css')) }}">
  @yield('styles')
</head>
<body class="@yield('body-class')">
<a class="visually-hidden-focusable p-2" href="#conteudo">Ir para o conteúdo</a>
<nav class="navbar navbar-expand-lg sticky-top" data-bs-theme="dark" aria-label="Principal">
  <div class="container">
    <a class="navbar-brand" href="{{ route('inicio') }}">M.A.P.</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu" aria-controls="menu" aria-expanded="false" aria-label="Abrir menu"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="menu">
      <ul class="navbar-nav me-auto">
        @foreach (['mosaico' => 'Portal', 'catalogo.index' => 'Catálogo', 'xml.index' => 'XML', 'mapa' => 'Mapa'] as $rota => $rotulo)
          <li class="nav-item"><a @class(['nav-link', 'active' => request()->routeIs($rota)]) href="{{ route($rota) }}">{{ $rotulo }}</a></li>
        @endforeach
        <li class="nav-item dropdown">
          <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">O projeto</a>
          <ul class="dropdown-menu">
            @foreach ($menuPaginas as $p)
              <li><a class="dropdown-item" href="{{ route('paginas.show', $p) }}">{{ $p->titulo }}</a></li>
            @endforeach
          </ul>
        </li>
        <li class="nav-item"><a @class(['nav-link', 'active' => request()->routeIs('ajuda')]) href="{{ route('ajuda') }}">Ajuda</a></li>
        @auth
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="bi bi-pencil-square"></i> Editar</a>
            <ul class="dropdown-menu">
              <li><a class="dropdown-item" href="{{ route('registros.create') }}"><i class="bi bi-plus-lg"></i> Nova ficha</a></li>
              <li><a class="dropdown-item" href="{{ route('importar') }}"><i class="bi bi-filetype-xml"></i> Carregar XML</a></li>
              <li><a class="dropdown-item" href="{{ route('arquivos.index') }}"><i class="bi bi-folder2-open"></i> Biblioteca de arquivos</a></li>
              <li><a class="dropdown-item" href="{{ route('paginas.index') }}"><i class="bi bi-file-text"></i> Páginas</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item" href="{{ route('catalogo.index', ['situacao' => 'ocultas']) }}"><i class="bi bi-eye-slash"></i> Fichas ocultas</a></li>
              <li><a class="dropdown-item" href="{{ route('historico.index') }}"><i class="bi bi-clock-history"></i> Histórico</a></li>
              <li><a class="dropdown-item" href="{{ route('lixeira') }}"><i class="bi bi-trash"></i> Lixeira</a></li>
              <li><hr class="dropdown-divider"></li>
              <li><a class="dropdown-item" href="{{ route('acessos.index') }}"><i class="bi bi-people"></i> Acessos</a></li>
            </ul>
          </li>
        @endauth
      </ul>
      <form class="d-flex me-lg-3 my-2 my-lg-0" role="search" action="{{ route('catalogo.index') }}">
        <input class="form-control form-control-sm" type="search" name="q" placeholder="Nome, lugar, palavra…" aria-label="Buscar no catálogo e nos textos">
      </form>
      @auth
        <form method="POST" action="{{ route('logout') }}" class="d-flex align-items-center gap-2 text-light">
          @csrf
          <span class="small text-truncate" style="max-width: 11rem">{{ auth()->user()->name }}</span>
          <button class="btn btn-sm btn-outline-light">Sair</button>
        </form>
      @else
        <a class="btn btn-sm btn-outline-light" href="{{ route('login') }}">Entrar com senha única</a>
      @endauth
    </div>
  </div>
</nav>

<main id="conteudo">
  @if (session('ok') || session('avisos') || $errors->any() || session('alert-danger') || session('alert-info'))
    <div class="container pt-3 nao-imprimir">
      @if (session('ok'))<div class="alert alert-success" role="status">{{ session('ok') }}</div>@endif
      @foreach (['danger', 'info'] as $tipo)
        @if (session("alert-$tipo"))<div class="alert alert-{{ $tipo }}" role="alert">{{ session("alert-$tipo") }}</div>@endif
      @endforeach
      @foreach ((array) session('avisos') as $aviso)<div class="alert alert-warning">{{ $aviso }}</div>@endforeach
      @if ($errors->any())
        <div class="alert alert-danger" role="alert"><ul class="mb-0 ps-3">@foreach ($errors->all() as $erro)<li>{{ $erro }}</li>@endforeach</ul></div>
      @endif
    </div>
  @endif
  @yield('content')
</main>

<footer class="rodape">
  <div class="container">
    <div class="row g-4">
      <div class="col-md-4">
        <img src="{{ asset('img/logo-usp.png') }}" alt="Universidade de São Paulo">
        <p><a href="https://humanidadesdigitais.org/">Humanidades Digitais</a>, grupo de pesquisas<br>
          <a href="http://nehilp.org">NEHiLP</a>, núcleo de apoio à pesquisa<br>nehilp@usp.br</p>
        <p>Av. Prof. Luciano Gualberto, 403, DLCV, FFLCH<br>Prédio de Letras, sala 01, Cidade Universitária<br>05508-900 São Paulo, SP<br>+55 (11) 3091-4294</p>
      </div>
      <div class="col-md-4">
        <img src="{{ asset('img/fapesp_white.png') }}" alt="FAPESP">
        <p>O projeto “<a href="https://bv.fapesp.br/pt/auxilios/109974/">O Corpus M.A.P.: desenvolvimento de um sistema de edições filológicas digitais para a documentação sobre Mulheres na América Portuguesa</a>” é financiado pela Fundação de Amparo à Pesquisa do Estado de São Paulo, na modalidade Auxílio à Pesquisa, sob o número FAPESP 2021/15133-2.</p>
      </div>
      <div class="col-md-4">
        <img src="{{ asset('img/cc_white.png') }}" alt="Creative Commons BY-NC">
        <p>Conteúdo sob licença <a href="http://creativecommons.org/licenses/by-nc/4.0/deed.pt_BR">Creative Commons – Atribuição-NãoComercial 4.0 Internacional</a>. Você pode compartilhar e adaptar o material, com o devido crédito e sem fins comerciais.</p>
        <p><strong>Como citar:</strong> Paixão de Sousa, Maria Clara; Monte, Vanessa Martins do, et al. M.A.P. (Mulheres na América Portuguesa). Projeto de Pesquisa. Universidade de São Paulo, 2021. Disponível em https://map.prp.usp.br.</p>
      </div>
    </div>
  </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script>
  document.addEventListener('submit', e => {
    const aviso = e.target.dataset.confirmar;
    if (aviso && !confirm(aviso)) e.preventDefault();
  });
</script>
@yield('scripts')
</body>
</html>
