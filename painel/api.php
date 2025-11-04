<?php
// painel/api.php - Endpoints AJAX para o painel
declare(strict_types=1);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_auth();

header('Content-Type: application/json; charset=utf-8');

function jsonResponse($data, int $code = 200): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function jsonError(string $message, int $code = 400): void {
    jsonResponse(['success' => false, 'error' => $message], $code);
}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {
    switch ($action) {
        case 'list_sites':
            $page = max(1, (int)($_GET['page'] ?? 1));
            $perPage = 20;
            $search = $_GET['search'] ?? null;
            
            $offset = ($page - 1) * $perPage;
            $sites = Database::getSites($perPage, $offset, $search);
            $total = Database::getTotalSites($search);
            $totalPages = (int)ceil($total / $perPage);
            
            jsonResponse([
                'success' => true,
                'sites' => $sites,
                'pagination' => [
                    'current' => $page,
                    'total' => $totalPages,
                    'per_page' => $perPage,
                    'total_items' => $total
                ]
            ]);
            break;
            
        case 'get_site':
            $dominio = $_GET['dominio'] ?? '';
            if (!$dominio) jsonError('Domínio não informado');
            
            $site = Database::getSite($dominio);
            if (!$site) jsonError('Site não encontrado', 404);
            
            jsonResponse(['success' => true, 'site' => $site]);
            break;
            
        case 'update_google_tag':
            $dominio = $_POST['dominio'] ?? '';
            $tagId = $_POST['tag_id'] ?? '';
            $tagLabel = $_POST['tag_label'] ?? '';
            
            if (!$dominio) jsonError('Domínio não informado');
            
            $site = Database::getSite($dominio);
            if (!$site) jsonError('Site não encontrado', 404);
            
            Database::upsertSite($dominio, [
                'cnpj' => $site['cnpj'],
                'link_acesso' => $site['link_acesso'],
                'google_tag_id' => $tagId,
                'google_tag_label' => $tagLabel
            ]);
            
            // Re-gerar HTML com nova tag
            $baseSites = realpath(__DIR__ . '/../sites');
            $indexPath = $baseSites . DIRECTORY_SEPARATOR . $dominio . DIRECTORY_SEPARATOR . 'index.html';
            
            if (is_file($indexPath)) {
                $html = file_get_contents($indexPath);
                
                // Remove tags antigas do Google
                $html = preg_replace('~<!-- Google tag \(gtag\.js\) -->.*?</script>~s', '', $html);
                $html = preg_replace('~<!-- Event snippet for.*?</script>~s', '', $html);
                
                // Injeta novas tags se fornecidas
                if ($tagId && $tagLabel) {
                    $googleTag = generateGoogleTag($tagId, $tagLabel);
                    $html = preg_replace('~</head>~i', $googleTag . '</head>', $html, 1);
                }
                
                // Backup e salva
                @copy($indexPath, dirname($indexPath) . '/index.html.bak-' . date('Ymd-His'));
                file_put_contents($indexPath, $html);
            }
            
            jsonResponse([
                'success' => true,
                'message' => 'Tag Google atualizada com sucesso'
            ]);
            break;
            
        case 'delete_site':
            $dominio = $_POST['dominio'] ?? '';
            if (!$dominio) jsonError('Domínio não informado');
            
            // Soft delete no banco
            Database::deleteSite($dominio);
            
            // Opcionalmente, remover pasta física
            $removerFisico = ($_POST['remover_fisico'] ?? '0') === '1';
            if ($removerFisico) {
                $baseSites = realpath(__DIR__ . '/../sites');
                $siteDir = $baseSites . DIRECTORY_SEPARATOR . $dominio;
                
                if (is_dir($siteDir)) {
                    // Backup antes de deletar
                    $backupDir = __DIR__ . '/../backup_sites';
                    if (!is_dir($backupDir)) mkdir($backupDir, 0755, true);
                    
                    $zipFile = $backupDir . '/' . $dominio . '-' . date('Ymd-His') . '.zip';
                    
                    if (class_exists('ZipArchive')) {
                        $zip = new ZipArchive();
                        if ($zip->open($zipFile, ZipArchive::CREATE) === TRUE) {
                            $files = new RecursiveIteratorIterator(
                                new RecursiveDirectoryIterator($siteDir),
                                RecursiveIteratorIterator::LEAVES_ONLY
                            );
                            
                            foreach ($files as $file) {
                                if (!$file->isDir()) {
                                    $filePath = $file->getRealPath();
                                    $relativePath = substr($filePath, strlen($siteDir) + 1);
                                    $zip->addFile($filePath, $relativePath);
                                }
                            }
                            $zip->close();
                        }
                    }
                    
                    // Remove pasta
                    $it = new RecursiveDirectoryIterator($siteDir, RecursiveDirectoryIterator::SKIP_DOTS);
                    $files = new RecursiveIteratorIterator($it, RecursiveIteratorIterator::CHILD_FIRST);
                    foreach ($files as $file) {
                        if ($file->isDir()) {
                            @rmdir($file->getRealPath());
                        } else {
                            @unlink($file->getRealPath());
                        }
                    }
                    @rmdir($siteDir);
                }
            }
            
            jsonResponse([
                'success' => true,
                'message' => 'Site excluído com sucesso'
            ]);
            break;
            
        case 'get_stats':
            $stats = Database::getStats();
            $online = Database::getOnlineCount();
            
            jsonResponse([
                'success' => true,
                'stats' => array_merge($stats, ['online' => $online])
            ]);
            break;
            
        case 'get_site_stats':
            $dominio = $_GET['dominio'] ?? '';
            if (!$dominio) jsonError('Domínio não informado');
            
            $site = Database::getSite($dominio);
            if (!$site) jsonError('Site não encontrado', 404);
            
            jsonResponse([
                'success' => true,
                'stats' => [
                    'views_today' => $site['views_today'] ?? 0,
                    'clicks_today' => $site['clicks_today'] ?? 0,
                    'views_total' => $site['views_total'] ?? 0,
                    'clicks_total' => $site['clicks_total'] ?? 0
                ]
            ]);
            break;
            
        default:
            jsonError('Ação inválida');
    }
} catch (Exception $e) {
    error_log('API Error: ' . $e->getMessage());
    jsonError('Erro interno: ' . $e->getMessage(), 500);
}

function generateGoogleTag(string $tagId, string $tagLabel): string {
    return "
<!-- Google tag (gtag.js) -->
<script async src=\"https://www.googletagmanager.com/gtag/js?id={$tagId}\"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());
  gtag('config', '{$tagId}');
</script>

<!-- Event snippet for conversion page -->
<script>
  gtag('event', 'conversion', {'send_to': '{$tagId}/{$tagLabel}'});
</script>
";
}