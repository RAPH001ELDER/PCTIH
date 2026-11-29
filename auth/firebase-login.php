<?php
require_once __DIR__ . '/../config/bootstrap.php';

use Kreait\Firebase\Exception\Auth\FailedToVerifyToken;
use Kreait\Firebase\Exception\Auth\UserNotFound;
use Kreait\Firebase\Exception\InvalidArgumentException as FirebaseInvalidArgumentException;

function firebase_json_response(int $status, array $payload): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload);
    exit;
}

function firebase_base64url_decode(string $value): string|false
{
    $value = strtr($value, '-_', '+/');
    $value .= str_repeat('=', (4 - strlen($value) % 4) % 4);
    return base64_decode($value, true);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    firebase_json_response(405, ['error' => 'Method not allowed.']);
}

$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
if (!is_string($csrfToken) || !hash_equals(csrf_token(), $csrfToken)) {
    firebase_json_response(403, ['error' => 'Your sign-in session expired. Reload the page and try again.']);
}

$requestBody = file_get_contents('php://input');
try {
    $request = is_string($requestBody) && strlen($requestBody) <= 16384
        ? json_decode($requestBody, true, 512, JSON_THROW_ON_ERROR)
        : null;
} catch (JsonException) {
    $request = null;
}
$idToken = is_array($request) ? ($request['idToken'] ?? null) : null;
if (!is_string($idToken) || $idToken === '' || strlen($idToken) > 12000) {
    firebase_json_response(400, ['error' => 'A valid Firebase sign-in token is required.']);
}

