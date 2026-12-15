

// التأكد من أن زر النشر موجود في هذه الصفحة قبل تنفيذ الكود
const publishBtn = document.getElementById('publish-btn');
if (publishBtn) {
    const postTitleInput = document.getElementById('post-title');
    const postContentInput = document.getElementById('post-content');
    const postsContainer = document.querySelector('.latest-jobs');

    publishBtn.addEventListener('click', function() {
        const title = postTitleInput.value;
        const content = postContentInput.value;

        if (title.trim() === '' || content.trim() === '') {
            alert('الرجاء كتابة العنوان والمحتوى أولاً!');
            return;
        }

        const newJobCard = document.createElement('div');
        newJobCard.classList.add('job-card');

        newJobCard.innerHTML = `
            <h3>${title}</h3>
            <p>${content}</p>
            <button>عرض التفاصيل</button>
        `;

        postsContainer.prepend(newJobCard);

        postTitleInput.value = '';
        postContentInput.value = '';
    });
}
// دالة التحكم في القائمة الجانبية
function toggleSidebar() {
  const sidebar = document.getElementById('sidebarDrawer');
  const overlay = document.getElementById('overlay');
  
  if (sidebar && overlay) {
    sidebar.classList.toggle('open');
    overlay.classList.toggle('active');
    if (sidebar.classList.contains('open')) {
      document.body.style.overflow = 'hidden';
    } else {
      document.body.style.overflow = '';
    }
  }
}

document.addEventListener('keydown', function(event) {
  if (event.key === 'Escape') {
    const sidebar = document.getElementById('sidebarDrawer');
    if (sidebar && sidebar.classList.contains('open')) {
      toggleSidebar();
    }
  }
});

// دالة فتح وإغلاق قائمة الإعدادات (Accordion)
function toggleSettingsMenu() {
  const dropdown = document.getElementById('settingsDropdown');
  const arrow = document.querySelector('.arrow-icon');
  
  dropdown.classList.toggle('show');
  arrow.classList.toggle('open');
}

// دالة الوضع المظلم/المضيء وحفظه في المتصفح
function toggleTheme() {
  document.body.classList.toggle('light-mode');
  const isLight = document.body.classList.contains('light-mode');
  
  localStorage.setItem('theme', isLight ? 'light' : 'dark');
}

// تشغيل الوضع المحفوظ فور تحميل الصفحة، حتى لو تم تحميل هذا الملف بعد DOMContentLoaded
function applySavedTheme() {
  const savedTheme = localStorage.getItem('theme');
  const root = document.documentElement;
  const body = document.body;
  // الوضع الفاتح هو الافتراضي، مع احترام اختيار المستخدم المحفوظ
  if (savedTheme !== 'dark') {
    root.classList.add('light-mode');
    if (body) body.classList.add('light-mode');
    if (!savedTheme) localStorage.setItem('theme', 'light');
  } else {
    root.classList.remove('light-mode');
    if (body) body.classList.remove('light-mode');
  }
}

applySavedTheme();
document.addEventListener('DOMContentLoaded', applySavedTheme);
// نظام تغيير اللغة البسيط
const translations = {
    en: {
        "SEAWORK": "SEAWORK",
        "منتدى الأعمال": "Business Forum",
        "ابحث عن وظيفتك المثالية": "Find Your Perfect Job",
        "تصفح الوظائف": "Browse Jobs",
        "الرئيسية":"main",
        "حول الموقع":"information",
        "المنتدى":"community",
        "معلومات الاعمال":"jobs",
        
    }
    ,
    ar: {
        "SEAWORK": "SEAWORK",
        "Business Forum": "منتدى الأعمال",
        "Find Your Perfect Job": "ابحث عن وظيفتك المثالية",
        "Browse Jobs": "تصفح الوظائف",
        "main":"الرئيسية",
        "information": "حول الموقع",
        "community": "المنتدى",
        "jobs": "معلومات الاعمال",




    }
};

