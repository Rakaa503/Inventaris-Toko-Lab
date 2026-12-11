<?php

declare(strict_types=1);

final class UserDashboardController extends Controller
{
    public function index(User $user): void
    {
        try {
            $pdo = Database::getConnection();

            $availableItems = (int) $pdo->query(
                "SELECT COUNT(*) FROM items
                 WHERE is_available = 1
                   AND quantity > 0
                   AND condition_status = 'baik'"
            )->fetchColumn();

            $totalCategories = (int) $pdo->query(
                'SELECT COUNT(*) FROM categories'
            )->fetchColumn();

            $ordersStatement = $pdo->prepare(
                'SELECT COUNT(*) FROM orders WHERE user_id = :user_id'
            );
            $ordersStatement->execute(['user_id' => $user->id]);
            $totalOrders = (int) $ordersStatement->fetchColumn();

            $paidStatement = $pdo->prepare(
                "SELECT COALESCE(SUM(amount), 0)
                 FROM payments
                 WHERE payment_status = 'paid'
                   AND order_id IN (
                       SELECT id FROM orders WHERE user_id = :user_id
                   )"
            );
            $paidStatement->execute(['user_id' => $user->id]);
            $totalPaid = (float) $paidStatement->fetchColumn();

            $pendingStatement = $pdo->prepare(
                "SELECT COUNT(*)
                 FROM orders
                 WHERE user_id = :user_id AND status = 'pending'"
            );
            $pendingStatement->execute(['user_id' => $user->id]);
            $pendingOrders = (int) $pendingStatement->fetchColumn();

            $recentStatement = $pdo->prepare(
                'SELECT
                    o.id,
                    o.order_number,
                    o.status,
                    o.total,
                    o.created_at,
                    (
                        SELECT p.payment_method
                        FROM payments p
                        WHERE p.order_id = o.id
                        ORDER BY p.id DESC
                        LIMIT 1
                    ) AS payment_method
                 FROM orders o
                 WHERE o.user_id = :user_id
                 ORDER BY o.created_at DESC, o.id DESC
                 LIMIT 5'
            );
            $recentStatement->execute(['user_id' => $user->id]);
            $recentOrders = $recentStatement->fetchAll(PDO::FETCH_ASSOC);

            $this->render('user/dashboard', [
                'user' => $user,
                'availableItems' => $availableItems,
                'totalCategories' => $totalCategories,
                'totalOrders' => $totalOrders,
                'totalPaid' => $totalPaid,
                'pendingOrders' => $pendingOrders,
                'recentOrders' => $recentOrders,
            ]);
        } catch (Throwable $exception) {
            error_log('[UserDashboardController] ' . $exception->getMessage());

            http_response_code(500);
            echo 'Dashboard pengguna gagal dimuat.';
        }
    }
}