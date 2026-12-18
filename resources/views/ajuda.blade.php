@extends('layouts.app')
@section('title', 'Ajuda')
@section('descricao', 'Guia de uso do M.A.P.: o que há no acervo, como pesquisar, o que são os XML e suas formas de leitura, e como cadastrar fichas, textos e arquivos.')
@section('content')
@php($exemplo = ['diplomatica' => 'francisca Snor hũa carta', 'semidiplomatica' => 'francisca Senhor hua carta', 'atualizada' => 'francisca Senhor uma carta', 'modernizada' => 'Francisca Senhor uma carta'])
@php($topicos = ['onde-ir' => 'Onde ir', 'acervo' => 'O que é o acervo', 'pesquisar' => 'Como pesquisar', 'ficha' => 'O que há em uma ficha', 'xml' => 'O que são os XML', 'visualizacoes' => 'Como ler um XML', 'baixar' => 'O que dá para baixar', 'entrar' => 'Entrar para editar', 'cadastrar' => 'O que dá para cadastrar', 'nova-ficha' => 'Cadastrar uma ficha, passo a passo', 'campos' => 'O que escrever em cada campo', 'editar-texto' => 'Como editar um texto', 'arquivos' => 'O que são os arquivos', 'desfazer' => 'Visibilidade e como desfazer', 'glossario' => 'Glossário'])
<header class="faixa"><div class="container"><h1>Ajuda</h1>
  <p class="sub mb-0">O que existe no sistema, para que serve cada parte e onde clicar. Para ler e pesquisar não é preciso entrar; para cadastrar e editar, sim.</p></div></header>
