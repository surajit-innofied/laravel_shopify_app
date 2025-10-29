<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
use App\Models\Shop;
use Illuminate\Support\Facades\Auth;

class ShopifyAuthController extends Controller
{
    protected $apiKey;
    protected $secret;
    protected $appUrl;
    protected $apiVersion;

    public function __construct()
    {
        $this->apiKey = config('services.shopify.key') ?? env('SHOPIFY_API_KEY');
        $this->secret = config('services.shopify.secret') ?? env('SHOPIFY_API_SECRET');
        $this->appUrl = env('SHOPIFY_APP_URL');
        $this->apiVersion = env('SHOPIFY_API_VERSION', '2025-10');
    }

    /**
     * Step 1 — Redirect merchant to Shopify install screen.
     * Query param: ?shop=your-store.myshopify.com
     */
    public function install(Request $request)
    {
        $request->validate(['shop' => 'required|string']);

        $shop = $request->input('shop');
        $token = Auth::User();
        //dd($token);

        // generate state for CSRF protection and save to session
        $state = Str::random(24);
        session(['shopify_oauth_state' => $state]);

        // scopes your app needs (comma-separated)
        $scopes = 'read_products,read_orders'; // change as needed

        // redirect_uri must match the one registered in app settings
        $redirectUri = rtrim($this->appUrl, '/') . route('shopify.callback', [], false);

        // By default you get an offline (long-lived) token.
        // To ask for an online token add grant_options[]=per-user
        $installUrl = "https://{$shop}/admin/oauth/authorize?client_id={$this->apiKey}"
            . "&scope=" . urlencode($scopes)
            . "&redirect_uri=" . urlencode($redirectUri)
            . "&state={$state}";

        return redirect()->away($installUrl);
    }

    /**
     * Step 2 — Shopify redirects here with code & hmac & state
     */
    public function callback(Request $request)
    {
        $request->validate([
            'shop' => 'required|string',
            'hmac' => 'required|string',
            'code' => 'required|string',
            'state' => 'required|string',
        ]);

        $shop = $request->input('shop');
        $hmac = $request->input('hmac');
        $code = $request->input('code');
        $state = $request->input('state');

        // 1) verify state
        if (session('shopify_oauth_state') !== $state) {
            return abort(403, 'Invalid OAuth state.');
        }
        session()->forget('shopify_oauth_state');

        // 2) verify HMAC to ensure request integrity
        // build message from query params except hmac
        $params = $request->except('hmac', 'signature');
        ksort($params);

        $message = http_build_query($params);
        $calculated = hash_hmac('sha256', $message, $this->secret);

        if (!hash_equals($calculated, $hmac)) {
            return abort(403, 'HMAC validation failed.');
        }

        // 3) exchange code for access token
        $tokenUrl = "https://{$shop}/admin/oauth/access_token";

        $response = Http::post($tokenUrl, [
            'client_id' => $this->apiKey,
            'client_secret' => $this->secret,
            'code' => $code,
        ]);

        if (!$response->successful()) {
            return response()->json([
                'error' => 'Failed to get access token',
                'details' => $response->body(),
            ], 500);
        }

        $data = $response->json();
        // expected: ['access_token' => 'shpat_...', 'scope' => 'read_products,...']
        if (empty($data['access_token'])) {
            return response()->json(['error' => 'no access token returned', 'resp' => $data], 500);
        }

        $accessToken = $data['access_token'];

        // save or update shop record
        Shop::updateOrCreate(
            ['shop_domain' => $shop],
            ['access_token' => $accessToken]
        );

        // done — you can redirect merchant back to your app UI
        return redirect('/products/report')->with('success', 'App installed and token saved.');
    }
}
