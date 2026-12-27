<?php
/** AppLogin package: UC-01 Login (librarian by password, member by Member ID). */
declare(strict_types=1);

namespace Lms\AppLogin;

use Lms\Control\BusinessError;
use Lms\Control\MemberManager;
use Lms\Database\DatabaseManager;
use Lms\Entities\Librarian;
use Lms\Entities\Member;

final class AuthManager
{
    private DatabaseManager $db;

    public function __construct()
    {
        $this->db = DatabaseManager::get_instance();
    }

    /** Return the Librarian or throw BusinessError. */
    public function login_librarian(?string $username, ?string $password): Librarian
    {
        $row = $this->db->query_one(
            'SELECT * FROM librarians WHERE username = ?',
            [trim((string) $username)]
        );
        $librarian = $row === null ? null : new Librarian(
            (int) $row['librarian_id'],
            $row['username'],
            $row['password_hash'],
            $row['full_name']
        );
        if ($librarian === null || !$librarian->check_password((string) $password)) {
            throw new BusinessError('Invalid username or password.');
        }
        return $librarian;
    }

    /** Return the Member with this ID or throw BusinessError. */
    public function login_member(?string $member_id): Member
    {
        $id = trim((string) $member_id);
        if ($id === '' || !ctype_digit($id)) {
            throw new BusinessError('Member ID must be a number.');
        }
        return (new MemberManager())->get_member((int) $id);
    }
}
