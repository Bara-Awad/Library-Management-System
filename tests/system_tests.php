<?php
/**
 * System tests: the whole stack (screen -> manager -> SQLite) through the
 * Router, exactly as a browser would use it (method, path, form data, session).
 *
 * Every case builds its own empty database, performs the listed steps and
 * records what really happened. Results go to tests/system_results.json.
 * Run:  php tests/system_tests.php
 */
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

use Lms\App;
use Lms\Control\LoanManager;
use Lms\Database\DatabaseManager;
use Lms\Response;
use Lms\Router;

/** A fresh application + database + "browser" (its session) for one case. */
final class Sys
{
    public array $session = [];

    public function __construct()
    {
        DatabaseManager::reset_instance();
        App::create(sys_get_temp_dir() . '/lms_sys_' . uniqid() . '.db', false);
    }

    public function send(string $method, string $path, array $post = []): Response
    {
        return (new Router())->handle($method, $path, $post, $this->session);
    }

    /** Send a request and follow one redirect, like a browser does. */
    public function follow(string $method, string $path, array $post = []): Response
    {
        $response = $this->send($method, $path, $post);
        return $response->location !== null ? $this->send('GET', $response->location) : $response;
    }

    public function librarian(): self
    {
        $this->send('POST', '/login', ['login_type' => 'librarian', 'username' => 'admin', 'password' => 'admin123']);
        return $this;
    }

    public function member(int $id): self
    {
        $this->send('POST', '/login', ['login_type' => 'member', 'member_id' => (string) $id]);
        return $this;
    }

    public function message(Response $response): string
    {
        return preg_match('/class="flash (?:success|error)"[^>]*>(.*?)<\/div>/s', $response->body, $m)
            ? html_entity_decode(trim($m[1]), ENT_QUOTES) : '(no message)';
    }

    public function count(string $table): int
    {
        return (int) DatabaseManager::get_instance()->query_one("SELECT COUNT(*) AS n FROM $table")['n'];
    }

    public function row(string $sql, array $params = []): ?array
    {
        return DatabaseManager::get_instance()->query_one($sql, $params);
    }

    public function add_book(string $title = 'Clean Code', string $isbn = '9780132350884'): int
    {
        return DatabaseManager::get_instance()->execute(
            "INSERT INTO books (title, author, isbn, category, publish_year, status) VALUES (?, 'Robert C. Martin', ?, 'Software', 2008, 'Available')",
            [$title, $isbn]
        );
    }

    public function add_member(string $name = 'Sara Ali', string $email = 'sara@example.com'): int
    {
        return DatabaseManager::get_instance()->execute(
            'INSERT INTO members (name, email, phone, join_date) VALUES (?, ?, ?, ?)',
            [$name, $email, '0599123456', date('Y-m-d')]
        );
    }
}

$cases = [];
/** Register one test case; the callable returns [actual result text, passed]. */
function define_case(string $function, string $steps, string $data, string $expected, callable $run): void
{
    global $cases;
    $cases[] = compact('function', 'steps', 'data', 'expected', 'run');
}

// ---------------------------------------------------------------- Login
define_case('Login', 'Open login page; enter librarian username and password; press Login.', 'admin / admin123',
    'Main Menu is displayed for the librarian.', function (Sys $s): array {
        $r = $s->send('POST', '/login', ['login_type' => 'librarian', 'username' => 'admin', 'password' => 'admin123']);
        $page = $s->send('GET', '/menu');
        $ok = $r->status === 302 && $r->location === '/menu'
            && str_contains($page->body, 'Welcome, Main Librarian (Librarian)');
        return ['Redirected to /menu; "Welcome, Main Librarian (Librarian)" shown.', $ok];
    });

define_case('Login', 'Enter a wrong password; press Login.', 'admin / wrong',
    'Login refused with an error message.', function (Sys $s): array {
        $r = $s->follow('POST', '/login', ['login_type' => 'librarian', 'username' => 'admin', 'password' => 'wrong']);
        $m = $s->message($r);
        return ["Login page stays; message: \"$m\"", $m === 'Invalid username or password.' && str_contains($r->body, 'Sign in')];
    });

define_case('Login', 'Enter a registered Member ID; press Continue as Member.', 'Member ID = 1 (Sara Ali)',
    'Main Menu is displayed for the member.', function (Sys $s): array {
        $s->add_member();
        $s->member(1);
        $page = $s->send('GET', '/menu');
        return ['Member menu shown: "Welcome, Sara Ali (Member)".', str_contains($page->body, 'Welcome, Sara Ali (Member)')];
    });

define_case('Login', 'Enter an unregistered Member ID; press Continue as Member.', 'Member ID = 999',
    'Error message; no session created.', function (Sys $s): array {
        $r = $s->follow('POST', '/login', ['login_type' => 'member', 'member_id' => '999']);
        $m = $s->message($r);
        return ["Login page stays; message: \"$m\"", $m === 'Member not found.' && !isset($s->session['role'])];
    });

