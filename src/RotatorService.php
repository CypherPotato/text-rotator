<?php

declare(strict_types=1);

final class ValidationException extends RuntimeException {}

final class RotatorService
{
    private const MAX_ITEMS = 40;
    private const MAX_ITEM_LENGTH = 5000;

    public function __construct(
        private readonly RotatorRepository $repository,
        private readonly int $inactivityDays = 30,
    ) {}

    public function publish(array $rawItems): array
    {
        $items = $this->normalizeItems($rawItems);
        $result = $this->repository->create($items);

        return $result + ['items' => $items];
    }

    public function update(string $id, string $editToken, array $rawItems): ?array
    {
        $existing = $this->getEditor($id, $editToken);
        if ($existing === null) {
            return null;
        }

        $items = $this->normalizeItems($rawItems);
        $updated = $this->repository->replaceItems($id, $editToken, $items);
        if (!$updated) {
            return null;
        }

        return [
            'id' => $id,
            'edit_token' => $editToken,
            'items' => $items,
        ];
    }

    public function getEditor(string $id, string $editToken): ?array
    {
        $record = $this->repository->findForEdit($id, $editToken);
        if ($record === null) {
            return null;
        }

        if ($this->isExpired($record['rotator'])) {
            $this->repository->deleteById($id);

            return null;
        }

        return $record;
    }

    public function getRandomText(string $id): ?string
    {
        $rotator = $this->repository->findForPublic($id);
        if ($rotator === null) {
            return null;
        }

        if ($this->isExpired($rotator)) {
            $this->repository->deleteById($id);

            return null;
        }

        $text = $this->repository->getRandomItemText($id);
        if ($text === null) {
            $this->repository->deleteById($id);

            return null;
        }

        $this->repository->touchAccess($id);

        return $text;
    }

    public function unpublish(string $id, string $editToken): bool
    {
        $existing = $this->getEditor($id, $editToken);
        if ($existing === null) {
            return false;
        }

        return $this->repository->deleteByIdAndToken($id, $editToken);
    }

    public function purgeExpired(): int
    {
        $cutoff = gmdate('Y-m-d H:i:s', time() - ($this->inactivityDays * 86400));

        return $this->repository->deleteExpired($cutoff);
    }

    private function normalizeItems(array $rawItems): array
    {
        if (count($rawItems) > self::MAX_ITEMS) {
            throw new ValidationException('Use up to 40 text pieces per rotator.');
        }

        $items = [];

        foreach ($rawItems as $item) {
            if (!is_string($item)) {
                continue;
            }

            $normalized = str_replace(["\r\n", "\r"], "\n", trim($item));
            if ($normalized === '') {
                continue;
            }

            if (mb_strlen($normalized) > self::MAX_ITEM_LENGTH) {
                throw new ValidationException('Each text piece must stay under 5,000 characters.');
            }

            $items[] = $normalized;
        }

        if ($items === []) {
            throw new ValidationException('Add at least one non-empty text piece before publishing.');
        }

        return $items;
    }

    private function isExpired(array $rotator): bool
    {
        $reference = $rotator['last_accessed_at'] ?: $rotator['published_at'];
        $referenceTimestamp = strtotime((string) $reference);
        if ($referenceTimestamp === false) {
            return false;
        }

        return $referenceTimestamp <= (time() - ($this->inactivityDays * 86400));
    }
}
