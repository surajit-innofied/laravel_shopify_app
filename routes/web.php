<?php
// routes/web.php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\Auth\ShopifyAuthController;

Route::get('/products/report', [ProductController::class, 'showReportPage']);
Route::post('/products/report/generate', [ProductController::class, 'generateReport']);
Route::get('/product-report/download', [ProductController::class, 'downloadReport']);


Route::get('/shopify/install', [ShopifyAuthController::class, 'install'])->name('shopify.install');
Route::get('/shopify/callback', [ShopifyAuthController::class, 'callback'])->name('shopify.callback');
