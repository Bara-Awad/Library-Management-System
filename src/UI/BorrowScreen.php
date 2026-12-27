<?php
/** UI package: the page where a book is borrowed (boundary class BorrowScreen). */
declare(strict_types=1);

namespace Lms\UI;

use Lms\Control\BookManager;
use Lms\Control\BusinessError;
use Lms\Control\LoanManager;

final class BorrowScreen
{
    /** List the Available books and show the borrow form. */
    public function show_available_books(array &$session): string
    {
        $books = (new BookManager())->search_books('Available');
        return View::render('borrow', ['books' => $books, 'loan_days' => LoanManager::LOAN_DAYS], $session);
    }

    /** Send the request to LoanManager and show the result. */
    public function submit(array $post, array &$session): void
    {
        $member_id = $session['role'] === 'member'
            ? (string) ($session['member_id'] ?? '')
            : trim((string) ($post['member_id'] ?? ''));
        $book_id = trim((string) ($post['book_id'] ?? ''));
        if (!ctype_digit($member_id) || !ctype_digit($book_id)) {
            $this->show_message('error', 'Member ID and Book ID must be numbers.', $session);
            return;
        }
        try {
            $loan = (new LoanManager())->borrow_book((int) $member_id, (int) $book_id);
            $this->show_message('success', 'Book borrowed successfully. Due date: ' . $loan->due_date, $session);
        } catch (BusinessError $error) {
            $this->show_message('error', $error->getMessage(), $session);
        }
    }

    /** Show the due date or the error. */
    public function show_message(string $category, string $message, array &$session): void
    {
        View::flash($session, $category, $message);
    }
}
