<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class ShopifyService
{
    protected string $shop;
    protected string $token;
    protected string $apiVersion;

    public function __construct(?string $shopDomain = null, ?string $accessToken = null)
    {
        $this->shop = $shopDomain ?? config('services.shopify.dev_store');
        $this->token = $accessToken ?? config('services.shopify.key');
        $this->apiVersion = config('services.shopify.version');
    }

    protected function baseUrl(): string
    {
        return "https://{$this->shop}/admin/api/{$this->apiVersion}";
    }

    protected function headers(): array
    {
        return [
            'X-Shopify-Access-Token' => $this->token,
            'Accept' => 'application/json',
        ];
    }

    public function fetchAllProducts(int $limit = 250): array
    {
        $all = [];
        $url = $this->baseUrl() . "/products.json?limit={$limit}";

        while ($url) {
            $resp = Http::withHeaders($this->headers())->get($url);

            if (!$resp->successful()) {
                throw new \Exception("Shopify API error: " . $resp->status() . ' ' . $resp->body());
            }

            $data = $resp->json();
            $all = array_merge($all, $data['products'] ?? []);

            $link = $resp->header('link');
            $url = $this->getNextPageUrlFromLinkHeader($link);
        }

        return $all;
    }

    protected function getNextPageUrlFromLinkHeader(?string $linkHeader): ?string
    {
        if (!$linkHeader)
            return null;

        foreach (explode(',', $linkHeader) as $seg) {
            if (strpos($seg, 'rel="next"') !== false && preg_match('/<([^>]+)>/', $seg, $m)) {
                return trim($m[1]);
            }
        }

        return null;
    }
}
