<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\AdminManagementController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductCategoryController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DocumentationController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
});
Route::middleware(['auth', 'active.admin'])->group(function () {
    Route::get('/dashboard', DashboardController::class)
        ->middleware('permission:dashboard.access')
        ->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

    Route::get('/documentation', [DocumentationController::class, 'index'])->name('documentation.index');
    Route::get('/documentation/{slug}', [DocumentationController::class, 'show'])->name('documentation.show');

    Route::prefix('admin-management')->name('admin-management.')->middleware('role:super-admin')->group(function () {
        Route::get('/', [AdminManagementController::class, 'index'])->name('index');
        Route::get('/create', [AdminManagementController::class, 'create'])->name('create');
        Route::get('/audit', [AdminManagementController::class, 'auditIndex'])->name('audit');
        Route::post('/', [AdminManagementController::class, 'store'])->name('store');
        Route::get('/{user}', [AdminManagementController::class, 'show'])->name('show');
        Route::get('/{user}/edit', [AdminManagementController::class, 'edit'])->name('edit');
        Route::put('/{user}', [AdminManagementController::class, 'update'])->name('update');
        Route::patch('/{user}/status', [AdminManagementController::class, 'status'])->name('status');
        Route::post('/{user}/verify', [AdminManagementController::class, 'verify'])->name('verify');
        Route::put('/{user}/password', [AdminManagementController::class, 'resetPassword'])->name('password.update');
        Route::delete('/{user}/destroy', [AdminManagementController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('products')->name('products.')->group(function () {
        Route::get('/', [ProductController::class, 'index'])->middleware('permission:products.view')->name('index');
        Route::get('/create', [ProductController::class, 'create'])->middleware('permission:products.create')->name('create');
        Route::post('/', [ProductController::class, 'store'])->middleware('permission:products.create')->name('store');
        Route::get('/audit', [ProductController::class, 'audits'])->middleware('permission:products.view')->name('audit');
        Route::get('/export', [ProductController::class, 'export'])->middleware('permission:products.export')->name('export');
        Route::post('/import', [ProductController::class, 'import'])->middleware('permission:products.import')->name('import');
        Route::get('/{product}', [ProductController::class, 'show'])->middleware('permission:products.view')->withTrashed()->name('show');
        Route::get('/{product}/edit', [ProductController::class, 'edit'])->middleware('permission:products.update')->name('edit');
        Route::put('/{product}', [ProductController::class, 'update'])->middleware('permission:products.update')->name('update');
        Route::patch('/{product}/status', [ProductController::class, 'status'])->middleware('permission:products.update')->name('status');
        Route::post('/{product}/stock', [ProductController::class, 'adjustStock'])->middleware('permission:products.stock-adjust')->name('stock');
        Route::post('/{product}/duplicate', [ProductController::class, 'duplicate'])->middleware('permission:products.create')->name('duplicate');
        Route::delete('/{product}/destroy', [ProductController::class, 'destroy'])->middleware('permission:products.delete')->name('destroy');
        Route::patch('/{product}/restore', [ProductController::class, 'restore'])->middleware('permission:products.update')->name('restore');
    });

    Route::prefix('product-categories')->name('product-categories.')->group(function () {
        Route::get('/', [ProductCategoryController::class, 'index'])->middleware('permission:product-categories.view')->name('index');
        Route::get('/create', [ProductCategoryController::class, 'create'])->middleware('permission:product-categories.create')->name('create');
        Route::post('/', [ProductCategoryController::class, 'store'])->middleware('permission:product-categories.create')->name('store');
        Route::get('/audit', [ProductCategoryController::class, 'audits'])->middleware('permission:product-categories.view')->name('audit');
        Route::get('/{productCategory}', [ProductCategoryController::class, 'show'])->middleware('permission:product-categories.view')->withTrashed()->name('show');
        Route::get('/{productCategory}/edit', [ProductCategoryController::class, 'edit'])->middleware('permission:product-categories.update')->name('edit');
        Route::put('/{productCategory}', [ProductCategoryController::class, 'update'])->middleware('permission:product-categories.update')->name('update');
        Route::delete('/{productCategory}/destroy', [ProductCategoryController::class, 'destroy'])->middleware('permission:product-categories.delete')->name('destroy');
        Route::patch('/{productCategory}/restore', [ProductCategoryController::class, 'restore'])->middleware('permission:product-categories.restore')->name('restore');
    });

    Route::prefix('carts')->name('carts.')->group(function () {
        Route::post('/{cart}/checkout', [OrderController::class, 'checkout'])->middleware('permission:orders.create')->name('checkout');
        Route::get('/', [CartController::class, 'index'])->middleware('permission:carts.view')->name('index');
        Route::get('/audit', [CartController::class, 'auditIndex'])->middleware('permission:carts.view')->name('audit');
        Route::get('/create', [CartController::class, 'create'])->middleware('permission:carts.create')->name('create');
        Route::post('/', [CartController::class, 'store'])->middleware('permission:carts.create')->name('store');
        Route::get('/{cart}', [CartController::class, 'show'])->middleware('permission:carts.view')->name('show');
        Route::get('/{cart}/items/create', [CartController::class, 'createItem'])->middleware('permission:carts.create')->name('items.create');
        Route::post('/{cart}/items', [CartController::class, 'storeItem'])->middleware('permission:carts.create')->name('items.store');
        Route::patch('/{cart}/items/{item}', [CartController::class, 'updateItem'])->middleware('permission:carts.update')->name('items.update');
        Route::delete('/{cart}/items/{item}', [CartController::class, 'destroyItem'])->middleware('permission:carts.update')->name('items.destroy');
        Route::delete('/{cart}', [CartController::class, 'destroy'])->middleware('permission:carts.delete')->name('destroy');
    });

    Route::prefix('customers')->name('customers.')->group(function () {
        Route::get('/', [CustomerController::class, 'index'])->middleware('permission:customers.view')->name('index');
        Route::get('/create', [CustomerController::class, 'create'])->middleware('permission:customers.create')->name('create');
        Route::post('/', [CustomerController::class, 'store'])->middleware('permission:customers.create')->name('store');
        Route::get('/audit', [CustomerController::class, 'audits'])->middleware('permission:customers.view')->name('audit');
        Route::get('/{customer}', [CustomerController::class, 'show'])->middleware('permission:customers.view')->withTrashed()->name('show');
        Route::get('/{customer}/edit', [CustomerController::class, 'edit'])->middleware('permission:customers.update')->name('edit');
        Route::put('/{customer}', [CustomerController::class, 'update'])->middleware('permission:customers.update')->name('update');
        Route::delete('/{customer}/destroy', [CustomerController::class, 'destroy'])->middleware('permission:customers.delete')->name('destroy');
        Route::patch('/{customer}/restore', [CustomerController::class, 'restore'])->middleware('permission:customers.restore')->name('restore');
    });

    Route::prefix('orders')->name('orders.')->group(function () {
        Route::get('/', [OrderController::class, 'index'])->middleware('permission:orders.view')->name('index');
        Route::get('/audit', [OrderController::class, 'auditIndex'])->middleware('permission:orders.view')->name('audit');
        Route::get('/{order}/invoice', [OrderController::class, 'invoice'])->middleware('permission:orders.view')->name('invoice');
        Route::get('/{order}', [OrderController::class, 'show'])->middleware('permission:orders.view')->withTrashed()->name('show');
        Route::patch('/{order}/paid', [OrderController::class, 'markPaid'])->middleware('permission:orders.update')->name('paid');
        Route::patch('/{order}/cancel', [OrderController::class, 'cancel'])->middleware('permission:orders.cancel')->name('cancel');
    });

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
