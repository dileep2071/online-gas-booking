<?php
declare(strict_types=1);

final class BookingController
{
    public function dashboard(): void
    {
        $user = Auth::requireRole('customer');
        $stats = Database::fetchOne(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(CASE WHEN status IN ('pending','confirmed','packed','out_for_delivery') THEN 1 ELSE 0 END),0) AS active,
                    COALESCE(SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END),0) AS delivered,
                    COALESCE(SUM(CASE WHEN status = 'delivered' THEN total_amount ELSE 0 END),0) AS spent
             FROM bookings WHERE user_id = ?",
            [$user['id']]
        );
        $bookings = $this->customerBookings((int) $user['id'], 5);
        $notifications = Database::fetchAll(
            'SELECT * FROM notifications WHERE user_id = ? ORDER BY is_read ASC, created_at DESC LIMIT 5',
            [$user['id']]
        );
        render('user/dashboard', compact('user', 'stats', 'bookings', 'notifications'));
    }

    public function index(): void
    {
        $user = Auth::requireRole('customer');
        $status = (string) ($_GET['status'] ?? 'all');
        $search = trim((string) ($_GET['search'] ?? ''));
        $allowedStatuses = ['all', 'pending', 'confirmed', 'packed', 'out_for_delivery', 'delivered', 'cancelled'];
        if (!in_array($status, $allowedStatuses, true)) $status = 'all';

        $where = ['b.user_id = ?'];
        $params = [$user['id']];
        if ($status !== 'all') {
            $where[] = 'b.status = ?';
            $params[] = $status;
        }
        if ($search !== '') {
            $where[] = '(b.booking_ref LIKE ? OR i.cylinder_type LIKE ?)';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }
        $bookings = Database::fetchAll(
            'SELECT b.*, i.cylinder_type FROM bookings b JOIN inventory i ON i.id = b.inventory_id
             WHERE ' . implode(' AND ', $where) . ' ORDER BY b.created_at DESC LIMIT 200',
            $params
        );
        render('user/bookings', compact('user', 'bookings', 'status', 'search'));
    }

    public function create(): void
    {
        $user = Auth::requireRole('customer');
        $inventory = $this->availableInventory();
        $old = [
            'inventory_id' => '', 'quantity' => 1, 'delivery_address' => $user['address'],
            'city' => $user['city'], 'state' => $user['state'], 'pincode' => $user['pincode'],
            'preferred_date' => date('Y-m-d', strtotime('+1 day')),
            'delivery_slot' => '09:00 AM - 12:00 PM', 'payment_method' => 'cod',
        ];
        render('user/create_booking', ['user' => $user, 'inventory' => $inventory, 'old' => $old, 'errors' => []]);
    }

    public function store(): void
    {
        $user = Auth::requireRole('customer');
        if (!isPost()) redirect('create-booking');
        verifyCsrf();

        $old = [
            'inventory_id' => (string) ($_POST['inventory_id'] ?? ''),
            'quantity' => (string) ($_POST['quantity'] ?? '1'),
            'delivery_address' => trim((string) ($_POST['delivery_address'] ?? '')),
            'city' => trim((string) ($_POST['city'] ?? '')),
            'state' => trim((string) ($_POST['state'] ?? '')),
            'pincode' => trim((string) ($_POST['pincode'] ?? '')),
            'preferred_date' => trim((string) ($_POST['preferred_date'] ?? '')),
            'delivery_slot' => trim((string) ($_POST['delivery_slot'] ?? '')),
            'payment_method' => trim((string) ($_POST['payment_method'] ?? 'cod')),
        ];
        $errors = $this->validateBooking($old);
        $inventory = $this->availableInventory();

        if (!$errors) {
            $pdo = Database::connection();
            try {
                $pdo->beginTransaction();
                $item = Database::fetchOne('SELECT * FROM inventory WHERE id = ? AND is_active = 1 FOR UPDATE', [(int) $old['inventory_id']]);
                $quantity = (int) $old['quantity'];
                if (!$item) {
                    throw new DomainException('Please select an available cylinder type.');
                }
                if ((int) $item['stock_quantity'] < $quantity) {
                    throw new DomainException('Only ' . $item['stock_quantity'] . ' cylinders are currently available for this type.');
                }

                $deliveryFee = (float) setting('delivery_fee', '0');
                $total = ((float) $item['price'] * $quantity) + $deliveryFee;
                $paymentStatus = $old['payment_method'] === 'demo_online' ? 'paid' : 'pending';
                $reference = $this->uniqueReference();

                $bookingId = Database::insert(
                    'INSERT INTO bookings
                    (booking_ref, user_id, inventory_id, quantity, delivery_fee, total_amount, delivery_address,
                     city, state, pincode, preferred_date, delivery_slot, payment_method, payment_status, status)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pending")',
                    [
                        $reference, $user['id'], $item['id'], $quantity, $deliveryFee, $total,
                        $old['delivery_address'], $old['city'], $old['state'], $old['pincode'],
                        $old['preferred_date'], $old['delivery_slot'], $old['payment_method'], $paymentStatus,
                    ]
                );
                Database::query('UPDATE inventory SET stock_quantity = stock_quantity - ? WHERE id = ?', [$quantity, $item['id']]);
                Database::insert(
                    'INSERT INTO booking_history (booking_id, status, note, changed_by) VALUES (?, "pending", ?, ?)',
                    [$bookingId, $old['payment_method'] === 'demo_online' ? 'Booking placed with simulated online payment' : 'Booking placed with cash on delivery', $user['id']]
                );
                notifyUser((int) $user['id'], 'Booking ' . $reference . ' received', 'Your cylinder booking is pending confirmation by the distributor.', 'success');
                $pdo->commit();
                logActivity('booking_create', 'Booking ' . $reference . ' created', (int) $user['id']);
                flash('success', 'Booking ' . $reference . ' was created successfully.');
                redirect('booking-details', ['id' => $bookingId]);
            } catch (DomainException $exception) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                $errors[] = $exception->getMessage();
            } catch (Throwable $exception) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                throw $exception;
            }
        }

        render('user/create_booking', compact('user', 'inventory', 'old', 'errors'));
    }

    public function show(): void
    {
        $user = Auth::requireRole('customer');
        $booking = $this->findBooking((int) ($_GET['id'] ?? 0));
        if (!$booking) {
            http_response_code(404);
            render('errors/404');
            return;
        }
        if ((int) $booking['user_id'] !== (int) $user['id']) {
            http_response_code(403);
            render('errors/403');
            return;
        }
        $history = bookingHistory((int) $booking['id']);
        render('user/booking_details', compact('user', 'booking', 'history'));
    }

    public function cancel(): void
    {
        $user = Auth::requireRole('customer');
        if (!isPost()) redirect('bookings');
        verifyCsrf();
        $bookingId = (int) ($_POST['booking_id'] ?? 0);
        $pdo = Database::connection();

        try {
            $pdo->beginTransaction();
            $booking = Database::fetchOne('SELECT * FROM bookings WHERE id = ? AND user_id = ? FOR UPDATE', [$bookingId, $user['id']]);
            if (!$booking) throw new DomainException('Booking not found.');
            if (!in_array($booking['status'], ['pending', 'confirmed'], true)) {
                throw new DomainException('Only pending or confirmed bookings can be cancelled online.');
            }

            $paymentStatus = $booking['payment_status'] === 'paid' ? 'refunded' : $booking['payment_status'];
            Database::query('UPDATE bookings SET status = "cancelled", payment_status = ? WHERE id = ?', [$paymentStatus, $bookingId]);
            Database::query('UPDATE inventory SET stock_quantity = stock_quantity + ? WHERE id = ?', [$booking['quantity'], $booking['inventory_id']]);
            Database::insert(
                'INSERT INTO booking_history (booking_id, status, note, changed_by) VALUES (?, "cancelled", ?, ?)',
                [$bookingId, 'Cancelled by customer; cylinder stock returned', $user['id']]
            );
            notifyUser((int) $user['id'], 'Booking cancelled', 'Booking ' . $booking['booking_ref'] . ' was cancelled. Any demo payment is marked as refunded.', 'warning');
            $pdo->commit();
            logActivity('booking_cancel', 'Booking ' . $booking['booking_ref'] . ' cancelled', (int) $user['id']);
            flash('success', 'The booking was cancelled and the reserved stock was returned.');
        } catch (DomainException $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('danger', $exception->getMessage());
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $exception;
        }
        redirect('booking-details', ['id' => $bookingId]);
    }

    public function invoice(): void
    {
        $user = Auth::requireLogin();
        $booking = $this->findBooking((int) ($_GET['id'] ?? 0));
        if (!$booking || ($user['role'] !== 'admin' && (int) $booking['user_id'] !== (int) $user['id'])) {
            http_response_code(404);
            render('errors/404');
            return;
        }
        render('user/invoice', compact('user', 'booking'));
    }

    public function statusApi(): void
    {
        $user = Auth::user();
        $bookingId = (int) ($_GET['id'] ?? 0);
        $tracked = array_map('intval', $_SESSION['public_tracking'] ?? []);
        $publicAllowed = in_array($bookingId, $tracked, true);
        if (!$user && !$publicAllowed) {
            jsonResponse(['success' => false, 'message' => 'Authentication or verified tracking session required'], 401);
        }
        $booking = $this->findBooking($bookingId);
        $ownerAllowed = $booking && $user && ($user['role'] === 'admin' || (int) $booking['user_id'] === (int) $user['id']);
        if (!$booking || (!$ownerAllowed && !$publicAllowed)) {
            jsonResponse(['success' => false, 'message' => 'Booking not found'], 404);
        }
        $history = array_map(static fn(array $row): array => [
            'status' => $row['status'],
            'label' => statusLabel($row['status']),
            'note' => $row['note'],
            'date' => formatDate($row['created_at'], 'd M Y, h:i A'),
        ], bookingHistory((int) $booking['id']));

        jsonResponse([
            'success' => true,
            'booking' => [
                'reference' => $booking['booking_ref'],
                'status' => $booking['status'],
                'status_label' => statusLabel($booking['status']),
                'status_class' => statusClass($booking['status']),
                'payment_status' => $booking['payment_status'],
                'payment_label' => statusLabel($booking['payment_status']),
                'updated_at' => formatDate($booking['updated_at'], 'd M Y, h:i A'),
            ],
            'history' => $history,
        ]);
    }

    private function availableInventory(): array
    {
        return Database::fetchAll('SELECT * FROM inventory WHERE is_active = 1 AND stock_quantity > 0 ORDER BY price ASC');
    }

    private function customerBookings(int $userId, int $limit): array
    {
        return Database::fetchAll(
            'SELECT b.*, i.cylinder_type FROM bookings b JOIN inventory i ON i.id = b.inventory_id
             WHERE b.user_id = ? ORDER BY b.created_at DESC LIMIT ' . max(1, $limit),
            [$userId]
        );
    }

    private function findBooking(int $id): ?array
    {
        if ($id < 1) return null;
        return Database::fetchOne(
            'SELECT b.*, u.name AS customer_name, u.email AS customer_email, u.phone AS customer_phone,
                    i.cylinder_type, i.description AS cylinder_description, i.price AS unit_price
             FROM bookings b JOIN users u ON u.id = b.user_id JOIN inventory i ON i.id = b.inventory_id
             WHERE b.id = ? LIMIT 1',
            [$id]
        );
    }

    private function uniqueReference(): string
    {
        do {
            $reference = generateBookingRef();
        } while (Database::fetchOne('SELECT id FROM bookings WHERE booking_ref = ?', [$reference]));
        return $reference;
    }

    private function validateBooking(array $input): array
    {
        $errors = [];
        $quantity = filter_var($input['quantity'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10]]);
        if ($quantity === false) $errors[] = 'Quantity must be between 1 and 10.';
        if (!preg_match('/^[1-9][0-9]*$/', $input['inventory_id'])) $errors[] = 'Select a cylinder type.';
        if (strlen($input['delivery_address']) < 10) $errors[] = 'Enter a complete delivery address (at least 10 characters).';
        if ($input['city'] === '' || $input['state'] === '') $errors[] = 'City and state are required.';
        if (!validatePincode($input['pincode'])) $errors[] = 'Enter a valid 6-digit PIN code.';

        $date = DateTime::createFromFormat('!Y-m-d', $input['preferred_date']);
        if (!$date || $date->format('Y-m-d') !== $input['preferred_date']) {
            $errors[] = 'Choose a valid preferred delivery date.';
        } elseif ($input['preferred_date'] < date('Y-m-d') || $input['preferred_date'] > date('Y-m-d', strtotime('+30 days'))) {
            $errors[] = 'Delivery date must be between today and the next 30 days.';
        }

        $slots = ['09:00 AM - 12:00 PM', '12:00 PM - 03:00 PM', '02:00 PM - 06:00 PM'];
        if (!in_array($input['delivery_slot'], $slots, true)) $errors[] = 'Select a valid delivery slot.';
        if (!in_array($input['payment_method'], ['cod', 'demo_online'], true)) $errors[] = 'Select a valid payment option.';
        return $errors;
    }
}
