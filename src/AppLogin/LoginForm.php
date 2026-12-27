<?php
/**
 * AppLogin package: the login screen (boundary class LoginForm).
 *
 * The screen only collects the input and shows the output; the rules are
 * executed by AuthManager.
 */
declare(strict_types=1);

namespace Lms\AppLogin;

use Lms\Control\BusinessError;
use Lms\UI\View;

final class LoginForm
{
    /** Display the login page. */
    public function show_form(array &$session): string
    {
        return View::render('login', [], $session);
    }

    /**
     * Send the typed data to AuthManager. On success the session is filled
     * and true is returned; on failure the message is stored and false is returned.
     */
    public function submit(array $post, array &$session): bool
    {
        try {
            if (($post['login_type'] ?? '') === 'member') {
                $member = (new AuthManager())->login_member($post['member_id'] ?? '');
                $session['role'] = 'member';
                $session['user_name'] = $member->name;
                $session['member_id'] = $member->member_id;
            } else {
                $librarian = (new AuthManager())->login_librarian(
                    $post['username'] ?? '',
                    $post['password'] ?? ''
                );
                $session['role'] = 'librarian';
                $session['user_name'] = $librarian->full_name;
            }
            return true;
        } catch (BusinessError $error) {
            $this->show_message($error->getMessage(), $session);
            return false;
        }
    }

    /** Store the error message so that the next page shows it. */
    public function show_message(string $message, array &$session): void
    {
        View::flash($session, 'error', $message);
    }
}
