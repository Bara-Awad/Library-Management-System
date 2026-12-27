<?php
/** Entities package: a librarian account. */
declare(strict_types=1);

namespace Lms\Entities;

use Lms\Encryption\PasswordEncryptor;

final class Librarian
{
    public function __construct(
        public int $librarian_id,
        public string $username,
        public string $password_hash,
        public string $full_name
    ) {
    }

    /** Compare the typed password with the stored hash. */
    public function check_password(string $password): bool
    {
        return PasswordEncryptor::verify_password($this->password_hash, $password);
    }
}
