<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/FirestoreRestClient.php';

$sourcePath = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'pctih-migration-' . bin2hex(random_bytes(8)) . '.sqlite';
$database = new PDO('sqlite:' . $sourcePath);
$database->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$database->exec("
    CREATE TABLE users (
        id INTEGER PRIMARY KEY, full_name TEXT NOT NULL, email TEXT NOT NULL, phone TEXT,
        password TEXT NOT NULL, location TEXT, interests TEXT, experience TEXT, bio TEXT,
        skills TEXT, avatar TEXT, role TEXT, active INTEGER, created_at TEXT
    );
    CREATE TABLE events (
        id INTEGER PRIMARY KEY, title TEXT, description TEXT, event_date TEXT, location TEXT,
        capacity INTEGER, status TEXT, image TEXT, created_at TEXT
    );
    CREATE TABLE event_registrations (
        id INTEGER PRIMARY KEY, event_id INTEGER, user_id INTEGER, status TEXT, created_at TEXT
    );
    CREATE TABLE resources (
        id INTEGER PRIMARY KEY, title TEXT, description TEXT, category TEXT, url TEXT,
        file_path TEXT, published INTEGER, created_at TEXT
    );
    CREATE TABLE discussions (
        id INTEGER PRIMARY KEY, user_id INTEGER, title TEXT, body TEXT, category TEXT,
        status TEXT, created_at TEXT
    );
    CREATE TABLE comments (
        id INTEGER PRIMARY KEY, discussion_id INTEGER, user_id INTEGER, body TEXT, created_at TEXT
    );
    CREATE TABLE mentorship_requests (
        id INTEGER PRIMARY KEY, member_id INTEGER, mentor_name TEXT, area TEXT, note TEXT,
        status TEXT, created_at TEXT
    );
    CREATE TABLE notifications (
        id INTEGER PRIMARY KEY, user_id INTEGER, message TEXT, is_read INTEGER, created_at TEXT
    );
    CREATE TABLE contact_messages (
        id INTEGER PRIMARY KEY, name TEXT, email TEXT, subject TEXT, message TEXT, created_at TEXT
    );
");
$insertUser = $database->prepare(
    'INSERT INTO users (id, full_name, email, password, role, active) VALUES (1, ?, ?, ?, ?, 1)'
);
$insertUser->execute([
    'Test User',
    'test@example.invalid',
    password_hash('test-password', PASSWORD_BCRYPT),
    'member',
]);
$database->exec("
    INSERT INTO events (id, title, status) VALUES (1, 'Test event', 'Upcoming');
    INSERT INTO event_registrations (id, event_id, user_id, status) VALUES (1, 1, 1, 'Registered');
    INSERT INTO resources (id, title, published) VALUES (1, 'Test resource', 1);
    INSERT INTO discussions (id, user_id, title, body, category, status)
        VALUES (1, 1, 'Test topic', 'Test body', 'General', 'Open');
    INSERT INTO comments (id, discussion_id, user_id, body) VALUES (1, 1, 1, 'Test comment');
    INSERT INTO mentorship_requests (id, member_id, status) VALUES (1, 1, 'Pending');
    INSERT INTO notifications (id, user_id, message, is_read) VALUES (1, 1, 'Test notice', 0);
    INSERT INTO contact_messages (id, name, email, message)
        VALUES (1, 'Test', 'contact@example.invalid', 'Test message');
");
$insertUser = null;
$database = null;
$sourceHash = hash_file('sha256', $sourcePath);

try {
    $migrationScript = realpath(__DIR__ . '/../scripts/migrate_sqlite_to_firebase.php');
    $command = escapeshellarg(PHP_BINARY)
        . ' -d extension=sodium '
        . escapeshellarg($migrationScript)
        . ' --source=' . escapeshellarg($sourcePath);
    $process = proc_open($command, [
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ], $pipes);
    if (!is_resource($process)) {
        throw new RuntimeException('Could not launch the migration dry run.');
    }

    $output = stream_get_contents($pipes[1]);
    $errors = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);
    if ($exitCode !== 0) {
        throw new RuntimeException('Migration dry run failed: ' . $errors . $output);
    }
    foreach ([
        'users: 1',
        'events: 1',
        'event_registrations: 1',
        'resources: 1',
        'discussions: 1',
        'comments: 1',
        'mentorship_requests: 1',
        'notifications: 1',
        'contact_messages: 1',
        'Dry run complete; no Firestore writes or Auth imports were performed.',
    ] as $expectedOutput) {
        if (!str_contains($output, $expectedOutput)) {
            throw new RuntimeException('Migration dry run did not report the expected results.');
        }
    }
    if (str_contains($output, 'test@example.invalid') || hash_file('sha256', $sourcePath) !== $sourceHash) {
        throw new RuntimeException('Migration dry run exposed account data or changed the SQLite source.');
    }
} finally {
    if (is_file($sourcePath)) {
        unlink($sourcePath);
    }
}

$fields = [
    'name' => 'example',
    'active' => true,
    'count' => 3,
    'score' => 1.5,
    'tags' => ['php', 'firebase'],
    'metadata' => ['source' => 'sqlite'],
    'optional' => null,
];
if (FirestoreRestClient::decodeFields(FirestoreRestClient::encodeFields($fields)) !== $fields) {
    throw new RuntimeException('Firestore value encoding did not round-trip.');
}

echo "Firebase migration and Firestore codec tests passed.\n";
