<?php
/**
 * شريط التصفية القابل لإعادة الاستخدام (بحث + مدينة + نطاق تاريخ + حجم الصفحة).
 * يتطلب تعريف المتغيّرات قبل التضمين:
 *   $cities : مصفوفة بأسماء المدن (قيم نصية)
 *   $total  : إجمالي عدد السجلات (للخيار "عرض الكل")
 * يعتمد على نفس مُعرّفات الحقول التي يقرأها assets/js/dashboard.js.
 */
$filterCities = isset($cities) && is_array($cities) ? $cities : [];
$filterTotal  = isset($total) ? (int) $total : 0;
?>
<div class="flex flex-wrap items-center justify-end gap-2 border-b border-gray-100 p-4 dark:border-gray-800">
    <div class="relative" id="filter-dropdown">
        <button id="filter-toggle" type="button"
                class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-bold text-gray-700 transition hover:border-brand hover:text-brand dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M7 12h10M10 18h4"/></svg>
            تصفية
            <svg class="h-3.5 w-3.5 text-gray-400 transition" id="filter-toggle-arrow" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
        </button>
        <div id="filter-panel"
             class="absolute left-0 z-20 mt-2 hidden w-72 space-y-3 rounded-xl border border-gray-200 bg-white p-3 shadow-lg dark:border-gray-700 dark:bg-gray-800">
            <div class="relative">
                <svg class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="M21 21l-4.35-4.35"/></svg>
                <input type="search" id="filter-search" placeholder="ابحث بالاسم أو رقم الهاتف..."
                       class="w-full rounded-xl border border-gray-200 bg-gray-50 py-2.5 pr-10 pl-3 text-sm outline-none transition focus:border-brand focus:ring-2 focus:ring-blue-100 dark:border-gray-700 dark:bg-gray-800 dark:focus:ring-blue-900">
            </div>
            <select id="filter-city"
                    class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm font-medium outline-none focus:border-brand dark:border-gray-700 dark:bg-gray-800">
                <option value="">كل المدن</option>
                <?php foreach ($filterCities as $city): ?>
                    <option value="<?= htmlspecialchars($city, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($city, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
            </select>
            <select id="filter-source"
                    class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm font-medium outline-none focus:border-brand dark:border-gray-700 dark:bg-gray-800">
                <option value="">كل المصادر</option>
                <option value="online">تسجيل إلكتروني</option>
                <option value="walkin">حضور مباشر</option>
            </select>
            <div class="grid grid-cols-2 gap-2">
                <label class="block text-xs">
                    <span class="mb-1 block font-semibold text-gray-500 dark:text-gray-400">من تاريخ</span>
                    <input type="date" id="filter-date-from"
                           class="w-full rounded-xl border border-gray-200 bg-gray-50 px-2 py-2 text-xs outline-none focus:border-brand dark:border-gray-700 dark:bg-gray-800">
                </label>
                <label class="block text-xs">
                    <span class="mb-1 block font-semibold text-gray-500 dark:text-gray-400">إلى تاريخ</span>
                    <input type="date" id="filter-date-to"
                           class="w-full rounded-xl border border-gray-200 bg-gray-50 px-2 py-2 text-xs outline-none focus:border-brand dark:border-gray-700 dark:bg-gray-800">
                </label>
            </div>
            <select id="page-size"
                    class="w-full rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 text-sm font-medium outline-none focus:border-brand dark:border-gray-700 dark:bg-gray-800">
                <option value="50" selected>عرض 50</option>
                <option value="100">عرض 100</option>
                <option value="150">عرض 150</option>
                <option value="200">عرض 200</option>
                <option value="500">عرض 500</option>
                <option value="0">عرض الكل (<?= $filterTotal ?>)</option>
            </select>
        </div>
    </div>
</div>
