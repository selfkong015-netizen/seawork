<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$servername = getenv('DB_HOST') ?: '127.0.0.1';
$db_username = getenv('DB_USERNAME') ?: 'root';
$db_password = getenv('DB_PASSWORD') ?: '';
$dbname = getenv('DB_DATABASE') ?: 'seawork_db';
$db_port = (int)(getenv('DB_PORT') ?: 3306);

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
    if (preg_match('/(?:youtu\.be\/|youtube\.com\/(?:embed\/|v\/|watch\?v=|watch\?.+&v=|shorts\/))([\w-]{11})/', $url, $matches)) {
        return 'https://www.youtube.com/embed/' . $matches[1];
    }
    return '';
}

$latest_posts = [];
if ($result = $conn->query("SELECT post_id, title, content, author, image, youtube_url, created_at FROM iposts ORDER BY post_id DESC LIMIT 6")) {
    while ($row = $result->fetch_assoc()) $latest_posts[] = $row;
    $result->free();
}
