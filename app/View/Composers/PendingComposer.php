<?php

namespace App\View\Composers;

use App\Models\Pending;
use Illuminate\View\View;

class PendingComposer
{
    /** The bell count: rows still waiting for the signed-in user. */
    public function compose(View $view): void
    {
        $pendingNotificationCount = auth()->check()
            ? Pending::forRecipient(auth()->id())->waiting()->count()
            : 0;

        $view->with('pendingNotificationCount', $pendingNotificationCount);
    }
}