define_case('Login', 'Open the Borrow page without logging in.', 'URL /borrow (no session)',
    'User is redirected to the login page.', function (Sys $s): array {
        $r = $s->send('GET', '/borrow');
        return ["HTTP {$r->status}, redirected to /login.", $r->status === 302 && $r->location === '/login'];
    });

define_case('Login', 'Leave username and password empty; press Login.', '(empty) / (empty)',
    'Login refused with an error message.', function (Sys $s): array {
        $r = $s->follow('POST', '/login', ['login_type' => 'librarian', 'username' => '', 'password' => '']);
        $m = $s->message($r);
        return ["Login page stays; message: \"$m\"", $m === 'Invalid username or password.'];
    });

// ----------------------------------------------------------- Borrow Book
define_case('Borrow Book', 'Librarian enters Member ID, selects an available book; presses Borrow.', 'Member ID = 1; Book #1',
    'Loan saved with due date = today + 14 days; book becomes Borrowed.', function (Sys $s): array {
        $s->librarian();
        $s->add_member();
        $s->add_book();
        $r = $s->follow('POST', '/borrow', ['member_id' => '1', 'book_id' => '1']);
        $loan = $s->row('SELECT * FROM loans WHERE loan_id = 1');
        $book = $s->row('SELECT status FROM books WHERE book_id = 1');
        $due = (new DateTimeImmutable('today'))->modify('+14 days')->format('Y-m-d');
        $ok = $loan !== null && $loan['due_date'] === $due && $book['status'] === 'Borrowed'
            && str_contains($s->message($r), 'Book borrowed successfully');
        return ["\"{$s->message($r)}\" Book status = {$book['status']}.", $ok];
    });

define_case('Borrow Book', 'Member (logged in by ID) selects an available book; presses Borrow.', 'Member ID = 1 (self-service); Book #1',
    'Loan recorded for the logged-in member.', function (Sys $s): array {
        $s->add_member();
        $s->add_book();
        $s->member(1);
        $r = $s->follow('POST', '/borrow', ['book_id' => '1']);
        $loan = $s->row('SELECT member_id FROM loans WHERE loan_id = 1');
        return ["\"{$s->message($r)}\" Loan member_id = {$loan['member_id']}.", $loan !== null && (int) $loan['member_id'] === 1];
    });

define_case('Borrow Book', 'Try to borrow a book that is already borrowed.', 'Book #1 (Borrowed by member 1); borrower: member 2',
    'Error message; no second loan is created.', function (Sys $s): array {
        $s->librarian();
        $s->add_member();
        $s->add_member('Omar Khaled', 'omar@example.com');
        $s->add_book();
        (new LoanManager())->borrow_book(1, 1);
        $r = $s->follow('POST', '/borrow', ['member_id' => '2', 'book_id' => '1']);
        return ["\"{$s->message($r)}\" Loans in database: {$s->count('loans')}.",
            str_contains($s->message($r), 'currently borrowed') && $s->count('loans') === 1];
    });

define_case('Borrow Book', 'Borrow a 4th book for a member who already holds 3 books.', 'Member ID = 1 with 3 active loans; Book #4',
    'Error message; loan limit is enforced.', function (Sys $s): array {
        $s->librarian();
        $s->add_member();
        for ($i = 1; $i <= 4; $i++) {
            $s->add_book("Book $i", "978013235{$i}884");
        }
        foreach ([1, 2, 3] as $book_id) {
            (new LoanManager())->borrow_book(1, $book_id);
        }
        $r = $s->follow('POST', '/borrow', ['member_id' => '1', 'book_id' => '4']);
        return ["\"{$s->message($r)}\" Loans in database: {$s->count('loans')}.",
            str_contains($s->message($r), 'already has 3') && $s->count('loans') === 3];
    });

define_case('Borrow Book', 'Librarian enters a Member ID that is not registered and selects an available book.', 'Member ID = 999; Book #1',
    'Error message; no loan is created.', function (Sys $s): array {
        $s->librarian();
        $s->add_book();
        $r = $s->follow('POST', '/borrow', ['member_id' => '999', 'book_id' => '1']);
        return ["\"{$s->message($r)}\" Loans in database: {$s->count('loans')}.",
            str_contains($s->message($r), 'Member not found') && $s->count('loans') === 0];
    });

$results = [];
foreach ($cases as $i => $case) {
    $id = sprintf('TC-%02d', $i + 1);
    try {
        [$actual, $ok] = ($case['run'])(new Sys());
    } catch (Throwable $error) {
        [$actual, $ok] = ['Exception: ' . $error->getMessage(), false];
    }
    $results[] = [
        'id' => $id, 'function' => $case['function'], 'steps' => $case['steps'], 'data' => $case['data'],
        'expected' => $case['expected'], 'actual' => $actual, 'status' => $ok ? 'Pass' : 'Fail',
    ];
    printf("%-6s %s  %-12s %s\n", $id, $ok ? 'PASS' : 'FAIL', $case['function'], $actual);
}
file_put_contents(__DIR__ . '/system_results.json', json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
$passed = count(array_filter($results, fn ($r) => $r['status'] === 'Pass'));
echo "\n$passed/" . count($results) . " system test cases passed\n";
exit($passed === count($results) ? 0 : 1);
