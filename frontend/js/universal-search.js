/**
 * SEAWORK UNIVERSAL & IN-PAGE SEARCH ENGINE
 * محرك البحث الشامل والبحث الفوري داخل الصفحة
 * يبحث في كل مكان داخل الصفحة والمنصة عدا لوحة تحكم المدير
 */

(function() {
    'use strict';

    let inPageMatches = [];
    let currentMatchIndex = 0;
    let searchDebounceTimer = null;
    let liveDropdown = null;
    let searchPill = null;

    document.addEventListener('DOMContentLoaded', initUniversalSearch);

    function initUniversalSearch() {
        const searchBox = document.querySelector('.search-box');
        if (!searchBox) return;

        const input = searchBox.querySelector('input[name="search"], input[type="text"]');
        const btn = searchBox.querySelector('button');
        if (!input) return;

        // منع إرسال النموذج التلقائي عند وجود نتائج بالصفحة
        searchBox.addEventListener('submit', function(e) {
            const query = input.value.trim();
            if (query !== '') {
                e.preventDefault();
                executeFullSearch(query);
            }
        });

        // زر البحث 🔍
        if (btn) {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const query = input.value.trim();
                executeFullSearch(query);
            });
        }

        // الاستماع للكتابة لفتح القائمة المنسدلة الذكية والبحث الحي
        input.addEventListener('input', function() {
            const q = this.value.trim();
            clearTimeout(searchDebounceTimer);

            if (q.length === 0) {
                clearInPageHighlights();
                hideLiveDropdown();
                hideSearchPill();
                return;
            }

            searchDebounceTimer = setTimeout(function() {
                fetchLiveSuggestions(q, input);
            }, 250);
        });

        // إغلاق القائمة المنسدلة عند النقر خارجها
        document.addEventListener('click', function(e) {
            if (liveDropdown && !searchBox.contains(e.target) && !liveDropdown.contains(e.target)) {
                hideLiveDropdown();
            }
        });

        // دعم زر Esc لإغلاق البحث والمطابقات
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                hideLiveDropdown();
                clearInPageHighlights();
                hideSearchPill();
            }
        });
    }

    /**
     * تنفيذ البحث الكامل:
     * 1. البحث والتلوين والتمرير داخل الصفحة الحالية
     * 2. جلب النتائج من قاعدة بيانات الموقع وإظهارها في القائمة السريعة
     */
    function executeFullSearch(query) {
        if (!query) return;

        // أولاً: البحث داخل الصفحة الحالية
        const foundOnPage = searchAndHighlightInPage(query);

        if (foundOnPage > 0) {
            // الانتقال إلى أول نتيجة أو النتيجة التالية
            showSearchPill(foundOnPage);
            jumpToMatch(currentMatchIndex);
        } else {
            // لا توجد نتائج داخل الصفحة الحالية، فتح القائمة المنسدلة فوراً
            const input = document.querySelector('.search-box input');
            if (input) fetchLiveSuggestions(query, input, true);
        }
    }

    /**
     * البحث وتظليل الكلمات داخل الصفحة الحالية
     */
    function searchAndHighlightInPage(query) {
        clearInPageHighlights();
        inPageMatches = [];
        currentMatchIndex = 0;

        if (!query || query.length < 1) return 0;

        const body = document.body;
        const walker = document.createTreeWalker(
            body,
            NodeFilter.SHOW_TEXT,
            {
                acceptNode: function(node) {
                    if (!node.nodeValue.trim()) return NodeFilter.FILTER_REJECT;
                    const parent = node.parentElement;
                    if (!parent) return NodeFilter.FILTER_REJECT;

                    // استبعاد الهيدر، أشرطة التنقل، السكربتات، ولوحة تحكم المدير
                    const tag = parent.tagName.toLowerCase();
                    if (['script', 'style', 'noscript', 'textarea', 'input', 'select'].includes(tag)) {
                        return NodeFilter.FILTER_REJECT;
                    }
                    if (parent.closest('.site-header') || parent.closest('.seawork-mobile-bottom-nav') || parent.closest('.manager-wrap') || parent.closest('#seaworkLiveSearchDropdown') || parent.closest('#seaworkInPageSearchPill')) {
                        return NodeFilter.FILTER_REJECT;
                    }
                    return NodeFilter.FILTER_ACCEPT;
                }
            },
            false
        );

        const nodesToReplace = [];
        let currentNode;
        const regex = new RegExp('(' + escapeRegExp(query) + ')', 'gi');

        while ((currentNode = walker.nextNode())) {
            if (regex.test(currentNode.nodeValue)) {
                nodesToReplace.push(currentNode);
            }
        }

        nodesToReplace.forEach(function(node) {
            const span = document.createElement('span');
            span.innerHTML = node.nodeValue.replace(regex, '<mark class="seawork-search-highlight">$1</mark>');
            node.parentNode.replaceChild(span, node);
        });

        // جمع كل عناصر التظليل في الصفحة
        inPageMatches = Array.from(document.querySelectorAll('mark.seawork-search-highlight'));
        return inPageMatches.length;
    }

    function jumpToMatch(index) {
        if (!inPageMatches.length) return;
        if (index >= inPageMatches.length) index = 0;
        if (index < 0) index = inPageMatches.length - 1;

        currentMatchIndex = index;

        inPageMatches.forEach(function(el) {
            el.classList.remove('active-match');
        });

        const activeEl = inPageMatches[currentMatchIndex];
        activeEl.classList.add('active-match');

        activeEl.scrollIntoView({
            behavior: 'smooth',
            block: 'center'
        });

        updateSearchPillCount();
    }

    window.navigateInPageMatch = function(direction) {
        jumpToMatch(currentMatchIndex + direction);
    };

    window.clearInPageSearch = function() {
        clearInPageHighlights();
        hideSearchPill();
        hideLiveDropdown();
        const input = document.querySelector('.search-box input');
        if (input) input.value = '';
    };

    function clearInPageHighlights() {
        const highlights = document.querySelectorAll('mark.seawork-search-highlight');
        highlights.forEach(function(mark) {
            const parent = mark.parentNode;
            parent.replaceChild(document.createTextNode(mark.textContent), mark);
            parent.normalize();
        });
        inPageMatches = [];
        currentMatchIndex = 0;
    }

    /**
     * شريط التحكم العائم بنتائج الصفحة الحالية
     */
    function showSearchPill(total) {
        if (!searchPill) {
            searchPill = document.createElement('div');
            searchPill.id = 'seaworkInPageSearchPill';
            searchPill.className = 'seawork-inpage-pill';
            document.body.appendChild(searchPill);
        }

        searchPill.innerHTML = `
            <div class="pill-content">
                <span class="pill-title">🔍 تم العثور على <b>${total}</b> في هذه الصفحة</span>
                <span class="pill-counter" id="pillCounterText">${currentMatchIndex + 1} من ${total}</span>
                <div class="pill-actions">
                    <button type="button" onclick="navigateInPageMatch(-1)" title="السابق">▲</button>
                    <button type="button" onclick="navigateInPageMatch(1)" title="التالي">▼</button>
                    <button type="button" onclick="clearInPageSearch()" title="إغلاق ومسح">✕</button>
                </div>
            </div>
        `;
        searchPill.style.display = 'block';
    }

    function updateSearchPillCount() {
        const counter = document.getElementById('pillCounterText');
        if (counter && inPageMatches.length) {
            counter.textContent = `${currentMatchIndex + 1} من ${inPageMatches.length}`;
        }
    }

    function hideSearchPill() {
        if (searchPill) searchPill.style.display = 'none';
    }

    /**
     * جلب الاقتراحات والنتائج الشاملة من API
     */
    function fetchLiveSuggestions(query, inputElement, autoFocus) {
        if (!query) return;

        fetch('/universal_search_api.php?q=' + encodeURIComponent(query))
            .then(res => res.json())
            .then(data => {
                if (!data || !data.success) return;
                renderLiveDropdown(data, inputElement, query);
            })
            .catch(err => console.error('Universal Search Error:', err));
    }

    /**
     * رسم القائمة المنسدلة الذكية تحت مربع البحث
     */
    function renderLiveDropdown(data, inputElement, query) {
        if (!liveDropdown) {
            liveDropdown = document.createElement('div');
            liveDropdown.id = 'seaworkLiveSearchDropdown';
            liveDropdown.className = 'seawork-live-dropdown';
            document.body.appendChild(liveDropdown);
        }

        // تموضع القائمة تماماً تحت مربع البحث
        const rect = inputElement.getBoundingClientRect();
        liveDropdown.style.top = (window.scrollY + rect.bottom + 6) + 'px';
        liveDropdown.style.left = Math.max(10, (window.scrollX + rect.left - 50)) + 'px';
        liveDropdown.style.width = Math.min(window.innerWidth - 20, Math.max(340, rect.width + 120)) + 'px';

        const res = data.results || {};
        let html = '';

        if (data.total === 0) {
            html = `
                <div class="search-empty-msg">
                    <span>📭</span>
                    <div>لم يتم العثور على نتائج تطابق <b>"${escapeHtml(query)}"</b></div>
                    <small>جرب البحث بكلمة أخرى مثل: محاسب، مبرمج، صنعاء، وظائف...</small>
                </div>
            `;
        } else {
            html += `<div class="search-dropdown-header">نتائج البحث الشامل (${data.total} نتيجة):</div>`;

            // 1. الوظائف
            if (res.jobs && res.jobs.length) {
                html += `<div class="dropdown-category-title">💼 الوظائف الشاغرة:</div>`;
                res.jobs.forEach(item => {
                    html += `
                        <a href="${item.url}" class="dropdown-search-item">
                            <div class="item-icon">💼</div>
                            <div class="item-details">
                                <div class="item-title">${escapeHtml(item.title)}</div>
                                <div class="item-sub">${escapeHtml(item.subtitle)}</div>
                                ${item.snippet ? `<div class="item-snippet">${escapeHtml(item.snippet)}</div>` : ''}
                            </div>
                            <span class="item-badge">${item.badge}</span>
                        </a>
                    `;
                });
            }

            // 2. مقالات ومنشورات المنتدى
            if (res.posts && res.posts.length) {
                html += `<div class="dropdown-category-title">📝 منشورات منتدى الأعمال:</div>`;
                res.posts.forEach(item => {
                    html += `
                        <a href="${item.url}" class="dropdown-search-item">
                            <div class="item-icon">💬</div>
                            <div class="item-details">
                                <div class="item-title">${escapeHtml(item.title)}</div>
                                <div class="item-sub">${escapeHtml(item.subtitle)}</div>
                                ${item.snippet ? `<div class="item-snippet">${escapeHtml(item.snippet)}</div>` : ''}
                            </div>
                            <span class="item-badge">${item.badge}</span>
                        </a>
                    `;
                });
            }

            // 3. الشركات
            if (res.companies && res.companies.length) {
                html += `<div class="dropdown-category-title">🏢 الشركات والمؤسسات:</div>`;
                res.companies.forEach(item => {
                    html += `
                        <a href="${item.url}" class="dropdown-search-item">
                            <div class="item-icon">🏢</div>
                            <div class="item-details">
                                <div class="item-title">${escapeHtml(item.title)}</div>
                                <div class="item-sub">${escapeHtml(item.subtitle)}</div>
                            </div>
                            <span class="item-badge">${item.badge}</span>
                        </a>
                    `;
                });
            }

            // 4. صفحات وأقسام الموقع
            if (res.pages && res.pages.length) {
                html += `<div class="dropdown-category-title">📄 صفحات وأقسام المنصة:</div>`;
                res.pages.forEach(item => {
                    html += `
                        <a href="${item.url}" class="dropdown-search-item">
                            <div class="item-icon">🌐</div>
                            <div class="item-details">
                                <div class="item-title">${escapeHtml(item.title)}</div>
                                <div class="item-sub">${escapeHtml(item.snippet)}</div>
                            </div>
                            <span class="item-badge">${item.badge}</span>
                        </a>
                    `;
                });
            }
        }

        liveDropdown.innerHTML = html;
        liveDropdown.style.display = 'block';
    }

    function hideLiveDropdown() {
        if (liveDropdown) liveDropdown.style.display = 'none';
    }

    function escapeRegExp(string) {
        return string.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.innerText = text;
        return div.innerHTML;
    }

})();
