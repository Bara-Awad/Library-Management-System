<?php
/**
 * Database package: SQLite connectivity for the Library Management System.
 *
 * DatabaseManager follows the Singleton design pattern (Chapter 7): only one
 * object exists, so every manager class shares the same database connection.
 */
declare(strict_types=1);

namespace Lms\Database;

use PDO;
use PDOException;
use Throwable;

final class DatabaseManager
{
    private const SCHEMA = "
CREATE TABLE IF NOT EXISTS librarians (
    librarian_id  INTEGER PRIMARY KEY AUTOINCREMENT,
    username      TEXT NOT NULL UNIQUE,
    password_hash TEXT NOT NULL,
    full_name     TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS books (
    book_id      INTEGER PRIMARY KEY AUTOINCREMENT,
    title        TEXT NOT NULL,
    author       TEXT NOT NULL,
    isbn         TEXT NOT NULL UNIQUE,
    category     TEXT,
    publish_year INTEGER,
    status       TEXT NOT NULL DEFAULT 'Available'
                 CHECK (status IN ('Available', 'Borrowed'))
);
CREATE TABLE IF NOT EXISTS members (
    member_id  INTEGER PRIMARY KEY AUTOINCREMENT,
    name       TEXT NOT NULL,
    email      TEXT NOT NULL UNIQUE,
    phone      TEXT,
    join_date  TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS loans (
    loan_id     INTEGER PRIMARY KEY AUTOINCREMENT,
    book_id     INTEGER NOT NULL REFERENCES books(book_id),
    member_id   INTEGER NOT NULL REFERENCES members(member_id),
    borrow_date TEXT NOT NULL,
    due_date    TEXT NOT NULL,
    return_date TEXT
);";

    /** The single instance, created on first use. */
    private static ?DatabaseManager $_instance = null;

    public string $db_path;
    public PDO $connection;

    /** Private: use get_instance() instead. */
    private function __construct(string $db_path)
    {
        $this->db_path = $db_path;
        $this->connection = new PDO('sqlite:' . $db_path);
        $this->connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->connection->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->connection->exec('PRAGMA foreign_keys = ON');
        $this->connection->exec(self::SCHEMA);
    }

    /** Return the one DatabaseManager, creating it only if needed. */
    public static function get_instance(?string $db_path = null): self
    {
        if (self::$_instance === null) {
            $default = dirname(__DIR__, 2) . '/data/lms.db';
            if ($db_path === null && !is_dir(dirname($default))) {
                mkdir(dirname($default), 0777, true);
            }
            self::$_instance = new self($db_path ?? $default);
        }
        return self::$_instance;
    }

    /** Forget the instance (used by the automated tests). */
    public static function reset_instance(): void
    {
        self::$_instance = null;
    }

    /** Run INSERT/UPDATE/DELETE with parameters; return the new row id. */
    public function execute(string $sql, array $params = []): int
    {
        $statement = $this->connection->prepare($sql);
        $statement->execute($params);
        return (int) $this->connection->lastInsertId();
    }

    /**
     * Group several statements: all succeed or none is saved.
     * The result of $work is returned.
     */
    public function transaction(callable $work): mixed
    {
        $this->connection->beginTransaction();
        try {
            $result = $work($this);
            $this->connection->commit();
            return $result;
        } catch (Throwable $error) {
            $this->connection->rollBack();
            throw $error;
        }
    }

    /** Run a SELECT with parameters and return all rows. */
    public function query(string $sql, array $params = []): array
    {
        $statement = $this->connection->prepare($sql);
        $statement->execute($params);
        return $statement->fetchAll();
    }

    /** Run a SELECT and return the first row (or null). */
    public function query_one(string $sql, array $params = []): ?array
    {
        $rows = $this->query($sql, $params);
        return $rows[0] ?? null;
    }
}
