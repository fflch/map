# M.A.P. – Mulheres na América Portuguesa

Portal, catálogo e edições filológicas digitais do projeto M.A.P. (FFLCH/USP). O XML é o centro do sistema:
as páginas do portal são montadas a partir dele, e ele pode ser enviado, editado e baixado pela interface.

## Onde fica cada coisa

| Quero... | Vá em |
|---|---|
| Ver a lista de XML | menu **XML** |
| Carregar um ou vários XML | **XML › Carregar XML** |
| Ver o XML como página | **XML**, coluna *Ver em HTML* (diplomática, semidiplomática, atualizada, modernizada) |
| Editar os campos por formulário | **XML › Campos da ficha** |
| Editar o texto palavra a palavra | **XML › Palavras** (clique na palavra) |
| Incluir, dividir, juntar ou apagar palavras, frases e parágrafos; adicionar campos e blocos de dados | **XML › Editar XML**, modo *Visual* |
| Editar o XML bruto, ou trocá-lo por um arquivo | **XML › Editar XML**, modo *Código* |
| Enviar capa, anexos e fac-símiles | edição da ficha e **XML › Fac-símiles** |
| Desfazer uma alteração | **Editar › Histórico** |

Qualquer pessoa que entra com a senha única pode criar, enviar e editar tudo. Visitantes só leem o que está
"Visível no portal" e não veem os campos de controle interno, nem no XML.

O guia para quem usa o sistema está em `/ajuda` (menu **Ajuda**, público): `resources/views/ajuda.blade.php`.

## Desenvolvimento

```bash
cp .env.example .env
docker compose up -d --build
docker exec map composer install
docker exec map php artisan key:generate
docker exec map php artisan migrate
```

Sistema em http://localhost:8000. O `/etc/hosts` precisa da linha `127.0.0.1 auth.local`. Na tela do
senhaunica-faker, o callback é `http://localhost:8000/callback`.

Testes (sqlite em memória, não tocam no banco): `docker exec map php artisan test`

## Carga inicial (uma única vez)

Lê a cópia do site antigo em `html/` e grava fichas, edições, imagens, documentos e páginas.
**`migrate:fresh` apaga o banco inteiro: não use depois que alguém já tiver editado.**

```bash
docker exec map php artisan migrate:fresh
docker exec map php artisan map:carga html --limpar
```

Depois disso as pastas `html/` e `antigo-django/` podem ser apagadas.

## Produção

1. Dump do banco e arquivos:

   ```bash
   docker exec map_mariadb sh -c 'mariadb-dump -umap -pmap --single-transaction map' > map.sql
   tar czf map-arquivos.tar.gz --exclude=reduzidas -C storage/app private
   ```

2. No servidor, importe o `map.sql`, extraia o tar em `storage/app/` (a pasta precisa ser gravável pelo Apache e
   ficar em um volume) e rode `php artisan migrate --force`.

3. No `.env`:

   ```
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://map.prp.usp.br
   TRUSTED_PROXIES=*
   SENHAUNICA_KEY=... SENHAUNICA_SECRET=... SENHAUNICA_CALLBACK_ID=...
   SENHAUNICA_ADMINS=1234567,7654321   # nºs USP sempre liberados; os demais em Editar > Acessos
   ```

   Gere um `APP_KEY` próprio e apague `SENHAUNICA_DEV`. O callback cadastrado na USP é `APP_URL/callback`.

### Atrás do proxy

Em produção todos os links usam `APP_URL`, então o sistema funciona mesmo que o proxy troque o host ou não envie
`X-Forwarded-Proto`. `TRUSTED_PROXIES=*` supõe que só o proxy alcança a porta do container; se não for o caso, informe o IP dele.

nginx:

```nginx
location / {
    proxy_pass http://127.0.0.1:8000;
    proxy_set_header Host $host;
    proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    proxy_set_header X-Forwarded-Proto $scheme;
    proxy_set_header X-Forwarded-Host $host;
    client_max_body_size 512m;   # envio de vários fac-símiles
    proxy_read_timeout 300s;
}
```

Apache: `ProxyPreserveHost On`, `RequestHeader set X-Forwarded-Proto "https"` e `ProxyPass / http://127.0.0.1:8000/`.

## Para mexer no código

- `config/map.php`: campos do XML (ordem, rótulos, ajuda), etiquetas e camadas de leitura. Campo novo se cria aqui.
- `public/js/xml-visual.js` é o modo visual do editor de XML; os blocos e descritores que ele sugere ficam em `modelos` e `descritores` de `config/map.php`.
- `app/Services/XmlMap.php` lê e escreve o XML; `Hiperedicao.php` monta as camadas e edita palavras; `Importador.php` aplica o XML ao banco.
- Os endereços do site antigo (`/MAP.html`, `/MAP/Catalogo.html#0031`, `/MAP/0031_dip.html`…) redirecionam para os novos (`LegadoController`).
