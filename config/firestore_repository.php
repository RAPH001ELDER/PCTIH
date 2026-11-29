<?php
declare(strict_types=1);

require_once __DIR__ . '/firebase_admin.php';

function firestore_all(string $collection): array
{
    return firestore_store()->all($collection);
}

function firestore_get(string $collection, string $documentId): ?array
{
    return firestore_store()->get($collection, $documentId);
}

function firestore_create(string $collection, array $fields): string
{
    return firestore_store()->create($collection, $fields);
}

function firestore_set(string $collection, string $documentId, array $fields): void
{
    firestore_store()->set($collection, $documentId, ['id' => $documentId] + $fields);
}

function firestore_update(string $collection, string $documentId, array $fields): void
{
    if ($fields !== []) {
        $fields['id'] = $documentId;
        firestore_store()->update($collection, $documentId, $fields);
    }
}

function firestore_delete(string $collection, string $documentId): void
{
    firestore_store()->delete($collection, $documentId);
}

function firestore_user_by_email(string $email): ?array
{
    $email = strtolower(trim($email));
    foreach (firestore_all('users') as $user) {
        if (strtolower((string)($user['email'] ?? '')) === $email) {
            return $user;
        }
    }

    return null;
}

function firestore_users_by_id(): array
{
    $users = [];
    foreach (firestore_all('users') as $user) {
        if (isset($user['id'])) {
            $users[(string)$user['id']] = $user;
        }
    }

    return $users;
}
