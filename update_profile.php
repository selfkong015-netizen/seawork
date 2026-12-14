<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/config/config.php';

header('Content-Type: application/json; charset=utf-8');

$response = ['success' => false, 'message' => 'طلب غير معروف'];

$user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
$action = $_POST['action'] ?? $_GET['action'] ?? '';

// 1. تحديث صورة الملف الشخصي
if ($action === 'update_avatar') {
    $avatar_url = '';

    // إذا تم رفع ملف صورة
    if (isset($_FILES['avatar_file']) && $_FILES['avatar_file']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['avatar_file'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (in_array($ext, $allowed, true)) {
            $dir = __DIR__ . '/uploads/avatars';
            if (!is_dir($dir)) {
                @mkdir($dir, 0777, true);
            }
            $filename = 'avatar_' . ($user_id > 0 ? $user_id : 'guest') . '_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            $target = $dir . '/' . $filename;
            if (move_uploaded_file($file['tmp_name'], $target)) {
                $avatar_url = '/uploads/avatars/' . $filename;
            }
        }
    } 
    // إذا اختار رمزا تعبيريا أو مسارا محددا
    elseif (!empty($_POST['preset_avatar'])) {
        $avatar_url = trim($_POST['preset_avatar']);
    }

    if (!empty($avatar_url)) {
        $_SESSION['avatar_url'] = $avatar_url;
        if ($user_id > 0) {
            $stmt = $conn->prepare("UPDATE iuesrs SET avatar_url = ? WHERE user_id = ?");
            if ($stmt) {
                $stmt->bind_param('si', $avatar_url, $user_id);
                $stmt->execute();
                $stmt->close();
            }
        }
        $response = [
            'success' => true,
            'avatar_url' => $avatar_url,
            'message' => 'تم تحديث صورة الملف الشخصي بنجاح! ✨'
        ];
    } else {
        $response['message'] = 'صيغة الملف غير مدعومة أو تعذر الحفظ';
    }
}

// 2. حفظ نتيجة الاختبار العملي في خريطة الإنجازات
elseif ($action === 'save_test') {
    $test_title = trim($_POST['test_title'] ?? '');
    $category   = trim($_POST['category'] ?? '');
    $score      = (int)($_POST['score'] ?? 0);
    $total      = (int)($_POST['total'] ?? 10);
    $percentage = (float)($_POST['percentage'] ?? 0);
    $level      = trim($_POST['level'] ?? 'مبتدئ');
    $badge      = trim($_POST['badge'] ?? 'وسام المشاركة');

    if (!empty($test_title)) {
        $new_test = [
            'id' => uniqid('test_'),
            'title' => $test_title,
            'category' => $category,
            'score' => $score,
            'total' => $total,
            'percentage' => $percentage,
            'level' => $level,
            'badge' => $badge,
            'date' => date('Y-m-d H:i')
        ];

        $current_tests = [];

        if ($user_id > 0) {
            $stmt = $conn->prepare("SELECT test_results FROM iuesrs WHERE user_id = ?");
            if ($stmt) {
                $stmt->bind_param('i', $user_id);
                $stmt->execute();
                $stmt->bind_result($db_json);
                if ($stmt->fetch() && !empty($db_json)) {
                    $decoded = json_decode($db_json, true);
                    if (is_array($decoded)) {
                        $current_tests = $decoded;
                    }
                }
                $stmt->close();
            }
        } elseif (isset($_SESSION['test_results']) && is_array($_SESSION['test_results'])) {
            $current_tests = $_SESSION['test_results'];
        }

        // إضافة الاختبار في البداية
        array_unshift($current_tests, $new_test);
        $_SESSION['test_results'] = $current_tests;

        if ($user_id > 0) {
            $json_save = json_encode($current_tests, JSON_UNESCAPED_UNICODE);
            $stmt = $conn->prepare("UPDATE iuesrs SET test_results = ? WHERE user_id = ?");
            if ($stmt) {
                $stmt->bind_param('si', $json_save, $user_id);
                $stmt->execute();
                $stmt->close();
            }
        }

        $response = [
            'success' => true,
            'test_results' => $current_tests,
            'new_test' => $new_test,
            'message' => 'تم حفظ النتيجة وإضافتها لخريطة إنجازاتك بنجاح! 🏆'
        ];
    } else {
        $response['message'] = 'بيانات الاختبار ناقصة';
    }
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit;
