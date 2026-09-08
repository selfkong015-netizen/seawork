<?php

session_start();
include 'config/config.php';

$message = "";
$message_type = "";

/* =========================================================
   معالجة التقديم على الوظيفة
   ========================================================= */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'apply') {

    if (!isset($_SESSION['user_id'])) {
        $message = "يجب تسجيل الدخول أولًا حتى تتمكن من التقديم على الوظيفة.";
        $message_type = "error";
    } else {

        $user_id = (int)$_SESSION['user_id'];
        $job_id = (int)($_POST['job_id'] ?? 0);
        $experience = trim($_POST['applicant_experience'] ?? '');
        $applicant_message = trim($_POST['applicant_message'] ?? '');

        if ($job_id <= 0) {
            $message = "الوظيفة غير صحيحة.";
            $message_type = "error";
        } else {

            /* جلب بيانات المستخدم من iusers */
            $user_stmt = $conn->prepare(
                "SELECT user_id, username, email, cv
                 FROM iuesrs
                 WHERE user_id = ?
                 LIMIT 1"
            );

            /* جلب الوظيفة والتأكد من وجودها */
            $job_stmt = $conn->prepare(
                "SELECT job_id, job_title, company_name
                 FROM ijobs
                 WHERE job_id = ?
                 LIMIT 1"
            );

            if (!$user_stmt || !$job_stmt) {
                $message = "تعذر الاتصال ببيانات المستخدم أو الوظيفة.";
                $message_type = "error";
                if ($user_stmt) $user_stmt->close();
                if ($job_stmt) $job_stmt->close();
            } else {

                $user_stmt->bind_param('i', $user_id);
                $user_stmt->execute();
                $user_stmt->store_result();

                $job_stmt->bind_param('i', $job_id);
                $job_stmt->execute();
                $job_stmt->store_result();

                if ($user_stmt->num_rows !== 1) {
                    $message = "تعذر العثور على بيانات حسابك.";
                    $message_type = "error";
                } elseif ($job_stmt->num_rows !== 1) {
                    $message = "الوظيفة المطلوبة غير موجودة.";
                    $message_type = "error";
                } else {

                    $user_name = '';
                    $user_email = '';
                    $user_cv = '';

                    $user_stmt->bind_result($tmp_uid, $user_name, $user_email, $user_cv);
                    $user_stmt->fetch();

                    $job_title = '';
                    $company_name = '';

                    $job_stmt->bind_result($tmp_jid, $job_title, $company_name);
                    $job_stmt->fetch();

                    /* منع إرسال طلب مكرر بينما يوجد طلب قيد الانتظار أو مقبول */
                    $dup = $conn->prepare(
                        "SELECT app_id, status
                         FROM iapplications
                         WHERE user_id = ? AND job_id = ?
                         ORDER BY app_id DESC
                         LIMIT 1"
                    );

                    $can_apply = true;

                    if ($dup) {
                        $dup->bind_param('ii', $user_id, $job_id);
                        $dup->execute();
                        $dup->store_result();

                        if ($dup->num_rows === 1) {
                            $dup->bind_result($old_app_id, $old_status);
                            $dup->fetch();

                            if ($old_status === 'pending') {
                                $message = "لقد أرسلت طلبًا لهذه الوظيفة وهو قيد المراجعة حاليًا.";
                                $message_type = "error";
                                $can_apply = false;
                            } elseif ($old_status === 'accepted') {
                                $message = "تم قبول طلبك لهذه الوظيفة مسبقًا.";
                                $message_type = "success";
                                $can_apply = false;
                            }
                        }

                        $dup->close();
                    }

                    if ($can_apply) {

                        if (mb_strlen($experience) > 255 || mb_strlen($applicant_message) > 255) {
                            $message = "الخبرة والرسالة يجب ألا تتجاوزا 255 حرفًا.";
                            $message_type = "error";
                        } else {

                            /* رفع ملف المرفق الخاص بالطلب، وإن لم يرفق يستخدم CV الحساب */
                            $application_cv = $user_cv;

                            if (isset($_FILES['application_cv']) && $_FILES['application_cv']['error'] !== UPLOAD_ERR_NO_FILE) {

                                if ($_FILES['application_cv']['error'] !== UPLOAD_ERR_OK) {
                                    $message = "تعذر رفع المرفق.";
                                    $message_type = "error";
                                    $can_apply = false;
                                } else {

                                    $extension = strtolower(
                                        pathinfo(
                                            $_FILES['application_cv']['name'],
                                            PATHINFO_EXTENSION
                                        )
                                    );

                                    $allowed = ['pdf', 'doc', 'docx'];

                                    if (!in_array($extension, $allowed, true)) {
                                        $message = "المرفق يجب أن يكون PDF أو DOC أو DOCX.";
                                        $message_type = "error";
                                        $can_apply = false;
                                    } else {

                                        $dir = 'uploads/applications/';
                                        if (!is_dir($dir)) {
                                            mkdir($dir, 0777, true);
                                        }

                                        $new_name =
                                            time() . '_' .
                                            bin2hex(random_bytes(6)) .
                                            '.' . $extension;

                                        $destination = $dir . $new_name;

                                        if (move_uploaded_file($_FILES['application_cv']['tmp_name'], $destination)) {
                                            $application_cv = 'applications/' . $new_name;
                                        } else {
                                            $message = "تعذر حفظ المرفق.";
                                            $message_type = "error";
                                            $can_apply = false;
                                        }
                                    }
                                }
                            }

                            if ($can_apply) {

                                $insert = $conn->prepare(
                                    "INSERT INTO iapplications
                                    (applicant_name, applicant_email, applicant_experience,
                                     applicant_message, cv, user_id, job_id, status)
                                    VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')"
                                );

                                if (!$insert) {
                                    $message = "تعذر تجهيز إرسال الطلب: " . $conn->error;
                                    $message_type = "error";
                                } else {

                                    $insert->bind_param(
                                        'sssssii',
                                        $user_name,
                                        $user_email,
                                        $experience,
                                        $applicant_message,
                                        $application_cv,
                                        $user_id,
                                        $job_id
                                    );

                                    if ($insert->execute()) {
                                        $message = "تم إرسال طلبك إلى إدارة SEAWORK بنجاح، وسيظهر لك القرار في الصفحة الرئيسية بعد المراجعة.";
                                        $message_type = "success";
                                    } else {
                                        $message = "تعذر إرسال طلب التوظيف: " . $insert->error;
                                        $message_type = "error";
                                    }

                                    $insert->close();
                                }
                            }
                        }
                    }
                }

                $user_stmt->close();
                $job_stmt->close();
            }
        }
    }
}

