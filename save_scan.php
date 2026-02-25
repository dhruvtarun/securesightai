<?php
header('Content-Type: application/json; charset=utf-8');
if (strtolower($_SERVER['REQUEST_METHOD']) !== 'post') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!$data || !isset($data['url'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Invalid payload']);
    exit;
}

$cfg = [];
if (file_exists(__DIR__ . '/config/db.php')) $cfg = include __DIR__ . '/config/db.php';
$host = $cfg['host'] ?? '127.0.0.1';
$db   = $cfg['db']   ?? 'secure_sight';
$user = $cfg['user'] ?? 'root';
$pass = $cfg['pass'] ?? '';
$charset = $cfg['charset'] ?? 'utf8mb4';

$dsn = "mysql:host={$host};dbname={$db};charset={$charset}";
try {
    $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'DB connection failed', 'detail' => $e->getMessage()]);
    exit;
}

// Create table if not exists
$create = "CREATE TABLE IF NOT EXISTS scans (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    url TEXT NOT NULL,
    score INT DEFAULT NULL,
    decision VARCHAR(64) DEFAULT NULL,
    features JSON DEFAULT NULL,
    html_content JSON DEFAULT NULL,
    raw JSON DEFAULT NULL,
    ip VARCHAR(45) DEFAULT NULL,
    user_agent VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
$pdo->exec($create);

// insert
$sql = "INSERT INTO scans (url, score, decision, features, html_content, raw, ip, user_agent) VALUES (:url,:score,:decision,:features,:html_content,:raw,:ip,:ua)";
$stmt = $pdo->prepare($sql);

$url = $data['url'];
$score = isset($data['score']) ? (int)$data['score'] : null;
$decision = $data['decision'] ?? null;
$features = json_encode($data['features'] ?? null, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$html_content = json_encode($data['html_content'] ?? null, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$raw_json = json_encode($data ?? null, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
$ip = $_SERVER['REMOTE_ADDR'] ?? null;
$ua = $_SERVER['HTTP_USER_AGENT'] ?? null;

try {
    $stmt->execute([':url' => $url, ':score' => $score, ':decision' => $decision, ':features' => $features, ':html_content' => $html_content, ':raw' => $raw_json, ':ip' => $ip, ':ua' => $ua]);
    echo json_encode(['success' => true, 'insert_id' => $pdo->lastInsertId()]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Insert failed', 'detail' => $e->getMessage()]);
}
