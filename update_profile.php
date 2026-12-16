<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/config/config.php';

header('Content-Type: application/json; charset=utf-8');

$response = ['success' => false, 'message' => 'طلب غير معروف'];
$user_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
$action = $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['action'] ?? '') : '';

$expected_token = $_SESSION['csrf_token'] ?? '';
$submitted_token = $_POST['csrf_token'] ?? '';
if (!is_string($expected_token) || $expected_token === '' || !is_string($submitted_token) || !hash_equals($expected_token, $submitted_token)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'انتهت صلاحية الطلب. حدّث الصفحة ثم أعد المحاولة.'], JSON_UNESCAPED_UNICODE);
    exit;
}

// 1. تحديث صورة الملف الشخصي
if ($action === 'update_avatar') {
    $avatar_url = '';
    $is_uploaded_file = isset($_FILES['avatar_file']) && (int)($_FILES['avatar_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

    if ($is_uploaded_file) {
        $file = $_FILES['avatar_file'];
        if ($user_id <= 0 || empty($_SESSION['logged_in'])) {
            http_response_code(401);
            $response['message'] = 'سجّل الدخول قبل رفع صورة إلى الخادم.';
        } elseif (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || (int)($file['size'] ?? 0) <= 0 || (int)$file['size'] > 5 * 1024 * 1024) {
            $response['message'] = 'تعذر استلام الصورة أو تجاوز حجمها الحد المسموح (5 ميغابايت).';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);
            $allowed_mimes = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/gif' => 'gif',
                'image/webp' => 'webp'
            ];
            $image_info = @getimagesize($file['tmp_name']);

            if (!isset($allowed_mimes[$mime]) || !$image_info || ($image_info['mime'] ?? '') !== $mime) {
                $response['message'] = 'محتوى الملف ليس صورة مدعومة وصالحة.';
            } else {
                $dir = __DIR__ . '/uploads/avatars';
                if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
                    $response['message'] = 'تعذر إنشاء مجلد حفظ الصورة.';
                } else {
                    $filename = 'avatar_' . $user_id . '_' . bin2hex(random_bytes(16)) . '.' . $allowed_mimes[$mime];
                    $target = $dir . '/' . $filename;
                    if (move_uploaded_file($file['tmp_name'], $target)) {
                        $avatar_url = '/uploads/avatars/' . $filename;
                    } else {
                        $response['message'] = 'تعذر حفظ الصورة على الخادم.';
                    }
                }
            }
        }
    } elseif (!empty($_POST['preset_avatar'])) {
        $preset_candidate = trim((string)$_POST['preset_avatar']);
        $approved_preset_hashes = [
            'acb0ef72024412f1999a5d6921b6c8bc9e7912fb9a04f7aee525139c9cf75e24',
            '558748f5098950b65e39351e15b103226fb94617638203ede27831b042d6bd5f',
            'a2dedc1406df28f3adb5743ddda09fd44759454ded55e8027bc166f4a0e0b2ba',
            '5e5d36a4b59c55d475719947e2abdf393b51b1eb5233b8ffb3360d24d818cf08',
            '2a043b30586c38803b6733181585947aeff84cf9a9ac271b90d2c31715e7e5b1',
            'cf5d3a6ca428ed9661d8f431f631161a65371a0c556253b99ae5d332b33a6b8d'
        ];
        if (strlen($preset_candidate) > 4096 || !in_array(hash('sha256', $preset_candidate), $approved_preset_hashes, true)) {
            http_response_code(400);
            $response['message'] = 'الصورة الرمزية المختارة غير معتمدة.';
        } else {
            $avatar_url = $preset_candidate;
        }
    }

    if ($avatar_url !== '') {
        if ($user_id > 0) {
            $stmt = $conn->prepare('UPDATE iuesrs SET avatar_url = ? WHERE user_id = ?');
            if (!$stmt) {
                http_response_code(500);
                $response['message'] = 'تعذر تجهيز حفظ صورة الملف الشخصي.';
            } else {
                $stmt->bind_param('si', $avatar_url, $user_id);
                $saved = $stmt->execute() && $stmt->affected_rows >= 0;
                $stmt->close();
                if ($saved) {
                    $_SESSION['avatar_url'] = $avatar_url;
                    $response = ['success' => true, 'avatar_url' => $avatar_url, 'message' => 'تم تحديث صورة الملف الشخصي بنجاح.'];
                } else {
                    http_response_code(500);
                    $response['message'] = 'تعذر حفظ صورة الملف الشخصي.';
                }
            }
        } else {
            // السماح باختيار رمز محلي للزائر من دون السماح برفع ملفات إلى الخادم.
            $_SESSION['avatar_url'] = $avatar_url;
            $response = ['success' => true, 'avatar_url' => $avatar_url, 'message' => 'تم اختيار صورة لهذه الجلسة.'];
        }
    }
}

