<?php
/** UI package: helper that renders a template inside the common page layout. */
declare(strict_types=1);

namespace Lms\UI;

final class View
{
    /** Store a message that is shown once on the next page. */
    public static function flash(array &$session, string $category, string $message): void
    {
        $session['flash'][] = [$category, $message];
    }

    /** Render templates/<name>.php inside templates/layout.php. */
    public static function render(string $name, array $vars, array &$session): string
    {
        $flashes = $session['flash'] ?? [];
        unset($session['flash']);
        $vars['session'] = $session;
        extract($vars, EXTR_SKIP);
        ob_start();
        require __DIR__ . '/templates/' . $name . '.php';
        $content = ob_get_clean();
        ob_start();
        require __DIR__ . '/templates/layout.php';
        return (string) ob_get_clean();
    }
}
