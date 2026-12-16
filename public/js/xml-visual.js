// Editor visual do XML: trabalha sobre o mesmo documento da aba "Código".
// Uso: const v = XmlVisual(elemento, dados, aoMudar); v.carregar(texto) devolve o erro ou null; v.texto() devolve o XML.
window.XmlVisual = (raiz, dados, aoMudar) => {
  const el = (tag, props = {}, ...filhos) => { const e = Object.assign(document.createElement(tag), props); e.append(...filhos.filter(f => f !== null && f !== undefined)); return e; };
  const icone = (nome, texto) => [el('i', {className: `bi bi-${nome}`, ariaHidden: 'true'}), texto ? ' ' + texto : ''];
  const botao = (nome, texto, onclick, classe = 'btn-outline-map', titulo = '') => el('button', {type: 'button', className: `btn btn-sm ${classe}`, onclick, title: titulo, ariaLabel: texto || titulo}, ...icone(nome, texto));
  const rotulado = (rotulo, campo, ajuda) => el('label', {className: 'd-block mb-3'}, el('span', {className: 'form-label fw-semibold d-block mb-1'}, rotulo), campo, ajuda ? el('span', {className: 'form-text d-block'}, ajuda) : null);

  let doc = null, prefixo = '', aba = null, sel = null, chips = new Map(), desfazer = [], mudou = false, digitando = null;

  // ---------------------------------------------------------------- documento
  const filhos = (no, ...nomes) => [...(no?.children || [])].filter(f => nomes.includes(f.nodeName));
  const filho = (no, nome) => filhos(no, nome)[0] || null;
  const todos = nome => [...doc.getElementsByTagName(nome)];
  const criar = (tag, attrs = {}, ...conteudo) => {
    const e = doc.createElementNS(null, tag);
    Object.entries(attrs).forEach(([k, v]) => v && e.setAttribute(k, v));
    e.append(...conteudo);
    return e;
  };
  const recuo = no => (no?.previousSibling?.nodeType === 3 && !no.previousSibling.data.trim() ? no.previousSibling.data : '');
  const inserirDepois = (ref, novo) => ref.after(recuo(ref), novo);
  const inserirAntes = (ref, novo) => ref.before(novo, recuo(ref));
  const acrescentar = (pai, novo) => {
    const ultimo = pai.lastElementChild;
    ultimo ? inserirDepois(ultimo, novo) : pai.append(novo);
  };
  const retirar = no => { if (recuo(no)) no.previousSibling.remove(); no.remove(); };
  const atributo = (no, nome, valor) => valor ? no.setAttribute(nome, valor) : no.removeAttribute(nome);
  const emitidos = new Set(); // ids já dados a elementos que ainda não entraram no documento
  const novoId = tag => {
    const usados = new Set([...todos(tag).map(e => e.getAttribute('id')), ...emitidos]);
    let n = Math.max(0, ...[...usados].map(i => +(/(\d+)$/.exec(i || '') || [])[1] || 0));
    const id = i => (tag === 'w' ? '' : tag + '_') + i;
    do n++; while (usados.has(id(n)));
    emitidos.add(id(n));
    return id(n);
  };
  const serializar = () => prefixo + new XMLSerializer().serializeToString(doc.documentElement) + '\n';
  const ler = texto => {
    const d = new DOMParser().parseFromString(texto.replace(/^﻿/, '').trimStart(), 'application/xml');
    const erro = d.getElementsByTagName('parsererror')[0];
    return erro ? {erro: erro.textContent.replace(/\s+/g, ' ').slice(0, 250)} : {d};
  };
  const caminho = no => { const c = []; for (; no?.parentElement; no = no.parentElement) c.unshift([...no.parentElement.children].indexOf(no)); return c; };
  const seguir = c => c.reduce((no, i) => no?.children[i], doc.documentElement);

  // ---------------------------------------------------------------- desfazer
  const guardar = () => {
    desfazer.push([serializar(), sel ? caminho(sel) : null]);
    if (desfazer.length > 40) desfazer.shift();
    mudou = true;
    botaoDesfazer.disabled = false;
    aoMudar?.();
  };
  // uma sequência de teclas no mesmo campo conta como uma alteração só
  const guardarDigitacao = campo => { if (digitando !== campo) { guardar(); digitando = campo; } };
  const aplicar = acao => { guardar(); digitando = null; acao(); desenhar(); };
  const voltar = () => {
    const [texto, onde] = desfazer.pop() || [];
    if (!texto) return;
    doc = ler(texto).d;
    sel = onde ? seguir(onde) : null;
    digitando = null;
    botaoDesfazer.disabled = !desfazer.length;
    desenhar();
  };
  const avisar = texto => { aviso.textContent = texto; aviso.hidden = !texto; };

  // ---------------------------------------------------------------- metadados
  const blocos = () => todos('metadata');
  const nomeDe = meta => (filho(meta, 'n')?.textContent || '').trim();
  const valorDe = meta => {
    const copia = filho(meta, 'v')?.cloneNode(true);
    copia && [...copia.getElementsByTagName('br')].forEach(br => br.replaceWith('\n'));
    return (copia?.textContent || '').trim();
  };
  const escrever = (meta, tag, valor) => { (filho(meta, tag) || meta.appendChild(criar(tag))).textContent = valor; };
  const novoMeta = (bloco, n, v = '') => {
    const base = recuo(bloco.firstElementChild) || '\n      ';
    const meta = criar('meta', {}, base + '  ', criar('n', {}, n), base + '  ', criar('v', {}, v), base);
    bloco.lastElementChild ? inserirDepois(bloco.lastElementChild, meta) : bloco.append(base, meta, base.slice(0, -2));
    return meta;
  };
  // o mesmo <n> pode aparecer duas vezes no padrão M.A.P.: a ordem diz qual campo é qual
  const camposMap = bloco => {
    const vistos = {};
    return filhos(bloco, 'meta').map(meta => {
      const n = nomeDe(meta), i = vistos[n] = (vistos[n] ?? -1) + 1;
      return {meta, n, campo: dados.campos.filter(c => c.n === n)[i] || null};
    });
  };
  const ajustarAltura = t => { t.rows = Math.min(12, Math.max(1, t.value.split('\n').reduce((s, l) => s + Math.ceil((l.length + 1) / 85), 0))); };

  const linhaMeta = (meta, {rotulo, ajuda, tipo, opcoes = [], chave, n}, aoRemover) => {
    const valor = valorDe(meta) === '-' ? '' : valorDe(meta);
    let campo;
    if (tipo === 'opcao') {
      campo = el('select', {className: 'form-select'}, el('option', {value: ''}, 'Não informado'), ...[...new Set([...opcoes, valor])].filter(Boolean).map(o => el('option', {value: o}, o)));
    } else if (tipo === 'lista') {
      campo = el('input', {className: 'form-control'});
      campo.setAttribute('list', `xv-${chave}`);
    } else {
      campo = el('textarea', {className: 'form-control', spellcheck: false});
    }
    campo.value = valor;
    if (campo.rows) ajustarAltura(campo);
    campo.oninput = () => {
      guardarDigitacao(campo);
      escrever(meta, 'v', campo.value.trim() || '-');
      if (campo.rows) ajustarAltura(campo);
    };
    const nome = rotulo ? el('div', {}, el('span', {className: 'fw-semibold'}, rotulo), el('code', {className: 'd-block small text-muted'}, n))
      : el('input', {className: 'form-control', value: n, placeholder: 'nome do campo', ariaLabel: 'Nome do campo', oninput: e => { guardarDigitacao(e.target); escrever(meta, 'n', e.target.value.trim()); }});
    campo.ariaLabel = rotulo || `Valor de ${n || 'campo novo'}`;
    const linha = el('div', {className: 'xv-meta'}, nome,
      el('div', {}, campo, tipo === 'lista' ? el('datalist', {id: `xv-${chave}`}, ...opcoes.map(o => el('option', {value: o}))) : null, ajuda ? el('div', {className: 'form-text'}, ajuda) : null),
      botao('x-lg', '', () => aplicar(aoRemover), 'btn-outline-danger', 'Remover campo'));
    linha.dataset.caminho = caminho(meta).join('-');
    return linha;
  };
  const focarMeta = meta => {
    const linha = raiz.querySelector(`[data-caminho="${caminho(meta).join('-')}"]`);
    linha?.querySelector('input, textarea, select')?.focus();
    linha?.scrollIntoView({block: 'center'});
  };
  const escolher = (rotulo, grupos, aoEscolher) => {
    const s = el('select', {className: 'form-select w-auto mw-100', ariaLabel: rotulo}, el('option', {value: ''}, rotulo));
    const opcao = ([valor, texto]) => el('option', {value: valor}, texto);
    grupos.forEach(([titulo, itens]) => itens.length && s.append(...(titulo ? [el('optgroup', {label: titulo}, ...itens.map(opcao))] : itens.map(opcao))));
    s.onchange = () => s.value && aoEscolher(s.value);
    return s;
  };

  const cartaoMap = bloco => {
    const lidos = camposMap(bloco);
    const visivel = l => l.n !== 'codigo_MAP' && (l.meta === recente || !['', '-'].includes(valorDe(l.meta)));
    const faltam = dados.campos.filter(c => !lidos.some(l => l.campo === c && visivel(l)));
    const adicionar = chave => {
      let meta;
      aplicar(() => {
        if (chave === '*') return recente = meta = novoMeta(bloco, '');
        const campo = dados.campos.find(c => c.chave === chave);
        meta = lidos.find(l => l.campo === campo)?.meta;
        while (!meta) { // campo de nome repetido: garante antes as ocorrências anteriores
          const m = novoMeta(bloco, campo.n, '-');
          if (camposMap(bloco).find(l => l.meta === m).campo === campo) meta = m;
        }
        recente = meta;
      });
      focarMeta(meta);
    };
    const linhas = lidos.filter(visivel).map(l => linhaMeta(l.meta, l.campo || {n: l.n},
      // campo do padrão não sai do XML: fica com "-", que é como a ficha entende "apagado"
      () => l.campo ? escrever(l.meta, 'v', '-') : retirar(l.meta)));
    const codigo = lidos.find(l => l.n === 'codigo_MAP');
    return cartao(`Ficha M.A.P. ${codigo ? valorDe(codigo.meta) : ''}`, 'Só os campos preenchidos aparecem. As mudanças valem para a ficha da catalogada.', linhas, true,
      escolher('+ Adicionar campo…', [...Object.entries(dados.secoes).map(([s, titulo]) => [titulo, faltam.filter(c => c.secao === s).map(c => [c.chave, c.rotulo])]), ['Fora do padrão', [['*', 'Outro campo…']]]], adicionar));
  };
  const cartaoModelo = bloco => {
    const g = bloco.getAttribute('generation') || '', modelo = dados.modelos[g] || {rotulo: g || 'Bloco sem nome', campos: {}};
    const metas = filhos(bloco, 'meta'), usados = metas.map(nomeDe);
    const adicionar = n => {
      let meta;
      aplicar(() => { recente = meta = novoMeta(bloco, n === '*' ? '' : n); });
      focarMeta(meta);
    };
    return cartao(modelo.rotulo, '', metas.map(m => linhaMeta(m, {n: nomeDe(m), rotulo: modelo.campos[nomeDe(m)]}, () => retirar(m))), g !== 'edictor_internal',
      escolher('+ Adicionar campo…', [['', [...Object.entries(modelo.campos).filter(([n]) => !usados.includes(n)), ['*', 'Outro campo…']]]], adicionar),
      botao('trash', 'Remover bloco', () => aplicar(() => retirar(bloco)), 'btn-link text-danger'));
  };
  const abertos = {};
  const cartao = (titulo, ajuda, linhas, aberto, ...acoes) => {
    const d = el('details', {className: 'painel', open: abertos[titulo] ?? aberto}, el('summary', {className: 'h4 serifa mb-3'}, titulo), ajuda ? el('p', {className: 'form-text'}, ajuda) : null,
      ...(linhas.length ? linhas : [el('p', {className: 'text-muted'}, 'Nenhum campo preenchido.')]), el('div', {className: 'd-flex flex-wrap gap-2 mt-3'}, ...acoes));
    d.ontoggle = () => { abertos[titulo] = d.open; };
    return d;
  };
  let recente = null; // campo recém-criado continua na tela mesmo vazio

  const cartaoTexto = texto => cartao('Identificação do texto', '', Object.entries({title: 'Título', author: 'Autora ou autor', year: 'Ano', born: 'Nascimento'}).map(([nome, rotulo]) => {
    const campo = el('input', {className: 'form-control', value: texto.getAttribute(nome) || ''});
    campo.oninput = () => { guardarDigitacao(campo); atributo(texto, nome, campo.value.trim()); };
    return rotulado(rotulo, campo);
  }), true);

  const desenharDados = () => {
    const lista = blocos(), existentes = lista.map(b => b.getAttribute('generation'));
    const novo = escolher('+ Adicionar bloco de dados…', [['', Object.entries(dados.modelos).filter(([g]) => !existentes.includes(g)).map(([g, m]) => [g, m.rotulo])]], g => aplicar(() => {
      const raizDoc = doc.documentElement;
      let head = todos('head')[0];
      if (!head) raizDoc.prepend('\n  ', head = criar('head', {}, '\n  '));
      const bloco = criar('metadata', {generation: g}, '\n    ');
      head.lastElementChild ? inserirDepois(head.lastElementChild, bloco) : head.append('  ', bloco, '\n  ');
      Object.keys(dados.modelos[g].campos).forEach(n => novoMeta(bloco, n));
    }));
    corpo.replaceChildren(el('div', {className: 'xv-dados'},
      ...lista.map(b => b.getAttribute('generation') === 'MAP' ? cartaoMap(b) : cartaoModelo(b)), ...todos('text').slice(0, 1).map(cartaoTexto),
      doc.documentElement.nodeName === 'document' ? novo : null));
  };

  // ---------------------------------------------------------------- texto: leitura
  const SIMBOLO = {l: '↵', p: '⇟', c: '⫽'}, NOME_QUEBRA = {l: 'linha', p: 'página', c: 'coluna'};
  const simboloDe = no => no.nodeName === 'bk' ? SIMBOLO[no.getAttribute('t')] || '◇' : '◇';
  /** <o> como lista de caracteres e quebras, na mesma posição em que aparecem no campo de texto. */
  const pecas = w => [...(filho(w, 'o')?.childNodes || [])].flatMap(no => no.nodeType === 1 ? [no] : no.nodeType === 3 || no.nodeType === 4 ? no.data.replace(/[\r\n\t]/g, ' ').split('') : []);
  const original = w => pecas(w).map(p => typeof p === 'string' ? p : simboloDe(p)).join('');
  const gravarPecas = (w, lista) => {
    const o = filho(w, 'o') || w.insertBefore(criar('o'), w.firstChild);
    o.replaceChildren();
    let texto = '';
    lista.forEach(p => { if (typeof p === 'string') texto += p; else { o.append(texto, p); texto = ''; } });
    o.append(texto);
    o.normalize();
  };
  const quebrasDe = w => pecas(w).filter(p => typeof p !== 'string');
  const escopo = w => w.parentElement.closest('sce, te, text');
  const palavrasDe = no => [...no.getElementsByTagName('w')];
  const irmasDeEscopo = w => palavrasDe(escopo(w)).filter(x => escopo(x) === escopo(w));
  const vizinha = (w, passo) => { const l = irmasDeEscopo(w); return l[l.indexOf(w) + passo] || null; };
  const ehFrase = w => w.parentElement.nodeName === 's';

  const chip = w => {
    const edicoes = filhos(w, 'e'), t = w.getAttribute('t');
    const c = el('span', {className: 'xv-w' + (edicoes.length ? ' ed' : '') + (t ? ' desc' : '') + (filho(w, 'comment') ? ' com' : '') + (w === sel ? ' sel' : ''), tabIndex: w === sel ? 0 : -1, textContent: original(w).replace(/[↵⇟⫽]$/, '') || '∅'});
    c.setAttribute('role', 'button');
    c.title = [...edicoes.map(e => `${dados.etiquetas[e.getAttribute('t')] || e.getAttribute('t')}: ${e.textContent}`), t && `Descritor: ${t}`].filter(Boolean).join('\n');
    c.alvo = w;
    chips.set(w, c);
    return c;
  };
  const etiqueta = (no, nome) => {
    const t = no.getAttribute('t');
    const b = el('button', {type: 'button', className: `xv-etiqueta${no === sel ? ' sel' : ''}`, title: `Opções: ${nome.toLowerCase()}`}, nome + (t ? ` · ${t.replaceAll('_', ' ')}` : ''));
    b.alvo = no;
    chips.set(no, b);
    return b;
  };
  const NOMES = {sc: 'Seção', sce: 'Cabeçalho ou rodapé', p: 'Parágrafo', s: 'Frase'};
  const montar = no => {
    if (no.nodeName === 'w') {
      const saida = [chip(no), ' '];
      quebrasDe(no).forEach(q => {
        if (q.getAttribute('t') !== 'p') return saida.push(el('br'));
        saida.push(el('div', {className: 'xv-pagina'}, 'nova página'), ...[...q.children].flatMap(montar));
      });
      return saida;
    }
    const dentro = [...no.children].flatMap(montar);
    return NOMES[no.nodeName] ? [el(no.nodeName === 's' ? 'span' : 'div', {className: `xv-${no.nodeName}`}, etiqueta(no, NOMES[no.nodeName]), ...dentro)] : dentro;
  };

  const desenharTexto = () => {
    const rolagem = folha.scrollTop;
    chips = new Map();
    folha.replaceChildren(...todos('text').flatMap(montar));
    corpo.replaceChildren(el('div', {className: 'xv-texto'}, el('div', {}, barraTexto, folha), inspetor));
    folha.scrollTop = rolagem;
    desenharInspetor();
  };
  const selecionar = (no, focar) => {
    chips.get(sel)?.classList.remove('sel');
    if (chips.get(sel)) chips.get(sel).tabIndex = -1;
    sel = no;
    digitando = null;
    const c = chips.get(no);
    if (c) { c.classList.add('sel'); c.tabIndex = 0; c.scrollIntoView({block: 'nearest'}); if (focar) c.focus(); }
    avisar('');
    desenharInspetor();
  };
  const atualizarChip = w => { const velho = chips.get(w); velho?.replaceWith(chip(w)); };

  // ---------------------------------------------------------------- texto: operações
  const novaPalavra = (texto, quebra, base) => criar('w', {id: novoId('w')}, base + '  ', criar('o', {}, texto, ...(quebra ? [criar('bk', {t: quebra, id: novoId('bk')})] : [])), base);
  /** Cada espaço separa palavras; cada Enter vira quebra de linha. */
  const inserirPalavras = (texto, colocar, base) => {
    const linhas = texto.split('\n').map(l => l.trim().split(/\s+/).filter(Boolean)).filter(l => l.length);
    let ultima = null;
    linhas.forEach((l, i) => l.forEach((p, j) => {
      const w = novaPalavra(p, j === l.length - 1 && i < linhas.length - 1 ? 'l' : null, base);
      ultima ? inserirDepois(ultima, w) : colocar(w);
      ultima = w;
    }));
    return ultima;
  };
  const limparVazios = no => {
    while (no && ['s', 'p', 'sc', 'sce'].includes(no.nodeName) && !no.children.length) { const pai = no.parentElement; retirar(no); no = pai; }
  };
  /** Antes de apagar, passa as quebras para a palavra vizinha: sem isso os fac-símiles sairiam do lugar. */
  const salvarQuebras = (palavras, tipos) => {
    const quebras = palavras.flatMap(quebrasDe).filter(q => tipos.includes(q.getAttribute('t')) || q.children.length);
    if (!quebras.length) return true;
    const antes = vizinha(palavras[0], -1), depois = vizinha(palavras.at(-1), 1);
    if (antes) gravarPecas(antes, [...pecas(antes), ...quebras]);
    else if (depois) gravarPecas(depois, [...quebras, ...pecas(depois)]);
    return !!(antes || depois);
  };
  const apagar = no => {
    const palavras = no.nodeName === 'w' ? [no] : palavrasDe(no).filter(w => escopo(w) === (no.nodeName === 'sce' ? no : no.closest('sce, te, text')));
    const texto = no.closest('text');
    if (!palavrasDe(texto).some(w => w !== no && !no.contains(w) && escopo(w).nodeName === 'text')) return avisar('O texto precisa ter pelo menos uma palavra.');
    if (no.nodeName !== 'w' && !confirm(`Apagar este trecho, com ${palavras.length} ${palavras.length === 1 ? 'palavra' : 'palavras'}? As quebras de página são mantidas.`)) return;
    aplicar(() => {
      const proxima = palavras.length && (vizinha(palavras.at(-1), 1) || vizinha(palavras[0], -1));
      if (palavras.length && no.nodeName !== 'sce') salvarQuebras(palavras, no.nodeName === 'w' ? ['l', 'p', 'c'] : ['p']);
      const pai = no.parentElement;
      retirar(no);
      limparVazios(pai);
      sel = proxima || null;
    });
  };
  /** Divide o elemento pai a partir de "no" e devolve o novo irmão. */
  const separar = no => {
    const pai = no.parentElement;
    if (pai.firstElementChild === no) return pai;
    const novo = criar(pai.nodeName, {id: novoId(pai.nodeName)});
    const inicio = recuo(no) ? no.previousSibling : no;
    const mover = []; for (let x = inicio; x; x = x.nextSibling) mover.push(x);
    novo.append(...mover);
    if (recuo(pai)) pai.append(recuo(pai));
    inserirDepois(pai, novo);
    return novo;
  };
  const unirAoAnterior = no => aplicar(() => {
    const anterior = no.previousElementSibling;
    if (anterior.lastChild?.nodeType === 3 && !anterior.lastChild.data.trim()) anterior.lastChild.remove();
    anterior.append(...no.childNodes);
    retirar(no);
    sel = anterior;
  });
  const dividirPalavra = (w, posicao) => {
    const lista = pecas(w);
    if (posicao <= 0 || posicao >= lista.length) return avisar('Ponha o cursor no meio do original, no ponto em que a palavra deve ser dividida.');
    aplicar(() => {
      const nova = novaPalavra('', null, recuo(w));
      gravarPecas(w, lista.slice(0, posicao));
      gravarPecas(nova, lista.slice(posicao));
      inserirDepois(w, nova);
    });
    avisar(filhos(w, 'e', 'm').length ? 'As edições ficaram na primeira parte: confira as duas palavras.' : '');
  };
  const juntarPalavra = w => {
    const outra = w.nextElementSibling;
    aplicar(() => {
      const limpo = x => pecas(x).filter(p => typeof p === 'string').join('');
      const forma = (x, t) => filhos(x, 'e').find(e => e.getAttribute('t') === t)?.textContent ?? limpo(x);
      const tipos = [...new Set([...filhos(w, 'e'), ...filhos(outra, 'e')].map(e => e.getAttribute('t')))];
      const novas = tipos.map(t => [t, forma(w, t) + forma(outra, t)]);
      gravarPecas(w, [...pecas(w), ...pecas(outra)]);
      filhos(w, 'e').forEach(retirar);
      novas.forEach(([t, v]) => inserirNaPalavra(w, criar('e', {t}, v)));
      filhos(outra, 'm', 'comment', 'ref').forEach(f => inserirNaPalavra(w, f));
      if (!w.getAttribute('t')) atributo(w, 't', outra.getAttribute('t'));
      retirar(outra);
    });
    avisar('Palavras juntadas: confira as edições.');
  };
  /** <e> depois de <o>; o resto no fim. */
  const inserirNaPalavra = (w, novo) => {
    const ref = novo.nodeName === 'e' ? filhos(w, 'o', 'e').at(-1) : w.lastElementChild;
    ref ? inserirDepois(ref, novo) : w.append(novo);
  };

  // ---------------------------------------------------------------- texto: painel lateral
  const sugestoes = (id, valores) => el('datalist', {id}, ...[...new Set(valores)].sort((a, b) => a.localeCompare(b)).map(v => el('option', {value: v})));
  const campoDescritor = no => {
    const campo = el('input', {className: 'form-control', value: no.getAttribute('t') || '', autocomplete: 'off'});
    campo.setAttribute('list', 'xv-descritores');
    campo.oninput = () => {
      guardarDigitacao(campo);
      atributo(no, 't', campo.value.trim());
      if (no.nodeName === 'w') atualizarChip(no);
      else { const velho = chips.get(no); velho?.replaceWith(etiqueta(no, NOMES[no.nodeName])); }
    };
    return el('div', {}, rotulado('Descritor paleográfico', campo), sugestoes('xv-descritores', [...dados.descritores[no.nodeName === 'w' ? 'w' : 'bloco'], ...todos(no.nodeName).map(x => x.getAttribute('t')).filter(Boolean)]));
  };
  const formularioInserir = (titulo, aoInserir) => {
    const area = el('textarea', {className: 'form-control serifa fs-5', rows: 3, spellcheck: false, ariaLabel: titulo});
    const caixa = el('div', {className: 'xv-inserir'}, el('strong', {}, titulo), area, el('div', {className: 'form-text mb-2'}, 'Espaço separa as palavras; Enter marca quebra de linha.'),
      botao('check-lg', 'Inserir', () => {
        if (!area.value.trim()) return area.focus();
        aplicar(() => { sel = aoInserir(area.value) || sel; });
      }, 'btn-map'), ' ', botao('x-lg', 'Cancelar', () => caixa.remove(), 'btn-outline-secondary'));
    inspetor.querySelector('.xv-inserir')?.remove();
    inspetor.querySelector('.xv-acoes').after(caixa);
    area.focus();
  };
  const acoes = (...b) => el('div', {className: 'xv-acoes'}, ...b);
  const cabecalho = (titulo, ...extra) => el('div', {className: 'd-flex align-items-center gap-2 mb-3'}, el('h2', {className: 'h4 mb-0 me-auto'}, titulo), ...extra);

  const inspetorPalavra = w => {
    const campo = el('input', {className: 'form-control serifa fs-5', value: original(w), autocomplete: 'off', spellcheck: false, id: 'xv-original'});
    let cursor = campo.value.length;
    const lembrar = () => { cursor = campo.selectionStart; };
    ['keyup', 'click', 'select', 'blur'].forEach(ev => campo.addEventListener(ev, lembrar));
    const gravar = texto => {
      const livres = quebrasDe(w);
      const lista = texto.split('').map(c => {
        const i = livres.findIndex(q => simboloDe(q) === c);
        if (i >= 0) return livres.splice(i, 1)[0];
        const t = Object.keys(SIMBOLO).find(k => SIMBOLO[k] === c);
        return t ? criar('bk', {t, id: novoId('bk')}) : c;
      });
      if (livres.some(q => q.children.length || simboloDe(q) === '◇')) {
        campo.value = original(w);
        return avisar('Esta quebra de página tem cabeçalho ou rodapé. Apague antes o cabeçalho.');
      }
      guardarDigitacao(campo);
      gravarPecas(w, lista);
      // quebra muda o desenho da página; texto comum só muda a palavra
      const marcas = quebrasDe(w).length;
      marcas !== quebras ? desenharFolha() : atualizarChip(w);
      quebras = marcas;
    };
    let quebras = quebrasDe(w).length;
    campo.oninput = () => { lembrar(); gravar(campo.value); };
    const quebrar = t => {
      campo.value = campo.value.slice(0, cursor) + SIMBOLO[t] + campo.value.slice(cursor);
      cursor++;
      gravar(campo.value);
      campo.focus();
      campo.setSelectionRange(cursor, cursor);
    };

    const linhaEdicao = e => {
      const t = e.getAttribute('t'), tipos = {...dados.etiquetas};
      if (!tipos[t]) tipos[t] = t;
      const tipo = el('select', {className: 'form-select', ariaLabel: 'Tipo da edição'}, ...Object.entries(tipos).map(([k, n]) => el('option', {value: k}, `${n} (${k})`)));
      tipo.value = t;
      tipo.onchange = () => { guardar(); e.setAttribute('t', tipo.value); atualizarChip(w); };
      const forma = el('input', {className: 'form-control serifa fs-5', value: e.textContent, spellcheck: false, ariaLabel: 'Forma editada'});
      forma.oninput = () => { guardarDigitacao(forma); e.textContent = forma.value; atualizarChip(w); };
      return el('div', {className: 'input-group mb-2 xv-edicao'}, tipo, forma, botao('x-lg', '', () => aplicar(() => retirar(e)), 'btn-outline-danger', 'Remover edição'));
    };
    const adicionarEdicao = () => {
      const usados = filhos(w, 'e').map(e => e.getAttribute('t'));
      const t = ['mod', 'atu', 'exp', 'gra', 'seg', 'jun', ...Object.keys(dados.etiquetas)].find(x => !usados.includes(x));
      aplicar(() => inserirNaPalavra(w, criar('e', {t}, pecas(w).filter(p => typeof p === 'string').join(''))));
      const nova = inspetor.querySelectorAll('.xv-edicao input');
      nova[filhos(w, 'e').length - 1]?.select();
    };
    const linhaMorfologia = m => {
      const v = el('input', {className: 'form-control', value: m.getAttribute('v'), placeholder: 'Etiqueta (ex.: VB-D)', ariaLabel: 'Etiqueta morfológica'});
      const parte = el('input', {className: 'form-control', value: m.textContent, placeholder: 'Parte da palavra', ariaLabel: 'Parte da palavra'});
      v.oninput = () => { guardarDigitacao(v); m.setAttribute('v', v.value.trim()); };
      parte.oninput = () => { guardarDigitacao(parte); m.textContent = parte.value; };
      return el('div', {className: 'input-group mb-2 xv-morfologia'}, v, parte, botao('x-lg', '', () => aplicar(() => retirar(m)), 'btn-outline-danger', 'Remover etiqueta'));
    };
    const comentario = filho(w, 'comment');
    const caixaComentario = () => {
      const area = el('textarea', {className: 'form-control', rows: 3, value: comentario.textContent});
      area.oninput = () => { guardarDigitacao(area); comentario.textContent = area.value; };
      return el('div', {}, rotulado('Comentário', area), botao('x-lg', 'Remover comentário', () => aplicar(() => retirar(comentario)), 'btn-link text-danger p-0 mb-3'));
    };
    const secao = (titulo, ...b) => el('div', {className: 'd-flex justify-content-between align-items-center mt-3 mb-2'}, el('strong', {}, titulo), ...b);
    const proxima = w.nextElementSibling?.nodeName === 'w';
    return [
      cabecalho('Palavra', botao('arrow-left', '', () => vizinha(w, -1) && selecionar(vizinha(w, -1)), 'btn-outline-secondary', 'Palavra anterior'), botao('arrow-right', '', () => vizinha(w, 1) && selecionar(vizinha(w, 1)), 'btn-outline-secondary', 'Próxima palavra')),
      rotulado('Original', campo, `${SIMBOLO.l} quebra de linha, ${SIMBOLO.p} de página, ${SIMBOLO.c} de coluna.`),
      el('div', {className: 'd-flex flex-wrap gap-1 mb-2'}, el('span', {className: 'small align-self-center'}, 'Quebrar no cursor:'), ...Object.keys(SIMBOLO).map(t => botao('plus-lg', NOME_QUEBRA[t], () => quebrar(t)))),
      secao('Edições', botao('plus-lg', 'Edição', adicionarEdicao)), ...filhos(w, 'e').map(linhaEdicao),
      secao('Morfologia', botao('plus-lg', 'Etiqueta', () => { aplicar(() => inserirNaPalavra(w, criar('m', {v: '?'}))); [...inspetor.querySelectorAll('.xv-morfologia')].at(-1)?.querySelector('input').select(); })),
      ...filhos(w, 'm').filter(m => m.hasAttribute('v')).map(linhaMorfologia),
      el('div', {className: 'mt-3'}, campoDescritor(w)),
      comentario ? caixaComentario() : botao('chat-left-text', 'Adicionar comentário', () => { aplicar(() => inserirNaPalavra(w, criar('comment'))); inspetor.querySelector('textarea')?.focus(); }, 'btn-link p-0'),
      secao('Mexer no texto'),
      acoes(
        botao('box-arrow-in-left', 'Inserir antes', () => formularioInserir('Inserir antes desta palavra', t => inserirPalavras(t, n => inserirAntes(w, n), recuo(w)))),
        botao('box-arrow-in-right', 'Inserir depois', () => formularioInserir('Inserir depois desta palavra', t => inserirPalavras(t, n => inserirDepois(w, n), recuo(w)))),
        botao('scissors', 'Dividir no cursor', () => dividirPalavra(w, cursor)),
        proxima ? botao('link-45deg', 'Juntar com a próxima', () => juntarPalavra(w)) : null,
        ehFrase(w) && w.previousElementSibling ? botao('text-indent-left', 'Nova frase a partir daqui', () => aplicar(() => separar(w))) : null,
        ehFrase(w) && w.parentElement.parentElement.nodeName === 'p' && (w.previousElementSibling || w.parentElement.previousElementSibling) ? botao('paragraph', 'Novo parágrafo a partir daqui', () => aplicar(() => separar(separar(w)))) : null,
        botao('trash', 'Apagar palavra', () => apagar(w), 'btn-outline-danger')),
    ];
  };

  const inspetorBloco = no => {
    const tipo = no.nodeName, anterior = no.previousElementSibling?.nodeName === tipo;
    const recuoInterno = () => recuo(no) + '  ';
    const novoDepois = texto => {
      if (tipo === 's') {
        const s = criar('s', {id: novoId('s')}, recuoInterno());
        inserirDepois(no, s);
        const ultima = inserirPalavras(texto, w => s.append(w), recuoInterno());
        s.append(recuo(no));
        return ultima;
      }
      const p = criar('p', {id: novoId('p')}, recuoInterno()), s = criar('s', {id: novoId('s')}, recuoInterno() + '  ');
      inserirDepois(no, p);
      p.append(s);
      const ultima = inserirPalavras(texto, w => s.append(w), recuoInterno() + '  ');
      s.append(recuoInterno());
      p.append(recuo(no));
      return ultima;
    };
    const fim = palavrasDe(no).filter(w => escopo(w) === no.closest('sce, te, text')).at(-1);
    return [
      cabecalho(NOMES[tipo]), campoDescritor(no),
      acoes(
        fim && ['s', 'p'].includes(tipo) ? botao('plus-lg', 'Palavras no fim', () => formularioInserir('Acrescentar no fim', t => inserirPalavras(t, n => inserirDepois(fim, n), recuo(fim)))) : null,
        ['s', 'p'].includes(tipo) ? botao('plus-lg', tipo === 's' ? 'Nova frase depois' : 'Novo parágrafo depois', () => formularioInserir(tipo === 's' ? 'Nova frase' : 'Novo parágrafo', novoDepois)) : null,
        anterior && tipo !== 'sce' ? botao('link-45deg', 'Unir ao anterior', () => unirAoAnterior(no)) : null,
        botao('trash', 'Apagar', () => apagar(no), 'btn-outline-danger')),
    ];
  };
  const desenharInspetor = () => inspetor.replaceChildren(aviso, ...(!sel || !doc.contains(sel)
    ? [el('p', {className: 'text-muted mb-0'}, 'Clique em uma palavra para editar, ou no rótulo de uma frase ou parágrafo. As setas ← → passam de palavra em palavra.')]
    : sel.nodeName === 'w' ? inspetorPalavra(sel) : inspetorBloco(sel)));
  const desenharFolha = () => { const r = folha.scrollTop; chips = new Map(); folha.replaceChildren(...todos('text').flatMap(montar)); folha.scrollTop = r; };

  // ---------------------------------------------------------------- tela
  const corpo = el('div'), folha = el('div', {className: 'xv-folha'}), inspetor = el('aside', {className: 'xv-inspetor', ariaLabel: 'Edição do trecho selecionado'});
  const aviso = el('div', {className: 'alert alert-warning py-2 small', hidden: true});
  aviso.setAttribute('role', 'status');
  const botaoDesfazer = botao('arrow-counterclockwise', 'Desfazer', voltar, 'btn-outline-secondary');
  const busca = el('input', {type: 'search', className: 'form-control form-control-sm', placeholder: 'Localizar palavra e Enter', ariaLabel: 'Localizar palavra no texto'});
  const barraTexto = el('div', {className: 'd-flex gap-2 mb-2'}, busca);
  busca.onkeydown = e => {
    if (e.key !== 'Enter') return;
    e.preventDefault(); // não envia o formulário
    const alvo = busca.value.trim().toLowerCase(), lista = todos('w'), inicio = lista.indexOf(sel) + 1;
    const achada = alvo && [...lista.slice(inicio), ...lista.slice(0, inicio)].find(w => [pecas(w).filter(p => typeof p === 'string').join(''), ...filhos(w, 'e').map(x => x.textContent)].some(t => t.toLowerCase().includes(alvo)));
    achada ? selecionar(achada) : avisar('Nenhuma palavra encontrada.');
    if (achada) chips.get(achada)?.scrollIntoView({block: 'center'});
  };
  folha.onclick = e => { const c = e.target.closest('.xv-w, .xv-etiqueta'); if (c) selecionar(c.alvo, true); };
  folha.onkeydown = e => {
    if (sel?.nodeName !== 'w' || !e.target.closest('.xv-w')) return;
    const passo = {ArrowRight: 1, ArrowLeft: -1}[e.key];
    if (passo && vizinha(sel, passo)) { e.preventDefault(); selecionar(vizinha(sel, passo), true); }
    if (e.key === 'Enter') { e.preventDefault(); document.getElementById('xv-original')?.select(); }
  };
  // Enter em um campo do editor não pode enviar o formulário inteiro
  raiz.addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.tagName === 'INPUT') e.preventDefault(); });

  const ABAS = {dados: 'Dados do documento', texto: 'Texto'};
  const abas = el('div', {className: 'nav nav-pills gap-1'});
  const desenhar = () => {
    const temTexto = todos('text').length > 0;
    if (!aba || (aba === 'texto' && !temTexto)) aba = temTexto ? 'texto' : 'dados';
    abas.replaceChildren(...Object.entries(ABAS).filter(([a]) => a !== 'texto' || temTexto).map(([a, nome]) => el('button', {type: 'button', className: `nav-link${a === aba ? ' active' : ''}`, onclick: () => { aba = a; digitando = null; desenhar(); }}, nome)));
    if (sel && !doc.contains(sel)) sel = null;
    aba === 'texto' ? desenharTexto() : desenharDados();
  };
  raiz.replaceChildren(el('div', {className: 'd-flex flex-wrap gap-2 align-items-center mb-3'}, abas, el('span', {className: 'ms-auto'}, botaoDesfazer)), corpo);

  return {
    carregar(texto) {
      const {d, erro} = ler(texto);
      if (erro) return erro;
      doc = d;
      prefixo = (/^[\s\S]*?(?=<[A-Za-z])/.exec(texto.replace(/^﻿/, '').trimStart()) || [''])[0];
      sel = recente = digitando = null;
      desfazer = [];
      mudou = false;
      botaoDesfazer.disabled = true;
      desenhar();
      return null;
    },
    texto: serializar,
    alterado: () => mudou,
  };
};
