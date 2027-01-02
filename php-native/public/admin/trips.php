<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/_app-bootstrap.php';
Auth::requireRole('admin');

$pdo = Database::connection();
$from = isset($_GET['from']) && is_string($_GET['from']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['from']) ? $_GET['from'] : '';
$to = isset($_GET['to']) && is_string($_GET['to']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['to']) ? $_GET['to'] : '';
$where = [];
$params = [];
if ($from !== '') { $where[] = 'm.created_at >= ?'; $params[] = $from . ' 00:00:00'; }
if ($to !== '') { $where[] = 'm.created_at <= ?'; $params[] = $to . ' 23:59:59'; }
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$sql = "SELECT m.id movement_id, r.request_code, m.direction, m.origin_label, m.destination_label,
               m.departure_at, m.status movement_status, m.cancelled_by_role, m.cancellation_reason, m.created_at request_created_at,
               requester.first_name requester_first, requester.last_name requester_last, requester.mobile requester_mobile,
               helper.first_name helper_first, helper.last_name helper_last, helper.mobile helper_mobile,
               a.id agreement_id, a.status agreement_status, a.agreed_at, a.started_at, a.completed_at, a.cancelled_at,
               a.requester_payment_status, a.payment_confirmation_status, a.received_amount
        FROM accompaniment_movements m
        JOIN accompaniment_requests r ON r.id=m.request_id
        JOIN users requester ON requester.id=r.requester_id
        LEFT JOIN movement_interests i ON i.movement_id=m.id AND i.status='accepted'
        LEFT JOIN users helper ON helper.id=COALESCE(i.helper_id, (SELECT a2.helper_id FROM accompaniment_agreements a2 WHERE a2.movement_id=m.id ORDER BY a2.id DESC LIMIT 1))
        LEFT JOIN accompaniment_agreements a ON a.movement_id=m.id
        {$whereSql}
        ORDER BY m.created_at DESC, m.id DESC
        LIMIT 500";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tripRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$financeSql = "SELECT
    COUNT(*) completed_count,
    SUM(CASE WHEN requester_payment_status='paid' THEN 1 ELSE 0 END) paid_report_count,
    SUM(CASE WHEN requester_payment_status='not_paid' THEN 1 ELSE 0 END) not_paid_count,
    SUM(CASE WHEN requester_payment_status='paid' AND payment_confirmation_status='confirmed' THEN received_amount ELSE 0 END) confirmed_amount,
    SUM(CASE WHEN requester_payment_status='paid' AND (payment_confirmation_status IS NULL OR payment_confirmation_status='pending') THEN received_amount ELSE 0 END) pending_amount,
    SUM(CASE WHEN requester_payment_status='paid' AND payment_confirmation_status='disputed' THEN received_amount ELSE 0 END) disputed_amount
    FROM accompaniment_agreements WHERE status='completed'";
$finance = $pdo->query($financeSql)->fetch(PDO::FETCH_ASSOC) ?: [];
$pageTitle = 'گزارش سفرها و امور مالی';
$currentPage = 'trips';
$adminName = (string) ($pdo->query('SELECT first_name FROM users WHERE id=' . (int) Auth::id())->fetchColumn() ?: 'مدیر سامانه');
$contentFile = 'trips-content.php';
require __DIR__ . '/layout.php';
