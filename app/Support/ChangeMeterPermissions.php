<?php

namespace App\Support;

/**
 * Permission middleware strings shared by the change meter request controllers.
 */
final class ChangeMeterPermissions
{
    /** Any change meter request permission: enough to see the list, print and reports. */
    public const ANY = 'change-meter-request-list|change-meter-request-create|change-meter-request-edit|change-meter-request-delete|change-meter-request-dispatch|change-meter-request-assign|change-meter-request-post|change-meter-request-reset-status';

    /** The CM Request Slip create/edit pages also look up consumer accounts. */
    public const ANY_OR_SLIP_FORM = self::ANY.'|change-meter-request-slip-create|change-meter-request-slip-edit';
}
