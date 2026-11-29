<?php
declare(strict_types=1);

final class FirestoreSessionHandler implements SessionUpdateTimestampHandlerInterface
{
    public function __construct(
        private readonly FirestoreRestClient $store,
        private readonly int $lifetime
    ) {
    }

    public function open(string $path, string $name): bool
    {
        return true;
    }

    public function close(): bool
    {
        return true;
    }

    public function read(string $id): string|false
    {
        $session = $this->store->get('pctih_sessions', $id);
        if ($session === null) {
            return '';
        }
        if ((int)($session['expires_at'] ?? 0) <= time()) {
            $this->store->delete('pctih_sessions', $id);
            return '';
        }

        return is_string($session['data'] ?? null) ? $session['data'] : '';
    }

    public function write(string $id, string $data): bool
    {
        $this->store->set('pctih_sessions', $id, [
            'data' => $data,
            'expires_at' => time() + $this->lifetime,
        ]);
        return true;
    }

    public function validateId(string $id): bool
    {
        $session = $this->store->get('pctih_sessions', $id);
        return $session !== null && (int)($session['expires_at'] ?? 0) > time();
    }

    public function updateTimestamp(string $id, string $data): bool
    {
        return $this->write($id, $data);
    }

    public function destroy(string $id): bool
    {
        $this->store->delete('pctih_sessions', $id);
        return true;
    }

    public function gc(int $max_lifetime): int|false
    {
        $deleted = 0;
        foreach ($this->store->all('pctih_sessions') as $session) {
            if ((int)($session['expires_at'] ?? 0) <= time()) {
                $this->store->delete('pctih_sessions', (string)$session['id']);
                $deleted++;
            }
        }

        return $deleted;
    }
}
