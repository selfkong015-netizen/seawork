<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
     <?php include 'includes/header.php'?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>باني صفحات منصة SEAWORK</title>
    <!-- استدعاء خط كايرو وتصميم المنصة -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="[https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css](https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css)" rel="stylesheet">
   
    <link rel="stylesheet" href="/jops/frontend/css/control.css">
   
   
</head>
<body>
<br>
   
    <div class="main-container" id="r">
        <!-- لوحة التحكم لإضافة المحتوى وتحديد الصفحة -->
        <div class="admin-controls">
            <h2>⚙️ إدارة المحتوى</h2>
            
            
            <label>اختر الصفحة المستهدفة:</label>
            <select id="target-page" onchange="changeTargetPage()">
                <option value="home">الرئيسية (Home)</option>
                <option value="employers">أصحاب العمل (Employers)</option>
                <option value="admin">لوحة الإدارة (Admin)</option>
            </select>

            <label>نوع المحتوى:</label>
            <select id="content-type" onchange="toggleInputFields()">
                <option value="text">📝 نص / مقال</option>
                <option value="image">🖼️ صورة (عبر رابط)</option>
                <option value="video">🎥 فيديو يوتيوب (Embed)</option>
            </select>

            <div id="text-input-group">
                <textarea id="text-content" rows="4" placeholder="اكتب النص هنا..."></textarea>
            </div>

            <div id="url-input-group" style="display: none;">
                <input type="text" id="url-content" placeholder="ضع الرابط هنا...">
            </div>

            <button class="btn-add" onclick="addContent()">➕ إضافة للصفحة المحددة</button>
            <button class="btn-clear" onclick="clearAllContent()">🗑️ مسح صفحة الحالية</button>
        </div>

        <!-- منطقة العرض الحية -->
        <div class="page-preview">
            <h2 id="current-page-title">🌐 معاينة الصفحة</h2>
            <div id="dynamic-content-area">
                <!-- يتم حقن العناصر هنا برمجياً -->
            </div>
        </div>
    </div>
    <?php include 'includes/footer.php'?>

    <!-- استدعاء ملف الجافا سكريبت الخارجي -->
    <script src="/jops/frontend/js/control.js"></script>
</body>
</html>
