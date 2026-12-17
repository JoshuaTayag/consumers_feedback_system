<?php

namespace App\Services\Lifeline;

use RuntimeException;

/** A lifeline approval or un-tag that is not allowed; the message is shown to the user. */
class LifelineApprovalException extends RuntimeException
{
}
