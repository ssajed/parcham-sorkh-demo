<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_app-bootstrap.php';
Auth::requireRole('admin');

$pdo = Database::connection();
$users = $pdo->query(
    "SELECT id, mobile, first_name, last_name, account_status, created_at
     FROM users
     WHERE account_status = 'pending'
     ORDER BY created_at ASC"
)->fetchAll();

$drivers = $pdo->query(
    "SELECT d.id, d.status, d.submitted_at, u.first_name, u.last_name, u.mobile,
            v.manufacturer, v.model, v.color, v.plate_part_1, v.plate_part_2,
            v.plate_part_3, v.plate_region, v.seat_capacity
     FROM driver_verifications d
     JOIN users u ON u.id = d.user_id
     JOIN user_vehicles v ON v.id = d.vehicle_id
     WHERE d.status = 'pending'
     ORDER BY d.submitted_at ASC"
)->fetchAll();

$csrf = Csrf::token();
$flash = $_SESSION['action_flash'] ?? null;
unset($_SESSION['action_flash']);

$pageTitle = 'بررسی حساب‌ها و خودروها';
$currentPage = 'reviews';
$adminName = (string) (Database::connection()->query(
    'SELECT first_name FROM users WHERE id = ' . (int) Auth::id()
)->fetchColumn() ?: 'مدیر سامانه');
$contentFile = 'reviews-content.php';

require __DIR__ . '/layout.php';
