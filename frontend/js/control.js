// استرجاع المحتويات المخزنة أو إنشاء كائن فارغ لكل الصفحات
let allPagesContent = JSON.parse(localStorage.getItem('seawork_all_pages')) || {
    home: [],
    employers: [],
    admin: []
};

// تبديل حقول الإدخال بناءً على النوع (نص أو رابط)
function toggleInputFields() {
    const type = document.getElementById('content-type').value;
    if (type === 'text') {
        document.getElementById('text-input-group').style.display = 'block';
        document.getElementById('url-input-group').style.display = 'none';
    } else {
        document.getElementById('text-input-group').style.display = 'none';
        document.getElementById('url-input-group').style.display = 'block';
    }
}

// تغيير الصفحة المعروضة فوراً عند اختيارها من القائمة
function changeTargetPage() {
    renderPage();
}

// رسم عناصر الصفحة الحالية
function renderPage() {
    const selectedPage = document.getElementById('target-page').value;
    const container = document.getElementById('dynamic-content-area');
    const pageTitleMap = {
        home: 'الرئيسية',
        employers: 'أصحاب العمل',
        admin: 'لوحة التحكم'
    };
    
    document.getElementById('current-page-title').innerText = `🌐 محتوى صفحة: ${pageTitleMap[selectedPage]}`;
    container.innerHTML = '';

    const pageContent = allPagesContent[selectedPage] || [];

    if (pageContent.length === 0) {
        container.innerHTML = '<p style="text-align:center; color:#888;">هذه الصفحة فارغة حالياً. أضف محتوى جديداً!</p>';
        return;
    }

    pageContent.forEach((block, index) => {
        let html = `<div class="content-block">`;
        html += `<button class="delete-block" onclick="deleteBlock(${index})">حذف ❌</button>`;
        
        if (block.type === 'text') {
            html += `<p>${block.data}</p>`;
        } else if (block.type === 'image') {
            html += `<img src="${block.data}" alt="صورة مضافة">`;
        } else if (block.type === 'video') {
            html += `<iframe src="${block.data}" allowfullscreen></iframe>`;
        }
        
        html += `</div>`;
        container.innerHTML += html;
    });
}

// إضافة محتوى للصفحة المحددة
function addContent() {
    const selectedPage = document.getElementById('target-page').value;
    const type = document.getElementById('content-type').value;
    let data = '';

    if (type === 'text') {
        data = document.getElementById('text-content').value;
        if (!data.trim()) return alert('الرجاء كتابة نص صالح!');
    } else {
        data = document.getElementById('url-content').value;
        if (!data.trim()) return alert('الرجاء إدخال الرابط!');
    }

    if (!allPagesContent[selectedPage]) {
        allPagesContent[selectedPage] = [];
    }

    allPagesContent[selectedPage].push({ type: type, data: data });
    localStorage.setItem('seawork_all_pages', JSON.stringify(allPagesContent));
    
    // تفريغ الحقول وإعادة العرض
    document.getElementById('text-content').value = '';
    document.getElementById('url-content').value = '';
    renderPage();
}

// حذف عنصر من الصفحة الحالية
function deleteBlock(index) {
    if (confirm('هل تريد حذف هذا العنصر؟')) {
        const selectedPage = document.getElementById('target-page').value;
        allPagesContent[selectedPage].splice(index, 1);
        localStorage.setItem('seawork_all_pages', JSON.stringify(allPagesContent));
        renderPage();
    }
}

// مسح محتوى الصفحة الحالية بالكامل
function clearAllContent() {
    if (confirm('هل أنت متأكد من مسح محتوى هذه الصفحة نهائياً؟')) {
        const selectedPage = document.getElementById('target-page').value;
        allPagesContent[selectedPage] = [];
        localStorage.setItem('seawork_all_pages', JSON.stringify(allPagesContent));
        renderPage();
    }
}

// تشغيل النظام عند تحميل الصفحة
window.onload = function() {
    renderPage();
};
