# Inventory UI Design System — معايير تصميم واجهات موديول المخزون
> **الإصدار:** 1.0 — مرحلة التأسيس  
> **التاريخ:** 2026-11-19  
> **الحالة:** معتمد ومطبق في الكود (الدفعة الأولى: Design System Foundation)  
> **المرجع:** ADR-45 (Sales Design Tokens) + متطلبات المخزون الجديدة

---

## 1. الأساسيات

### 1.1 الخط (Typography)
- **الخط المعتمد:** Cairo (Google Fonts) — نفس الخط المستخدم في كامل النظام
- **لا تُدخل خطوطًا جديدة** بدون قرار صريح

### 1.2 درجات الألوان النصية (ممنوع البهتان)

| الاستخدام | اللون HEX | التوكن CSS |
|-----------|-----------|------------|
| النص الأساسي (عناوين، بيانات مهمة) | `#172033` | `--color-inv-text-main` |
| النص الثانوي (labels، أسماء حقول) | `#344054` | `--color-inv-text-secondary` |
| النص المساعد (تلميحات، تواريخ ثانوية) | `#475467` | `--color-inv-text-supporting` |

**قواعد صارمة:**
- ❌ ممنوع استخدام `opacity` لتخفيف النصوص
- ❌ ممنوع ألوان رمادية أفتح من `#475467` للنصوص المقروءة
- ❌ ممنوع `text-slate-400` أو `text-slate-500` أو ما يقاربهم لأي نص مهم

### 1.3 أوزان الخطوط

| العنصر | الوزن | ملاحظة |
|--------|-------|--------|
| عناوين الصفحات | 800 | Extra Bold |
| رؤوس الجداول | 700 | Bold |
| Labels | 700 | Bold |
| بيانات الجداول | 600 | SemiBold |
| نصوص الأزرار | 700 | Bold |
| نصوص الفلاتر | 500 | Medium |
| Breadcrumb نشط | 700 | Bold |
| Breadcrumb عادي | 600 | SemiBold |

### 1.4 أحجام الخطوط

| العنصر | الحجم Tailwind | البكسل |
|--------|---------------|--------|
| عنوان الصفحة | `text-xl` | 20px |
| رأس الجدول | `text-xs` | 12px |
| بيانات الجدول | `text-xs` | 12px |
| Labels | `text-[11px]` | 11px |
| أزرار | `text-xs` | 12px |
| بطاقة ملخص - قيمة | `text-base font-mono` | 16px |
| نص فارغ | `text-sm` | 14px |

---

## 2. نظام الألوان (Color System)

### 2.1 ألوان الموديول

| الغرض | اللون | التوكن |
|-------|-------|--------|
| Primary | `#2167B2` | `--color-inv-primary` |
| Primary Hover | `#1A5290` | `--color-inv-primary-hover` |
| Primary Light | `#EFF6FF` | `--color-inv-primary-light` |

### 2.2 ألوان الجداول

| العنصر | اللون | التوكن |
|--------|-------|--------|
| خلفية رأس الجدول | `#E5ECF4` | `--color-inv-table-header-bg` |
| حدود الجدول | `#D5DEE8` | `--color-inv-table-border` |
| الصف المتناوب | `#F7F9FC` | `--color-inv-table-alt-row` |
| Hover | `#EAF2FB` | `--color-inv-table-hover` |

### 2.3 الحالة المعنوية (Semantic)

| الحالة | الخلفية | النص | الحد |
|--------|---------|------|------|
| Success (أخضر) | `#ECFDF5` | `#059669` | `#6EE7B7` |
| Warning (برتقالي) | `#FFFBEB` | `#D97706` | `#FCD34D` |
| Danger (أحمر) | `#FEF2F2` | `#DC2626` | `#FCA5A5` |
| Info (أزرق) | `#EFF6FF` | `#2167B2` | `#93C5FD` |
| Neutral (رمادي) | `#F1F5F9` | `#344054` | `#D5DEE8` |

### 2.4 خلفية الصفحة
- تُحافظ على `--color-bg-main: #F1F5F9` المتوافقة مع النظام الحالي

---

## 3. Data Tables — معايير الجداول

### 3.1 الأبعاد

| العنصر | القيمة | Tailwind |
|--------|--------|----------|
| ارتفاع رأس الجدول | 44–48px | `py-3 px-4` |
| ارتفاع الصف | 48–54px | `py-3.5 px-4` |
| عرض Scrollbar أفقي | 12–14px | Custom CSS |

### 3.2 التنسيق البصري

```
╔════════════════════════════════════════════════════╗
║ DataTableToolbar (تصدير + رؤية أعمدة + عدد)       ║ ← bg-slate-50/80
╠════════════════════════════════════════════════════╣
║ رأس الجدول (Sticky)                               ║ ← #E5ECF4, font-weight:700
╠────────────────────────────────────────────────────╣
║ صف 1 (أبيض)                                       ║ ← bg-white
╠────────────────────────────────────────────────────╣
║ صف 2 (متناوب)                                     ║ ← #F7F9FC
╠────────────────────────────────────────────────────╣
║ صف 3 (Hover)                                      ║ ← #EAF2FB
╠════════════════════════════════════════════════════╣
║ Footer الإجماليات                                  ║ ← #E5ECF4, font-weight:700
╠════════════════════════════════════════════════════╣
║ Pagination                                         ║ ← bg-slate-50/80
╚════════════════════════════════════════════════════╝
```

### 3.3 القواعد

