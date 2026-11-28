# Kallimna Pro - كَلِّمنا Pro

Real-time chat built with **Laravel 12 + Reverb (WebSockets) + Echo + Redis + Horizon**.
Course project: 15 parts, each part builds on the previous one. The final state of this
repository is the complete app; per-part snapshots live in the course Drive folder.

## Stack

- Laravel 12 (PHP 8.2+)
- Laravel Reverb: self-hosted WebSocket server (real WebSocket, no polling)
- Laravel Echo + pusher-js protocol on the frontend
- Redis: cache, queues, Reverb scaling
- Laravel Horizon: queue dashboard
- Laravel Sanctum: API tokens
- MySQL 8 (FULLTEXT search in part 14)
- Pest for tests

## Quick start (Docker)

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
npm install && npm run build   # or run vite inside a node container
```

App: http://localhost:8000 - Reverb WebSocket: ws://localhost:8080 - Horizon: /horizon

## Without Docker (Windows)

See docs/SETUP-WINDOWS.md (Laravel Herd or manual PHP + MySQL + Redis-on-Windows notes).

## Honest limits

- Reverb here runs as a single local node. Part 15 shows the scaling architecture
  (Redis pub/sub between nodes, load balancer, sticky sessions) and a local k6 load
  test; a multi-region WhatsApp-scale deployment is explained, not run live.
- Web Push (part 13) is a real browser Push API + VAPID demo, not native FCM/APNs.
- Horizon and Redis run inside Docker on Windows, not natively.

## Production & scaling

- docs/PRODUCTION.md: deployment checklist, caching, secrets, backups, rollback.
- docs/SCALING.md: how each layer grows (app, Reverb, Horizon, MySQL, Redis, files).
- docker-compose.prod.yml: production-flavored compose (no source mounts, Horizon worker).
- tests/k6/ws-load.js: WebSocket load test. Run with: k6 run tests/k6/ws-load.js

## Tests

```bash
php artisan test
```

Feature suites cover auth, conversations, groups, messages, receipts, typing,
media, queues, notifications, search, idempotency, and rate limiting.

## The 15 parts

1. Project setup + architecture
2. Data model: users, conversations, messages
3. Docker environment (app, nginx, MySQL, Redis)
4. Auth with Sanctum + profiles
5. Real-time core: Reverb + Echo (DevTools 101 proof)
6. Messaging API + history pagination
7. Groups + members + events
8. Read receipts + typing indicators
9. Presence + online status
10. Edit/delete + soft deletes + policies
11. Media messages (uploads + thumbnails)
12. Queues + Redis + Horizon
13. Notifications (database + broadcast + Web Push)
14. Search + optimistic UI + idempotency + rate limiting
15. Tests polish + docs + production compose + k6
