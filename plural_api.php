<?php
// plural_api.php - محرك مساعد بلورال الذكي بالبحث والاقتباس والربط بقاعدة البيانات
header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/config.php';

// قراءة مدخل السؤال
$raw_input = file_get_contents('php://input');
$data = json_decode($raw_input, true);

$question = '';
if (isset($data['question'])) {
    $question = trim($data['question']);
} elseif (isset($_POST['question'])) {
    $question = trim($_POST['question']);
}

if (empty($question)) {
    echo json_encode([
        'success' => false,
        'message' => 'يرجى كتابة سؤال لنتمكن من الإجابة عليه.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$lower_q = mb_strtolower($question, 'UTF-8');
$answer = '';
$source_title = '';
$source_url = '';

// =========================================================
// 1. الاستعلام المباشر من قاعدة بيانات المنصة SEAWORK
// =========================================================
if (mb_strpos($lower_q, 'وظي') !== false || mb_strpos($lower_q, 'فرص') !== false || mb_strpos($lower_q, 'عمل') !== false || mb_strpos($lower_q, 'شواغر') !== false) {
    $total_jobs = 0;
    $jobs_res = $conn->query("SELECT COUNT(*) AS total FROM ijobs");
    if ($jobs_res && $row = $jobs_res->fetch_assoc()) {
        $total_jobs = (int)$row['total'];
    }

    $latest_list = [];
    $jobs_latest = $conn->query("SELECT job_title, company_name, location FROM ijobs ORDER BY job_id DESC LIMIT 4");
    if ($jobs_latest) {
        while ($r = $jobs_latest->fetch_assoc()) {
            $latest_list[] = "• <strong>" . htmlspecialchars($r['job_title'], ENT_QUOTES, 'UTF-8') . "</strong> لدى (<i>" . htmlspecialchars($r['company_name'], ENT_QUOTES, 'UTF-8') . "</i>) - " . htmlspecialchars($r['location'], ENT_QUOTES, 'UTF-8');
        }
    }

    $answer = "💼 <strong>فرص العمل والوظائف في SEAWORK:</strong><br>";
    $answer .= "يتوفر لدينا حالياً أكثر من <strong>{$total_jobs}</strong> شواغر وظيفية مسجلة في مختلف القطاعات التقنية والتجارية.<br><br>";
    if (!empty($latest_list)) {
        $answer .= "📌 <strong>أحدث الشواغر المتاحة حالياً:</strong><br>" . implode("<br>", $latest_list) . "<br><br>";
    }
    $answer .= "👉 يمكنك البحث والتقديم المباشر من خلال الانتقال إلى صفحة <a href='/info.jobs.php' style='color:#00c6ff; font-weight:bold;'>معلومات الوظائف</a>.";
    
    echo json_encode([
        'success' => true,
        'answer' => $answer,
        'source' => 'قاعدة بيانات SEAWORK المباشرة'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (mb_strpos($lower_q, 'اختبار') !== false || mb_strpos($lower_q, 'تقييم') !== false || mb_strpos($lower_q, 'نتيجة') !== false || mb_strpos($lower_q, 'شارات') !== false) {
    $answer = "🧪 <strong>نظام الاختبارات العملية والتقنية:</strong><br>";
    $answer .= "تتيح لك منصة SEAWORK خوض اختبارات حقيقية في مجالات البرمجة (Full-Stack)، تطوير التطبيقات، إدارة المشاريع، والأمن السيبراني.<br><br>";
    $answer .= "✨ <strong>المميزات:</strong><br>1. احتساب نسبة الإتقان فورياً.<br>2. إضافة شارات الإنجاز تلقائياً إلى خريطة ملفك الشخصي.<br>3. إظهار مهاراتك بشكل رسمي لأصحاب الشركات.<br><br>";
    $answer .= "👉 <a href='/tests.php' style='color:#00c6ff; font-weight:bold;'>اضغط هنا لخوض الاختبارات العملية الآن</a>.";

    echo json_encode([
        'success' => true,
        'answer' => $answer,
        'source' => 'منصة SEAWORK التفاعلية'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (mb_strpos($lower_q, 'مقابل') !== false || mb_strpos($lower_q, 'استعداد') !== false) {
    $answer = "💡 <strong>دليل النجاح في مقابلة العمل:</strong><br>";
    $answer .= "1. <strong>دراسة الشاغر والشركة:</strong> اطلع على مشاريع الشركة وأعمالها السابقة.<br>";
    $answer .= "2. <strong>استراتيجية STAR:</strong> أجب عن الأسئلة بتحديد (الموقف Situation، المهمة Task، الإجراء Action، والنتيجة Result).<br>";
    $answer .= "3. <strong>لغة الجسد والثقة:</strong> حافظ على التواصل البصري والإجابات المباشرة الواثقة.<br>";
    $answer .= "4. <strong>الأسئلة الختامية:</strong> اسأل عن بيئة العمل وتطلعات الفريق للوظيفة.<br>";

    echo json_encode([
        'success' => true,
        'answer' => $answer,
        'source' => 'نصائح SEAWORK للتطوير المهني'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if (mb_strpos($lower_q, 'سير') !== false || mb_strpos($lower_q, 'cv') !== false || mb_strpos($lower_q, 'ذاتي') !== false) {
    $answer = "📄 <strong>كيف تكتب سيرة ذاتية ممتازة (CV)؟</strong><br>";
    $answer .= "• اجعل السيرة احترافية ومختصرة (صفحة إلى صفحتين max).<br>";
    $answer .= "• استخدم أرقام ونسب ملموسة عند وصف إنجازاتك.<br>";
    $answer .= "• أضف روابط مشاريعك السابقة ونتائج اختبارات مهاراتك.<br>";
    $answer .= "• حدّث بيانات التواصل والبريد الإلكتروني المهني بوضوح.<br>";

    echo json_encode([
        'success' => true,
        'answer' => $answer,
        'source' => 'دليل SEAWORK للسير الذاتية'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// =========================================================
// 2. البحث والتنقيب عبر محرك البحث والموسوعات المفتوحة (Wikipedia API Citation Engine)
// =========================================================
function fetch_web_citation($query_term) {
    $clean_term = urlencode(trim($query_term));
    $search_url = "https://ar.wikipedia.org/w/api.php?action=query&list=search&srsearch={$clean_term}&utf8=1&format=json&srlimit=1";
    
    $opts = [
        "http" => [
            "method" => "GET",
            "header" => "User-Agent: SeaWorkBot/2.0 (http://localhost/)\r\n",
            "timeout" => 5
        ]
    ];
    $context = stream_context_create($opts);
    
    $json_res = @file_get_contents($search_url, false, $context);
    if (!$json_res) return null;
    
    $search_data = json_decode($json_res, true);
    if (!empty($search_data['query']['search'][0])) {
        $first_hit = $search_data['query']['search'][0];
        $title = $first_hit['title'];
        $snippet = strip_tags($first_hit['snippet']);
        
        // جلب ملخص المقال المكتمل
        $detail_url = "https://ar.wikipedia.org/w/api.php?action=query&prop=extracts&exintro=1&explaintext=1&titles=" . urlencode($title) . "&format=json";
        $detail_json = @file_get_contents($detail_url, false, $context);
        $full_snippet = $snippet;
        $page_url = "https://ar.wikipedia.org/wiki/" . urlencode($title);
        
        if ($detail_json) {
            $detail_data = json_decode($detail_json, true);
            if (!empty($detail_data['query']['pages'])) {
                $pages = $detail_data['query']['pages'];
                foreach ($pages as $p) {
                    if (!empty($p['extract'])) {
                        $full_snippet = mb_substr($p['extract'], 0, 450, 'UTF-8') . "...";
                    }
                }
            }
        }

        return [
            'title' => $title,
            'snippet' => $full_snippet,
            'url' => $page_url
        ];
    }
    
    return null;
}

// محاولة البحث والاقتباس المباشر من الإنترنت
$web_data = fetch_web_citation($question);

if ($web_data) {
    $answer = "🔍 <strong>نتائج البحث والمعرفة حول: (" . htmlspecialchars($web_data['title'], ENT_QUOTES, 'UTF-8') . ")</strong><br><br>";
    $answer .= nl2br(htmlspecialchars($web_data['snippet'], ENT_QUOTES, 'UTF-8')) . "<br><br>";
    $answer .= "🌐 <strong>المصدر المقتبس والمراجع:</strong> <a href='" . htmlspecialchars($web_data['url'], ENT_QUOTES, 'UTF-8') . "' target='_blank' style='color:#00c6ff; text-decoration:underline; font-weight:bold;'>مشاهدة المقال والمصدر كاملاً ➔</a>";

    echo json_encode([
        'success' => true,
        'answer' => $answer,
        'source' => $web_data['title'] . ' (مقتبس من المراجع الإلكترونية)'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// =========================================================
// 3. الإجابة الإرشادية الذكية عند عدم العثور على اقتباس محدد
// =========================================================
$answer = "🌐 <strong>إجابة بلورال الذكي حول: (" . htmlspecialchars($question, ENT_QUOTES, 'UTF-8') . ")</strong><br><br>";
$answer .= "بصفتي مساعد التوظيف والمعرفة في SEAWORK، يمكنك الاستفادة من الموضوع بالتركيز على التطبيق العملي، بناء المشاريع الواقعية، واكتساب المهارات الحديثة المطلوبة في سوق العمل.<br><br>";
$answer .= "💡 <i>نصيحة:</i> يمكنك مراجعة قسم <strong>الاختبارات العملية</strong> أو الاستفسار في <strong>منتدى النقاش</strong> للمزيد من التفاصيل والتبادل المعرفي مع زملائك الخبراء!";

echo json_encode([
    'success' => true,
    'answer' => $answer,
    'source' => 'محرك بلورال الذكي'
], JSON_UNESCAPED_UNICODE);
?>
