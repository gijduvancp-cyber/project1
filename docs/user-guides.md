# ADETTO amaliy qo‘llanmalari

[Hujjatlar bosh sahifasi](index.md)

## Administrator

1. `/admin/login` orqali ish e-mail va parol bilan kiring. **Xodimlarni boshqarish** bo‘limida faqat super administrator ruxsat etilgan rolni, hisob holatini va parolni o‘zgartira oladi. Avval kassirning smenasini yoping. O‘z parolingiz bilan amalni tasdiqlang.
2. **Do‘kon sozlamalari** bo‘limida tasdiqlangan aloqa va axborot matni, e’lon va COD band muddatini kiriting. Bo‘sh sahifa havolasi chiqmaydi. Provayder kalitlarini bu yerga yozmang.
3. `reports.view` bo‘lsa **Hisobotlar** bo‘limida Toshkent sanalarini tanlang. Hisobga olingan savdo bilan qabul qilingan to‘lovlarni alohida o‘qing. `finance.manage` bo‘lsa moliyaviy audit, xarajat va qaytarimni ko‘rasiz.
4. Zaxira olishdan oldin oflayn qurilmalarni solishtiring va juftlikdan chiqaring. MySQL nusxasi hamda ayni vaqtdagi rasmlarni birga saqlang. [Zaxira va tiklash](phase-d5.md#local-backup-and-recovery).

## Katalog va ombor xodimi

1. `products.manage` bilan **Mahsulotlar** bo‘limida mahsulot yarating. Kategoriya va asosiy narxni tanlang. Faqat kerakli rang va razmer juftlarini qo‘shing. Bo‘sh SKU va shtrix-kodni tizim beradi. Yetkazib beruvchi kodi bo‘lsa, boshidagi nollar bilan kiriting.
2. Mahsulot rangini ochib rasm yuklang va asosiy rasmni tanlang. Narx va chegirma jadvalini tekshiring. [Katalog](phase-d1.md).
3. `inventory.manage` bilan **Kirimlar tarixi** → **Kirim yozish** orqali yetkazib beruvchi, raqam, sana va miqdor/tannarx qatorlarini kiriting. Tasdiqlash qoldiq va o‘rtacha tannarxni o‘zgartiradi.
4. **Inventarizatsiya** bo‘limida SKU bo‘yicha qoldiqni oching, sanang va sabab yozing. Qoldiq o‘zgargan bo‘lsa qayta sanang. Band va oflayn ajratilgan birliklar jismoniy qoldiqda qolishi kerak. [Sanoq](phase-d5.md#physical-counts).
5. Oflayn ajratmani `finance.manage` va panel ruxsati bor mas’ul xodim `/pos/offline/manage` orqali beradi. U kassaga biriktirilgan qurilma, SKU va miqdorni tanlaydi. Ajratma onlayn mavjud qoldiqdan chiqadi. [Ajratmalar](phase-d4.md).

## Kassir

1. `pos.sell` bilan `/pos` ga kiring. Faol kassa va qurilmani tanlang. Sanalgan boshlang‘ich naqdni yozib smenani oching. Kassir roli admin panelga kirmaydi.
2. Shtrix-kod maydoniga skanerlang va Enter yuboring. Har haqiqiy skan bir dona qo‘shadi. SKU, nom yoki artikul bo‘yicha ham qidirish mumkin. Rang, razmer, miqdor va yakuniy summani ko‘ring.
3. Naqd uchun olingan pulni kiriting va qaytimni tekshiring. Karta uchun tashqi terminal chekini va summasini tekshirgach tasdiqlang. Javob yo‘qolsa qayta pul olmang. O‘sha so‘rovni qayta yuboring yoki tarix bilan solishtiring.
4. Yakuniy savdo chekini ochib 58 yoki 80 mm o‘lchamni tanlang. Smena oxirida sanalgan naqdni kiriting va farqni tekshiring. [POS va chek](phase-d3.md).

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
