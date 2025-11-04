<?php
declare(strict_types=1);
require_once __DIR__.'/config.php';
require_once __DIR__.'/db.php';
require_auth();
header('Content-Type: text/html; charset=utf-8');

function flash_back($ok=null,$err=null){
  if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
  if ($ok) $_SESSION['flash_ok']=$ok;
  if ($err) $_SESSION['flash_err']=$err;
  header('Location: ./index.php'); exit;
}

$acesso  = isset($_POST['acesso'])  ? trim((string)$_POST['acesso'])  : '';
if ($acesso==='') flash_back(null,'Informe o novo link.');

$acesso = trim($acesso, " \t\n\r\0\x0B\"' ");
if (!preg_match('~^https?://~i',$acesso)) $acesso = 'https://'.$acesso;
$acesso = rtrim($acesso,'/');
$safe = htmlspecialchars($acesso, ENT_QUOTES, 'UTF-8');

$base = $SITES_DIR;
if (!$base || !is_dir($base)) flash_back(null, 'Pasta sites/ não encontrada.');

$ok = []; $skip = []; $fail = [];
$dh = opendir($base);
if ($dh) {
  while (($f = readdir($dh)) !== false) {
    if ($f === '.' || $f === '..' || $f === '.keep') continue;
    $dir = $base . DIRECTORY_SEPARATOR . $f;
    if (!is_dir($dir)) continue;
    $idx = $dir . DIRECTORY_SEPARATOR . 'index.html';
    $metaPath = $dir . DIRECTORY_SEPARATOR . 'meta.json';
    
    if (!is_file($idx)) { 
        $skip[]=$f.' (sem index)'; 
        continue; 
    }
    
    // Buscar dados do site no banco
    $siteData = Database::getSite($f);
    $googleTagId = null;
    $googleTagLabel = null;
    $cnpj = null;
    
    if ($siteData) {
        $googleTagId = $siteData['google_tag_id'];
        $googleTagLabel = $siteData['google_tag_label'];
        $cnpj = $siteData['cnpj'];
    }
    
    // Tentar pegar do meta.json também
    if (is_file($metaPath)) {
        $meta = @json_decode((string)@file_get_contents($metaPath), true);
        if (is_array($meta)) {
            if (!$cnpj && !empty($meta['cnpj'])) {
                $cnpj = $meta['cnpj'];
            }
            // Se meta.json tiver link antigo, usa ele
            $old = !empty($meta['acesso']) ? (string)$meta['acesso'] : null;
        }
    }

    // Lê HTML
    $html = (string)@file_get_contents($idx);
    if ($html==='') { 
        $fail[]=$f.' (não leu index)'; 
        continue; 
    }

    // Detectar link antigo do HTML se não tiver no meta
    if (!isset($old) || !$old) {
        if (preg_match('~<a[^>]+href=["\'](https?://[^"\']+)["\'][^>]*>\s*(?:<[^>]+>\s*)*(Acesso|Atendimento|Entrar)~i', $html, $m)) {
            $old = $m[1];
        } elseif (preg_match('~href=["\'](https?://[^"\']+)["\'][^>]*class=["\'][^"\']*(btn|cta)~i', $html, $m)) {
            $old = $m[1];
        }
    }

    // Variantes do link antigo
    $variants = [];
    if (isset($old) && $old) {
        $old = trim($old, " \t\n\r\0\x0B\"' "); 
        $old = rtrim($old,'/');
        $variants[] = $old; 
        $variants[] = $old.'/';
        $variants[] = htmlspecialchars($old, ENT_QUOTES, 'UTF-8');
        $variants[] = htmlspecialchars($old.'/', ENT_QUOTES, 'UTF-8');
        $variants[] = '%22'.$old.'%22'; 
        $variants[] = '%22'.$old.'/%22';
    }

    // Substituições
    $html = preg_replace('~href=(\"|\')#contato\1~i', 'href="'.$safe.'" target="_blank" rel="noopener noreferrer nofollow"', $html);
    $html = preg_replace('~href=(\"|\')#sobre\1~i',   'href="'.$safe.'" target="_blank" rel="noopener noreferrer nofollow"', $html);
    
    foreach ($variants as $ov) {
      $q = preg_quote($ov, '~');
      $html = preg_replace('~href=(\"|\')'.$q.'\1~i', 'href="'.$safe.'" target="_blank" rel="noopener noreferrer nofollow"', $html);
      $html = preg_replace('~data-(link|url|href)=(\"|\')'.$q.'\2~i', 'data-$1="'.$safe.'"', $html);
      $html = preg_replace('~(location\s*\.\s*href\s*=\s*)(\"|\')'.$q.'\2~i', '$1"'.$safe.'"', $html);
      $html = preg_replace('~(open\s*\(\s*)(\"|\')'.$q.'\2~i', '$1"'.$safe.'"', $html);
    }
    $html = preg_replace('~href=\"%22(https?://[^\"]+)%22\"~i', 'href="$1"', $html);

    // ===== PRESERVAR/RE-INJETAR GOOGLE TAG =====
    // Remove qualquer tag antiga do Google
    $html = preg_replace('~<!-- Google tag \(gtag\.js\) -->.*?</script>\s*~s', '', $html);
    $html = preg_replace('~<!-- Event snippet for.*?</script>\s*~s', '', $html);

    // Se houver Google Tag configurada, re-injeta antes do </head>
    if ($googleTagId && $googleTagLabel) {
        $googleTag = "
<!-- Google tag (gtag.js) -->
<script async src=\"https://www.googletagmanager.com/gtag/js?id={$googleTagId}\"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
  gtag('config', '{$googleTagId}');
</script>

<!-- Event snippet for conversion page -->
<script>
  gtag('event', 'conversion', {'send_to': '{$googleTagId}/{$googleTagLabel}'});
</script>
";
        
        // Injeta antes do </head>
        $html = preg_replace('~</head>~i', $googleTag . '</head>', $html, 1);
    }

    // Grava
    @copy($idx, $dir . DIRECTORY_SEPARATOR . 'index.html.bak-'.date('Ymd-His'));
    if (@file_put_contents($idx, $html) === false) { 
        $fail[]=$f.' (não gravou)'; 
        continue; 
    }

    // Atualiza meta.json
    $meta = is_file($metaPath) ? @json_decode((string)@file_get_contents($metaPath), true) : [];
    if (!is_array($meta)) $meta = [];
    $meta['acesso'] = $acesso; 
    $meta['updated_at'] = date('c');
    @file_put_contents($metaPath, json_encode($meta, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));

    // ===== ATUALIZAR BANCO DE DADOS =====
    try {
        Database::upsertSite($f, [
            'cnpj' => $cnpj,
            'link_acesso' => $acesso,
            'google_tag_id' => $googleTagId,
            'google_tag_label' => $googleTagLabel
        ]);
    } catch (Exception $e) {
        error_log('Erro ao atualizar banco para ' . $f . ': ' . $e->getMessage());
        // Continua mesmo se falhar o banco
    }

    $ok[]=$f;
  }
  closedir($dh);
}

$msg = [];
if ($ok)   $msg[] = 'Atualizados ('.count($ok).'): '.implode(', ', array_slice($ok, 0, 10)).(count($ok) > 10 ? '...' : '');
if ($skip) $msg[] = 'Ignorados ('.count($skip).'): '.implode(', ', array_slice($skip, 0, 5)).(count($skip) > 5 ? '...' : '');
if ($fail) $msg[] = 'Falhas ('.count($fail).'): '.implode(', ', array_slice($fail, 0, 5)).(count($fail) > 5 ? '...' : '');

flash_back($msg ? implode(' | ', $msg) . ' (Google Tags preservadas)' : 'Nada para atualizar.', null);