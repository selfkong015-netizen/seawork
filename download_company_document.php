<?php

session_start();

if (!isset($_SESSION["admin_id"])) {
    http_response_code(403);
    exit("غير مصرح.");
}

include "config/config.php";

$app_id = filter_input(
    INPUT_GET,
    "app_id",
    FILTER_VALIDATE_INT
);

if (!$app_id) {
    http_response_code(400);
    exit("طلب غير صالح.");
}

$stmt = $conn->prepare("
    SELECT e.official_document
    FROM iapplications AS a
    INNER JOIN ijobs AS j
        ON j.job_id = a.job_id
    INNER JOIN iemployers AS e
        ON e.employer_id = j.employer_id
    WHERE a.app_id = ?
    LIMIT 1
");

if (!$stmt) {
    http_response_code(500);
    exit("تعذر تجهيز الطلب.");
}

$stmt->bind_param("i", $app_id);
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
    !preg_match('/^company_[a-f0-9]{32}\.(pdf|jpg|png)$/i', $filename)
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
