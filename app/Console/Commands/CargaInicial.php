<?php

namespace App\Console\Commands;

use App\Models\Arquivo;
use App\Models\Edicao;
use App\Models\Pagina;
use App\Models\Registro;
use App\Models\Versao;
use App\Services\Importador;
use App\Services\ReconstrutorHtml;
use App\Services\XmlInvalido;
use App\Services\XmlMap;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Carga única a partir da pasta do site antigo (https://map.prp.usp.br).
 * Depois que o banco e o storage estiverem no ar, este comando e a pasta podem ser apagados.
 */
class CargaInicial extends Command
{
    protected $signature = 'map:carga {pasta=html : Pasta do site antigo} {--sem-arquivos : Não copia imagens nem documentos} {--limpar : Antes, apaga do storage as sobras de uma carga anterior}';

    protected $description = 'Carrega fichas, edições, imagens, documentos e páginas do site antigo';

    /** Acentos perdidos no MAP.xml (o sinal combinante virou "?"). */
    private const ACENTOS = [
        'Administrac?a?o' => 'Administração', 'Pu?blica' => 'Pública', 'Jundiai?' => 'Jundiaí', 'Sa?o' => 'São',
        'Franc?a' => 'França', 'Corresponde?ncia' => 'Correspondência', 'Capita?o' => 'Capitão',
    ];

    private const PAGINAS = [
        // slug => [arquivo, título, ordem, no menu]
        'sobre' => ['MAP_Sobre.html', 'Sobre o projeto', 1, true],
        'projeto' => ['MAP_Projeto.html', 'Projeto', 2, true],
        'historico' => ['MAP_Historico.html', 'Histórico', 3, true],
        'equipe' => ['MAP_Equipe.html', 'Equipe', 4, true],
        'referencias' => ['MAP_Bibliografia.html', 'Referências', 5, true],
        'publicacoes' => ['MAP_ProdCientifica.html', 'Publicações', 6, true],
        'manuais' => ['MAP_Manual.html', 'Manuais', 7, true],
        'metadados' => ['Manual/MAP_Metadata.html', 'Estrutura de metadados', 8, false],
        'punho-de-mulher' => ['Corpus/IEB/index_IEB.html', 'Coleção do Instituto de Estudos Brasileiros (IEB)', 9, false],
        'relatorio-2025' => ['Relatorio/2025.html', 'Relatório 2025', 10, false],
        'documentos-editados' => ['Relatorio/Editados.html', 'Documentos editados (2021-2025)', 11, false],
        'documentos-prospectados' => ['Relatorio/Prospectados.html', 'Documentos prospectados (2021-2025)', 12, false],
        'relatorio-2023' => ['Corpus/Relatorio2023/index.html', 'Relatório 2023', 13, false],
    ];

    private string $pasta;

    private array $avisos = [];

    /** md5 dos arquivos já copiados, para não duplicar */
    private array $copiados = [];

    public function handle(Importador $importador): int
    {
        ini_set('memory_limit', '1G');
        $this->pasta = rtrim(realpath($this->argument('pasta')) ?: '', '/');
        if (! is_file($this->pasta.'/MAP/MAP.xml')) {
            $this->error('Pasta inválida: não encontrei MAP/MAP.xml.');

            return self::FAILURE;
        }
        if ($this->option('limpar') && ! Registro::withTrashed()->exists() && ! Arquivo::exists()) {
            foreach (['registros', 'biblioteca', 'reduzidas'] as $sobra) {
                Storage::deleteDirectory($sobra);
            }
        }
        if (Registro::withTrashed()->exists()) {
            $this->error('O banco já tem fichas. A carga só roda em banco vazio (php artisan migrate:fresh).');

            return self::FAILURE;
        }

        $this->components->task('Catálogo (MAP.xml)', function () use ($importador) {
            $r = $importador->importar(strtr($this->ler('MAP/MAP.xml'), self::ACENTOS), 'MAP.xml', ['publicado' => true]);
            array_push($this->avisos, ...$r['avisos']);
        });
        $this->components->task('Correções e fichas que só existem em Catalogo.html', fn () => $this->catalogoHtml());
        $this->components->task('Idade e autoria do catálogo de 2022', fn () => $this->catalogo2022());
        $this->components->task('Frases do mosaico (MAP.html)', fn () => $this->mosaico());
        $this->components->task('Hiperedições (XML do eDictor)', fn () => $this->edicoes($importador));
        $this->components->task('Coleção Punho de Mulher (IEB)', fn () => $this->punhoDeMulher($importador));
        $this->components->task('Páginas institucionais', fn () => $this->paginas());
        if (! $this->option('sem-arquivos')) {
            $this->components->task('Capas e fac-símiles', fn () => $this->imagens());
            $this->components->task('Biblioteca de documentos', fn () => $this->biblioteca());
        }

        $this->newLine();
        $this->table(['Fichas', 'Edições', 'Palavras', 'Arquivos', 'Páginas'], [[
            Registro::count(), Edicao::count(), number_format(Edicao::sum('palavras'), 0, ',', '.'), Arquivo::count(), Pagina::count(),
        ]]);
        foreach ($this->avisos as $aviso) {
            $this->components->warn($aviso);
        }

        return self::SUCCESS;
    }

    private function ler(string $arquivo): string
    {
        return file_get_contents($this->pasta.'/'.$arquivo);
    }

    private function html(string $arquivo): DOMXPath
    {
        $dom = new DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8"?>'.mb_scrub($this->ler($arquivo), 'UTF-8'), LIBXML_NONET | LIBXML_PARSEHUGE);
        $x = new DOMXPath($dom);
        foreach (iterator_to_array($x->query('//comment() | //script | //style')) as $no) {
            $no->parentNode->removeChild($no);
        }

        return $x;
    }

    private static function linha(?string $texto): string
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $texto));
    }

    private static function classe(string $nome): string
    {
        return "contains(concat(' ', normalize-space(@class), ' '), ' $nome ')";
    }

    // ------------------------------------------------------------------ Catálogo

    /** Catalogo.html é mais novo que o XML: corrige campos, traz 14 fichas novas, referências e créditos. */
    private function catalogoHtml(): void
    {
        $x = $this->html('MAP/Catalogo.html');
        $mapa = XmlMap::chavesPorNome();
        foreach ($x->query('//div['.self::classe('generation-MAP').']') as $ficha) {
            $codigo = $x->query('.//a[@name]/@name', $ficha)->item(0)?->value;
            if (! $codigo) {
                continue;
            }
            $registro = Registro::firstWhere('codigo', $codigo) ?? new Registro(['codigo' => $codigo, 'metadados' => [], 'publicado' => true]);
            $metadados = $registro->metadados;
            $vistos = [];
            foreach ($x->query('.//div['.self::classe('meta').' or '.self::classe('header').']', $ficha) as $div) {
                $n = trim(str_replace('n ', '', $x->query('./div['.self::classe('n').']/@class', $div)->item(0)?->value ?? ''));
                $v = $x->query('./div['.self::classe('v').']', $div)->item(0);
                foreach ($v ? iterator_to_array($x->query('.//br', $v)) : [] as $br) {
                    $br->parentNode->replaceChild($br->ownerDocument->createTextNode(" \u{E000} "), $br);
                }
                $valor = str_replace(["\u{E000}", '\\nl', '/nl'], "\n", self::linha($v?->textContent));
                $valor = trim(preg_replace('/ *\n */', "\n", $valor));
                if ($n === 'ReferenciaBibliografica' && mb_strlen($valor) > 5) {
                    $registro->referencia = preg_replace('/^ribunal/', 'Tribunal', $valor);
                }
                $chave = $mapa[$n][$vistos[$n] ?? 0] ?? null;
                $vistos[$n] = ($vistos[$n] ?? 0) + 1;
                if ($chave && $n !== 'ligacao_edicao_filologica' && ! in_array($valor, ['', '-', '0']) && ! preg_match('/^OP\d+$/', $valor)) {
                    $metadados[$chave] = $valor;
                }
            }
            // nas fichas de 2025 a referência do documento foi digitada em "informações internas"
            if (! $registro->referencia && str_starts_with($metadados['informacoes_internas'] ?? '', 'Tribunal do Santo')) {
                $registro->referencia = $metadados['informacoes_internas'];
            }
            $registro->metadados = $metadados;
            $registro->save();
        }
        $this->versoesDaCarga();
    }

    /** A carga não deve deixar histórico: o estado inicial é o ponto de partida. */
    private function versoesDaCarga(): void
    {
        Versao::query()->delete();
    }

    /** O KML de 2022 tem a idade e a autoria intelectual, perdidas na conversão para o MAP.xml. */
    private function catalogo2022(): void
    {
        $dom = new DOMDocument;
        $dom->loadXML($this->ler('Catalogo/MAP=Fichas.xml'), LIBXML_NONET | LIBXML_PARSEHUGE | LIBXML_RECOVER | LIBXML_NOERROR | LIBXML_NOWARNING);
        $x = new DOMXPath($dom);
        foreach ($dom->getElementsByTagName('Placemark') as $ficha) {
            $dado = fn ($nome) => self::linha($x->query(".//Data[@name='$nome']/value", $ficha)->item(0)?->textContent);
            $registro = Registro::firstWhere('codigo', trim($dado('Código'), '[]'));
            if (! $registro) {
                continue;
            }
            $metadados = $registro->metadados;
            if (! $registro->campo('idade_catalogada_documento') && $dado('Idade') !== '') {
                $metadados['idade_catalogada_documento'] = $dado('Idade');
            }
            // "Sobrenome, Nome": pessoa; as instituições já estão em autoria_institucional
            if (substr_count($dado('Autoria do documento'), ', ') === 1 && ! str_contains($dado('Autoria do documento'), '(')) {
                $metadados['autoria_documento'] = implode(' ', array_reverse(explode(', ', $dado('Autoria do documento'))));
            }
            $registro->metadados = $metadados;
            $registro->save();
        }
        $this->versoesDaCarga();
    }

    private function mosaico(): void
    {
        $x = $this->html('MAP.html');
        foreach ($x->query('//div['.self::classe('flex-item').']/a[contains(@href, "Catalogo.html#")]') as $a) {
            $registro = Registro::firstWhere('codigo', substr($a->getAttribute('href'), -4));
            $frase = '';
            foreach (['adaptada', 'nomeacao', 'nome'] as $classe) {
                $frase = $frase ?: self::linha($x->query('./div['.self::classe($classe).']', $a)->item(0)?->textContent);
            }
            if (! $registro) {
                continue;
            }
            // a ficha 0505 está sem nome no catálogo; o mosaico tem
            if (! $registro->campo('nome_modernizado')) {
                $nome = self::linha($x->query('./div['.self::classe('nome').']', $a)->item(0)?->textContent);
                $registro->metadados = ['nome_modernizado' => $nome] + $registro->metadados;
            }
            $registro->fill(['chamada' => $frase ?: null])->save();
        }
        $this->versoesDaCarga();
    }

    // ------------------------------------------------------------------ Edições

    /** @return array<string, string> código => crédito "Edições filológicas feitas por ..." */
    private function creditos(): array
    {
        $x = $this->html('MAP/Catalogo.html');
        $creditos = [];
        foreach ($x->query('//div['.self::classe('generation-MAP').']') as $ficha) {
            $codigo = $x->query('.//a[@name]/@name', $ficha)->item(0)?->value;
            $nota = self::linha($x->query('.//div['.self::classe('note').']', $ficha)->item(0)?->textContent);
            $creditos[$codigo] = str_replace('Natanel', 'Natanael', preg_replace('/^Edições filológicas feitas por /u', '', $nota));
        }

        return $creditos;
    }

    private function edicoes(Importador $importador): void
    {
        $creditos = $this->creditos();
        $fontes = [];
        foreach (Registro::where('codigo', '<', '0500')->get() as $registro) {
            $c = $registro->codigo;
            $fonte = collect(["MAP/$c.xml", "MAP/{$c}_SUSPENSO.xml", "Corpus/$c/$c.xml"])
                ->merge(array_map(fn ($f) => substr($f, strlen($this->pasta) + 1), glob("{$this->pasta}/Corpus/$c/*.xml")))
                ->first(fn ($f) => is_file("{$this->pasta}/$f") && filesize("{$this->pasta}/$f") > 0);
            if (! $fonte && preg_match('/Documento ([\w-]+)$/', (string) $registro->campo('indexador_fonte'), $m)
                && is_file("{$this->pasta}/Corpus/APESP/$m[1].xml")) {
                $fonte = "Corpus/APESP/$m[1].xml";
            }
            if ($fonte) {
                $fontes[$c] = $fonte;
            }
        }

        foreach ($fontes as $codigo => $fonte) {
            $registro = Registro::firstWhere('codigo', $codigo);
            if (str_starts_with($fonte, 'Corpus/')) {
                $this->avisos[] = "$codigo: XML vazio ou ausente no site; recuperado de $fonte.";
            }
            try {
                $xml = $this->ler($fonte);
                // os metadados da ficha já vieram do catálogo, que é mais novo
                $r = $importador->importar($this->soEdicao($xml), basename($fonte), ['registro' => $registro]);
                $edicao = Edicao::find($r['edicoes'][0]['id']);
                $titulo = $this->atributoDoTexto($edicao, 'title');
                $edicao->update([
                    'titulo' => preg_match('/\s/', $titulo) ? $titulo : ($registro->campo('tipo_documento') ?? 'Edição do documento'),
                    'creditos' => $creditos[$codigo] ?: ($registro->campo('autoria_edicao_conservadora') ?: null),
                    'publicada' => ! str_contains($fonte, 'SUSPENSO'),
                    'url_antiga' => "MAP/$codigo",
                ]);
                if (str_contains($fonte, 'SUSPENSO')) {
                    $this->avisos[] = "$codigo: a edição está marcada como SUSPENSA na pasta original; foi carregada como não publicada.";
                }
            } catch (XmlInvalido $e) {
                $this->avisos[] = "$codigo: $fonte não foi carregado. ".$e->getMessage();
            }
        }

        // 0200: o XML se perdeu, só restaram os HTML exportados
        $xml = (new ReconstrutorHtml)->montar($this->ler('MAP/0200_atu.html'), $this->ler('MAP/0200_sem.html'), 'Sumário crime de Antônia Maria de Almeida');
        $r = $importador->importar($xml, '0200.xml', ['registro' => Registro::firstWhere('codigo', '0200')]);
        Edicao::find($r['edicoes'][0]['id'])->update(['creditos' => $creditos['0200'], 'url_antiga' => 'MAP/0200']);
        $this->avisos[] = '0200: não existe XML; a hiperedição foi reconstruída a partir dos HTML atualizado e semidiplomático (as expansões, junções e grafemáticas estão todas como "Expansão").';
        $this->versoesDaCarga();
    }

    private function soEdicao(string $xml): string
    {
        return app(XmlMap::class)->analisar($xml)['edicao'] ?? throw new XmlInvalido('Sem texto editado.');
    }

    private function atributoDoTexto(Edicao $edicao, string $atributo): string
    {
        return XmlMap::abrir($edicao->xml)->getElementsByTagName('text')->item(0)?->getAttribute($atributo) ?? '';
    }

    private function punhoDeMulher(Importador $importador): void
    {
        // a capa em Catalogo.html diz qual prefixo (AFF, ATSM...) é de qual ficha
        preg_match_all('/name="(05\d\d)".*?Punhodemulher\/([A-Z]+)_\d+/s', $this->ler('MAP/Catalogo.html'), $m, PREG_SET_ORDER);
        $prefixos = array_column($m, 1, 2) + ['JMS' => '0508'];
        foreach (glob("{$this->pasta}/Corpus/Punhodemulher/*.xml") as $caminho) {
            $nome = basename($caminho, '.xml');
            $registro = Registro::firstWhere('codigo', $prefixos[strtok($nome, '_')] ?? null);
            if (! $registro) {
                $this->avisos[] = "$nome.xml: não encontrei a ficha correspondente.";

                continue;
            }
            $xml = file_get_contents($caminho);
            $meta = $this->metadadosDoDocumento($xml);
            $r = $importador->importar($xml, "$nome.xml", ['registro' => $registro, 'edicao' => new Edicao([
                'registro_id' => $registro->id, 'titulo' => $nome, 'ordem' => (int) substr($nome, -2),
            ])]);
            $sabe = fn ($k) => isset($meta[$k]) && ! preg_match('/desconhecid|sem (ano|data)|^s\.? ?d/iu', $meta[$k]) ? $meta[$k] : null;
            $detalhes = array_filter([$sabe('Destinatário') ? 'a '.$sabe('Destinatário') : null, $sabe('Data'), $sabe('Local')]);
            Edicao::find($r['edicoes'][0]['id'])->update([
                'titulo' => 'Carta '.(int) substr($nome, -2).($detalhes ? ': '.implode(', ', $detalhes) : ''),
                'creditos' => 'Beatriz de Freitas Cardenete',
                'url_antiga' => "Corpus/Punhodemulher/$nome",
            ]);

            $metadados = $registro->refresh()->metadados;
            $metadados['arquivo_guarda'] ??= 'Instituto de Estudos Brasileiros da Universidade de São Paulo (IEB-USP)';
            $metadados['perfil_documental'] ??= 'Autora';
            $metadados['tipo_documento'] ??= 'Carta pessoal';
            if (preg_match('/1[5-8]\d\d/', $meta['Data'] ?? '', $ano)) {
                $metadados['ano_escrita'] = min($metadados['ano_escrita'] ?? '9999', $ano[0]);
            }
            $registro->update(['metadados' => $metadados]);
        }
        $this->versoesDaCarga();
    }

    private function metadadosDoDocumento(string $xml): array
    {
        $x = new DOMXPath(XmlMap::abrir($xml));
        $meta = [];
        foreach ($x->query('//metadata[@generation="Documento"]/meta') as $m) {
            $meta[self::linha($x->evaluate('string(n)', $m))] = self::linha($x->evaluate('string(v)', $m));
        }

        return $meta;
    }

    // ------------------------------------------------------------------ Arquivos

    /** Alguns arquivos do site foram gravados pela metade (disco cheio): zerados ou sem o fim do JPEG. */
    private function integro(string $caminho): bool
    {
        if (! is_file($caminho) || filesize($caminho) === 0) {
            return false;
        }
        if (mime_content_type($caminho) !== 'image/jpeg') {
            return true;
        }

        return str_contains(substr(file_get_contents($caminho, false, null, max(0, filesize($caminho) - 65536)), -65536), "\xFF\xD9");
    }

    private function guardar(string $caminho, array $dados, ?string $nome = null): void
    {
        $relativo = substr($caminho, strlen($this->pasta) + 1);
        Arquivo::guardar($caminho, $nome ?? basename($caminho), $dados + ['url_antiga' => $relativo]);
        $this->copiados[md5_file($caminho)] = true;
    }

    private function imagens(): void
    {
        $tso = ['0022' => 'DF', '0031' => 'FL', '0035' => 'GP', '0057' => 'MP', '0062' => 'MA'];
        foreach (Registro::with('edicoes')->get() as $registro) {
            $c = $registro->codigo;

            $capas = array_merge(["{$this->pasta}/Cat/$c.jpg", "{$this->pasta}/Cat/$c.png"], glob("{$this->pasta}/Cat/$c *.jpg"));
            $capa = collect($capas)->first($this->integro(...)) ?? collect($capas)->first(fn ($f) => is_file($f) && filesize($f) > 0);
            if ($capa) {
                $this->guardar($capa, ['registro_id' => $registro->id, 'tipo' => 'capa']);
            }

            // fac-símiles do site, completados pelos originais do Corpus quando truncados
            $alternativas = [];
            foreach (array_filter(["Corpus/$c", isset($tso[$c]) ? 'Corpus/TSO/'.$tso[$c] : null]) as $dir) {
                foreach (glob("{$this->pasta}/$dir/*.{jpg,JPG,jpeg}", GLOB_BRACE) as $f) {
                    if (preg_match('/-(\d+)\.jpe?g$/i', $f, $m) && $this->integro($f)) {
                        $alternativas[(int) $m[1]] ??= $f;
                    }
                }
            }
            $numeros = array_keys($alternativas);
            $doSite = [];
            foreach (glob("{$this->pasta}/MAP/$c-*.jpg") as $f) {
                if (preg_match('/-(\d+)\.jpg$/', $f, $m)) {
                    $doSite[(int) $m[1]] = $f;
                }
            }
            $edicao = $registro->edicoes->first();
            if ($c < '0500' && $edicao) {
                foreach (array_unique([...array_keys($doSite), ...($doSite ? [] : $numeros)]) as $n) {
                    $f = $doSite[$n] ?? null;
                    if (! $f || ! $this->integro($f)) {
                        $f = $alternativas[$n] ?? ($f && filesize($f) > 0 ? $f : null);
                    }
                    if (! $f) {
                        $this->avisos[] = "$c: o fac-símile da página $n está vazio e não há cópia.";

                        continue;
                    }
                    $this->guardar($f, ['registro_id' => $registro->id, 'edicao_id' => $edicao->id, 'tipo' => 'facsimile', 'pagina' => $n, 'url_antiga' => "MAP/$c-$n.jpg"], "$c-$n.jpg");
                }
            }
            foreach ($c >= '0500' ? $registro->edicoes : [] as $carta) {
                foreach (glob("{$this->pasta}/{$carta->url_antiga}-*.jpg") as $f) {
                    preg_match('/-(\d+)\.jpg$/', $f, $m);
                    $this->guardar($f, ['registro_id' => $registro->id, 'edicao_id' => $carta->id, 'tipo' => 'facsimile', 'pagina' => (int) $m[1]]);
                }
            }

            // transcrições e estudos em Word
            foreach (glob("{$this->pasta}/Corpus/{{$c},{$c}_SUSPENSO,TSO/".($tso[$c] ?? '-').'}/*.docx', GLOB_BRACE) as $f) {
                $this->guardar($f, ['registro_id' => $registro->id, 'tipo' => 'documento', 'legenda' => 'Material de trabalho']);
            }
        }
    }

    private function biblioteca(): void
    {
        $pastas = [
            'Manuais e configuração do eDictor' => ['Manual/*.pdf', 'Manual/*.cfg', 'Manual/ModeloMAP.xml'],
            'Projetos e relatórios' => ['Projs/*.pdf'],
            'Na mídia' => ['Clipping/*.pdf', 'Clipping/*.png'],
            'Fotos da equipe' => ['Fotos/*'],
            'Imagens do site' => ['Img/*', 'Images/*', 'Corpus/IEB/*'],
            'Imagens do catálogo (outras)' => ['Cat/*', 'Cat/ANTT/*', 'Cat/APM/*', 'Cat/PostScriptum/*'],
        ];
        $aceitas = config('map.upload.extensoes');
        foreach ($pastas as $pasta => $padroes) {
            foreach ($padroes as $padrao) {
                foreach (glob($this->pasta.'/'.$padrao) as $f) {
                    if (! is_file($f) || filesize($f) === 0 || isset($this->copiados[md5_file($f)])
                        || ! in_array(strtolower(pathinfo($f, PATHINFO_EXTENSION)), $aceitas)) {
                        continue;
                    }
                    $this->guardar($f, ['tipo' => 'documento', 'pasta' => $pasta]);
                }
            }
        }
    }

    // ------------------------------------------------------------------ Páginas

    private function paginas(): void
    {
        foreach (self::PAGINAS as $slug => [$arquivo, $titulo, $ordem, $menu]) {
            $x = $this->html($arquivo);
            $main = $x->query('//*[@id="Main"]')->item(0) ?? $x->query('//body')->item(0);
            foreach (iterator_to_array($x->query('.//nav | .//form | .//*['.self::classe('SquaresMenu').']', $main)) as $no) {
                $no->parentNode?->removeChild($no);
            }
            if ($x->query('.//*['.self::classe('no_small_screens').']//h2', $main)->length) { // cópia para celular
                foreach (iterator_to_array($x->query('.//div['.self::classe('Instagram').'][.//h2]', $main)) as $no) {
                    $no->parentNode?->removeChild($no);
                }
            }
            $this->linksAbsolutos($x, $main, dirname($arquivo));
            foreach (iterator_to_array($x->query('.//@style | .//@width | .//@height | .//@class | .//@border', $main)) as $atributo) {
                $atributo->ownerElement->removeAttribute($atributo->nodeName);
            }
            $this->titulos($x, $main);
            $html = '';
            foreach ($slug === 'punho-de-mulher' ? $this->apresentacaoIeb($x) : $main->childNodes as $no) {
                $html .= $no->ownerDocument->saveHTML($no);
            }
            Pagina::create([
                'slug' => $slug, 'titulo' => $titulo, 'ordem' => $ordem, 'no_menu' => $menu, 'url_antiga' => $arquivo,
                'conteudo' => preg_replace('/(<br>\s*){3,}/', '<br><br>', $html),
            ]);
        }
    }

    /** O título da página já aparece no topo: sai do texto, e os demais <h1> viram subtítulos. */
    private function titulos(DOMXPath $x, DOMElement $main): void
    {
        $h1s = iterator_to_array($x->query('.//h1', $main));
        $repetidos = array_filter($h1s, fn ($h) => preg_match('/^\s*(M\.A\.P|Mulheres na Am)/u', $h->textContent)) ?: array_slice($h1s, 0, 1);
        foreach ($h1s as $h1) {
            if (! in_array($h1, $repetidos, true)) {
                $h2 = $h1->parentNode->insertBefore($h1->ownerDocument->createElement('h2'), $h1);
                while ($h1->firstChild) {
                    $h2->appendChild($h1->firstChild);
                }
            }
            $h1->parentNode->removeChild($h1);
        }
    }

    /** Da página do IEB interessa o texto; a lista de cartas agora é gerada pelas fichas. */
    private function apresentacaoIeb(DOMXPath $x): array
    {
        $this->linksAbsolutos($x, $x->query('//body')->item(0), 'Corpus/IEB');

        return array_values(array_filter([$x->query('//*[@id="info"]')->item(0), $x->query('//*[@id="aviso"]')->item(0)]));
    }

    private function linksAbsolutos(DOMXPath $x, DOMElement $dentro, string $dir): void
    {
        foreach ($x->query('.//a[@href] | .//img[@src]', $dentro) as $el) {
            $attr = $el->nodeName === 'a' ? 'href' : 'src';
            $url = preg_replace('#^https?://map\.prp\.usp\.br/?#', '/', trim($el->getAttribute($attr)));
            if ($url !== '' && ! preg_match('#^([a-z]+:|/|\#)#i', $url)) {
                $partes = $dir === '.' ? [] : explode('/', $dir);
                foreach (explode('/', $url) as $p) {
                    $p === '..' ? array_pop($partes) : ($p === '.' ? null : $partes[] = $p);
                }
                $url = '/'.implode('/', $partes);
            }
            $el->setAttribute($attr, $url);
        }
    }
}
