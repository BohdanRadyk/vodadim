# ВодаДім — сайт доставки питної води (Львів)

Навчальний проєкт з дисципліни «Веборієнтовані платформи», НУ «Львівська політехніка», ст. гр. ІХ-41 Радик Богдан.

**Демо:** https://bohdanradyk.github.io/vodadim/ (англійська версія — `/en/`)

* **ЛР2** — технічне завдання
* **ЛР3** — макет у Figma
* **ЛР4** — верстка макета (цей репозиторій): HTML5, CSS3, JavaScript без фреймворків
* **ЛР5** — шаблон для CMS WordPress (буде додано)

## Сторінки

| Сторінка | UA | EN |
|---|---|---|
| Головна | `index.html` | `en/index.html` |
| Каталог | `catalog.html` | `en/catalog.html` |
| Товар | `product.html?id=19` | `en/product.html?id=19` |
| Підписки | `subscriptions.html` | `en/subscriptions.html` |
| Зони доставки (інтерактивна карта) | `zones.html` | `en/zones.html` |
| Кошик і оформлення | `checkout.html` | `en/checkout.html` |
| Вхід / реєстрація | `login.html` | `en/login.html` |
| Особистий кабінет | `cabinet.html` | `en/cabinet.html` |
| Контакти | `contacts.html` | `en/contacts.html` |
| Адмін-панель | `admin-dashboard.html`, `admin-orders.html`, `admin-zone.html` | `en/…` |
| Сторінка-заглушка (техроботи) | `maintenance.html` | `en/maintenance.html` |

## Функціонал

* адаптивна верстка (1440 / 992 / 640 / 390 px), бургер-меню і нижня панель на мобільних;
* перемикач мови UA / EN, кнопка збільшення шрифту (A+), кнопка «вгору»;
* кошик у `localStorage`, підрахунок застави за тару, доставки, промокод `ПЕРША` / `FIRST` (−15 %);
* фільтри й сортування каталогу; сторінка товару за параметром `?id=`;
* перевірка адреси та визначення зони доставки, інтерактивна SVG-карта районів Львова;
* валідація форм (телефон `+380XXXXXXXXX`, e-mail, пароль від 8 символів);
* особистий кабінет: розділи, пауза/пропуск підписки; адмін-панель: фільтр замовлень за статусом, пошук, зміна статусу;
* SEO: `sitemap.xml`, `robots.txt`, мікророзмітка schema.org (BreadcrumbList, Product, LocalBusiness), `hreflang`.

## Запуск

Відкрити `index.html` у браузері або запустити локальний сервер (наприклад, XAMPP: скопіювати папку в `C:\xampp\htdocs\vodadim` і відкрити `http://localhost/vodadim/`).