// 2. نتيجة الاختبار: الخادم يعيد احتساب الدرجة ولا يثق بنتائج يرسلها المتصفح.
elseif ($action === 'save_test') {
    if ($user_id <= 0 || empty($_SESSION['logged_in'])) {
        http_response_code(401);
        $response['message'] = 'سجّل الدخول لحفظ إنجازات الاختبارات في ملفك الشخصي.';
    } else {
        $test_catalog = [
            'web_dev' => ['title' => 'اختبار تطوير الويب الشامل (Full-Stack)', 'category' => 'البرمجة والتطوير', 'answers' => [2, 1, 1, 0]],
            'cyber_sec' => ['title' => 'اختبار الأمن السيبراني وحماية البيانات', 'category' => 'البرمجة وتقنية المعلومات', 'answers' => [1, 1, 1]],
            'python_ai' => ['title' => 'اختبار البرمجة بلغة بايثون والذكاء الاصطناعي', 'category' => 'البرمجة والذكاء الاصطناعي', 'answers' => [0, 1]],
            'networking' => ['title' => 'اختبار إدارة الشبكات والحوسبة السحابية', 'category' => 'التقنية والشبكات', 'answers' => [1, 0]],
            'database' => ['title' => 'اختبار إدارة قواعد البيانات MySQL/SQL', 'category' => 'التقنية والبيانات', 'answers' => [0, 0]],
            'project_mgmt' => ['title' => 'اختبار إدارة المشاريع الاحترافية (PMP & Agile)', 'category' => 'المجالات الإدارية', 'answers' => [1, 1]],
            'hr_mgmt' => ['title' => 'اختبار إدارة الموارد البشرية (HR Management)', 'category' => 'المجالات الإدارية', 'answers' => [1, 1]],
            'digital_mkt' => ['title' => 'اختبار التسويق الرقمي وتحليل الحملات', 'category' => 'المجالات الإدارية والتجارية', 'answers' => [0, 0]]
        ];

        $test_key = (string)($_POST['test_key'] ?? '');
        $answers = json_decode((string)($_POST['answers'] ?? ''), true);
        if (!isset($test_catalog[$test_key]) || !is_array($answers) || !array_is_list($answers) || count($answers) !== count($test_catalog[$test_key]['answers'])) {
            http_response_code(400);
            $response['message'] = 'بيانات الاختبار غير مكتملة أو غير صالحة.';
        } else {
            $test = $test_catalog[$test_key];
            $score = 0;
            $valid_answers = true;
            foreach ($answers as $index => $answer) {
                if (!is_int($answer) || $answer < 0 || $answer > 3) {
                    $valid_answers = false;
                    break;
                }
                if ($answer === $test['answers'][$index]) {
                    $score++;
                }
            }

            if (!$valid_answers) {
                http_response_code(400);
                $response['message'] = 'إجابات الاختبار غير صالحة.';
            } else {
                $total = count($test['answers']);
                $percentage = (int)round(($score / $total) * 100);
                if ($percentage >= 90) {
                    $level = 'مستوى خبير ممتاز (Expert)';
                    $badge = '🥇 وسام التميز الفائق';
                } elseif ($percentage >= 70) {
                    $level = 'مستوى محترف (Professional)';
                    $badge = '⭐ وسام المطور المحترف';
                } elseif ($percentage >= 50) {
                    $level = 'مستوى متوسط (Intermediate)';
                    $badge = '🎓 وسام الاستحقاق المهني';
                } else {
                    $level = 'مستوى مبتدئ (Beginner)';
                    $badge = '🌱 وسام المشاركة والمحاولة';
                }

                $conn->begin_transaction();
                $stmt = $conn->prepare('SELECT test_results FROM iuesrs WHERE user_id = ? FOR UPDATE');
                if (!$stmt) {
                    $conn->rollback();
                    http_response_code(500);
                    $response['message'] = 'تعذر تجهيز قراءة سجل الاختبارات.';
                } else {
                    $stmt->bind_param('i', $user_id);
                    $loaded = $stmt->execute();
                    $stmt->bind_result($db_json);
                    $has_user = $loaded && $stmt->fetch();
                    $stmt->close();

                    if (!$has_user) {
                        $conn->rollback();
                        http_response_code(404);
                        $response['message'] = 'تعذر العثور على حساب المستخدم.';
                    } else {
                        $current_tests = [];
                        if (!empty($db_json)) {
                            $decoded = json_decode($db_json, true);
                            if (!is_array($decoded)) {
                                $conn->rollback();
                                http_response_code(500);
                                $response['message'] = 'سجل الاختبارات الحالي غير صالح؛ لم يتم استبداله.';
                                echo json_encode($response, JSON_UNESCAPED_UNICODE);
                                exit;
                            }
                            $current_tests = $decoded;
                        }

                        $new_test = [
                            'id' => bin2hex(random_bytes(12)),
                            'title' => $test['title'],
                            'category' => $test['category'],
                            'score' => $score,
                            'total' => $total,
                            'percentage' => $percentage,
                            'level' => $level,
                            'badge' => $badge,
                            'date' => date('Y-m-d H:i')
                        ];
                        array_unshift($current_tests, $new_test);
                        $json_save = json_encode($current_tests, JSON_UNESCAPED_UNICODE);
                        $save_stmt = $conn->prepare('UPDATE iuesrs SET test_results = ? WHERE user_id = ?');
                        if (!$json_save || !$save_stmt) {
                            if ($save_stmt) $save_stmt->close();
                            $conn->rollback();
                            http_response_code(500);
                            $response['message'] = 'تعذر تجهيز حفظ نتيجة الاختبار.';
                        } else {
                            $save_stmt->bind_param('si', $json_save, $user_id);
                            $saved = $save_stmt->execute();
                            $save_stmt->close();
                            if (!$saved || !$conn->commit()) {
                                $conn->rollback();
                                http_response_code(500);
                                $response['message'] = 'تعذر حفظ نتيجة الاختبار.';
                            } else {
                                $_SESSION['test_results'] = $current_tests;
                                $response = [
                                    'success' => true,
                                    'test_results' => $current_tests,
                                    'new_test' => $new_test,
                                    'message' => 'تمت مراجعة النتيجة وحفظها في ملفك الشخصي.'
                                ];
                            }
                        }
                    }
                }
            }
        }
    }
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit;
