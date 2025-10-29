<?php


namespace App\Http\Controllers;

use App\Models\Shop;
use App\Services\ShopifyService;
use Illuminate\Http\Request;
use PDF; // alias for barryvdh/laravel-dompdf

class ProductController extends Controller
{
    public function showReportPage(Request $request)
    {
        // If you have authenticated shop context, get domain from session.
        // For now: show a page with a shop selector (or single connected shop).
        $shops = Shop::all();
        return view('products.report', compact('shops'));
    }

    public function generateReport(Request $request)
    {
        $request->validate([
            'shop_id' => 'required|exists:shops,id',
        ]);

        $shop = Shop::findOrFail($request->input('shop_id'));

        $shopify = new ShopifyService($shop->shop_domain, $shop->access_token);

        try {
            $products = $shopify->fetchAllProducts();
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to fetch products: ' . $e->getMessage());
        }

        // Optionally transform product list to only fields you want in PDF
        $reportProducts = array_map(function ($p) {
            return [
                'id' => $p['id'] ?? '',
                'title' => $p['title'] ?? '',
                'variants' => $p['variants'] ?? [],
                'price' => $p['variants'][0]['price'] ?? '-',
                'status' => $p['status'] ?? ($p['published_at'] ? 'active' : 'draft'),
                'created_at' => $p['created_at'] ?? '',
                'handle' => $p['handle'] ?? '',
            ];
        }, $products);

        $pdf = PDF::loadView('products.pdf', [
            'shop' => $shop,
            'products' => $reportProducts,
        ])->setPaper('a4', 'portrait');

        // stream to browser (download)
        $fileName = str_replace('.', '_', $shop->shop_domain) . '_products_report_' . now()->format('Ymd_His') . '.pdf';
        return $pdf->download($fileName);
    }

    public function downloadReport()
    {
        // (optional) fetch from your DB or Shopify API
        $shop = \DB::table('shops')->first();
        $products = app(\App\Services\ShopifyService::class)->fetchAllProducts();

        $pdf = Pdf::loadView('products.pdf', compact('products'));
        return $pdf->download('product_report.pdf');
    }
}
