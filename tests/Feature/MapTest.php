<?php

namespace Tests\Feature;

use App\Models\Acesso;
use App\Models\Arquivo;
use App\Models\Edicao;
use App\Models\Pagina;
use App\Models\Registro;
use App\Models\User;
use App\Models\Versao;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MapTest extends TestCase
{
    use RefreshDatabase;

    private const TEXTO = <<<'XML'
        <body><text id="t1"><sc id="sc1"><p id="p1"><s id="s1">
          <w id="w1"><o>fran<bk t="l"/>cisca</o><e t="mod">Francisca</e></w>
          <w id="w2" t="sobrescrito"><o>Snor</o><e t="exp">Senhor</e><m v="N"/></w>
          <w id="w3"><o>hũa<bk t="p"/></o><e t="gra">hua</e><e t="atu">uma</e></w>
          <w id="w4"><o>carta</o></w>
        </s></p></sc></text></body>
        XML;

    private User $pessoa;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake();
        config(['senhaunica.admins' => ['1234567']]);
        $this->pessoa = User::factory()->create(['codpes' => 1234567]);
    }

    public function test_so_entra_quem_esta_no_env_ou_liberado_em_acessos(): void
    {
        $outra = User::factory()->create(['codpes' => 7654321]);
        $this->actingAs($outra)->get('/fichas/nova')->assertRedirect(route('login', ['msg' => 'noLocalUser']));
        $this->assertGuest();
        $this->get('/login?msg=noLocalUser')->assertOk()->assertSee('não tem acesso ao sistema');
        $this->assertFalse(User::factory()->make(['codpes' => null])->ehAdmin());

        // quem está no .env libera outro número
        $this->actingAs($this->pessoa)->post('/acessos', ['codpes' => 7654321])->assertSessionHasNoErrors();
        $this->actingAs($this->pessoa)->post('/acessos', ['codpes' => 5555555])->assertSessionHasNoErrors();
        $this->actingAs($this->pessoa)->get('/acessos')->assertSee($outra->name)->assertSee('Ainda não fez login');
        $this->actingAs($this->pessoa)->post('/acessos', ['codpes' => 7654321])->assertSessionHasErrors('codpes');
        $this->actingAs($outra)->get('/acessos')->assertOk()->assertSee('7654321')->assertSee('1234567');

        // bloquear desloga; não há rota para remover
        $acesso = Acesso::firstWhere('codpes', 7654321);
        $this->actingAs($this->pessoa)->patch("/acessos/{$acesso->id}", ['bloqueado' => 1])->assertSessionHasNoErrors();
        $this->assertTrue($acesso->fresh()->bloqueado);
        $this->actingAs($outra)->get('/acessos')->assertRedirect(route('login', ['msg' => 'noLocalUser']));
        $this->actingAs($this->pessoa)->delete("/acessos/{$acesso->id}")->assertStatus(405);

        // ninguém bloqueia a si mesmo
        $this->actingAs($this->pessoa)->patch("/acessos/{$acesso->id}", ['bloqueado' => 0]);
        $this->actingAs($outra)->patch("/acessos/{$acesso->id}", ['bloqueado' => 1])->assertSessionHas('alert-danger');
        $this->assertFalse($acesso->fresh()->bloqueado);
    }

    private static function documento(string $codigo = '0900', string $campos = '', ?string $corpo = self::TEXTO): string
    {
        return "<document><head><metadata generation=\"MAP\"><meta><n>codigo_MAP</n><v>$codigo</v></meta>"
            ."<meta><n>nome_modernizado</n><v>Francisca Teste</v></meta>$campos</metadata></head>$corpo</document>";
    }

    private function ficha(array $dados = []): Registro
    {
        return Registro::create($dados + ['codigo' => '0900', 'publicado' => true, 'metadados' => [
            'nome_modernizado' => 'Francisca Teste', 'ano_escrita' => '1750', 'informacoes_internas' => 'segredo da equipe',
        ]]);
    }

    private function edicao(?Registro $registro = null, array $dados = []): Edicao
    {
        return ($registro ?? $this->ficha())->edicoes()->create($dados + ['titulo' => 'Carta', 'xml' => '<document>'.self::TEXTO.'</document>']);
    }

    private function importar(string $xml, array $opcoes = [], string $nome = 'teste.xml')
    {
        return $this->actingAs($this->pessoa)->post('/importar', $opcoes + [
            'arquivos' => [UploadedFile::fake()->createWithContent($nome, $xml)], 'modo' => 'preencher',
        ]);
    }

    public function test_paginas_publicas_abrem_sem_login(): void
    {
        $edicao = $this->edicao();
        Pagina::create(['slug' => 'projeto', 'titulo' => 'Projeto', 'conteudo' => '<p>Oi</p>', 'no_menu' => true]);
        foreach (['/', '/ajuda', '/portal', '/catalogo', '/xml', '/mapa', '/catalogo/0900', '/catalogo/0900.xml', '/catalogo.xml', "/edicoes/{$edicao->id}", '/paginas/projeto'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/xml')->assertSee('0900.xml')->assertSee('Modernizada')->assertDontSee('Editar XML');
    }

    public function test_indice_da_ajuda_aponta_para_secoes_que_existem(): void
    {
        $this->get('/')->assertSee(route('ajuda'));
        $html = $this->get('/ajuda')->getContent();
        preg_match_all('/<li><a href="#([\w-]+)"/', $html, $m);
        $this->assertNotEmpty($m[1]);
        foreach ($m[1] as $id) {
            $this->assertStringContainsString("<section id=\"$id\">", $html);
        }
        foreach (config('map.camadas') as $camada) {
            $this->assertStringContainsString($camada['rotulo'], $html);
        }
        $this->actingAs($this->pessoa)->get('/ajuda')->assertOk();
    }

    public function test_editor_de_pagina_nao_repete_ids_do_layout(): void
    {
        Pagina::create(['slug' => 'equipe', 'titulo' => 'Equipe', 'conteudo' => '<p>Texto da equipe</p>']);
        $html = $this->actingAs($this->pessoa)->get('/paginas/equipe/editar')->assertOk()->assertSee('Texto da equipe')->getContent();
        preg_match_all('/\sid="([^"]+)"/', $html, $m);
        $this->assertSame([], array_keys(array_filter(array_count_values($m[1]), fn ($n) => $n > 1)));
        $this->assertContains('conteudo-html', $m[1]);
    }

    public function test_seletor_lista_filtra_e_envia_arquivos_da_biblioteca(): void
    {
        $this->getJson('/biblioteca.json')->assertUnauthorized();
        $this->actingAs($this->pessoa);
        $envio = fn ($arquivo, $pasta) => $this->postJson('/arquivos', ['tipo' => 'documento', 'pasta' => $pasta, 'arquivos' => [$arquivo]]);
        $manual = $envio(UploadedFile::fake()->create('manual.pdf', 10, 'application/pdf'), 'Manuais')->assertOk()->json('arquivos.0');
        $foto = $envio(UploadedFile::fake()->image('foto.png'), 'Fotos')->assertOk()->json('arquivos.0');
        $envio(UploadedFile::fake()->create('x.php', 1), 'Fotos')->assertUnprocessable();

        $this->assertNull($manual['miniatura']);
        $ids = fn (string $filtro) => array_column($this->getJson('/biblioteca.json?'.$filtro)->assertOk()->json('arquivos'), 'id');
        $this->assertSame([$foto['id'], $manual['id']], $ids(''));
        $this->assertSame([$manual['id']], $ids('pasta=Manuais'));
        $this->assertSame([$manual['id']], $ids('q=manu'));
        $this->assertSame([$foto['id']], $ids('imagens=1'));
        $this->assertSame([$manual['id']], $ids('ids[]='.$manual['id']));
        $this->get('/biblioteca?q=manu')->assertSee('manual.pdf')->assertDontSee('foto.png');

        // o que o editor insere sobrevive à limpeza do HTML
        $html = '<p><img src="/arquivos/2/foto.png" alt="Foto"><a href="/arquivos/1/manual.pdf">Manual</a></p>';
        $this->post('/paginas', ['titulo' => 'Manuais', 'ordem' => 1, 'conteudo' => $html]);
        $this->assertStringContainsString('src="/arquivos/2/foto.png" alt="Foto"', Pagina::first()->conteudo);
        $this->assertStringContainsString('href="/arquivos/1/manual.pdf"', Pagina::first()->conteudo);
    }

    public function test_visitante_nao_edita_e_qualquer_pessoa_logada_edita(): void
    {
        $edicao = $this->edicao();
        $urls = ['/fichas/nova', '/fichas/0900/editar', '/fichas/0900/xml', "/edicoes/{$edicao->id}/editar", "/edicoes/{$edicao->id}/xml", '/importar', '/biblioteca', '/historico', '/fichas/lixeira', '/paginas', '/pagina-nova'];
        foreach ($urls as $url) {
            $this->get($url)->assertRedirect('/login');
        }
        $this->patchJson("/edicoes/{$edicao->id}/palavras/w1")->assertUnauthorized();
        $this->actingAs($this->pessoa);
        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }
        $this->get('/xml')->assertSee('Editar XML');
    }

    public function test_camadas_seguem_a_hierarquia_do_manual(): void
    {
        $h = $this->edicao()->hiperedicao();
        $this->assertSame('francisca Snor hũa carta', $h->texto('diplomatica', false));
        $this->assertSame('francisca Senhor hua carta', $h->texto('semidiplomatica', false));
        $this->assertSame('francisca Senhor uma carta', $h->texto('atualizada', false));
        $this->assertSame('Francisca Senhor uma carta', $h->texto('modernizada', false));
        $this->assertCount(2, $h->paginas('modernizada'));
        $this->assertStringContainsString('Senhor/N', $h->anotado());
    }

    public function test_importar_cria_ficha_e_edicao_e_exportar_devolve_o_mesmo_conteudo(): void
    {
        $this->importar(self::documento(campos: '<meta><n>ano_escrita</n><v>1750</v></meta><meta><n>tema</n><v>-</v></meta><meta><n>campo_novo</n><v>abc</v></meta>'), ['publicado' => 1])->assertSessionHasNoErrors();
        $registro = Registro::firstWhere('codigo', '0900');
        $this->assertSame('Francisca Teste', $registro->nome);
        $this->assertSame(1750, $registro->ano);
        $this->assertNull($registro->campo('tema'));
        $this->assertSame(4, $registro->edicoes->first()->palavras);

        // ida e volta: importar o que o sistema exporta não muda nada
        $this->importar($registro->xml($registro->edicoes->first()))->assertSessionHas('relatorios', fn ($r) => $r['teste.xml']['iguais'] === 1 && ! $r['teste.xml']['edicoes'][0]['alterada']);
        $this->assertSame(1, Edicao::count());
    }

    public function test_importar_preenchendo_ou_substituindo(): void
    {
        $this->ficha();
        $xml = self::documento(campos: '<meta><n>ano_escrita</n><v>-</v></meta>', corpo: '');
        $this->importar($xml);
        $this->assertSame('1750', Registro::first()->campo('ano_escrita'));
        $this->importar($xml, ['modo' => 'substituir']);
        $this->assertNull(Registro::first()->campo('ano_escrita'));
    }

    public function test_xml_invalido_ou_perigoso_e_recusado_sem_mudar_nada(): void
    {
        $this->importar('<registros><metadata>')->assertSessionHas('relatorios');
        $this->importar('<!DOCTYPE x [<!ENTITY a SYSTEM "file:///etc/passwd">]><document>&a;</document>')
            ->assertSessionHas('relatorios', fn ($r) => str_contains($r['teste.xml']['erro'], 'DOCTYPE'));
        $this->importar('x', nome: 'virus.php')->assertSessionHasErrors('arquivos');
        $this->assertSame(0, Registro::count());

        $edicao = $this->edicao();
        $antes = $edicao->xml;
        $assinatura = $this->get("/edicoes/{$edicao->id}/xml")->viewData('assinatura');
        $this->put("/edicoes/{$edicao->id}/xml", ['assinatura' => $assinatura, 'xml' => "<document>\n<body>\n</document>"])->assertSessionHasErrors('xml');
        $this->assertSame($antes, $edicao->fresh()->xml);
    }

    public function test_editar_o_xml_completo_atualiza_ficha_e_texto(): void
    {
        $edicao = $this->edicao();
        $tela = $this->actingAs($this->pessoa)->get("/edicoes/{$edicao->id}/xml");
        $xml = str_replace(['>1750<', '<o>carta</o>'], ['>1760<', '<o>karta</o>'], $tela->viewData('xml'));
        $envio = ['assinatura' => $tela->viewData('assinatura'), 'xml' => $xml];
        $this->put("/edicoes/{$edicao->id}/xml", $envio)->assertSessionHasNoErrors();
        $this->assertSame(1760, Registro::first()->ano);
        $this->assertStringContainsString('karta', $edicao->fresh()->xml);
        // outra pessoa com a tela antiga não sobrescreve
        $this->put("/edicoes/{$edicao->id}/xml", $envio)->assertSessionHasErrors('xml');
    }

    public function test_editor_visual_recebe_campos_modelos_e_descritores(): void
    {
        $edicao = $this->edicao();
        foreach (["/edicoes/{$edicao->id}/xml", '/fichas/0900/xml'] as $url) {
            $tela = $this->actingAs($this->pessoa)->get($url)->assertOk()->assertSee('js/xml-visual.js', false);
            $visual = $tela->viewData('visual');
            $this->assertCount(count(config('map.campos')), $visual['campos']);
            // "publicar" aparece duas vezes no padrão: o editor depende do nome no XML, não da chave
            $this->assertSame(['publicar', 'publicar_documento'], $visual['campos']->where('n', 'publicar')->pluck('chave')->all());
            $this->assertArrayHasKey('original manuscript', $visual['modelos']);
            $this->assertContains('sobrescrito', $visual['descritores']['w']);
        }
    }

    public function test_editar_palavra_preserva_quebras_e_detecta_conflito(): void
    {
        $edicao = $this->edicao();
        $url = "/edicoes/{$edicao->id}/palavras/w1";
        $palavra = $this->actingAs($this->pessoa)->getJson($url)->assertOk()->json();
        $this->assertSame('fran{1}cisca', $palavra['original']);

        $envio = ['assinatura' => $palavra['assinatura'], 'original' => 'Fran{1}cisca', 'descritor' => '', 'camada' => 'modernizada',
            'edicoes' => [['t' => 'mod', 'v' => 'Franciska <b>']], 'morfologia' => []];
        $this->patchJson($url, ['original' => 'Francisca'] + $envio)->assertStatus(422);
        $paginas = $this->patchJson($url, $envio)->assertOk()->json('paginas');
        $this->assertStringContainsString('Franciska &lt;b&gt;', $paginas[1]);
        $this->assertStringContainsString('<o>Fran<bk t="l"/>cisca</o>', $edicao->fresh()->xml);
        $this->patchJson($url, $envio)->assertStatus(422); // assinatura velha

        $versao = Versao::first();
        $this->get("/historico/{$versao->id}")->assertOk()->assertSee('Palavra w1');
        $this->post("/historico/{$versao->id}/restaurar")->assertRedirect("/edicoes/{$edicao->id}");
        $this->assertStringContainsString('<o>fran<bk', $edicao->fresh()->xml);
    }

    public function test_formulario_da_ficha_grava_campos_e_historico(): void
    {
        $this->actingAs($this->pessoa)->post('/fichas', ['codigo' => '0901', 'campos' => ['nome_modernizado' => 'Ana de Jesus', 'ano_escrita' => '[1600]'], 'publicado' => 1])->assertSessionHasNoErrors();
        $registro = Registro::firstWhere('codigo', '0901');
        $this->assertSame('901ADJ', $registro->campo('codigo'));
        $this->assertSame(1600, $registro->ano);
        $this->put('/fichas/0901', ['codigo' => '0901', 'campos' => ['nome_modernizado' => 'Ana de Jesus Maria']])->assertSessionHasNoErrors();
        $this->assertFalse($registro->fresh()->publicado);
        $this->assertSame(1, $registro->versoes()->count());
        $this->post('/fichas', ['codigo' => '0901', 'campos' => ['nome_modernizado' => 'X']])->assertSessionHasErrors('codigo');
    }

    public function test_campos_internos_e_fichas_ocultas_nao_vazam(): void
    {
        $registro = $this->ficha();
        foreach (['/catalogo/0900', '/catalogo/0900.xml', '/catalogo.xml'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('segredo da equipe');
        }
        $this->get('/catalogo?q=segredo')->assertDontSee('Francisca Teste');
        $edicao = $this->edicao($registro);
        $this->actingAs($this->pessoa)->post('/arquivos', ['tipo' => 'capa', 'registro_id' => $registro->id, 'arquivos' => [UploadedFile::fake()->image('capa.jpg', 900, 600)]])->assertSessionHasNoErrors();
        $arquivo = Arquivo::first();
        $this->get('/catalogo/0900.xml')->assertSee('segredo da equipe');

        $registro->update(['publicado' => false]);
        auth()->logout();
        foreach (['/catalogo/0900', '/catalogo/0900.xml', "/edicoes/{$edicao->id}", "/edicoes/{$edicao->id}/baixar/xml", "/arquivos/{$arquivo->id}"] as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->get('/catalogo.xml')->assertDontSee('Francisca');
        $this->get('/xml')->assertDontSee('Francisca');
    }

    public function test_upload_reduz_imagem_ordena_paginas_e_nao_executa_html(): void
    {
        $edicao = $this->edicao();
        $this->actingAs($this->pessoa)->post('/arquivos', ['tipo' => 'facsimile', 'edicao_id' => $edicao->id, 'arquivos' => [
            UploadedFile::fake()->image('p10.jpg', 1200, 800), UploadedFile::fake()->image('p2.jpg', 1200, 800),
        ]])->assertSessionHasNoErrors();
        $this->assertSame(['p2.jpg', 'p10.jpg'], $edicao->facsimiles()->pluck('nome')->all());
        $arquivo = Arquivo::first();
        $this->get($arquivo->url(400))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        Storage::assertExists($arquivo->caminhoReduzido(400));

        $this->post('/arquivos', ['tipo' => 'documento', 'arquivos' => [UploadedFile::fake()->createWithContent('x.html', '<script>')]])->assertSessionHasErrors('arquivos');
        $this->post('/arquivos', ['tipo' => 'documento', 'arquivos' => [UploadedFile::fake()->createWithContent('x.txt', '<html><script>alert(1)</script>')]])->assertSessionHasNoErrors();
        $this->assertStringStartsWith('attachment', $this->get(Arquivo::latest('id')->first()->url())->headers->get('Content-Disposition'));

        $this->delete("/arquivos/{$arquivo->id}");
        Storage::assertMissing([$arquivo->caminho, $arquivo->caminhoReduzido(400)]);
    }

    public function test_lixeira_restaura_e_pagina_e_limpa(): void
    {
        $this->ficha();
        $this->actingAs($this->pessoa)->delete('/fichas/0900')->assertRedirect('/catalogo');
        $this->get('/catalogo/0900')->assertNotFound();
        $this->get('/fichas/lixeira')->assertSee('Francisca Teste');
        $this->post('/fichas/lixeira/'.Registro::withTrashed()->first()->id.'/restaurar');
        $this->get('/catalogo/0900')->assertOk();

        $this->post('/paginas', ['titulo' => 'Nova Página', 'ordem' => 1, 'conteudo' => '<p onclick="x()">Oi<script>alert(1)</script></p>'])->assertRedirect('/paginas/nova-pagina');
        $this->assertSame('<p>Oi</p>', Pagina::first()->conteudo);
    }

    public function test_enderecos_do_site_antigo_redirecionam(): void
    {
        $edicao = $this->edicao(dados: ['url_antiga' => 'MAP/0900']);
        $this->get('/MAP.html')->assertRedirect('/portal');
        $this->get('/MAP/Catalogo.html')->assertRedirect('/catalogo');
        $this->get('/MAP/0900_mod.html')->assertRedirect("/edicoes/{$edicao->id}?camada=modernizada");
        $this->get('/MAP/0900.xml')->assertRedirect("/edicoes/{$edicao->id}/baixar/xml");
        $this->get('/nao-existe.html')->assertNotFound();
    }

    public function test_atras_do_proxy_os_links_sao_https(): void
    {
        $this->ficha();
        $this->withHeaders(['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'map.exemplo.br'])
            ->get('/catalogo')->assertSee('https://map.exemplo.br/catalogo/0900');
    }
}
