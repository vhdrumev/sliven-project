# Сливен наблизо

Независима общностна платформа: полезната местна информация на една карта на Сливен.

- `content/view/index.html` – начална страница
- `content/view/map.html` – картата (публикации, раздели, филтри, коментари, модерация)
- `api/map.php` – сървърната част на картата (PHP + MySQL/MariaDB)
- `database/database-candidate.sql` – схемата на базата

## Пускане на сървър

1. Нужни са PHP 8.1+ (с `pdo_mysql`) и MySQL 8 или MariaDB 10.4+.
2. Създайте база (напр. `sliven_map`, кодировка `utf8mb4`) и заредете в нея `database/database-candidate.sql`:
   `mysql -u root -p sliven_map < database/database-candidate.sql`
3. Копирайте `env/.env.example` като `env/database.env` и попълнете потребител и парола за базата.
   Файлът не се качва в GitHub (вижте `.gitignore`).
4. Папката `app/media/app/user/` трябва да може да се записва от сървъра (там отиват снимките).
5. Отворете `content/view/index.html` през сървъра, например `http://localhost/sliven-project/content/view/index.html`.
6. Регистрирайте се от бутона „Вход“ и направете профила си администратор:
   `UPDATE profiles SET role = 'admin' WHERE user_id = 1;`

Ако `map.html` е отворен направо от компютъра (без сървър), работи в **локален режим**:
публикациите се пазят само в браузъра. Така може да се показва и без интернет хостинг.

## Качване в InfinityFree (безплатен хостинг)

1. В InfinityFree създайте хостинг акаунт. Запишете данните от **MySQL Details** в контролния панел:
   **MySQL Host Name** (напр. `sqlXXX.infinityfree.com`), **MySQL User Name** (`if0_...`) и паролата на акаунта.
2. **MySQL Databases** → създайте база. Пълното ѝ име е от вида `if0_..._sliven`.
3. **phpMyAdmin** → изберете базата → **Import** → файлът `database/database-candidate.sql` → **Go**.
4. **Online File Manager** (или FileZilla) → папката `htdocs`. Качете в нея всички файлове и папки от хранилището
   (`api`, `app`, `content`, `database`, `env`, `.htaccess`, `index.php`, `bootstrap.php`, `autoloader.php` и т.н.).
5. В `htdocs/env/` създайте файл `database.env`:
   ```
   DB_HOST=sqlXXX.infinityfree.com
   DB_PORT=3306
   DB_NAME=if0_..._sliven
   DB_USER=if0_...
   DB_PASS=паролата-на-хостинг-акаунта
   ```
6. Отворете адреса на сайта. Регистрирайте се от „Вход“, после в phpMyAdmin изпълнете
   `UPDATE profiles SET role = 'admin' WHERE user_id = 1;`

## Как работи картата

- Всички заявки минават през `api/map.php?action=...` (`me`, `feed`, `register`, `login`, `logout`,
  `create_post`, `set_status`, `delete_post`, `create_comment`, `delete_comment`, `confirm`, `report`, `review_report`).
- Записите изискват влизане и заглавка `X-CSRF-Token`; паролите се пазят с `password_hash`.
- Разделите, сроковете и модерацията идват от таблицата `categories`.
  Оплакванията, животните и събитията чакат одобрение от модератор.
- Официален отговор под оплакване може да даде само потребител, записан в `business_representatives`
  с одобрена проверка в `business_verifications`.
- Местоположението е в колоната `posts.location` (точка или линия за затворен участък).

## Карта, релеф и улично ниво

- **Основна карта:** `content/asset/map/sliven.pmtiles` (извадка от OpenStreetMap чрез Protomaps) с шрифтове и иконки в същата папка. Сървърът трябва да поддържа частично четене на файлове (Range), както Apache.
- **Релеф:** бутонът долу вляво сменя „Карта“ и „Релеф“. Релефът показва сенки, линии на височината с надписи в метри и бутон „3D“. Височинните данни (Mapzen Terrain Tiles, zoom 8–12) за района на Сливен са в `content/asset/map/terrain/`, без външни заявки.
- **Цветове на релефа:** от зелено (около 100 м) до кафяво (около 1500 м), в `content/asset/map/relief/`. Направени са от същите височинни данни.
- **Анонимни публикации и коментари:** отметка „Публикувай анонимно“. Другите виждат случайно име и аватар; модераторите виждат истинския автор. Колоните `is_anonymous`, `anon_name`, `anon_avatar` се добавят автоматично в стара база при първата заявка.
- **Избрано място:** натискане върху картата показва координатите, надморската височина и бутони „Улично ниво“ и „Публикувай тук“.
- **Улично ниво:** по подразбиране отваря Google Street View в нов раздел (безплатно, без ключ). За преглед вътре в сайта създайте безплатен ключ за *Maps Embed API* в Google Cloud, ограничете го до адреса на сайта и го сложете в `STREETVIEW_EMBED_KEY` в `content/view/map.html`.

## Какво остава

- Изтичането на публикациите се показва от картата; за трайна смяна на статуса към `expired` може да се добави cron задача.
- Документите „Правила на общността“, „Поверителност“ и „Условия за ползване“.
