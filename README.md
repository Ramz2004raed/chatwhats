# نظام شكاوى بلدية يطا
# Yatta Municipality WhatsApp Complaint System

## متطلبات التشغيل / Requirements
- XAMPP (Apache + MySQL + PHP 8+)
- PHP 8.0 أو أحدث
- MySQL 5.7+ / MariaDB 10.4+

## خطوات التثبيت / Installation

### 1. نسخ الملفات / Copy Files
انسخ المجلد كاملاً إلى:
```
C:\xampp\htdocs\yatta-municipality\
```

### 2. إنشاء قاعدة البيانات / Create Database
افتح **phpMyAdmin** (http://localhost/phpmyadmin)  
ثم نفّذ ملف SQL:
```
sql/database.sql
```

### 3. إعداد الاتصال / Configure Connection
افتح الملف `includes/config.php` وعدّل:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'yatta_municipality');
define('DB_USER', 'root');
define('DB_PASS', '');         // كلمة مرور MySQL إن وجدت
define('SITE_URL', 'http://localhost/yatta-municipality');
```

### 4. تشغيل النظام / Run
افتح المتصفح على:
```
http://localhost/yatta-municipality
```

## بيانات الدخول الافتراضية / Default Login
| الحقل     | القيمة      |
|-----------|-------------|
| المستخدم  | admin       |
| كلمة المرور | Admin@1234 |

> ⚠️ **غيّر كلمة المرور فور الدخول الأول!**

## هيكل الملفات / File Structure
```
yatta-municipality/
├── admin/              ← لوحة الإدارة
│   ├── dashboard.php   ← اللوحة الرئيسية
│   ├── login.php       ← تسجيل الدخول
│   ├── complaints.php  ← قائمة الشكاوى
│   ├── complaint.php   ← عرض/تعديل شكوى
│   ├── users.php       ← إدارة المستخدمين
│   └── settings.php    ← الإعدادات
├── api/
│   ├── webhook.php     ← واتساب webhook
│   ├── send.php        ← إرسال رسالة
│   └── classify.php    ← تصنيف تلقائي
├── assets/
│   ├── css/style.css   ← التصميم الكامل
│   └── js/main.js      ← JavaScript
├── includes/           ← مكتبات PHP
├── uploads/            ← ملفات مرفوعة
├── sql/database.sql    ← مخطط قاعدة البيانات
└── index.php           ← نقطة الدخول
```

## ربط واتساب لاحقاً / Future WhatsApp Integration
1. افتح `admin/settings.php` → تبويب "واتساب"
2. أدخل **Access Token** و **Phone Number ID** من Meta
3. أدخل **Verify Token** (اختر أي كلمة سرية)
4. سجّل URL الـ webhook في Meta Developer Console:
   ```
   https://your-domain.com/yatta-municipality/api/webhook.php
   ```
5. فعّل واتساب من الإعدادات

لا حاجة لتغيير أي كود – كل شيء جاهز في `api/webhook.php`.

## الأمان / Security
- ✅ كلمات المرور مشفّرة بـ `password_hash` / `bcrypt`
- ✅ حماية CSRF في جميع النماذج
- ✅ Prepared Statements (PDO) في جميع استعلامات SQL
- ✅ تنظيف المدخلات من XSS
- ✅ حماية المجلدات الحساسة بـ `.htaccess`
- ✅ Session regeneration عند تسجيل الدخول
- ✅ HTTPS-ready (فعّل `secure` في config.php)

## ترخيص / License
مبني لبلدية يطا – فلسطين.  
Built for Yatta Municipality – Palestine.
