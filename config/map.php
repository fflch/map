<?php

/*
 * Definição dos campos do XML do M.A.P. (pares <n>/<v> de <metadata generation="MAP">).
 *
 * Este arquivo comanda tudo: a ordem de exportação do XML, o formulário de edição
 * (rótulo, ajuda e exemplo vêm do Manual de Descrição Documental, 2025) e a ficha pública.
 * Para criar um campo novo basta acrescentá-lo aqui.
 *
 * chave => [
 *   n         nome da tag <n> no XML, quando difere da chave (há nomes repetidos no padrão:
 *             "publicar", "perfil_documental" e "informacoes_internas" aparecem duas vezes)
 *   secao     aba/bloco do formulário
 *   rotulo, ajuda, exemplo
 *   tipo      texto | longo | numero | url | lista (texto com sugestões) | opcao (select fechado)
 *   opcoes    valores fixos para lista/opcao (além dos já usados no banco)
 *   interno   true = só aparece na ficha para quem está logado
 *   opcional  true = só é exportado no XML quando preenchido (não fazia parte do padrão original)
 * ]
 */

$conservadora = 'Transcrever tal qual aparece no documento. Havendo mais de uma grafia, inserir todas, separadas por ponto e vírgula.';
$menor = 'Indicar a vila, freguesia ou cidade, na forma modernizada e corrente. Não preencher se o local não estiver explícito no documento.';
$media = 'Indicar a província, capitania ou estado, na forma modernizada e corrente.';
$maior = 'Indicar o país ou reino, na forma modernizada e corrente.';
$point = 'Coordenadas no formato longitude,latitude,altitude. Usadas para posicionar a ficha no mapa.';
$pessoas = 'Nome(s) completo(s). Havendo mais de uma pessoa, separar por ponto e vírgula.';

