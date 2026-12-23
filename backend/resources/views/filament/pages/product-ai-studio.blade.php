<x-filament-panels::page>
    <div id="aiStudioPhase1" dir="rtl" class="space-y-4">
        <div class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm dark:border-gray-700 dark:bg-gray-900">
            <h2 class="mb-3 text-base font-bold">سحب منتجات المتجر (حسب القسم أو لكل المتجر)</h2>

            <div class="grid grid-cols-1 gap-3 md:grid-cols-5">
                <select id="p1Scope" class="rounded-lg border-gray-300 text-sm dark:bg-gray-800">
                    <option value="all">لكل المتجر (كل الأقسام)</option>
                    <option value="category">حسب قسم محدد</option>
                </select>

                <select id="p1Category" disabled class="rounded-lg border-gray-300 text-sm dark:bg-gray-800">
                    <option value="">اختر القسم...</option>
                </select>

                <select id="p1Filter" class="rounded-lg border-gray-300 text-sm dark:bg-gray-800">
                    <option value="missing_any">المنتجات التي فيها أي نقص</option>
                    <option value="missing_en">ناقص الاسم/الوصف الإنجليزي</option>
                    <option value="missing_short">ناقص الوصف المختصر</option>
                    <option value="missing_barcode">بدون باركود/SKU</option>
                    <option value="missing_image">بدون صورة رئيسية</option>
                    <option value="all">كل المنتجات (حتى المكتملة)</option>
                </select>

                <input id="p1Search" type="text" placeholder="بحث بالاسم أو الباركود..."
                    class="rounded-lg border-gray-300 text-sm dark:bg-gray-800" />

                <button id="p1BtnLoad" type="button"
                    class="rounded-lg bg-primary-600 px-4 py-2 text-sm font-bold text-white hover:bg-primary-500">
                    سحب المنتجات
                </button>
            </div>
        </div>

        <div id="p1Result"
            class="rounded-xl border border-gray-200 bg-white p-4 text-sm dark:border-gray-700 dark:bg-gray-900">
            اضغط «سحب المنتجات» للتحقق من الاتصال بقاعدة بيانات متجرك.
        </div>
    </div>

    <script>
        (async function () {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
            const scopeEl = document.getElementById('p1Scope');
            const catEl = document.getElementById('p1Category');
            const filterEl = document.getElementById('p1Filter');
            const searchEl = document.getElementById('p1Search');
            const resEl = document.getElementById('p1Result');

            scopeEl.addEventListener('change', () => {
                catEl.disabled = scopeEl.value !== 'category';
            });

            // 1. تحميل التصنيفات الحقيقية من المتجر
            const catResp = await fetch('/admin-ai-studio/categories', { headers: { 'Accept': 'application/json' } });
            if (catResp.ok) {
                const { categories } = await catResp.json();
                categories.forEach(c => {
                    const opt = document.createElement('option');
                    opt.value = c.id;
                    opt.textContent = c.label;
                    catEl.appendChild(opt);
                });
            }

            // 2. سحب المنتجات
            document.getElementById('p1BtnLoad').addEventListener('click', async () => {
                resEl.textContent = 'جارٍ السحب...';
                const params = new URLSearchParams({
                    scope: scopeEl.value,
                    category_id: catEl.value || '',
                    include_children: '1',
                    filter: filterEl.value,
                    search: searchEl.value,
                    per_page: '20',
                });
                const r = await fetch('/admin-ai-studio/products?' + params.toString(), {
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }
                });
                const json = await r.json();
                resEl.innerHTML = `<strong>تم سحب ${json.data?.length || 0} منتج (الإجمالي المطابق: ${json.total || 0})</strong>` +
                    '<ul class="mt-3 space-y-2">' +
                    (json.data || []).map(p =>
                        `<li class="rounded border p-2">#${p.product_id} — <b>${p.nameAr}</b> | SKU: ${p.sku || '—'} | النواقص: ${(p.issues || []).join('، ') || '✅ مكتمل'}</li>`
                    ).join('') +
                    '</ul>';
            });
        })();
    </script>
</x-filament-panels::page>