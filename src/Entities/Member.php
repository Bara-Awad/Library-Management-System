<?php
/** Entities package: a registered library member. */
declare(strict_types=1);

namespace Lms\Entities;

final class Member
{
    public function __construct(
        public string $name,
        public string $email,
        public string $phone = '',
        public string $join_date = '',
        public ?int $member_id = null
    ) {
    }

    /** Build a Member from a database row. */
    public static function from_row(array $row): self
    {
        return new self(
            $row['name'],
            $row['email'],
            (string) ($row['phone'] ?? ''),
            $row['join_date'],
            (int) $row['member_id']
        );
    }
}
