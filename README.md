# People's Choice Technology & Innovation Hub (PCTIH)

## Requirements
- PHP 8.1 or newer with `mbstring`, `sodium`, and PDO MySQL or SQLite support
- Composer 2 for PHP dependencies
- MySQL 5.7+ or MariaDB, or PHP SQLite for local fallback
- XAMPP/Apache

## Quick start with XAMPP
1. Place this folder in `C:\xampp\htdocs\Djangogirls`.
2. Start Apache and MySQL from XAMPP.
3. Import `database/schema.sql` in phpMyAdmin.
4. Open `http://localhost/Djangogirls/`.

The application tries MySQL first using the default XAMPP credentials (`root`, empty password) and database name `pctih`. If MySQL is unavailable, it creates a local SQLite database in `data/djangogirls.sqlite`.

Install PHP dependencies with `& 'C:\xampp\php\php.exe' -d extension=sodium -d extension=zip 'C:\xampp\php\composer.phar' install`. In XAMPP, enable `extension=sodium` in `C:\xampp\php\php.ini` and restart Apache if it is currently commented out.

## Demonstration accounts
- Administrator: `admin@pctih.sl` / `Admin@123`
- Member: `member@pctih.sl` / `Member@123`

Never use these credentials outside a local demonstration environment.

## Production configuration
Set `DATABASE_URL` to a MySQL connection URL, or set `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS` before deployment.

## Firebase
The sign-in page uses the Firebase web SDK. Enable the Google and Email/Password providers in Firebase Authentication, and add the site host (including `localhost` for local development) to Firebase's authorized domains. The browser configuration in `config/firebase.php` is public; it is not an Admin credential.

The PHP Admin SDK requires a service-account JSON supplied as `FIREBASE_SERVICE_ACCOUNT_JSON`, or a protected file path in `GOOGLE_APPLICATION_CREDENTIALS`. Never commit the service-account key. The server requires OpenSSL, Sodium, and outbound HTTPS access to Google's APIs. Firebase login currently verifies the ID token and matches the verified email to an active SQL account. The application cutover is gated by `PCTIH_DATA_BACKEND=firebase`; SQL remains the default until migration and Auth import are complete.

The migration utility reads `data/djangogirls.sqlite` in read-only mode. First run a dry run:

```powershell
$php = 'C:\xampp\php\php.exe'
& $php -d extension=sodium scripts\migrate_sqlite_to_firebase.php --dry-run
```

After creating a replacement service account with Firebase Authentication Admin and Cloud Datastore User permissions, store its key outside the repository and set `GOOGLE_APPLICATION_CREDENTIALS` to that file path. Then copy Firestore records and generate the protected Auth import file outside the repository:

```powershell
$php = 'C:\xampp\php\php.exe'
$env:GOOGLE_APPLICATION_CREDENTIALS = 'C:\secure\firebase-service-account.json'
& $php -d extension=sodium scripts\migrate_sqlite_to_firebase.php --apply --auth-export="$env:TEMP\pctih-firebase-auth-import.json"
& "$env:APPDATA\npm\firebase.cmd" auth:import "$env:TEMP\pctih-firebase-auth-import.json" --hash-algo=BCRYPT --project peoples-3a8f6
```

The Auth export contains password hashes; remove it from disk after Firebase Auth import succeeds. Only after verifying the Firestore copy and imported accounts should you set `PCTIH_DATA_BACKEND=firebase` locally and in Vercel. This switches application reads, writes, and sessions to Firebase; the SQLite source is not modified, but it will not include data written after cutover. The Admin SDK bypasses Firestore Security Rules, so the included rules deny direct browser access.

The migration utility copies SQLite records, not files under `uploads/`. Profile images need a separate Firebase Storage migration before relying on them in a Vercel deployment.

## Deploying to Vercel
Vercel uses its Container Runtime (currently beta) to run the included PHP/Apache `Dockerfile`. Import this repository into Vercel and select the Container framework if prompted. In SQL mode, configure `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS`; the MySQL server must accept connections from Vercel, and `database/schema.sql` must be imported. In Firebase mode, configure `PCTIH_DATA_BACKEND=firebase` and `FIREBASE_SERVICE_ACCOUNT_JSON` in the Vercel Production environment instead. Keep the service-account private key in Vercel environment settings only.

Vercel's container filesystem is not a persistent file store. Profile image uploads are therefore not durable across container replacement; use a persistent object-storage service before relying on profile uploads in production. Do not deploy the bundled demonstration accounts as production credentials.
