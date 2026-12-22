<?php

declare(strict_types=1);

final class AdminOrdersController extends Controller
{
    public function index(User $user): void
    {
        $pdo = Database::getConnection();

        $orders = $pdo->query(
            "SELECT
                o.id,
                o.order_number,
                o.order_type,
                o.status AS order_status,
                o.total,
                o.payment_due_at,
                o.recipient_name,
                o.recipient_phone,
                o.shipping_address,
                o.created_at,
                o.qr_scanned_at,
                u.name AS customer_name,
                u.email AS customer_email,
                p.payment_method,
                p.payment_status,
                p.amount,
                p.paid_at,
                (
                    SELECT COUNT(*)
                    FROM order_items oi
                    WHERE oi.order_id = o.id
                ) AS item_count
            FROM orders o
            INNER JOIN users u ON u.id = o.user_id
            LEFT JOIN payments p ON p.order_id = o.id
            ORDER BY o.created_at DESC
            LIMIT 200"
        )->fetchAll(PDO::FETCH_ASSOC);

        $this->render('admin/orders/index', [
            'user' => $user,
            'orders' => $orders,
        ]);
    }

    public function verify(User $user): void
    {
        if (
            !isset($_POST['_token'])
            || !is_string($_POST['_token'])
            || !Csrf::verify($_POST['_token'])
        ) {
            header('Location: ' . url('admin/orders?result=csrf'), true, 303);
            exit;
        }

        $orderId = filter_var(
            $_POST['order_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$orderId || $orderId < 1) {
            header('Location: ' . url('admin/orders?result=invalid'), true, 303);
            exit;
        }

        $pdo = Database::getConnection();

        try {
            $pdo->beginTransaction();

            $lockOrder = $pdo->prepare(
                'SELECT id, status, payment_due_at
                 FROM orders
                 WHERE id = :id
                 FOR UPDATE'
            );
            $lockOrder->execute(['id' => $orderId]);
            $order = $lockOrder->fetch(PDO::FETCH_ASSOC);

            if (!$order || $order['status'] !== 'pending') {
                throw new DomainException('Order tidak ditemukan atau bukan pending.');
            }

            if (
                empty($order['payment_due_at'])
                || strtotime($order['payment_due_at']) <= time()
            ) {
                throw new DomainException('Batas pembayaran invoice sudah lewat.');
            }

            $lockPayment = $pdo->prepare(
                'SELECT id, payment_status
                 FROM payments
                 WHERE order_id = :order_id
                   AND payment_method = "qris"
                 FOR UPDATE'
            );
            $lockPayment->execute(['order_id' => $orderId]);
            $payment = $lockPayment->fetch(PDO::FETCH_ASSOC);

            if (
                !$payment
                || $payment['payment_status'] !== 'awaiting_verification'
            ) {
                throw new DomainException(
                    'Pembayaran belum dilaporkan customer atau sudah diproses.'
                );
            }

            $updatePayment = $pdo->prepare(
                'UPDATE payments
                 SET payment_status = "paid",
                     paid_at = NOW(),
                     updated_at = NOW()
                 WHERE id = :id
                   AND payment_status = "awaiting_verification"'
            );
            $updatePayment->execute(['id' => $payment['id']]);

            if ($updatePayment->rowCount() !== 1) {
                throw new DomainException('Status pembayaran berubah. Muat ulang.');
            }

            $updateOrder = $pdo->prepare(
                'UPDATE orders
                 SET status = "paid",
                     updated_at = NOW()
                 WHERE id = :id
                   AND status = "pending"'
            );
            $updateOrder->execute(['id' => $orderId]);

            if ($updateOrder->rowCount() !== 1) {
                throw new DomainException('Status order berubah. Muat ulang.');
            }

            $pdo->commit();

            header('Location: ' . url('admin/orders?result=verified'), true, 303);
            exit;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('[AdminOrdersController] ' . $exception->getMessage());

            header('Location: ' . url('admin/orders?result=failed'), true, 303);
            exit;
        }
    }
}