let currentLang = 'ar';
function changeLanguage(lang) {
    if (lang === currentLang) return;
    
    // تغيير اتجاه الصفحة
    document.documentElement.dir = lang === 'ar' ? 'rtl' : 'ltr';
    document.documentElement.lang = lang;
    
    // استبدال النصوص البسيطة (مثال توضيحي للعملية)
    const elementsToTranslate = document.querySelectorAll('h1, h2, p, button, a, section,card');
    elementsToTranslate.forEach(el => {
        let text = el.innerText.trim();
        if (translations[lang] && translations[lang][text]) {
            el.innerText = translations[lang][text];
        } else {
            // إرجاعها للعربية إذا تم التبديل عكسياً
            let engKey = Object.keys(translations.en).find(key => translations.en[key] === text);
            if (lang === 'ar' && engKey && translations.ar[engKey]) {
                el.innerText = translations.ar[engKey];
            }
        }
    });
    currentLang = lang;
}

// نظام زر الخصوصية
function togglePrivacy() {
    const isPublic = document.getElementById('privacyToggle').checked;
    const slider = document.getElementById('privacySlider');
    if(isPublic) {
        slider.style.backgroundColor = "#28a745"; // أخضر عند التفعيل
        alert("ملفك الشخصي الآن مرئي للشركات.");
    } else {
        slider.style.backgroundColor = "#dc3545"; // أحمر عند الإخفاء
        alert("ملفك الشخصي الآن مخفي (وضع الخصوصية).");
    }
}
document.addEventListener('DOMContentLoaded', function() {
    // 1. التقاط اسم الوظيفة من الرابط (URL) وتحديث العنوان
    const urlParams = new URLSearchParams(window.location.search);
    const jobTitle = urlParams.get('job');
    
    if(jobTitle) {
        const jobTitleDisplay = document.getElementById('job-title-display');
        if (jobTitleDisplay) {
            jobTitleDisplay.innerText = 'التقديم على وظيفة: ' + jobTitle;
        }
    }

    // 2. الاستماع لحدث إرسال النموذج
    const form = document.getElementById('application-form');
    
    if(form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault(); // منع تحديث الصفحة الافتراضي
            
            // 3. جمع البيانات من حقول الإدخال
            const appData = {
                id: Date.now(), // إنشاء رقم تعريفي فريد للطلب بناءً على الوقت
                job: jobTitle || 'وظيفة غير محددة',
                name: document.getElementById('applicant_name').value,
                email: document.getElementById('applicant_email').value,
                experience: document.getElementById('applicant_experience').value,
                message: document.getElementById('applicant_message').value,
                status: 'pending' // حالة الطلب الافتراضية: قيد الانتظار
            };
            
            // 4. حفظ البيانات في التخزين المحلي (LocalStorage) لمحاكاة قاعدة البيانات
            // نجلب الطلبات القديمة إن وجدت، أو ننشئ مصفوفة جديدة
            let applications = JSON.parse(localStorage.getItem('seawork_applications')) || [];
            
            // نضيف الطلب الجديد للمصفوفة
            applications.push(appData);
            
            // نحفظ المصفوفة المحدثة
            localStorage.setItem('seawork_applications', JSON.stringify(applications));
            
            // 5. إخفاء النموذج وإظهار رسالة النجاح
            form.style.display = 'none';
            document.getElementById('submit-success').style.display = 'block';
        });
    }
});

/* =========================================================
   المنطق التفاعلي: خريطة الإنجازات، بلورال الذكي والاختبارات
   ========================================================= */

// 1. إدارة النوافذ التفاعلية (Modals)
function openProfileMapModal() {
    const modal = document.getElementById('seaworkProfileMapModal');
    if (modal) modal.style.display = 'flex';
}

function closeProfileMapModal() {
    const modal = document.getElementById('seaworkProfileMapModal');
    if (modal) modal.style.display = 'none';
}

function openAvatarPicker() {
    const modal = document.getElementById('avatarPickerModal');
    if (modal) modal.style.display = 'flex';
}

