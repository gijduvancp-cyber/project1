# Phase E1 · Tekshiruv rejasi

Bu reja D6 da bajarilgan sinovlar ro‘yxati emas. Faqat ajratilgan lokal yoki test bazasida ishlang. Haqiqiy karta, xaridor, SMS, provayder yoki ishlab chiqarish bazasi ma’lumotlaridan foydalanmang. Har holat uchun commit, muhit, rol, fixture, dalil, kutilgan va amaldagi natijani belgilang.

## O‘rnatish va kirish

| Rol yoki fixture | Amal | Kutilgan natija |
| --- | --- | --- |
| Windows, XAMPP yoki alohida PHP 8.4, MySQL 8.4 | [Lokal qo‘llanma](windows-xampp.md) bo‘yicha yangi bazani o‘rnating. `db.php` ni qayta ishlating. Composer platforma tekshiruvi, npm build, storage link va scheduler ni tekshiring. | Mariadb va mos kelmaydigan PHP aniq to‘xtatiladi. Ikkinchi o‘rnatish dublikat yaratmaydi. Faqat public papka HTTP orqali ochiladi. |
| Super admin, manager, omborchi, kassir, buxgalter, mijoz va anonim | Menyular, bevosita URL, POST va ruxsat bilan himoyalangan pul/tannarx/shaxsiy maydonlarni tekshiring. | Har rol faqat kerakli ekran va amallarga kiradi. Kassir POS ga kiradi, admin panelga kira olmaydi. CSRF, kirish cheklovi va sessiya almashuvi ishlaydi. |
| Ikki super admin, boshqa xodim va mijoz | Rol, faollik, parolni o‘zgartiring; oxirgi administrator, o‘z rolini olib tashlash, ochiq kassir smenasi, eslab qolingan sessiya va mijoz hisobini tahrirlashni sinang. | Kamida bitta foydalanish mumkin bo‘lgan admin qoladi. Eskirgan ruxsat bilan yozuv kiritilmaydi. Parol va xom token auditga tushmaydi. |
| Ikki mijoz va mehmon | Telefon formatini, takroriy telefonni, qo‘shni buyurtma URLini, chiqishdan keyingi sahifani tekshiring. | Telefon normallashadi, egasiz buyurtma ko‘rinmaydi va mehmon tarixi telefon bilan avtomatik bog‘lanmaydi. SMS tasdig‘i ko‘rsatilmaydi. |

## Katalog, rasmlar va inventar

| Rol yoki fixture | Amal | Kutilgan natija |
| --- | --- | --- |
| Katalogchi; ikki rang, uch razmer | Matritsadan kerakli juftlarni yarating, keyin yana qo‘shing. Takroriy juft, SKU, shtrix-kod, boshlang‘ich nol va kategoriya siklini sinang. | Faqat tanlangan juftlar yaratiladi. Takroriy yozuvda to‘plam buzilmaydi. Eski variant narxi va shtrix-kodi saqlanadi. |
| Katalogchi va mijoz; bir necha rang rasmi | JPEG/PNG/WebP, o‘lcham limiti, asosiy rasm, tartib, almashtirish/o‘chirish, yaroqsiz MIME, mobil galereya. | Rasm to‘g‘ri rangga bog‘langan, fayl manzili ishonchli, eski havola boshqalarga zarar bermaydi. |
| Variant ustama narxi, aralash chegirma va Tashkent chegarasi | Birgalikdagi rang/razmer/narx filtri, boshlanish/tugash, qat’iy chegirma chegarasi, miqdor bo‘yicha foiz yaxlitlash va narx o‘zgarishini tekshiring. | Katalog va to‘lov tegishli bitta variantga tayanadi. Server joriy narxni hisoblaydi, tarixiy narxlar o‘zgarmaydi. |
| Omborchi va POS; mavjud, band, oflayn birliklar | Kirim, ikki narxdagi o‘rtacha tannarx, takroriy hujjat, eski bazani ko‘rsatgan sanoq, nol farq va manfiy tuzatish. Parallel sanoq/kirim/savdo/jo‘natish nizo holati. | Kirim takrorlanmaydi. Sanoq tarixi yoziladi. Jismoniy qoldiq band va oflayn ajratmadan pastga tushmaydi. |

## Onlayn kassa va uskuna

| Rol yoki fixture | Amal | Kutilgan natija |
| --- | --- | --- |
| Kassir, moliya boshqaruvchisi, ikki kassa | Qurilma yarating, bir kassada yoki bir foydalanuvchida ikki smena oching, boshqa hisob smenasini ko‘ring. | Bir vaqtning o‘zida bitta ochiq smena. Bevosita URL egasi yoki vakolatli boshqaruvchiga tegishli. |
| Kassir; HID skaner, nolli shtrix-kod va terminal maketi | Tez va takroriy skan, noto‘g‘ri kod, miqdor tuzatish, naqd qaytim, karta tasdig‘i va narx o‘zgarishi. HTTP javobi yo‘qolganda qaytadan yuboring. | Har skan bir qo‘shish. Bir xil savdo so‘rovi bitta buyurtma beradi. Yetarli bo‘lmagan naqd va tasdiqlanmagan karta qabul qilinmaydi. |
| Kassir/buxgalter; 58 va 80 mm printer va Code128 skaner | Tarixiy chekni qayta chop eting va katalog yorliqlarini skanerlang. Uzoq kodlar va nol bilan boshlangan kodlarni tekshiring. | Chek tarixiy narx bilan, fiskal da’vosiz. Code128 asl satrni qaytaradi. Matn va jim zonalar kesilmaydi. |
| Ochiq smena va bir nechta to‘lovlar | Smena yopilishini savdo, naqd qaytarim, xarajat va almashtiruv farqi bilan parallel bajaring. | Har yozuv bir marta hisoblanadi. Karta, veb-to‘lov va provayder pending qatorlari kassaga kirmaydi. Yopilgan smena o‘zgarmaydi. |

