<?php
// Publica site/ em public_html do cassiusfraga.com. Roda pelo cron, depois do git pull.
$repo = __DIR__; $home = getenv('CF_HOME') ?: '/home/cassiusf'; $web = $home . '/public_html'; $bkp = $home . '/site-backups';
$log = function ($m) { echo date('c') . ' ' . $m . "\n"; };
if (is_file("$repo/PAUSAR")) { $log('pausado'); exit; }
if (!is_dir($web) || !is_dir("$repo/site")) { $log('pasta ausente'); exit(1); }
$plan = [];
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$repo/site", FilesystemIterator::SKIP_DOTS));
foreach ($it as $f) {
  if ($f->isLink() || !$f->isFile()) continue;
  $rel = substr($f->getPathname(), strlen("$repo/site/"));
  if (!preg_match('#^(?:[a-z0-9][a-z0-9_-]*/)*[a-z0-9][a-z0-9_.-]*\.(html|webp|png|jpg|svg|css|js|txt|xml|ico|mp4)$#i', $rel)) { $log("recusado: $rel"); exit(1); }
  if ($rel === 'index.html') {
    $h = file_get_contents($f->getPathname());
    if (strlen($h) < 30000 || strpos($h, '</html>') === false) { $log('index.html incompleto, nada publicado'); exit(1); }
  }
  $dst = "$web/$rel";
  if (!is_file($dst) || hash_file('sha256', $dst) !== hash_file('sha256', $f->getPathname())) $plan[$rel] = $f->getPathname();
}
uksort($plan, function ($a, $b) { return (substr($a, -5) === '.html') - (substr($b, -5) === '.html'); }); // html por último
$stamp = date('Ymd-His');
foreach ($plan as $rel => $src) {
  $dst = "$web/$rel";
  if (is_file($dst)) { @mkdir(dirname("$bkp/$stamp/$rel"), 0700, true); if (!copy($dst, "$bkp/$stamp/$rel")) { $log("sem backup: $rel"); exit(1); } }
  @mkdir(dirname($dst), 0755, true);
  if (!copy($src, "$dst.novo") || !rename("$dst.novo", $dst)) { $log("falhou: $rel"); exit(1); }
  chmod($dst, 0644); $log("publicado: $rel");
}

// Trocas pontuais no index.html: cada arquivo de mudancas/ é aplicado uma única vez, por inteiro ou nada.
@mkdir("$bkp/aplicadas", 0700, true);
foreach (glob("$repo/mudancas/*.json") as $m) {
  $n = basename($m, '.json');
  if (is_file("$bkp/aplicadas/$n")) continue;
  $h = file_get_contents("$web/index.html"); $t = json_decode(file_get_contents($m), true);
  if (!$h || !is_array($t)) { $log("$n: arquivo inválido"); break; }
  $ok = true;
  foreach ($t as $k => $x) {
    if (isset($x['card'], $x['atributos'])) { // {"card": texto, "atributos": {"href","src","alt","target"}}: troca atributos já existentes de um único card
      $c = 0; $falta = false;
      $novo = preg_replace_callback('#<a\b[^>]*>(?:(?!</a>).)*</a>#s', function ($m) use ($x, &$c, &$falta) {
        if (strpos($m[0], 'work-card') === false || strpos($m[0], $x['card']) === false) return $m[0];
        $c++; $q = $m[0];
        foreach ($x['atributos'] as $a => $v) {
          if (!in_array($a, ['href', 'src', 'alt', 'target'], true)) { $falta = true; continue; }
          $q = preg_replace_callback('#(\s' . $a . '=")[^"]*(")#', function ($n) use ($v) { return $n[1] . htmlspecialchars($v) . $n[2]; }, $q, 1, $f);
          if ($f !== 1) $falta = true;
        }
        if (isset($x['atributos']['src'])) { // imagem trocada: remove as versões alternativas antigas, que ganhariam do novo src
          $q = preg_replace(['#<source\b[^>]*>\s*#i', '#\s(?:srcset|sizes)="[^"]*"#i'], '', $q);
        }
        return $q;
      }, $h);
      if ($c !== 1 || $falta || !is_string($novo)) { $log("$n: card $k encontrou $c trechos"); $ok = false; } else $h = $novo;
      continue;
    }
    if (isset($x['card'])) { // {"card": texto do card, "href": link}: preenche o link de um card que ainda aponta para "#"
      $c = 0;
      $novo = preg_replace_callback('#<a\b[^>]*>(?:(?!</a>).)*</a>#s', function ($m) use ($x, &$c) {
        if (strpos($m[0], 'work-card') === false || strpos($m[0], $x['card']) === false) return $m[0];
        $q = preg_replace('#^<a\b([^>]*?)href="\#"([^>]*)>#', '<a$1href="' . htmlspecialchars($x['href']) . '" target="_blank" rel="noopener"$2>', $m[0], 1, $f);
        if ($f) $c++;
        return $f ? $q : $m[0];
      }, $h);
      if ($c !== 1 || !is_string($novo)) { $log("$n: card $k encontrou $c trechos"); $ok = false; } else $h = $novo;
      continue;
    }
    $c = substr_count($h, $x['de']);
    if ($c !== 1 && !($c > 1 && !empty($x['todas']))) { $log("$n: troca $k encontrou $c trechos"); $ok = false; } else $h = str_replace($x['de'], $x['para'], $h);
  }
  if (!$ok) { $log("$n: nada alterado"); break; }
  @mkdir("$bkp/$stamp", 0700, true);
  if (strlen($h) < 30000 || strpos($h, '</html>') === false || !copy("$web/index.html", "$bkp/$stamp/index.html")) { $log("$n: abortado"); break; }
  file_put_contents("$web/index.html.novo", $h); rename("$web/index.html.novo", "$web/index.html"); chmod("$web/index.html", 0644);
  touch("$bkp/aplicadas/$n"); $log("$n: aplicado");
}