function closeAvatarPicker() {
    const modal = document.getElementById('avatarPickerModal');
    if (modal) modal.style.display = 'none';
}

// 2. تغيير صورة الملف الشخصي عبر AJAX
function updateAvatarElements(newUrl) {
    const ids = ['sidebarProfileAvatar', 'navHeaderAvatarImg', 'mapModalAvatarImg'];
    ids.forEach(id => {
        const img = document.getElementById(id);
        if (img) img.src = newUrl;
    });
}

function selectPresetAvatar(url) {
    const formData = new FormData();
    formData.append('action', 'update_avatar');
    formData.append('preset_avatar', url);

    fetch('/update_profile.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            updateAvatarElements(data.avatar_url);
            closeAvatarPicker();
            alert(data.message);
        } else {
            alert(data.message || 'حدث خطأ أثناء حفظ الصورة');
        }
    })
    .catch(() => {
        updateAvatarElements(url);
        closeAvatarPicker();
    });
}

function submitAvatarFile(input) {
    if (!input.files || !input.files[0]) return;

    const formData = new FormData();
    formData.append('action', 'update_avatar');
    formData.append('avatar_file', input.files[0]);

    fetch('/update_profile.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            updateAvatarElements(data.avatar_url);
            closeAvatarPicker();
            alert(data.message);
        } else {
            alert(data.message || 'تعذر رفع الصورة');
        }
    })
    .catch(err => {
        alert('حدث خطأ في الشبكة أو رفع الملف');
    });
}

// 3. محرك ماكنة مساعد التوظيف بالذكاء الاصطناعي (بلورال الذكي)
function askPlural(question) {
    const chatBox = document.getElementById('pluralChatBox');
    if (!chatBox) return;

    // إضافة سؤال المستخدم
    const userMsgDiv = document.createElement('div');
    userMsgDiv.className = 'plural-msg user';
    userMsgDiv.innerHTML = `<div class="msg-icon">👤</div><div class="msg-text">${escapeHtml(question)}</div>`;
    chatBox.appendChild(userMsgDiv);

    chatBox.scrollTop = chatBox.scrollHeight;

    // توليد رد بلورال الذكي
    generatePluralResponse(question);
}

function handlePluralSubmit(e) {
    e.preventDefault();
    const input = document.getElementById('pluralInput');
    if (!input || !input.value.trim()) return;

    const q = input.value.trim();
    input.value = '';
    askPlural(q);
}

function generatePluralResponse(q) {
    const chatBox = document.getElementById('pluralChatBox');
    if (!chatBox) return;

    // 1. التحقق أولاً من وجود اتصال فعّال بالإنترنت
    if (typeof navigator !== 'undefined' && 'onLine' in navigator && !navigator.onLine) {
        const offlineMsgDiv = document.createElement('div');
        offlineMsgDiv.className = 'plural-msg ai offline-warning';
        offlineMsgDiv.innerHTML = `<div class="msg-icon">⚠️</div><div class="msg-text" style="border: 1px solid #f39c12; background: rgba(243, 156, 18, 0.15); color: #f39c12; padding: 12px; border-radius: 12px;">⚠️ يرجى الاتصال بالإنترنت لإتمام البحث المباشر واقتباس المعلومات المحدثة لإجابة سؤالك بشكل دقيق ملم.</div>`;
        chatBox.appendChild(offlineMsgDiv);
        chatBox.scrollTop = chatBox.scrollHeight;
        return;
    }

    // 2. إشارة الكتابة والبحث الجاري
    const typingDiv = document.createElement('div');
    typingDiv.className = 'plural-msg ai typing-msg';
    typingDiv.innerHTML = `<div class="msg-icon">🤖</div><div class="msg-text">جاري البحث والاقتباس وتوليد الإجابة... ⚡</div>`;
    chatBox.appendChild(typingDiv);
    chatBox.scrollTop = chatBox.scrollHeight;

    // 3. استدعاء محرك البحث والاقتباس plural_api.php
    fetch('/plural_api.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({ question: q })
    })
    .then(res => {
        if (!res.ok) {
            throw new Error('Network error');
        }
        return res.json();
    })
    .then(data => {
        if (typingDiv.parentNode) {
            chatBox.removeChild(typingDiv);
        }
        
        let answer = data.answer || 'تعذر جلب الإجابة حالياً، يرجى المحاولة مرة أخرى.';
        
        const aiMsgDiv = document.createElement('div');
        aiMsgDiv.className = 'plural-msg ai';
        aiMsgDiv.innerHTML = `<div class="msg-icon">🤖</div><div class="msg-text">${answer}</div>`;
        chatBox.appendChild(aiMsgDiv);
        chatBox.scrollTop = chatBox.scrollHeight;
    })
    .catch(err => {
        if (typingDiv.parentNode) {
            chatBox.removeChild(typingDiv);
        }
        
        const errorMsgDiv = document.createElement('div');
        errorMsgDiv.className = 'plural-msg ai offline-warning';
        errorMsgDiv.innerHTML = `<div class="msg-icon">⚠️</div><div class="msg-text" style="border: 1px solid #e74c3c; background: rgba(231, 76, 60, 0.15); color: #ff6b6b; padding: 12px; border-radius: 12px;">⚠️ يرجى الاتصال بالإنترنت لإتمام البحث المباشر واقتباس المعلومات المحدثة لإجابة سؤالك.</div>`;
        chatBox.appendChild(errorMsgDiv);
        chatBox.scrollTop = chatBox.scrollHeight;
    });
}

