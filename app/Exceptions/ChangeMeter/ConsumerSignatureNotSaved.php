<?php

namespace App\Exceptions\ChangeMeter;

use RuntimeException;

/**
 * The mobile app's consumer signature could not be saved, so the posting is undone.
 */
class ConsumerSignatureNotSaved extends RuntimeException
{
}
