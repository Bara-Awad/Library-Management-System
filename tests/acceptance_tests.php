<?php
/**
 * Acceptance tests: the real application is started with PHP's built-in web
 * server and used over HTTP with cookies, exactly as a browser does (open the
 * page, fill in the form, press the button, follow the redirect).
 * Results go to tests/acceptance_results.json.
 * Run:  php tests/acceptance_tests.php
 */
declare(strict_types=1);

$root = dirname(__DIR__);
$port = 8765;
$db_file = sys_get_temp_dir() . '/lms_acc_' . uniqid() . '.db';
$base = "http://127.0.0.1:$port";

// start the server (sample data is created by the application itself)
putenv('LMS_DB=' . $db_file);
$null = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
$process = proc_open(
    [PHP_BINARY, '-S', "127.0.0.1:$port", '-t', "$root/public"],
    [1 => ['file', $null, 'w'], 2 => ['file', $null, 'w']],
    $pipes,
    $root
);
for ($i = 0; $i < 50; $i++) {
    if (@fsockopen('127.0.0.1', $port)) {
        break;
    }
    usleep(100000);
}

/** One "browser": a cookie jar and the page it is looking at. */
final class Browser
{
    private string $jar;
    public string $page = '';

    public function __construct(private string $base)
    {
        $this->jar = tempnam(sys_get_temp_dir(), 'jar');
    }

    public function open(string $path, ?array $form = null): string
    {
        $ch = curl_init($this->base . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar,
        ]);
        if ($form !== null) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($form));
        }
        $this->page = (string) curl_exec($ch);
        curl_close($ch);
        return $this->page;
    }

    public function message(): string
    {
        return preg_match('/class="flash (?:success|error)"[^>]*>(.*?)<\/div>/s', $this->page, $m)
            ? html_entity_decode(trim($m[1]), ENT_QUOTES) : '(no message)';
    }

    public function sees(string $text): bool
    {
        return str_contains($this->page, $text);
    }
}

function book_status(string $db_file, string $title): string
{
    $pdo = new PDO('sqlite:' . $db_file);
    $st = $pdo->prepare('SELECT status FROM books WHERE title = ?');
    $st->execute([$title]);
    return (string) $st->fetchColumn();
}

function loan_count(string $db_file): int
{
    return (int) (new PDO('sqlite:' . $db_file))->query('SELECT COUNT(*) FROM loans')->fetchColumn();
}

$results = [];
function record(array &$results, string $scenario, string $steps, string $expected, string $actual, bool $ok): void
{
    $id = sprintf('AT-%02d', count($results) + 1);
    $results[] = ['id' => $id, 'scenario' => $scenario, 'steps' => $steps, 'expected' => $expected,
        'actual' => $actual, 'status' => $ok ? 'Pass' : 'Fail'];
    printf("%s %s %s\n", $id, $ok ? 'PASS' : 'FAIL', $actual);
}

// AT-01
$b = new Browser($base);
$b->open('/');
$b->open('/login', ['login_type' => 'librarian', 'username' => 'admin', 'password' => 'admin123']);
record($results, 'Librarian signs in', 'Open the system, enter admin / admin123, press Login.',
    'Main Menu is shown for the librarian.', 'Main Menu shown: "Welcome, Main Librarian (Librarian)".',
    $b->sees('Welcome, Main Librarian (Librarian)'));

// AT-02
$b = new Browser($base);
$b->open('/login', ['login_type' => 'librarian', 'username' => 'admin', 'password' => 'wrong']);
record($results, 'Login with a wrong password is refused', 'Enter admin and a wrong password; press Login.',
    'Error message; the login page stays open.', '"' . $b->message() . '" Login page still shown.',
    $b->message() === 'Invalid username or password.' && $b->sees('Sign in'));

// AT-03
$b = new Browser($base);
$b->open('/login', ['login_type' => 'member', 'member_id' => '1']);
record($results, 'Member signs in with the Member ID', 'Enter Member ID 1; press Continue as Member.',
    'Main Menu is shown for the member.', 'Main Menu shown: "Welcome, Sara Ali (Member)".',
    $b->sees('Welcome, Sara Ali (Member)'));

// AT-04 (the member of AT-03 is still logged in: use a new browser)
$b = new Browser($base);
$b->open('/login', ['login_type' => 'member', 'member_id' => '1']);
$b->open('/borrow');
$listed_before = $b->sees('Clean Code');
$b->open('/borrow', ['book_id' => '1']);
$status = book_status($db_file, 'Clean Code');
record($results, 'Member borrows an available book', 'Open Borrow; select Clean Code; press Borrow.',
    'Success message with the due date; book becomes Borrowed.',
    $b->message() . " Book status in database: $status.",
    $listed_before && str_starts_with($b->message(), 'Book borrowed successfully') && $status === 'Borrowed');

// AT-05
$b->open('/borrow');
record($results, 'Borrowed book is no longer offered', 'Open the Borrow page again and look at the list of books.',
    'Clean Code is not in the list of available books.',
    $b->sees('Clean Code') ? 'Clean Code is still listed.' : 'Clean Code is not listed among the available books.',
    !$b->sees('Clean Code'));

// AT-06
$b->open('/borrow', ['book_id' => '2']);
$b->open('/borrow', ['book_id' => '3']);
$b->open('/borrow', ['book_id' => '4']);
$loans = loan_count($db_file);
record($results, 'Member cannot borrow more than 3 books', 'Borrow two more books (3 in total); try to borrow a 4th.',
    'Error message; no fourth loan is saved.', $b->message() . " Loans in database: $loans.",
    $b->message() === 'Member already has 3 borrowed books.' && $loans === 3);

proc_terminate($process);
file_put_contents(__DIR__ . '/acceptance_results.json', json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
$passed = count(array_filter($results, fn ($r) => $r['status'] === 'Pass'));
echo "\n$passed/" . count($results) . " acceptance scenarios passed\n";
exit($passed === count($results) ? 0 : 1);
