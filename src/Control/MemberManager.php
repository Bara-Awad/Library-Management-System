<?php
/** Control package: reads members (used by UC-01 member login and UC-07). */
declare(strict_types=1);

namespace Lms\Control;

use Lms\Database\DatabaseManager;
use Lms\Entities\Member;

final class MemberManager
{
    private DatabaseManager $db;

    public function __construct()
    {
        $this->db = DatabaseManager::get_instance();
    }

    /** Return one Member or throw BusinessError. */
    public function get_member(int $member_id): Member
    {
        $row = $this->db->query_one('SELECT * FROM members WHERE member_id = ?', [$member_id]);
        if ($row === null) {
            throw new BusinessError('Member not found.');
        }
        return Member::from_row($row);
    }
}
