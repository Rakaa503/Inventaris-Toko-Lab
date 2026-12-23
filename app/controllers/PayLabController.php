<?php

declare(strict_types=1);

final class PayLabController extends Controller
{
    public function index(User $user): void
    {
        try {
            $pdo = Database::getConnection();

                        $pdo->exec(
                "CREATE TABLE IF NOT EXISTS paylab_balances (
                    user_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
                    balance DECIMAL(15,2) NOT NULL DEFAULT 1000000.00,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB"
            );

            $seedStatement = $pdo->prepare(
                "INSERT INTO paylab_balances (user_id, balance)
                 VALUES (:user_id, 1000000.00)
                 ON DUPLICATE KEY UPDATE user_id = user_id"
            );
            $seedStatement->execute(['user_id' => $user->id]);

            $balanceStatement = $pdo->prepare(
                "SELECT balance FROM paylab_balances WHERE user_id = :user_id"
            );
            $balanceStatement->execute(['user_id' => $user->id]);
            $paylabBalance = (float) $balanceStatement->fetchColumn();
$statement = $pdo->prepare(
                'SELECT
                    o.id,
                    o.order_number,
                    o.status AS order_status,
                    o.total,
                    o.created_at,
                    p.payment_method,
                    p.payment_status,
                    p.amount,
                    p.paid_at
                 FROM orders o
                 LEFT JOIN payments p ON p.order_id = o.id
                 WHERE o.user_id = :user_id
                 ORDER BY o.created_at DESC, o.id DESC'
            );

            $statement->execute(['user_id' => $user->id]);
            $orders = $statement->fetchAll(PDO::FETCH_ASSOC);

            $totalPaid = 0.0;
            $pendingCount = 0;
            $paidCount = 0;

            foreach ($orders as $order) {
                if (($order['payment_status'] ?? '') === 'paid') {
                    $totalPaid += (float) ($order['amount'] ?? 0);
                    $paidCount++;
                } elseif (
                    in_array(
                        $order['payment_status'] ?? '',
                        ['pending', 'awaiting_verification'],
                        true
                    )
                ) {
                    $pendingCount++;
                }
            }

            $this->render('user/paylab', [
                'user' => $user,
                'orders' => $orders,
                'totalPaid' => $totalPaid,
                'paylabBalance' => $paylabBalance,
                'pendingCount' => $pendingCount,
                'paidCount' => $paidCount,
            ], 'layouts/public');
        } catch (Throwable $exception) {
            error_log('[PayLabController] ' . $exception->getMessage());
            http_response_code(500);
            echo 'PayLab gagal dimuat.';
        }
    }
}