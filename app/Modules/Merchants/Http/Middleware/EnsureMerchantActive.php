<?php

declare(strict_types=1);

namespace App\Modules\Merchants\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Modules\Merchants\Domain\Models\Merchant;

class EnsureMerchantActive
{
    public function handle(Request $request, Closure $next)
    {
        $merchant = $request->user('merchant_api');

        if (!$merchant instanceof Merchant || !$merchant->isActive()) {
            return response()->json(['message' => 'Your account is inactive. Please contact support.'], 403);
        }
        return $next($request);
    }

}
