# ADETTO amaliy qo‘llanmalari

[Hujjatlar bosh sahifasi](index.md)

## Administrator

1. `/admin/login` orqali ish e-mail va parol bilan kiring. **Xodimlarni boshqarish** bo‘limida faqat super administrator ruxsat etilgan rolni, hisob holatini va parolni o‘zgartira oladi. Avval kassirning smenasini yoping. O‘z parolingiz bilan amalni tasdiqlang.
2. **Do‘kon sozlamalari** bo‘limida tasdiqlangan aloqa va axborot matni, e’lon va COD band muddatini kiriting. Bo‘sh sahifa havolasi chiqmaydi. Provayder kalitlarini bu yerga yozmang.
3. `reports.view` bo‘lsa `/admin/management-reports` da Toshkent sanalarini tanlang. Moliya sahifalari faol menyuda ko‘rinmaydi; tarixiy moliyaviy amallar tegishli ruxsatli mas’ul xodimga URL orqali saqlanadi.
4. Zaxira olishdan oldin oflayn qurilmalarni solishtiring va juftlikdan chiqaring. MySQL nusxasi hamda ayni vaqtdagi rasmlarni birga saqlang. [Zaxira va tiklash](phase-d5.md#local-backup-and-recovery).

## Katalog va ombor xodimi

1. `inventory.manage` bilan **Ombor → Kirimlar tarixi → Kirim qo‘shish** ga kiring. Mahsulot nomi, kategoriya, ixtiyoriy brend va umumiy razmerlarni tanlang.
2. Har bir rangning rasmlari va **rang bo‘yicha umumiy** kelgan donasini yozing. Umumiy sotuv narxi yoki alohida rang narxini belgilang. Tizim ichki SKU, artikul va shtrix-kodlarni yaratadi. Xarid tannarxi kiritilmaydi va noma’lum bo‘lib qoladi. [Yangi kirim](simplified-store-workflow.md).
3. `products.manage` bilan **Ombor → Barcha mahsulotlar** da mavjud mahsulotni tahrirlash, rang rasmlari, narx va chegirmalarni boshqarish mumkin. Mahsulot yaratish shu tahrir yo‘lida qilinmaydi.
4. **Inventarizatsiya** bo‘limida SKU bo‘yicha qoldiqni oching, sanang va sabab yozing. Qoldiq o‘zgargan bo‘lsa qayta sanang. Band va oflayn ajratilgan birliklar jismoniy qoldiqda qolishi kerak. [Sanoq](phase-d5.md#physical-counts).
5. Oflayn ajratmani `finance.manage` va panel ruxsati bor mas’ul xodim `/pos/offline/manage` orqali beradi. U kassaga biriktirilgan qurilma, SKU va miqdorni tanlaydi. Ajratma onlayn mavjud qoldiqdan chiqadi. [Ajratmalar](phase-d4.md).

## Kassir

1. Faol `cashier` roli va `pos.sell` bilan `/admin/login` ga kiring. **Savdo → Kassa** da faol qurilmani tanlab sanalgan boshlang‘ich naqd bilan smenani oching. Kassir adminning boshqa boshqaruv bo‘limlariga kira olmaydi.
2. Admin kassasida nom yoki shtrix-kod bilan variantni qidiring, rang, razmer va miqdorni tanlang, qatorlarni qo‘shing. Tezkor skanerlash avvalgi `/pos` sahifasida mavjud; u ham ayni smena va sotuv xizmatini ishlatadi.
3. Naqd uchun olingan pulni kiriting va qaytimni tekshiring. Karta uchun tashqi terminal chekini va summasini tekshirgach tasdiqlang. Javob yo‘qolsa qayta pul olmang. O‘sha so‘rovni qayta yuboring yoki tarix bilan solishtiring.
4. **Hisoblash** savdoni bir marta yozadi. **Savdolar tarixi** da o‘z savdolaringizni ko‘ring. Chek va smena yopish mavjud `/pos` yo‘lida qolgan. [POS va chek](phase-d3.md).

## Oflayn kassir

1. Mas’ul xodim qoldiq ajratgach, onlayn smenada **Oflayn kassa** → **Qurilmani juftlash** ni bosing. Brauzer doimiy xotiraga ruxsat berishi kerak.
2. Aloqa uzilganda ajratilgan SKUdan naqd savdo qiling. «Qurilmada saqlandi» xabarini kuting. Vaqtinchalik oflayn chek server hali savdoni qabul qilmaganini ko‘rsatadi.
3. Aloqa qaytganda **Navbatni yuborish** ni bosing yoki avtomatik yuborishni kuting. Rad etilgan savdoni va amalda olingan naqdni mas’ul xodimga ko‘rsating. Qurilma yo‘qolsa, zaxira va cheklar bilan tekshiruv boshlang.
4. Navbat solishtirilgach juftlashni yakunlang. Keyin onlayn smenani yoping. [Oflayn ish va yo‘qolgan qurilma](phase-d4.md).

## Buyurtma va qaytarim xodimi

1. `orders.manage` bilan `/admin/web-orders` da yetkazib berish va band qoldiqni tekshiring. Buyurtmani tasdiqlang, tayyorlang, jo‘nating. Jo‘natish jismoniy qoldiqdan chiqaradi.
2. COD bo‘lsa faqat naqd amalda olingach yetkazilganini tasdiqlang. Oldindan to‘lovda provayder tasdig‘i talab qilinadi. Jo‘natishdan oldin bekor qilish bandni bo‘shatadi. Jo‘natilgan buyurtma ushbu amal bilan bekor qilinmaydi.
3. `returns.manage` va panel ruxsati bilan `/admin/returns` da asl qator, miqdor, sabab va holatni belgilang. Sotishga yaroqli birlik qoldiqqa qaytadi. Almashtiruv uchun boshqa mavjud variant tanlanadi.
4. Olingan pul qaytarimi yoki almashtiruv farqini `finance.manage` bor xodim [D5 hisob-kitobi](phase-d5.md#money-already-collected-and-exchanges) orqali yozadi. Payme va Click kutilayotgan yozuvi tasdiqlangan qaytarim emas.

## Mijoz

1. `/catalog` dan mahsulot toping. Rang va razmerni tanlang va savatga qo‘shing. Savatning o‘zi mahsulotni band qilmaydi.
2. `/cart` da aloqa va yetkazib berish ma’lumotlarini kiriting. Mehmon bo‘lsangiz yetkazilganda naqd to‘lash mumkin.
3. Onlayn to‘lov uchun telefon va parol bilan ro‘yxatdan o‘ting yoki kiring. Telefon egaligi SMS orqali tekshirilmaydi. Agar sozlangan bo‘lsa, Payme yoki Click sahifasida to‘lang. Qaytgach buyurtma holatini tekshiring. Server tasdig‘i kelmaguncha to‘langan holati chiqmaydi.
4. `/account` da hisobingiz orqali yuborilgan buyurtmalarni ko‘rasiz. Mehmon buyurtmalari telefon bo‘yicha hisobga avtomatik bog‘lanmaydi. [Veb-do‘kon tafsilotlari](phase-d2.md).
