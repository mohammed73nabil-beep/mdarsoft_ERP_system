# Settings Module — Batch 2 Report (إعدادات التشغيل الأساسية)

- **الشاشات المنفذة (13–22):** الضريبة، المنتج، جهة اتصال، البيع، نقطة بيع، المشتريات، دفع، الرئيسية، النظام، الاختصارات.
- **الآلية:** التخزين عبر `SettingsService` مع عزل `business_id` والـ Caching لكل مجموعة، عبر مسار `PUT /settings/business/group/{group}`.
- **الاختبارات:** `SettingsBatchesTest::test_batch2_and_batch3_settings_groups_and_secret_encryption` (Passed).