## Veb-buyurtma, to‘lov va qaytarim

| Rol yoki fixture | Amal | Kutilgan natija |
| --- | --- | --- |
| Mehmon va mijoz; bitta variant | Mahsulot sahifasidan ikki marta qo‘shing, savatda miqdorni aniq belgilang, tizimga kirib savatni saqlang, COD yuboring. Ikki parallel yuborish va oxirgi birlikni sinang. | Qo‘shish miqdorni oshiradi, tahrirlash belgilaydi. Yetarli qoldiq tekshiriladi. Band buyurtma bir marta yaratiladi. |
| Buyurtma xodimi; COD va oldindan to‘lov | Band muddati tugashi, tasdiq, tayyorlash, jo‘natish, pulni tasdiqlash, jo‘natishdan oldin/so‘ng bekor qilish. | Muddati o‘tgan ajratma bo‘shaydi, jo‘natish bir marta kamaytiradi, jo‘natilgan buyurtma oddiy bekor qilishga ochiq emas. |
| Test Payme/Click konfiguratsiyasi | Sandbox orqali kunlik sinov, imzo/avtorizatsiya xatosi, to‘lov summasi nomuvofiqligi, amal ketma-ketligi, qayta callback, brauzer qaytishi, expiry. | Tasdiqlanmagan callback yoki redirect orderni to‘langan qilmaydi. Qonuniy takroriy callback dublikat yozmaydi. |
| Qaytarim xodimi va moliya; chegirmali ko‘p donali savdo | Qisman va takroriy qaytarish, yetkazishdan oldingi COD krediti, naqd va terminal qaytarimi, pending provayder, ijobiy/salbiy almashtiruv. | Asl miqdor/summa oshmaydi. Centlar to‘g‘ri taqsimlanadi. UUID qaytarimi bir marta. Tarix saqlanadi va provayder yozuvi pending qoladi. |

## Oflayn POS va tiklash

| Rol yoki fixture | Amal | Kutilgan natija |
| --- | --- | --- |
| Mas’ul xodim, ikki qurilma va veb-buyurtma | Oxirgi birliklarni ajrating, qaytaring, receipt/checkout bilan poygani sinang. Narx yoki chegirmani ajratgandan keyin o‘zgartiring. | Ajratma jismoniy miqdorni kamaytirmaydi. Sotiladigan birlik boshqa qurilmaga berilmaydi. Qotirilgan narx ishlaydi. |
| Lokal xavfsiz origin va haqiqiy aloqa uzilishi | Shell install, IndexedDB rad etilishi, profilni qayta ochish, skan, naqd, vaqtinchalik chek, boshqa tabda bir xil qurilma, juftlash muddati. | Xotira ishlamasa sotuv taqiqlanadi. Saqlangan savdo yo‘qolmaydi. Boshqa tab yoki vaqt chegarasi ajratmani ortiqcha ishlatmaydi. |
| Ikki ketma-ket UUID va tarmoq yo‘qolishi | Oraliq raqam, o‘zgartirilgan hash/UUID, to‘g‘ri replay, double click, rad etish va rahbar tekshiruvi. Smena yopilishi va ajratmani bo‘shatishni sinang. | Har qabul qilingan sotuv bir marta, rad yozuvi saqlanadi, boshqa smena/qurilma ma’lumoti qabul qilinmaydi. Ochiq juftlash rutin yopishni to‘sadi. |
| Yo‘qolgan qurilma, bekor qilingan xodim va eski backup | Qurilma revokatsiyasi, cheklar va naqd bilan solishtirish, D5 tartibida alohida bazaga rasmlar bilan tiklash. | Server qayta juftlashsiz noma’lum navbatni avtomatik takrorlamaydi. Operator yo‘qolgan yozuv va rasm manifestini tekshiradi. |

## Hisobot va foydalanish sifati

| Rol yoki fixture | Amal | Kutilgan natija |
| --- | --- | --- |
| Reports/finance ruxsatlari va yarim tun/Oy chegarasi | Dashboard va hisobotni kun, oy, qaytarilgan savdo, oflayn occurrence va sync kuni, almashtiruv yig‘imi, past qoldiq bilan solishtiring. | Tashkent chegaralari to‘g‘ri. Qabul qilingan to‘lov, hisobga olingan savdo, balans va qaytarimlar aralashmaydi. |
| Telefon, planshet, ish stoli, klaviatura va ekran o‘quvchi | Navigatsiya, filter, tugma, error/empty holat, fokus, kontrast, kichik ekran, receipt width va grafikni tekshiring. | Amal klaviatura bilan bajariladi, fokus to‘siqsiz, yorliqlar va xatolar tushunarli. |
| Katta katalog va tarix, ikki parallel POS | Ilova logi, so‘rovlar/pagination, sekin tarmoq va bir vaqtdagi stok yozuvlarini o‘lchang. | Bo‘limlar hamma tarixni brauzerga yuklamaydi. Poygada qoldiq va pul izchilligi saqlanadi. Chegaralarni o‘lchab qayd eting. |
| Admin va mehmon | Qaytarim ro‘yxati, almashtiruvsiz qaytarim tafsiloti va xodimlar ro‘yxatini ko‘ring. Egasi tasdiqlagan kontent kiritilgach footer va axborot sahifalarini tekshiring. | Almashtiruv va elektron pochta yorliqlari o‘zbekcha. Bo‘sh tijoriy yoki huquqiy sahifalar havolasi chiqmaydi. |
