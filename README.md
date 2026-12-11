# LuxTalk API (Laravel 13 + SQLite + Workerman WebSocket)

REST API и WebSocket-сервер для социальной сети **LuxTalk** на PHP 8.4 с JWT-авторизацией, SQLite и чатами в реальном времени.

## Стек и инструменты

- **PHP 8.4** + **Laravel 13** (REST API, Eloquent ORM, Form Requests, Resources, Rate Limiter, CORS)
- **SQLite** (`database/database.sqlite`) — база данных без отдельного сервера
- **firebase/php-jwt** — генерация и проверка `access_token` / `refresh_token` (HS256)
- **workerman/workerman** — отдельный WebSocket-процесс `/api/luxtalk/chat/ws` и внутренний мост уведомлений из REST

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
   Документация Swagger UI доступна по адресу: `http://127.0.0.1:8000/api/luxtalk/docs` (ReDoc: `/api/luxtalk/redoc`, спецификация: `/api/luxtalk/openapi.json`).

2. **WebSocket-сервер (`/api/luxtalk/chat/ws`)**:
   ```powershell
   php artisan ws:serve
   ```
   По умолчанию слушает `ws://0.0.0.0:8080/api/luxtalk/chat/ws` и принимает внутренние push-уведомления от REST API на `127.0.0.1:8081`.

## Основные модули API

- **Auth**: `POST /api/luxtalk/auth/token`, `POST /api/luxtalk/auth/refresh`, `POST /api/luxtalk/auth/logout`, `POST /api/luxtalk/auth/register`
- **Account**: `/api/luxtalk/account/test_accounts`, `/api/luxtalk/account/me`, `/api/luxtalk/account/upload_image`, `/api/luxtalk/account/delete_image`, `/api/luxtalk/account/accounts`, `/api/luxtalk/account/{account_id}`, `/api/luxtalk/account/subscribe/{account_id}`, `/api/luxtalk/account/subscriptions`, `/api/luxtalk/account/subscribers`
- **Post & Like**: `/api/luxtalk/post/`, `/api/luxtalk/post/my_subscriptions`, `/api/luxtalk/post/{post_id}`, `/api/luxtalk/post/upload_image/{post_id}`, `/api/luxtalk/post/delete_image/{post_id}`, `/api/luxtalk/post/like/{post_id}`
- **Comment**: `/api/luxtalk/comment/`, `/api/luxtalk/comment/{comment_id}`
- **Community**: `/api/luxtalk/community/`, `/api/luxtalk/community/{community_id}`, `/api/luxtalk/community/{community_id}/posts`, `/api/luxtalk/community/subscribers/{community_id}`, `/api/luxtalk/community/{community_id}/join`, `/api/luxtalk/community/upload_image/{community_id}`, `/api/luxtalk/community/delete_image/{community_id}`
- **Chat & Message**: `/api/luxtalk/chat/{user_id}`, `/api/luxtalk/chat/{chat_id}`, `/api/luxtalk/chat/get_my_chats`, `/api/luxtalk/message/send/{chat_id}`, `/api/luxtalk/message/{message_id}`, а также WebSocket `/api/luxtalk/chat/ws` (токен передаётся через `Sec-WebSocket-Protocol`).

## Тестирование

```powershell
php artisan test
```
