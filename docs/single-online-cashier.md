# Bitta onlayn Kassa

ADETTO bitta do‘kon va bitta kassada ishlaydi. Faol kassir sahifasi — `/admin/sales/create` (**Savdo → Kassa**). Faol, paroli bor va `pos.sell` ruxsatiga ega kassir `/admin/login` orqali kiradi. Kassirning boshqa admin bo‘limlariga kirishi server siyosatlari bilan cheklangan. Smena va qurilma tanlash talab qilinmaydi.

## Kundalik savdo

1. Kassa qatoridagi **Mahsulot · rang · razmer** maydonida nom, SKU yoki to‘liq shtrix-kodni qidiring. Qidiruv natijasida rang va razmer birga ko‘rsatiladi. Miqdorni yozing; boshqa mahsulot uchun **Yana mahsulot** orqali yangi qator oching.
2. Naqd yoki tashqi terminal usulini tanlang. Naqdda olingan summani yozing; terminalda to‘lov amalda tasdiqlangach belgilab, summani tekshiring.
3. **Hisoblash** va tasdiqlash orqali savdoni yozing. Server qoldiq, chegirma va narxni qayta hisoblaydi. Har bir rangning umumiy qoldig‘i barcha razmerlar uchun birga hisoblanadi. Savdo, to‘lov va qoldiq harakati bitta tranzaksiyada yoziladi.
4. Natijani **Savdolar tarixi**da ko‘ring va savdo sahifasidagi **Chekni ko‘rish**ni oching. Bu oddiy do‘kon cheki, fiskal sertifikat emas. Keyingi savdo uchun **Yangi savdo**ni bosing.

Savat qoldiqni band qilmaydi. Server uzilib qolsa, savdoni yakunlangan deb hisoblamang va xaridordan pulni qayta olmang. Shu Kassa sahifasini yangilang: saqlangan so‘rov UUID si orqali server qabul qilgan savdo topilsa, avval uning sahifasiga qaytasiz. Yangi savdoni faqat oldingi natijani tekshirgach boshlang. Bir xil UUID bilan takror yuborish savdo, to‘lov yoki qoldiq harakatini takrorlamaydi. Boshqa savat bilan UUID qayta ishlatilsa xato qaytadi.

`/pos`, `/pos/login` va `/pos/history` admin sahifalariga yo‘naltiradi. Eski POS savdo, smena va offline API yo‘llari `410 Gone` qaytaradi. `/pos/receipts/{number}` tarixiy cheklarni chiqarish, `/pos/labels` esa yorliq chop etish uchun qoladi. Yangi savdo va to‘lovlarda `cashier_session_id` bo‘sh bo‘ladi; eski yozuvlardagi bog‘lanishlar saqlanadi. Nol summali kassa savdosi yozilmaydi, chunki `payments.amount > 0` cheklovi mavjud. Naqd qaytarim, almashtiruv farqi va xarajatning yangi yozuvlari ham smenasiz saqlanadi; avvalgi smena havolalari o‘zgarmaydi. Naqd quti smena orqali avtomatik solishtirilmaydi.

## Mavjud o‘rnatmani bir marta yangilash

Bu o‘zgarish SQL sxemasi, seed, ruxsat yoki `db.php` ni o‘zgartirmaydi. `orders.cashier_session_id`, `payments.cashier_session_id`, `refunds.cashier_session_id` va `expenses.cashier_session_id` allaqachon nullable. Laravel migratsiyasini va `db.php` ni qayta ishga tushirmang.

1. Eski ilova ishlayotganda yangi savdo va offline juftlashni to‘xtating. MySQL bazasi **va** `storage/app/public`dagi katalog rasmlarining mos zaxira nusxasini oling. Qurilmalardagi IndexedDB/navbatni ham tekshirmaguncha brauzer profilini tozalamang. [Zaxira va tiklash](phase-d5.md) tartibiga amal qiling.
2. Har bir eski offline qurilmada `queued`, `syncing`, `rejected` qatorlarni solishtiring. Eski ilovada navbatni serverga yuboring, rad etilganlarini sabab va olingan naqd bilan ko‘rib chiqing, juftlashni yakunlang. Server qabul qilgan savdolarni chek va qoldiq bilan solishtiring. Yo‘qolgan qurilmani eski hujjatdagi maxsus jarayon bilan tekshiring. **Yechilmagan mahalliy savdo bo‘lsa, yangi versiyani ishga tushirmang.**
3. `php artisan project1:retire-offline` faqat holatni ko‘rsatadi va faol ajratma/juftlash/pending amallar bo‘lsa muvaffaqiyatsiz chiqadi. Har bir navbati tekshirilgan qurilma uchun moliya ruxsatli boshqaruvchining elektron pochtasi va yozma solishtirish raqami bilan quyidagini ishlating (ID ni haqiqiy qurilma ID siga almashtiring):

   `php artisan project1:retire-offline --device=ID --actor=MANAGER_EMAIL --confirm=RECONCILED-ID --note=RECONCILIATION_REFERENCE`

   Buyruq faol juftlash va pending sync amallarini, ko‘rib chiqilmagan rad javoblarini rad etadi. Qolgan **ishlatilmagan** ajratmani `offline_allocated_quantity`dan tranzaksiyada chiqaradi, fizik qoldiqni oshirmaydi, qurilmani faolsizlantiradi va audit yozadi. Qurilma brauzeridagi yozuvlarni o‘chirmaydi. Tasdiq so‘zi brauzerdagi navbatni avtomatik tekshira olmaydi; bu rahbarning qo‘lda solishtirish tasdig‘i.
4. Barcha qurilmalar bo‘yicha holat nol ekanini qayta tekshiring, so‘ng yangi kodni ishga tushiring. Eski ochiq smenalar tarix sifatida qoladi va yangi savdoga ulanmaydi. Veb-do‘kon, buyurtmalar va eski hisobot yozuvlari saqlanadi.

Agar yangi versiyadan keyin ham eski brauzerda yechilmagan savdo aniqlansa, ajratmani **bo‘shatmang**. Qurilma va ma’lumotlarini saqlang, buyurtma raqamlari va to‘lovlarni solishtiring; zarur bo‘lsa zaxira bilan eski ilovani alohida nazorat muhitida ishga tushirib, navbatni qayta ishlang. Eski service worker uzilgan qurilmada eski sahifani vaqtincha ko‘rsatishi mumkin; server esa yangi offline savdoni qabul qilmaydi. `/pos/offline.html` onlayn ochilganda eski mahalliy UUID/navbatni faqat o‘qib ko‘rsatadi, o‘chirmaydi va yangi savdo yozmaydi.

## Tekshirish

Test bazasida bir va ko‘p qatorli naqd/terminal savdolarini, bitta rangning turli razmerlari bilan qoldiqni, yetarli bo‘lmagan qoldiqni, bir UUID bilan ikki yuborishni, uzilgan javobdan keyin Kassa sahifasini yangilashni, kassirning bevosita URL ruxsatlarini, eski smenali chekni va eski offline ajratmasini tekshiring. Haqiqiy parallel sotuv va apparat printer tekshiruvi alohida muhitda bajariladi.
