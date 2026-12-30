# Rang qoldig‘i va oddiy kirim

## Xodim uchun

1. **Ombor → Kirimlar tarixi → Kirim qo‘shish** sahifasini oching. **Omborga mahsulot qo‘shish** yorlig‘i ham shu sahifaga olib boradi.
2. Nom, kategoriya, ixtiyoriy brend va barcha mavjud razmerlarni tanlang. Kerakli kategoriya, brend, rang yoki razmerni tanlash oynasida yarating.
3. Har bir rang uchun kelgan **umumiy** donani va shu rang rasmlarini kiriting. Umumiy sotuv narxini bir marta kiriting; narxi farq qiladigan rangda alohida narx yozing. Razmerlar uchun dona kiritilmaydi.
4. Tasdiqlash oldidan rang, razmer, dona va narxlarni tekshiring. **Mahsulot va kirimni tasdiqlash** faqat bir marta yozadi. Kirim tarixida saqlangan yozuv o‘zgartirilmaydi. Tizim artikul, URL nomi, SKU va Code128 uchun mos shtrix-kodlarni yaratadi.
5. Katalogda faqat faol, nashr qilingan va faol kategoriyali mahsulotlar ko‘rinadi. Kamida bitta **faol variantli rangda** `jismoniy − band − oflayn ajratilgan ≥ 1` bo‘lishi kerak. Qoldiq tugasa ro‘yxat, qidiruv, kategoriya, saqlanganlar va to‘g‘ridan-to‘g‘ri URLdan yo‘qoladi. Admin mahsulot ro‘yxatida sabab ko‘rsatiladi.
6. **Savdo → Kassa** ichida smena oching yoki ochiq smenani tanlang. Mahsulot nomi yoki shtrix-kod bo‘yicha qidiring, rang/razmer va dona tanlang, bir nechta qator qo‘shing, to‘lovni tekshirib **Hisoblash**ni tasdiqlang. Narx va rangning mavjud qoldig‘i serverda qayta tekshiriladi. Takroriy yuborish ayni so‘rov raqami bilan yangi savdo yaratmaydi.
7. **Savdolar tarixi** tugallangan kassa savdolari va jo‘natilib sotuv sanasi yozilgan veb buyurtmalarni ko‘rsatadi. Kutilayotgan buyurtmalar u yerda sotuv sifatida chiqmaydi. Kassir faqat o‘z kassa savdolarini ko‘radi.

Xarid tannarxi yangi oddiy kirimda **noma’lum**. U nol deb olinmaydi. Tannarxi noma’lum rang bor ekan, to‘liq ombor qiymati ko‘rsatilmaydi. Eski tannarxli kirimlar va harakatlar tarixda qoladi. Bitta rangning barcha razmerlari bir xil qoldiq qatorini qulflab ishlatadi; razmerlar faqat tanlov va sotuv tarixidagi atributdir.

## Mavjud o‘rnatmani yangilash

Bu SQL-first yangilashdir. `db.php` yangi baza o‘rnatish uchun qoladi va **mavjud jonli bazani yangilamaydi**. Uning mysqli talabi o‘zgarmagan.

1. Barcha Laravel, POS, oflayn sinxronlash yozuvchilari va scheduler ishini to‘xtating. Qurilmalardagi yuborilmagan savdolarni oldindan solishtiring. Oflayn ajratmalarni o‘chirib yubormang.
2. MySQL bazasi va `storage/app/public` katalogining izchil zaxira nusxasini oling. Alohida tiklash sinovini bajaring.
3. ``SELECT value FROM settings WHERE `key`='schema.version';`` qiymati `2.1.0` ekanini tekshiring. Hozirgi `inventory` jami, faol band, oflayn ajratma, `orders`, `stock_movements` va `stock_receipts` sonlarini yozib oling. `SELECT pv.product_color_id, SUM(i.quantity) FROM product_variants pv JOIN inventory i ON i.product_variant_id=pv.id GROUP BY pv.product_color_id HAVING SUM(i.quantity)>4294967295;` qator qaytarmasligi kerak. Qaytsa, yangilashni boshlamang: bu rangning miqdori joriy `INT UNSIGNED` ustuniga sig‘maydi.
4. MySQL 8.4 da **bir marta** `database/upgrades/2026_color_pool.sql` faylini maqsad baza uchun bajaring. Script qayta bajariladigan emas: MySQL DDL avtomatik commit qiladi. Xato yoki uzilish bo‘lsa qisman bajarilgan scriptni takrorlamang; avval zaxiradan izchil tiklang.
5. `SELECT COUNT(*) FROM product_variants WHERE pool_variant_id IS NULL;` natijasi `0` bo‘lsin. `SELECT SUM(quantity), SUM(reserved_quantity), SUM(offline_allocated_quantity) FROM inventory WHERE is_legacy = 0;` qiymatlari 3-qadamdagi eski jamiga teng bo‘lsin. `orders`, `stock_movements`, `stock_receipts` sonlari o‘zgarmaganini va `schema.version` `2.2.0` ekanini tasdiqlang.
6. Yangi kodni ishga tushiring va avval kichik sinov mahsuloti bilan kirim, katalog, kassa va bronni tekshiring. So‘ng yozuvchilar va scheduler ishini tiklang.

Yangilash har bir eski rang uchun eng kichik variant ID sini ombor kaliti qilib oladi. U razmerlar bo‘yicha jismoniy, band va oflayn miqdorlarni yig‘adi. Eski noasosiy `inventory` qatorlari `is_legacy=1` bo‘lib saqlanadi; joriy hisobda qatnashmaydi. Eski rangning o‘rtacha tannarxi jismoniy donaga og‘irliklangan holda hisoblanadi. Barcha order, receipt, movement, reservation va allocation FK hamda tarixiy narxlar o‘zgarishsiz qoladi. Noma’lum tannarxli eski qator bo‘lsa yangi o‘rtacha tannarx ham noma’lum bo‘ladi.

## Ruxsatlar va chegaralar

`inventory.manage` bilan admin paneliga kira oladigan xodim oddiy kirimni yozadi; `products.manage` mahsulotning keyingi tahriri uchun kerak. `pos.sell` va `cashier` roli faol parol bilan admin panelidagi Kassa va o‘z savdolariga kira oladi. Kassir ombor, moliya, qaytarim, xodim va sozlama amallariga kirmaydi. Registr/qurilmani dastlabki sozlash mavjud `/pos` boshqaruv yo‘lida qolgan. Bu yangilash tarixiy yetkazib beruvchi yoki tannarx yozuvlarini o‘chirmaydi; ular faqat faol menyudan yashirilgan.
