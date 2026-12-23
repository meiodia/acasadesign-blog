<?php
/*
 * Publicador do blog da Casa Design.
 * Roda no servidor (cron do cPanel), depois do "git pull" deste repositório.
 * Lê posts/*.json, gera /blog/<slug>/ a partir do modelo de post já publicado,
 * atualiza /blog/, sitemap.xml e llms.txt. Idempotente: posts já publicados
 * com o mesmo conteúdo não são reescritos.
 * Freio de mão: se existir o arquivo PAUSAR na raiz do repositório, nada é feito.
 */

date_default_timezone_set('America/Sao_Paulo');
$REPO = __DIR__;
$WEB  = getenv('WEB_ROOT') ?: dirname(__DIR__, 2) . '/public_html';
$BASE = 'https://acasadesign.pro';
$TEMPLATE_SLUG = 'quanto-custa-identidade-visual';
$LOG = [];

function logm($m) { global $LOG; $LOG[] = date('Y-m-d H:i:s') . ' ' . $m; }
function h($s) { return htmlspecialchars($s, ENT_QUOTES | ENT_HTML5, 'UTF-8'); }
function fail($m) { logm('ERRO: ' . $m); finish(1); }
function finish($code = 0) {
  global $LOG, $REPO;
  $line = implode("\n", $LOG) . "\n";
  echo $line;
  @file_put_contents($REPO . '/../acasadesign-blog-publish.log', $line, FILE_APPEND);
  exit($code);
}
function datePt($d) {
  $m = ['janeiro','fevereiro','março','abril','maio','junho','julho','agosto','setembro','outubro','novembro','dezembro'];
  [$y, $mo, $dd] = explode('-', $d);
  return intval($dd) . ' de ' . $m[intval($mo) - 1] . ' de ' . $y;
}
function readMin($html, $lead) {
  $w = str_word_count(strip_tags($lead . ' ' . $html), 0, 'áàâãéêíóôõúçÁÀÂÃÉÊÍÓÔÕÚÇ');
  return max(2, (int)ceil($w / 200)) . ' min';
}
function rep($pattern, $value, $subject, $limit = -1) {
  return preg_replace_callback($pattern, function ($m) use ($value) { return (isset($m[1]) ? $m[1] : '') . $value; }, $subject, $limit);
}
function writeIfChanged($path, $content) {
  global $WEB;
  $root = realpath($WEB);
  $prefix = $root === false ? '' : rtrim($root, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
  $path = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path);
  if ($prefix === '' || strpos($path, $prefix) !== 0) fail('caminho de publicação fora de WEB_ROOT: ' . $path);
  $relative = substr($path, strlen($prefix));
  $parts = explode(DIRECTORY_SEPARATOR, $relative);
  if ($relative === '' || in_array('', $parts, true) || in_array('.', $parts, true) || in_array('..', $parts, true)) {
    fail('caminho de publicação inválido: ' . $path);
  }

  $directory = $root;
  for ($i = 0; $i < count($parts) - 1; $i++) {
    $directory .= DIRECTORY_SEPARATOR . $parts[$i];
    if (is_link($directory)) fail('diretório de publicação é link simbólico: ' . $directory);
    if (!is_dir($directory) && !@mkdir($directory, 0755)) fail('não foi possível criar diretório: ' . $directory);
    $realDirectory = realpath($directory);
    if ($realDirectory === false || strpos($realDirectory . DIRECTORY_SEPARATOR, $prefix) !== 0) {
      fail('diretório de publicação fora de WEB_ROOT: ' . $directory);
    }
  }

  if (is_link($path) || (file_exists($path) && !is_file($path))) fail('destino de publicação inválido: ' . $path);
  if (is_file($path) && file_get_contents($path) === $content) return false;
  if (is_file($path)) {
    $old = file_get_contents($path);
    if ($old === false) fail('não foi possível ler o arquivo anterior: ' . $path);
    $home = getenv('HOME');
    $homeReal = $home ? realpath($home) : false;
    if ($homeReal === false) fail('HOME indisponível; não é possível criar backup para ' . $relative);
    $backupRoot = $homeReal . '/acasadesign-backups';
    if (is_link($backupRoot)) fail('a pasta de backups é link simbólico: ' . $backupRoot);
    if (!is_dir($backupRoot) && !@mkdir($backupRoot, 0700)) fail('não foi possível criar a pasta de backups: ' . $backupRoot);
    $backupReal = realpath($backupRoot);
    if ($backupReal === false || strpos($backupReal . DIRECTORY_SEPARATOR, $homeReal . DIRECTORY_SEPARATOR) !== 0 ||
        strpos($backupReal . DIRECTORY_SEPARATOR, $root . DIRECTORY_SEPARATOR) === 0) {
      fail('a pasta de backups precisa ficar em HOME e fora de WEB_ROOT');
    }
    $backupName = date('Y-m-d-His') . '-' . substr(hash('sha256', $relative), 0, 16) . '-' . basename($relative) . '.bak';
    $backupPath = $backupReal . DIRECTORY_SEPARATOR . $backupName;
    $suffix = 0;
    while (file_exists($backupPath)) {
      $suffix++;
      $backupPath = $backupReal . DIRECTORY_SEPARATOR . $backupName . '.' . $suffix;
    }
    $backupHandle = @fopen($backupPath, 'xb');
    if ($backupHandle === false) fail('não foi possível criar backup de ' . $relative);
    $offset = 0;
    $length = strlen($old);
    while ($offset < $length) {
      $written = fwrite($backupHandle, substr($old, $offset));
      if ($written === false || $written === 0) {
        fclose($backupHandle);
        @unlink($backupPath);
        fail('backup incompleto; arquivo não alterado: ' . $relative);
      }
      $offset += $written;
    }
    fflush($backupHandle);
    fclose($backupHandle);
    @chmod($backupPath, 0600);
    if (filesize($backupPath) !== $length) {
      @unlink($backupPath);
      fail('backup inválido; arquivo não alterado: ' . $relative);
    }
  }

  $temporary = $path . '.tmp.' . getmypid() . '.' . bin2hex(random_bytes(6));
  $written = @file_put_contents($temporary, $content, LOCK_EX);
  if ($written === false || $written !== strlen($content)) {
    @unlink($temporary);
    fail('não foi possível gravar arquivo temporário: ' . $relative);
  }
  $mode = is_file($path) ? (fileperms($path) & 0777) : 0644;
  @chmod($temporary, $mode);
  if (!@rename($temporary, $path)) {
    @unlink($temporary);
    fail('não foi possível substituir arquivo: ' . $relative);
  }
  return true;
}

