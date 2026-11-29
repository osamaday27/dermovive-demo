# Dermovive Pharma — ERP / POS (Laravel 12 + Livewire 3 + Tailwind 4)

نظام إدارة متكامل يعمل محليًا على Windows (Laragon) بدون إنترنت: نقطة بيع، فواتير، إيصالات، كشوف حسابات، مشتريات، مرتجعات، مخزون بالتشغيلات (FEFO)، مصروفات، خزينة، تقارير، نسخ احتياطي، 3 لغات (عربي RTL / فرنسي / إنجليزي).

Offline-first business system for Windows + Laragon: POS, invoices, receipts, statements, purchases, returns, batch inventory (FEFO), expenses, treasury, reports, backup/restore, Arabic RTL / French / English.

---

## 1. المتطلبات / Requirements

| | |
|---|---|
| Windows 10/11 + **Laragon Full** | Apache أو Nginx |
| **PHP 8.2+** (Laragon: PHP 8.2 / 8.3) | الإضافات: `pdo_mysql, mbstring, intl, gd, zip, fileinfo, openssl, bcmath` |
| **MySQL 8** (InnoDB) | مرفق مع Laragon |
| **Composer 2** | مرفق مع Laragon |
| Node.js | **غير مطلوب**: ملفات CSS/JS مبنية مسبقًا في `public/build` |

> فعّل الإضافات من Laragon: Menu ▸ PHP ▸ Extensions (`intl`, `zip`, `gd`).

## 2. التثبيت (مرة واحدة، يحتاج إنترنت لتنزيل المكتبات فقط)

```bat
:: 1) فك الضغط داخل C:\laragon\www\dermovive
cd C:\laragon\www\dermovive

:: 2) تنزيل مكتبات PHP (المرة الوحيدة التي يحتاج فيها النظام إنترنت)
composer install --no-dev --optimize-autoloader

:: 3) الإعداد
copy .env.example .env
php artisan key:generate
```

أنشئ قاعدة بيانات `dermovive` (Laragon ▸ Database ▸ HeidiSQL ▸ utf8mb4_unicode_ci) ثم عدّل `.env` إن لزم:

```ini
DB_DATABASE=dermovive
DB_USERNAME=root
DB_PASSWORD=
APP_URL=http://dermovive.test
```

```bat
:: 4) الجداول + البيانات الأساسية (أدوار، مستخدم المدير، إعدادات، ترقيم، طرق دفع، فئات المصروفات الأربع)
php artisan migrate --seed

:: 5) إظهار الشعار وصور المنتجات المرفوعة
php artisan storage:link

:: 6) (اختياري، للتدريب فقط) منتجات وعملاء تجريبيون
php artisan db:seed --class=DemoDataSeeder

:: 7) تسريع الإنتاج
php artisan optimize
```

افتح Laragon ▸ **Reload** ثم ادخل على `http://dermovive.test`

**الدخول الأول:** `admin` / `admin123` — غيّر كلمة المرور فورًا من *المستخدمون*.

## 3. المهام المجدولة والنسخ الاحتياطي التلقائي (Windows Task Scheduler)

1. افتح **Task Scheduler** ▸ *Create Task…*
2. **General**: الاسم `Dermovive Scheduler` — اختر *Run whether user is logged on or not*.
3. **Triggers** ▸ New ▸ *Daily*، كرر كل **1 minute** لمدة *Indefinitely*.
4. **Actions** ▸ New:
   - Program: `C:\laragon\bin\php\php-8.3.x-Win32-vs16-x64\php.exe` (المسار الفعلي عندك)
   - Arguments: `artisan schedule:run`
   - Start in: `C:\laragon\www\dermovive`
5. **Conditions**: ألغِ *Start only if on AC power*.

يأخذ النظام نسخة يومية في الوقت المحدد بالإعدادات، وإذا كان الجهاز مغلقًا في ذلك الوقت تؤخذ النسخة عند أول تشغيل.

> لا بد أن تعمل MySQL كخدمة (Laragon ▸ Preferences ▸ *Run Laragon when Windows starts* + *Start All automatically*).

في **الإعدادات ▸ النسخ الاحتياطي** اضبط:
- مسار `mysqldump.exe` و`mysql.exe` (مثال: `C:\laragon\bin\mysql\mysql-8.0.30-winx64\bin\mysqldump.exe`).
- مجلد القرص الخارجي (مثال `E:\DermoviveBackups`) — **ضروري**: النسخة على نفس القرص لا تحمي من تلفه.
- مجلد مزامنة سحابية اختياري (مجلد Google Drive / OneDrive على الجهاز): برنامج المزامنة يرفع الملفات عند توفر الإنترنت، والنظام نفسه لا يحتاج إنترنت.

أوامر يدوية:

```bat
php artisan dermovive:backup                       :: نسخة الآن
php artisan dermovive:restore "E:\DermoviveBackups\dermovive-20261127-200000.zip"
php artisan dermovive:reconcile                    :: فحص تطابق المخزون والمدفوعات والدفاتر
```

## 4. التشغيل على شبكة محلية (LAN) لاحقًا

نفس الكود بدون تعديل:
1. أعطِ جهاز الخادم IP ثابتًا (مثال `192.168.1.10`).
2. افتح المنفذ 80 في جدار حماية Windows (Inbound rule ▸ TCP 80).
3. في `.env`: `APP_URL=http://192.168.1.10` ثم `php artisan optimize`.
4. باقي الأجهزة تفتح `http://192.168.1.10` من المتصفح.

الأقفال على مستوى الصفوف، الترقيم داخل المعاملة، ومفاتيح منع التكرار (Idempotency) مصممة للاستخدام المتزامن من عدة مستخدمين.

## 5. الروابط العامة للفواتير وواتساب

- **واتساب**: زر يفتح `wa.me` برسالة جاهزة (رقم الفاتورة، العميل، الإجمالي، المتبقي). الإرسال يتم يدويًا من واتساب — لا يوجد إرسال آلي بدون WhatsApp Business API.
- **رابط عام**: يعمل فقط إذا كان التطبيق متاحًا من الإنترنت (استضافة أو نفق آمن). اضبط `PUBLIC_SHARE_URL=https://...` في `.env`. الرابط يستخدم رمزًا عشوائيًا 48 حرفًا، له تاريخ انتهاء ويمكن إلغاؤه، ولا يكشف أرقام قاعدة البيانات.
- بدون إنترنت: الطباعة وPDF يعملان بشكل كامل.

## 6. الاختبارات

```bat
composer install          :: يشمل أدوات التطوير
php artisan test
```

> **ملاحظة صادقة:** كُتبت الاختبارات الآلية (حسابات الضريبة، FEFO، منع المخزون السالب، الدفع الجزئي، منع التكرار، الإلغاء، المرتجعات الجزئية والكاملة، المشتريات، المصروفات، التحويلات، الترقيم، الصلاحيات، النسخ الاحتياطي) لكنها **لم تُشغّل** في بيئة الإعداد لأن تنزيل مكتبات Composer لم يكن متاحًا هناك. شغّلها بعد `composer install` وأبلغني بأي فشل. تم التحقق من صياغة كل ملفات PHP (`php -l`)، وبناء ملفات CSS/JS، وتشغيل دالة تحويل المبلغ إلى حروف فعليًا.

## 7. التوثيق

- `docs/ARCHITECTURE.md` — المعمارية، الجداول، قواعد الترحيل والمخزون والتكلفة.
- `docs/ADMIN_GUIDE.md` — دليل مدير النظام.
- `docs/USER_GUIDE.md` — دليل المستخدم اليومي.
