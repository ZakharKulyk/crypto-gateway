<?php

declare(strict_types=1);

namespace App\Modules\Merchants\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureMerchantActive
{

    public function handle(Request $request, Closure $next)
    {
        $merchant = $request->user();

        if (!$merchant || !$merchant->is_active()) {
            return response()->json(['message' => 'Your account is inactive. Please contact support.'], 403);
        }
        return $next($request);
    }

}
