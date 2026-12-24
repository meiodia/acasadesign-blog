<?php
// Publica site/ em public_html do cassiusfraga.com. Roda pelo cron, depois do git pull.
$repo = __DIR__; $home = '/home/cassiusf'; $web = $home . '/public_html'; $bkp = $home . '/site-backups';
$log = function ($m) { echo date('c') . ' ' . $m . "\n"; };
if (is_file("$repo/PAUSAR")) { $log('pausado'); exit; }
if (!is_dir($web) || !is_dir("$repo/site")) { $log('pasta ausente'); exit(1); }
if (is_file("$repo/ESPIAR")) {
  $h = file("$web/index.html"); $o = ''; $in = false;
  foreach ($h as $n => $l) {
    if (strpos($l, 'works-grid') !== false && strpos($l, '<') !== false) $in = true;
    if ($in || preg_match('/works-grid|\.work-|fatia|xingu|informe|home ?broker|small-img|data-(en|pt)|i18n/i', $l)) $o .= ($n + 1) . ': ' . mb_substr(rtrim($l), 0, 700) . "\n";
    if ($in && strpos($l, '</section>') !== false) $in = false;
  }
  file_put_contents("$bkp/trecho.txt", $o);
}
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
