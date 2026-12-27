<?php
/**
 * Encryption package: password hashing.
 *
 * Passwords are never stored or compared as plain text. The hash is PBKDF2
 * (SHA-256) with a random salt, written as "pbkdf2_sha256$iterations$salt$hash".
 */
declare(strict_types=1);

namespace Lms\Encryption;

final class PasswordEncryptor
{
    private const ITERATIONS = 100000;

    /** Return the salted PBKDF2 hash of the password. */
    public static function hash_password(string $password): string
    {
        $salt = bin2hex(random_bytes(16));
        $hash = hash_pbkdf2('sha256', $password, $salt, self::ITERATIONS, 64);
        return 'pbkdf2_sha256$' . self::ITERATIONS . '$' . $salt . '$' . $hash;
    }

    /** Return true if the password matches the stored hash. */
    public static function verify_password(string $password_hash, string $password): bool
    {
        $parts = explode('$', $password_hash);
        if (count($parts) !== 4 || $parts[0] !== 'pbkdf2_sha256') {
            return false;
        }
        [, $iterations, $salt, $stored] = $parts;
        $hash = hash_pbkdf2('sha256', $password, $salt, (int) $iterations, 64);
        return hash_equals($stored, $hash);
    }
}
