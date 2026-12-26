<?php

declare(strict_types=1);

final class CheckoutController extends Controller
{
    public function __construct(private PDO $pdo)
    {
    }

    public function store(User $user): void
    {
        $this->verifyCsrf();

        $cart = $_SESSION['cart'] ?? [];
        $postedIds = $_POST['selected_ids'] ?? null;
        $sessionIds = $_SESSION['cart_selected'] ?? [];
        $cartIds = array_map('intval', array_keys(is_array($cart) ? $cart : []));

        if ($postedIds !== null && !is_array($postedIds)) {
            $this->failCart('Pilihan produk tidak valid.');
        }

        $candidateIds = is_array($postedIds)
            ? $postedIds
            : (is_array($sessionIds) ? $sessionIds : []);

        $selectedIds = array_values(array_unique(array_intersect(
            array_map('intval', $candidateIds),
            $cartIds
        )));

        if ($selectedIds === []) {
            $this->failCart('Silakan checkout minimal 1 barang.');
        }

        $_SESSION['cart_selected'] = $selectedIds;
        $orderType = $_POST['order_type'] ?? '';
        $notes = $_POST['notes'] ?? null;
        $paymentMethod = $_POST['payment_method'] ?? 'qris';

        if (!is_string($paymentMethod) || !in_array($paymentMethod, ['qris', 'paylab'], true)) {
            $this->failCart('Metode pembayaran tidak valid.');
        }

        $recipientName = trim((string) ($_POST['recipient_name'] ?? ''));
        $recipientPhone = trim((string) ($_POST['recipient_phone'] ?? ''));
        $shippingAddress = trim((string) ($_POST['shipping_address'] ?? ''));

        if (
            $recipientName === ''
            || $recipientPhone === ''
            || $shippingAddress === ''
        ) {
            $this->failCart('Nama penerima, nomor telepon, dan alamat wajib diisi.');
        }

        if (
            strlen($recipientName) > 120
            || strlen($recipientPhone) > 25
            || strlen($shippingAddress) > 500
            || !preg_match('/^[0-9+() -]{8,25}$/', $recipientPhone)
        ) {
            $this->failCart('Data pengiriman tidak valid. Periksa kembali.');
        }

        if (!is_array($cart) || !is_array($selectedIds)) {
            $this->failCart('Data keranjang tidak valid.');
        }

        if (!is_string($orderType)) {
            $this->failCart('Jenis pesanan tidak valid.');
        }

        if ($notes !== null && !is_string($notes)) {
            $this->failCart('Catatan pesanan tidak valid.');
        }

        try {
            $service = new CheckoutService($this->pdo);

            $order = $service->createOrder(
                $user->id,
                $cart,
                $selectedIds,
                $orderType,
                $recipientName,
                $recipientPhone,
                $shippingAddress,
                $notes,
                $paymentMethod
            );

            // QR token hanya dibuat untuk pembayaran QRIS.
            if ($paymentMethod === 'qris') {
                $qrToken = bin2hex(random_bytes(32));

                $saveQr = $this->pdo->prepare(
                    'UPDATE orders SET qr_token = :token WHERE id = :id'
                );
                $saveQr->execute([
                    'token' => $qrToken,
                    'id' => $order['order_id'],
                ]);

                if ($saveQr->rowCount() !== 1) {
                    throw new RuntimeException('Token QR invoice gagal disimpan.');
                }
            }

            // Hanya hapus produk yang sukses masuk invoice.
            foreach ($order['item_ids'] as $itemId) {
                unset($_SESSION['cart'][$itemId]);
                unset($_SESSION['cart_prices'][$itemId]);
            }

            $_SESSION['cart_selected'] = array_values(
                array_diff(
                    array_map('intval', $_SESSION['cart_selected'] ?? []),
                    $order['item_ids']
                )
            );

            $destination = $paymentMethod === 'paylab'
                ? 'paylab/checkout?id=' . $order['order_id']
                : 'orders/detail?id=' . $order['order_id'];

            header('Location: ' . url($destination), true, 303);
            exit;
        } catch (DomainException | InvalidArgumentException $exception) {
            $this->failCart($exception->getMessage());
        } catch (Throwable $exception) {
            error_log('Checkout gagal: ' . $exception->getMessage());
            $this->failCart('Checkout gagal diproses. Periksa keranjang dan coba lagi.');
        }
    }

    public function detail(User $user): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

        if (!is_int($id) || $id < 1) {
            $this->failCart('Invoice tidak valid.');
        }

        $statement = $this->pdo->prepare(
            'SELECT o.id, o.order_number, o.order_type, o.status,
                    o.subtotal, o.total, o.notes, o.payment_due_at,
                    o.recipient_name, o.recipient_phone, o.shipping_address,
                    o.created_at, o.qr_token, o.qr_scanned_at,
                    p.payment_method, p.payment_status
             FROM orders o
             INNER JOIN payments p ON p.order_id = o.id
             WHERE o.id = :id AND o.user_id = :user_id
             LIMIT 1'
        );
        $statement->execute([
            'id' => $id,
            'user_id' => $user->id,
        ]);

