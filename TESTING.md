# Testing and Validation Record

## Automated validation performed

Validation was run on **18 December 2026** using an isolated local test environment:

- Native **PHP 8.4.29** lint: **44 PHP files, 0 failures**
- **MariaDB 11.8.9** import of the supplied `database/schema.sql`: successful
- Database verification: **8 tables**, 2 demo users, 4 inventory rows, 3 sample bookings
- Seeded administrator and customer password hashes: both verified with `password_verify()`
- JavaScript: `node --check public/assets/js/app.js`: passed
- CSS structural check: balanced braces
- Chromium browser review at 1440 px desktop and 390 px mobile: no page-level horizontal overflow or console errors
- Timed admin/customer/public AJAX polling: passed in Chromium
- Requirement checker: PHP, PDO, PDO MySQL, Fileinfo, storage, sessions, logs, and DB connection passed
- Final expanded integration run: PHP error log remained empty

## End-to-end HTTP checks passed

Separate cookie sessions represented an anonymous visitor, customer, administrator, new registrant, and public tracking visitor.

### Public and authentication

- Home, services, about, contact, tracking, login, and registration rendered without PHP errors.
- Anonymous dashboard access redirected to login.
- Unverified anonymous booking-status API returned HTTP 401.
- Customer and administrator credentials opened the correct role dashboards.
- Customer access to the admin dashboard returned HTTP 403.
- New customer registration and subsequent login passed.

### Customer booking workflow

- Customer booking list and creation form rendered.
- A two-cylinder simulated online booking was created through HTTP POST.
- Server calculated **₹1,806.00** correctly (2 × ₹903 + ₹0 delivery).
- Booking detail redirect, reference generation, paid status, invoice, and live JSON passed.
- Cancellation changed the booking to cancelled and payment to refunded.
- History contained both booking creation and cancellation events.
- Inventory returned to its original quantity after cancellation.

### Tracking and privacy

- Correct reference + registered email displayed public tracking details.
- The verified browser session could poll the live status endpoint.
- Wrong identity was rejected and did not authorize the API.
- A separate unverified browser received HTTP 401.

### Administrator workflow

- Admin dashboard, bookings, users, inventory, messages, reports, and settings rendered.
- Public contact submission appeared in the admin inbox.
- Admin live JSON endpoint passed.
- CSV export returned `text/csv` and booking rows.
- Pending → Confirmed and Confirmed → Packed transitions passed.
- Confirmed → Delivered (skipping required states) was rejected.
- Admin notes appeared in booking details/history.
- Inventory create/update, settings save, message status, customer block/reactivate, and notification read actions passed.
- Secure logout, post-logout access control, invalid CSRF rejection, and SQL-injection-shaped login rejection passed.

### Account and local files

- Profile update passed.
- Password change passed.
- A real multipart PNG avatar upload passed.
- The protected media handler returned the uploaded file as `image/png`.

## Manual acceptance checklist

Use this list after installation on another laptop:

- [ ] Import SQL and run `scripts/check_requirements.php` with no failed checks.
- [ ] Open the root URL and confirm CSS/SVG assets load.
- [ ] Register a new customer with a strong test password.
- [ ] Sign in and update address/profile.
- [ ] Create a COD booking and verify pending payment.
- [ ] Create a simulated online booking and verify paid demo status.
- [ ] Try quantity above available stock; server should reject it.
- [ ] Try a past delivery date; server should reject it.
- [ ] Cancel an eligible order and verify stock/history/refund status.
- [ ] Sign in as admin in a separate browser and advance the order one state at a time.
- [ ] Confirm the customer page updates without a manual refresh.
- [ ] Try an invalid admin status jump; server should reject it.
- [ ] Block/reactivate a test customer and verify login behavior.
- [ ] Update inventory and delivery fee; verify new bookings use the new values.
- [ ] Submit a contact message and find it in the admin inbox.
- [ ] Run a date-range report and export CSV.
- [ ] Print an invoice and use Save as PDF.
- [ ] Track a booking anonymously with correct and incorrect identity values.
- [ ] Upload a valid avatar and an invalid/oversized file.
- [ ] Sign out and confirm protected pages redirect to login.

## Reset after testing

Re-import `database/schema.sql` for a clean demo. This deletes existing project data. Remove test uploads, logs, and inactive session files as appropriate.

## Browser note

Live updates require JavaScript. Core booking, login, admin, and report workflows are server-rendered and do not depend on a third-party JavaScript library. AJAX polling pauses when the browser tab is hidden and resumes when visible.
