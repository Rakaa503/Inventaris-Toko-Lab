<?php

declare(strict_types=1);

final class ItemValidator
{
    public static function validate(array $input): array
    {
        $itemCode = trim((string) ($input['item_code'] ?? ''));
        $name = trim((string) ($input['name'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        $location = trim((string) ($input['location'] ?? ''));

        $categoryId = filter_var(
            $input['category_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        $initialStock = filter_var(
            $input['initial_stock'] ?? 0,
            FILTER_VALIDATE_INT
        );

        $minimumStock = filter_var(
            $input['minimum_stock'] ?? 0,
            FILTER_VALIDATE_INT
        );

        $conditionStatus = (string) ($input['condition_status'] ?? '');
        $priceInput = trim((string) ($input['price'] ?? ''));
        $availableInput = (string) ($input['is_available'] ?? '0');

        if ($itemCode === '' || strlen($itemCode) > 50) {
            throw new InvalidArgumentException(
                'Kode barang wajib diisi (maksimal 50 karakter).'
            );
        }

        if ($name === '' || strlen($name) > 150) {
            throw new InvalidArgumentException(
                'Nama barang wajib diisi (maksimal 150 karakter).'
            );
        }

        if ($categoryId === false || $categoryId < 1) {
            throw new InvalidArgumentException('Kategori tidak valid.');
        }

        if ($initialStock === false || $initialStock < 0) {
            throw new InvalidArgumentException(
                'Stok awal harus berupa bilangan bulat >= 0.'
            );
        }

        if ($minimumStock === false || $minimumStock < 0) {
            throw new InvalidArgumentException(
                'Minimum stok harus berupa bilangan bulat >= 0.'
            );
        }

        if (!preg_match('/^\d{1,10}(\.\d{1,2})?$/', $priceInput)) {
            throw new InvalidArgumentException(
                'Harga wajib berupa angka positif dengan maksimal dua angka desimal.'
            );
        }

        if (strlen($location) > 150) {
            throw new InvalidArgumentException('Lokasi maksimal 150 karakter.');
        }

        if (strlen($description) > 5000) {
            throw new InvalidArgumentException('Deskripsi maksimal 5000 karakter.');
        }

        if (!in_array(
            $conditionStatus,
            ['baik', 'rusak_ringan', 'rusak_berat'],
            true
        )) {
            throw new InvalidArgumentException('Kondisi barang tidak valid.');
        }

        if (!in_array($availableInput, ['0', '1'], true)) {
            throw new InvalidArgumentException(
                'Status ketersediaan barang tidak valid.'
            );
        }

        return [
            'item_code' => $itemCode,
            'name' => $name,
            'description' => $description === '' ? null : $description,
            'category_id' => $categoryId,
            'initial_stock' => $initialStock,
            'minimum_stock' => $minimumStock,
            'location' => $location === '' ? null : $location,
            'condition_status' => $conditionStatus,
            'price' => number_format((float) $priceInput, 2, '.', ''),
            'is_available' => (int) $availableInput,
        ];
    }
}