        $order = $statement->fetch();

        if ($order === false) {
            http_response_code(404);
            exit('Invoice tidak ditemukan.');
        }

        if (
            $order['payment_method'] === 'qris'
            && (
                !is_string($order['qr_token'])
                || !preg_match('/^[a-f0-9]{64}$/', $order['qr_token'])
            )
        ) {
            $order['qr_token'] = bin2hex(random_bytes(32));

            $saveQr = $this->pdo->prepare(
                'UPDATE orders SET qr_token = :token WHERE id = :id'
            );
            $saveQr->execute([
                'token' => $order['qr_token'],
                'id' => $id,
            ]);
        }

        $publicBaseUrl = rtrim(
            (string) Env::get('APP_PUBLIC_URL', BASE_URL),
            '/'
        );

        if ($publicBaseUrl === '') {
            $publicBaseUrl = BASE_URL;
        }

        $tokenQuery = $order['payment_method'] === 'qris'
            ? '?token=' . rawurlencode((string) $order['qr_token'])
            : '';

        $scanUrl = $tokenQuery !== '' ? $publicBaseUrl . '/orders/scan' . $tokenQuery : '';
        $scanStatusUrl = $tokenQuery !== '' ? url('orders/scan-status' . $tokenQuery) : '';
        $thankYouUrl = url('orders/thank-you');

        $shipmentStatement = $this->pdo->prepare(
            'SELECT status, courier, tracking_number, shipped_at,
                    estimated_arrival, completed_at, notes
             FROM order_shipments
             WHERE order_id = :order_id
             LIMIT 1'
        );
        $shipmentStatement->execute(['order_id' => $id]);
        $shipment = $shipmentStatement->fetch(PDO::FETCH_ASSOC);

        if ($shipment === false) {
            $shipment = [
                'status' => 'pending',
                'courier' => null,
                'tracking_number' => null,
                'shipped_at' => null,
                'estimated_arrival' => null,
                'completed_at' => null,
                'notes' => null,
            ];
        }

        $items = $this->pdo->prepare(
            'SELECT item_name, item_code, quantity, unit_price, line_total
             FROM order_items
             WHERE order_id = :order_id
             ORDER BY id ASC'
        );
        $items->execute(['order_id' => $id]);

