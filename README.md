# cassiusfraga.com

Fonte do https://cassiusfraga.com. Este ramo é independente do `main` (site da Casa Design).

O cPanel (conta `cassiusf`) puxa o ramo `cassiusfraga` a cada 15 minutos e roda `publicar.php`,
que copia `site/` para `public_html`. Arquivos trocados são guardados antes em `~/site-backups`.
Para pausar, crie um arquivo `PAUSAR` na raiz. Para desfazer, reverta o commit.
Arquivos removidos de `site/` não são apagados do servidor.

O `index.html` ainda vive no servidor: para mudá-lo, crie `mudancas/AAAA-MM-DD-nome.json` com pares
`de`/`para`, ou `card`/`href` para preencher o link de um card vazio. `card`/`atributos` troca `href`, `src` ou `alt` de um card já preenchido, e `"todas": true` troca
todas as ocorrências de um `de`. Sem isso, cada `de` precisa aparecer exatamente uma vez; se um falhar, nada é aplicado.
