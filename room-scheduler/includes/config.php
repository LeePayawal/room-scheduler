<?php
session_start();

// ═══════════════════════════════════════════════════════════════════
// ADMIN CREDENTIALS
// ═══════════════════════════════════════════════════════════════════
define('ADMIN_USER', 'admin');
define('ADMIN_PASS', 'hcc2025');

// ═══════════════════════════════════════════════════════════════════
// MYSQL DATABASE SETTINGS — change these to match your server
// ═══════════════════════════════════════════════════════════════════
define('DB_HOST',    'localhost');
define('DB_PORT',    '3306');
define('DB_NAME',    'hcc_scheduler');
define('DB_USER',    'root');
define('DB_PASS',    '');          // blank by default in XAMPP
define('DB_CHARSET', 'utf8mb4');

// ═══════════════════════════════════════════════════════════════════
// UPLOAD PATHS
// ═══════════════════════════════════════════════════════════════════
define('UPLOADS_DIR', __DIR__ . '/../uploads/rooms/');
define('UPLOADS_URL', 'uploads/rooms/');

// ═══════════════════════════════════════════════════════════════════
// DATABASE CONNECTION
// ═══════════════════════════════════════════════════════════════════
function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        // Create uploads folder if missing
        if (!is_dir(UPLOADS_DIR)) mkdir(UPLOADS_DIR, 0755, true);

        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT
             . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            // Show a clean error instead of crashing
            die('
            <!DOCTYPE html><html><head>
            <meta charset="UTF-8">
            <title>Database Error</title>
            <style>
                body{font-family:sans-serif;background:#0a1628;color:#fff;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}
                .box{background:#1a3a6b;border:1px solid #c8a96e;border-radius:12px;padding:2.5rem;max-width:520px;text-align:center}
                h2{color:#c8a96e;margin-bottom:1rem}
                code{background:rgba(0,0,0,.3);padding:.8rem 1rem;border-radius:6px;display:block;margin:1rem 0;font-size:.85rem;text-align:left;white-space:pre-wrap}
                p{color:rgba(255,255,255,.65);font-size:.9rem;line-height:1.6}
            </style>
            </head><body><div class="box">
                <h2>⚠️ Database Connection Failed</h2>
                <p>Could not connect to MySQL. Please check your settings in <strong>includes/config.php</strong></p>
                <code>Host:     ' . DB_HOST . '
Database: ' . DB_NAME . '
User:     ' . DB_USER . '
Error:    ' . htmlspecialchars($e->getMessage()) . '</code>
                <p><strong>Steps to fix:</strong><br>
                1. Open phpMyAdmin and create a database named <strong>hcc_scheduler</strong><br>
                2. Edit <code>includes/config.php</code> and set the correct DB_USER and DB_PASS</p>
            </div></body></html>
            ');
        }

        initDB($pdo);
    }
    return $pdo;
}

// ═══════════════════════════════════════════════════════════════════
// CREATE TABLES (MySQL syntax — runs once, safe to re-run)
// ═══════════════════════════════════════════════════════════════════
function initDB($pdo) {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS classrooms (
            id          INT AUTO_INCREMENT PRIMARY KEY,
            name        VARCHAR(120)  NOT NULL,
            capacity    INT           DEFAULT 40,
            description TEXT,
            image_path  VARCHAR(255),
            floor       VARCHAR(80),
            features    VARCHAR(500),
            created_at  DATETIME      DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

        CREATE TABLE IF NOT EXISTS schedules (
            id           INT AUTO_INCREMENT PRIMARY KEY,
            classroom_id INT           NOT NULL,
            subject      VARCHAR(150)  NOT NULL,
            instructor   VARCHAR(120)  NOT NULL,
            section      VARCHAR(80)   NOT NULL,
            day_of_week  ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday') NOT NULL,
            start_time   TIME          NOT NULL,
            end_time     TIME          NOT NULL,
            color        VARCHAR(10)   DEFAULT '#1a3a6b',
            created_at   DATETIME      DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT fk_classroom
                FOREIGN KEY (classroom_id) REFERENCES classrooms(id)
                ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ");
}

// ═══════════════════════════════════════════════════════════════════
// AUTH HELPERS
// ═══════════════════════════════════════════════════════════════════
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}
function requireAdmin() {
    if (!isAdmin()) {
        header('Location: ../login.php');
        exit;
    }
}

// ═══════════════════════════════════════════════════════════════════
// CONFLICT CHECK
// ═══════════════════════════════════════════════════════════════════
function hasConflict($pdo, $classroom_id, $day, $start, $end, $exclude_id = null) {
    $sql    = "SELECT id FROM schedules
               WHERE classroom_id = ? AND day_of_week = ?
               AND NOT (end_time <= ? OR start_time >= ?)";
    $params = [$classroom_id, $day, $start, $end];
    if ($exclude_id) {
        $sql   .= " AND id != ?";
        $params[] = $exclude_id;
    }
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st->fetch() !== false;
}

// ═══════════════════════════════════════════════════════════════════
// PHOTO UPLOAD HELPER
// ═══════════════════════════════════════════════════════════════════
function handlePhotoUpload($input_name) {
    if (empty($_FILES[$input_name]['name'])) return null;

    $file    = $_FILES[$input_name];
    $allowed = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'image/gif'];

    if (!in_array($file['type'], $allowed))
        throw new Exception('Only JPG, PNG, WEBP, or GIF images are allowed.');
    if ($file['size'] > 5 * 1024 * 1024)
        throw new Exception('Image must be smaller than 5 MB.');
    if ($file['error'] !== UPLOAD_ERR_OK)
        throw new Exception('Upload failed (error code ' . $file['error'] . '). Please try again.');

    $ext      = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = 'room_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;

    if (!move_uploaded_file($file['tmp_name'], UPLOADS_DIR . $filename))
        throw new Exception('Could not save the uploaded photo. Check folder permissions.');

    return $filename;
}

// ═══════════════════════════════════════════════════════════════════
// ROOM IMAGE SRC HELPER
// ═══════════════════════════════════════════════════════════════════
function roomImgSrc($image_path, $prefix = '') {
    if (!$image_path)
        return 'https://images.unsplash.com/photo-1580582932707-520aed937b7b?w=800&q=80';
    return $prefix . UPLOADS_URL . htmlspecialchars($image_path);
}
?>
