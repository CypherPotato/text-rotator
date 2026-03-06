<?php

declare(strict_types=1);

final class RotatorRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function create(array $items): array
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $id = bin2hex(random_bytes(5));
            $editToken = bin2hex(random_bytes(16));
            $timestamp = gmdate('Y-m-d H:i:s');

            try {
                $this->pdo->beginTransaction();

                $statement = $this->pdo->prepare(
                    'INSERT INTO rotators (id, edit_token, created_at, updated_at, published_at)
                     VALUES (:id, :edit_token, :created_at, :updated_at, :published_at)'
                );
                $statement->execute([
                    ':id' => $id,
                    ':edit_token' => $editToken,
                    ':created_at' => $timestamp,
                    ':updated_at' => $timestamp,
                    ':published_at' => $timestamp,
                ]);

                $this->insertItems($id, $items);
                $this->pdo->commit();

                return [
                    'id' => $id,
                    'edit_token' => $editToken,
                ];
            } catch (Throwable $exception) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }

                if ($attempt === 4) {
                    throw $exception;
                }
            }
        }

        throw new RuntimeException('Unable to create rotator.');
    }

    public function findForPublic(string $id): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, created_at, updated_at, published_at, last_accessed_at, access_count
             FROM rotators
             WHERE id = :id
             LIMIT 1'
        );
        $statement->execute([':id' => $id]);

        $rotator = $statement->fetch();
        if ($rotator === false) {
            return null;
        }

        return $rotator;
    }

    public function findForEdit(string $id, string $editToken): ?array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, edit_token, created_at, updated_at, published_at, last_accessed_at, access_count
             FROM rotators
             WHERE id = :id AND edit_token = :edit_token
             LIMIT 1'
        );
        $statement->execute([
            ':id' => $id,
            ':edit_token' => $editToken,
        ]);

        $rotator = $statement->fetch();
        if ($rotator === false) {
            return null;
        }

        return [
            'rotator' => $rotator,
            'items' => $this->getItems($id),
        ];
    }

    public function getRandomItemText(string $rotatorId): ?string
    {
        $statement = $this->pdo->prepare(
            'SELECT content
             FROM rotator_items
             WHERE rotator_id = :rotator_id
             ORDER BY RANDOM()
             LIMIT 1'
        );
        $statement->execute([':rotator_id' => $rotatorId]);

        $row = $statement->fetch();

        return $row === false ? null : (string) $row['content'];
    }

    public function replaceItems(string $id, string $editToken, array $items): bool
    {
        $this->pdo->beginTransaction();

        try {
            $updateStatement = $this->pdo->prepare(
                'UPDATE rotators
                 SET updated_at = :updated_at
                 WHERE id = :id AND edit_token = :edit_token'
            );
            $updateStatement->execute([
                ':updated_at' => gmdate('Y-m-d H:i:s'),
                ':id' => $id,
                ':edit_token' => $editToken,
            ]);

            if ($updateStatement->rowCount() === 0) {
                $this->pdo->rollBack();

                return false;
            }

            $deleteStatement = $this->pdo->prepare('DELETE FROM rotator_items WHERE rotator_id = :rotator_id');
            $deleteStatement->execute([':rotator_id' => $id]);

            $this->insertItems($id, $items);
            $this->pdo->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    public function touchAccess(string $id): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE rotators
             SET last_accessed_at = :last_accessed_at,
                 access_count = access_count + 1
             WHERE id = :id'
        );
        $statement->execute([
            ':last_accessed_at' => gmdate('Y-m-d H:i:s'),
            ':id' => $id,
        ]);
    }

    public function deleteByIdAndToken(string $id, string $editToken): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM rotators WHERE id = :id AND edit_token = :edit_token');
        $statement->execute([
            ':id' => $id,
            ':edit_token' => $editToken,
        ]);

        return $statement->rowCount() > 0;
    }

    public function deleteById(string $id): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM rotators WHERE id = :id');
        $statement->execute([':id' => $id]);

        return $statement->rowCount() > 0;
    }

    public function deleteExpired(string $cutoff): int
    {
        $statement = $this->pdo->prepare(
            'DELETE FROM rotators
             WHERE COALESCE(last_accessed_at, published_at) <= :cutoff'
        );
        $statement->execute([':cutoff' => $cutoff]);

        return $statement->rowCount();
    }

    private function getItems(string $rotatorId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT content
             FROM rotator_items
             WHERE rotator_id = :rotator_id
             ORDER BY display_order ASC'
        );
        $statement->execute([':rotator_id' => $rotatorId]);

        return array_map(
            static fn(array $row): string => (string) $row['content'],
            $statement->fetchAll()
        );
    }

    private function insertItems(string $rotatorId, array $items): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO rotator_items (rotator_id, display_order, content)
             VALUES (:rotator_id, :display_order, :content)'
        );

        foreach (array_values($items) as $index => $item) {
            $statement->execute([
                ':rotator_id' => $rotatorId,
                ':display_order' => $index,
                ':content' => $item,
            ]);
        }
    }
}
