<?php
/** A very small HTTP response: status, optional redirect and HTML body. */
declare(strict_types=1);

namespace Lms;

final class Response
{
    public function __construct(
        public int $status = 200,
        public ?string $location = null,
        public string $body = ''
    ) {
    }

    public static function redirect(string $location): self
    {
        return new self(302, $location);
    }
}
