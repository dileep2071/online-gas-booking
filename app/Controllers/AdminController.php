<?php
declare(strict_types=1);

final class AdminController
{
    public function dashboard(): void
    {
        $user = Auth::requireRole('admin');
        $stats = Database::fetchOne(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END),0) AS pending,
                    COALESCE(SUM(CASE WHEN status IN ('confirmed','packed','out_for_delivery') THEN 1 ELSE 0 END),0) AS active,
                    COALESCE(SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END),0) AS delivered,
                    COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN total_amount ELSE 0 END),0) AS revenue
             FROM bookings"
        );
        $customers = (int) (Database::fetchOne("SELECT COUNT(*) AS total FROM users WHERE role = 'customer'")['total'] ?? 0);
        $lowStock = Database::fetchAll('SELECT * FROM inventory WHERE stock_quantity <= reorder_level ORDER BY stock_quantity ASC');
        $recent = Database::fetchAll(
            'SELECT b.*, u.name AS customer_name, i.cylinder_type FROM bookings b
             JOIN users u ON u.id = b.user_id JOIN inventory i ON i.id = b.inventory_id
             ORDER BY b.created_at DESC LIMIT 8'
        );
        $statusCounts = Database::fetchAll('SELECT status, COUNT(*) AS total FROM bookings GROUP BY status ORDER BY status');
        $revenueRows = Database::fetchAll(
            "SELECT DATE(created_at) AS day, COUNT(*) AS bookings,
                    COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN total_amount ELSE 0 END),0) AS revenue
             FROM bookings WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
             GROUP BY DATE(created_at) ORDER BY day ASC"
        );
        $revenue = $this->fillRevenueDays($revenueRows);
        $unreadMessages = (int) (Database::fetchOne("SELECT COUNT(*) AS total FROM contact_messages WHERE status = 'new'")['total'] ?? 0);
        render('admin/dashboard', compact('user', 'stats', 'customers', 'lowStock', 'recent', 'statusCounts', 'revenue', 'unreadMessages'));
    }

    public function bookings(): void
    {
        $user = Auth::requireRole('admin');
        $status = (string) ($_GET['status'] ?? 'all');
        $search = trim((string) ($_GET['search'] ?? ''));
        $allowed = ['all', 'pending', 'confirmed', 'packed', 'out_for_delivery', 'delivered', 'cancelled'];
        if (!in_array($status, $allowed, true)) $status = 'all';
        $where = ['1 = 1'];
        $params = [];
        if ($status !== 'all') {
            $where[] = 'b.status = ?';
            $params[] = $status;
        }
        if ($search !== '') {
            $where[] = '(b.booking_ref LIKE ? OR u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
            for ($i = 0; $i < 4; $i++) $params[] = '%' . $search . '%';
        }
        $bookings = Database::fetchAll(
            'SELECT b.*, u.name AS customer_name, u.email AS customer_email, u.phone AS customer_phone, i.cylinder_type
             FROM bookings b JOIN users u ON u.id = b.user_id JOIN inventory i ON i.id = b.inventory_id
             WHERE ' . implode(' AND ', $where) . ' ORDER BY b.created_at DESC LIMIT 300',
            $params
        );
        render('admin/bookings', compact('user', 'bookings', 'status', 'search'));
    }

    public function bookingDetails(): void
    {
        $user = Auth::requireRole('admin');
        $booking = $this->findBooking((int) ($_GET['id'] ?? 0));
        if (!$booking) {
            http_response_code(404);
            render('errors/404');
            return;
        }
        $history = bookingHistory((int) $booking['id']);
        render('admin/booking_details', compact('user', 'booking', 'history'));
    }

    public function updateStatus(): void
    {
        $admin = Auth::requireRole('admin');
        if (!isPost()) redirect('admin-bookings');
        verifyCsrf();
        $bookingId = (int) ($_POST['booking_id'] ?? 0);
        $newStatus = (string) ($_POST['status'] ?? '');
        $paymentStatus = (string) ($_POST['payment_status'] ?? 'pending');
        $note = trim((string) ($_POST['admin_note'] ?? ''));
        $statuses = ['pending', 'confirmed', 'packed', 'out_for_delivery', 'delivered', 'cancelled'];
        $payments = ['pending', 'paid', 'failed', 'refunded'];
        if (!in_array($newStatus, $statuses, true) || !in_array($paymentStatus, $payments, true)) {
            flash('danger', 'Select a valid booking and payment status.');
            redirect('admin-booking-details', ['id' => $bookingId]);
        }

        $pdo = Database::connection();
        try {
            $pdo->beginTransaction();
            $booking = Database::fetchOne('SELECT * FROM bookings WHERE id = ? FOR UPDATE', [$bookingId]);
            if (!$booking) throw new DomainException('Booking not found.');
            $oldStatus = $booking['status'];
            $transitions = [
                'pending' => ['confirmed', 'cancelled'],
                'confirmed' => ['packed', 'cancelled'],
                'packed' => ['out_for_delivery', 'cancelled'],
                'out_for_delivery' => ['delivered', 'cancelled'],
                'delivered' => [],
                'cancelled' => [],
            ];
            if ($newStatus !== $oldStatus && !in_array($newStatus, $transitions[$oldStatus] ?? [], true)) {
                throw new DomainException('That status change is not allowed. Follow the delivery workflow order.');
            }
            if ($newStatus === 'cancelled' && $oldStatus !== 'cancelled') {
                Database::query('UPDATE inventory SET stock_quantity = stock_quantity + ? WHERE id = ?', [$booking['quantity'], $booking['inventory_id']]);
            }
            if ($newStatus === 'delivered' && $booking['payment_method'] === 'cod' && $paymentStatus === 'pending') {
                $paymentStatus = 'paid';
            }
            Database::query(
                'UPDATE bookings SET status = ?, payment_status = ?, admin_note = ? WHERE id = ?',
                [$newStatus, $paymentStatus, $note !== '' ? $note : null, $bookingId]
            );
            $historyNote = $note !== '' ? $note : 'Status changed from ' . statusLabel($oldStatus) . ' to ' . statusLabel($newStatus);
            Database::insert(
                'INSERT INTO booking_history (booking_id, status, note, changed_by) VALUES (?, ?, ?, ?)',
                [$bookingId, $newStatus, $historyNote, $admin['id']]
            );
            notifyUser(
                (int) $booking['user_id'],
                'Booking ' . $booking['booking_ref'] . ' updated',
                'Status: ' . statusLabel($newStatus) . '. Payment: ' . statusLabel($paymentStatus) . '.',
                $newStatus === 'cancelled' ? 'warning' : 'info'
            );
            $pdo->commit();
            logActivity('booking_update', 'Booking ' . $booking['booking_ref'] . ' changed to ' . $newStatus, (int) $admin['id']);
            flash('success', 'Booking and payment status updated. The customer can see the change live.');
        } catch (DomainException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('danger', $exception->getMessage());
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
        redirect('admin-booking-details', ['id' => $bookingId]);
    }

    public function users(): void
    {
        $user = Auth::requireRole('admin');
        $search = trim((string) ($_GET['search'] ?? ''));
        $role = (string) ($_GET['role'] ?? 'all');
        if (!in_array($role, ['all', 'customer', 'admin'], true)) $role = 'all';
        $where = ['1 = 1'];
        $params = [];
        if ($role !== 'all') {
            $where[] = 'u.role = ?';
            $params[] = $role;
        }
        if ($search !== '') {
            $where[] = '(u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
            for ($i = 0; $i < 3; $i++) $params[] = '%' . $search . '%';
        }
        $users = Database::fetchAll(
            'SELECT u.*, COUNT(b.id) AS booking_count, COALESCE(SUM(b.total_amount),0) AS total_spent
             FROM users u LEFT JOIN bookings b ON b.user_id = u.id
             WHERE ' . implode(' AND ', $where) . '
             GROUP BY u.id ORDER BY u.created_at DESC LIMIT 300',
            $params
        );
        render('admin/users', compact('user', 'users', 'search', 'role'));
    }

    public function userDetails(): void
    {
        $admin = Auth::requireRole('admin');
        $customer = Database::fetchOne('SELECT * FROM users WHERE id = ?', [(int) ($_GET['id'] ?? 0)]);
        if (!$customer) {
            http_response_code(404);
            render('errors/404');
            return;
        }
        $bookings = Database::fetchAll(
            'SELECT b.*, i.cylinder_type FROM bookings b JOIN inventory i ON i.id = b.inventory_id
             WHERE b.user_id = ? ORDER BY b.created_at DESC LIMIT 100',
            [$customer['id']]
        );
        render('admin/user_details', ['user' => $admin, 'customer' => $customer, 'bookings' => $bookings]);
    }

    public function toggleUser(): void
    {
        $admin = Auth::requireRole('admin');
        if (!isPost()) redirect('admin-users');
        verifyCsrf();
        $id = (int) ($_POST['user_id'] ?? 0);
        $status = (string) ($_POST['status'] ?? '');
        if ($id === (int) $admin['id']) {
            flash('danger', 'You cannot block your own administrator account.');
            redirect('admin-users');
        }
        if (!in_array($status, ['active', 'blocked'], true)) {
            flash('danger', 'Invalid account status.');
            redirect('admin-users');
        }
        $target = Database::fetchOne('SELECT * FROM users WHERE id = ?', [$id]);
        if (!$target || $target['role'] === 'admin') {
            flash('danger', 'Only customer accounts can be blocked from this screen.');
            redirect('admin-users');
        }
        Database::query('UPDATE users SET status = ? WHERE id = ?', [$status, $id]);
        logActivity('user_status', 'Customer ' . $target['email'] . ' marked ' . $status, (int) $admin['id']);
        flash('success', 'Customer account ' . $status . ' successfully.');
        redirect('admin-users');
    }

    public function inventory(): void
    {
        $user = Auth::requireRole('admin');
        $inventory = Database::fetchAll('SELECT * FROM inventory ORDER BY created_at ASC');
        render('admin/inventory', compact('user', 'inventory'));
    }

    public function saveInventory(): void
    {
        $admin = Auth::requireRole('admin');
        if (!isPost()) redirect('admin-inventory');
        verifyCsrf();
        $id = (int) ($_POST['inventory_id'] ?? 0);
        $type = trim((string) ($_POST['cylinder_type'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_FLOAT);
        $stock = filter_var($_POST['stock_quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $reorder = filter_var($_POST['reorder_level'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
        $active = isset($_POST['is_active']) ? 1 : 0;

        if (strlen($type) < 2 || strlen($description) < 3 || $price === false || $price < 0 || $stock === false || $reorder === false) {
            flash('danger', 'Enter a valid cylinder name, description, price, stock, and reorder level.');
            redirect('admin-inventory');
        }
        try {
            if ($id > 0) {
                Database::query(
                    'UPDATE inventory SET cylinder_type = ?, description = ?, price = ?, stock_quantity = ?, reorder_level = ?, is_active = ? WHERE id = ?',
                    [$type, $description, $price, $stock, $reorder, $active, $id]
                );
                $action = 'updated';
            } else {
                Database::insert(
                    'INSERT INTO inventory (cylinder_type, description, price, stock_quantity, reorder_level, is_active) VALUES (?, ?, ?, ?, ?, ?)',
                    [$type, $description, $price, $stock, $reorder, $active]
                );
                $action = 'added';
            }
            logActivity('inventory_update', 'Cylinder ' . $type . ' ' . $action, (int) $admin['id']);
            flash('success', 'Cylinder inventory ' . $action . ' successfully.');
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23000') {
                flash('danger', 'That cylinder type already exists.');
            } else {
                throw $exception;
            }
        }
        redirect('admin-inventory');
    }

    public function messages(): void
    {
        $user = Auth::requireRole('admin');
        $selectedId = (int) ($_GET['id'] ?? 0);
        $messages = Database::fetchAll('SELECT * FROM contact_messages ORDER BY created_at DESC LIMIT 200');
        $selected = $selectedId ? Database::fetchOne('SELECT * FROM contact_messages WHERE id = ?', [$selectedId]) : null;
        if ($selected && $selected['status'] === 'new') {
            Database::query("UPDATE contact_messages SET status = 'read' WHERE id = ?", [$selectedId]);
            $selected['status'] = 'read';
        }
        render('admin/messages', compact('user', 'messages', 'selected'));
    }

    public function updateMessage(): void
    {
        $admin = Auth::requireRole('admin');
        if (!isPost()) redirect('admin-messages');
        verifyCsrf();
        $id = (int) ($_POST['message_id'] ?? 0);
        $status = (string) ($_POST['status'] ?? 'read');
        if (!in_array($status, ['new', 'read', 'replied'], true)) {
            flash('danger', 'Invalid message status.');
        } else {
            Database::query('UPDATE contact_messages SET status = ? WHERE id = ?', [$status, $id]);
            logActivity('message_update', 'Contact message #' . $id . ' marked ' . $status, (int) $admin['id']);
            flash('success', 'Message status updated.');
        }
        redirect('admin-messages', ['id' => $id]);
    }

    public function reports(): void
    {
        $user = Auth::requireRole('admin');
        $from = (string) ($_GET['from'] ?? date('Y-m-01'));
        $to = (string) ($_GET['to'] ?? date('Y-m-d'));
        if (!$this->validDate($from) || !$this->validDate($to) || $from > $to) {
            $from = date('Y-m-01');
            $to = date('Y-m-d');
        }
        $params = [$from . ' 00:00:00', $to . ' 23:59:59'];
        $summary = Database::fetchOne(
            "SELECT COUNT(*) AS bookings, COALESCE(SUM(total_amount),0) AS order_value,
                    COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN total_amount ELSE 0 END),0) AS collected,
                    COALESCE(SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END),0) AS delivered
             FROM bookings WHERE created_at BETWEEN ? AND ?",
            $params
        );
        $byStatus = Database::fetchAll(
            'SELECT status, COUNT(*) AS total, COALESCE(SUM(total_amount),0) AS value FROM bookings
             WHERE created_at BETWEEN ? AND ? GROUP BY status ORDER BY status',
            $params
        );
        $byProduct = Database::fetchAll(
            'SELECT i.cylinder_type, COUNT(b.id) AS bookings, COALESCE(SUM(b.quantity),0) AS cylinders,
                    COALESCE(SUM(b.total_amount),0) AS value FROM bookings b JOIN inventory i ON i.id = b.inventory_id
             WHERE b.created_at BETWEEN ? AND ? GROUP BY i.id ORDER BY value DESC',
            $params
        );
        $logs = Database::fetchAll(
            'SELECT a.*, u.name AS user_name FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id
             ORDER BY a.created_at DESC LIMIT 30'
        );
        render('admin/reports', compact('user', 'from', 'to', 'summary', 'byStatus', 'byProduct', 'logs'));
    }

    public function exportBookings(): void
    {
        $admin = Auth::requireRole('admin');
        $from = (string) ($_GET['from'] ?? date('Y-m-01'));
        $to = (string) ($_GET['to'] ?? date('Y-m-d'));
        if (!$this->validDate($from) || !$this->validDate($to) || $from > $to) {
            $from = date('Y-m-01');
            $to = date('Y-m-d');
        }
        $rows = Database::fetchAll(
            'SELECT b.booking_ref, b.created_at, u.name, u.email, u.phone, i.cylinder_type, b.quantity,
                    b.total_amount, b.payment_method, b.payment_status, b.status, b.preferred_date, b.delivery_slot
             FROM bookings b JOIN users u ON u.id = b.user_id JOIN inventory i ON i.id = b.inventory_id
             WHERE b.created_at BETWEEN ? AND ? ORDER BY b.created_at DESC',
            [$from . ' 00:00:00', $to . ' 23:59:59']
        );
        logActivity('report_export', 'Booking CSV exported for ' . $from . ' to ' . $to, (int) $admin['id']);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="gasconnect-bookings-' . $from . '-to-' . $to . '.csv"');
        $output = fopen('php://output', 'w');
        fputcsv($output, ['Reference', 'Created at', 'Customer', 'Email', 'Phone', 'Cylinder', 'Quantity', 'Total (INR)', 'Payment method', 'Payment status', 'Booking status', 'Preferred date', 'Delivery slot'], ',', '"', '');
        foreach ($rows as $row) {
            $values = array_values($row);
            // Prevent spreadsheet formula execution when CSV is opened in Excel.
            foreach ($values as $index => $value) {
                if (is_string($value) && preg_match('/^\s*[=+\-@]/', $value)) {
                    $values[$index] = "'" . $value;
                }
            }
            fputcsv($output, $values, ',', '"', '');
        }
        fclose($output);
        exit;
    }

    public function settings(): void
    {
        $user = Auth::requireRole('admin');
        if (isPost()) {
            verifyCsrf();
            $values = [
                'site_name' => trim((string) ($_POST['site_name'] ?? '')),
                'support_email' => strtolower(trim((string) ($_POST['support_email'] ?? ''))),
                'support_phone' => trim((string) ($_POST['support_phone'] ?? '')),
                'delivery_fee' => trim((string) ($_POST['delivery_fee'] ?? '0')),
                'address' => trim((string) ($_POST['address'] ?? '')),
                'announcement' => trim((string) ($_POST['announcement'] ?? '')),
            ];
            if ($values['site_name'] === '' || !filter_var($values['support_email'], FILTER_VALIDATE_EMAIL) || !is_numeric($values['delivery_fee']) || (float) $values['delivery_fee'] < 0) {
                flash('danger', 'Enter a site name, valid support email, and a non-negative delivery fee.');
            } else {
                foreach ($values as $key => $value) {
                    Database::query(
                        'INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
                        [$key, $value]
                    );
                }
                logActivity('settings_update', 'Application settings updated', (int) $user['id']);
                flash('success', 'Settings saved successfully.');
                redirect('admin-settings');
            }
        }
        $settings = [];
        foreach (Database::fetchAll('SELECT setting_key, setting_value FROM settings') as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        render('admin/settings', compact('user', 'settings'));
    }

    public function liveApi(): void
    {
        $admin = Auth::user();
        if (!$admin || $admin['role'] !== 'admin') jsonResponse(['success' => false, 'message' => 'Administrator authentication required'], 401);
        $stats = Database::fetchOne(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END),0) AS pending,
                    COALESCE(SUM(CASE WHEN status IN ('confirmed','packed','out_for_delivery') THEN 1 ELSE 0 END),0) AS active,
                    COALESCE(SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END),0) AS delivered,
                    COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN total_amount ELSE 0 END),0) AS revenue
             FROM bookings"
        );
        $recent = Database::fetchAll(
            'SELECT b.id, b.booking_ref, b.status, b.total_amount, b.created_at, u.name AS customer_name, i.cylinder_type
             FROM bookings b JOIN users u ON u.id = b.user_id JOIN inventory i ON i.id = b.inventory_id
             ORDER BY b.created_at DESC LIMIT 8'
        );
        jsonResponse([
            'success' => true,
            'stats' => $stats,
            'recent' => $recent,
            'unread_messages' => (int) (Database::fetchOne("SELECT COUNT(*) AS total FROM contact_messages WHERE status = 'new'")['total'] ?? 0),
            'server_time' => date('d M Y, h:i:s A'),
        ]);
    }

    private function findBooking(int $id): ?array
    {
        if ($id < 1) return null;
        return Database::fetchOne(
            'SELECT b.*, u.name AS customer_name, u.email AS customer_email, u.phone AS customer_phone,
                    u.address AS customer_address, i.cylinder_type, i.description AS cylinder_description, i.price AS unit_price
             FROM bookings b JOIN users u ON u.id = b.user_id JOIN inventory i ON i.id = b.inventory_id
             WHERE b.id = ? LIMIT 1',
            [$id]
        );
    }

    private function fillRevenueDays(array $rows): array
    {
        $indexed = [];
        foreach ($rows as $row) $indexed[$row['day']] = $row;
        $result = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime('-' . $i . ' days'));
            $result[] = $indexed[$day] ?? ['day' => $day, 'bookings' => 0, 'revenue' => 0];
        }
        return $result;
    }

    private function validDate(string $date): bool
    {
        $parsed = DateTime::createFromFormat('!Y-m-d', $date);
        return $parsed && $parsed->format('Y-m-d') === $date;
    }
}
