<?php
/*
 * Publica páginas completas e arquivos seguros da raiz. A publicação inteira
 * é validada antes de qualquer página ou arquivo ser escrito.
 */
return (function () use ($REPO, $WEB) {
  $pagesRoot = $REPO . '/site/pages';
  $sharedRoot = $REPO . '/site/shared';
  $rootFiles = $REPO . '/site/root';
  $assetRoot = $REPO . '/site/assets';
  $errors = [];
  $writePlan = [];
  $pageRoutes = [];
  $pageFiles = [];
  $pageIds = [];
  $addError = function ($message) use (&$errors) { $errors[] = $message; };

  $repoRoot = realpath($REPO);
  $webRoot = realpath($WEB);
  if ($repoRoot === false || $webRoot === false || !is_dir($webRoot)) {
    logm('site: repositório ou WEB_ROOT não é uma pasta acessível');
    return false;
  }
  if (!is_dir($pagesRoot)) {
    logm('site: site/pages/ não encontrado');
    return false;
  }

  $readInsideRepo = function ($path) use ($repoRoot, $addError) {
    $real = realpath($path);
    if ($real === false || strpos($real, $repoRoot . DIRECTORY_SEPARATOR) !== 0 || !is_file($real) || is_link($path)) {
      $addError('fonte ausente, inválida ou fora do repositório: ' . $path);
      return false;
    }
    $content = file_get_contents($real);
    if ($content === false) $addError('não foi possível ler: ' . $path);
    return $content;
  };

  $header = $readInsideRepo($sharedRoot . '/header.html');
  $menuTemplate = $readInsideRepo($sharedRoot . '/menu.html');
  $footerTemplate = $readInsideRepo($sharedRoot . '/footer.html');
  if ($header === false || $menuTemplate === false || $footerTemplate === false) {
    foreach (array_unique($errors) as $error) logm('site: ' . $error);
    logm('site: fragmentos compartilhados incompletos');
    return false;
  }

  $replaceOne = function ($pattern, $replacement, $html, $label) use ($addError) {
    $count = preg_match_all($pattern, $html);
    if ($count === false || $count > 1) {
      $addError("$label deve aparecer no máximo uma vez");
      return $html;
    }
    if ($count === 0) return null;
    $next = preg_replace($pattern, $replacement, $html, 1, $changed);
    if ($next === null || $changed !== 1) {
      $addError("$label não pôde ser atualizado");
      return $html;
    }
    return $next;
  };
  $navSignature = function ($html) {
    $dom = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    libxml_clear_errors();
    $loaded = $dom->loadHTML($html, LIBXML_NONET | LIBXML_COMPACT);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    if (!$loaded) return false;
    $stripWhitespace = function ($node) use (&$stripWhitespace) {
      for ($child = $node->firstChild; $child; ) {
        $next = $child->nextSibling;
        if ($child->nodeType === XML_TEXT_NODE && trim($child->nodeValue) === '') $node->removeChild($child);
        else $stripWhitespace($child);
        $child = $next;
      }
    };
    foreach ($dom->getElementsByTagName('nav') as $nav) {
      if (preg_match('/(?:^|\s)site-nav(?:\s|$)/', $nav->getAttribute('class'))) {
        $stripWhitespace($nav);
        return $dom->saveHTML($nav);
      }
    }
    return false;
  };

  $pageIterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($pagesRoot, FilesystemIterator::SKIP_DOTS)
  );
  foreach ($pageIterator as $file) {
    if ($file->isLink()) { $addError('link simbólico não permitido em site/pages: ' . $file->getPathname()); continue; }
    if (!$file->isFile()) continue;
    $sourcePath = $file->getPathname();
    $sourceRelative = str_replace(DIRECTORY_SEPARATOR, '/', substr($sourcePath, strlen($pagesRoot) + 1));
    if (!preg_match('#^(?:[A-Za-z0-9][A-Za-z0-9._-]*/)*index\.html$#D', $sourceRelative)) {
      $addError('páginas devem usar site/pages/<caminho>/index.html: ' . $sourceRelative);
      continue;
    }
    $content = $readInsideRepo($sourcePath);
    if ($content === false) continue;

    $eol = strpos($content, "\r\n") !== false ? "\r\n" : "\n";
    $directory = dirname($sourceRelative);
    $depth = $directory === '.' ? 0 : substr_count($directory, '/') + 1;
    $prefix = str_repeat('../', $depth);
    $route = $directory === '.' ? '/' : '/' . $directory . '/';
    $isProjects = strpos($route, '/projetos/') === 0;
    $isBlog = strpos($route, '/blog/') === 0;
    $menu = str_replace(
      ['{{ROOT}}', '{{PROJECTS_CURRENT}}', '{{BLOG_CURRENT}}'],
      [$prefix, $isProjects ? ' aria-current="page"' : '', $isBlog ? ' aria-current="page"' : ''],
      $menuTemplate
    );
    if (strpos($menu, '{{') !== false) { $addError('token compartilhado não resolvido no menu: ' . $sourceRelative); continue; }
    $headerForPage = rtrim(str_replace(["\r\n", "\r", "\n"], $eol, $header), "\r\n");
    $menu = rtrim(str_replace(["\r\n", "\r", "\n"], $eol, $menu), "\r\n");
    $footer = str_replace('{{ROOT}}', $prefix, $footerTemplate);
    $footer = rtrim(str_replace(["\r\n", "\r", "\n"], $eol, $footer), "\r\n");

    $headerPattern = '#<a class="skip" href="\#main">.*?<div class="cursor-ring" id="cursorRing" aria-hidden="true"></div>#s';
    $updated = $replaceOne($headerPattern, $headerForPage, $content, 'cabeçalho compartilhado em ' . $sourceRelative);
    if ($updated === null) {
      if (strpos($content, 'class="skip"') !== false || strpos($content, 'id="cursorRing"') !== false) {
        $addError('cabeçalho compartilhado incompleto em ' . $sourceRelative);
        continue;
      }
      $updated = $replaceOne('#<body\b[^>]*>#i', '$0' . $eol . $headerForPage, $content, '<body> em ' . $sourceRelative);
      if ($updated === null) { $addError('<body> ausente em ' . $sourceRelative); continue; }
    }
    $content = $updated;

    $menuPattern = '#<nav\b(?=[^>]*\bclass="[^"]*\bsite-nav\b)[^>]*>.*?</nav>#s';
    $updated = null;
    if (preg_match($menuPattern, $content, $menuMatch) &&
        $navSignature($menuMatch[0]) !== false &&
        $navSignature($menuMatch[0]) === $navSignature($menu)) {
      $updated = $content;
    } else {
      $updated = $replaceOne($menuPattern, $menu, $content, 'menu compartilhado em ' . $sourceRelative);
    }
    if ($updated === null) {
      $mainAt = strpos($content, '<main');
      if ($mainAt === false || strpos($content, '<main', $mainAt + 1) !== false) {
        $addError('não foi possível posicionar o menu compartilhado em ' . $sourceRelative);
        continue;
      }
      $content = substr($content, 0, $mainAt) . $menu . $eol . substr($content, $mainAt);
    } else {
      $content = $updated;
    }

    $footerPattern = '#<footer\b(?=[^>]*\bclass="[^"]*\bsite-footer\b)[^>]*>.*?</footer>#s';
    $updated = $replaceOne($footerPattern, $footer, $content, 'rodapé compartilhado em ' . $sourceRelative);
    if ($updated === null) {
      $bodyEnd = stripos($content, '</body>');
      if ($bodyEnd === false || stripos($content, '</body>', $bodyEnd + 7) !== false) {
        $addError('</body> ausente ou duplicado em ' . $sourceRelative);
        continue;
      }
      $content = substr($content, 0, $bodyEnd) . $footer . $eol . substr($content, $bodyEnd);
    } else {
      $content = $updated;
    }

    $writePlan[$sourceRelative] = $content;
    $pageRoutes[$route] = $sourceRelative;
    $pageFiles[$sourceRelative] = true;
  }

  if (!$pageFiles || !isset($pageRoutes['/'])) {
    $addError('site/pages/index.html é obrigatório para publicar a home');
  }

  if (is_dir($rootFiles)) {
    foreach (scandir($rootFiles) as $name) {
      if ($name === '.' || $name === '..') continue;
      $sourcePath = $rootFiles . '/' . $name;
      if (is_link($sourcePath) || !is_file($sourcePath)) {
        $addError('arquivo de raiz precisa ser um arquivo regular: ' . $name);
        continue;
      }
      if ($name !== '.htaccess' && !preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*$/', $name)) {
        $addError('nome de arquivo de raiz não permitido: ' . $name);
        continue;
      }
      $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
      $allowed = ['txt', 'xml', 'json', 'webmanifest', 'ico', 'svg', 'png', 'jpg', 'jpeg', 'webp', 'html'];
      if ($name !== '.htaccess' && !in_array($extension, $allowed, true)) {
        $addError('tipo de arquivo de raiz não permitido: ' . $name);
        continue;
      }
      if ($extension === 'html' && !preg_match('/^google[0-9a-f]{6,32}\.html$/', $name)) {
        $addError('arquivo HTML de raiz precisa ser uma verificação válida do Search Console: ' . $name);
        continue;
      }
      $content = $readInsideRepo($sourcePath);
      if ($content === false) continue;

      if ($extension === 'html' && trim($content) !== "google-site-verification: $name") {
        $addError('conteúdo de verificação do Search Console inválido: ' . $name);
      } elseif ($name === '.htaccess') {
        $validateRedirects = function ($rules, $label) use ($addError) {
          foreach (preg_split('/\r\n|\r|\n/', $rules) as $lineNumber => $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') continue;
            if (!preg_match('/^Redirect[ \t]+(301|302|303|307|308)[ \t]+(\/[^ \t]*)[ \t]+([^ \t]+)$/i', $line, $match)) {
              $addError("$label contém diretiva não permitida na linha " . ($lineNumber + 1));
              continue;
            }
            $from = $match[2];
            $to = $match[3];
            $fromDecoded = rawurldecode($from);
            $toDecoded = rawurldecode($to);
            if (strpos($from, '//') === 0 || preg_match('#(?:^|/)\.\.(?:/|$)#', $from) ||
                preg_match('#(?:^|/)\.\.(?:/|$)#', $fromDecoded) ||
                strpos($fromDecoded, '\\') !== false || strpos($toDecoded, '\\') !== false ||
                preg_match('/[\x00-\x20\x7f#]/', $fromDecoded) || preg_match('/[\x00-\x20\x7f#]/', $toDecoded)) {
              $addError("$label contém caminho de redirecionamento inseguro na linha " . ($lineNumber + 1));
              continue;
            }
            if (strpos($to, '/') !== 0 || strpos($to, '//') === 0 ||
                preg_match('#(?:^|/)\.\.(?:/|$)#', $to)) {
              if (!preg_match('#^https://acasadesign\.pro(?:/[^ \t]*)?$#i', $to)) {
                $addError("$label só pode redirecionar para caminhos locais ou acasadesign.pro");
              }
            }
          }
        };
        $validateRedirects($content, 'site/root/.htaccess');
        $targetHtaccess = $webRoot . '/.htaccess';
        if (is_link($targetHtaccess)) {
          $addError('o .htaccess existente é link simbólico; não será sobrescrito');
        } elseif (is_file($targetHtaccess)) {
          $existingRules = file_get_contents($targetHtaccess);
          if ($existingRules === false) $addError('não foi possível validar o .htaccess existente');
          else $validateRedirects($existingRules, 'WEB_ROOT/.htaccess existente');
        }
      } elseif ($extension === 'xml') {
        $xml = new DOMDocument();
        if (!$xml->loadXML($content, LIBXML_NONET)) $addError('XML inválido: site/root/' . $name);
      } elseif ($extension === 'json' || $extension === 'webmanifest') {
        if (json_decode($content, true) === null && json_last_error() !== JSON_ERROR_NONE) {
          $addError('JSON inválido: site/root/' . $name);
        }
      }
      if (strpos($content, "\0") !== false && $extension !== 'ico' && $extension !== 'png' && $extension !== 'jpg' && $extension !== 'jpeg' && $extension !== 'webp') {
        $addError('arquivo de texto contém bytes nulos: site/root/' . $name);
      }
      $writePlan[$name] = $content;
    }
  }

  $assetExt = ['jpg', 'jpeg', 'png', 'webp', 'svg', 'gif', 'mp4', 'woff2', 'css', 'js'];
  if (is_dir($assetRoot)) {
    $assetIterator = new RecursiveIteratorIterator(
      new RecursiveDirectoryIterator($assetRoot, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($assetIterator as $file) {
      if ($file->isLink()) { $addError('link simbólico não permitido em site/assets: ' . $file->getPathname()); continue; }
      if (!$file->isFile() || $file->getFilename()[0] === '.') continue;
      $relative = str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen($assetRoot) + 1));
      if (!in_array(strtolower($file->getExtension()), $assetExt, true)) {
        logm("site: tipo não permitido, ignorado: $relative");
        continue;
      }
      $content = $readInsideRepo($file->getPathname());
      if ($content !== false) $writePlan['assets/' . $relative] = $content;
    }
  }

  $parseHtml = function ($html, $label) use ($addError) {
    if (preg_match_all('/<!doctype\s+html\s*>/i', $html) !== 1) {
      $addError('HTML precisa ter um único doctype HTML: ' . $label);
    }
    foreach (['html', 'head', 'body'] as $tag) {
      if (preg_match_all('/<' . $tag . '\b[^>]*>/i', $html) !== 1 ||
          preg_match_all('/<\/' . $tag . '\s*>/i', $html) !== 1) {
        $addError("HTML precisa ter abertura e fechamento explícitos de <$tag>: $label");
      }
    }
    $dom = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    libxml_clear_errors();
    $loaded = $dom->loadHTML($html, LIBXML_NONET | LIBXML_COMPACT);
    $parseErrors = libxml_get_errors();
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    if (!$loaded) {
      $addError('HTML inválido: ' . $label);
      return false;
    }
    foreach ($parseErrors as $parseError) {
      // libxml uses an HTML4 parser, so HTML5 tags and bare query-string ampersands are recoverable.
      if ($parseError->level >= LIBXML_ERR_FATAL) {
        $addError('HTML malformado em ' . $label . ': ' . trim($parseError->message));
      }
    }
    foreach (['html', 'head', 'body'] as $tag) {
      if ($dom->getElementsByTagName($tag)->length !== 1) $addError("HTML precisa ter um único <$tag>: $label");
    }
    foreach ($dom->getElementsByTagName('script') as $script) {
      if (strtolower($script->getAttribute('type')) !== 'application/ld+json') continue;
      json_decode($script->textContent, true);
      if (json_last_error() !== JSON_ERROR_NONE) $addError('schema JSON-LD inválido em ' . $label);
    }
    return $dom;
  };

  foreach ($pageFiles as $relative => $_) {
    $dom = $parseHtml($writePlan[$relative], $relative);
    if (!$dom) continue;
    $ids = [];
    foreach ($dom->getElementsByTagName('*') as $element) {
      if ($element->hasAttribute('id')) $ids[$element->getAttribute('id')] = true;
      if ($element->tagName === 'a' && $element->hasAttribute('name')) $ids[$element->getAttribute('name')] = true;
    }
    $pageIds[$relative] = $ids;
  }

  $normalizePath = function ($segments) {
    $normalized = [];
    foreach ($segments as $segment) {
      if ($segment === '' || $segment === '.') continue;
      if ($segment === '..') {
        if (!$normalized) return false;
        array_pop($normalized);
      } else {
        $normalized[] = $segment;
      }
    }
    return implode('/', $normalized);
  };

  foreach ($pageFiles as $relative => $_) {
    if (!isset($pageIds[$relative])) continue;
    $dom = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    $dom->loadHTML($writePlan[$relative], LIBXML_NONET | LIBXML_COMPACT);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    $directory = dirname($relative);
    $baseSegments = $directory === '.' ? [] : explode('/', $directory);
    foreach ($dom->getElementsByTagName('a') as $link) {
      if (!$link->hasAttribute('href')) continue;
      $href = trim($link->getAttribute('href'));
      if ($href === '' || preg_match('/[\x00-\x20\x7f]/', $href)) {
        if ($href !== '') $addError("link interno malformado em $relative: $href");
        continue;
      }
      $parts = parse_url($href);
      if ($parts === false) { $addError("URL inválida em $relative: $href"); continue; }
      if (isset($parts['scheme']) && !in_array(strtolower($parts['scheme']), ['http', 'https'], true)) continue;
      if (isset($parts['host']) && strtolower($parts['host']) !== 'acasadesign.pro') continue;
      if (isset($parts['scheme']) && !isset($parts['host'])) continue;

      $urlPath = isset($parts['path']) ? rawurldecode($parts['path']) : '';
      if (strpos($urlPath, "\0") !== false || strpos($urlPath, '\\') !== false) {
        $addError("caminho interno inválido em $relative: $href");
        continue;
      }
      $segments = strpos($urlPath, '/') === 0 ? [] : $baseSegments;
      $segments = array_merge($segments, explode('/', $urlPath));
      $targetPath = $normalizePath($segments);
      if ($targetPath === false) { $addError("link sai da raiz pública em $relative: $href"); continue; }
      if ($urlPath === '' || substr($urlPath, -1) === '/') {
        $candidates = [$targetPath === '' ? 'index.html' : $targetPath . '/index.html'];
      } elseif (pathinfo($targetPath, PATHINFO_EXTENSION) === '') {
        $candidates = [$targetPath . '/index.html', $targetPath];
      } else {
        $candidates = [$targetPath];
      }
      $target = false;
      foreach ($candidates as $candidate) {
        if (isset($pageFiles[$candidate])) { $target = $candidate; break; }
        $absolute = $webRoot . '/' . $candidate;
        $real = realpath($absolute);
        if ($real !== false && strpos($real, $webRoot . DIRECTORY_SEPARATOR) === 0 && is_file($real)) {
          $target = $candidate;
          break;
        }
      }
      if ($target === false) { $addError("link interno quebrado em $relative: $href"); continue; }

      if (!empty($parts['fragment'])) {
        $fragment = rawurldecode($parts['fragment']);
        $targetIds = isset($pageIds[$target]) ? $pageIds[$target] : [];
        if (!$targetIds && is_file($webRoot . '/' . $target)) {
          $targetHtml = file_get_contents($webRoot . '/' . $target);
          $targetDom = $parseHtml($targetHtml, $target);
          if ($targetDom) {
            foreach ($targetDom->getElementsByTagName('*') as $element) {
              if ($element->hasAttribute('id')) $targetIds[$element->getAttribute('id')] = true;
              if ($element->tagName === 'a' && $element->hasAttribute('name')) $targetIds[$element->getAttribute('name')] = true;
            }
          }
        }
        if (!isset($targetIds[$fragment])) $addError("fragmento interno inexistente em $relative: $href");
      }
    }
  }

  foreach ($writePlan as $relative => $_) {
    if ($relative === '.htaccess') continue;
    $parts = explode('/', $relative);
    foreach ($parts as $part) {
      if ($part === '' || $part === '.' || $part === '..') {
        $addError('caminho de publicação fora da raiz permitido: ' . $relative);
        break;
      }
    }
  }

  foreach ($writePlan as $relative => $_) {
    $target = $webRoot . '/' . $relative;
    $parts = explode('/', $relative);
    $directory = $webRoot;
    for ($i = 0; $i < count($parts) - 1; $i++) {
      $directory .= '/' . $parts[$i];
      if (is_link($directory)) {
        $addError('destino atravessa link simbólico: ' . $relative);
        break;
      }
      if (file_exists($directory) && !is_dir($directory)) {
        $addError('diretório de destino já é um arquivo: ' . $relative);
        break;
      }
      $realDirectory = realpath($directory);
      if ($realDirectory !== false && strpos($realDirectory . DIRECTORY_SEPARATOR, $webRoot . DIRECTORY_SEPARATOR) !== 0) {
        $addError('destino sai de WEB_ROOT: ' . $relative);
        break;
      }
    }
    if (is_link($target)) $addError('arquivo de destino é link simbólico: ' . $relative);
    elseif (file_exists($target) && !is_file($target)) $addError('destino já existe e não é arquivo: ' . $relative);
  }

  if ($errors) {
    foreach (array_unique($errors) as $error) logm('site: validação: ' . $error);
    logm('site: validação falhou; nenhum arquivo do site foi publicado');
    return false;
  }

  $written = 0;
  foreach ($writePlan as $relative => $content) {
    if (writeIfChanged($webRoot . '/' . $relative, $content)) {
      $written++;
      logm('site: publicado: /' . $relative);
    }
  }
  logm("site: validação concluída; $written arquivo(s) atualizado(s)");
  return true;
})();
