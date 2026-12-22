# SUPRO: setup with Laragon + Laravel

Requirements: Laragon with PHP 8.3 or newer, MySQL, Composer.

1. Back up your project folder.
2. Copy `public/supro`, `routes/web.php` and `database/supro.sql` into the same places in Supro_registration_system.
3. Database `supro`:
   - Already have it with your data? Export a backup, do NOT import `database/supro.sql`, then run `php hash_passwords.php` once.
   - Starting empty? Create `supro` (utf8mb4) and import `database/supro.sql`.
4. In the project terminal:

       composer install
       copy .env.example .env      (skip if .env exists)
       php artisan key:generate

5. In `.env` set:

       SESSION_DRIVER=file
       CACHE_STORE=file
       QUEUE_CONNECTION=sync

   No `php artisan migrate` is needed.
6. Run `php artisan serve`, open http://localhost:8000
7. Admin login: your existing admin account. With the new empty database: `admin` / `admin123` (change it before real use).

If your MySQL root has a password, edit `public/supro/connection.php`.