        $this->render('public/order-detail', [
            'pageTitle' => 'Invoice ' . $order['order_number'] . ' - LabStock',
            'description' => 'Detail pesanan LabStock.',
            'order' => $order,
            'shipment' => $shipment,
            'items' => $items->fetchAll(),
            'scanUrl' => $scanUrl,
            'scanStatusUrl' => $scanStatusUrl,
            'thankYouUrl' => $thankYouUrl,
        ], 'layouts/public');
    }

    public function scan(): void
    {
        $token = $_GET['token'] ?? '';

        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
            http_response_code(400);
            exit('QR tidak valid.');
        }

        $find = $this->pdo->prepare(
            'SELECT id FROM orders WHERE qr_token = :token LIMIT 1'
        );
        $find->execute(['token' => $token]);

        $order = $find->fetch(PDO::FETCH_ASSOC);

        if ($order === false) {
            http_response_code(404);
            exit('QR invoice tidak ditemukan.');
        }

        $update = $this->pdo->prepare(
            'UPDATE orders
             SET qr_scanned_at = COALESCE(qr_scanned_at, NOW())
             WHERE id = :id'
        );
        $update->execute(['id' => $order['id']]);

        $this->thankYou();
    }

    public function scanStatus(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate');

        $token = $_GET['token'] ?? '';

        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
            http_response_code(400);
            echo json_encode(['error' => 'Token tidak valid.']);
            exit;
        }

        $statement = $this->pdo->prepare(
            'SELECT qr_scanned_at
             FROM orders
             WHERE qr_token = :token
             LIMIT 1'
        );
        $statement->execute(['token' => $token]);

        $order = $statement->fetch(PDO::FETCH_ASSOC);

        if ($order === false) {
            http_response_code(404);
            echo json_encode(['error' => 'Invoice tidak ditemukan.']);
            exit;
        }

        echo json_encode([
            'scanned' => $order['qr_scanned_at'] !== null,
        ]);
        exit;
    }

    public function thankYou(): void
    {
        $this->render('public/order-thank-you', [
            'pageTitle' => 'Terima kasih sudah order! - LabStock',
            'description' => 'Terima kasih telah melakukan pemesanan di LabStock.',
        ], 'layouts/public');
    }
    public function payLabCheckout(User $user): void
    {
        $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
        if (!is_int($id) || $id < 1) {
            $this->failCart('Invoice tidak valid.');
        }

        $q = $this->pdo->prepare(
            'SELECT o.id, o.order_number, o.status, o.total,
                    o.recipient_name, o.shipping_address, o.created_at,
                    p.amount, p.payment_method, p.payment_status
             FROM orders o
             INNER JOIN payments p ON p.order_id = o.id
             WHERE o.id = :id AND o.user_id = :user_id
             LIMIT 1'
        );
        $q->execute(['id' => $id, 'user_id' => $user->id]);
        $order = $q->fetch(PDO::FETCH_ASSOC);

        if (!$order || $order['payment_method'] !== 'paylab') {
            $this->failCart('Invoice PayLab tidak ditemukan.');
        }

        $this->pdo->exec(
            "CREATE TABLE IF NOT EXISTS paylab_balances (
                user_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
                balance DECIMAL(15,2) NOT NULL DEFAULT 1000000.00,
                created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB"
        );

        $seed = $this->pdo->prepare(
            'INSERT INTO paylab_balances (user_id, balance)
             VALUES (:id, 1000000.00)
             ON DUPLICATE KEY UPDATE user_id = user_id'
        );
        $seed->execute(['id' => $user->id]);

        $b = $this->pdo->prepare(
            'SELECT balance FROM paylab_balances WHERE user_id = :id'
        );
        $b->execute(['id' => $user->id]);
        $balance = $b->fetchColumn();

        $this->render('user/paylab-checkout', [
            'order' => $order,
            'paylabBalance' => $balance,
            'user' => $user,
        ], 'layouts/public');
    }

    public function payLabPay(User $user): void
    {
        $this->verifyCsrf();

        $orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
        if (!is_int($orderId) || $orderId < 1) {
            $this->failCart('Invoice tidak valid.');
        }

        try {
            $service = new CheckoutService($this->pdo);
            $service->payWithPayLab($user->id, $orderId);

            header('Location: ' . url('orders/detail?id=' . $orderId), true, 303);
            exit;
        } catch (DomainException $exception) {
            header(
                'Location: ' . url('paylab/checkout?id=' . $orderId . '&error=' . rawurlencode($exception->getMessage())),
                true,
                303
            );
            exit;
        } catch (Throwable $exception) {
            error_log('PayLab payment failed: ' . $exception->getMessage());
            header(
                'Location: ' . url('paylab/checkout?id=' . $orderId . '&error=' . rawurlencode('Pembayaran gagal diproses.')),
                true,
                303
            );
            exit;
        }
    }
    public function notifyPaid(User $user): void
    {
        $this->verifyCsrf();

        $orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);

        if (!is_int($orderId) || $orderId < 1) {
            $this->failCart('Invoice tidak valid.');
        }

        $this->pdo->beginTransaction();

        try {
            $statement = $this->pdo->prepare(
                'SELECT o.id, o.status, o.payment_due_at,
                        p.payment_method, p.payment_status
                 FROM orders o
                 INNER JOIN payments p ON p.order_id = o.id
                 WHERE o.id = :id AND o.user_id = :user_id
                 FOR UPDATE'
            );
            $statement->execute([
                'id' => $orderId,
                'user_id' => $user->id,
            ]);

            $order = $statement->fetch();

            if ($order === false) {
                throw new DomainException('Invoice tidak ditemukan.');
            }

            if (
                $order['status'] !== 'pending'
                || $order['payment_method'] !== 'qris'
                || $order['payment_status'] !== 'pending'
                || strtotime((string) $order['payment_due_at']) <= time()
            ) {
                throw new DomainException(
                    'Invoice tidak lagi menerima konfirmasi pembayaran.'
                );
            }

            $update = $this->pdo->prepare(
                'UPDATE payments
                 SET payment_status = "awaiting_verification",
                     updated_at = NOW()
                 WHERE order_id = :order_id
                   AND payment_status = "pending"'
            );
            $update->execute(['order_id' => $orderId]);

            if ($update->rowCount() !== 1) {
                throw new DomainException('Status pembayaran berubah. Muat ulang invoice.');
            }

            $this->pdo->commit();

            $_SESSION['catalog_message'] =
                'Konfirmasi diterima. Pembayaran menunggu verifikasi admin.';

            header(
                'Location: ' . url('orders/detail?id=' . $orderId),
                true,
                303
            );
            exit;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            if ($exception instanceof DomainException) {
                $this->failCart($exception->getMessage());
            }

            error_log('Konfirmasi pembayaran gagal: ' . $exception->getMessage());
            $this->failCart('Konfirmasi pembayaran gagal. Silakan coba lagi.');
        }
    }

    private function verifyCsrf(): void
    {
        $token = $_POST['_token'] ?? '';

        if (!is_string($token) || !Csrf::verify($token)) {
            http_response_code(403);
            exit('Permintaan tidak valid. Silakan muat ulang halaman.');
        }
    }

    private function failCart(string $message): never
    {
        $_SESSION['catalog_message'] = $message;
        header('Location: ' . url('cart'), true, 303);
        exit;
    }
}