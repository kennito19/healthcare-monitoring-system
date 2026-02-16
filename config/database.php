<?php
/**
 * Database Configuration
 * Data Collection & Monitoring System (AI-Driven Healthcare)
 * Supports MySQL (local) and SQLite (deployment)
 */

// Detect environment
define('USE_SQLITE', !empty(getenv('USE_SQLITE')) || !empty(getenv('RENDER')));

// MySQL settings (local)
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'healthcare_monitoring');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', 'utf8mb4');

// SQLite path
define('SQLITE_PATH', __DIR__ . '/../data/healthcare.db');

function getDBConnection() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            if (USE_SQLITE) {
                $dbDir = dirname(SQLITE_PATH);
                if (!is_dir($dbDir)) mkdir($dbDir, 0777, true);
                $pdo = new PDO("sqlite:" . SQLITE_PATH, null, null, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);
                $pdo->exec("PRAGMA journal_mode=WAL");
                $pdo->exec("PRAGMA foreign_keys=ON");

                // Auto-initialize if tables don't exist
                $check = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='patients'");
                if (!$check->fetch()) {
                    initSQLiteDB($pdo);
                }
            } else {
                $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
                $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]);
            }
        } catch (PDOException $e) {
            die("Database connection failed: " . $e->getMessage());
        }
    }
    return $pdo;
}

function initSQLiteDB($pdo) {
    $sql = file_get_contents(__DIR__ . '/setup_sqlite.sql');
    $pdo->exec($sql);
}
