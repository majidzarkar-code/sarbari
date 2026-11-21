# ماژول بیمه بار در باربری

ماژول مستقل PHP 8.1+ با PDO و MySQL است و بدون فریم‌ورک اجرا می‌شود.

## نصب در XAMPP
1. پوشه را در `htdocs/php-cargo-insurance` قرار دهید.
2. در phpMyAdmin فایل `database/schema.sql` را Import کنید.
3. متغیرهای `DB_DSN`، `DB_USER` و `DB_PASSWORD` را تنظیم کنید؛ مقدار پیش‌فرض برای XAMPP، کاربر `root` بدون گذرواژه است.
4. مسیر `http://localhost/php-cargo-insurance/public/form.php` را باز کنید. برای سرور داخلی: `php -S localhost:8000 -t public` (برای مسیرهای API بهتر است Rewrite یا DocumentRoot روی `public` تنظیم شود).
5. تست: `php tests/test_calculator.php`.

## API
- `POST /api/insurance/requests`: ایجاد درخواست؛ بدنه JSON شامل اطلاعات ارسال، کالا و ارزش.
- `POST /api/insurance/requests/{id}/quote`: محاسبه و ثبت قیمت.
- `POST /api/insurance/requests/{id}/issue`: صدور بیمه‌نامه پس از quote.
- `GET /api/insurance/requests/{id}`: جزئیات درخواست.
- `POST /api/insurance/claims`: ثبت خسارت با `request_id`, `incident_date`, `incident_type`, `description`, `claimed_amount`.
- `GET /api/insurance/tariffs`: فهرست نرخ‌های فعال.

## فرمول‌ها
مبلغ بیمه‌شده = ارزش کالا + کرایه + (ارزش کالا × سود مورد انتظار ÷ ۱۰۰). نرخ نهایی = نرخ پایه × ضریب وسیله + اضافه‌نرخ ریسک. حق‌بیمه = بیشینه مبلغ بیمه‌شده × نرخ نهایی ÷ ۱۰۰ و حداقل حق‌بیمه. فرانشیز خسارت = مبلغ مطالبه × درصد فرانشیز ÷ ۱۰۰.

## ملاحظات حقوقی و عملیاتی
نرخ‌های نمونه باید با مصوبه و قرارداد بیمه‌گر جایگزین شوند. بندهای پوشش باید صریح و قابل استناد ثبت شوند؛ فرانشیز، استثنائات، سقف تعهد و اصل نسبی باید قبل از صدور به مشتری نمایش داده و تأیید شوند. احراز هویت، کنترل دسترسی، ضدتقلب، نگهداری امن پیوست‌ها و ثبت رویدادها برای محیط عملیاتی ضروری است. تولید شماره بیمه‌نامه در نمونه صرفاً ترتیبی است و برای چندسروری باید با سازوکار یکتا/تراکنشی تقویت شود.
