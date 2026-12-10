# LuxTalk API (Laravel 13 + SQLite + Workerman WebSocket)

REST API и WebSocket-сервер для социальной сети **LuxTalk** на PHP 8.4 с JWT-авторизацией, SQLite и чатами в реальном времени.

## Стек и инструменты

- **PHP 8.4** + **Laravel 13** (REST API, Eloquent ORM, Form Requests, Resources, Rate Limiter, CORS)
- **SQLite** (`database/database.sqlite`) — база данных без отдельного сервера
- **firebase/php-jwt** — генерация и проверка `access_token` / `refresh_token` (HS256)
- **workerman/workerman** — отдельный WebSocket-процесс `/chat/ws` и внутренний мост уведомлений из REST

## Установка и подготовка

```powershell
cd d:\YAROSLAV\_Projects\api\luxtalk
composer install
php artisan migrate --seed
```

При выполнении `php artisan migrate --seed` создаются таблицы SQLite и тестовые аккаунты:
- `123` (`dimonshev`), `124` (`michael123`), `125` (`annsam`), `126` (`alexsmirn`), `127` (`tatsiko`) — пароль по умолчанию `password`
- `500` (`test_user_ws`) — пароль `websocket`

Аватары тестовых пользователей находятся в `public/static/avatars/`.

## Запуск

Для полной работы (REST + WebSocket в реальном времени) запустите два процесса в разных терминалах:

1. **HTTP API**:
   ```powershell
   php artisan serve --host=127.0.0.1 --port=8000
   ```
   Документация Swagger UI доступна по адресу: `http://127.0.0.1:8000/docs` (ReDoc: `/redoc`, спецификация: `/openapi.json`).

2. **WebSocket-сервер (`/chat/ws`)**:
   ```powershell
   php artisan ws:serve
   ```
   По умолчанию слушает `ws://0.0.0.0:8080/chat/ws` и принимает внутренние push-уведомления от REST API на `127.0.0.1:8081`.

## Основные модули API

- **Auth**: `POST /auth/token`, `POST /auth/refresh`, `POST /auth/logout`, `POST /auth/register`
- **Account**: `/account/test_accounts`, `/account/me`, `/account/upload_image`, `/account/delete_image`, `/account/accounts`, `/account/{account_id}`, `/account/subscribe/{account_id}`, `/account/subscriptions`, `/account/subscribers`
- **Post & Like**: `/post/`, `/post/my_subscriptions`, `/post/{post_id}`, `/post/upload_image/{post_id}`, `/post/delete_image/{post_id}`, `/post/like/{post_id}`
- **Comment**: `/comment/`, `/comment/{comment_id}`
- **Community**: `/community/`, `/community/{community_id}`, `/community/{community_id}/posts`, `/community/subscribers/{community_id}`, `/community/{community_id}/join`, `/community/upload_image/{community_id}`, `/community/delete_image/{community_id}`
- **Chat & Message**: `/chat/{user_id}`, `/chat/{chat_id}`, `/chat/get_my_chats`, `/message/send/{chat_id}`, `/message/{message_id}`, а также WebSocket `/chat/ws` (токен передаётся через `Sec-WebSocket-Protocol`).

## Тестирование

```powershell
php artisan test
```
