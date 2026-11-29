<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/firebase_admin.php';

use Kreait\Firebase\Exception\Auth\UserNotFound;

function firebase_migration_canonicalize(array $value): string
{
    $sortKeys = static function (array $fields) use (&$sortKeys): array {
        foreach ($fields as $key => $fieldValue) {
            if (is_array($fieldValue) && !array_is_list($fieldValue)) {
                $fields[$key] = $sortKeys($fieldValue);
            }
        }
        ksort($fields);
        return $fields;
    };

    return json_encode($sortKeys($value), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
}

$options = getopt('', ['source:', 'apply', 'dry-run', 'auth-export:']);
$apply = array_key_exists('apply', $options);
if ($apply && array_key_exists('dry-run', $options)) {
    throw new InvalidArgumentException('--apply and --dry-run cannot be used together.');
}
$sourcePath = $options['source'] ?? __DIR__ . '/../data/djangogirls.sqlite';
$sourcePath = realpath($sourcePath);
if ($sourcePath === false || !is_file($sourcePath)) {
    throw new RuntimeException('The selected SQLite source file was not found.');
}

$outputPath = $options['auth-export'] ?? null;
if ($apply && (!is_string($outputPath) || $outputPath === '')) {
    throw new RuntimeException('--auth-export with a path outside the repository is required with --apply.');
}

$repositoryRoot = realpath(__DIR__ . '/..');
if (is_string($outputPath)) {
    $outputDirectory = realpath(dirname($outputPath));
    if ($outputDirectory === false || !is_dir($outputDirectory)) {
        throw new RuntimeException('The Auth export directory must already exist.');
    }
    $outputPath = $outputDirectory . DIRECTORY_SEPARATOR . basename($outputPath);
    if (file_exists($outputPath)) {
        throw new RuntimeException('The Auth export file already exists; choose a new path.');
    }
    if (str_starts_with(strtolower($outputPath), strtolower($repositoryRoot . DIRECTORY_SEPARATOR))) {
        throw new RuntimeException('The Auth export must be written outside the repository.');
    }
}

$source = new PDO('sqlite:' . $sourcePath, null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::SQLITE_ATTR_OPEN_FLAGS => PDO::SQLITE_OPEN_READONLY,
]);
$source->exec('PRAGMA query_only = ON');

$availableTables = $source->query(
    "SELECT name FROM sqlite_master WHERE type = 'table'"
)->fetchAll(PDO::FETCH_COLUMN);
$availableTables = array_fill_keys($availableTables, true);
foreach (['users', 'events', 'event_registrations', 'resources', 'discussions', 'mentorship_requests', 'contact_messages'] as $requiredTable) {
    if (!isset($availableTables[$requiredTable])) {
        throw new RuntimeException('The selected SQLite file is missing required application tables.');
    }
}

$migratedTables = [
    'users',
    'events',
    'event_registrations',
    'resources',
    'discussions',
    'comments',
    'mentorship_requests',
    'notifications',
    'contact_messages',
    'roles',
    'member_profiles',
];
$rowsByTable = [];
foreach ($migratedTables as $table) {
    if (!isset($availableTables[$table])) {
        $rowsByTable[$table] = [];
        continue;
    }
    $rowsByTable[$table] = $source->query('SELECT * FROM "' . $table . '"')->fetchAll();
}

$usersByLegacyId = [];
$userIdsByEmail = [];
$authUsers = [];
$firestoreDocuments = [];
foreach ($rowsByTable['users'] as $user) {
    $legacyId = (string)$user['id'];
    $email = strtolower(trim((string)$user['email']));
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new RuntimeException('A source account has an invalid email; no records were imported.');
    }
    if (isset($userIdsByEmail[$email])) {
        throw new RuntimeException('Duplicate source account emails must be resolved before migration.');
    }
    $userIdsByEmail[$email] = true;
    $uid = 'pctih_user_' . $legacyId;
    $usersByLegacyId[$legacyId] = $uid;

    $passwordHash = (string)($user['password'] ?? '');
    if (!preg_match('~^\$2[aby]\$\d\d\$[./A-Za-z0-9]{53}$~', $passwordHash)) {
        throw new RuntimeException('A source account password hash is not a supported bcrypt hash.');
    }

    $userDocument = $user;
    unset($userDocument['password']);
    $userDocument['id'] = $uid;
    $userDocument['legacy_id'] = (int)$legacyId;
    $userDocument['email'] = $email;
    $userDocument['active'] = (int)($user['active'] ?? 1) === 1;
    $firestoreDocuments['users'][$uid] = $userDocument;

    $authUser = [
        'localId' => $uid,
        'email' => $email,
        'emailVerified' => false,
        'passwordHash' => base64_encode($passwordHash),
        'displayName' => (string)$user['full_name'],
        'disabled' => !$userDocument['active'],
    ];
    if (preg_match('/^\+[1-9]\d{1,14}$/', (string)($user['phone'] ?? ''))) {
        $authUser['phoneNumber'] = (string)$user['phone'];
    }
    $authUsers[] = $authUser;
}

