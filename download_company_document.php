<?php

session_start();
require_once __DIR__ . "/config/config.php";

if (empty($_SESSION["manager_logged_in"]) || $_SESSION["manager_logged_in"] !== true || empty($_SESSION["admin_id"])) {
    http_response_code(403);
    exit("غير مصرح.");
}

$admin_id = (int)$_SESSION["admin_id"];
$admin_stmt = $conn->prepare("SELECT admin_id, is_main, perm_applications FROM iadmins WHERE admin_id = ? LIMIT 1");
if (!$admin_stmt) {
    http_response_code(403);
    exit("تعذر التحقق من صلاحية المدير.");
}
$admin_stmt->bind_param("i", $admin_id);
$admin_stmt->execute();
$admin_result = $admin_stmt->get_result();
$admin_row = $admin_result ? $admin_result->fetch_assoc() : null;
$admin_stmt->close();
if (!$admin_row) {
    http_response_code(403);
    exit("تعذر التحقق من صلاحية المدير.");
}
$is_main_admin = (int)($admin_row["is_main"] ?? 0) === 1;
if (!$is_main_admin) {
    $first_result = $conn->query("SELECT MIN(admin_id) AS first_id FROM iadmins");
    $first_row = $first_result ? $first_result->fetch_assoc() : null;
    $is_main_admin = $first_row && (int)$first_row["first_id"] === $admin_id;
}
if (!$is_main_admin && (int)($admin_row["perm_applications"] ?? 0) !== 1) {
    http_response_code(403);
    exit("ليس لديك صلاحية الوصول إلى وثائق طلبات التقديم.");
}

$app_id = filter_input(
    INPUT_GET,
    "app_id",
    FILTER_VALIDATE_INT
);

if (!$app_id) {
    http_response_code(400);
    exit("طلب غير صالح.");
}

$scope_sql = $is_main_admin ? "" : " AND j.owner_admin_id = ?";
$stmt = $conn->prepare("
    SELECT e.official_document
    FROM iapplications AS a
    INNER JOIN ijobs AS j
        ON j.job_id = a.job_id
    INNER JOIN iemployers AS e
        ON e.employer_id = j.employer_id
    WHERE a.app_id = ?$scope_sql
    LIMIT 1
");

if (!$stmt) {
    http_response_code(500);
    exit("تعذر تجهيز الطلب.");
}

if ($is_main_admin) {
    $stmt->bind_param("i", $app_id);
} else {
    $stmt->bind_param("ii", $app_id, $admin_id);
}
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

if (!$row || empty($row["official_document"])) {
    http_response_code(404);
    exit("الوثيقة غير موجودة.");
}

$relative_path = $row["official_document"];
$filename = basename($relative_path);

if (
    $filename === "" ||
    !preg_match('/^company_[a-f0-9]{32}\.(pdf|jpg|png)$/i', $filename) ||
    !preg_match('#\Auploads/company_documents/company_[a-f0-9]{32}\.(pdf|jpg|png)\z#i', str_replace('\\', '/', $relative_path))
) {
    http_response_code(404);
    exit("الوثيقة غير صالحة.");
}

$file_path = __DIR__ . "/" . $relative_path;

if (!is_file($file_path)) {
    http_response_code(404);
    exit("ملف الوثيقة غير موجود على الخادم.");
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file_path);

$allowed = [
    "application/pdf" => "pdf",
    "image/jpeg" => "jpg",
    "image/png" => "png"
];

if (!isset($allowed[$mime])) {
    http_response_code(415);
    exit("نوع الملف غير مسموح.");
}

header("Content-Type: " . $mime);
header("Content-Length: " . filesize($file_path));
header('Content-Disposition: inline; filename="' . $filename . '"');
header("X-Content-Type-Options: nosniff");

readfile($file_path);
exit;
?>
