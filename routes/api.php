<?php

use App\Http\Controllers\Api\ApiController;
use App\Http\Middleware\ApiTokenAuth;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->middleware([ApiTokenAuth::class, 'throttle:60,1'])->controller(ApiController::class)->group(function () {
    Route::get('me', 'me');
    Route::get('fish', 'fish')->middleware('can:fish.view');
    Route::get('stock', 'stock')->middleware(['module:inventory', 'can:inventory.view']);
    Route::get('balances/{type}', 'balances');
    Route::get('sales', 'sales')->middleware(['module:sale', 'can:sale.view']);
    Route::get('consignments', 'consignments')->middleware(['module:selling', 'can:selling.view']);
});
