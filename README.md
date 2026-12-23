# acasadesign-blog

Fonte do site inteiro de https://acasadesign.pro. O cPanel atualiza a branch
`main` a cada 15 minutos e executa `build.php`; por isso, alterações publicadas
no repositório chegam ao site automaticamente.

## Páginas e componentes compartilhados

- `site/pages/index.html`: página inicial completa, incluindo `<head>`, title,
  metadados e schema.
- `site/pages/<caminho>/index.html`: página completa publicada em
  `/<caminho>/`. Para criar uma rota, crie o arquivo no caminho correspondente.
- `site/shared/header.html`, `menu.html` e `footer.html`: componentes aplicados
  a todas as páginas, inclusive páginas novas e páginas do blog. O menu usa
  `{{ROOT}}` para os caminhos relativos e os marcadores
  `{{PROJECTS_CURRENT}}` e `{{BLOG_CURRENT}}` para indicar a seção atual.
- `site/assets/`: arquivos de mídia, CSS, JS e fontes permitidos, copiados para
  `/assets/`. Os arquivos referenciados pelas páginas importadas também foram
  trazidos para essa pasta.
- `site/root/`: arquivos seguros publicados na raiz, como `robots.txt`,
  `sitemap.xml`, `llms.txt`, `site.webmanifest` e `favicon.ico`. Arquivos de
  verificação do Search Console são aceitos somente no formato
  `google<código>.html`, com o conteúdo de verificação correspondente.

O `.htaccess` não é importado nem sobrescrito implicitamente. Para publicar
redirecionamentos, adicione regras `Redirect` simples em
`site/root/.htaccess`. Somente status 301, 302, 303, 307 e 308, destinos locais
ou `https://acasadesign.pro`, e comentários são aceitos. Tanto a origem quanto
o `.htaccess` atual são validados antes da substituição; qualquer outra
diretiva bloqueia a publicação desse conjunto.

O estado público de 15 páginas listadas no sitemap e os arquivos públicos de
raiz foram importados como ponto de partida. O `.htaccess` do servidor não
pôde ser lido (HTTP 403), então permanece fora do repositório até ser obtido e
validado por um canal autorizado.

## Blog

- `posts/`: um JSON por novo post; `posts/_legacy.json` mantém os posts antigos.
- `images/`: capas dos novos posts.
- `editorial/memoria.md`: histórico e planejamento editorial.
- O publicador de posts continua gerando os novos artigos, índice, navegação,
  sitemap e `llms.txt`. O HTML completo importado em `site/pages/blog/` é a
  base das páginas existentes e do modelo visual; posts com JSON continuam
  sendo gerados pelo fluxo atual.

## Segurança e publicação

- **Freio de mão:** se existir `PAUSAR` na raiz do repositório, nada é publicado.
- O publicador valida todas as páginas em `site/pages/` e seus links internos
  antes de escrever arquivos. Em caso de falha, interrompe o build, preserva a
  versão publicada e registra o motivo no log.
- Caminhos de destino são limitados ao `WEB_ROOT`; links simbólicos não são
  publicados.
- Antes de substituir um arquivo existente, o conteúdo anterior é copiado para
  `~/acasadesign-backups`, fora da raiz pública. Sem backup, não há substituição.
- Para testar localmente, use uma pasta de teste vazia:

  ```sh
  mkdir -p /tmp/acasadesign-web-test
  php -l build.php
  php -l site.php
  WEB_ROOT=/tmp/acasadesign-web-test php build.php
  ```

- O log do publicador fica em `acasadesign-blog-publish.log`, ao lado do
  repositório.

Para desfazer uma mudança, reverta o commit correspondente e publique novamente.
Os backups servem para recuperação manual e não são apagados pelo publicador.
