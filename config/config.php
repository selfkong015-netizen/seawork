<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$hosting_config = [];
$hosting_config_path = __DIR__ . '/local.php';
if (is_file($hosting_config_path)) {
    $hosting_config = require $hosting_config_path;
    if (!is_array($hosting_config)) $hosting_config = [];
}

$servername = $hosting_config['DB_HOST'] ?? (getenv('DB_HOST') ?: '127.0.0.1');
$db_username = $hosting_config['DB_USERNAME'] ?? (getenv('DB_USERNAME') ?: 'root');
$db_password = $hosting_config['DB_PASSWORD'] ?? (getenv('DB_PASSWORD') ?: '');
$dbname = $hosting_config['DB_DATABASE'] ?? (getenv('DB_DATABASE') ?: 'seawork_db');
$db_port = (int)($hosting_config['DB_PORT'] ?? (getenv('DB_PORT') ?: 3306));

mysqli_report(MYSQLI_REPORT_OFF);
$conn = new mysqli($servername, $db_username, $db_password, $dbname, $db_port);
if ($conn->connect_errno) {
    http_response_code(503);
    error_log('Database connection failed: ' . $conn->connect_error);
    exit('الخدمة غير متاحة حاليًا. يرجى المحاولة لاحقًا.');
}
$conn->set_charset('utf8mb4');

function app_url(string $path = ''): string {
    $base = rtrim((string)(getenv('APP_URL') ?: ''), '/');
    return $base . '/' . ltrim($path, '/');
}

function e(mixed $value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function attachment_url(mixed $value): string {
    $value = trim((string)$value);
    if ($value === '') return '';
    if (preg_match('~^https?://~i', $value)) return $value;
    $value = ltrim(str_replace('\\', '/', $value), '/');
    if (str_starts_with($value, 'uploads/')) return app_url($value);
    return app_url('uploads/' . $value);
}

function get_youtube_embed_url(mixed $url): string {
    $url = trim((string)$url);
    if ($url === '') return '';
    if (preg_match('/(?:youtu\\.be\\/|youtube\\.com\\/(?:embed\\/|v\\/|watch\\?v=|watch\\?.+&v=|shorts\\/))([\\w-]{11})/', $url, $matches)) {
        return 'https://www.youtube.com/embed/' . $matches[1];
    }
    return '';
}

// Keep the original application's compatibility migrations, without embedding credentials.
$compatibility_migrations = [
    'ALTER TABLE iapplications ADD COLUMN IF NOT EXISTS manager_notes TEXT DEFAULT NULL',
    'ALTER TABLE iapplications ADD COLUMN IF NOT EXISTS owner_admin_id INT DEFAULT NULL',
    'ALTER TABLE iuesrs ADD COLUMN IF NOT EXISTS avatar_url VARCHAR(255) DEFAULT NULL',
    'ALTER TABLE iuesrs ADD COLUMN IF NOT EXISTS test_results TEXT DEFAULT NULL',
    'ALTER TABLE ijobs ADD COLUMN IF NOT EXISTS description TEXT DEFAULT NULL',
    'ALTER TABLE ijobs ADD COLUMN IF NOT EXISTS owner_admin_id INT DEFAULT NULL',
    'ALTER TABLE iadmins ADD COLUMN IF NOT EXISTS is_main TINYINT(1) DEFAULT 0',
    'ALTER TABLE iadmins ADD COLUMN IF NOT EXISTS terms_text TEXT DEFAULT NULL',
    'ALTER TABLE iadmins ADD COLUMN IF NOT EXISTS office_name VARCHAR(255) DEFAULT NULL',
    'ALTER TABLE iadmins ADD COLUMN IF NOT EXISTS license_no VARCHAR(100) DEFAULT NULL',
    'ALTER TABLE iadmins ADD COLUMN IF NOT EXISTS phone VARCHAR(50) DEFAULT NULL',
    'ALTER TABLE iadmins ADD COLUMN IF NOT EXISTS city VARCHAR(100) DEFAULT NULL',
    'ALTER TABLE iadmins ADD COLUMN IF NOT EXISTS address VARCHAR(255) DEFAULT NULL',
    'ALTER TABLE iadmins ADD COLUMN IF NOT EXISTS bio TEXT DEFAULT NULL',
    'ALTER TABLE iadmins ADD COLUMN IF NOT EXISTS bank_name VARCHAR(100) DEFAULT NULL',
    'ALTER TABLE iadmins ADD COLUMN IF NOT EXISTS iban VARCHAR(100) DEFAULT NULL',
    'ALTER TABLE iadmins ADD COLUMN IF NOT EXISTS office_logo VARCHAR(255) DEFAULT NULL',
];
foreach ($compatibility_migrations as $migration) {
    @$conn->query($migration);
}

$latest_posts = [];
if ($result = $conn->query("SELECT post_id, title, content, author, image, youtube_url, created_at FROM iposts ORDER BY post_id DESC LIMIT 6")) {
    while ($row = $result->fetch_assoc()) $latest_posts[] = $row;
    $result->free();
}
