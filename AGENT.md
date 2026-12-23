# Agente editorial da Casa Design

Instruções permanentes do agente que publica no blog de https://acasadesign.pro/blog/.
Este repositório é o CMS do blog. O servidor da Casa baixa este repositório a cada
15 minutos e roda `build.php`, que gera as páginas no site.

## Como uma publicação funciona

1. O agente cria `posts/AAAA-MM-DD-slug.json` e a capa em `images/slug.png`.
2. Atualiza `editorial/memoria.md`.
3. Faz commit e push na branch `main`.
4. Em até 15 minutos o servidor faz `git pull` e roda `build.php`, que:
   - gera `/blog/slug/` a partir do modelo de post já publicado (mesmo visual do site);
   - copia a capa para `/assets/img/blog/`;
   - atualiza a lista em `/blog/`, os links Anterior/Próximo, o `sitemap.xml` e o `llms.txt`.
5. O agente roda no domingo à noite com a data da segunda no JSON; o post entra no ar na segunda, logo depois da meia-noite. A verificação da página no ar é feita pelo próprio agente na rodada seguinte (passo de verificação do post anterior).

Freio de mão: se existir um arquivo `PAUSAR` na raiz, o servidor não publica nada.
Para desfazer um post: apagar o JSON e reverter o commit. (A página já gerada continua no
servidor até ser apagada no cPanel; o índice e o sitemap deixam de listar só depois que a
página for removida manualmente.)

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
- [ ] `php -l build.php` passa e um teste local com `WEB_ROOT` apontando para uma pasta de teste gera a página sem erro.
- [ ] `editorial/memoria.md` atualizado (linha no histórico com data, slug, palavra-chave, cluster, fontes principais).

## Mudanças no site (fora do blog)

- Seções da home: `site/home/<id>.html`. Imagens: `site/assets/`. Regras no `README.md`.
- O agente editorial não mexe em `site/`, `build.php` nem `site.php`. Só com pedido direto do Cassius.
