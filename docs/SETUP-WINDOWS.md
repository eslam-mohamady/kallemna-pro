# Windows setup without Docker

## Option A: Laravel Herd (easiest)
1. Install Herd (herd.laravel.com) - gives you PHP 8.3, nginx, composer.
2. Install MySQL 8 (installer from mysql.com) and create database `kallimna_pro`.
3. Redis on Windows: use Memurai (memurai.com) or run Redis inside WSL2.
   Laravel talks to it on 127.0.0.1:6379 either way.
4. `composer install`, `cp .env.example .env`, `php artisan key:generate`,
   `php artisan migrate`, `npm install && npm run dev`.
5. Reverb runs natively: `php artisan reverb:start` (it is pure PHP, no Redis needed
   for a single node).

## Option B: manual
- PHP 8.3 (php.net VS16 x64 Thread Safe), enable extensions: pdo_mysql, redis (pecl),
  gd, intl, zip, pcntl is NOT available on native Windows - that is why Horizon and
  long-running workers stay inside Docker or WSL2 even in this course.

## Common Windows problems (part 1, clip 10)
- Port 8000/8081 busy: `netstat -ano | findstr :8081` then change the port.
- Firewall popup: allow PHP on private networks.
- WSL2: localhost works, but file watching for Vite is slow - keep the code on the
  Windows filesystem and run Vite from Windows.
