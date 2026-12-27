<?php
/** Application start-up: prepares the database (default account, sample data). */
declare(strict_types=1);

namespace Lms;

use Lms\Database\DatabaseManager;
use Lms\Encryption\PasswordEncryptor;

final class App
{
    /** Open the database; create the default librarian and, if asked, sample data. */
    public static function create(?string $db_path = null, bool $seed = true): DatabaseManager
    {
        $db = DatabaseManager::get_instance($db_path);
        if ($db->query_one('SELECT 1 FROM librarians LIMIT 1') === null) {
            $db->execute(
                'INSERT INTO librarians (username, password_hash, full_name) VALUES (?, ?, ?)',
                ['admin', PasswordEncryptor::hash_password('admin123'), 'Main Librarian']
            );
        }
        if ($seed && $db->query_one('SELECT 1 FROM books LIMIT 1') === null) {
            self::seed_sample_data($db);
        }
        return $db;
    }

    /**
     * Sample books and members, so the Borrow Book use case can be tried
     * (the screens that add books and members are not implemented).
     */
    public static function seed_sample_data(DatabaseManager $db): void
    {
        $books = [
            ['Clean Code', 'Robert C. Martin', '9780132350884', 'Software', 2008],
            ['Software Engineering', 'Ian Sommerville', '9780133943030', 'Software', 2016],
            ['Database System Concepts', 'Abraham Silberschatz', '9780078022159', 'Databases', 2019],
            ['Computer Networking', 'James F. Kurose', '9780136681557', 'Networks', 2021],
            ['Introduction to Algorithms', 'Thomas H. Cormen', '9780262046305', 'Algorithms', 2022],
        ];
        foreach ($books as [$title, $author, $isbn, $category, $year]) {
            $db->execute(
                "INSERT INTO books (title, author, isbn, category, publish_year, status)"
                . " VALUES (?, ?, ?, ?, ?, 'Available')",
                [$title, $author, $isbn, $category, $year]
            );
        }
        $members = [
            ['Sara Ali', 'sara@example.com', '0599123456'],
            ['Omar Khaled', 'omar@example.com', '0598111222'],
        ];
        foreach ($members as [$name, $email, $phone]) {
            $db->execute(
                'INSERT INTO members (name, email, phone, join_date) VALUES (?, ?, ?, ?)',
                [$name, $email, $phone, date('Y-m-d')]
            );
        }
    }
}
