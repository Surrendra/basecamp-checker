<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdminResponse
{
    public static function success(Request $request, string $message, array $data, string $route, int $status = 200): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $message, 'data' => (object) $data], $status);
        }

        return redirect()->route($route)->with('status', $message);
    }
}
