<?php
// app/Http/Middleware/VerifyShopifyProxy.php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class VerifyShopifyProxy
{
    public function handle(Request $request, Closure $next)
    {
        $params = $request->query();
        if (!isset($params['signature'])) {
            return response()->json(['message' => 'Invalid proxy'], 403);
        }

        $signature = $params['signature'];
        unset($params['signature']);

        // Build calculated signature
        ksort($params);
        $calculated = hash_hmac('sha256', urldecode(http_build_query($params)), config('shopify.shared_secret'));

        if (!hash_equals($signature, $calculated)) {
            return response()->json(['message' => 'Invalid proxy'], 403);
        }

        return $next($request);
    }
}
