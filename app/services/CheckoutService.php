<?php

declare(strict_types=1);

final class CheckoutService
{
    private const PAYMENT_METHOD = 'qris';
    private const PAYMENT_EXPIRY_HOURS = 24;
    private const MAX_ORDER_CENTS = 99999999999999;

    public function __construct(private PDO $pdo)
    {
    }

    public function createOrder(
        int $userId,
        array $cart,
        array $selectedIds,
        string $orderType,
        string $recipientName,
        string $recipientPhone,
        string $shippingAddress,
        ?string $notes = null,
        string $paymentMethod = "qris"
    ): array {
        $recipientName = trim($recipientName);
        $recipientPhone = trim($recipientPhone);
        $shippingAddress = trim($shippingAddress);

        if ($recipientName === '' || mb_strlen($recipientName) > 120) {
            throw new DomainException('Nama penerima wajib diisi (maksimal 120 karakter).');
        }

        if (!preg_match('/^[0-9+() -]{8,25}$/', $recipientPhone)) {
            throw new DomainException('Nomor telepon penerima tidak valid.');
        }

        if ($shippingAddress === '' || mb_strlen($shippingAddress) > 500) {
            throw new DomainException('Alamat pengiriman wajib diisi (maksimal 500 karakter).');
        }

        if (!in_array($paymentMethod, ["qris", "paylab"], true)) {
            throw new InvalidArgumentException("Metode pembayaran tidak valid.");
        }

        if ($userId < 1) {
            throw new InvalidArgumentException('Pengguna tidak valid.');
        }

        if ($this->pdo->inTransaction()) {
            throw new LogicException('Koneksi sudah memiliki transaksi aktif.');
        }

        if (!in_array($orderType, ['satuan', 'borongan'], true)) {
            throw new InvalidArgumentException('Jenis pesanan tidak valid.');
        }

        $notes = $notes !== null ? trim($notes) : null;

        if ($notes === '') {
            $notes = null;
        }

        if ($notes !== null && strlen($notes) > 500) {
            throw new InvalidArgumentException('Catatan maksimal 500 karakter.');
        }

        if ($selectedIds === []) {
            throw new DomainException('Pilih minimal satu produk.');
        }

        $quantities = [];

        foreach ($selectedIds as $rawId) {
            $id = filter_var($rawId, FILTER_VALIDATE_INT);

            if (!is_int($id) || $id < 1 || isset($quantities[$id])) {
                throw new DomainException('Pilihan produk tidak valid atau duplikat.');
            }

            $quantity = filter_var($cart[$id] ?? null, FILTER_VALIDATE_INT);

            if (!is_int($quantity) || $quantity < 1) {
                throw new DomainException('Jumlah produk dalam keranjang tidak valid.');
            }

            $quantities[$id] = $quantity;
        }

        if ($quantities === []) {
            throw new DomainException('Tidak ada produk valid yang dipilih.');
        }

        if ($orderType === 'satuan' && count($quantities) !== 1) {
            throw new DomainException(
                'Pesanan satuan hanya boleh berisi satu jenis produk.'
            );
        }

        if ($orderType === 'borongan' && count($quantities) < 2) {
            throw new DomainException(
                'Pesanan borongan minimal berisi dua jenis produk.'
            );
        }

        ksort($quantities, SORT_NUMERIC);

        $this->pdo->beginTransaction();

        try {
            $ids = array_keys($quantities);
            $placeholders = [];

            foreach ($ids as $index => $id) {
                $placeholders[] = ':item_' . $index;
            }

            $sql = 'SELECT id, item_code, name, price, quantity,
                           is_available, condition_status
                    FROM items
                    WHERE id IN (' . implode(',', $placeholders) . ')
                    ORDER BY id ASC
                    FOR UPDATE';

            $statement = $this->pdo->prepare($sql);

            foreach ($ids as $index => $id) {
                $statement->bindValue(
                    ':item_' . $index,
                    $id,
                    PDO::PARAM_INT
                );
            }

            $statement->execute();
            $items = $statement->fetchAll();

            if (count($items) !== count($quantities)) {
                throw new DomainException(
                    'Salah satu produk sudah tidak ditemukan.'
                );
            }

            $orderItems = [];
            $subtotalCents = 0;

            foreach ($items as $item) {
                $id = (int) $item['id'];
                $quantity = $quantities[$id];

                if (
                    (int) $item['is_available'] !== 1
                    || $item['condition_status'] !== 'baik'
                ) {
                    throw new DomainException(
                        'Produk ' . $item['name'] . ' tidak tersedia.'
                    );
                }

                if ((int) $item['quantity'] < $quantity) {
                    throw new DomainException(
                        'Stok produk ' . $item['name'] . ' tidak mencukupi.'
                    );
                }

                $price = (string) $item['price'];

                if (!preg_match('/^\d{1,10}(?:\.\d{1,2})?$/', $price)) {
                    throw new UnexpectedValueException(
                        'Harga produk tidak valid di database.'
                    );
                }

                [$whole, $fraction] = array_pad(
                    explode('.', $price, 2),
                    2,
                    ''
                );

                $unitPriceCents =
                    ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');

                if (
                    $unitPriceCents > 0
                    && $quantity > intdiv(PHP_INT_MAX, $unitPriceCents)
                ) {
                    throw new OverflowException('Total produk terlalu besar.');
                }

                $lineTotalCents = $unitPriceCents * $quantity;

                if (
                    $lineTotalCents > self::MAX_ORDER_CENTS - $subtotalCents
                ) {
                    throw new OverflowException('Total pesanan melebihi batas.');
                }

                $subtotalCents += $lineTotalCents;

                $orderItems[] = [
                    'id' => $id,
                    'item_code' => (string) $item['item_code'],
                    'name' => (string) $item['name'],
                    'quantity' => $quantity,
                    'unit_price' => $this->formatCents($unitPriceCents),
                    'line_total' => $this->formatCents($lineTotalCents),
                ];
            }

            if ($subtotalCents <= 0) {
                throw new DomainException('Total checkout harus lebih dari Rp 0.');
            }

            $orderNumber = 'LS-' . date('ymd') . '-'
                . strtoupper(bin2hex(random_bytes(5)));

            $total = $this->formatCents($subtotalCents);

            $insertOrder = $this->pdo->prepare(
                'INSERT INTO orders (
                    order_number,
                    user_id,
                    recipient_name,
                    recipient_phone,
                    shipping_address,
                    status,
                    order_type,
                    subtotal,
                    total,
                    notes,
                    payment_due_at,
                    created_at,
                    updated_at
                ) VALUES (
                    :order_number,
                    :user_id,
                    :recipient_name,
                    :recipient_phone,
                    :shipping_address,
                    "pending",
                    :order_type,
                    :subtotal,
                    :total,
                    :notes,
                    DATE_ADD(NOW(), INTERVAL ' . self::PAYMENT_EXPIRY_HOURS . ' HOUR),
                    NOW(),
                    NOW()
                )'
            );

            $insertOrder->execute([
                'order_number' => $orderNumber,
                'user_id' => $userId,
                'recipient_name' => $recipientName,
                'recipient_phone' => $recipientPhone,
                'shipping_address' => $shippingAddress,
                'order_type' => $orderType,
                'subtotal' => $total,
                'total' => $total,
                'notes' => $notes,
            ]);

            $orderId = (int) $this->pdo->lastInsertId();

            $insertShipment = $this->pdo->prepare(
                "INSERT INTO order_shipments (order_id, status)
                 VALUES (:order_id, 'pending')"
            );
            $insertShipment->execute(['order_id' => $orderId]);

            $insertItem = $this->pdo->prepare(
                'INSERT INTO order_items (
                    order_id,
                    item_id,
                    item_name,
                    item_code,
                    quantity,
                    unit_price,
                    line_total,
                    created_at
                ) VALUES (
                    :order_id,
                    :item_id,
                    :item_name,
                    :item_code,
                    :quantity,
                    :unit_price,
                    :line_total,
                    NOW()
                )'
            );

