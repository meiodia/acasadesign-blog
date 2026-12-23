# acasadesign-blog

Fonte do blog de https://acasadesign.pro/blog/.

- `posts/`: um JSON por post (`_legacy.json` lista os 5 primeiros, publicados à mão).
- `images/`: capas.
- `editorial/memoria.md`: histórico e planejamento editorial.
- `build.php`: roda no servidor da Casa (cron a cada 15 minutos) depois do `git pull` e publica o que for novo.
- `AGENT.md`: regras do agente que escreve e publica um post por semana.

**Freio de mão:** crie um arquivo `PAUSAR` na raiz para o servidor parar de publicar.

## Site (home e imagens)

- `site/home/<id>.html`: substitui só a `<section id="<id>">` da home. As outras seções continuam como estão no servidor.
- `site/assets/`: copiado para `/assets/`.
- `site/root/google<código>.html`: arquivo de verificação do Google Search Console, copiado para a raiz do site.
- Uma seção que está aqui deve ser editada aqui. Se for alterada no cPanel, a próxima rodada desfaz.
- Cada mudança na home guarda antes uma cópia em `~/acasadesign-backups`, no servidor.
- Para desfazer, reverta o commit que mudou o arquivo. Apagar o arquivo não traz a versão anterior de volta.
