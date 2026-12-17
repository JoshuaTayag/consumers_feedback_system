<?php

namespace App\Services\Lifeline;

use RuntimeException;

/** Billing has no Consumers Table row for the lifeline's account number. */
class BillingAccountNotFoundException extends RuntimeException
{
}