if (firebase_backend_enabled()) {
    try {
        $verifiedToken = firebase_admin_auth()->verifyIdToken($idToken, true);
        $uid = $verifiedToken->claims()->get('sub');
        if (!is_string($uid) || $uid === '') {
            firebase_json_response(401, ['error' => 'Firebase sign-in could not be verified.']);
        }
        $firebaseUser = firebase_admin_auth()->getUser($uid);
    } catch (FailedToVerifyToken|FirebaseInvalidArgumentException|\InvalidArgumentException) {
        firebase_json_response(401, ['error' => 'Firebase sign-in could not be verified.']);
    } catch (UserNotFound) {
        firebase_json_response(401, ['error' => 'The Firebase account is no longer available.']);
    } catch (Throwable $exception) {
        error_log('Firebase sign-in verification failed: ' . $exception->getMessage());
        firebase_json_response(503, ['error' => 'Firebase sign-in is temporarily unavailable. Please try again.']);
    }

    if ($firebaseUser->disabled || !is_string($firebaseUser->email) || !filter_var($firebaseUser->email, FILTER_VALIDATE_EMAIL)) {
        firebase_json_response(403, ['error' => 'This Firebase account cannot access PCTIH.']);
    }

    $user = firestore_get('users', $uid);
    if ($user === null) {
        $profile = is_array($request['profile'] ?? null) ? $request['profile'] : [];
        $name = trim((string)($profile['full_name'] ?? $firebaseUser->displayName ?? ''));
        if ($name === '') {
            $name = strstr($firebaseUser->email, '@', true) ?: 'PCTIH member';
        }
        $experience = (string)($profile['experience'] ?? 'Complete Beginner');
        $allowedExperience = ['Complete Beginner', 'Basic Knowledge', 'Intermediate', 'Advanced'];
        if (
            strlen($name) > 100
            || strlen((string)($profile['phone'] ?? '')) > 40
            || strlen((string)($profile['location'] ?? '')) > 120
            || strlen((string)($profile['interests'] ?? '')) > 1000
            || !in_array($experience, $allowedExperience, true)
        ) {
            firebase_json_response(422, ['error' => 'Please check the profile information and try again.']);
        }

        $user = [
            'id' => $uid,
            'full_name' => $name,
            'email' => strtolower($firebaseUser->email),
            'phone' => trim((string)($profile['phone'] ?? '')),
            'location' => trim((string)($profile['location'] ?? '')),
            'interests' => trim((string)($profile['interests'] ?? '')),
            'experience' => $experience,
            'bio' => '',
            'skills' => '',
            'avatar' => '',
            'role' => 'member',
            'active' => true,
            'created_at' => gmdate('c'),
        ];
        firestore_set('users', $uid, $user);
    }

    if (!in_array($user['active'] ?? false, [true, 1, '1'], true)) {
        firebase_json_response(403, ['error' => 'This PCTIH account is inactive. Contact an administrator.']);
    }
    if (strtolower((string)($user['email'] ?? '')) !== strtolower($firebaseUser->email)) {
        firebase_json_response(403, ['error' => 'The Firebase and PCTIH account emails do not match. Contact an administrator.']);
    }
} else {
    $tokenParts = explode('.', $idToken);
    if (count($tokenParts) !== 3) {
        firebase_json_response(401, ['error' => 'Firebase sign-in could not be verified.']);
    }

    $headerJson = firebase_base64url_decode($tokenParts[0]);
    $claimsJson = firebase_base64url_decode($tokenParts[1]);
    $signature = firebase_base64url_decode($tokenParts[2]);
    $header = is_string($headerJson) ? json_decode($headerJson, true) : null;
    $claims = is_string($claimsJson) ? json_decode($claimsJson, true) : null;
    if (
        !is_array($header)
        || ($header['alg'] ?? null) !== 'RS256'
        || !is_string($header['kid'] ?? null)
        || !is_array($claims)
        || !is_string($signature)
    ) {
        firebase_json_response(401, ['error' => 'Firebase sign-in could not be verified.']);
    }

    $firebaseConfig = require __DIR__ . '/../config/firebase.php';
    $projectId = $firebaseConfig['projectId'];
    $now = time();
    if (
        ($claims['iss'] ?? null) !== 'https://securetoken.google.com/' . $projectId
        || ($claims['aud'] ?? null) !== $projectId
        || !is_string($claims['sub'] ?? null)
        || $claims['sub'] === ''
        || !is_string($claims['email'] ?? null)
        || !filter_var($claims['email'], FILTER_VALIDATE_EMAIL)
        || ($claims['email_verified'] ?? false) !== true
        || !is_numeric($claims['exp'] ?? null)
        || (int)$claims['exp'] <= $now
        || !is_numeric($claims['iat'] ?? null)
        || (int)$claims['iat'] > $now + 60
        || !is_numeric($claims['auth_time'] ?? null)
        || (int)$claims['auth_time'] > $now + 60
    ) {
        firebase_json_response(401, ['error' => 'Firebase sign-in could not be verified.']);
    }

    $certificateContext = stream_context_create([
        'http' => ['timeout' => 5],
        'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
    ]);
    $certificateResponse = @file_get_contents(
        'https://www.googleapis.com/robot/v1/metadata/x509/securetoken@system.gserviceaccount.com',
        false,
        $certificateContext
    );
    $certificates = is_string($certificateResponse) ? json_decode($certificateResponse, true) : null;
    $certificate = is_array($certificates) ? ($certificates[$header['kid']] ?? null) : null;
    if (!is_string($certificate)) {
        firebase_json_response(503, ['error' => 'Firebase verification is temporarily unavailable. Please try again.']);
    }

    $publicKey = openssl_pkey_get_public($certificate);
    $verified = $publicKey !== false
        && openssl_verify(
            $tokenParts[0] . '.' . $tokenParts[1],
            $signature,
            $publicKey,
            OPENSSL_ALGO_SHA256
        ) === 1;
    if (!$verified) {
        firebase_json_response(401, ['error' => 'Firebase sign-in could not be verified.']);
    }

    $email = strtolower($claims['email']);
    $statement = $db->prepare('SELECT * FROM users WHERE email = ? AND active = 1');
    $statement->execute([$email]);
    $user = $statement->fetch();
    if (!$user) {
        firebase_json_response(403, ['error' => 'No active PCTIH account uses this email. Register with PCTIH first.']);
    }
    unset($user['password']);
}

session_regenerate_id(true);
$_SESSION['user'] = $user;
firebase_json_response(200, [
    'redirect' => ($user['role'] ?? '') === 'admin' ? '/admin/dashboard.php' : '/member/dashboard.php',
]);
