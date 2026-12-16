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
        $terms_agreed = isset($_POST['terms_agreed']) && $_POST['terms_agreed'] === '1';

    if ($job_id <= 0) {
        $message = "الوظيفة غير صحيحة.";
        $message_type = "error";
    } elseif (!$terms_agreed) {
        $message = "يجب الموافقة على وثيقة الشروط والأحكام قبل إرسال طلبك.";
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
                "SELECT job_id, job_title, company_name, owner_admin_id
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
                    $job_owner_admin_id = null;

                    $job_stmt->bind_result($tmp_jid, $job_title, $company_name, $job_owner_admin_id);
                    $job_stmt->fetch();

                    /* قفل موزع يَسلسل الطلبات المتزامنة لنفس المستخدم والوظيفة. */
                    $application_lock_name = 'seawork_apply_' . $user_id . '_' . $job_id;
                    $application_lock_acquired = false;
                    $lock_stmt = $conn->prepare('SELECT GET_LOCK(?, 5)');
                    if ($lock_stmt) {
                        $lock_stmt->bind_param('s', $application_lock_name);
                        if ($lock_stmt->execute()) {
                            $lock_stmt->bind_result($lock_result);
                            $lock_stmt->fetch();
                            $application_lock_acquired = ((int)$lock_result === 1);
                        }
                        $lock_stmt->close();
                    }
                    if (!$application_lock_acquired) {
                        $message = "تعذر تأمين الطلب الآن؛ أعد المحاولة بعد قليل.";
                        $message_type = "error";
                    }

                    /* منع إرسال طلب مكرر بينما يوجد طلب قيد الانتظار أو مقبول */
                    $dup = $conn->prepare(
                        "SELECT app_id, status
                         FROM iapplications
                         WHERE user_id = ? AND job_id = ?
                         ORDER BY app_id DESC
                         LIMIT 1"
                    );

                    $can_apply = $application_lock_acquired;

                    if ($dup && $application_lock_acquired) {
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

                                    if (!validate_cv_upload($_FILES['application_cv'])) {
                                        $message = "المرفق يجب أن يكون PDF أو DOC أو DOCX صالحًا وألا يتجاوز 5 ميغابايت.";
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
                                     applicant_message, cv, user_id, job_id, owner_admin_id, status)
                                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')"
                                );

                                if (!$insert) {
                                    $message = "تعذر تجهيز إرسال الطلب: " . $conn->error;
                                    $message_type = "error";
                                } else {

                                    $insert->bind_param(
                                        'sssssiii',
                                        $user_name,
                                        $user_email,
                                        $experience,
                                        $applicant_message,
                                        $application_cv,
                                        $user_id,
                                        $job_id,
                                        $job_owner_admin_id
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

                    if ($application_lock_acquired) {
                        $release_stmt = $conn->prepare('SELECT RELEASE_LOCK(?)');
                        if ($release_stmt) {
                            $release_stmt->bind_param('s', $application_lock_name);
                            $release_stmt->execute();
                            $release_stmt->close();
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
            j.owner_admin_id,
            e.official_document,
            adm.terms_text AS broker_terms
        FROM ijobs AS j
        LEFT JOIN iemployers AS e ON e.employer_id = j.employer_id
        LEFT JOIN iadmins AS adm ON adm.admin_id = j.owner_admin_id
        ORDER BY j.job_id DESC";

$result = $conn->query($sql);
$jobs_list = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $jobs_list[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>الوظائف المتاحة وفرص العمل - SEAWORK</title>

    <!-- تحسين محركات البحث SEO ووسوم المشاركة -->
    <meta name="description" content="استكشف أحدث الوظائف الشاغرة وفرص العمل في كبرى الشركات والمؤسسات. قدم سيرتك الذاتية وتواصل مباشرة مع أصحاب الأعمال عبر منصة SEAWORK.">
    <meta name="keywords" content="وظائف شاغرة, فرص عمل, توظيف, شركات, رواتب, تقديم وظيفة, SEAWORK">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="https://seawork.net/info.jobs.php">
    <meta property="og:title" content="الوظائف المتاحة وفرص العمل - SEAWORK">
    <meta property="og:description" content="استكشف أحدث الوظائف الشاغرة وقدم طلبك الآن عبر منصة SEAWORK.">
    <meta property="og:type" content="website">
    <meta property="og:url" content="https://seawork.net/info.jobs.php">

    <!-- Schema.org JSON-LD مهيكل لمحرك بحث وظائف Google (Google for Jobs) -->
    <?php if (!empty($jobs_list)): ?>
    <script type="application/ld+json">
    [
        <?php 
        $json_jobs = [];
        foreach (array_slice($jobs_list, 0, 15) as $jb) {
            $json_jobs[] = json_encode([
                "@context" => "https://schema.org/",
                "@type" => "JobPosting",
                "title" => $jb['job_title'],
                "description" => !empty($jb['description']) ? $jb['description'] : ($jb['job_title'] . ' لدى ' . $jb['company_name']),
                "identifier" => [
                    "@type" => "PropertyValue",
                    "name" => $jb['company_name'],
                    "value" => "JOB-" . $jb['job_id']
                ],
                "datePosted" => date('Y-m-d'),
                "validThrough" => date('Y-m-d', strtotime('+3 months')),
                "employmentType" => "FULL_TIME",
                "hiringOrganization" => [
                    "@type" => "Organization",
                    "name" => $jb['company_name']
                ],
                "jobLocation" => [
                    "@type" => "Place",
                    "address" => [
                        "@type" => "PostalAddress",
                        "addressLocality" => $jb['location'],
                        "addressCountry" => "YE"
                    ]
                ],
                "baseSalary" => [
                    "@type" => "MonetaryAmount",
                    "currency" => "YER",
                    "value" => [
                        "@type" => "QuantitativeValue",
                        "value" => (float)$jb['salary'],
                        "unitText" => "MONTH"
                    ]
                ]
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        echo implode(",\n", $json_jobs);
        ?>
    ]
    </script>
    <?php endif; ?>

    <link rel="stylesheet" type="text/css" href="/frontend/css/job.css?v=2.1">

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
        /* Modal Popup for Job Application */
        .apply-modal-backdrop {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(10, 18, 36, 0.78);
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
            z-index: 99999;
            align-items: center;
            justify-content: center;
            padding: 16px;
            box-sizing: border-box;
            animation: applyFadeIn 0.25s ease-out;
        }
        .apply-modal-backdrop.active {
            display: flex;
        }
        @keyframes applyFadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        .apply-modal-box {
            background: #18233c;
            border: 1px solid rgba(77, 184, 255, 0.35);
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.65);
            border-radius: 16px;
            width: 100%;
            max-width: 580px;
            max-height: 90vh;
            overflow-y: auto;
            color: #fff;
            padding: 24px 28px;
            position: relative;
            box-sizing: border-box;
            animation: applySlideUp 0.25s ease-out;
        }
        @keyframes applySlideUp {
            from { transform: translateY(25px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        .apply-modal-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            padding-bottom: 14px;
            margin-bottom: 16px;
        }
        .apply-modal-title {
            font-size: 1.25rem;
            font-weight: bold;
            color: #00c6ff;
            margin: 0;
        }
        .apply-modal-subtitle {
            font-size: 0.9rem;
            color: #94a3b8;
            margin-top: 4px;
        }
        .apply-modal-close {
            background: transparent;
            border: none;
            color: #94a3b8;
            font-size: 26px;
            line-height: 1;
            cursor: pointer;
            transition: color 0.2s;
            padding: 0 6px;
        }
        .apply-modal-close:hover {
            color: #ff5e62;
        }
        .apply-modal-box label {
            display: block;
            color: #60a5fa;
            margin: 12px 0 6px;
            font-weight: 600;
            font-size: 14px;
        }
        .apply-modal-box input[type="text"],
        .apply-modal-box textarea,
        .apply-modal-box input[type="file"] {
            width: 100%;
            box-sizing: border-box;
            padding: 11px 14px;
            border-radius: 8px;
            border: 1px solid rgba(255,255,255,0.15);
            background: #0f172a;
            color: #fff;
            font-family: inherit;
            font-size: 14px;
            outline: none;
            transition: border-color 0.2s;
        }
        .apply-modal-box input[type="text"]:focus,
        .apply-modal-box textarea:focus {
            border-color: #00c6ff;
        }
        .apply-modal-box textarea {
            min-height: 95px;
            resize: vertical;
        }
        .apply-modal-note {
            margin-top: 8px;
            color: #94a3b8;
            font-size: 12.5px;
            line-height: 1.5;
        }
        .apply-modal-footer {
            display: flex;
            gap: 12px;
            margin-top: 20px;
            justify-content: flex-end;
            flex-wrap: wrap;
        }
        .apply-modal-submit {
            background: linear-gradient(90deg, #10b981, #059669);
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 11px 22px;
            font-family: inherit;
            font-weight: bold;
            font-size: 14px;
            cursor: pointer;
            transition: transform 0.15s, opacity 0.15s;
        }
        .apply-modal-submit:hover {
            transform: translateY(-1px);
            opacity: 0.95;
        }
        .apply-modal-cancel {
            background: #334155;
            color: #e2e8f0;
            border: none;
            border-radius: 8px;
            padding: 11px 20px;
            font-family: inherit;
            font-weight: bold;
            font-size: 14px;
            cursor: pointer;
            transition: background 0.15s;
        }
        .apply-modal-cancel:hover {
            background: #475569;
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

            <?php if (!empty($jobs_list)): ?>

                <?php foreach ($jobs_list as $job): ?>

                    <?php
                    $jobId = (int)$job['job_id'];
                    $isLoggedIn = isset($_SESSION['user_id']);
                    ?>

                    <div class="job-card" id="job-<?= $jobId ?>" data-search="<?= htmlspecialchars(trim($job['job_title'] . ' ' . $job['company_name'] . ' ' . $job['location']), ENT_QUOTES, 'UTF-8') ?>">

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

                        <?php if (!empty($job['official_document'])): ?>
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
                                onclick="toggleBox('job-details-<?= $jobId ?>')"
                            >
                                عرض تفاصيل الوظيفة
                            </button>

                            <?php if ($isLoggedIn): ?>
                                <button
                                    type="button"
                                    class="job-apply-btn"
                                    data-job-id="<?= $jobId ?>"
                                    data-job-title="<?= htmlspecialchars($job['job_title'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-company="<?= htmlspecialchars($job['company_name'], ENT_QUOTES, 'UTF-8') ?>"
                                    data-terms="<?= htmlspecialchars($job['broker_terms'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                    onclick="openApplyModal(this)"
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

                        <div id="job-details-<?= $jobId ?>" class="job-full-details" style="display:none;">
                            <hr>
                            <h3>تفاصيل الوظيفة</h3>

                            <p>هذه الوظيفة منشورة بواسطة صاحب العمل.</p>

                            <p><strong>🏢 الشركة:</strong> <?= htmlspecialchars($job['company_name'], ENT_QUOTES, 'UTF-8') ?></p>
                            <p><strong>💼 المسمى الوظيفي:</strong> <?= htmlspecialchars($job['job_title'], ENT_QUOTES, 'UTF-8') ?></p>
                            <p><strong>💰 الراتب:</strong> <?= $job['salary'] !== '' ? htmlspecialchars($job['salary'], ENT_QUOTES, 'UTF-8') : 'غير محدد' ?></p>

                            <?php if (!empty($job['official_document'])): ?>
                                <p>
                                    <strong>🛡️ التحقق:</strong>
                                    <span style="color:#198754;font-weight:bold;">الشركة أرفقت وثيقة رسمية</span>
                                </p>
                            <?php endif; ?>

                            <p><strong>📍 الموقع:</strong> <?= $job['location'] !== '' ? htmlspecialchars($job['location'], ENT_QUOTES, 'UTF-8') : 'غير محدد' ?></p>
                        </div>

                    </div>

                <?php endforeach; ?>

                <div id="job-search-empty" class="no-jobs" style="display:none;">
                    <h3>لا توجد وظائف تطابق عبارة البحث.</h3>
                </div>

            <?php else: ?>

                <div class="no-jobs">
                    <h3>لا توجد وظائف منشورة حاليًا.</h3>
                    <p>عندما يقوم أحد أصحاب العمل بإضافة وظيفة ستظهر هنا تلقائيًا.</p>
                </div>

            <?php endif; ?>

        </div>
    </section>
</main>

<!-- نافذة منبثقة وسط الشاشة للتقديم على الوظيفة -->
<div id="applyModalBackdrop" class="apply-modal-backdrop" onclick="handleBackdropClick(event)">
    <div class="apply-modal-box" role="dialog" aria-modal="true" aria-labelledby="applyModalTitle">
        <div class="apply-modal-header">
            <div>
                <h3 id="applyModalTitle" class="apply-modal-title">التقديم على الوظيفة</h3>
                <div class="apply-modal-subtitle" id="applyModalSubtitle"></div>
            </div>
            <button type="button" class="apply-modal-close" onclick="closeApplyModal()" title="إغلاق">&times;</button>
        </div>

        <form method="POST" enctype="multipart/form-data" id="jobApplyForm">
            <input type="hidden" name="action" value="apply">
            <input type="hidden" name="job_id" id="modalJobId" value="">

            <label for="modalExperience">💼 الخبرة أو التخصص</label>
            <input
                type="text"
                id="modalExperience"
                name="applicant_experience"
                maxlength="255"
                placeholder="اكتب خبرتك أو تخصصك المهني"
            >

            <label for="modalMessage">💬 رسالتك إلى جهة التوظيف</label>
            <textarea
                id="modalMessage"
                name="applicant_message"
                maxlength="500"
                placeholder="وضح بإيجاز مهاراتك ولماذا أنت الأنسب لهذه الوظيفة..."
            ></textarea>

            <label for="modalCv">📎 مرفق الطلب / السيرة الذاتية (اختياري)</label>
            <input
                type="file"
                id="modalCv"
                name="application_cv"
                accept=".pdf,.doc,.docx"
            >
            <div class="apply-modal-note">
                ℹ️ إذا لم ترفق ملفًا هنا، سيستخدم النظام السيرة الذاتية المحفوظة في ملفك الشخصي تلقائيًا.
            </div>

            <!-- وثيقة الشروط الخاصة بالوسيط إن وُجدت -->
            <div id="modalTermsSection" style="display:none; margin-top:15px; background:rgba(0,114,255,0.08); border:2px solid rgba(77,184,255,.4); border-radius:10px; padding:14px;">
                <strong style="color:#00c6ff; display:block; margin-bottom:8px; font-size:13px;">📄 شروط وأحكام وسيط التوظيف – يجب القراءة والموافقة للتقديم:</strong>
                <div id="modalTermsContent" style="background:#0f1a2e; border-radius:8px; padding:10px; max-height:130px; overflow-y:auto; color:#e2e8f0; font-size:12.5px; line-height:1.7; white-space:pre-wrap; text-align:right; direction:rtl; border:1px solid rgba(255,255,255,.1);"></div>
                <label style="display:flex; align-items:flex-start; gap:10px; margin-top:12px; cursor:pointer; color:#fff; font-size:13px; font-weight:bold; line-height:1.5;">
                    <input type="checkbox" name="terms_agreed" value="1" id="modalTermsCheckbox" style="width:18px; height:18px; min-width:18px; margin-top:2px; cursor:pointer; accent-color:#00c6ff;">
                    <span>أوافق على شروط وأحكام الوسيط المذكورة أعلاه، وأُقِرُّ بصحة بياناتي المقدَّمة وإخلاء المسؤولية وفق ما ورد فيها.</span>
                </label>
            </div>
            <input type="hidden" id="modalDefaultTerms" name="terms_agreed" value="1" disabled>

            <div class="apply-modal-footer">
                <button type="button" class="apply-modal-cancel" onclick="closeApplyModal()">إلغاء</button>
                <button type="submit" class="apply-modal-submit">📩 إرسال الطلب</button>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
(function () {
    const params = new URLSearchParams(window.location.search);
    const query = (params.get('search') || '').trim().toLocaleLowerCase();
    if (!query) return;

    const cards = Array.from(document.querySelectorAll('.job-card[data-search]'));
    let visibleCount = 0;
    cards.forEach((card) => {
        const matches = (card.dataset.search || '').toLocaleLowerCase().includes(query);
        card.style.display = matches ? '' : 'none';
        if (matches) visibleCount++;
    });
    const emptyState = document.getElementById('job-search-empty');
    if (emptyState) emptyState.style.display = visibleCount ? 'none' : '';

    const target = window.location.hash ? document.getElementById(window.location.hash.slice(1)) : null;
    if (target && target.classList.contains('job-card') && target.style.display !== 'none') {
        requestAnimationFrame(() => target.scrollIntoView({ block: 'start' }));
    }
})();

function toggleBox(id) {
    const box = document.getElementById(id);
    if (!box) return;
    box.style.display = box.style.display === 'none' || box.style.display === '' ? 'block' : 'none';
}

function openApplyModal(btn) {
    const jobId = btn.getAttribute('data-job-id');
    const jobTitle = btn.getAttribute('data-job-title');
    const company = btn.getAttribute('data-company');
    const terms = (btn.getAttribute('data-terms') || '').trim();

    document.getElementById('modalJobId').value = jobId;
    document.getElementById('applyModalTitle').textContent = 'التقديم على: ' + jobTitle;
    document.getElementById('applyModalSubtitle').textContent = '🏢 جهة العمل: ' + company;

    const termsSection = document.getElementById('modalTermsSection');
    const termsContent = document.getElementById('modalTermsContent');
    const termsCheckbox = document.getElementById('modalTermsCheckbox');
    const defaultTerms = document.getElementById('modalDefaultTerms');

    if (terms !== '') {
        termsContent.textContent = terms;
        termsSection.style.display = 'block';
        termsCheckbox.required = true;
        termsCheckbox.checked = false;
        termsCheckbox.disabled = false;
        defaultTerms.disabled = true;
    } else {
        termsContent.textContent = '';
        termsSection.style.display = 'none';
        termsCheckbox.required = false;
        termsCheckbox.checked = false;
        termsCheckbox.disabled = true;
        defaultTerms.disabled = false;
    }

    const backdrop = document.getElementById('applyModalBackdrop');
    backdrop.classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeApplyModal() {
    const backdrop = document.getElementById('applyModalBackdrop');
    if (backdrop) {
        backdrop.classList.remove('active');
    }
    document.body.style.overflow = '';
}

function handleBackdropClick(event) {
    if (event.target === document.getElementById('applyModalBackdrop')) {
        closeApplyModal();
    }
}

document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeApplyModal();
    }
});
</script>

</body>
</html>

<?php $conn->close(); ?>