return [

    'secoes' => [
        'catalogada' => 'Catalogada',
        'nascimento' => 'Nascimento e família',
        'bibliografia' => 'Bibliografia',
        'documento' => 'Documento',
        'datacao' => 'Datação',
        'escrita' => 'Local de escrita',
        'morada' => 'Morada',
        'edicao' => 'Edição e pesquisa',
        'controle' => 'Controle interno',
    ],

    'campos' => [
        // ------------------------------------------------ Informações sobre a catalogada
        'codigo' => ['secao' => 'catalogada', 'rotulo' => 'Código', 'ajuda' => 'Composto pelo id e pelas iniciais do nome da catalogada. Em branco, é gerado automaticamente.', 'exemplo' => '97FL'],
        'nome_modernizado' => ['secao' => 'catalogada', 'rotulo' => 'Nome modernizado', 'ajuda' => 'Nome da catalogada em sua forma modernizada mais corrente. Para padronizar, pode-se consultar o portal Forebears (forebears.io).', 'exemplo' => 'Ana Isabel de Jesus'],
        'grafia_conservadora' => ['secao' => 'catalogada', 'rotulo' => 'Grafia conservadora do nome', 'ajuda' => 'Transcrever o nome tal qual aparece no documento. Havendo mais de uma grafia, inserir todas, separadas por ponto e vírgula.', 'exemplo' => 'Maria barbosa; ma barboza; Ma. Barbosa'],
        'trecho_nomeacao' => ['secao' => 'catalogada', 'tipo' => 'longo', 'rotulo' => 'Trecho modernizado de nomeação', 'ajuda' => 'Trecho modernizado do documento com o nome da mulher, seguido de informações pessoais sobre ela. Se for autora, um trecho em que se auto-defina ou auto-nomeie. Não usar [...] no início ou no final; usar apenas para separar dois trechos.', 'exemplo' => 'De vossa mercê, serva e criada, Ana Maria Cardosa'],
        'trecho_voz' => ['secao' => 'catalogada', 'tipo' => 'longo', 'rotulo' => 'Trecho modernizado da voz', 'ajuda' => 'Trecho em que a voz da mulher apareça de forma mais tocante. Preencher apenas quando ela é a autora intelectual do documento (geralmente cartas).', 'exemplo' => 'estando eu doente, sendo chamado para confessar-me, solicitou-me para pecar'],
        'detalhamento_perfil' => ['secao' => 'catalogada', 'tipo' => 'longo', 'rotulo' => 'Detalhamento do perfil', 'ajuda' => 'De modo sucinto, o motivo do envolvimento da catalogada com o documento. Se for autora, incluir a espécie documental; se for nomeada, explicar o motivo da nomeação.', 'exemplo' => 'Nomeada em processo inquisitorial, acusada de bruxaria'],
        'unidade_menor_nascimento' => ['secao' => 'nascimento', 'tipo' => 'lista', 'rotulo' => 'Unidade administrativa menor do nascimento', 'ajuda' => $menor, 'exemplo' => 'São Gonçalo'],
        'conservadora_menor_nascimento' => ['secao' => 'nascimento', 'rotulo' => 'Forma conservadora da unidade menor', 'ajuda' => $conservadora, 'exemplo' => 'S. Paulo; Sm. Paulo; Saõ Paulo'],
        'unidade_intermediaria_nascimento' => ['secao' => 'nascimento', 'tipo' => 'lista', 'rotulo' => 'Unidade administrativa intermediária do nascimento', 'ajuda' => $media, 'exemplo' => 'São Paulo'],
        'conservadora_intermediaria_nascimento' => ['secao' => 'nascimento', 'rotulo' => 'Forma conservadora da unidade intermediária', 'ajuda' => $conservadora, 'exemplo' => 'Cap.nia de S. Paulo'],
        'unidade_maior_nascimento' => ['secao' => 'nascimento', 'tipo' => 'lista', 'rotulo' => 'Unidade administrativa maior do nascimento', 'ajuda' => $maior, 'exemplo' => 'Brasil', 'opcoes' => ['Brasil', 'Portugal', 'Angola']],
        'conservadora_maior_nascimento' => ['secao' => 'nascimento', 'rotulo' => 'Forma conservadora da unidade maior', 'ajuda' => $conservadora, 'exemplo' => 'brazil'],
        'point_nascimento' => ['secao' => 'nascimento', 'rotulo' => 'Georreferenciamento do nascimento', 'ajuda' => $point, 'exemplo' => '-9.141995,38.7193978,0'],
        'total_filhs' => ['secao' => 'nascimento', 'tipo' => 'numero', 'rotulo' => 'Total de filhas e filhos'],
        'total_filhas' => ['secao' => 'nascimento', 'tipo' => 'numero', 'rotulo' => 'Total de filhas'],
        'total_filhos' => ['secao' => 'nascimento', 'tipo' => 'numero', 'rotulo' => 'Total de filhos'],
        'nome_filhs_modernizado' => ['secao' => 'nascimento', 'rotulo' => 'Nomes das(os) filhas(os) modernizados', 'ajuda' => 'Forma modernizada mais corrente, separados por ponto e vírgula.', 'exemplo' => 'Ana Izabel; Ana Maria'],
        'referencia_dmb' => ['secao' => 'bibliografia', 'rotulo' => 'Referência no DMB', 'ajuda' => 'Nome da catalogada como consta no Dicionário Mulheres do Brasil, seguido de vírgula e da página.', 'exemplo' => 'Francisca Luís, 227'],
        'trecho_bibliografia' => ['secao' => 'bibliografia', 'tipo' => 'longo', 'rotulo' => 'Trecho de menção na bibliografia consultada', 'ajuda' => 'Trecho da obra da qual partimos para encontrar a mulher, ou na qual conste menção a ela. Sem aspas e sem quebra de parágrafo.'],
        'fonte_bibliografia' => ['secao' => 'bibliografia', 'tipo' => 'longo', 'rotulo' => 'Fonte da menção na bibliografia consultada', 'ajuda' => 'Referência completa em formato Vancouver (com os primeiros nomes das autoras por extenso).', 'exemplo' => 'Monte, Vanessa Martins do. Correspondências Paulistas: as formas de tratamento em cartas de circulação pública (1765-1775). São Paulo: FAPESP/Humanitas; 2015. p. 90.'],
        'responsavel_catalogacao' => ['secao' => 'controle', 'tipo' => 'lista', 'rotulo' => 'Responsabilidade pela catalogação', 'ajuda' => $pessoas, 'interno' => true],
        'informacoes_internas' => ['secao' => 'controle', 'tipo' => 'longo', 'rotulo' => 'Informações internas da catalogada', 'ajuda' => 'Preenchimento livre de informações relevantes para o projeto.', 'interno' => true],
        'data_catalogacao' => ['secao' => 'controle', 'rotulo' => 'Data da catalogação', 'interno' => true],
        'responsavel_revisao_catalogacao' => ['secao' => 'controle', 'tipo' => 'lista', 'rotulo' => 'Responsabilidade pela revisão da catalogação', 'ajuda' => $pessoas, 'interno' => true],
        'data_edicao' => ['secao' => 'controle', 'rotulo' => 'Data da edição', 'interno' => true],
        'data_revisao_catalogacao' => ['secao' => 'controle', 'rotulo' => 'Data da revisão mais recente da catalogação', 'interno' => true],
        'publicar' => ['secao' => 'controle', 'tipo' => 'opcao', 'rotulo' => 'Publicar (campo do XML, catalogada)', 'opcoes' => ['Sim', 'Não'], 'ajuda' => 'Campo original do XML, mantido por compatibilidade. Quem decide se a ficha aparece no portal é a opção "Visível no portal".', 'interno' => true],

        // ------------------------------------------------ Informações sobre o documento
        'perfil_documental' => ['secao' => 'catalogada', 'tipo' => 'opcao', 'rotulo' => 'Perfil documental da catalogada', 'opcoes' => ['Autora', 'Autora indireta', 'Nomeada em documento primário'], 'ajuda' => 'Autora: escreveu ou ditou o documento. Autora indireta: o documento existe por vontade dela (requerimentos, petições). Nomeada: tem a fala relatada, mas não participa da autoria (processos inquisitoriais).'],
        'ano_escrita' => ['secao' => 'datacao', 'rotulo' => 'Ano de escrita do documento', 'ajuda' => 'Os quatro dígitos do ano da escrita ou do início do processo. Datas inferidas entre colchetes.', 'exemplo' => '1775'],
        'datacao_cronologica_inicial' => ['secao' => 'datacao', 'rotulo' => 'Datação cronológica inicial', 'ajuda' => 'Para processos e requerimentos: dia, mês e ano, caso constem do documento.', 'exemplo' => '10/06/1580'],
        'datacao_cronologica_final' => ['secao' => 'datacao', 'rotulo' => 'Datação cronológica final', 'ajuda' => 'Dia, mês e ano, caso constem do documento.', 'exemplo' => '18/08/1593'],
        'descricao_conteudo_documento' => ['secao' => 'documento', 'tipo' => 'longo', 'rotulo' => 'Descrição do conteúdo do documento', 'ajuda' => 'Resumir o conteúdo para um público amplo, ressaltando as partes relevantes. Em requerimentos, incluir a solicitação feita; em processos, o motivo pelo qual a fala dela foi incluída.'],
        'descricao_materia_documento' => ['secao' => 'documento', 'tipo' => 'longo', 'rotulo' => 'Descrição material do documento', 'ajuda' => 'Descrição codicológica: fólios, filigranas, medições, linhas, carimbos, anotações na margem. Para digitalizados, iniciar com "Descrição feita a partir de documento digitalizado".'],
        'autoria_documento' => ['secao' => 'documento', 'rotulo' => 'Autoria intelectual do documento', 'ajuda' => 'Quando se tratar de uma autora, nome completo modernizado da catalogada.', 'exemplo' => 'Ana Isabel de Jesus', 'opcional' => true],
        'autoria_institucional' => ['secao' => 'documento', 'tipo' => 'lista', 'rotulo' => 'Autoria institucional do documento', 'ajuda' => 'Instituição responsável pela autoria do documento.', 'exemplo' => 'Tribunal do Santo Ofício (TSO)'],
        'autoria_material' => ['secao' => 'documento', 'rotulo' => 'Autoria material do documento', 'ajuda' => 'Quando se tratar de uma autora, nome completo modernizado da catalogada.'],
        'chave_pesquisa' => ['secao' => 'documento', 'tipo' => 'lista', 'rotulo' => 'Chave de pesquisa', 'ajuda' => 'Palavra-chave usada para encontrar o documento nos repositórios digitais, em letras minúsculas.', 'exemplo' => 'sodomia'],
        'condicao_documento' => ['secao' => 'documento', 'tipo' => 'lista', 'rotulo' => 'Condição de acesso ao documento primário', 'ajuda' => 'Digitalizado: produto da instituição de guarda. Fotografado: feito pela equipe do projeto.', 'opcoes' => ['Documento acessível, digitalizado e editado filologicamente', 'Documento acessível, digitalizado e editado filologicamente de forma parcial', 'Documento acessível e digitalizado', 'Documento fotografado e editado filologicamente', 'Documento fotografado e editado filologicamente de forma parcial']],
        'indexador_fonte' => ['secao' => 'documento', 'rotulo' => 'Indexador na fonte', 'ajuda' => 'ANTT: fundo, subfundo, série, documento. APESP: fundo, grupo, pasta, documento. Outros: da maior estrutura do arquivo até a menor.', 'exemplo' => 'Fundo BR SPAPESP SEGOVC, Grupo 1G3 - Justiça, Petições. Pasta 1.1.613, Documento 93-3-74'],
        'url_fonte' => ['secao' => 'documento', 'tipo' => 'url', 'rotulo' => 'URL da fonte', 'ajuda' => 'Link para o documento ou para a ficha catalográfica no arquivo de guarda.'],
        'idade_catalogada_documento' => ['secao' => 'catalogada', 'rotulo' => 'Idade da catalogada mencionada no documento', 'ajuda' => 'Em algarismos arábicos.', 'exemplo' => '20'],
        'qualificacao_social_documento' => ['secao' => 'catalogada', 'rotulo' => 'Qualificação social explicitada no documento', 'ajuda' => 'Termos do documento (classe social, etnia, profissão), em minúsculas e na forma modernizada, separados por ponto e vírgula.', 'exemplo' => 'crioula; negra; preta; forra; vendedeira'],
        'unidade_menor_escrita' => ['secao' => 'escrita', 'tipo' => 'lista', 'rotulo' => 'Unidade administrativa menor de escrita', 'ajuda' => $menor, 'exemplo' => 'São Paulo'],
        'conservadora_menor_escrita' => ['secao' => 'escrita', 'rotulo' => 'Forma conservadora da unidade menor', 'ajuda' => $conservadora, 'exemplo' => 'S. Paulo; Sm. Paulo; Saõ Paulo'],
        'unidade_intermediaria_escrita' => ['secao' => 'escrita', 'tipo' => 'lista', 'rotulo' => 'Unidade administrativa intermediária de escrita', 'ajuda' => $media],
        'conservadora_intermediaria_escrita' => ['secao' => 'escrita', 'rotulo' => 'Forma conservadora da unidade intermediária', 'ajuda' => $conservadora],
        'unidade_maior_escrita' => ['secao' => 'escrita', 'tipo' => 'lista', 'rotulo' => 'Unidade administrativa maior de escrita', 'ajuda' => $maior, 'opcoes' => ['Brasil', 'Portugal']],
        'conservadora_maior_escrita' => ['secao' => 'escrita', 'rotulo' => 'Forma conservadora da unidade maior', 'ajuda' => $conservadora],
        'point_escrita' => ['secao' => 'escrita', 'rotulo' => 'Georreferenciamento do local de escrita', 'ajuda' => $point, 'exemplo' => '-46.6340788,-23.5501807,0'],
        'unidade_menor_morada' => ['secao' => 'morada', 'tipo' => 'lista', 'rotulo' => 'Unidade administrativa menor de morada', 'ajuda' => $menor],
        'conservadora_menor_morada' => ['secao' => 'morada', 'rotulo' => 'Forma conservadora da unidade menor', 'ajuda' => $conservadora],
        'unidade_intermediaria_morada' => ['secao' => 'morada', 'tipo' => 'lista', 'rotulo' => 'Unidade administrativa intermediária de morada', 'ajuda' => $media],
        'conservadora_intermediaria_morada' => ['secao' => 'morada', 'rotulo' => 'Forma conservadora da unidade intermediária', 'ajuda' => $conservadora],
        'unidade_maior_morada' => ['secao' => 'morada', 'tipo' => 'lista', 'rotulo' => 'Unidade administrativa maior de morada', 'ajuda' => $maior, 'opcoes' => ['Brasil', 'Portugal']],
        'conservadora_maior_morada' => ['secao' => 'morada', 'rotulo' => 'Forma conservadora da unidade maior', 'ajuda' => $conservadora],
        'point_morada' => ['secao' => 'morada', 'rotulo' => 'Georreferenciamento do local de morada', 'ajuda' => $point],
        'edicao_filologica_parcial' => ['secao' => 'edicao', 'tipo' => 'longo', 'rotulo' => 'Edição filológica modernizada parcial do documento', 'ajuda' => 'Edição modernizada de um trecho significativo, de escolha pessoal da catalogadora. Use \nl para marcar quebra de linha.'],
        'autoria_edicao_conservadora' => ['secao' => 'edicao', 'tipo' => 'lista', 'rotulo' => 'Autoria da edição filológica conservadora', 'ajuda' => $pessoas],
        'autoria_edicao_modernizada' => ['secao' => 'edicao', 'tipo' => 'lista', 'rotulo' => 'Autoria da edição filológica modernizada', 'ajuda' => $pessoas],
        'responsabilidade_revisao_parcial' => ['secao' => 'edicao', 'rotulo' => 'Responsabilidade pela revisão da edição parcial', 'ajuda' => $pessoas],
        'ligacao_edicao_filologica' => ['secao' => 'edicao', 'tipo' => 'url', 'rotulo' => 'Ligação para a edição filológica', 'ajuda' => 'Link para edição feita por outras pesquisadoras (ex.: Projeto P.S.). As edições do próprio Corpus M.A.P. são ligadas automaticamente.'],
        'rede_documental' => ['secao' => 'edicao', 'rotulo' => 'Rede documental', 'ajuda' => 'Outras catalogadas citadas no documento: apenas o código M.A.P. entre colchetes, separados por ponto e vírgula. Viram links na ficha.', 'exemplo' => '[0038]; [0031]'],
        'terceira_referida' => ['secao' => 'edicao', 'rotulo' => 'Terceira(s) referida(s)', 'ajuda' => 'Mulheres citadas no documento que não tenham sua fala relatada.', 'exemplo' => 'Mécia'],
        'trabalhos_andamento' => ['secao' => 'edicao', 'tipo' => 'longo', 'rotulo' => 'Trabalho(s) em andamento no M.A.P.', 'ajuda' => 'Nome completo da pesquisadora, tipo e título do trabalho.'],
        'trabalhos_derivados' => ['secao' => 'edicao', 'tipo' => 'longo', 'rotulo' => 'Trabalho(s) derivado(s) publicado(s) pelo M.A.P.', 'ajuda' => 'Referência no padrão Vancouver.'],
        'tema' => ['secao' => 'documento', 'tipo' => 'lista', 'rotulo' => 'Tema', 'ajuda' => 'Principais temas tratados no documento.'],
        'subtema' => ['secao' => 'documento', 'tipo' => 'lista', 'rotulo' => 'Subtema', 'ajuda' => 'Principais subtemas tratados no documento.'],
        'informacoes_internas_documento' => ['n' => 'informacoes_internas', 'secao' => 'controle', 'tipo' => 'longo', 'rotulo' => 'Informações internas do documento', 'ajuda' => 'Preenchimento livre de informações relevantes para o projeto.', 'interno' => true],
        'link_gdrive' => ['secao' => 'controle', 'tipo' => 'url', 'rotulo' => 'Link para a pasta de imagens no GDrive', 'interno' => true],
        'gx_media_links' => ['secao' => 'controle', 'tipo' => 'longo', 'rotulo' => 'gx_media_links', 'ajuda' => 'Links de mídia externa.', 'interno' => true],
        'colaboracao' => ['secao' => 'edicao', 'rotulo' => 'Colaborador(a)', 'ajuda' => 'Membro externo ao M.A.P. que contribuiu para a catalogação do item.', 'exemplo' => 'Mariana Rodrigues de Vita, APESP'],
        'creditos_imagem' => ['secao' => 'edicao', 'rotulo' => 'Créditos de imagem', 'ajuda' => 'Quem fotografou e a sigla do arquivo. Se a imagem é da instituição, só a sigla.', 'exemplo' => 'Mariana Rodrigues de Vita, APESP'],
        'responsavel_documento' => ['secao' => 'controle', 'tipo' => 'lista', 'rotulo' => 'Responsabilidade pelo documento', 'ajuda' => $pessoas, 'interno' => true],
        'data_edicao_documento' => ['secao' => 'controle', 'rotulo' => 'Data da edição do documento', 'interno' => true],
        'publicar_documento' => ['n' => 'publicar', 'secao' => 'controle', 'tipo' => 'opcao', 'rotulo' => 'Publicar (campo do XML, documento)', 'opcoes' => ['Sim', 'Não'], 'interno' => true],
        'tipo_documento' => ['secao' => 'documento', 'tipo' => 'lista', 'rotulo' => 'Tipo de documento', 'exemplo' => 'Processo inquisitorial'],
        'subtipo_documento' => ['secao' => 'documento', 'tipo' => 'lista', 'rotulo' => 'Subtipo de documento'],
        'ano_inferencia' => ['secao' => 'datacao', 'tipo' => 'lista', 'rotulo' => 'Inferência do ano de escrita', 'opcoes' => ['não inferido', 'inferido por conjectura', 'retirado de outra parte do conjunto documental']],
        'cronologica_inicial_inferencia' => ['secao' => 'datacao', 'tipo' => 'lista', 'rotulo' => 'Inferência da datação inicial', 'opcoes' => ['não inferida', 'inferida por conjectura', 'retirada de outra parte do conjunto documental']],
        'cronologica_final_inferencia' => ['secao' => 'datacao', 'tipo' => 'lista', 'rotulo' => 'Inferência da datação final', 'opcoes' => ['não inferida', 'inferida por conjectura', 'retirada de outra parte do conjunto documental']],
        'arquivo_guarda' => ['secao' => 'documento', 'tipo' => 'lista', 'rotulo' => 'Arquivo de guarda', 'exemplo' => 'Arquivo Nacional da Torre do Tombo (ANTT)'],
        'estado_civil' => ['secao' => 'catalogada', 'tipo' => 'lista', 'rotulo' => 'Estado civil da catalogada no documento', 'opcoes' => ['Solteira', 'Casada', 'Viúva']],
    ],

    /*
     * Etiquetas de edição (<e t="...">) na ordem da hierarquia do eDictor (Manual de Edição, 1.1):
     * para cada palavra vale a etiqueta mais alta permitida na camada exibida.
     */
    'etiquetas' => [
        'sob' => 'Sobrescrito', 'jun' => 'Junção', 'seg' => 'Ressegmentação', 'con' => 'Conjectura',
        'exp' => 'Expansão', 'sub' => 'Sublinhado', 'subl' => 'Sublinhado', 'bor' => 'Borrado', 'pap' => 'Papel danificado',
        'ras' => 'Rasura', 'rasg' => 'Rasgado', 'ile' => 'Ilegível', 'ref' => 'Referência', 'ati' => 'Ativo', 'hif' => 'Hífen',
        'rec' => 'Reconstituição', 'dip' => 'Diplomática', 'conj' => 'Conjectura', 'gra' => 'Grafemática', 'del' => 'Deletado',
        'add' => 'Adicionado', 'num' => 'Número', 'atu' => 'Atualização', 'mod' => 'Modernização',
    ],

    /*
     * Camadas de leitura (Manual de Edição, seção 2). "sem" = etiquetas que a camada não aplica;
     * "requer" = a camada só é oferecida se o XML tiver alguma destas etiquetas (vazio = sempre).
     */
    'camadas' => [
        'diplomatica' => ['rotulo' => 'Diplomática', 'sufixo' => 'dip', 'somente' => [], 'requer' => [],
            'descricao' => 'Transcrição mais próxima do original, sem intervenções editoriais.'],
        'semidiplomatica' => ['rotulo' => 'Semidiplomática', 'sufixo' => 'sem', 'sem' => ['atu', 'mod', 'dip'], 'requer' => ['jun', 'seg', 'exp', 'gra'],
            'descricao' => 'Abreviaturas expandidas, fronteiras de palavras e alógrafos uniformizados.'],
        'atualizada' => ['rotulo' => 'Atualizada', 'sufixo' => 'atu', 'sem' => ['mod', 'dip'], 'requer' => ['atu'],
            'descricao' => 'Ortografia atual, sem alterar léxico, pontuação e maiúsculas.'],
        'modernizada' => ['rotulo' => 'Modernizada', 'sufixo' => 'mod', 'sem' => ['dip'], 'requer' => ['mod'],
            'descricao' => 'Texto adequado ao uso contemporâneo da língua.'],
    ],

    /*
     * Blocos <metadata generation="..."> que acompanham as edições, além do bloco M.A.P.
     * O editor visual usa estes modelos para sugerir blocos e campos: nome no XML => rótulo.
     */
    'modelos' => [
        'edition' => ['rotulo' => 'Edição', 'campos' => ['Date' => 'Data da edição', 'Editor' => 'Responsável pela edição', 'Level' => 'Nível de edição']],
        'original manuscript' => ['rotulo' => 'Manuscrito original', 'campos' => [
            'Archive' => 'Arquivo de guarda', 'Author' => 'Autoria', 'Catalog name' => 'Nome no catálogo', 'Date' => 'Data', 'Title' => 'Título',
        ]],
        'research' => ['rotulo' => 'Pesquisa', 'campos' => [
            'advisor' => 'Orientação', 'grant institution' => 'Agência de fomento', 'grant number' => 'Número do processo',
            'research institution' => 'Instituição', 'research project' => 'Projeto',
        ]],
        'Documento' => ['rotulo' => 'Documento', 'campos' => [
            'Título' => 'Título', 'Autora' => 'Autora', 'Destinatário' => 'Destinatário', 'Data' => 'Data', 'Local' => 'Local',
            'Arquivo' => 'Arquivo de guarda', 'Código de referência' => 'Código de referência',
        ]],
        'Pesquisa e edição' => ['rotulo' => 'Pesquisa e edição', 'campos' => [
            'Autora' => 'Autora', 'Orientadora' => 'Orientadora', 'Dissertação' => 'Dissertação', 'Instituição' => 'Instituição', 'Financiamento' => 'Financiamento',
        ]],
        'edictor_internal' => ['rotulo' => 'Dados internos do eDictor', 'campos' => [
            'Document Name' => 'Nome do documento', 'XML generated by' => 'Gerado por', 'Last Saved Date' => 'Salvo em', 'Word Count' => 'Número de palavras',
        ]],
    ],

    /* Descritores paleográficos mais usados no corpus, sugeridos no editor visual (w = palavra; bloco = frase, parágrafo e seção). */
    'descritores' => [
        'w' => ['sin', 'sig', 'antropônimo', 'topônimo', 'sobrescrito', 'conjectura', 'polimorfismo-gráfico', 'sic', 'rasura', 'borrado', 'tachado', 'ilegível',
            'fragmentado', 'mancha', 'inserção', 'apócope', 'síncope', 'sinal_público', 'grafismo', 'reclame', 'assinatura', 'outros'],
        'bloco' => ['assinatura', 'assinaturas', 'reclame', 'fl_number', 'title', 'margem-esquerda', 'margem-direita', 'direção', 'saudações', 'identificação',
            'expositivo', 'dispositivo', 'datação', 'despedida', 'fórmula_de_encerramento', 'fecho', 'assentada', 'encaminhamento', 'despacho', 'diligência',
            'sobrescrito', 'anotação_posterior', 'inserção', 'outropunho', 'blank', 'ps'],
    ],

    'upload' => [
        'extensoes' => ['jpg', 'jpeg', 'jfif', 'png', 'gif', 'webp', 'tif', 'tiff', 'pdf', 'txt', 'csv', 'xml', 'cfg', 'doc', 'docx', 'odt', 'xls', 'xlsx', 'ods', 'zip'],
        'maximo_kb' => (int) env('MAP_UPLOAD_MAXIMO_KB', 51200),
    ],
];