$documentIds = [];
foreach (['events', 'resources', 'discussions', 'event_registrations', 'comments', 'mentorship_requests', 'notifications', 'contact_messages', 'roles', 'member_profiles'] as $table) {
    $documentIds[$table] = [];
    foreach ($rowsByTable[$table] as $row) {
        $documentIds[$table][(string)$row['id']] = 'legacy_' . $row['id'];
    }
}

foreach ($rowsByTable['events'] as $row) {
    $legacyId = (string)$row['id'];
    $documentId = $documentIds['events'][$legacyId];
    $row['legacy_id'] = (int)$legacyId;
    $row['id'] = $documentId;
    $firestoreDocuments['events'][$documentId] = $row;
}

foreach ($rowsByTable['resources'] as $row) {
    $legacyId = (string)$row['id'];
    $documentId = $documentIds['resources'][$legacyId];
    $row['legacy_id'] = (int)$legacyId;
    $row['id'] = $documentId;
    $row['published'] = (int)($row['published'] ?? 1) === 1;
    $firestoreDocuments['resources'][$documentId] = $row;
}

foreach ($rowsByTable['discussions'] as $row) {
    $legacyId = (string)$row['id'];
    $userId = (string)$row['user_id'];
    if (!isset($usersByLegacyId[$userId])) {
        throw new RuntimeException('A discussion refers to an account missing from the source database.');
    }
    $documentId = $documentIds['discussions'][$legacyId];
    $row['legacy_id'] = (int)$legacyId;
    $row['id'] = $documentId;
    $row['user_id'] = $usersByLegacyId[$userId];
    $firestoreDocuments['discussions'][$documentId] = $row;
}

foreach ($rowsByTable['event_registrations'] as $row) {
    $legacyId = (string)$row['id'];
    $eventId = (string)$row['event_id'];
    $userId = (string)$row['user_id'];
    if (!isset($documentIds['events'][$eventId], $usersByLegacyId[$userId])) {
        throw new RuntimeException('An event registration has a missing event or account reference.');
    }
    $documentId = $documentIds['event_registrations'][$legacyId];
    $row['legacy_id'] = (int)$legacyId;
    $row['id'] = $documentId;
    $row['event_id'] = $documentIds['events'][$eventId];
    $row['user_id'] = $usersByLegacyId[$userId];
    $firestoreDocuments['event_registrations'][$documentId] = $row;
}

foreach ($rowsByTable['comments'] as $row) {
    $legacyId = (string)$row['id'];
    $discussionId = (string)$row['discussion_id'];
    $userId = (string)$row['user_id'];
    if (!isset($documentIds['discussions'][$discussionId], $usersByLegacyId[$userId])) {
        throw new RuntimeException('A comment has a missing discussion or account reference.');
    }
    $documentId = $documentIds['comments'][$legacyId];
    $row['legacy_id'] = (int)$legacyId;
    $row['id'] = $documentId;
    $row['discussion_id'] = $documentIds['discussions'][$discussionId];
    $row['user_id'] = $usersByLegacyId[$userId];
    $firestoreDocuments['comments'][$documentId] = $row;
}

foreach ($rowsByTable['mentorship_requests'] as $row) {
    $legacyId = (string)$row['id'];
    $userId = (string)$row['member_id'];
    if (!isset($usersByLegacyId[$userId])) {
        throw new RuntimeException('A mentorship request refers to an account missing from the source database.');
    }
    $documentId = $documentIds['mentorship_requests'][$legacyId];
    $row['legacy_id'] = (int)$legacyId;
    $row['id'] = $documentId;
    $row['member_id'] = $usersByLegacyId[$userId];
    $firestoreDocuments['mentorship_requests'][$documentId] = $row;
}

