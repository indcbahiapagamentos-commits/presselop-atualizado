<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_auth();

header('Content-Type: text/html; charset=utf-8');
require_once __DIR__.'/lib_gerador_site.php';

function flash_and_back(?string $ok, ?string $err){
  if (session_status() !== PHP_SESSION_ACTIVE) @session_start();
  if ($ok) $_SESSION['flash_ok'] = $ok;
  if ($err) $_SESSION['flash_err'] = $err;
  header('Location: ./index.php'); exit;
}

// Helpers
function so_digitos(string $s): string {
  return preg_replace('/\D+/', '', $s);
}

function extrair_cnpj_de_texto(string $texto): ?string {
  // 1) formatado 00.000.000/0000-00
  if (preg_match('~(\d{2}\.\d{3}\.\d{3}/\d{4}-\d{2})~', $texto, $m)) {
    $cnpj = so_digitos($m[1]);
    if (strlen($cnpj) === 14) return $cnpj;
  }
  // 2) só dígitos
  if (preg_match('~\b(\d{14})\b~', $texto, $m)) {
    return $m[1];
  }
  return null;
}

function descobrir_cnpj_do_dominio(string $dominio, ?string $linkAtual = null): ?string {
  // 1) a partir do link Atual (se enviado)
  if ($linkAtual) {
    if ($c = extrair_cnpj_de_texto($linkAtual)) return $c;
  }
  // 2) tenta buscar o HTML do site ativo e procurar um CNPJ impresso
  foreach (['https://', 'http://'] as $scheme) {
    $url = $scheme . $dominio . '/';
    $ctx = stream_context_create([ 'http'=> ['timeout'=>8, 'follow_location'=>1, 'ignore_errors'=>true] ]);
    $html = @file_get_contents($url, false, $ctx);
    if (is_string($html) && $html !== '') {
      if ($c = extrair_cnpj_de_texto($html)) return $c;
    }
  }
  return null;
}

// ========== FLUXO PRINCIPAL ==========

$dominio = isset($_POST['dominio']) ? trim($_POST['dominio']) : '';
$acesso  = isset($_POST['acesso'])  ? trim($_POST['acesso'])  : '';
$linkAtualOpc = isset($_POST['link_atual']) ? trim($_POST['link_atual']) : null;

// Suporte a operação em massa
if (isset($_POST['em_massa']) && $_POST['em_massa'] === '1') {
  $lista = isset($_POST['sites_lista']) ? trim((string)$_POST['sites_lista']) : '';
  $dominios = preg_split('~\r?\n~', $lista);
  $ok = []; $falhas = [];
  
  foreach ($dominios as $d) {
    $d = trim($d);
    if ($d === '') continue;
    $d = preg_replace('~[^A-Za-z0-9\.\-]~', '', $d);
    $c = descobrir_cnpj_do_dominio($d, $linkAtualOpc);
    if (!$c) { $falhas[] = $d . ' (CNPJ não encontrado)'; continue; }
    
    try {
        // Gera o site
        $Ger = new GeradorSiteGoogleAds($c);
        $Ger->buscarDadosAPI();
        $siteHTML = $Ger->gerarSiteCompleto();
        
        // Salva no disco
        $baseSites = realpath(__DIR__ . '/../sites');
        $siteDir = $baseSites . DIRECTORY_SEPARATOR . $d;
        if (!is_dir($siteDir)) @mkdir($siteDir, 0775, true);
        $indexPath = $siteDir . DIRECTORY_SEPARATOR . 'index.html';
        
        if (is_file($indexPath)) {
            @copy($indexPath, $siteDir . DIRECTORY_SEPARATOR . 'index.html.bak-' . date('Ymd-His'));
        }
        
        file_put_contents($indexPath, $siteHTML);
        
        // Salva meta.json
        $meta = ['cnpj'=>$c, 'acesso'=>$acesso, 'updated_at'=>date('c')];
        @file_put_contents($siteDir . DIRECTORY_SEPARATOR . 'meta.json', json_encode($meta, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));
        
        // Salva no banco
        Database::upsertSite($d, [
            'cnpj' => $c,
            'link_acesso' => $acesso,
            'google_tag_id' => null,
            'google_tag_label' => null
        ]);
        
        $ok[] = $d;
    } catch (Exception $e) {
        $falhas[] = $d . ' (Erro: ' . $e->getMessage() . ')';
    }
  }
  
  $_SESSION['flash_ok'] = 'Gerado com sucesso (' . count($ok) . '): ' . implode(', ', array_slice($ok, 0, 10)) . (count($ok) > 10 ? '...' : '');
  if ($falhas) $_SESSION['flash_err'] = 'Falhas (' . count($falhas) . '): ' . implode('; ', array_slice($falhas, 0, 5)) . (count($falhas) > 5 ? '...' : '');
  header('Location: ./index.php'); exit;
}