function escapeHtml(str) {
    return str.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
}

// 4. محرك الاختبارات العملية والتقنية والإدارية (tests.php Engine)
const PRACTICAL_TESTS = {
    web_dev: {
        title: "اختبار تطوير الويب الشامل (Full-Stack)",
        category: "البرمجة والتطوير",
        questions: [
            {
                q: "في معمارية REST API، أي من أفعال HTTP يُستخدم لتحديث عنصر قائم بالكامل؟",
                options: ["GET", "POST", "PUT", "DELETE"],
                ans: 2
            },
            {
                q: "ما هي الوظيفة الرئيسية لـ CSS Flexbox و Grid؟",
                options: ["إدارة قواعد البيانات", "تنسيق وبناء التخطيطات التفاعلية الاستجابية", "معالجة الطلبات في السيرفر", "تشفير كلمات المرور"],
                ans: 1
            },
            {
                q: "في PHP، ما هي الدالة المستخدمة للحماية من هجمات XSS عند طباعة مدخلات المستخدم؟",
                options: ["md5()", "htmlspecialchars()", "strip_tags()", "json_encode()"],
                ans: 1
            },
            {
                q: "أي مما يلي يُستخدم للحفاظ على جلسة المستخدم والتأكد من هويته عبر الصفحات؟",
                options: ["Cookies & Sessions", "CSS Selectors", "HTML Tags", "SQL Queries"],
                ans: 0
            }
        ]
    },
    cyber_sec: {
        title: "اختبار الأمن السيبراني وحماية البيانات",
        category: "البرمجة وتقنية المعلومات",
        questions: [
            {
                q: "ما هو الهجوم الذي يتم فيه استغلال مدخلات الاستعلام في قاعدة البيانات لسرقة البيانات؟",
                options: ["Cross-Site Scripting (XSS)", "SQL Injection (SQLi)", "DDoS Attack", "Man-in-the-Middle"],
                ans: 1
            },
            {
                q: "ما الغرض الرئيسي من استخدام بروتوكول HTTPS بدلاً من HTTP؟",
                options: ["تسريع التحميل", "تشفير البيانات المنقولة بين العميل والسيرفر عبر SSL/TLS", "زيادة حجم الملفات", "عرض الصور بدقة أعلى"],
                ans: 1
            },
            {
                q: "ماذا تعني المصادقة الثنائية (2FA)؟",
                options: ["استخدام كلمتي مرور", "التحقق بطلب عنصرين مثل كلمة المرور ورمز هاتف", "تأكيد الحساب مرتين بالبريد", "إنشاء حسابين"],
                ans: 1
            }
        ]
    },
    python_ai: {
        title: "اختبار البرمجة بلغة بايثون والذكاء الاصطناعي",
        category: "البرمجة والذكاء الاصطناعي",
        questions: [
            {
                q: "ما هي المكتبة الأشهر في بايثون لمعالجة وتحليل مصفوفات البيانات الضخمة؟",
                options: ["Pandas & NumPy", "Django", "Flask", "Tkinter"],
                ans: 0
            },
            {
                q: "في تعلم الآلة (Machine Learning)، ما المقصود بالـ Supervised Learning؟",
                options: ["التعلم بدون بيانات مدربة", "التعلم باستخدام بيانات مسبقة التبويب (Labeled Data)", "التعلم القائم على العشوائية", "لا شيء مما سبق"],
                ans: 1
            }
        ]
    },
    networking: {
        title: "اختبار إدارة الشبكات والحوسبة السحابية",
        category: "التقنية والشبكات",
        questions: [
            {
                q: "ما هو البرتوكول المسؤول عن تحويل أسماء النطاقات (مثل google.com) إلى عناوين IP؟",
                options: ["DHCP", "DNS", "FTP", "SMTP"],
                ans: 1
            },
            {
                q: "ما المقصود بـ CIDR /24 في عنوان IPv4؟",
                options: ["قناع الشبكة 255.255.255.0", "قناع الشبكة 255.255.0.0", "عدد الأجهزة 24", "سرعة التوصيل"],
                ans: 0
            }
        ]
    },
    database: {
        title: "اختبار إدارة قواعد البيانات MySQL/SQL",
        category: "التقنية والبيانات",
        questions: [
            {
                q: "ما هي الخاصية التي تضمن أن جميع العمليات تكتمل بنجاح أو تُلغى بالكامل (ACID Properties)؟",
                options: ["Atomicity (الذرية)", "Consistency", "Isolation", "Durability"],
                ans: 0
            },
            {
                q: "ما فائدة إنشاء الفهارس (Indexes) على أعمدة البحث في الجدول؟",
                options: ["تسريع استعلامات البحث بشكل كبير", "زيادة المساحة", "تشفير الأعمدة", "حذف البيانات التلقائي"],
                ans: 0
            }
        ]
    },
    project_mgmt: {
        title: "اختبار إدارة المشاريع الاحترافية (PMP & Agile)",
        category: "المجالات الإدارية",
        questions: [
            {
                q: "ما هو مفهوم المسار الحرِج (Critical Path) في مشروع؟",
                options: ["أقصر مسار للمشروع", "أطول مسار للمهام يحدد الحد الأدنى لإنجاز المشروع ككل", "المسار الأقل تكلفة", "قائمة المخاطر"],
                ans: 1
            },
            {
                q: "في منهجية Scrum، كم تبلغ المدة الموصى بها للدورة التكرارية (Sprint) عادةً؟",
                options: ["يوم واحد", "من أسبوع إلى 4 أسابيع", "6 أشهر", "سنة كاملة"],
                ans: 1
            }
        ]
    },
    hr_mgmt: {
        title: "اختبار إدارة الموارد البشرية (HR Management)",
        category: "المجالات الإدارية",
        questions: [
            {
                q: "ما هي الخطوة الأولى الرئيسية في عملية التوظيف واستقطاب المواهب؟",
                options: ["إجراء المقابلة النهائية", "تحليل الوظيفة وتحديد الوصف الوظيفي (Job Description)", "توقيع العقد", "تدريب الموظف"],
                ans: 1
            },
            {
                q: "ما الهدف الأساسي من تقييم الأداء الدوري (KPIs) للموظفين؟",
                options: ["إنهاء الخدمة", "قياس وتطوير الكفاءات وتحديد الاحتياجات التدريبية والمكافآت", "تقليل الرواتب", "زيادة ساعات العمل"],
                ans: 1
            }
        ]
    },
    digital_mkt: {
        title: "اختبار التسويق الرقمي وتحليل الحملات",
        category: "المجالات الإدارية والتجارية",
        questions: [
            {
                q: "ماذا يرمز اختصار ROI في الحملات التسويقية؟",
                options: ["Return on Investment (العائد على الاستثمار)", "Rate of Interest", "Risk of Inflation", "Range of Input"],
                ans: 0
            },
            {
                q: "ما المقصود بـ CTR في تحليلات الإعلانات؟",
                options: ["نسبة النقر إلى الظهور (Click-Through Rate)", "معدل الإلغاء", "تكلفة النقرة", "عدد المشاركات"],
                ans: 0
            }
        ]
    }
};

