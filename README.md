# Mini Booking

Тестовое задание «Mini Booking»: бронирование одной переговорной комнаты по часовым слотам.
Бэкенд — Laravel 13 (PHP 8.3, SQLite, Pest), фронтенд — Vue 3 + Vite + TypeScript + Vuetify 3.

## Структура репозитория

```
backend/   Laravel-приложение: API, модели, миграции, сидеры, тесты (Pest)
frontend/  Vue 3 SPA: компоненты расписания и форма бронирования (Vite + Vuetify)
```

## Требования

- PHP 8.3+ с расширениями `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`
- Composer
- Node.js `^22.18.0 || >=24.12.0` (см. `engines` в `frontend/package.json`)
- npm

## Настройка окружения

В `backend/` скопируйте `.env.example` в `.env` (Git Bash / Linux / macOS: `cp .env.example .env`; cmd: `copy .env.example .env`) и выполните `php artisan key:generate`.

Важные переменные в `backend/.env`:

- `APP_TIMEZONE` — часовой пояс приложения и расписания слотов. По умолчанию `UTC` (`config('app.timezone')`). От него зависят генерация слотов сидером и определение «сейчас».
- `DB_CONNECTION=sqlite` — база данных SQLite, файл `database/database.sqlite`.

Отдельных переменных окружения фронтенд не требует: адрес backend зашит в `vite.config.ts` (прокси `/api` → `http://localhost:8000`).

## Запуск backend

Из папки `backend/`:

```bash
composer install
cp .env.example .env          # cmd: copy .env.example .env
php artisan key:generate
type nul > database\database.sqlite   # cmd; Git Bash: touch database/database.sqlite
php artisan migrate
php artisan db:seed           # создаёт расписание на 7 дней, 63 слота
php artisan serve             # http://localhost:8000
```

Для полного сброса базы с повторным сидированием: `php artisan migrate:fresh --seed`.

## Запуск frontend

Из папки `frontend/`:

```bash
npm install
npm run dev                   # http://localhost:5173
npm run type-check            # проверка типов (vue-tsc)
npm run build                 # сборка (включает type-check)
```

Backend должен быть запущен: запросы `/api` проксируются dev-сервером Vite на `http://localhost:8000` (`server.proxy` в `vite.config.ts`). Прокси работает только в dev-режиме; для production-сборки нужен reverse proxy или настройка CORS на backend.

## Тесты

Из папки `backend/`:

```bash
php artisan test
```

Тесты идут на SQLite в памяти (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:` в `phpunit.xml`) с `RefreshDatabase`. В `tests/Feature/BookingTest.php` два теста: успешное бронирование свободного будущего слота (201) и повторное бронирование занятого слота (409, в БД остаётся одна активная бронь).

## API

Все эндпоинты доступны по пути `/api` (префикс задаётся роутером Laravel).

| Метод | Путь | Ответы | Что возвращает |
|---|---|---|---|
| GET | `/api/slots` | 200 | Массив слотов: `id`, `starts_at`, `ends_at` (ISO 8601), `status` (`free` / `booked` / `past`), `booking_id` активной брони |
| POST | `/api/bookings` | 201, 422, 409 | 201 — `{"id": ...}`; 422 — ошибки валидации (`slot_id` обязателен и должен существовать, `customer_name`, `customer_email`); 409 — слот прошёл или уже занят |
| DELETE | `/api/bookings/{id}` | 204, 404 | 204 — бронь отменена (отмена идемпотентна); 404 — бронь не найдена |

Авторизации нет: любой может забронировать и отменить по известному ID.

## Как обеспечена уникальность бронирования

Три уровня защиты:

1. **Частичный уникальный индекс в БД**: в миграции `2026_11_26_120001_create_bookings_table` создан индекс `bookings_active_slot_unique` — `CREATE UNIQUE INDEX ... ON bookings (slot_id) WHERE canceled_at IS NULL`. Одна активная бронь на слот гарантируется на уровне СУБД.
2. **Транзакция и предварительная проверка**: `BookingController::store` выполняет проверку «слот существует, не прошёл, нет активной брони» внутри `DB::transaction` и только потом создаёт запись.
3. **Страховка от гонки**: при `UniqueConstraintViolationException` (два параллельных запроса успели пройти проверку) контроллер перехватывает исключение и возвращает 409 «Слот уже занят».

Отмена не удаляет запись, а проставляет `canceled_at`, поэтому после отмены слот снова доступен для бронирования, а частичный индекс не мешает новой брони.

## Каким временем оперирует приложение

- Часовой пояс расписания — `APP_TIMEZONE` (по умолчанию `UTC`). По нему сидер строит слоты и считается «сейчас» (`now()` использует `config('app.timezone')`).
- В БД `starts_at` / `ends_at` / `canceled_at` хранятся как `datetime` без часового пояса. В API даты отдаются в ISO 8601 со смещением, вычисленным в часовом поясе приложения (`toIso8601String()`, например `+00:00` для UTC).
- Прошедший слот: `starts_at <= now()`; статус `free` / `booked` / `past` считает сервер в `SlotController`.
- Frontend отображает дату и время срезами строки из ответа API (см. `frontend/src/utils/datetime.ts`), то есть показывает время в часовом поясе расписания, а не в часовом поясе браузера.

## Seeder

`php artisan db:seed` вызывает `SlotSeeder`, который создаёт часовые слоты длительностью 1 час с 09:00 до 18:00 на 7 календарных дней, начиная с сегодня — всего 63 слота (7 дней × 9 слотов). Идемпотентность обеспечена через `Slot::firstOrCreate` по `starts_at`: повторный запуск в тот же день не создаёт дубликатов. При запуске в другой день создаются слоты для новых 7 дней; старые слоты остаются в базе и со временем получают статус `past`.

## Что не реализовано / допущения

- Нет авторизации и аутентификации — по ТЗ; отмена брони доступна всем по известному ID.
- Нет автоматического продления расписания через Scheduler/cron — расписание обновляется только повторным запуском `db:seed`.
- Прокси `/api` в `vite.config.ts` работает только в dev-режиме; для production нужен reverse proxy или настройка CORS.