if (file_exists($REPO . '/PAUSAR')) { logm('PAUSAR encontrado: nada publicado.'); finish(0); }
$WEB_REAL = realpath($WEB);
if ($WEB_REAL === false || !is_dir($WEB_REAL)) fail("WEB_ROOT não é uma pasta acessível: $WEB");
$WEB = $WEB_REAL;
$sitePublished = require __DIR__ . '/site.php';
if ($sitePublished === false) fail('site inválido; publicação interrompida antes do blog');
if (!is_dir($WEB . '/blog')) fail("pasta do blog não encontrada em $WEB/blog");

/* ---------- carrega posts ---------- */
$legacy = json_decode(file_get_contents($REPO . '/posts/_legacy.json'), true) ?: [];
$posts = [];
$files = glob($REPO . '/posts/*.json'); sort($files);
foreach ($files as $f) {
  if (basename($f) === '_legacy.json') continue;
  $p = json_decode(file_get_contents($f), true);
  if (!$p) { logm('JSON inválido, ignorado: ' . basename($f)); continue; }
  foreach (['slug','title','seo_title','description','lead','date','body_html'] as $k)
    if (empty($p[$k])) { logm("campo '$k' faltando em " . basename($f) . ', ignorado'); continue 2; }
  if (!preg_match('/^[a-z0-9-]+$/', $p['slug'])) { logm('slug inválido: ' . $p['slug']); continue; }
  if (strpos($p['body_html'] . $p['title'] . $p['lead'] . $p['description'], "\u{2014}") !== false) { logm('travessão encontrado, post bloqueado: ' . $p['slug']); continue; }
  if ($p['date'] > date('Y-m-d')) { logm('agendado para ' . $p['date'] . ': ' . $p['slug']); continue; }
  $p['read'] = readMin($p['body_html'], $p['lead']);
  $posts[] = $p;
}
$all = [];
foreach ($legacy as $i => $l) { $l['seq'] = $i; $all[] = $l; }
foreach ($posts as $i => $p) $all[] = ['slug' => $p['slug'], 'title' => $p['title'], 'desc' => $p['description'], 'date' => $p['date'], 'read' => $p['read'], 'seq' => 1000 + $i];
$seen = [];
$all = array_values(array_filter($all, function ($a) use (&$seen) { if (isset($seen[$a['slug']])) return false; return $seen[$a['slug']] = true; }));
usort($all, function ($a, $b) { return strcmp($b['date'], $a['date']) ?: ($b['seq'] <=> $a['seq']); });
$chron = array_reverse($all); // mais antigo primeiro, para anterior/próximo

