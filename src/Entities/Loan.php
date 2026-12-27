<?php
/** Entities package: one borrowing operation. */
declare(strict_types=1);

namespace Lms\Entities;

final class Loan
{
    public function __construct(
        public int $loan_id,
        public int $book_id,
        public int $member_id,
        public string $borrow_date,
        public string $due_date,
        public ?string $return_date = null
    ) {
    }

    /** Build a Loan from a database row. */
    public static function from_row(array $row): self
    {
        return new self(
            (int) $row['loan_id'],
            (int) $row['book_id'],
            (int) $row['member_id'],
            $row['borrow_date'],
            $row['due_date'],
            $row['return_date']
        );
    }

    /** A loan is active until the book is returned. */
    public function is_active(): bool
    {
        return $this->return_date === null;
    }
}
