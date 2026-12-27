<?php
/** UI package: the home page after login (boundary class MainMenu). */
declare(strict_types=1);

namespace Lms\UI;

final class MainMenu
{
    /** Show the welcome line and the links allowed for the user type. */
    public function show_menu(array &$session): string
    {
        return View::render('menu', [], $session);
    }
}
