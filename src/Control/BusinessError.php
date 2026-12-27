<?php
/** Control package: raised when a business rule prevents an operation. */
declare(strict_types=1);

namespace Lms\Control;

use Exception;

final class BusinessError extends Exception
{
}
