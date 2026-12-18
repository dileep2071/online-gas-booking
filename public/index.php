<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/config.php';
require_once APP_PATH . '/Core/Database.php';
require_once APP_PATH . '/Core/helpers.php';
require_once APP_PATH . '/Core/Auth.php';
require_once APP_PATH . '/Controllers/PageController.php';
require_once APP_PATH . '/Controllers/AuthController.php';
require_once APP_PATH . '/Controllers/BookingController.php';
require_once APP_PATH . '/Controllers/AdminController.php';

error_reporting(E_ALL);
ini_set('display_errors', APP_DEBUG ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', STORAGE_PATH . '/logs/php-error.log');

$route = (string) ($_GET['r'] ?? 'home');
$pages = new PageController();
$auth = new AuthController();
$bookings = new BookingController();
$admin = new AdminController();

try {
    switch ($route) {
        case 'home': $pages->home(); break;
        case 'about': $pages->about(); break;
        case 'services': $pages->services(); break;
        case 'contact': $pages->contact(); break;
        case 'track': $pages->track(); break;

        case 'login': $auth->login(); break;
        case 'register': $auth->register(); break;
        case 'logout': $auth->logout(); break;
        case 'profile': $auth->profile(); break;
        case 'change-password': $auth->changePassword(); break;
        case 'notifications': $auth->notifications(); break;

        case 'dashboard': $bookings->dashboard(); break;
        case 'bookings': $bookings->index(); break;
        case 'create-booking': $bookings->create(); break;
        case 'store-booking': $bookings->store(); break;
        case 'booking-details': $bookings->show(); break;
        case 'cancel-booking': $bookings->cancel(); break;
        case 'invoice': $bookings->invoice(); break;
        case 'booking-status-api': $bookings->statusApi(); break;

        case 'admin-dashboard': $admin->dashboard(); break;
        case 'admin-bookings': $admin->bookings(); break;
        case 'admin-booking-details': $admin->bookingDetails(); break;
        case 'admin-booking-update': $admin->updateStatus(); break;
        case 'admin-users': $admin->users(); break;
        case 'admin-user-details': $admin->userDetails(); break;
        case 'admin-user-toggle': $admin->toggleUser(); break;
        case 'admin-inventory': $admin->inventory(); break;
        case 'admin-inventory-save': $admin->saveInventory(); break;
        case 'admin-messages': $admin->messages(); break;
        case 'admin-message-update': $admin->updateMessage(); break;
        case 'admin-reports': $admin->reports(); break;
        case 'admin-export': $admin->exportBookings(); break;
        case 'admin-settings': $admin->settings(); break;
        case 'admin-live-api': $admin->liveApi(); break;

        default:
            http_response_code(404);
            render('errors/404');
            break;
    }
} catch (Throwable $exception) {
    error_log($exception->getMessage() . "\n" . $exception->getTraceAsString());
    http_response_code(500);
    $errorMessage = APP_DEBUG
        ? $exception->getMessage()
        : 'A temporary application error occurred. Please check the server logs or contact the administrator.';
    require APP_PATH . '/Views/errors/500.php';
}
