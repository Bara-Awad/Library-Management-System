<?php
/** Control package: UC-07 Borrow Book. */
declare(strict_types=1);

namespace Lms\Control;

use DateInterval;
use DateTimeImmutable;
use Lms\Database\DatabaseManager;
use Lms\Entities\Loan;

final class LoanManager
{
    /** Business rule: books a member may hold at once. */
    public const MAX_ACTIVE_LOANS = 3;
    /** Business rule: loan period in days. */
    public const LOAN_DAYS = 14;

    private DatabaseManager $db;

    public function __construct()
    {
        $this->db = DatabaseManager::get_instance();
    }

    /**
     * Create a loan after checking the member, the book and the loan limit;
     * the book becomes Borrowed.
     */
    public function borrow_book(int $member_id, int $book_id, ?DateTimeImmutable $today = null): Loan
    {
        $today = $today ?? new DateTimeImmutable('today');
        $member = (new MemberManager())->get_member($member_id);
        $book = (new BookManager())->get_book($book_id);
        if (!$book->is_available()) {
            throw new BusinessError('This book is currently borrowed.');
        }
        $row = $this->db->query_one(
            'SELECT COUNT(*) AS n FROM loans WHERE member_id = ? AND return_date IS NULL',
            [$member->member_id]
        );
        if ((int) $row['n'] >= self::MAX_ACTIVE_LOANS) {
            throw new BusinessError('Member already has ' . self::MAX_ACTIVE_LOANS . ' borrowed books.');
        }
        $borrow_date = $today->format('Y-m-d');
        $due_date = $today->add(new DateInterval('P' . self::LOAN_DAYS . 'D'))->format('Y-m-d');
        // loan + status change are saved together or not at all
        $loan_id = $this->db->transaction(function (DatabaseManager $db) use ($book, $member, $borrow_date, $due_date) {
            $id = $db->execute(
                'INSERT INTO loans (book_id, member_id, borrow_date, due_date) VALUES (?, ?, ?, ?)',
                [$book->book_id, $member->member_id, $borrow_date, $due_date]
            );
            $db->execute("UPDATE books SET status = 'Borrowed' WHERE book_id = ?", [$book->book_id]);
            return $id;
        });
        return new Loan($loan_id, $book->book_id, $member->member_id, $borrow_date, $due_date);
    }
}