- ✅ حدود أفقية هادئة (`border-b` بلون `#D5DEE8`)
- ❌ لا حدود عمودية (ممنوع)
- ✅ تظليل متناوب خفيف (`even:bg-[#F7F9FC]`)
- ✅ Hover واضح (`hover:bg-[#EAF2FB]`)
- ✅ رأس Sticky عند التمرير (`sticky top-0 z-10`)
- ✅ Sort Arrows مرئية (أسهم ↑↓ بجانب اسم العمود)
- ✅ أرقام بـ `font-variant-numeric: tabular-nums` + `font-mono`
- ✅ محاذاة الأرقام والمبالغ لليسار (`text-left`)
- ❌ لا ازدحام ولا ضغط

---

## 4. Dropdown & Actions

| المعيار | القيمة |
|---------|--------|
| الخلفية | `#FFFFFF` |
| الحدود | `border border-[#D5DEE8]` |
| الظل | `shadow-xl` (خفيف واحترافي) |
| ارتفاع العنصر | `py-2 px-3` → 36–40px |
| لون النص | `#172033` |
| الأيقونة | `w-4 h-4` متناسقة |
| Hover | `hover:bg-[#EAF2FB]` |
| الزوايا | `rounded-xl` |
| التحريك | `animate-fade-in` |
| Portal | يُستخدم عند الحاجة لتجنب القص |
| الاتجاه | ذكي حسب المساحة المتاحة |

---

## 5. Status Badges — شارات حالات المخزون

### التنسيق العام
```jsx
<span className="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold border">
    <Icon className="w-3.5 h-3.5" />
    النص
</span>
```

### جدول الحالات

| الحالة | المفتاح | النص | الأيقونة | BG | Text | Border |
|--------|---------|------|----------|-----|------|--------|
| مسودة | `draft` | مسودة | `Clock` | `#F1F5F9` | `#344054` | `#D5DEE8` |
| مرحّل | `posted` | مرحّل | `CheckCircle2` | `#ECFDF5` | `#059669` | `#6EE7B7` |
| مُرسل | `sent` | مُرسل | `Send` | `#EFF6FF` | `#2167B2` | `#93C5FD` |
| تم الاستلام | `received` | تم الاستلام | `PackageCheck` | `#ECFDF5` | `#059669` | `#6EE7B7` |
| قيد النقل | `in_transit` | قيد النقل | `Truck` | `#EFF6FF` | `#2167B2` | `#93C5FD` |
| تالف | `damaged` | تالف | `AlertTriangle` | `#FEF2F2` | `#DC2626` | `#FCA5A5` |
| ملغى | `cancelled` | ملغى | `X` | `#FEF2F2` | `#DC2626` | `#FCA5A5` |
| جزئي | `partial` | استلام جزئي | `Clock` | `#FFFBEB` | `#D97706` | `#FCD34D` |

---

## 6. Layout & Spacing

| المعيار | القيمة |
|---------|--------|
| ارتفاع الأزرار | `py-2 px-4` → ~36px |
| ارتفاع حقول الإدخال | `py-1.5 px-3` → ~34px |
| المسافة بين الأقسام | `mb-6` (24px) |
| المسافة بين عناصر الفلاتر | `gap-3` (12px) |
| الحشو الداخلي للكارت | `p-4` (16px) |
| زوايا الكارت | `rounded-2xl` (16px) |
| Sidebar + Header | ✅ لا تغيير — نفس الهيكل الحالي |
| RTL | ✅ `dir="rtl"` معتمد عبر HTML الجذر |
| Responsive Grid | `grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-8` |

---

## 7. المكونات المشتركة (Shared Components)

### المكونات الموجودة (يعاد استخدامها)
1. `PageHeader` — رأس الصفحة + breadcrumb
2. `FilterPanel` + `FilterInput` + `FilterSelect` + `FilterDate`
3. `SalesTable` → يُعاد تسميته `DataTable` (أو يُستخدم كما هو)
4. `DataTableToolbar` — شريط أدوات الجدول
5. `Pagination` — التنقل بين الصفحات
6. `ModalShell` — هيكل المودال
7. `SummaryCards` — بطاقات الملخص
8. `formatCurrency` / `formatDate` — مساعدات التنسيق

### مكونات جديدة للمخزون
1. **`InventoryStatusBadge`** — شارات حالات المخزون (draft, posted, sent, received, damaged, cancelled)
2. **`InventoryRowActions`** — قائمة إجراءات صف المخزون
3. **`StockQuantityCell`** — خلية كمية بأيقونة تحذير
4. **`WarehouseSelector`** — محدد المستودعات المشترك
5. **`InventoryTotalsFooter`** — ذيل إجماليات الجدول

---

## 8. أنماط CSS إضافية

```css
/* Tabular Numbers للجداول المحاسبية */
.tabular-nums {
    font-variant-numeric: tabular-nums;
}

/* Scrollbar عريض لجداول المخزون */
.inv-table-scroll::-webkit-scrollbar {
    height: 12px;
}
.inv-table-scroll::-webkit-scrollbar-track {
    background: #F1F5F9;
    border-radius: 6px;
}
.inv-table-scroll::-webkit-scrollbar-thumb {
    background: #CBD5E1;
    border-radius: 6px;
    border: 2px solid #F1F5F9;
}
.inv-table-scroll::-webkit-scrollbar-thumb:hover {
    background: #94A3B8;
}
```

---

## 9. ما هو ممنوع

- ❌ ألوان Dark Theme (bg-slate-900, text-white, border-slate-800)
- ❌ ألوان inline hardcoded بدلاً من التوكنات
- ❌ opacity على النصوص المقروءة
- ❌ ألوان رمادية فاتحة (أعلى من #475467) على نصوص مهمة
- ❌ حدود عمودية كثيفة في الجداول
- ❌ ازدحام العناصر أو ضغطها
- ❌ تغيير الهيكل العام (Sidebar, Header, AppLayout)
- ❌ إدخال خطوط جديدة بدون قرار
- ❌ كسر RTL
- ❌ تجاهل Responsive