let currentTestState = {
    key: null,
    title: '',
    category: '',
    questions: [],
    currentIndex: 0,
    answers: [],
    selectedOption: null
};

function filterTests(category, btn) {
    const tabs = document.querySelectorAll('.cat-tab');
    tabs.forEach(t => t.classList.remove('active'));
    btn.classList.add('active');

    const cards = document.querySelectorAll('.test-card');
    cards.forEach(card => {
        if (category === 'all' || card.dataset.category === category) {
            card.style.display = 'flex';
        } else {
            card.style.display = 'none';
        }
    });
}

function startPracticalTest(testKey) {
    const testData = PRACTICAL_TESTS[testKey];
    if (!testData) return;

    currentTestState = {
        key: testKey,
        title: testData.title,
        category: testData.category,
        questions: testData.questions,
        currentIndex: 0,
        answers: [],
        selectedOption: null
    };

    document.getElementById('quizCategoryBadge').innerText = testData.category;
    document.getElementById('quizTitle').innerText = testData.title;

    renderCurrentQuestion();

    const modal = document.getElementById('testExecutionModal');
    if (modal) modal.style.display = 'flex';
}

function closeTestExecutionModal() {
    const modal = document.getElementById('testExecutionModal');
    if (modal) modal.style.display = 'none';
}

