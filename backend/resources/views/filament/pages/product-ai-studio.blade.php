<x-filament-panels::page>
    <style>
        /* عزل كامل للـ CSS داخل #aiStudioRoot فقط حتى لا يؤثر على ستايل Filament أو القائمة الجانبية أو الوضع الداكن */
        #aiStudioRoot {
            --ais-bg: #f8fafc;
            --ais-card: #ffffff;
            --ais-card-alt: #f1f5f9;
            --ais-border: #e2e8f0;
            --ais-text: #0f172a;
            --ais-muted: #64748b;
            --ais-primary: #16a34a;
            --ais-primary-hover: #15803d;
            --ais-info: #0284c7;
            --ais-info-hover: #0369a1;
            --ais-warn: #d97706;
            --ais-warn-hover: #b45309;
            --ais-danger: #dc2626;
            --ais-danger-bg: #fef2f2;
            --ais-success-bg: #f0fdf4;
            --ais-warn-bg: #fffbeb;
            --ais-info-bg: #f0f9ff;
            --ais-input-bg: #ffffff;
            --ais-shadow: 0 1px 3px rgba(15, 23, 42, .08);
            direction: rtl;
            color: var(--ais-text);
            font-size: 13.5px;
            line-height: 1.5;
        }

        .dark #aiStudioRoot {
            --ais-bg: #0f172a;
            --ais-card: #18181b;
            --ais-card-alt: #27272a;
            --ais-border: #3f3f46;
            --ais-text: #f4f4f5;
            --ais-muted: #a1a1aa;
            --ais-danger-bg: rgba(220, 38, 38, .15);
            --ais-success-bg: rgba(22, 163, 74, .15);
            --ais-warn-bg: rgba(217, 119, 6, .15);
            --ais-info-bg: rgba(2, 132, 199, .15);
            --ais-input-bg: #09090b;
            --ais-shadow: 0 1px 3px rgba(0, 0, 0, .4);
        }

        #aiStudioRoot * {
            box-sizing: border-box;
        }

        #aiStudioRoot .ais-stack {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        #aiStudioRoot .ais-card {
            background: var(--ais-card);
            border: 1px solid var(--ais-border);
            border-radius: 12px;
            padding: 14px 16px;
            box-shadow: var(--ais-shadow);
        }

        #aiStudioRoot .ais-header {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 12px;
        }

        #aiStudioRoot .ais-title {
            font-size: 15px;
            font-weight: 700;
            margin: 0;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        #aiStudioRoot .ais-subtitle {
            font-size: 12px;
            color: var(--ais-muted);
            margin: 0;
        }

        #aiStudioRoot .ais-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        #aiStudioRoot .ais-grid-sync {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
            gap: 10px;
            align-items: end;
        }

        #aiStudioRoot .ais-grid-2 {
            display: grid;
            grid-template-columns: minmax(320px, 460px) minmax(0, 1fr);
            gap: 16px;
            align-items: start;
        }

        @media (max-width: 1080px) {
            #aiStudioRoot .ais-grid-2 {
                grid-template-columns: 1fr;
            }
        }

        #aiStudioRoot .ais-grid-fields {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }

        @media (max-width: 720px) {
            #aiStudioRoot .ais-grid-fields {
                grid-template-columns: 1fr;
            }
        }

        #aiStudioRoot .ais-field {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        #aiStudioRoot .ais-field.ais-full {
            grid-column: 1 / -1;
        }

        #aiStudioRoot .ais-label {
            font-size: 12px;
            font-weight: 600;
            color: var(--ais-text);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
        }

        #aiStudioRoot .ais-counter {
            font-size: 11px;
            font-weight: 500;
            color: var(--ais-muted);
        }

        #aiStudioRoot .ais-counter.ok {
            color: var(--ais-primary);
        }

        #aiStudioRoot .ais-counter.warn {
            color: var(--ais-warn);
        }

        #aiStudioRoot .ais-counter.bad {
            color: var(--ais-danger);
        }

        #aiStudioRoot input[type="text"],
        #aiStudioRoot input[type="number"],
        #aiStudioRoot select,
        #aiStudioRoot textarea {
            width: 100%;
            background: var(--ais-input-bg);
            color: var(--ais-text);
            border: 1px solid var(--ais-border);
            border-radius: 8px;
            padding: 7px 10px;
            font-size: 13px;
            font-family: inherit;
            outline: none;
            transition: border-color .15s;
        }

        #aiStudioRoot input:focus,
        #aiStudioRoot select:focus,
        #aiStudioRoot textarea:focus {
            border-color: var(--ais-primary);
        }

        #aiStudioRoot textarea {
            resize: vertical;
            min-height: 76px;
        }

        #aiStudioRoot .ais-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            border: 1px solid var(--ais-border);
            background: var(--ais-card-alt);
            color: var(--ais-text);
            border-radius: 8px;
            padding: 7px 12px;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            transition: opacity .15s, background .15s, border-color .15s;
            white-space: nowrap;
        }

        #aiStudioRoot .ais-btn:hover:not(:disabled) {
            opacity: .9;
            border-color: var(--ais-muted);
        }

        #aiStudioRoot .ais-btn:disabled {
            opacity: .45;
            cursor: not-allowed;
        }

        #aiStudioRoot .ais-btn-primary {
            background: var(--ais-primary);
            color: #fff;
            border-color: var(--ais-primary);
        }

        #aiStudioRoot .ais-btn-primary:hover:not(:disabled) {
            background: var(--ais-primary-hover);
            border-color: var(--ais-primary-hover);
        }

        #aiStudioRoot .ais-btn-info {
            background: var(--ais-info);
            color: #fff;
            border-color: var(--ais-info);
        }

        #aiStudioRoot .ais-btn-info:hover:not(:disabled) {
            background: var(--ais-info-hover);
            border-color: var(--ais-info-hover);
        }

        #aiStudioRoot .ais-btn-warn {
            background: var(--ais-warn);
            color: #fff;
            border-color: var(--ais-warn);
        }

        #aiStudioRoot .ais-btn-warn:hover:not(:disabled) {
            background: var(--ais-warn-hover);
            border-color: var(--ais-warn-hover);
        }

        #aiStudioRoot .ais-btn-danger {
            background: var(--ais-danger);
            color: #fff;
            border-color: var(--ais-danger);
        }

        #aiStudioRoot .ais-btn-sm {
            padding: 4px 8px;
            font-size: 11.5px;
        }

        #aiStudioRoot .ais-btn.ais-active {
            background: var(--ais-info);
            color: #fff;
            border-color: var(--ais-info);
        }

        #aiStudioRoot .ais-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 600;
            background: var(--ais-card-alt);
            color: var(--ais-text);
            border: 1px solid var(--ais-border);
        }

        #aiStudioRoot .ais-badge-ok {
            background: var(--ais-success-bg);
            color: var(--ais-primary);
            border-color: rgba(22, 163, 74, .35);
        }

        #aiStudioRoot .ais-badge-warn {
            background: var(--ais-warn-bg);
            color: var(--ais-warn);
            border-color: rgba(217, 119, 6, .35);
        }

        #aiStudioRoot .ais-badge-danger {
            background: var(--ais-danger-bg);
            color: var(--ais-danger);
            border-color: rgba(220, 38, 38, .35);
        }

        #aiStudioRoot .ais-badge-info {
            background: var(--ais-info-bg);
            color: var(--ais-info);
            border-color: rgba(2, 132, 199, .35);
        }

        #aiStudioRoot .ais-dropzone {
            border: 2px dashed var(--ais-border);
            border-radius: 10px;
            padding: 16px;
            text-align: center;
            background: var(--ais-card-alt);
            transition: border-color .15s, background .15s;
        }

        #aiStudioRoot .ais-dropzone.dragover {
            border-color: var(--ais-primary);
            background: var(--ais-success-bg);
        }

        /* شريط الصور المصغرة */
        #aiStudioRoot .ais-strip {
            display: flex;
            gap: 8px;
            overflow-x: auto;
            padding: 6px 2px;
            scrollbar-width: thin;
        }

        #aiStudioRoot .ais-thumb-card {
            flex: 0 0 148px;
            border: 2px solid var(--ais-border);
            border-radius: 10px;
            padding: 6px;
            background: var(--ais-card);
            cursor: pointer;
            display: flex;
            flex-direction: column;
            gap: 4px;
            transition: border-color .15s, transform .1s;
        }

        #aiStudioRoot .ais-thumb-card:hover {
            border-color: var(--ais-info);
        }

        #aiStudioRoot .ais-thumb-card.active {
            border-color: var(--ais-primary);
            background: var(--ais-success-bg);
        }

        #aiStudioRoot .ais-thumb-img-wrap {
            width: 100%;
            height: 84px;
            border-radius: 6px;
            overflow: hidden;
            background: #fff;
            border: 1px solid var(--ais-border);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        #aiStudioRoot .ais-thumb-img-wrap img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        #aiStudioRoot .ais-thumb-name {
            font-size: 11.5px;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* معاينة قبل وبعد */
        #aiStudioRoot .ais-preview-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }

        #aiStudioRoot .ais-preview-box {
            position: relative;
            aspect-ratio: 1 / 1;
            border: 1px solid var(--ais-border);
            border-radius: 10px;
            background: #ffffff;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        #aiStudioRoot .ais-preview-box img,
        #aiStudioRoot .ais-preview-box canvas {
            width: 100%;
            height: 100%;
            object-fit: contain;
            display: block;
        }

        #aiStudioRoot .ais-preview-box canvas.ais-rotatable {
            cursor: grab;
            touch-action: none;
        }

        #aiStudioRoot .ais-preview-box canvas.ais-rotatable:active {
            cursor: grabbing;
        }

        #aiStudioRoot .ais-preview-tag {
            position: absolute;
            top: 6px;
            right: 6px;
            z-index: 3;
            background: rgba(15, 23, 42, .75);
            color: #fff;
            font-size: 10.5px;
            padding: 2px 7px;
            border-radius: 999px;
        }

        #aiStudioRoot .ais-grid-overlay {
            position: absolute;
            inset: 0;
            pointer-events: none;
            z-index: 2;
            background-image:
                linear-gradient(to right, rgba(2, 132, 199, .35) 1px, transparent 1px),
                linear-gradient(to bottom, rgba(2, 132, 199, .35) 1px, transparent 1px);
            background-size: 20% 20%;
        }

        /* شريط التقدم */
        #aiStudioRoot .ais-progress-wrap {
            background: var(--ais-card-alt);
            border: 1px solid var(--ais-border);
            border-radius: 10px;
            padding: 10px 12px;
            display: none;
        }

        #aiStudioRoot .ais-progress-wrap.show {
            display: block;
        }

        #aiStudioRoot .ais-progress-track {
            width: 100%;
            height: 10px;
            border-radius: 999px;
            background: var(--ais-border);
            overflow: hidden;
            margin: 8px 0;
        }

        #aiStudioRoot .ais-progress-fill {
            height: 100%;
            width: 0%;
            background: var(--ais-primary);
            transition: width .2s;
        }

        /* جدول المقارنة */
        #aiStudioRoot .ais-diff-box {
            border: 1px solid var(--ais-border);
            border-radius: 10px;
            padding: 10px;
            background: var(--ais-card-alt);
        }

        #aiStudioRoot .ais-diff-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
            margin-top: 8px;
        }

        #aiStudioRoot .ais-diff-table th,
        #aiStudioRoot .ais-diff-table td {
            border-bottom: 1px solid var(--ais-border);
            padding: 6px;
            text-align: right;
            vertical-align: top;
        }

        #aiStudioRoot .ais-diff-table th {
            color: var(--ais-muted);
            font-weight: 700;
        }

        #aiStudioRoot .ais-diff-val {
            max-width: 240px;
            max-height: 54px;
            overflow: hidden;
            text-overflow: ellipsis;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
        }

        /* جدول المراجعة */
        #aiStudioRoot .ais-table-wrap {
            overflow-x: auto;
            border: 1px solid var(--ais-border);
            border-radius: 10px;
        }

        #aiStudioRoot .ais-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }

        #aiStudioRoot .ais-table th {
            background: var(--ais-card-alt);
            color: var(--ais-muted);
            font-weight: 700;
            padding: 8px;
            text-align: right;
            border-bottom: 1px solid var(--ais-border);
            white-space: nowrap;
        }

        #aiStudioRoot .ais-table td {
            padding: 7px 8px;
            border-bottom: 1px solid var(--ais-border);
            vertical-align: top;
        }

        #aiStudioRoot .ais-table tbody tr {
            cursor: pointer;
        }

        #aiStudioRoot .ais-table tbody tr:hover {
            background: var(--ais-card-alt);
        }

        #aiStudioRoot .ais-table tbody tr.active {
            background: var(--ais-success-bg);
        }

        #aiStudioRoot .ais-cell-clip {
            max-width: 190px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* النافذة المنبثقة لاستوديو الصور */
        #aiStudioRoot .ais-modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: 9999;
            background: rgba(2, 6, 23, .72);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 16px;
        }

        #aiStudioRoot .ais-modal-backdrop.open {
            display: flex;
        }

        #aiStudioRoot .ais-modal {
            width: 100%;
            max-width: 920px;
            max-height: 92vh;
            overflow-y: auto;
            background: var(--ais-card);
            border: 1px solid var(--ais-border);
            border-radius: 14px;
            padding: 16px;
            box-shadow: 0 20px 50px rgba(0, 0, 0, .4);
        }

        #aiStudioRoot .ais-modal-canvas-wrap {
            position: relative;
            width: 100%;
            max-width: 520px;
            aspect-ratio: 1/1;
            margin: 0 auto;
            background: #fff;
            border: 1px solid var(--ais-border);
            border-radius: 10px;
            overflow: hidden;
        }

        #aiStudioRoot .ais-modal-canvas-wrap canvas {
            width: 100%;
            height: 100%;
            display: block;
            touch-action: none;
        }

        /* إشعارات خفيفة */
        #aiStudioRoot .ais-toast {
            position: fixed;
            bottom: 20px;
            left: 20px;
            z-index: 10000;
            background: #0f172a;
            color: #fff;
            padding: 10px 16px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
            box-shadow: 0 10px 25px rgba(0, 0, 0, .3);
            display: none;
            max-width: 420px;
        }

        #aiStudioRoot .ais-toast.show {
            display: block;
        }

        #aiStudioRoot .ais-toast.ok {
            background: #15803d;
        }

        #aiStudioRoot .ais-toast.err {
            background: #b91c1c;
        }

        #aiStudioRoot .ais-toast.warn {
            background: #b45309;
        }

        #aiStudioRoot .ais-checkbox-label {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12.5px;
            cursor: pointer;
            user-select: none;
        }

        #aiStudioRoot .ais-checkbox-label input {
            width: auto;
            accent-color: var(--ais-primary);
        }

        #aiStudioRoot .ais-muted {
            color: var(--ais-muted);
            font-size: 12px;
        }

        #aiStudioRoot .ais-divider {
            height: 1px;
            background: var(--ais-border);
            margin: 10px 0;
        }
    </style>

    <div id="aiStudioRoot" dir="rtl">
        <div class="ais-stack">

            {{-- 1) شريط سحب منتجات المتجر للتحسين (Two-Way Sync) --}}
            <div class="ais-card">
                <div class="ais-header">
                    <div>
                        <h2 class="ais-title">🔄 سحب منتجات المتجر للتحسين (Two-Way Sync)</h2>
                        <p class="ais-subtitle">اسحب منتجات المتجر حسب القسم أو لكل المتجر أو ابحث عن منتج محدد، واستكمل
                            النواقص فقط دون لمس السعر أو المخزون أو الصور الثانوية.</p>
                    </div>
                    <div class="ais-row">
                        <span id="aisQuotaBadge" class="ais-badge ais-badge-info">رصيد AI اليوم: —</span>
                        <span id="aisTotalBadge" class="ais-badge">الإجمالي المطابق: 0</span>
                    </div>
                </div>

                <div class="ais-grid-sync">
                    <div class="ais-field">
                        <label class="ais-label" for="aisScope">النطاق</label>
                        <select id="aisScope">
                            <option value="all">لكل المتجر (كل الأقسام)</option>
                            <option value="category">حسب قسم محدد</option>
                            <option value="search">البحث عن منتج محدد بالاسم/الباركود/SKU</option>
                        </select>
                    </div>

                    <div class="ais-field">
                        <label class="ais-label" for="aisCategory">
                            <span>القسم</span>
                            <label class="ais-checkbox-label" style="font-size:11px;font-weight:500;">
                                <input type="checkbox" id="aisIncludeChildren" checked>
                                <span>شامل الفرعية</span>
                            </label>
                        </label>
                        <select id="aisCategory" disabled>
                            <option value="">اختر القسم...</option>
                        </select>
                    </div>

                    <div class="ais-field">
                        <label class="ais-label" for="aisFilter">فلتر النواقص</label>
                        <select id="aisFilter">
                            <option value="missing_any">المنتجات التي فيها أي نقص</option>
                            <option value="missing_en">ناقص الإنجليزي</option>
                            <option value="missing_short">ناقص الوصف المختصر</option>
                            <option value="missing_desc">ناقص الوصف الكامل</option>
                            <option value="missing_barcode">بدون باركود/SKU</option>
                            <option value="missing_image">بدون صورة رئيسية</option>
                            <option value="all">كل المنتجات (حتى المكتملة)</option>
                        </select>
                    </div>

                    <div class="ais-field">
                        <label class="ais-label" for="aisSearch">بحث بالاسم / الباركود / SKU</label>
                        <input id="aisSearch" type="text" placeholder="ابحث هنا..." />
                    </div>

                    <div class="ais-field">
                        <label class="ais-label" for="aisPerPage">حجم الدفعة</label>
                        <select id="aisPerPage">
                            <option value="25" selected>25 منتج / دفعة</option>
                            <option value="50">50 منتج / دفعة</option>
                        </select>
                    </div>

                    <div class="ais-field">
                        <button id="aisBtnLoadStore" type="button" class="ais-btn ais-btn-primary" style="width:100%;">
                            ⬇️ سحب المنتجات
                        </button>
                    </div>
                </div>

                <div class="ais-row" style="justify-content:space-between; margin-top:10px;">
                    <div class="ais-row">
                        <button id="aisBtnPrevPage" type="button" class="ais-btn ais-btn-sm" disabled>◀ الصفحة
                            السابقة</button>
                        <span id="aisPageInfo" class="ais-badge">صفحة 1 من 1</span>
                        <button id="aisBtnNextPage" type="button" class="ais-btn ais-btn-sm" disabled>الصفحة التالية
                            ▶</button>
                    </div>
                    <div class="ais-row">
                        <span id="aisBatchSummary" class="ais-muted">لم يتم سحب دفعة بعد</span>
                    </div>
                </div>
            </div>

            {{-- 2) قسم إضافة منتجات جديدة بالصور + إعدادات الإخراج --}}
            <div class="ais-card">
                <div class="ais-header">
                    <div>
                        <h2 class="ais-title">📸 إضافة منتجات جديدة بالصور</h2>
                        <p class="ais-subtitle">ارفع صوراً متعددة أو مجلداً كاملاً أو اسحب وأفلت أو الصق (Ctrl+V) — مع
                            قراءة تلقائية للباركود بـ 3 مراحل (اسم الملف ← BarcodeDetector ← ZXing).</p>
                    </div>
                    <div class="ais-row">
                        <select id="aisUploadMode" style="width:auto;">
                            <option value="separate">كل صورة = منتج مستقل</option>
                            <option value="single">عدة صور = منتج واحد</option>
                        </select>
                    </div>
                </div>

                <div id="aisDropzone" class="ais-dropzone">
                    <div class="ais-row" style="justify-content:center; margin-bottom:8px;">
                        <button id="aisBtnPickFiles" type="button" class="ais-btn ais-btn-info">🖼️ رفع صور
                            متعددة</button>
                        <button id="aisBtnPickFolder" type="button" class="ais-btn">📁 رفع مجلد كامل</button>
                        <button id="aisBtnAddBlank" type="button" class="ais-btn">➕ منتج جديد بدون صورة</button>
                        <button id="aisBtnClearBatch" type="button" class="ais-btn ais-btn-sm">🗑️ تفريغ
                            القائمة</button>
                    </div>
                    <div class="ais-muted">اسحب الصور وأفلتها هنا أو اضغط <strong>Ctrl+V</strong> للصق صورة من الحافظة
                    </div>
                    <input id="aisFileInput" type="file" accept="image/*" multiple style="display:none;" />
                    <input id="aisFolderInput" type="file" accept="image/*" webkitdirectory directory multiple
                        style="display:none;" />
                </div>

                <div class="ais-row" style="margin-top:10px; justify-content:space-between;">
                    <div class="ais-row">
                        <label class="ais-muted">المقاس:</label>
                        <select id="aisOutSize" style="width:auto;">
                            <option value="800">800×800</option>
                            <option value="1000" selected>1000×1000 (افتراضي)</option>
                            <option value="1200">1200×1200</option>
                            <option value="1500">1500×1500</option>
                        </select>

                        <label class="ais-muted">الصيغة:</label>
                        <select id="aisOutFormat" style="width:auto;">
                            <option value="image/webp" selected>WebP (افتراضي)</option>
                            <option value="image/jpeg">JPEG</option>
                            <option value="image/png">PNG</option>
                        </select>

                        <label class="ais-muted">الهامش %:</label>
                        <input id="aisOutPadding" type="number" min="0" max="25" value="8" style="width:70px;" />

                        <label class="ais-muted">التسمية:</label>
                        <select id="aisOutNaming" style="width:auto;">
                            <option value="sku">حسب SKU/الباركود</option>
                            <option value="name">حسب الاسم</option>
                            <option value="index">ترقيم تلقائي</option>
                            <option value="original">اسم الملف الأصلي</option>
                        </select>
                    </div>
                </div>
            </div>

            {{-- 3) شريط الإجراءات الجماعية للدفعة + شريط التقدم --}}
            <div class="ais-card">
                <div class="ais-row" style="justify-content:space-between;">
                    <div class="ais-row">
                        <button id="aisBtnBatchAi" type="button" class="ais-btn ais-btn-warn">✨ استكمال النواقص للكل
                            (AI)</button>
                        <button id="aisBtnBatchImg" type="button" class="ais-btn ais-btn-info">🖼️ معالجة كل الصور
                            محلياً</button>
                        <button id="aisBtnBatchSave" type="button" class="ais-btn ais-btn-primary">💾 حفظ/تحديث الكل في
                            المتجر</button>
                        <label class="ais-checkbox-label">
                            <input type="checkbox" id="aisAutoNextBatch">
                            <span>سحب الدفعة التالية تلقائياً بعد الحفظ</span>
                        </label>
                    </div>
                    <div class="ais-row">
                        <button id="aisBtnExportXlsx" type="button" class="ais-btn ais-btn-sm">📊 Excel RTL</button>
                        <button id="aisBtnExportCsv" type="button" class="ais-btn ais-btn-sm">📄 CSV</button>
                        <button id="aisBtnExportZip" type="button" class="ais-btn ais-btn-sm">📦 ZIP للصور</button>
                    </div>
                </div>

                <div id="aisProgressWrap" class="ais-progress-wrap" style="margin-top:10px;">
                    <div class="ais-row" style="justify-content:space-between;">
                        <strong id="aisProgressLabel">جارٍ التنفيذ...</strong>
                        <div class="ais-row">
                            <span id="aisProgressStats" class="ais-badge">0 / 0</span>
                            <button id="aisBtnPauseResume" type="button" class="ais-btn ais-btn-sm ais-btn-warn">⏸️
                                إيقاف مؤقت</button>
                            <button id="aisBtnCancelBatch" type="button" class="ais-btn ais-btn-sm ais-btn-danger">⏹️
                                إلغاء</button>
                        </div>
                    </div>
                    <div class="ais-progress-track">
                        <div id="aisProgressFill" class="ais-progress-fill"></div>
                    </div>
                    <div id="aisProgressErrors" class="ais-muted"
                        style="color:var(--ais-danger); white-space:pre-line;"></div>
                </div>
            </div>

            {{-- 4) شريط الصور المصغرة والتنقل السريع --}}
            <div class="ais-card">
                <div class="ais-header" style="margin-bottom:6px;">
                    <div class="ais-row">
                        <h3 class="ais-title" style="font-size:14px;">🗂️ عناصر الدفعة الحالية (<span
                                id="aisItemsCount">0</span>)</h3>
                        <span id="aisActiveIndexBadge" class="ais-badge">—</span>
                    </div>
                    <div class="ais-row">
                        <button id="aisBtnPrevItem" type="button" class="ais-btn ais-btn-sm" disabled>◀ السابق</button>
                        <button id="aisBtnNextItem" type="button" class="ais-btn ais-btn-sm" disabled>التالي ▶</button>
                    </div>
                </div>
                <div id="aisThumbStrip" class="ais-strip">
                    <div class="ais-muted" style="padding:12px;">لا توجد منتجات في مساحة العمل حالياً. اسحب من المتجر أو
                        ارفع صوراً جديدة.</div>
                </div>
            </div>

            {{-- 5) مساحة عمل المنتج النشط --}}
            <div id="aisWorkspaceCard" class="ais-card">
                <div class="ais-header">
                    <div class="ais-row">
                        <h2 class="ais-title" id="aisWorkspaceTitle">🛠️ مساحة عمل المنتج النشط</h2>
                        <span id="aisActiveSourceBadge" class="ais-badge">—</span>
                        <div id="aisActiveIssuesWrap" class="ais-row"></div>
                    </div>
                    <div class="ais-row">
                        <button id="aisBtnRemoveItem" type="button" class="ais-btn ais-btn-sm"
                            title="إزالة من قائمة العمل فقط دون حذف من المتجر">✖️ إزالة من القائمة</button>
                    </div>
                </div>

                <div class="ais-grid-2">
                    {{-- العمود الأيمن: الصور والمعالجة والتدوير --}}
                    <div class="ais-stack">
                        <div class="ais-preview-grid">
                            <div class="ais-preview-box">
                                <span class="ais-preview-tag">قبل (الأصل)</span>
                                <img id="aisBeforeImg" alt="الأصل" style="display:none;" />
                                <span id="aisBeforeEmpty" class="ais-muted">بدون صورة</span>
                            </div>
                            <div class="ais-preview-box">
                                <span class="ais-preview-tag">بعد (اسحب للتدوير)</span>
                                <div id="aisGridOverlay" class="ais-grid-overlay" style="display:none;"></div>
                                <canvas id="aisAfterCanvas" width="500" height="500" class="ais-rotatable"></canvas>
                            </div>
                        </div>

                        {{-- أدوات التدوير والاستقامة --}}
                        <div class="ais-card" style="padding:10px; background:var(--ais-card-alt);">
                            <div class="ais-row" style="justify-content:space-between; margin-bottom:6px;">
                                <span class="ais-label">📐 التدوير وإزالة الميلان: <strong
                                        id="aisAngleLabel">0°</strong></span>
                                <div class="ais-row">
                                    <label class="ais-checkbox-label"><input type="checkbox" id="aisShowGrid"><span>شبكة
                                            الاستقامة</span></label>
                                    <label class="ais-checkbox-label"><input type="checkbox" id="aisAutoZoom"
                                            checked><span>تكبير لإخفاء الزوايا</span></label>
                                </div>
                            </div>
                            <input id="aisAngleSlider" type="range" min="-45" max="45" step="0.5" value="0"
                                style="width:100%;" />
                            <div class="ais-row" style="justify-content:center; margin-top:6px;">
                                <button type="button" class="ais-btn ais-btn-sm" data-rot="-90">-90°</button>
                                <button type="button" class="ais-btn ais-btn-sm" data-rot="-1">-1°</button>
                                <button type="button" class="ais-btn ais-btn-sm" data-rot="0">0°</button>
                                <button type="button" class="ais-btn ais-btn-sm" data-rot="1">+1°</button>
                                <button type="button" class="ais-btn ais-btn-sm" data-rot="90">+90°</button>
                                <button id="aisBtnOpenModal" type="button" class="ais-btn ais-btn-sm ais-btn-info">🎨
                                    استوديو الصور المنبثق</button>
                            </div>
                        </div>

                        {{-- أوضاع معالجة الصورة الـ 3 --}}
                        <div class="ais-card" style="padding:10px; background:var(--ais-card-alt);">
                            <div class="ais-label" style="margin-bottom:6px;">وضع معالجة الصورة:</div>
                            <div class="ais-row" style="margin-bottom:8px;">
                                <label class="ais-checkbox-label"><input type="radio" name="aisImgMode" value="keep_bg"
                                        checked><span>تحسين بنفس الخلفية</span></label>
                                <label class="ais-checkbox-label"><input type="radio" name="aisImgMode"
                                        value="remove_bg"><span>إزالة الخلفية #FFFFFF</span></label>
                                <label class="ais-checkbox-label"><input type="radio" name="aisImgMode"
                                        value="ad_banner"><span>صورة إعلانية للقسم</span></label>
                            </div>
                            <div class="ais-row">
                                <button id="aisBtnLocalEnhance" type="button" class="ais-btn ais-btn-info"
                                    style="flex:1;">⚡ تحسين فوري بالمتصفح</button>
                                <button id="aisBtnAiImage" type="button" class="ais-btn ais-btn-warn" style="flex:1;">✨
                                    معالجة بـ Gemini AI</button>
                            </div>
                            <div class="ais-row" style="margin-top:8px;">
                                <button id="aisBtnReplaceSingleImg" type="button" class="ais-btn ais-btn-sm"
                                    style="flex:1;">📤 رفع/استبدال صورة لهذا المنتج</button>
                                <input id="aisSingleImgInput" type="file" accept="image/*" style="display:none;" />
                            </div>
                        </div>
                    </div>

                    {{-- العمود الأيسر: الذكاء الاصطناعي + الحقول الـ 8 + الحفظ/المقارنة --}}
                    <div class="ais-stack">
                        {{-- أزرار AI الـ 4 + المواصفات الإضافية --}}
                        <div class="ais-card" style="padding:10px; background:var(--ais-card-alt);">
                            <div class="ais-field" style="margin-bottom:8px;">
                                <label class="ais-label" for="aisExtraSpecs">مواصفات إضافية مؤكدة (اختياري — تُرسل
                                    للذكاء الاصطناعي دون تخمين)</label>
                                <input id="aisExtraSpecs" type="text"
                                    placeholder="مثال: الحجم 500 مل، صناعة سعودية، اللون أسود مطفي..." />
                            </div>
                            <div class="ais-row">
                                <button id="aisBtnAiExtract" type="button" class="ais-btn ais-btn-warn">✨ استخراج
                                    البيانات والوصف (AI)</button>
                                <button id="aisBtnAiName" type="button" class="ais-btn">🏷️ تحسين الاسم فقط</button>
                                <button id="aisBtnAiDeep" type="button" class="ais-btn">🔍 تحسين وفحص أعمق</button>
                                <button id="aisBtnAiExpand" type="button" class="ais-btn">📝 توسيع وإثراء الوصف</button>
                            </div>
                        </div>

                        {{-- الحقول الـ 8 الحصرية --}}
                        <div class="ais-grid-fields">
                            <div class="ais-field">
                                <label class="ais-label" for="aisFieldSku">
                                    <span>1. SKU / الباركود</span>
                                    <span id="aisBarcodeStage" class="ais-counter"></span>
                                </label>
                                <input id="aisFieldSku" type="text" placeholder="مثال: 6281006618831" />
                            </div>

                            <div class="ais-field">
                                <label class="ais-label" for="aisFieldCategory"><span>2. التصنيف (تصنيفات
                                        المتجر)</span></label>
                                <select id="aisFieldCategory">
                                    <option value="">اختر التصنيف...</option>
                                </select>
                            </div>

                            <div class="ais-field">
                                <label class="ais-label" for="aisFieldNameAr">
                                    <span>3. الاسم العربي (حتى 60 حرفاً)</span>
                                    <span id="aisCntNameAr" class="ais-counter">0 حرف</span>
                                </label>
                                <input id="aisFieldNameAr" type="text" placeholder="اسم المنتج بالعربية..." />
                            </div>

                            <div class="ais-field">
                                <label class="ais-label" for="aisFieldNameEn">
                                    <span>4. الاسم الإنجليزي</span>
                                    <span id="aisCntNameEn" class="ais-counter">0 حرف</span>
                                </label>
                                <input id="aisFieldNameEn" type="text" dir="ltr"
                                    placeholder="Product Name in English..." />
                            </div>

                            <div class="ais-field">
                                <label class="ais-label" for="aisFieldShortAr">
                                    <span>5. الوصف المختصر (عربي — 100–150 كلمة)</span>
                                    <span id="aisCntShortAr" class="ais-counter">0 كلمة | 0 حرف</span>
                                </label>
                                <textarea id="aisFieldShortAr" rows="4"
                                    placeholder="الوصف المختصر بالعربية..."></textarea>
                            </div>

                            <div class="ais-field">
                                <label class="ais-label" for="aisFieldShortEn">
                                    <span>6. الوصف المختصر (إنجليزي — 100–150 كلمة)</span>
                                    <span id="aisCntShortEn" class="ais-counter">0 كلمة | 0 حرف</span>
                                </label>
                                <textarea id="aisFieldShortEn" rows="4" dir="ltr"
                                    placeholder="Short description in English..."></textarea>
                            </div>

                            <div class="ais-field">
                                <label class="ais-label" for="aisFieldDescAr">
                                    <span>7. الوصف الكامل (عربي — 200–300 كلمة)</span>
                                    <span id="aisCntDescAr" class="ais-counter">0 كلمة | 0 حرف</span>
                                </label>
                                <textarea id="aisFieldDescAr" rows="6"
                                    placeholder="الوصف الكامل بالعربية..."></textarea>
                            </div>

                            <div class="ais-field">
                                <label class="ais-label" for="aisFieldDescEn">
                                    <span>8. الوصف الكامل (إنجليزي — 200–300 كلمة)</span>
                                    <span id="aisCntDescEn" class="ais-counter">0 كلمة | 0 حرف</span>
                                </label>
                                <textarea id="aisFieldDescEn" rows="6" dir="ltr"
                                    placeholder="Full description in English..."></textarea>
                            </div>
                        </div>

                        {{-- لوحة الحفظ / المقارنة المباشرة في المتجر --}}
                        <div id="aisNewSavePanel" class="ais-row" style="justify-content:flex-end; display:none;">
                            <button id="aisBtnSaveNew" type="button" class="ais-btn ais-btn-primary">
                                💾 حفظ كمنتج جديد في المتجر
                            </button>
                        </div>

                        <div id="aisDiffPanel" class="ais-diff-box" style="display:none;">
                            <div class="ais-row" style="justify-content:space-between;">
                                <strong>⚖️ مقارنة سريعة: الحالي في المتجر vs المقترح الجديد</strong>
                                <div class="ais-row">
                                    <button id="aisBtnDiffSelectChanged" type="button" class="ais-btn ais-btn-sm">تحديد
                                        المعدّلة فقط</button>
                                    <button id="aisBtnDiffSelectAll" type="button" class="ais-btn ais-btn-sm">تحديد
                                        الكل</button>
                                    <button id="aisBtnSaveUpdate" type="button" class="ais-btn ais-btn-primary">✅ تحديث
                                        الحقول المختارة في المتجر</button>
                                </div>
                            </div>
                            <p class="ais-muted" style="margin:4px 0 0;">محمي تلقائياً: لن يتم تعديل السعر أو المخزون أو
                                الرابط (Slug) أو الصور الثانوية [1..n].</p>
                            <div style="overflow-x:auto;">
                                <table class="ais-diff-table">
                                    <thead>
                                        <tr>
                                            <th style="width:36px;">تحديث</th>
                                            <th style="width:130px;">الحقل</th>
                                            <th>الحالي في المتجر</th>
                                            <th>المقترح الجديد</th>
                                        </tr>
                                    </thead>
                                    <tbody id="aisDiffBody"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- 6) جدول المراجعة للأعمدة الـ 8 مع البحث --}}
            <div class="ais-card">
                <div class="ais-header">
                    <h2 class="ais-title">📋 جدول مراجعة الدفعة (الأعمدة الـ 8)</h2>
                    <input id="aisTableSearch" type="text" placeholder="فلترة جدول المراجعة..."
                        style="max-width:260px;" />
                </div>
                <div class="ais-table-wrap">
                    <table class="ais-table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>الصورة</th>
                                <th>SKU / باركود</th>
                                <th>التصنيف</th>
                                <th>الاسم العربي</th>
                                <th>الاسم الإنجليزي</th>
                                <th>المختصر (عربي/إنجليزي)</th>
                                <th>الكامل (عربي/إنجليزي)</th>
                                <th>الحالة</th>
                            </tr>
                        </thead>
                        <tbody id="aisReviewBody">
                            <tr>
                                <td colspan="9" class="ais-muted" style="text-align:center; padding:18px;">لا توجد صفوف
                                    للعرض.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- النافذة المنبثقة: استوديو الصور المحلي --}}
        <div id="aisModalBackdrop" class="ais-modal-backdrop" role="dialog" aria-modal="true">
            <div class="ais-modal">
                <div class="ais-header">
                    <h3 class="ais-title">🎨 استوديو تعديل الصورة (تبييض محلي + فرشاة + تدوير)</h3>
                    <button id="aisBtnCloseModal" type="button" class="ais-btn ais-btn-sm">✖️ إغلاق</button>
                </div>

                <div class="ais-row" style="justify-content:center; margin-bottom:10px;">
                    <button id="aisModalModeRotate" type="button" class="ais-btn ais-btn-sm ais-active">🔄 وضع التدوير
                        بالسحب</button>
                    <button id="aisModalModeBrush" type="button" class="ais-btn ais-btn-sm">🖌️ فرشاة التبييض
                        (#FFFFFF)</button>

                    <label class="ais-muted">حجم الفرشاة:</label>
                    <input id="aisBrushSize" type="range" min="6" max="90" value="28" style="width:100px;" />

                    <label class="ais-muted">حساسية تبييض الخلفية:</label>
                    <input id="aisWhitenSens" type="range" min="5" max="90" value="32" style="width:110px;" />
                    <button id="aisBtnApplyWhiten" type="button" class="ais-btn ais-btn-sm ais-btn-info">⚪ تبييض الخلفية
                        #FFFFFF</button>
                </div>

                <div class="ais-modal-canvas-wrap">
                    <canvas id="aisModalCanvas" width="800" height="800"></canvas>
                </div>

                <div class="ais-row" style="justify-content:space-between; margin-top:12px;">
                    <div class="ais-row">
                        <button id="aisBtnModalUndo" type="button" class="ais-btn ais-btn-sm" disabled>↩️ تراجع
                            (Undo)</button>
                        <button id="aisBtnModalReset" type="button" class="ais-btn ais-btn-sm">🔄 إعادة للأصل</button>
                    </div>
                    <div class="ais-row">
                        <button id="aisBtnModalCancel" type="button" class="ais-btn">إلغاء</button>
                        <button id="aisBtnModalSave" type="button" class="ais-btn ais-btn-primary">✅ حفظ
                            التعديلات</button>
                    </div>
                </div>
            </div>
        </div>

        <div id="aisToast" class="ais-toast"></div>
    </div>

    <script>
        (function () {
            'use strict';

            // لا استخدام لـ localStorage ولا مفتاح Gemini في المتصفح — كل الطلبات تمر عبر الخادم مع X-CSRF-TOKEN
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

            const state = {
                categories: [],
                items: [],
                activeIdx: -1,
                page: 1,
                lastPage: 1,
                total: 0,
                lastQuery: null,
                batch: {
                    running: false,
                    paused: false,
                    cancelled: false,
                },
                modal: {
                    open: false,
                    tool: 'rotate', // rotate | brush
                    history: [],
                    baseCanvas: null,
                    drawing: false,
                    dragging: false,
                    lastAngle: 0,
                    rotation: 0,
                },
                previewDrag: {
                    active: false,
                    startAngle: 0,
                    baseRotation: 0,
                },
            };

            const $ = (id) => document.getElementById(id);

            // ============================================================
            // أدوات مساعدة عامة
            // ============================================================
            let toastTimer = null;
            function showToast(msg, type = 'ok') {
                const el = $('aisToast');
                el.textContent = msg;
                el.className = 'ais-toast show ' + type;
                clearTimeout(toastTimer);
                toastTimer = setTimeout(() => { el.className = 'ais-toast'; }, 4200);
            }

            function escapeHtml(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;').replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
            }

            function countWords(str) {
                const cleaned = String(str || '').trim();
                if (!cleaned) return 0;
                return cleaned.split(/\s+/).filter(Boolean).length;
            }

            function sleep(ms) {
                return new Promise((r) => setTimeout(r, ms));
            }

            function updateQuotaBadge(quota) {
                if (!quota) return;
                const el = $('aisQuotaBadge');
                if (quota.limit > 0) {
                    el.textContent = `رصيد AI اليوم: ${quota.used} / ${quota.limit} (متبقي ${quota.remaining})`;
                    el.className = 'ais-badge ' + (quota.remaining <= 5 ? 'ais-badge-danger' : 'ais-badge-info');
                } else {
                    el.textContent = `طلبات AI اليوم: ${quota.used}`;
                }
            }

            function loadExternalScript(src, globalName) {
                if (window[globalName]) return Promise.resolve(window[globalName]);
                return new Promise((resolve, reject) => {
                    const existing = document.querySelector(`script[data-ais-lib="${globalName}"]`);
                    if (existing) {
                        existing.addEventListener('load', () => resolve(window[globalName]));
                        existing.addEventListener('error', reject);
                        return;
                    }
                    const s = document.createElement('script');
                    s.src = src;
                    s.dataset.aisLib = globalName;
                    s.onload = () => resolve(window[globalName]);
                    s.onerror = () => reject(new Error('تعذّر تحميل المكتبة: ' + globalName));
                    document.head.appendChild(s);
                });
            }

            function computeIssues(item) {
                const issues = [];
                if (!String(item.nameEn || '').trim()) issues.push('الاسم الإنجليزي ناقص');
                if (!String(item.shortAr || '').trim()) issues.push('الوصف المختصر العربي ناقص');
                if (!String(item.shortEn || '').trim()) issues.push('الوصف المختصر الإنجليزي ناقص');
                if (!String(item.descAr || '').trim()) issues.push('الوصف الكامل العربي ناقص');
                if (!String(item.descEn || '').trim()) issues.push('الوصف الكامل الإنجليزي ناقص');
                if (!String(item.sku || '').trim() && !String(item.barcode || '').trim()) issues.push('بدون SKU/باركود');
                if (!item.processedDataUrl && !item.imageUrl && !item.imageProxyUrl) issues.push('بدون صورة رئيسية');
                return issues;
            }

            function getOutputSettings() {
                return {
                    size: parseInt($('aisOutSize').value, 10) || 1000,
                    format: $('aisOutFormat').value || 'image/webp',
                    paddingPct: Math.min(25, Math.max(0, parseFloat($('aisOutPadding').value) || 0)),
                    naming: $('aisOutNaming').value || 'sku',
                };
            }

            function formatExt(mime) {
                if (mime === 'image/jpeg') return 'jpg';
                if (mime === 'image/png') return 'png';
                return 'webp';
            }

            function getSelectedImageMode() {
                const checked = document.querySelector('#aiStudioRoot input[name="aisImgMode"]:checked');
                return checked ? checked.value : 'keep_bg';
            }

            // ============================================================
            // قراءة الباركود تلقائياً بـ 3 مراحل: اسم الملف -> BarcodeDetector -> ZXing
            // ============================================================
            function extractBarcodeFromFilename(filename) {
                const base = String(filename || '').replace(/\.[^.]+$/, '');
                const matches = base.match(/\d{8,14}/g);
                if (!matches) return null;
                // تفضيل EAN-13 أو UPC-A
                return matches.find((m) => m.length === 13 || m.length === 12) || matches[0];
            }

            async function detectBarcode3Stages(file, dataUrl) {
                // المرحلة 1: من اسم الملف
                const fromName = extractBarcodeFromFilename(file?.name);
                if (fromName) return { code: fromName, stage: 'اسم الملف' };

                const img = await loadImageElement(dataUrl);

                // المرحلة 2: BarcodeDetector المدمج بالمتصفح
                if ('BarcodeDetector' in window) {
                    try {
                        const detector = new window.BarcodeDetector({
                            formats: ['ean_13', 'ean_8', 'upc_a', 'upc_e', 'code_128', 'code_39', 'itf'],
                        });
                        const found = await detector.detect(img);
                        if (found && found.length > 0 && found[0].rawValue) {
                            return { code: String(found[0].rawValue).trim(), stage: 'BarcodeDetector' };
                        }
                    } catch (_) { /* ننتقل للمرحلة 3 */ }
                }

                // المرحلة 3: ZXing
                try {
                    const ZXing = await loadExternalScript(
                        'https://unpkg.com/@zxing/library@0.21.3/umd/index.min.js',
                        'ZXing'
                    );
                    if (ZXing && ZXing.BrowserMultiFormatReader) {
                        const reader = new ZXing.BrowserMultiFormatReader();
                        const result = await reader.decodeFromImageElement(img);
                        if (result && result.getText) {
                            return { code: String(result.getText()).trim(), stage: 'ZXing' };
                        }
                    }
                } catch (_) { /* لا يوجد باركود مقروء محلياً */ }

                return { code: '', stage: '' };
            }

            // ============================================================
            // تحميل الصور ومعالجتها عبر Canvas (بدون مشاكل CORS عبر image-proxy)
            // ============================================================
            function loadImageElement(src) {
                return new Promise((resolve, reject) => {
                    const img = new Image();
                    img.crossOrigin = 'anonymous';
                    img.onload = () => resolve(img);
                    img.onerror = () => reject(new Error('تعذّر تحميل الصورة'));
                    img.src = src;
                });
            }

            async function ensureItemSourceImage(item) {
                if (item._sourceImg) return item._sourceImg;
                const src = item.editedSourceDataUrl || item.rawDataUrl || item.imageProxyUrl || item.imageUrl;
                if (!src) return null;
                try {
                    const img = await loadImageElement(src);
                    item._sourceImg = img;
                    return img;
                } catch (_) {
                    return null;
                }
            }

            async function imageToBase64Parts(item) {
                const img = await ensureItemSourceImage(item);
                if (!img) return null;
                const maxSide = 1400;
                const scale = Math.min(maxSide / Math.max(img.naturalWidth || img.width, 1), maxSide / Math.max(img.naturalHeight || img.height, 1), 1);
                const w = Math.max(1, Math.round((img.naturalWidth || img.width) * scale));
                const h = Math.max(1, Math.round((img.naturalHeight || img.height) * scale));
                const c = document.createElement('canvas');
                c.width = w; c.height = h;
                const ctx = c.getContext('2d');
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, w, h);
                ctx.drawImage(img, 0, 0, w, h);
                const dataUrl = c.toDataURL('image/jpeg', 0.9);
                return {
                    mime_type: 'image/jpeg',
                    data: dataUrl.split(',')[1],
                };
            }

            /** تبييض الخلفية محلياً (#FFFFFF) باستخدام flood-fill من الحواف حسب الحساسية */
            function whitenBackgroundOnCanvas(canvas, sensitivity = 32) {
                const ctx = canvas.getContext('2d', { willReadFrequently: true });
                const w = canvas.width, h = canvas.height;
                const imgData = ctx.getImageData(0, 0, w, h);
                const d = imgData.data;

                // أخذ متوسط لون الزوايا الأربع كمرجع للخلفية
                const corners = [
                    0,
                    (w - 1) * 4,
                    ((h - 1) * w) * 4,
                    ((h - 1) * w + (w - 1)) * 4,
                ];
                let br = 0, bg = 0, bb = 0;
                for (const p of corners) { br += d[p]; bg += d[p + 1]; bb += d[p + 2]; }
                br /= 4; bg /= 4; bb /= 4;

                const threshold = sensitivity * 2.2;
                const visited = new Uint8Array(w * h);
                const queue = new Int32Array(w * h);
                let head = 0, tail = 0;

                const pushIfMatch = (x, y) => {
                    const idx = y * w + x;
                    if (visited[idx]) return;
                    const p = idx * 4;
                    const dist = Math.hypot(d[p] - br, d[p + 1] - bg, d[p + 2] - bb);
                    const lum = 0.299 * d[p] + 0.587 * d[p + 1] + 0.114 * d[p + 2];
                    if (dist <= threshold || lum >= 255 - sensitivity * 0.45) {
                        visited[idx] = 1;
                        queue[tail++] = idx;
                    }
                };

                for (let x = 0; x < w; x++) { pushIfMatch(x, 0); pushIfMatch(x, h - 1); }
                for (let y = 0; y < h; y++) { pushIfMatch(0, y); pushIfMatch(w - 1, y); }

                while (head < tail) {
                    const idx = queue[head++];
                    const p = idx * 4;
                    d[p] = 255; d[p + 1] = 255; d[p + 2] = 255; d[p + 3] = 255;
                    const x = idx % w;
                    const y = (idx - x) / w;
                    if (x > 0) pushIfMatch(x - 1, y);
                    if (x + 1 < w) pushIfMatch(x + 1, y);
                    if (y > 0) pushIfMatch(x, y - 1);
                    if (y + 1 < h) pushIfMatch(x, y + 1);
                }

                ctx.putImageData(imgData, 0, 0);
            }

            /** توليد الصورة المربعة النهائية (مع التدوير، التكبير التلقائي للزوايا، الهامش، وصيغة WebP/JPEG/PNG) */
            async function renderItemCanvas(item, targetCanvas = null, applyWhiten = false) {
                const img = await ensureItemSourceImage(item);
                const settings = getOutputSettings();
                const size = targetCanvas ? targetCanvas.width : settings.size;
                const canvas = targetCanvas || document.createElement('canvas');
                if (!targetCanvas) { canvas.width = size; canvas.height = size; }
                const ctx = canvas.getContext('2d');

                ctx.save();
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, size, size);

                if (!img) {
                    ctx.fillStyle = '#94a3b8';
                    ctx.font = 'bold 16px sans-serif';
                    ctx.textAlign = 'center';
                    ctx.fillText('بدون صورة', size / 2, size / 2);
                    ctx.restore();
                    return null;
                }

                const iw = img.naturalWidth || img.width;
                const ih = img.naturalHeight || img.height;
                const rad = ((item.rotation || 0) * Math.PI) / 180;
                const padPx = Math.round(size * (settings.paddingPct / 100));
                const avail = Math.max(10, size - padPx * 2);

                let scale = Math.min(avail / iw, avail / ih);
                if (item.autoZoom && Math.abs(item.rotation || 0) > 0.1) {
                    const absRad = Math.abs(rad % (Math.PI / 2));
                    const zoomBoost = Math.cos(absRad) + Math.sin(absRad);
                    scale *= Math.min(zoomBoost, 1.35);
                }

                ctx.translate(size / 2, size / 2);
                ctx.rotate(rad);
                ctx.imageSmoothingEnabled = true;
                ctx.imageSmoothingQuality = 'high';
                ctx.drawImage(img, (-iw * scale) / 2, (-ih * scale) / 2, iw * scale, ih * scale);
                ctx.restore();

                if (applyWhiten) {
                    whitenBackgroundOnCanvas(canvas, parseInt($('aisWhitenSens').value, 10) || 32);
                }

                if (!targetCanvas) {
                    const dataUrl = canvas.toDataURL(settings.format, 0.9);
                    item.processedDataUrl = dataUrl;
                    return dataUrl;
                }
                return null;
            }

            // ============================================================
            // إنشاء كائن منتج موحد (سواء مسحوب من المتجر أو جديد)
            // ============================================================
            function createItemFromStore(p) {
                const item = {
                    uid: 'store-' + p.product_id + '-' + Math.random().toString(36).slice(2, 7),
                    product_id: p.product_id,
                    sku: p.sku || '',
                    barcode: p.barcode || p.sku || '',
                    category_id: p.category_id || '',
                    category: p.category || '',
                    nameAr: p.nameAr || '',
                    nameEn: p.nameEn || '',
                    shortAr: p.shortAr || '',
                    shortEn: p.shortEn || '',
                    descAr: p.descAr || '',
                    descEn: p.descEn || '',
                    imageUrl: p.imageUrl || null,
                    imageProxyUrl: p.imageProxyUrl || null,
                    rawDataUrl: null,
                    editedSourceDataUrl: null,
                    processedDataUrl: null,
                    imageModified: false,
                    rotation: 0,
                    autoZoom: true,
                    barcodeStage: '',
                    originalFileName: '',
                    saved: false,
                    modified: false,
                    original: {
                        sku: p.sku || '',
                        barcode: p.barcode || '',
                        category_id: p.category_id || '',
                        category: p.category || '',
                        nameAr: p.nameAr || '',
                        nameEn: p.nameEn || '',
                        shortAr: p.shortAr || '',
                        shortEn: p.shortEn || '',
                        descAr: p.descAr || '',
                        descEn: p.descEn || '',
                        imageUrl: p.imageUrl || null,
                    },
                    checkedFields: {
                        nameAr: false,
                        nameEn: false,
                        shortAr: false,
                        shortEn: false,
                        descAr: false,
                        descEn: false,
                        sku_barcode: false,
                        category: false,
                        image: false,
                    },
                    issues: p.issues || [],
                    isComplete: !!p.isComplete,
                };
                return item;
            }

            function createNewItem(fileName = '', rawDataUrl = null) {
                const item = {
                    uid: 'new-' + Date.now() + '-' + Math.random().toString(36).slice(2, 7),
                    product_id: null,
                    sku: '',
                    barcode: '',
                    category_id: '',
                    category: '',
                    nameAr: fileName ? fileName.replace(/\.[^.]+$/, '').replace(/[_-]+/g, ' ').trim() : '',
                    nameEn: '',
                    shortAr: '',
                    shortEn: '',
                    descAr: '',
                    descEn: '',
                    imageUrl: null,
                    imageProxyUrl: null,
                    rawDataUrl,
                    editedSourceDataUrl: null,
                    processedDataUrl: null,
                    imageModified: !!rawDataUrl,
                    rotation: 0,
                    autoZoom: true,
                    barcodeStage: '',
                    originalFileName: fileName,
                    saved: false,
                    modified: true,
                    original: null,
                    checkedFields: {},
                    issues: [],
                    isComplete: false,
                };
                item.issues = computeIssues(item);
                return item;
            }

            // ============================================================
            // عرض الواجهة وتحديث الحالات
            // ============================================================
            function getCategoryLabel(catId) {
                const found = state.categories.find((c) => String(c.id) === String(catId));
                return found ? found.label.replace(/^—\s*/g, '') : '';
            }

            function syncAutoCheckedFields(item) {
                if (!item || !item.product_id || !item.original) return;
                const o = item.original;
                item.checkedFields.nameAr = (item.nameAr || '').trim() !== (o.nameAr || '').trim() && !!(item.nameAr || '').trim();
                item.checkedFields.nameEn = (item.nameEn || '').trim() !== (o.nameEn || '').trim();
                item.checkedFields.shortAr = (item.shortAr || '').trim() !== (o.shortAr || '').trim();
                item.checkedFields.shortEn = (item.shortEn || '').trim() !== (o.shortEn || '').trim();
                item.checkedFields.descAr = (item.descAr || '').trim() !== (o.descAr || '').trim();
                item.checkedFields.descEn = (item.descEn || '').trim() !== (o.descEn || '').trim();
                item.checkedFields.sku_barcode = (item.sku || '').trim() !== (o.sku || '').trim();
                item.checkedFields.category = String(item.category_id || '') !== String(o.category_id || '') && !!item.category_id;
                item.checkedFields.image = !!item.imageModified && !!item.processedDataUrl;
            }

            function renderStrip() {
                const strip = $('aisThumbStrip');
                $('aisItemsCount').textContent = state.items.length;
                $('aisBtnPrevItem').disabled = state.activeIdx <= 0;
                $('aisBtnNextItem').disabled = state.activeIdx < 0 || state.activeIdx >= state.items.length - 1;
                $('aisActiveIndexBadge').textContent = state.activeIdx >= 0
                    ? `${state.activeIdx + 1} / ${state.items.length}`
                    : '—';

                if (state.items.length === 0) {
                    strip.innerHTML = '<div class="ais-muted" style="padding:12px;">لا توجد منتجات في مساحة العمل حالياً. اسحب من المتجر أو ارفع صوراً جديدة.</div>';
                    return;
                }

                strip.innerHTML = state.items.map((item, idx) => {
                    const thumbSrc = item.processedDataUrl || item.rawDataUrl || item.imageUrl || '';
                    const issues = computeIssues(item);
                    let badgeHtml = '';
                    if (item.saved) {
                        badgeHtml = '<span class="ais-badge ais-badge-ok">✅ محفوظ</span>';
                    } else if (issues.length === 0) {
                        badgeHtml = '<span class="ais-badge ais-badge-ok">مكتمل</span>';
                    } else {
                        badgeHtml = `<span class="ais-badge ais-badge-warn">${issues.length} نواقص</span>`;
                    }
                    const tag = item.product_id ? `#${item.product_id}` : 'جديد';
                    return `
                    <div class="ais-thumb-card ${idx === state.activeIdx ? 'active' : ''}" data-idx="${idx}">
                        <div class="ais-thumb-img-wrap">
                            ${thumbSrc ? `<img src="${escapeHtml(thumbSrc)}" alt="" loading="lazy">` : '<span class="ais-muted">بدون صورة</span>'}
                        </div>
                        <div class="ais-thumb-name" title="${escapeHtml(item.nameAr || 'بدون اسم')}">${escapeHtml(item.nameAr || 'منتج بدون اسم')}</div>
                        <div class="ais-row" style="justify-content:space-between;">
                            <span class="ais-muted" style="font-size:11px;">${tag}</span>
                            ${badgeHtml}
                        </div>
                    </div>
                `;
                }).join('');

                strip.querySelectorAll('.ais-thumb-card').forEach((card) => {
                    card.addEventListener('click', () => selectItem(parseInt(card.dataset.idx, 10)));
                });
            }

            function updateCounters() {
                const nameAr = $('aisFieldNameAr').value;
                const nameEn = $('aisFieldNameEn').value;
                const shortAr = $('aisFieldShortAr').value;
                const shortEn = $('aisFieldShortEn').value;
                const descAr = $('aisFieldDescAr').value;
                const descEn = $('aisFieldDescEn').value;

                const nArLen = nameAr.trim().length;
                const cntNameAr = $('aisCntNameAr');
                cntNameAr.textContent = `${nArLen} / 60 حرف`;
                cntNameAr.className = 'ais-counter ' + (nArLen === 0 ? '' : nArLen <= 60 ? 'ok' : 'warn');

                $('aisCntNameEn').textContent = `${nameEn.trim().length} حرف`;

                const setWordCounter = (id, text, minW, maxW) => {
                    const w = countWords(text);
                    const c = text.trim().length;
                    const el = $(id);
                    el.textContent = `${w} كلمة | ${c} حرف`;
                    el.className = 'ais-counter ' + (w === 0 ? '' : (w >= minW && w <= maxW ? 'ok' : 'warn'));
                };
                setWordCounter('aisCntShortAr', shortAr, 100, 150);
                setWordCounter('aisCntShortEn', shortEn, 100, 150);
                setWordCounter('aisCntDescAr', descAr, 200, 300);
                setWordCounter('aisCntDescEn', descEn, 200, 300);
            }

            function renderDiffPanel(item) {
                const newPanel = $('aisNewSavePanel');
                const diffPanel = $('aisDiffPanel');

                if (!item) {
                    newPanel.style.display = 'none';
                    diffPanel.style.display = 'none';
                    return;
                }

                if (!item.product_id) {
                    newPanel.style.display = 'flex';
                    diffPanel.style.display = 'none';
                    return;
                }

                newPanel.style.display = 'none';
                diffPanel.style.display = 'block';

                const o = item.original || {};
                const rows = [
                    { key: 'nameAr', label: 'الاسم العربي', oldVal: o.nameAr, newVal: item.nameAr },
                    { key: 'nameEn', label: 'الاسم الإنجليزي', oldVal: o.nameEn, newVal: item.nameEn },
                    { key: 'shortAr', label: 'الوصف المختصر (عربي)', oldVal: o.shortAr, newVal: item.shortAr },
                    { key: 'shortEn', label: 'الوصف المختصر (إنجليزي)', oldVal: o.shortEn, newVal: item.shortEn },
                    { key: 'descAr', label: 'الوصف الكامل (عربي)', oldVal: o.descAr, newVal: item.descAr },
                    { key: 'descEn', label: 'الوصف الكامل (إنجليزي)', oldVal: o.descEn, newVal: item.descEn },
                    { key: 'sku_barcode', label: 'SKU / الباركود', oldVal: o.sku || o.barcode, newVal: item.sku },
                    { key: 'category', label: 'التصنيف', oldVal: o.category || getCategoryLabel(o.category_id), newVal: getCategoryLabel(item.category_id) || item.category },
                    { key: 'image', label: 'الصورة الرئيسية', oldVal: o.imageUrl ? 'صورة حالية في المتجر' : 'بدون صورة', newVal: item.imageModified ? 'صورة معالجة جديدة (جاهزة للرفع)' : 'بدون تغيير' },
                ];

                $('aisDiffBody').innerHTML = rows.map((r) => {
                    const changed = r.key === 'image'
                        ? (item.imageModified && !!item.processedDataUrl)
                        : String(r.oldVal || '').trim() !== String(r.newVal || '').trim();
                    const checked = item.checkedFields[r.key] ? 'checked' : '';
                    return `
                    <tr style="${changed ? 'background:var(--ais-info-bg);' : ''}">
                        <td><input type="checkbox" data-diff-key="${r.key}" ${checked} style="width:auto;accent-color:var(--ais-primary);"></td>
                        <td><strong>${r.label}</strong>${changed ? ' <span class="ais-badge ais-badge-info">معدّل</span>' : ''}</td>
                        <td><div class="ais-diff-val">${escapeHtml(r.oldVal || '—')}</div></td>
                        <td><div class="ais-diff-val">${escapeHtml(r.newVal || '—')}</div></td>
                    </tr>
                `;
                }).join('');

                $('aisDiffBody').querySelectorAll('input[data-diff-key]').forEach((cb) => {
                    cb.addEventListener('change', () => {
                        item.checkedFields[cb.dataset.diffKey] = cb.checked;
                    });
                });
            }

            function renderReviewTable() {
                const tbody = $('aisReviewBody');
                const q = ($('aisTableSearch').value || '').trim().toLowerCase();
                const filtered = state.items
                    .map((item, idx) => ({ item, idx }))
                    .filter(({ item }) => {
                        if (!q) return true;
                        const hay = [item.sku, item.nameAr, item.nameEn, item.shortAr, item.descAr, getCategoryLabel(item.category_id)].join(' ').toLowerCase();
                        return hay.includes(q);
                    });

                if (filtered.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="9" class="ais-muted" style="text-align:center; padding:18px;">لا توجد صفوف مطابقة.</td></tr>';
                    return;
                }

                tbody.innerHTML = filtered.map(({ item, idx }) => {
                    const thumb = item.processedDataUrl || item.rawDataUrl || item.imageUrl || '';
                    const issues = computeIssues(item);
                    const statusBadge = item.saved
                        ? '<span class="ais-badge ais-badge-ok">✅ محفوظ</span>'
                        : (issues.length === 0
                            ? '<span class="ais-badge ais-badge-ok">مكتمل</span>'
                            : `<span class="ais-badge ais-badge-warn" title="${escapeHtml(issues.join(' • '))}">${issues.length} نواقص</span>`);
                    return `
                    <tr class="${idx === state.activeIdx ? 'active' : ''}" data-row-idx="${idx}">
                        <td>${item.product_id ? '#' + item.product_id : (idx + 1)}</td>
                        <td>${thumb ? `<img src="${escapeHtml(thumb)}" style="width:36px;height:36px;object-fit:contain;background:#fff;border-radius:6px;border:1px solid var(--ais-border);">` : '—'}</td>
                        <td><div class="ais-cell-clip">${escapeHtml(item.sku || '—')}</div></td>
                        <td><div class="ais-cell-clip">${escapeHtml(getCategoryLabel(item.category_id) || item.category || '—')}</div></td>
                        <td><div class="ais-cell-clip" title="${escapeHtml(item.nameAr)}">${escapeHtml(item.nameAr || '—')}</div></td>
                        <td><div class="ais-cell-clip" title="${escapeHtml(item.nameEn)}">${escapeHtml(item.nameEn || '—')}</div></td>
                        <td><div class="ais-cell-clip">${countWords(item.shortAr)}ع / ${countWords(item.shortEn)}E كلمة</div></td>
                        <td><div class="ais-cell-clip">${countWords(item.descAr)}ع / ${countWords(item.descEn)}E كلمة</div></td>
                        <td>${statusBadge}</td>
                    </tr>
                `;
                }).join('');

                tbody.querySelectorAll('tr[data-row-idx]').forEach((tr) => {
                    tr.addEventListener('click', () => selectItem(parseInt(tr.dataset.rowIdx, 10)));
                });
            }

            async function renderWorkspace() {
                const item = state.items[state.activeIdx];
                if (!item) {
                    $('aisWorkspaceTitle').textContent = '🛠️ مساحة عمل المنتج النشط';
                    $('aisActiveSourceBadge').textContent = 'لا يوجد منتج محدد';
                    $('aisActiveIssuesWrap').innerHTML = '';
                    $('aisBeforeImg').style.display = 'none';
                    $('aisBeforeEmpty').style.display = 'block';
                    const ctx = $('aisAfterCanvas').getContext('2d');
                    ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, 500, 500);
                    ['aisFieldSku', 'aisFieldNameAr', 'aisFieldNameEn', 'aisFieldShortAr', 'aisFieldShortEn', 'aisFieldDescAr', 'aisFieldDescEn'].forEach((id) => { $(id).value = ''; });
                    $('aisFieldCategory').value = '';
                    $('aisBarcodeStage').textContent = '';
                    renderDiffPanel(null);
                    updateCounters();
                    return;
                }

                $('aisWorkspaceTitle').textContent = item.product_id
                    ? `🛠️ تعديل منتج المتجر #${item.product_id}`
                    : '🛠️ منتج جديد (لم يُحفظ بعد)';
                $('aisActiveSourceBadge').textContent = item.product_id ? 'منتج من المتجر' : 'منتج جديد';
                $('aisActiveSourceBadge').className = 'ais-badge ' + (item.product_id ? 'ais-badge-info' : 'ais-badge-warn');

                const issues = computeIssues(item);
                $('aisActiveIssuesWrap').innerHTML = issues.length === 0
                    ? '<span class="ais-badge ais-badge-ok">✅ مكتمل بدون نواقص</span>'
                    : issues.map((iss) => `<span class="ais-badge ais-badge-warn">${escapeHtml(iss)}</span>`).join('');

                // الحقول الـ 8
                $('aisFieldSku').value = item.sku || '';
                $('aisBarcodeStage').textContent = item.barcodeStage ? `قُرئ عبر: ${item.barcodeStage}` : '';
                $('aisFieldCategory').value = item.category_id ? String(item.category_id) : '';
                $('aisFieldNameAr').value = item.nameAr || '';
                $('aisFieldNameEn').value = item.nameEn || '';
                $('aisFieldShortAr').value = item.shortAr || '';
                $('aisFieldShortEn').value = item.shortEn || '';
                $('aisFieldDescAr').value = item.descAr || '';
                $('aisFieldDescEn').value = item.descEn || '';
                updateCounters();

                // التدوير
                $('aisAngleSlider').value = Math.max(-45, Math.min(45, item.rotation || 0));
                $('aisAngleLabel').textContent = `${Number(item.rotation || 0).toFixed(1).replace(/\.0$/, '')}°`;
                $('aisAutoZoom').checked = item.autoZoom !== false;

                // معاينة قبل
                const beforeSrc = item.rawDataUrl || item.imageUrl || '';
                if (beforeSrc) {
                    $('aisBeforeImg').src = beforeSrc;
                    $('aisBeforeImg').style.display = 'block';
                    $('aisBeforeEmpty').style.display = 'none';
                } else {
                    $('aisBeforeImg').style.display = 'none';
                    $('aisBeforeEmpty').style.display = 'block';
                }

                // معاينة بعد
                await renderItemCanvas(item, $('aisAfterCanvas'), false);

                renderDiffPanel(item);
            }

            async function selectItem(idx) {
                if (idx < 0 || idx >= state.items.length) return;
                state.activeIdx = idx;
                renderStrip();
                renderReviewTable();
                await renderWorkspace();
            }

            function bindFieldEdits() {
                const map = [
                    ['aisFieldSku', 'sku'],
                    ['aisFieldCategory', 'category_id'],
                    ['aisFieldNameAr', 'nameAr'],
                    ['aisFieldNameEn', 'nameEn'],
                    ['aisFieldShortAr', 'shortAr'],
                    ['aisFieldShortEn', 'shortEn'],
                    ['aisFieldDescAr', 'descAr'],
                    ['aisFieldDescEn', 'descEn'],
                ];
                map.forEach(([elId, key]) => {
                    const ev = elId === 'aisFieldCategory' ? 'change' : 'input';
                    $(elId).addEventListener(ev, () => {
                        const item = state.items[state.activeIdx];
                        if (!item) return;
                        item[key] = $(elId).value;
                        if (key === 'sku') item.barcode = item.sku;
                        if (key === 'category_id') item.category = getCategoryLabel(item.category_id);
                        item.modified = true;
                        item.saved = false;
                        syncAutoCheckedFields(item);
                        updateCounters();
                        renderDiffPanel(item);
                        renderStrip();
                        renderReviewTable();
                    });
                });
            }

            // ============================================================
            // الاتصال بالخادم: التصنيفات، سحب المنتجات، Gemini AI، الحفظ والتحديث
            // ============================================================
            async function fetchCategories() {
                const r = await fetch('/admin-ai-studio/categories', { headers: { 'Accept': 'application/json' } });
                if (!r.ok) return;
                const json = await r.json();
                state.categories = json.categories || [];
                updateQuotaBadge(json.quota);

                const fillSelect = (sel) => {
                    const first = sel.options[0];
                    sel.innerHTML = '';
                    sel.appendChild(first);
                    state.categories.forEach((c) => {
                        const opt = document.createElement('option');
                        opt.value = c.id;
                        opt.textContent = c.label;
                        sel.appendChild(opt);
                    });
                };
                fillSelect($('aisCategory'));
                fillSelect($('aisFieldCategory'));
            }

            async function loadStoreProducts(page = 1, singleProductId = null) {
                const scopeVal = $('aisScope').value;
                const params = new URLSearchParams();
                if (singleProductId) {
                    params.set('product_id', String(singleProductId));
                } else {
                    params.set('scope', scopeVal === 'category' ? 'category' : 'all');
                    if (scopeVal === 'category' && $('aisCategory').value) {
                        params.set('category_id', $('aisCategory').value);
                    }
                    params.set('include_children', $('aisIncludeChildren').checked ? '1' : '0');
                    params.set('filter', $('aisFilter').value);
                    params.set('search', $('aisSearch').value.trim());
                    params.set('per_page', $('aisPerPage').value);
                    params.set('page', String(page));
                }

                $('aisBtnLoadStore').disabled = true;
                $('aisBtnLoadStore').textContent = '⏳ جارٍ السحب...';
                try {
                    const r = await fetch('/admin-ai-studio/products?' + params.toString(), {
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken },
                    });
                    const json = await r.json();
                    if (!r.ok) throw new Error(json.message || 'تعذّر سحب المنتجات');

                    state.page = json.current_page || 1;
                    state.lastPage = json.last_page || 1;
                    state.total = json.total || 0;
                    state.items = (json.data || []).map(createItemFromStore);
                    state.activeIdx = state.items.length > 0 ? 0 : -1;

                    $('aisTotalBadge').textContent = `الإجمالي المطابق: ${state.total}`;
                    $('aisPageInfo').textContent = `صفحة ${state.page} من ${state.lastPage}`;
                    $('aisBtnPrevPage').disabled = state.page <= 1;
                    $('aisBtnNextPage').disabled = state.page >= state.lastPage;

                    const incomplete = state.items.filter((x) => !x.isComplete).length;
                    $('aisBatchSummary').textContent = `تم سحب ${state.items.length} منتج (${incomplete} بها نواقص، ${state.items.length - incomplete} مكتملة)`;

                    renderStrip();
                    renderReviewTable();
                    await renderWorkspace();
                    showToast(`تم سحب ${state.items.length} منتج بنجاح`, 'ok');
                } catch (e) {
                    showToast(e.message || 'فشل سحب المنتجات', 'err');
                } finally {
                    $('aisBtnLoadStore').disabled = false;
                    $('aisBtnLoadStore').textContent = '⬇️ سحب المنتجات';
                }
            }

            async function callGeminiAnalyze(type, payload, retries = 2) {
                for (let attempt = 0; attempt <= retries; attempt++) {
                    const r = await fetch('/admin-ai-studio/analyze', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({ type, payload }),
                    });

                    const json = await r.json().catch(() => ({}));
                    if (json._studio_meta?.quota) {
                        updateQuotaBadge(json._studio_meta.quota);
                    }

                    if (r.ok) return json;

                    // إعادة المحاولة التلقائية عند 429 (إلا إذا كان تجاوز الحد اليومي المحلي)
                    if (r.status === 429 && attempt < retries && !String(json.message || '').includes('الحد اليومي')) {
                        await sleep(1800 * (attempt + 1));
                        continue;
                    }

                    const errMsg = json.message || json.error?.message || `خطأ من الخادم (HTTP ${r.status})`;
                    throw new Error(errMsg);
                }
            }

            function buildTextPrompt(item, mode) {
                const extraSpecs = ($('aisExtraSpecs').value || '').trim();
                const isExisting = !!item.product_id;
                const catList = state.categories.slice(0, 120).map((c) => `${c.id}: ${c.label}`).join('\n');

                const modeInstruction = {
                    extract: 'استخرج/استكمل جميع البيانات التسويقية الاحترافية للمنتج من الصورة والبيانات المتاحة.',
                    name_only: 'ركز على تحسين الاسم العربي (حتى 60 حرفاً) والاسم الإنجليزي فقط بأسلوب متاجر التجزئة السعودية الواضح لمحركات البحث، وأعد باقي الحقول الحالية كما هي دون تغيير.',
                    deep_check: 'افحص الصورة والبيانات بعمق ودقق المسمى الغذائي/المنتجي والوزن والحجم والباركود إن ظهر، وصحح أي ضعف لغوي أو نقص في جميع الحقول.',
                    expand_desc: 'وسّع وأثرِ الوصف المختصر (100–150 كلمة) والوصف الكامل (200–300 كلمة) بالعربية والإنجليزية بمميزات عملية حقيقية دون اختراع مواصفات غير موجودة.',
                }[mode] || '';

                const lines = [
                    'أنت خبير تسويق إلكتروني وSEO لمتجر "المخازن الاقتصادية" (storeseco.com) في السعودية.',
                    modeInstruction,
                    '',
                    isExisting
                        ? 'مهم جداً (منتج حالي في المتجر): البيانات الحالية للمنتج مرفقة أدناه. استكمل الحقول الناقصة أو الضعيفة فقط، ولا تخرّب أو تحذف أي حقل موجود وجيد بالفعل.'
                        : 'هذا منتج جديد: استخرج البيانات بدقة من الصورة واسم الملف.',
                    '',
                    'القواعد الصارمة:',
                    '- الاسم العربي (nameAr): واضح ومباشر لـ SEO بطول لا يتجاوز 60 حرفاً (العلامة + المنتج + الوزن/المقاس).',
                    '- الاسم الإنجليزي (nameEn): ترجمة تجارية طبيعية دقيقة.',
                    '- الوصف المختصر عربي/إنجليزي (shortAr / shortEn): غني وجذاب بطول 100 إلى 150 كلمة بدون HTML.',
                    '- الوصف الكامل عربي/إنجليزي (descAr / descEn): تفصيلي ومنظم (فقرة افتتاحية + مميزات بنقاط • + نصيحة استخدام/تخزين) بطول 200 إلى 300 كلمة بدون HTML.',
                    '- لا تخترع أوزاناً أو نكهات أو ضمانات غير مؤكدة ولا تذكر السعر.',
                    '- إذا ظهر باركود واضح في الصورة ولم يكن موجوداً في sku، استخرجه كأرقام إنجليزية فقط في sku.',
                    '- اختر category_id الأنسب من قائمة التصنيفات التالية فقط (أو أبقِ الحالي إن كان مناسباً):',
                    catList,
                    '',
                    'البيانات الحالية للمنتج:',
                    JSON.stringify({
                        sku: item.sku || '',
                        category_id: item.category_id || null,
                        nameAr: item.nameAr || '',
                        nameEn: item.nameEn || '',
                        shortAr: item.shortAr || '',
                        shortEn: item.shortEn || '',
                        descAr: item.descAr || '',
                        descEn: item.descEn || '',
                    }, null, 2),
                ];
                if (extraSpecs) {
                    lines.push('', 'مواصفات إضافية مؤكدة من المسؤول:', extraSpecs);
                }
                return lines.join('\n');
            }

            async function runAiTextForItem(item, mode = 'extract') {
                const parts = [{ text: buildTextPrompt(item, mode) }];
                const imgPart = await imageToBase64Parts(item);
                if (imgPart) {
                    parts.push({ inline_data: imgPart });
                }

                const payload = {
                    contents: [{ parts }],
                    generationConfig: {
                        temperature: 0.25,
                        responseMimeType: 'application/json',
                        responseSchema: {
                            type: 'OBJECT',
                            properties: {
                                sku: { type: 'STRING', nullable: true },
                                category_id: { type: 'INTEGER', nullable: true },
                                nameAr: { type: 'STRING' },
                                nameEn: { type: 'STRING' },
                                shortAr: { type: 'STRING' },
                                shortEn: { type: 'STRING' },
                                descAr: { type: 'STRING' },
                                descEn: { type: 'STRING' },
                            },
                            required: ['nameAr', 'nameEn', 'shortAr', 'shortEn', 'descAr', 'descEn'],
                        },
                    },
                };

                const resp = await callGeminiAnalyze('text', payload, 2);
                const rawText = resp?.candidates?.[0]?.content?.parts?.[0]?.text || '{}';
                const data = JSON.parse(rawText);

                if (mode === 'name_only') {
                    if (data.nameAr) item.nameAr = data.nameAr.trim();
                    if (data.nameEn) item.nameEn = data.nameEn.trim();
                } else {
                    const isExisting = !!item.product_id;
                    const fill = (key, val) => {
                        const clean = String(val || '').trim();
                        if (!clean) return;
                        // عند extract لمنتج قديم، نحافظ على الحقول الموجودة الجيدة ونستكمل الناقص فقط
                        if (isExisting && mode === 'extract' && String(item[key] || '').trim() !== '') return;
                        item[key] = clean;
                    };
                    fill('nameAr', data.nameAr);
                    fill('nameEn', data.nameEn);
                    fill('shortAr', data.shortAr);
                    fill('shortEn', data.shortEn);
                    fill('descAr', data.descAr);
                    fill('descEn', data.descEn);

                    if (!item.sku && data.sku) {
                        const digits = String(data.sku).replace(/\D+/g, '');
                        if (digits.length >= 6 && digits.length <= 14) {
                            item.sku = digits;
                            item.barcode = digits;
                        }
                    }
                    if (!item.category_id && data.category_id) {
                        const validCat = state.categories.find((c) => Number(c.id) === Number(data.category_id));
                        if (validCat) {
                            item.category_id = validCat.id;
                            item.category = getCategoryLabel(validCat.id);
                        }
                    }
                }

                item.modified = true;
                item.saved = false;
                item.issues = computeIssues(item);
                syncAutoCheckedFields(item);
            }

            async function runAiImageForItem(item, mode) {
                const imgPart = await imageToBase64Parts(item);
                if (!imgPart) throw new Error('لا توجد صورة لهذا المنتج للمعالجة');

                const prompts = {
                    keep_bg: 'Enhance this e-commerce product photo while keeping the original background natural and clean. Improve lighting, sharpness, color balance, and clarity. CRITICAL: Preserve the exact product, packaging, shape, logos, and all Arabic/English text with 100% fidelity. No added text or watermarks.',
                    remove_bg: 'Professional e-commerce packshot retouching. Cleanly remove the entire background and place the exact product centered on a pure solid white (#FFFFFF) background with a very subtle soft contact shadow underneath. Preserve every detail of the product, logos, and Arabic/English text with zero alteration.',
                    ad_banner: 'Commercial e-commerce product photography for a modern Saudi retail store. Keep the exact product, packaging, logos, and Arabic/English text 100% unchanged and sharp, placed as the centered hero in a bright, clean studio scene matching its category. No added text, badges, or watermarks.',
                };

                const payload = {
                    contents: [{
                        parts: [
                            { text: prompts[mode] || prompts.remove_bg },
                            { inline_data: imgPart },
                        ],
                    }],
                    generationConfig: {
                        responseModalities: ['IMAGE'],
                    },
                };

                const resp = await callGeminiAnalyze('image', payload, 1);
                const parts = resp?.candidates?.[0]?.content?.parts || [];
                let foundInline = null;
                for (const p of parts) {
                    const inl = p.inlineData || p.inline_data;
                    if (inl && inl.data) { foundInline = inl; break; }
                }
                if (!foundInline) throw new Error('لم يُعد Gemini صورة صالحة، جرّب مرة أخرى');

                const mime = foundInline.mimeType || foundInline.mime_type || 'image/png';
                const dataUrl = `data:${mime};base64,${foundInline.data}`;
                item.editedSourceDataUrl = dataUrl;
                item._sourceImg = await loadImageElement(dataUrl);
                item.rotation = 0;
                item.imageModified = true;
                await renderItemCanvas(item, null, false);
                item.modified = true;
                item.saved = false;
                syncAutoCheckedFields(item);
            }

            async function saveSingleItemToStore(item) {
                // تجهيز الصورة المربعة 1000×1000 WebP إن كانت الصورة جديدة أو معدلة
                if ((!item.product_id || item.imageModified) && !item.processedDataUrl) {
                    const hasImg = item.editedSourceDataUrl || item.rawDataUrl || item.imageProxyUrl || item.imageUrl;
                    if (hasImg) {
                        await renderItemCanvas(item, null, false);
                    }
                }

                if (!item.product_id) {
                    if (!String(item.nameAr || '').trim()) {
                        throw new Error('الاسم العربي مطلوب قبل الحفظ كمنتج جديد');
                    }
                    const r = await fetch('/admin-ai-studio/products', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({
                            nameAr: item.nameAr,
                            nameEn: item.nameEn || null,
                            shortAr: item.shortAr || null,
                            shortEn: item.shortEn || null,
                            descAr: item.descAr || null,
                            descEn: item.descEn || null,
                            sku: item.sku || null,
                            barcode: item.barcode || item.sku || null,
                            category_id: item.category_id ? Number(item.category_id) : null,
                            category: item.category || null,
                            imageDataUrl: item.processedDataUrl || null,
                        }),
                    });
                    const json = await r.json().catch(() => ({}));
                    if (!r.ok) throw new Error(json.message || 'تعذّر حفظ المنتج الجديد');

                    item.product_id = json.product_id;
                    item.imageUrl = json.imageUrl || item.imageUrl;
                    item.imageProxyUrl = json.imageProxyUrl || item.imageProxyUrl;
                    item.issues = json.issues || computeIssues(item);
                    item.isComplete = item.issues.length === 0;
                    item.saved = true;
                    item.modified = false;
                    item.imageModified = false;
                    item.original = {
                        sku: item.sku, barcode: item.barcode,
                        category_id: item.category_id, category: item.category,
                        nameAr: item.nameAr, nameEn: item.nameEn,
                        shortAr: item.shortAr, shortEn: item.shortEn,
                        descAr: item.descAr, descEn: item.descEn,
                        imageUrl: item.imageUrl,
                    };
                    syncAutoCheckedFields(item);
                    return json;
                } else {
                    // تحديث الحقول المختارة فقط عبر PATCH
                    const fields = [];
                    if (item.checkedFields.nameAr) fields.push('nameAr');
                    if (item.checkedFields.nameEn) fields.push('nameEn');
                    if (item.checkedFields.shortAr) fields.push('shortAr');
                    if (item.checkedFields.shortEn) fields.push('shortEn');
                    if (item.checkedFields.descAr) fields.push('descAr');
                    if (item.checkedFields.descEn) fields.push('descEn');
                    if (item.checkedFields.sku_barcode) { fields.push('sku', 'barcode'); }
                    if (item.checkedFields.category && item.category_id) fields.push('category');
                    if (item.checkedFields.image && item.processedDataUrl) fields.push('image');

                    if (fields.length === 0) {
                        throw new Error('لم يتم تحديد أي حقل للتحديث');
                    }

                    const r = await fetch(`/admin-ai-studio/products/${item.product_id}`, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({
                            fields,
                            nameAr: item.nameAr,
                            nameEn: item.nameEn,
                            shortAr: item.shortAr,
                            shortEn: item.shortEn,
                            descAr: item.descAr,
                            descEn: item.descEn,
                            sku: item.sku,
                            barcode: item.sku,
                            category_id: item.category_id ? Number(item.category_id) : null,
                            imageDataUrl: fields.includes('image') ? item.processedDataUrl : null,
                        }),
                    });
                    const json = await r.json().catch(() => ({}));
                    if (!r.ok) throw new Error(json.message || 'تعذّر تحديث المنتج');

                    if (json.imageUrl) item.imageUrl = json.imageUrl;
                    if (json.imageProxyUrl) item.imageProxyUrl = json.imageProxyUrl;
                    item.issues = json.issues || computeIssues(item);
                    item.isComplete = item.issues.length === 0;
                    item.saved = true;
                    item.modified = false;
                    if (fields.includes('image')) item.imageModified = false;

                    // تحديث النسخة الأصلية بالحقول المحفوظة
                    if (!item.original) item.original = {};
                    fields.forEach((f) => {
                        if (f === 'category') {
                            item.original.category_id = item.category_id;
                            item.original.category = getCategoryLabel(item.category_id);
                        } else if (f === 'image') {
                            item.original.imageUrl = item.imageUrl;
                        } else if (f in item) {
                            item.original[f] = item[f];
                        }
                    });
                    syncAutoCheckedFields(item);
                    return json;
                }
            }

            // ============================================================
            // رفع الصور (ملفات / مجلد / سحب وإفلات / لصق Ctrl+V)
            // ============================================================
            function readFileAsDataUrl(file) {
                return new Promise((resolve, reject) => {
                    const fr = new FileReader();
                    fr.onload = () => resolve(fr.result);
                    fr.onerror = reject;
                    fr.readAsDataURL(file);
                });
            }

            async function handleIncomingFiles(fileList) {
                const files = Array.from(fileList || []).filter((f) => f.type.startsWith('image/'));
                if (files.length === 0) return;

                const mode = $('aisUploadMode').value;
                showToast(`جارٍ تجهيز ${files.length} صورة وفحص الباركود...`, 'ok');

                if (mode === 'single') {
                    // عدة صور = منتج واحد (نأخذ الأولى كصورة رئيسية ونقرأ الباركود من أي صورة)
                    const firstDataUrl = await readFileAsDataUrl(files[0]);
                    const item = createNewItem(files[0].name, firstDataUrl);
                    item._sourceImg = await loadImageElement(firstDataUrl);
                    await renderItemCanvas(item, null, false);

                    for (const f of files) {
                        const du = f === files[0] ? firstDataUrl : await readFileAsDataUrl(f);
                        const det = await detectBarcode3Stages(f, du);
                        if (det.code) {
                            item.sku = det.code;
                            item.barcode = det.code;
                            item.barcodeStage = det.stage;
                            break;
                        }
                    }
                    item.issues = computeIssues(item);
                    state.items.unshift(item);
                    await selectItem(0);
                } else {
                    // كل صورة = منتج مستقل
                    let firstNewIdx = state.items.length;
                    for (const f of files) {
                        const dataUrl = await readFileAsDataUrl(f);
                        const item = createNewItem(f.name, dataUrl);
                        item._sourceImg = await loadImageElement(dataUrl);
                        await renderItemCanvas(item, null, false);

                        const det = await detectBarcode3Stages(f, dataUrl);
                        if (det.code) {
                            item.sku = det.code;
                            item.barcode = det.code;
                            item.barcodeStage = det.stage;
                        }
                        item.issues = computeIssues(item);
                        state.items.push(item);
                    }
                    await selectItem(firstNewIdx);
                }

                renderStrip();
                renderReviewTable();
                showToast(`تمت إضافة ${files.length} صورة بنجاح`, 'ok');
            }

            // ============================================================
            // التدوير بالسحب المباشر على معاينة "بعد"
            // ============================================================
            function setupPreviewRotation() {
                const canvas = $('aisAfterCanvas');

                const getPointerAngle = (e) => {
                    const rect = canvas.getBoundingClientRect();
                    const cx = rect.left + rect.width / 2;
                    const cy = rect.top + rect.height / 2;
                    return Math.atan2(e.clientY - cy, e.clientX - cx) * (180 / Math.PI);
                };

                canvas.addEventListener('pointerdown', (e) => {
                    const item = state.items[state.activeIdx];
                    if (!item) return;
                    state.previewDrag.active = true;
                    state.previewDrag.startAngle = getPointerAngle(e);
                    state.previewDrag.baseRotation = item.rotation || 0;
                    canvas.setPointerCapture(e.pointerId);
                });

                canvas.addEventListener('pointermove', async (e) => {
                    if (!state.previewDrag.active) return;
                    const item = state.items[state.activeIdx];
                    if (!item) return;
                    const delta = getPointerAngle(e) - state.previewDrag.startAngle;
                    let next = Math.round((state.previewDrag.baseRotation + delta) * 2) / 2;
                    if (next > 180) next -= 360;
                    if (next < -180) next += 360;
                    item.rotation = next;
                    item.imageModified = true;
                    $('aisAngleLabel').textContent = `${next}°`;
                    $('aisAngleSlider').value = Math.max(-45, Math.min(45, next));
                    await renderItemCanvas(item, canvas, false);
                });

                const finishDrag = async () => {
                    if (!state.previewDrag.active) return;
                    state.previewDrag.active = false;
                    const item = state.items[state.activeIdx];
                    if (!item) return;
                    await renderItemCanvas(item, null, false);
                    syncAutoCheckedFields(item);
                    renderDiffPanel(item);
                    renderStrip();
                };

                canvas.addEventListener('pointerup', finishDrag);
                canvas.addEventListener('pointercancel', finishDrag);

                $('aisAngleSlider').addEventListener('input', async () => {
                    const item = state.items[state.activeIdx];
                    if (!item) return;
                    item.rotation = parseFloat($('aisAngleSlider').value) || 0;
                    item.imageModified = true;
                    $('aisAngleLabel').textContent = `${item.rotation}°`;
                    await renderItemCanvas(item, canvas, false);
                });
                $('aisAngleSlider').addEventListener('change', async () => {
                    const item = state.items[state.activeIdx];
                    if (!item) return;
                    await renderItemCanvas(item, null, false);
                    syncAutoCheckedFields(item);
                    renderDiffPanel(item);
                    renderStrip();
                });

                document.querySelectorAll('#aiStudioRoot button[data-rot]').forEach((btn) => {
                    btn.addEventListener('click', async () => {
                        const item = state.items[state.activeIdx];
                        if (!item) return;
                        const delta = parseFloat(btn.dataset.rot);
                        item.rotation = delta === 0 ? 0 : ((item.rotation || 0) + delta);
                        if (item.rotation > 180) item.rotation -= 360;
                        if (item.rotation < -180) item.rotation += 360;
                        item.imageModified = true;
                        $('aisAngleLabel').textContent = `${item.rotation}°`;
                        $('aisAngleSlider').value = Math.max(-45, Math.min(45, item.rotation));
                        await renderItemCanvas(item, canvas, false);
                        await renderItemCanvas(item, null, false);
                        syncAutoCheckedFields(item);
                        renderDiffPanel(item);
                        renderStrip();
                    });
                });

                $('aisShowGrid').addEventListener('change', () => {
                    $('aisGridOverlay').style.display = $('aisShowGrid').checked ? 'block' : 'none';
                });

                $('aisAutoZoom').addEventListener('change', async () => {
                    const item = state.items[state.activeIdx];
                    if (!item) return;
                    item.autoZoom = $('aisAutoZoom').checked;
                    await renderItemCanvas(item, canvas, false);
                    await renderItemCanvas(item, null, false);
                });
            }

            // ============================================================
            // استوديو الصور المنبثق (تبييض #FFFFFF + فرشاة يدوية + تدوير + Undo)
            // ============================================================
            function setupImageModal() {
                const modalCanvas = $('aisModalCanvas');
                const mctx = modalCanvas.getContext('2d', { willReadFrequently: true });

                const pushHistory = () => {
                    const snap = mctx.getImageData(0, 0, modalCanvas.width, modalCanvas.height);
                    state.modal.history.push(snap);
                    if (state.modal.history.length > 20) state.modal.history.shift();
                    $('aisBtnModalUndo').disabled = state.modal.history.length <= 1;
                };

                const setTool = (tool) => {
                    state.modal.tool = tool;
                    $('aisModalModeRotate').classList.toggle('ais-active', tool === 'rotate');
                    $('aisModalModeBrush').classList.toggle('ais-active', tool === 'brush');
                    modalCanvas.style.cursor = tool === 'brush' ? 'crosshair' : 'grab';
                };

                $('aisModalModeRotate').addEventListener('click', () => setTool('rotate'));
                $('aisModalModeBrush').addEventListener('click', () => setTool('brush'));

                $('aisBtnOpenModal').addEventListener('click', async () => {
                    const item = state.items[state.activeIdx];
                    if (!item) return;
                    const img = await ensureItemSourceImage(item);
                    if (!img) { showToast('لا توجد صورة لفتحها في الاستوديو', 'warn'); return; }

                    state.modal.history = [];
                    state.modal.rotation = item.rotation || 0;
                    await renderItemCanvas(item, modalCanvas, false);
                    pushHistory();
                    setTool('rotate');
                    $('aisModalBackdrop').classList.add('open');
                });

                const closeModal = () => $('aisModalBackdrop').classList.remove('open');
                $('aisBtnCloseModal').addEventListener('click', closeModal);
                $('aisBtnModalCancel').addEventListener('click', closeModal);

                $('aisBtnApplyWhiten').addEventListener('click', () => {
                    const sens = parseInt($('aisWhitenSens').value, 10) || 32;
                    whitenBackgroundOnCanvas(modalCanvas, sens);
                    pushHistory();
                    showToast('تم تبييض الخلفية محلياً (#FFFFFF)', 'ok');
                });

                $('aisBtnModalUndo').addEventListener('click', () => {
                    if (state.modal.history.length <= 1) return;
                    state.modal.history.pop();
                    const prev = state.modal.history[state.modal.history.length - 1];
                    mctx.putImageData(prev, 0, 0);
                    $('aisBtnModalUndo').disabled = state.modal.history.length <= 1;
                });

                $('aisBtnModalReset').addEventListener('click', async () => {
                    const item = state.items[state.activeIdx];
                    if (!item) return;
                    item.editedSourceDataUrl = null;
                    item._sourceImg = null;
                    item.rotation = 0;
                    await renderItemCanvas(item, modalCanvas, false);
                    pushHistory();
                });

                // الفرشاة اليدوية (#FFFFFF) والتدوير بالسحب داخل المودال
                const getCanvasCoords = (e) => {
                    const rect = modalCanvas.getBoundingClientRect();
                    return {
                        x: ((e.clientX - rect.left) / rect.width) * modalCanvas.width,
                        y: ((e.clientY - rect.top) / rect.height) * modalCanvas.height,
                    };
                };

                let rotSnap = null;
                let startAng = 0;

                modalCanvas.addEventListener('pointerdown', (e) => {
                    modalCanvas.setPointerCapture(e.pointerId);
                    if (state.modal.tool === 'brush') {
                        state.modal.drawing = true;
                        const { x, y } = getCanvasCoords(e);
                        mctx.fillStyle = '#ffffff';
                        mctx.beginPath();
                        mctx.arc(x, y, (parseInt($('aisBrushSize').value, 10) || 28) / 2, 0, Math.PI * 2);
                        mctx.fill();
                    } else {
                        state.modal.dragging = true;
                        const rect = modalCanvas.getBoundingClientRect();
                        startAng = Math.atan2(e.clientY - (rect.top + rect.height / 2), e.clientX - (rect.left + rect.width / 2));
                        rotSnap = document.createElement('canvas');
                        rotSnap.width = modalCanvas.width; rotSnap.height = modalCanvas.height;
                        rotSnap.getContext('2d').drawImage(modalCanvas, 0, 0);
                    }
                });

                modalCanvas.addEventListener('pointermove', (e) => {
                    if (state.modal.tool === 'brush' && state.modal.drawing) {
                        const { x, y } = getCanvasCoords(e);
                        mctx.fillStyle = '#ffffff';
                        mctx.beginPath();
                        mctx.arc(x, y, (parseInt($('aisBrushSize').value, 10) || 28) / 2, 0, Math.PI * 2);
                        mctx.fill();
                    } else if (state.modal.tool === 'rotate' && state.modal.dragging && rotSnap) {
                        const rect = modalCanvas.getBoundingClientRect();
                        const curAng = Math.atan2(e.clientY - (rect.top + rect.height / 2), e.clientX - (rect.left + rect.width / 2));
                        const delta = curAng - startAng;
                        mctx.save();
                        mctx.fillStyle = '#ffffff';
                        mctx.fillRect(0, 0, modalCanvas.width, modalCanvas.height);
                        mctx.translate(modalCanvas.width / 2, modalCanvas.height / 2);
                        mctx.rotate(delta);
                        mctx.drawImage(rotSnap, -modalCanvas.width / 2, -modalCanvas.height / 2);
                        mctx.restore();
                    }
                });

                const finishModalPointer = () => {
                    if (state.modal.drawing || state.modal.dragging) {
                        state.modal.drawing = false;
                        state.modal.dragging = false;
                        rotSnap = null;
                        pushHistory();
                    }
                };
                modalCanvas.addEventListener('pointerup', finishModalPointer);
                modalCanvas.addEventListener('pointercancel', finishModalPointer);

                $('aisBtnModalSave').addEventListener('click', async () => {
                    const item = state.items[state.activeIdx];
                    if (!item) return;
                    const editedUrl = modalCanvas.toDataURL('image/png');
                    item.editedSourceDataUrl = editedUrl;
                    item._sourceImg = await loadImageElement(editedUrl);
                    item.rotation = 0;
                    item.imageModified = true;
                    await renderItemCanvas(item, null, false);
                    await renderItemCanvas(item, $('aisAfterCanvas'), false);
                    item.modified = true;
                    item.saved = false;
                    syncAutoCheckedFields(item);
                    renderDiffPanel(item);
                    renderStrip();
                    renderReviewTable();
                    closeModal();
                    showToast('تم حفظ تعديلات الصورة', 'ok');
                });
            }

            // ============================================================
            // العمليات الجماعية (استكمال النواقص AI / معالجة الصور / حفظ الكل)
            // ============================================================
            async function waitIfPaused() {
                while (state.batch.paused && !state.batch.cancelled) {
                    await sleep(250);
                }
            }

            function startBatchUI(title, total) {
                state.batch = { running: true, paused: false, cancelled: false };
                $('aisProgressWrap').classList.add('show');
                $('aisProgressLabel').textContent = title;
                $('aisProgressStats').textContent = `0 / ${total}`;
                $('aisProgressFill').style.width = '0%';
                $('aisProgressErrors').textContent = '';
                $('aisBtnPauseResume').textContent = '⏸️ إيقاف مؤقت';
            }

            function updateBatchUI(done, total, okCount, failCount, errors) {
                const pct = total > 0 ? Math.round((done / total) * 100) : 100;
                $('aisProgressStats').textContent = `${done} / ${total} (نجح: ${okCount} | فشل: ${failCount})`;
                $('aisProgressFill').style.width = `${pct}%`;
                if (errors.length > 0) {
                    $('aisProgressErrors').textContent = errors.slice(0, 8).join('\n');
                }
            }

            function endBatchUI() {
                state.batch.running = false;
                state.batch.paused = false;
            }

            async function runBatchAiComplete() {
                if (state.batch.running) return;
                const targets = state.items.filter((item) => computeIssues(item).length > 0);
                if (targets.length === 0) {
                    showToast('جميع منتجات الدفعة مكتملة ولا تحتاج استهلاك AI', 'ok');
                    return;
                }

                startBatchUI('✨ جارٍ استكمال النواقص بالذكاء الاصطناعي (يتخطى المكتملة)...', targets.length);
                let done = 0, ok = 0, fail = 0;
                const errors = [];

                for (const item of targets) {
                    await waitIfPaused();
                    if (state.batch.cancelled) break;

                    try {
                        await runAiTextForItem(item, 'extract');
                        ok++;
                    } catch (e) {
                        fail++;
                        errors.push(`• ${item.nameAr || item.sku || item.uid}: ${e.message}`);
                        if (String(e.message || '').includes('الحد اليومي')) {
                            showToast(e.message, 'err');
                            break;
                        }
                    }
                    done++;
                    updateBatchUI(done, targets.length, ok, fail, errors);
                    renderStrip();
                    renderReviewTable();
                    if (state.items[state.activeIdx] === item) await renderWorkspace();
                    if (done < targets.length && !state.batch.cancelled) await sleep(800);
                }

                endBatchUI();
                showToast(`اكتمل AI للدفعة — نجح: ${ok}، فشل: ${fail}`, fail > 0 ? 'warn' : 'ok');
            }

            async function runBatchLocalImages() {
                if (state.batch.running) return;
                if (state.items.length === 0) return;

                const whiten = getSelectedImageMode() === 'remove_bg';
                startBatchUI('🖼️ جارٍ تحويل جميع الصور محلياً إلى المقاس والصيغة المختارة...', state.items.length);
                let done = 0, ok = 0, fail = 0;
                const errors = [];

                for (const item of state.items) {
                    await waitIfPaused();
                    if (state.batch.cancelled) break;
                    try {
                        const res = await renderItemCanvas(item, null, whiten);
                        if (res) {
                            item.imageModified = true;
                            item.modified = true;
                            syncAutoCheckedFields(item);
                            ok++;
                        }
                    } catch (e) {
                        fail++;
                        errors.push(`• ${item.nameAr || item.uid}: ${e.message}`);
                    }
                    done++;
                    updateBatchUI(done, state.items.length, ok, fail, errors);
                }

                endBatchUI();
                renderStrip();
                renderReviewTable();
                await renderWorkspace();
                showToast(`تمت معالجة ${ok} صورة محلياً`, 'ok');
            }

            async function runBatchSaveAll() {
                if (state.batch.running) return;
                const targets = state.items.filter((item) => {
                    if (!item.product_id) return true;
                    syncAutoCheckedFields(item);
                    return Object.values(item.checkedFields).some(Boolean);
                });

                if (targets.length === 0) {
                    showToast('لا توجد منتجات جديدة أو معدّلة لحفظها في الدفعة الحالية', 'warn');
                    return;
                }

                startBatchUI('💾 جارٍ حفظ/تحديث منتجات الدفعة في المتجر...', targets.length);
                let done = 0, ok = 0, fail = 0;
                const errors = [];

                for (const item of targets) {
                    await waitIfPaused();
                    if (state.batch.cancelled) break;
                    try {
                        await saveSingleItemToStore(item);
                        ok++;
                    } catch (e) {
                        fail++;
                        errors.push(`• ${item.nameAr || item.sku || item.uid}: ${e.message}`);
                    }
                    done++;
                    updateBatchUI(done, targets.length, ok, fail, errors);
                    renderStrip();
                    renderReviewTable();
                    if (state.items[state.activeIdx] === item) await renderWorkspace();
                }

                endBatchUI();
                showToast(`اكتمل الحفظ — نجح: ${ok}، فشل: ${fail}`, fail > 0 ? 'warn' : 'ok');

                if (!state.batch.cancelled && $('aisAutoNextBatch').checked && state.page < state.lastPage) {
                    await sleep(600);
                    await loadStoreProducts(state.page + 1);
                }
            }

            // ============================================================
            // التصدير الاختياري (Excel RTL .xlsx / CSV / ZIP للصور)
            // ============================================================
            function buildExportRows() {
                return state.items.map((item) => ({
                    'SKU / الباركود': item.sku || '',
                    'التصنيف': getCategoryLabel(item.category_id) || item.category || '',
                    'الاسم العربي': item.nameAr || '',
                    'الاسم الإنجليزي': item.nameEn || '',
                    'الوصف المختصر (عربي)': item.shortAr || '',
                    'الوصف المختصر (إنجليزي)': item.shortEn || '',
                    'الوصف الكامل (عربي)': item.descAr || '',
                    'الوصف الكامل (إنجليزي)': item.descEn || '',
                }));
            }

            async function exportExcelRtl() {
                if (state.items.length === 0) return showToast('لا توجد بيانات للتصدير', 'warn');
                try {
                    const XLSX = await loadExternalScript('https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js', 'XLSX');
                    const ws = XLSX.utils.json_to_sheet(buildExportRows());
                    const wb = XLSX.utils.book_new();
                    wb.Workbook = { Views: [{ RTL: true }] };
                    XLSX.utils.book_append_sheet(wb, ws, 'المنتجات');
                    XLSX.writeFile(wb, `ai-studio-products-${Date.now()}.xlsx`);
                } catch (e) {
                    showToast('فشل تصدير Excel: ' + e.message, 'err');
                }
            }

            function exportCsv() {
                if (state.items.length === 0) return showToast('لا توجد بيانات للتصدير', 'warn');
                const rows = buildExportRows();
                const headers = Object.keys(rows[0]);
                const esc = (v) => '"' + String(v ?? '').replace(/"/g, '""') + '"';
                const csv = '\uFEFF' + [headers.map(esc).join(','), ...rows.map((r) => headers.map((h) => esc(r[h])).join(','))].join('\r\n');
                const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
                const a = document.createElement('a');
                a.href = URL.createObjectURL(blob);
                a.download = `ai-studio-products-${Date.now()}.csv`;
                a.click();
                URL.revokeObjectURL(a.href);
            }

            async function exportImagesZip() {
                if (state.items.length === 0) return showToast('لا توجد صور للتصدير', 'warn');
                try {
                    const JSZip = await loadExternalScript('https://cdn.jsdelivr.net/npm/jszip@3.10.1/dist/jszip.min.js', 'JSZip');
                    const zip = new JSZip();
                    const settings = getOutputSettings();
                    const ext = formatExt(settings.format);
                    let count = 0;

                    for (let i = 0; i < state.items.length; i++) {
                        const item = state.items[i];
                        const dataUrl = item.processedDataUrl || await renderItemCanvas(item, null, false);
                        if (!dataUrl || !dataUrl.includes(',')) continue;
                        const base64 = dataUrl.split(',')[1];
                        let baseName = String(i + 1).padStart(3, '0');
                        if (settings.naming === 'sku' && item.sku) baseName = item.sku;
                        else if (settings.naming === 'name' && item.nameAr) baseName = item.nameAr.slice(0, 40).replace(/[\\/:*?"<>|]/g, '_');
                        else if (settings.naming === 'original' && item.originalFileName) baseName = item.originalFileName.replace(/\.[^.]+$/, '');
                        zip.file(`${baseName}.${ext}`, base64, { base64: true });
                        count++;
                    }

                    if (count === 0) return showToast('لا توجد صور صالحة داخل الدفعة', 'warn');
                    const blob = await zip.generateAsync({ type: 'blob' });
                    const a = document.createElement('a');
                    a.href = URL.createObjectURL(blob);
                    a.download = `ai-studio-images-${Date.now()}.zip`;
                    a.click();
                    URL.revokeObjectURL(a.href);
                    showToast(`تم تصدير ${count} صورة في ملف ZIP`, 'ok');
                } catch (e) {
                    showToast('فشل تصدير ZIP: ' + e.message, 'err');
                }
            }

            // ============================================================
            // ربط الأحداث والتهيئة الأولية
            // ============================================================
            function bindEvents() {
                $('aisScope').addEventListener('change', () => {
                    const v = $('aisScope').value;
                    $('aisCategory').disabled = v !== 'category';
                    if (v === 'search') $('aisSearch').focus();
                });

                $('aisBtnLoadStore').addEventListener('click', () => loadStoreProducts(1));
                $('aisSearch').addEventListener('keydown', (e) => { if (e.key === 'Enter') loadStoreProducts(1); });
                $('aisBtnPrevPage').addEventListener('click', () => { if (state.page > 1) loadStoreProducts(state.page - 1); });
                $('aisBtnNextPage').addEventListener('click', () => { if (state.page < state.lastPage) loadStoreProducts(state.page + 1); });

                // رفع الصور واللصق
                $('aisBtnPickFiles').addEventListener('click', () => $('aisFileInput').click());
                $('aisBtnPickFolder').addEventListener('click', () => $('aisFolderInput').click());
                $('aisFileInput').addEventListener('change', (e) => { handleIncomingFiles(e.target.files); e.target.value = ''; });
                $('aisFolderInput').addEventListener('change', (e) => { handleIncomingFiles(e.target.files); e.target.value = ''; });

                const dz = $('aisDropzone');
                dz.addEventListener('dragover', (e) => { e.preventDefault(); dz.classList.add('dragover'); });
                dz.addEventListener('dragleave', () => dz.classList.remove('dragover'));
                dz.addEventListener('drop', (e) => {
                    e.preventDefault();
                    dz.classList.remove('dragover');
                    handleIncomingFiles(e.dataTransfer.files);
                });

                window.addEventListener('paste', (e) => {
                    const tag = (document.activeElement?.tagName || '').toLowerCase();
                    if (tag === 'input' || tag === 'textarea') return;
                    const files = Array.from(e.clipboardData?.items || [])
                        .filter((it) => it.type.startsWith('image/'))
                        .map((it) => it.getAsFile())
                        .filter(Boolean);
                    if (files.length > 0) handleIncomingFiles(files);
                });

                $('aisBtnAddBlank').addEventListener('click', async () => {
                    const item = createNewItem('', null);
                    state.items.unshift(item);
                    await selectItem(0);
                });

                $('aisBtnClearBatch').addEventListener('click', async () => {
                    state.items = [];
                    state.activeIdx = -1;
                    renderStrip();
                    renderReviewTable();
                    await renderWorkspace();
                });

                $('aisBtnPrevItem').addEventListener('click', () => selectItem(state.activeIdx - 1));
                $('aisBtnNextItem').addEventListener('click', () => selectItem(state.activeIdx + 1));

                $('aisBtnRemoveItem').addEventListener('click', async () => {
                    if (state.activeIdx < 0) return;
                    state.items.splice(state.activeIdx, 1);
                    if (state.activeIdx >= state.items.length) state.activeIdx = state.items.length - 1;
                    renderStrip();
                    renderReviewTable();
                    await renderWorkspace();
                });

                // استبدال صورة لمنتج واحد
                $('aisBtnReplaceSingleImg').addEventListener('click', () => $('aisSingleImgInput').click());
                $('aisSingleImgInput').addEventListener('change', async (e) => {
                    const f = e.target.files?.[0];
                    e.target.value = '';
                    const item = state.items[state.activeIdx];
                    if (!f || !item) return;
                    const dataUrl = await readFileAsDataUrl(f);
                    item.rawDataUrl = dataUrl;
                    item.editedSourceDataUrl = null;
                    item._sourceImg = await loadImageElement(dataUrl);
                    item.rotation = 0;
                    item.imageModified = true;
                    await renderItemCanvas(item, null, false);
                    if (!item.sku) {
                        const det = await detectBarcode3Stages(f, dataUrl);
                        if (det.code) { item.sku = det.code; item.barcode = det.code; item.barcodeStage = det.stage; }
                    }
                    item.modified = true;
                    item.saved = false;
                    syncAutoCheckedFields(item);
                    renderStrip();
                    renderReviewTable();
                    await renderWorkspace();
                });

                // معالجة الصورة محلياً / بـ Gemini AI
                $('aisBtnLocalEnhance').addEventListener('click', async () => {
                    const item = state.items[state.activeIdx];
                    if (!item) return;
                    const whiten = getSelectedImageMode() === 'remove_bg';
                    const res = await renderItemCanvas(item, null, whiten);
                    if (!res) return showToast('لا توجد صورة لهذا المنتج', 'warn');
                    await renderItemCanvas(item, $('aisAfterCanvas'), whiten);
                    item.imageModified = true;
                    item.modified = true;
                    item.saved = false;
                    syncAutoCheckedFields(item);
                    renderDiffPanel(item);
                    renderStrip();
                    showToast('تم تحسين الصورة محلياً وتحويلها للمقاس المختار', 'ok');
                });

                $('aisBtnAiImage').addEventListener('click', async () => {
                    const item = state.items[state.activeIdx];
                    if (!item) return;
                    const btn = $('aisBtnAiImage');
                    btn.disabled = true;
                    btn.textContent = '⏳ جارٍ المعالجة بـ AI...';
                    try {
                        await runAiImageForItem(item, getSelectedImageMode());
                        renderStrip();
                        renderReviewTable();
                        await renderWorkspace();
                        showToast('تمت معالجة الصورة بـ Gemini AI بنجاح', 'ok');
                    } catch (e) {
                        showToast(e.message || 'فشلت معالجة الصورة بـ AI', 'err');
                    } finally {
                        btn.disabled = false;
                        btn.textContent = '✨ معالجة بـ Gemini AI';
                    }
                });

                // أزرار AI الـ 4 للنصوص
                const bindAiTextBtn = (btnId, mode, defaultText) => {
                    $(btnId).addEventListener('click', async () => {
                        const item = state.items[state.activeIdx];
                        if (!item) return showToast('اختر منتجاً أولاً', 'warn');
                        const btn = $(btnId);
                        btn.disabled = true;
                        btn.textContent = '⏳ جارٍ التحليل...';
                        try {
                            await runAiTextForItem(item, mode);
                            renderStrip();
                            renderReviewTable();
                            await renderWorkspace();
                            showToast('تم استخراج/تحسين البيانات بنجاح', 'ok');
                        } catch (e) {
                            showToast(e.message || 'فشل طلب الذكاء الاصطناعي', 'err');
                        } finally {
                            btn.disabled = false;
                            btn.textContent = defaultText;
                        }
                    });
                };
                bindAiTextBtn('aisBtnAiExtract', 'extract', '✨ استخراج البيانات والوصف (AI)');
                bindAiTextBtn('aisBtnAiName', 'name_only', '🏷️ تحسين الاسم فقط');
                bindAiTextBtn('aisBtnAiDeep', 'deep_check', '🔍 تحسين وفحص أعمق');
                bindAiTextBtn('aisBtnAiExpand', 'expand_desc', '📝 توسيع وإثراء الوصف');

                // الحفظ المباشر لمنتج واحد
                $('aisBtnSaveNew').addEventListener('click', async () => {
                    const item = state.items[state.activeIdx];
                    if (!item) return;
                    const btn = $('aisBtnSaveNew');
                    btn.disabled = true;
                    btn.textContent = '⏳ جارٍ الحفظ...';
                    try {
                        const res = await saveSingleItemToStore(item);
                        renderStrip();
                        renderReviewTable();
                        await renderWorkspace();
                        showToast(`تم حفظ المنتج الجديد في المتجر برقم #${res.product_id}`, 'ok');
                    } catch (e) {
                        showToast(e.message || 'فشل حفظ المنتج', 'err');
                    } finally {
                        btn.disabled = false;
                        btn.textContent = '💾 حفظ كمنتج جديد في المتجر';
                    }
                });

                $('aisBtnSaveUpdate').addEventListener('click', async () => {
                    const item = state.items[state.activeIdx];
                    if (!item) return;
                    const btn = $('aisBtnSaveUpdate');
                    btn.disabled = true;
                    btn.textContent = '⏳ جارٍ التحديث...';
                    try {
                        await saveSingleItemToStore(item);
                        renderStrip();
                        renderReviewTable();
                        await renderWorkspace();
                        showToast(`تم تحديث المنتج #${item.product_id} في المتجر بنجاح`, 'ok');
                    } catch (e) {
                        showToast(e.message || 'فشل تحديث المنتج', 'err');
                    } finally {
                        btn.disabled = false;
                        btn.textContent = '✅ تحديث الحقول المختارة في المتجر';
                    }
                });

                $('aisBtnDiffSelectChanged').addEventListener('click', () => {
                    const item = state.items[state.activeIdx];
                    if (!item) return;
                    syncAutoCheckedFields(item);
                    renderDiffPanel(item);
                });

                $('aisBtnDiffSelectAll').addEventListener('click', () => {
                    const item = state.items[state.activeIdx];
                    if (!item) return;
                    const allOn = Object.values(item.checkedFields).every(Boolean);
                    Object.keys(item.checkedFields).forEach((k) => {
                        item.checkedFields[k] = k === 'image' ? (!allOn && item.imageModified) : !allOn;
                    });
                    renderDiffPanel(item);
                });

                // الإجراءات الجماعية
                $('aisBtnBatchAi').addEventListener('click', runBatchAiComplete);
                $('aisBtnBatchImg').addEventListener('click', runBatchLocalImages);
                $('aisBtnBatchSave').addEventListener('click', runBatchSaveAll);

                $('aisBtnPauseResume').addEventListener('click', () => {
                    if (!state.batch.running) return;
                    state.batch.paused = !state.batch.paused;
                    $('aisBtnPauseResume').textContent = state.batch.paused ? '▶️ استكمال' : '⏸️ إيقاف مؤقت';
                });

                $('aisBtnCancelBatch').addEventListener('click', () => {
                    state.batch.cancelled = true;
                    state.batch.paused = false;
                });

                // البحث في جدول المراجعة والتصدير
                $('aisTableSearch').addEventListener('input', renderReviewTable);
                $('aisBtnExportXlsx').addEventListener('click', exportExcelRtl);
                $('aisBtnExportCsv').addEventListener('click', exportCsv);
                $('aisBtnExportZip').addEventListener('click', exportImagesZip);
            }

            // ============================================================
            // تشغيل الاستوديو
            // ============================================================
            (async function init() {
                bindEvents();
                bindFieldEdits();
                setupPreviewRotation();
                setupImageModal();

                await fetchCategories();

                // دعم فتح منتج محدد مباشرة عبر ?product_id=ID
                const urlParams = new URLSearchParams(window.location.search);
                const productId = parseInt(urlParams.get('product_id') || '0', 10);
                if (productId > 0) {
                    await loadStoreProducts(1, productId);
                }
            })();
        })();
    </script>
</x-filament-panels::page>