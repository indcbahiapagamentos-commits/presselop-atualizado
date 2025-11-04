<?php
// painel/db.php - Gerenciamento do banco SQLite
declare(strict_types=1);

class Database {
    private static ?PDO $pdo = null;
    private const DB_PATH = __DIR__ . '/../data/painel.db';
    
    public static function getConnection(): PDO {
        if (self::$pdo === null) {
            $dbPath = self::DB_PATH;
            $dbDir = dirname($dbPath);
            
            if (!is_dir($dbDir)) {
                @mkdir($dbDir, 0755, true);
            }
            
            $isNew = !file_exists($dbPath);
            
            self::$pdo = new PDO('sqlite:' . $dbPath);
            self::$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            self::$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            
            if ($isNew) {
                self::createTables();
            }
        }
        
        return self::$pdo;
    }
    
    private static function createTables(): void {
        $sql = "
        CREATE TABLE IF NOT EXISTS sites (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            dominio TEXT NOT NULL UNIQUE,
            cnpj TEXT,
            link_acesso TEXT,
            google_tag_id TEXT,
            google_tag_label TEXT,
            status TEXT DEFAULT 'ativo',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
        );
        
        CREATE INDEX IF NOT EXISTS idx_dominio ON sites(dominio);
        CREATE INDEX IF NOT EXISTS idx_status ON sites(status);
        
        CREATE TABLE IF NOT EXISTS eventos (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            site_id INTEGER NOT NULL,
            tipo TEXT NOT NULL,
            timestamp DATETIME DEFAULT CURRENT_TIMESTAMP,
            ip TEXT,
            user_agent TEXT,
            referrer TEXT,
            FOREIGN KEY (site_id) REFERENCES sites(id) ON DELETE CASCADE
        );
        
        CREATE INDEX IF NOT EXISTS idx_site_tipo ON eventos(site_id, tipo);
        CREATE INDEX IF NOT EXISTS idx_timestamp ON eventos(timestamp);
        
        CREATE TABLE IF NOT EXISTS stats_cache (
            site_id INTEGER PRIMARY KEY,
            views_today INTEGER DEFAULT 0,
            clicks_today INTEGER DEFAULT 0,
            views_total INTEGER DEFAULT 0,
            clicks_total INTEGER DEFAULT 0,
            last_updated DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (site_id) REFERENCES sites(id) ON DELETE CASCADE
        );
        ";
        
        self::$pdo->exec($sql);
    }
    
