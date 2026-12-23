<?php
/*
 * Publica partes do site a partir do repositório. Chamado pelo build.php.
 *   site/home/<id>.html  substitui a <section id="<id>"> da home. As outras seções não são tocadas.
 *   site/assets/...      é copiado para /assets/... (só imagens, fontes, vídeo, css e js).
 * Antes de mudar a home, guarda uma cópia em ~/acasadesign-backups, fora da área pública.
 */
(function () use ($REPO, $WEB) {
  $okExt = ['jpg', 'jpeg', 'png', 'webp', 'svg', 'gif', 'mp4', 'woff2', 'css', 'js'];
  $src = $REPO . '/site/assets';
  if (is_dir($src)) {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($src, FilesystemIterator::SKIP_DOTS)) as $f) {
      if ($f->isLink() || !$f->isFile() || $f->getFilename()[0] === '.') continue;
      $rel = substr($f->getPathname(), strlen($src) + 1);
      if (!in_array(strtolower($f->getExtension()), $okExt, true)) { logm("site: tipo não permitido, ignorado: $rel"); continue; }
      if (writeIfChanged("$WEB/assets/$rel", file_get_contents($f->getPathname()))) logm("site: arquivo copiado: assets/$rel");
    }
  }

  // Arquivos de verificação na raiz do site (Google Search Console): site/root/google<código>.html
  foreach (glob($REPO . '/site/root/google*.html') ?: [] as $f) {
    $name = basename($f);
    if (!preg_match('/^google[0-9a-f]{6,32}\.html$/', $name)) { logm("site: nome de verificação inválido, ignorado: $name"); continue; }
    $body = file_get_contents($f);
    if (trim($body) !== "google-site-verification: $name") { logm("site: conteúdo de verificação inválido, ignorado: $name"); continue; }
    if (writeIfChanged("$WEB/$name", $body)) logm("site: verificação copiada: $name");
  }

  $home = "$WEB/index.html";
  $old = @file_get_contents($home);
  if (!$old) { logm('site: index.html não encontrado, home não alterada'); return; }
  $new = $old;
  $done = [];
  foreach (glob($REPO . '/site/home/*.html') ?: [] as $f) {
    $id = basename($f, '.html');
    $open = '<section id="' . $id . '"';
    $part = trim(str_replace("\r\n", "\n", file_get_contents($f)));
    if (strpos($part, $open) !== 0 || substr($part, -10) !== '</section>' || substr_count($part, '<section') !== 1 || substr_count($part, '</section>') !== 1) {
      logm("site: $id.html precisa ter uma única <section id=\"$id\">, ignorado"); continue;
    }
    $a = strpos($new, $open);
    if ($a === false || substr_count($new, $open) !== 1) { logm("site: seção $id não encontrada na home, ignorada"); continue; }
    $b = strpos($new, '</section>', $a);
    if ($b === false) { logm("site: seção $id sem fechamento, ignorada"); continue; }
    if (strpos(substr($new, $a + 8, $b - $a - 8), '<section') !== false) { logm("site: seção $id tem outra seção dentro, ignorada"); continue; }
    if (strpos($new, "\r\n") !== false) $part = str_replace("\n", "\r\n", $part);
    $next = substr($new, 0, $a) . $part . substr($new, $b + 10);
    if ($next !== $new) { $new = $next; $done[] = $id; }
  }
  if (!$done) return;
  $bk = dirname($WEB) . '/acasadesign-backups';
  if (!is_dir($bk)) @mkdir($bk, 0700, true);
  if (@file_put_contents($bk . '/index-' . date('Y-m-d-His') . '.html', $old) === false) { logm('site: backup falhou, home não alterada'); return; }
  writeIfChanged($home, $new);
  logm('site: home atualizada: ' . implode(', ', $done));
})();
