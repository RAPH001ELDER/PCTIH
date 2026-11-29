# People's Choice Technology & Innovation Hub (PCTIH)

## Requirements
- PHP 8.1 or newer with `mbstring` and PDO MySQL or SQLite support
- MySQL 5.7+ or MariaDB, or PHP SQLite for local fallback
- XAMPP/Apache

## Quick start with XAMPP
1. Place this folder in `C:\xampp\htdocs\Djangogirls`.
2. Start Apache and MySQL from XAMPP.
3. Import `database/schema.sql` in phpMyAdmin.
4. Open `http://localhost/Djangogirls/`.

The application tries MySQL first using the default XAMPP credentials (`root`, empty password) and database name `pctih`. If MySQL is unavailable, it creates a local SQLite database in `data/djangogirls.sqlite`.

## Demonstration accounts
- Administrator: `admin@pctih.sl` / `Admin@123`
- Member: `member@pctih.sl` / `Member@123`

Never use these credentials outside a local demonstration environment.

## Production configuration
Set `DATABASE_URL` to a MySQL connection URL, or set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS` before deployment.

## Deploying to Vercel
Vercel uses its Container Runtime (currently beta) to run the included PHP/Apache `Dockerfile`. Import this repository into Vercel and select the Container framework if prompted. Configure `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS` in the Vercel project's Production environment; the MySQL server must accept connections from Vercel. Import `database/schema.sql` into that database before serving requests. Sessions use the MySQL `pctih_sessions` table so they are not tied to an individual container's filesystem.

Vercel's container filesystem is not a persistent file store. Profile image uploads are therefore not durable across container replacement; use a persistent object-storage service before relying on profile uploads in production. Do not deploy the bundled demonstration accounts as production credentials.