    // Sites
    public static function getSites(int $limit = 20, int $offset = 0, ?string $search = null): array {
        $db = self::getConnection();
        
        $sql = "SELECT s.*, 
                       COALESCE(sc.views_today, 0) as views_today,
                       COALESCE(sc.clicks_today, 0) as clicks_today,
                       COALESCE(sc.views_total, 0) as views_total,
                       COALESCE(sc.clicks_total, 0) as clicks_total
                FROM sites s
                LEFT JOIN stats_cache sc ON s.id = sc.site_id
                WHERE s.status = 'ativo'";
        
        $params = [];
        if ($search) {
            $sql .= " AND (s.dominio LIKE :search OR s.cnpj LIKE :search)";
            $params[':search'] = '%' . $search . '%';
        }
        
        $sql .= " ORDER BY s.updated_at DESC LIMIT :limit OFFSET :offset";
        
        $stmt = $db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    public static function getTotalSites(?string $search = null): int {
        $db = self::getConnection();
        
        $sql = "SELECT COUNT(*) FROM sites WHERE status = 'ativo'";
        $params = [];
        
        if ($search) {
            $sql .= " AND (dominio LIKE :search OR cnpj LIKE :search)";
            $params[':search'] = '%' . $search . '%';
        }
        
        $stmt = $db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->execute();
        
        return (int)$stmt->fetchColumn();
    }
    
    public static function getSite(string $dominio): ?array {
        $db = self::getConnection();
        $stmt = $db->prepare("SELECT * FROM sites WHERE dominio = :dominio AND status = 'ativo'");
        $stmt->execute([':dominio' => $dominio]);
        $result = $stmt->fetch();
        return $result ?: null;
    }
    
    public static function upsertSite(string $dominio, array $data): int {
        $db = self::getConnection();
        
        $existing = self::getSite($dominio);
        
        if ($existing) {
            $sql = "UPDATE sites SET 
                    cnpj = :cnpj,
                    link_acesso = :link_acesso,
                    google_tag_id = :google_tag_id,
                    google_tag_label = :google_tag_label,
                    updated_at = CURRENT_TIMESTAMP
                    WHERE dominio = :dominio";
            
            $stmt = $db->prepare($sql);
            $stmt->execute([
                ':dominio' => $dominio,
                ':cnpj' => $data['cnpj'] ?? null,
                ':link_acesso' => $data['link_acesso'] ?? null,
                ':google_tag_id' => $data['google_tag_id'] ?? null,
                ':google_tag_label' => $data['google_tag_label'] ?? null
            ]);
            
            return $existing['id'];
        } else {
            $sql = "INSERT INTO sites (dominio, cnpj, link_acesso, google_tag_id, google_tag_label)
                    VALUES (:dominio, :cnpj, :link_acesso, :google_tag_id, :google_tag_label)";
            
            $stmt = $db->prepare($sql);
            $stmt->execute([
                ':dominio' => $dominio,
                ':cnpj' => $data['cnpj'] ?? null,
                ':link_acesso' => $data['link_acesso'] ?? null,
                ':google_tag_id' => $data['google_tag_id'] ?? null,
                ':google_tag_label' => $data['google_tag_label'] ?? null
            ]);
            
            return (int)$db->lastInsertId();
        }
    }
    
    public static function deleteSite(string $dominio): bool {
        $db = self::getConnection();
        $stmt = $db->prepare("UPDATE sites SET status = 'deletado' WHERE dominio = :dominio");
        return $stmt->execute([':dominio' => $dominio]);
    }
    
    // Eventos
    public static function registrarEvento(int $siteId, string $tipo, ?string $ip = null, ?string $userAgent = null, ?string $referrer = null): void {
        $db = self::getConnection();
        
        $stmt = $db->prepare("
            INSERT INTO eventos (site_id, tipo, ip, user_agent, referrer)
            VALUES (:site_id, :tipo, :ip, :user_agent, :referrer)
        ");
        
        $stmt->execute([
            ':site_id' => $siteId,
            ':tipo' => $tipo,
            ':ip' => $ip,
            ':user_agent' => $userAgent,
            ':referrer' => $referrer
        ]);
        
        self::atualizarStatsCache($siteId);
    }
    
    private static function atualizarStatsCache(int $siteId): void {
        $db = self::getConnection();
        
        $sql = "
            INSERT INTO stats_cache (site_id, views_today, clicks_today, views_total, clicks_total, last_updated)
            SELECT 
                :site_id,
                SUM(CASE WHEN tipo = 'view' AND DATE(timestamp) = DATE('now') THEN 1 ELSE 0 END),
                SUM(CASE WHEN tipo = 'click' AND DATE(timestamp) = DATE('now') THEN 1 ELSE 0 END),
                SUM(CASE WHEN tipo = 'view' THEN 1 ELSE 0 END),
                SUM(CASE WHEN tipo = 'click' THEN 1 ELSE 0 END),
                CURRENT_TIMESTAMP
            FROM eventos
            WHERE site_id = :site_id
            ON CONFLICT(site_id) DO UPDATE SET
                views_today = excluded.views_today,
                clicks_today = excluded.clicks_today,
                views_total = excluded.views_total,
                clicks_total = excluded.clicks_total,
                last_updated = CURRENT_TIMESTAMP
        ";
        
        $stmt = $db->prepare($sql);
        $stmt->execute([':site_id' => $siteId]);
    }
    
    public static function getStats(): array {
        $db = self::getConnection();
        
        $stmt = $db->query("
            SELECT 
                COUNT(DISTINCT s.id) as total_sites,
                COALESCE(SUM(sc.views_today), 0) as views_hoje,
                COALESCE(SUM(sc.clicks_today), 0) as clicks_hoje,
                COALESCE(SUM(sc.views_total), 0) as views_total,
                COALESCE(SUM(sc.clicks_total), 0) as clicks_total
            FROM sites s
            LEFT JOIN stats_cache sc ON s.id = sc.site_id
            WHERE s.status = 'ativo'
        ");
        
        return $stmt->fetch();
    }
    
    public static function getOnlineCount(): int {
        $db = self::getConnection();
        
        // Considera "online" quem teve view nos últimos 5 minutos
        $stmt = $db->query("
            SELECT COUNT(DISTINCT ip) 
            FROM eventos 
            WHERE tipo = 'view' 
            AND timestamp > datetime('now', '-5 minutes')
        ");
        
        return (int)$stmt->fetchColumn();
    }
}