<?php

namespace App\Exceptions\Pending;

use RuntimeException;

/** An approval action that is not allowed; the message is safe to show to the user. */
class PendingActionRefused extends RuntimeException
{
    public function __construct(string $message, public readonly int $httpStatus = 422)
    {
        parent::__construct($message);
    }
}
