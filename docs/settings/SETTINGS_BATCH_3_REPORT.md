# Settings Module — Batch 3 Report (الإعدادات المتقدمة)

- **الشاشات المنفذة (23، 24، 25، 27):** البريد الإلكتروني SMTP، الرسائل القصيرة SMS، نقاط المكافآت، التسميات المخصصة.
- **الأمان:** تشفير `mail_password` و `sms_api_secret` عبر `Crypt::encryptString` وعدم إرسالها مكشوفة إلى React.
- **الاختبارات:** `SettingsBatchesTest::test_batch2_and_batch3_settings_groups_and_secret_encryption` (Passed).
