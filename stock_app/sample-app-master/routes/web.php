<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\RentalController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\StockRentalController;
use App\Http\Controllers\TeamController;
use App\Models\Counter;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// Original sample counter page (kept, moved from "/")
Route::get('/counter', function () {
    $value = Counter::sum('count');
    return view('welcome', ['value' => $value]);
});

// ---------------------------------------------------------------- Public website
Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('/services', [SiteController::class, 'services'])->name('services');
Route::get('/about', [SiteController::class, 'about'])->name('about');
Route::get('/contact', [SiteController::class, 'contact'])->name('contact');

// Rental catalogue (public: anyone can browse, an account is needed to book)
Route::get('/catalog', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/catalog/{equipment}', [CatalogController::class, 'show'])->name('catalog.show');

// ---------------------------------------------------------------- Authentication
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ---------------------------------------------------------------- Customer account (any signed-in user)
Route::middleware('auth')->group(function () {
    Route::get('/my-rentals', [RentalController::class, 'mine'])->name('rentals.mine');
    Route::post('/rentals', [RentalController::class, 'store'])->middleware('throttle:30,1')->name('rentals.store');
    Route::post('/rentals/{rental}/cancel', [RentalController::class, 'cancel'])->name('rentals.cancel');
});

// ---------------------------------------------------------------- Stock management (staff only)
Route::middleware(['auth', 'staff'])->prefix('stock')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::resource('equipment', EquipmentController::class);
    Route::post('equipment/{equipment}/movements', [StockMovementController::class, 'store'])->name('movements.store');
    Route::get('movements', [StockMovementController::class, 'index'])->name('movements.index');

    Route::get('rentals', [StockRentalController::class, 'index'])->name('stock.rentals.index');
    Route::post('rentals/{rental}/approve', [StockRentalController::class, 'approve'])->name('stock.rentals.approve');
    Route::post('rentals/{rental}/reject', [StockRentalController::class, 'reject'])->name('stock.rentals.reject');
    Route::post('rentals/{rental}/pickup', [StockRentalController::class, 'pickup'])->name('stock.rentals.pickup');
    Route::post('rentals/{rental}/return', [StockRentalController::class, 'giveBack'])->name('stock.rentals.return');

    // Team: staff accounts and customer roles
    Route::resource('team', TeamController::class)->parameters(['team' => 'member'])->except(['show', 'destroy']);

    // Internal JSON API (session-authenticated, staff only)
    Route::get('api/summary', [DashboardController::class, 'summary']);
    Route::get('api/equipment', [EquipmentController::class, 'list']);
    Route::get('api/movements', [StockMovementController::class, 'list']);
});
