<?php

declare(strict_types=1);

final class ShipmentController extends Controller
{
    public function customerIndex(User $user): void
    {
        $pdo = Database::getConnection();

        $stmt = $pdo->prepare(
            "SELECT
                o.id,
                o.order_number,
                o.total,
                o.created_at,
                o.recipient_name,
                o.shipping_address,
                p.payment_status,
                s.status AS shipping_status,
                s.courier,
                s.tracking_number,
                s.shipped_at,
                s.estimated_arrival,
                s.completed_at,
                s.notes AS shipping_notes
             FROM orders o
             LEFT JOIN payments p ON p.id = (
                SELECT p2.id FROM payments p2
                WHERE p2.order_id = o.id
                ORDER BY p2.id DESC LIMIT 1
             )
             LEFT JOIN order_shipments s ON s.order_id = o.id
             WHERE o.user_id = :user_id
             ORDER BY o.created_at DESC
             LIMIT 200"
        );

        $stmt->execute(['user_id' => $user->id]);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $historyStmt = $pdo->prepare(
            "SELECT h.order_id, h.status, h.description, h.created_at, u.name AS admin_name
             FROM order_shipment_history h
             LEFT JOIN users u ON u.id = h.changed_by
             WHERE h.order_id = :order_id
             ORDER BY h.created_at DESC, h.id DESC"
        );

        foreach ($orders as &$order) {
            $historyStmt->execute(['order_id' => $order['id']]);
            $order['history'] = $historyStmt->fetchAll(PDO::FETCH_ASSOC);
        }
        unset($order);

        $this->render('user/shipments', [
            'user' => $user,
            'orders' => $orders,
        ], 'layouts/public');
    }

    public function adminIndex(User $user): void
    {
        $pdo = Database::getConnection();

        $orders = $pdo->query(
            "SELECT
                o.id,
                o.order_number,
                o.status AS order_status,
                o.total,
                o.created_at,
                o.recipient_name,
                o.recipient_phone,
                o.shipping_address,
                u.name AS customer_name,
                p.payment_status,
                s.status AS shipping_status,
                s.courier,
                s.tracking_number,
                s.shipped_at,
                s.estimated_arrival,
                s.notes AS shipping_notes
             FROM orders o
             INNER JOIN users u ON u.id = o.user_id
             LEFT JOIN payments p ON p.id = (
                SELECT p2.id FROM payments p2
                WHERE p2.order_id = o.id
                ORDER BY p2.id DESC LIMIT 1
             )
             LEFT JOIN order_shipments s ON s.order_id = o.id
             ORDER BY o.created_at DESC
             LIMIT 200"
        )->fetchAll(PDO::FETCH_ASSOC);

        $this->render('admin/orders/shipping', [
            'user' => $user,
            'orders' => $orders,
        ]);
    }

    public function update(User $user): void
    {
        if (
            !isset($_POST['_token'])
            || !is_string($_POST['_token'])
            || !Csrf::verify($_POST['_token'])
        ) {
            header('Location: ' . url('admin/orders/shipping?result=csrf'), true, 303);
            exit;
        }

        $orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT);
        $status = $_POST['status'] ?? '';
        $courier = trim((string) ($_POST['courier'] ?? ''));
        $tracking = trim((string) ($_POST['tracking_number'] ?? ''));
        $estimated = trim((string) ($_POST['estimated_arrival'] ?? ''));
        $notes = trim((string) ($_POST['notes'] ?? ''));

        $allowed = ['packed', 'shipped', 'completed'];

        if (!$orderId || $orderId < 1 || !in_array($status, $allowed, true)) {
            header('Location: ' . url('admin/orders/shipping?result=invalid'), true, 303);
            exit;
        }

        if (strlen($courier) > 100 || strlen($tracking) > 100 || strlen($notes) > 500) {
            header('Location: ' . url('admin/orders/shipping?result=invalid'), true, 303);
            exit;
        }

        if ($status === 'shipped' && ($courier === '' || $tracking === '')) {
            header('Location: ' . url('admin/orders/shipping?result=tracking'), true, 303);
            exit;
        }