/* =========================================================
   جلب الوظائف
   ========================================================= */

$sql = "SELECT
            j.job_id,
            j.job_title,
            j.company_name,
            j.salary,
            j.location,
            j.employer_id,
            e.official_document
        FROM ijobs AS j
        LEFT JOIN iemployers AS e
            ON e.employer_id = j.employer_id
        ORDER BY j.job_id DESC";

$result = $conn->query($sql);

?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الوظائف المتاحة - SEAWORK</title>

    <link rel="stylesheet" type="text/css" href="/jops/frontend/css/job.css">

    <style>
        .apply-message {
            width: 90%;
            max-width: 900px;
            margin: 20px auto;
            padding: 14px 18px;
            border-radius: 10px;
            text-align: center;
            font-weight: bold;
        }
        .apply-message.success {
            background: #e8f8ee;
            color: #176b36;
            border: 1px solid #2ecc71;
        }
        .apply-message.error {
            background: #fff0f0;
            color: #a12626;
            border: 1px solid #dc3545;
        }
        .job-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 15px;
        }
        .job-actions button {
            border: none;
            border-radius: 8px;
            padding: 11px 16px;
            cursor: pointer;
            font-family: inherit;
            font-weight: bold;
        }
        .job-details-btn {
            background: #22314f;
            color: #fff;
        }
        .job-apply-btn {
            background: linear-gradient(90deg, #00c6ff, #0072ff);
            color: #fff;
        }
        .job-apply-btn:hover,
        .job-details-btn:hover {
            transform: translateY(-1px);
        }
        .apply-panel {
            display: none;
            margin-top: 15px;
            padding: 18px;
            border-radius: 12px;
            background: rgba(34,49,79,.55);
            border: 1px solid rgba(77,184,255,.25);
        }
        .apply-panel label {
            display: block;
            color: #00c6ff;
            margin: 10px 0 7px;
            font-weight: bold;
        }
        .apply-panel input,
        .apply-panel textarea {
            width: 100%;
            box-sizing: border-box;
            padding: 10px;
            border-radius: 8px;
            border: 1px solid rgba(255,255,255,.15);
            background: #22314f;
            color: #fff;
            font-family: inherit;
            outline: none;
        }
        .apply-panel textarea {
            min-height: 95px;
            resize: vertical;
        }
        .apply-submit {
            margin-top: 12px;
            background: #16b978;
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 12px 18px;
            font-family: inherit;
            font-weight: bold;
            cursor: pointer;
        }
        .apply-cancel {
            margin-top: 12px;
            background: #7b2d3a;
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 12px 18px;
            font-family: inherit;
            font-weight: bold;
            cursor: pointer;
        }
        .apply-note {
            margin-top: 8px;
            color: #b0c4de;
            font-size: 13px;
        }
    </style>
</head>
<body>

<?php include 'includes/header.php'; ?>

<?php if ($message !== ""): ?>
    <div class="apply-message <?= $message_type === 'success' ? 'success' : 'error' ?>">
        <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
    </div>
<?php endif; ?>

<main class="container">
    <section class="jobs-section">

        <h1>🔥 أحدث الوظائف الشاغرة</h1>
        <p>الوظائف المنشورة من أصحاب العمل</p>

        <div class="jobs-container">

            <?php if ($result && $result->num_rows > 0): ?>

                <?php while ($job = $result->fetch_assoc()): ?>

                    <?php
                    $jobId = (int)$job['job_id'];
                    $isLoggedIn = isset($_SESSION['user_id']);
                    ?>

                    <div class="job-card">

                        <h2>
                            <?= htmlspecialchars($job['job_title'], ENT_QUOTES, 'UTF-8') ?>
                        </h2>

                        <p>
                            <strong>🏢 الشركة:</strong>
                            <?= htmlspecialchars($job['company_name'], ENT_QUOTES, 'UTF-8') ?>
                        </p>

                        <p>
                            <strong>💰 الراتب:</strong>
                            <?= $job['salary'] !== ''
                                ? htmlspecialchars($job['salary'], ENT_QUOTES, 'UTF-8')
                                : 'غير محدد' ?>
                        </p>

                        <?php if (!empty($job['document'])): ?>
                            <p>
                                <strong>🛡️ حالة الشركة:</strong>
                                <span style="color:#198754;font-weight:bold;">وثيقة رسمية مرفقة</span>
                            </p>
                        <?php endif; ?>

                        <p>
                            <strong>📍 الموقع:</strong>
                            <?= $job['location'] !== ''
                                ? htmlspecialchars($job['location'], ENT_QUOTES, 'UTF-8')
                                : 'غير محدد' ?>
                        </p>

                        <div class="job-actions">

                            <button
                                type="button"
                                class="job-details-btn"
                                onclick="toggleBox('job-<?= $jobId ?>')"
                            >
                                عرض تفاصيل الوظيفة
                            </button>

                            <?php if ($isLoggedIn): ?>
                                <button
                                    type="button"
                                    class="job-apply-btn"
                                    onclick="toggleBox('apply-<?= $jobId ?>')"
                                >
                                    📩 التقديم على الوظيفة
                                </button>
                            <?php else: ?>
                                <button
                                    type="button"
                                    class="job-apply-btn"
                                    onclick="window.location.href='login.php?mode=login'"
                                >
                                    🔐 سجل الدخول للتقديم
                                </button>
                            <?php endif; ?>

                        </div>

                        <div id="job-<?= $jobId ?>" class="job-full-details" style="display:none;">
                            <hr>
                            <h3>تفاصيل الوظيفة</h3>

                            <p>هذه الوظيفة منشورة بواسطة صاحب العمل.</p>

                            <p><strong>🏢 الشركة:</strong> <?= htmlspecialchars($job['company_name'], ENT_QUOTES, 'UTF-8') ?></p>
                            <p><strong>💼 المسمى الوظيفي:</strong> <?= htmlspecialchars($job['job_title'], ENT_QUOTES, 'UTF-8') ?></p>
                            <p><strong>💰 الراتب:</strong> <?= $job['salary'] !== '' ? htmlspecialchars($job['salary'], ENT_QUOTES, 'UTF-8') : 'غير محدد' ?></p>

                            <?php if (!empty($job['document'])): ?>
                                <p>
                                    <strong>🛡️ التحقق:</strong>
                                    <span style="color:#198754;font-weight:bold;">الشركة أرفقت وثيقة رسمية</span>
                                </p>
                            <?php endif; ?>

                            <p><strong>📍 الموقع:</strong> <?= $job['location'] !== '' ? htmlspecialchars($job['location'], ENT_QUOTES, 'UTF-8') : 'غير محدد' ?></p>
                        </div>

                        <?php if ($isLoggedIn): ?>
                            <div id="apply-<?= $jobId ?>" class="apply-panel">
                                <form method="POST" enctype="multipart/form-data">
                                    <input type="hidden" name="action" value="apply">
                                    <input type="hidden" name="job_id" value="<?= $jobId ?>">

                                    <strong style="color:#fff;">التقديم على: <?= htmlspecialchars($job['job_title'], ENT_QUOTES, 'UTF-8') ?></strong>

                                    <label for="experience-<?= $jobId ?>">الخبرة</label>
                                    <input
                                        type="text"
                                        id="experience-<?= $jobId ?>"
                                        name="applicant_experience"
                                        maxlength="255"
                                        placeholder="اكتب خبرتك أو تخصصك"
                                    >

                                    <label for="message-<?= $jobId ?>">رسالتك إلى المدير</label>
                                    <textarea
                                        id="message-<?= $jobId ?>"
                                        name="applicant_message"
                                        maxlength="255"
                                        placeholder="لماذا أنت مناسب لهذه الوظيفة؟"
                                    ></textarea>

                                    <label for="cv-<?= $jobId ?>">مرفق الطلب (اختياري)</label>
                                    <input
                                        type="file"
                                        id="cv-<?= $jobId ?>"
                                        name="application_cv"
                                        accept=".pdf,.doc,.docx"
                                    >

                                    <div class="apply-note">إذا لم ترفق ملفًا هنا، سيستخدم النظام السيرة الذاتية المحفوظة في حسابك.</div>

                                    <button type="submit" class="apply-submit">إرسال الطلب للمدير</button>
                                    <button type="button" class="apply-cancel" onclick="toggleBox('apply-<?= $jobId ?>')">إلغاء</button>
                                </form>
                            </div>
                        <?php endif; ?>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <div class="no-jobs">
                    <h3>لا توجد وظائف منشورة حاليًا.</h3>
                    <p>عندما يقوم أحد أصحاب العمل بإضافة وظيفة ستظهر هنا تلقائيًا.</p>
                </div>

            <?php endif; ?>

        </div>
    </section>
</main>

<?php include 'includes/footer.php'; ?>

<script>
function toggleBox(id) {
    const box = document.getElementById(id);
    if (!box) return;
    box.style.display = box.style.display === 'none' || box.style.display === '' ? 'block' : 'none';
}
</script>

</body>
</html>

<?php $conn->close(); ?>
