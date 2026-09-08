<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>حول الموقع - SEAWORK</title>
   
    <link rel="stylesheet" type="text/css" href="/jops/frontend/css/job.css">
    <link href="[https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css](https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css)" rel="stylesheet">
   
    <style>
        .about-section {
            max-width: 900px;
            margin: 40px auto;
            background: #111c33;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.4);
            border-top: 4px solid #4db8ff;
            text-align: right;
        }
        .about-section h2 { color: #4db8ff; font-size: 28px; margin-bottom: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 10px;}
        .about-section p { font-size: 16px; color: #cbd5e1; line-height: 1.8; margin-bottom: 25px; }
        
        .dev-card {
            background: #17233c;
            border-right: 5px solid #00c6ff;
            padding: 25px;
            border-radius: 8px;
            margin-top: 30px;
        }
        .dev-card h3 { color: #fff; font-size: 22px; margin-bottom: 10px; }
        .dev-card h4 { color: #00c6ff; margin-bottom: 15px; font-weight: normal;}
        .dev-tags span {
            display: inline-block; background: #22314f; color: #4db8ff;
            padding: 5px 12px; border-radius: 15px; font-size: 13px; margin: 5px 0 5px 5px;
        }
    </style>
    <?php include 'includes/header.php'?>
</head>
<body>
   
    </header>

    <main class="container">
        <section class="about-section">
            <h2>قصة منصة SEAWORK 🚀</h2>
            <p>
                نظراً للظروف الاقتصادية الصعبة وزيادة معدلات البطالة التي يواجهها الشباب والكفاءات المؤهلة، ظهرت الحاجة الماسة لبيئة عمل شفافة وعادلة. الكثير من الوسطاء يفرضون مبالغ طائلة لا تتناسب مع قدرات الباحثين عن العمل. ومن هنا ولدت فكرة <strong>SEAWORK</strong>؛ منصة رقمية عصرية تهدف لربط الكفاءات بالشركات برسوم رمزية، لندعم الشباب في كسب قوتهم وبناء مستقبلهم المهني.
            </p>

            <h2>مجالات العمل التي ندعمها</h2>
            <div class="cards" style="justify-content: flex-start;">
                <div class="card" style="width: 150px; padding: 10px;">🛠 أعمال خدمية</div>
                <div class="card" style="width: 150px; padding: 10px;">🏨 سياحة وفنادق</div>
                <div class="card" style="width: 150px; padding: 10px;">☕ كافيهات ومطاعم</div>
                <div class="card" style="width: 150px; padding: 10px;">📈 مبيعات وتجارة</div>
                <div class="card" style="width: 150px; padding: 10px;">🎯 أعمال تخصصية</div>
                <div class="card" style="width: 150px; padding: 10px;">⏳ دوام جزئي وموسمي</div>
            </div>

            <!-- بطاقة المطور -->
            <div class="dev-card">
                <h2>عن مبرمج النظام 💻</h2>
                <h3>عصام أحمد علي داحش</h3>
                <h4>مهندس برمجيات ومطور واجهات متكاملة (Full-Stack Developer)</h4>
                <p>
                    طالب في السنة الثانية بتخصص هندسة البرمجيات وتقنية المعلومات في معهد بغداد التقني بصنعاء. يجمع بين الشغف التقني العميق والخبرة العملية في بناء الأنظمة المعقدة.
                </p>
                <p style="margin-bottom: 10px; color: #fff;">التقنيات المستخدمة في التطوير:</p>
                <div class="dev-tags">
                    <span>HTML/CSS/JS</span>
                    <span>PHP & MySQL</span>
                    <span>Oracle & PL/SQL</span>
                    <span>Database Administration</span>
                </div>
            </div>
        </section>
    </main>

   <?php include 'includes/footer.php'?>

    <script src="/frontend/js/job.js"></script>
</body>
</html>
