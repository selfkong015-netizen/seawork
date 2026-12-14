<?php
/**
 * UNIVERSAL PUBLIC SEARCH API - منصة SEAWORK
 * محرك البحث الشامل العام (وظائف، مقالات، شركات، إعلانات، صفحات)
 * يستبعد كلياً لوحة تحكم المدير وبيانات الإدارة لحماية الخصوصية
 */

header('Content-Type: application/json; charset=utf-8');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/config.php';

$q = trim((string)($_GET['q'] ?? $_GET['search'] ?? ''));

if (mb_strlen($q, 'UTF-8') < 1) {
    echo json_encode([
        'success' => true,
        'query'   => '',
        'total'   => 0,
        'results' => []
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$results = [
    'jobs'          => [],
    'posts'         => [],
    'companies'     => [],
    'announcements' => [],
    'pages'         => []
];
$total_count = 0;
$like_term = '%' . $q . '%';

// 1. البحث في الوظائف المتاحة ijobs
$stmt = $conn->prepare("SELECT job_id, job_title, company_name, salary, location, description 
                        FROM ijobs 
                        WHERE job_title LIKE ? OR company_name LIKE ? OR location LIKE ? OR description LIKE ? 
                        ORDER BY job_id DESC LIMIT 5");
if ($stmt) {
    $stmt->bind_param('ssss', $like_term, $like_term, $like_term, $like_term);
    if ($stmt->execute()) {
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $desc_snippet = !empty($row['description']) ? mb_substr(strip_tags($row['description']), 0, 80, 'UTF-8') . '...' : '';
            $results['jobs'][] = [
                'type'     => 'job',
                'id'       => (int)$row['job_id'],
                'title'    => $row['job_title'],
                'subtitle' => $row['company_name'] . ' • ' . $row['location'],
                'snippet'  => $desc_snippet,
                'badge'    => number_format((float)$row['salary']) . ' ريال',
                'url'      => '/info.jobs.php?search=' . urlencode($row['job_title']) . '#job-' . $row['job_id']
            ];
            $total_count++;
        }
    }
    $stmt->close();
}

// 2. البحث في منشورات ومقالات المنتدى iposts
$stmt = $conn->prepare("SELECT post_id, title, content, author 
                        FROM iposts 
                        WHERE (is_visible = 1 OR is_visible IS NULL) AND (title LIKE ? OR content LIKE ? OR author LIKE ?) 
                        ORDER BY post_id DESC LIMIT 4");
if ($stmt) {
    $stmt->bind_param('sss', $like_term, $like_term, $like_term);
    if ($stmt->execute()) {
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $snippet = mb_substr(strip_tags($row['content']), 0, 85, 'UTF-8') . '...';
            $results['posts'][] = [
                'type'     => 'post',
                'id'       => (int)$row['post_id'],
                'title'    => $row['title'],
                'subtitle' => 'بواسطة: ' . ($row['author'] ?: 'عضو المنتدى'),
                'snippet'  => $snippet,
                'badge'    => 'منتدى الأعمال',
                'url'      => '/show.php?search=' . urlencode($q) . '#post-' . $row['post_id']
            ];
            $total_count++;
        }
    }
    $stmt->close();
}

// 3. البحث في الشركات وجهات العمل iemployers
$stmt = $conn->prepare("SELECT employer_id, company_name, industry, job_title 
                        FROM iemployers 
                        WHERE company_name LIKE ? OR industry LIKE ? OR job_title LIKE ? 
                        LIMIT 4");
if ($stmt) {
    $stmt->bind_param('sss', $like_term, $like_term, $like_term);
    if ($stmt->execute()) {
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $results['companies'][] = [
                'type'     => 'company',
                'id'       => (int)$row['employer_id'],
                'title'    => $row['company_name'],
                'subtitle' => 'قطاع: ' . ($row['industry'] ?: 'عام'),
                'snippet'  => 'الشواغر المطلوبة: ' . ($row['job_title'] ?: 'كفاءات متعددة'),
                'badge'    => 'شركة معتمدة',
                'url'      => '/info.jobs.php?search=' . urlencode($row['company_name'])
            ];
            $total_count++;
        }
    }
    $stmt->close();
}

// 4. البحث في الإعلانات النشطة iannouncements
$stmt = $conn->prepare("SELECT id, title, content, badge_text 
                        FROM iannouncements 
                        WHERE is_active = 1 AND (title LIKE ? OR content LIKE ? OR badge_text LIKE ?) 
                        LIMIT 2");
if ($stmt) {
    $stmt->bind_param('sss', $like_term, $like_term, $like_term);
    if ($stmt->execute()) {
        $res = $stmt->get_result();
        while ($row = $res->fetch_assoc()) {
            $results['announcements'][] = [
                'type'     => 'announcement',
                'id'       => (int)$row['id'],
                'title'    => $row['title'] ?: 'تنبيه إداري',
                'subtitle' => $row['badge_text'] ?: 'إعلان المنصة',
                'snippet'  => mb_substr(strip_tags($row['content']), 0, 80, 'UTF-8') . '...',
                'badge'    => 'إعلان رسمي',
                'url'      => '/main.php#siteAnnouncementBanner'
            ];
            $total_count++;
        }
    }
    $stmt->close();
}

// 5. اقتراحات أقسام وصفحات المنصة العامة (بدون لوحة التحكم)
$public_sections = [
    ['terms' => ['اختبار', 'اختبارات', 'امتحان', 'تقييم', 'مهارات'], 'title' => '🧪 الاختبارات العملية التفاعلية', 'desc' => 'أجرِ اختبارات التخصص وأضف الشارة المعتمدة لملفك الشخصي', 'url' => '/tests.php'],
    ['terms' => ['وظيفة', 'وظائف', 'شواغر', 'تقديم', 'عمل', 'فرص'], 'title' => '📋 معرض الوظائف والشواغر', 'desc' => 'استكشف مئات الوظائف الشاغرة وقدم سيرتك الذاتية فوراً', 'url' => '/info.jobs.php'],
    ['terms' => ['منتدى', 'نقاش', 'مجتمع', 'سؤال', 'تجارب'], 'title' => '💬 منتدى نقاش الأعمال والمجتمع المهني', 'desc' => 'شارك تجاربك واطرح تساؤلاتك واستفد من خبرات الآخرين', 'url' => '/show.php'],
    ['terms' => ['شركة', 'شركات', 'أصحاب اعمال', 'توظيف كفاءات', 'تسجيل تجاري'], 'title' => '💼 بوابة الشركات وأصحاب الأعمال', 'desc' => 'أعلن عن شواغرك واستقطب أفضل الكفاءات المتخصصة', 'url' => '/sales1.php'],
    ['terms' => ['حول', 'عن الموقع', 'معلومات', 'مساعدة', 'شروط'], 'title' => 'ℹ️ تفاصيل ومعلومات المنصة والخدمات', 'desc' => 'تعرف على رؤية SEAWORK ومميزات البوابة وشروط الاستخدام', 'url' => '/info.set.php'],
    ['terms' => ['دخول', 'حساب', 'تسجيل جديد', 'ملف'], 'title' => '🔑 تسجيل الدخول / إنشاء حساب جديد', 'desc' => 'انضم لمنصة SEAWORK وابدأ مسيرتك المهنية اليوم', 'url' => '/login.php'],
    ['terms' => ['رئيسية', 'الرئيسية', 'المنصة', 'seawork'], 'title' => '🏠 الصفحة الرئيسية لمنصة SEAWORK', 'desc' => 'البوابة الرسمية الأولى لربط الكفاءات بسوق الأعمال', 'url' => '/main.php']
];

$lower_q = mb_strtolower($q, 'UTF-8');
foreach ($public_sections as $sec) {
    $match = false;
    foreach ($sec['terms'] as $t) {
        if (mb_strpos($lower_q, $t) !== false || mb_strpos($t, $lower_q) !== false) {
            $match = true;
            break;
        }
    }
    if ($match) {
        $results['pages'][] = [
            'type'     => 'page',
            'title'    => $sec['title'],
            'subtitle' => 'صفحة رسمية بالمنصة',
            'snippet'  => $sec['desc'],
            'badge'    => 'قسم',
            'url'      => $sec['url']
        ];
        $total_count++;
    }
}

echo json_encode([
    'success' => true,
    'query'   => $q,
    'total'   => $total_count,
    'results' => $results
], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
