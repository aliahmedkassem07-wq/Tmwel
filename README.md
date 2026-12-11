# نظام تحليل تمويل المشروعات الصغيرة وريادة الأعمال (تمويلك)

منصة ويب متكاملة بأسلوب **Modern Fintech Dashboard (RTL)** مبنية بـ **PHP + MySQL + HTML5 + CSS3 + JavaScript** لربط أصحاب المشروعات الصغيرة بالمحللين الماليين وجهات التمويل وفق صلاحيات فعلية على مستوى الخادم والصفوف.

---

## 1. هيكل الملفات

```text
├── config/
│   ├── app.php                 # الثوابت العامة، التصنيفات، والافتراضات المالية
│   └── database.php            # اتصال PDO بقاعدة بيانات MySQL
├── database/
│   ├── erd.md                  # مخطط ERD الكامل والعلاقات والمعادلات
│   ├── schema.sql              # جداول MySQL الثمانية والمفاتيح والقيود
│   └── seed.sql                # بيانات تجريبية واقعية باللغة العربية
├── includes/
│   ├── auth.php                # الجلسات الآمنة، حماية CSRF، والتحقق الفعلي من الصلاحيات RBAC
│   ├── functions.php           # التحقق من المدخلات، الحسابات المالية، وسجل التدقيق
│   ├── layout.php              # القالب الموحد للوحة التحكم (RTL + Sidebar)
│   └── forbidden_view.php      # صفحة الخطأ 403 عند عدم كفاية الصلاحية
├── api/
│   ├── dashboard.php           # مؤشرات ورسوم لوحة التحكم حسب الدور
│   ├── users.php               # إدارة المستخدمين وأصحاب المشروعات
│   ├── projects.php            # إدارة المشروعات الصغيرة
│   ├── expenses.php            # إدارة المصروفات
│   ├── financing_entities.php  # إدارة جهات التمويل
│   ├── funding_requests.php    # تقديم ومتابعة طلبات التمويل
│   ├── financial_analyses.php  # الحاسبة التقديرية وحفظ التحليل المالي
│   ├── decisions.php           # إصدار قرارات التمويل الرسمية
│   ├── reports.php             # التقارير والتصدير إلى Excel (CSV)
│   └── activity_logs.php       # سجل التدقيق (مدير النظام)
├── assets/
│   ├── css/app.css             # التصميم الاحترافي RTL
│   └── js/
│       ├── app.js              # طبقة الاتصال بالـ API والجداول والنوافذ المنبثقة
│       └── dashboard.js        # رسوم Chart.js التفاعلية
├── index.php                   # الصفحة التعريفية للمنصة
├── setup.php                   # أداة تهيئة قاعدة البيانات وتشفير كلمات المرور
├── login.php                   # تسجيل الدخول
├── register.php                # إنشاء حساب صاحب مشروع
├── logout.php                  # تسجيل الخروج
├── dashboard.php               # لوحة التحكم الرئيسية
├── owners.php                  # إدارة أصحاب المشروعات
├── projects.php                # إدارة المشروعات
├── expenses.php                # إدارة المصروفات
├── requests.php                # طلبات التمويل
├── analysis.php                # التحليل المالي
├── decisions.php               # قرارات التمويل
├── entities.php                # جهات التمويل
├── reports.php                 # التقارير والطباعة والتصدير
└── users.php                   # إدارة المستخدمين والصلاحيات وسجل النشاط
```

---

## 2. طريقة التشغيل خطوة بخطوة (على نظام Windows)

### الطريقة الأولى: عبر XAMPP أو Laragon (الأسهل محليًا)
1. ثبّت **XAMPP** (يتضمن Apache + PHP 8 + MySQL) أو **Laragon**.
2. انقل مجلد المشروع إلى:
   - في XAMPP: `C:\xampp\htdocs\tamweel`
   - في Laragon: `C:\laragon\www\tamweel`
3. شغّل خدمتي **Apache** و **MySQL** من لوحة التحكم.
4. تأكد من إعدادات الاتصال في `config/app.php` (الافتراضي: `host=127.0.0.1`, `port=3306`, `user=root`, `password=''`, `dbname=tamweel_analytics`).
5. افتح المتصفح على:
   - `http://localhost/tamweel/setup.php`
   - واضغط **"إنشاء / إعادة تهيئة قاعدة البيانات الآن"**.
6. بعد انتهاء التهيئة، انتقل إلى `http://localhost/tamweel/login.php`.

### الطريقة الثانية: عبر خادم PHP المدمج (مع تشغيل MySQL)
```powershell
php setup.php
php -S localhost:8080
```
ثم افتح المتصفح على: `http://localhost:8080/login.php`

### الطريقة الثالثة: التشغيل الفوري على هذا الجهاز (بدون الحاجة لتثبيت PHP أو MySQL)
- شغّل الملف [start-server.bat](file:///c:/Users/%D9%85%D9%88%D9%88%D9%88/Desktop/%D8%AA%D8%AD%D9%84%D9%8A%D9%84%20%D8%A7%D9%84%D8%A7%D9%85/start-server.bat) أو اضغط **F5** داخل VS Code (حيث يقوم [.vscode/launch.json](file:///c:/Users/%D9%85%D9%88%D9%88%D9%88/Desktop/%D8%AA%D8%AD%D9%84%D9%8A%D9%84%20%D8%A7%D9%84%D8%A7%D9%85/.vscode/launch.json) بتشغيل الخادم المحلي [server.js](file:///c:/Users/%D9%85%D9%88%D9%88%D9%88/Desktop/%D8%AA%D8%AD%D9%84%D9%8A%D9%84%20%D8%A7%D9%84%D8%A7%D9%85/server.js) على المنفذ `8080` تلقائيًا).

---

## 3. الحسابات التجريبية (بعد تشغيل `setup.php`)
كلمة المرور الموحدة للحسابات التجريبية: `Tamweel@2026`

| الدور | البريد الإلكتروني | الصلاحية |
|---|---|---|
| مدير النظام (`admin`) | `admin@tamweel.local` | تحكم كامل بالمستخدمين والجهات والطلبات والتقارير وسجل التدقيق |
| صاحب مشروع (`project_owner`) | `owner1@tamweel.local` | إدارة مشروعاته ومصروفاته وتقديم طلبات التمويل ومتابعتها |
| محلل تمويل (`analyst`) | `analyst@tamweel.local` | دراسة الطلبات المسندة أو المتاحة وإجراء التحليل المالي وكتابة التوصيات |
| ممثل جهة تمويل (`entity_rep`) | `entity1@tamweel.local` | متابعة طلبات جهته فقط، مراجعة التحليل، وإصدار القرار الرسمي |

---

## 4. الأمان والصلاحيات المطبقة
- تشفير كلمات المرور باستخدام `password_hash()` والتحقق عبر `password_verify()`.
- جميع استعلامات MySQL تستخدم **PDO Prepared Statements** (`ATTR_EMULATE_PREPARES => false`).
- حماية **CSRF** في نماذج الدخول والتسجيل وفي كافة طلبات API (`X-CSRF-TOKEN`).
- التحقق من الجلسة النشطة (`httponly`, `samesite=Lax`, `session_regenerate_id(true)`) وإعادة فحص حالة المستخدم من قاعدة البيانات في كل طلب.
- عزل البيانات على مستوى الصفوف (Row-level RBAC): لا يمكن لصاحب مشروع أو ممثل جهة تمويل أو محلل الوصول إلى سجلات لا تدخل ضمن صلاحياته عبر الروابط المباشرة أو الـ API.
