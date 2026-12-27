<?php
/**
 * Front controller written from scratch (no framework).
 *
 * It receives the HTTP method, the path, the posted form data and the session
 * array, calls the right screen and returns a Response. Because it does not
 * touch PHP globals, the same code is used by the web server and by the tests.
 */
declare(strict_types=1);

namespace Lms;

use Lms\AppLogin\LoginForm;
use Lms\UI\BorrowScreen;
use Lms\UI\MainMenu;

final class Router
{
    public function handle(string $method, string $path, array $post, array &$session): Response
    {
        $logged_in = isset($session['role']);

        switch ($path) {
            case '/':
                return Response::redirect($logged_in ? '/menu' : '/login');

            case '/login':
                $form = new LoginForm();
                if ($method === 'POST' && $form->submit($post, $session)) {
                    return Response::redirect('/menu');
                }
                return new Response(200, null, $form->show_form($session));

            case '/logout':
                $session = [];
                return Response::redirect('/login');
        }

        // every page below needs a successful login
        if (!$logged_in) {
            return Response::redirect('/login');
        }

        switch ($path) {
            case '/menu':
                return new Response(200, null, (new MainMenu())->show_menu($session));

            case '/borrow':
                $screen = new BorrowScreen();
                if ($method === 'POST') {
                    $screen->submit($post, $session);
                    return Response::redirect('/borrow');
                }
                return new Response(200, null, $screen->show_available_books($session));
        }

        return new Response(404, null, '<h1>404 Not found</h1>');
    }
}
