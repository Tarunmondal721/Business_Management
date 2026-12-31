<?php

use App\Http\Controllers\Admin as A;
use Illuminate\Support\Facades\Route;

Route::redirect('/', 'admin/login');

/** List / create / edit / delete routes, guarded by "<permission>.<action>". */
$resource = function (string $uri, string $controller, string $permission) {
    Route::controller($controller)->group(function () use ($uri, $permission) {
        Route::get("/$uri", 'index')->name("$uri.index")->middleware("can:$permission.view");
        Route::get("/$uri/create", 'create')->name("$uri.create")->middleware("can:$permission.create");
        Route::post("/$uri", 'store')->name("$uri.store")->middleware("can:$permission.create");
        Route::get("/$uri/{id}/edit", 'edit')->name("$uri.edit")->middleware("can:$permission.edit");
        Route::put("/$uri/{id}", 'update')->name("$uri.update")->middleware("can:$permission.edit");
        Route::delete("/$uri/{id}", 'destroy')->name("$uri.destroy")->middleware("can:$permission.delete");
    });
};

Route::prefix('admin')->name('admin.')->group(function () use ($resource) {
    Route::middleware('guest')->controller(A\Auth\AuthController::class)->group(function () {
        Route::get('/login', 'loginForm')->name('login');
        Route::post('/login', 'login')->name('login.submit');
        Route::get('/forgot-password', 'showLinkRequestForm')->name('forgot.password');
        Route::post('/forgot-password', 'sendResetLinkEmail')->name('forgot.password.email')->middleware('throttle:5,1');
        Route::get('/reset-password/{token}', 'showResetForm')->name('reset-password');
        Route::post('/reset-password', 'reset')->name('reset-password.submit')->middleware('throttle:5,1');
    });

    Route::middleware(['auth', 'tenant'])->group(function () use ($resource) {
        Route::post('/logout', [A\Auth\AuthController::class, 'logout'])->name('logout');
        Route::get('/dashboard', [A\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/alerts', [A\DashboardController::class, 'alerts'])->name('alerts');

        Route::controller(A\AccountController::class)->group(function () {
            Route::get('/profile', 'profile')->name('profile');
            Route::put('/profile', 'updateProfile')->name('profile.update');
            Route::post('/profile/token', 'createToken')->name('token.store');
            Route::delete('/profile/token/{id}', 'deleteToken')->name('token.destroy');
            Route::get('/settings', 'settings')->name('settings')->middleware('can:setting.view');
            Route::put('/settings', 'updateSettings')->name('settings.update')->middleware('can:setting.edit');
            Route::get('/audit', 'audit')->name('audit')->middleware('can:audit.view');
        });

        // Masters
        $resource('fish', A\FishController::class, 'fish');
        $resource('buyer-user', A\BuyerUserController::class, 'buyer_user');
        $resource('seller-user', A\SellerUserController::class, 'seller_user');
        $resource('supplier', A\SupplierController::class, 'supplier');
        $resource('user', A\UserController::class, 'user');
        $resource('branch', A\BranchController::class, 'branch');
        $resource('expense', A\ExpenseController::class, 'expense');
        $resource('role', A\RoleController::class, 'role');
        Route::middleware('module:vehicle')->group(fn () => $resource('vehicle', A\VehicleController::class, 'vehicle'));
        Route::middleware('module:employee')->group(function () use ($resource) {
            $resource('employee', A\EmployeeController::class, 'employee');
            Route::get('/salary', [A\OperationsController::class, 'salary'])->name('salary')->middleware('can:employee.view');
            Route::get('/attendance', [A\OperationsController::class, 'attendance'])->name('attendance')->middleware('can:employee.view');
            Route::post('/attendance', [A\OperationsController::class, 'saveAttendance'])->name('attendance.save')->middleware('can:employee.edit');
        });

        Route::get('/rates', [A\OperationsController::class, 'rates'])->name('rate.index')->middleware('can:rate.view');
        Route::post('/rates', [A\OperationsController::class, 'saveRates'])->name('rate.save')->middleware('can:rate.edit');

        // Purchases and sales
        foreach (['purchase' => A\PurchaseController::class, 'sale' => A\SaleController::class] as $uri => $controller) {
            Route::middleware("module:$uri")->group(function () use ($uri, $controller, $resource) {
                $resource($uri, $controller, $uri);
                Route::get("/$uri/{id}", [$controller, 'show'])->name("$uri.show")->middleware("can:$uri.view");
            });
        }
        Route::middleware(['module:sale', 'module:vehicle'])->group(function () {
            Route::get('/delivery', [A\SaleController::class, 'deliveries'])->name('delivery.index')->middleware('can:vehicle.view');
            Route::put('/delivery/{id}', [A\SaleController::class, 'delivery'])->name('delivery.update')->middleware('can:vehicle.edit');
        });

        // Consignments (kept under the original "selling" URLs)
        Route::middleware('module:selling')->group(function () use ($resource) {
            $resource('selling', A\ConsignmentController::class, 'selling');
            Route::get('/selling/{id}/show', [A\ConsignmentController::class, 'show'])->name('selling.show')->middleware('can:selling.view');
            Route::get('/selling/{id}/bill/{index}', [A\ConsignmentController::class, 'attachment'])->name('selling.attachment')->middleware('can:selling.view');
        });

        // Inventory
        Route::middleware('module:inventory')->controller(A\InventoryController::class)->prefix('inventory')->name('inventory.')->group(function () {
            Route::get('/', 'index')->name('index')->middleware('can:inventory.view');
            Route::get('/movements', 'movements')->name('movements')->middleware('can:inventory.view');
            Route::get('/adjustments', 'adjustments')->name('adjustments')->middleware('can:inventory.view');
            Route::post('/adjustments', 'storeAdjustment')->name('adjustments.store')->middleware('can:inventory.create');
            Route::delete('/adjustments/{id}', 'destroyAdjustment')->name('adjustments.destroy')->middleware('can:inventory.delete');
            Route::get('/temperatures', 'temperatures')->name('temperatures')->middleware('can:inventory.view');
            Route::post('/temperatures', 'storeTemperature')->name('temperatures.store')->middleware('can:inventory.create');
        });
        Route::middleware('module:inventory')->group(fn () => $resource('storage', A\StorageController::class, 'inventory'));

        // Money
        Route::controller(A\PaymentController::class)->group(function () {
            Route::get('/payment', 'index')->name('payment.index')->middleware('can:payment.view');
            Route::get('/payment/create', 'create')->name('payment.create')->middleware('can:payment.create');
            Route::post('/payment', 'store')->name('payment.store')->middleware('can:payment.create');
            Route::get('/payment/{id}', 'show')->name('payment.show')->middleware('can:payment.view');
            Route::delete('/payment/{id}', 'destroy')->name('payment.destroy')->middleware('can:payment.delete');
            Route::get('/statement/{type}/{id}', 'statement')->name('party.statement');
        });

        Route::middleware('can:report.view')->controller(A\ReportController::class)->group(function () {
            Route::get('/reports', 'index')->name('report.index');
            Route::get('/reports/{report}', 'show')->name('report.show');
        });

        // SaaS platform administration
        Route::middleware('can:platform')->group(function () use ($resource) {
            Route::resource('platform', A\PlatformController::class)->only('index', 'create', 'store', 'edit', 'update')
                ->parameters(['platform' => 'company']);
            $resource('plan', A\PlanController::class, 'platform');
        });
    });
});
