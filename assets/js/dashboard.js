(function () {
    'use strict';

    var DATA = window.DASHBOARD_DATA || {};
    var COLORS = ['#371F35', '#F7A41A', '#16a34a', '#dc2626', '#7a5cf0', '#19a3a3', '#e0668a'];
    var charts = [];

    function themeColors() {
        var dark = document.documentElement.classList.contains('dark');
        return {
            card:  dark ? '#111827' : '#ffffff',
            text:  dark ? '#f3f4f6' : '#111827',
            muted: dark ? '#9ca3af' : '#6b7280',
            grid:  dark ? '#374151' : '#e5e7eb',
        };
    }

    function buildChart(canvasId, type, labels, values, colors, theme) {
        var el = document.getElementById(canvasId);
        if (!el || !window.Chart) return;
        charts.push(new Chart(el.getContext('2d'), {
            type: type,
            data: {
                labels: labels,
                datasets: [{
                    data: values,
                    backgroundColor: colors,
                    borderWidth: type === 'bar' ? 0 : 2,
                    borderColor: theme.card,
                    borderRadius: type === 'bar' ? 6 : 0,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: {
                        display: type !== 'bar',
                        position: 'bottom',
                        labels: { boxWidth: 14, color: theme.text, font: { family: 'Tajawal' } },
                    },
                },
                scales: type === 'bar' ? {
                    y: { beginAtZero: true, ticks: { precision: 0, color: theme.muted }, grid: { color: theme.grid } },
                    x: { ticks: { color: theme.muted }, grid: { color: theme.grid } },
                } : {},
            },
        }));
    }

    function renderCharts() {
        charts.forEach(function (c) { c.destroy(); });
        charts = [];
        var theme = themeColors();
        buildChart('chartCity', 'bar', DATA.cityLabels || [], DATA.cityCounts || [], [COLORS[0]], theme);
        buildChart('chartSmartphone', 'doughnut', DATA.signalLabels || [], DATA.smartphone || [], [COLORS[2], COLORS[3], COLORS[1]], theme);
        buildChart('chartExperience', 'doughnut', DATA.signalLabels || [], DATA.experience || [], [COLORS[2], COLORS[3], COLORS[1]], theme);
    }

    if (window.Chart && DATA.cityLabels) {
        renderCharts();
    }

    // ---------- الوضع الداكن (Tailwind class) ----------
    var THEME_KEY   = 'dashboard-theme';
    var root        = document.documentElement;
    var themeSwitch = document.getElementById('theme-switch-input');

    function applyTheme(theme) {
        if (theme === 'dark') {
            root.classList.add('dark');
            if (themeSwitch) themeSwitch.checked = true;
        } else {
            root.classList.remove('dark');
            if (themeSwitch) themeSwitch.checked = false;
        }
    }

    var savedTheme = 'light';
    try { savedTheme = localStorage.getItem(THEME_KEY) || 'light'; } catch (e) {}
    applyTheme(savedTheme);

    if (themeSwitch) {
        themeSwitch.addEventListener('change', function () {
            var next = themeSwitch.checked ? 'dark' : 'light';
            try { localStorage.setItem(THEME_KEY, next); } catch (e) {}
            applyTheme(next);
            if (window.Chart) renderCharts();
        });
    }

    // ---------- قائمة المتقدمون المنسدلة ----------
    function setupApplicantsToggle(toggleId, submenuId, chevronId) {
        var btn     = document.getElementById(toggleId);
        var submenu = document.getElementById(submenuId);
        var chevron = document.getElementById(chevronId);
        if (!btn || !submenu) return;
        btn.addEventListener('click', function () {
            var open = !submenu.classList.contains('hidden');
            submenu.classList.toggle('hidden', open);
            if (chevron) chevron.classList.toggle('rotate-180', !open);
        });
    }
    setupApplicantsToggle('applicants-toggle', 'applicants-submenu', 'applicants-chevron');
    setupApplicantsToggle('applicants-toggle-mobile', 'applicants-submenu-mobile', 'applicants-chevron-mobile');
    setupApplicantsToggle('representatives-toggle', 'representatives-submenu', 'representatives-chevron');
    setupApplicantsToggle('representatives-toggle-mobile', 'representatives-submenu-mobile', 'representatives-chevron-mobile');

    // ---------- قائمة المستخدم (أسفل الشريط الجانبي) ----------
    var userMenuBtn      = document.getElementById('user-menu-btn');
    var userMenuDropdown = document.getElementById('user-menu-dropdown');
    var userMenuChevron  = document.getElementById('user-menu-chevron');

    function closeUserMenu() {
        if (!userMenuDropdown) return;
        userMenuDropdown.classList.add('hidden');
        if (userMenuChevron) userMenuChevron.classList.remove('rotate-180');
    }

    if (userMenuBtn && userMenuDropdown) {
        userMenuBtn.addEventListener('click', function (e) {
            e.stopPropagation();
            var isOpen = !userMenuDropdown.classList.contains('hidden');
            if (isOpen) {
                closeUserMenu();
            } else {
                userMenuDropdown.classList.remove('hidden');
                if (userMenuChevron) userMenuChevron.classList.add('rotate-180');
            }
        });
        document.addEventListener('click', function (e) {
            if (!userMenuBtn.contains(e.target)) closeUserMenu();
        });
    }

    // ---------- قائمة الجوال ----------
    var sidebarToggle  = document.getElementById('sidebar-toggle');
    var sidebarClose   = document.getElementById('sidebar-close');
    var sidebarMobile  = document.getElementById('sidebar-mobile');
    var sidebarBackdrop = document.getElementById('sidebar-backdrop');

    function openMobileSidebar() {
        if (!sidebarMobile) return;
        sidebarMobile.classList.remove('translate-x-full');
        if (sidebarBackdrop) sidebarBackdrop.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function closeMobileSidebar() {
        if (!sidebarMobile) return;
        sidebarMobile.classList.add('translate-x-full');
        if (sidebarBackdrop) sidebarBackdrop.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    if (sidebarToggle) sidebarToggle.addEventListener('click', openMobileSidebar);
    if (sidebarClose) sidebarClose.addEventListener('click', closeMobileSidebar);
    if (sidebarBackdrop) sidebarBackdrop.addEventListener('click', closeMobileSidebar);

    // ---------- فلترة وترقيم الجدول والبطاقات ----------
    var citySelect    = document.getElementById('filter-city');
    var sourceSelect  = document.getElementById('filter-source');
    var searchInput   = document.getElementById('filter-search');
    var dateFromInput = document.getElementById('filter-date-from');
    var dateToInput   = document.getElementById('filter-date-to');
    var pageSizeSelect = document.getElementById('page-size');
    // الصفوف/البطاقات القابلة للفلترة معلّمة بالسمات data-filter-table / data-filter-card
    // حتى يعمل نفس المنطق على صفحات المتقدمين و"يريدون العمل" و"لا يريدون العمل".
    var tableRows     = Array.prototype.slice.call(document.querySelectorAll('[data-filter-table] tbody tr'));
    var cardItems     = Array.prototype.slice.call(document.querySelectorAll('[data-filter-card]'));
    var emptyMsg      = document.getElementById('empty-filter-msg');
    var emptyMsgCard  = document.getElementById('empty-filter-msg-cards');
    var exportExcel   = document.getElementById('export-excel');
    var exportPdf     = document.getElementById('export-pdf');
    var paginationInfo = document.getElementById('pagination-info');
    var pageIndicator  = document.getElementById('page-indicator');
    var pagePrevBtn    = document.getElementById('page-prev');
    var pageNextBtn    = document.getElementById('page-next');

    var currentPage   = 1;
    var perPage       = pageSizeSelect ? (parseInt(pageSizeSelect.value, 10) || 0) : 0;
    var totalPagesNow = 1;

    // ---------- زر "تصفية" المنسدل ----------
    var filterToggle = document.getElementById('filter-toggle');
    var filterPanel  = document.getElementById('filter-panel');
    var filterArrow  = document.getElementById('filter-toggle-arrow');

    function closeFilterPanel() {
        if (!filterPanel) return;
        filterPanel.classList.add('hidden');
        if (filterArrow) filterArrow.classList.remove('rotate-180');
    }

    if (filterToggle && filterPanel) {
        filterToggle.addEventListener('click', function (e) {
            e.stopPropagation();
            var willOpen = filterPanel.classList.contains('hidden');
            filterPanel.classList.toggle('hidden', !willOpen);
            if (filterArrow) filterArrow.classList.toggle('rotate-180', willOpen);
        });
        filterPanel.addEventListener('click', function (e) { e.stopPropagation(); });
        document.addEventListener('click', closeFilterPanel);
    }

    function filterItems(items, city, term, dateFrom, dateTo, source) {
        var matched = [];
        items.forEach(function (item) {
            var matchesCity = !city || item.getAttribute('data-city') === city;
            var matchesSource = !source || (item.getAttribute('data-source') || 'online') === source;
            var matchesTerm = !term || (item.getAttribute('data-search') || '').indexOf(term) !== -1;
            var itemDate    = item.getAttribute('data-date') || '';
            var matchesDate = (!dateFrom || (itemDate && itemDate >= dateFrom))
                           && (!dateTo   || (itemDate && itemDate <= dateTo));
            if (matchesCity && matchesSource && matchesTerm && matchesDate) {
                matched.push(item);
            } else {
                item.style.display = 'none';
            }
        });
        return matched;
    }

    function showRange(matched, start, end) {
        matched.forEach(function (item, idx) {
            item.style.display = (idx >= start && idx < end) ? '' : 'none';
        });
    }

    function updatePaginationUI(totalMatched) {
        totalPagesNow = perPage > 0 ? Math.max(1, Math.ceil(totalMatched / perPage)) : 1;
        if (currentPage > totalPagesNow) currentPage = totalPagesNow;
        if (currentPage < 1) currentPage = 1;

        if (paginationInfo) {
            if (totalMatched === 0) {
                paginationInfo.textContent = 'لا توجد نتائج';
            } else if (perPage <= 0) {
                paginationInfo.textContent = 'عرض كل النتائج — ' + totalMatched + ' سجل';
            } else {
                var start = (currentPage - 1) * perPage + 1;
                var end   = Math.min(currentPage * perPage, totalMatched);
                paginationInfo.textContent = 'عرض ' + start + '–' + end + ' من ' + totalMatched + ' سجل';
            }
        }

        if (pageIndicator) pageIndicator.textContent = currentPage + ' / ' + totalPagesNow;
        if (pagePrevBtn)   pagePrevBtn.disabled = currentPage <= 1;
        if (pageNextBtn)   pageNextBtn.disabled = currentPage >= totalPagesNow;
    }

    function render() {
        var city     = citySelect ? citySelect.value : '';
        var source   = sourceSelect ? sourceSelect.value : '';
        var term     = searchInput ? searchInput.value.trim().toLowerCase() : '';
        var dateFrom = dateFromInput ? dateFromInput.value : '';
        var dateTo   = dateToInput ? dateToInput.value : '';

        var matchedTable = filterItems(tableRows, city, term, dateFrom, dateTo, source);
        var matchedCards = filterItems(cardItems, city, term, dateFrom, dateTo, source);
        var totalMatched = Math.max(matchedTable.length, matchedCards.length);

        updatePaginationUI(totalMatched);

        var start = perPage > 0 ? (currentPage - 1) * perPage : 0;
        var end   = perPage > 0 ? start + perPage : totalMatched;

        showRange(matchedTable, start, end);
        showRange(matchedCards, start, end);

        if (emptyMsg)     emptyMsg.classList.toggle('hidden', !(tableRows.length > 0 && totalMatched === 0));
        if (emptyMsgCard) emptyMsgCard.classList.toggle('hidden', !(cardItems.length > 0 && totalMatched === 0));

        // بناء رابط التصدير مع تمرير فلتري المدينة والمصدر معاً
        var exportQs = [];
        if (city)   exportQs.push('city=' + encodeURIComponent(city));
        if (source) exportQs.push('source=' + encodeURIComponent(source));
        var exportSuffix = exportQs.length ? ('?' + exportQs.join('&')) : '';
        if (exportExcel) exportExcel.href = 'export_excel.php' + exportSuffix;
        if (exportPdf)   exportPdf.href   = 'print_view.php'   + exportSuffix;
    }

    function goToPage(page) {
        currentPage = page;
        render();
        var bar = document.getElementById('pagination-bar');
        if (bar) bar.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    if (citySelect)  citySelect.addEventListener('change', function () { currentPage = 1; render(); });
    if (sourceSelect) sourceSelect.addEventListener('change', function () { currentPage = 1; render(); });
    if (searchInput) searchInput.addEventListener('input', function () { currentPage = 1; render(); });
    if (dateFromInput) dateFromInput.addEventListener('change', function () { currentPage = 1; render(); });
    if (dateToInput)   dateToInput.addEventListener('change', function () { currentPage = 1; render(); });
    if (pageSizeSelect) {
        pageSizeSelect.addEventListener('change', function () {
            perPage = parseInt(pageSizeSelect.value, 10) || 0;
            currentPage = 1;
            render();
        });
    }
    if (pagePrevBtn) pagePrevBtn.addEventListener('click', function () { if (currentPage > 1) goToPage(currentPage - 1); });
    if (pageNextBtn) pageNextBtn.addEventListener('click', function () { if (currentPage < totalPagesNow) goToPage(currentPage + 1); });

    if (citySelect || sourceSelect || searchInput || dateFromInput || dateToInput || pageSizeSelect) render();

    // ---------- نافذة تحديث حالة التواصل (للمدير) ----------
    var statusModal          = document.getElementById('status-modal');
    var statusForm           = document.getElementById('status-form');
    var statusModalId        = document.getElementById('status-modal-id');
    var statusModalName      = document.getElementById('status-modal-name');
    var statusIsContacted    = document.getElementById('status-is-contacted');
    var statusWantsWorkWrap  = document.getElementById('status-wants-work-wrap');
    var statusWantsWorkInput = document.getElementById('status-wants-work');
    var statusCodeWrap       = document.getElementById('status-delegate-code-wrap');
    var statusCodeInput      = document.getElementById('status-delegate-code');
    var statusFormMsg        = document.getElementById('status-form-msg');
    var statusSubmitBtn      = document.getElementById('status-modal-submit');
    var statusCloseBtn       = document.getElementById('status-modal-close');
    var statusCancelBtn      = document.getElementById('status-modal-cancel');
    var statusOpenBtns       = Array.prototype.slice.call(document.querySelectorAll('.js-open-status-modal'));

    function showStatusMsg(text, isError) {
        if (!statusFormMsg) return;
        statusFormMsg.className = 'text-sm font-bold ' + (isError ? 'text-red-600' : 'text-green-600');
        statusFormMsg.textContent = text;
        statusFormMsg.classList.remove('hidden');
    }

    function updateModalVisibility() {
        if (!statusIsContacted) return;
        var contacted = statusIsContacted.value === '1';
        // "هل يريد العمل؟" يظهر فقط عند وجود هذا الحقل في الصفحة وعند اختيار "نعم" للتواصل
        if (statusWantsWorkWrap) statusWantsWorkWrap.classList.toggle('hidden', !contacted);
        var wantsWork = statusWantsWorkInput ? statusWantsWorkInput.value : null;
        var showCode  = contacted && wantsWork === '1';
        if (statusCodeWrap) statusCodeWrap.classList.toggle('hidden', !showCode);
        // إذا أُخفي حقل الكود، امسح قيمته
        if (!showCode && statusCodeInput) statusCodeInput.value = '';
    }

    function openStatusModal(btn) {
        if (!statusModal || !statusForm) return;
        statusModalId.value = btn.getAttribute('data-id') || '';
        statusModalName.textContent = btn.getAttribute('data-name') || '';
        statusIsContacted.value = btn.getAttribute('data-contacted') === '1' ? '1' : '0';
        if (statusWantsWorkInput) {
            statusWantsWorkInput.value = btn.getAttribute('data-wants-work') || '';
        }
        if (statusCodeInput) statusCodeInput.value = btn.getAttribute('data-code') || '';
        updateModalVisibility();
        if (statusFormMsg) { statusFormMsg.classList.add('hidden'); statusFormMsg.textContent = ''; }
        statusSubmitBtn.disabled = false;
        statusSubmitBtn.textContent = 'حفظ';
        statusModal.classList.remove('hidden');
        statusModal.classList.add('flex');
        document.body.classList.add('overflow-hidden');
    }

    function closeStatusModal() {
        if (!statusModal) return;
        statusModal.classList.add('hidden');
        statusModal.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
    }

    statusOpenBtns.forEach(function (btn) {
        btn.addEventListener('click', function () { openStatusModal(btn); });
    });

    if (statusIsContacted)    statusIsContacted.addEventListener('change', updateModalVisibility);
    if (statusWantsWorkInput) statusWantsWorkInput.addEventListener('change', updateModalVisibility);
    if (statusCloseBtn)  statusCloseBtn.addEventListener('click', closeStatusModal);
    if (statusCancelBtn) statusCancelBtn.addEventListener('click', closeStatusModal);
    if (statusModal) {
        statusModal.addEventListener('click', function (e) {
            if (e.target === statusModal) closeStatusModal();
        });
    }

    if (statusForm) {
        statusForm.addEventListener('submit', function (e) {
            e.preventDefault();

            // التحقق من الحقول عند وجود "هل يريد العمل؟" في الصفحة (صفحة المتقدمين)
            if (statusWantsWorkWrap && statusIsContacted && statusIsContacted.value === '1') {
                if (!statusWantsWorkInput || statusWantsWorkInput.value === '') {
                    showStatusMsg('الرجاء تحديد ما إذا كان يريد العمل أم لا', true);
                    return;
                }
                // كود المندوب يُدخَل لاحقاً من صفحة "يريدون العمل"، لذا نطلبه هنا فقط
                // إن كان حقل الكود موجوداً فعلاً في النافذة (توافقاً مع صفحات أخرى).
                if (statusWantsWorkInput.value === '1' && statusCodeWrap && (!statusCodeInput || statusCodeInput.value.trim() === '')) {
                    showStatusMsg('كود المندوب مطلوب عند اختيار "يريد العمل"', true);
                    return;
                }
            }

            statusSubmitBtn.disabled = true;
            statusSubmitBtn.textContent = 'جارٍ الحفظ...';

            fetch('update_applicant_status.php', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(statusForm),
            })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data.success) {
                    showStatusMsg(data.message || 'تم الحفظ بنجاح', false);
                    setTimeout(function () { window.location.reload(); }, 800);
                } else {
                    showStatusMsg(data.message || 'تعذّر الحفظ، حاول مجدداً', true);
                    statusSubmitBtn.disabled = false;
                    statusSubmitBtn.textContent = 'حفظ';
                }
            })
            .catch(function () {
                showStatusMsg('تعذّر الاتصال بالخادم', true);
                statusSubmitBtn.disabled = false;
                statusSubmitBtn.textContent = 'حفظ';
            });
        });
    }

    // ---------- مودال سجل النشاط ----------
    var logModal     = document.getElementById('log-modal');
    var logModalName = document.getElementById('log-modal-name');
    var logModalBody = document.getElementById('log-modal-body');
    var logModalClose = document.getElementById('log-modal-close');
    var logOpenBtns  = Array.prototype.slice.call(document.querySelectorAll('.js-open-log-modal'));

    function closeLogModal() {
        if (!logModal) return;
        logModal.classList.add('hidden');
        logModal.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
    }

    function openLogModal(btn) {
        if (!logModal) return;
        var id   = btn.getAttribute('data-id');
        var name = btn.getAttribute('data-name') || '';
        if (logModalName) logModalName.textContent = name;
        if (logModalBody) logModalBody.innerHTML = '<p class="text-center text-sm text-gray-400">جارٍ التحميل...</p>';
        logModal.classList.remove('hidden');
        logModal.classList.add('flex');
        document.body.classList.add('overflow-hidden');

        fetch('get_activity_log.php?id=' + encodeURIComponent(id), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
        })
        .then(function (r) { return r.json(); })
        .then(function (data) {
            if (!data.success || !data.log || data.log.length === 0) {
                logModalBody.innerHTML = '<p class="text-center text-sm text-gray-400 py-8">لا يوجد سجل نشاط بعد.</p>';
                return;
            }
            var html = '<ol class="relative border-r-2 border-gray-200 dark:border-gray-700 mr-3">';
            data.log.forEach(function (entry) {
                html += '<li class="mb-5 mr-5">';
                html += '<span class="absolute -right-[9px] flex h-4 w-4 items-center justify-center rounded-full bg-brand ring-4 ring-white dark:ring-gray-900"></span>';
                html += '<div class="rounded-xl border border-gray-100 bg-gray-50 px-4 py-3 dark:border-gray-800 dark:bg-gray-800/50">';
                html += '<p class="text-sm font-bold text-gray-900 dark:text-white">' + escHtml(entry.action) + '</p>';
                if (entry.details) {
                    html += '<p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">' + escHtml(entry.details) + '</p>';
                }
                html += '<div class="mt-1.5 flex items-center gap-2 text-[11px] text-gray-400">';
                html += '<span>' + escHtml(entry.admin_name) + '</span>';
                html += '<span>·</span>';
                html += '<span>' + escHtml(entry.created_at) + '</span>';
                html += '</div>';
                html += '</div></li>';
            });
            html += '</ol>';
            logModalBody.innerHTML = html;
        })
        .catch(function () {
            logModalBody.innerHTML = '<p class="text-center text-sm text-red-500 py-8">تعذّر تحميل السجل.</p>';
        });
    }

    function escHtml(str) {
        return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
    }

    logOpenBtns.forEach(function (btn) {
        btn.addEventListener('click', function () { openLogModal(btn); });
    });
    if (logModalClose) logModalClose.addEventListener('click', closeLogModal);
    if (logModal) {
        logModal.addEventListener('click', function (e) {
            if (e.target === logModal) closeLogModal();
        });
    }

    // ---------- مودال سبب الإيقاف ----------
    var stopReasonModal  = document.getElementById('stop-reason-modal');
    var stopModalName    = document.getElementById('stop-modal-name');
    var stopReasonInput  = document.getElementById('stop-reason-input');
    var stopModalMsg     = document.getElementById('stop-modal-msg');
    var stopModalClose   = document.getElementById('stop-modal-close');
    var stopModalCancel  = document.getElementById('stop-modal-cancel');
    var stopModalSubmit  = document.getElementById('stop-modal-submit');
    var stopOpenBtns     = Array.prototype.slice.call(document.querySelectorAll('.js-open-stop-modal'));

    var _stopId    = null;
    var _stopToken = null;

    function openStopModal(btn) {
        if (!stopReasonModal) return;
        _stopId    = btn.getAttribute('data-id') || '';
        _stopToken = btn.getAttribute('data-token') || '';
        if (stopModalName)   stopModalName.textContent = btn.getAttribute('data-name') || '';
        if (stopReasonInput) stopReasonInput.value = '';
        if (stopModalMsg)    { stopModalMsg.classList.add('hidden'); stopModalMsg.textContent = ''; }
        if (stopModalSubmit) { stopModalSubmit.disabled = false; stopModalSubmit.textContent = 'تأكيد الإيقاف'; }
        stopReasonModal.classList.remove('hidden');
        stopReasonModal.classList.add('flex');
        document.body.classList.add('overflow-hidden');
    }

    function closeStopModal() {
        if (!stopReasonModal) return;
        stopReasonModal.classList.add('hidden');
        stopReasonModal.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
    }

    stopOpenBtns.forEach(function (btn) {
        btn.addEventListener('click', function () { openStopModal(btn); });
    });

    if (stopModalClose)  stopModalClose.addEventListener('click', closeStopModal);
    if (stopModalCancel) stopModalCancel.addEventListener('click', closeStopModal);
    if (stopReasonModal) {
        stopReasonModal.addEventListener('click', function (e) {
            if (e.target === stopReasonModal) closeStopModal();
        });
    }

    if (stopModalSubmit) {
        stopModalSubmit.addEventListener('click', function () {
            var reason = stopReasonInput ? stopReasonInput.value.trim() : '';
            if (reason === '') {
                if (stopModalMsg) {
                    stopModalMsg.className = 'text-sm font-bold text-red-600';
                    stopModalMsg.textContent = 'سبب الإيقاف مطلوب';
                    stopModalMsg.classList.remove('hidden');
                }
                return;
            }

            stopModalSubmit.disabled = true;
            stopModalSubmit.textContent = 'جارٍ التنفيذ...';

            var formData = new FormData();
            formData.append('id', _stopId);
            formData.append('action', 'stop');
            formData.append('csrf_token', _stopToken);
            formData.append('stop_reason', reason);

            fetch('toggle_delegate_status.php', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: formData,
            })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data.success) {
                    closeStopModal();
                    window.location.reload();
                } else {
                    if (stopModalMsg) {
                        stopModalMsg.className = 'text-sm font-bold text-red-600';
                        stopModalMsg.textContent = data.message || 'تعذّر تنفيذ الإجراء';
                        stopModalMsg.classList.remove('hidden');
                    }
                    stopModalSubmit.disabled = false;
                    stopModalSubmit.textContent = 'تأكيد الإيقاف';
                }
            })
            .catch(function () {
                if (stopModalMsg) {
                    stopModalMsg.className = 'text-sm font-bold text-red-600';
                    stopModalMsg.textContent = 'تعذّر الاتصال بالخادم';
                    stopModalMsg.classList.remove('hidden');
                }
                stopModalSubmit.disabled = false;
                stopModalSubmit.textContent = 'تأكيد الإيقاف';
            });
        });
    }

    // ---------- أزرار "إيقاف عن العمل / إعادة التفعيل" (صفحة المناديب) ----------
    var toggleDelegateBtns = Array.prototype.slice.call(document.querySelectorAll('.js-toggle-delegate-status'));

    toggleDelegateBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (btn.disabled) return;

            var confirmText = btn.getAttribute('data-confirm') || 'هل أنت متأكد؟';
            if (!window.confirm(confirmText)) return;

            var originalText = btn.textContent;
            btn.disabled = true;
            btn.textContent = 'جارٍ التنفيذ...';

            var formData = new FormData();
            formData.append('id', btn.getAttribute('data-id') || '');
            formData.append('action', btn.getAttribute('data-action') || '');
            formData.append('csrf_token', btn.getAttribute('data-token') || '');

            fetch('toggle_delegate_status.php', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: formData,
            })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data.success) {
                    window.location.reload();
                } else {
                    window.alert(data.message || 'تعذّر تنفيذ الإجراء، حاول مجدداً');
                    btn.disabled = false;
                    btn.textContent = originalText;
                }
            })
            .catch(function () {
                window.alert('تعذّر الاتصال بالخادم');
                btn.disabled = false;
                btn.textContent = originalText;
            });
        });
    });

    // ---------- زر تحديث البيانات من الشيت ----------
    var refreshBtn = document.getElementById('btn-refresh');
    var statusEl   = document.getElementById('sync-status');

    if (refreshBtn) {
        refreshBtn.addEventListener('click', function () {
            refreshBtn.disabled = true;
            refreshBtn.innerHTML = '⏳ جارٍ التحديث...';
            if (statusEl) {
                statusEl.className = 'text-xs font-medium text-gray-500 sm:inline';
                statusEl.textContent = 'جارٍ جلب البيانات من الشيت...';
            }

            fetch('sync.php', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
            })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data.success) {
                    if (statusEl) {
                        statusEl.className = 'text-xs font-medium text-green-600 sm:inline ok';
                        statusEl.textContent = '✓ تمت المزامنة — ' + data.synced + ' صف — ' + data.synced_at;
                    }
                    setTimeout(function () { window.location.reload(); }, 900);
                } else {
                    if (statusEl) {
                        statusEl.className = 'text-xs font-medium text-red-600 sm:inline err';
                        statusEl.textContent = '✗ تعذّرت المزامنة: ' + (data.errors && data.errors.length ? data.errors.join(' | ') : (data.message || 'خطأ'));
                    }
                    refreshBtn.disabled = false;
                    refreshBtn.innerHTML = '<svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M23 4v6h-6"/><path stroke-linecap="round" stroke-linejoin="round" d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg> تحديث البيانات من الشيت';
                }
            })
            .catch(function () {
                if (statusEl) {
                    statusEl.className = 'text-xs font-medium text-red-600 sm:inline err';
                    statusEl.textContent = '✗ تعذّر الاتصال بالخادم.';
                }
                refreshBtn.disabled = false;
                refreshBtn.innerHTML = '<svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M23 4v6h-6"/><path stroke-linecap="round" stroke-linejoin="round" d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg> تحديث البيانات من الشيت';
            });
        });
    }

    // ---------- نافذة "مباشرة العمل" (صفحة "يريدون العمل") ----------
    var startModal       = document.getElementById('start-modal');
    var startForm        = document.getElementById('start-form');
    var startModalId     = document.getElementById('start-modal-id');
    var startModalName   = document.getElementById('start-modal-name');
    var startCodeInput   = document.getElementById('start-delegate-code');
    var startFormMsg     = document.getElementById('start-form-msg');
    var startSubmitBtn   = document.getElementById('start-modal-submit');
    var startCloseBtn    = document.getElementById('start-modal-close');
    var startCancelBtn   = document.getElementById('start-modal-cancel');
    var startOpenBtns    = Array.prototype.slice.call(document.querySelectorAll('.js-open-start-modal'));

    function showStartMsg(text, isError) {
        if (!startFormMsg) return;
        startFormMsg.className = 'text-sm font-bold ' + (isError ? 'text-red-600' : 'text-green-600');
        startFormMsg.textContent = text;
        startFormMsg.classList.remove('hidden');
    }

    function openStartModal(btn) {
        if (!startModal || !startForm) return;
        startModalId.value = btn.getAttribute('data-id') || '';
        startModalName.textContent = btn.getAttribute('data-name') || '';
        if (startCodeInput) startCodeInput.value = '';
        if (startFormMsg) { startFormMsg.classList.add('hidden'); startFormMsg.textContent = ''; }
        startSubmitBtn.disabled = false;
        startSubmitBtn.textContent = 'مباشرة العمل';
        startModal.classList.remove('hidden');
        startModal.classList.add('flex');
        document.body.classList.add('overflow-hidden');
        if (startCodeInput) startCodeInput.focus();
    }

    function closeStartModal() {
        if (!startModal) return;
        startModal.classList.add('hidden');
        startModal.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
    }

    startOpenBtns.forEach(function (btn) {
        btn.addEventListener('click', function () { openStartModal(btn); });
    });

    if (startCloseBtn)  startCloseBtn.addEventListener('click', closeStartModal);
    if (startCancelBtn) startCancelBtn.addEventListener('click', closeStartModal);
    if (startModal) {
        startModal.addEventListener('click', function (e) {
            if (e.target === startModal) closeStartModal();
        });
    }

    if (startForm) {
        startForm.addEventListener('submit', function (e) {
            e.preventDefault();

            if (!startCodeInput || startCodeInput.value.trim() === '') {
                showStartMsg('كود المندوب مطلوب لمباشرة العمل', true);
                return;
            }

            startSubmitBtn.disabled = true;
            startSubmitBtn.textContent = 'جارٍ الحفظ...';

            fetch('update_applicant_status.php', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(startForm),
            })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data.success) {
                    showStartMsg(data.message || 'تم الحفظ بنجاح', false);
                    setTimeout(function () { window.location.reload(); }, 800);
                } else {
                    showStartMsg(data.message || 'تعذّر الحفظ، حاول مجدداً', true);
                    startSubmitBtn.disabled = false;
                    startSubmitBtn.textContent = 'مباشرة العمل';
                }
            })
            .catch(function () {
                showStartMsg('تعذّر الاتصال بالخادم', true);
                startSubmitBtn.disabled = false;
                startSubmitBtn.textContent = 'مباشرة العمل';
            });
        });
    }

    // ---------- نافذة تسجيل "حضور مباشر" (صفحة المتقدمين) ----------
    var walkinModal     = document.getElementById('walkin-modal');
    var walkinForm      = document.getElementById('walkin-form');
    var walkinOpenBtn   = document.getElementById('btn-add-walkin');
    var walkinFormMsg   = document.getElementById('walkin-form-msg');
    var walkinSubmitBtn = document.getElementById('walkin-modal-submit');
    var walkinCloseBtn  = document.getElementById('walkin-modal-close');
    var walkinCancelBtn = document.getElementById('walkin-modal-cancel');
    var walkinNameInput = document.getElementById('walkin-name');

    function showWalkinMsg(text, isError) {
        if (!walkinFormMsg) return;
        walkinFormMsg.className = 'text-sm font-bold ' + (isError ? 'text-red-600' : 'text-green-600');
        walkinFormMsg.textContent = text;
        walkinFormMsg.classList.remove('hidden');
    }

    function openWalkinModal() {
        if (!walkinModal || !walkinForm) return;
        walkinForm.reset();
        if (walkinFormMsg) { walkinFormMsg.classList.add('hidden'); walkinFormMsg.textContent = ''; }
        walkinSubmitBtn.disabled = false;
        walkinSubmitBtn.textContent = 'حفظ وتسجيل';
        walkinModal.classList.remove('hidden');
        walkinModal.classList.add('flex');
        document.body.classList.add('overflow-hidden');
        if (walkinNameInput) walkinNameInput.focus();
    }

    function closeWalkinModal() {
        if (!walkinModal) return;
        walkinModal.classList.add('hidden');
        walkinModal.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
    }

    if (walkinOpenBtn)   walkinOpenBtn.addEventListener('click', openWalkinModal);
    if (walkinCloseBtn)  walkinCloseBtn.addEventListener('click', closeWalkinModal);
    if (walkinCancelBtn) walkinCancelBtn.addEventListener('click', closeWalkinModal);
    if (walkinModal) {
        walkinModal.addEventListener('click', function (e) {
            if (e.target === walkinModal) closeWalkinModal();
        });
    }

    if (walkinForm) {
        walkinForm.addEventListener('submit', function (e) {
            e.preventDefault();

            var nameVal  = walkinNameInput ? walkinNameInput.value.trim() : '';
            var phoneEl  = document.getElementById('walkin-phone');
            var phoneVal = phoneEl ? phoneEl.value.trim() : '';
            if (nameVal === '' || phoneVal === '') {
                showWalkinMsg('الاسم الثلاثي ورقم الهاتف مطلوبان', true);
                return;
            }

            walkinSubmitBtn.disabled = true;
            walkinSubmitBtn.textContent = 'جارٍ الحفظ...';

            fetch('add_walkin.php', {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(walkinForm),
            })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data.success) {
                    showWalkinMsg(data.message || 'تمت الإضافة بنجاح', false);
                    setTimeout(function () { window.location.reload(); }, 900);
                } else {
                    showWalkinMsg(data.message || 'تعذّر الحفظ، حاول مجدداً', true);
                    walkinSubmitBtn.disabled = false;
                    walkinSubmitBtn.textContent = 'حفظ وتسجيل';
                }
            })
            .catch(function () {
                showWalkinMsg('تعذّر الاتصال بالخادم', true);
                walkinSubmitBtn.disabled = false;
                walkinSubmitBtn.textContent = 'حفظ وتسجيل';
            });
        });
    }
})();
