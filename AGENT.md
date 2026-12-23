# Agente do site da Casa Design

Instruções permanentes do agente que mantém https://acasadesign.pro. Este
repositório é a fonte do site e do blog. O servidor da Casa baixa a branch
`main` a cada 15 minutos e roda `build.php`.

## Como uma publicação funciona

1. Para um post, cria `posts/AAAA-MM-DD-slug.json` e a capa em `images/slug.png`.
2. Atualiza `editorial/memoria.md`.
3. Para uma página do site, edita o HTML completo em `site/pages/`; para um
   componente global, edita `site/shared/`; para arquivos seguros da raiz,
   edita `site/root/`.
4. Faz commit e push na branch `main`, quando isso tiver sido solicitado.
5. Em até 15 minutos o servidor faz `git pull` e roda `build.php`, que:
   - publica as páginas completas de `site/pages/` e aplica os componentes
     compartilhados;
   - gera `/blog/slug/` a partir do modelo de post do site;
   - copia a capa para `/assets/img/blog/`;
   - atualiza a lista em `/blog/`, os links Anterior/Próximo, o `sitemap.xml` e o `llms.txt`.
Rotina editorial: o agente roda no domingo à noite com a data da segunda no
JSON; o post entra no ar na segunda, logo depois da meia-noite. A verificação
da página no ar é feita pelo próprio agente na rodada seguinte.

Freio de mão: se existir um arquivo `PAUSAR` na raiz, o servidor não publica nada.
Apagar um JSON tira o post do índice, mas não apaga automaticamente a página já
publicada. Remoções de páginas e rotas exigem pedido direto e limpeza controlada
no servidor.

## Formato do post (`posts/AAAA-MM-DD-slug.json`)

```json
{
  "slug": "palavra-chave-principal-em-kebab-case",
  "title": "Título editorial (H1), com a palavra-chave principal",
  "seo_title": "Título SEO de até 60 caracteres · Casa Design",
  "description": "Meta description de 140 a 155 caracteres.",
  "lead": "Introdução de 1 a 2 frases que abre o post.",
  "date": "AAAA-MM-DD",
  "keywords": ["palavra-chave principal", "secundária 1", "secundária 2"],
  "cover": "images/slug.png",
  "cover_alt": "Descrição real da capa",
  "cluster": "nome do cluster",
  "sources": ["https://...", "https://..."],
  "body_html": "<h2>...</h2><p>...</p>"
}
```

- `body_html` usa só `h2`, `h3`, `p`, `ul`, `ol`, `li`, `strong`, `em`, `blockquote`, `figure`, `img`, `figcaption`, `a`.
  O H1 é o `title`: nunca coloque `h1` no corpo.
- Links externos: `<a href="..." target="_blank" rel="noopener">`. Links internos: relativos, ex. `<a href="../logotipo-ou-identidade-visual/">`.
- `date` com data futura deixa o post agendado: ele só entra no ar quando a data chegar.
- O `build.php` recusa post com travessão (—). Não use travessão em lugar nenhum.

## Regras editoriais

- Português do Brasil, voz do Cassius Fraga: direta, colaborativa, sênior, sem enrolação, sem clichê e sem frase com cara de IA.
- 1.000 a 1.800 palavras. Introdução que prende, desenvolvimento com H2/H3, dados com fonte, análise própria,
  exemplos práticos e conclusão com ponto de vista.
- Todo número, estudo ou fato tem link para a fonte original, de preferência dos últimos 12 meses. Nada inventado.
  Se não achar fonte, não afirme.
- Nunca cite cliente, resultado de projeto ou número da Casa que não esteja no site acasadesign.pro.
- Preço: o único preço que pode aparecer é "identidade visual a partir de R$ 8.000". Site, produto e consultoria: "sob proposta".
- Sem promessas de resultado, sem keyword stuffing, sem conteúdo feito só para robô.
- Pelo menos 2 links internos para posts existentes do blog e, quando fizer sentido, para `../../#diagnostico` ou `../../projetos/`.
- Pelo menos 3 links externos para fontes confiáveis.
- Fechamento ligando o tema ao trabalho da Casa, sem tom de anúncio.

## Pautas

Pilares: branding e identidade de marca; posicionamento; identidade visual e percepção de valor; branding e vendas;
design como diferencial competitivo; IA aplicada ao design; novas ferramentas criativas; tendências de comunicação e
cultura visual; estudos de caso de marcas; crescimento e diferenciação de negócios.

Antes de escolher a pauta:
1. Leia `editorial/memoria.md` (histórico, clusters, palavras-chave já usadas).
2. Pesquise tendências recentes na web e a intenção de busca da palavra-chave.
3. Se houver dados de Google Search Console ou GA4 disponíveis (conector Windsor.ai), use impressões, cliques,
   posições e páginas mais vistas para priorizar: reforçar o que já ganha impressão, atacar palavras na posição 8 a 30.
