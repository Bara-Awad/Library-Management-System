<?php
/** Control package: reads books (used by UC-07 Borrow Book). */
declare(strict_types=1);

namespace Lms\Control;

use Lms\Database\DatabaseManager;
use Lms\Entities\Book;

final class BookManager
{
    private DatabaseManager $db;

    public function __construct()
    {
        $this->db = DatabaseManager::get_instance();
    }

    /** Return one Book or throw BusinessError. */
    public function get_book(int $book_id): Book
    {
        $row = $this->db->query_one('SELECT * FROM books WHERE book_id = ?', [$book_id]);
        if ($row === null) {
            throw new BusinessError('Book not found.');
        }
        return Book::from_row($row);
    }

    /** Return the books, optionally only the Available/Borrowed ones. */
    public function search_books(string $status = ''): array
    {
        $sql = 'SELECT * FROM books';
        $params = [];
        if ($status === 'Available' || $status === 'Borrowed') {
            $sql .= ' WHERE status = ?';
            $params[] = $status;
        }
        return array_map(
            fn (array $row) => Book::from_row($row),
            $this->db->query($sql . ' ORDER BY title', $params)
        );
    }
}
