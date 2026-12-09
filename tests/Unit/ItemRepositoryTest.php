<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

final class ItemRepositoryTest extends TestCase
{
    private PDO $pdo;
    private ItemRepository $repository;

    protected function setUp(): void
    {
        if (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
            $this->markTestSkipped('PDO SQLite is required for repository tests.');
        }

        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->exec(
            'CREATE TABLE items (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                category_id INTEGER NOT NULL,
                item_code TEXT NOT NULL UNIQUE,
                name TEXT NOT NULL,
                description TEXT NULL,
                quantity INTEGER NOT NULL,
                minimum_stock INTEGER NOT NULL,
                location TEXT NULL,
                condition_status TEXT NOT NULL,
                created_at TEXT,
                updated_at TEXT
            )'
        );
        $this->pdo->exec(
            'CREATE TABLE transactions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                item_id INTEGER NOT NULL
            )'
        );

        $this->repository = new ItemRepository($this->pdo);
    }

    public function testItemCanBeCreatedReadUpdatedAndDeleted(): void
    {
        $id = $this->repository->create($this->itemData());

        self::assertSame('LAB-01', $this->repository->findById($id)['item_code']);

        $updated = $this->itemData();
        $updated['name'] = 'Mikroskop digital';
        self::assertTrue($this->repository->update($id, $updated));
        self::assertSame('Mikroskop digital', $this->repository->findById($id)['name']);

        self::assertTrue($this->repository->delete($id));
        self::assertNull($this->repository->findById($id));
    }

    public function testItemWithTransactionHistoryCannotBeDeleted(): void
    {
        $id = $this->repository->create($this->itemData());
        $statement = $this->pdo->prepare(
            'INSERT INTO transactions (item_id) VALUES (:item_id)'
        );
        $statement->execute(['item_id' => $id]);

        $this->expectException(DomainException::class);
        $this->repository->delete($id);
    }

    private function itemData(): array
    {
        return [
            'category_id' => 1,
            'item_code' => 'LAB-01',
            'name' => 'Mikroskop',
            'description' => 'Alat praktikum',
            'quantity' => 3,
            'minimum_stock' => 1,
            'location' => 'Lab A',
            'condition_status' => 'baik',
        ];
    }
}
