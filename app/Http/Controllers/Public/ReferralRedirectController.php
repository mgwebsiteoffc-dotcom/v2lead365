<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\ReferralService;

/** lead365.in/r/CODE — counts the click and opens the workspace's WhatsApp with the code prefilled. */
class ReferralRedirectController extends Controller
{
    public function __invoke(string $code, ReferralService $referrals)
    {
        $target = $referrals->handleRedirect($code);

        return redirect()->away($target ?? url('/'));
    }
}
