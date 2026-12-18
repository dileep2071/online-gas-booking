<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function render(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require APP_PATH . '/Views/' . $view . '.php';
}

function url(string $route = 'home', array $params = []): string
{
    $query = array_merge(['r' => $route], $params);
    return 'index.php?' . http_build_query($query);
}

function asset(string $path): string
{
    return 'assets/' . ltrim($path, '/');
}

function redirect(string $route = 'home', array $params = []): never
{
    header('Location: ' . url($route, $params));
    exit;
}

function isPost(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function flash(string $type, string $message): void
{
    $_SESSION['flashes'][] = ['type' => $type, 'message' => $message];
}

function flashes(): array
{
    $items = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return $items;
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(bool $ajax = false): void
{
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $valid = is_string($token) && hash_equals(csrfToken(), $token);
    if ($valid) {
        return;
    }

    if ($ajax) {
        jsonResponse(['success' => false, 'message' => 'Your session expired. Refresh and try again.'], 419);
    }
    http_response_code(419);
    exit('Your session expired. Please go back, refresh the page, and try again.');
}

function jsonResponse(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function money(mixed $amount): string
{
    return '₹' . number_format((float) $amount, 2);
}

function formatDate(?string $date, string $format = 'd M Y'): string
{
    if (!$date) {
        return '—';
    }
    $timestamp = strtotime($date);
    return $timestamp ? date($format, $timestamp) : e($date);
}

function statusClass(string $status): string
{
    return match ($status) {
        'delivered', 'paid', 'active', 'read', 'replied' => 'success',
        'confirmed', 'packed', 'processing' => 'info',
        'out_for_delivery', 'pending', 'new' => 'warning',
        'cancelled', 'failed', 'blocked' => 'danger',
        'refunded' => 'secondary',
        default => 'neutral',
    };
}

function statusLabel(string $status): string
{
    return ucwords(str_replace('_', ' ', $status));
}

function generateBookingRef(): string
{
    return 'GC' . date('ymd') . strtoupper(bin2hex(random_bytes(4)));
}

function logActivity(string $action, string $description, ?int $userId = null): void
{
    try {
        Database::insert(
            'INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)',
            [$userId ?? ($_SESSION['user_id'] ?? null), $action, $description, $_SERVER['REMOTE_ADDR'] ?? 'local']
        );
    } catch (Throwable $exception) {
        error_log('Activity log failed: ' . $exception->getMessage());
    }
}

function notifyUser(int $userId, string $title, string $message, string $type = 'info'): void
{
    Database::insert(
        'INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)',
        [$userId, $title, $message, $type]
    );
}

function setting(string $key, string $default = ''): string
{
    static $settings = null;
    if ($settings === null) {
        try {
            $rows = Database::fetchAll('SELECT setting_key, setting_value FROM settings');
            $settings = array_column($rows, 'setting_value', 'setting_key');
        } catch (Throwable $exception) {
            $settings = [];
        }
    }
    return (string) ($settings[$key] ?? $default);
}

function bookingByRef(string $reference, string $identity): ?array
{
    return Database::fetchOne(
        "SELECT b.*, u.name AS customer_name, u.email AS customer_email, u.phone AS customer_phone,
                i.cylinder_type, i.description AS cylinder_description
         FROM bookings b
         JOIN users u ON u.id = b.user_id
         JOIN inventory i ON i.id = b.inventory_id
         WHERE b.booking_ref = ? AND (u.email = ? OR u.phone = ?) LIMIT 1",
        [$reference, $identity, $identity]
    );
}

function bookingHistory(int $bookingId): array
{
    return Database::fetchAll(
        'SELECT h.*, u.name AS changed_by_name FROM booking_history h
         LEFT JOIN users u ON u.id = h.changed_by
         WHERE h.booking_id = ? ORDER BY h.created_at ASC, h.id ASC',
        [$bookingId]
    );
}

function uploadAvatar(array $file, int $userId): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'] ?? '')) {
        throw new RuntimeException('The profile photo could not be uploaded.');
    }
    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        throw new RuntimeException('Profile photo must be smaller than 2 MB.');
    }

    $mime = mime_content_type($file['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extensions[$mime])) {
        throw new RuntimeException('Use a JPG, PNG, or WebP image for your profile photo.');
    }

    $directory = STORAGE_PATH . '/uploads/avatars';
    if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
        throw new RuntimeException('The avatar storage folder is not writable.');
    }
    $filename = 'user-' . $userId . '-' . bin2hex(random_bytes(8)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($file['tmp_name'], $directory . '/' . $filename)) {
        throw new RuntimeException('The profile photo could not be saved.');
    }
    return $filename;
}

function avatarUrl(?string $filename): string
{
    return $filename ? 'media.php?type=avatars&file=' . rawurlencode($filename) : '';
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $first = substr($parts[0] ?? 'U', 0, 1);
    $last = substr($parts[1] ?? '', 0, 1);
    return strtoupper($first . $last);
}

function validatePincode(string $pincode): bool
{
    return (bool) preg_match('/^[0-9]{6}$/', $pincode);
}
