<?php
/**
 * Unit tests of the classes used by UC-01 Login and UC-07 Borrow Book.
 * Every test starts with a new empty database.
 * Run:  php tests/unit_tests.php
 */
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/TestCase.php';

use Lms\AppLogin\AuthManager;
use Lms\Control\BookManager;
use Lms\Control\BusinessError;
use Lms\Control\LoanManager;
use Lms\Database\DatabaseManager;
use Lms\Encryption\PasswordEncryptor;
use Lms\Entities\Book;
use Lms\Entities\Loan;

function add_book(string $title = 'Clean Code', string $isbn = '9780132350884'): int
{
    return DatabaseManager::get_instance()->execute(
        "INSERT INTO books (title, author, isbn, category, publish_year, status)"
        . " VALUES (?, 'Author', ?, 'Software', 2008, 'Available')",
        [$title, $isbn]
    );
}

function add_member(string $name = 'Sara Ali', string $email = 'sara@example.com'): int
{
    return DatabaseManager::get_instance()->execute(
        "INSERT INTO members (name, email, phone, join_date) VALUES (?, ?, '0599123456', '2026-01-01')",
        [$name, $email]
    );
}

abstract class BaseCase extends TestCase
{
    protected function set_up(): void
    {
        DatabaseManager::reset_instance();
        DatabaseManager::get_instance(sys_get_temp_dir() . '/lms_unit_' . uniqid() . '.db');
    }

    protected function tear_down(): void
    {
        DatabaseManager::reset_instance();
    }
}

final class TestDatabaseManager extends BaseCase
{
    public function test_singleton_returns_same_object(): void
    {
        $this->assert_true(DatabaseManager::get_instance() === DatabaseManager::get_instance());
    }

    public function test_transaction_rolls_back_on_error(): void
    {
        $db = DatabaseManager::get_instance();
        $this->assert_throws(RuntimeException::class, function () use ($db) {
            $db->transaction(function () {
                add_member();
                throw new RuntimeException('simulated failure');
            });
        });
        $this->assert_equal([], $db->query('SELECT * FROM members'));
    }
}

final class TestPasswordEncryptor extends TestCase
{
    public function test_verify_correct_and_wrong_password(): void
    {
        $hash = PasswordEncryptor::hash_password('secret1');
        $this->assert_true(PasswordEncryptor::verify_password($hash, 'secret1'));
        $this->assert_false(PasswordEncryptor::verify_password($hash, 'other'));
    }

    public function test_same_password_gives_different_hashes(): void
    {
        $this->assert_not_equal(PasswordEncryptor::hash_password('abc12345'), PasswordEncryptor::hash_password('abc12345'));
    }
}

final class TestEntities extends BaseCase
{
    public function test_book_availability(): void
    {
        $this->assert_true((new Book('T', 'A', '1'))->is_available());
        $this->assert_false((new Book('T', 'A', '1', '', null, 'Borrowed'))->is_available());
    }
}

final class TestAuthManager extends BaseCase
{
    protected function set_up(): void
    {
        parent::set_up();
        DatabaseManager::get_instance()->execute(
            'INSERT INTO librarians (username, password_hash, full_name) VALUES (?, ?, ?)',
            ['admin', PasswordEncryptor::hash_password('admin123'), 'Main Librarian']
        );
        add_member();
    }

    public function test_librarian_login_ok(): void
    {
        $this->assert_equal('admin', (new AuthManager())->login_librarian('admin', 'admin123')->username);
    }

    public function test_sql_injection_text_is_plain_data(): void
    {
        $this->assert_throws(BusinessError::class, fn () => (new AuthManager())->login_librarian("' OR '1'='1", 'x'));
    }
}

final class TestLoanManager extends BaseCase
{
    private int $member;
    private int $book;

    protected function set_up(): void
    {
        parent::set_up();
        $this->member = add_member();
        $this->book = add_book();
    }

    public function test_borrow_sets_due_date_and_status(): void
    {
        $loan = (new LoanManager())->borrow_book($this->member, $this->book);
        $this->assert_equal((new DateTimeImmutable('today'))->modify('+14 days')->format('Y-m-d'), $loan->due_date);
        $this->assert_equal('Borrowed', (new BookManager())->get_book($this->book)->status);
    }

    public function test_max_three_loans(): void
    {
        for ($i = 0; $i < 3; $i++) {
            (new LoanManager())->borrow_book($this->member, add_book("T$i", '978013235' . ($i + 1) . '884'));
        }
        $this->assert_throws(BusinessError::class, fn () => (new LoanManager())->borrow_book($this->member, $this->book));
    }

    public function test_failed_borrow_saves_nothing(): void
    {
        (new LoanManager())->borrow_book($this->member, $this->book);
        $other = add_member('Omar', 'omar@example.com');
        $this->assert_throws(BusinessError::class, fn () => (new LoanManager())->borrow_book($other, $this->book));
        $this->assert_equal(1, (int) DatabaseManager::get_instance()->query_one('SELECT COUNT(*) AS n FROM loans')['n']);
    }
}

if (PHP_SAPI === 'cli' && realpath($_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    $results = [];
    foreach ([TestDatabaseManager::class, TestPasswordEncryptor::class, TestEntities::class,
              TestAuthManager::class, TestLoanManager::class] as $class) {
        $results[substr($class, 4)] = TestCase::run_class($class);
    }
    file_put_contents(__DIR__ . '/unit_results.json', json_encode($results, JSON_PRETTY_PRINT));
    $total = array_sum(array_column($results, 'tests'));
    $ok = array_sum(array_column($results, 'passed'));
    foreach ($results as $name => $r) {
        echo str_pad($name, 20) . "{$r['passed']}/{$r['tests']}\n";
    }
    echo "$ok/$total unit tests passed\n";
    exit($ok === $total ? 0 : 1);
}
