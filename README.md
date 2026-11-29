# People's Choice Technology & Innovation Hub (PCTIH)

## Requirements
- PHP 8.1 or newer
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
Set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS` environment variables before deployment.