<div class="container py-4 ajuda">
  <div class="row g-4 g-lg-5">
    <nav class="col-lg-3 nao-imprimir" aria-label="Tópicos da ajuda">
      <ul class="ajuda-indice">@foreach ($topicos as $id => $titulo)<li><a href="#{{ $id }}">{{ $titulo }}</a></li>@endforeach</ul>
    </nav>
    <div class="col-lg-9">

      <section id="onde-ir">
        <h2>{{ $topicos['onde-ir'] }}</h2>
        <div class="painel table-responsive"><table class="table mb-0">
          <thead><tr><th>Quero…</th><th>Vá em</th></tr></thead>
          <tbody>
            <tr><td>Conhecer as mulheres do acervo, sem saber o que procurar</td><td><a href="{{ route('mosaico') }}">Portal</a></td></tr>
            <tr><td>Procurar um nome, um lugar, um assunto ou uma palavra</td><td><a href="{{ route('catalogo.index') }}">Catálogo</a>, ou a busca no topo de qualquer página</td></tr>
            <tr><td>Ver de onde são os documentos</td><td><a href="{{ route('mapa') }}">Mapa</a></td></tr>
            <tr><td>Ler um documento transcrito</td><td><a href="{{ route('catalogo.index', ['edicao' => 1]) }}">Fichas com edição filológica</a>: abra uma e escolha a forma de leitura</td></tr>
            <tr><td>Ver ou baixar os dados em XML</td><td><a href="{{ route('xml.index') }}">XML</a></td></tr>
            <tr><td>Saber quem faz o projeto</td><td>Menu <strong>O projeto</strong></td></tr>
            <tr><td>Aprender a cadastrar uma ficha</td><td><a href="#nova-ficha">Passo a passo</a>, nesta página</td></tr>
            <tr><td>Cadastrar ou corrigir alguma coisa</td><td>@auth Menu <strong>Editar</strong> @else <a href="{{ route('login') }}">Entre com a senha única</a>; aparece o menu <strong>Editar</strong> @endauth</td></tr>
          </tbody>
        </table></div>
      </section>

      <section id="acervo">
        <h2>{{ $topicos['acervo'] }}</h2>
        <p>O acervo reúne documentos escritos por mulheres, ou que relatam a sua fala, na América Portuguesa entre 1500 e 1822: cartas, petições, denúncias, processos. Ele se organiza em três níveis:</p>
        <dl class="ajuda-lista">
          <dt>Ficha</dt><dd>A descrição de uma mulher (a <em>catalogada</em>) e do documento em que ela aparece. Cada ficha tem um código próprio, como 0031.</dd>
          <dt>Edição filológica</dt><dd>O texto do documento, transcrito palavra por palavra. Uma ficha pode ter nenhuma, uma ou várias edições (por exemplo, várias cartas).</dd>
          <dt>Arquivos</dt><dd>As imagens do manuscrito e os anexos que acompanham a ficha e a edição.</dd>
        </dl>
        <p>Cada catalogada tem um perfil, marcado por uma cor:</p>
        <ul class="list-unstyled">
          <li class="perfil-autora"><span class="bolinha"></span><strong>Autora:</strong> escreveu ou ditou o documento.</li>
          <li class="perfil-autora-indireta"><span class="bolinha"></span><strong>Autora indireta:</strong> o documento existe por vontade dela, como em requerimentos e petições.</li>
          <li class="perfil-nomeada"><span class="bolinha"></span><strong>Nomeada em documento primário:</strong> tem a fala relatada, mas não participa da autoria, como em processos inquisitoriais.</li>
          <li class="perfil-outro"><span class="bolinha"></span><strong>Sem perfil:</strong> ainda não informado.</li>
        </ul>
      </section>

      <section id="pesquisar">
        <h2>{{ $topicos['pesquisar'] }}</h2>
        <dl class="ajuda-lista">
          <dt><a href="{{ route('mosaico') }}">Portal</a></dt><dd>Um mosaico com uma frase ou o nome de cada catalogada. Filtre por perfil ou por nome e clique na frase para abrir a ficha.</dd>
          <dt><a href="{{ route('catalogo.index') }}">Catálogo</a></dt><dd>A busca procura na ficha e também dentro do texto das edições. Acentos e maiúsculas não fazem diferença; com várias palavras, aparecem só as fichas que têm todas. Dá para filtrar por perfil, tipo de documento, arquivo de guarda e período, e ordenar por nome, ano ou código.</dd>
          <dt><a href="{{ route('mapa') }}">Mapa</a></dt><dd>Cada círculo é um lugar, e quanto maior, mais fichas. Clique nele para ver os nomes. Vale o local de escrita; sem ele, o de nascimento ou o de morada. Fichas sem coordenadas não aparecem no mapa.</dd>
        </dl>
      </section>

      <section id="ficha">
        <h2>{{ $topicos['ficha'] }}</h2>
        <p>No alto ficam o nome, o perfil, o ano e um trecho do documento. Abaixo vêm a imagem, o resumo do conteúdo, as edições para ler e os dados, agrupados assim:</p>
        <ul>
          @foreach (config('map.secoes') as $secao => $titulo)
            @continue($secao === 'controle')
            <li><strong>{{ $titulo }}</strong>: {{ [
              'catalogada' => 'nomes e grafias, qualificação social, idade, estado civil.',
              'nascimento' => 'local de nascimento, filhas e filhos.',
              'bibliografia' => 'onde ela já foi mencionada em livros e estudos.',
              'documento' => 'tipo, tema, descrição, e o arquivo em que o original está guardado.',
              'datacao' => 'datas do documento e se foram deduzidas.',
              'escrita' => 'onde o documento foi escrito.',
              'morada' => 'onde ela vivia.',
              'edicao' => 'quem editou o texto, outras mulheres citadas, trabalhos feitos a partir dele.',
            ][$secao] ?? 'outros dados da ficha.' }}</li>
          @endforeach
        </ul>
        <p>Só aparece o que foi preenchido. No fim da página estão os anexos, a forma de citar e o XML da ficha para baixar. As setas no alto levam à ficha anterior e à próxima.</p>
      </section>

      <section id="xml">
        <h2>{{ $topicos['xml'] }}</h2>
        <p>XML é um arquivo de texto em que cada informação vem identificada por uma etiqueta. Aqui ele é o original dos dados: as páginas do portal, do catálogo e das edições são montadas a partir dele. Você não precisa conhecer XML para usar o sistema; ele interessa a quem quer guardar, analisar ou reaproveitar os dados.</p>
        <p>Um XML do M.A.P. pode ter duas partes:</p>
        <dl class="ajuda-lista">
          <dt>Metadados (a ficha)</dt><dd>Pares de nome e valor. Um traço (-) quer dizer campo vazio.
            <pre>&lt;meta&gt;&lt;n&gt;ano_escrita&lt;/n&gt;&lt;v&gt;1750&lt;/v&gt;&lt;/meta&gt;</pre></dd>
          <dt>Texto (a hiperedição)</dt><dd>Cada palavra guarda a forma original e as intervenções feitas sobre ela. Neste exemplo, a palavra original é “Snor” e a abreviatura foi expandida para “Senhor”:
            <pre>&lt;w id="w2"&gt;&lt;o&gt;Snor&lt;/o&gt;&lt;e t="exp"&gt;Senhor&lt;/e&gt;&lt;/w&gt;</pre></dd>
        </dl>
        <p>Na página <a href="{{ route('xml.index') }}">XML</a> há uma linha para cada arquivo. Você pode mostrar só os que <a href="{{ route('xml.index', ['mostrar' => 'texto']) }}">têm texto editado</a> ou só os que <a href="{{ route('xml.index', ['mostrar' => 'ficha']) }}">têm apenas a ficha</a>. Quando a ficha tem mais de uma edição, o número vem no nome: 0031-2.xml.</p>
      </section>

      <section id="visualizacoes">
        <h2>{{ $topicos['visualizacoes'] }}</h2>
        <p>Como cada palavra guarda várias formas, o mesmo XML pode ser lido de até quatro maneiras, da letra do manuscrito ao português de hoje. Veja a mesma frase, criada como exemplo, em cada uma:</p>
        <div class="painel table-responsive"><table class="table mb-0">
          <thead><tr><th>Leitura</th><th>O que é</th><th>Exemplo</th></tr></thead>
          <tbody>@foreach (config('map.camadas') as $c => $info)<tr><th scope="row">{{ $info['rotulo'] }}</th><td>{{ $info['descricao'] }}</td><td class="serifa fs-5">{{ $exemplo[$c] ?? '' }}</td></tr>@endforeach</tbody>
        </table></div>
        <p>A diplomática existe sempre. As outras só aparecem quando o texto tem as intervenções correspondentes. Na página <a href="{{ route('xml.index') }}">XML</a>, escolha na coluna <strong>Ver em HTML</strong>; dentro da edição, troque pelos botões no alto do texto.</p>
        <p>Na página da edição você encontra ainda:</p>
        <ul>
          <li><strong>Fac-símile ao lado do texto</strong>, quando há imagem da página. Clique nela para ver em tamanho real.</li>
          <li><strong>Palavras coloridas</strong>: foram editadas. Passe o mouse, ou toque, para ver a forma original e o que mudou. <strong>Destacar editadas</strong> liga e desliga a cor.</li>
          <li><strong>Palavras com sublinhado pontilhado</strong>: têm comentário.</li>
          <li><strong>Descritores</strong>: realça partes do documento, como assinatura, datação, rasura e nomes de lugar.</li>
        </ul>
        <p>Para ver o XML puro, sem formatação, use <strong>Ver</strong> na coluna XML.</p>
      </section>

      <section id="baixar">
        <h2>{{ $topicos['baixar'] }}</h2>
        <div class="painel table-responsive"><table class="table mb-0">
          <thead><tr><th>O quê</th><th>Onde</th></tr></thead>
          <tbody>
            <tr><td>Todas as fichas em um só arquivo (MAP.xml), sem o texto das edições</td><td><a href="{{ route('catalogo.xml', ['baixar' => 1]) }}">Baixar o catálogo inteiro</a></td></tr>
            <tr><td>Uma ficha em XML</td><td>No fim da página da ficha</td></tr>
            <tr><td>Ficha e texto em XML</td><td>Na edição, <strong>Baixar › XML completo</strong></td></tr>
            <tr><td>O texto em uma das leituras (.txt)</td><td>Na edição, <strong>Baixar › Texto</strong></td></tr>
            <tr><td>O texto com a classe gramatical de cada palavra (.txt)</td><td>Na edição, <strong>Baixar › Texto com anotação morfossintática</strong>, quando houver</td></tr>
          </tbody>
        </table></div>
        <p>O conteúdo pode ser compartilhado e adaptado com crédito e sem fins comerciais. Cada ficha e cada edição traz a forma de citar.</p>
      </section>

      <section id="entrar">
        <h2>{{ $topicos['entrar'] }}</h2>
        <p>Para cadastrar e editar, clique em <strong>Entrar com senha única</strong>, no alto da página, e use o seu número USP e a sua senha. Só entra quem foi autorizado: a lista fica em <strong>Editar › Acessos</strong>, onde qualquer pessoa da equipe pode liberar um número USP ou bloquear quem não deve mais entrar. Ao voltar, aparecem o menu <strong>Editar</strong> e os botões de edição nas fichas, nas edições e na lista de XML.</p>
        <p>Quem entra pode criar e alterar qualquer item, inclusive os feitos por outras pessoas. As alterações de fichas, textos e páginas ficam registradas no histórico, com nome e data.</p>
        @guest<p><a class="btn btn-map" href="{{ route('login') }}">Entrar com senha única</a></p>@endguest
      </section>

      <section id="cadastrar">
        <h2>{{ $topicos['cadastrar'] }}</h2>
        <p>Estes caminhos exigem ter entrado no sistema.</p>

        <div class="painel table-responsive"><table class="table mb-0">
          <thead><tr><th>Tenho…</th><th>Cadastre como</th></tr></thead>
          <tbody>
            <tr><td>Uma mulher e um documento que ainda não estão no catálogo</td><td><a href="#nova-ficha">Nova ficha</a></td></tr>
            <tr><td>Um ou vários arquivos XML prontos</td><td><a href="#por-xml">Carregar XML</a></td></tr>
            <tr><td>A transcrição de um documento cuja ficha já existe</td><td><a href="#nova-edicao">Edição, dentro da ficha</a></td></tr>
            <tr><td>Fotos do manuscrito, uma capa ou um anexo</td><td><a href="#arquivos">Arquivo, na ficha ou na edição</a></td></tr>
            <tr><td>Um texto sobre o projeto, uma notícia ou um manual</td><td><a href="#nova-pagina">Página</a> ou <a href="#arquivos">Biblioteca</a></td></tr>
          </tbody>
        </table></div>
        <p>Antes de criar uma ficha, <a href="{{ route('catalogo.index') }}">procure o nome no catálogo</a>, também em outras grafias, para não cadastrar a mesma mulher duas vezes.</p>

        <h3 id="por-xml">Fichas e textos, por arquivo XML</h3>
        <ol>
          <li>Abra <a href="{{ route('importar') }}">Editar › Carregar XML</a> e escolha um ou vários arquivos. Servem o catálogo com várias fichas, a ficha com o texto ou só o texto feito no eDictor.</li>
          <li>Se o arquivo tiver só o texto, escolha a <strong>ficha de destino</strong> ou comece o nome do arquivo pelo código (0031.xml).</li>
          <li>Para fichas que já existem, decida entre <strong>atualizar só os campos preenchidos</strong> no XML, a opção mais segura, e <strong>substituir tudo</strong>, que apaga da ficha os campos vazios no XML.</li>
          <li>Clique em <strong>Carregar</strong> e leia o resumo: ele diz o que foi criado, o que mudou e o que deu erro em cada arquivo.</li>
        </ol>

        <h3 id="nova-edicao">Uma edição em uma ficha que já existe</h3>
        <p>Na ficha, clique em <strong>Editar ficha e arquivos</strong>, desça até <strong>Edições (texto em XML)</strong> e envie o XML. Em seguida o sistema abre a tela para enviar os fac-símiles.</p>

        <h3 id="nova-pagina">Uma página do site</h3>
        <p>Em <a href="{{ route('paginas.index') }}">Editar › Páginas</a> ficam os textos institucionais. Marque <strong>Mostrar no menu “O projeto”</strong> para que a página apareça no menu. Os botões <strong>Imagem</strong> e <strong>Arquivo</strong> abrem a Biblioteca: escolha algo já enviado ou envie do computador ali mesmo. Para trocar um arquivo por uma versão nova, clique nele dentro do texto e use <strong>Trocar arquivo</strong>.</p>
      </section>

      <section id="nova-ficha">
        <h2>{{ $topicos['nova-ficha'] }}</h2>
        <ol>
          <li><strong>Abra <a href="{{ route('registros.create') }}">Editar › Nova ficha</a>.</strong> O código M.A.P. já vem com o próximo número livre; mantenha-o, a não ser que a equipe tenha combinado outro.</li>
          <li><strong>Escreva o nome modernizado</strong>, na aba Catalogada. Além do código, é o único campo obrigatório.</li>
          <li><strong>Escolha o perfil documental</strong>: Autora, Autora indireta ou Nomeada. Ele define a cor da ficha e o filtro em que ela aparece.</li>
          <li><strong>Percorra as outras abas</strong> e preencha o que o documento permitir. O que você não souber fica em branco e não aparece na ficha. Estes campos fazem mais diferença para quem pesquisa:
            <ul>
              <li><strong>Ano de escrita</strong>, usado no filtro por período;</li>
              <li><strong>Tipo de documento</strong> e <strong>Arquivo de guarda</strong>, usados nos filtros do catálogo;</li>
              <li><strong>Descrição do conteúdo</strong>, o resumo em destaque na ficha;</li>
              <li><strong>Georreferenciamento do local de escrita</strong>, que põe a ficha no mapa.</li>
            </ul></li>
          <li><strong>Deixe “Visível no portal” desligado</strong> enquanto a ficha não estiver revisada. Assim, só quem entrou no sistema a vê.</li>
          <li><strong>Clique em Salvar ficha.</strong> A mesma tela reabre com mais duas partes no fim: <strong>Edições (texto em XML)</strong> e <strong>Capa e arquivos</strong>.</li>
          <li><strong>Envie a capa e os anexos</strong>, se houver, e depois o XML do texto. Ao enviar o XML, o sistema abre a tela dos fac-símiles.</li>
          <li><strong>Confira em “Ver no portal”.</strong> Se estiver tudo certo, volte em <strong>Editar ficha e arquivos</strong>, ligue <strong>Visível no portal</strong> e salve.</li>
        </ol>
        <p>Pode salvar com a ficha incompleta e continuar outro dia: ela fica em <a href="{{ route('catalogo.index', ['situacao' => 'ocultas']) }}">Editar › Fichas ocultas</a>. Se errar, o <a href="#desfazer">histórico</a> permite voltar atrás.</p>

        <h3>Três campos do alto do formulário</h3>
        <dl class="ajuda-lista">
          <dt>Código M.A.P.</dt><dd>Identifica a ficha no endereço e no XML. Evite mudá-lo depois: os links já divulgados deixam de funcionar.</dd>
          <dt>Frase no mosaico do portal</dt><dd>O que aparece na página Portal. Em branco, o sistema usa o trecho de nomeação, se for curto, ou o nome.</dd>
          <dt>Referência bibliográfica</dt><dd>A referência do documento, mostrada na ficha.</dd>
        </dl>
      </section>

      <section id="campos">
        <h2>{{ $topicos['campos'] }}</h2>
        <p>Regras que valem para vários campos:</p>
        <ul>
          <li><strong>Mais de um valor:</strong> separe por ponto e vírgula. <em>crioula; forra; vendedeira</em></li>
          <li><strong>Forma modernizada e forma conservadora:</strong> a primeira é a grafia de hoje (<em>São Paulo</em>); a segunda copia o documento (<em>S. Paulo; Sm. Paulo</em>).</li>
          <li><strong>Unidade menor, intermediária e maior:</strong> vila, freguesia ou cidade; capitania, província ou estado; país ou reino.</li>
          <li><strong>Data deduzida:</strong> escreva entre colchetes, <em>[1775]</em>, e informe a inferência no campo próprio.</li>
          <li><strong>Coordenadas:</strong> primeiro a longitude, depois a latitude, com ponto decimal. <em>-46.6340788,-23.5501807,0</em>. Os mapas da internet costumam mostrar na ordem contrária.</li>
          <li><strong>Campos com sugestões:</strong> ao digitar, aparecem valores já usados. Prefira um deles, para que os filtros não separem a mesma coisa em dois nomes.</li>
          <li><strong>Não sabe?</strong> Deixe em branco, em vez de escrever “não consta”.</li>
        </ul>
        <p>Abra uma aba do formulário para ver os seus campos. As mesmas explicações aparecem embaixo de cada campo ao preencher.</p>
        @foreach (config('map.secoes') as $secao => $titulo)
          <details class="painel py-2 mb-2"><summary class="serifa fs-5">{{ $titulo }}</summary>
            @if ($secao === 'controle')<p class="mt-2">Uso da equipe: estes campos só aparecem para quem entrou no sistema.</p>@endif
            <dl class="ajuda-lista mt-3">
              @foreach (array_filter(config('map.campos'), fn ($c) => $c['secao'] === $secao) as $campo)
                <dt>{{ $campo['rotulo'] }}</dt>
                <dd>{{ $campo['ajuda'] ?? '' }}
                  @if (($campo['tipo'] ?? '') === 'opcao') Opções: {{ implode('; ', $campo['opcoes']) }}. @endif
                  @if (! empty($campo['exemplo'])) Ex.: <em>{{ $campo['exemplo'] }}</em> @endif</dd>
              @endforeach
            </dl></details>
        @endforeach
      </section>

      <section id="editar-texto">
        <h2>{{ $topicos['editar-texto'] }}</h2>
        <p>Na lista de <a href="{{ route('xml.index') }}">XML</a>, a coluna <strong>Editar</strong> leva a cada ferramenta:</p>
        <dl class="ajuda-lista">
          <dt>Campos da ficha</dt><dd>O formulário com os dados da catalogada e do documento.</dd>
          <dt>Palavras</dt><dd>Para corrigir uma palavra: clique nela, no próprio texto, e altere o original, as intervenções, o descritor ou a morfologia.</dd>
          <dt>Editar XML, modo Visual</dt><dd>Para incluir, dividir, juntar ou apagar palavras, abrir frases e parágrafos e acrescentar campos, sem escrever código.</dd>
          <dt>Editar XML, modo Código</dt><dd>O arquivo puro, para quem conhece XML. Aqui também dá para trocar tudo pelo conteúdo de um arquivo. Nada é gravado até clicar em <strong>Salvar XML</strong>, e um arquivo com erro é recusado.</dd>
          <dt>Fac-símiles</dt><dd>As imagens das páginas, o título, os créditos e a publicação da edição.</dd>
        </dl>
        <p>Se outra pessoa alterar o mesmo item enquanto você edita, o sistema avisa antes de gravar.</p>
      </section>

      <section id="arquivos">
        <h2>{{ $topicos['arquivos'] }}</h2>
        <p>São as imagens e os documentos enviados ao sistema. O lugar onde você envia define para que o arquivo serve:</p>
        <div class="painel table-responsive"><table class="table mb-0">
          <thead><tr><th>Tipo</th><th>Para que serve</th><th>Onde enviar</th></tr></thead>
          <tbody>
            <tr><th scope="row">Imagem de capa</th><td>Representa a ficha no catálogo. Vale a mais recente; sem capa, aparece a primeira página do fac-símile.</td><td>Editar ficha e arquivos › Capa e arquivos</td></tr>
            <tr><th scope="row">Documento ou anexo</th><td>Material ligado a uma ficha. Aparece para baixar no fim dela.</td><td>Editar ficha e arquivos › Capa e arquivos</td></tr>
            <tr><th scope="row">Fac-símile</th><td>Foto de uma página do manuscrito, mostrada ao lado do texto. O número da página liga a imagem ao texto. Ao enviar várias, elas são numeradas pela ordem do nome: img1, img2…</td><td>XML › Fac-símiles</td></tr>
            <tr><th scope="row">Biblioteca</th><td>Manuais, relatórios e imagens das páginas, organizados em pastas, sem ligação com uma ficha. Ficam públicos para quem tiver o link.</td><td><a href="{{ route('arquivos.index') }}">Editar › Biblioteca de arquivos</a></td></tr>
          </tbody>
        </table></div>
        <p>Cada arquivo pode ter até {{ intdiv(config('map.upload.maximo_kb'), 1024) }} MB. Capas e fac-símiles devem ser JPG, PNG, GIF ou WebP. Anexos e biblioteca aceitam {{ implode(', ', config('map.upload.extensoes')) }}.</p>
        <p>Não confunda com <strong>arquivo de guarda</strong>, o campo da ficha que diz em que instituição está o documento original, como a Torre do Tombo.</p>
      </section>

      <section id="desfazer">
        <h2>{{ $topicos['desfazer'] }}</h2>
        <ul>
          <li><strong>Ficha oculta:</strong> sem <strong>Visível no portal</strong>, só quem entrou vê a ficha, seus textos e seus arquivos. Elas estão em <a href="{{ route('catalogo.index', ['situacao' => 'ocultas']) }}">Editar › Fichas ocultas</a>.</li>
          <li><strong>Edição não publicada:</strong> uma edição nova já entra como publicada e aparece assim que a ficha estiver visível. Para escondê-la, desligue <strong>Publicada</strong> em <strong>XML › Fac-símiles</strong>.</li>
          <li><strong>Controle interno:</strong> esses campos só aparecem para quem entrou, inclusive no XML. Ao baixar um XML depois de entrar, confira-o antes de repassar: ele traz esses campos.</li>
          <li><strong>Histórico:</strong> em <a href="{{ route('historico.index') }}">Editar › Histórico</a>, <strong>O que mudou</strong> compara o antes e o depois de fichas, edições e páginas, e permite voltar ao estado anterior. Alterações seguidas da mesma pessoa no mesmo item, em até 30 minutos, contam como uma só.</li>
          <li><strong>Lixeira:</strong> fichas e edições excluídas podem ser restauradas em <a href="{{ route('lixeira') }}">Editar › Lixeira</a>.</li>
        </ul>
        <div class="alert alert-warning">Arquivos e páginas do site não passam pela lixeira: depois de excluídos, não há como recuperá-los pelo sistema.</div>
      </section>

      <section id="glossario">
        <h2>{{ $topicos['glossario'] }}</h2>
        <dl class="ajuda-lista">
          <dt>Catalogada</dt><dd>A mulher descrita em uma ficha.</dd>
          <dt>Código M.A.P.</dt><dd>O identificador da ficha. Aparece no endereço da página e no nome do XML.</dd>
          <dt>Descritor</dt><dd>Nota sobre uma palavra ou parte do texto: assinatura, rasura, nome de pessoa, anotação na margem.</dd>
          <dt>eDictor</dt><dd>Programa em que os textos são transcritos e anotados. O XML que ele gera pode ser carregado aqui.</dd>
          <dt>Edição filológica</dt><dd>Transcrição de um documento feita com critérios explícitos, que indica cada intervenção.</dd>
          <dt>Fac-símile</dt><dd>Imagem fiel da página do manuscrito.</dd>
          <dt>Hiperedição</dt><dd>Edição que guarda várias formas de cada palavra em um só arquivo e, por isso, permite várias leituras.</dd>
          <dt>Metadados</dt><dd>Os dados que descrevem a catalogada e o documento, isto é, os campos da ficha.</dd>
          <dt>Morfologia</dt><dd>A classificação gramatical das palavras.</dd>
          <dt>Rede documental</dt><dd>Outras catalogadas citadas no mesmo documento, com ligação para as fichas delas.</dd>
        </dl>
      </section>
    </div>
  </div>
</div>
@endsection
