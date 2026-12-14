خطة التثبيت المحاسبي للنواة — Batch 1: Accounting Core Stabilization Plan

حالة الدفعة: تحليل وتخطيط هندسي فقط (Read-Only) — لم يُنفّذ أي تعديل على الملفات أو قاعدة البيانات.

أولاً: مقارنة المراجع المعمارية بنتائج التدقيق (Batch 0)

بمراجعة DECISIONS.md وDB_SCHEMA.md وPROGRESS.md وREFERENCE_GENERAL_LEDGER_AND_BANKING.md مع الكود الفعلي:

المرجع / القاعدة الموثقة	ما ورد في المراجع	الواقع الفعلي في الكود (Batch 0 + التحقق المباشر)
هيكل الحسابات ومنع الترحيل على التجميعية (DB_SCHEMA.md)	عمود is_header يمنع الترحيل المباشر على الحسابات التجميعية	جدول accounts يحمل is_parent وis_header معاً؛ JournalService::post() يفحص is_header فقط، بينما AccountController وAccounts/Index.jsx يضبطان is_parent فقط.
دقة المبالغ وتقريب القيود (DB_SCHEMA.md، DECISIONS.md)	التخزين DECIMAL(18,4)، وADR-26 يقرّب قيود COGS لخانتين مع ترحيل فروق الكسور؛ JournalService يفرض SUM(debit) = SUM(credit)	AccountingService وaccountBalance() وtrialBalance() تعمل بدقة 4 خانات، بينما JournalService::post() يقارن بتقريب خانتين round(..., 2) مما يُمرر فرقاً حتى 0.0049.
القيود المعكوسة (DB_SCHEMA.md، ADR-35)	القيد الأصلي يتحول إلى reversed ويُنشأ قيد عكسي بحالة posted	JournalService يحسب الأرصدة من ['posted', 'reversed']، لكن DashboardService يفلتر status = 'posted' فقط، فيفصل العكسي عن الأصلي ويُنتج انحرافاً بمقدار القيد.
فشل ReturnJournalTest (PROGRESS.md)	مسجل في PROGRESS.md أن 1 اختبار يفشل في ReturnJournalTest بسبب تعديلات سابقة في SaleService.php	مؤكد بالكود: خصم الفاتورة يعيد تقليص الضريبة المُمرّرة يدوياً بدون tax_id، وSalePayment يُسجّل/يُرحّل بالمبلغ قبل الخصم، مما يترك -2.70 في حساب AR (1130).
الرصيد الافتتاحي لجهات التعامل (ADR-18 في DB_SCHEMA.md)	أي opening_balance > 0 يتحول تلقائياً إلى قيد AR 1130 / AP 2100 مقابل 3500	موثق كمشكلة مؤجلة في contacts-deferred-decisions.md: ContactController وContactImportController يكتبان في contact_ledger_entries فقط دون JournalEntry.
شاشات الحسابات العامة والبنوك (REFERENCE_GENERAL_LEDGER_AND_BANKING.md)	17 شاشة/مودال للشيكات والسندات والخزينة والبنوك	جميعها لم تُبنَ بعد (تعرض ModuleView)، والمقرر معالجة تثبيت النواة (Batch 1) أولاً قبل بنائها.
ثانياً: التحليل الهندسي وخطة المعالجة لكل بند
البند 1: توحيد منطق is_header وis_parent ومنع الترحيل على الحسابات التجميعية
السبب الجذري
الجدول 2026_10_20_000001_create_chart_of_accounts_and_cost_centers_tables.php أنشأ عمودين منفصلين (is_parent وis_header) دون مزامنة إلزامية بينهما.
JournalService::post() يفحص if ($account->is_header) فقط ولا يفحص is_parent أو وجود أبناء فعليين.
AccountController::store() وAccountController::update() ترفعان is_parent = true على الحساب الأب عند إضافة/نقل ابن تحته، لكنها تترك is_header = false ولا تفحص إن كان الأب يملك قيوداً سابقة (journal_lines).
StoreAccountRequest وUpdateAccountRequest تقبلان الحقلين منفصلين دون تحقق من وجود قيود أو أبناء.
الملفات والدوال المتأثرة
JournalService.php — دالة post()
Account.php — booted() (static::saving)
AccountController.php — store(), update(), destroy() (ومراجعة index() لعرض الشجرة كاملة دون بتر المستويات 3-4)
StoreAccountRequest.php وUpdateAccountRequest.php
الحل المقترح (دون Migrations)
في JournalService::post(): رفض الترحيل برمي HeaderAccountPostingException إذا تحقق أي من:
$account->is_header
$account->is_parent
$account->children()->exists()
في Account::booted() (static::saving):
توحيد العلمين: جعل is_header وis_parent متطابقين منطقياً ($isSummary = (bool) ($account->is_header || $account->is_parent)؛ وإذا كان للحساب أبناء فعلياً يُلزم أن يكونا true). استثناء واحد عند التعديل الصريح من true إلى false: يُسمح فقط إذا لم يكن للحساب أي أبناء (!$account->children()->exists()).
منع تحويل أي حساب لديه journal_lines إلى تجميعي: إذا كان الحساب موجوداً وله $account->journalLines()->exists() وأصبح is_header/is_parent = true -> رمي DomainException.
التحقق من الحساب الأب عند تعيين parent_id: إذا كان للأب المحدد $parent->journalLines()->exists() -> رمي DomainException ("لا يمكن تفريع حساب مرتبط بقيود يومية")؛ وإلا تُحدّث حالتاه is_header = true وis_parent = true داخل نفس العملية.
في StoreAccountRequest وUpdateAccountRequest وAccountController:
التحقق على مستوى الطلب من أن parent_id المختار ليس له journal_lines، ومن أن الحساب الذي له أبناء لا يُحوّل إلى فرعي (is_header=false / is_parent=false).
مزامنة الحقلين قبل Account::create()/update() وحماية AccountController::update() وdestroy() بفحص الصلاحيات (accounts.view/accounting.view).
مخاطر الحل وتأثيره على الموديولات الأخرى
مخاطر الاختبارات القائمة: فُحصت ChartOfAccountsStabilizationTest.php وJournalServiceTest.php وSaleInvoiceJournalTest.php:
في ChartOfAccountsStabilizationTest (test_prevent_self_parenting_and_circular_loops وtest_prevent_circular_descendant_loop وtest_prevent_deleting_account_with_children): يُنشَأ $parent ثم $child ثم $grandChild، وتُجرى اختبارات دوران parent_id دون وجود journal_lines. مزامنة is_header وis_parent ستُضبط أوتوماتيكياً على $parent و$child ولن تكسر هذه الاختبارات، بشرط ألا تمنع saving إعادة التوجيه طالما لا توجد journal_lines.
انتبه: في ChartOfAccountsStabilizationTest::test_prevent_self_parenting_and_circular_loops (lines 78-105) $child لا يملك journal_lines، لذا تعيين $parent->is_parent = true, is_header = true عند إنشاء $child آمن، لكن في test_prevent_circular_descendant_loop يجب التأكد من أن التحقق من الحلقات الدائرية (getAllDescendantIds) يعمل قبل تحديث الأب.
تأثير على البيانات الحية: إذا وُجدت حسابات في قاعدة البيانات الحالية مضبوطة بـ is_parent = true وis_header = false ولها journal_lines تاريخية، فإن JournalService::post() سيمنع الترحيل الجديد عليها (وهو المطلوب محاسبياً)، مع بقاء القيود التاريخية كما هي.
الاختبارات الحالية التي يجب تشغيلها
tests/Feature/PhaseA/ChartOfAccountsStabilizationTest.php
tests/Feature/PhaseD1/JournalServiceTest.php
tests/Feature/PhaseD2/ (كامل المجلد)
الاختبارات الجديدة التي يجب إضافتها
منع JournalService::post() عندما يكون is_parent = true حتى لو is_header = false.
منع JournalService::post() عندما يكون للحساب أبناء فعليون حتى لو العلمان false.
منع إضافة حساب فرعي تحت حساب فرعي لديه journal_lines (على مستوى Account وPOST /accounts).
تزامن is_header وis_parent على الأب تلقائياً عند إضافة ابن تحت حساب فارغ عبر AccountController::store().
معايير القبول الواضحة
لا يمكن لأي قيد أن يُرحّل على حساب تجميعي أو له أبناء بأي مسار.
لا يمكن تحويل حساب يحتوي على حركات journal_lines إلى حساب أب/تجميعي.
الحقلان is_header وis_parent متطابقان دائماً لأي حساب يُنشأ أو يُحدّث.
البند 2: إصلاح دقة التوازن في JournalService::post() لتتوافق مع decimal(18,4)
السبب الجذري
أعمدة debit وcredit في journal_lines معرّفة بدقة DECIMAL(18,4) في 2026_10_31_000001_create_journal_tables.php وفي JournalLine.php.
JournalService::post() يجمع ويقارن باستخدام round($lines->sum('debit'), 2) وround($lines->sum('credit'), 2)، ما يسمح بمرور فرق غير متوازن يصل إلى 0.0049 (مثلاً 100.0040 مدين مقابل 100.0000 دائن يمر لأن كليهما يتقرب إلى 100.00)، بينما JournalService::trialBalance() وAccountingInvariantTest.php تتحقق من التوازن بدقة 4 خانات.
إضافةً لذلك، JournalService::validateLines() لا يرفض السطور الصفرية (debit == 0 && credit == 0).
الملفات والدوال المتأثرة
JournalService.php — post()، وvalidateLines() (lines 264-282)
الحل المقترح
في JournalService::post():
حساب المجموع بدقة 4 خانات عبر وحدات صحيحة (scaled integers بمقدار 10000 أو bcadd بمقياس 4) لتجنب أخطاء تمثيل الفاصلة العائمة في PHP:
تحويل كل سطر إلى intval(round((float) $line->debit * 10000)) ومجموعه ومقارنته بمجموع credit، مع عرض القيم بصيغة 4 خانات عشرية في رسالة UnbalancedJournalException.
في JournalService::validateLines():
رفض أي سطر يكون فيه $debit <= 0 && $credit <= 0 (أو إبقاء هذا الفحص عند الترحيل/الإنشاء — بعد التحقق من أن جميع المستدعين في AccountingService يتخطون المبالغ <= 0، وهو ما تم التأكد منه في AccountingService.php).
مخاطر الحل وتأثيره على الموديولات الأخرى
فُحصت AccountingService.php:
في postSaleInvoice (lines 99-113): إذا وُجد خصم فاتورة وتقريب نسبي على عدة أسطر: لاحظ في السطر 105: $netAfterHeaderDiscount = round(max(0, $item['net'] - $discountShare), 4) — لو توزعت كسور خصم الفاتورة مع تقريب round(..., 4) في آخر سطر $discountShare = round($headerDiscount - $allocatedDiscount, 4)، فإن مجموع صافي الإيرادات يطابق total_amount - tax_amount - shipping_amount بدقة 4 خانات إلا إذا كانت الضريبة محصّلة بجمع round(..., 2) أو كان headerDiscount > totalLineNets! يجب مراجعة هذا في AccountingService والاختبار عبر AccountingInvariantTest وSaleInvoiceJournalTest للتأكد من عدم انكسار أي قيد قائم بدقة 4 خانات!
تنبيه مهم: في SaleService::create() (line 259)، $totalAmount = max(0, $subtotal - $headerDiscountAmount) + $linesTaxAmount + $shippingAmt; قد يختلف بأجزاء عشرية بسيطة إن لم يُقرّب $headerDiscountAmount إلى 4 خانات قبل الطرح (السطر 281 يقرّب discount_amount إلى 4 خانات عند الحفظ في SaleOrder بينما السطر 259 استعمل $headerDiscountAmount غير مقرّب!). توحيد تقريب $headerDiscountAmount = round($headerDiscountAmount, 4) في SaleService::create() يمنع فرق 0.0001 عند فحص توازن JournalService::post() بـ 4 خانات!
الاختبارات الحالية التي يجب تشغيلها
tests/Feature/PhaseD1/JournalServiceTest.php
tests/Feature/PhaseD2/ (كل الاختبارات)
tests/Feature/PhaseC2/SaleOrderTest.php وPosTaxCalculationTest.php
الاختبارات الجديدة التي يجب إضافتها
رفض ترحيل قيد بفارق 0.0040 أو 0.0001 (UnbalancedJournalException).
نجاح ترحيل قيد متوازن بدقة 4 خانات (100.1234 مدين مقابل 100.1234 دائن).
رفض سطر بمبلغ صفري (debit = 0, credit = 0).
معايير القبول الواضحة
لا يُرحّل أي قيد إذا اختلف مجموع debit عن credit على مستوى 0.0001 (4 خانات عشرية).
بقاء جميع قيود المبيعات والمشتريات والمرتجعات والمخزون الحالية متوازنة تماماً دون استثناءات.
البند 3: مراجعة DashboardService وطريقة احتساب القيود الأصلية والمعكوسة
السبب الجذري
في JournalService::reverse()، القيد الأصلي تُغيّر حالته إلى reversed ويُنشأ قيد عكسي بحالة posted (مدينه دائن الأصلي ودائنه مدين الأصلي).
لهذا السبب يجمع JournalService::accountBalance() وtrialBalance() الحالتين whereIn('journal_entries.status', ['posted', 'reversed']) حتى يلغي القيد العكسي أثر الأصلي ليصبح الصافي صفراً.
لكن DashboardService.php في استعلامي $liquidQuery (السطر 427) و$glPeriodQuery (السطر 442) يستعلم ->where('je.status', 'posted') فقط!
النتيجة: عند عكس أي قيد (مثل حذف دفعة بيع/شراء عبر reverseForDocument)، يُستبعد القيد الأصلي (reversed) ويُحتسب القيد العكسي (posted) وحده، مما يُنقص رصيد السيولة أو الإيرادات بقيمة سالبة وهمية مساوية لقيمة القيد المعكوس.
أما $journalsCountQuery (DashboardService.php:537) فحالته where('status', 'posted') — يجب التحقق مما إذا كان المطلوب عدّ القيود النشطة غير المعكوسة فقط (posted فقط أو ['posted', 'reversed']) ومواءمته مع DashboardTest.php.
الملفات والدوال المتأثرة
DashboardService.php (والمراجعة عند السطر 537) — getDashboardData() / دالة حساب KPIs
الحل المقترح
تعديل السطرين 427 و442 في DashboardService.php من ->where('je.status', 'posted') إلى ->whereIn('je.status', ['posted', 'reversed'])، ليتطابقا تماماً مع JournalService::accountBalance() وtrialBalance().
الإبقاء على $journalsCountQuery (line 537) مع فحص DashboardTest.php؛ وإن أُريد احتساب إجمالي القيود السارية غير المعكوسة فيُفصل صراحةً أو يُضاف تعليق توضيحي، مع ضمان عدم كسر DashboardTest.
مخاطر الحل وتأثيره على الموديولات الأخرى
مخاطر منخفضة جداً: فقط القراءة المالية في لوحة التحكم تتصحح عند وجود قيود معكوسة؛ لا يمس أي منطق ترحيل أو فواتير.
ملاحظة تاريخ العكس: لأن JournalService::reverse() ينشئ القيد العكسي بتاريخ اليوم now() (JournalService.php:182)، فإن القيد الأصلي إذا كان في يوم/فترة سابقة قبل $from والقيد العكسي في الفترة الحالية بين $from و$to سيبقى رصيد السيولة التراكمي (<= $to) دقيقاً 0، أما الإيرادات الدورية (>= $from && <= $to) فتتأثر في فترة العكس كأي قيد عكسي قياسي في المحاسبة.
الاختبارات الحالية التي يجب تشغيلها
tests/Feature/DashboardTest.php
الاختبارات الجديدة التي يجب إضافتها
اختبار في DashboardTest ينشئ قيد قبض نقدي + قيد إيراد مبيعات، ثم يعكسهما عبر JournalService::reverse()، ويتأكد من أن cashBankBalance وglRevenue4100 وgrossProfit تعود إلى 0.00 (لا تصبح سالبة).
معايير القبول الواضحة
بعد عكس أي قيد نقدي أو إيراد أو تكلفة، يتطابق cashBankBalance وglRevenue4100 وglCogs5100 في لوحة التحكم تماماً مع JournalService::accountBalance().
البند 4: تحليل سبب فشل ReturnJournalTest وإعداد حل يحافظ على صحة الضريبة والخصومات والمدفوعات
السبب الجذري الدقيق (علة مزدوجة في SaleService.php)

