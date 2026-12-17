<?php

include 'config/config.php';

$success = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $company_name = trim($_POST["company_name"] ?? "");
    $industry = trim($_POST["industry"] ?? "");
    $company_email = trim($_POST["company_email"] ?? "");
    $company_phone = trim($_POST["company_phone"] ?? "");
    $job_title = trim($_POST["job_title"] ?? "");
    $job_requirements = trim($_POST["job_requirements"] ?? "");
    $salary_range = trim($_POST["salary_range"] ?? "");
    $location = trim($_POST["location"] ?? "");

    /*
     * الوثيقة الرسمية للشركة
     * الأنواع المسموح بها: PDF / JPG / JPEG / PNG
     * الحد الأقصى: 5MB
     */
    $official_document = $_FILES["official_document"] ?? null;
    $uploaded_document_path = null;

    if (
        $company_name === "" ||
        $industry === "" ||
        $company_email === "" ||
        $company_phone === "" ||
        $job_title === "" ||
        $job_requirements === ""
    ) {
        $error = "يرجى تعبئة جميع الحقول المطلوبة.";
    } elseif (!filter_var($company_email, FILTER_VALIDATE_EMAIL)) {
        $error = "البريد الإلكتروني غير صحيح.";
    } elseif (
        !$official_document ||
        $official_document["error"] !== UPLOAD_ERR_OK
    ) {
        $error = "يرجى إرفاق الوثيقة الرسمية للشركة.";
    } elseif ($official_document["size"] > 5 * 1024 * 1024) {
        $error = "حجم الوثيقة كبير. الحد الأقصى المسموح به هو 5MB.";
    } else {

        $conn->begin_transaction();

        try {

            /*
             * التحقق من نوع الملف الحقيقي وليس الامتداد فقط.
             */
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($official_document["tmp_name"]);

            $allowed_mimes = [
                "application/pdf" => "pdf",
                "image/jpeg" => "jpg",
                "image/png"  => "png"
            ];

            if (!isset($allowed_mimes[$mime])) {
                throw new Exception(
                    "نوع الوثيقة غير مسموح. المسموح: PDF أو JPG أو JPEG أو PNG."
                );
            }

            $upload_dir = __DIR__ . "/uploads/company_documents/";

            if (!is_dir($upload_dir) && !mkdir($upload_dir, 0755, true)) {
                throw new Exception("تعذر إنشاء مجلد حفظ الوثائق.");
            }

            $safe_name =
                "company_" .
                bin2hex(random_bytes(16)) .
                "." .
                $allowed_mimes[$mime];

            $uploaded_document_path = $upload_dir . $safe_name;

            if (!move_uploaded_file(
                $official_document["tmp_name"],
                $uploaded_document_path
            )) {
                throw new Exception("تعذر حفظ الوثيقة الرسمية.");
            }

            $document_db_path =
                "uploads/company_documents/" . $safe_name;

            /*
             * iemployers:
             * employer_id, company_name, industry, company_email,
             * jop_title, jop_requiremnt, salary_range, company_phone
             */
            $sql = "INSERT INTO iemployers
                    (
                        company_name,
                        industry,
                        company_email,
                        job_title,
                        job_requiremnt,
                        salary_range,
                        company_phone,
                        official_document
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $conn->prepare($sql);

            if (!$stmt) {
                throw new Exception($conn->error);
            }

            $stmt->bind_param(
                "ssssssss",
                $company_name,
                $industry,
                $company_email,
                $job_title,
                $job_requirements,
                $salary_range,
                $company_phone,
                $document_db_path
            );

            if (!$stmt->execute()) {
                throw new Exception($stmt->error);
            }

            $employer_id = $conn->insert_id;
            $stmt->close();

            /*
             * ijops:
             * jop_id, jop_title, company_name, salary, location, employer_id
             */
            $job_sql = "INSERT INTO ijobs
                        (
                            job_title,
                            company_name,
                            salary,
                            location,
                            employer_id
                        )
                        VALUES (?, ?, ?, ?, ?)";

            $job_stmt = $conn->prepare($job_sql);

            if (!$job_stmt) {
                throw new Exception($conn->error);
            }

            $job_stmt->bind_param(
                "ssssi",
                $job_title,
                $company_name,
                $salary_range,
                $location,
                $employer_id
            );

            if (!$job_stmt->execute()) {
                throw new Exception($job_stmt->error);
            }

            $job_stmt->close();

            $conn->commit();

            $success = "تم نشر الوظيفة بنجاح، وستظهر الآن في صفحة الوظائف.";

        } catch (Exception $e) {

            $conn->rollback();

            if (
                $uploaded_document_path !== null &&
                is_file($uploaded_document_path)
            ) {
                @unlink($uploaded_document_path);
            }

            $error = "تعذر نشر الوظيفة: " . $e->getMessage();
        }
    }
}