function renderCurrentQuestion() {
    const qObj = currentTestState.questions[currentTestState.currentIndex];
    const total = currentTestState.questions.length;
    const curr = currentTestState.currentIndex + 1;

    document.getElementById('quizCounterText').innerText = `سؤال ${curr} من ${total}`;
    document.getElementById('quizProgressBarFill').style.width = `${(curr / total) * 100}%`;

    document.getElementById('quizQuestionText').innerText = qObj.q;

    const list = document.getElementById('quizOptionsList');
    list.innerHTML = '';
    currentTestState.selectedOption = null;

    qObj.options.forEach((optText, idx) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'quiz-option-btn';
        btn.innerText = `${idx + 1}. ${optText}`;
        btn.onclick = function() {
            document.querySelectorAll('.quiz-option-btn').forEach(b => b.classList.remove('selected'));
            btn.classList.add('selected');
            currentTestState.selectedOption = idx;
        };
        list.appendChild(btn);
    });

    const nextBtn = document.getElementById('quizNextBtn');
    if (curr === total) {
        nextBtn.innerHTML = `<span>إنهاء الاختبار وحساب النتيجة</span> <span>🏆</span>`;
    } else {
        nextBtn.innerHTML = `<span>السؤال التالي</span> <span>⬅️</span>`;
    }
}

function submitCurrentAnswer() {
    if (currentTestState.selectedOption === null) {
        alert('الرجاء اختيار أحد الإجابات أولاً للترقي للسؤال التالي!');
        return;
    }

    currentTestState.answers.push(currentTestState.selectedOption);

    if (currentTestState.currentIndex + 1 < currentTestState.questions.length) {
        currentTestState.currentIndex++;
        renderCurrentQuestion();
    } else {
        closeTestExecutionModal();
        evaluateAndShowResults();
    }
}

