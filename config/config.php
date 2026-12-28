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

function validate_docx_ooxml_file(string $path): bool {
    if (!class_exists(PharData::class)) return false;
    $temporary_path = tempnam(sys_get_temp_dir(), 'seawork_docx_');
    if ($temporary_path === false) return false;
    $archive_path = $temporary_path . '.zip';
    if (!rename($temporary_path, $archive_path)) {
        @unlink($temporary_path);
        return false;
    }

    try {
        if (!copy($path, $archive_path)) return false;
        $archive_path = realpath($archive_path) ?: $archive_path;
        $archive = new PharData($archive_path);
        if (!$archive->offsetExists('[Content_Types].xml') || !$archive->offsetExists('word/document.xml')) return false;

        $content_types_info = $archive['[Content_Types].xml'];
        $document_info = $archive['word/document.xml'];
        if ($content_types_info->getSize() > 1048576 || $document_info->getSize() > 5242880) return false;

        $content_types = file_get_contents('phar://' . $archive_path . '/[Content_Types].xml');
        $document_xml = file_get_contents('phar://' . $archive_path . '/word/document.xml');
        if ($content_types === false || $document_xml === false) return false;

        return str_contains($content_types, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml')
            && preg_match('~<Types(?:\s|>)~', $content_types) === 1
            && preg_match('~<(?:[A-Za-z0-9_.-]+:)?document(?:\s|>)~', $document_xml) === 1;
    } catch (Throwable $exception) {
        return false;
    } finally {
        @unlink($archive_path);
    }
}

function validate_cv_upload(array $file, int $max_bytes = 5242880): bool {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return false;
    $tmp = (string)($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) return false;
    $size = (int)($file['size'] ?? 0);
    if ($size < 1 || $size > $max_bytes) return false;

    $extension = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    if ($extension === 'docx') {
        $docx_mimes = [
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/zip',
            'application/x-zip-compressed',
        ];
        return in_array($mime, $docx_mimes, true) && validate_docx_ooxml_file($tmp);
    }

    $allowed = [
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword', 'application/x-ole-storage'],
    ];
    return isset($allowed[$extension]) && in_array($mime, $allowed[$extension], true);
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
    'ALTER TABLE iapplications ADD COLUMN IF NOT EXISTS created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP',
    'ALTER TABLE iuesrs ADD COLUMN IF NOT EXISTS created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP',
    'ALTER TABLE iemployers ADD COLUMN IF NOT EXISTS created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP',
    'ALTER TABLE ijobs ADD COLUMN IF NOT EXISTS created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP',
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