في اختبار ReturnJournalTest.php:255-342:

المنتج غير مربوط بضريبة (tax_id = null).
المدخلات: 2 × 100 = 200، خصم رأس الفاتورة = 20 (الصافي الخاضع للضريبة = 180)، شحن = 10، ضريبة السطر المُمرّرة = 27 (180 × 15%)، والدفعة النقدية = 217 (180 + 27 + 10).
ما يحدث داخل SaleService::create():
الخطأ الأول (تقليص الضريبة اليدوية خطأً عند tax_id = null): في السطر 227 يدخل شرط if ($headerDiscountAmount > 0 && $subtotal > 0) لإعادة توزيع خصم الرأس على الضريبة. وبما أن $productForTax->tax_id يساوي null، يدخل التنفيذ في elseif ($lineSub > 0 && (float) $line['tax_amount'] > 0) (السطر 243-244) ويضرب الضريبة المُمرّرة 27 في نسبة (180 / 200) = 0.9، فتصبح 24.30! وبذلك يصبح $order->total_amount = 180 + 24.30 + 10 = 214.30 بدلاً من 217.00.
(ملاحظة تحقق إضافية): نفس الظاهرة تحدث في AccountingInvariantTest.php:272-298 حيث تحوّل الإجمالي من 657.50 إلى 650.63 وبقي الفرق -6.87 في AR غير مرصود لأن الاختبار قارن AR مع ContactLedgerEntry فقط!
(ملاحظة تحقق من الواجهة): في Sales/Create.jsx يمكن للمستخدم اختيار ضريبة على السطر (line.tax_id) حتى لو لم يكن على المنتج tax_id؛ أما SaleService::create() في السطر 239 يفحص $productForTax->tax_id فقط ويهمل $line['tax_id']!
الخطأ الثاني (تخزين دفعة أكبر من إجمالي الفاتورة في SalePayment وترحيلها لـ AR): في SaleService::recordPayment():
يُسجّل SalePayment بمبلغ $amount = 217.00 كاملاً (السطر 448).
يقصّ SaleOrder.paid_amount إلى min($paid, $total) = 214.30 (السطر 461)، لكنه يرسل $payment->amount (217.00) إلى ContactLedgerEntry وإلى AccountingService::postCustomerPayment($payment)!
وهكذا يُمدن AR بـ 214.30 في قيد الفاتورة ويُدائن AR بـ 217.00 في قيد الدفعة، فيتبقى -2.70 دائناً شاذاً في 1130 AR!
فجوة ثانوية مصاحبة في SaleService::create() (line 242): عندما يكون المنتج tax_type = 'inclusive' ويُطبق خصم على الرأس، يستعمل السطر 242 صيغة exclusive ($taxableNet * $taxRate / 100) بينما السطر 51 يستعمل inclusive ($taxableNet * $taxRate / (100 + $taxRate)).
الملفات والدوال المتأثرة
SaleService.php (create()) وSaleService.php (recordPayment())
مراجعة التوافق مع PosCheckoutService.php
الحل المقترح
في SaleService::create() (حساب الضريبة بعد خصم الرأس):
استخدام مرجع الضريبة الموحد: $effectiveTaxId = $productForTax?->tax_id ?? ($line['tax_id'] ?? null) مع مراعاة tax_type (inclusive مقابل exclusive).
إذا وُجد effectiveTaxId ومعدل ضريبة > 0: يعيد الخادم حساب الضريبة من taxableNet وفق tax_type (يحفظ دقة PosTaxCalculationTest بالكامل).
إذا لم يوجد tax_id (لا على المنتج ولا على السطر) وقُدمت tax_amount يدوية في الطلب:
لا تُضرب الضريبة المُمرّرة يدوياً في $taxableNet / $lineSub إذا كانت متطابقة مع القيمة المُدخلة الصافية؟ انتبه للتمييز الدقيق: هناك حالتان:
الحالة أ: استدعاء برمجي/واجهة مرر line.total_amount == lineSub + line.tax_amount (أي أن line.tax_amount محسوب على السطر قبل خصم الرأس، مثلما تفعل Sales/Create.jsx:435-451 حيث تحسب ضريبة السطر قبل خصم الرأس وتطرح headerDiscount من الإجمالي!). انتبه هنا! إذا أرسلت واجهة Sales/Create.jsx خصم رأس بدون tax_id على المنتج ولا السطر، فالمستخدم أحياناً يمرر ضريبة السطر كاملة؛ بينما في ReturnJournalTest:302-303 وAccountingInvariantTest:287-288 مرر المستدعي line.tax_amount = 27 (على الصافي بعد الخصم) بينما line.total_amount = 227 (يعني 200 + 27)!
التحليل الدقيق للحالتين:
في Sales/Create.jsx: عند اختيار منتج له tax_id، يُرسل line.tax_id، وإذا طبّق المستخدم line.tax_id على منتج بلا ضريبة يُرسل line.tax_id. لذا اعتماد $line['tax_id'] ?? $productForTax?->tax_id يغطي كل فواتير الضريبة المعرّفة في النظام.
أما إذا كان tax_id = null على المنتج والسطر معاً وأُرسلت tax_amount يدوية (بدون ضريبة نظامية)، فعدم تقليص tax_amount اليدوية (أو إرجاعها كما أرسلها المستدعي لأنها مبلغ ضريبة مقطوع خارج محرك الضرائب التلقائي، لا نسبة على lineSub) يحل ReturnJournalTest وAccountingInvariantTest معاً، ويبقى خصم الرأس يُطرح من subtotal في السطر 259. (تأكيد: لا يوجد أي اختبار في SaleOrderTest أو PosTaxCalculationTest أو SaleScreensTest يعتمد على تقليص ضريبة يدوية بدون tax_id عند خصم الرأس — تم التحقق من SaleOrderTest.php وPosTaxCalculationTest.php!).
توحيد تقريب $headerDiscountAmount = round($headerDiscountAmount, 4) قبل حساب $totalAmount في السطر 259، وحساب line['total_amount'] بشكل متسق مع AccountingService::postSaleInvoice().
في SaleService::recordPayment():
منع تسجيل SalePayment يتجاوز المتبقي المستحق على الفاتورة؟
تحقق هام: هل يوجد اختبار يمرر دفعة زائدة لـ SaleService::recordPayment() مباشرة ويتوقع قبولها؟
في PosCheckoutService.php:347: POS يقوم مسبقاً بعمل min($tenderedAmt, $remainingOrderAmount) قبل استدعاء SaleService::create(), بحيث يصل إلى recordPayment() المبلغ المطبق فعلياً فقط (وهذا ما يختبره PosTaxCalculationTest:420: SalePayment.amount == 7348.50).
في SaleService::recordPayment(): إذا كان $remaining = round((float) $order->total_amount - (float) $order->payments()->sum('amount'), 4), وعند وجود $amount > $remaining + 0.0001:
إما قصّ المبلغ المطبق أو رفض الدفع الزائد بـ InvalidArgumentException عند استدعاء recordPayment() مباشرة (باستثناء ترك PosCheckoutService يمرر المبلغ المطبق مسبقاً مع ملاحظة الفكة). الرفض الصريح للدفع الزائد غير المعالج (if ($amount > $remaining + 0.01) مع التحقق من وجود lockForUpdate() على $order) يمنع تماماً حدوث رصيد AR سالب مستقبلاً! (مع قص كسور الهللات الأقل من 0.0001).
مخاطر الحل وتأثيره على الموديولات الأخرى
اختبار PosTaxCalculationTest: الحالات الأربع و13 اختباراً تستخدم tax_id على المنتج، فتظل تستخدم مسار حساب الضريبة بالخادم ($taxRate) دون تغيير.
اختبار SaleOrderTest::test_header_and_line_discounts_calculated_correctly: لا يستخدم ضريبة (tax_amount = 0)، فلا يتأثر.
اختبار AccountingInvariantTest: تصبح فاتورة البيع النقدي بالخصم فيه مطابقة تماماً للدفع (657.50 == 657.50) دون أي رصيد -6.87 مقنّع في AR!
تأثير Sales/Create.jsx: يجب فحص أن Sales/Create.jsx عند وجود ضريبة على السطر + خصم على الرأس يحسب المجموع المتوقع بنفس معادلة الخادم (موصى بتوثيق ذلك في المراجعة دون تعديل الواجهة إلا إذا تطلّب توافقاً صريحاً).
الاختبارات الحالية التي يجب تشغيلها
tests/Feature/PhaseD2/ReturnJournalTest.php
tests/Feature/PhaseD2/AccountingInvariantTest.php
tests/Feature/PhaseC2/PosTaxCalculationTest.php
tests/Feature/PhaseC2/SaleOrderTest.php
tests/Feature/PhaseC2/SaleScreensTest.php
tests/Feature/PhaseC2/PosCheckoutTest.php
الاختبارات الجديدة التي يجب إضافتها
فاتورة بيع مع خصم فاتورة + شحن + منتج عليه tax_id 15% + دفع كامل، ثم التحقق من تطابق total_amount وpaid_amount وقيد AR = 0.
رفض محاولة تسجيل SalePayment بمبلغ يتجاوز المتبقي من الفاتورة (total_amount - paid_amount).
معايير القبول الواضحة
نجاح ReturnJournalTest::test_cash_sale_217_then_full_cash_return_results_in_zero_ar_and_zero_cash بنسبة 100% (AR == 0.0 وCash == 0.0).
نجاح كافة اختبارات PosTaxCalculationTest وAccountingInvariantTest وSaleOrderTest دون أي انحراف.
البند 5: مراجعة JournalService::post() وreverse() وإضافة حماية التزامن باستخدام lockForUpdate()
السبب الجذري
في JournalService::post()، يُقرأ $entry->status و$fiscalYear دون قفل صف القيد lockForUpdate().
في JournalService::reverse()، يُقرأ $entry->status و$entry->reversed_entry_id دون قفل lockForUpdate(). عند تنفيذ طلبين متزامنين لعكس نفس القيد:
كلا الطلبين قد يجتاز status === 'posted' وreversed_entry_id === null.
كلاهما سينشئ قيداً عكسياً جديداً ويرحّله ($this->create + $this->post) قبل أن يحدّث أحدهما القيد الأصلي (وحينها يرفض Trigger trg_je_no_update الثاني بعد أن يكون القيد العكسي الثاني قد ترحّل فعلاً أو يتسبب بـ rollback متأخر).
كذلك JournalService::create() (line 35) وpost() (line 92) وreverse() (line 163) تقرأ FiscalYear دون قفل مشترك/تشاؤمي؛ إذا أُغلقت السنة المالية في معاملة موازية فقد ينفذ الترحيل في سنة مغلقة.
الملفات والدوال المتأثرة
JournalService.php — create(), post(), reverse()
الحل المقترح
داخل DB::transaction() في JournalService::post():
قفل صف القيد أولاً: $entry = JournalEntry::whereKey($entry->id)->lockForUpdate()->firstOrFail();
قفل صف السنة المالية: $fiscalYear = FiscalYear::whereKey($entry->fiscal_year_id)->lockForUpdate()->firstOrFail();
إجراء جميع الفحوصات (status !== 'draft', branch_id, fiscalYear->status === 'closed', نطاق التاريخ، عدد الأسطر، حالة الحسابات، توازن 4 خانات) على السجل المقفول.
داخل DB::transaction() في JournalService::reverse():
قفل صف القيد الأصلي أولاً: $entry = JournalEntry::whereKey($entry->id)->lockForUpdate()->firstOrFail();
قفل صف السنة المالية (FiscalYear::whereKey($entry->fiscal_year_id)->lockForUpdate()->firstOrFail()).
إعادة فحص $entry->status !== 'posted' و$entry->reversed_entry_id !== null بعد القفل.
داخل DB::transaction() في JournalService::create():
قفل صف السنة المالية بـ lockForUpdate() عند التحقق من status === 'closed'.
ملاحظة ترتيب الأقفال (Deadlock Avoidance):
في reverse() تُنفذ create() وpost() داخل نفس المعاملة على نفس $fiscalYear؛ بما أن معاملة MySQL تحتفظ بالأقفال حتى نهاية المعاملة، فقفل $entry الأصلي أولاً ثم $fiscalYear، وفي post() (عند استدعائه على $reversedEntry الجديد) قفل $reversedEntry ثم $fiscalYear (المقفول مسبقاً في نفس الجلسة) يحافظ على ترتيب ثابت: JournalEntry -> FiscalYear (والـ DocumentSequenceService يقفل document_sequences بعد FiscalYear -> JournalEntry إن وُجد). يجب الحفاظ على نفس ترتيب الأقفال دائماً (JournalEntry إن وُجد -> FiscalYear -> DocumentSequence).
مخاطر الحل وتأثيره على الموديولات الأخرى
احتمال Lock Wait / Deadlock: إذا تم استدعاء post() أو reverse() من داخل معاملة أخرى تمسك قفل FiscalYear أولاً ثم JournalEntry، قد ينعكس الترتيب!
لتفادي أي Deadlock بين create() (FiscalYear -> DocumentSequence) وpost() (JournalEntry -> FiscalYear): إذا استدعى AccountingService::findOrCreateAndPost() دالتي create() ثم post() داخل DB::transaction(), فستحمل المعاملة قفل FiscalYear أولاً عند create() ثم JournalEntry الجديد عند post() (ولن يتنافس عليه معاملة أخرى لأن $reversedEntry/$entry لم يُلتزم بعد في DB!). ومع ذلك، الالتزام بترتيب موحد عند وجود قيد قائم (JournalEntry::lockForUpdate() ثم FiscalYear::lockForUpdate()) وقراءة FiscalYear بـ lockForUpdate() يضمن عدم وجود تعارض مع فحوصات أخرى لأن لا أحد يقفل FiscalYear ثم JournalEntry قديم.
الاختبارات الحالية التي يجب تشغيلها
tests/Feature/PhaseD1/JournalServiceTest.php
tests/Feature/PhaseD2/PaymentJournalTest.php
tests/Feature/PhaseA/FiscalYearDocumentProtectionTest.php
الاختبارات الجديدة التي يجب إضافتها
محاولة عكس قيد مرتين متتاليتين مع التحقق من قفل السجل ومنع توليد قيد عكسي ثانٍ، مع إرجاع ImmutableJournalException في المحاولة الثانية.
التحقق من استقرار سلوك reverse() عند استدعائه متتالياً عبر JournalEntry محمّل مسبقاً (stale model في الذاكرة بعد عكسه في قاعدة البيانات — يثبت فعالية إعادة التحميل بـ lockForUpdate() حتى مع نسخة قديمة في الذاكرة!).
معايير القبول الواضحة
إثبات أن استدعاء post($staleEntry) أو reverse($staleEntry) بنسخة قديمة من النموذج في الذاكرة بعد تغيّر الحالة في DB يُرفض بـ ImmutableJournalException بفضل lockForUpdate().
صفر حالات Deadlock في اختبارات الترحيل والعكس.
البند 6: تحليل الفجوات المحاسبية في مرتجعات المبيعات، والأرصدة الافتتاحية للعملاء والموردين
6-أ: الفجوات المحاسبية في مرتجعات المبيعات (SaleReturnController)
السبب الجذري
SaleReturnController::storePayment() ينشئ سجلاً في sale_return_payments مباشرة داخل المتحكم دون استدعاء SaleService أو AccountingService أو ContactLedgerEntry، ودون التحقق من تجاوز المبلغ المستحق أو عدم ازدواجية الصرف عندما يكون refund_method === 'cash' (حيث رحّل SaleService::createReturn() مسبقاً قيد sale_return_refund بكامل المبلغ!).
SaleReturnController::destroyPayment() يحذف SaleReturnPayment مباشرة دون عكس أي قيد محاسبي أو حذف/عكس ContactLedgerEntry.
SaleReturnController::update() يسمح بتغيير refund_method وstatus وdate على مرتجع confirmed دون تعديل أو عكس قيود GL أو المخزون أو ContactLedgerEntry.
SaleReturnController::destroy() يحذف المرتجع نهائياً حتى لو كان confirmed، تاركاً حركات المخزون (sale_return_in) وContactLedgerEntry وقيود JournalEntry الثلاثة (sale_return_revenue, sale_return_cogs, sale_return_refund) يتيمة في النظام!
الملفات والدوال المتأثرة
SaleReturnController.php — update(), destroy(), storePayment(), destroyPayment()
SaleService.php — إضافة recordReturnPayment(), deleteReturnPayment()
AccountingService.php — إضافة postSaleReturnRefundPayment(SaleReturnPayment $payment)
SaleReturn.php — مراجعة getPaidAmountAttribute()
(تنبيه هام حول جدول sale_return_payments): الجدول 2026_11_17_000001_create_sale_return_payments_table.php يملك payment_method_id فقط (وليس فيه treasury_id أو bank_account_id)؛ وبما أن Batch 1 يمنع إنشاء Migrations، فإن AccountingService::resolveCashBankAccount() يعمل عبر paymentMethod->account_id بسلاسة (لأن كل payment_method مربوط بـ account_id إلزامياً).
الحل المقترح (دون Migrations)
إضافة SaleService::recordReturnPayment() + AccountingService::postSaleReturnRefundPayment():
داخل DB::transaction():
قفل $saleReturn بـ lockForUpdate().
التحقق من أن $saleReturn->status === 'confirmed'.
منع التسجيل المزدوج إذا كان $saleReturn->refund_method === 'cash' وقد تم ترحيل قيد sale_return_refund عليه مسبقاً (لأنه مسدد نقداً بالكامل عند الإنشاء!).
التحقق من أن $paid + $amount <= $saleReturn->total_amount + 0.0001 (يمنع الصرف الزائد).
إنشاء SaleReturnPayment.
تسجيل ContactLedgerEntry مديناً للعميل (debit = $amount, reference_type = 'SaleReturnPayment', reference_id = $payment->id) لأن رد المبلغ للعميل يسوي الرصيد الدائن الناتج عن المرتجع.
ترحيل قيد GL عبر AccountingService::postSaleReturnRefundPayment($payment): مدين AR (1130) / دائن حساب طريقة الدفع (paymentMethod->account_id)، بـ journalable_type = 'SaleReturnPayment', entry_subtype = 'sale_return_refund_payment'.
إضافة SaleService::deleteReturnPayment():
داخل DB::transaction(): عكس قيد SaleReturnPayment عبر AccountingService::reverseForDocument('SaleReturnPayment', $payment->id)، وحذف ContactLedgerEntry المطابق (أو عكسه بقرار متسق مع SalePayment::booted() في SalePayment.php:60-62), ثم $payment->delete().
تقييد SaleReturnController::update() وdestroy():
في update(): إذا كان $saleReturn->status === 'confirmed', يُمنع تعديل refund_method أو date أو status (يُسمح فقط بتحديث notes أو يُردّ بـ 422 عند محاولة تعديل البيانات المالية/الحالة)، حفاظاً على تطابق GL والمخزون.
في destroy(): إذا كان $saleReturn->status === 'confirmed' أو كان له حركات مخزون/قيود يومية مرحلة -> يُمنع الحذف ويرد بـ 422 ("لا يمكن حذف مرتجع مبيعات مرحّل") تماشياً مع ADR-46 وStockVoucherController::destroy! ويُسمح بالحذف فقط للمرتجعات بحالة draft التي ليس لها قيود أو حركات مخزون.
مخاطر الحل وتأثيره على الموديولات الأخرى (مهم جداً!)
تأثير مؤكد على اختبار قائم: Screens11To15Test.php:389-507 (test_sale_return_edit_delete_installment_and_view_payments_lifecycle) ينفذ حالياً:
PUT /sales/returns/{$return->id} لتغيير refund_method من credit إلى cash على مرتجع confirmed.
POST /sales/returns/{$return->id}/payments بمبلغ 200 بعد تحويله لـ cash (والـ ChartOfAccountsSeeder غير مُشغّل في Screens11To15Test::setUp()!).
DELETE /sales/returns/{$return->id} على مرتجع confirmed.
القرار المطلوب اعتماده قبل التنفيذ: إما تحديث هذا الاختبار ليتوافق مع القواعد المحاسبية (تعديل/حذف draft، وأقساط على credit مع وجود حسابات 1130، ومنع حذف confirmed)، أو تأجيل إغلاق destroy/update لدفعة منفصلة إذا رغب المستخدم بإبقاء سلوك الشاشة القديم مؤقتاً. لا يُنصح أبداً بإبقاء حذف مرتجع مرحّل متاحاً لأنه يكسر التطابق المحاسبي والمخزني بالكامل.
6-ب: الفجوات المحاسبية في الأرصدة الافتتاحية للعملاء والموردين (ContactController وContactImportController)
السبب الجذري
وفق ADR-18 (DB_SCHEMA.md:30, 383-394)، الرصيد الافتتاحي للعميل/المورد يجب أن يُرحّل تلقائياً إلى دفتر الأستاذ العام (AR 1130 / AP 2100 مقابل 3500 أرصدة افتتاحية).
حالياً:
ContactController::suppliersStore()
ContactController::customersStore()
ContactImportController::import() جميعها تكتب في contact_ledger_entries فقط وتترك journal_entry_id = null ولا تنشئ أي JournalEntry!
النتيجة: بمجرد إضافة أي عميل أو مورد برصيد افتتاحي > 0، ينكسر تطابق 1130 AR / 2100 AP مع contact_ledger_entries.
الملفات والدوال المتأثرة
AccountingService.php — إضافة postContactOpeningBalance(Contact $contact, float $amount, string $balanceType, int $branchId, int $fiscalYearId, ?string $date = null): JournalEntry
ContactController.php وContactController.php — suppliersStore(), customersStore()
ContactImportController.php — import()
الحل المقترح
إضافة AccountingService::postContactOpeningBalance():
تحديد حساب الذمم بناءً على النوع:
customer: AccountCodes::AR (1130).
supplier: AccountCodes::AP (2100).
both: إذا كان opening_balance_type === 'debit' -> AccountCodes::AR (1130)؛ وإذا كان 'credit' -> AccountCodes::AP (2100).
الحساب المقابل: AccountCodes::OPENING_BALANCES (3500).
إذا كان الرصيد debit: مدين حساب الذمم (contact_id = $contact->id) / دائن 3500.
إذا كان الرصيد credit: مدين 3500 / دائن حساب الذمم (contact_id = $contact->id).
الترحيل via findOrCreateAndPost('Contact', $contact->id, 'contact_opening_balance', ...) لضمان الـ idempotency وإرجاع JournalEntry وتعبئة journal_entry_id في سطر ContactLedgerEntry.
تحديد branch_id لجهات التعامل المشتركة (ADR-48):
استخدام Auth::user()?->branch_id ?? Branch::query()->orderBy('id')->value('id')؛ وإذا لم يوجد أي فرع في النظام يُرمى DomainException.
استدعاء AccountingService::postContactOpeningBalance() داخل نفس الـ DB::transaction() في suppliersStore(), customersStore(), وContactImportController::import().
مخاطر الحل وتأثيره على الاختبارات والموديولات الأخرى (مهم جداً!)
اعتماد الاختبارات على ChartOfAccountsSeeder:
اختبارات ContactScreensTest.php وContactVisitsAndImportTest.php تنشئ جهات تعامل برصيد افتتاحي > 0 دون تشغيل ChartOfAccountsSeeder (2100 AP و3500 أرصدة افتتاحية غير موجودين في PhaseASeeder!).
إذا رمت postContactOpeningBalance() استثناء MissingAccountException عند غياب 1130/2100/3500 (وهو السلوك الصحيح في الإنتاج وفق ADR-35 وAccountingService), فستفشل تلك الاختبارات ما لم نضف $this->seed(ChartOfAccountsSeeder::class) في setUp() الخاص بها (أو في PhaseASeeder بعد مراجعة أثره على بقية الاختبارات — والأكثر أماناً تحديداً هو تحديث setUp() في الاختبارين المتأثرين أو التحقق من ChartOfAccountsStabilizationTest وSaleScreensTest).
كما يجب أن تملك بيئة ContactScreensTest فرعاً (Branch::factory()->create()) لأن ContactScreensTest::setUp() لا ينشئ فرعاً ($admin->branch_id قد يكون null؟ راجع CreatesAdminUser للتأكد).
الأرصدة الافتتاحية التاريخية قبل Batch 1: في أي قاعدة بيانات حية أُنشئت فيها جهات تعامل مسبقاً برصيد افتتاحي دون قيد GL، سيبقى فارق تاريخي حتى تُنفذ مطابقة/ترحيل تسوية لمرة واحدة (خارج Batch 1).
جهات type = 'both': في AccountingInvariantTest.php:436-439 يستثني الاختبار both من فحص تطابق 1130 و2100؛ لكن الترحيل الفعلي للأرصدة الافتتاحية لـ both حسب debit -> 1130 وcredit -> 2100 يحافظ على توازن ميزان المراجعة وحساب 3500.
الاختبارات الحالية التي يجب تشغيلها
tests/Feature/PhaseC1/ContactTest.php
tests/Feature/PhaseC1/ContactScreensTest.php
tests/Feature/PhaseC1/ContactVisitsAndImportTest.php
tests/Feature/PhaseC2/Screens11To15Test.php
tests/Feature/PhaseC2/SaleScreensTest.php
tests/Feature/PhaseD2/AccountingInvariantTest.php
tests/Feature/PhaseD2/ReturnJournalTest.php
الاختبارات الجديدة التي يجب إضافتها
إنشاء عميل برصيد افتتاحي مدين -> تحقق من قيد GL (1130 مدين / 3500 دائن) وتطابق 1130 مع ContactLedgerEntry وربط journal_entry_id.
إنشاء مورد برصيد افتتاحي دائن -> تحقق من قيد GL (3500 مدين / 2100 دائن) وتطابق 2100 مع ContactLedgerEntry.
استيراد جهات اتصال بأرصدة افتتاحية -> تحقق من توليد قيود GL وتوازن trialBalance().
تسجيل قسط استرداد لمرتجع مبيعات credit -> تحقق من قيد SaleReturnPayment + ContactLedgerEntry، وعكسه عند حذف القسط، ومنع حذف/تعديل مرتجع confirmed.
معايير القبول الواضحة
أي عميل أو مورد يُنشأ أو يُستورد برصيد افتتاحي > 0 يتطابق رصيده في contact_ledger_entries فوراً مع 1130 AR / 2100 AP في دفتر الأستاذ العام مع تعبئة journal_entry_id.
جميع عمليات SaleReturnPayment (إضافة وحذف) تولّد وتعكس قيوداً متوازنة في journal_entries وتُحدّث contact_ledger_entries، ولا يمكن تعديل أو حذف مرتجع confirmed بشكل يكسر المخزون أو الأستاذ العام.
البند 7: التحقق من عدم وجود آثار جانبية على المبيعات والمشتريات والمخزون ونقاط البيع
مصفوفة التحقق من الآثار الجانبية
الموديول	نقاط الاحتكاك مع تعديلات Batch 1	التحقق المطلوب أثناء التنفيذ
المبيعات (SaleService)	تعديل منطق الضريبة بعد خصم الرأس + حماية recordPayment() من الدفع الزائد + تقريب headerDiscountAmount	تشغيل كامل PhaseC2 (SaleOrderTest, SaleScreensTest, SalesCommonListToolsTest, SalesBranchIsolation*, QuotationLifecycleTest, SaleDraftLifecycleTest) + PhaseD2/SaleInvoiceJournalTest.
نقطة البيع (PosCheckoutService)	استدعاء SaleService::create() بمبالغ كاش مقصوصة للفكة مسبقاً + حساب الضريبة exclusive/inclusive	تشغيل PosTaxCalculationTest (13 اختباراً)، PosCheckoutTest، PosScreensTest، PosQuickActionsTest، PosSessionSummaryTest.
المشتريات (PurchaseService)	لا يمر عبر SaleService؛ يعتمد على JournalService::post() بدقة 4 خانات + AccountingService	تشغيل PhaseC1/Purchase* (PurchaseOrderTest, PurchaseAdr28Test, PurchaseLandedCostTest, PurchaseScreensTest) + PhaseD2/PurchaseInvoiceJournalTest.
المخزون (Stock*Service)	يعتمد على JournalService::post() بدقة 4 خانات وAccount::is_header/is_parent	تشغيل PhaseB2 بالكامل + PhaseD2/StockJournalTest + AccountingInvariantTest.
لوحة التحكم (DashboardService)	تعديل فلتر ['posted', 'reversed'] في استعلامات السيولة والإيراد/التكلفة	تشغيل DashboardTest.
جهات التعامل (Contact*)	استدعاء AccountingService::postContactOpeningBalance() عند opening_balance > 0	تشغيل ContactTest, ContactScreensTest, ContactVisitsAndImportTest.
ثالثاً: ملخص خطة التنفيذ
1. ترتيب التنفيذ المقترح
الخطوة 1 — Account وAccountController وRequests (توحيد is_header/is_parent):
مزامنة is_header/is_parent، منع تحويل حساب له قيود إلى تجميعي، ومنع إزالة صفة التجميع عن حساب له أبناء.
الخطوة 2 — JournalService (التزامن + دقة 4 خانات + منع الحسابات التجميعية والأسطر الصفرية):
إضافة lockForUpdate() في create/post/reverse.
تعديل التوازن إلى دقة 4 خانات (DECIMAL(18,4)).
فحص is_header || is_parent || children()->exists() في post().
الخطوة 3 — DashboardService (تصحيح قراءة القيود المعكوسة):
تعديل استعلامي cashBankBalance وglPeriodQuery لاستخدام whereIn('je.status', ['posted', 'reversed']).
الخطوة 4 — SaleService (إصلاح ReturnJournalTest وضبط الضريبة والخصم والدفع):
إصلاح إعادة حساب الضريبة مع خصم الرأس + مراعاة line.tax_id وtax_type + تقريب headerDiscountAmount + منع تجاوز SalePayment لمتبقي الفاتورة.
الخطوة 5 — AccountingService, SaleService, SaleReturnController (فجوات مرتجع المبيعات):
نقل إنشاء/حذف SaleReturnPayment إلى SaleService + AccountingService::postSaleReturnRefundPayment() + ContactLedgerEntry.
حماية SaleReturnController::update() وdestroy() للمرتجعات المرحّلة (confirmed) بعد تأكيد قرار الاختبار Screens11To15Test.
الخطوة 6 — AccountingService, ContactController, ContactImportController (الرصيد الافتتاحي لجهات التعامل — ADR-18):
إضافة AccountingService::postContactOpeningBalance() وربطه بإنشاء العملاء والموردين واستيراد جهات الاتصال مع تعبئة journal_entry_id.
الخطوة 7 — تحديث وإضافة الاختبارات وتشغيل الحزمة الكاملة + npx vite build للتأكد.
2. الملفات التي ستتغير
الملف	نوع التغيير
app/Models/Account.php	مزامنة is_header/is_parent ومنع تفريع حساب به قيود في booted()
app/Http/Requests/StoreAccountRequest.php	التحقق من الأب ومزامنة is_header/is_parent
app/Http/Requests/UpdateAccountRequest.php	منع تعديل is_header/is_parent بشكل متعارض مع الأبناء أو القيود
app/Http/Controllers/AccountController.php	ضبط تحديث الأب لـ is_header=true, is_parent=true + حماية صلاحيات update/destroy
app/Services/JournalService.php	دقة 4 خانات، lockForUpdate()، فحص is_parent/children، منع السطور الصفرية
app/Services/DashboardService.php	استخدام ['posted', 'reversed'] في استعلامي السيولة والإيراد/التكلفة
app/Services/SaleService.php	إصلاح ضريبة خصم الرأس، حماية recordPayment()، وإضافة recordReturnPayment/deleteReturnPayment
app/Services/AccountingService.php	إضافة postSaleReturnRefundPayment() وpostContactOpeningBalance()
app/Http/Controllers/SaleReturnController.php	توجيه مدفوعات المرتجع إلى SaleService وحماية update/destroy للمرتجع المرحّل
app/Http/Controllers/ContactController.php	استدعاء AccountingService::postContactOpeningBalance() وحفظ journal_entry_id
app/Http/Controllers/ContactImportController.php	استدعاء AccountingService::postContactOpeningBalance() عند الاستيراد وحفظ journal_entry_id
ملفات الاختبار (تحديث/إضافة)	ChartOfAccountsStabilizationTest, JournalServiceTest, DashboardTest, ReturnJournalTest, PaymentJournalTest, AccountingInvariantTest, ContactScreensTest, ContactVisitsAndImportTest, Screens11To15Test

