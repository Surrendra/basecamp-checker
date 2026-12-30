<?php

namespace App\Http\Controllers\PublicPortal;

use App\Http\Controllers\Controller;
use App\Http\Requests\PublicPortal\SelfCheckoutRequest;
use App\Services\Administration\HikerAttendance;
use App\Services\PublicPortal\PublicBasecamp;
use Illuminate\Support\Carbon;

class CheckoutController extends Controller
{
    /** A guest who is back at the basecamp asks to be checked out; staff verify it afterwards. */
    public function __invoke(SelfCheckoutRequest $request, PublicBasecamp $basecamps, HikerAttendance $attendance)
    {
        $camp = $basecamps->resolve($request);
        $record = $attendance->requestCheckout($camp, $request->validated('code'), $request->validated('phone'));
        $requested = $record->participants()->max('self_checkout_requested_at');

        return response()->json(['data' => ['code' => $record->code, 'status' => 'checkout_pending', 'requested_at' => $requested ? Carbon::parse($requested, 'UTC')->toIso8601String() : null]])
            ->header('Cache-Control', 'private, no-store')->header('Vary', 'Host, X-Basecamp-Host')->header('X-Content-Type-Options', 'nosniff');
    }
}
