<?php

declare(strict_types=1);

namespace App\Platform\Tokens\Services;

use RuntimeException;

/**
 * Thrown when the user already holds the maximum number of usable extension tokens.
 */
class TooManyTokensException extends RuntimeException
{
}