(لا توجد أي تغييرات على Migrations أو قاعدة البيانات أو menu.config.js أو routes القائمة الجانبية).

3. الاختبارات التي ستثبت نجاح المعالجة
تشغيل اختبارات النواة والمحاسبة المستهدفة:
php artisan test tests/Feature/PhaseA/ChartOfAccountsStabilizationTest.php tests/Feature/PhaseA/FiscalYearDocumentProtectionTest.php tests/Feature/PhaseD1/JournalServiceTest.php tests/Feature/PhaseD2 tests/Feature/DashboardTest.php
تشغيل اختبارات التوافق مع الموديولات الأخرى:
php artisan test tests/Feature/PhaseC1 tests/Feature/PhaseC2 tests/Feature/PhaseB2
تشغيل الحزمة الكاملة:
php artisan test -> المعيار المستهدف: نجاح 100% (0 failed) بما فيها ReturnJournalTest.
4. المخاطر المتبقية بعد التنفيذ (خارج نطاق Batch 1 وتستلزم قراراً لاحقاً)
أذونات الإضافة والصرف المخزنية (receiving_voucher / delivery_voucher): ما زالت معطلة محاسبياً عبر config('accounting.post_voucher_adjustments', false) حتى اعتماد الحسابات المقابلة لها.
التحويلات المخزنية بين الفروع (InventoryTransferService): لا تنشئ قيود نقل أصول المخزون بين فرعين مختلفين (تبقى صحيحة على مستوى المنشأة الموحد 1140 لكن رصيد 1140 لكل فرع على حدة لا يتغير بالتحويل بين الفروع).
فروقات إغلاق وردية الكاشير (PosSession::close): تسجل difference في pos_sessions دون ترحيل قيد لـ 4220 (زيادة الصندوق) أو 5320 (عجز الصندوق).
جهات التعامل المزدوجة (type = 'both') وcontact_ledger_entries.journal_entry_id عند حذف الدفعات: ما زال الحذف الفيزيائي لسطر ContactLedgerEntry في SalePayment::deleted/PurchasePayment::deleted وموضوع فصل AR عن AP لـ both موثقين كقرارات مؤجلة في contacts-deferred-decisions.md.
البيانات التاريخية السابقة للتثبيت: أي أرصدة افتتاحية أو مدفوعات مرتجع مبيعات مسجلة في قاعدة البيانات الحية قبل Batch 1 لن يكون لها قيود GL ما لم تُعالج بأداة تسوية/ترحيل لاحقة.
تعارض أسماء تسلسل المشتريات في PurchaseService: يستعمل 'PO' و'PR' بدلاً من 'purchase' و'purchase_return' في DocumentSequenceService.php (خارج نطاق النواة المحاسبية).
قراران يحتاجان تأكيدك قبل بدء التنفيذ
الموافقة على تحديث Screens11To15Test (استخدام مرتجع draft لاختبار الحذف والتعديل، ومرتجع credit مع ChartOfAccountsSeeder لاختبار الأقساط) مقابل قفل تعديل/حذف مرتجع المبيعات المرحّل (confirmed) في SaleReturnController.
الموافقة على إضافة ChartOfAccountsSeeder في setUp() لاختباري ContactScreensTest وContactVisitsAndImportTest (أو في PhaseASeeder إذا رغبت أن يكون أي اختبار يبذر PhaseASeeder محتوياً على الحسابات النظامية 2100 و3500 تلقائياً).

انتهى التحليل والخطة. بانتظار موافقتك الصريحة للبدء بتنفيذ Batch 1.