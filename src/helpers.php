<?php
/** Small helper functions used by the screens (templates). */
declare(strict_types=1);

/** Escape text before it is written into an HTML page (prevents XSS). */
function e(?string $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}
