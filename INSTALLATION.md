# Installation Guide — Student Laptop

## Requirements

- XAMPP (recommended) or Apache + PHP 8.1+ + MySQL/MariaDB
- PHP extensions: `pdo`, `pdo_mysql`, `fileinfo`, and standard session support
- MySQL 8+ or MariaDB 10.4+
- A modern browser (current Chrome, Edge, Firefox, or Safari)

No Composer or Node.js installation is needed to run the project.

---

## Option A — XAMPP on Windows

### 1. Install and copy

1. Install XAMPP with PHP 8.1 or newer.
2. Extract the delivered ZIP.
3. Copy the whole `online-gas-booking` folder to:

```text
C:\xampp\htdocs\online-gas-booking
```

### 2. Start services

Open **XAMPP Control Panel → Start Apache → Start MySQL**.

### 3. Import the database

1. Visit <http://localhost/phpmyadmin>.
2. Select **Import**.
3. Choose `online-gas-booking/database/schema.sql`.
4. Use SQL format/UTF-8 and click **Import**.

The file creates the `gas_booking` database, 8 tables, settings, demo users, inventory, and sample bookings.

> **Data warning:** `schema.sql` intentionally drops/recreates project tables for a clean classroom installation. Do not import it over real data. Export a backup first.

### 4. Check database credentials

Open `config/database.php`. Defaults are:

```php
'host' => '127.0.0.1',
'port' => '3306',
'name' => 'gas_booking',
'user' => 'root',
'pass' => '',
```

