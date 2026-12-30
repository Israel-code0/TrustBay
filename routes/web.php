<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\BlockController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PaystackWebhookController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\EarningsController;
use App\Http\Controllers\AdminWalletController;
use Illuminate\Support\Facades\Route;

// Public pages
Route::get('/', [ListingController::class, 'index'])->name('home');
Route::get('/listings', [ListingController::class, 'index'])->name('listings.index');

// Called by Paystack's servers (signed, no login)
Route::post('/webhooks/paystack', [PaystackWebhookController::class, 'handle'])
    ->middleware('throttle:120,1')
    ->name('webhooks.paystack');

// Logged in, email not required yet (settings and verification)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Logged in and verified (everyone can buy and sell)
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', fn () => redirect()->route('listings.mine'))->name('dashboard');

    Route::get('/listings/create', [ListingController::class, 'create'])->name('listings.create');
    Route::post('/listings', [ListingController::class, 'store'])->name('listings.store');
    Route::get('/my-listings', [ListingController::class, 'mine'])->name('listings.mine');

    Route::get('/listings/{listing}/edit', [ListingController::class, 'edit'])->name('listings.edit');
    Route::put('/listings/{listing}', [ListingController::class, 'update'])->name('listings.update');
    Route::delete('/listings/{listing}', [ListingController::class, 'destroy'])->name('listings.destroy');
    Route::delete('/listings/{listing}/images/{image}', [ListingController::class, 'destroyImage'])->name('listings.images.destroy');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::get('/listings/{listing}/buy', [OrderController::class, 'create'])->name('orders.create');
    Route::post('/listings/{listing}/buy', [OrderController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('orders.store');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
    Route::post('/orders/{order}/pay', [OrderController::class, 'pay'])
        ->middleware('throttle:10,1')
        ->name('orders.pay');
    Route::post('/orders/{order}/refund', [OrderController::class, 'chooseRefund'])
        ->middleware('throttle:10,1')
        ->name('orders.refund');
    Route::post('/orders/{order}/{action}', [OrderController::class, 'transition'])
        ->where('action', 'confirm|ship|receive|cancel')
        ->name('orders.transition');

    Route::get('/payments/callback', [PaymentController::class, 'callback'])->name('payments.callback');
    Route::get('/wallet', [WalletController::class, 'index'])->name('wallet.index');

    Route::get('/earnings', [EarningsController::class, 'index'])->name('earnings.index');
    Route::post('/earnings/to-wallet', [EarningsController::class, 'toWallet'])
        ->middleware('throttle:10,1')
        ->name('earnings.to-wallet');

    Route::get('/saved', [FavoriteController::class, 'index'])->name('favorites.index');
    Route::post('/listings/{listing}/favorite', [FavoriteController::class, 'toggle'])->name('favorites.toggle');

    Route::get('/messages', [ConversationController::class, 'index'])->name('conversations.index');
    Route::post('/listings/{listing}/message', [ConversationController::class, 'start'])->name('conversations.start');
    Route::get('/messages/{conversation}', [ConversationController::class, 'show'])->name('conversations.show');
    Route::post('/messages/{conversation}', [ConversationController::class, 'store'])
        ->middleware('throttle:30,1')
        ->name('conversations.store');

    Route::get('/listings/{listing}/report', [ReportController::class, 'createListing'])->name('reports.listing.create');
    Route::post('/listings/{listing}/report', [ReportController::class, 'storeListing'])
        ->middleware('throttle:5,1')
        ->name('reports.listing.store');
    Route::get('/members/{user}/report', [ReportController::class, 'createUser'])->name('reports.user.create');
    Route::post('/members/{user}/report', [ReportController::class, 'storeUser'])
        ->middleware('throttle:5,1')
        ->name('reports.user.store');

    Route::post('/members/{user}/block', [BlockController::class, 'store'])->name('blocks.store');
    Route::delete('/members/{user}/block', [BlockController::class, 'destroy'])->name('blocks.destroy');
});

// Admin only
Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::redirect('/', '/admin/reports');

    Route::get('/reports', [AdminController::class, 'reports'])->name('reports');
    Route::get('/reports/{report}', [AdminController::class, 'showReport'])->name('reports.show');
    Route::patch('/reports/{report}', [AdminController::class, 'updateReport'])->name('reports.update');

    Route::get('/orders', [AdminController::class, 'orders'])->name('orders');
    Route::get('/orders/{order}', [AdminController::class, 'showOrder'])->name('orders.show');
    Route::post('/payments/{payment}/wallet-refund', [AdminController::class, 'refundToWallet'])->name('payments.wallet-refund');

    Route::post('/listings/{listing}/remove', [AdminController::class, 'removeListing'])->name('listings.remove');
    Route::post('/listings/{listing}/restore', [AdminController::class, 'restoreListing'])->name('listings.restore');

    Route::get('/users', [AdminController::class, 'users'])->name('users');
    Route::post('/users/{user}/suspend', [AdminController::class, 'suspendUser'])->name('users.suspend');
    Route::post('/users/{user}/unsuspend', [AdminController::class, 'unsuspendUser'])->name('users.unsuspend');

    Route::get('/refunds', [AdminController::class, 'refunds'])->name('refunds');
    Route::get('/finance', [AdminController::class, 'finance'])->name('finance');
    Route::get('/credits', [AdminWalletController::class, 'index'])->name('credits.index');
    Route::post('/credits', [AdminWalletController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('credits.store');
    Route::post('/payments/{payment}/sync-refund', [AdminController::class, 'syncRefund'])->name('payments.sync-refund');
    Route::post('/payments/{payment}/retry-refund', [AdminController::class, 'retryRefund'])->name('payments.retry-refund');
});

// Must stay below /listings/create
Route::get('/listings/{listing}', [ListingController::class, 'show'])->name('listings.show');

Route::get('/members/{user}', [MemberController::class, 'show'])->name('members.show');

require __DIR__.'/auth.php';