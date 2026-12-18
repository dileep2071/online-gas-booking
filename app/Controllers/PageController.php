<?php
declare(strict_types=1);

final class PageController
{
    public function home(): void
    {
        $inventory = Database::fetchAll('SELECT * FROM inventory WHERE is_active = 1 ORDER BY price ASC');
        $stats = Database::fetchOne(
            "SELECT COUNT(*) AS total_bookings,
                    SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) AS delivered
             FROM bookings"
        );
        render('home', ['inventory' => $inventory, 'stats' => $stats]);
    }

    public function about(): void
    {
        render('about');
    }

    public function services(): void
    {
        $inventory = Database::fetchAll('SELECT * FROM inventory WHERE is_active = 1 ORDER BY price ASC');
        render('services', ['inventory' => $inventory]);
    }

    public function contact(): void
    {
        $errors = [];
        $old = ['name' => '', 'email' => '', 'phone' => '', 'subject' => '', 'message' => ''];

        if (isPost()) {
            verifyCsrf();
            $old = [
                'name' => trim((string) ($_POST['name'] ?? '')),
                'email' => trim((string) ($_POST['email'] ?? '')),
                'phone' => trim((string) ($_POST['phone'] ?? '')),
                'subject' => trim((string) ($_POST['subject'] ?? '')),
                'message' => trim((string) ($_POST['message'] ?? '')),
            ];

            if (strlen($old['name']) < 2) $errors[] = 'Please enter your name.';
            if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email.';
            if (strlen($old['subject']) < 3) $errors[] = 'Please enter a subject.';
            if (strlen($old['message']) < 10) $errors[] = 'Your message must be at least 10 characters.';

            if (!$errors) {
                Database::insert(
                    'INSERT INTO contact_messages (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)',
                    array_values($old)
                );
                logActivity('contact', 'Contact message received from ' . $old['email']);
                flash('success', 'Thank you. Your message has been sent to the support team.');
                redirect('contact');
            }
        }

        render('contact', ['errors' => $errors, 'old' => $old]);
    }

    public function track(): void
    {
        $booking = null;
        $history = [];
        $errors = [];
        $searched = false;
        $reference = '';
        $identity = '';

        if (isPost()) {
            verifyCsrf();
            $searched = true;
            $reference = strtoupper(trim((string) ($_POST['reference'] ?? '')));
            $identity = trim((string) ($_POST['identity'] ?? ''));

            if ($reference === '' || $identity === '') {
                $errors[] = 'Enter both your booking reference and registered email or phone number.';
            } else {
                $booking = bookingByRef($reference, $identity);
                if ($booking) {
                    // Authorize live polling for this browser session without putting
                    // the customer's email/phone in a JavaScript URL or API response.
                    $tracked = $_SESSION['public_tracking'] ?? [];
                    $tracked[] = (int) $booking['id'];
                    $_SESSION['public_tracking'] = array_values(array_unique($tracked));
                    $history = bookingHistory((int) $booking['id']);
                } else {
                    $errors[] = 'No matching booking was found. Check the reference and registered contact details.';
                }
            }
        }

        render('track', compact('booking', 'history', 'errors', 'searched', 'reference', 'identity'));
    }
}