foreach ($rowsByTable['notifications'] as $row) {
    $legacyId = (string)$row['id'];
    $userId = (string)$row['user_id'];
    if (!isset($usersByLegacyId[$userId])) {
        throw new RuntimeException('A notification refers to an account missing from the source database.');
    }
    $documentId = $documentIds['notifications'][$legacyId];
    $row['legacy_id'] = (int)$legacyId;
    $row['id'] = $documentId;
    $row['user_id'] = $usersByLegacyId[$userId];
    $row['is_read'] = (int)($row['is_read'] ?? 0) === 1;
    $firestoreDocuments['notifications'][$documentId] = $row;
}

foreach ($rowsByTable['member_profiles'] as $row) {
    $legacyId = (string)$row['id'];
    $userId = (string)$row['user_id'];
    if (!isset($usersByLegacyId[$userId])) {
        throw new RuntimeException('A member profile refers to an account missing from the source database.');
    }
    $documentId = $documentIds['member_profiles'][$legacyId];
    $row['legacy_id'] = (int)$legacyId;
    $row['id'] = $documentId;
    $row['user_id'] = $usersByLegacyId[$userId];
    $firestoreDocuments['member_profiles'][$documentId] = $row;
}

foreach ($rowsByTable['roles'] as $row) {
    $legacyId = (string)$row['id'];
    $documentId = $documentIds['roles'][$legacyId];
    $row['legacy_id'] = (int)$legacyId;
    $row['id'] = $documentId;
    $firestoreDocuments['roles'][$documentId] = $row;
}

foreach ($rowsByTable['contact_messages'] as $row) {
    $legacyId = (string)$row['id'];
    $documentId = 'legacy_' . $legacyId;
    $row['legacy_id'] = (int)$legacyId;
    $row['id'] = $documentId;
    $firestoreDocuments['contact_messages'][$documentId] = $row;
}

if ($apply) {
    $auth = firebase_admin_auth();
    foreach ($authUsers as $user) {
        try {
            $existingUid = $auth->getUser($user['localId']);
            if (strtolower((string)$existingUid->email) !== strtolower((string)$user['email'])) {
                throw new RuntimeException('A generated Firebase UID is already assigned to a different account.');
            }
        } catch (UserNotFound) {
            // This UID is available for import.
        }

        try {
            $existingUser = $auth->getUserByEmail($user['email']);
            if ($existingUser->uid !== $user['localId']) {
                throw new RuntimeException('An email already exists in Firebase Auth under a different UID.');
            }
        } catch (UserNotFound) {
            continue;
        }
    }

    $store = firestore_store();
    foreach ($firestoreDocuments as $collection => $documents) {
        foreach ($documents as $documentId => $fields) {
            $existingDocument = $store->get($collection, $documentId);
            if (
                $existingDocument !== null
                && firebase_migration_canonicalize($existingDocument) !== firebase_migration_canonicalize($fields)
            ) {
                throw new RuntimeException('An existing Firestore document conflicts with the SQLite migration; no records were overwritten.');
            }
        }
    }

    $counts = [];
    foreach ($firestoreDocuments as $collection => $documents) {
        foreach ($documents as $documentId => $fields) {
            $store->set($collection, $documentId, $fields);
        }
        $counts[$collection] = count($documents);
    }

    $json = json_encode(['users' => $authUsers], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
    if (file_put_contents($outputPath, $json, LOCK_EX) === false) {
        throw new RuntimeException('Firestore data was copied, but the Firebase Auth export could not be written.');
    }
    chmod($outputPath, 0600);

    echo "Firestore migration copy complete. SQL source was opened read-only and left unchanged.\n";
    foreach ($counts as $collection => $count) {
        echo $collection . ': ' . $count . PHP_EOL;
    }
    echo 'Auth import file (contains password hashes): ' . $outputPath . PHP_EOL;
    echo 'Import accounts with: firebase auth:import "' . $outputPath . '" --hash-algo=BCRYPT --project peoples-3a8f6' . PHP_EOL;
    exit(0);
}

echo "Dry run complete; no Firestore writes or Auth imports were performed.\n";
foreach ($firestoreDocuments as $collection => $documents) {
    echo $collection . ': ' . count($documents) . PHP_EOL;
}
echo "Sessions are intentionally not migrated; users will sign in again.\n";