if ($dominio === '' || $acesso === '') {
  flash_and_back(null, 'Informe domínio e o link de acesso.');
}

// Saneia domínio
$dominio = preg_replace('~[^A-Za-z0-9\.\-]~', '', $dominio);

// Descobre CNPJ automaticamente
$cnpj = descobrir_cnpj_do_dominio($dominio, $linkAtualOpc);
if (!$cnpj) {
  flash_and_back(null, 'Não consegui identificar o CNPJ automaticamente para ' . $dominio . '. Verifique se o link/HTML contém CNPJ.');
}

// Normaliza link
if (!preg_match('~^https?://~i', $acesso)) { 
    $acesso = 'https://'.$acesso; 
}
$acesso = rtrim($acesso, '/');

// ===== GERAR SITE COMPLETO =====
try {
    $Ger = new GeradorSiteGoogleAds($cnpj);
    $Ger->buscarDadosAPI();
    $siteHTML = $Ger->gerarSiteCompleto();
} catch (Throwable $e) {
    flash_and_back(null, 'Falha ao gerar site: '.$e->getMessage());
}

// Personalizar para "Atendimento" (estilo rosa)
$siteHTML = preg_replace('~background\s*:\s*linear-gradient\([^;]*\)~i', 'background-color: #fffdfd', $siteHTML);
$siteHTML = preg_replace('~background-image\s*:\s*linear-gradient\([^;]*\)~i', 'background-image: none', $siteHTML);

