<?php

namespace App\Services\Pending\Handlers;

/**
 * Marks a handler whose Pending rows are not approved or disapproved: the recipient fills in
 * a form inside the details popup instead, and saving it closes the row.
 */
interface CompletedThroughDetailsForm
{
}