/* ---------- modelo ---------- */
$tpl = @file_get_contents("$WEB/blog/$TEMPLATE_SLUG/index.html");
if (!$tpl) fail('modelo de post não encontrado');
$a = strpos($tpl, '<header class="case-hero post-hero">');
$cn = strpos($tpl, '<nav class="case-nav"');
$b = $cn === false ? false : strpos($tpl, '</nav>', $cn);
if ($a === false || $b === false) fail('estrutura do modelo mudou (header/case-nav)');
$tplHead = substr($tpl, 0, $a);
$tplFoot = substr($tpl, $b + 6);

function navFor($slug, $chron) {
  $i = array_search($slug, array_column($chron, 'slug'));
  $prev = $i > 0 ? $chron[$i - 1] : null;
  $next = ($i !== false && $i < count($chron) - 1) ? $chron[$i + 1] : null;
  return '<nav class="case-nav" aria-label="Outros posts">'
    . ($prev ? '<a href="../' . $prev['slug'] . '/"><span>← Anterior</span><strong>' . h($prev['title']) . '</strong></a>' : '<span></span>')
    . ($next ? '<a href="../' . $next['slug'] . '/"><span>Próximo →</span><strong>' . h($next['title']) . '</strong></a>' : '<span></span>')
    . '</nav>';
}