function evaluateAndShowResults() {
    let score = 0;
    const total = currentTestState.questions.length;

    currentTestState.questions.forEach((q, idx) => {
        if (currentTestState.answers[idx] === q.ans) {
            score++;
        }
    });

    const percentage = Math.round((score / total) * 100);

    let level = "متقدم";
    let badge = "وسام المهارة";

    if (percentage >= 90) {
        level = "مستوى خبير ممتاز (Expert)";
        badge = "🥇 وسام التميز الفائق";
    } else if (percentage >= 70) {
        level = "مستوى محترف (Professional)";
        badge = "⭐ وسام المطور المحترف";
    } else if (percentage >= 50) {
        level = "مستوى متوسط (Intermediate)";
        badge = "🎓 وسام الاستحقاق المهني";
    } else {
        level = "مستوى مبتدئ (Beginner)";
        badge = "🌱 وسام المشاركة والمحاولة";
    }

    // تعبئة بيانات النتيجة المبهرجة
    document.getElementById('resultTestTitleName').innerText = currentTestState.title;
    document.getElementById('masteryPercentVal').innerText = `${percentage}%`;
    document.getElementById('masteryLevelText').innerText = level;
    document.getElementById('masteryBadgeText').innerText = badge;
    document.getElementById('masteryScoreText').innerText = `${score} من ${total} أسئلة صحيحة`;

    // تحريك الدائرة SVG
    const circle = document.getElementById('masteryProgressCircle');
    if (circle) {
        const radius = circle.r.baseVal.value;
        const circumference = 2 * Math.PI * radius;
        const offset = circumference - (percentage / 100) * circumference;
        circle.style.strokeDasharray = `${circumference} ${circumference}`;
        circle.style.strokeDashoffset = offset;
    }

    // إرسال AJAX لحفظ النتيجة في الملف الشخصي
    const formData = new FormData();
    formData.append('action', 'save_test');
    formData.append('test_title', currentTestState.title);
    formData.append('category', currentTestState.category);
    formData.append('score', score);
    formData.append('total', total);
    formData.append('percentage', percentage);
    formData.append('level', level);
    formData.append('badge', badge);

    fetch('/update_profile.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            appendTestToInteractiveMap(data.new_test);
        }
    })
    .catch(() => {
        // fallback محلي
        appendTestToInteractiveMap({
            title: currentTestState.title,
            category: currentTestState.category,
            percentage: percentage,
            level: level,
            badge: badge,
            date: 'الآن'
        });
    });

    const resultModal = document.getElementById('testResultModal');
    if (resultModal) resultModal.style.display = 'flex';
}

function closeTestResultModal() {
    const modal = document.getElementById('testResultModal');
    if (modal) modal.style.display = 'none';
}

function appendTestToInteractiveMap(testItem) {
    const grid = document.getElementById('mapSkillsDisplayGrid');
    if (!grid) return;

    // إزالة الحالة الفارغة إن وجدت
    const emptyState = grid.querySelector('.empty-map-state');
    if (emptyState) {
        grid.removeChild(emptyState);
    }

    const card = document.createElement('div');
    card.className = 'skill-achievement-card';
    card.innerHTML = `
        <div class="skill-card-badge">${escapeHtml(testItem.badge || 'وسام الإتقان')}</div>
        <h4 class="skill-card-title">${escapeHtml(testItem.title || 'اختبار عملي')}</h4>
        <div class="skill-card-category">${escapeHtml(testItem.category || 'عام')}</div>
        <div class="skill-card-score-wrap">
            <div class="skill-score-percent">${testItem.percentage}%</div>
            <div class="skill-level-tag">${escapeHtml(testItem.level || 'محترف')}</div>
        </div>
        <div class="skill-bar-container">
            <div class="skill-bar-fill" style="width: ${testItem.percentage}%;"></div>
        </div>
        <div class="skill-date">${escapeHtml(testItem.date || '')}</div>
    `;

    grid.prepend(card);

    const testCountText = document.getElementById('mapTestCountText');
    if (testCountText) {
        const cardsCount = grid.querySelectorAll('.skill-achievement-card').length;
        testCountText.innerText = `تم إكمال ${cardsCount} اختبارات مهارية`;
    }
}

