<?php

namespace App\Services\Meter;

use RuntimeException;

/** A business rule refused an assign or return. The message is safe to show to the user. */
class MeterAssignmentException extends RuntimeException
{
}
