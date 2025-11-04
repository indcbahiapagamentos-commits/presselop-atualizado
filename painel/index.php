<?php
require __DIR__.'/config.php';
require __DIR__.'/db.php';
require_auth();

$stats = Database::getStats();
$online = Database::getOnlineCount();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Painel - Gerenciador de Sites</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        :root {
            --bg-primary: #0f172a;
            --bg-secondary: #1e293b;
            --bg-card: #1e293b;
            --bg-hover: #334155;
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
            --text-muted: #64748b;
            --accent: #ec4899;
            --accent-hover: #db2777;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --border: #334155;
            --shadow: 0 4px 20px rgba(0,0,0,0.3);
        }
        
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            line-height: 1.6;
        }
        
        /* Header */
        .header {
            background: var(--bg-secondary);
            border-bottom: 1px solid var(--border);
            padding: 1rem 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            position: sticky;
            top: 0;
            z-index: 100;
            box-shadow: var(--shadow);
        }
        
        .header-left h1 {
            font-size: 1.5rem;
            font-weight: 700;
            background: linear-gradient(135deg, #ec4899, #f472b6);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        .header-right {
            display: flex;
            gap: 1rem;
            align-items: center;
        }
        
        /* Container */
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem 1.5rem;
        }
        
        /* Dashboard Cards */
        .dashboard {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 1.5rem;
            transition: all 0.3s;
        }
        
        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow);
            border-color: var(--accent);
        }
        
        .stat-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        
        .stat-icon.primary { background: rgba(236, 72, 153, 0.15); }
        .stat-icon.success { background: rgba(16, 185, 129, 0.15); }
        .stat-icon.warning { background: rgba(245, 158, 11, 0.15); }
        .stat-icon.info { background: rgba(59, 130, 246, 0.15); }
        
        .stat-label {
            color: var(--text-secondary);
            font-size: 0.875rem;
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 800;
            background: linear-gradient(135deg, #ec4899, #f472b6);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
        
        /* Toolbar */
        .toolbar {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: center;
        }
        
        .search-box {
            flex: 1;
            min-width: 250px;
            position: relative;
        }
        
        .search-box input {
            width: 100%;
            padding: 0.75rem 1rem 0.75rem 2.5rem;
            background: var(--bg-primary);
            border: 1px solid var(--border);
            border-radius: 8px;
            color: var(--text-primary);
            font-size: 0.9375rem;
            transition: all 0.3s;
        }
        
        .search-box input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(236, 72, 153, 0.1);
        }
        
        .search-icon {
            position: absolute;
            left: 0.875rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
        }
        
        /* Buttons */
        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-weight: 600;
            font-size: 0.9375rem;
            cursor: pointer;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #ec4899, #db2777);
            color: #fff;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(236, 72, 153, 0.4);
        }
        
        .btn-secondary {
            background: var(--bg-secondary);
            color: var(--text-primary);
            border: 1px solid var(--border);
        }
        
        .btn-secondary:hover {
            background: var(--bg-hover);
        }
        
        .btn-danger {
            background: var(--danger);
            color: #fff;
        }
        
        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
        }
        
        /* Table */
        .table-container {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 12px;
            overflow: hidden;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        thead {
            background: var(--bg-secondary);
        }
        
        th {
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: var(--text-secondary);
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid var(--border);
        }
        
        td {
            padding: 1rem;
            border-bottom: 1px solid var(--border);
            color: var(--text-primary);
        }
        
        tbody tr {
            transition: all 0.3s;
        }
        
        tbody tr:hover {
            background: var(--bg-hover);
        }
        
        tbody tr:last-child td {
            border-bottom: none;
        }
        
        /* Badge */
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.25rem 0.75rem;
            border-radius: 999px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .badge-success {
            background: rgba(16, 185, 129, 0.15);
            color: #10b981;
        }
        
        .badge-warning {
            background: rgba(245, 158, 11, 0.15);
            color: #f59e0b;
        }
        
        /* Link */
        .link {
            color: #93c5fd;
            text-decoration: none;
            transition: color 0.3s;
        }
        
        .link:hover {
            color: #60a5fa;
            text-decoration: underline;
        }
        
        /* Actions */
        .actions {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        
        .action-btn {
            padding: 0.5rem 0.75rem;
            background: var(--bg-secondary);
            border: 1px solid var(--border);
            border-radius: 6px;
            color: var(--text-primary);
            font-size: 0.875rem;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .action-btn:hover {
            background: var(--bg-hover);
            border-color: var(--accent);
        }
        
        .action-btn.danger:hover {
            background: var(--danger);
            border-color: var(--danger);
        }
        
        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0.5rem;
            margin-top: 2rem;
            flex-wrap: wrap;
        }
        
        .page-btn {
            min-width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0.5rem;
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 8px;
            color: var(--text-primary);
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        
        .page-btn:hover:not(.active):not(:disabled) {
            background: var(--bg-hover);
            border-color: var(--accent);
        }
        
        .page-btn.active {
            background: var(--accent);
            border-color: var(--accent);
            color: #fff;
        }
        
        .page-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.8);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        
        .modal.show {
            display: flex;
        }
        
        .modal-content {
            background: var(--bg-card);
            border: 1px solid var(--border);
            border-radius: 16px;
            padding: 2rem;
            max-width: 600px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.5);
        }
        
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .modal-header h3 {
            font-size: 1.5rem;
            font-weight: 700;
        }
        
        .modal-close {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: var(--bg-secondary);
            border: none;
            color: var(--text-primary);
            font-size: 1.5rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }
        
        .modal-close:hover {
            background: var(--bg-hover);
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: var(--text-secondary);
        }
        
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 0.75rem 1rem;
            background: var(--bg-primary);
            border: 1px solid var(--border);
            border-radius: 8px;
            color: var(--text-primary);
            font-size: 0.9375rem;
            transition: all 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(236, 72, 153, 0.1);
        }
        
        .form-helper {
            margin-top: 0.5rem;
            font-size: 0.875rem;
            color: var(--text-muted);
        }
        
        /* Loading */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid var(--border);
            border-top-color: var(--accent);
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }
        
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
        
        /* Alert */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        
        .alert-success {
            background: rgba(16, 185, 129, 0.15);
            border: 1px solid rgba(16, 185, 129, 0.3);
            color: #10b981;
        }
        
        .alert-error {
            background: rgba(239, 68, 68, 0.15);
            border: 1px solid rgba(239, 68, 68, 0.3);
            color: #ef4444;
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            .header {
                flex-direction: column;
                gap: 1rem;
            }
            
            .toolbar {
                flex-direction: column;
            }
            
            .search-box {
                width: 100%;
            }
            
            table {
                font-size: 0.875rem;
            }
            
            th, td {
                padding: 0.75rem 0.5rem;
            }
            
            .actions {
                flex-direction: column;
            }
            
            .stat-value {
                font-size: 1.5rem;
            }
        }
        
        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 1rem;
        }
        
        .empty-state-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.5;
        }
        
        .empty-state h3 {
            margin-bottom: 0.5rem;
            color: var(--text-primary);
        }
        
        .empty-state p {
            color: var(--text-secondary);
            margin-bottom: 1.5rem;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="header-left">
            <h1>🚀 Painel de Controle</h1>
        </div>
        <div class="header-right">
            <button class="btn btn-primary" onclick="location.href='gerar_por_dominio.php'">
                ➕ Novo Site
            </button>
            <form method="post" action="index.php" style="margin: 0;">
                <input type="hidden" name="__logout" value="1">
                <button class="btn btn-secondary" type="submit">Sair</button>
            </form>
        </div>
    </header>

    <!-- Flash Messages -->
    <?php if (session_status() !== PHP_SESSION_ACTIVE) @session_start(); ?>
    <?php if (!empty($_SESSION['flash_ok']) || !empty($_SESSION['flash_err'])): ?>
        <div class="container" style="padding-top: 1rem; padding-bottom: 0;">
            <?php if (!empty($_SESSION['flash_ok'])): ?>
                <div class="alert alert-success">
                    <span>✅</span>
                    <span><?= htmlspecialchars($_SESSION['flash_ok'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            <?php endif; ?>
            <?php if (!empty($_SESSION['flash_err'])): ?>
                <div class="alert alert-error">
                    <span>❌</span>
                    <span><?= htmlspecialchars($_SESSION['flash_err'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            <?php endif; ?>
        </div>
        <?php unset($_SESSION['flash_ok'], $_SESSION['flash_err']); ?>
    <?php endif; ?>

    <div class="container">
        <!-- Dashboard -->
        <div class="dashboard">
            <div class="stat-card">
                <div class="stat-card-header">
                    <div>
                        <div class="stat-label">Total de Sites</div>
                        <div class="stat-value"><?= number_format($stats['total_sites'] ?? 0) ?></div>
                    </div>
                    <div class="stat-icon primary">🌐</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-card-header">
                    <div>
                        <div class="stat-label">Usuários Online</div>
                        <div class="stat-value"><?= number_format($online) ?></div>
                    </div>
                    <div class="stat-icon success">👥</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-card-header">
                    <div>
                        <div class="stat-label">Views Hoje</div>
                        <div class="stat-value"><?= number_format($stats['views_hoje'] ?? 0) ?></div>
                    </div>
                    <div class="stat-icon warning">👁️</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-card-header">
                    <div>
                        <div class="stat-label">Clicks Hoje</div>
                        <div class="stat-value"><?= number_format($stats['clicks_hoje'] ?? 0) ?></div>
                    </div>
                    <div class="stat-icon info">🖱️</div>
                </div>
            </div>
        </div>

        <!-- Toolbar -->
        <div class="toolbar">
            <div class="search-box">
                <span class="search-icon">🔍</span>
                <input type="text" 
                       id="searchInput" 
                       placeholder="Pesquisar por domínio ou CNPJ..." 
                       autocomplete="off">
            </div>
            <button class="btn btn-secondary" onclick="loadSites()">
                🔄 Atualizar
            </button>
        </div>

        <!-- Table -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Domínio</th>
                        <th>CNPJ</th>
                        <th>Link de Acesso</th>
                        <th>Google Tag</th>
                        <th>Stats</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody id="sitesTable">
                    <tr>
                        <td colspan="6" style="text-align: center; padding: 3rem;">
                            <div class="loading"></div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div class="pagination" id="pagination"></div>
    </div>

    <!-- Modal: Google Tag -->
    <div class="modal" id="googleTagModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Configurar Google Tag</h3>
                <button class="modal-close" onclick="closeModal('googleTagModal')">×</button>
            </div>
            <form id="googleTagForm" onsubmit="saveGoogleTag(event)">
                <input type="hidden" id="tagDominio" name="dominio">
                
                <div class="form-group">
                    <label>Domínio</label>
                    <input type="text" id="tagDominioDisplay" readonly style="opacity: 0.7;">
                </div>
                
                <div class="form-group">
                    <label>Google Tag ID (ex: AW-17651522523)</label>
                    <input type="text" id="tagId" name="tag_id" placeholder="AW-XXXXXXXXXX">
                    <div class="form-helper">ID da tag do Google Ads</div>
                </div>
                
                <div class="form-group">
                    <label>Label de Conversão</label>
                    <input type="text" id="tagLabel" name="tag_label" placeholder="7WUFCOfn1a0bENu38-BB">
                    <div class="form-helper">Label do evento de conversão</div>
                </div>
                
                <div style="display: flex; gap: 1rem;">
                    <button type="submit" class="btn btn-primary" style="flex: 1;">
                        💾 Salvar
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="closeModal('googleTagModal')">
                        Cancelar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal: Confirmação de Exclusão -->
    <div class="modal" id="deleteModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>⚠️ Confirmar Exclusão</h3>
                <button class="modal-close" onclick="closeModal('deleteModal')">×</button>
            </div>
            <p style="margin-bottom: 1.5rem; color: var(--text-secondary);">
                Tem certeza que deseja excluir o site <strong id="deleteDominio"></strong>?
            </p>
            <div class="form-group">
                <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                    <input type="checkbox" id="deletePhysical" style="width: auto;">
                    <span>Remover arquivos físicos (backup será criado)</span>
                </label>
            </div>
            <div style="display: flex; gap: 1rem;">
                <button class="btn btn-danger" onclick="confirmDelete()" style="flex: 1;">
                    🗑️ Excluir
                </button>
                <button class="btn btn-secondary" onclick="closeModal('deleteModal')">
                    Cancelar
                </button>
            </div>
        </div>
    </div>

    <script>
        let currentPage = 1;
        let currentSearch = '';
        let deleteTarget = '';

        // Carrega sites
        async function loadSites(page = 1, search = '') {
            currentPage = page;
            currentSearch = search;
            
            try {
                const response = await fetch(`api.php?action=list_sites&page=${page}&search=${encodeURIComponent(search)}`);
                const data = await response.json();
                
                if (!data.success) {
                    throw new Error(data.error || 'Erro ao carregar sites');
                }
                
                renderSites(data.sites);
                renderPagination(data.pagination);
            } catch (error) {
                console.error('Erro:', error);
                document.getElementById('sitesTable').innerHTML = `
                    <tr>
                        <td colspan="6" class="empty-state">
                            <div class="empty-state-icon">❌</div>
                            <h3>Erro ao carregar</h3>
                            <p>${error.message}</p>
                        </td>
                    </tr>
                `;
            }
        }

        // Renderiza sites
        function renderSites(sites) {
            const tbody = document.getElementById('sitesTable');
            
            if (!sites || sites.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="6" class="empty-state">
                            <div class="empty-state-icon">📭</div>
                            <h3>Nenhum site encontrado</h3>
                            <p>Comece criando seu primeiro site</p>
                            <button class="btn btn-primary" onclick="location.href='gerar_por_dominio.php'">
                                ➕ Criar Site
                            </button>
                        </td>
                    </tr>
                `;
                return;
            }
            
            tbody.innerHTML = sites.map(site => `
                <tr>
                    <td>
                        <strong>${escapeHtml(site.dominio)}</strong>
                        <br>
                        <small style="color: var(--text-muted);">
                            Atualizado: ${formatDate(site.updated_at)}
                        </small>
                    </td>
                    <td>
                        ${site.cnpj ? formatCNPJ(site.cnpj) : '<span style="color: var(--text-muted);">—</span>'}
                    </td>
                    <td style="max-width: 300px; overflow: hidden; text-overflow: ellipsis;">
                        ${site.link_acesso ? 
                            `<a href="${escapeHtml(site.link_acesso)}" target="_blank" class="link" style="font-size: 0.875rem;">${escapeHtml(site.link_acesso)}</a>` : 
                            '<span style="color: var(--text-muted);">—</span>'
                        }
                    </td>
                    <td>
                        ${site.google_tag_id ? 
                            `<span class="badge badge-success">✓ ${escapeHtml(site.google_tag_id)}</span>` : 
                            '<span class="badge badge-warning">⚠ Não configurado</span>'
                        }
                    </td>
                    <td>
                        <div style="font-size: 0.875rem;">
                            <div>👁️ ${site.views_today || 0} / ${site.views_total || 0}</div>
                            <div>🖱️ ${site.clicks_today || 0} / ${site.clicks_total || 0}</div>
                        </div>
                    </td>
                    <td>
                        <div class="actions">
                            <button class="action-btn" onclick="openGoogleTagModal('${escapeHtml(site.dominio)}', '${escapeHtml(site.google_tag_id || '')}', '${escapeHtml(site.google_tag_label || '')}')" title="Configurar Google Tag">
                                🏷️
                            </button>
                            <a href="https://${escapeHtml(site.dominio)}/" target="_blank" class="action-btn" title="Visualizar site">
                                👁️
                            </a>
                            <button class="action-btn" onclick="location.href='gerar_por_dominio.php?dominio=${encodeURIComponent(site.dominio)}'" title="Regenerar">
                                🔄
                            </button>
                            <button class="action-btn danger" onclick="openDeleteModal('${escapeHtml(site.dominio)}')" title="Excluir">
                                🗑️
                            </button>
                        </div>
                    </td>
                </tr>
            `).join('');
        }

        // Renderiza paginação
        function renderPagination(pagination) {
            const container = document.getElementById('pagination');
            
            if (pagination.total <= 1) {
                container.innerHTML = '';
                return;
            }
            
            const { current, total } = pagination;
            let html = '';
            
            // Anterior
            html += `<button class="page-btn" ${current === 1 ? 'disabled' : ''} onclick="loadSites(${current - 1}, currentSearch)">‹</button>`;
            
            // Páginas
            for (let i = 1; i <= total; i++) {
                if (i === 1 || i === total || (i >= current - 2 && i <= current + 2)) {
                    html += `<button class="page-btn ${i === current ? 'active' : ''}" onclick="loadSites(${i}, currentSearch)">${i}</button>`;
                } else if (i === current - 3 || i === current + 3) {
                    html += `<span class="page-btn" style="border: none; cursor: default;">...</span>`;
                }
            }
            
            // Próxima
            html += `<button class="page-btn" ${current === total ? 'disabled' : ''} onclick="loadSites(${current + 1}, currentSearch)">›</button>`;
            
            container.innerHTML = html;
        }

        // Modal Google Tag
        function openGoogleTagModal(dominio, tagId, tagLabel) {
            document.getElementById('tagDominio').value = dominio;
            document.getElementById('tagDominioDisplay').value = dominio;
            document.getElementById('tagId').value = tagId || '';
            document.getElementById('tagLabel').value = tagLabel || '';
            document.getElementById('googleTagModal').classList.add('show');
        }

        async function saveGoogleTag(event) {
            event.preventDefault();
            
            const formData = new FormData(event.target);
            formData.append('action', 'update_google_tag');
            
            try {
                const response = await fetch('api.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (!data.success) {
                    throw new Error(data.error || 'Erro ao salvar');
                }
                
                closeModal('googleTagModal');
                loadSites(currentPage, currentSearch);
                showAlert('Tag Google atualizada com sucesso!', 'success');
            } catch (error) {
                showAlert('Erro: ' + error.message, 'error');
            }
        }

        // Modal Delete
        function openDeleteModal(dominio) {
            deleteTarget = dominio;
            document.getElementById('deleteDominio').textContent = dominio;
            document.getElementById('deletePhysical').checked = false;
            document.getElementById('deleteModal').classList.add('show');
        }

        async function confirmDelete() {
            const removePhysical = document.getElementById('deletePhysical').checked;
            
            const formData = new FormData();
            formData.append('action', 'delete_site');
            formData.append('dominio', deleteTarget);
            formData.append('remover_fisico', removePhysical ? '1' : '0');
            
            try {
                const response = await fetch('api.php', {
                    method: 'POST',
                    body: formData
                });
                
                const data = await response.json();
                
                if (!data.success) {
                    throw new Error(data.error || 'Erro ao excluir');
                }
                
                closeModal('deleteModal');
                loadSites(currentPage, currentSearch);
                showAlert('Site excluído com sucesso!', 'success');
            } catch (error) {
                showAlert('Erro: ' + error.message, 'error');
            }
        }

        // Utilitários
        function closeModal(modalId) {
            document.getElementById(modalId).classList.remove('show');
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }

        function formatDate(dateStr) {
            if (!dateStr) return '—';
            const date = new Date(dateStr);
            return date.toLocaleString('pt-BR', { 
                day: '2-digit', 
                month: '2-digit', 
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });
        }

        function formatCNPJ(cnpj) {
            if (!cnpj) return '';
            const cleaned = cnpj.replace(/\D/g, '');
            return cleaned.replace(/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/, '$1.$2.$3/$4-$5');
        }

        function showAlert(message, type) {
            const alert = document.createElement('div');
            alert.className = `alert alert-${type}`;
            alert.innerHTML = `
                <span>${type === 'success' ? '✅' : '❌'}</span>
                <span>${escapeHtml(message)}</span>
            `;
            
            const container = document.querySelector('.container');
            container.insertBefore(alert, container.firstChild);
            
            setTimeout(() => alert.remove(), 5000);
        }

        // Search com debounce
        let searchTimeout;
        document.getElementById('searchInput').addEventListener('input', (e) => {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                loadSites(1, e.target.value);
            }, 500);
        });

        // Atualização automática das stats
        setInterval(async () => {
            try {
                const response = await fetch('api.php?action=get_stats');
                const data = await response.json();
                
                if (data.success && data.stats) {
                    const stats = data.stats;
                    const statValues = document.querySelectorAll('.stat-value');
                    if (statValues[0]) statValues[0].textContent = (stats.total_sites || 0).toLocaleString();
                    if (statValues[1]) statValues[1].textContent = (stats.online || 0).toLocaleString();
                    if (statValues[2]) statValues[2].textContent = (stats.views_hoje || 0).toLocaleString();
                    if (statValues[3]) statValues[3].textContent = (stats.clicks_hoje || 0).toLocaleString();
                }
            } catch (error) {
                console.error('Erro ao atualizar stats:', error);
            }
        }, 30000); // A cada 30 segundos

        // Carrega sites ao iniciar
        loadSites();
    </script>
</body>
</html>