            $decrementStock = $this->pdo->prepare(
                'UPDATE items
                 SET quantity = quantity - :quantity
                 WHERE id = :id
                   AND quantity >= :minimum_quantity'
            );

            foreach ($orderItems as $item) {
                $insertItem->execute([
                    'order_id' => $orderId,
                    'item_id' => $item['id'],
                    'item_name' => $item['name'],
                    'item_code' => $item['item_code'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'line_total' => $item['line_total'],
                ]);

                $decrementStock->execute([
                    'quantity' => $item['quantity'],
                    'id' => $item['id'],
                    'minimum_quantity' => $item['quantity'],
                ]);

                if ($decrementStock->rowCount() !== 1) {
                    throw new DomainException(
                        'Stok berubah. Silakan ulangi checkout.'
                    );
                }
            }

            $insertPayment = $this->pdo->prepare(
                'INSERT INTO payments (
                    order_id,
                    payment_method,
                    payment_status,
                    amount,
                    created_at,
                    updated_at
                ) VALUES (
                    :order_id,
                    :payment_method,
                    "pending",
                    :amount,
                    NOW(),
                    NOW()
                )'
            );

            $insertPayment->execute([
                'order_id' => $orderId,
                'payment_method' => $paymentMethod,
                'amount' => $total,
            ]);

