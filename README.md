# cassiusfraga.com

Fonte do https://cassiusfraga.com. Este ramo é independente do `main` (site da Casa Design).

O cPanel (conta `cassiusf`) puxa o ramo `cassiusfraga` a cada 15 minutos e roda `publicar.php`,
que copia `site/` para `public_html`. Arquivos trocados são guardados antes em `~/site-backups`.
Para pausar, crie um arquivo `PAUSAR` na raiz. Para desfazer, reverta o commit.
Arquivos removidos de `site/` não são apagados do servidor.

O `index.html` ainda vive no servidor: para mudá-lo, crie `mudancas/AAAA-MM-DD-nome.json` com pares
`de`/`para`, ou `card`/`href` para preencher o link de um card vazio. `card`/`atributos` troca `href`, `src`, `alt` ou `target` de um card já preenchido, e `"todas": true` troca
todas as ocorrências de um `de`. Sem isso, cada `de` precisa aparecer exatamente uma vez; se um falhar, nada é aplicado.

## Internas dos cases

`site/projetos/<slug>/index.html` é gerado: edite o texto (pt, en) em `fonte/casos.py` e rode `python3 fonte/gera.py`.
Não edite o HTML gerado. Imagens em `site/projetos/img/<slug>/`; estilo em `site/projetos/caso.css`.
Cada vídeo `x.mp4` precisa de `x-poster.jpg` e `x-anim.webp` (versão usada quando o aparelho bloqueia o autoplay).
Imagem trocada precisa de nome novo, por causa do cache do servidor.
