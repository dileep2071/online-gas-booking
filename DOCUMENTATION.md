# Technical Documentation

## 1. Application architecture

GasConnect uses a small front-controller architecture that is easy to trace in a classroom:

```text
Browser
   │ HTML form / AJAX request
   ▼
public/index.php  ── route dispatch ──► Controller
   │                                      │
   │                                      ▼
   │                                 PDO / MySQL
   │                                      │
   ▼                                      ▼
PHP view + local CSS/JS ◄────────── prepared query result
```

- `public/index.php` loads configuration/core classes and dispatches the `r` query parameter.
- Controllers validate input, authorize the user, and coordinate transactions.
- `Database` provides one shared PDO connection and prepared-query helpers.
- Views escape output and contain no business-stage query workflow beyond reading data supplied by controllers/layouts.
- `public/assets/js/app.js` enhances forms and polls same-origin JSON endpoints.
- `public/media.php` delivers uploaded files after basename, realpath, and MIME checks.

## 2. Booking state machine

```text
Pending ───► Confirmed ───► Packed ───► Out for delivery ───► Delivered
   │             │             │              │
   └─────────────┴─────────────┴──────────────┴──► Cancelled
```

- Customers may cancel only `pending` or `confirmed` bookings.
- Administrators see only valid next states in the update form; the server validates transitions again.
- Delivered and cancelled bookings are closed to further status changes.
- COD orders marked delivered automatically become paid if still pending.
- Every transition inserts a `booking_history` row and a customer notification.

## 3. Stock transaction

### Create booking

1. Validate ownership/session, CSRF, cylinder, quantity, address, date, slot, and payment option.
2. Start a MySQL transaction.
3. Select the inventory row `FOR UPDATE`.
4. Verify active status and available quantity.
5. Calculate total on the server: `(unit price × quantity) + delivery fee`.
6. Insert the booking and initial history row.
7. Deduct reserved stock.
8. Insert a notification, commit, and write an activity log.

### Cancellation

1. Lock the customer's booking row.
2. Verify that its state is cancellable.
3. Mark it cancelled; mark paid demo payments refunded.
4. Return the reserved quantity to inventory.
5. Add history/notification and commit.

Row locks prevent two simultaneous requests from selling the same last cylinder.

## 4. Database dictionary

| Table | Purpose | Important relationships |
|---|---|---|
| `users` | Customer/admin identity, password hash, role, address, avatar, status | One user has many bookings/notifications/logs |
| `inventory` | Cylinder type, description, price, stock, reorder level, active flag | One inventory row appears on many bookings |
| `bookings` | Reference, customer, product, quantity, total, address, schedule, payment/status | Belongs to one user and one inventory row |
| `booking_history` | Timestamped status/audit note and actor | Belongs to one booking; optional user actor |
| `notifications` | Customer-facing account/booking updates | Belongs to one user |
| `contact_messages` | Public support form subject/message/status | Read and managed by admin |
| `activity_logs` | Logins, booking changes, inventory/settings/report actions | Optional user actor |
| `settings` | Site name, support details, delivery fee, address, announcement | Key/value configuration |

All application tables use InnoDB and `utf8mb4`. Foreign keys protect booking/user/inventory/history relationships. Indexes support user, status, date, reference, and notification lookups.

### Demo data

`database/schema.sql` creates:

- 1 administrator and 1 customer
- 4 cylinder products
- 6 settings rows
- 3 sample bookings and their history
- 1 welcome notification

Sample prices are not live market prices. Re-importing the schema resets project tables.

## 5. Main routes

| Route | Access | Purpose |
|---|---|---|
| `home`, `services`, `about` | Public | Website/catalog/information |
| `contact` | Public | Read/submit support message |
| `track` | Public + verified identity | Booking lookup and timeline |
| `login`, `register`, `logout` | Guest/authenticated | Session authentication |
| `dashboard`, `bookings` | Customer | Overview and order history |
| `create-booking`, `store-booking` | Customer | Booking form and transactional creation |
| `booking-details`, `cancel-booking` | Owning customer | Details and eligible cancellation |
| `invoice` | Owning customer or admin | Printable invoice |
| `profile`, `change-password`, `notifications` | Authenticated | Account self-service |
| `booking-status-api` | Owner/admin/verified tracking session | Live status JSON |
| `admin-dashboard`, `admin-live-api` | Admin | Metrics and live feed |
| `admin-bookings`, `admin-booking-details` | Admin | Order management |
| `admin-booking-update` | Admin | Valid status/payment transition |
| `admin-users`, `admin-user-details`, `admin-user-toggle` | Admin | Account management |
| `admin-inventory`, `admin-inventory-save` | Admin | Product/stock management |
| `admin-messages`, `admin-message-update` | Admin | Support inbox |
| `admin-reports`, `admin-export` | Admin | Reports and CSV |
| `admin-settings` | Admin | Local configuration |

## 6. Local storage map

| Location | Contents | Web access |
|---|---|---|
| MySQL `gas_booking` | Accounts, bookings, inventory, messages, logs, settings | Through PDO only |
| `storage/uploads/avatars` | Random-named JPG/PNG/WebP profile photos | Through `media.php` validation |
| `storage/uploads/documents` | Reserved for approved local documents | Through `media.php` validation |
| `storage/sessions` | PHP session files when writable | Denied by Apache configuration/outside document root |
| `storage/logs` | PHP/application errors | Denied by Apache configuration/outside document root |

This is server-side local storage. The application does not require browser `localStorage` for accounts, bookings, or database records.

## 7. Security design

- **SQL injection:** prepared statements with `PDO::ATTR_EMULATE_PREPARES => false`.
- **Passwords:** PHP password hashing and verification; seeded hashes were runtime-verified.
- **CSRF:** random session token and `hash_equals()` on all POST actions.
- **Authorization:** role checks plus booking ownership checks; admin routes cannot be used by customers.
- **Tracking privacy:** reference and registered email/phone are both required; live API authorization is session-scoped.
- **XSS:** `htmlspecialchars()` in views and `textContent`/DOM construction in JavaScript.
- **Sessions:** regeneration at login, HTTP-only and SameSite cookies, project-local session path.
- **Uploads:** 2 MB limit, MIME allowlist, random names, no SVG upload, realpath containment.
- **CSV:** formula-like text is prefixed to reduce spreadsheet formula execution risk.
- **Headers:** nosniff, same-origin framing/referrer, and a self-only Content Security Policy (inline style attributes allowed for dynamic chart widths).
- **Auditability:** status history and activity logs record important changes.

## 8. Customization

- **Prices/stock:** Admin → Inventory.
- **Delivery fee/support/site name:** Admin → Settings.
- **Timezone:** `date_default_timezone_set()` in `config/config.php`.
- **Database:** `config/database.php` or environment variables.
- **Colors/components:** CSS variables at the top of `public/assets/css/style.css`.
- **Logo:** `public/assets/img/logo.svg` and inline artwork in `app/Views/home.php`.
- **Debug:** set `APP_DEBUG` to `false` before deployment.

## 9. Deliberate academic limits

The system does not claim to be a live LPG distributor integration. It has no real payment gateway, OTP/SMS, email delivery, maps, regulatory licensing, or government tax invoice. Those require authorized accounts, provider APIs, legal requirements, and production security work. The included workflow is intended for learning and project demonstration.
