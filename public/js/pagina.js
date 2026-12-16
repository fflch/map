// Editor das páginas institucionais, com o seletor de arquivos da Biblioteca.
(() => {
  const id = i => document.getElementById(i);
  const visual = id('visual'), html = id('conteudo-html'), alternar = id('ver-html'), form = id('form-pagina');
  const el = (tag, props = {}, ...filhos) => { const e = Object.assign(document.createElement(tag), props); e.append(...filhos); return e; };
  const falhar = (onde, m) => { onde.textContent = m || ''; onde.hidden = !m; };
  let alterado = false;

  // ---------------------------------------------------------------- texto e HTML
  // o HTML guardado já foi limpo no servidor; o digitado agora é lido num documento inerte e limpo ao salvar
  const carregar = () => {
    const doc = new DOMParser().parseFromString(html.value, 'text/html');
    doc.querySelectorAll('script, iframe, object, embed').forEach(e => e.remove());
    doc.querySelectorAll('*').forEach(e => [...e.attributes].forEach(a => /^on|^srcdoc$/i.test(a.name) && e.removeAttribute(a.name)));
    visual.replaceChildren(...doc.body.childNodes);
  };
  const guardar = () => { escolher(null); if (html.hidden) html.value = visual.innerHTML; };

  // ---------------------------------------------------------------- imagem ou link clicado no texto
  let atual = null;
  const escolher = alvo => {
    atual?.classList.remove('escolhido');
    if (atual?.getAttribute('class') === '') atual.removeAttribute('class');
    atual = alvo;
    atual?.classList.add('escolhido');
    id('item-atual').hidden = !atual;
    if (atual) {
      const endereco = atual.getAttribute(atual.nodeName === 'IMG' ? 'src' : 'href') || '';
      let nome = endereco.split('?')[0].split('/').pop() || endereco;
      try { nome = decodeURIComponent(nome); } catch { /* fica como está */ }
      id('item-nome').textContent = (atual.nodeName === 'IMG' ? 'Imagem: ' : 'Link: ') + nome;
    }
  };
  visual.addEventListener('click', e => escolher(e.target.closest('img, a[href]')));
  visual.addEventListener('input', () => { alterado = true; if (atual && !visual.contains(atual)) escolher(null); });
  id('item-remover').addEventListener('click', () => {
    const alvo = atual;
    escolher(null);
    // do link sai só o endereço; o texto continua
    alvo.nodeName === 'IMG' ? alvo.remove() : alvo.replaceWith(...alvo.childNodes);
    alterado = true;
  });
  id('item-trocar').addEventListener('click', () => abrir(atual.nodeName === 'IMG' ? 'imagem' : 'arquivo', atual));

  // ---------------------------------------------------------------- inserir
  let posicao = null;
  const lembrar = () => {
    const s = getSelection();
    posicao = s.rangeCount && visual.contains(s.getRangeAt(0).commonAncestorContainer) ? s.getRangeAt(0).cloneRange() : null;
  };
  const voltar = () => {
    visual.focus();
    if (!posicao) { posicao = document.createRange(); posicao.selectNodeContents(visual); posicao.collapse(false); }
    const s = getSelection();
    s.removeAllRanges();
    s.addRange(posicao);
  };
  // sem o domínio, o endereço continua valendo se o site mudar de lugar
  const caminho = url => new URL(url, location.href).pathname;
  const enderecoImagem = a => caminho(a.url) + (/\.jpe?g$/i.test(a.nome) ? '?l=1000' : '');
  const inserir = (arquivos, modo) => {
    voltar();
    alterado = true;
    if (modo === 'arquivo' && arquivos.length === 1 && !posicao.collapsed) return document.execCommand('createLink', false, caminho(arquivos[0].url));
    const partes = arquivos.map(a => {
      const e = document.createElement(modo !== 'arquivo' && a.imagem ? 'img' : 'a');
      if (e.nodeName === 'IMG') { e.setAttribute('src', enderecoImagem(a)); e.alt = a.legenda || ''; } else { e.setAttribute('href', caminho(a.url)); e.textContent = a.legenda || a.nome; }
      return e.outerHTML;
    });
    document.execCommand('insertHTML', false, partes.join('<br>') + '&nbsp;');
  };
  const trocar = (alvo, a) => {
    if (alvo.nodeName === 'IMG') {
      alvo.setAttribute('src', enderecoImagem(a));
      ['width', 'height', 'srcset'].forEach(n => alvo.removeAttribute(n));
      if (a.legenda) alvo.alt = a.legenda;
    } else alvo.setAttribute('href', caminho(a.url));
    alterado = true;
    escolher(alvo);
  };

  // ---------------------------------------------------------------- conversa com o servidor
  const requisitar = async (url, opcoes = {}) => {
    let r;
    try {
      r = await fetch(url, {...opcoes, headers: {Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content}});
    } catch { throw new Error('Sem resposta do servidor. Confira a conexão e tente de novo.'); }
    const corpo = await r.json().catch(() => ({}));
    if (r.ok) return corpo;
    throw new Error([401, 419].includes(r.status) ? 'Sua sessão expirou. Entre de novo em outra aba antes de salvar.'
      : r.status === 413 ? 'O arquivo é maior do que o servidor aceita.'
        : corpo.errors ? Object.values(corpo.errors).flat().join(' ') : 'Não foi possível concluir. Tente de novo.');
  };
  const enviar = async (arquivos, pasta) => {
    const dados = new FormData();
    dados.append('tipo', 'documento');
    dados.append('pasta', pasta || 'Páginas');
    [...arquivos].forEach(a => dados.append('arquivos[]', a));
    return (await requisitar(BIBLIOTECA.enviar, {method: 'POST', body: dados})).arquivos;
  };

  // ---------------------------------------------------------------- seletor
  const janela = new bootstrap.Modal(id('seletor')), lista = id('sel-lista'), situacao = id('sel-situacao'), pastas = id('sel-pasta'), busca = id('sel-busca'), envio = id('sel-enviar');
  let modo = 'arquivo', alvo = null, proxima = null, pedido = 0, aoFechar = null;
  const usados = () => [...new Set([...visual.querySelectorAll('img[src], a[href]')]
    .map(e => (e.getAttribute('src') || e.getAttribute('href')).match(/\/arquivos\/(\d+)(?:[/?#]|$)/)?.[1]).filter(Boolean))];

  const cartao = (a, emUso) => {
    const img = el('span', {className: 'img'});
    a.miniatura ? img.style.backgroundImage = `url("${a.miniatura}")` : img.append(el('i', {className: 'bi bi-file-earmark'}));
    const b = el('button', {type: 'button', className: 'miniatura text-start', title: a.nome}, img, el('strong', {className: 'd-block', textContent: a.legenda || a.nome}));
    if (a.legenda) b.append(el('span', {className: 'd-block', textContent: a.nome}));
    b.append(el('span', {className: 'text-muted', textContent: [a.pasta, a.tamanho].filter(Boolean).join(' · ')}));
    if (emUso) b.append(el('span', {className: 'badge text-bg-secondary ms-1', textContent: 'Nesta página'}));
    b.onclick = () => concluir([a]);
    return b;
  };
  const listar = async (pagina = 1) => {
    const meu = ++pedido, ids = usados(), soUsados = pastas.value === '*', p = new URLSearchParams({page: pagina});
    if (modo === 'imagem') p.set('imagens', 1);
    busca.disabled = soUsados;
    if (soUsados) (ids.length ? ids : ['0']).forEach(i => p.append('ids[]', i));
    else { if (busca.value.trim()) p.set('q', busca.value.trim()); if (pastas.value) p.set('pasta', pastas.value); }
    falhar(id('sel-erro'));
    situacao.textContent = 'Carregando…';
    try {
      const r = await requisitar(BIBLIOTECA.lista + '?' + p);
      if (meu !== pedido) return; // já há uma busca mais nova
      if (pagina === 1) lista.replaceChildren();
      lista.append(...r.arquivos.map(a => cartao(a, ids.includes(String(a.id)))));
      proxima = r.proxima;
      id('sel-mais').hidden = !proxima;
      situacao.textContent = r.total ? `${r.total} ${r.total === 1 ? 'arquivo' : 'arquivos'}. Clique para ${alvo ? 'trocar' : 'inserir'}.` : 'Nenhum arquivo encontrado.';
      const escolhida = pastas.value;
      [...pastas.options].slice(2).forEach(o => o.remove());
      pastas.append(...r.pastas.map(n => new Option(n, n)));
      pastas.value = escolhida;
    } catch (e) {
      if (meu !== pedido) return;
      situacao.textContent = '';
      falhar(id('sel-erro'), e.message);
    }
  };
  function abrir(novoModo, novoAlvo = null) {
    if (!novoAlvo) lembrar();
    modo = novoModo; alvo = novoAlvo;
    id('seletor-titulo').textContent = (alvo ? 'Trocar por' : 'Inserir') + (modo === 'imagem' ? ' imagem' : ' arquivo');
    envio.accept = modo === 'imagem' ? 'image/jpeg,image/png,image/gif,image/webp' : '';
    envio.multiple = !alvo;
    busca.value = ''; pastas.value = '';
    lista.replaceChildren();
    janela.show();
    listar();
  }
  // a janela prende o foco: só se mexe no texto depois que ela fecha
  const concluir = arquivos => {
    aoFechar = () => alvo ? trocar(alvo, arquivos[0]) : inserir(arquivos, modo);
    janela.hide();
  };
  id('seletor').addEventListener('shown.bs.modal', () => busca.focus());
  id('seletor').addEventListener('hidden.bs.modal', () => { const f = aoFechar; aoFechar = null; f?.(); });
  let espera;
  busca.addEventListener('input', () => { clearTimeout(espera); espera = setTimeout(listar, 300); });
  pastas.addEventListener('change', () => listar());
  id('sel-mais').addEventListener('click', () => listar(proxima));
  envio.addEventListener('change', async () => {
    if (!envio.files.length) return;
    falhar(id('sel-erro'));
    situacao.textContent = 'Enviando…';
    envio.disabled = true;
    try {
      concluir(await enviar(envio.files, pastas.value === '*' ? '' : pastas.value));
    } catch (e) {
      situacao.textContent = '';
      falhar(id('sel-erro'), e.message);
    } finally { envio.disabled = false; envio.value = ''; }
  });

  // ---------------------------------------------------------------- arrastar ou colar arquivos no texto
  const receber = async arquivos => {
    falhar(id('erro-editor'));
    visual.classList.add('soltar');
    try { inserir(await enviar(arquivos), 'imagem'); } catch (e) { falhar(id('erro-editor'), e.message); } finally { visual.classList.remove('soltar'); }
  };
  const temArquivo = t => [...(t?.types || [])].includes('Files');
  visual.addEventListener('dragover', e => { if (temArquivo(e.dataTransfer)) { e.preventDefault(); visual.classList.add('soltar'); } });
  visual.addEventListener('dragleave', () => visual.classList.remove('soltar'));
  visual.addEventListener('drop', e => {
    if (!e.dataTransfer.files.length) return;
    e.preventDefault();
    posicao = document.caretRangeFromPoint?.(e.clientX, e.clientY) || null;
    if (posicao && !visual.contains(posicao.commonAncestorContainer)) posicao = null;
    receber(e.dataTransfer.files);
  });
  visual.addEventListener('paste', e => {
    // texto copiado do Word traz também uma imagem dele: aí vale o texto
    if (!e.clipboardData.files.length || e.clipboardData.types.includes('text/html')) return;
    e.preventDefault();
    lembrar();
    receber(e.clipboardData.files);
  });

  // ---------------------------------------------------------------- barra de ferramentas
  carregar();
  id('ferramentas').addEventListener('mousedown', e => e.preventDefault());
  id('ferramentas').addEventListener('click', e => {
    const b = e.target.closest('[data-cmd], [data-seletor]');
    if (!b || !html.hidden) return;
    if (b.dataset.seletor) return abrir(b.dataset.seletor);
    const valor = b.dataset.pergunta ? prompt(b.dataset.pergunta) : b.dataset.valor;
    if (b.dataset.pergunta && !valor) return;
    document.execCommand(b.dataset.cmd, false, valor);
  });
  alternar.addEventListener('click', () => {
    html.hidden ? guardar() : carregar();
    html.hidden = !html.hidden; visual.hidden = !visual.hidden;
    alternar.setAttribute('aria-pressed', !html.hidden);
  });
  form.addEventListener('input', () => { alterado = true; });
  form.addEventListener('submit', () => { guardar(); alterado = false; });
  addEventListener('beforeunload', e => { if (alterado) e.preventDefault(); });
})();