?>

<!DOCTYPE html>

<html lang="ar" dir="rtl">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>بوابة أصحاب العمل والشركات | SEAWORK</title>
    <meta name="description" content="بوابة SEAWORK المخصصة لأصحاب العمل والشركات للتواصل بشأن فرص التوظيف.">
    <meta name="robots" content="noindex, follow">
   

    <link rel="stylesheet"
          type="text/css"
          href="/frontend/css/job.css?v=2.1">
          <link href="[https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css](https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css)" rel="stylesheet">
        
        
</head>


<body>


<?php include 'includes/header.php'; ?>


<main class="container">

    <section class="employer-section">

        <h2>
            بوابة أصحاب العمل والشركات
        </h2>

        <p>
            أدخل تفاصيل الوظيفة وسيتم حفظها
            في قاعدة البيانات وعرضها في صفحة الوظائف.
        </p>


        <!-- رسالة النجاح -->

        <?php if ($success !== ""): ?>

            <div class="alert-success">

                <h3>✅ تم نشر الوظيفة بنجاح!</h3>

                <p>
                    <?= htmlspecialchars(
                        $success,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </p>

            </div>

        <?php endif; ?>


        <!-- رسالة الخطأ -->

        <?php if ($error !== ""): ?>

            <div class="alert-error">

                ❌

                <?= htmlspecialchars(
                    $error,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>

            </div>

        <?php endif; ?>


        <!-- نموذج الوظيفة -->

        <form
            id="employer-form"
            class="employer-form"
            method="POST"
            action=""
            enctype="multipart/form-data"
        >


            <div class="form-row">


                <div class="form-group">

                    <label>
                        اسم الشركة أو المؤسسة *
                    </label>

                    <input
                        type="text"
                        name="company_name"
                        placeholder="مثال: شركة المستقبل التقنية"
                        required
                    >

                </div>


                <div class="form-group">

                    <label>
                        مجال العمل *
                    </label>

                    <input
                        type="text"
                        name="industry"
                        placeholder="مثال: تقنية المعلومات"
                        required
                    >

                </div>


            </div>


            <div class="form-row">


                <div class="form-group">

                    <label>
                        البريد الإلكتروني *
                    </label>

                    <input
                        type="email"
                        name="company_email"
                        placeholder="email@company.com"
                        required
                    >

                </div>


                <div class="form-group">

                    <label>
                        رقم الهاتف *
                    </label>

                    <input
                        type="tel"
                        name="company_phone"
                        placeholder="أدخل رقم الهاتف"
                        required
                    >

                </div>


            </div>


            <div class="form-group">

                <label>
                    المسمى الوظيفي المطلوب *
                </label>

                <input
                    type="text"
                    name="job_title"
                    placeholder="مثال: مطور ويب"
                    required
                >

            </div>


            <div class="form-group">

                <label>
                    الشروط والمهارات المطلوبة *
                </label>

                <textarea
                    name="job_requirements"
                    rows="5"
                    placeholder="اكتب المهارات والخبرات المطلوبة..."
                    required
                ></textarea>

            </div>


            <div class="form-group">

                <label>
                    موقع الوظيفة
                </label>

                <input
                    type="text"
                    name="location"
                    placeholder="مثال: صنعاء - اليمن"
                >

            </div>


            <div class="form-group">

                <label>
                    نطاق الراتب
                </label>

                <input
                    type="text"
                    name="salary_range"
                    placeholder="مثال: 500$ - 1000$"
                >

            </div>

            <div class="form-group">

                <label>
                    الوثيقة الرسمية للشركة *
                </label>

                <input
                    type="file"
                    name="official_document"
                    accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                    required
                >

                <small style="display:block;margin-top:8px;">
                    أرفق السجل التجاري أو الترخيص أو وثيقة رسمية تثبت بيانات الشركة.
                    PDF أو JPG أو PNG — الحد الأقصى 5MB.
                </small>

            </div>


            <button
                type="submit"
                class="submit-employer-btn"
            >

                نشر الوظيفة 🚀

            </button>


        </form>


    </section>

</main>


<?php include 'includes/footer.php'; ?>


</body>

</html>


<?php

$conn->close();

?>