$pinkStyle = "<style>
  body{background: linear-gradient(180deg,#fff8fb 0%, #ffffff 55%) !important;}
  header, .hero, .hero-section, #home, .topo, .banner, .header{
    background: linear-gradient(135deg,#fae1ea 0%, #ffffff 100%) !important;
    background-image:none !important;
  }
</style>";
$siteHTML = preg_replace('~</head>~i', $pinkStyle . '</head>', $siteHTML, 1);

// Ajustes de título
$siteHTML = preg_replace('~<h1[^>]*>.*?</h1>~is', '<h1>Atendimento ao Cliente</h1>', $siteHTML, 1);
$siteHTML = preg_replace('~(<h1[^>]*>.*?</h1>)\s*<p[^>]*>.*?</p>~is', '$1', $siteHTML, 1);

// Logo do topo
$logoAt = "<div class='logo'><a href='#home' class='no-underline' style='display:inline-flex;gap:.5rem;align-items:center'>
  <span style='display:inline-flex;width:28px;height:28px;border-radius:9px;background:#ec4899;box-shadow:0 2px 10px rgba(236,72,153,.35)'></span>
  <strong style='color:inherit;'>Atendimento</strong></a></div>";
$siteHTML = preg_replace('~<div class=[\'"]logo[\'"][^>]*>.*?</div>~is', $logoAt, $siteHTML, 1);

// Substituir links de navegação e botões para apontarem ao link de acesso
$safeLink = htmlspecialchars($acesso, ENT_QUOTES, 'UTF-8');
$siteHTML = str_ireplace('>Fale Conosco<', '>Acesso<', $siteHTML);
$siteHTML = preg_replace('~href=("|\')#(home|inicio|topo|sobre|contato)\1~i', 'href="'.$safeLink.'" target="_blank" rel="noopener noreferrer nofollow"', $siteHTML);
$siteHTML = preg_replace('~href=("|\')#[a-z0-9_-]+\1~i', 'href="'.$safeLink.'" target="_blank" rel="noopener noreferrer nofollow"', $siteHTML);
$siteHTML = preg_replace('~href=("|\')(?:https?:)?//(?:wa\.me|api\.whatsapp\.com)[^"\']*\1~i', 'href="'.$safeLink.'" target="_blank" rel="noopener noreferrer nofollow"', $siteHTML);
$siteHTML = preg_replace('~<a([^>]+class=\"[^\"]*whats[^\"]*\"[^>]*)href=\"[^\"]*\"~i', '<a$1href="'.$safeLink.'"', $siteHTML);

// CSS refinamento
$refino = "<style>:root{--pink-body:#fff7fb;--pink-hero:#ffe7f1;--ink-strong:#2f2a3a;--ink:#4a4458;--line:#efdfe6}
body{background:var(--pink-body)!important;color:var(--ink)} header,.hero,.hero-section,#home,.topo,.banner,.header{background:var(--pink-hero)!important;background-image:none!important}
h1,h2,h3{color:#1f2937}</style>";
$siteHTML = preg_replace('~</head>~i', $refino . '</head>', $siteHTML, 1);

// ===== BUSCAR GOOGLE TAG DO BANCO (se já configurada) =====
$siteData = Database::getSite($dominio);
$googleTagId = null;
$googleTagLabel = null;

if ($siteData && $siteData['google_tag_id'] && $siteData['google_tag_label']) {
    $googleTagId = $siteData['google_tag_id'];
    $googleTagLabel = $siteData['google_tag_label'];
}

// Remove tags antigas (caso existam)
$siteHTML = preg_replace('~<!-- Google tag \(gtag\.js\) -->.*?</script>\s*~s', '', $siteHTML);
$siteHTML = preg_replace('~<!-- Event snippet for.*?</script>\s*~s', '', $siteHTML);

// Injeta Google Tag se configurada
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
    $siteHTML = preg_replace('~</head>~i', $googleTag . '</head>', $siteHTML, 1);
}

// ===== INJETA SCRIPT DE TRACKING =====
$trackUrl = 'https://' . $_SERVER['HTTP_HOST'] . '/painel/track.php';
$trackingScript = "
<script>
(function() {
    'use strict';
    const TRACK_URL = '{$trackUrl}';
    const DOMINIO = '{$dominio}';
    
    function trackView() {
        const data = new FormData();
        data.append('dominio', DOMINIO);
        data.append('tipo', 'view');
        if (navigator.sendBeacon) {
            navigator.sendBeacon(TRACK_URL, data);
        } else {
            fetch(TRACK_URL, { method: 'POST', body: data, keepalive: true }).catch(function() {});
        }
    }
    
    function trackClick(event) {
        const data = new FormData();
        data.append('dominio', DOMINIO);
        data.append('tipo', 'click');
        if (navigator.sendBeacon) {
            navigator.sendBeacon(TRACK_URL, data);
        }
    }
    
    if (document.readyState === 'complete') {
        trackView();
    } else {
        window.addEventListener('load', trackView);
    }
    
    document.addEventListener('DOMContentLoaded', function() {
        const buttons = document.querySelectorAll('a.btn, a.btn-primary, a.cta, button[type=\"submit\"]');
        buttons.forEach(function(btn) { btn.addEventListener('click', trackClick); });
        
        const externalLinks = document.querySelectorAll('a[href^=\"http\"]');
        externalLinks.forEach(function(link) {
            const href = link.getAttribute('href');
            if (href && !href.includes(window.location.hostname)) {
                link.addEventListener('click', trackClick);
            }
        });
    });
})();
</script>
";

$siteHTML = preg_replace('~</body>~i', $trackingScript . '</body>', $siteHTML, 1);

// HTML final
$html = $siteHTML;

// ===== SALVAR NO DISCO =====
$baseSites = realpath(__DIR__.'/../sites') ?: (__DIR__.'/../sites');
$siteDir = $baseSites . DIRECTORY_SEPARATOR . $dominio;
$indexPath = $siteDir . DIRECTORY_SEPARATOR . 'index.html';

// Cria pasta se não existir
if (!is_dir($siteDir)) { @mkdir($siteDir, 0775, true); }

// Backup da index atual (se existir)
if (is_file($indexPath)) {
    $stamp = date('Ymd-His');
    @copy($indexPath, $siteDir . DIRECTORY_SEPARATOR . 'index.html.bak-'.$stamp);
}

// Grava nova index
$okWrite = @file_put_contents($indexPath, $html);
if ($okWrite === false) {
    flash_and_back(null, 'Falha ao gravar em '.$indexPath);
}

// macaco.php
$macacoContent = "<?php echo 'ok'; ?>";
@file_put_contents($siteDir . DIRECTORY_SEPARATOR . 'macaco.php', $macacoContent);

// Salva meta.json
$meta = ['cnpj'=>$cnpj, 'acesso'=>$acesso, 'updated_at'=>date('c')];
@file_put_contents($siteDir . DIRECTORY_SEPARATOR . 'meta.json', json_encode($meta, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));

// ===== SALVAR NO BANCO DE DADOS =====
try {
    Database::upsertSite($dominio, [
        'cnpj' => $cnpj,
        'link_acesso' => $acesso,
        'google_tag_id' => $googleTagId,
        'google_tag_label' => $googleTagLabel
    ]);
} catch (Exception $e) {
    error_log('Erro ao salvar no banco: ' . $e->getMessage());
    // Continua mesmo se falhar o banco
}

flash_and_back('Site gerado com sucesso em /sites/'.$dominio.'/ (tracking e Google Tag injetados)', null);