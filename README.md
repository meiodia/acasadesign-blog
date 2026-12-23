# acasadesign-blog

Fonte do blog de https://acasadesign.pro/blog/.

- `posts/`: um JSON por post (`_legacy.json` lista os 5 primeiros, publicados à mão).
- `images/`: capas.
- `editorial/memoria.md`: histórico e planejamento editorial.
- `build.php`: roda no servidor da Casa (cron diário, 09:30) depois do `git pull` e publica o que for novo.
- `AGENT.md`: regras do agente que escreve e publica um post por semana.

**Freio de mão:** crie um arquivo `PAUSAR` na raiz para o servidor parar de publicar.
