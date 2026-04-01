<?php
/**
 * Database connection (PDO singleton).
 * Supports SQLite (development) and MySQL (production) via DB_DRIVER in config.php.
 */

require_once dirname(__DIR__) . '/config.php';

function db(): PDO
{
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        if (DB_DRIVER === 'sqlite') {
            // Ensure the database directory exists
            $dir = dirname(DB_FILE);
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            $isNew = !file_exists(DB_FILE);
            $pdo   = new PDO('sqlite:' . DB_FILE, null, null, $options);

            // SQLite performance pragmas
            $pdo->exec('PRAGMA journal_mode = WAL;');
            $pdo->exec('PRAGMA foreign_keys = ON;');

            // Create schema on first run; always seed to pick up new settings rows
            if ($isNew) {
                initSqliteSchema($pdo);
            } else {
                require_once dirname(__DIR__) . '/includes/settings.php';
                seedDefaultSettings($pdo);
            }

        } else {
            // MySQL / MariaDB
            $dsn = sprintf(
                'mysql:host=%s;dbname=%s;charset=%s',
                DB_HOST, DB_NAME, DB_CHARSET
            );
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        }

    } catch (PDOException $e) {
        if (APP_ENV === 'development') {
            die('Database connection failed: ' . $e->getMessage());
        }
        die('Database connection failed. Please try again later.');
    }

    return $pdo;
}

/**
 * Create the SQLite schema from scratch.
 * Called automatically the first time the .sqlite file is created.
 */
function initSqliteSchema(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id         INTEGER PRIMARY KEY AUTOINCREMENT,
            email      TEXT    NOT NULL UNIQUE,
            password   TEXT    NOT NULL,
            created_at TEXT    NOT NULL DEFAULT (datetime('now'))
        );

        CREATE TABLE IF NOT EXISTS jobs (
            id                INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id           INTEGER  NULL,
            reference         TEXT     NOT NULL UNIQUE,
            service_type      TEXT     NOT NULL CHECK(service_type IN ('translation','interpretation','coaching','voiceover','equipment')),
            category          TEXT     NOT NULL DEFAULT 'general',
            source_language   TEXT     NOT NULL DEFAULT 'en',
            target_language   TEXT     NOT NULL DEFAULT 'fr',
            word_count        INTEGER  NOT NULL DEFAULT 0,
            quantity          REAL     NOT NULL DEFAULT 1,
            rate              REAL     NOT NULL DEFAULT 0,
            price             REAL     NOT NULL DEFAULT 0,   -- minimum / confirmed price
            price_max         REAL     NOT NULL DEFAULT 0,   -- maximum of range (0 = fixed price)
            status            TEXT     NOT NULL DEFAULT 'pending'
                              CHECK(status IN ('pending','paid','processing','completed','cancelled')),
            payment_status    TEXT     NOT NULL DEFAULT 'unpaid'
                              CHECK(payment_status IN ('unpaid','paid','refunded')),
            payment_ref       TEXT     NULL,
            client_email      TEXT     NOT NULL,
            file_path         TEXT     NULL,
            original_filename TEXT     NULL,
            output_path       TEXT     NULL,
            notes             TEXT     NULL,
            created_at        TEXT     NOT NULL DEFAULT (datetime('now')),
            updated_at        TEXT     NOT NULL DEFAULT (datetime('now')),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
        );

        CREATE INDEX IF NOT EXISTS idx_jobs_status       ON jobs(status);
        CREATE INDEX IF NOT EXISTS idx_jobs_client_email ON jobs(client_email);
        CREATE INDEX IF NOT EXISTS idx_jobs_created_at   ON jobs(created_at);

        CREATE TABLE IF NOT EXISTS settings (
            key        TEXT PRIMARY KEY,
            value      TEXT NOT NULL DEFAULT '',
            label      TEXT NOT NULL DEFAULT '',
            group_name TEXT NOT NULL DEFAULT 'general',
            type       TEXT NOT NULL DEFAULT 'text'
        );

        CREATE TABLE IF NOT EXISTS page_views (
            id         INTEGER PRIMARY KEY AUTOINCREMENT,
            page       TEXT NOT NULL,
            referrer   TEXT NOT NULL DEFAULT '',
            ip_hash    TEXT NOT NULL DEFAULT '',
            created_at TEXT NOT NULL DEFAULT (datetime('now'))
        );

        CREATE INDEX IF NOT EXISTS idx_pv_created_at ON page_views(created_at);
        CREATE INDEX IF NOT EXISTS idx_pv_page       ON page_views(page);
    ");

    // Seed default CMS content
    require_once dirname(__DIR__) . '/includes/settings.php';
    seedDefaultSettings($pdo);
}
