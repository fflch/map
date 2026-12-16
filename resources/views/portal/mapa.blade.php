@extends('layouts.app')
@section('title', 'Mapa')
@section('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css" integrity="sha384-sHL9NAb7lN7rfvG5lfHpm643Xkcjzp4jFvuavGOndn6pjVqS6ny56CAt3nsEVT4H" crossorigin="anonymous">
@endsection
@section('content')
<h1 class="visually-hidden">Mapa das catalogadas</h1>
<div id="mapa"></div>
@endsection
@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js" integrity="sha384-cxOPjt7s7Iz04uaHJceBmS+qpjv2JkIHNVcuOrM+YHwZOmJGBXI00mdUXEq65HTH" crossorigin="anonymous"></script>
<script>
(() => {
  const pontos = @json($pontos);
  const mapa = L.map('mapa').setView([-12, -30], 3);
  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {maxZoom: 18, attribution: '© OpenStreetMap'}).addTo(mapa);
  pontos.sort((a, b) => b.fichas.length - a.fichas.length).forEach(p => {
    const caixa = document.createElement('div');
    caixa.style.cssText = 'max-height: 240px; overflow: auto';
    const titulo = document.createElement('strong');
    titulo.textContent = p.local || 'Local não informado';
    caixa.append(titulo);
    p.fichas.forEach(f => {
      const a = document.createElement('a');
      a.href = f.url; a.textContent = f.nome + (f.ano ? ', ' + f.ano : ''); a.style.display = 'block';
      caixa.append(a);
    });
    L.circleMarker([p.lat, p.lng], {radius: 6 + Math.sqrt(p.fichas.length) * 3, color: '#111', weight: 1, fillColor: '#ff6666', fillOpacity: .8})
      .bindTooltip((p.local || '') + ' (' + p.fichas.length + ')').bindPopup(caixa).addTo(mapa);
  });
  if (pontos.length) mapa.fitBounds(pontos.map(p => [p.lat, p.lng]), {padding: [40, 40]});
})();
</script>
@endsection