function buildPost($p, $chron) {
  global $tplHead, $tplFoot, $BASE;
  $url = "$BASE/blog/{$p['slug']}/";
  $img = !empty($p['cover']) ? "$BASE/assets/img/blog/" . basename($p['cover']) : "$BASE/assets/img/og-casa.png";
  $alt = $p['cover_alt'] ?? $p['title'];
  $head = $tplHead;
  $head = rep('#https://acasadesign\.pro/blog/[a-z0-9-]+/#', $url, $head);
  $head = rep('#<title>[^<]*</title>#', '<title>' . h($p['seo_title']) . '</title>', $head, 1);
  $head = rep('#(<meta (?:property|name)="(?:og:title|twitter:title)" content=")[^"]*"#', h($p['seo_title']) . '"', $head);
  $head = rep('#(<meta (?:property|name)="(?:description|og:description|twitter:description)" content=")[^"]*"#', h($p['description']) . '"', $head);
  $head = rep('#(<meta (?:property|name)="(?:og:image|twitter:image)" content=")[^"]*"#', h($img) . '"', $head);
  $head = rep('#(<meta property="og:image:alt" content=")[^"]*"#', h($alt) . '"', $head);
  if (!empty($p['cover'])) {
    $head = rep('#(<meta property="og:image:width" content=")[^"]*"#', '1200"', $head);
    $head = rep('#(<meta property="og:image:height" content=")[^"]*"#', '630"', $head);
    $ext = strtolower(pathinfo($p['cover'], PATHINFO_EXTENSION));
    $head = rep('#(<meta property="og:image:type" content=")[^"]*"#', 'image/' . ($ext === 'jpg' ? 'jpeg' : $ext) . '"', $head);
  }
  $head = rep('#(<meta property="article:published_time" content=")[^"]*"#', $p['date'] . '"', $head);
  if (!empty($p['keywords'])) {
    $kw = '<meta name="keywords" content="' . h(implode(', ', $p['keywords'])) . '">';
    $head = preg_match('#<meta name="keywords"[^>]*>#', $head) ? rep('#<meta name="keywords"[^>]*>#', $kw, $head) : str_replace('</title>', "</title>\n  $kw", $head);
  }
  $ld = ['@context' => 'https://schema.org', '@graph' => [
    ['@type' => 'BlogPosting', '@id' => $url . '#post', 'headline' => $p['title'], 'description' => $p['description'], 'url' => $url,
     'mainEntityOfPage' => $url, 'image' => $img, 'inLanguage' => 'pt-BR', 'datePublished' => $p['date'], 'dateModified' => $p['updated'] ?? $p['date'],
     'keywords' => $p['keywords'] ?? [],
     'author' => ['@type' => 'Person', '@id' => "$BASE/#cassius", 'name' => 'Cassius Fraga', 'url' => "$BASE/#fundador"],
     'publisher' => ['@type' => 'Organization', '@id' => "$BASE/#estudio", 'name' => 'Casa Design', 'logo' => ['@type' => 'ImageObject', 'url' => "$BASE/assets/img/logo-casa.svg"]],
     'isPartOf' => ['@type' => 'Blog', '@id' => "$BASE/blog/#blog"]],
    ['@type' => 'BreadcrumbList', 'itemListElement' => [
      ['@type' => 'ListItem', 'position' => 1, 'name' => 'Casa Design', 'item' => "$BASE/"],
      ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blog', 'item' => "$BASE/blog/"],
      ['@type' => 'ListItem', 'position' => 3, 'name' => $p['title']]]]]];
  $head = rep('#<script type="application/ld\+json">.*?</script>#s', '<script type="application/ld+json">' . json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>', $head, 1);

  $cover = '';
  if (!empty($p['cover'])) {
    $cover = '<figure class="case-cover"><img src="../../assets/img/blog/' . h(basename($p['cover'])) . '" alt="' . h($alt) . '" width="1200" height="630"></figure>' . "\n";
  }
  $main = '<header class="case-hero post-hero">' . "\n"
    . '  <div class="breadcrumb"><a href="../../">Casa Design</a> / <a href="../../blog/">Blog</a> / ' . h($p['title']) . "</div>\n"
    . '  <h1 class="case-title">' . h($p['title']) . "</h1>\n"
    . '  <p class="lead case-summary">' . h($p['lead']) . "</p>\n</header>\n"
    . "<dl class=\"case-meta\">\n"
    . '  <div><dt>Publicado</dt><dd><time datetime="' . $p['date'] . '">' . datePt($p['date']) . "</time></dd></div>\n"
    . '  <div><dt>Leitura</dt><dd>' . $p['read'] . "</dd></div>\n"
    . '  <div><dt>Autor</dt><dd><a href="../../#fundador">Cassius Fraga</a></dd></div>' . "\n</dl>\n"
    . $cover
    . "<article class=\"post-body\">\n" . $p['body_html'] . "\n</article>\n"
    . '<aside class="post-cta"><div class="section-tag">Diagnóstico de marca</div><h2>Quer saber do que a sua marca precisa?</h2><p>Responda quatro perguntas e receba uma recomendação inicial. A conversa continua no WhatsApp, direto com o Cassius.</p><a class="btn-cta" href="../../#diagnostico">Fazer o diagnóstico</a></aside>' . "\n"
    . navFor($p['slug'], $chron);
  return $head . $main . $tplFoot;
}

/* ---------- publica posts novos/alterados ---------- */
$changed = 0;
foreach ($posts as $p) {
  if (!empty($p['cover'])) {
    $src = $REPO . '/' . ltrim($p['cover'], '/');
    if (is_file($src)) { if (writeIfChanged("$WEB/assets/img/blog/" . basename($src), file_get_contents($src))) logm('capa copiada: ' . basename($src)); }
    else { logm('capa não encontrada, usando imagem padrão: ' . $p['cover']); unset($p['cover']); }
  }
  if (writeIfChanged("$WEB/blog/{$p['slug']}/index.html", buildPost($p, $chron))) { $changed++; logm('publicado: /blog/' . $p['slug'] . '/'); }
}

/* ---------- atualiza "Próximo" dos posts antigos ---------- */
foreach ($chron as $i => $c) {
  $f = "$WEB/blog/{$c['slug']}/index.html";
  if (!is_file($f)) continue;
  $html = file_get_contents($f);
  $nav = navFor($c['slug'], $chron);
  $new = rep('#<nav class="case-nav" aria-label="Outros posts">.*?</nav>#s', $nav, $html, 1);
  if ($new && $new !== $html && writeIfChanged($f, $new)) logm('navegação atualizada: ' . $c['slug']);
}

/* ---------- índice do blog ---------- */
$idxF = "$WEB/blog/index.html";
$idx = file_get_contents($idxF);
$items = '';
foreach ($all as $p) $items .= '  <a class="blog-item" href="' . $p['slug'] . '/"><div class="bm">' . datePt($p['date']) . ' · ' . $p['read'] . ' de leitura</div><h2>' . h($p['title']) . '</h2><p>' . h($p['desc']) . "</p></a>\n";
$idx2 = rep('#<section class="blog-list">.*?</section>#s', "<section class=\"blog-list\">\n" . $items . '</section>', $idx, 1);
$blogLd = ['@context' => 'https://schema.org', '@graph' => [
  ['@type' => 'Blog', '@id' => "$BASE/blog/#blog", 'name' => 'Blog da Casa Design', 'url' => "$BASE/blog/", 'inLanguage' => 'pt-BR', 'publisher' => ['@id' => "$BASE/#estudio"],
   'blogPost' => array_map(function ($p) use ($BASE) { return ['@type' => 'BlogPosting', 'headline' => $p['title'], 'url' => "$BASE/blog/{$p['slug']}/", 'datePublished' => $p['date']]; }, $all)],
  ['@type' => 'BreadcrumbList', 'itemListElement' => [['@type' => 'ListItem', 'position' => 1, 'name' => 'Casa Design', 'item' => "$BASE/"], ['@type' => 'ListItem', 'position' => 2, 'name' => 'Blog']]]]];
$idx2 = rep('#<script type="application/ld\+json">.*?</script>#s', '<script type="application/ld+json">' . json_encode($blogLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>', $idx2, 1);
if (writeIfChanged($idxF, $idx2)) logm('índice do blog atualizado');

/* ---------- sitemap ---------- */
$smF = "$WEB/sitemap.xml";
$sm = file_get_contents($smF);
$sm2 = $sm;
foreach ($posts as $p) {
  $loc = "$BASE/blog/{$p['slug']}/";
  $img = !empty($p['cover']) && is_file($REPO . '/' . ltrim($p['cover'], '/')) ? "$BASE/assets/img/blog/" . basename($p['cover']) : "$BASE/assets/img/og-casa.png";
  $entry = "  <url><loc>$loc</loc><lastmod>" . ($p['updated'] ?? $p['date']) . "</lastmod><changefreq>monthly</changefreq><priority>0.6</priority><image:image><image:loc>$img</image:loc></image:image></url>\n";
  if (strpos($sm2, "<loc>$loc</loc>") === false) $sm2 = str_replace('</urlset>', $entry . '</urlset>', $sm2);
  else $sm2 = rep('#  <url><loc>' . preg_quote($loc, '#') . '</loc>.*?</url>\n#s', $entry, $sm2, 1);
}
if ($posts) $sm2 = rep('#(<loc>' . preg_quote("$BASE/blog/", '#') . '</loc>\s*<lastmod>)[^<]*#', max(array_column($posts, 'date')), $sm2, 1);
if ($sm2 !== $sm) {
  if (@simplexml_load_string($sm2) === false) fail('sitemap gerado inválido, mantido o anterior');
  writeIfChanged($smF, $sm2); logm('sitemap atualizado');
}

/* ---------- llms.txt ---------- */
$llF = "$WEB/llms.txt";
$ll = file_get_contents($llF);
$ll2 = $ll;
foreach ($posts as $p) {
  $line = "- [{$p['title']}]($BASE/blog/{$p['slug']}/): {$p['description']}";
  if (strpos($ll2, "($BASE/blog/{$p['slug']}/)") === false) { $eol = strpos($ll2, "\r\n") !== false ? "\r\n" : "\n"; $ll2 = rep('/(## Blog\r?\n)/', $line . $eol, $ll2, 1); }
}
if ($ll2 !== $ll) { writeIfChanged($llF, $ll2); logm('llms.txt atualizado'); }

logm("ok: $changed post(s) publicados/alterados, " . count($all) . ' no índice');
finish(0);
