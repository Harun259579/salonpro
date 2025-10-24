# SalonPro (PHP + MySQL + Bootstrap + jQuery)

A robust beauty salon + e‑commerce web app with customer portal and admin dashboard.

## Features
- Customer auth (password_hash/password_verify), CSRF protection
- Eye‑catching UI with Bootstrap 5, gradients, hover animations
- Services, appointments (date/time), packages placeholder
- Shop with categories, cart, coupons, checkout (COD / Pickup)
- Customer dashboard (recent bookings & orders)
- Admin portal at `/admin` with CRUD for services, products, coupons; manage appointments, orders, users
- Secure prepared statements, minimal attack surface

## Setup
1. Copy this folder to your PHP server (e.g., `htdocs/salonpro`).
2. Create DB and tables:
   ```sql
   SOURCE init.sql;
   ```
3. Update DB credentials in `config/config.php` if needed.
4. Visit `public/` in your browser: `http://localhost/salonpro/public`.
5. Admin login: email `admin@salonpro.local` password `Admin@123` (change it).

## Notes
- This is a solid starting point—extend with file uploads, inventory, payments, staff scheduling, etc.
- Add HTTPS, rate limits, and email verification for production.
