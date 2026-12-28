# Phase D6 · Yakuniy UX va atamalar

[Hujjatlar](index.md) · [E1 rejasi](phase-e1-checklist.md) · [E1 oldidan egasi taqdim etadigan materiallar](pre-e1-handoff.md)

## Ekranlarni kod bo‘yicha ko‘rib chiqish

| Ekran | Kim ishlatadi | Asosiy amal | Muhim holat va topilgan muammo |
| --- | --- | --- | --- |
| `/admin`, hisobotlar va to‘lovlar | Panel xodimi, hisobot/moliya ruxsati bo‘yicha | Davr, to‘lov va qoldiqni tekshirish | Hisobga olingan savdo va qabul qilingan to‘lov alohida. Hisobotdagi inglizcha bo‘limlar va enum nomlari tarjima qilindi. |
| Admin katalogi va ombor | Katalogchi va omborchi | Rang/razmer, rasm, kirim, qoldiq | Model nomlari va qoldiq ustunlari aniqlashtirildi. Kirimdan keyin miqdor va tannarx o‘zgaradi. |
| Admin buyurtmalar va qaytarimlar | Buyurtma xodimi | Tasdiqlash, jo‘natish, qaytarish | Jo‘natish va bekor qilish oqibatlari tasdiqlash oynasida ko‘rinadi. Holat va xatolar o‘zbekcha. |
| `/admin/store-operations/*` | Tegishli xodim, ombor yoki moliya boshqaruvchisi | Sanoq, sozlama, hisob-kitob, audit | Sanoq qoldiqni tuzatadi. Provayder kutilayotgan yozuvi va yakunlangan naqd/terminal qaytarimini ajratib ko‘rsatadi. |
| `/`, `/catalog`, `/products/{slug}` | Mijoz | Qidirish va variant tanlash | Joriy rang/razmer matn bilan ko‘rinadi. Usti chizilgan mavjud variant sotib bo‘lmaydi. Mavjud bo‘lmagan juftlik ro‘yxatda yo‘q. |
| Savat, kirish va `/account` | Mehmon yoki mijoz | Yetkazish, buyurtma va to‘lov holati | Qayta tekshiruv, saqlanadigan savat, SMS tasdig‘i yo‘qligi va provayder qaytishining ma’nosi ochiq yozildi. Orqaga qaytilgan savatdagi yuborish tugmasi tiklanadi. |
| `/pos`, tarix, chek va yorliq | Kassir yoki vakolatli boshqaruvchi | Skan, smena, to‘lov, chop etish | Topilgan variantning mavjud qoldig‘i va yakuniy chek aniq. Javob yo‘qolsa qayta pul olinmaydi. |
| `/pos/offline.html`, `/pos/offline/manage` | Juftlangan kassir yoki moliya boshqaruvchisi | Ajratma, oflayn saqlash, yuborish va tekshiruv | Tayyor, muddat tugagan, navbat, server qabul qilgan va rad etilgan holatlar aniq. Davriy yangilash miqdor kiritilayotgan maydonni almashtirmaydi. |

## Atamalar

| Atama | Ma’nosi |
| --- | --- |
| Jismoniy qoldiq | Tizimda jismonan mavjud deb hisoblangan barcha birliklar |
| Band qilingan qoldiq | Veb-buyurtma uchun ushlab turilgan birliklar |
| Oflayn ajratilgan qoldiq | Qurilmaga ajratilgan, serverda hali sarflanmagan birliklar |
| Sotish uchun mavjud qoldiq | Jismoniy qoldiqdan band qilingan va oflayn ajratilgan qoldiq ayiriladi |
| Hisobga olingan savdo | Bajarilgan savdo qiymati, buyurtma chegirmalaridan keyin va qaytarimlardan oldin |
| Qabul qilingan to‘lovlar | Muvaffaqiyatli yozilgan pul tushumi |
| Qaytarilishi tasdiqlanmagan | Pul mijozga qaytganini tizim hali tasdiqlamagan |
| Vaqtinchalik oflayn chek | Qurilmada saqlangan, server qabul qilishi kutilayotgan yozuv |
| Yakuniy savdo cheki | Server qabul qilgan buyurtmadan olinadigan do‘kon cheki. Fiskal chek emas. |

O‘zbek atamalari `lang/uz/ui.php` da. Enum va saqlangan qiymatlar o‘zgarmadi. Summa formatlanishi hisob-kitobni o‘zgartirmaydi. Sana va hisobot davri uchun Toshkent vaqti qo‘llanadi, MySQL sanalari UTC da qoladi. Mavjud lokal konfiguratsiyada `APP_LOCALE=uz`, `APP_FALLBACK_LOCALE=en` ni belgilang va `php artisan optimize:clear` ishlating.

## Egasidan kerakli materiallar

Asl logotip fayli loyiha papkasi va yuklangan fayllarda yo‘q. Veb-do‘kon va POS joriy matnli ADETTO yozuvidan foydalanadi. Asl PNG, JPEG yoki SVG olingach asl nusxani veb ildizdan tashqarida saqlang. O‘lchamini buzmasdan ixcham veb nusxasini `public` ostiga qo‘ying va `config/storefront.php` ichidagi `logo` va tasdiqlangan `favicon` yo‘llarini kiriting. Admin uchun Filament brand logo qaydi shu tasdiqlangan faylga bog‘lanadi. Hozir Filament ilova nomini sozlamadan oladi.

Tasdiqlangan manzil, aloqa, ijtimoiy havolalar, yetkazib berish, qaytarish, maxfiylik va foydalanish shartlari kerak. Mavjud tasdiqlangan matnlarni admin **Do‘kon sozlamalari** bo‘limidagi tegishli sahifalarga kiriting. Bo‘sh sahifalar havolasi chiqmaydi. Ijtimoiy havolalar alohida komponentga ulanmagan. Tasdiqlanmagan kontentni e’lon qilmang.

Ayrim ikkilamchi Filament yoki Laravel zaxira matnlari, oldingi tarixiy izohlar va dasturchi loglari inglizcha qolishi mumkin. Provayder protokollari o‘zgarmadi. Brauzer, apparat, tarmoq uzilishi va ishlab chiqarish muhitidagi ishlash E1/E2 da tekshiriladi.
