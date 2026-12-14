# Social Media Application (Symfony)

A Discord-style social app built with Symfony 7.3: user accounts, friends and direct messages, and community servers with rooms, media messages and profile customisation.

## Features

- Registration, login and password reset by email code
- Friends: requests, accept/decline, direct messages (edit/delete)
- Servers: create, join, rooms, image/video messages, member management
- Profiles with avatar, banner, description and social links

## Getting started

Requirements: PHP 8.2+, Composer, MySQL/MariaDB.

```bash
composer install
cp .env .env.local            # then edit .env.local (never commit it)
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
symfony serve                 # or: php -S 127.0.0.1:8000 -t public
```

In `.env.local` set at least:

```dotenv
APP_SECRET=<run: php -r "echo bin2hex(random_bytes(16));">
DATABASE_URL="mysql://USER:PASSWORD@127.0.0.1:3306/first_app?serverVersion=10.4.32-MariaDB&charset=utf8mb4"
MAILER_DSN=smtp://USER:APP_PASSWORD@smtp.gmail.com:587   # use a Gmail App Password, not your real password
```

## Security

- Passwords are hashed with Symfony's `auto` hasher (bcrypt / argon2id); plain passwords are never stored.
- Login: CSRF-protected, generic error message, lock-out after 5 failed attempts for 15 minutes, new session id after login.
- Password reset: 6-digit random code, stored only as a hash, valid 10 minutes, max 5 tries, no hint whether an email has an account.
- Uploads: type checked from the file content (JPG/PNG/GIF/WebP, MP4/WebM/OGG/MOV), size limits, random file names, and script execution disabled in upload folders.
- Only a server's owner can edit or delete it and manage its rooms and members; only members can post in a server.
- Destructive actions are POST-only with CSRF tokens.
- Secure session cookies (HttpOnly, SameSite=Lax, Secure on HTTPS) and security headers on every response.
- Secrets live only in `.env.local` / real environment variables. User uploads and database dumps are git-ignored.
