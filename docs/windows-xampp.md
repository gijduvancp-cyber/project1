# Windows/XAMPP orqali lokal ADETTO

## 1. Dasturlar va papka

PHP 8.3 yoki undan yuqori mos 8.x versiya kerak. CI PHP **8.4** bilan ishlaydi, shuning uchun lokal muhit uchun ham 8.4 tavsiya qilinadi. Composer 2, Git va Node.js 22 ishlating. XAMPP PHP versiyasini `php -v` va faol `php.ini` faylini `php --ini` bilan tekshiring. XAMPP eski PHP bilan kelgan bo‘lsa, mos PHP CLI ni alohida o‘rnating va PowerShell PATH tartibini tuzating.

`php -m` orqali `mysqli`, `pdo_mysql`, `mbstring`, `intl`, `zip`, `openssl`, `fileinfo`, `curl` hamda DOM/libxml/XML/XMLReader/XMLWriter kengaytmalarini tekshiring. PHP standarti tarkibidagi ctype, filter, hash, iconv, JSON, PCRE, Phar, session va tokenizer ham faol bo‘lishi kerak. Composer paketlarining aniq muhit tekshiruvi uchun o‘rnatgach `composer check-platform-reqs` ishlating.

MySQL **8.4 LTS** ni alohida o‘rnating va `mysql -u root -p -e "SELECT VERSION();"` bilan tekshiring. XAMPP boshqaruv panelidagi «MySQL» ko‘pincha MariaDB bo‘ladi. Uni bu loyiha uchun ishlatmang. Bir xil portdagi ikkinchi serverni to‘xtating yoki to‘g‘ri MySQL portini belgilang.

Repozitoriy veb ildizidan tashqarida turishi kerak. Masalan, PowerShell’da:

```powershell
New-Item -ItemType Directory -Force C:\dev
Set-Location C:\dev
git clone https://github.com/gijduvancp-cyber/project1.git
Set-Location C:\dev\project1
Copy-Item .env.example .env
composer install
```

## 2. MySQL va dastur

`.env` faylida `APP_ENV=local`, `APP_URL=http://localhost:8000`, `APP_LOCALE=uz`, `APP_FALLBACK_LOCALE=en`, `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1` va to‘g‘ri `DB_PORT` ni belgilang. `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` ni lokal MySQL qiymatlari bilan to‘ldiring. Installer foydalanuvchisi bazani yaratish, DDL va boshlang‘ich ma’lumotlarni yozish huquqiga ega bo‘lishi kerak. `.env`, token, parol va dump fayllarini Gitga kiritmang.

```powershell
php artisan key:generate
php db.php --no-demo
php artisan project1:create-admin
npm install
npm run build
php artisan storage:link
php artisan serve --host=localhost --port=8000
```

`php db.php --demo` faqat ajratilgan lokal sinov bazasi uchun. `db.php` SQL boshlang‘ich sxemasini mysqli orqali o‘rnatadi. Laravel ulanishi PDO MySQL ishlatadi. Bu bazaga odatiy `php artisan migrate` ishlatmang. Birinchi administrator uchun noyob e-mail va kamida 12 belgili, katta-kichik harf, raqam va maxsus belgiga ega parol kiriting.

Ikkinchi terminalda shu papkadan `php artisan schedule:work` ishlating. U band qilingan qoldiqning muddati tugashini har daqiqada qayta ishlaydi. Oflayn ajratmalar taymer orqali bo‘shatilmaydi.

| Ekran | Lokal manzil |
| --- | --- |
| Veb-do‘kon | http://localhost:8000/ |
| Admin | http://localhost:8000/admin |
| Onlayn kassa | http://localhost:8000/pos |
| Oflayn kassa | http://localhost:8000/pos/offline.html |

Onlayn va oflayn kassa mavjud. Haqiqiy skaner, printer va aloqa uzilishi bilan tekshirish [E1](phase-e1-checklist.md) uchun rejalashtirilgan. Oflayn kassa localhost yoki HTTPS, doimiy IndexedDB xotirasi, Web Locks va Service Worker talab qiladi. Lokal sozlashda bir xil origin ishlating. `127.0.0.1`, `localhost` va boshqa portlar alohida origin hisoblanadi. XAMPP Apache kerak bo‘lsa, faqat `C:\dev\project1\public` katalogini document root qiling. Repozitoriy ildizi va `db.php` HTTP orqali ochilmasligi kerak.

## 3. Rasmlar va odatiy xatolar

- **Rasm yo‘q:** standart `CATALOG_IMAGE_DISK=public` fayllari `storage/app/public` ichida. `php artisan storage:link` ni loyiha papkasidan bajaring. Windows symlink yaratishni rad etsa, Developer Mode yoki tegishli huquqlarga ega terminal ishlating. Fayl yo‘li va `APP_URL` bir xil origin bo‘lishini tekshiring.
- **Wrong database server yoki MySQL xatosi:** MySQL 8.4 xizmati, port, foydalanuvchi va ruxsatlarni tekshiring. MariaDB ga o‘tmang. Mavjud jonli yoki noma’lum bazani qayta o‘rnatmang.
- **could not find driver / mysqli missing:** CLI `php.ini` da mos DLL ni faollashtiring va `php -m` ni takrorlang.
- **Application key missing / eski sozlama:** `php artisan key:generate` faqat yangi lokal `.env` uchun. Sozlama o‘zgargach `php artisan optimize:clear` ishlating.
- **Vite manifest missing:** Node 22 bilan `npm install` va `npm run build` ni takrorlang.
- **Admin yoki kassa 403:** faol xodim, to‘g‘ri parol va tegishli ruxsatni tekshiring. Kassir uchun `pos.sell`, admin uchun `admin.access` kerak. Kassa va qurilmani vakolatli moliya xodimi yaratadi.
- **Oflayn rejim tayyorlanmadi:** xavfsiz origin va doimiy brauzer xotirasi ruxsatini tekshiring. Onlayn ochiq smenadan juftlang. Hal qilinmagan navbat turganda brauzer xotirasini tozalamang.
- **Band qoldiq bo‘shamayapti:** scheduler terminali va `php artisan schedule:list` ni tekshiring. Zaruratda `php artisan project1:expire-reservations` ishlating.

[Amaliy qo‘llanmalar](user-guides.md) · [E1 sinov rejasi](phase-e1-checklist.md)