Change these if your MySQL password/port differs. Environment variables `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, and `DB_PASS` are also supported.

### 5. Run the requirement checker

Open Command Prompt in the project folder and run:

```bat
C:\xampp\php\php.exe scripts\check_requirements.php
```

Or add `C:\xampp\php` to PATH and run `scripts\check_requirements.bat`.

### 6. Open the website

- Recommended: <http://localhost/online-gas-booking/>
- Direct document root: <http://localhost/online-gas-booking/public/>

Sign in with a demo account from `README.md`.

---

## Option B — XAMPP on macOS

1. Install/start XAMPP (often called XAMPP-VM on macOS).
2. Copy the project into the XAMPP `htdocs` directory, commonly:

```text
/Applications/XAMPP/xamppfiles/htdocs/online-gas-booking
```

For XAMPP-VM, use the **Open Application Folder / htdocs** option shown by Apple's XAMPP manager; the exact path can vary by version.
3. Start Apache and MySQL from the manager.
4. Import `database/schema.sql` through phpMyAdmin.
5. Check `config/database.php`.
6. Make local storage writable by the Apache user. On a single-user classroom Mac, a common development command is:

```bash
cd /path/to/online-gas-booking
chmod -R 775 storage
```

If Apache still cannot write, set the folder owner to the Apache account used by your XAMPP version rather than using world-writable `777` permissions.
7. Open <http://localhost/online-gas-booking/>.

Requirement check:

```bash
php scripts/check_requirements.php
# or use XAMPP's PHP binary if PHP is not on PATH
```

---

## Option C — Linux / LAMPP

1. Copy the project to `/opt/lampp/htdocs/online-gas-booking` (or your Apache htdocs directory).
2. Start LAMPP/Apache and MySQL.
3. Import `database/schema.sql`.
4. Check `config/database.php`.
5. Set ownership/permissions for your Apache user. Example for a distribution using `www-data`:

```bash
sudo chown -R www-data:www-data /opt/lampp/htdocs/online-gas-booking/storage
sudo chmod -R 775 /opt/lampp/htdocs/online-gas-booking/storage
```

Replace `www-data` and the path with those used by your system.
6. Open <http://localhost/online-gas-booking/>.

---

## Option D — PHP built-in local server

This is useful for learning/testing. MySQL must still be installed, running, and imported.

From the project folder on macOS/Linux:

```bash
php scripts/check_requirements.php
php -S localhost:8000 -t public
```

Then open <http://localhost:8000/>.

On Windows, if PHP is on PATH:

```bat
php scripts\check_requirements.php
php -S localhost:8000 -t public
```

For a non-default MySQL port, set the environment first. Example macOS/Linux:

```bash
DB_PORT=3307 DB_USER=root DB_PASS=yourpassword php -S localhost:8000 -t public
```

The built-in server is for development only, not public production hosting.

---

## Recommended production Apache layout

Set the virtual host DocumentRoot to:

```text
/path/to/online-gas-booking/public
```

Keep `app/`, `config/`, `database/`, `scripts/`, and `storage/` outside the public document root. Ensure the PHP/Apache user can write only the required `storage/` subfolders.

---

## First 10-minute test

### Customer

1. Open **Sign in → Customer demo**.
2. Open **Book a cylinder**.
3. Select `Domestic 14.2 kg`, quantity `1`, a future date, and a slot.
4. Choose **Simulated online payment** to test a paid demo order, or COD to test pending payment.
5. Submit and open the invoice/timeline.

### Administrator

1. Use a private/incognito window so the customer session remains open.
2. Sign in with the administrator demo.
3. Open **Bookings**, find the new reference, and confirm it.
4. Advance it through packed and out-for-delivery.
5. Return to the customer booking page and watch the live update.
6. Open **Inventory**, **Reports**, and **Export CSV**.

### Anonymous tracking

Sign out or use another private window. Open **Track order** and use:

```text
Reference: GCDEMO1001
Identity: student@example.com
```

---

## Troubleshooting

### “Database connection failed”

- Confirm MySQL is running.
- Confirm `gas_booking` exists and `schema.sql` imported successfully.
- Check host, port, username, and password in `config/database.php`.
- XAMPP commonly uses port `3306`; some installations use `3307`.
- Run `php scripts/check_requirements.php` for a direct error.

### SQL import fails

- Use a MySQL administrator account for the one-time import.
- Confirm MySQL/MariaDB version meets the requirement.
- Import the entire file, including `CREATE DATABASE` and `USE` statements.
- Do not rename `gas_booking` unless you also update `config/database.php`.

### Home page shows an error instead of the website

Read the message. With debug enabled it includes the underlying exception for local learning. Also check `storage/logs/php-error.log`.

### CSS or images are missing

Use `/online-gas-booking/` (the root redirects correctly) or `/online-gas-booking/public/`.
Do not internally rewrite the project root without also fixing relative asset URLs. For production, set DocumentRoot directly to `public/`.

### Avatar upload fails

- Check `storage/uploads/avatars` is writable by PHP/Apache.
- Use JPG, PNG, or WebP below 2 MB.
- Confirm PHP `fileinfo` and file uploads are enabled.
- Check `upload_max_filesize` and `post_max_size` in `php.ini`.

### Session/login warnings

- Check `storage/sessions` is writable.
- Do not delete session files while users are actively signing in.
- Confirm cookies are enabled in the browser.

### “Too many login attempts”

The local throttle locks further attempts for 15 minutes after five failures. Wait or clear the browser's project session cookie during classroom testing.

### Delivery date is rejected

Choose a date from today through the next 30 days. PHP uses `Asia/Kolkata`; change `date_default_timezone_set()` in `config/config.php` if your class uses another timezone.

### Port 8000/3306 is already used

Use another web port, for example `php -S localhost:8001 -t public`, or update the MySQL port in configuration.

---

## Reset the classroom demo

Re-import `database/schema.sql` to restore the original demo accounts, products, and three sample bookings. This deletes all existing project data. Also remove test files from `storage/uploads/` and old files from `storage/sessions/` when no users are active.

## Production checklist

- [ ] Change demo passwords and remove sample data
- [ ] Set `APP_DEBUG` to `false`
- [ ] Use HTTPS and secure production cookie/proxy settings
- [ ] Use a least-privilege DB account and automated backups
- [ ] Set DocumentRoot to `public/`
- [ ] Verify storage permissions and log rotation
- [ ] Replace demo prices/support details with authorized information
- [ ] Add a real payment gateway only through official server-side APIs
- [ ] Perform professional security, accessibility, and load testing