        if ($estimated !== '') {
            $date = DateTime::createFromFormat('!Y-m-d', $estimated);
            if (!$date || $date->format('Y-m-d') !== $estimated) {
                header('Location: ' . url('admin/orders/shipping?result=date'), true, 303);
                exit;
            }
        } else {
            $estimated = null;
        }

        $pdo = Database::getConnection();

        try {
            $pdo->beginTransaction();

            $orderStmt = $pdo->prepare(
                "SELECT o.id, o.status, p.payment_status
                 FROM orders o
                 LEFT JOIN payments p ON p.id = (
                    SELECT p2.id FROM payments p2
                    WHERE p2.order_id = o.id
                    ORDER BY p2.id DESC LIMIT 1
                 )
                 WHERE o.id = :id
                 FOR UPDATE"
            );
            $orderStmt->execute(['id' => $orderId]);
            $order = $orderStmt->fetch(PDO::FETCH_ASSOC);

            if (
                !$order
                || $order['status'] !== 'paid'
                || $order['payment_status'] !== 'paid'
            ) {
                throw new DomainException('Pesanan belum lunas.');
            }

            $oldStmt = $pdo->prepare(
                'SELECT status FROM order_shipments WHERE order_id = :id FOR UPDATE'
            );
            $oldStmt->execute(['id' => $orderId]);
            $oldStatus = $oldStmt->fetchColumn();

            if ($status === 'completed' && !in_array($oldStatus, ['shipped', 'completed'], true)) {
                throw new DomainException('Pesanan harus dikirim sebelum diselesaikan.');
            }

            $shippedAt = $status === 'shipped'
                ? date('Y-m-d H:i:s')
                : null;

            $completedAt = $status === 'completed'
                ? date('Y-m-d H:i:s')
                : null;

            $save = $pdo->prepare(
                "INSERT INTO order_shipments
                    (order_id, status, courier, tracking_number, shipped_at,
                     estimated_arrival, completed_at, notes)
                 VALUES
                    (:order_id, :status, :courier, :tracking, :shipped_at,
                     :estimated, :completed_at, :notes)
                 ON DUPLICATE KEY UPDATE
                    status = VALUES(status),
                    courier = VALUES(courier),
                    tracking_number = VALUES(tracking_number),
                    shipped_at = CASE
                        WHEN VALUES(status) = 'shipped' AND shipped_at IS NULL
                        THEN VALUES(shipped_at)
                        ELSE shipped_at
                    END,
                    estimated_arrival = VALUES(estimated_arrival),
                    completed_at = CASE
                        WHEN VALUES(status) = 'completed' THEN VALUES(completed_at)
                        ELSE completed_at
                    END,
                    notes = VALUES(notes),
                    updated_at = NOW()"
            );

            $save->execute([
                'order_id' => $orderId,
                'status' => $status,
                'courier' => $courier !== '' ? $courier : null,
                'tracking' => $tracking !== '' ? $tracking : null,
                'shipped_at' => $shippedAt,
                'estimated' => $estimated,
                'completed_at' => $completedAt,
                'notes' => $notes !== '' ? $notes : null,
            ]);

            $labels = [
                'packed' => 'Pesanan sedang dikemas.',
                'shipped' => 'Pesanan telah diserahkan kepada kurir.',
                'completed' => 'Pesanan telah selesai diterima.',
            ];

            if ($oldStatus !== $status) {
                $history = $pdo->prepare(
                    "INSERT INTO order_shipment_history
                        (order_id, status, description, changed_by)
                     VALUES (:order_id, :status, :description, :changed_by)"
                );
                $history->execute([
                    'order_id' => $orderId,
                    'status' => $status,
                    'description' => $labels[$status],
                    'changed_by' => $user->id,
                ]);
            }

            $pdo->commit();

            header('Location: ' . url('admin/orders/shipping?result=saved'), true, 303);
            exit;
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('[ShipmentController] ' . $exception->getMessage());

            $result = $exception instanceof DomainException ? 'notready' : 'failed';
            header('Location: ' . url('admin/orders/shipping?result=' . $result), true, 303);
            exit;
        }
    }
}