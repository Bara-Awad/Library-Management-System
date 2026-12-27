<?php
/** Entities package: one physical copy of a book. */
declare(strict_types=1);

namespace Lms\Entities;

final class Book
{
    public function __construct(
        public string $title,
        public string $author,
        public string $isbn,
        public string $category = '',
        public ?int $publish_year = null,
        public string $status = 'Available',
        public ?int $book_id = null
    ) {
    }

    /** Build a Book from a database row. */
    public static function from_row(array $row): self
    {
        return new self(
            $row['title'],
            $row['author'],
            $row['isbn'],
            (string) ($row['category'] ?? ''),
            isset($row['publish_year']) ? (int) $row['publish_year'] : null,
            $row['status'],
            (int) $row['book_id']
        );
    }

    /** True if the book can be borrowed. */
    public function is_available(): bool
    {
        return $this->status === 'Available';
    }
}