            $this->pdo->commit();

            return [
                'order_id' => $orderId,
                'order_number' => $orderNumber,
                'order_type' => $orderType,
                'total' => $total,
                'payment_method' => $paymentMethod,
                'payment_status' => 'pending',
                'payment_due_hours' => self::PAYMENT_EXPIRY_HOURS,
                'item_ids' => $ids,
            ];
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }


    public function payWithPayLab(int $userId, int $orderId): array
    {
        if ($userId < 1 || $orderId < 1) {
            throw new DomainException("Pesanan tidak valid.");
        }

        $this->pdo->beginTransaction();

        try {
            $q = $this->pdo->prepare(
                "SELECT o.status AS order_status,
                        p.payment_method, p.payment_status, p.amount
                 FROM orders o
                 INNER JOIN payments p ON p.order_id = o.id
                 WHERE o.id = :id AND o.user_id = :user_id
                 FOR UPDATE"
            );
            $q->execute(["id" => $orderId, "user_id" => $userId]);
            $order = $q->fetch(PDO::FETCH_ASSOC);

            if (
                !$order
                || $order["payment_method"] !== "paylab"
                || $order["payment_status"] !== "pending"
                || $order["order_status"] !== "pending"
            ) {
                throw new DomainException("Pesanan tidak dapat dibayar.");
            }

            $this->pdo->exec(
                "CREATE TABLE IF NOT EXISTS paylab_balances (
                    user_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
                    balance DECIMAL(15,2) NOT NULL DEFAULT 1000000.00,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB"
            );

            $seed = $this->pdo->prepare(
                "INSERT INTO paylab_balances (user_id, balance)
                 VALUES (:id, 1000000.00)
                 ON DUPLICATE KEY UPDATE user_id = user_id"
            );
            $seed->execute(["id" => $userId]);

            $debit = $this->pdo->prepare(
                "UPDATE paylab_balances
                 SET balance = balance - :amount
                 WHERE user_id = :id AND balance >= :minimum"
            );
            $debit->execute([
                "amount" => $order["amount"],
                "id" => $userId,
                "minimum" => $order["amount"],
            ]);

            if ($debit->rowCount() !== 1) {
                throw new DomainException("Saldo PayLab tidak mencukupi.");
            }

            $p = $this->pdo->prepare(
                "UPDATE payments
                 SET payment_status = 'paid', paid_at = NOW(), updated_at = NOW()
                 WHERE order_id = :id AND payment_status = 'pending'"
            );
            $p->execute(["id" => $orderId]);

            if ($p->rowCount() !== 1) {
                throw new DomainException("Status pembayaran berubah.");
            }

            $o = $this->pdo->prepare(
                "UPDATE orders SET status = 'paid', updated_at = NOW()
                 WHERE id = :id AND user_id = :user_id AND status = 'pending'"
            );
            $o->execute(["id" => $orderId, "user_id" => $userId]);

            if ($o->rowCount() !== 1) {
                throw new DomainException("Status pesanan berubah.");
            }

            $b = $this->pdo->prepare(
                "SELECT balance FROM paylab_balances WHERE user_id = :id"
            );
            $b->execute(["id" => $userId]);
            $remaining = $b->fetchColumn();

            $this->pdo->commit();
            return ["remaining_balance" => $remaining];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
    private function formatCents(int $cents): string
    {
        return intdiv($cents, 100)
            . '.'
            . str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}