4. Alterne pilares; não repita palavra-chave principal. Pode revisitar tema antigo com abordagem nova,
   e a cada 4 posts pode atualizar um post antigo (mesmo slug, campo `updated`).

## Capa

PNG 1200x630, gerado por código, no visual da Casa: fundo #0c0b09, acento #ff4a1c, texto #efe8da,
tipografia Inter (peso 800/900) com destaque em itálico serifado (Lora) em vermelho, grafismo de meio-tom (pontos)
relacionado ao tema. Nada de imagem genérica de banco, nada de pessoas reais, nada de marca de terceiros.
Fontes: `npm install @fontsource/inter @fontsource/lora`, converter woff2 para ttf com fontTools.
Olhe a capa gerada (Read no PNG) antes de publicar.

## Checklist antes do push

- [ ] JSON válido, todos os campos preenchidos, slug único (não existe em `posts/` nem em `posts/_legacy.json`).
- [ ] Sem travessão; sem preço além do permitido; toda afirmação com fonte.
- [ ] 1.000 a 1.800 palavras; 2+ links internos; 3+ externos.
- [ ] Capa conferida visualmente.
- [ ] `php -l build.php` e `php -l site.php` passam.
- [ ] Um teste local com `WEB_ROOT` apontando para uma pasta vazia valida e gera as páginas sem erro.
- [ ] `editorial/memoria.md` atualizado (linha no histórico com data, slug, palavra-chave, cluster, fontes principais).

## Regras para editar o site

### O agente pode editar

- `site/pages/index.html` para alterar a home inteira, inclusive title, meta,
  schema, conteúdo e estrutura.
- `site/pages/<caminho>/index.html` para editar páginas existentes ou criar
  rotas novas. O caminho da pasta corresponde à rota pública.
- `site/shared/header.html`, `menu.html` e `footer.html` para mudanças globais.
  Essas mudanças são aplicadas a todas as páginas; altere-os somente quando a
  tarefa pedir uma mudança global.
- `site/assets/` para mídia, CSS, JS e fontes usados pelo site.
- `site/root/` para arquivos de raiz permitidos, como `robots.txt`,
  `site.webmanifest` e arquivos de verificação do Search Console no formato
  `google<código>.html`, com o conteúdo correspondente. `sitemap.xml` e
  `llms.txt` continuam integrados ao publicador do blog.
- `site/root/.htaccess` somente para redirecionamentos `Redirect` simples,
  com status 301/302/303/307/308 e destinos locais ou em
  `https://acasadesign.pro`. Não inclua outras diretivas.
- `posts/`, `images/` e `editorial/memoria.md` conforme as regras editoriais.

### Exige pedido direto do Cassius

- Alterar `build.php`, `site.php`, `.cpanel.yml`, o fluxo de deploy, o freio de
  mão `PAUSAR`, ou as regras de backup, validação e segurança.
- Adicionar regras `.htaccess` que não sejam os redirecionamentos validados
  acima, criar redirecionamentos para outros domínios ou alterar configuração
  de servidor.
- Apagar páginas ou mudar uma rota pública sem uma instrução explícita para
  essa remoção ou migração.
- Fazer alterações globais de header, menu ou rodapé quando o pedido tratar
  apenas de uma página específica.

## Regras de publicação do site

- A home e todas as páginas são arquivos HTML completos em `site/pages/`.
  Use `site/pages/index.html` para `/` e
  `site/pages/projetos/index.html` para `/projetos/`.
- O publicador aplica os três fragmentos globais, ajustando os caminhos
  relativos do menu para cada profundidade. Não replique esses componentes nas
  páginas.
- O `<head>` de cada página permanece próprio; o `<head>` da home é editado em
  `site/pages/index.html`.
- Antes de publicar, o publicador valida o HTML, as rotas e os fragmentos de
  links internos de `site/pages/` e limita os destinos ao `WEB_ROOT`. Se
  qualquer validação falhar, o build para e nenhuma página ou arquivo do lote
  é alterado; o erro vai para o log.
- Todo arquivo já existente que for substituído recebe backup datado em
  `~/acasadesign-backups`. A publicação falha se não for possível criar o
  backup.
- O `.htaccess` atual não pôde ser importado do servidor. Não crie uma cópia
  presumida: qualquer substituição requer validação tanto do arquivo fonte
  quanto do `.htaccess` existente.
- Antes do push, rode `php -l build.php`, `php -l site.php` e teste com
  `WEB_ROOT` em uma pasta local de teste. Não use a pasta pública de produção
  como destino de teste.
