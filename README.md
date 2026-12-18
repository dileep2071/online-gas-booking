# GasConnect — Online Gas Booking Management System

A complete, responsive **PHP 8 + MySQL** project for MCA/minor-project learning. It includes a public website, customer portal, administrator console, local MySQL storage, local sessions/uploads, live AJAX updates, printable invoices, reports, and installation documentation.

**No Composer, framework, CDN, external API, or internet connection is required after installation.**

## 1. Quick start

1. Install **XAMPP** with PHP 8.1+ and MySQL/MariaDB.
2. Copy the `online-gas-booking` folder into XAMPP's `htdocs` folder.
3. Start **Apache** and **MySQL**.
4. Open `http://localhost/phpmyadmin` and import **`database/schema.sql`**.
   > **Warning:** the supplied schema drops and recreates the `gas_booking` database tables. Back up existing data before re-importing.
5. Check `config/database.php`. XAMPP defaults usually work without changes:
   - Host: `127.0.0.1`
   - Port: `3306`
   - Database: `gas_booking`
   - User: `root`
   - Password: empty
6. Visit **`http://localhost/online-gas-booking/`**. The root file redirects to `public/index.php`.

See **[INSTALLATION.md](INSTALLATION.md)** for Windows, macOS, Linux, PHP built-in server, permissions, and troubleshooting.

## 2. Demo accounts

| Role | Email | Password |
|---|---|---|
| Administrator | `admin@gasconnect.local` | `Admin@123` |
| Customer | `student@example.com` | `Student@123` |

The login page has one-click demo fill/sign-in buttons. Change these credentials and remove sample data before any real use.

### Public tracking demo

- Reference: `GCDEMO1001`
- Registered identity: `student@example.com` or `9000000002`

Both values are required. A successful lookup authorizes live polling only in that browser session.

## 3. Included modules

### Public website

- Responsive landing page and cylinder catalog
- About/technology page
- Contact form stored in MySQL
- Secure booking tracking with status timeline
- Customer registration and login
- Mobile navigation and accessible forms

### Customer portal

- Dashboard with booking totals and spending
- Create a booking with cylinder, quantity, address, date, and delivery slot
- Server-side price and stock verification
- Cash on delivery or **clearly labeled simulated online payment**
- Booking search and status filters
- Live status/payment updates every 8 seconds
- Eligible booking cancellation with automatic stock restoration
- Printable invoice; use browser **Print → Save as PDF**
- Notifications and complete status history
- Profile/address management and password change
- JPG/PNG/WebP avatar upload to protected local storage

### Administrator console

- Live dashboard metrics and recent-order feed
- Seven-day activity chart and status breakdown
- Booking search, filters, details, and customer history
- Controlled delivery workflow and payment updates
- Customer account details and block/reactivate controls
- Cylinder inventory, price, stock, reorder level, and availability management
- Support-message inbox and follow-up status
- Date-range reports and spreadsheet-safe CSV export
- Site/support/delivery-fee settings
- Recent activity/audit log

## 4. Technology

- **PHP 8.1+**: PDO, sessions, transactions, password hashing, file uploads, strict types
- **MySQL 8+ / MariaDB 10.4+**: foreign keys, indexes, constraints, aggregate reports
- **HTML5 + CSS3**: responsive layouts, components, print stylesheet
- **Vanilla JavaScript**: AJAX polling, price calculator, confirmations, mobile navigation
- **Local files**: avatars/documents, sessions, and logs under `storage/`

“Live” updates use same-origin AJAX polling (8 seconds for bookings, 10 seconds for the admin dashboard). This is deliberate: the project does not require a separate WebSocket server.

## 5. Project structure

```text
online-gas-booking/
├── app/
│   ├── Controllers/       # Page, auth, booking and admin workflows
│   ├── Core/              # Database, authentication and shared helpers
│   └── Views/             # Public, customer, admin and layout templates
├── config/
│   ├── config.php         # Application, session and security configuration
│   └── database.php       # Local MySQL credentials
├── database/
│   └── schema.sql         # Tables, relationships, settings and demo data
├── public/                # Web document root
│   ├── index.php          # Front controller and routes
│   ├── media.php          # Validated local file delivery
│   └── assets/            # Local CSS, JS and SVG logo
├── scripts/               # PHP/shell/batch requirement checks
├── storage/
│   ├── uploads/           # Local avatar/document storage
│   ├── sessions/          # Local PHP session files
│   └── logs/              # Application/PHP error logs
├── DOCUMENTATION.md       # Architecture, database and security guide
├── INSTALLATION.md        # Detailed laptop installation guide
├── TESTING.md             # Validation results and manual test checklist
└── README.md
```

For better security, production Apache should use **`public/` as DocumentRoot**, not the project root.

## 6. End-to-end demo workflow

1. Sign in as the customer and open **Book a cylinder**.
2. Select a cylinder and quantity; the browser calculates a preview.
3. Submit the form. PHP recalculates the price and reserves stock in a transaction.
4. Open the booking to see its reference, invoice, payment, and timeline.
5. In a separate/incognito browser, sign in as administrator.
6. Open the same booking and move it through **Pending → Confirmed → Packed → Out for delivery → Delivered**.
7. Return to the customer page; status and history refresh automatically.
8. Open **Reports** or **Export CSV** as administrator.

Invalid status jumps are rejected. Only pending/confirmed customer bookings can be cancelled online.

## 7. Security included

- PDO prepared statements with native prepares
- `password_hash()` / `password_verify()`; no plaintext passwords
- Role-based customer/admin authorization and ownership checks
- CSRF tokens on every state-changing form
- Session ID regeneration at login and HTTP-only/SameSite cookies
- Login throttling after repeated failures
- Escaped HTML output and DOM-safe JavaScript updates
- Transactional stock reservation/restoration
- Upload MIME/size checks, random filenames, and `realpath` traversal protection
- Security headers, local-only assets, and protected storage configuration
- Audit logs and spreadsheet-formula protection in CSV exports

These are learning-project controls, not a guarantee of production security. Complete a professional security review before public deployment.

## 8. Important demo limits

- Prices, stock, accounts, and bookings are sample data, not a live LPG tariff.
- Simulated online payment marks an order paid; **no real money is collected**.
- No bank, UPI, card, SMS, email, maps, or government API is contacted.
- The invoice is an academic document, not a government tax invoice.
- Contact messages are stored locally; the app does not send email automatically.

## 9. Validation

The project was linted with native **PHP 8.4**, imported into **MariaDB 11.8**, and exercised over HTTP with separate anonymous, customer, and administrator sessions. Registration, booking, cancellation, stock restoration, tracking privacy, admin transitions, reports, CSV, profile/password updates, and real avatar upload/serving passed. See **[TESTING.md](TESTING.md)**.

## 10. Before real deployment

- Change both demo passwords and remove sample bookings/accounts.
- Replace sample prices with authorized distributor data.
- Set `APP_DEBUG` to `false` in `config/config.php`.
- Use HTTPS, a least-privilege database user, backups, and production error logging.
- Set Apache DocumentRoot to `public/` and keep `storage/` outside public access.
- Integrate payments only through an official gateway's server-side API and webhooks.
- Add email/SMS through approved providers if required; do not put provider secrets in JavaScript.
