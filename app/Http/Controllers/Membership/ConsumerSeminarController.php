<?php

namespace App\Http\Controllers\Membership;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

/** The online Pre-membership Seminar page linked from the consumer dashboard. */
class ConsumerSeminarController extends Controller
{
    public function __invoke(): View
    {
        return view('consumer.index');
    }
}
