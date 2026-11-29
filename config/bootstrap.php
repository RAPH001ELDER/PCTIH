<?php
declare(strict_types=1);

function firebase_backend_enabled(): bool
{
    return strtolower((string)getenv('PCTIH_DATA_BACKEND')) === 'firebase';
}

if (firebase_backend_enabled()) {
    require_once __DIR__ . '/firestore_repository.php';
    require_once __DIR__ . '/FirestoreSessionHandler.php';
    if (!session_set_save_handler(
        new FirestoreSessionHandler(firestore_store(), (int)ini_get('session.gc_maxlifetime')),
        true
    )) {
        throw new RuntimeException('Unable to configure Firestore-backed sessions.');
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('pctih_session');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => (
            ($_SERVER['HTTPS'] ?? '') === 'on'
            || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'
        ),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
} else {
    require_once __DIR__ . '/database.php';
    $db = database();
    if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
        require_once __DIR__ . '/DatabaseSessionHandler.php';
        if (!session_set_save_handler(new DatabaseSessionHandler($db, (int)ini_get('session.gc_maxlifetime')), true)) {
            throw new RuntimeException('Unable to configure database-backed sessions.');
        }
    }
}
if (!session_start()) {
    throw new RuntimeException('Unable to start the session.');
}

function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function baseUrl(): string { return rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/'); }
function redirect(string $path): void { header('Location: ' . $path); exit; }
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_validate(): void {
    if (($_POST['csrf'] ?? '') !== ($_SESSION['csrf'] ?? '')) {
        http_response_code(403); exit('Invalid request token.');
    }
}
function is_logged_in(): bool { return !empty($_SESSION['user']); }
function require_login(): void { if (!is_logged_in()) redirect('/auth/login.php'); }
function require_admin(): void {
    require_login();
    if (($_SESSION['user']['role'] ?? '') !== 'admin') {
        http_response_code(403); exit('Administrator access required.');
    }
}
function current_user(): array { return $_SESSION['user'] ?? []; }

function init_database(PDO $db): void {
    $db->exec("CREATE TABLE IF NOT EXISTS users (
      id INTEGER PRIMARY KEY AUTOINCREMENT, full_name TEXT NOT NULL, email TEXT UNIQUE NOT NULL,
      phone TEXT, password TEXT NOT NULL, location TEXT, interests TEXT, experience TEXT,
      bio TEXT, skills TEXT, avatar TEXT, role TEXT DEFAULT 'member', active INTEGER DEFAULT 1,
      created_at TEXT DEFAULT CURRENT_TIMESTAMP
    )");
    $db->exec("CREATE TABLE IF NOT EXISTS events (
      id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT NOT NULL, description TEXT,
      event_date TEXT, location TEXT, capacity INTEGER DEFAULT 50, status TEXT DEFAULT 'Upcoming',
      image TEXT, created_at TEXT DEFAULT CURRENT_TIMESTAMP
    )");
    $db->exec("CREATE TABLE IF NOT EXISTS event_registrations (
      id INTEGER PRIMARY KEY AUTOINCREMENT, event_id INTEGER NOT NULL, user_id INTEGER NOT NULL,
      status TEXT DEFAULT 'Registered', created_at TEXT DEFAULT CURRENT_TIMESTAMP,
      UNIQUE(event_id,user_id)
    )");
    $db->exec("CREATE TABLE IF NOT EXISTS resources (
      id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT NOT NULL, description TEXT, category TEXT,
      url TEXT, file_path TEXT, published INTEGER DEFAULT 1, created_at TEXT DEFAULT CURRENT_TIMESTAMP
    )");
    $db->exec("CREATE TABLE IF NOT EXISTS discussions (
      id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL, title TEXT NOT NULL,
      body TEXT NOT NULL, category TEXT DEFAULT 'General', status TEXT DEFAULT 'Open',
      created_at TEXT DEFAULT CURRENT_TIMESTAMP
    )");
    $db->exec("CREATE TABLE IF NOT EXISTS comments (
      id INTEGER PRIMARY KEY AUTOINCREMENT, discussion_id INTEGER NOT NULL, user_id INTEGER NOT NULL,
      body TEXT NOT NULL, created_at TEXT DEFAULT CURRENT_TIMESTAMP
    )");
    $db->exec("CREATE TABLE IF NOT EXISTS mentorship_requests (
      id INTEGER PRIMARY KEY AUTOINCREMENT, member_id INTEGER NOT NULL, mentor_name TEXT,
      area TEXT, note TEXT, status TEXT DEFAULT 'Pending', created_at TEXT DEFAULT CURRENT_TIMESTAMP
    )");
    $db->exec("CREATE TABLE IF NOT EXISTS notifications (
      id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NOT NULL, message TEXT NOT NULL,
      is_read INTEGER DEFAULT 0, created_at TEXT DEFAULT CURRENT_TIMESTAMP
    )");
    $db->exec("CREATE TABLE IF NOT EXISTS contact_messages (
      id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, email TEXT NOT NULL,
      subject TEXT, message TEXT NOT NULL, created_at TEXT DEFAULT CURRENT_TIMESTAMP
    )");

    $count = (int)$db->query("SELECT COUNT(*) FROM users")->fetchColumn();
    if ($count === 0) {
        $adminHash = password_hash('Admin@123', PASSWORD_DEFAULT);
        $memberHash = password_hash('Member@123', PASSWORD_DEFAULT);
        $stmt = $db->prepare("INSERT INTO users(full_name,email,password,location,interests,experience,bio,skills,role) VALUES(?,?,?,?,?,?,?,?,?)");
        $stmt->execute(['Admin User','admin@pctih.sl',$adminHash,'Freetown','Technology and Innovation','Advanced','PCTIH platform administrator','ICT, Web Development, Leadership','admin']);
        $stmt->execute(['Amina Sesay','member@pctih.sl',$memberHash,'Freetown','Web Development, Digital Skills','Complete Beginner','Aspiring technology learner exploring practical digital skills.','ICT Foundations, HTML, CSS','member']);
    }
    $db->prepare("UPDATE users SET email=? WHERE email=?")->execute(['admin@pctih.sl','admin@djangogirls.sl']);
    $db->prepare("UPDATE users SET email=? WHERE email=?")->execute(['member@pctih.sl','member@djangogirls.sl']);
    $db->exec("UPDATE events SET title='Practical Web Development Workshop', description='Build and publish a responsive website using HTML, CSS and JavaScript.', location='Freetown / PCTIH Training Venue' WHERE title LIKE 'Python & Django Starter Workshop'");
    $db->exec("UPDATE events SET title='Technology Learning Community Meetup', description='Share ideas, meet mentors and explore practical technology pathways.', location='Online' WHERE title LIKE 'Women in Tech Community Meetup'");
    $db->exec("UPDATE events SET title='ICT and Computer Skills Lab', description='Practise essential computer and digital literacy skills in a hands-on session.', location='Freetown / PCTIH Training Venue' WHERE title='HTML & CSS Build Lab'");
    $db->exec("UPDATE resources SET title='Cybersecurity Fundamentals', description='Learn core concepts for safer use of networks and digital systems.', category='Cybersecurity', url='https://www.coursera.org/browse/information-technology/security' WHERE title='Django Girls Tutorial'");
    $db->exec("UPDATE discussions SET title='Welcome to PCTIH', body='Hello everyone! I am excited to learn practical technology skills and meet mentors in Sierra Leone.', category='Introductions' WHERE title LIKE 'Welcome to the community'");
    $eventCount = (int)$db->query("SELECT COUNT(*) FROM events")->fetchColumn();
    if ($eventCount === 0) {
        $db->exec("INSERT INTO events(title,description,event_date,location,capacity,status) VALUES
          ('Practical Web Development Workshop','Build and publish a responsive website using HTML, CSS and JavaScript.','2026-12-12 10:00:00','Freetown / PCTIH Training Venue',40,'Registration Open'),
          ('Technology Learning Community Meetup','Share ideas, meet mentors and explore practical technology pathways.','2026-12-19 15:00:00','Online',100,'Upcoming'),
          ('ICT and Computer Skills Lab','Practise essential computer and digital literacy skills in a hands-on session.','2027-01-16 09:30:00','Freetown / PCTIH Training Venue',35,'Upcoming')");
        $db->exec("INSERT INTO resources(title,description,category,url,published) VALUES
          ('HTML and CSS Foundations','A beginner-friendly guide to building accessible web pages.','HTML & CSS','https://developer.mozilla.org/docs/Learn',1),
          ('Python for Absolute Beginners','Learn variables, loops, functions and practical problem solving.','Python','https://www.python.org/about/gettingstarted/',1),
          ('Cybersecurity Fundamentals','Learn core concepts for safer use of networks and digital systems.','Cybersecurity','https://www.coursera.org/browse/information-technology/security',1),
          ('Digital and Career Skills','Planning practical learning and professional development in technology.','Career Development','https://www.w3schools.com/',1)");
        $memberId = (int)$db->query("SELECT id FROM users WHERE email='member@pctih.sl'")->fetchColumn();
        $db->prepare("INSERT INTO discussions(user_id,title,body,category) VALUES(?,?,?,?)")->execute([$memberId,'Welcome to the community','Hello everyone! I am excited to learn web development and meet mentors in Sierra Leone.','Introductions']);
    }
}
if (!firebase_backend_enabled() && $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
    init_database($db);
}
