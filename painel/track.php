<?php
// painel/track.php - Endpoint de tracking (público, sem autenticação)
declare(strict_types=1);
error_reporting(0);
ini_set('display_errors', '0');

require_once __DIR__ . '/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

function respond($data, $code = 200) {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

try {
    $dominio = $_POST['dominio'] ?? $_GET['dominio'] ?? '';
    $tipo = $_POST['tipo'] ?? $_GET['tipo'] ?? 'view'; // 'view' ou 'click'
    
    if (!$dominio) {
        respond(['success' => false, 'error' => 'Domínio não informado'], 400);
    }
    
    // Normaliza domínio
    $dominio = strtolower(trim($dominio));
    $dominio = preg_replace('/^www\./', '', $dominio);
    
    // Busca site no banco
    $site = Database::getSite($dominio);
    
    if (!$site) {
        // Se não existe no banco, cria entrada básica
        $siteId = Database::upsertSite($dominio, [
            'cnpj' => null,
            'link_acesso' => null,
            'google_tag_id' => null,
            'google_tag_label' => null
        ]);
    } else {
        $siteId = $site['id'];
    }
    
    // Coleta informações do visitante
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
    $referrer = $_SERVER['HTTP_REFERER'] ?? null;
    
    // Registra evento
    Database::registrarEvento($siteId, $tipo, $ip, $userAgent, $referrer);
    
    respond(['success' => true, 'registered' => true]);
    
} catch (Exception $e) {
    error_log('Track Error: ' . $e->getMessage());
    respond(['success' => false, 'error' => 'Erro ao registrar evento'], 500);
}