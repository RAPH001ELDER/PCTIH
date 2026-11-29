<?php
declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/FirestoreRestClient.php';

use Kreait\Firebase\Auth;
use Kreait\Firebase\Factory;

function firebase_service_account(): array
{
    static $serviceAccount = null;
    if ($serviceAccount !== null) {
        return $serviceAccount;
    }

    $json = getenv('FIREBASE_SERVICE_ACCOUNT_JSON');
    if (!is_string($json) || $json === '') {
        $credentialPath = getenv('GOOGLE_APPLICATION_CREDENTIALS');
        if (is_string($credentialPath) && $credentialPath !== '' && is_file($credentialPath)) {
            $json = file_get_contents($credentialPath);
        }
    }
    if (!is_string($json) || $json === '') {
        throw new RuntimeException('Configure FIREBASE_SERVICE_ACCOUNT_JSON or GOOGLE_APPLICATION_CREDENTIALS.');
    }

    try {
        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $exception) {
        throw new RuntimeException('FIREBASE_SERVICE_ACCOUNT_JSON must contain valid JSON.', 0, $exception);
    }

    if (
        !is_array($decoded)
        || ($decoded['type'] ?? null) !== 'service_account'
        || ($decoded['project_id'] ?? null) !== 'peoples-3a8f6'
        || !is_string($decoded['client_email'] ?? null)
        || !is_string($decoded['private_key'] ?? null)
    ) {
        throw new RuntimeException('FIREBASE_SERVICE_ACCOUNT_JSON does not match the configured Firebase project.');
    }

    $serviceAccount = $decoded;
    return $serviceAccount;
}

function firebase_admin_auth(): Auth
{
    static $auth = null;
    if ($auth === null) {
        $auth = (new Factory())->withServiceAccount(firebase_service_account())->createAuth();
    }

    return $auth;
}

function firestore_store(): FirestoreRestClient
{
    static $store = null;
    if ($store === null) {
        $store = new FirestoreRestClient(firebase_service_account());
    }

    return $store;
}
